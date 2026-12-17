/* ITOMS demo seed data. Everything here is fictional sample data. Dates are generated relative to "now" each time the demo is reset. */
(function (D) {
  'use strict';
  function rng(seed) { return function () { seed |= 0; seed = seed + 0x6D2B79F5 | 0; var t = Math.imul(seed ^ seed >>> 15, 1 | seed); t = t + Math.imul(t ^ t >>> 7, 61 | t) ^ t; return ((t ^ t >>> 14) >>> 0) / 4294967296; }; }
  var DAY = 864e5, HOUR = 36e5;
  function ago(ms) { return new Date(Date.now() - ms).toISOString(); }
  function dayStr(offsetDays) { return new Date(Date.now() + offsetDays * DAY).toISOString().slice(0, 10); }

  D.PASSWORD = 'Demo@2026';
  D.ROLES = { super_admin: 'Super Admin', it_manager: 'IT Manager', it_technician: 'IT Technician', employee: 'Employee', knowledge_editor: 'Knowledge Editor', auditor: 'Auditor' };
  var ALL = ['tickets.view', 'tickets.view_all', 'tickets.create', 'tickets.assign', 'tickets.update', 'tickets.close', 'assets.view', 'assets.create', 'assets.edit', 'assets.transfer', 'assets.dispose', 'loans.request', 'loans.view_all', 'loans.approve', 'loans.checkout', 'loans.return', 'knowledge.view', 'knowledge.view_internal', 'knowledge.create', 'knowledge.publish', 'monitoring.view', 'monitoring.manage', 'reports.view', 'audit.view', 'users.manage', 'settings.manage', 'backups.manage'];
  D.PERMS = {
    super_admin: ALL,
    it_manager: ['tickets.view', 'tickets.view_all', 'tickets.create', 'tickets.assign', 'tickets.update', 'tickets.close', 'assets.view', 'assets.create', 'assets.edit', 'assets.transfer', 'assets.dispose', 'loans.request', 'loans.view_all', 'loans.approve', 'loans.checkout', 'loans.return', 'knowledge.view', 'knowledge.view_internal', 'knowledge.create', 'knowledge.publish', 'monitoring.view', 'monitoring.manage', 'reports.view', 'audit.view'],
    it_technician: ['tickets.view', 'tickets.view_all', 'tickets.create', 'tickets.update', 'assets.view', 'assets.edit', 'assets.transfer', 'loans.request', 'loans.view_all', 'loans.checkout', 'loans.return', 'knowledge.view', 'knowledge.view_internal', 'knowledge.create', 'monitoring.view', 'monitoring.manage'],
    employee: ['tickets.view', 'tickets.create', 'loans.request', 'knowledge.view', 'monitoring.view'],
    knowledge_editor: ['tickets.view', 'tickets.create', 'knowledge.view', 'knowledge.view_internal', 'knowledge.create', 'knowledge.publish', 'loans.request'],
    auditor: ['tickets.view', 'tickets.view_all', 'assets.view', 'loans.view_all', 'knowledge.view', 'knowledge.view_internal', 'monitoring.view', 'reports.view', 'audit.view']
  };

  D.seed = function () {
    var r = rng(2026);
    var users = [
      [1, 'Adaeze Okafor', 'demo-admin@itoms.local', 'super_admin', 'IT'], [2, 'Emeka Nwosu', 'demo-manager@itoms.local', 'it_manager', 'IT'],
      [3, 'Tunde Bello', 'demo-technician@itoms.local', 'it_technician', 'IT'], [4, 'Ngozi Eze', 'ngozi.eze@demo.itoms.local', 'it_technician', 'IT'],
      [5, 'Fatima Sani', 'demo-employee@itoms.local', 'employee', 'Finance'], [6, 'Chinedu Obi', 'chinedu.obi@demo.itoms.local', 'employee', 'Marketing'],
      [7, 'Amina Yusuf', 'amina.yusuf@demo.itoms.local', 'employee', 'Human Resources'], [8, 'Ifeoma Daniel', 'demo-editor@itoms.local', 'knowledge_editor', 'IT'],
      [9, 'Samuel Adeyemi', 'demo-auditor@itoms.local', 'auditor', 'Operations']
    ].map(function (u) { return { id: u[0], name: u[1], email: u[2], role: u[3], dept: u[4], status: 'active', theme: 'light', notifyEmail: true, notifyInapp: true, lastLogin: ago(u[0] * HOUR * 5) }; });

    var tk = [
      ['Laptop will not connect to office Wi-Fi', 'Since this morning my laptop shows "No internet" on the staff network. My phone hotspot works fine.', 'Network', 'high', 'in_progress', 5, 3, 1.2],
      ['Printer on floor 2 jams every page', 'Paper jams on tray 2 with error 13.20 after about three pages.', 'Printer', 'medium', 'assigned', 6, 4, 2.4],
      ['Cannot access shared Finance drive', 'Access denied after my password change last Friday.', 'Account Access', 'high', 'open', 5, 0, 0.3],
      ['Website contact form returns 500', 'Several customers say the contact form on the public site shows a server error.', 'Website', 'critical', 'in_progress', 2, 3, 0.5],
      ['Install Adobe Acrobat Pro', 'I need to edit contract PDFs. Manager approved.', 'Software', 'low', 'resolved', 7, 4, 6],
      ['Suspicious phishing email received', 'Link asks for Office 365 login. I did not click it.', 'Cybersecurity', 'high', 'closed', 6, 3, 12],
      ['Monitor flickers when docked', 'The 27" monitor flickers when the laptop is on the dock.', 'Hardware', 'medium', 'pending', 5, 3, 5],
      ['Outlook keeps asking for password', 'A credentials prompt appears every few minutes.', 'Email', 'medium', 'resolved', 6, 4, 4],
      ['VPN disconnects every 10 minutes', 'Working remotely from the Abuja branch, VPN drops constantly.', 'Network', 'medium', 'open', 7, 0, 1.0],
      ['Server room temperature alarm', 'Alarm sounded twice overnight, dashboard showed 29°C.', 'Server', 'critical', 'assigned', 2, 3, 0.9],
      ['Request new mouse', 'Left button sticks.', 'Hardware', 'low', 'closed', 5, 3, 20],
      ['Internet very slow after 2pm', 'Downloads crawl in the afternoon on the 2nd floor.', 'Internet', 'high', 'resolved', 6, 3, 9]
    ];
    var tickets = tk.map(function (t, i) {
      var created = ago(t[7] * DAY + i * 3 * HOUR), done = t[4] === 'resolved' || t[4] === 'closed';
      var slaH = { low: 72, medium: 48, high: 24, critical: 4 }[t[3]];
      return { id: i + 1, ref: 'TKT-2026-' + String(i + 1).padStart(6, '0'), subject: t[0], description: t[1], category: t[2], priority: t[3], status: t[4], requester: t[5], assignee: t[6] || null, assetId: i === 6 ? 3 : null, serviceId: i === 3 ? 1 : null, kbId: i === 0 ? 1 : null,
        resolution: done ? 'Resolved by IT and confirmed working.' : '', created: created, updated: ago(t[7] * DAY / 2), due: new Date(Date.parse(created) + slaH * HOUR).toISOString(), version: 1,
        comments: t[6] ? [{ user: t[6], body: 'Looking into this now.', internal: false, at: ago(t[7] * DAY - HOUR) }, { user: t[6], body: 'Checked the logs; need to test on another machine.', internal: true, at: ago(t[7] * DAY - 2 * HOUR) }] : [],
        history: [{ user: t[5], text: 'Ticket created', at: created }] };
    });

    var cats = { lap: 'Laptops', mon: 'Monitors', prj: 'Projectors', prn: 'Printers', net: 'Switches', rtr: 'Routers', srv: 'Servers', ups: 'UPS devices', hdd: 'External hard drives', mob: 'Mobile devices', kbd: 'Keyboards', dsk: 'Desktop computers', scn: 'Scanners' };
    var as = [
      ['Dell Latitude 5440', 'lap', 'Dell', 1450, 'available', 'good', 'Storage Cage', 0], ['Dell Latitude 5440 #2', 'lap', 'Dell', 1450, 'available', 'good', 'Storage Cage', 0], ['HP EliteBook 840', 'lap', 'HP', 1620, 'assigned', 'good', 'Head Office, Floor 1', 5],
      ['HP EliteBook 840 #2', 'lap', 'HP', 1620, 'assigned', 'good', 'Head Office, Floor 2', 6], ['Epson EB-X49 Projector', 'prj', 'Epson', 620, 'available', 'fair', 'Storage Cage', 0], ['Epson EB-982W Projector', 'prj', 'Epson', 1150, 'on_loan', 'good', 'Storage Cage', 0],
      ['Dell UltraSharp 27"', 'mon', 'Dell', 560, 'assigned', 'good', 'Head Office, Floor 1', 7], ['Dell UltraSharp 24"', 'mon', 'Dell', 340, 'available', 'good', 'Storage Cage', 0], ['HP LaserJet Pro M404', 'prn', 'HP', 410, 'assigned', 'good', 'Head Office, Floor 2', 0],
      ['Cisco Catalyst 2960', 'net', 'Cisco', 2100, 'assigned', 'good', 'Server Room', 0], ['Cisco ISR 1100 Router', 'rtr', 'Cisco', 1800, 'assigned', 'good', 'Server Room', 0], ['Dell PowerEdge R450', 'srv', 'Dell', 5200, 'assigned', 'good', 'Server Room', 0],
      ['APC Smart-UPS 1500', 'ups', 'APC', 780, 'under_maintenance', 'poor', 'Server Room', 0], ['WD 2TB External Drive', 'hdd', 'Western Digital', 90, 'available', 'good', 'Storage Cage', 0], ['WD 2TB External Drive #2', 'hdd', 'Western Digital', 90, 'damaged', 'broken', 'Storage Cage', 0],
      ['Samsung Galaxy Tab A9', 'mob', 'Samsung', 230, 'on_loan', 'new', 'Storage Cage', 0], ['Logitech MX Keys', 'kbd', 'Logitech', 110, 'available', 'good', 'Storage Cage', 0], ['Lenovo ThinkCentre M70', 'dsk', 'Lenovo', 780, 'assigned', 'fair', 'Abuja Branch', 0], ['Fujitsu fi-7160 Scanner', 'scn', 'Fujitsu', 960, 'assigned', 'good', 'Head Office, Floor 1', 0]
    ];
    var warr = [10, 10, 0.8, 16, -2, 18, 14, 1.3, 2, -4, 6, 20, 3, 12, 12, 7, 15, -1, 1];
    var assets = as.map(function (a, i) {
      return { id: i + 1, tag: 'ITOMS-AST-' + String(i + 1).padStart(6, '0'), name: a[0], category: cats[a[1]], serial: (Math.floor(r() * 1e9)).toString(36).toUpperCase().padEnd(8, 'X').slice(0, 9), manufacturer: a[2], cost: a[3], status: a[4], condition: a[5], location: a[6], holder: a[7] || null,
        warranty: dayStr(Math.round(warr[i] * 30)), loanable: ['lap', 'prj', 'mon', 'hdd', 'mob', 'kbd'].indexOf(a[1]) > -1, notes: '', version: 1, history: [{ text: 'Registered', user: 1, at: ago((200 - i * 4) * DAY) }] };
    });

    var arts = [
      ['Fix: laptop connected to Wi-Fi but has no internet', 'Network & Wi-Fi', 'everyone', 'published', 'wifi, dns, windows', 'Connected to the staff Wi-Fi but websites will not load.', '- Wi-Fi icon shows *No internet*\n- Other devices work', 'Open **Command Prompt** as administrator and run:\n1. `ipconfig /release`\n2. `ipconfig /renew`\n3. `ipconfig /flushdns`\n4. Reconnect to the staff network.', 'Open any website. If it loads, you are done.', 14],
      ['Reset a forgotten Windows password (self-service)', 'Email & accounts', 'everyone', 'published', 'password, account', 'You are locked out after several wrong attempts.', 'Sign-in says the account is locked.', '1. On the sign-in screen choose **Reset password**.\n2. Verify with the code sent to your phone.\n3. Choose a password of 10+ characters.', 'Sign in with the new password.', 11],
      ['Add a network printer on Windows', 'How-to guides', 'everyone', 'published', 'printer', 'You need to print to a shared office printer.', 'Printer missing from the list.', '1. Settings → Bluetooth & devices → Printers & scanners.\n2. **Add device**, pick the printer.\n3. Print a test page.', 'Test page prints.', 8],
      ['Spotting phishing emails', 'Security', 'everyone', 'published', 'phishing, security', 'Emails asking for passwords or urgent payments.', 'Unexpected links, urgent tone, mismatched sender address.', '1. Do not click links.\n2. Forward the email to IT as an attachment.\n3. Delete it.', 'IT confirms receipt.', 17],
      ['Server room cooling alarm: first response (IT only)', 'Troubleshooting', 'it_staff', 'published', 'server, cooling', 'Temperature alarm in the server room.', 'Audible alarm, dashboard shows over 28°C.', '1. Confirm the door is closed.\n2. Power down non-critical servers above 32°C.\n3. Call facilities.\n4. Log an incident.', 'Temperature falls below 26°C.', 5],
      ['Draft: Setting up MFA on your phone', 'How-to guides', 'everyone', 'draft', 'mfa, security', 'Protect your account with a second factor.', '', '1. Install an authenticator app.\n2. Scan the QR code.', 'Code accepted at sign-in.', 0]
    ].map(function (a, i) { return { id: i + 1, title: a[0], category: a[1], visibility: a[2], status: a[3], tags: a[4].split(', '), problem: a[5], symptoms: a[6], solution: a[7], verification: a[8], helpful: a[9], author: 8, version: 1, updated: ago((i + 1) * 2 * DAY), feedback: {} }; });

    function ln(i, who, reason, from, to, status, items) { return { id: i, ref: 'LN-2026-' + String(i).padStart(6, '0'), requester: who, reason: reason, from: dayStr(from), to: dayStr(to), status: status, items: items, note: '', created: ago((3 - from) * DAY), history: [{ text: 'Requested', user: who, at: ago((3 - from) * DAY) }], cond: {} }; }
    var loans = [ln(1, 6, 'Client presentation off-site', -3, 2, 'checked_out', [6]), ln(2, 7, 'Remote training session', -10, -4, 'checked_out', [16]), ln(3, 5, 'Quarter-end work from the branch', 3, 9, 'pending', [1]), ln(4, 6, 'Photo shoot', 1, 3, 'approved', [5]), ln(5, 7, 'Conference', -30, -25, 'returned', [2])];

    function checks(upPct, base) { var out = []; for (var h = 168; h >= 0; h -= 3) { var x = r() * 100, s = x > upPct ? 'down' : (x > upPct - 2 ? 'degraded' : 'operational'); out.push({ at: ago(h * HOUR), state: s, ms: s === 'down' ? null : Math.round(base * (0.6 + r() * (s === 'degraded' ? 6 : 1.2))), code: s === 'down' ? 503 : 200, source: 'simulated' }); } return out; }
    var services = [[1, 'Company website', 'website', 'https://www.example-company.test', 99.3, 220], [2, 'Customer portal API', 'api', 'https://api.example-company.test/health', 96.8, 140], [3, 'Email gateway', 'cloud', 'https://mail.example-company.test', 99.9, 90], [4, 'Payments sandbox', 'api', 'https://sandbox.pay.example.test/status', 90, 310]].map(function (s) {
      var c = checks(s[4], s[5]); return { id: s[0], name: s[1], kind: s[2], url: s[3], expected: 200, enabled: true, state: c[c.length - 1].state, checks: c };
    });
    var incidents = [], iid = 1; services.forEach(function (s) { if (s.state === 'down') { incidents.push({ id: iid++, serviceId: s.id, title: s.name + ' is unreachable', severity: 'major', status: 'investigating', started: ago(2 * HOUR), updates: [{ status: 'investigating', text: 'Automatically opened from a failed (simulated) check.', at: ago(2 * HOUR), user: 0 }] }); } });
    incidents.push({ id: iid++, serviceId: 2, title: 'Customer portal API slow responses', severity: 'minor', status: 'resolved', started: ago(3 * DAY), resolved: ago(3 * DAY - 4 * HOUR), updates: [{ status: 'investigating', text: 'Latency above 2 s.', at: ago(3 * DAY), user: 3 }, { status: 'resolved', text: 'Cache restarted; latency normal.', at: ago(3 * DAY - 4 * HOUR), user: 3 }] });

    var notifications = [
      { id: 1, user: 5, title: 'Ticket TKT-2026-000001 is now In Progress', link: '#/tickets/1', at: ago(2 * HOUR), read: false },
      { id: 2, user: 6, title: 'Loan LN-2026-000004 approved', link: '#/loans/4', at: ago(5 * HOUR), read: false },
      { id: 3, user: 2, title: 'New ticket TKT-2026-000003', link: '#/tickets/3', at: ago(HOUR), read: false },
      { id: 4, user: 3, title: 'Ticket assigned: TKT-2026-000010', link: '#/tickets/10', at: ago(3 * HOUR), read: false }
    ];
    return { version: 1, users: users, tickets: tickets, assets: assets, articles: arts, loans: loans, services: services, incidents: incidents, notifications: notifications, audit: [{ at: ago(HOUR), user: 2, text: 'asset.update ITOMS-AST-000013' }, { at: ago(2 * HOUR), user: 3, text: 'ticket.update TKT-2026-000001' }], seq: { ticket: 13, asset: 20, article: 7, loan: 6, service: 5, incident: iid, notification: 5 } };
  };
})(window.D = window.D || {});
