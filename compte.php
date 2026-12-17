<?php
require __DIR__ . '/inc/bootstrap.php';
require __DIR__ . '/inc/layout.php';
start_session();
if (!current_customer()) { header('Location: login.php?next=compte.php'); exit; }
page_head('Mon compte — ' . settings()['shop']['name']);
site_header();
$ico = fn($d) => '<svg fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">' . $d . '</svg>';
?>
<main class="wrap page">
  <div class="acc">
    <nav id="accNav">
      <div class="hello"><span class="muted" style="font-size:13px">Bonjour,</span><b id="hello"></b></div>
      <button data-tab="orders" class="on"><?= $ico('<path d="M5 8h14l-1 12H6L5 8z"/><path d="M9 8V6a3 3 0 0 1 6 0v2"/>') ?>Mes commandes</button>
      <button data-tab="track"><?= $ico('<path d="M3 7h11v9H3zM14 10h4l3 3v3h-7"/><circle cx="7" cy="17" r="2"/><circle cx="17" cy="17" r="2"/>') ?>Suivi de colis</button>
      <button data-tab="profile"><?= $ico('<circle cx="12" cy="8" r="4"/><path d="M4 21c1.5-4 4.5-6 8-6s6.5 2 8 6"/>') ?>Mes informations</button>
      <button data-tab="address"><?= $ico('<path d="M12 21s-7-6.2-7-11a7 7 0 0 1 14 0c0 4.8-7 11-7 11z"/><circle cx="12" cy="10" r="2.5"/>') ?>Adresse de livraison</button>
      <button data-tab="security"><?= $ico('<rect x="4" y="10" width="16" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/>') ?>Mot de passe</button>
      <button id="logout"><?= $ico('<path d="M15 4h4v16h-4M10 8l-4 4 4 4M6 12h10"/>') ?>Se déconnecter</button>
    </nav>
    <section id="view"></section>
  </div>
</main>
<?php
$js = <<<'JS'
let ME = null, ORDERS = [], tab = "orders", openId = null;
const fmtCount = n => `${n} commande${n > 1 ? "s" : ""}`;
async function load() {
  const r = await api("me");
  if (r.error) { location.href = "login.php?next=compte.php"; return; }
  ME = r.customer; ORDERS = r.orders; $("#hello").textContent = ME.first + " " + ME.last; draw();
}
function draw() {
  $$("#accNav [data-tab]").forEach(b => b.classList.toggle("on", b.dataset.tab === tab));
  const v = $("#view");
  if (tab === "orders" && openId) {
    const o = ORDERS.find(x => x.id === openId);
    v.innerHTML = `<button class="back" data-back><svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M15 5l-7 7 7 7"/></svg>Toutes mes commandes</button>` + orderHTML(o);
    return;
  }
  if (tab === "orders") {
    v.innerHTML = `<h1 class="title">Mes commandes</h1><p class="muted" style="margin-bottom:20px">${fmtCount(ORDERS.length)}</p>` +
      (ORDERS.length ? ORDERS.map(o => `<div class="order-row" data-open="${esc(o.id)}">
        <div class="thumbs2">${o.items.slice(0, 3).map(i => `<div class="ph loaded"><img src="${esc(i.image)}" alt=""></div>`).join("")}</div>
        <div><b>${esc(o.id)}</b><div class="muted" style="font-size:13px">${fdate(o.created)} · ${o.items.reduce((s, i) => s + i.qty, 0)} article(s)</div></div>
        ${pill(o)}<b>${eur(o.total)}</b></div>`).join("")
      : `<div class="panel" style="text-align:center;padding:50px"><p style="margin-bottom:16px">Vous n'avez pas encore passé de commande.</p><a class="btn" href="./" style="display:inline-flex">Découvrir la boutique</a></div>`);
    return;
  }
  if (tab === "track") {
    const active = ORDERS.filter(o => ["paid", "preparing", "shipped", "pending"].includes(o.status));
    v.innerHTML = `<h1 class="title">Suivi de colis</h1><p class="muted" style="margin-bottom:20px">${active.length ? "Vos commandes en cours" : "Aucune commande en cours de livraison."}</p>` + active.map(orderHTML).join('<div style="height:26px"></div>');
    return;
  }
  if (tab === "profile") {
    v.innerHTML = `<h1 class="title">Mes informations</h1><form class="panel" id="pf" style="margin-top:18px"><div class="alert" id="msg"></div>
      <div class="fields"><div class="f"><label>Prénom</label><input name="first" value="${esc(ME.first)}"></div><div class="f"><label>Nom</label><input name="last" value="${esc(ME.last)}"></div>
      <div class="f"><label>E-mail</label><input value="${esc(ME.email)}" disabled></div><div class="f"><label>Téléphone</label><input name="phone" value="${esc(ME.phone || "")}"></div></div>
      <label class="check"><input type="checkbox" name="newsletter" ${ME.newsletter ? "checked" : ""}> <span>Recevoir la newsletter</span></label>
      <button class="btn" style="margin-top:18px">Enregistrer</button></form>`;
  }
  if (tab === "address") {
    const a = ME.address || {};
    v.innerHTML = `<h1 class="title">Adresse de livraison</h1><form class="panel" id="pf" style="margin-top:18px"><div class="alert" id="msg"></div>
      <div class="fields"><div class="f w2"><label>Adresse</label><input name="street" value="${esc(a.street)}"></div>
      <div class="f"><label>Code postal</label><input name="zip" value="${esc(a.zip)}"></div><div class="f"><label>Ville</label><input name="city" value="${esc(a.city)}"></div>
      <div class="f w2"><label>Pays</label><input name="country" value="${esc(a.country || "France")}"></div></div>
      <button class="btn" style="margin-top:18px">Enregistrer</button></form>`;
  }
  if (tab === "security") {
    v.innerHTML = `<h1 class="title">Mot de passe</h1><form class="panel" id="pf" style="margin-top:18px;max-width:520px"><div class="alert" id="msg"></div>
      <div class="f"><label>Mot de passe actuel</label><input type="password" name="old_password" autocomplete="current-password"></div>
      <div class="f" style="margin-top:12px"><label>Nouveau mot de passe (8 caractères min.)</label><input type="password" name="new_password" autocomplete="new-password"></div>
      <button class="btn" style="margin-top:18px">Changer le mot de passe</button></form>`;
  }
  $("#pf").addEventListener("submit", async e => {
    e.preventDefault();
    const d = Object.fromEntries(new FormData(e.target).entries());
    let body = d;
    if (tab === "address") body = { address: d };
    if (tab === "profile") body.newsletter = !!d.newsletter;
    const r = await api("me_save", body);
    const m = $("#msg"); m.className = "alert show " + (r.error ? "err" : "ok"); m.textContent = r.error || "Modifications enregistrées.";
    if (!r.error) { const x = await api("me"); ME = x.customer; $("#hello").textContent = ME.first + " " + ME.last; if (tab === "security") e.target.reset(); }
  });
}
document.addEventListener("click", async e => {
  const t = e.target.closest("[data-tab],[data-open],[data-back],#logout");
  if (!t) return;
  if (t.id === "logout") { await api("logout", {}); location.href = "./"; return; }
  if (t.dataset.tab) { tab = t.dataset.tab; openId = null; draw(); scrollTo({ top: 0, behavior: "smooth" }); }
  if (t.dataset.open) { tab = "orders"; openId = t.dataset.open; draw(); scrollTo({ top: 0, behavior: "smooth" }); }
  if (t.dataset.back !== undefined) { openId = null; draw(); }
});
load();
JS;
site_footer([], ['assets/js/order-view.js'], $js);
