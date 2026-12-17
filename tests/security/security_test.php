<?php
use ITOMS\Database as DB;
group('Security');
$emp = as_user('demo-employee'); $mgr = as_user('demo-manager'); $adm = as_user('demo-admin'); $aud = as_user('demo-auditor'); $tech = as_user('demo-technician');
// SQL injection
$payloads = ["' OR '1'='1", "'; DROP TABLE users; --", "\" OR 1=1 --", "1) UNION SELECT password_hash,2,3 FROM users --", "%' OR 1=1 #"];
foreach (['/tickets?q=', '/assets?q=', '/knowledge?q=', '/users?q=', '/loans?q=', '/audit?q='] as $path) {
    $c = in_array($path, ['/users?q=', '/audit?q=']) ? $adm : $mgr; $leak = false; $err = false;
    foreach ($payloads as $p) { $c->get($path . urlencode($p)); if ($c->code >= 500) { $err = true; } if (str_contains($c->body, '$argon2') || str_contains($c->body, '$2y$')) { $leak = true; } }
    check("SQL injection payloads in $path... cause no error and leak nothing", !$err && !$leak);
}
check('users table still exists after injection attempts', (int)DB::val('SELECT COUNT(*) FROM users') > 5);
$mgr->get('/tickets?status=' . urlencode("open' OR 1=1")); check('Injection through enum filter is ignored safely', $mgr->code === 200);
$mgr->get('/assets?category=' . urlencode("1 OR 1=1")); check('Injection through numeric filter is cast safely', $mgr->code === 200);
// XSS reflected
$x = '"><script>alert(1)</script>'; $mgr->get('/tickets?q=' . urlencode($x)); check('Reflected XSS in search box is escaped', !$mgr->has($x) && $mgr->has('&quot;&gt;&lt;script&gt;'));
$mgr->get('/assets?q=' . urlencode($x)); check('Reflected XSS escaped on assets', !$mgr->has('<script>alert(1)'));
$emp->get('/tickets/new'); $cat = (int)DB::val('SELECT id FROM ticket_categories LIMIT 1');
$emp->post('/tickets', ['subject' => '<img src=x onerror=alert(1)>', 'description' => '<svg onload=alert(1)>', 'category_id' => $cat, 'priority' => 'low']); preg_match('#/tickets/(\d+)#', (string)$emp->location, $m); $emp->get('/tickets/' . $m[1]);
check('Stored XSS in ticket subject/description is escaped', !$emp->has('<img src=x') && !$emp->has('<svg onload') && $emp->has('&lt;img src=x'));
$mgr->get('/tickets'); check('Stored XSS is escaped in list views too', !$mgr->has('<img src=x onerror'));
// CSRF
$c = as_user('demo-employee'); $c->get('/tickets/new'); $before = (int)DB::val('SELECT COUNT(*) FROM tickets');
$c->post('/tickets', ['subject' => 'csrf', 'description' => 'csrf', 'category_id' => $cat, 'priority' => 'low'], false); check('POST without a CSRF token is rejected (419)', $c->code === 419 && (int)DB::val('SELECT COUNT(*) FROM tickets') === $before);
$c->csrf = str_repeat('0', 64); $c->post('/tickets', ['subject' => 'csrf', 'description' => 'csrf', 'category_id' => $cat, 'priority' => 'low']); check('POST with a wrong CSRF token is rejected', $c->code === 419);
$c2 = as_user('demo-employee'); $c2->get('/tickets/new'); $tok1 = $c->csrf; $c2->csrf = $tok1; $c2->post('/tickets', ['subject' => 'csrf', 'description' => 'x', 'category_id' => $cat, 'priority' => 'low']); check('A CSRF token from another session is rejected', $c2->code === 419);
$c->post('/logout', [], false); check('Logout also requires CSRF', $c->code === 419);
// IDOR
$mine = (int)DB::val('SELECT id FROM tickets WHERE requester_id=(SELECT id FROM users WHERE email="demo-employee2@itoms.local") LIMIT 1'); $emp->get("/tickets/$mine"); check('IDOR: employee cannot read another employee\'s ticket by ID', $emp->code === 404);
$emp->post("/tickets/$mine/comment", ['body' => 'hi']); check('IDOR: cannot comment on another employee\'s ticket', $emp->code === 404 && (int)DB::val('SELECT COUNT(*) FROM ticket_comments WHERE ticket_id=? AND body="hi"', [$mine]) === 0);
$loanOther = (int)DB::val('SELECT id FROM loan_requests WHERE requester_id<>(SELECT id FROM users WHERE email="demo-employee@itoms.local") LIMIT 1'); $emp->get("/loans/$loanOther"); check('IDOR: cannot read another employee\'s loan', $emp->code === 404);
$emp->post("/loans/$loanOther/cancel"); check('IDOR: cannot cancel another employee\'s loan', $emp->code === 404);
$emp->get('/attachments/999999'); check('Missing attachment returns 404', $emp->code === 404);
$emp->get('/tickets/abc'); check('Non-numeric IDs do not crash (404)', $emp->code === 404);
// Role permission matrix
$cases = [['employee', '/users', 403], ['employee', '/roles', 403], ['employee', '/admin/backups', 403], ['employee', '/admin/settings', 403], ['employee', '/audit', 403], ['employee', '/reports', 403], ['employee', '/assets', 403],
  ['technician', '/users', 403], ['technician', '/admin/backups', 403], ['technician', '/reports', 403], ['technician', '/audit', 403],
  ['manager', '/users', 403], ['manager', '/admin/backups', 403], ['manager', '/admin/settings', 403], ['manager', '/reports', 200], ['manager', '/audit', 200],
  ['auditor', '/reports', 200], ['auditor', '/audit', 200], ['auditor', '/users', 403], ['auditor', '/tickets/new', 403], ['auditor', '/admin/backups', 403],
  ['editor', '/knowledge/new', 200], ['editor', '/assets', 403], ['editor', '/monitoring', 403], ['admin', '/users', 200], ['admin', '/admin/backups', 200], ['admin', '/admin/settings', 200], ['admin', '/roles', 200]];
