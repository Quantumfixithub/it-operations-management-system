<?php
namespace ITOMS;
class ReportController extends Controller {
    private function defs(): array {
        $days = max(1, min(365, (int)($_GET['days'] ?? 30)));
        return [
            'tickets' => ['Ticket statistics', 'Tickets by status, priority and category over the last ' . $days . ' days.', ['Category', 'Total', 'Open', 'Resolved/Closed', 'Critical'],
                'SELECT c.name, COUNT(*) total, SUM(t.status NOT IN ("resolved","closed")) open_n, SUM(t.status IN ("resolved","closed")) done, SUM(t.priority="critical") crit FROM tickets t JOIN ticket_categories c ON c.id=t.category_id WHERE t.created_at>=DATE_SUB(UTC_TIMESTAMP(), INTERVAL ' . $days . ' DAY) GROUP BY c.name ORDER BY total DESC', [], 'reports.view'],
            'workload' => ['Technician workload', 'Active and resolved tickets per technician.', ['Technician', 'Active', 'Resolved (period)', 'Avg satisfaction'],
                'SELECT u.full_name, SUM(t.status NOT IN ("resolved","closed")) active_n, SUM(t.status IN ("resolved","closed") AND t.resolved_at>=DATE_SUB(UTC_TIMESTAMP(), INTERVAL ' . $days . ' DAY)) done, ROUND(AVG(f.rating),1) rating FROM tickets t JOIN users u ON u.id=t.assignee_id LEFT JOIN ticket_feedback f ON f.ticket_id=t.id GROUP BY u.id ORDER BY active_n DESC', [], 'reports.view'],
            'resolution' => ['Resolution times', 'Average hours from creation to resolution, by priority.', ['Priority', 'Resolved tickets', 'Avg hours', 'SLA breached'],
                'SELECT t.priority, COUNT(*) n, ROUND(AVG(TIMESTAMPDIFF(MINUTE,t.created_at,t.resolved_at))/60,1) hrs, SUM(s.resolution_breached) breached FROM tickets t LEFT JOIN ticket_sla s ON s.ticket_id=t.id WHERE t.resolved_at IS NOT NULL AND t.resolved_at>=DATE_SUB(UTC_TIMESTAMP(), INTERVAL ' . $days . ' DAY) GROUP BY t.priority ORDER BY FIELD(t.priority,"critical","high","medium","low")', [], 'reports.view'],
            'inventory' => ['Asset inventory', 'All assets by category and status.', ['Category', 'Total', 'Available', 'Assigned', 'On loan', 'Maintenance', 'Damaged', 'Value'],
                'SELECT c.name, COUNT(*) n, SUM(a.status="available"), SUM(a.status="assigned"), SUM(a.status="on_loan"), SUM(a.status="under_maintenance"), SUM(a.status="damaged"), SUM(a.purchase_cost) FROM assets a JOIN asset_categories c ON c.id=a.category_id WHERE a.status<>"disposed" GROUP BY c.name ORDER BY n DESC', [], 'reports.view'],
            'assignments' => ['Asset assignments', 'Who currently holds which equipment.', ['Asset tag', 'Asset', 'Holder', 'Department', 'Status'],
                'SELECT a.asset_tag, a.name, u.full_name, d.name, a.status FROM assets a LEFT JOIN users u ON u.id=a.assigned_user_id LEFT JOIN departments d ON d.id=a.department_id WHERE a.status IN ("assigned","on_loan") ORDER BY u.full_name', [], 'reports.view'],
            'maintenance' => ['Asset maintenance', 'Maintenance and repair records.', ['Date', 'Asset tag', 'Asset', 'Type', 'Description', 'Cost'],
                'SELECT m.performed_on, a.asset_tag, a.name, m.kind, m.description, m.cost FROM asset_maintenance m JOIN assets a ON a.id=m.asset_id ORDER BY m.performed_on DESC LIMIT 500', [], 'reports.view'],
            'warranty' => ['Warranty expiry', 'Warranties ending within 90 days or already expired.', ['Expires', 'Asset tag', 'Asset', 'Vendor', 'Status'],
                'SELECT a.warranty_expiry, a.asset_tag, a.name, v.name, a.status FROM assets a LEFT JOIN asset_vendors v ON v.id=a.vendor_id WHERE a.warranty_expiry IS NOT NULL AND a.warranty_expiry<=DATE_ADD(UTC_DATE(), INTERVAL 90 DAY) AND a.status NOT IN ("disposed","retired") ORDER BY a.warranty_expiry', [], 'reports.view'],
            'loans' => ['Equipment borrowing', 'Loan requests in the period.', ['Reference', 'Borrower', 'Items', 'From', 'Due', 'Status'],
                'SELECT l.reference, u.full_name, (SELECT GROUP_CONCAT(a.name SEPARATOR ", ") FROM loan_items i JOIN assets a ON a.id=i.asset_id WHERE i.loan_id=l.id), l.needed_from, l.expected_return, l.status FROM loan_requests l JOIN users u ON u.id=l.requester_id WHERE l.created_at>=DATE_SUB(UTC_TIMESTAMP(), INTERVAL ' . $days . ' DAY) ORDER BY l.id DESC', [], 'reports.view'],
            'overdue' => ['Overdue equipment', 'Equipment not returned by the expected date.', ['Reference', 'Borrower', 'Items', 'Due', 'Days late'],
                'SELECT l.reference, u.full_name, (SELECT GROUP_CONCAT(a.name SEPARATOR ", ") FROM loan_items i JOIN assets a ON a.id=i.asset_id WHERE i.loan_id=l.id), l.expected_return, DATEDIFF(UTC_DATE(), l.expected_return) FROM loan_requests l JOIN users u ON u.id=l.requester_id WHERE l.status IN ("checked_out","overdue") AND l.expected_return<UTC_DATE() ORDER BY l.expected_return', [], 'reports.view'],
            'damage' => ['Equipment damage and loss', 'Items returned damaged or reported lost.', ['Returned', 'Asset tag', 'Asset', 'Report', 'Note', 'Borrower'],
                'SELECT l.returned_at, a.asset_tag, a.name, i.report, i.report_note, u.full_name FROM loan_items i JOIN loan_requests l ON l.id=i.loan_id JOIN assets a ON a.id=i.asset_id JOIN users u ON u.id=l.requester_id WHERE i.report<>"none" ORDER BY l.returned_at DESC', [], 'reports.view'],
            'uptime' => ['Website uptime', 'Availability computed from recorded checks in the last ' . $days . ' days. Checks are manual or externally reported; this is not continuous monitoring unless an external monitor feeds it.', ['Service', 'Checks recorded', 'Availability %', 'Avg response (ms)', 'Down checks'],
                'SELECT s.name, COUNT(c.id), ROUND(100*SUM(c.state<>"down")/NULLIF(COUNT(c.id),0),2), ROUND(AVG(c.response_ms)), SUM(c.state="down") FROM monitored_services s LEFT JOIN uptime_checks c ON c.service_id=s.id AND c.checked_at>=DATE_SUB(UTC_TIMESTAMP(), INTERVAL ' . $days . ' DAY) GROUP BY s.id ORDER BY s.name', [], 'reports.view'],
            'incidents' => ['Incident history', 'All recorded incidents.', ['Started', 'Service', 'Title', 'Severity', 'Status', 'Resolved'],
                'SELECT i.started_at, s.name, i.title, i.severity, i.status, i.resolved_at FROM incidents i JOIN monitored_services s ON s.id=i.service_id ORDER BY i.started_at DESC LIMIT 500', [], 'reports.view'],
            'activity' => ['User activity', 'Recent actions per user (from the audit log).', ['User', 'Actions (period)', 'Last action', 'Last seen'],
                'SELECT u.full_name, COUNT(a.id), MAX(a.action), MAX(a.created_at) FROM users u LEFT JOIN audit_logs a ON a.user_id=u.id AND a.created_at>=DATE_SUB(UTC_TIMESTAMP(), INTERVAL ' . $days . ' DAY) GROUP BY u.id ORDER BY COUNT(a.id) DESC', [], 'audit.view'],
        ];
    }
    public function index(): void { $this->view('reports/index', ['defs' => $this->defs()]); }
    public function show(string $name): void {
        $defs = $this->defs(); if (!isset($defs[$name])) { Response::abort(404, 'Unknown report.'); }
        [$title, $desc, $cols, $sql, $p, $perm] = $defs[$name]; PermissionMiddleware::handle($perm);
        $rows = array_map('array_values', Database::all($sql, $p));
        if (($_GET['format'] ?? '') === 'csv') { AuditService::log('export.report', 'report', $name, count($rows) . ' rows'); Response::csv("itoms-$name-" . gmdate('Ymd') . '.csv', $cols, $rows); }
        $this->view('reports/show', ['name' => $name, 'title' => $title, 'desc' => $desc, 'cols' => $cols, 'rows' => $rows, 'days' => max(1, min(365, (int)($_GET['days'] ?? 30)))]);
    }
    public function audit(): void {
        $w = ['1=1']; $p = []; if ($this->in('q') !== '') { $w[] = '(a.action LIKE ? OR a.detail LIKE ? OR u.full_name LIKE ?)'; $l = '%' . addcslashes($this->in('q'), '%_') . '%'; array_push($p, $l, $l, $l); }
        $where = implode(' AND ', $w); $pg = paginate((int)Database::val("SELECT COUNT(*) FROM audit_logs a LEFT JOIN users u ON u.id=a.user_id WHERE $where", $p), $this->page(), 40);
        $this->view('reports/audit', ['rows' => Database::all("SELECT a.*, u.full_name FROM audit_logs a LEFT JOIN users u ON u.id=a.user_id WHERE $where ORDER BY a.id DESC LIMIT {$pg['per']} OFFSET {$pg['offset']}", $p), 'pg' => $pg]);
    }
}
