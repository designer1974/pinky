<?php
require __DIR__ . '/inc/bootstrap.php';
require __DIR__ . '/inc/layout.php';
start_session();
$id = (string)($_GET['o'] ?? ''); $k = (string)($_GET['k'] ?? '');
$order = null;
foreach (db_read('orders') as $o) if ($o['id'] === $id && isset($o['key']) && hash_equals($o['key'], $k)) $order = $o;
$fail = isset($_GET['echec']);
page_head('Merci — ' . settings()['shop']['name']);
site_header();
?>
<main class="wrap page" style="max-width:860px">
<?php if (!$order): ?>
  <div class="panel thanks"><h1 class="title">Commande introuvable</h1><p class="muted">Ce lien n'est plus valide. Retrouvez vos commandes dans votre compte ou avec le suivi.</p><p style="margin-top:20px"><a class="btn" href="suivi.php" style="display:inline-flex">Suivre une commande</a></p></div>
<?php else: ?>
  <div class="thanks" style="margin-bottom:24px">
    <div class="ic" <?= $fail ? 'style="background:#fdecee;color:#c2185b"' : '' ?>><?php if ($fail): ?><svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path d="M6 6l12 12M18 6 6 18"/></svg><?php else: ?><svg fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg><?php endif; ?></div>
    <h1 class="title"><?= $fail ? 'Paiement refusé' : 'Merci ' . e(explode(' ', $order['name'])[0]) . ' !' ?></h1>
    <p class="muted"><?= $fail ? 'Votre commande est enregistrée mais le paiement n\'a pas abouti. Vous pouvez réessayer.' : 'Votre commande <b>' . e($order['id']) . '</b> est bien enregistrée. Un e-mail de confirmation est envoyé à ' . e($order['email']) . '.' ?></p>
    <?php if ($fail && ($_SESSION['last_order'] ?? '') === $order['id'] && $order['status'] === 'pending'): ?>
      <p style="margin-top:18px"><button class="btn" id="retry" style="display:inline-flex">Réessayer le paiement (démo)</button></p>
    <?php endif; ?>
    <p style="margin-top:14px;font-size:14px"><?= current_customer() ? '<a href="compte.php" style="color:var(--accent);font-weight:600;text-decoration:underline">Suivre mes commandes dans mon compte</a>' : 'Suivez votre colis à tout moment avec votre n° de commande sur la page <a href="suivi.php" style="color:var(--accent);font-weight:600;text-decoration:underline">Suivre ma commande</a>.' ?></p>
  </div>
  <div id="order"></div>
<?php endif; ?>
</main>
<?php site_footer(['order' => $order ? order_public($order) : null], ['assets/js/order-view.js'], <<<'JS'
if (S.order) $("#order").innerHTML = orderHTML(S.order);
cart = []; save(); updateCart();
$("#retry")?.addEventListener("click", async () => { const r = await api("demo_pay", { order: S.order.id, ok: true }); if (r.redirect) location.href = r.redirect; else toast(r.error || "Erreur"); });
JS);
