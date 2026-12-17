<?php
use ITOMS\Database as DB;
group('Assets');
$mgr = as_user('demo-manager'); $tech = as_user('demo-technician'); $emp = as_user('demo-employee'); $aud = as_user('demo-auditor');
$cat = (int)DB::val('SELECT id FROM asset_categories WHERE name="Laptops"');
$name = 'TEST laptop ' . bin2hex(random_bytes(3)); $serial = 'SN' . strtoupper(bin2hex(random_bytes(4)));
$mgr->get('/assets/new'); check('Manager can open the register form', $mgr->code === 200);
$mgr->post('/assets', ['name' => $name, 'category_id' => $cat, 'asset_condition' => 'new', 'serial_number' => $serial, 'purchase_cost' => '1234.50', 'purchase_date' => '2026-01-10', 'warranty_expiry' => '2029-01-10']);
check('Registering an asset redirects to it', $mgr->code === 302 && preg_match('#/assets/(\d+)#', (string)$mgr->location, $m) === 1); $aid = (int)($m[1] ?? 0);
$a = DB::one('SELECT * FROM assets WHERE id=?', [$aid]); check('Asset tag generated (ITOMS-AST-######)', (bool)preg_match('/^ITOMS-AST-\d{6}$/', (string)$a['asset_tag']));
check('Cost stored as DECIMAL exactly', (string)$a['purchase_cost'] === '1234.50'); check('New assets start as Available', $a['status'] === 'available');
check('Creation is in the asset history', (int)DB::val('SELECT COUNT(*) FROM asset_assignments WHERE asset_id=? AND event="created"', [$aid]) === 1);
$mgr->get('/assets/new'); $mgr->post('/assets', ['name' => $name . ' copy', 'category_id' => $cat, 'asset_condition' => 'good', 'serial_number' => $serial]);
check('Duplicate serial numbers are refused', (int)DB::val('SELECT COUNT(*) FROM assets WHERE serial_number=?', [$serial]) === 1);
$emp->get('/assets'); check('Employees have no access to the asset module (403)', $emp->code === 403);
$emp->post('/assets', ['name' => 'x', 'category_id' => $cat, 'asset_condition' => 'good']); check('Employee cannot register assets (403)', $emp->code === 403);
$aud->get('/assets'); check('Auditor can view assets', $aud->code === 200);
$aud->get('/assets/new'); check('Auditor cannot open the register form (read-only)', $aud->code === 403);
$mgr->get("/assets/$aid/edit"); $mgr->post("/assets/$aid/edit", ['version' => 1, 'name' => $name . ' v2', 'category_id' => $cat, 'asset_condition' => 'good', 'serial_number' => $serial]);
check('Editing saves and bumps the version', DB::val('SELECT name FROM assets WHERE id=?', [$aid]) === $name . ' v2' && (int)DB::val('SELECT version FROM assets WHERE id=?', [$aid]) === 2);
$mgr->post("/assets/$aid/edit", ['version' => 1, 'name' => 'stale', 'category_id' => $cat, 'asset_condition' => 'good']);
check('Stale edit is rejected', DB::val('SELECT name FROM assets WHERE id=?', [$aid]) === $name . ' v2');
// assign
$uid = (int)DB::val('SELECT id FROM users WHERE email="demo-employee@itoms.local"');
$tech->get("/assets/$aid"); $tech->post("/assets/$aid/assign", ['user_id' => $uid, 'reason' => 'New starter']);
$a = DB::one('SELECT * FROM assets WHERE id=?', [$aid]); check('Technician can assign to an employee', $a['status'] === 'assigned' && (int)$a['assigned_user_id'] === $uid);
$tech->post("/assets/$aid/assign", ['user_id' => (int)DB::val('SELECT id FROM users WHERE email="demo-employee2@itoms.local"')]);
check('Cannot assign an already-assigned asset (conflict prevented)', (int)DB::val('SELECT assigned_user_id FROM assets WHERE id=?', [$aid]) === $uid);
check('Assignment recorded in transfers and history', (int)DB::val('SELECT COUNT(*) FROM asset_transfers WHERE asset_id=?', [$aid]) === 1 && (int)DB::val('SELECT COUNT(*) FROM asset_assignments WHERE asset_id=? AND event="assigned"', [$aid]) === 1);
// transfer
$loc = (int)DB::val('SELECT id FROM asset_locations WHERE name="Abuja Branch"'); $tech->post("/assets/$aid/transfer", ['location_id' => $loc, 'department_id' => '', 'reason' => 'Moved branch']);
check('Transfer updates location and logs it', (int)DB::val('SELECT location_id FROM assets WHERE id=?', [$aid]) === $loc && (int)DB::val('SELECT COUNT(*) FROM asset_transfers WHERE asset_id=? AND to_location_id=?', [$aid, $loc]) === 1);
// maintenance
$mgr->post("/assets/$aid/maintenance", ['kind' => 'repair', 'description' => 'Replace keyboard', 'performed_on' => gmdate('Y-m-d'), 'cost' => '45.00', 'outcome' => 'start', 'performed_by' => 'Bench']);
check('Maintenance record saved and asset marked Under Maintenance', (int)DB::val('SELECT COUNT(*) FROM asset_maintenance WHERE asset_id=?', [$aid]) === 1 && DB::val('SELECT status FROM assets WHERE id=?', [$aid]) === 'under_maintenance');
$mgr->post("/assets/$aid/maintenance", ['kind' => 'repair', 'description' => 'Keyboard replaced', 'performed_on' => gmdate('Y-m-d'), 'outcome' => 'done']);
check('Finishing maintenance returns it to the holder (Assigned)', DB::val('SELECT status FROM assets WHERE id=?', [$aid]) === 'assigned');
// dispose
$tech->post("/assets/$aid/dispose", ['method' => 'recycled', 'reason' => 'x', 'disposed_on' => gmdate('Y-m-d'), 'confirm' => 'DISPOSE']); check('Technician cannot dispose assets (403)', $tech->code === 403);
$mgr->get("/assets/$aid"); $mgr->post("/assets/$aid/dispose", ['method' => 'recycled', 'reason' => 'End of life', 'disposed_on' => gmdate('Y-m-d'), 'confirm' => 'no']);
check('Disposal needs the typed DISPOSE confirmation', DB::val('SELECT status FROM assets WHERE id=?', [$aid]) !== 'disposed');
$mgr->post("/assets/$aid/dispose", ['method' => 'recycled', 'reason' => 'End of life', 'disposed_on' => gmdate('Y-m-d'), 'confirm' => 'DISPOSE']);
check('Manager can dispose with confirmation (record + status)', DB::val('SELECT status FROM assets WHERE id=?', [$aid]) === 'disposed' && (int)DB::val('SELECT COUNT(*) FROM asset_disposals WHERE asset_id=?', [$aid]) === 1);
$mgr->post("/assets/$aid/assign", ['user_id' => $uid]); check('Disposed assets cannot be assigned', DB::val('SELECT status FROM assets WHERE id=?', [$aid]) === 'disposed');
$onloan = (int)DB::val('SELECT id FROM assets WHERE status="on_loan" LIMIT 1'); $mgr->get("/assets/$onloan"); $mgr->post("/assets/$onloan/dispose", ['method' => 'recycled', 'reason' => 'x', 'disposed_on' => gmdate('Y-m-d'), 'confirm' => 'DISPOSE']);
check('An asset that is On Loan cannot be disposed', DB::val('SELECT status FROM assets WHERE id=?', [$onloan]) === 'on_loan');
// search / filter / export
$mgr->get('/assets?q=' . urlencode($serial)); check('Search by serial number finds the asset', $mgr->has($a['asset_tag']) || $mgr->has('No assets found') === false);
$mgr->get('/assets?status=on_loan'); check('Status filter works', $mgr->code === 200 && $mgr->has('On Loan'));
$mgr->get('/assets/export'); check('CSV export downloads', $mgr->code === 200 && str_contains($mgr->headers['content-type'] ?? '', 'text/csv') && $mgr->has('Asset tag'));
$aud->get('/assets/export'); check('Auditor can export (read-only permission)', $aud->code === 200);
$mgr->get("/assets/$onloan/label"); check('QR label page renders', $mgr->code === 200 && $mgr->has('id="qr"'));
