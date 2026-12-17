/* Affichage d'une commande avec suivi du colis (compte client, suivi, confirmation) */
const STEP_KEYS = ["paid", "preparing", "shipped", "delivered"];
const STEP_LABELS = ["Payée", "En préparation", "Expédiée", "Livrée"];
const STATUS_COLORS = { pending: "#b7791f", paid: "#2563eb", preparing: "#7c3aed", shipped: "#0891b2", delivered: "#16a34a", cancelled: "#6b7280", refunded: "#dc2626" };
const fdate = (s, time) => new Date(s).toLocaleDateString("fr-FR", time ? { day: "numeric", month: "long", hour: "2-digit", minute: "2-digit" } : { day: "numeric", month: "long", year: "numeric" });
const pill = o => `<span class="pill" style="color:${STATUS_COLORS[o.status] || "#555"};background:color-mix(in srgb,${STATUS_COLORS[o.status] || "#555"} 12%,transparent)">${esc(o.status_label)}</span>`;

let OC = "EUR";
const om = n => fmtCur(n, OC);
function orderHTML(o) {
  OC = o.currency || "EUR";
  const reached = o.history.map(h => h.status);
  const stepIdx = Math.max(-1, ...STEP_KEYS.map((k, i) => reached.includes(k) ? i : -1));
  const stopped = ["cancelled", "refunded"].includes(o.status);
  return `
  <div class="panel">
    <div style="display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap;align-items:center">
      <div><div class="muted" style="font-size:13px">Commande du ${fdate(o.created)}</div><div style="font-size:22px;font-weight:800">${esc(o.id)}</div></div>
      ${pill(o)}
    </div>
    ${stopped ? "" : `<div class="steps">${STEP_LABELS.map((l, i) => `<div class="${i <= stepIdx ? "on" : ""}">${l}</div>`).join("")}</div>`}
    ${o.transfer ? `<div class="alert ok show" style="background:#fff8e6;color:#7a5300">Pour finaliser, effectuez un virement de <b>${om(o.total)}</b> avec la référence <b>${esc(o.id)}</b><br>IBAN : <b>${esc(o.transfer.iban)}</b> · BIC : ${esc(o.transfer.bic)} · Titulaire : ${esc(o.transfer.holder)}</div>` : ""}
    <div class="kv" style="margin-top:${stopped ? 18 : 0}px">
      <div><small>Transporteur</small><b>${esc(o.carrier)}</b></div>
      <div><small>N° de suivi</small>${o.tracking ? (o.tracking_url ? `<a href="${esc(o.tracking_url)}" target="_blank" rel="noopener" style="color:var(--accent);font-weight:700;text-decoration:underline">${esc(o.tracking)}</a>` : `<b>${esc(o.tracking)}</b>`) : '<span class="muted">Bientôt disponible</span>'}</div>
      <div><small>Paiement</small><b>${esc(o.payment)}</b></div>
    </div>
  </div>
  ${o.cod ? `<div class="alert show ${o.cod_paid ? "ok" : ""}" style="${o.cod_paid ? "" : "background:#fff8e6;color:#7a5300"}">${o.cod_paid ? "✓ Paiement à la livraison encaissé." : `💶 <b>Paiement à la livraison</b> : ${om(o.total)} à régler au livreur (espèces ou carte).`}</div>` : ""}
  ${o.events && o.events.length ? routeHTML(o) : ""}
  <div class="panel">
    <h2>${o.events && o.events.length ? "Historique de la commande" : "Suivi détaillé"}</h2>
    <ul class="timeline">${[...o.history].reverse().map((h, i) => `<li class="done ${i === 0 ? "cur" : ""}"><b>${esc(h.label)}</b><small>${fdate(h.at, true)} — ${esc(h.note)}</small></li>`).join("")}</ul>
  </div>
  <div class="panel contact"><div><b>Une question sur votre livraison ?</b><br><span class="muted" style="font-size:13px">Notre équipe vous répond rapidement.</span></div>
    <div class="cbtn"><a class="btn" href="${esc(o.shop_wa)}" target="_blank" rel="noopener" style="background:#25d366">WhatsApp</a><a class="btn ghost" href="tel:${esc((o.shop_phone || "").replace(/\s/g, ""))}">Appeler</a></div></div>
  <div class="panel">
    <h2>Articles</h2>
    ${o.items.map(i => `<div class="mini"><div class="ph loaded"><img src="${esc(i.image)}" alt=""><em>${i.qty}</em></div><div><b>${esc(i.name)}</b><br><span class="muted">${esc(i.color)} · ${esc(i.size)}</span></div><b>${om(i.price * i.qty)}</b></div>`).join("")}
    <div style="margin-top:14px">
      <div class="sum"><span>Sous-total</span><span>${om(o.subtotal)}</span></div>
      ${o.discount ? `<div class="sum" style="color:var(--sale)"><span>Remise</span><span>−${om(o.discount)}</span></div>` : ""}
      <div class="sum"><span>Livraison</span><span>${o.shipping ? om(o.shipping) : "Offerte"}</span></div>
      ${o.fee ? `<div class="sum"><span>Frais</span><span>${om(o.fee)}</span></div>` : ""}
      ${o.tax ? `<div class="sum"><span>${o.tax_included ? "Dont TVA" : "TVA"} (${o.tax_rate} %)</span><span>${om(o.tax)}</span></div>` : ""}
      <div class="sum total"><span>Total</span><span>${om(o.total)}</span></div>
    </div>
    <div class="muted" style="font-size:13px"><b style="color:var(--ink)">Livraison :</b> ${esc(o.name)}, ${esc(o.address.street)}, ${esc(o.address.zip)} ${esc(o.address.city)}, ${esc(o.address.country)}</div>
  </div>`;
}

/* Trajet du colis ville par ville */
function routeHTML(o) {
  const ev = [...o.events].sort((a, b) => a.at.localeCompare(b.at));
  const cities = []; ev.forEach(e => { if (cities[cities.length - 1] !== e.city) cities.push(e.city); });
  const done = o.status === "delivered";
  const pin = `<svg viewBox="0 0 24 24" fill="currentColor"><path d="M12 2a7 7 0 0 0-7 7c0 5 7 13 7 13s7-8 7-13a7 7 0 0 0-7-7zm0 9.5A2.5 2.5 0 1 1 12 6.5a2.5 2.5 0 0 1 0 5z"/></svg>`;
  return `<div class="panel">
    <h2>Où est mon colis ?</h2>
    <div class="route">${cities.map((c, i) => `<div class="stop ${i === cities.length - 1 ? "now" : ""}"><span class="dot">${i === cities.length - 1 ? pin : ""}</span><small>${esc(c)}</small></div>`).join('<i class="seg"></i>')}
      ${done ? "" : `<i class="seg todo"></i><div class="stop todo"><span class="dot"></span><small>${esc(o.address.city)}</small></div>`}</div>
    <ul class="timeline" style="margin-top:18px">${[...ev].reverse().map((e, i) => `<li class="done ${i === 0 ? "cur" : ""}"><b>${esc(e.city)}</b> <span style="font-size:14px">— ${esc(e.text)}</span><small>${fdate(e.at, true)}</small></li>`).join("")}</ul>
  </div>`;
}
