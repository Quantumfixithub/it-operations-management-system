<?php
use ITOMS\Database as DB;
group('Helpdesk');
$emp = as_user('demo-employee'); $mgr = as_user('demo-manager'); $tech = as_user('demo-technician'); $emp2 = as_user('demo-employee2');
$cat = (int)DB::val('SELECT id FROM ticket_categories WHERE name="Software"');
$uuid = bin2hex(random_bytes(4)) . '-0000-4000-8000-' . bin2hex(random_bytes(6));
$emp->get('/tickets/new'); check('Employee can open the new-ticket form', $emp->code === 200);
$subject = 'TEST ticket ' . bin2hex(random_bytes(3));
$emp->post('/tickets', ['subject' => $subject, 'description' => 'Excel crashes on open <script>alert(1)</script>', 'category_id' => $cat, 'priority' => 'high', 'client_uuid' => $uuid]);
check('Creating a ticket redirects to its page', $emp->code === 302 && preg_match('#/tickets/(\d+)#', (string)$emp->location, $m) === 1, (string)$emp->location);
$tid = (int)($m[1] ?? 0); $t = DB::one('SELECT * FROM tickets WHERE id=?', [$tid]);
check('Ticket reference generated (TKT-YYYY-######)', (bool)preg_match('/^TKT-\d{4}-\d{6}$/', (string)$t['reference']));
check('Ticket enters the queue as Open and unassigned', $t['status'] === 'open' && $t['assignee_id'] === null);
check('SLA record created from the priority', (bool)DB::val('SELECT 1 FROM ticket_sla WHERE ticket_id=?', [$tid]));
check('Ticket creation recorded in history', (int)DB::val('SELECT COUNT(*) FROM ticket_history WHERE ticket_id=? AND action="created"', [$tid]) === 1);
$emp->get("/tickets/$tid"); check('Ticket description is HTML-escaped (no stored XSS)', $emp->has('&lt;script&gt;alert(1)&lt;/script&gt;') && !$emp->has('<script>alert(1)'));
$emp->get('/tickets/new'); $emp->post('/tickets', ['subject' => $subject . ' dup', 'description' => 'again', 'category_id' => $cat, 'priority' => 'low', 'client_uuid' => $uuid]);
check('Same client UUID does not create a duplicate ticket', (int)DB::val('SELECT COUNT(*) FROM tickets WHERE client_uuid=?', [$uuid]) === 1);
// Assignment
$techId = (int)DB::val('SELECT id FROM users WHERE email="demo-technician@itoms.local"');
$mgr->get("/tickets/$tid"); check('Manager sees assign controls', $mgr->has('Save assignment'));
$mgr->post("/tickets/$tid/assign", ['assignee_id' => $techId]);
$t = DB::one('SELECT * FROM tickets WHERE id=?', [$tid]); check('Manager can assign a ticket (status becomes Assigned)', (int)$t['assignee_id'] === $techId && $t['status'] === 'assigned');
check('Assignee received an in-app notification', (int)DB::val('SELECT COUNT(*) FROM notifications WHERE user_id=? AND title LIKE ?', [$techId, 'Ticket assigned: ' . $t['reference']]) === 1);
$emp->post("/tickets/$tid/assign", ['assignee_id' => $techId]); check('Employee cannot assign tickets (403)', $emp->code === 403);
$tech->post("/tickets/$tid/assign", ['assignee_id' => $techId]); check('Technician without tickets.assign cannot assign (403)', $tech->code === 403);
// Update with optimistic concurrency
$tech->get("/tickets/$tid"); $tech->post("/tickets/$tid/update", ['version' => $t['version'], 'status' => 'in_progress', 'priority' => 'high', 'category_id' => $cat, 'resolution_notes' => '']);
$t2 = DB::one('SELECT * FROM tickets WHERE id=?', [$tid]); check('Technician can move ticket to In Progress', $t2['status'] === 'in_progress' && (int)$t2['version'] === (int)$t['version'] + 1);
$tech->post("/tickets/$tid/update", ['version' => $t['version'], 'status' => 'pending']); $tech->get("/tickets/$tid");
check('Stale version is rejected (optimistic concurrency)', $tech->has('changed by someone else') && DB::val('SELECT status FROM tickets WHERE id=?', [$tid]) === 'in_progress');
$tech->post("/tickets/$tid/update", ['version' => $t2['version'], 'status' => 'resolved']); $tech->get("/tickets/$tid");
check('Resolving without notes is refused', $tech->has('resolution notes') && DB::val('SELECT status FROM tickets WHERE id=?', [$tid]) === 'in_progress');
$tech->post("/tickets/$tid/update", ['version' => $t2['version'], 'status' => 'closed', 'resolution_notes' => 'x']);
check('Technician cannot close a ticket (needs tickets.close)', DB::val('SELECT status FROM tickets WHERE id=?', [$tid]) !== 'closed');
// Comments
$emp->get("/tickets/$tid"); $emp->post("/tickets/$tid/comment", ['body' => 'It happens only with big files.']);
check('Requester can comment', (int)DB::val('SELECT COUNT(*) FROM ticket_comments WHERE ticket_id=? AND is_internal=0', [$tid]) === 1);
$tech->get("/tickets/$tid"); $tech->post("/tickets/$tid/comment", ['body' => 'INTERNAL secret note', 'internal' => '1']);
$emp->get("/tickets/$tid"); check('Internal notes are hidden from the requester', !$emp->has('INTERNAL secret note'));
$tech->get("/tickets/$tid"); check('Internal notes are visible to technicians', $tech->has('INTERNAL secret note'));
$emp->post("/tickets/$tid/comment", ['body' => 'sneaky', 'internal' => '1']);
check('Employee cannot force an internal note', (int)DB::val('SELECT COUNT(*) FROM ticket_comments WHERE ticket_id=? AND is_internal=1 AND body="sneaky"', [$tid]) === 0);
// Attachments
$png = tempnam(sys_get_temp_dir(), 'png'); $im = imagecreatetruecolor(4, 4); imagepng($im, $png);
$emp->get("/tickets/$tid"); $emp->postFile("/tickets/$tid/attach", [], 'file', $png, 'shot.png', 'image/png');
$att = DB::one('SELECT * FROM ticket_attachments WHERE ticket_id=?', [$tid]); check('Screenshot upload accepted', (bool)$att);
check('Stored under a random name outside the web root', $att && !str_contains($att['stored_name'], 'shot') && is_file(ITOMS_ROOT . '/storage/private_uploads/' . $att['stored_name']) && !is_file(ITOMS_ROOT . '/public/uploads/' . $att['stored_name']));
$emp->get('/attachments/' . $att['id']); check('Requester can download their attachment', $emp->code === 200 && str_starts_with($emp->headers['content-type'] ?? '', 'image/png'));
$emp2->get('/attachments/' . $att['id']); check('Other employee cannot download it (IDOR blocked, 404)', $emp2->code === 404);
$php = tempnam(sys_get_temp_dir(), 'ph'); file_put_contents($php, '<?php echo 1;');
$emp->get("/tickets/$tid"); $emp->postFile("/tickets/$tid/attach", [], 'file', $php, 'evil.php', 'application/x-php'); check('PHP file upload is rejected', (int)DB::val('SELECT COUNT(*) FROM ticket_attachments WHERE ticket_id=?', [$tid]) === 1);
$emp->get("/tickets/$tid"); $emp->postFile("/tickets/$tid/attach", [], 'file', $php, 'evil.png', 'image/png'); check('Disguised file (.png extension, PHP content) is rejected', (int)DB::val('SELECT COUNT(*) FROM ticket_attachments WHERE ticket_id=?', [$tid]) === 1);
// Resolve, confirm, close
$tech->get("/tickets/$tid"); $tech->post("/tickets/$tid/update", ['version' => DB::val('SELECT version FROM tickets WHERE id=?', [$tid]), 'status' => 'resolved', 'resolution_notes' => 'Reinstalled Office.']);
check('Technician can resolve with notes', DB::val('SELECT status FROM tickets WHERE id=?', [$tid]) === 'resolved');
$emp->get("/tickets/$tid"); check('Requester is asked to confirm resolution', $emp->has('IT marked this as resolved'));
$emp2->post("/tickets/$tid/confirm", ['decision' => 'accept', 'rating' => 5]); check('Another user cannot confirm (404)', $emp2->code === 404);
$emp->post("/tickets/$tid/confirm", ['decision' => 'accept', 'rating' => 5, 'comment' => 'Thanks']);
check('Requester confirmation closes the ticket and stores feedback', DB::val('SELECT status FROM tickets WHERE id=?', [$tid]) === 'closed' && (int)DB::val('SELECT rating FROM ticket_feedback WHERE ticket_id=?', [$tid]) === 5);
$emp->post("/tickets/$tid/comment", ['body' => 'late']); check('Comments on a closed ticket are refused', (int)DB::val('SELECT COUNT(*) FROM ticket_comments WHERE ticket_id=? AND body="late"', [$tid]) === 0);
// Reopen path
$emp->get('/tickets/new'); $emp->post('/tickets', ['subject' => 'TEST reopen', 'description' => 'd', 'category_id' => $cat, 'priority' => 'low']); preg_match('#/tickets/(\d+)#', (string)$emp->location, $m2); $t2id = (int)$m2[1];
$mgr->get("/tickets/$t2id"); $mgr->post("/tickets/$t2id/update", ['version' => 1, 'status' => 'resolved', 'resolution_notes' => 'Tried this']);
$emp->get("/tickets/$t2id"); $emp->post("/tickets/$t2id/confirm", ['decision' => 'reopen', 'comment' => 'Still broken']);
check('Requester can reopen a resolved ticket', DB::val('SELECT status FROM tickets WHERE id=?', [$t2id]) === 'in_progress');
// Visibility
$emp2->get("/tickets/$tid"); check('Employees cannot open other people\'s tickets (404)', $emp2->code === 404);
$emp->get('/tickets'); check('Employee list shows own tickets only', $emp->has($subject) && !$emp->has('Server room temperature alarm'));
$mgr->get('/tickets?q=' . urlencode($subject)); check('Search finds the ticket for staff', $mgr->has($subject));
$mgr->get('/tickets?status=active&priority=critical'); check('Filtering by priority/status works', $mgr->code === 200 && $mgr->has('Server room temperature alarm'));
$mgr->get('/tickets?page=1'); check('Ticket list paginates', $mgr->code === 200 && $mgr->has('Reference'));
// Links to assets/services/KB
$asset = (int)DB::val('SELECT id FROM assets LIMIT 1'); $svc = (int)DB::val('SELECT id FROM monitored_services LIMIT 1'); $kb = (int)DB::val('SELECT id FROM kb_articles WHERE status="published" LIMIT 1');
$mgr->get("/tickets/$tid"); $mgr->post("/tickets/$tid/update", ['version' => DB::val('SELECT version FROM tickets WHERE id=?', [$tid]), 'status' => 'closed', 'asset_id' => $asset, 'service_id' => $svc, 'kb_article_id' => $kb]);
$r = DB::one('SELECT asset_id, service_id, kb_article_id FROM tickets WHERE id=?', [$tid]); check('Tickets can be linked to an asset, service and article', (int)$r['asset_id'] === $asset && (int)$r['service_id'] === $svc && (int)$r['kb_article_id'] === $kb);
// SLA escalation
$e = DB::insert('tickets', ['reference' => 'TKT-TEST-' . bin2hex(random_bytes(3)), 'subject' => 'TEST overdue', 'description' => 'x', 'category_id' => $cat, 'priority' => 'medium', 'requester_id' => 5, 'created_at' => gmdate('Y-m-d H:i:s', time() - 9 * 86400)]);
DB::insert('ticket_sla', ['ticket_id' => $e, 'response_due_at' => gmdate('Y-m-d H:i:s', time() - 8 * 86400), 'resolution_due_at' => gmdate('Y-m-d H:i:s', time() - 6 * 86400)]); DB::exec('DELETE FROM settings WHERE `key`="last_escalation_run"');
$mgr->get('/tickets'); $row = DB::one('SELECT priority, escalated FROM tickets WHERE id=?', [$e]); check('Overdue ticket is escalated automatically (medium → high)', $row['priority'] === 'high' && (int)$row['escalated'] === 1);
