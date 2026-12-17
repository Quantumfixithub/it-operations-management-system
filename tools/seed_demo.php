<?php
// LOCAL DEVELOPMENT ONLY. Fills an EMPTY-ish database with realistic sample data for trying ITOMS.
// Usage: php tools/seed_demo.php [password]      (default password printed at the end; refuses when APP_ENV=production)
if (PHP_SAPI !== 'cli') { exit('CLI only'); }
define('ITOMS_ROOT', dirname(__DIR__)); require ITOMS_ROOT . '/app/bootstrap.php';
if (($o = getenv('TOOLS_DB_NAME')) !== false && $o !== '') { $GLOBALS['itoms_config']['db']['name'] = $o; } // optional: target another (empty) database
if (config('env') === 'production') { exit("Refusing to insert demo data into a production-configured install.\n"); }
use ITOMS\Database as DB; $pdo = DB::pdo();
$pw = $argv[1] ?? 'Demo-Password-2026'; $hash = ITOMS\Auth::hash($pw);
if ((int)DB::val('SELECT COUNT(*) FROM users WHERE email LIKE "%@itoms.local"') > 0) { exit("Demo data already present.\n"); }
$ago = fn(string $mod) => gmdate('Y-m-d H:i:s', strtotime($mod, time()));
$day = fn(int $n) => gmdate('Y-m-d', time() + $n * 86400);
foreach (['IT', 'Finance', 'Human Resources', 'Operations', 'Marketing', 'Sales'] as $d) { DB::exec('INSERT IGNORE INTO departments (name) VALUES (?)', [$d]); }
$dept = fn($n) => (int)DB::val('SELECT id FROM departments WHERE name=?', [$n]);
$people = [['demo-admin', 'Adaeze Okafor', 'super_admin', 'IT'], ['demo-manager', 'Emeka Nwosu', 'it_manager', 'IT'], ['demo-technician', 'Tunde Bello', 'it_technician', 'IT'], ['demo-technician2', 'Ngozi Eze', 'it_technician', 'IT'], ['demo-employee', 'Fatima Sani', 'employee', 'Finance'], ['demo-employee2', 'Chinedu Obi', 'employee', 'Marketing'], ['demo-employee3', 'Amina Yusuf', 'employee', 'Human Resources'], ['demo-editor', 'Ifeoma Daniel', 'knowledge_editor', 'IT'], ['demo-auditor', 'Samuel Adeyemi', 'auditor', 'Operations']];
$U = [];
foreach ($people as [$e, $n, $r, $d]) { $id = DB::insert('users', ['uuid' => uuid4(), 'full_name' => $n, 'email' => "$e@itoms.local", 'password_hash' => $hash, 'department_id' => $dept($d)]); DB::exec('INSERT INTO user_roles (user_id, role_id) SELECT ?, id FROM roles WHERE slug=?', [$id, $r]); $U[$e] = $id; }
foreach (['Head Office, Floor 1', 'Head Office, Floor 2', 'Server Room', 'Storage Cage', 'Abuja Branch'] as $l) { DB::exec('INSERT IGNORE INTO asset_locations (name) VALUES (?)', [$l]); }
foreach (['Dell Technologies', 'HP Inc.', 'Cisco Partner Ltd', 'Computer Warehouse', 'Epson Nigeria'] as $v) { DB::exec('INSERT IGNORE INTO asset_vendors (name) VALUES (?)', [$v]); }
$cat = fn($n) => (int)DB::val('SELECT id FROM asset_categories WHERE name=?', [$n]); $loc = fn($n) => (int)DB::val('SELECT id FROM asset_locations WHERE name=?', [$n]); $ven = fn($n) => (int)DB::val('SELECT id FROM asset_vendors WHERE name=?', [$n]);
$assets = [
 ['Dell Latitude 5440', 'Laptops', 'Dell', 'Latitude 5440', 1450, '-14 months', '+10 months', 'Dell Technologies', 'Storage Cage', 'available', 'good'],
 ['Dell Latitude 5440 #2', 'Laptops', 'Dell', 'Latitude 5440', 1450, '-14 months', '+10 months', 'Dell Technologies', 'Storage Cage', 'available', 'good'],
 ['HP EliteBook 840', 'Laptops', 'HP', 'EliteBook 840 G9', 1620, '-20 months', '+25 days', 'HP Inc.', 'Head Office, Floor 1', 'assigned', 'good'],
 ['HP EliteBook 840 #2', 'Laptops', 'HP', 'EliteBook 840 G9', 1620, '-8 months', '+16 months', 'HP Inc.', 'Head Office, Floor 2', 'assigned', 'good'],
 ['Epson EB-X49 Projector', 'Projectors', 'Epson', 'EB-X49', 620, '-26 months', '-2 months', 'Epson Nigeria', 'Storage Cage', 'available', 'fair'],
 ['Epson EB-982W Projector', 'Projectors', 'Epson', 'EB-982W', 1150, '-6 months', '+18 months', 'Epson Nigeria', 'Storage Cage', 'on_loan', 'good'],
 ['Dell UltraSharp 27"', 'Monitors', 'Dell', 'U2723QE', 560, '-10 months', '+14 months', 'Dell Technologies', 'Head Office, Floor 1', 'assigned', 'good'],
 ['Dell UltraSharp 24"', 'Monitors', 'Dell', 'U2422H', 340, '-30 months', '+40 days', 'Dell Technologies', 'Storage Cage', 'available', 'good'],
 ['HP LaserJet Pro M404', 'Printers', 'HP', 'M404dn', 410, '-22 months', '+2 months', 'HP Inc.', 'Head Office, Floor 2', 'assigned', 'good'],
 ['Cisco Catalyst 2960', 'Switches', 'Cisco', 'WS-C2960X-48', 2100, '-40 months', '-4 months', 'Cisco Partner Ltd', 'Server Room', 'assigned', 'good'],
 ['Cisco ISR 1100 Router', 'Routers', 'Cisco', 'ISR1100', 1800, '-18 months', '+6 months', 'Cisco Partner Ltd', 'Server Room', 'assigned', 'good'],
 ['Dell PowerEdge R450', 'Servers', 'Dell', 'R450', 5200, '-16 months', '+20 months', 'Dell Technologies', 'Server Room', 'assigned', 'good'],
 ['APC Smart-UPS 1500', 'UPS devices', 'APC', 'SMT1500I', 780, '-34 months', '+3 months', 'Computer Warehouse', 'Server Room', 'under_maintenance', 'poor'],
 ['WD 2TB External Drive', 'External hard drives', 'Western Digital', 'My Passport', 90, '-12 months', '+12 months', 'Computer Warehouse', 'Storage Cage', 'available', 'good'],
 ['WD 2TB External Drive #2', 'External hard drives', 'Western Digital', 'My Passport', 90, '-12 months', '+12 months', 'Computer Warehouse', 'Storage Cage', 'damaged', 'broken'],
 ['Samsung Galaxy Tab A9', 'Mobile devices', 'Samsung', 'SM-X110', 230, '-5 months', '+7 months', 'Computer Warehouse', 'Storage Cage', 'available', 'new'],
 ['Logitech MX Keys', 'Keyboards', 'Logitech', 'MX Keys', 110, '-9 months', '+15 months', 'Computer Warehouse', 'Storage Cage', 'available', 'good'],
 ['Lenovo ThinkCentre M70', 'Desktop computers', 'Lenovo', 'M70q', 780, '-28 months', '-1 months', 'Computer Warehouse', 'Abuja Branch', 'assigned', 'fair'],
 ['Fujitsu fi-7160 Scanner', 'Scanners', 'Fujitsu', 'fi-7160', 960, '-24 months', '+30 days', 'Computer Warehouse', 'Head Office, Floor 1', 'assigned', 'good'],
 ['Dell Latitude 3420 (retired)', 'Laptops', 'Dell', 'Latitude 3420', 900, '-60 months', '-30 months', 'Dell Technologies', 'Storage Cage', 'retired', 'poor'],
];
$A = []; foreach ($assets as $i => [$nm, $c, $mf, $md, $cost, $pd, $wy, $v, $l, $st, $cd]) {
  $id = DB::insert('assets', ['asset_tag' => 'TMP' . $i, 'name' => $nm, 'category_id' => $cat($c), 'serial_number' => strtoupper(substr(md5($nm . $i), 0, 10)), 'manufacturer' => $mf, 'model' => $md, 'purchase_date' => gmdate('Y-m-d', strtotime($pd)), 'purchase_cost' => $cost, 'warranty_expiry' => gmdate('Y-m-d', strtotime($wy)), 'vendor_id' => $ven($v), 'location_id' => $loc($l), 'department_id' => $dept('IT'), 'asset_condition' => $cd, 'status' => $st, 'created_by' => $U['demo-admin']]);
  DB::update('assets', ['asset_tag' => 'ITOMS-AST-' . str_pad((string)$id, 6, '0', STR_PAD_LEFT)], 'id=?', [$id]); $A[$i] = $id;
  DB::insert('asset_assignments', ['asset_id' => $id, 'event' => 'created', 'detail' => 'Registered (sample data)', 'actor_id' => $U['demo-admin']]);
}
DB::update('assets', ['assigned_user_id' => $U['demo-employee']], 'id=?', [$A[2]]); DB::update('assets', ['assigned_user_id' => $U['demo-employee2']], 'id=?', [$A[3]]); DB::update('assets', ['assigned_user_id' => $U['demo-employee3']], 'id=?', [$A[6]]);
DB::insert('asset_maintenance', ['asset_id' => $A[12], 'kind' => 'repair', 'description' => 'Battery swollen; replacement ordered', 'cost' => 85, 'performed_on' => $day(-3), 'performed_by' => 'Tunde Bello', 'recorded_by' => $U['demo-technician']]);
DB::insert('asset_maintenance', ['asset_id' => $A[8], 'kind' => 'maintenance', 'description' => 'Replaced fuser unit and cleaned rollers', 'cost' => 60, 'performed_on' => $day(-40), 'performed_by' => 'Ngozi Eze', 'recorded_by' => $U['demo-technician2']]);
// Loans
$loan = function (string $ref, string $who, string $reason, int $from, int $to, string $status, array $items, ?string $outAt = null, ?string $inAt = null) use ($U, $A) {
  $id = DB::insert('loan_requests', ['reference' => $ref, 'requester_id' => $U[$who], 'reason' => $reason, 'needed_from' => gmdate('Y-m-d', time() + $from * 86400), 'expected_return' => gmdate('Y-m-d', time() + $to * 86400), 'status' => $status, 'checked_out_at' => $outAt, 'returned_at' => $inAt, 'created_at' => gmdate('Y-m-d H:i:s', time() + ($from - 2) * 86400)]);
  foreach ($items as $a) { DB::insert('loan_items', ['loan_id' => $id, 'asset_id' => $A[$a], 'condition_out' => in_array($status, ['checked_out', 'overdue', 'returned']) ? 'good' : null, 'condition_in' => $status === 'returned' ? 'good' : null]); }
  DB::insert('loan_history', ['loan_id' => $id, 'user_id' => $U[$who], 'action' => 'requested', 'detail' => $reason]);
  if (in_array($status, ['approved', 'checked_out', 'overdue', 'returned'])) { DB::insert('loan_approvals', ['loan_id' => $id, 'approver_id' => $U['demo-manager'], 'decision' => 'approved']); } return $id; };
