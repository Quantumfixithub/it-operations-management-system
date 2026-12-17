<?php
namespace ITOMS;
class TicketController extends Controller {
    private function refs(): array {
        return ['categories' => Database::all('SELECT id,name FROM ticket_categories ORDER BY name'),
            'assets' => Auth::can('assets.view') ? Database::all('SELECT id, CONCAT(asset_tag," — ",name) AS name FROM assets WHERE status<>"disposed" ORDER BY name LIMIT 300') : [],
            'services' => Auth::can('monitoring.view') ? Database::all('SELECT id,name FROM monitored_services ORDER BY name') : [],
            'articles' => Auth::can('knowledge.view') ? Database::all('SELECT id,title AS name FROM kb_articles WHERE status="published" ORDER BY title LIMIT 300') : []];
    }
    public function index(): void {
        if (Auth::isStaff()) { TicketService::escalateOverdue(); }
        [$w, $p] = TicketService::visibleClause('t'); $w = [$w];
        $q = $this->in('q'); $st = $this->in('status'); $pr = $this->in('priority'); $cat = $this->in('category'); $as = $this->in('assignee');
        if ($q !== '') { $w[] = '(t.subject LIKE ? OR t.reference LIKE ? OR t.description LIKE ?)'; $l = '%' . addcslashes($q, '%_') . '%'; array_push($p, $l, $l, $l); }
        if ($st === 'active') { $w[] = 't.status NOT IN ("resolved","closed")'; } elseif (isset(TICKET_STATUSES[$st])) { $w[] = 't.status=?'; $p[] = $st; }
        if (isset(TICKET_PRIORITIES[$pr])) { $w[] = 't.priority=?'; $p[] = $pr; }
        if ($cat !== '') { $w[] = 't.category_id=?'; $p[] = (int)$cat; }
        if ($as === 'none') { $w[] = 't.assignee_id IS NULL'; } elseif ($as === 'me') { $w[] = 't.assignee_id=?'; $p[] = Auth::id(); } elseif ($as !== '') { $w[] = 't.assignee_id=?'; $p[] = (int)$as; }
        if ($this->in('overdue') && Auth::isStaff()) { $w[] = 't.status NOT IN ("resolved","closed") AND s.resolution_due_at<UTC_TIMESTAMP()'; }
        $where = implode(' AND ', $w);
        $from = 'FROM tickets t JOIN ticket_categories c ON c.id=t.category_id JOIN users ru ON ru.id=t.requester_id LEFT JOIN users au ON au.id=t.assignee_id LEFT JOIN ticket_sla s ON s.ticket_id=t.id';
        $pg = paginate((int)Database::val("SELECT COUNT(*) $from WHERE $where", $p), $this->page());
        $rows = Database::all("SELECT t.id,t.reference,t.subject,t.status,t.priority,t.created_at,t.escalated,c.name category,ru.full_name requester,au.full_name assignee,s.resolution_due_at $from WHERE $where ORDER BY FIELD(t.priority,'critical','high','medium','low'), t.created_at DESC LIMIT {$pg['per']} OFFSET {$pg['offset']}", $p);
        $techs = Auth::isStaff() ? Database::all('SELECT DISTINCT u.id,u.full_name name FROM users u JOIN user_roles ur ON ur.user_id=u.id JOIN roles r ON r.id=ur.role_id LEFT JOIN role_permissions rp ON rp.role_id=r.id LEFT JOIN permissions p ON p.id=rp.permission_id WHERE u.status="active" AND (r.slug="super_admin" OR p.slug="tickets.update") ORDER BY u.full_name') : [];
        $this->view('tickets/index', ['rows' => $rows, 'pg' => $pg, 'cats' => $this->refs()['categories'], 'techs' => $techs]);
    }
    public function create(): void { $this->view('tickets/form', $this->refs()); }
    public function store(): void {
        $d = $this->validate(['subject' => 'required|max:190', 'description' => 'required|max:5000', 'category_id' => 'required|int', 'priority' => 'required|in:low,medium,high,critical'], '/tickets/new');
        if (!Database::val('SELECT 1 FROM ticket_categories WHERE id=?', [$d['category_id']])) { flash('error', 'Pick a category.'); Response::redirect('/tickets/new'); }
        foreach (['asset_id', 'service_id', 'kb_article_id'] as $k) { $d[$k] = !empty($_POST[$k]) ? (int)$_POST[$k] : null; }
        if (!Auth::can('assets.view')) { $d['asset_id'] = null; } if (!Auth::can('monitoring.view')) { $d['service_id'] = null; } if (!Auth::can('knowledge.view')) { $d['kb_article_id'] = null; }
        $r = TicketService::create($d, Auth::id(), preg_match('/^[0-9a-f-]{36}$/i', $_POST['client_uuid'] ?? '') ? $_POST['client_uuid'] : null);
        if (!empty($_FILES['file']['name'])) { $m = TicketService::attach($r['id'], $_FILES['file']); if ($m) { flash('warning', 'Ticket created, but the attachment failed: ' . $m); Response::redirect('/tickets/' . $r['id']); } }
        flash('success', 'Ticket ' . $r['reference'] . ' submitted. IT will pick it up shortly.'); Response::redirect('/tickets/' . $r['id']);
    }
    public function show(string $id): void {
        $t = TicketService::loadVisible((int)$id); $staff = Auth::can('tickets.update');
        $comments = Database::all('SELECT c.*, u.full_name FROM ticket_comments c JOIN users u ON u.id=c.user_id WHERE c.ticket_id=? ' . (Auth::can('tickets.update') ? '' : 'AND c.is_internal=0 ') . 'ORDER BY c.id', [$t['id']]);
        $history = Database::all('SELECT h.*, u.full_name FROM ticket_history h LEFT JOIN users u ON u.id=h.user_id WHERE h.ticket_id=? ' . (Auth::can('tickets.update') ? '' : 'AND h.action<>"internal_note" ') . 'ORDER BY h.id DESC LIMIT 40', [$t['id']]);
        $atts = Database::all('SELECT id, original_name, size_bytes, mime_type FROM ticket_attachments WHERE ticket_id=?', [$t['id']]);
        $sla = Database::one('SELECT * FROM ticket_sla WHERE ticket_id=?', [$t['id']]);
        $fb = Database::one('SELECT * FROM ticket_feedback WHERE ticket_id=?', [$t['id']]);
        $techs = Auth::can('tickets.assign') ? Database::all('SELECT DISTINCT u.id,u.full_name name FROM users u JOIN user_roles ur ON ur.user_id=u.id JOIN roles r ON r.id=ur.role_id LEFT JOIN role_permissions rp ON rp.role_id=r.id LEFT JOIN permissions p ON p.id=rp.permission_id WHERE u.status="active" AND (r.slug="super_admin" OR p.slug="tickets.update") ORDER BY u.full_name') : [];
        $this->view('tickets/show', ['t' => $t, 'comments' => $comments, 'history' => $history, 'atts' => $atts, 'sla' => $sla, 'fb' => $fb, 'techs' => $techs, 'staff' => $staff] + $this->refs());
    }
    public function comment(string $id): void {
        $t = TicketService::loadVisible((int)$id); $body = trim((string)($_POST['body'] ?? ''));
        if ($body === '' || mb_strlen($body) > 5000) { flash('error', 'Write a comment (up to 5000 characters).'); Response::redirect('/tickets/' . $t['id']); }
        if ($t['status'] === 'closed') { flash('error', 'This ticket is closed.'); Response::redirect('/tickets/' . $t['id']); }
        TicketService::comment((int)$t['id'], $body, !empty($_POST['internal'])); flash('success', 'Comment added.'); Response::redirect('/tickets/' . $t['id']);
    }
    public function update(string $id): void {
        $t = TicketService::loadVisible((int)$id); $in = [];
        foreach (['status', 'priority', 'category_id', 'resolution_notes'] as $k) { if (isset($_POST[$k])) { $in[$k] = trim((string)$_POST[$k]); } }
        foreach (['asset_id', 'service_id', 'kb_article_id'] as $k) { if (isset($_POST[$k])) { $in[$k] = $_POST[$k] === '' ? null : (int)$_POST[$k]; } }
        if (isset($in['status']) && !isset(TICKET_STATUSES[$in['status']])) { unset($in['status']); }
        if (isset($in['priority']) && !isset(TICKET_PRIORITIES[$in['priority']])) { unset($in['priority']); }
        $this->result(TicketService::update((int)$t['id'], $in, (int)($_POST['version'] ?? 0)), 'Ticket updated.', '/tickets/' . $t['id']);
    }
    public function assign(string $id): void {
        $t = TicketService::loadVisible((int)$id); $a = (int)($_POST['assignee_id'] ?? 0) ?: null;
        $this->result(TicketService::assign((int)$t['id'], $a), $a ? 'Ticket assigned.' : 'Ticket unassigned.', '/tickets/' . $t['id']);
    }
    public function confirm(string $id): void {
        $t = TicketService::loadVisible((int)$id);
        $accept = ($_POST['decision'] ?? '') === 'accept';
        $this->result(TicketService::confirm($t, $accept, (int)($_POST['rating'] ?? 0), (string)($_POST['comment'] ?? '')), $accept ? 'Thanks — ticket closed.' : 'Ticket reopened for IT.', '/tickets/' . $t['id']);
    }
    public function attach(string $id): void {
        $t = TicketService::loadVisible((int)$id);
        $this->result(TicketService::attach((int)$t['id'], $_FILES['file'] ?? []), 'File attached.', '/tickets/' . $t['id']);
    }
    public function download(string $id): void {
        $a = Database::one('SELECT * FROM ticket_attachments WHERE id=?', [(int)$id]);
        if (!$a) { Response::abort(404); }
        $t = Database::one('SELECT * FROM tickets WHERE id=?', [$a['ticket_id']]);
        if (!$t || !TicketService::canView($t)) { Response::abort(404); } // IDOR guard
        Uploads::send($a['stored_name'], $a['mime_type'], $a['original_name']);
    }
}
