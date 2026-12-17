<?php
require __DIR__ . '/inc/bootstrap.php';
require __DIR__ . '/inc/layout.php';
start_session();
security_headers();
$me = current_admin();
if (!$me) { header('Location: login.php?role=admin'); exit; }
$s = settings();
$ico = fn($d) => '<svg fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24">' . $d . '</svg>';
$nav = [
    'dashboard' => ['Tableau de bord', '<rect x="3" y="3" width="7" height="9" rx="1.5"/><rect x="14" y="3" width="7" height="5" rx="1.5"/><rect x="14" y="12" width="7" height="9" rx="1.5"/><rect x="3" y="16" width="7" height="5" rx="1.5"/>'],
    'orders' => ['Commandes', '<path d="M5 8h14l-1 12H6L5 8z"/><path d="M9 8V6a3 3 0 0 1 6 0v2"/>'],
    'catalog' => ['Catalogue', '<path d="M20.6 13.4 13.4 20.6a2 2 0 0 1-2.8 0L3 13V3h10l7.6 7.6a2 2 0 0 1 0 2.8z"/><circle cx="7.5" cy="7.5" r="1.5"/>'],
    'customers' => ['Clients', '<circle cx="9" cy="8" r="4"/><path d="M2 21c1.2-4 4-6 7-6s5.8 2 7 6"/><path d="M16 4a4 4 0 0 1 0 8M22 21c-.6-2.4-2-4.2-4-5.2"/>'],
    'payments' => ['Paiements', '<rect x="2" y="5" width="20" height="14" rx="2"/><path d="M2 10h20M6 15h4"/>'],
    'shipping' => ['Livraison', '<path d="M3 7h11v9H3zM14 10h4l3 3v3h-7"/><circle cx="7" cy="17" r="2"/><circle cx="17" cy="17" r="2"/>'],
    'promos' => ['Promotions', '<path d="M19 5 5 19"/><circle cx="6.5" cy="6.5" r="2.5"/><circle cx="17.5" cy="17.5" r="2.5"/>'],
    'intl' => ['Devises & taxes', '<circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3a14 14 0 0 1 0 18M12 3a14 14 0 0 0 0 18"/>'],
    'design' => ['Apparence', '<circle cx="13.5" cy="6.5" r="1.5"/><circle cx="17.5" cy="10.5" r="1.5"/><circle cx="8.5" cy="7.5" r="1.5"/><circle cx="6.5" cy="12.5" r="1.5"/><path d="M12 2a10 10 0 0 0 0 20c1.1 0 2-.9 2-2 0-.5-.2-1-.5-1.3-.3-.4-.5-.8-.5-1.3 0-1.1.9-2 2-2h2.4A5.6 5.6 0 0 0 22 10c0-4.4-4.5-8-10-8z"/>'],
    'settings' => ['Paramètres', '<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.7 1.7 0 0 0 .3 1.8l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1.7 1.7 0 0 0-1.8-.3 1.7 1.7 0 0 0-1 1.5V21a2 2 0 1 1-4 0v-.1a1.7 1.7 0 0 0-1.1-1.5 1.7 1.7 0 0 0-1.8.3l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1a1.7 1.7 0 0 0 .3-1.8 1.7 1.7 0 0 0-1.5-1H3a2 2 0 1 1 0-4h.1a1.7 1.7 0 0 0 1.5-1.1 1.7 1.7 0 0 0-.3-1.8l-.1-.1a2 2 0 1 1 2.8-2.8l.1.1a1.7 1.7 0 0 0 1.8.3H9a1.7 1.7 0 0 0 1-1.5V3a2 2 0 1 1 4 0v.1a1.7 1.7 0 0 0 1 1.5 1.7 1.7 0 0 0 1.8-.3l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1a1.7 1.7 0 0 0-.3 1.8V9a1.7 1.7 0 0 0 1.5 1H21a2 2 0 1 1 0 4h-.1a1.7 1.7 0 0 0-1.5 1z"/>'],
];
?><!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Administration — <?= e($s['shop']['name']) ?></title>
<meta name="robots" content="noindex,nofollow">
<link rel="icon" href="assets/img/favicon.png">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fontsource-variable/inter@5/index.css">
<link rel="stylesheet" href="<?= asset('assets/css/admin.css') ?>">
</head>
<body>
<div class="app">
  <aside class="side" id="side">
    <a class="brand" href="./" target="_blank" title="Voir la boutique"><img src="assets/img/logo.png" alt="<?= e($s['shop']['name']) ?>"></a>
    <nav>
      <?php foreach ($nav as $k => [$label, $d]): ?>
      <button data-page="<?= $k ?>"><?= $ico($d) ?><span><?= e($label) ?></span><?php if ($k === 'orders'): ?><em class="cnt" id="navOrders"></em><?php endif; ?></button>
      <?php endforeach; ?>
    </nav>
    <div class="side-foot">
      <a href="./" target="_blank"><?= $ico('<path d="M14 4h6v6M20 4l-9 9M19 14v5a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V6a1 1 0 0 1 1-1h5"/>') ?><span>Voir la boutique</span></a>
      <div class="me"><span class="av"><?= e(mb_strtoupper(mb_substr($me['name'], 0, 1))) ?></span><div><b><?= e($me['name']) ?></b><small><?= e($me['email']) ?></small></div>
        <button id="logout" title="Se déconnecter"><?= $ico('<path d="M15 4h4v16h-4M10 8l-4 4 4 4M6 12h10"/>') ?></button></div>
    </div>
  </aside>
  <div class="scrim" id="scrim"></div>
  <main class="main">
    <header class="top">
      <button class="burger" id="burger" aria-label="Menu"><?= $ico('<path d="M3 6h18M3 12h18M3 18h18"/>') ?></button>
      <div class="ttl"><h1 id="pageTitle"></h1><div class="tabs" id="tabs"></div></div>
      <div class="acts" id="actions"></div>
    </header>
    <section class="content" id="content"><div class="loading">Chargement…</div></section>
  </main>
</div>
<div class="drawer" id="drawer"><div class="dr-in" id="drIn"></div></div>
<div class="toast" id="toast"></div>
<input type="file" id="fileIn" accept="image/jpeg,image/png,image/webp" multiple hidden>
<script>window.ADMIN = { csrf: <?= json_encode(csrf_token()) ?> };</script>
<script src="<?= asset('assets/js/admin.js') ?>"></script>
</body>
</html>
