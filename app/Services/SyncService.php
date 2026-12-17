<?php
namespace ITOMS;
/**
 * Offline synchronisation. The browser queues operations with a UUID; this service applies each one
 * through the SAME business services and permission checks as the normal UI, exactly once.
 * High-risk operations (approvals, role changes, disposal, checkout) are never accepted from the queue.
 */
class SyncService {
    const ALLOWED = ['ticket.create', 'ticket.comment', 'ticket.update', 'loan.request'];
    public static function apply(array $op, string $deviceUuid): array {
        $uid = Auth::id(); $uuid = (string)($op['uuid'] ?? ''); $type = (string)($op['type'] ?? '');
        if (!preg_match('/^[0-9a-f-]{36}$/i', $uuid)) { return ['uuid' => $uuid, 'status' => 'rejected', 'message' => 'Invalid operation id.']; }
        $seen = Database::one('SELECT status, result_ref, message FROM sync_operations WHERE op_uuid=?', [$uuid]);
        if ($seen) { return ['uuid' => $uuid, 'status' => 'duplicate', 'ref' => $seen['result_ref'], 'message' => 'Already applied (' . $seen['status'] . ').']; }
        if (!in_array($type, self::ALLOWED, true)) { return self::done($uuid, $deviceUuid, $type, 'rejected', null, 'This action needs a live connection to the server.'); }
        $p = is_array($op['payload'] ?? null) ? $op['payload'] : [];
        try {
            switch ($type) {
                case 'ticket.create':
                    if (!Auth::can('tickets.create')) { return self::done($uuid, $deviceUuid, $type, 'rejected', null, 'Not permitted.'); }
                    $v = Validator::make($p, ['subject' => 'required|max:190', 'description' => 'required|max:5000', 'category_id' => 'required|int', 'priority' => 'required|in:low,medium,high,critical']);
                    if ($v->fails()) { return self::done($uuid, $deviceUuid, $type, 'rejected', null, implode(' ', $v->errors)); }
                    $d = $v->data + ['asset_id' => null, 'service_id' => null, 'kb_article_id' => null];
                    $r = TicketService::create($d, $uid, $uuid);
                    return self::done($uuid, $deviceUuid, $type, 'applied', $r['reference'], 'Ticket created.');
                case 'ticket.comment':
                    $t = Database::one('SELECT * FROM tickets WHERE id=?', [(int)($p['ticket_id'] ?? 0)]);
                    if (!$t || !TicketService::canView($t)) { return self::done($uuid, $deviceUuid, $type, 'rejected', null, 'Ticket not found.'); }
                    if (in_array($t['status'], ['closed'], true)) { return self::done($uuid, $deviceUuid, $type, 'conflict', $t['reference'], 'Ticket was closed while you were offline. Your note is kept locally.'); }
                    $body = trim((string)($p['body'] ?? '')); if ($body === '' || mb_strlen($body) > 5000) { return self::done($uuid, $deviceUuid, $type, 'rejected', null, 'Note is empty or too long.'); }
                    TicketService::comment((int)$t['id'], $body, !empty($p['internal']));
                    return self::done($uuid, $deviceUuid, $type, 'applied', $t['reference'], 'Note added.');
                case 'ticket.update':
                    if (!Auth::can('tickets.update')) { return self::done($uuid, $deviceUuid, $type, 'rejected', null, 'Not permitted.'); }
                    $st = $p['status'] ?? null; if ($st !== null && !in_array($st, ['in_progress', 'pending'], true)) { return self::done($uuid, $deviceUuid, $type, 'rejected', null, 'Resolving or closing needs a live connection.'); }
                    $in = array_filter(['status' => $st, 'priority' => $p['priority'] ?? null], fn($x) => $x !== null);
                    $msg = TicketService::update((int)($p['ticket_id'] ?? 0), $in, isset($p['base_version']) ? (int)$p['base_version'] : null);
                    return $msg ? self::done($uuid, $deviceUuid, $type, 'conflict', null, $msg) : self::done($uuid, $deviceUuid, $type, 'applied', null, 'Ticket updated.');
                case 'loan.request':
                    if (!Auth::can('loans.request')) { return self::done($uuid, $deviceUuid, $type, 'rejected', null, 'Not permitted.'); }
                    $v = Validator::make($p, ['reason' => 'required|max:500', 'needed_from' => 'required|date', 'expected_return' => 'required|date']);
                    if ($v->fails()) { return self::done($uuid, $deviceUuid, $type, 'rejected', null, implode(' ', $v->errors)); }
                    $r = LoanService::create($v->data, array_map('intval', (array)($p['asset_ids'] ?? [])), $uid, $uuid);
                    if (is_string($r)) { return self::done($uuid, $deviceUuid, $type, 'conflict', null, $r); }
                    return self::done($uuid, $deviceUuid, $type, 'applied', $r['reference'], 'Loan request submitted for approval.');
            }
        } catch (\Throwable $e) { Logger::error('sync op failed: ' . $e->getMessage()); return ['uuid' => $uuid, 'status' => 'rejected', 'message' => 'Server error. Will retry.', 'retry' => true]; }
        return ['uuid' => $uuid, 'status' => 'rejected', 'message' => 'Unknown'];
    }
    private static function done(string $uuid, string $device, string $type, string $status, ?string $ref, string $msg): array {
        Database::exec('INSERT IGNORE INTO sync_operations (op_uuid, device_uuid, user_id, type, status, result_ref, message) VALUES (?,?,?,?,?,?,?)', [$uuid, $device, Auth::id(), $type, $status, $ref, mb_substr($msg, 0, 255)]);
        return ['uuid' => $uuid, 'status' => $status, 'ref' => $ref, 'message' => $msg];
    }
    /** Reference data the browser may keep for offline use. Only what this user is already allowed to see. */
    public static function bootstrap(): array {
        $uid = Auth::id(); [$w, $p] = TicketService::visibleClause('t');
        $data = [
            'generated_at' => gmdate('c'), 'user' => ['id' => $uid, 'name' => user()['full_name'], 'permissions' => Permissions::forUser($uid)],
            'ticket_categories' => Database::all('SELECT id, name FROM ticket_categories ORDER BY name'),
            'tickets' => Database::all("SELECT t.id, t.reference, t.subject, t.status, t.priority, t.version, t.updated_at, c.name AS category FROM tickets t JOIN ticket_categories c ON c.id=t.category_id WHERE $w ORDER BY t.updated_at DESC LIMIT 50", $p),
            'articles' => [], 'services' => [], 'loanable' => [],
        ];
        if (Auth::can('knowledge.view')) {
            $vis = Auth::can('knowledge.view_internal') ? '1=1' : 'visibility="everyone"';
            foreach (Database::all("SELECT id, title, problem, symptoms, causes, requirements, troubleshooting, solution, verification FROM kb_articles WHERE status='published' AND $vis ORDER BY helpful_count DESC LIMIT 40") as $a) {
                $a['html'] = ''; foreach (['problem' => 'Problem', 'symptoms' => 'Symptoms', 'causes' => 'Possible causes', 'requirements' => 'Requirements', 'troubleshooting' => 'Troubleshooting', 'solution' => 'Solution', 'verification' => 'Verification'] as $k => $h) { if ($a[$k]) { $a['html'] .= '<h3>' . $h . '</h3>' . md($a[$k]); } }
                $data['articles'][] = ['id' => $a['id'], 'title' => $a['title'], 'html' => $a['html']];
            }
        }
        if (Auth::can('monitoring.view')) { $data['services'] = Database::all('SELECT id, name, kind, current_state, last_checked_at FROM monitored_services ORDER BY name'); }
        if (Auth::can('loans.request')) { $data['loanable'] = Database::all('SELECT a.id, a.name, a.asset_tag FROM assets a JOIN asset_categories c ON c.id=a.category_id WHERE c.loanable=1 AND a.status="available" ORDER BY a.name LIMIT 100'); }
        return $data;
    }
}
