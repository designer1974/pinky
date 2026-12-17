<?php
/* Étiquette d'expédition A4 : 2 exemplaires (colis + magasin) par commande */
require __DIR__ . '/inc/bootstrap.php';
start_session();
security_headers();
$me = current_admin();
if (!$me) { header('Location: login.php?role=admin'); exit; }

$ids = array_filter(array_map('trim', explode(',', (string)($_GET['o'] ?? ''))));
$all = db_read('orders');
$orders = [];
if (($_GET['o'] ?? '') === 'todo') {
    $orders = array_values(array_filter($all, fn($o) => empty($o['label_printed']) && in_array($o['status'], ['pending', 'paid', 'preparing'], true) && ($o['status'] !== 'pending' || $o['payment'] === 'cod' || $o['payment'] === 'transfer')));
} else {
    foreach ($ids as $id) foreach ($all as $o) if ($o['id'] === $id) $orders[] = $o;
}

// Marque les étiquettes comme imprimées
if ($orders) {
    $done = array_column($orders, 'id');
    db_update('orders', function (&$os) use ($done) { foreach ($os as &$o) if (in_array($o['id'], $done, true)) { $o['label_printed'] = $o['label_printed'] ?? now(); } return null; });
}

$s = settings();
$shop = $s['shop'];
$carriers = array_column($s['shipping']['carriers'], 'name', 'id');

/* ---------- Code-barres Code 128 (jeu B) en SVG ---------- */
function code128_svg(string $text, int $h = 60): string {
    $P = ['212222','222122','222221','121223','121322','131222','122213','122312','132212','221213','221312','231212','112232','122132','122231','113222','123122','123221','223211','221132','221231','213212','223112','312131','311222','321122','321221','312212','322112','322211','212123','212321','232121','111323','131123','131321','112313','132113','132311','211313','231113','231311','112133','112331','132131','113123','113321','133121','313121','211331','231131','213113','213311','213131','311123','311321','331121','312113','312311','332111','314111','221411','431111','111224','111422','121124','121421','141122','141221','112214','112412','122114','122411','142112','142211','241211','221114','413111','241112','134111','111242','121142','121241','114212','124112','124211','411212','421112','421211','212141','214121','412121','111143','111341','131141','114113','114311','411113','411311','113141','114131','311141','411131','211412','211214','211232','2331112'];
    $codes = [104]; $sum = 104;
    foreach (str_split($text) as $i => $ch) { $v = ord($ch) - 32; if ($v < 0 || $v > 94) $v = 0; $codes[] = $v; $sum += $v * ($i + 1); }
    $codes[] = $sum % 103; $codes[] = 106;
    $x = 10; $bars = '';
    foreach ($codes as $c) {
        $pat = $P[$c];
        for ($i = 0; $i < strlen($pat); $i++) { $w = (int)$pat[$i]; if ($i % 2 === 0) $bars .= "<rect x=\"$x\" y=\"0\" width=\"$w\" height=\"$h\"/>"; $x += $w; }
    }
    $x += 10;
    return "<svg class=\"bc\" viewBox=\"0 0 $x $h\" preserveAspectRatio=\"none\" xmlns=\"http://www.w3.org/2000/svg\">$bars</svg>";
}

