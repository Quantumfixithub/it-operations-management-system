<?php
namespace ITOMS;
class AssetController extends Controller {
    private function refs(): array {
        return ['cats' => Database::all('SELECT id,name FROM asset_categories ORDER BY name'), 'locs' => Database::all('SELECT id,name FROM asset_locations ORDER BY name'),
            'vendors' => Database::all('SELECT id,name FROM asset_vendors ORDER BY name'), 'depts' => Database::all('SELECT id,name FROM departments ORDER BY name'),
            'users' => Database::all('SELECT id, full_name name FROM users WHERE status="active" ORDER BY full_name')];
    }
    private function filter(): array {
        $w = ['1=1']; $p = []; $q = $this->in('q');
        if ($q !== '') { $w[] = '(a.name LIKE ? OR a.asset_tag LIKE ? OR a.serial_number LIKE ? OR a.model LIKE ? OR a.manufacturer LIKE ?)'; $l = '%' . addcslashes($q, '%_') . '%'; array_push($p, $l, $l, $l, $l, $l); }
        if (isset(ASSET_STATUSES[$this->in('status')])) { $w[] = 'a.status=?'; $p[] = $this->in('status'); }
        if ($this->in('category') !== '') { $w[] = 'a.category_id=?'; $p[] = (int)$this->in('category'); }
        if ($this->in('location') !== '') { $w[] = 'a.location_id=?'; $p[] = (int)$this->in('location'); }
        return [implode(' AND ', $w), $p];
    }
    private const FROM = 'FROM assets a JOIN asset_categories c ON c.id=a.category_id LEFT JOIN asset_locations l ON l.id=a.location_id LEFT JOIN users u ON u.id=a.assigned_user_id LEFT JOIN departments d ON d.id=a.department_id';
    public function index(): void {
        [$w, $p] = $this->filter();
        $pg = paginate((int)Database::val('SELECT COUNT(*) ' . self::FROM . " WHERE $w", $p), $this->page());
        $rows = Database::all('SELECT a.id,a.asset_tag,a.name,a.status,a.asset_condition,a.warranty_expiry,a.serial_number,c.name category,l.name location,u.full_name holder ' . self::FROM . " WHERE $w ORDER BY a.id DESC LIMIT {$pg['per']} OFFSET {$pg['offset']}", $p);
        $this->view('assets/index', ['rows' => $rows, 'pg' => $pg] + $this->refs());
    }
    public function export(): void {
        [$w, $p] = $this->filter();
        $rows = Database::all('SELECT a.asset_tag,a.name,c.name category,a.serial_number,a.manufacturer,a.model,a.status,a.asset_condition,l.name location,d.name department,u.full_name holder,a.purchase_date,a.purchase_cost,a.warranty_expiry ' . self::FROM . " WHERE $w ORDER BY a.asset_tag", $p);
        AuditService::log('export.assets', 'asset', null, count($rows) . ' rows');
        Response::csv('assets-' . gmdate('Ymd') . '.csv', ['Asset tag', 'Name', 'Category', 'Serial', 'Manufacturer', 'Model', 'Status', 'Condition', 'Location', 'Department', 'Assigned to', 'Purchase date', 'Purchase cost', 'Warranty expiry'], array_map('array_values', $rows));
    }
    public function create(): void { $this->view('assets/form', ['a' => null] + $this->refs()); }
    private function rules(): array { return ['name' => 'required|max:160', 'category_id' => 'required|int', 'serial_number' => 'max:120', 'manufacturer' => 'max:120', 'model' => 'max:120', 'purchase_date' => 'date', 'purchase_cost' => 'decimal', 'warranty_expiry' => 'date', 'asset_condition' => 'required|in:new,good,fair,poor,broken', 'notes' => 'max:2000']; }
    private function fk(array $d): array { foreach (['vendor_id', 'location_id', 'department_id'] as $k) { $d[$k] = !empty($_POST[$k]) ? (int)$_POST[$k] : null; } foreach (['serial_number', 'manufacturer', 'model', 'purchase_date', 'purchase_cost', 'warranty_expiry', 'notes'] as $k) { $d[$k] ??= ''; } return $d; }
    public function store(): void {
        $d = $this->fk($this->validate($this->rules(), '/assets/new'));
        if ($d['serial_number'] && Database::val('SELECT 1 FROM assets WHERE serial_number=?', [$d['serial_number']])) { $_SESSION['_old'] = $_POST; flash('error', 'An asset with that serial number already exists.'); Response::redirect('/assets/new'); }
        $id = AssetService::create($d); flash('success', 'Asset registered.'); Response::redirect("/assets/$id");
    }
    public function show(string $id): void {
        $a = Database::one('SELECT a.*, c.name category, c.loanable, l.name location, v.name vendor, d.name department, u.full_name holder ' . self::FROM . ' LEFT JOIN asset_vendors v ON v.id=a.vendor_id WHERE a.id=?', [(int)$id]);
        if (!$a) { Response::abort(404, 'Asset not found.'); }
        $this->view('assets/show', ['a' => $a,
            'events' => Database::all('SELECT e.*, u.full_name who, t.full_name subject_user FROM asset_assignments e LEFT JOIN users u ON u.id=e.actor_id LEFT JOIN users t ON t.id=e.user_id WHERE e.asset_id=? ORDER BY e.id DESC LIMIT 60', [$a['id']]),
            'maint' => Database::all('SELECT * FROM asset_maintenance WHERE asset_id=? ORDER BY performed_on DESC, id DESC', [$a['id']]),
            'tickets' => Auth::can('tickets.view_all') ? Database::all('SELECT id, reference, subject, status FROM tickets WHERE asset_id=? ORDER BY id DESC LIMIT 10', [$a['id']]) : [],
            'disposal' => Database::one('SELECT * FROM asset_disposals WHERE asset_id=?', [$a['id']])] + $this->refs());
    }
    public function edit(string $id): void { $a = Asset::findOrFail((int)$id); $this->view('assets/form', ['a' => $a] + $this->refs()); }
    public function update(string $id): void {
        $a = Asset::findOrFail((int)$id); $d = $this->fk($this->validate($this->rules(), "/assets/$id/edit"));
        if ($d['serial_number'] && Database::val('SELECT 1 FROM assets WHERE serial_number=? AND id<>?', [$d['serial_number'], $a['id']])) { flash('error', 'Another asset already uses that serial number.'); Response::redirect("/assets/$id/edit"); }
        $this->result(AssetService::update((int)$a['id'], $d, (int)($_POST['version'] ?? 0)), 'Asset updated.', "/assets/$id");
    }
    public function assign(string $id): void { $u = (int)($_POST['user_id'] ?? 0) ?: null; $this->result(AssetService::assign((int)$id, $u, trim((string)($_POST['reason'] ?? '')) ?: null), $u ? 'Asset assigned.' : 'Asset released.', "/assets/$id"); }
    public function transfer(string $id): void { $this->result(AssetService::transfer((int)$id, ['location_id' => (int)($_POST['location_id'] ?? 0), 'department_id' => (int)($_POST['department_id'] ?? 0), 'reason' => trim((string)($_POST['reason'] ?? ''))]), 'Transfer recorded.', "/assets/$id"); }
    public function maintenance(string $id): void {
        $d = $this->validate(['kind' => 'required|in:maintenance,repair', 'description' => 'required|max:1000', 'cost' => 'decimal', 'performed_on' => 'required|date', 'performed_by' => 'max:150', 'outcome' => 'required|in:log,start,done,damaged'], "/assets/$id");
        $d += ['cost' => '', 'performed_by' => '']; $this->result(AssetService::maintenance((int)$id, $d), 'Maintenance recorded.', "/assets/$id");
    }
    public function dispose(string $id): void {
        $d = $this->validate(['method' => 'required|in:recycled,sold,donated,destroyed,returned_to_vendor', 'reason' => 'required|max:255', 'proceeds' => 'decimal', 'disposed_on' => 'required|date'], "/assets/$id");
        $d += ['proceeds' => '']; if (($_POST['confirm'] ?? '') !== 'DISPOSE') { flash('error', 'Type DISPOSE to confirm.'); Response::redirect("/assets/$id"); }
        $this->result(AssetService::dispose((int)$id, $d), 'Asset disposed.', "/assets/$id");
    }
    public function label(string $id): void { $a = Asset::findOrFail((int)$id); $this->view('assets/label', ['a' => $a], 'bare'); }
}
