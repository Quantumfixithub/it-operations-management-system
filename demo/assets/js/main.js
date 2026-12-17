/* ITOMS demo shell: router, layout, login, event delegation. */
(function (D) {
  'use strict'; var e = D.esc, V = D.views, F = D.forms, A = D.acts;
  var BANNER = 'DEMO ENVIRONMENT — Sample data only. Changes are stored locally and do not affect the production application.';
  var ROUTES = [
    ['', null, 'dashboard'], ['tickets', 'tickets.view', 'tickets'], ['tickets/new', 'tickets.create', 'ticketNew'], ['tickets/:id', 'tickets.view', 'ticket'],
    ['assets', 'assets.view', 'assets'], ['assets/new', 'assets.create', 'assetNew'], ['assets/:id/edit', 'assets.edit', 'assetEdit'], ['assets/:id', 'assets.view', 'asset'],
    ['loans', 'loans.any', 'loans'], ['loans/new', 'loans.request', 'loanNew'], ['loans/:id', 'loans.any', 'loan'],
    ['knowledge', 'knowledge.view', 'knowledge'], ['knowledge/new', 'knowledge.create', 'articleNew'], ['knowledge/:id/edit', 'knowledge.create', 'articleEdit'], ['knowledge/:id', 'knowledge.view', 'article'],
    ['monitoring', 'monitoring.view', 'monitoring'], ['monitoring/:id', 'monitoring.view', 'service'], ['reports', 'reports.view', 'reports'], ['reports/:name', 'reports.view', 'report'],
    ['users', 'users.manage', 'users'], ['audit', 'audit.view', 'audit'], ['notifications', null, 'notifications'], ['settings', null, 'settings']
  ].map(function (r) { var names = []; var re = new RegExp('^' + r[0].replace(/:(\w+)/g, function (_, n) { names.push(n); return '([^/]+)'; }) + '$'); return { re: re, names: names, perm: r[1], view: r[2] }; });
  var NAV = [['Dashboard', '#/', null, 'M3 11l9-8 9 8M5 10v10h5v-6h4v6h5V10'], ['Helpdesk', '#/tickets', 'tickets.view', 'M3 8a2 2 0 0 0 0 8v3h18v-3a2 2 0 0 1 0-8V5H3zM9 5v14'], ['Assets', '#/assets', 'assets.view', 'M21 8l-9-5-9 5v8l9 5 9-5zM3 8l9 5 9-5M12 13v8'], ['Equipment loans', '#/loans', 'loans.any', 'M4 8h14l-3-3M20 16H6l3 3'], ['Knowledge base', '#/knowledge', 'knowledge.view', 'M4 4h12a3 3 0 0 1 3 3v13H7a3 3 0 0 1-3-3zM4 17a3 3 0 0 1 3-3h12'], ['Service status', '#/monitoring', 'monitoring.view', 'M3 12h4l3-8 4 16 3-8h4'], ['Reports', '#/reports', 'reports.view', 'M4 20V4M4 20h16M8 16v-5M12 16V8M16 16v-3'], ['Users', '#/users', 'users.manage', 'M9 11a3.5 3.5 0 1 0 0-7 3.5 3.5 0 0 0 0 7zM2 20c0-4 3-6 7-6s7 2 7 6'], ['Audit log', '#/audit', 'audit.view', 'M12 3l8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6z']];
  function allowed(p) { return !p || (p === 'loans.any' ? (D.can('loans.request') || D.can('loans.view_all')) : D.can(p)); }
  function ico(p) { return '<svg class="ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="' + p + '"/></svg>'; }
  function parse() { var h = location.hash.replace(/^#\/?/, ''), qi = h.indexOf('?'), path = qi > -1 ? h.slice(0, qi) : h, q = {}; if (qi > -1) h.slice(qi + 1).split('&').forEach(function (kv) { var a = kv.split('='); if (a[0]) q[decodeURIComponent(a[0])] = decodeURIComponent((a[1] || '').replace(/\+/g, ' ')); }); return { path: path.replace(/\/$/, ''), q: q }; }
  D.go = function (h) { if (location.hash === h) D.render(); else location.hash = h; };
  D.notFound = function (m) { return '<div class="empty"><h1>404</h1><h3>' + e(m || 'That page isn’t here') + '</h3><p><a class="btn" href="#/">Back to dashboard</a></p></div>'; };
  D.applyTheme = function () { var t = D.me ? D.me.theme : (function () { try { return localStorage.getItem('itoms-theme'); } catch (x) { return null; } })(); if (t) document.documentElement.dataset.theme = t; try { if (D.me) localStorage.setItem('itoms-theme', D.me.theme); } catch (x) {} };

  function loginView() {
    return '<div class="authwrap"><section class="authside"><a class="brand" href="index.html"><span class="mark">I</span><span><b>ITOMS</b><small>Interactive demo</small></span></a><h2>Explore every module. Nothing to install.</h2><ul><li>Helpdesk, assets, equipment loans, knowledge base, uptime</li><li>Pick a role to see what each person can do</li><li>Your changes stay in this browser</li></ul></section><section class="authmain"><div class="note" style="margin-bottom:14px">' + e(BANNER) + '</div><h1>Sign in to the demo</h1><div class="toasts static" id="loginErr"></div>' +
      '<form class="stack" data-form="login"><label class="fld"><span>Email</span><input name="email" type="email" required autocomplete="username" value="demo-admin@itoms.local"></label><label class="fld"><span>Password</span><input name="password" type="password" required autocomplete="current-password" value="' + D.PASSWORD + '"><small>Demo password for every account: <code>' + D.PASSWORD + '</code> (mock client-side login, not real security).</small></label><button class="btn primary block">Sign in</button></form>' +
      '<h3 style="margin-top:20px">Or jump in as…</h3><div class="grid3" style="grid-template-columns:1fr 1fr">' + [['demo-admin', 'Super Admin'], ['demo-manager', 'IT Manager'], ['demo-technician', 'IT Technician'], ['demo-employee', 'Employee'], ['demo-editor', 'Knowledge Editor'], ['demo-auditor', 'Auditor']].map(function (r) { return '<button class="btn" data-act="quick" data-email="' + r[0] + '@itoms.local">' + r[1] + '</button>'; }).join('') + '</div></section></div>';
  }
  F.login = function (f) { var err = D.login(f.email, f.password); if (err) { var b = document.getElementById('loginErr'); b.innerHTML = '<div class="toast t-error">' + e(err) + '</div>'; return; } D.applyTheme(); location.hash = '#/'; D.render(); };
  A.quick = function (el) { var err = D.login(el.dataset.email, D.PASSWORD); if (!err) { D.applyTheme(); location.hash = '#/'; D.render(); } };
  A.logout = function () { D.logout(); location.hash = ''; D.render(); };

  D.render = function () {
    var root = document.getElementById('app'); D.applyTheme();
    if (!D.me) { root.innerHTML = loginView(); document.body.className = 'authpage'; return; }
    document.body.className = ''; var r = parse(), route = null, params = {};
    for (var i = 0; i < ROUTES.length; i++) { var m = r.path.match(ROUTES[i].re); if (m) { route = ROUTES[i]; route.names.forEach(function (n, k) { params[n] = decodeURIComponent(m[k + 1]); }); break; } }
    var html; if (!route) html = D.notFound(); else if (!allowed(route.perm)) html = '<div class="empty"><h1>403</h1><h3>You can’t open that</h3><p>Your role (' + e(D.ROLES[D.me.role]) + ') does not include this action. In the real app the server enforces this on every request.</p><p><a class="btn" href="#/">Back to dashboard</a></p></div>'; else html = V[route.view](params, r.q);
    var unread = D.db.notifications.filter(function (n) { return n.user === D.me.id && !n.read; }).length, base = '#/' + (r.path.split('/')[0] || '');
    root.innerHTML = '<div class="demobar">' + e(BANNER) + '</div><aside class="side" id="side"><a class="brand" href="index.html"><span class="mark">I</span><span><b>ITOMS</b><small>IT Operations</small></span></a><nav aria-label="Main">' + NAV.filter(function (n) { return allowed(n[2]); }).map(function (n) { return '<a href="' + n[1] + '"' + (n[1] === base ? ' class="on"' : '') + '>' + ico(n[3]) + e(n[0]) + '</a>'; }).join('') + '</nav><div class="sidefoot"><span id="netDot" class="dot ok"></span><span id="netText">Online</span></div></aside>' +
      '<div class="shell demoshell"><header class="top"><button class="iconbtn menu" data-act="menu" aria-label="Open menu">' + ico('M4 6h16M4 12h16M4 18h16') + '</button><div class="offlinebar" id="offlineBar" hidden>OFFLINE — the demo still works; your changes are saved in this browser.</div><div class="spacer"></div><a class="iconbtn" href="#/notifications" aria-label="Notifications">' + ico('M6 16V11a6 6 0 0 1 12 0v5l2 2H4zM10 21h4') + (unread ? '<span class="badgecount">' + unread + '</span>' : '') + '</a><button class="iconbtn" data-act="theme" aria-label="Toggle dark mode">' + ico('M20 14A8 8 0 1 1 10 4a7 7 0 0 0 10 10z') + '</button><div class="usermenu"><a href="#/settings" class="who"><span class="avatar">' + e(D.me.name[0]) + '</span><span><b>' + e(D.me.name) + '</b><small>' + e(D.ROLES[D.me.role]) + '</small></span></a><button class="iconbtn" data-act="logout" aria-label="Sign out" title="Sign out">' + ico('M9 4H5v16h4M16 8l4 4-4 4M20 12H9') + '</button></div></header><main id="main"><div class="toasts" id="toasts"></div>' + html + '</main></div>';
    netState(); if (window.ITOMSCharts) window.ITOMSCharts.render(root); window.scrollTo(0, 0);
  };
  function netState() { var on = navigator.onLine, b = document.getElementById('offlineBar'), d = document.getElementById('netDot'), t = document.getElementById('netText'), t2 = document.getElementById('netText2'); if (b) b.hidden = on; if (d) d.className = 'dot ' + (on ? 'ok' : 'bad'); if (t) t.textContent = on ? 'Online' : 'Offline'; if (t2) t2.textContent = on ? 'Online' : 'Offline (demo keeps working)'; }
  addEventListener('online', netState); addEventListener('offline', netState);
  addEventListener('hashchange', function () { if (D.me) D.render(); });

  document.addEventListener('click', function (ev) {
    var t = ev.target.closest('[data-act],[data-open],[data-close],[data-print]'); if (!t) return;
    if (t.dataset.open) { var d = document.getElementById(t.dataset.open); d && d.showModal(); return; } if (t.hasAttribute('data-close')) { t.closest('dialog').close(); return; } if (t.hasAttribute('data-print')) { window.print(); return; }
    var a = t.dataset.act; if (a === 'theme') { D.me.theme = D.me.theme === 'dark' ? 'light' : 'dark'; D.save(); D.applyTheme(); if (window.ITOMSCharts) window.ITOMSCharts.render(); return; }
    if (a === 'menu') { document.getElementById('side').classList.toggle('open'); return; }
    if (A[a]) { ev.preventDefault(); A[a](t, ev); }
  });
  document.addEventListener('submit', function (ev) {
    var f = ev.target; if (f.hasAttribute('data-filter')) { ev.preventDefault(); var q = []; new FormData(f).forEach(function (v, k) { if (v) q.push(encodeURIComponent(k) + '=' + encodeURIComponent(v)); }); var base = parse().path; D.go('#/' + base + (q.length ? '?' + q.join('&') : '')); return; }
    var name = f.dataset.form; if (!name || !F[name]) return; ev.preventDefault(); if (f.dataset.confirm && !confirm(f.dataset.confirm)) return;
    var o = {}; new FormData(f).forEach(function (v, k) { o[k] = v; }); F[name](o, f, ev);
  });
  document.addEventListener('DOMContentLoaded', function () {
    D.init(); D.render();
    if ('serviceWorker' in navigator && location.protocol !== 'file:') { navigator.serviceWorker.register('service-worker.js').catch(function () {}); }
  });
})(window.D);