function label_half(array $o, string $kind, array $shop, array $carriers): string {
    $isPack = $kind === 'colis';
    $cur = $o['currency'] ?? 'EUR';
    $cod = ($o['payment'] ?? '') === 'cod' && empty($o['cod_paid']);
    $unpaid = ($o['status'] ?? '') === 'pending' && !in_array($o['payment'] ?? '', ['cod'], true);
    $qty = array_sum(array_column($o['items'], 'qty'));
    $a = $o['address'];
    ob_start(); ?>
<section class="half <?= $isPack ? 'pack' : 'shop' ?>">
  <div class="band"><b><?= $isPack ? 'EXEMPLAIRE COLIS' : 'EXEMPLAIRE MAGASIN' ?></b><span><?= $isPack ? 'À coller sur le paquet' : 'À conserver au magasin' ?></span></div>
  <div class="top">
    <div class="from"><small>EXPÉDITEUR</small><b><?= e($shop['name']) ?></b><?= e($shop['address']) ?><br>Tél. <?= e($shop['phone']) ?></div>
    <div class="meta">
      <div class="oid"><?= e($o['id']) ?></div>
      <div><?= e(date('d/m/Y', strtotime($o['created']))) ?> · <?= e($carriers[$o['carrier']] ?? $o['carrier']) ?></div>
      <div><?= (int)$qty ?> article<?= $qty > 1 ? 's' : '' ?> · Poids : ________ kg</div>
    </div>
  </div>
  <div class="to">
    <small>DESTINATAIRE</small>
    <div class="name"><?= e(mb_strtoupper($o['name'])) ?></div>
    <div class="addr"><?= e($a['street']) ?></div>
    <div class="city"><?= e($a['zip']) ?> <?= e(mb_strtoupper($a['city'])) ?></div>
    <div class="country"><?= e(mb_strtoupper($a['country'])) ?></div>
    <div class="tel">☎ <?= e($o['phone'] ?: '—') ?></div>
  </div>
  <div class="bottom">
    <div class="bcw"><?= code128_svg($o['id']) ?><div class="bct"><?= e($o['id']) ?><?= $o['tracking'] ? ' · Suivi ' . e($o['tracking']) : '' ?></div></div>
    <?php if ($cod): ?><div class="cod"><small>À ENCAISSER À LA LIVRAISON</small><b><?= e(fmt_money((float)$o['total'], $cur)) ?></b></div>
    <?php elseif ($unpaid): ?><div class="cod warn"><small>ATTENTION</small><b>Paiement en attente</b></div>
    <?php else: ?><div class="cod paid"><small>RÈGLEMENT</small><b>Payé ✓</b></div><?php endif; ?>
  </div>
  <?php if (!$isPack): ?>
  <table class="items"><thead><tr><th></th><th>Article</th><th>Couleur</th><th>Taille</th><th>Qté</th></tr></thead><tbody>
    <?php foreach ($o['items'] as $it): ?><tr><td class="ck">☐</td><td><?= e($it['name']) ?></td><td><?= e($it['color']) ?></td><td><?= e($it['size']) ?></td><td><b><?= (int)$it['qty'] ?></b></td></tr><?php endforeach; ?>
  </tbody></table>
  <div class="sign"><span>Préparé par : ____________</span><span>Remis au transporteur le : ___/___/______</span><span>Total : <b><?= e(fmt_money((float)$o['total'], $cur)) ?></b></span></div>
  <?php else: ?>
  <div class="note">Merci pour votre commande ! Suivi : <?= e(preg_replace('#^https?://#', '', base_url())) ?>/suivi.php</div>
  <?php endif; ?>
</section>
<?php return ob_get_clean();
}
?><!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Étiquettes <?= e(implode(', ', array_column($orders, 'id'))) ?></title>
<meta name="robots" content="noindex">
<style>
@page{size:A4 portrait;margin:0}
*{box-sizing:border-box;margin:0;padding:0}
body{font-family:Arial,Helvetica,sans-serif;color:#000;background:#e9e9ec;-webkit-print-color-adjust:exact;print-color-adjust:exact}
.bar{position:sticky;top:0;z-index:5;display:flex;gap:10px;align-items:center;justify-content:center;flex-wrap:wrap;padding:12px;background:#1f1a24;color:#fff;font-size:14px}
.bar button{background:#e63d8c;color:#fff;border:0;border-radius:8px;padding:10px 18px;font-weight:700;font-size:15px;cursor:pointer}
.bar a{color:#fff;opacity:.8}
.page{width:210mm;height:297mm;margin:16px auto;background:#fff;box-shadow:0 4px 30px rgba(0,0,0,.15);display:flex;flex-direction:column;page-break-after:always;break-after:page;overflow:hidden}
.page:last-child{page-break-after:auto;break-after:auto}
.half{height:148.5mm;padding:9mm 11mm 8mm;display:flex;flex-direction:column;gap:3.5mm;position:relative}
.half.pack{border-bottom:0}
.cut{height:0;border-top:1.5px dashed #777;position:relative}
.cut span{position:absolute;left:8mm;top:-9px;background:#fff;padding:0 6px;font-size:12px;color:#555}
.band{display:flex;justify-content:space-between;align-items:center;background:#000;color:#fff;padding:2mm 4mm;font-size:12px;letter-spacing:.06em}
.shop .band{background:#fff;color:#000;border:1.5px solid #000}
.top{display:flex;justify-content:space-between;gap:6mm;font-size:11.5px;line-height:1.4}
.from small,.to small,.cod small{display:block;font-size:9px;letter-spacing:.14em;color:#555;margin-bottom:1mm}
.from b{display:block;font-size:13px}
.meta{text-align:right}
.oid{font-size:22px;font-weight:800;letter-spacing:.02em}
.to{border:2.5px solid #000;padding:3mm 5mm;flex:1;display:flex;flex-direction:column;justify-content:center;gap:.6mm}
.pack .to{flex:1.4}
.name{font-size:22px;font-weight:800}
.addr{font-size:17px}
.city{font-size:24px;font-weight:800;letter-spacing:.01em}
.country{font-size:15px;font-weight:700}
.tel{font-size:16px;font-weight:700;margin-top:1mm}
.shop .name{font-size:17px}.shop .addr{font-size:13px}.shop .city{font-size:16px}.shop .country,.shop .tel{font-size:12px}
.bottom{display:flex;gap:5mm;align-items:stretch}
.bcw{flex:1;display:flex;flex-direction:column;align-items:center;justify-content:center}
.bc{width:100%;height:16mm;fill:#000}
.shop .bc{height:10mm}
.bct{font-family:"Courier New",monospace;font-size:12px;margin-top:1mm;font-weight:700}
.cod{width:62mm;border:2.5px solid #000;padding:2mm 4mm;display:flex;flex-direction:column;justify-content:center;text-align:center}
.cod b{font-size:21px}
.cod.paid b{font-size:18px}.cod.warn{border-style:dashed}.cod.warn b{font-size:15px}
.pack .cod:not(.paid):not(.warn){background:#000;color:#fff}.pack .cod:not(.paid):not(.warn) small{color:#ddd}
.items{width:100%;border-collapse:collapse;font-size:11px}
.items th{text-align:left;border-bottom:1.5px solid #000;padding:1mm 1.5mm;font-size:9px;letter-spacing:.08em}
.items td{border-bottom:1px solid #ccc;padding:1.2mm 1.5mm}
.items .ck{width:6mm;font-size:13px}
.sign{display:flex;justify-content:space-between;gap:4mm;font-size:10.5px;margin-top:auto}
.note{font-size:11px;color:#333;text-align:center;margin-top:auto}
.empty{max-width:520px;margin:60px auto;background:#fff;padding:30px;border-radius:12px;text-align:center;font-size:15px}
@media print{body{background:#fff}.bar{display:none}.page{margin:0;box-shadow:none}}
@media screen and (max-width:820px){.page{zoom:.46}}
</style>
</head>
<body>
<div class="bar">
  <span><?= count($orders) ?> étiquette<?= count($orders) > 1 ? 's' : '' ?> · A4, 2 exemplaires par commande</span>
  <?php if ($orders): ?><button onclick="window.print()">🖨 Imprimer</button><?php endif; ?>
  <a href="admin.php#orders/all">← Retour aux commandes</a>
</div>
<?php if (!$orders): ?>
  <div class="empty">Aucune étiquette à imprimer pour le moment.</div>
<?php else: foreach ($orders as $o): ?>
<div class="page">
  <?= label_half($o, 'colis', $shop, $carriers) ?>
  <div class="cut"><span>✂ découper ici</span></div>
  <?= label_half($o, 'magasin', $shop, $carriers) ?>
</div>
<?php endforeach; endif; ?>
<?php if ($orders && !empty($_GET['print'])): ?><script>addEventListener("load", () => setTimeout(() => window.print(), 300));</script><?php endif; ?>
</body>
</html>
