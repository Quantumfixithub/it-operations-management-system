// Runtime test of public/assets/js/offline.js (IndexedDB queue + sync) using jsdom + fake-indexeddb + a mocked server.
// Run: NODE_PATH=<dir with jsdom & fake-indexeddb> node tests/offline/queue.test.js
const { JSDOM } = require('jsdom'); const { indexedDB, IDBKeyRange } = require('fake-indexeddb'); const fs = require('fs'); const path = require('path');
const src = fs.readFileSync(path.join(__dirname, '..', '..', 'public', 'assets', 'js', 'offline.js'), 'utf8');
let pass = 0, fail = 0; const ok = (n, c, d) => { c ? pass++ : fail++; console.log((c ? '  PASS ' : '  FAIL ') + n + (c || !d ? '' : ' -- ' + d)); };
const sleep = ms => new Promise(r => setTimeout(r, ms));
function make({ online = true, uid = '7' } = {}) {
  const dom = new JSDOM('<!doctype html><head><meta name="csrf" content="tok"><meta name="base" content=""><meta name="uid" content="' + uid + '"></head><body><div id="toasts"></div><span id="syncCount" hidden>0</span></body>', { url: 'https://itoms.example/', runScripts: 'outside-only', pretendToBeVisual: true });
  const w = dom.window; w.indexedDB = indexedDB; w.IDBKeyRange = IDBKeyRange; let on = online; Object.defineProperty(w.navigator, 'onLine', { get: () => on }); w.__setOnline = v => { on = v; };
  w.__calls = []; w.__server = { session: 200, results: null };
  w.fetch = async (url, opt = {}) => { w.__calls.push({ url, opt }); if (/\/api\/session$/.test(url)) return { ok: w.__server.session === 200, status: w.__server.session, json: async () => ({ csrf: 'fresh-csrf' }) };
    if (/\/api\/sync$/.test(url)) { const body = JSON.parse(opt.body); const results = w.__server.results ? w.__server.results(body.ops) : body.ops.map(o => ({ uuid: o.uuid, status: 'applied', ref: 'TKT-1' })); return { ok: true, status: 200, json: async () => ({ ok: true, results }) }; }
    return { ok: false, status: 404, json: async () => ({}) }; };
  w.eval(src); return w;
}
(async () => {
  console.log('\n== Offline client (IndexedDB queue + sync)');
  let w = make({ online: false }); await sleep(30); const O = w.ITOMSOffline;
  const op1 = await O.enqueue('ticket.create', { subject: 'Offline draft', description: 'd', category_id: 1, priority: 'low' }, 'Ticket draft');
  ok('Operations get a UUID', /^[0-9a-f-]{36}$/i.test(op1.uuid)); ok('Queued operation is tagged with the signed-in user', op1.uid === '7' && op1.status === 'pending');
  await O.sync(); ok('Nothing is sent while the browser is offline', w.__calls.length === 0);
  await sleep(20); ok('Pending counter badge updates', w.document.getElementById('syncCount').textContent === '1' && !w.document.getElementById('syncCount').hidden);
  w.__setOnline(true); await O.sync(); const post = w.__calls.find(c => /api\/sync$/.test(c.url));
  ok('On reconnect the queue is sent to the PHP API with the CSRF token', !!post && post.opt.headers['X-CSRF-Token'] === 'fresh-csrf' && JSON.parse(post.opt.body).ops.length === 1);
  ok('Payload contains only uuid/type/payload (no session or password data)', Object.keys(JSON.parse(post.opt.body).ops[0]).sort().join() === 'payload,type,uuid' && !/password|session/i.test(post.opt.body));
  await sleep(30); w.__calls.length = 0; await O.sync(); ok('Confirmed operations are removed from the queue (nothing re-sent)', w.__calls.length === 0);
  // conflicts are kept
  w.__setOnline(false); const a = await O.enqueue('ticket.comment', { ticket_id: 5, body: 'x' }, 'Note'); const b = await O.enqueue('ticket.create', { subject: 's' }, 'Another'); w.__setOnline(true);
  w.__server.results = ops => ops.map(o => o.uuid === a.uuid ? { uuid: o.uuid, status: 'conflict', message: 'Ticket was closed' } : { uuid: o.uuid, status: 'applied', ref: 'TKT-2' });
  await O.sync(); await sleep(30); w.__calls.length = 0; w.__server.results = null; await O.sync();
  ok('A CONFLICT is kept for the user and not auto-resent', w.__calls.filter(c => /api\/sync$/.test(c.url)).length === 0);
  ok('A warning toast tells the user an item needs attention', [...w.document.querySelectorAll('.toast')].some(t => /needs your attention|need your attention/.test(t.textContent)));
  // duplicates removed
  w.__setOnline(false); const c = await O.enqueue('ticket.create', { subject: 'dup' }, 'Dup'); w.__setOnline(true); w.__server.results = ops => ops.map(o => ({ uuid: o.uuid, status: 'duplicate' })); await O.sync(); await sleep(30);
  w.__calls.length = 0; w.__server.results = null; await O.sync(); ok('Server-reported duplicates are removed (idempotent replay)', w.__calls.filter(x => /api\/sync$/.test(x.url)).length === 0);
  // auth lost
  w.__setOnline(false); await O.enqueue('ticket.create', { subject: 'needs login' }, 'Needs login'); w.__setOnline(true); w.__server.session = 401; w.__calls.length = 0; await O.sync(); await sleep(30);
  ok('If the session expired, nothing is sent and the item stays queued', !w.__calls.some(x => /api\/sync$/.test(x.url))); w.__server.session = 200; w.__calls.length = 0; await O.sync(); ok('After signing in again the queued item is delivered', w.__calls.some(x => /api\/sync$/.test(x.url)));
  // retry on server error
  w.__setOnline(false); const r = await O.enqueue('ticket.create', { subject: 'retry me' }, 'Retry'); w.__setOnline(true); w.__server.results = ops => ops.map(o => ({ uuid: o.uuid, status: 'rejected', retry: true, message: 'Server error. Will retry.' })); await O.sync(); await sleep(30); w.__server.results = null; w.__calls.length = 0; await O.sync();
  ok('Items the server asks to retry are re-sent on the next sync', w.__calls.some(x => /api\/sync$/.test(x.url)));
  // multi-user isolation on a shared device
  const dbName = 'itoms-offline-v1'; w.close();
  const w2 = make({ online: false, uid: '8' }); await sleep(30); const O2 = w2.ITOMSOffline; await O2.enqueue('ticket.create', { subject: 'user 8 draft' }, 'U8'); w2.__setOnline(true); await O2.sync(); const sent = JSON.parse((w2.__calls.find(x => /api\/sync$/.test(x.url)) || { opt: { body: '{"ops":[]}' } }).opt.body).ops;
  ok('A different user on the same browser only syncs their own drafts', sent.length === 1 && sent[0].payload.subject === 'user 8 draft');
  console.log(`\nPassed: ${pass}  Failed: ${fail}`); process.exit(fail ? 1 : 0);
})().catch(e => { console.error('CRASH', e); process.exit(2); });
