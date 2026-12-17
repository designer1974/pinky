<?php
require __DIR__ . '/inc/bootstrap.php';
require __DIR__ . '/inc/layout.php';
start_session();
page_head('Suivre ma commande — ' . settings()['shop']['name']);
site_header();
?>
<main class="wrap page" style="max-width:860px">
  <h1 class="title">Suivre ma commande</h1>
  <p class="muted" style="margin-bottom:22px">Entrez votre numéro de commande (ex. PK-10231) et l'e-mail utilisé lors de l'achat.</p>
  <form class="panel" id="trackForm">
    <div class="alert err" id="err"></div>
    <div class="fields">
      <div class="f"><label for="oid">N° de commande</label><input id="oid" required placeholder="PK-10231" style="text-transform:uppercase"></div>
      <div class="f"><label for="omail">E-mail</label><input id="omail" type="email" required placeholder="vous@exemple.fr"></div>
    </div>
    <button class="btn" style="margin-top:16px">Voir le suivi</button>
    <p class="muted" style="font-size:13px;margin-top:12px">Vous avez un compte ? <a href="<?= current_customer() ? 'compte.php' : 'login.php' ?>" style="color:var(--accent);font-weight:600;text-decoration:underline">Toutes vos commandes sont dans votre espace client.</a></p>
  </form>
  <div id="result" style="margin-top:16px"></div>
</main>
<?php site_footer([], ['assets/js/order-view.js'], <<<'JS'
const qs = new URLSearchParams(location.search);
if (qs.get("o")) { $("#oid").value = qs.get("o"); $("#omail").value = qs.get("e") || ""; }
$("#trackForm").addEventListener("submit", async e => {
  e.preventDefault();
  const r = await api("track", { order: $("#oid").value.trim(), email: $("#omail").value.trim() });
  if (r.error) { $("#err").textContent = r.error; $("#err").classList.add("show"); $("#result").innerHTML = ""; return; }
  $("#err").classList.remove("show");
  $("#result").innerHTML = orderHTML(r.order);
  $("#result").scrollIntoView({ behavior: "smooth" });
});
if (qs.get("o") && qs.get("e")) $("#trackForm").requestSubmit();
JS);
