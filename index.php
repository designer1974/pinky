<?php
require __DIR__ . '/inc/bootstrap.php';
require __DIR__ . '/inc/layout.php';
start_session();
$s = settings(); $h = $s['home'];
$prods = []; foreach (public_products() as $p) $prods[$p['id']] = $p;
$hero = array_values(array_filter([$prods[$h['hero1']] ?? null, $prods[$h['hero2']] ?? null]));
$tpl = isset($_GET['apercu'], TEMPLATES[$_GET['apercu']]) ? $_GET['apercu'] : null; // aperçu depuis l'admin
page_head($s['shop']['name'] . ' — ' . $s['shop']['tagline'], $tpl);
site_header(true);
$tplId = $tpl ?: $s['template'];
$slider = (TEMPLATES[$tplId]['hero'] ?? 'split') === 'slider';
function slide_href(string $link): string {
    if (str_starts_with($link, 'cat:')) return './?f=' . rawurlencode(substr($link, 4)) . '#shop';
    if (str_starts_with($link, 'p:')) return './?p=' . (int)substr($link, 2);
    return in_array($link, ['new', 'promo'], true) ? './?f=' . $link . '#shop' : ($link ?: '#shop');
}
$pi = ['<path d="M3 7h11v9H3zM14 10h4l3 3v3h-7"/><circle cx="7" cy="17" r="2"/><circle cx="17" cy="17" r="2"/>', '<path d="M3 12a9 9 0 1 0 3-6.7L3 8"/><path d="M3 3v5h5"/>', '<rect x="4" y="10" width="16" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/>'];
?>
<?php if ($slider):
  $defSl = array_column(default_settings()['home']['slides'], null, 'image');
  $slides = array_values(array_map(fn($x) => $x + ($defSl[$x['image']] ?? []), array_filter($h['slides'], fn($x) => !empty($x['image'])))); ?>
<section class="slider m-<?= e(theme_clean($s['theme'] ?? settings()['theme'] ?? [])['mobile']) ?>" id="slider" aria-roledescription="carrousel">
  <div class="s-track" id="sTrack">
    <?php foreach ($slides as $k => $sl): ?>
    <div class="slide <?= ($sl['side'] ?? 'left') === 'right' ? 'cap-r' : (($sl['side'] ?? '') === 'center' ? 'cap-c' : '') ?>">
      <div class="s-img"><img src="<?= e($sl['image']) ?>" alt="" style="object-position:<?= (int)($sl['fx'] ?? 50) ?>% <?= (int)($sl['fy'] ?? 30) ?>%" <?= $k ? 'loading="lazy"' : 'fetchpriority="high"' ?>></div>
      <div class="cap">
        <?php if ($k === 0): ?><div class="eyebrow"><?= e($h['eyebrow']) ?></div><?php endif; ?>
        <h2><?= e($sl['title']) ?> <em><?= e($sl['em']) ?></em></h2>
        <?php if ($sl['text']): ?><p><?= e($sl['text']) ?></p><?php endif; ?>
        <?php if ($sl['cta']): ?><a class="btn" href="<?= e(slide_href($sl['link'])) ?>"><?= e($sl['cta']) ?> <svg width="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M5 12h14M13 6l6 6-6 6"/></svg></a><?php endif; ?>
      </div>
    </div>
    <?php endforeach; ?>
  </div>
  <?php if (count($slides) > 1): ?>
  <button class="s-arrow prev" data-s="-1" aria-label="Précédent"><svg fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path d="M15 5l-7 7 7 7"/></svg></button>
  <button class="s-arrow next" data-s="1" aria-label="Suivant"><svg fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path d="M9 5l7 7-7 7"/></svg></button>
  <div class="s-dots"><?php foreach ($slides as $k => $_): ?><button data-sd="<?= $k ?>" class="<?= $k ? '' : 'on' ?>" aria-label="Diapo <?= $k + 1 ?>"></button><?php endforeach; ?></div>
  <?php endif; ?>
</section>
<div class="perkbar"><div class="wrap">
  <?php foreach (array_slice($h['perks'], 0, 3) as $k => $t): if (trim($t) === '') continue; ?><span><svg fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><?= $pi[$k] ?></svg><?= e($t) ?></span><?php endforeach; ?>
</div></div>
<?php else: ?>
<section class="wrap hero">
  <div class="txt">
    <div>
      <div class="eyebrow"><?= e($h['eyebrow']) ?></div>
      <h1><?= e($h['title']) ?><br><em><?= e($h['title_em']) ?></em></h1>
      <p><?= e($h['text']) ?></p>
      <a href="#shop" class="btn"><?= e($h['cta']) ?> <svg width="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M5 12h14M13 6l6 6-6 6"/></svg></a>
    </div>
    <div class="perks">
      <?php foreach (array_slice($h['perks'], 0, 3) as $k => $t): if (trim($t) === '') continue; ?><span><svg fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><?= $pi[$k] ?></svg><?= e($t) ?></span><?php endforeach; ?>
    </div>
  </div>
  <?php foreach ($hero as $i => $p): ?>
  <div class="shot ph <?= $i ? 'b' : '' ?>" data-open="<?= (int)$p['id'] ?>" style="cursor:pointer"><img src="<?= e($p['photos'][0]) ?>" alt="<?= e($p['name']) ?>"><span><?= e($p['name']) ?></span></div>
  <?php endforeach; ?>
</section>
<?php endif; ?>

<section class="wrap cats" id="cats" <?= empty($h['show_cats']) ? 'hidden' : '' ?>></section>

<main class="wrap" id="shop">
  <div class="toolbar">
    <h2><span id="listTitle"><?= e($h['list_title']) ?></span> <small id="resCount"></small></h2>
    <div class="chips" id="chips"></div>
    <select class="sort" id="sort" aria-label="Trier">
      <option value="pop">Popularité</option>
      <option value="asc">Prix croissant</option>
      <option value="desc">Prix décroissant</option>
      <option value="new">Nouveautés</option>
    </select>
  </div>
  <div class="grid" id="grid"></div>
</main>

<?php if (!empty($h['show_news'])): ?><section class="news">
  <div class="wrap news-in">
    <h3><?= e($h['news_title']) ?></h3>
    <form id="newsForm"><input type="email" name="email" required placeholder="Votre adresse e-mail" aria-label="E-mail"><button class="btn" type="submit">S'inscrire</button></form>
  </div>
</section><?php endif; ?>

<div class="modal" id="modal" role="dialog" aria-modal="true"><div class="box" id="mBox"></div></div>
<div class="lightbox" id="lightbox">
  <div class="lb-top"><span id="lbCount"></span>
    <button class="close" id="lbClose" aria-label="Fermer"><svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M6 6l12 12M18 6 6 18"/></svg></button></div>
  <div class="lb-stage" id="lbStage"></div>
</div>
<?php site_footer([], ['assets/js/store.js']);
