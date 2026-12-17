/* ITOMS demo core: storage, mock session, permissions, helpers. Client-side only: this is NOT real authentication. */
(function (D) {
  'use strict';
  var KEY = 'itoms-demo-db-v1', SKEY = 'itoms-demo-session-v1';
  D.db = null; D.me = null; D.storageOk = true;
  function load() { try { var s = localStorage.getItem(KEY); if (s) { var j = JSON.parse(s); if (j && j.version === 1) return j; } } catch (e) { D.storageOk = false; } return D.seed(); }
  D.save = function () { try { localStorage.setItem(KEY, JSON.stringify(D.db)); } catch (e) { D.storageOk = false; } };
  D.init = function () { D.db = load(); D.save(); try { var id = +sessionStorage.getItem(SKEY); if (id) D.me = D.db.users.find(function (u) { return u.id === id && u.status === 'active'; }) || null; } catch (e) {} };
  D.reset = function () { D.db = D.seed(); D.save(); if (D.me) D.me = D.db.users.find(function (u) { return u.id === D.me.id; }); };
  D.login = function (email, pw) {
    var u = D.db.users.find(function (x) { return x.email.toLowerCase() === String(email).trim().toLowerCase(); });
    if (!u || pw !== D.PASSWORD) return 'Incorrect email or password.';
    if (u.status !== 'active') return 'This account is suspended.';
    D.me = u; u.lastLogin = new Date().toISOString(); try { sessionStorage.setItem(SKEY, u.id); } catch (e) {} D.save(); return null;
  };
  D.logout = function () { D.me = null; try { sessionStorage.removeItem(SKEY); } catch (e) {} };
  D.can = function (p) { return !!D.me && D.PERMS[D.me.role].indexOf(p) > -1; };
  D.user = function (id) { return D.db.users.find(function (u) { return u.id === id; }); };
  D.uname = function (id) { var u = D.user(id); return u ? u.name : 'System'; };

  var MAP = { s: { open: 'Open', assigned: 'Assigned', in_progress: 'In Progress', pending: 'Pending', resolved: 'Resolved', closed: 'Closed' }, p: { low: 'Low', medium: 'Medium', high: 'High', critical: 'Critical' },
    a: { available: 'Available', assigned: 'Assigned', on_loan: 'On Loan', under_maintenance: 'Under Maintenance', damaged: 'Damaged', retired: 'Retired', disposed: 'Disposed' }, c: { new: 'New', good: 'Good', fair: 'Fair', poor: 'Poor', broken: 'Broken' },
    l: { pending: 'Pending', approved: 'Approved', rejected: 'Rejected', checked_out: 'Checked out', returned: 'Returned', overdue: 'Overdue', cancelled: 'Cancelled' }, m: { operational: 'Operational', degraded: 'Degraded', down: 'Down', unknown: 'Unknown' }, k: { draft: 'Draft', in_review: 'In review', published: 'Published', archived: 'Archived' } };
  D.MAP = MAP;
  D.TCATS = ['Hardware', 'Software', 'Network', 'Internet', 'Email', 'Account Access', 'Cybersecurity', 'Printer', 'Server', 'Website', 'Other'];
  D.ACATS = ['Desktop computers', 'Laptops', 'Monitors', 'Printers', 'Scanners', 'Routers', 'Switches', 'Servers', 'UPS devices', 'External hard drives', 'Keyboards', 'Mice', 'Projectors', 'Mobile devices', 'Networking accessories', 'Other IT equipment'];
  D.LOCS = ['Head Office, Floor 1', 'Head Office, Floor 2', 'Server Room', 'Storage Cage', 'Abuja Branch'];
  D.KCATS = ['Troubleshooting', 'How-to guides', 'Network & Wi-Fi', 'Email & accounts', 'Security'];
  var TONE = { resolved: 'ok', closed: 'ok', available: 'ok', operational: 'ok', approved: 'ok', returned: 'ok', published: 'ok', critical: 'bad', down: 'bad', broken: 'bad', damaged: 'bad', rejected: 'bad', overdue: 'bad', disposed: 'bad', high: 'warn', degraded: 'warn', pending: 'warn', poor: 'warn', under_maintenance: 'warn', in_review: 'warn', checked_out: 'warn', in_progress: 'info', assigned: 'info', on_loan: 'info', open: 'info', medium: 'info', investigating: 'info', identified: 'info', monitoring: 'info' };
  D.esc = function (s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); };
  var e = D.esc;
  D.badge = function (text, key) { return '<span class="badge b-' + (TONE[key] || 'neutral') + '">' + e(text) + '</span>'; };
  D.ago = function (iso) { var s = (Date.now() - Date.parse(iso)) / 1000; if (s < 60) return 'just now'; if (s < 3600) return Math.floor(s / 60) + ' min ago'; if (s < 86400) return Math.floor(s / 3600) + ' h ago'; if (s < 2592000) return Math.floor(s / 86400) + ' d ago'; return D.date(iso); };
  D.date = function (iso) { return iso ? new Date(iso).toLocaleDateString(undefined, { day: '2-digit', month: 'short', year: 'numeric' }) : '—'; };
  D.dt = function (iso) { return iso ? new Date(iso).toLocaleString(undefined, { day: '2-digit', month: 'short', hour: '2-digit', minute: '2-digit' }) : '—'; };
  D.today = function () { return new Date().toISOString().slice(0, 10); };
  D.now = function () { return new Date().toISOString(); };
  D.opts = function (list, sel, blank) { return (blank != null ? '<option value="">' + e(blank) + '</option>' : '') + list.map(function (o) { var v = Array.isArray(o) ? o[0] : o, l = Array.isArray(o) ? o[1] : o; return '<option value="' + e(v) + '"' + (String(v) === String(sel) ? ' selected' : '') + '>' + e(l) + '</option>'; }).join(''); };
  D.mapOpts = function (m, sel, blank) { return D.opts(Object.keys(m).map(function (k) { return [k, m[k]]; }), sel, blank); };
  D.audit = function (text) { D.db.audit.unshift({ at: D.now(), user: D.me ? D.me.id : 0, text: text }); D.db.audit.length = Math.min(D.db.audit.length, 200); };
  D.notify = function (userId, title, link) { if (!userId) return; var u = D.user(userId); if (!u || !u.notifyInapp) return; D.db.notifications.unshift({ id: D.db.seq.notification++, user: userId, title: title, link: link || '', at: D.now(), read: false }); };
  D.notifyPerm = function (perm, title, link, except) { D.db.users.forEach(function (u) { if (u.id !== except && D.PERMS[u.role].indexOf(perm) > -1) D.notify(u.id, title, link); }); };
  D.toast = function (msg, type) { var box = document.getElementById('toasts'); if (!box) return; var t = document.createElement('div'); t.className = 'toast t-' + (type || 'success'); t.textContent = msg; box.appendChild(t); setTimeout(function () { t.remove(); }, 4500); };

  D.md = function (text) { // escape first, then a safe Markdown subset (mirrors the PHP md())
    text = String(text || '').trim(); if (!text) return ''; text = e(text);
    var inline = function (s) { return s.replace(/`([^`]+)`/g, '<code>$1</code>').replace(/\*\*(.+?)\*\*/g, '<strong>$1</strong>').replace(/(^|[^*\w])\*(?!\s)(.+?)(?<!\s)\*(?![*\w])/g, '$1<em>$2</em>').replace(/\[([^\]]+)\]\((https?:\/\/[^\s)"']+)\)/g, '<a href="$2" rel="noopener noreferrer nofollow" target="_blank">$1</a>'); };
    var out = '', list = null; var close = function () { if (list) { out += '</' + list + '>'; list = null; } };
    text.split(/\r?\n/).forEach(function (ln) { var m;
      if ((m = ln.match(/^\s*[-*]\s+(.*)$/))) { if (list !== 'ul') { close(); out += '<ul>'; list = 'ul'; } out += '<li>' + inline(m[1]) + '</li>'; }
      else if ((m = ln.match(/^\s*\d+[.)]\s+(.*)$/))) { if (list !== 'ol') { close(); out += '<ol>'; list = 'ol'; } out += '<li>' + inline(m[1]) + '</li>'; }
      else if (!ln.trim()) close(); else { close(); out += '<p>' + inline(ln) + '</p>'; } });
    close(); return out;
  };
  D.uptime = function (svc, days) { var cut = Date.now() - days * 864e5, c = svc.checks.filter(function (x) { return Date.parse(x.at) >= cut; }); if (!c.length) return { pct: null, n: 0 }; var up = c.filter(function (x) { return x.state !== 'down'; }).length; return { pct: Math.round(up / c.length * 1000) / 10, n: c.length }; };
  D.csv = function (name, header, rows) { var q = function (v) { v = String(v == null ? '' : v); if (/^[=+\-@]/.test(v)) v = "'" + v; return '"' + v.replace(/"/g, '""') + '"'; }; var blob = new Blob(['\ufeff' + [header].concat(rows).map(function (r) { return r.map(q).join(','); }).join('\r\n')], { type: 'text/csv' }); var a = document.createElement('a'); a.href = URL.createObjectURL(blob); a.download = name; document.body.appendChild(a); a.click(); a.remove(); };
  D.chart = function (type, labels, values, extra) { extra = extra || {}; return '<div class="chart" data-chart="' + type + '" data-labels=\'' + e(JSON.stringify(labels)) + '\' data-values=\'' + e(JSON.stringify(values)) + '\'' + (extra.colors ? ' data-colors=\'' + e(JSON.stringify(extra.colors)) + '\'' : '') + (extra.min != null ? ' data-min="' + extra.min + '"' : '') + (extra.max != null ? ' data-max="' + extra.max + '"' : '') + (extra.suffix ? ' data-suffix="' + extra.suffix + '"' : '') + '></div>'; };
  D.count = function (arr, key) { var m = {}; arr.forEach(function (x) { var k = typeof key === 'function' ? key(x) : x[key]; m[k] = (m[k] || 0) + 1; }); return m; };
})(window.D);
