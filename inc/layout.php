<?php
/* Gabarit commun des pages publiques */

const TEMPLATE_FONTS = [
    'pinky'   => ['@fontsource-variable/inter@5/index.css', '@fontsource/instrument-serif@5/400.css', '@fontsource/instrument-serif@5/400-italic.css'],
    'noir'    => ['@fontsource-variable/inter@5/index.css'],
    'lavande' => ['@fontsource-variable/dm-sans@5/index.css'],
    'nuit'    => ['@fontsource-variable/inter@5/index.css', '@fontsource/cormorant-garamond@5/500.css', '@fontsource/cormorant-garamond@5/500-italic.css'],
    'nature'  => ['@fontsource-variable/inter@5/index.css', '@fontsource/playfair-display@5/500.css', '@fontsource/playfair-display@5/500-italic.css'],
    'riviera' => ['@fontsource-variable/inter@5/index.css', '@fontsource/playfair-display@5/500.css', '@fontsource/playfair-display@5/500-italic.css'],
    'neon'    => ['@fontsource-variable/inter@5/index.css', '@fontsource/cormorant-garamond@5/500.css', '@fontsource/cormorant-garamond@5/500-italic.css'],
    'chic'    => ['@fontsource-variable/inter@5/index.css', '@fontsource/cormorant-garamond@5/500.css', '@fontsource/cormorant-garamond@5/500-italic.css'],
    'pop'     => ['@fontsource-variable/manrope@5/index.css', '@fontsource/playfair-display@5/500.css', '@fontsource/playfair-display@5/500-italic.css'],
    'studio'  => ['@fontsource-variable/inter@5/index.css'],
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
<meta name="theme-color" content="<?= e(!empty($s['theme']['on']) ? ($s['theme']['head_bg'] ?? '#ffffff') : TEMPLATES[$tpl]['swatch'][1]) ?>">
<link rel="icon" href="assets/img/favicon.png">
<?php $th = theme_clean($s['theme'] ?? []); $fonts = TEMPLATE_FONTS[$tpl]; if ($th['on'] && $tpl === $s['template'] && $th['font'] !== 'auto') $fonts = array_merge($fonts, THEME_FONTS[$th['font']][3]);
foreach (array_unique($fonts) as $f): ?><link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/<?= $f ?>">
<?php endforeach; ?>
<link rel="stylesheet" href="<?= asset('assets/css/store.css') ?>">
<style id="themeCss"><?= theme_css($tpl !== $s['template'] ? ['on' => false] + ($s['theme'] ?? []) : null) ?></style>
</head>
<body>
<?php
}

function menu_href(array $m): array { // [href, data-goto]
    $cats = array_column(db_read('categories', default_categories()), 'id');
    return match ($m['type'] ?? 'url') {
        'home' => ['./', ''], 'new' => ['./?f=new#shop', 'new'], 'promo' => ['./?f=promo#shop', 'promo'], 'track' => ['suivi.php', ''],
        'account' => [current_customer() ? 'compte.php' : 'login.php', ''],
        'cat' => ['./?f=' . rawurlencode(in_array($m['value'] ?? '', $cats, true) ? $m['value'] : 'all') . '#shop', in_array($m['value'] ?? '', $cats, true) ? $m['value'] : 'all'],
        default => [preg_match('#^(https?://|/|\./|\#|[a-z0-9-]+\.php)#i', $m['value'] ?? '') ? $m['value'] : '#', ''],
    };
}

function menu_links(string $cls = ''): string {
    $out = '';
    foreach (settings()['header']['menu'] as $i => $m) {
        [$href, $goto] = menu_href($m);
        $ext = str_starts_with($href, 'http') ? ' target="_blank" rel="noopener"' : '';
        $out .= '<a href="' . e($href) . '"' . ($goto ? ' data-goto="' . e($goto) . '"' : '') . ($i === 0 && $cls ? ' class="' . $cls . '"' : '') . $ext . '>' . e($m['label']) . '</a>';
    }
    return $out;
}

function currency_select(string $id): string {
    if (count(currencies()) < 2) return '';
    $o = '<select id="' . $id . '" class="cur-sel" aria-label="Devise">';
    foreach (currencies() as $cu) $o .= '<option value="' . e($cu['code']) . '">' . e($cu['code']) . '</option>';
    return $o . '</select>';
}

