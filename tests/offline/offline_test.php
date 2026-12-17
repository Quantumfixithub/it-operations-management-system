<?php
use ITOMS\Database as DB;
group('Offline / PWA / sync (server side)');
$pub = ITOMS_ROOT . '/public';
$man = json_decode(file_get_contents("$pub/manifest.json"), true);
check('manifest.json is valid and installable (name, start_url, standalone, icons ≥192 and ≥512)', is_array($man) && !empty($man['name']) && !empty($man['start_url']) && $man['display'] === 'standalone' && count(array_filter($man['icons'], fn($i) => str_contains($i['sizes'], '192'))) && count(array_filter($man['icons'], fn($i) => str_contains($i['sizes'], '512'))));
$missing = array_filter($man['icons'], fn($i) => !is_file("$pub/" . $i['src'])); check('Every manifest icon file exists', !$missing, json_encode($missing));
$sw = file_get_contents("$pub/service-worker.js"); preg_match("/const SHELL = \[(.*?)\];/s", $sw, $sm); preg_match_all("/'([^']+)'/", $sm[1] ?? '', $files);
$miss = array_filter($files[1], fn($f) => !is_file("$pub/$f")); check('Every precached shell file exists', $files[1] && !$miss, json_encode($miss));
check('Service worker never caches API, attachments or backups', str_contains($sw, '\\/api\\/') && str_contains($sw, '\\/attachments\\/') && str_contains($sw, 'backups'));
check('Service worker only handles GET requests', str_contains($sw, "req.method !== 'GET'"));
check('Offline fallback page exists', is_file("$pub/offline.html"));
$c = as_user('demo-employee'); $c->get('/service-worker.js'); check('Service worker is served as JavaScript', $c->code === 200 && str_contains($c->headers['content-type'] ?? '', 'javascript'));
$c->get('/manifest.json'); check('Manifest is served', $c->code === 200); $c->get('/'); check('Pages link the manifest and register offline.js', $c->has('rel="manifest"') && $c->has('offline.js'));
check('Pages show the OFFLINE banner element', $c->has('id="offlineBar"') && $c->has('OFFLINE'));
$c->get('/admin/sync'); check('Sync centre page renders', $c->code === 200 && $c->has('Pending on this device'));
// bootstrap scope
$c->json('/api/session', []); // POST not allowed
$c->get('/api/session'); $j = json_decode($c->body, true); check('Session endpoint gives a CSRF token for the sync client', !empty($j['csrf']));
$c->get('/api/sync/bootstrap'); $b = json_decode($c->body, true); check('Bootstrap returns the caller\'s tickets only', $b['ok'] && !in_array('Server room temperature alarm', array_column($b['tickets'], 'subject')));
check('Bootstrap omits IT-staff-only articles for employees', !str_contains(json_encode($b['articles']), 'cooling alarm') && count($b['articles']) >= 3);
check('Bootstrap contains no password hashes or tokens', !preg_match('/"(password_hash|reset_token_hash|ingest_token_hash|csrf|email)":/', json_encode($b)));
$t = as_user('demo-technician'); $t->get('/api/sync/bootstrap'); $tb = json_decode($t->body, true); check('Technicians receive IT-only articles', str_contains(json_encode($tb['articles']), 'cooling alarm'));
check('Offline article HTML is sanitised server-side', !str_contains(json_encode($b['articles']), '<script'));
// push
$cat = (int)DB::val('SELECT id FROM ticket_categories WHERE name="Network"'); $u1 = uuid4(); $dev = uuid4();
$c->get('/api/session'); $csrf = json_decode($c->body, true)['csrf']; $c->csrf = $csrf;
$op = ['uuid' => $u1, 'type' => 'ticket.create', 'payload' => ['subject' => 'TEST offline draft ' . substr($u1, 0, 6), 'description' => 'Written without internet', 'category_id' => $cat, 'priority' => 'medium']];
$c->json('/api/sync', ['device' => $dev, 'ops' => [$op]]); $r = json_decode($c->body, true);
check('Queued ticket is applied by the server and gets a reference', $c->code === 200 && ($r['results'][0]['status'] ?? '') === 'applied' && str_starts_with((string)$r['results'][0]['ref'], 'TKT-'), $c->body);
$c->json('/api/sync', ['device' => $dev, 'ops' => [$op]]); $r = json_decode($c->body, true);
check('Replaying the same operation UUID is detected as a duplicate (no second ticket)', ($r['results'][0]['status'] ?? '') === 'duplicate' && (int)DB::val('SELECT COUNT(*) FROM tickets WHERE client_uuid=?', [$u1]) === 1);
$c->json('/api/sync', ['device' => $dev, 'ops' => [['uuid' => uuid4(), 'type' => 'loan.approve', 'payload' => ['id' => 1]], ['uuid' => uuid4(), 'type' => 'asset.dispose', 'payload' => []], ['uuid' => uuid4(), 'type' => 'user.role', 'payload' => []]]]); $r = json_decode($c->body, true);
check('High-risk operations (approve, dispose, role change) are refused from the queue', count(array_filter($r['results'], fn($x) => $x['status'] === 'rejected')) === 3);
$c->json('/api/sync', ['device' => $dev, 'ops' => [['uuid' => 'not-a-uuid', 'type' => 'ticket.create', 'payload' => []]]]); $r = json_decode($c->body, true); check('Malformed operation IDs are rejected', ($r['results'][0]['status'] ?? '') === 'rejected');
$c->json('/api/sync', ['device' => $dev, 'ops' => [['uuid' => uuid4(), 'type' => 'ticket.create', 'payload' => ['subject' => '', 'description' => '', 'category_id' => 1, 'priority' => 'urgent!']]]]); $r = json_decode($c->body, true); check('Invalid payloads are rejected by server validation', ($r['results'][0]['status'] ?? '') === 'rejected');
// conflicts
$closed = (int)DB::val('SELECT id FROM tickets WHERE status="closed" AND requester_id=(SELECT id FROM users WHERE email="demo-employee@itoms.local") LIMIT 1');
$c->json('/api/sync', ['device' => $dev, 'ops' => [['uuid' => uuid4(), 'type' => 'ticket.comment', 'payload' => ['ticket_id' => $closed, 'body' => 'note from offline']]]]); $r = json_decode($c->body, true);
check('A note for a ticket that was closed meanwhile is reported as a CONFLICT, not silently applied', ($r['results'][0]['status'] ?? '') === 'conflict' && (int)DB::val('SELECT COUNT(*) FROM ticket_comments WHERE ticket_id=? AND body="note from offline"', [$closed]) === 0);
$other = (int)DB::val('SELECT id FROM tickets WHERE requester_id<>(SELECT id FROM users WHERE email="demo-employee@itoms.local") LIMIT 1');
$c->json('/api/sync', ['device' => $dev, 'ops' => [['uuid' => uuid4(), 'type' => 'ticket.comment', 'payload' => ['ticket_id' => $other, 'body' => 'x']]]]); $r = json_decode($c->body, true); check('Queued notes cannot target tickets the user may not see', ($r['results'][0]['status'] ?? '') === 'rejected');
$open = (int)DB::val('SELECT id FROM tickets WHERE status IN ("in_progress") LIMIT 1'); $ver = (int)DB::val('SELECT version FROM tickets WHERE id=?', [$open]);
$t->get('/api/session'); $t->csrf = json_decode($t->body, true)['csrf'];
$t->json('/api/sync', ['device' => uuid4(), 'ops' => [['uuid' => uuid4(), 'type' => 'ticket.update', 'payload' => ['ticket_id' => $open, 'status' => 'pending', 'base_version' => $ver - 1]]]]); $r = json_decode($c->body = $t->body, true);
check('A stale ticket update (older base_version) is a CONFLICT and does not overwrite newer data', ($r['results'][0]['status'] ?? '') === 'conflict' && (int)DB::val('SELECT version FROM tickets WHERE id=?', [$open]) === $ver);
$t->json('/api/sync', ['device' => uuid4(), 'ops' => [['uuid' => uuid4(), 'type' => 'ticket.update', 'payload' => ['ticket_id' => $open, 'status' => 'resolved', 'base_version' => $ver]]]]); $r = json_decode($t->body, true); check('Resolving/closing is not allowed from the offline queue', ($r['results'][0]['status'] ?? '') === 'rejected');
$t->json('/api/sync', ['device' => uuid4(), 'ops' => [['uuid' => uuid4(), 'type' => 'ticket.update', 'payload' => ['ticket_id' => $open, 'status' => 'pending', 'base_version' => $ver]]]]); $r = json_decode($t->body, true); check('A current-version update is applied', ($r['results'][0]['status'] ?? '') === 'applied');
$loanA = (int)DB::val('SELECT a.id FROM assets a JOIN asset_categories c ON c.id=a.category_id WHERE c.loanable=1 AND a.status="available" LIMIT 1'); $lu = uuid4();
$c->json('/api/sync', ['device' => $dev, 'ops' => [['uuid' => $lu, 'type' => 'loan.request', 'payload' => ['reason' => 'offline request', 'needed_from' => gmdate('Y-m-d', time() + 40 * 86400), 'expected_return' => gmdate('Y-m-d', time() + 42 * 86400), 'asset_ids' => [$loanA]]]]]); $r = json_decode($c->body, true);
check('Offline loan request is submitted as Pending (approval still needs a live manager)', ($r['results'][0]['status'] ?? '') === 'applied' && DB::val('SELECT status FROM loan_requests WHERE client_uuid=?', [$lu]) === 'pending');
$anon = new Client(); $anon->json('/api/sync', ['device' => $dev, 'ops' => [$op]], false); check('Sync endpoint requires an authenticated session', $anon->code === 401);
$c2 = as_user('demo-employee'); $c2->get('/api/session'); $c2->json('/api/sync', ['device' => $dev, 'ops' => []], false); check('Sync endpoint requires the CSRF token (419)', $c2->code === 419);
check('Sync operations are audited in sync_operations with device id', (int)DB::val('SELECT COUNT(*) FROM sync_operations WHERE device_uuid=?', [$dev]) >= 4 && (int)DB::val('SELECT COUNT(*) FROM sync_devices WHERE device_uuid=?', [$dev]) === 1);
// client-side JS: static assertions (runtime behaviour needs a browser — see tests/offline/queue.test.js)
$js = file_get_contents("$pub/assets/js/offline.js");
check('Client uses UUIDs for operations', str_contains($js, 'randomUUID')); check('Client does not store passwords or session tokens', !preg_match('/password|localStorage\.setItem|sessionStorage/i', preg_replace(['#/\*.*?\*/#s', '#^\s*//.*$#m'], '', $js)));
check('Client removes a queued item only after the server confirms it', str_contains($js, "x.status === 'applied' || x.status === 'duplicate'") && str_contains($js, 'Q.del(op.uuid)'));
check('Client keeps conflicting items for the user instead of discarding them', str_contains($js, 'problems++'));
check('Background Sync is optional (feature-detected)', str_contains($js, "'SyncManager' in window"));
check('Foreground sync starts on the online event', str_contains($js, "addEventListener('online'"));
