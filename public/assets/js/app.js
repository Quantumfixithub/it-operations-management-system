/* ITOMS app shell: theme, menu, toasts, confirm prompts, online/offline indicator, backup runner. */
(function () {
  var d = document, root = d.documentElement;
  var themeBtn = d.getElementById('themeBtn');
  if (themeBtn) themeBtn.addEventListener('click', function () {
    var t = root.dataset.theme === 'dark' ? 'light' : 'dark'; root.dataset.theme = t;
    try { localStorage.setItem('itoms-theme', t); } catch (e) {}
    if (window.ITOMSCharts) window.ITOMSCharts.render();
  });
  var menu = d.getElementById('menuBtn'), side = d.getElementById('side');
  if (menu && side) { menu.addEventListener('click', function () { side.classList.toggle('open'); }); d.getElementById('main').addEventListener('click', function () { side.classList.remove('open'); }); }
  setTimeout(function () { d.querySelectorAll('.toasts:not(.static) .toast.t-success').forEach(function (t) { t.style.transition = 'opacity .4s'; t.style.opacity = 0; setTimeout(function () { t.remove(); }, 450); }); }, 5000);
  d.addEventListener('submit', function (e) { var m = e.target.getAttribute('data-confirm'); if (m && !confirm(m)) e.preventDefault(); });
  d.addEventListener('click', function (e) { var b = e.target.closest('[data-print]'); if (b) window.print(); var o = e.target.closest('[data-open]'); if (o) { var dl = d.getElementById(o.dataset.open); dl && dl.showModal(); } var c = e.target.closest('[data-close]'); if (c) c.closest('dialog').close(); });
  function net() {
    var on = navigator.onLine, bar = d.getElementById('offlineBar'), dot = d.getElementById('netDot'), tx = d.getElementById('netText');
    if (bar) bar.hidden = on; if (dot) dot.className = 'dot ' + (on ? 'ok' : 'bad'); if (tx) tx.textContent = on ? 'Online' : 'Offline';
  }
  addEventListener('online', net); addEventListener('offline', net); net();
  // Resumable backup runner (admin/backups?run=ID)
  var run = d.getElementById('backupRun');
  if (run) {
    var id = run.dataset.job, bar = run.querySelector('.bar i'), msg = run.querySelector('.msg');
    (function step() {
      fetch(location.pathname + '?job=' + encodeURIComponent(id), { credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (j) {
        if (j.error) { msg.textContent = j.error; return; }
        bar.style.width = (j.pct || 0) + '%';
        if (j.done) { msg.textContent = 'Backup complete (' + j.rows + ' rows). Reloading…'; setTimeout(function () { location.href = location.pathname; }, 800); }
        else { msg.textContent = 'Backing up ' + j.table + '… ' + j.pct + '%'; step(); }
      }).catch(function () { msg.textContent = 'Connection problem. Reload this page to resume — progress is saved.'; });
    })();
  }
})();
