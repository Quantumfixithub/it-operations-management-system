<?php
use ITOMS\Database as DB;
group('Equipment loans');
$run = bin2hex(random_bytes(3)); $uid = fn($e) => (int)DB::val('SELECT id FROM users WHERE email=?', ["$e@itoms.local"]);
$emp = as_user('demo-employee'); $emp2 = as_user('demo-employee2'); $mgr = as_user('demo-manager'); $tech = as_user('demo-technician'); $aud = as_user('demo-auditor');
$cat = (int)DB::val('SELECT id FROM asset_categories WHERE name="Laptops"');
$mk = function (string $n, string $status = 'available') use ($cat) { $id = DB::insert('assets', ['asset_tag' => 'TST' . bin2hex(random_bytes(5)), 'name' => $n, 'category_id' => $cat, 'status' => $status]); return $id; };
$lap = $mk('TEST loan laptop A'); $lap2 = $mk('TEST loan laptop B'); $dmg = $mk('TEST damaged laptop', 'damaged');
$from = gmdate('Y-m-d'); $to = gmdate('Y-m-d', time() + 4 * 86400);
$emp->get('/loans/new'); check('Employee can open the request form', $emp->code === 200 && $emp->has('TEST loan laptop A'));
$emp->post('/loans', ['reason' => 'Site visit', 'needed_from' => $from, 'expected_return' => $to, 'asset_ids' => [$lap]]);
check('Submitting a request redirects to it', $emp->code === 302 && preg_match('#/loans/(\d+)#', (string)$emp->location, $m) === 1); $L = (int)($m[1] ?? 0);
$l = DB::one('SELECT * FROM loan_requests WHERE id=?', [$L]); check('Loan reference generated and status Pending', preg_match('/^LN-\d{4}-\d{6}$/', (string)$l['reference']) === 1 && $l['status'] === 'pending');
$emp->get('/loans/new'); $emp->post('/loans', ['reason' => 'bad dates '.$run, 'needed_from' => $to, 'expected_return' => $from, 'asset_ids' => [$lap2]]); check('Return date before start date is refused', (int)DB::val('SELECT COUNT(*) FROM loan_requests WHERE reason=?', ['bad dates '.$run]) === 0);
$emp->get('/loans/new'); $emp->post('/loans', ['reason' => 'damaged item '.$run, 'needed_from' => $from, 'expected_return' => $to, 'asset_ids' => [$dmg]]); check('Damaged equipment cannot be requested', (int)DB::val('SELECT COUNT(*) FROM loan_requests WHERE reason=?', ['damaged item '.$run]) === 0);
$emp->get('/loans/new'); $emp->post('/loans', ['reason' => 'No items '.$run, 'needed_from' => $from, 'expected_return' => $to]); check('Request without items is refused', (int)DB::val('SELECT COUNT(*) FROM loan_requests WHERE reason=?', ['No items '.$run]) === 0);
$emp2->get('/loans/new'); $emp2->post('/loans', ['reason' => 'Same dates rival '.$run, 'needed_from' => $from, 'expected_return' => $to, 'asset_ids' => [$lap]]);
check('A rival pending request is allowed (approval decides)', (int)DB::val('SELECT COUNT(*) FROM loan_requests WHERE reason=?', ['Same dates rival '.$run]) === 1); $L2 = (int)DB::val('SELECT id FROM loan_requests WHERE reason=?', ['Same dates rival '.$run]);
// permissions
$emp->post("/loans/$L/decide", ['decision' => 'approve']); check('Employee cannot approve (403)', $emp->code === 403);
$tech->post("/loans/$L/decide", ['decision' => 'approve']); check('Technician cannot approve (403)', $tech->code === 403);
$emp2->get("/loans/$L"); check('Other employees cannot view someone else\'s loan (404)', $emp2->code === 404);
$mgr->get("/loans/$L"); $mgr->post("/loans/$L/decide", ['decision' => 'approve', 'note' => 'OK']);
check('Manager approves the request', DB::val('SELECT status FROM loan_requests WHERE id=?', [$L]) === 'approved' && (int)DB::val('SELECT COUNT(*) FROM loan_approvals WHERE loan_id=?', [$L]) === 1);
$mgr->post("/loans/$L2/decide", ['decision' => 'approve']);
check('Conflicting overlapping loan cannot be approved for the same asset', DB::val('SELECT status FROM loan_requests WHERE id=?', [$L2]) === 'pending');
$mgr->post("/loans/$L2/decide", ['decision' => 'reject', 'note' => 'Already reserved']); check('Manager can reject a request', DB::val('SELECT status FROM loan_requests WHERE id=?', [$L2]) === 'rejected');
$mgr->post("/loans/$L2/decide", ['decision' => 'approve']); check('A decided request cannot be decided again', DB::val('SELECT status FROM loan_requests WHERE id=?', [$L2]) === 'rejected');
// checkout
$emp->post("/loans/$L/checkout", []); check('Employee cannot check out equipment (403)', $emp->code === 403);
$mgr->get("/loans/$L"); $tech->get("/loans/$L"); $tech->post("/loans/$L/checkout", ['cond' => [$lap => 'good']]);
check('Technician checks out: loan Checked out, asset On Loan', DB::val('SELECT status FROM loan_requests WHERE id=?', [$L]) === 'checked_out' && DB::val('SELECT status FROM assets WHERE id=?', [$lap]) === 'on_loan');
check('Condition before checkout recorded', DB::val('SELECT condition_out FROM loan_items WHERE loan_id=? AND asset_id=?', [$L, $lap]) === 'good');
$emp->get("/loans/new"); $emp->post('/loans', ['reason' => 'borrow on-loan item '.$run, 'needed_from' => $from, 'expected_return' => $to, 'asset_ids' => [$lap]]);
check('Item that is out on loan cannot be double-booked for overlapping dates', (int)DB::val('SELECT COUNT(*) FROM loan_requests WHERE reason=?', ['borrow on-loan item '.$run]) === 0);
$tech->post("/loans/$L/checkout", ['cond' => [$lap => 'good']]); check('Cannot check out twice', DB::val('SELECT COUNT(*) FROM asset_assignments WHERE asset_id=? AND event="checked_out"', [$lap]) == 1);
$emp->get("/loans/$L/receipt"); check('Printable receipt available after checkout', $emp->code === 200 && $emp->has('Equipment loan receipt'));
// Race condition: two checkouts of two different approved loans for the same asset, simulated via DB locking
$a = DB::insert('assets', ['asset_tag' => 'TST' . bin2hex(random_bytes(5)), 'name' => 'TEST race laptop', 'category_id' => $cat, 'status' => 'available']);
foreach ([1, 2] as $i) { $id = DB::insert('loan_requests', ['reference' => 'LN-RACE' . $i . bin2hex(random_bytes(2)), 'requester_id' => $uid('demo-employee'), 'reason' => 'race', 'needed_from' => gmdate('Y-m-d', time() - 86400), 'expected_return' => gmdate('Y-m-d', time() + 86400), 'status' => 'approved']); DB::insert('loan_items', ['loan_id' => $id, 'asset_id' => $a]); $race[] = $id; }
ITOMS\Auth::reset(); $_SESSION = ['uid' => $uid('demo-technician')]; $r1 = ITOMS\LoanService::checkout($race[0], []); $r2 = ITOMS\LoanService::checkout($race[1], []);
check('Second checkout of the same asset is blocked by status check under row lock', $r1 === null && is_string($r2) && str_contains($r2, 'cannot be checked out'), (string)$r2);
// return
$tech->post("/loans/$L/return", ['cond' => [$lap => 'fair'], 'report' => [$lap => 'none']]);
check('Return: loan Returned, asset Available with new condition', DB::val('SELECT status FROM loan_requests WHERE id=?', [$L]) === 'returned' && DB::val('SELECT status FROM assets WHERE id=?', [$lap]) === 'available' && DB::val('SELECT asset_condition FROM assets WHERE id=?', [$lap]) === 'fair');
check('Condition after return and actual return date recorded', DB::val('SELECT condition_in FROM loan_items WHERE loan_id=? AND asset_id=?', [$L, $lap]) === 'fair' && (bool)DB::val('SELECT returned_at FROM loan_requests WHERE id=?', [$L]));
// damaged return
$emp->get('/loans/new'); $emp->post('/loans', ['reason' => 'Damage scenario '.$run, 'needed_from' => $from, 'expected_return' => $to, 'asset_ids' => [$lap2]]); $D = (int)DB::val('SELECT id FROM loan_requests WHERE reason=?', ['Damage scenario '.$run]);
$mgr->post("/loans/$D/decide", ['decision' => 'approve']); $tech->get("/loans/$D"); $tech->post("/loans/$D/checkout", ['cond' => [$lap2 => 'good']]);
$tech->post("/loans/$D/return", ['cond' => [$lap2 => 'broken'], 'report' => [$lap2 => 'damaged'], 'note' => [$lap2 => 'Cracked screen']]);
check('Damaged return marks the asset Damaged and keeps the report', DB::val('SELECT status FROM assets WHERE id=?', [$lap2]) === 'damaged' && DB::val('SELECT report FROM loan_items WHERE loan_id=? AND asset_id=?', [$D, $lap2]) === 'damaged');
// overdue
$o = DB::insert('loan_requests', ['reference' => 'LN-OVD' . bin2hex(random_bytes(3)), 'requester_id' => $uid('demo-employee'), 'reason' => 'overdue test', 'needed_from' => gmdate('Y-m-d', time() - 9 * 86400), 'expected_return' => gmdate('Y-m-d', time() - 2 * 86400), 'status' => 'checked_out']);
$mgr->get('/loans'); check('Overdue loans are flagged automatically', DB::val('SELECT status FROM loan_requests WHERE id=?', [$o]) === 'overdue');
check('Overdue loan notified the borrower', (int)DB::val('SELECT COUNT(*) FROM notifications WHERE user_id=? AND title LIKE "Equipment return overdue%"', [$uid('demo-employee')]) >= 1);
$cancelId = $emp->get('/loans/new') && $emp->post('/loans', ['reason' => 'to cancel '.$run, 'needed_from' => gmdate('Y-m-d', time() + 20 * 86400), 'expected_return' => gmdate('Y-m-d', time() + 22 * 86400), 'asset_ids' => [$lap]]) ? (int)DB::val('SELECT id FROM loan_requests WHERE reason=?', ['to cancel '.$run]) : 0;
$emp->get("/loans/$cancelId"); $emp->post("/loans/$cancelId/cancel"); check('Requester can cancel a pending request', DB::val('SELECT status FROM loan_requests WHERE id=?', [$cancelId]) === 'cancelled');
$aud->get('/loans'); check('Auditor sees all loans (read-only)', $aud->code === 200 && $aud->has('Borrower'));
$aud->post("/loans/$D/decide", ['decision' => 'approve']); check('Auditor cannot decide loans (403)', $aud->code === 403);