foreach ($cases as [$role, $path, $want]) { $cl = as_user("demo-$role"); $cl->get($path); check("Role matrix: $role GET $path → $want", $cl->code === $want, "got {$cl->code}"); }
$aud->get('/tickets'); $aud->post('/tickets', ['subject' => 'x', 'description' => 'x', 'category_id' => $cat, 'priority' => 'low']); check('Auditor is read-only: cannot create tickets (403)', $aud->code === 403);
$emp->post('/users/1/toggle'); check('Employee cannot suspend users (403)', $emp->code === 403); $emp->post('/roles', ['p' => [1 => [1 => 1]]]); check('Employee cannot change role permissions (403)', $emp->code === 403);
$mgr->post('/roles', []); check('Only Super Admin can save the role matrix (manager gets 403)', $mgr->code === 403);
$uidEmp = (int)DB::val('SELECT id FROM users WHERE email="demo-employee@itoms.local"'); $tech->post("/users/$uidEmp", ['full_name' => 'x', 'email' => 'x@x.com']); check('Technician cannot edit users (403)', $tech->code === 403);
// Super admin protection
$adminId = (int)DB::val('SELECT id FROM users WHERE email="demo-admin@itoms.local"'); $adm->get('/users'); $adm->post("/users/$adminId/toggle"); check('Admin cannot suspend their own account', DB::val('SELECT status FROM users WHERE id=?', [$adminId]) === 'active');
// Uploads
$php = tempnam(sys_get_temp_dir(), 'x'); file_put_contents($php, "<?php system('id');"); $emp->get('/tickets/' . $m[1]); $emp->postFile('/tickets/' . $m[1] . '/attach', [], 'file', $php, 'a.php', 'application/x-php'); check('Upload validation: .php refused', (int)DB::val('SELECT COUNT(*) FROM ticket_attachments WHERE ticket_id=?', [$m[1]]) === 0);
$emp->get('/tickets/' . $m[1]); $emp->postFile('/tickets/' . $m[1] . '/attach', [], 'file', $php, 'a.php.png', 'image/png'); check('Upload validation: double extension with PHP content refused', (int)DB::val('SELECT COUNT(*) FROM ticket_attachments WHERE ticket_id=?', [$m[1]]) === 0);
$big = tempnam(sys_get_temp_dir(), 'b'); file_put_contents($big, str_repeat('A', 5 * 1048576)); $emp->get('/tickets/' . $m[1]); $emp->postFile('/tickets/' . $m[1] . '/attach', [], 'file', $big, 'big.txt', 'text/plain'); check('Upload validation: oversize file refused', (int)DB::val('SELECT COUNT(*) FROM ticket_attachments WHERE ticket_id=?', [$m[1]]) === 0);
$svg = tempnam(sys_get_temp_dir(), 's'); file_put_contents($svg, '<svg xmlns="http://www.w3.org/2000/svg" onload="alert(1)"/>'); $emp->get('/tickets/' . $m[1]); $emp->postFile('/tickets/' . $m[1] . '/attach', [], 'file', $svg, 'a.svg', 'image/svg+xml'); check('Upload validation: SVG (script vector) refused', (int)DB::val('SELECT COUNT(*) FROM ticket_attachments WHERE ticket_id=?', [$m[1]]) === 0);
check('Upload folder is outside public/ (storage/private_uploads)', is_dir(ITOMS_ROOT . '/storage/private_uploads') && !glob(ITOMS_ROOT . '/public/uploads/*.dat'));
// Session + headers
$h = new Client(); $h->get('/login'); $jar = file_get_contents($h->jar);
check('Session cookie is HttpOnly', str_contains($jar, '#HttpOnly_')); $hdr = $h->headers;
check('Security headers present (nosniff, frame deny, CSP, referrer)', ($hdr['x-content-type-options'] ?? '') === 'nosniff' && ($hdr['x-frame-options'] ?? '') === 'DENY' && str_contains($hdr['content-security-policy'] ?? '', "default-src 'self'") && !empty($hdr['referrer-policy']));
check('CSP blocks inline scripts (script-src self)', str_contains($hdr['content-security-policy'], "script-src 'self'"));
check('No inline <script> blocks in rendered pages (CSP-safe)', !preg_match('/<script(?![^>]*\bsrc=)[^>]*>/i', $emp->get('/')->body));
$h->get('/login'); $sid1 = preg_match('/ITOMSSESS\s+(\S+)/', file_get_contents($h->jar), $a1) ? $a1[1] : ''; $h->post('/login', ['email' => 'demo-employee@itoms.local', 'password' => 'Demo-Password-2026']); $sid2 = preg_match('/ITOMSSESS\s+(\S+)/', file_get_contents($h->jar), $a2) ? $a2[1] : '';
check('Session ID is regenerated on login (no fixation)', $sid1 !== '' && $sid2 !== '' && $sid1 !== $sid2);
check('Stack traces / DB details never shown to users', !$emp->get('/tickets/1%00')->has('PDOException') && !$emp->has('Stack trace'));
// Passwords + secrets
check('Passwords are hashed (no plaintext in DB)', (int)DB::val('SELECT COUNT(*) FROM users WHERE password_hash NOT LIKE "$%"') === 0);
$pw = ITOMS\Auth::passwordProblem('short1'); check('Weak passwords are refused by policy', $pw !== null && ITOMS\Auth::passwordProblem('LongEnough123') === null && ITOMS\Auth::passwordProblem('allletterspassword') !== null);
check('config/local.php and .env are git-ignored', str_contains(file_get_contents(ITOMS_ROOT . '/.gitignore'), 'config/local.php') && str_contains(file_get_contents(ITOMS_ROOT . '/.gitignore'), '.env'));
$tracked = shell_exec('cd ' . escapeshellarg(ITOMS_ROOT) . ' && grep -rIl --exclude-dir=tests --exclude-dir=lib --exclude-dir=storage --exclude=local.php --exclude=seed_demo.php -E "(DB_PASS|SMTP_PASS)[\'\"]? *(=>|=) *[\'\"][^\'\"]+[\'\"]" . 2>/dev/null');
check('No hardcoded credentials in source files', trim((string)$tracked) === '' || !preg_match('/\.(php|js|md)$/m', preg_replace('#\./(config/app\.php|\.env\.example|docs/.*|install/.*|public/install/.*)#', '', (string)$tracked)), (string)$tracked);
$audit = (int)DB::val('SELECT COUNT(*) FROM audit_logs WHERE action IN ("login.failed","login.success","ticket.create","access.denied")'); check('Security-relevant events are written to the audit log', $audit > 10);
check('Denied access attempts are audit-logged', (int)DB::val('SELECT COUNT(*) FROM audit_logs WHERE action="access.denied"') > 0);
// Open redirect
$o = new Client(); $o->get('/login'); $_SESSION = []; $o->post('/login', ['email' => 'demo-employee@itoms.local', 'password' => 'Demo-Password-2026']); check('Login redirect stays on-site', !preg_match('#^https?://(?!127\.0\.0\.1)#', (string)$o->location) && !str_starts_with((string)$o->location, '//'));
