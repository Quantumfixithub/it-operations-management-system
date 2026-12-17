<?php
use ITOMS\Database as DB;
group('Monitoring');
$mgr = as_user('demo-manager'); $emp = as_user('demo-employee'); $tech = as_user('demo-technician');
$name = 'TEST svc ' . bin2hex(random_bytes(3));
// SSRF guard — unit level
foreach (['http://127.0.0.1/', 'http://localhost/', 'http://10.0.0.5/', 'http://192.168.1.1/', 'http://172.16.0.1/', 'http://169.254.169.254/latest/meta-data/', 'http://[::1]/', 'http://0.0.0.0/', 'http://100.64.0.1/', 'file:///etc/passwd', 'ftp://example.com/', 'http://user:pw@example.com/', 'http://example.com:22/', 'http://printer.local/', 'http://[fd00::1]/', 'http://[::ffff:127.0.0.1]/'] as $u) {
    $g = ITOMS\UrlGuard::validate($u); check('SSRF guard blocks ' . $u, $g['ok'] === false, $g['error'] ?? '');
}
check('isPublic accepts a public IPv4', ITOMS\UrlGuard::isPublic('8.8.8.8')); check('isPublic rejects 172.31.255.255', !ITOMS\UrlGuard::isPublic('172.31.255.255'));
// Registration over HTTP
$mgr->get('/monitoring'); $mgr->post('/monitoring', ['name' => $name . ' private', 'kind' => 'website', 'url' => 'http://192.168.0.10/admin', 'expected_status' => 200, 'timeout_seconds' => 8]);
check('Registering a private-network URL is refused', (int)DB::val('SELECT COUNT(*) FROM monitored_services WHERE name=?', [$name . ' private']) === 0);
$mgr->post('/monitoring', ['name' => $name . ' meta', 'kind' => 'api', 'url' => 'http://169.254.169.254/', 'expected_status' => 200, 'timeout_seconds' => 8]); check('Cloud metadata address is refused', (int)DB::val('SELECT COUNT(*) FROM monitored_services WHERE name=?', [$name . ' meta']) === 0);
$resolves = (bool)@gethostbynamel('github.com');
if ($resolves) { $mgr->post('/monitoring', ['name' => $name, 'kind' => 'website', 'url' => 'https://github.com/', 'expected_status' => 200, 'timeout_seconds' => 10, 'degraded_ms' => 5000]); check('Registering a public service works', $mgr->code === 302 && (int)DB::val('SELECT COUNT(*) FROM monitored_services WHERE name=?', [$name]) === 1); }
else { skip('Register public service over DNS', 'sandbox has no DNS for public hosts; using direct inserts below'); }
$sid = (int)DB::val('SELECT id FROM monitored_services WHERE name=?', [$name]);
if (!$sid) { $sid = DB::insert('monitored_services', ['name' => $name, 'url' => 'https://example.com/', 'kind' => 'website']); }
$emp->post("/monitoring/$sid/check"); check('Employee cannot run checks (403)', $emp->code === 403);
$tech->get("/monitoring/$sid");
if ($resolves) { $tech->post("/monitoring/$sid/check"); $c = DB::one('SELECT * FROM uptime_checks WHERE service_id=? ORDER BY id DESC LIMIT 1', [$sid]);
  if ($c && $c['http_status']) { check('Manual check records HTTP code, response time and source=manual', (int)$c['http_status'] > 0 && $c['response_ms'] !== null && $c['source'] === 'manual', json_encode($c)); }
  else { skip('Live manual check', 'outbound HTTPS from the sandbox failed: ' . ($c['error'] ?? 'no record')); } }
