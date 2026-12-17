<?php
require __DIR__ . '/inc/bootstrap.php';
require __DIR__ . '/inc/layout.php';
start_session();
page_head('Commande — ' . settings()['shop']['name']);
site_header();
$c = current_customer();
?>
<main class="wrap page">
  <a class="back" href="./"><svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M15 5l-7 7 7 7"/></svg>Continuer mes achats</a>
  <h1 class="title">Finaliser ma commande</h1>
  <p class="muted" style="margin-bottom:24px">Paiement 100 % sécurisé · Livraison en France, en Europe et à l'international</p>
  <div class="co">
    <div>
      <div class="alert err" id="err"></div>
      <section class="panel">
        <h2><span class="n">1</span> Vos coordonnées</h2>
        <?php if (!$c): ?><p class="muted" style="font-size:14px;margin:-6px 0 14px">Déjà cliente ? <a href="login.php?next=checkout.php" style="color:var(--accent);font-weight:600;text-decoration:underline">Connectez-vous</a> pour retrouver vos adresses.</p><?php endif; ?>
        <div class="fields">
          <div class="f"><label for="first">Prénom</label><input id="first" autocomplete="given-name" required></div>
          <div class="f"><label for="last">Nom</label><input id="last" autocomplete="family-name" required></div>
          <div class="f"><label for="email">E-mail</label><input id="email" type="email" autocomplete="email" required></div>
          <div class="f"><label for="phone">Téléphone (pour le livreur)</label><input id="phone" type="tel" autocomplete="tel" required placeholder="+33 6 … / +212 6 …"></div>
          <div class="f w2"><label for="street">Adresse</label><input id="street" autocomplete="street-address" required></div>
          <div class="f"><label for="zip">Code postal</label><input id="zip" autocomplete="postal-code" required></div>
          <div class="f"><label for="city">Ville</label><input id="city" autocomplete="address-level2" required></div>
          <div class="f w2"><label for="country">Pays</label>
            <select id="country" autocomplete="country-name">
              <?php foreach (['France', 'Belgique', 'Suisse', 'Luxembourg', 'Monaco', 'Canada', 'Italie', 'Espagne', 'Allemagne', 'Pays-Bas', 'Portugal', 'Royaume-Uni', 'États-Unis', 'Maroc', 'Tunisie', 'Algérie', 'Sénégal', "Côte d'Ivoire", 'Autre pays'] as $p): ?><option><?= e($p) ?></option><?php endforeach; ?>
            </select></div>
        </div>
        <?php if (!$c): ?>
        <label class="check"><input type="checkbox" id="mkAcc"> <span>Créer mon compte pour suivre mes colis <span class="muted">(facultatif)</span></span></label>
        <div class="f" id="pwBox" style="display:none;margin-top:10px"><label for="pw">Choisissez un mot de passe (8 caractères min.)</label><input id="pw" type="password" autocomplete="new-password"></div>
        <?php endif; ?>
      </section>
      <section class="panel">
        <h2><span class="n">2</span> Livraison</h2>
        <div class="opts" id="carriers"></div>
      </section>
      <section class="panel">
        <h2><span class="n">3</span> Paiement</h2>
        <div class="opts" id="payments"></div>
        <p class="note"><?= '' ?><svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><rect x="4" y="10" width="16" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/></svg>Vos données bancaires ne transitent jamais par notre site (Stripe / PayPal, 3D Secure).</p>
      </section>
    </div>
    <aside class="panel" id="summary">
      <h2>Récapitulatif</h2>
      <div id="lines"></div>
      <div class="coupon"><input id="coupon" placeholder="Code promo" aria-label="Code promo"><button type="button" id="applyCoupon">Appliquer</button></div>
      <div id="totals"></div>
      <button class="btn full" id="placeOrder" style="margin-top:6px">Payer</button>
      <p class="note">En validant, vous acceptez nos CGV.</p>
    </aside>
  </div>
</main>

<div class="paybox" id="paybox"><div class="in">
  <div class="hd"><b id="pbTitle">Paiement sécurisé</b><span style="font-size:11px;font-weight:700;background:#fff3cd;color:#8a6100;padding:3px 8px;border-radius:4px">MODE DÉMO</span></div>
  <div class="bd">
    <div style="font-size:13px;color:#666">Commande <b id="pbOrder"></b></div>
    <div class="amt" id="pbAmt"></div>
    <div class="fake" id="pbText"></div>
    <button class="b ok" id="pbOk">Simuler un paiement accepté</button>
    <button class="b ko" id="pbKo">Simuler un refus</button>
  </div>
</div></div>
<?php site_footer(['customer_full' => $c ? true : false], ['assets/js/checkout.js']);
