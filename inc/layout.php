<?php
/* Gabarit commun des pages publiques */

const TEMPLATE_FONTS = [
    'pinky'   => ['@fontsource-variable/inter@5/index.css', '@fontsource/instrument-serif@5/400.css', '@fontsource/instrument-serif@5/400-italic.css'],
    'noir'    => ['@fontsource-variable/inter@5/index.css'],
    'lavande' => ['@fontsource-variable/dm-sans@5/index.css'],
    'nuit'    => ['@fontsource-variable/inter@5/index.css', '@fontsource/cormorant-garamond@5/500.css', '@fontsource/cormorant-garamond@5/500-italic.css'],
    'nature'  => ['@fontsource-variable/inter@5/index.css', '@fontsource/playfair-display@5/500.css', '@fontsource/playfair-display@5/500-italic.css'],
];

function asset(string $p): string { $f = ROOT . '/' . $p; return $p . (is_file($f) ? '?v=' . filemtime($f) : ''); }

function logo_html(bool $footer = false): string {
    $s = settings();
    $src = $s['logo'];
    if (!empty($s['logo_tint']) && is_file(ROOT . '/' . $src)) {
        [$w, $h] = @getimagesize(ROOT . '/' . $src) ?: [373, 100];
        return '<span class="mark" role="img" aria-label="' . e($s['shop']['name']) . '" style="-webkit-mask:url(\'' . e($src) . '\') no-repeat center/contain;mask:url(\'' . e($src) . '\') no-repeat center/contain;--logo-ratio:' . round($w / max(1, $h), 3) . '"></span>';
    }
    $alt = e($s['shop']['name']);
    return $footer && $src === 'assets/img/logo.png' ? '<img src="assets/img/logo-white.png" alt="' . $alt . '">' : '<img src="' . e($src) . '" alt="' . $alt . '">';
}

function page_head(string $title, ?string $tpl = null): void {
    $s = settings();
    $tpl = $tpl && isset(TEMPLATES[$tpl]) ? $tpl : $s['template'];
    security_headers();
    ?><!DOCTYPE html>
<html lang="fr" data-tpl="<?= e($tpl) ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e($title) ?></title>
<meta name="robots" content="noindex">
<meta name="theme-color" content="<?= e(TEMPLATES[$tpl]['swatch'][0]) ?>">
<link rel="icon" href="assets/img/favicon.png">
<?php foreach (TEMPLATE_FONTS[$tpl] as $f): ?><link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/<?= $f ?>">
<?php endforeach; ?>
<link rel="stylesheet" href="<?= asset('assets/css/store.css') ?>">
</head>
<body>
<?php
}

function site_header(bool $search = false): void {
    $s = settings(); $c = current_customer();
    ?>
<div class="promo"><?= e($s['home']['promo']) ?></div>
<header class="site">
  <div class="wrap head">
    <button class="icon-btn burger" id="burger" aria-label="Menu"><svg fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M3 6h18M3 12h18M3 18h18"/></svg></button>
    <a href="./" class="logo"><?= logo_html() ?></a>
    <nav class="nav"><a href="./" class="active">Boutique</a><a href="./#shop" data-goto="new">Nouveautés</a><a href="./#shop" data-goto="promo">Soldes</a><a href="suivi.php">Suivre ma commande</a></nav>
    <?php if ($search): ?>
    <label class="search">
      <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
      <input id="q" type="search" placeholder="Rechercher un article, une marque…" aria-label="Rechercher">
    </label>
    <?php else: ?><span style="margin-left:auto"></span><?php endif; ?>
    <div class="icons">
      <?php if (count(currencies()) > 1): ?><select id="curSel" class="cur" aria-label="Devise"><?php foreach (currencies() as $cu): ?><option value="<?= e($cu['code']) ?>"><?= e($cu['code']) ?></option><?php endforeach; ?></select><?php endif; ?>
      <a class="icon-btn" href="<?= $c ? 'compte.php' : 'login.php' ?>" aria-label="Mon compte" title="<?= $c ? e('Bonjour ' . $c['first']) : 'Se connecter' ?>"><svg fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M4 21c1.5-4 4.5-6 8-6s6.5 2 8 6"/></svg><?php if ($c): ?><span class="badge show" style="width:10px;height:10px;min-width:0;padding:0;top:8px;right:8px;background:var(--ok)"></span><?php endif; ?></a>
      <button class="icon-btn" id="favBtn" aria-label="Favoris"><svg fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><path d="M12 20s-7-4.4-7-10a4 4 0 0 1 7-2.6A4 4 0 0 1 19 10c0 5.6-7 10-7 10z"/></svg><span class="badge" id="favCount">0</span></button>
      <button class="icon-btn" id="openCart" aria-label="Panier"><svg fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><path d="M5 8h14l-1 12H6L5 8z"/><path d="M9 8V6a3 3 0 0 1 6 0v2"/></svg><span class="badge" id="cartCount">0</span></button>
    </div>
  </div>
</header>
<?php
}