$loan('LN-2026-000001', 'demo-employee2', 'Client presentation off-site', -3, 2, 'checked_out', [5], gmdate('Y-m-d H:i:s', time() - 3 * 86400));
$loan('LN-2026-000002', 'demo-employee3', 'Remote training session', -10, -4, 'overdue', [15], gmdate('Y-m-d H:i:s', time() - 10 * 86400));
$loan('LN-2026-000003', 'demo-employee', 'Quarter-end work from branch', 3, 9, 'pending', [0]);
$loan('LN-2026-000004', 'demo-employee2', 'Photo shoot', 1, 3, 'approved', [4]);
$loan('LN-2026-000005', 'demo-employee3', 'Conference', -30, -25, 'returned', [1], gmdate('Y-m-d H:i:s', time() - 30 * 86400), gmdate('Y-m-d H:i:s', time() - 25 * 86400));
DB::update('assets', ['status' => 'on_loan'], 'id IN (?,?)', [$A[5], $A[15]]);
// Tickets
$cats = array_column(DB::all('SELECT id, name FROM ticket_categories'), 'id', 'name');
$tk = [
 ['Laptop will not connect to office Wi-Fi', 'Since this morning my laptop shows "No internet" on the staff network, hotspot works.', 'Network', 'high', 'in_progress', 'demo-employee', 'demo-technician', -1, 2],
 ['Printer on floor 2 jams every page', 'Paper jams on tray 2, error 13.20.', 'Printer', 'medium', 'assigned', 'demo-employee2', 'demo-technician2', -2, 8],
 ['Cannot access shared Finance drive', 'Access denied after password change.', 'Account Access', 'high', 'open', 'demo-employee', null, 0, 3],
 ['Website contact form returns 500', 'Customers report errors on the contact page.', 'Website', 'critical', 'in_progress', 'demo-manager', 'demo-technician', 0, 1],
 ['Install Adobe Acrobat Pro', 'Need to edit contracts.', 'Software', 'low', 'resolved', 'demo-employee3', 'demo-technician2', -6, 30],
 ['Suspicious phishing email received', 'Forwarded the email to IT. Link asks for Office 365 login.', 'Cybersecurity', 'high', 'closed', 'demo-employee2', 'demo-technician', -12, 40],
 ['Monitor flickers on HP EliteBook dock', 'Flickers when docked.', 'Hardware', 'medium', 'pending', 'demo-employee', 'demo-technician', -5, 20],
 ['Outlook keeps asking for password', 'Prompt every few minutes.', 'Email', 'medium', 'resolved', 'demo-employee2', 'demo-technician2', -4, 25],
 ['VPN disconnects every 10 minutes', 'Working remotely from Abuja.', 'Network', 'medium', 'open', 'demo-employee3', null, -1, 0],
 ['Server room temperature alarm', 'Alarm sounded twice overnight.', 'Server', 'critical', 'assigned', 'demo-manager', 'demo-technician', -1, 0],
 ['Request new mouse', 'Left button sticks.', 'Hardware', 'low', 'closed', 'demo-employee', 'demo-technician', -20, 35],
 ['Zoom camera not detected', 'Camera not found in Teams.', 'Software', 'low', 'closed', 'demo-employee3', 'demo-technician2', -15, 33],
 ['Internet very slow after 2pm', 'Downloads crawl in the afternoon.', 'Internet', 'high', 'resolved', 'demo-employee2', 'demo-technician', -9, 22],
 ['Reset my password', 'Locked out after holiday.', 'Account Access', 'medium', 'closed', 'demo-employee', 'demo-technician2', -28, 45],
];
foreach ($tk as $i => [$sub, $desc, $c, $pr, $st, $req, $asg, $d, $_]) {
  $created = gmdate('Y-m-d H:i:s', time() + $d * 86400 - 3600 * ($i + 1)); $resolved = in_array($st, ['resolved', 'closed']) ? gmdate('Y-m-d H:i:s', strtotime($created . ' UTC') + 3600 * (3 + $i)) : null;
  $id = DB::insert('tickets', ['reference' => 'TKT-2026-' . str_pad((string)($i + 1), 6, '0', STR_PAD_LEFT), 'subject' => $sub, 'description' => $desc, 'category_id' => $cats[$c], 'priority' => $pr, 'status' => $st, 'requester_id' => $U[$req], 'assignee_id' => $asg ? $U[$asg] : null, 'resolution_notes' => $resolved ? 'Resolved by IT; confirmed working.' : null, 'resolved_at' => $resolved, 'closed_at' => $st === 'closed' ? $resolved : null, 'first_response_at' => $asg ? $created : null, 'created_at' => $created, 'asset_id' => $i === 6 ? $A[2] : null]);
  $p = DB::one('SELECT response_minutes r, resolution_minutes s FROM ticket_priorities WHERE slug=?', [$pr]);
  DB::insert('ticket_sla', ['ticket_id' => $id, 'response_due_at' => gmdate('Y-m-d H:i:s', strtotime($created . ' UTC') + $p['r'] * 60), 'resolution_due_at' => gmdate('Y-m-d H:i:s', strtotime($created . ' UTC') + $p['s'] * 60)]);
  DB::insert('ticket_history', ['ticket_id' => $id, 'user_id' => $U[$req], 'action' => 'created', 'new_value' => 'TKT-2026-' . str_pad((string)($i + 1), 6, '0', STR_PAD_LEFT), 'created_at' => $created]);
  if ($asg) { DB::insert('ticket_comments', ['ticket_id' => $id, 'user_id' => $U[$asg], 'body' => 'Looking into this now.', 'created_at' => gmdate('Y-m-d H:i:s', strtotime($created . ' UTC') + 1800)]); }
  if ($st === 'closed' && $i % 2 === 0) { DB::insert('ticket_feedback', ['ticket_id' => $id, 'user_id' => $U[$req], 'rating' => 4 + ($i % 2 ? 0 : 1)]); }
}
// Knowledge base
$kc = array_column(DB::all('SELECT id, name FROM kb_categories'), 'id', 'name');
$arts = [
 ['Fix: laptop connected to Wi-Fi but has no internet', 'Network & Wi-Fi', 'Connected to the staff Wi-Fi but websites will not load.', "- Wi-Fi icon shows *No internet*\n- Other devices work", "- Stale DHCP lease\n- Corrupt DNS cache", "A Windows 10/11 laptop", "1. Toggle Wi-Fi off and on.\n2. Forget the network and reconnect.", "1. Open **Command Prompt** as administrator.\n2. Run `ipconfig /release` then `ipconfig /renew`.\n3. Run `ipconfig /flushdns`.\n4. Reconnect to the staff network.", "Open any website. If it loads, you are done.", "- [Microsoft: network troubleshooter](https://support.microsoft.com)", 'everyone', 'wifi, dns, windows'],
 ['Reset a forgotten Windows password (self-service)', 'Email & accounts', 'You are locked out after several wrong attempts.', "Sign-in says the account is locked.", "Five incorrect attempts in 15 minutes.", "Access to your phone for verification.", "Wait 15 minutes, then try again.", "1. On the sign-in screen choose **Reset password**.\n2. Verify with the code sent to your phone.\n3. Choose a password of 10+ characters with letters and numbers.", "Sign in with the new password.", "", 'everyone', 'password, account'],
 ['Add a network printer on Windows', 'How-to guides', 'You need to print to a shared office printer.', "Printer missing from the list.", "Printer not added to your profile.", "Be on the office network.", "Confirm you are on staff Wi-Fi or LAN.", "1. Settings → Bluetooth & devices → Printers & scanners.\n2. **Add device**, pick the printer, wait for the driver.\n3. Print a test page.", "Test page prints.", "", 'everyone', 'printer'],
 ['Spotting phishing emails', 'Security', 'Emails asking for passwords or urgent payments.', "Unexpected links, urgent tone, mismatched sender address.", "Attackers impersonating colleagues or vendors.", "None.", "Hover over links; check the sender domain.", "1. Do not click links.\n2. Forward the email to IT as an attachment.\n3. Delete it.", "IT confirms receipt.", "", 'everyone', 'phishing, security'],
 ['Server room cooling alarm: first response (IT only)', 'Troubleshooting', 'Temperature alarm in the server room.', "Audible alarm, dashboard shows > 28°C.", "AC fault, blocked airflow, door left open.", "Access to the server room.", "Check door, thermostat and AC display.", "1. Confirm the door is closed.\n2. Power down non-critical servers if above 32°C.\n3. Call the facilities contact.\n4. Log an incident.", "Temperature falls below 26°C.", "", 'it_staff', 'server, cooling'],
 ['Draft: Setting up MFA on your phone', 'How-to guides', 'Protect your account with a second factor.', "", "", "Smartphone", "", "1. Install an authenticator app.\n2. Scan the QR code.", "Code accepted at sign-in.", "", 'everyone', 'mfa, security'],
];
foreach ($arts as $i => [$t, $c, $pb, $sy, $ca, $rq, $tr, $so, $ve, $re, $vis, $tags]) {
  $status = $i === 5 ? 'draft' : 'published'; $aid = DB::insert('kb_articles', ['slug' => ITOMS\KnowledgeService::slug($t), 'title' => $t, 'category_id' => $kc[$c], 'problem' => $pb, 'symptoms' => $sy, 'causes' => $ca, 'requirements' => $rq, 'troubleshooting' => $tr, 'solution' => $so, 'verification' => $ve, 'resources' => $re, 'status' => $status, 'visibility' => $vis, 'author_id' => $U['demo-editor'], 'approved_by' => $status === 'published' ? $U['demo-manager'] : null, 'published_at' => $status === 'published' ? $ago('-' . ($i + 3) . ' days') : null, 'helpful_count' => 3 * (6 - $i)]);
  DB::insert('kb_versions', ['article_id' => $aid, 'version' => 1, 'snapshot' => json_encode(['title' => $t]), 'edited_by' => $U['demo-editor']]);
  foreach (explode(', ', $tags) as $tg) { DB::exec('INSERT IGNORE INTO kb_tags (name) VALUES (?)', [$tg]); DB::exec('INSERT IGNORE INTO kb_article_tags (article_id, tag_id) SELECT ?, id FROM kb_tags WHERE name=?', [$aid, $tg]); }
}
DB::update('tickets', ['kb_article_id' => (int)DB::val('SELECT id FROM kb_articles ORDER BY id LIMIT 1')], 'id=1');
// Monitoring (historic checks marked 'external' to stay honest about their source)
$svcs = [['Company website', 'website', 'https://example.com', 99.2], ['Customer portal API', 'api', 'https://example.org/health', 96.5], ['Email gateway', 'cloud', 'https://example.net', 99.9], ['Payments sandbox', 'api', 'https://example.com/status', 88.0]];
foreach ($svcs as [$n, $k, $u, $up]) {
  $sid = DB::insert('monitored_services', ['name' => $n, 'kind' => $k, 'url' => $u, 'created_by' => $U['demo-manager']]); $last = 'operational';
  for ($h = 14 * 24; $h >= 0; $h -= 4) { $r = mt_rand(0, 10000) / 100; $st = $r > $up ? 'down' : ($r > $up - 2 ? 'degraded' : 'operational'); $last = $st;
    DB::insert('uptime_checks', ['service_id' => $sid, 'checked_at' => gmdate('Y-m-d H:i:s', time() - $h * 3600), 'state' => $st, 'http_status' => $st === 'down' ? 503 : 200, 'response_ms' => $st === 'down' ? null : mt_rand(120, $st === 'degraded' ? 3400 : 700), 'error' => $st === 'down' ? 'Expected HTTP 200 but received 503' : null, 'source' => 'external']); }
  DB::update('monitored_services', ['current_state' => $last, 'last_checked_at' => gmdate('Y-m-d H:i:s'), 'last_check_source' => 'external'], 'id=?', [$sid]);
  if ($last === 'down') { $iid = DB::insert('incidents', ['service_id' => $sid, 'title' => "$n is unreachable", 'severity' => 'major', 'auto_opened' => 1]); DB::insert('incident_updates', ['incident_id' => $iid, 'status' => 'investigating', 'message' => 'Automatically opened from a failed check.']); }
}
DB::update('settings', ['value' => 'Demo Organisation'], '`key`="org_name"');
echo "Demo data created. Sign in with e.g. demo-admin@itoms.local / $pw\n";