else { skip('Live manual check', 'no outbound network in the sandbox'); }
// Deterministic failure → incident → recovery, through the same recording path used by manual and external checks
$svc = DB::one('SELECT * FROM monitored_services WHERE id=?', [$sid]); DB::exec('DELETE FROM incidents WHERE service_id=?', [$sid]); DB::exec('DELETE FROM uptime_checks WHERE service_id=?', [$sid]);
ITOMS\Auth::reset(); $_SESSION = ['uid' => (int)DB::val('SELECT id FROM users WHERE email="demo-manager@itoms.local"')];
ITOMS\MonitoringService::record($svc, 'down', 503, 120, 'Expected HTTP 200 but received 503', 'manual');
check('A failed check opens an incident automatically', (int)DB::val('SELECT COUNT(*) FROM incidents WHERE service_id=? AND status<>"resolved"', [$sid]) === 1);
check('Failure recorded with its error text', DB::val('SELECT error FROM uptime_checks WHERE service_id=? ORDER BY id DESC LIMIT 1', [$sid]) === 'Expected HTTP 200 but received 503');
ITOMS\MonitoringService::record($svc, 'down', 503, 130, 'still down', 'manual'); check('Repeated failures do not open duplicate incidents', (int)DB::val('SELECT COUNT(*) FROM incidents WHERE service_id=?', [$sid]) === 1);
check('Service state shows Down', DB::val('SELECT current_state FROM monitored_services WHERE id=?', [$sid]) === 'down');
ITOMS\MonitoringService::record($svc, 'operational', 200, 140, null, 'manual'); ITOMS\MonitoringService::record($svc, 'operational', 200, 150, null, 'manual');
check('A successful check resolves the incident (recovery recorded)', DB::val('SELECT status FROM incidents WHERE service_id=? ORDER BY id DESC LIMIT 1', [$sid]) === 'resolved' && (int)DB::val('SELECT COUNT(*) FROM monitoring_alerts WHERE service_id=? AND kind="recovered"', [$sid]) === 1);
// Uptime maths from actual records: 2 down + 2 operational = 50%
$u = ITOMS\MonitoringService::uptime($sid, 30); check('Uptime % is computed from recorded checks only (4 checks, 2 down = 50%)', $u['checks'] === 4 && abs($u['percent'] - 50.0) < 0.01, json_encode($u));
ITOMS\MonitoringService::record($svc, 'degraded', 200, 3000, null, 'manual'); $u = ITOMS\MonitoringService::uptime($sid, 30); check('Degraded counts as available (3 of 5 = 60%)', abs($u['percent'] - 60.0) < 0.01);
$none = DB::insert('monitored_services', ['name' => 'TEST empty', 'url' => 'https://example.com/x']); check('A service with no checks reports no percentage (never fakes 100%)', ITOMS\MonitoringService::uptime($none, 30)['percent'] === null);
// Incident updates
$iid = (int)DB::insert('incidents', ['service_id' => $sid, 'title' => 'Manual incident', 'status' => 'investigating']);
$mgr->get("/monitoring/$sid"); $mgr->post("/incidents/$iid/update", ['status' => 'identified', 'message' => 'Root cause: expired cert']);
check('Incident updates can be posted', DB::val('SELECT status FROM incidents WHERE id=?', [$iid]) === 'identified' && (int)DB::val('SELECT COUNT(*) FROM incident_updates WHERE incident_id=?', [$iid]) === 1);
$mgr->post("/incidents/$iid/update", ['status' => 'resolved', 'message' => 'Renewed']); check('Resolving sets the resolved time', (bool)DB::val('SELECT resolved_at FROM incidents WHERE id=?', [$iid]));
$emp->get("/monitoring/$sid"); check('Employees can read status pages', $emp->code === 200); check('...but see no manage controls', !$emp->has('Run manual check') && !$emp->has('Create token'));
// Honest labelling
$mgr->get('/monitoring'); check('Status page states it is not continuous monitoring', $mgr->has('does not run background checks'));
// External ingest
$mgr->get("/monitoring/$sid"); $mgr->post("/monitoring/$sid/token"); $mgr->get("/monitoring/$sid"); preg_match('/<code>([0-9a-f]{48})<\/code>/', $mgr->body, $tm); $tok = $tm[1] ?? '';
check('Token generated, shown once, stored hashed', strlen($tok) === 48 && DB::val('SELECT ingest_token_hash FROM monitored_services WHERE id=?', [$sid]) === hash('sha256', $tok));
$api = new Client(); $r = $api->json('/api/monitoring/ingest', ['state' => 'operational', 'response_ms' => 99], false); check('Ingest without a token is rejected (401)', $api->code === 401);
$api->json('/api/monitoring/ingest', ['state' => 'operational'], false, ['Authorization: Bearer ' . str_repeat('a', 48)]); check('Ingest with a wrong token is rejected (401)', $api->code === 401);
DB::exec('DELETE FROM uptime_checks WHERE service_id=? AND source="external"', [$sid]);
$api->json('/api/monitoring/ingest', ['state' => 'operational', 'http_status' => 200, 'response_ms' => 88], false, ['Authorization: Bearer ' . $tok]); check('Ingest with a valid token is accepted and stored as source=external', $api->code === 200 && (int)DB::val('SELECT COUNT(*) FROM uptime_checks WHERE service_id=? AND source="external"', [$sid]) === 1);
$api->json('/api/monitoring/ingest', ['state' => 'down'], false, ['Authorization: Bearer ' . $tok]); check('Ingest is rate limited (429)', $api->code === 429);
DB::exec('DELETE FROM uptime_checks WHERE service_id=? AND source="external"', [$sid]); $api->json('/api/monitoring/ingest', ['state' => 'bogus'], false, ['Authorization: Bearer ' . $tok]); check('Ingest validates the state value (422)', $api->code === 422);
$mgr->post("/monitoring/$sid/toggle"); check('Monitoring can be disabled', (int)DB::val('SELECT enabled FROM monitored_services WHERE id=?', [$sid]) === 0); $mgr->post("/monitoring/$sid/toggle");
$mgr->post("/monitoring/$sid/delete"); check('Service can be deleted (history cascades)', (int)DB::val('SELECT COUNT(*) FROM monitored_services WHERE id=?', [$sid]) === 0 && (int)DB::val('SELECT COUNT(*) FROM uptime_checks WHERE service_id=?', [$sid]) === 0);
DB::exec('DELETE FROM monitored_services WHERE name LIKE "TEST %"');