function site_footer(array $jsData = [], array $scripts = [], string $inline = ''): void {
    $s = settings(); $c = current_customer();
    ?>
<footer class="site">
  <div class="wrap foot">
    <div><a href="./" class="logo"><?= logo_html(true) ?></a><p style="margin-top:12px"><?= e($s['shop']['tagline']) ?> — livré partout en France et en Europe.</p><p style="margin-top:10px;font-size:13px"><?= e($s['shop']['email']) ?><br><?= e($s['shop']['phone']) ?></p></div>
    <div><h4>Aide</h4><ul><li><a href="suivi.php">Suivre ma commande</a></li><li><a href="<?= $c ? 'compte.php' : 'login.php' ?>">Mon compte</a></li><li><a href="#">Retours sous 100 jours</a></li><li><a href="#">Guide des tailles</a></li></ul></div>
    <div><h4>Paiement sécurisé</h4><ul><li>Cartes Visa, Mastercard, Amex</li><li>PayPal</li><li>Apple Pay · Google Pay</li><li>Paiement en 3D Secure</li></ul></div>
    <div><h4>Légal</h4><ul><li><a href="#">CGV</a></li><li><a href="#">Mentions légales</a></li><li><a href="#">Confidentialité</a></li><li><a href="login.php?role=admin">Espace administrateur</a></li></ul></div>
  </div>
  <div class="wrap copy"><span>© <?= date('Y') ?> <?= e($s['shop']['name']) ?>. Tous droits réservés.</span><span>Boutique de démonstration · photos Unsplash</span></div>
</footer>

<nav class="mnav" id="mnav">
  <button class="close" data-close aria-label="Fermer"><svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M6 6l12 12M18 6 6 18"/></svg></button>
  <a href="./">Boutique</a><a href="./#shop" data-goto="new">Nouveautés</a><a href="./#shop" data-goto="promo" style="color:var(--sale)">Soldes</a><a href="suivi.php">Suivre ma commande</a><a href="<?= $c ? 'compte.php' : 'login.php' ?>"><?= $c ? 'Mon compte' : 'Se connecter' ?></a>
</nav>
<div class="overlay" id="overlay"></div>
<aside class="drawer" id="drawer" aria-label="Panier">
  <div class="d-head"><h3>Mon panier <span id="dCount" style="color:var(--ink-3);font-weight:400"></span></h3>
    <button class="close" data-close aria-label="Fermer"><svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M6 6l12 12M18 6 6 18"/></svg></button></div>
  <div class="ship" id="ship"></div>
  <div class="d-body" id="dBody"></div>
  <div class="d-foot" id="dFoot"></div>
</aside>
<div class="toast" id="toast"><span id="toastMsg"></span><button id="toastBtn">Voir le panier</button></div>
<script>window.STORE = <?= json_encode(array_merge([
        'products' => public_products(), 'settings' => public_settings(), 'csrf' => csrf_token(),
        'customer' => $c ? ['first' => $c['first'], 'last' => $c['last'], 'email' => $c['email'], 'phone' => $c['phone'], 'address' => $c['address']] : null,
    ], $jsData), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) ?>;</script>
<script src="<?= asset('assets/js/common.js') ?>"></script>
<?php foreach ($scripts as $sc): ?><script src="<?= asset($sc) ?>"></script>
<?php endforeach; ?>
<?php if ($inline): ?><script><?= $inline ?></script><?php endif; ?>
</body>
</html>
<?php
}