function site_header(bool $search = false): void {
    $s = settings(); $c = current_customer(); $h = $s['header'];
    $search = $search && !empty($h['search']);
    ?>
<?php if (!empty($h['promo_on']) && trim($s['home']['promo']) !== ''): ?><div class="promo"><?= e($s['home']['promo']) ?></div><?php endif; ?>
<header class="site">
  <div class="wrap head">
    <button class="icon-btn burger" id="burger" aria-label="Menu"><svg fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M3 6h18M3 12h18M3 18h18"/></svg></button>
    <a href="./" class="logo"><?= logo_html() ?></a>
    <nav class="nav"><?= menu_links('active') ?></nav>
    <?php if ($search): ?>
    <label class="search">
      <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
      <input id="q" type="search" placeholder="Rechercher un article, une marque…" aria-label="Rechercher">
    </label>
    <?php else: ?><span style="margin-left:auto"></span><?php endif; ?>
    <div class="icons">
      <?= currency_select('curSel') ?>
      <a class="icon-btn" href="<?= $c ? 'compte.php' : 'login.php' ?>" aria-label="Mon compte" title="<?= $c ? e('Bonjour ' . $c['first']) : 'Se connecter' ?>"><svg fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M4 21c1.5-4 4.5-6 8-6s6.5 2 8 6"/></svg><?php if ($c): ?><span class="badge show dotb"></span><?php endif; ?></a>
      <button class="icon-btn hide-s" id="favBtn" aria-label="Favoris"><svg fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><path d="M12 20s-7-4.4-7-10a4 4 0 0 1 7-2.6A4 4 0 0 1 19 10c0 5.6-7 10-7 10z"/></svg><span class="badge" id="favCount">0</span></button>
      <button class="icon-btn" id="openCart" aria-label="Panier"><svg fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><path d="M5 8h14l-1 12H6L5 8z"/><path d="M9 8V6a3 3 0 0 1 6 0v2"/></svg><span class="badge" id="cartCount">0</span></button>
    </div>
  </div>
</header>
<?php
}

function footer_links(string $txt): string {
    $o = '';
    foreach (preg_split('/\r?\n/', $txt) as $line) {
        $line = trim($line); if ($line === '') continue;
        [$label, $url] = array_map('trim', array_pad(explode('|', $line, 2), 2, ''));
        if ($url === 'compte.php' && !current_customer()) $url = 'login.php';
        $o .= '<li>' . ($url !== '' ? '<a href="' . e($url) . '"' . (str_starts_with($url, 'http') ? ' target="_blank" rel="noopener"' : '') . '>' . e($label) . '</a>' : e($label)) . '</li>';
    }
    return $o;
}

function social_html(): string {
    $ic = [
        'instagram' => '<rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.5" cy="6.5" r="1" fill="currentColor"/>',
        'facebook' => '<path d="M15 3h-3a4 4 0 0 0-4 4v3H6v4h2v7h4v-7h3l1-4h-4V7a1 1 0 0 1 1-1h3z"/>',
        'tiktok' => '<path d="M14 3v11.5a3.5 3.5 0 1 1-3.5-3.5M14 3c.5 2.8 2.3 4.5 5 4.8"/>',
        'whatsapp' => '<path d="M4 20l1.4-4.2A8 8 0 1 1 8.5 19z"/><path d="M9 9c0 3 3 6 6 6l1-1.5-2-1-1 1c-1-.5-2-1.5-2.5-2.5l1-1-1-2z"/>',
    ];
    $o = '';
    foreach (settings()['footer']['social'] as $k => $url) {
        if (!$url || !isset($ic[$k])) continue;
        $href = $k === 'whatsapp' && !str_starts_with($url, 'http') ? wa_link($url) : $url;
        $o .= '<a href="' . e($href) . '" target="_blank" rel="noopener" aria-label="' . e(ucfirst($k)) . '"><svg fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24">' . $ic[$k] . '</svg></a>';
    }
    return $o ? '<div class="social">' . $o . '</div>' : '';
}

function site_footer(array $jsData = [], array $scripts = [], string $inline = ''): void {
    $s = settings(); $c = current_customer(); $f = $s['footer'];
    ?>
<footer class="site">
  <div class="wrap foot">
    <div><a href="./" class="logo"><?= logo_html(true) ?></a><p style="margin-top:12px"><?= e($f['about']) ?></p><p style="margin-top:10px;font-size:13px"><?= e($s['shop']['email']) ?><br><?= e($s['shop']['phone']) ?></p><?= social_html() ?></div>
    <?php foreach ($f['columns'] as $col): ?>
    <div><h4><?= e($col['title']) ?></h4><ul><?= footer_links((string)$col['links']) ?></ul></div>
    <?php endforeach; ?>
  </div>
  <div class="wrap copy"><span><?= e(str_replace('{annee}', date('Y'), $f['copyright'])) ?></span><span><?= e($f['note']) ?></span></div>
</footer>

<nav class="mnav" id="mnav">
  <div class="mnav-top"><a href="./" class="logo"><?= logo_html() ?></a><button class="close" data-close aria-label="Fermer"><svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M6 6l12 12M18 6 6 18"/></svg></button></div>
  <div class="mnav-links"><?= menu_links() ?></div>
  <div class="mnav-acc">
    <?php if ($c): ?>
      <div class="muted" style="font-size:13px">Connectée : <b style="color:var(--ink)"><?= e($c['first'] . ' ' . $c['last']) ?></b></div>
      <a class="btn full" href="compte.php">Mon compte</a>
      <button class="btn ghost full" id="logoutBtn">Se déconnecter</button>
    <?php else: ?>
      <a class="btn full" href="login.php">Se connecter / créer un compte</a>
    <?php endif; ?>
    <?php if (count(currencies()) > 1): ?><label class="mnav-cur"><span>Devise</span><?= currency_select('curSelM') ?></label><?php endif; ?>
  </div>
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
