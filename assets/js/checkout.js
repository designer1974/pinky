/* Pinky store — page de commande */
const PAY_INFO = {
  card: { icon: "💳", sub: m => (m.brands || []).join(" · ") + " — cartes du monde entier, 3D Secure" },
  paypal: { icon: "🅿️", sub: () => "Compte PayPal ou carte via PayPal" },
  wallets: { icon: "📱", sub: () => "Paiement express depuis votre téléphone" },
  cmi: { icon: "🇲🇦", sub: () => "Visa, Mastercard, CMI — cartes marocaines et internationales, 3D Secure" },
  transfer: { icon: "🏦", sub: () => "Expédition dès réception du virement" },
  cod: { icon: "💶", sub: m => `Espèces ou carte au livreur · supplément ${eur(m.fee || 0)}` },
};
let carrier = (S.settings.carriers[0] || {}).id || "", payment = (S.settings.payments[0] || {}).id || "", coupon = "", quote = null;

function fill() {
  const c = S.customer; if (!c) return;
  $("#first").value = c.first; $("#last").value = c.last; $("#email").value = c.email; $("#phone").value = c.phone || "";
  $("#street").value = c.address.street || ""; $("#zip").value = c.address.zip || ""; $("#city").value = c.address.city || "";
  if (c.address.country) $("#country").value = c.address.country;
}

function drawOptions() {
  $("#carriers").innerHTML = S.settings.carriers.map(c => `
    <label class="opt ${c.id === carrier ? "on" : ""}"><input type="radio" name="carrier" value="${esc(c.id)}" ${c.id === carrier ? "checked" : ""}>
      <span class="t"><b>${esc(c.name)}</b><small>${esc(c.delay)}</small></span>
      <span class="p" data-cp="${esc(c.id)}">${c.price ? eur(c.price) : "Offert"}</span></label>`).join("");
  const country = $("#country") ? $("#country").value : "France";
  const sub = cart.reduce((s, l) => s + byId(l.id).price * l.qty, 0);
  const avail = S.settings.payments.filter(m => m.id !== "cod" || ((!m.countries || !m.countries.length || m.countries.includes(country)) && (!m.max || sub <= m.max)));
  if (!avail.some(m => m.id === payment)) payment = (avail[0] || {}).id || "";
  $("#payments").innerHTML = avail.map(m => `
    <label class="opt ${m.id === payment ? "on" : ""}"><input type="radio" name="payment" value="${esc(m.id)}" ${m.id === payment ? "checked" : ""}>
      <span style="font-size:22px">${PAY_INFO[m.id]?.icon || "•"}</span>
      <span class="t"><b>${esc(m.name)}${m.demo ? '<span class="demo-tag">démo</span>' : ""}</b><small>${esc(PAY_INFO[m.id]?.sub(m) || "")}</small></span>
      ${m.id === "card" ? `<span class="brands">${(m.brands || []).map(b => `<span>${esc(b.toUpperCase())}</span>`).join("")}</span>` : ""}</label>`).join("");
}

async function refresh() {
  if (!cart.length) {
    $(".co").innerHTML = `<div class="panel" style="grid-column:1/-1;text-align:center;padding:60px 20px"><p style="font-size:18px;font-weight:700;margin-bottom:8px">Votre panier est vide</p><p class="muted" style="margin-bottom:20px">Ajoutez des articles pour passer commande.</p><a class="btn" href="./" style="align-self:center">Voir la boutique</a></div>`;
    return;
  }
  quote = await api("quote", { items: cart, carrier, coupon, payment, country: $("#country").value, currency: CUR.code });
  if (quote.error) return showErr(quote.error);
  const qm = n => fmtCur(n, quote.currency);
  $("#lines").innerHTML = quote.items.map(i => `<div class="mini"><div class="ph loaded"><img src="${esc(i.image)}" alt=""><em>${i.qty}</em></div>
    <div><b>${esc(i.name)}</b><br><span class="muted">${esc(i.color)} · ${esc(i.size)}</span></div><b>${qm(i.price * i.qty)}</b></div>`).join("");
  if (quote.carrier === "none") $("#carriers").innerHTML = `<div class="opt on"><span style="font-size:22px">📩</span><span class="t"><b>Aucune livraison</b><small>Article virtuel : rien n'est expédié</small></span><span class="p">Gratuit</span></div>`;
  const free = carrier === "colissimo" && quote.shipping === 0;
  $$("[data-cp]").forEach(el => { if (el.dataset.cp === "colissimo") el.textContent = free ? "Offert" : eur(S.settings.carriers.find(c => c.id === "colissimo").price); });
  $("#totals").innerHTML = `
    <div class="sum"><span>Sous-total</span><span>${qm(quote.subtotal)}</span></div>
    ${quote.discount ? `<div class="sum" style="color:var(--sale)"><span>Code ${esc(quote.coupon)}</span><span>−${qm(quote.discount)}</span></div>` : ""}
    <div class="sum"><span>Livraison (${esc(quote.carrier_name)})</span><span>${quote.shipping ? qm(quote.shipping) : "Offerte"}</span></div>
    ${quote.fee ? `<div class="sum"><span>Frais paiement à la livraison</span><span>${qm(quote.fee)}</span></div>` : ""}
    <div class="sum"><span>${quote.tax_included ? "Dont TVA" : "TVA"} (${quote.tax_rate} % · ${esc($("#country").value)})</span><span>${qm(quote.tax)}</span></div>
    <div class="sum total"><span>Total<small>${quote.currency !== "EUR" ? "Payé en " + quote.currency : (quote.tax_included ? "TVA incluse" : "TTC")}</small></span><span>${qm(quote.total)}</span></div>`;
  const m = S.settings.payments.find(x => x.id === payment);
  $("#placeOrder").textContent = payment === "paypal" ? `Payer ${qm(quote.total)} avec PayPal` : payment === "transfer" ? "Valider la commande" : payment === "cod" ? "Valider — payer à la livraison" : `Payer ${qm(quote.total)}`;
  const coupErr = (quote.errors || []).find(x => x.includes("promo"));
  if (coupErr) { showErr(coupErr); coupon = ""; } else hideErr();
}
function showErr(m) { const el = $("#err"); el.textContent = m; el.classList.add("show"); el.scrollIntoView({ behavior: "smooth", block: "center" }); }
function hideErr() { $("#err").classList.remove("show"); }

