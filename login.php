<?php
require __DIR__ . '/inc/bootstrap.php';
require __DIR__ . '/inc/layout.php';
start_session();
$token = (string)($_GET['attiva'] ?? '');
$setup = $token !== '' && !empty(db_read('access')['activate']);
$role = ($_GET['role'] ?? '') === 'admin' || $setup ? 'admin' : 'customer';
$next = preg_match('/^[a-z]+\.php$/', $_GET['next'] ?? '') ? $_GET['next'] : '';
if (!$setup && $role === 'customer' && current_customer()) { header('Location: ' . ($next ?: 'compte.php')); exit; }
if (!$setup && $role === 'admin' && current_admin()) { header('Location: admin.php'); exit; }
page_head('Connexion — ' . settings()['shop']['name']);
site_header();
$ic_user = '<svg fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M4 21c1.5-4 4.5-6 8-6s6.5 2 8 6"/></svg>';
$ic_shield = '<svg fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M12 3l8 3v6c0 4.5-3.4 8.3-8 9-4.6-.7-8-4.5-8-9V6l8-3z"/></svg>';
?>
<main class="auth">
  <div class="box">
    <h1 class="title" style="text-align:center;margin-bottom:6px" id="h"><?= $setup ? 'Créer l\'accès administrateur' : 'Bienvenue' ?></h1>
    <p class="muted" style="text-align:center;margin-bottom:22px" id="sub"><?= $setup ? 'Ce lien ne fonctionne qu\'une seule fois.' : 'Connectez-vous à votre espace' ?></p>
    <?php if (!$setup): ?>
    <div class="tabs" role="tablist">
      <button data-role="customer" class="<?= $role === 'customer' ? 'on' : '' ?>"><?= $ic_user ?> Espace client</button>
      <button data-role="admin" class="<?= $role === 'admin' ? 'on' : '' ?>"><?= $ic_shield ?> Administrateur</button>
    </div>
    <?php endif; ?>
    <div class="panel">
      <div class="alert err" id="err"></div>
      <?php if ($setup): ?>
      <form id="setupForm">
        <div class="f"><label>Votre nom</label><input name="name" required autocomplete="name"></div>
        <div class="f"><label>E-mail</label><input name="email" type="email" required autocomplete="email"></div>
        <div class="f"><label>Mot de passe (10 caractères minimum)</label><input name="password" type="password" minlength="10" required autocomplete="new-password"></div>
        <button class="btn full">Créer mon accès et entrer</button>
      </form>
      <?php else: ?>
      <form id="loginForm">
        <div class="f"><label>E-mail</label><input name="email" type="email" required autocomplete="email"></div>
        <div class="f"><label>Mot de passe</label><input name="password" type="password" required autocomplete="current-password"></div>
        <button class="btn full" id="loginBtn">Se connecter</button>
      </form>
      <form id="regForm" style="display:none">
        <div class="fields"><div class="f"><label>Prénom</label><input name="first" required autocomplete="given-name"></div><div class="f"><label>Nom</label><input name="last" required autocomplete="family-name"></div></div>
        <div class="f"><label>E-mail</label><input name="email" type="email" required autocomplete="email"></div>
        <div class="f"><label>Mot de passe (8 caractères minimum)</label><input name="password" type="password" minlength="8" required autocomplete="new-password"></div>
        <label class="check" style="margin:0"><input type="checkbox" name="newsletter"> <span>Recevoir les nouveautés et offres (−10 % offerts)</span></label>
        <button class="btn full">Créer mon compte</button>
      </form>
      <div class="switch-link" id="switchReg">Pas encore de compte ? <button type="button" id="toReg">Créer un compte</button></div>
      <div class="switch-link" id="switchLog" style="display:none">Déjà cliente ? <button type="button" id="toLog">Se connecter</button></div>
      <?php endif; ?>
    </div>
    <?php if (!$setup): ?>
    <div class="demo-box" id="demoCust">
      <b>Compte client de démonstration</b><br>E-mail <code>client@demo.fr</code> · mot de passe <code>Demo2026!</code><br>
      <button type="button" id="fillDemo" style="color:var(--accent);font-weight:600;text-decoration:underline;margin-top:6px">Remplir automatiquement</button>
      <p style="margin-top:8px">Vous verrez ses commandes et le suivi des colis.</p>
    </div>
    <div class="demo-box" id="demoAdmin" style="display:none">Espace réservé à l'équipe de la boutique : commandes, produits, paiements, livraison et apparence du site.</div>
    <p class="switch-link"><a href="suivi.php">Suivre une commande sans compte</a></p>
    <?php endif; ?>
  </div>
</main>
<?php
$js = <<<'JS'
let role = document.documentElement.dataset.role;
const next = new URLSearchParams(location.search).get("next");
function err(m) { const el = $("#err"); el.textContent = m; el.classList.toggle("show", !!m); }
function setRole(r) {
  role = r; err("");
  $$(".tabs button").forEach(b => b.classList.toggle("on", b.dataset.role === r));
  const cust = r === "customer";
  ["#switchReg", "#demoCust"].forEach(s => $(s) && ($(s).style.display = cust ? "" : "none"));
  $("#demoAdmin") && ($("#demoAdmin").style.display = cust ? "none" : "");
  if (!cust) { $("#regForm").style.display = "none"; $("#loginForm").style.display = ""; $("#switchLog").style.display = "none"; }
  $("#h").textContent = cust ? "Bienvenue" : "Administration";
  $("#sub").textContent = cust ? "Connectez-vous à votre espace client" : "Gérez votre boutique";
}
const form = (f) => Object.fromEntries(new FormData(f).entries());
$$(".tabs button").forEach(b => b.addEventListener("click", () => setRole(b.dataset.role)));
$("#toReg")?.addEventListener("click", () => { $("#loginForm").style.display = "none"; $("#regForm").style.display = ""; $("#switchReg").style.display = "none"; $("#switchLog").style.display = ""; err(""); });
$("#toLog")?.addEventListener("click", () => { $("#loginForm").style.display = ""; $("#regForm").style.display = "none"; $("#switchReg").style.display = ""; $("#switchLog").style.display = "none"; err(""); });
$("#fillDemo")?.addEventListener("click", () => { $("#loginForm").email.value = "client@demo.fr"; $("#loginForm").password.value = "Demo2026!"; });
async function go(action, data) {
  const r = await api(action, data);
  if (r.error) return err(r.error);
  location.href = (role === "customer" && next) ? next : r.redirect;
}
$("#loginForm")?.addEventListener("submit", e => { e.preventDefault(); go("login", { ...form(e.target), role }); });
$("#regForm")?.addEventListener("submit", e => { e.preventDefault(); const d = form(e.target); d.newsletter = !!d.newsletter; go("register", d); });
$("#setupForm")?.addEventListener("submit", e => { e.preventDefault(); role = "admin"; go("admin_setup", { ...form(e.target), token: new URLSearchParams(location.search).get("attiva") }); });
if ($(".tabs")) setRole(role);
JS;
site_footer([], [], 'document.documentElement.dataset.role=' . json_encode($role) . ';' . $js);
