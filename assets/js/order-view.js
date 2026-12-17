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
  <div class="panel">
    <h2>Suivi détaillé</h2>
    <ul class="timeline">${[...o.history].reverse().map((h, i) => `<li class="done ${i === 0 ? "cur" : ""}"><b>${esc(h.label)}</b><small>${fdate(h.at, true)} — ${esc(h.note)}</small></li>`).join("")}</ul>
  </div>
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
