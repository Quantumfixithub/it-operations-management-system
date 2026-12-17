<?php
$u = user(); $path = '/' . trim(substr(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), strlen(base_path())), '/');
$nav = [
  ['Dashboard', '/', 'home', null], ['Helpdesk', '/tickets', 'ticket', 'tickets.view'], ['Assets', '/assets', 'box', 'assets.view'],
  ['Equipment loans', '/loans', 'swap', 'loans.any'], ['Knowledge base', '/knowledge', 'book', 'knowledge.view'], ['Service status', '/monitoring', 'pulse', 'monitoring.view'],
  ['Reports', '/reports', 'chart', 'reports.view'],
];
$admin = [['Users', '/users', 'users', 'users.manage'], ['Roles & departments', '/roles', 'shield', 'users.manage'], ['Audit log', '/audit', 'shield', 'audit.view'], ['Backups', '/admin/backups', 'db', 'backups.manage'], ['System settings', '/admin/settings', 'cog', 'settings.manage']];
$unread = NotificationService::unread((int)$u['id']);
$active = fn($p) => ($p === '/' ? $path === '/' : str_starts_with($path, $p)) ? ' class="on"' : '';
?><!doctype html>
<html lang="en" data-theme="<?= e($u['theme']) ?>">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= e(($title ?? 'ITOMS')) ?> · ITOMS</title>
<meta name="theme-color" content="#0f1f3d"><meta name="csrf" content="<?= e(CSRF::token()) ?>"><meta name="base" content="<?= e(base_path()) ?>"><meta name="uid" content="<?= (int)$u['id'] ?>">
<link rel="manifest" href="<?= e(url('/manifest.json')) ?>"><link rel="icon" href="<?= e(asset('icons/favicon.svg')) ?>" type="image/svg+xml"><link rel="apple-touch-icon" href="<?= e(asset('icons/icon-192.png')) ?>">
<link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
<script src="<?= e(asset('js/theme.js')) ?>"></script>
</head>
<body>
<a class="skip" href="#main">Skip to content</a>
<aside class="side" id="side">
  <a class="brand" href="<?= e(url('/')) ?>"><span class="mark">I</span><span><b>ITOMS</b><small>IT Operations</small></span></a>
  <nav aria-label="Main">
    <?php foreach ($nav as [$l, $p, $i, $perm]) { if ($perm === 'loans.any' ? !(can('loans.request') || can('loans.view_all')) : ($perm && !can($perm))) { continue; } ?><a href="<?= e(url($p)) ?>"<?= $active($p) ?>><?= icon($i) ?><?= e($l) ?></a><?php } ?>
    <?php $adm = array_filter($admin, fn($a) => can($a[3])); if ($adm) { ?><div class="navgroup">Administration</div>
    <?php foreach ($adm as [$l, $p, $i]) { ?><a href="<?= e(url($p)) ?>"<?= $active($p) ?>><?= icon($i) ?><?= e($l) ?></a><?php } } ?>
    <div class="navgroup">Offline</div><a href="<?= e(url('/admin/sync')) ?>"<?= $active('/admin/sync') ?>><?= icon('sync') ?>Sync centre<span class="pill" id="syncCount" hidden>0</span></a>
  </nav>
  <div class="sidefoot"><span id="netDot" class="dot ok"></span><span id="netText">Online</span></div>
</aside>
<div class="shell">
  <header class="top">
    <button class="iconbtn menu" id="menuBtn" aria-label="Open menu"><?= icon('menu') ?></button>
    <div class="offlinebar" id="offlineBar" hidden role="status">OFFLINE — changes you make are saved on this device and sent when you reconnect.</div>
    <div class="spacer"></div>
    <a class="iconbtn" href="<?= e(url('/notifications')) ?>" aria-label="Notifications"><?= icon('bell') ?><?php if ($unread) { ?><span class="badgecount"><?= $unread > 99 ? '99+' : $unread ?></span><?php } ?></a>
    <button class="iconbtn" id="themeBtn" aria-label="Toggle dark mode"><?= icon('moon') ?></button>
    <div class="usermenu"><a href="<?= e(url('/settings')) ?>" class="who"><span class="avatar"><?= e(mb_strtoupper(mb_substr($u['full_name'], 0, 1))) ?></span><span><b><?= e($u['full_name']) ?></b><small><?= e($u['roles'][0]['name'] ?? '') ?></small></span></a>
      <form method="post" action="<?= e(url('/logout')) ?>"><?= csrf_field() ?><button class="iconbtn" aria-label="Sign out" title="Sign out"><?= icon('out') ?></button></form></div>
  </header>
  <main id="main">
    <div class="toasts" id="toasts"><?php foreach (Session::pullFlash() as [$t, $m]) { ?><div class="toast t-<?= e($t) ?>" role="status"><?= e($m) ?></div><?php } ?></div>
    <?= $content ?>
  </main>
</div>
<script src="<?= e(asset('js/charts.js')) ?>"></script><script src="<?= e(asset('js/app.js')) ?>"></script><script src="<?= e(asset('js/offline.js')) ?>"></script>
</body></html>
