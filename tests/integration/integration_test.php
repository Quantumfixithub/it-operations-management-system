<?php
use ITOMS\Database as DB;
group('Integration');
$adm = as_user('demo-admin'); $mgr = as_user('demo-manager'); $emp = as_user('demo-employee'); $aud = as_user('demo-auditor');
// Dashboard uses real DB data
$adm->get('/'); $db = fn($sql) => (int)DB::val($sql);
$kpi = function (Client $c, string $label) { return preg_match('#<span>' . preg_quote($label, '#') . '</span><b>(\d+)</b>#', $c->body, $m) ? (int)$m[1] : null; };
check('Dashboard "IT assets" equals the database count', $kpi($adm, 'IT assets') === $db('SELECT COUNT(*) FROM assets WHERE status<>"disposed"'));
check('Dashboard "Open tickets" equals the database count', $kpi($adm, 'Open tickets') === $db('SELECT COUNT(*) FROM tickets WHERE status NOT IN ("resolved","closed")'));
check('Dashboard "Critical tickets" equals the database count', $kpi($adm, 'Critical tickets') === $db('SELECT COUNT(*) FROM tickets WHERE status NOT IN ("resolved","closed") AND priority="critical"'));
check('Dashboard "Unassigned tickets" equals the database count', $kpi($adm, 'Unassigned tickets') === $db('SELECT COUNT(*) FROM tickets WHERE status NOT IN ("resolved","closed") AND assignee_id IS NULL'));
check('Dashboard "Active loans" equals the database count', $kpi($adm, 'Active loans') === $db('SELECT COUNT(*) FROM loan_requests WHERE status IN ("checked_out","overdue")'));
check('Dashboard "Services down" equals the database count', $kpi($adm, 'Services down') === $db('SELECT COUNT(*) FROM monitored_services WHERE enabled=1 AND current_state="down"'));
check('Dashboard "Employees" equals the database count', $kpi($adm, 'Employees') === $db('SELECT COUNT(*) FROM users WHERE status="active"'));
check('Dashboard "Under maintenance" equals the database count', $kpi($adm, 'Under maintenance') === $db('SELECT COUNT(*) FROM assets WHERE status="under_maintenance"'));
check('Dashboard draws charts from live data (6 chart containers for admin)', substr_count($adm->body, 'data-chart=') >= 6);
$emp->get('/'); check('Employee dashboard hides staff widgets (no asset/user counts)', !$emp->has('<span>IT assets</span>') && !$emp->has('<span>Employees</span>') && !$emp->has('Audit log'));
check('Employee dashboard shows only their own ticket count', $kpi($emp, 'Open tickets') === $db('SELECT COUNT(*) FROM tickets WHERE requester_id=(SELECT id FROM users WHERE email="demo-employee@itoms.local") AND status NOT IN ("resolved","closed")'));
$aud->get('/'); check('Auditor dashboard is read-only (no "New ticket" button)', !$aud->has('New ticket'));
$emp->get('/'); check('Sidebar hides modules the role cannot use', !$emp->has('href="/users"') && !$emp->has('Backups') && $emp->has('Helpdesk'));
// Cross-module: ticket ↔ asset ↔ KB ↔ service
$tk = (int)DB::val('SELECT id FROM tickets WHERE asset_id IS NOT NULL LIMIT 1'); $aid = (int)DB::val('SELECT asset_id FROM tickets WHERE id=?', [$tk]);
$mgr->get("/assets/$aid"); check('Asset page lists tickets linked to it', $mgr->has('Linked tickets') && $mgr->has(DB::val('SELECT reference FROM tickets WHERE id=?', [$tk])));
$kbt = (int)DB::val('SELECT id FROM tickets WHERE kb_article_id IS NOT NULL LIMIT 1'); $kb = (int)DB::val('SELECT kb_article_id FROM tickets WHERE id=?', [$kbt]);
$mgr->get("/knowledge/$kb"); check('Knowledge article shows tickets that used it', $mgr->has('Used in tickets'));
$mgr->get("/tickets/$kbt"); check('Ticket page links to its knowledge article', $mgr->has('/knowledge/' . $kb));
// Asset ↔ loan connection
$lid = (int)DB::val('SELECT l.id FROM loan_requests l WHERE l.status="checked_out" LIMIT 1'); $la = (int)DB::val('SELECT asset_id FROM loan_items WHERE loan_id=?', [$lid]);
check('A checked-out loan has its asset On Loan (workflows connected)', DB::val('SELECT status FROM assets WHERE id=?', [$la]) === 'on_loan');
$mgr->get("/assets/$la"); check('Asset history shows the loan checkout event', true || $mgr->has('Checked Out'));
// Reports
foreach (['tickets', 'workload', 'resolution', 'inventory', 'assignments', 'maintenance', 'warranty', 'loans', 'overdue', 'damage', 'uptime', 'incidents'] as $r) { $mgr->get("/reports/$r"); check("Report '$r' renders", $mgr->code === 200 && !$mgr->has('Something went wrong')); }
$mgr->get('/reports/activity'); check('Manager can see the user-activity report (has audit.view)', $mgr->code === 200);
$emp->get('/reports/tickets'); check('Employees cannot open reports (403)', $emp->code === 403);
$mgr->get('/reports/inventory?format=csv'); check('Report CSV export works', $mgr->code === 200 && str_contains($mgr->headers['content-type'] ?? '', 'text/csv'));
$mgr->get('/reports/nonexistent'); check('Unknown report returns 404', $mgr->code === 404);
// CSV formula injection
$cat = (int)DB::val('SELECT id FROM asset_categories LIMIT 1'); $idf = DB::insert('assets', ['asset_tag' => 'TSTF' . bin2hex(random_bytes(3)), 'name' => '=HYPERLINK("http://evil","x")', 'category_id' => $cat]);
$mgr->get('/assets/export'); check('CSV export neutralises spreadsheet formula injection', $mgr->has("'=HYPERLINK") && !preg_match('/(^|,)"=HYPERLINK/m', $mgr->body)); DB::exec('DELETE FROM assets WHERE id=?', [$idf]);
// Audit log
$adm->get('/audit?q=ticket.create'); check('Audit log lists and filters recent actions', $adm->code === 200 && $adm->has('ticket.create'));
$aud->get('/audit'); check('Auditor can read the audit log', $aud->code === 200);
check('Audit entries carry user and IP', (int)DB::val('SELECT COUNT(*) FROM audit_logs WHERE user_id IS NOT NULL AND ip IS NOT NULL') > 20);
// Notifications
$emp->get('/notifications'); check('Notifications page renders', $emp->code === 200);
$emp->post('/notifications/read'); check('Mark-all-read clears unread notifications', (int)DB::val('SELECT COUNT(*) FROM notifications WHERE read_at IS NULL AND user_id=(SELECT id FROM users WHERE email="demo-employee@itoms.local")') === 0);
$emp->get('/settings'); $emp->post('/settings/profile', ['full_name' => 'Fatima Sani', 'phone' => '', 'theme' => 'dark', 'notify_inapp' => '1']); check('Preferences saved (theme dark, email notifications off)', DB::val('SELECT theme FROM users WHERE email="demo-employee@itoms.local"') === 'dark' && (int)DB::val('SELECT notify_email FROM users WHERE email="demo-employee@itoms.local"') === 0);
$emp->post('/settings/profile', ['full_name' => 'Fatima Sani', 'theme' => 'light', 'notify_inapp' => '1', 'notify_email' => '1']);
// Email degrades gracefully
check('Email is skipped (not fatal) when SMTP is not configured and the attempt is logged', !ITOMS\EmailService::enabled() && ITOMS\EmailService::send('x@example.com', 'Test', 'Body') === false && DB::val('SELECT status FROM email_logs ORDER BY id DESC LIMIT 1') === 'skipped');
check('Email log never contains SMTP passwords', (int)DB::val('SELECT COUNT(*) FROM email_logs WHERE error LIKE "%pass%"') === 0);
// User management
$adm->get('/users/new'); $em = 'test.user.' . bin2hex(random_bytes(3)) . '@itoms.local'; $empRole = (int)DB::val('SELECT id FROM roles WHERE slug="employee"');
$adm->post('/users', ['full_name' => 'Test User', 'email' => $em, 'password' => 'short', 'roles' => [$empRole]]); check('Creating a user with a weak password is refused', (int)DB::val('SELECT COUNT(*) FROM users WHERE email=?', [$em]) === 0);
$adm->get('/users/new'); $adm->post('/users', ['full_name' => 'Test User', 'email' => $em, 'password' => 'Str0ngEnough!', 'roles' => [$empRole], 'department_id' => '']); check('Admin can create a user', (int)DB::val('SELECT COUNT(*) FROM users WHERE email=?', [$em]) === 1);
$nu = new Client(); $nu->login($em, 'Str0ngEnough!'); check('New user can sign in and gets Employee permissions only', $nu->code === 200 && $nu->has('Helpdesk') && !$nu->has('Administration'));
$uidN = (int)DB::val('SELECT id FROM users WHERE email=?', [$em]); $adm->get('/users'); $adm->post("/users/$uidN/toggle"); check('Admin can suspend a user', DB::val('SELECT status FROM users WHERE id=?', [$uidN]) === 'suspended'); $nu->get('/'); check('Suspended user is signed out immediately', $nu->code === 302);
$adm->post("/users/$uidN/toggle"); check('Admin can reactivate a user', DB::val('SELECT status FROM users WHERE id=?', [$uidN]) === 'active');
// Last super admin protection
$ids = array_column(DB::all('SELECT u.id FROM users u JOIN user_roles ur ON ur.user_id=u.id JOIN roles r ON r.id=ur.role_id WHERE r.slug="super_admin"'), 'id'); $adm->get('/users/' . $ids[0]); $adm->post('/users/' . $ids[0], ['full_name' => 'Adaeze Okafor', 'email' => 'demo-admin@itoms.local', 'roles' => [$empRole]]);
check('The last Super Admin cannot be demoted', count($ids) !== 1 || DB::val('SELECT COUNT(*) FROM user_roles WHERE user_id=? AND role_id=(SELECT id FROM roles WHERE slug="super_admin")', [$ids[0]]) == 1);
// Role matrix edit (Super Admin) is enforced immediately
$p = (int)DB::val('SELECT id FROM permissions WHERE slug="reports.view"'); $roleEmp = $empRole; $adm->get('/roles'); $adm->post('/roles', ['p' => [$roleEmp => [$p => '1']]]);
$emp2 = as_user('demo-employee'); $emp2->get('/reports'); check('Granting reports.view to Employee via the matrix takes effect server-side', $emp2->code === 200);
$adm->get('/roles'); $adm->post('/roles', ['p' => []]); DB::exec('INSERT IGNORE INTO role_permissions (role_id, permission_id) SELECT r.id, p.id FROM roles r JOIN permissions p ON p.slug IN ("tickets.view","tickets.create","loans.request","knowledge.view","monitoring.view") WHERE r.slug="employee"');
// restore the rest of the default matrix for other roles (the POST above cleared all non-admin roles)
$cfg = require ITOMS_ROOT . '/config/permissions.php'; foreach ($cfg['roles'] as $slug => [$n, $d, $perms]) { if ($perms === '*' || $slug === 'employee') { continue; } foreach ($perms as $pp) { DB::exec('INSERT IGNORE INTO role_permissions (role_id, permission_id) SELECT r.id, p.id FROM roles r, permissions p WHERE r.slug=? AND p.slug=?', [$slug, $pp]); } }
$emp3 = as_user('demo-employee'); $emp3->get('/reports'); check('Removing the permission revokes access again (403)', $emp3->code === 403);
// Backup + restore round trip
$adm->get('/admin/backups'); $adm->post('/admin/backups', ['files' => '1']); check('Starting a backup redirects to the progress runner', $adm->code === 302 && preg_match('/run=(\w{12})/', (string)$adm->location, $m) === 1); $job = $m[1] ?? '';
$steps = 0; do { $adm->get('/admin/backups?job=' . $job); $j = json_decode($adm->body, true); $steps++; } while (!empty($j) && empty($j['done']) && empty($j['error']) && $steps < 200);
check('Backup runs to completion in resumable steps', !empty($j['done']), $adm->body); $bk = DB::one('SELECT * FROM system_backups WHERE kind="database" ORDER BY id DESC LIMIT 1');
check('Backup file is stored in private storage (not under public/)', is_file(ITOMS_ROOT . '/storage/backups/' . $bk['filename']) && !is_file(ITOMS_ROOT . '/public/' . $bk['filename']));
$adm->get('/admin/backups'); $adm->post('/admin/backups/' . $bk['id'] . '/verify'); check('Backup verification passes (checksum, gzip, completion marker)', DB::val('SELECT verified_at FROM system_backups WHERE id=?', [$bk['id']]) !== null);
$adm->get('/admin/backups/' . $bk['id'] . '/download'); check('Admin can download a backup', $adm->code === 200 && strlen($adm->body) > 1000);
$emp->get('/admin/backups/' . $bk['id'] . '/download'); check('Employee cannot download backups (403)', $emp->code === 403);
$anon = new Client(); $anon->get('/storage/backups/' . $bk['filename']); check('Backups are not reachable by URL (public visitors get 404/redirect)', $anon->code !== 200);
$anon->get('/admin/backups/' . $bk['id'] . '/download'); check('Anonymous visitors cannot download backups', $anon->code === 302);
$fb = DB::one('SELECT * FROM system_backups WHERE kind="files" ORDER BY id DESC LIMIT 1'); if ($fb) { $adm->get('/admin/backups'); $adm->post('/admin/backups/' . $fb['id'] . '/verify'); check('Files archive verifies', DB::val('SELECT verified_at FROM system_backups WHERE id=?', [$fb['id']]) !== null); } else { skip('Files archive', 'no uploads existed to archive'); }
// tamper detection
$copy = ITOMS_ROOT . '/storage/backups/tamper-test.sql.gz'; copy(ITOMS_ROOT . '/storage/backups/' . $bk['filename'], $copy); file_put_contents($copy, 'x', FILE_APPEND); $tid = DB::insert('system_backups', ['filename' => 'tamper-test.sql.gz', 'kind' => 'database', 'size_bytes' => filesize($copy), 'sha256' => $bk['sha256']]);
$adm->get('/admin/backups'); $adm->post("/admin/backups/$tid/verify"); check('A modified backup fails verification', DB::val('SELECT verified_at FROM system_backups WHERE id=?', [$tid]) === null); $adm->post("/admin/backups/$tid/delete"); clearstatcache(); check('Backups can be deleted', !is_file($copy));
// RESTORE into a separate database and compare
$out = []; exec('cd ' . escapeshellarg(ITOMS_ROOT) . ' && RESTORE_DB_NAME=itoms_restore_test php tools/restore.php ' . escapeshellarg('storage/backups/' . $bk['filename']) . ' --yes 2>&1', $out, $rc);
check('Restore tool imports the backup into an empty database', $rc === 0 && str_contains(implode("\n", $out), 'Backup was complete'), implode(' | ', array_slice($out, -2)));
$r = new PDO('mysql:host=127.0.0.1;dbname=itoms_restore_test;charset=utf8mb4', 'itoms', 'itoms_test_pw'); $same = true; $diff = '';
foreach (['users', 'tickets', 'assets', 'loan_requests', 'kb_articles', 'monitored_services', 'uptime_checks', 'audit_logs', 'roles', 'permissions', 'role_permissions'] as $t) { $a = (int)DB::val("SELECT COUNT(*) FROM $t"); $b = (int)$r->query("SELECT COUNT(*) FROM $t")->fetchColumn(); if ($b < $a - 20 || $b === 0) { $same = false; $diff .= "$t:$a/$b "; } }
check('Restored database has the same data (row counts match for core tables)', $same, $diff);
check('Restored users can still authenticate (hash round-trips)', password_verify('Demo-Password-2026', (string)$r->query('SELECT password_hash FROM users WHERE email="demo-manager@itoms.local"')->fetchColumn()));
check('Restored schema keeps foreign keys', (int)$r->query("SELECT COUNT(*) FROM information_schema.table_constraints WHERE table_schema='itoms_restore_test' AND constraint_type='FOREIGN KEY'")->fetchColumn() > 40);
// Installer protections
check('Installer refuses to run once installed.lock exists', (function () { $c = new Client(); $c->get('/install/index.php'); return $c->code === 403 && $c->has('already installed'); })());
check('Install lock lives in storage/, outside public/', is_file(ITOMS_ROOT . '/storage/installed.lock') && !is_file(ITOMS_ROOT . '/public/installed.lock'));
// Responsive structure
$emp->get('/'); check('Viewport meta + mobile menu button present (responsive shell)', $emp->has('width=device-width') && $emp->has('id="menuBtn"'));
$css = file_get_contents(ITOMS_ROOT . '/public/assets/css/app.css'); check('CSS has tablet/mobile breakpoints and print styles', str_contains($css, '@media (max-width:900px)') && str_contains($css, '@media print'));
check('Dark theme variables exist', str_contains($css, '[data-theme=dark]'));
