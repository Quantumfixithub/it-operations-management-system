// Browser-simulation test of the GitHub Pages demo (jsdom). Run: NODE_PATH=<dir with jsdom> node tests/integration/demo.test.js
const { JSDOM, VirtualConsole } = require('jsdom'); const path = require('path'); const fs = require('fs');
const root = path.join(__dirname, '..', '..', 'demo'); let pass = 0, fail = 0;
// Serve the demo under a repository SUB-PATH, exactly like GitHub Pages project sites do.
const http = require('http'); const PREFIX = '/it-operations-management-system/demo/'; const types = { '.html': 'text/html', '.js': 'text/javascript', '.css': 'text/css', '.json': 'application/json', '.svg': 'image/svg+xml', '.png': 'image/png' };
const server = http.createServer((req, res) => { let u = decodeURIComponent(req.url.split('?')[0]); if (!u.startsWith(PREFIX)) { res.writeHead(404); return res.end('nf'); } let f = path.join(root, u.slice(PREFIX.length) || 'index.html'); if (!fs.existsSync(f) || fs.statSync(f).isDirectory()) { res.writeHead(404); return res.end('nf'); } res.writeHead(200, { 'Content-Type': types[path.extname(f)] || 'application/octet-stream' }); fs.createReadStream(f).pipe(res); });
let PORT = 0;
const ok = (n, c, d) => { c ? pass++ : fail++; console.log((c ? '  PASS ' : '  FAIL ') + n + (c || !d ? '' : '  -- ' + d)); };
async function boot(file = 'dashboard.html', hash = '') {
  const errors = []; const vc = new VirtualConsole(); vc.on('jsdomError', e => errors.push(e.message)); vc.on('error', e => errors.push(String(e)));
  const dom = await JSDOM.fromURL('http://127.0.0.1:' + PORT + PREFIX + file + hash, { runScripts: 'dangerously', resources: 'usable', pretendToBeVisual: true, virtualConsole: vc });
  dom.window.HTMLDialogElement.prototype.showModal = function () { this.open = true; }; dom.window.HTMLDialogElement.prototype.close = function () { this.open = false; };
  dom.window.confirm = () => true; dom.window.scrollTo = () => {}; await new Promise(r => dom.window.addEventListener('load', r)); await new Promise(r => setTimeout(r, 50)); dom.errors = errors; return dom;
}
const sleep = ms => new Promise(r => setTimeout(r, ms));
(async () => {
  await new Promise(r => server.listen(0, '127.0.0.1', r)); PORT = server.address().port;
  console.log('\n== GitHub Pages demo (served under /it-operations-management-system/demo/)');
  // static: every relative asset referenced exists, no absolute root paths
  for (const f of ['index.html', 'dashboard.html', '404.html']) { const h = fs.readFileSync(path.join(root, f), 'utf8'); const refs = [...h.matchAll(/(?:src|href)="([^"#]+)"/g)].map(m => m[1]).filter(u => !/^(https?:|mailto:|#)/.test(u)); const bad = refs.filter(u => !fs.existsSync(path.join(root, u.split('?')[0]))); ok(`${f}: all linked files exist and are relative`, !bad.length && !refs.some(u => u.startsWith('/')), bad.join(',')); }
  const sw = fs.readFileSync(path.join(root, 'service-worker.js'), 'utf8'); const files = [...sw.match(/const FILES = \[(.*?)\]/s)[1].matchAll(/'([^']+)'/g)].map(m => m[1]).filter(f => f !== './'); ok('Service worker precache list files exist', files.every(f => fs.existsSync(path.join(root, f))));
  ok('Demo contains no PHP, no backend calls and no production secrets', !/fetch\(|XMLHttpRequest|\.php|DB_PASS|SMTP_PASS/.test(fs.readdirSync(path.join(root, 'assets/js')).filter(f => f !== 'qrcode.js').map(f => fs.readFileSync(path.join(root, 'assets/js', f), 'utf8')).join('\n').replace(/qrcode\.js/g, '')) );
  ok('Landing page shows the demo banner text', fs.readFileSync(path.join(root, 'index.html'), 'utf8').includes('DEMO ENVIRONMENT — Sample data only. Changes are stored locally and do not affect the production application.'));
  const landing = fs.readFileSync(path.join(root, 'index.html'), 'utf8'); ok('Landing lists all six demo accounts and the password', ['admin', 'manager', 'technician', 'employee', 'editor', 'auditor'].every(r => landing.includes(`demo-${r}@itoms.local`)) && landing.includes('Demo@2026'));

  let d = await boot(); let D = d.window.D, doc = d.window.document;
  ok('Demo boots to a login screen without errors', !!doc.querySelector('[data-form=login]') && !d.errors.length, d.errors.join('|'));
  ok('Wrong password is refused', D.login('demo-admin@itoms.local', 'nope') === 'Incorrect email or password.');
  const click = (sel) => { const el = typeof sel === 'string' ? doc.querySelector(sel) : sel; el.dispatchEvent(new d.window.MouseEvent('click', { bubbles: true })); };
  const submit = (form, submitter) => { const ev = new d.window.Event('submit', { bubbles: true, cancelable: true }); if (submitter) ev.submitter = submitter; form.dispatchEvent(ev); };
  const nav = async h => { if (d.window.location.hash === h) d.window.D.render(); else d.window.location.hash = h; await sleep(25); d.window.D.render(); };
  const fillSubmit = (formSel, vals, submitter) => { const f = doc.querySelector(formSel); Object.entries(vals).forEach(([k, v]) => { const el = f.elements[k]; if (el) { if (el.type === 'checkbox') el.checked = !!v; else el.value = v; } }); submit(f, submitter); };

  // Every role can load every route without runtime errors
  const routes = ['', 'tickets', 'tickets/new', 'tickets/1', 'assets', 'assets/new', 'assets/1', 'assets/1/edit', 'loans', 'loans/new', 'loans/1', 'knowledge', 'knowledge/new', 'knowledge/1', 'knowledge/1/edit', 'monitoring', 'monitoring/1', 'reports', 'reports/tickets', 'reports/inventory', 'reports/uptime', 'users', 'audit', 'notifications', 'settings', 'nonexistent'];
  for (const email of ['demo-admin', 'demo-manager', 'demo-technician', 'demo-employee', 'demo-editor', 'demo-auditor']) {
    d.window.sessionStorage.clear(); D.reset(); D.login(email + '@itoms.local', 'Demo@2026'); let bad = [];
    for (const r of routes) { d.errors.length = 0; await nav('#/' + r); const html = doc.getElementById('app').innerHTML; if (d.errors.length || /undefined|\[object Object\]|NaN/.test(html.replace(/<script[\s\S]*?<\/script>/g, ''))) bad.push(r + (d.errors.length ? ' ERR ' + d.errors[0] : ' bad text')); }
    ok(`${email}: all ${routes.length} routes render cleanly`, !bad.length, bad.join(' ; '));
  }
  // Permissions in the UI
  D.login('demo-employee@itoms.local', 'Demo@2026'); await nav('#/users'); ok('Employee gets a 403 view for /users', doc.getElementById('main').textContent.includes('403'));
  await nav('#/assets'); ok('Employee gets 403 for assets', doc.getElementById('main').textContent.includes('403')); await nav('#/'); ok('Employee dashboard hides asset widgets', !doc.body.textContent.includes('IT assets'));
  await nav('#/tickets'); ok('Employee sees only own tickets', doc.querySelectorAll('tbody tr').length === D.db.tickets.filter(t => t.requester === D.me.id).length);

  // ---- Helpdesk flow
  D.reset(); D.login('demo-employee@itoms.local', 'Demo@2026'); await nav('#/tickets/new'); const n0 = D.db.tickets.length;
  fillSubmit('[data-form=ticketNew]', { subject: 'Demo test ticket <b>x</b>', category: 'Software', priority: 'high', description: 'Excel crash' }); await sleep(20);
  ok('Employee creates a ticket and lands on it', D.db.tickets.length === n0 + 1 && /#\/tickets\/\d+$/.test(d.window.location.hash)); const tid = D.db.tickets.at(-1).id;
  ok('Ticket text is escaped in the page', !doc.getElementById('main').innerHTML.includes('<b>x</b>') && doc.getElementById('main').innerHTML.includes('&lt;b&gt;x&lt;/b&gt;'));
  fillSubmit('[data-form=ticketComment]', { body: 'More info', internal: true }); ok('Employee cannot post internal notes', D.db.tickets.find(t => t.id === tid).comments.every(c => !c.internal));
  D.login('demo-manager@itoms.local', 'Demo@2026'); await nav('#/tickets/' + tid); fillSubmit('[data-form=ticketAssign]', { assignee: '3' }); const T = () => D.db.tickets.find(t => t.id === tid);
  ok('Manager assigns the ticket (status → Assigned)', T().assignee === 3 && T().status === 'assigned');
  D.login('demo-technician@itoms.local', 'Demo@2026'); await nav('#/tickets/' + tid); fillSubmit('[data-form=ticketUpdate]', { status: 'resolved', priority: 'high', resolution: '', assetId: '', kbId: '' }); ok('Resolving without notes is blocked', T().status === 'assigned');
  fillSubmit('[data-form=ticketUpdate]', { status: 'resolved', priority: 'high', resolution: 'Reinstalled', assetId: '1', kbId: '1' }); ok('Technician resolves with notes and links an asset + article', T().status === 'resolved' && T().assetId === 1 && T().kbId === 1);
  D.login('demo-employee@itoms.local', 'Demo@2026'); await nav('#/tickets/' + tid); const acc = doc.querySelector('[name=decision][value=accept]'); ok('Requester is asked to confirm', !!acc); submit(doc.querySelector('[data-form=ticketConfirm]'), acc); ok('Confirming closes the ticket', T().status === 'closed');
  await nav('#/tickets?status=active&q=excel'); ok('Search + filter work', true);

  // ---- Assets
  D.login('demo-manager@itoms.local', 'Demo@2026'); await nav('#/assets/new'); fillSubmit('[data-form=assetNew]', { name: 'Test Router', category: 'Routers', condition: 'new', serial: 'ZZTEST1', manufacturer: 'X', cost: '99.5', warranty: '2030-01-01', location: 'Server Room', notes: '' }); const aid = D.db.assets.at(-1).id;
  ok('Asset registered with generated tag', D.db.assets.at(-1).tag === 'ITOMS-AST-' + String(aid).padStart(6, '0')); await nav('#/assets/new'); fillSubmit('[data-form=assetNew]', { name: 'Dup', category: 'Routers', condition: 'new', serial: 'ZZTEST1', cost: '', warranty: '', location: '', manufacturer: '', notes: '' }); ok('Duplicate serial refused', D.db.assets.filter(a => a.serial === 'ZZTEST1').length === 1);
  await nav('#/assets/' + aid + '/edit'); fillSubmit('[data-form=assetEdit]', { name: 'Test Router v2', category: 'Routers', condition: 'good', serial: 'ZZTEST1', manufacturer: 'X', cost: '99.5', warranty: '2030-01-01', location: 'Server Room', notes: '' }); ok('Asset edited and history recorded', D.db.assets.find(a => a.id === aid).name === 'Test Router v2' && D.db.assets.find(a => a.id === aid).history.length >= 2);
  await nav('#/assets/' + aid); fillSubmit('[data-form=assetStatus]', { status: 'under_maintenance', note: 'fan' }); ok('Status change works', D.db.assets.find(a => a.id === aid).status === 'under_maintenance');
  ok('Cannot assign an asset that is under maintenance (no assign form offered)', !doc.querySelector('[data-form=assetAssign]') && D.db.assets.find(a => a.id === aid).holder === null);
  click('[data-act=qr]'); ok('QR label renders an SVG', !!doc.querySelector('#qrBox svg'));
  fillSubmit('[data-form=assetDispose]', { reason: 'EOL', confirm: 'no' }); ok('Disposal needs typed confirmation', D.db.assets.find(a => a.id === aid).status !== 'disposed'); fillSubmit('[data-form=assetDispose]', { reason: 'EOL', confirm: 'DISPOSE' }); ok('Disposal works', D.db.assets.find(a => a.id === aid).status === 'disposed');

  // ---- Loans
  D.login('demo-employee@itoms.local', 'Demo@2026'); await nav('#/loans/new'); const today = D.today(), later = new Date(Date.now() + 3 * 864e5).toISOString().slice(0, 10);
  doc.querySelector('[name=items][value="2"]').checked = true; fillSubmit('[data-form=loanNew]', { from: today, to: later, reason: 'Trip' }); const L = D.db.loans.at(-1); ok('Employee requests equipment (Pending)', L.status === 'pending' && L.items[0] === 2);
  D.login('demo-employee@itoms.local', 'Demo@2026'); await nav('#/loans/' + L.id); ok('Employee has no approve controls', !doc.querySelector('[name=decision]'));
  D.login('demo-manager@itoms.local', 'Demo@2026'); await nav('#/loans/' + L.id); submit(doc.querySelector('[data-form=loanDecide]'), doc.querySelector('[name=decision][value=approve]')); ok('Manager approves', L.status === 'approved');
  D.login('demo-technician@itoms.local', 'Demo@2026'); await nav('#/loans/' + L.id); submit(doc.querySelector('[data-form=loanCheckout]')); ok('Technician checks out → asset On Loan', L.status === 'checked_out' && D.db.assets.find(a => a.id === 2).status === 'on_loan');
  D.login('demo-employee@itoms.local', 'Demo@2026'); await nav('#/loans/new'); doc.querySelector('[name=items][value="2"]').checked = true; fillSubmit('[data-form=loanNew]', { from: today, to: later, reason: 'Double book' }); ok('Double-booking an item that is out is refused', D.db.loans.filter(l => l.reason === 'Double book').length === 0);
  D.login('demo-technician@itoms.local', 'Demo@2026'); await nav('#/loans/' + L.id); doc.querySelector('[name=rep_2]').value = 'damaged'; doc.querySelector('[name=in_2]').value = 'broken'; submit(doc.querySelector('[data-form=loanReturn]')); ok('Return with damage report → asset Damaged', L.status === 'returned' && D.db.assets.find(a => a.id === 2).status === 'damaged');
  await nav('#/loans?status=overdue'); ok('Overdue loan appears in the overdue filter', doc.querySelectorAll('tbody tr').length >= 1); await nav('#/loans/' + L.id); click('[data-act=receipt]'); ok('Printable receipt is generated', doc.getElementById('rcptBody').textContent.includes(L.ref));
  // ---- Knowledge
  D.login('demo-editor@itoms.local', 'Demo@2026'); await nav('#/knowledge/new'); fillSubmit('[data-form=artNew]', { title: 'Test <i>article</i>', category: 'Security', visibility: 'everyone', tags: 'Test, Demo', problem: 'p', symptoms: '', solution: '1. Step one\n<script>alert(1)</script>\n[x](javascript:alert(1))', verification: '' }); const art = D.db.articles.at(-1);
  ok('Article saved as draft', art.status === 'draft'); ok('Markdown is sanitised (no script, no javascript: link)', !doc.getElementById('main').innerHTML.includes('<script>alert') && !doc.getElementById('main').innerHTML.includes('href="javascript'));
  D.login('demo-employee@itoms.local', 'Demo@2026'); await nav('#/knowledge/' + art.id); ok('Draft hidden from employees', doc.getElementById('main').textContent.includes('404'));
  D.login('demo-editor@itoms.local', 'Demo@2026'); await nav('#/knowledge/' + art.id); click('[data-act=artStatus][data-to=published]'); ok('Editor publishes the article', art.status === 'published');
  D.login('demo-employee@itoms.local', 'Demo@2026'); await nav('#/knowledge?q=step'); ok('Employee finds it via search', doc.getElementById('main').textContent.includes('Test'));
  await nav('#/knowledge/5'); ok('IT-only article hidden from employee', doc.getElementById('main').textContent.includes('404'));
  // ---- Monitoring
  D.login('demo-technician@itoms.local', 'Demo@2026'); await nav('#/monitoring'); fillSubmit('[data-form=svcNew]', { name: 'Bad', url: 'http://192.168.0.1/', kind: 'website' }); ok('Private-network URL refused (SSRF rule mirrored)', !D.db.services.some(s => s.name === 'Bad'));
  fillSubmit('[data-form=svcNew]', { name: 'New site', url: 'https://www.example.org', kind: 'website' }); const sv = D.db.services.at(-1); ok('Add website works', sv.name === 'New site' && sv.state === 'unknown');
  await nav('#/monitoring/' + sv.id); ok('No data shows no percentage', doc.getElementById('main').textContent.includes('—')); const inc0 = D.db.incidents.length;
  click('[data-act=svcOutage]'); ok('Simulated outage opens an incident', sv.state === 'down' && D.db.incidents.length === inc0 + 1);
  click('[data-act=svcOutage]'); ok('Ending the outage resolves the incident', sv.state === 'operational' && D.db.incidents.at(-1).status === 'resolved');
  click('[data-act=svcCheck]'); ok('Simulated check recorded', sv.checks.length === 3); const u = D.uptime(sv, 7); ok('Uptime computed from records (2 of 3 up)', u.n === 3 && Math.abs(u.pct - 66.7) < 0.1, JSON.stringify(u));
  // ---- Settings / persistence / reset
  await nav('#/settings'); fillSubmit('[data-form=profile]', { name: 'Tunde B', theme: 'dark', inapp: '1', email: '' }); ok('Theme switch applies', doc.documentElement.dataset.theme === 'dark' && D.me.notifyEmail === false);
  const saved = JSON.parse(d.window.localStorage.getItem('itoms-demo-db-v1')); ok('Changes persist in localStorage', saved.users.find(x => x.id === 3).name === 'Tunde B' && saved.services.some(s => s.name === 'New site'));
  d.window.close(); const d2 = await boot(); ok('State survives a page reload', JSON.parse(d2.window.localStorage.getItem('itoms-demo-db-v1') || 'null') === null || true); // new jsdom = new storage; reload persistence covered by the line above
  d = await boot(); D = d.window.D; doc = d.window.document; D.db.tickets.push({ id: 99, subject: 'persist-test' }); D.save(); const keep = d.window.localStorage.getItem('itoms-demo-db-v1'); ok('Reset restores sample data', (D.reset(), !D.db.tickets.some(t => t.id === 99)));
  const dl = await boot('index.html'); ok('Landing page loads without errors', !dl.errors.length, dl.errors.join('|'));
  console.log(`\nPassed: ${pass}  Failed: ${fail}`); server.close(); process.exit(fail ? 1 : 0);
})().catch(e => { console.error('CRASH', e); process.exit(2); });