document.addEventListener("change", e => {
  if (e.target.name === "carrier") { carrier = e.target.value; drawOptions(); refresh(); }
  if (e.target.name === "payment") { payment = e.target.value; drawOptions(); refresh(); }
  if (e.target.id === "country") {
    const t = (S.settings.tax.rates || []).find(x => x.country === e.target.value);
    if (t && t.currency && t.currency !== CUR.code && CURS.some(c => c.code === t.currency)) { setCurrency(t.currency); if ($("#curSel")) $("#curSel").value = CUR.code; drawOptions(); toast("Prix affichés en " + CUR.code); }
    drawOptions(); refresh();
  }
  if (e.target.id === "mkAcc") $("#pwBox").style.display = e.target.checked ? "" : "none";
});
$("#applyCoupon").addEventListener("click", () => { coupon = $("#coupon").value.trim(); refresh(); });

$("#placeOrder").addEventListener("click", async () => {
  const req = ["first", "last", "email", "phone", "street", "zip", "city"];
  const miss = req.filter(id => !$("#" + id).value.trim());
  if (miss.length) { $("#" + miss[0]).focus(); return showErr("Merci de compléter vos coordonnées de livraison."); }
  const btn = $("#placeOrder"); btn.disabled = true; const label = btn.textContent; btn.textContent = "Traitement…";
  const r = await api("checkout", {
    items: cart, carrier, payment, coupon, currency: CUR.code,
    first: $("#first").value, last: $("#last").value, email: $("#email").value, phone: $("#phone").value,
    address: { street: $("#street").value, zip: $("#zip").value, city: $("#city").value, country: $("#country").value },
    create_account: $("#mkAcc") && $("#mkAcc").checked, password: $("#pw") ? $("#pw").value : "",
  });
  btn.disabled = false; btn.textContent = label;
  if (r.error) return showErr(r.error);
  if (r.redirect) { cart = []; save(); location.href = r.redirect; return; }
  if (r.post) { // passerelle CMI : envoi du formulaire signé
    cart = []; save();
    const f = document.createElement("form"); f.method = "POST"; f.action = r.post.url;
    Object.entries(r.post.fields).forEach(([k, v]) => { const i = document.createElement("input"); i.type = "hidden"; i.name = k; i.value = v; f.appendChild(i); });
    document.body.appendChild(f); f.submit(); return;
  }
  if (r.demo) {
    const names = { card: "Carte bancaire (Stripe)", paypal: "PayPal", wallets: "Apple Pay / Google Pay", cmi: "Carte bancaire marocaine (CMI)" };
    $("#pbTitle").textContent = names[r.method] || "Paiement";
    $("#pbOrder").textContent = r.order; $("#pbAmt").textContent = fmtCur(r.total, r.currency);
    $("#pbText").innerHTML = r.method === "paypal"
      ? "Ici, la cliente serait redirigée vers <b>PayPal</b> pour se connecter et payer. Aucun compte n'est encore relié : le paiement est simulé."
      : r.method === "cmi" ? "Ici s'ouvrirait la page sécurisée du <b>CMI</b> (Centre Monétique Interbancaire) : la cliente saisit sa carte, le code 3D Secure de sa banque, puis l'argent arrive sur le compte du commerçant. Les identifiants CMI ne sont pas encore configurés : paiement simulé."
      : "Ici s'ouvrirait la page sécurisée <b>Stripe</b> (cartes Visa, Mastercard, Amex du monde entier, 3D Secure" + (r.method === "wallets" ? ", Apple Pay et Google Pay" : "") + "). Aucune clé n'est encore configurée : le paiement est simulé, rien n'est débité.";
    $("#pbOk").className = "b ok" + (r.method === "paypal" ? " pp" : "");
    $("#paybox").classList.add("show");
    const done = async ok => {
      $("#pbOk").disabled = $("#pbKo").disabled = true;
      const x = await api("demo_pay", { order: r.order, ok });
      cart = []; save();
      location.href = x.redirect || r.done;
    };
    $("#pbOk").onclick = () => done(true);
    $("#pbKo").onclick = () => done(false);
  }
});

fill(); drawOptions(); refresh();
