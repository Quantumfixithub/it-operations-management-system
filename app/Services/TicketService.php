<?php
namespace ITOMS;
class TicketService {
    public static function visibleClause(string $alias = 't'): array {
        return Auth::can('tickets.view_all') ? ['1=1', []] : ["$alias.requester_id=?", [Auth::id()]];
    }
    public static function canView(array $t): bool { return Auth::can('tickets.view_all') || (int)$t['requester_id'] === Auth::id(); }
    public static function loadVisible(int $id): array {
        $t = Database::one('SELECT t.*, c.name AS category, ru.full_name AS requester, au.full_name AS assignee, a.asset_tag, a.name AS asset_name, s.name AS service_name, k.title AS kb_title FROM tickets t JOIN ticket_categories c ON c.id=t.category_id JOIN users ru ON ru.id=t.requester_id LEFT JOIN users au ON au.id=t.assignee_id LEFT JOIN assets a ON a.id=t.asset_id LEFT JOIN monitored_services s ON s.id=t.service_id LEFT JOIN kb_articles k ON k.id=t.kb_article_id WHERE t.id=?', [$id]);
        if (!$t || !self::canView($t)) { Response::abort(404, 'Ticket not found.'); } // 404 (not 403) so IDs cannot be probed
        return $t;
    }
    public static function create(array $d, int $requesterId, ?string $clientUuid = null): array {
        if ($clientUuid) { $dup = Database::one('SELECT id, reference FROM tickets WHERE client_uuid=?', [$clientUuid]); if ($dup) { return $dup + ['duplicate' => true]; } }
        return Database::transaction(function () use ($d, $requesterId, $clientUuid) {
            $id = Database::insert('tickets', [
                'reference' => 'TMP-' . bin2hex(random_bytes(6)), 'client_uuid' => $clientUuid, 'subject' => $d['subject'], 'description' => $d['description'],
                'category_id' => $d['category_id'], 'priority' => $d['priority'], 'requester_id' => $requesterId,
                'asset_id' => $d['asset_id'] ?: null, 'service_id' => $d['service_id'] ?: null, 'kb_article_id' => $d['kb_article_id'] ?: null,
            ]);
            $ref = 'TKT-' . gmdate('Y') . '-' . str_pad((string)$id, 6, '0', STR_PAD_LEFT);
            Database::update('tickets', ['reference' => $ref], 'id=?', [$id]);
            $p = Database::one('SELECT response_minutes, resolution_minutes FROM ticket_priorities WHERE slug=?', [$d['priority']]) ?: ['response_minutes' => 240, 'resolution_minutes' => 2880];
            Database::insert('ticket_sla', ['ticket_id' => $id, 'response_due_at' => gmdate('Y-m-d H:i:s', time() + $p['response_minutes'] * 60), 'resolution_due_at' => gmdate('Y-m-d H:i:s', time() + $p['resolution_minutes'] * 60)]);
            self::history($id, 'created', null, $ref, $requesterId);
            AuditService::log('ticket.create', 'ticket', (string)$id, $ref, $requesterId);
            NotificationService::notifyPermission('tickets.assign', "New ticket $ref", $d['subject'], "/tickets/$id", $requesterId);
            return ['id' => $id, 'reference' => $ref];
        });
    }
    public static function history(int $id, string $action, ?string $old, ?string $new, ?int $uid = null): void {
        Database::insert('ticket_history', ['ticket_id' => $id, 'user_id' => $uid ?? Auth::id(), 'action' => $action, 'old_value' => $old !== null ? mb_substr($old, 0, 255) : null, 'new_value' => $new !== null ? mb_substr($new, 0, 255) : null]);
    }
    /** Optimistic-concurrency update. Returns null on success or a conflict message. */
    public static function update(int $id, array $in, ?int $expectedVersion = null, ?int $actor = null): ?string {
        $actor ??= Auth::id();
        return Database::transaction(function () use ($id, $in, $expectedVersion, $actor) {
            $t = Database::one('SELECT * FROM tickets WHERE id=? FOR UPDATE', [$id]);
            if (!$t) { return 'Ticket not found.'; }
            if ($expectedVersion !== null && (int)$t['version'] !== $expectedVersion) { return 'This ticket was changed by someone else (version ' . $t['version'] . '). Reload and try again.'; }
            $upd = []; $closing = ($in['status'] ?? null) === 'closed';
            if ($closing && !Permissions::allows($actor, 'tickets.close')) { return 'You are not allowed to close tickets.'; }
            foreach (['status', 'priority', 'category_id', 'asset_id', 'service_id', 'kb_article_id', 'resolution_notes'] as $f) {
                if (!array_key_exists($f, $in)) { continue; }
                $new = $in[$f] === '' ? null : $in[$f];
                if ((string)$new !== (string)$t[$f]) { $upd[$f] = $new; self::history($id, $f, (string)$t[$f], (string)$new, $actor); }
            }
            if (($upd['status'] ?? '') === 'resolved' && empty($in['resolution_notes']) && empty($t['resolution_notes'])) { return 'Add resolution notes before resolving.'; }
            if (!$upd) { return null; }
            if (isset($upd['status'])) {
                if ($upd['status'] === 'resolved') { $upd['resolved_at'] = now_utc(); }
                if ($upd['status'] === 'closed') { $upd['closed_at'] = now_utc(); if (!$t['resolved_at']) { $upd['resolved_at'] = now_utc(); } }
                if (in_array($upd['status'], ['open', 'in_progress'], true) && $t['resolved_at']) { $upd['resolved_at'] = null; $upd['closed_at'] = null; }
                if (!$t['first_response_at'] && $upd['status'] !== 'open') { $upd['first_response_at'] = now_utc(); }
            }
            if (isset($upd['priority'])) {
                $p = Database::one('SELECT response_minutes, resolution_minutes FROM ticket_priorities WHERE slug=?', [$upd['priority']]);
                if ($p) { Database::update('ticket_sla', ['resolution_due_at' => gmdate('Y-m-d H:i:s', strtotime($t['created_at'] . ' UTC') + $p['resolution_minutes'] * 60)], 'ticket_id=?', [$id]); }
            }
            $upd['version'] = (int)$t['version'] + 1;
            Database::update('tickets', $upd, 'id=?', [$id]);
            AuditService::log('ticket.update', 'ticket', (string)$id, implode(',', array_keys($upd)), $actor);
            if (isset($upd['status'])) {
                NotificationService::notify((int)$t['requester_id'], $t['reference'] . ' is now ' . label('TICKET_STATUSES', $upd['status']), $t['subject'], "/tickets/$id");
            }
            return null;
        });
    }
    public static function assign(int $id, ?int $assigneeId): ?string {
        $t = Database::one('SELECT * FROM tickets WHERE id=?', [$id]); if (!$t) { return 'Ticket not found.'; }
        if ($assigneeId) {
            if (!Database::val('SELECT 1 FROM users WHERE id=? AND status="active"', [$assigneeId]) || !Permissions::allows($assigneeId, 'tickets.update')) { return 'That person cannot work tickets.'; }
        }
        $upd = ['assignee_id' => $assigneeId, 'version' => (int)$t['version'] + 1];
        if ($assigneeId && $t['status'] === 'open') { $upd['status'] = 'assigned'; }
        if (!$assigneeId && $t['status'] === 'assigned') { $upd['status'] = 'open'; }
        Database::update('tickets', $upd, 'id=?', [$id]);
        self::history($id, 'assignee', $t['assignee_id'] ? (string)Database::val('SELECT full_name FROM users WHERE id=?', [$t['assignee_id']]) : null, $assigneeId ? (string)Database::val('SELECT full_name FROM users WHERE id=?', [$assigneeId]) : 'Unassigned');
        AuditService::log('ticket.assign', 'ticket', (string)$id, (string)$assigneeId);
        if ($assigneeId) { NotificationService::notify($assigneeId, 'Ticket assigned: ' . $t['reference'], $t['subject'], "/tickets/$id"); }
        return null;
    }
    public static function comment(int $id, string $body, bool $internal, ?int $uid = null): int {
        $uid ??= Auth::id();
        $internal = $internal && Permissions::allows($uid, 'tickets.update'); // employees can never write internal notes
        $cid = Database::insert('ticket_comments', ['ticket_id' => $id, 'user_id' => $uid, 'body' => $body, 'is_internal' => $internal ? 1 : 0]);
        self::history($id, $internal ? 'internal_note' : 'comment', null, $internal ? null : mb_substr($body, 0, 80), $uid); // never copy internal text into history
        $t = Database::one('SELECT * FROM tickets WHERE id=?', [$id]);
        if (!$internal) {
            $target = $uid === (int)$t['requester_id'] ? $t['assignee_id'] : $t['requester_id'];
            if ($target) { NotificationService::notify((int)$target, 'New reply on ' . $t['reference'], mb_substr($body, 0, 200), "/tickets/$id"); }
        }
        if (!$t['first_response_at'] && Permissions::allows($uid, 'tickets.update')) { Database::update('tickets', ['first_response_at' => now_utc()], 'id=?', [$id]); }
        return $cid;
    }
    public static function confirm(array $t, bool $accept, ?int $rating, string $comment): ?string {
        if ((int)$t['requester_id'] !== Auth::id()) { return 'Only the requester can confirm resolution.'; }
        if ($t['status'] !== 'resolved') { return 'This ticket is not waiting for confirmation.'; }
        if ($accept) {
            Database::update('tickets', ['status' => 'closed', 'closed_at' => now_utc(), 'version' => $t['version'] + 1], 'id=?', [$t['id']]);
            self::history((int)$t['id'], 'status', 'resolved', 'closed');
            if ($rating) { Database::exec('REPLACE INTO ticket_feedback (ticket_id,user_id,rating,comment) VALUES (?,?,?,?)', [$t['id'], Auth::id(), max(1, min(5, $rating)), mb_substr($comment, 0, 500) ?: null]); }
        } else {
            Database::update('tickets', ['status' => 'in_progress', 'resolved_at' => null, 'version' => $t['version'] + 1], 'id=?', [$t['id']]);
            self::history((int)$t['id'], 'reopened', 'resolved', 'in_progress');
            if ($t['assignee_id']) { NotificationService::notify((int)$t['assignee_id'], 'Ticket reopened: ' . $t['reference'], $comment, '/tickets/' . $t['id']); }
        }
        return null;
    }
    /** Escalation without cron: runs lazily (at most every 5 minutes) when staff open the helpdesk or dashboard. */
    public static function escalateOverdue(): void {
        $last = (int)Database::setting('last_escalation_run', 0);
        if (time() - $last < 300) { return; }
        Database::exec('REPLACE INTO settings (`key`,`value`) VALUES ("last_escalation_run", ?)', [(string)time()]);
        $rows = Database::all('SELECT t.id, t.reference, t.priority, t.subject FROM tickets t JOIN ticket_sla s ON s.ticket_id=t.id WHERE t.status NOT IN ("resolved","closed") AND t.escalated=0 AND s.resolution_due_at < UTC_TIMESTAMP()');
        foreach ($rows as $r) {
            $new = ['low' => 'medium', 'medium' => 'high', 'high' => 'critical', 'critical' => 'critical'][$r['priority']];
            Database::update('tickets', ['escalated' => 1, 'priority' => $new], 'id=?', [$r['id']]);
            Database::update('ticket_sla', ['resolution_breached' => 1], 'ticket_id=?', [$r['id']]);
            self::history((int)$r['id'], 'escalated', $r['priority'], $new, null);
            NotificationService::notifyPermission('tickets.assign', 'SLA breached: ' . $r['reference'], $r['subject'], '/tickets/' . $r['id']);
        }
    }
    public static function attach(int $ticketId, array $file): ?string {
        $res = Uploads::store($file); if (is_string($res)) { return $res; }
        Database::insert('ticket_attachments', ['ticket_id' => $ticketId, 'user_id' => Auth::id(), 'original_name' => $res['original'], 'stored_name' => $res['stored'], 'mime_type' => $res['mime'], 'size_bytes' => $res['size']]);
        self::history($ticketId, 'attachment', null, $res['original']); return null;
    }
}
