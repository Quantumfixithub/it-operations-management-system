<?php
use ITOMS\Database as DB;
group('Authentication');
$c = new Client(); $c->get('/login');
check('Login page renders with CSRF token', $c->code === 200 && $c->csrf !== null);
$c->post('/login', ['email' => 'demo-admin@itoms.local', 'password' => 'wrong-password']);
check('Invalid password is rejected (redirect back to /login)', $c->code === 302 && str_contains((string)$c->location, '/login'));
$c->get('/login'); check('Invalid login shows a generic error', $c->has('Incorrect email or password'));
$c->post('/login', ['email' => 'nobody@itoms.local', 'password' => 'x']); $c->get('/login');
check('Unknown email gives the same generic error (no user enumeration)', $c->has('Incorrect email or password'));
$c->post('/login', ['email' => 'demo-admin@itoms.local', 'password' => 'Demo-Password-2026']);
check('Valid login redirects to dashboard', $c->code === 302 && !str_contains((string)$c->location, '/login'), (string)$c->location);
$c->get('/'); check('Dashboard loads after login', $c->code === 200 && $c->has('Hello, Adaeze'));
check('Last login time recorded', (bool)DB::val('SELECT last_login_at FROM users WHERE email="demo-admin@itoms.local"'));
$c->post('/logout'); $c->get('/'); check('Logout ends the session (dashboard redirects to login)', $c->code === 302 && str_contains((string)$c->location, '/login'));
$g = new Client(); $g->get('/tickets'); check('Unauthenticated access to /tickets redirects to login', $g->code === 302 && str_contains((string)$g->location, '/login'));
$g->get('/api/sync/bootstrap'); check('Unauthenticated API call returns 401 JSON', $g->code === 401);
// Lockout
$l = new Client(); $l->get('/login'); for ($i = 0; $i < 5; $i++) { $l->post('/login', ['email' => 'lockout-test@itoms.local', 'password' => 'bad' . $i]); }
$l->get('/login'); $l->post('/login', ['email' => 'lockout-test@itoms.local', 'password' => 'bad']); $l->get('/login');
check('Rate limiting locks an email after 5 failures', $l->has('Too many failed attempts'));
// Suspended user
DB::exec('UPDATE users SET status="suspended" WHERE email="demo-employee3@itoms.local"');
$s = new Client(); $s->get('/login'); $s->post('/login', ['email' => 'demo-employee3@itoms.local', 'password' => 'Demo-Password-2026']); $s->get('/login');
check('Suspended account cannot sign in', $s->has('suspended'));
DB::exec('UPDATE users SET status="active" WHERE email="demo-employee3@itoms.local"');
// Suspension revokes live sessions
$e = as_user('demo-employee3'); $e->get('/'); check('Employee session works before suspension', $e->code === 200);
DB::exec('UPDATE users SET status="suspended" WHERE email="demo-employee3@itoms.local"'); $e->get('/'); check('Suspending a user kills their live session', $e->code === 302);
DB::exec('UPDATE users SET status="active" WHERE email="demo-employee3@itoms.local"');
// Password reset
$r = new Client(); $r->get('/forgot'); $r->post('/forgot', ['email' => 'demo-employee3@itoms.local']);
check('Password reset request accepted', $r->code === 302);
$row = DB::one('SELECT reset_token_hash FROM users WHERE email="demo-employee3@itoms.local"'); check('Reset token stored only as a hash (64 hex)', $row && preg_match('/^[0-9a-f]{64}$/', (string)$row['reset_token_hash']) === 1);
$tok = bin2hex(random_bytes(32)); DB::exec('UPDATE users SET reset_token_hash=?, reset_expires_at=DATE_ADD(UTC_TIMESTAMP(), INTERVAL 1 HOUR) WHERE email="demo-employee3@itoms.local"', [hash('sha256', $tok)]);
$r->get('/reset?token=' . $tok); check('Valid reset link shows the form', $r->code === 200 && $r->has('Choose a new password'));
$r->post('/reset', ['token' => $tok, 'password' => 'short', 'password2' => 'short']); $r->get('/reset?token=' . $tok);
check('Weak password is refused on reset', $r->has('at least 10 characters'));
$r->post('/reset', ['token' => $tok, 'password' => 'Demo-Password-2026', 'password2' => 'Demo-Password-2026']);
check('Reset with a strong password succeeds', $r->code === 302 && str_contains((string)$r->location, '/login'));
$r->get('/reset?token=' . $tok); check('Reset token is single-use', $r->code === 302);
DB::exec('UPDATE users SET reset_token_hash=?, reset_expires_at=DATE_SUB(UTC_TIMESTAMP(), INTERVAL 1 HOUR) WHERE email="demo-employee3@itoms.local"', [hash('sha256', $tok)]);
$r->get('/reset?token=' . $tok); check('Expired reset token is rejected', $r->code === 302);
// Session idle expiry: backdate the server-side activity marker inside the session file, then request a page.
$x = as_user('demo-employee'); $x->get('/'); check('Session valid before backdating', $x->code === 200);
preg_match('/ITOMSSESS\s+(\S+)/', (string)file_get_contents($x->jar), $m); $sf = ITOMS_ROOT . '/storage/sessions/sess_' . ($m[1] ?? 'none');
if (is_file($sf)) { file_put_contents($sf, preg_replace('/_last\|i:\d+;/', '_last|i:' . (time() - 86400) . ';', file_get_contents($sf))); $x->get('/'); check('Idle session expires after the configured lifetime', $x->code === 302 && str_contains((string)$x->location, '/login') || $x->code === 200 && $x->has('Sign in')); }
else { skip('Idle session expiry', 'session file not found at ' . $sf); }
check('Passwords stored with Argon2id or bcrypt', (bool)preg_match('/^\$(argon2id|2y)\$/', (string)DB::val('SELECT password_hash FROM users LIMIT 1')));
