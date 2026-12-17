/* Pinky store — administration (une page par rubrique, onglets en haut) */
const $ = s => document.querySelector(s);
const $$ = s => [...document.querySelectorAll(s)];
const esc = s => String(s ?? "").replace(/[&<>"']/g, c => ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" }[c]));
const fmtCur = (n, c) => { try { return new Intl.NumberFormat("fr-FR", { style: "currency", currency: c || "EUR" }).format(+n || 0); } catch (e) { return (+n || 0).toFixed(2) + " " + c; } };
const eur = n => fmtCur(n, "EUR");
const om = (o, n) => fmtCur(n, o.currency || "EUR");          // montant dans la devise de la commande
const toEur = (o, n) => (+n || 0) / (+o.rate || 1);            // conversion pour les statistiques
const fdate = (s, t) => new Date(s).toLocaleDateString("fr-FR", t ? { day: "2-digit", month: "short", hour: "2-digit", minute: "2-digit" } : { day: "2-digit", month: "short", year: "numeric" });
const ico = d => `<svg fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24">${d}</svg>`;
const I = {
  plus: ico('<path d="M12 5v14M5 12h14"/>'), x: ico('<path d="M6 6l12 12M18 6 6 18"/>'), search: ico('<circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/>'),
  eye: ico('<path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/>'), dl: ico('<path d="M12 3v12M7 10l5 5 5-5M5 21h14"/>'),
  euro: ico('<path d="M17 6.5A7 7 0 1 0 17 17.5M4 10h9M4 14h9"/>'), bag: ico('<path d="M5 8h14l-1 12H6L5 8z"/><path d="M9 8V6a3 3 0 0 1 6 0v2"/>'),
  user: ico('<circle cx="12" cy="8" r="4"/><path d="M4 21c1.5-4 4.5-6 8-6s6.5 2 8 6"/>'), cart: ico('<path d="M3 3h2l2.4 12.4a1 1 0 0 0 1 .8h9.7a1 1 0 0 0 1-.8L21 7H6"/><circle cx="9" cy="20" r="1.5"/><circle cx="18" cy="20" r="1.5"/>'),
  save: ico('<path d="M5 3h11l3 3v15H5z"/><path d="M8 3v6h8V3M8 21v-7h8v7"/>'), edit: ico('<path d="M4 20h4L19 9l-4-4L4 16v4z"/>'), trash: ico('<path d="M4 7h16M10 11v6M14 11v6M6 7l1 13h10l1-13M9 7V4h6v3"/>'),
};
let D = null, page = "dashboard", tab = "", q = "";

async function api(action, data) {
  const opt = data === undefined ? {} : { method: "POST", headers: { "Content-Type": "application/json", "X-CSRF": ADMIN.csrf }, body: JSON.stringify(data) };
  const r = await fetch("api.php?a=" + action, { credentials: "same-origin", ...opt });
  let j; try { j = await r.json(); } catch (e) { j = { error: "Erreur serveur (" + r.status + ")" }; }
  if (r.status === 401) location.href = "login.php?role=admin";
  return j;
}
let tt;
function toast(m, bad) { const t = $("#toast"); t.textContent = m; t.className = "toast show" + (bad ? " err" : ""); clearTimeout(tt); tt = setTimeout(() => t.className = "toast", 2600); }
const sw = (on, attrs = "") => `<label class="sw"><input type="checkbox" ${on ? "checked" : ""} ${attrs}><i></i></label>`;
const pill = s => { const [l, c] = D.statuses[s] || [s, "#666"]; return `<span class="pill" style="color:${c};background:${c}1a">${esc(l)}</span>`; };
const needsLabel = o => !o.label_printed && ["pending", "paid", "preparing"].includes(o.status) && (o.status !== "pending" || ["cod", "transfer"].includes(o.payment));
const labelUrl = (ids, print = true) => `etiquette.php?o=${encodeURIComponent(ids)}${print ? "&print=1" : ""}`;
const payName = id => (D.settings.payments[id] || {}).name || id;
const carrierName = id => (D.settings.shipping.carriers.find(c => c.id === id) || {}).name || id;
const catName = id => (D.categories.find(c => c.id === id) || {}).name || id;
const searchBox = ph => `<label class="search">${I.search}<input id="q" placeholder="${ph}" value="${esc(q)}"></label>`;
const isRevenue = o => !["pending", "cancelled", "refunded"].includes(o.status);

/* ======================= PAGES ======================= */
const PAGES = {
  dashboard: {
    title: "Tableau de bord", tabs: [["overview", "Aperçu"], ["sales", "Ventes"]],
    actions: () => `<a class="btn sec" href="./" target="_blank">${I.eye} Voir la boutique</a>`,
    render(t) {
      const paid = D.orders.filter(isRevenue);
      const rev = paid.reduce((s, o) => s + toEur(o, o.total), 0);
      const todo = D.orders.filter(o => ["paid", "preparing"].includes(o.status)).length;
      const avg = paid.length ? rev / paid.length : 0;
      const days = [...Array(14)].map((_, i) => { const d = new Date(); d.setHours(0, 0, 0, 0); d.setDate(d.getDate() - 13 + i); return d; });
      const per = days.map(d => paid.filter(o => { const x = new Date(o.created); return x >= d && x < new Date(+d + 864e5); }).reduce((s, o) => s + toEur(o, o.total), 0));
      const max = Math.max(...per, 1);
      if (t === "sales") {
        const byProd = {}; paid.forEach(o => o.items.forEach(i => { byProd[i.name] = (byProd[i.name] || 0) + toEur(o, i.price * i.qty); }));
        const top = Object.entries(byProd).sort((a, b) => b[1] - a[1]).slice(0, 8); const tmax = top[0]?.[1] || 1;
        const byPay = {}; paid.forEach(o => { byPay[o.payment] = (byPay[o.payment] || 0) + toEur(o, o.total); });
        const byCat = {}; paid.forEach(o => o.items.forEach(i => { const p = D.products.find(x => x.id === i.id); const c = p ? catName(p.cat) : "—"; byCat[c] = (byCat[c] || 0) + toEur(o, i.price * i.qty); }));
        const bars = (obj, lab = k => k) => { const e = Object.entries(obj).sort((a, b) => b[1] - a[1]); const m = e[0]?.[1] || 1; return `<div class="bars">${e.map(([k, v]) => `<div><b style="font-weight:600;white-space:nowrap;overflow:hidden;text-overflow:ellipsis">${esc(lab(k))}</b><span><i style="width:${v / m * 100}%"></i></span><span style="background:none;height:auto;text-align:right">${eur(v)}</span></div>`).join("")}</div>`; };
        return `<div class="grid g2">
          <div class="card"><h3>Meilleures ventes</h3><p class="sub">Chiffre d'affaires par article</p>${bars(Object.fromEntries(top))}</div>
          <div class="grid"><div class="card"><h3>Par moyen de paiement</h3><p class="sub">Commandes payées</p>${bars(byPay, payName)}</div>
          <div class="card"><h3>Par catégorie</h3><p class="sub">Chiffre d'affaires</p>${bars(byCat)}</div></div></div>`;
      }
      return `<div class="grid g4" style="margin-bottom:16px">
        ${[[I.euro, "Chiffre d'affaires", eur(rev), paid.length + " commandes payées"], [I.bag, "À traiter", todo, "payées ou en préparation"], [I.cart, "Panier moyen", eur(avg), "TVA incluse"], [I.user, "Clients", D.customers.length, D.newsletter.length + " inscrits newsletter"]]
          .map(([ic, l, v, s]) => `<div class="card kpi"><span class="ic">${ic}</span><small>${l}</small><b>${v}</b><span style="color:var(--ink-3);font-weight:500">${s}</span></div>`).join("")}
      </div>
      <div class="grid g2">
        <div class="card"><h3>Ventes des 14 derniers jours</h3><p class="sub">${eur(per.reduce((a, b) => a + b, 0))} encaissés</p>
          <div class="chart">${per.map((v, i) => `<div class="c" title="${eur(v)}"><i style="height:${v / max * 100}%"></i><small>${days[i].getDate()}/${days[i].getMonth() + 1}</small></div>`).join("")}</div></div>
        <div class="card"><div style="display:flex;justify-content:space-between;align-items:center"><div><h3>Dernières commandes</h3><p class="sub">Cliquez pour ouvrir</p></div><button class="btn sec sm" data-go="orders">Tout voir</button></div>
          <table><tbody>${D.orders.slice(0, 6).map(o => `<tr class="click" data-order="${o.id}"><td><b>${o.id}</b><br><small class="muted">${esc(o.name)}</small></td><td>${pill(o.status)}</td><td class="r"><b>${om(o, o.total)}</b></td></tr>`).join("")}</tbody></table></div>
      </div>
      ${lowStock().length ? `<div class="note" style="margin-top:16px">⚠️ Stock faible : ${lowStock().map(p => `<b>${esc(p.name)}</b> (${p.stock})`).join(", ")} — <button data-go="catalog/stock" style="text-decoration:underline;font-weight:700">gérer le stock</button></div>` : ""}`;
    },
  },

  orders: {
    title: "Commandes",
    tabs: [["all", "Toutes", () => D.orders.length], ["todo", "À traiter", () => D.orders.filter(o => ["pending", "paid", "preparing"].includes(o.status)).length], ["shipped", "Expédiées", () => D.orders.filter(o => o.status === "shipped").length], ["done", "Livrées", () => D.orders.filter(o => o.status === "delivered").length], ["closed", "Annulées / remboursées", () => D.orders.filter(o => ["cancelled", "refunded"].includes(o.status)).length]],
    actions: () => { const n = D.orders.filter(needsLabel).length; return `${n ? `<a class="btn" href="${labelUrl("todo")}" target="_blank" data-labels="todo">🖨 Étiquettes à imprimer (${n})</a>` : ""}<button class="btn sec" id="exportOrders">${I.dl} Exporter CSV</button>`; },
    render(t) {
      const f = { all: () => true, todo: o => ["pending", "paid", "preparing"].includes(o.status), shipped: o => o.status === "shipped", done: o => o.status === "delivered", closed: o => ["cancelled", "refunded"].includes(o.status) }[t];
      const list = D.orders.filter(f).filter(o => !q || (o.id + o.name + o.email + o.address.city).toLowerCase().includes(q));
      return `<div class="toolbar">${searchBox("N°, client, e-mail, ville…")}</div>
      <div class="tbl-wrap"><table><thead><tr><th>Commande</th><th>Date</th><th>Client</th><th class="hide-m">Articles</th><th class="hide-m">Paiement</th><th>Statut</th><th class="r">Total</th><th class="r">Étiquette</th></tr></thead><tbody>
      ${list.map(o => `<tr class="click" data-order="${o.id}"><td><b>${o.id}</b></td><td>${fdate(o.created)}</td><td>${esc(o.name)}<br><small class="muted">${esc(o.address.city)}, ${esc(o.address.country)} · ${esc(o.phone || "")}</small></td>
        <td class="hide-m">${o.items.reduce((s, i) => s + i.qty, 0)}</td><td class="hide-m">${esc(payName(o.payment))}${o.payment === "cod" ? (o.cod_paid ? ' <span class="tag live">encaissé</span>' : ' <span class="tag test">à encaisser</span>') : ""}</td><td>${pill(o.status)}</td><td class="r"><b>${om(o, o.total)}</b>${o.currency && o.currency !== "EUR" ? `<br><small class="muted">≈ ${eur(toEur(o, o.total))}</small>` : ""}</td>
        <td class="r"><a class="btn ${needsLabel(o) ? "" : "sec"} sm" href="${labelUrl(o.id)}" target="_blank" data-labels="${o.id}" title="Étiquette A4 — 2 exemplaires">🖨${needsLabel(o) ? " À imprimer" : ""}</a></td></tr>`).join("")}
      </tbody></table>${list.length ? "" : '<div class="empty">Aucune commande.</div>'}</div>`;
    },
  },

  catalog: {
    title: "Catalogue", tabs: [["products", "Produits", () => D.products.length], ["categories", "Catégories", () => D.categories.length], ["stock", "Stock"]],
    actions: t => t === "categories" ? `<button class="btn" id="addCat">${I.plus} Catégorie</button>` : `<button class="btn" id="addProd">${I.plus} Ajouter un produit</button>`,
    render(t) {
      if (t === "categories") return `<div class="note info" style="margin-bottom:14px">Les catégories apparaissent en ronds sur l'accueil et dans les filtres. Touchez une image pour la changer.</div>
        <div class="tbl-wrap"><table><thead><tr><th>Image</th><th>Nom</th><th>Identifiant</th><th>Produits</th><th>En ligne</th><th></th></tr></thead><tbody>
        ${D.categories.map((c, i) => `<tr><td><img class="thumb" style="width:48px;height:48px;border-radius:50%;cursor:pointer" src="${esc(c.image)}" data-catimg="${i}" alt=""></td>
          <td><input class="inline-in" style="width:180px;text-align:left" value="${esc(c.name)}" data-catname="${i}"></td><td class="muted">${esc(c.id)}</td>
          <td>${D.products.filter(p => p.cat === c.id).length}</td><td>${sw(c.on, `data-caton="${i}"`)}</td>
          <td class="r"><button class="btn danger sm" data-catdel="${i}">${I.trash}</button></td></tr>`).join("")}
        </tbody></table></div><div class="savebar" style="margin-top:14px"><button class="btn" id="saveCats">${I.save} Enregistrer les catégories</button></div>`;
      const list = D.products.filter(p => !q || (p.name + p.brand + p.sku).toLowerCase().includes(q));
      if (t === "stock") return `<div class="toolbar">${searchBox("Rechercher un produit…")}<span class="muted">Modifiez le stock puis appuyez sur Entrée.</span></div>
        <div class="tbl-wrap"><table><thead><tr><th>Produit</th><th>Réf.</th><th>Tailles épuisées</th><th class="r">Stock</th></tr></thead><tbody>
        ${list.sort((a, b) => a.stock - b.stock).map(p => `<tr><td><div class="prod"><img class="thumb" src="${esc(p.photos[0])}" alt=""><div><b>${esc(p.name)}</b><small>${esc(p.brand)}</small></div></div></td><td class="muted">${esc(p.sku)}</td>
          <td>${p.out.length ? p.out.map(s => `<span class="tag">${esc(s)}</span>`).join(" ") : '<span class="muted">—</span>'}</td>
          <td class="r"><input class="inline-in" type="number" min="0" value="${p.stock}" data-stock="${p.id}" style="${p.stock <= 3 ? "border-color:#f3c7c7;color:var(--bad);font-weight:700" : ""}"></td></tr>`).join("")}</tbody></table></div>`;
      return `<div class="toolbar">${searchBox("Nom, marque, référence…")}</div>
        <div class="tbl-wrap"><table><thead><tr><th>Produit</th><th class="hide-m">Catégorie</th><th class="r">Prix</th><th class="r hide-m">Stock</th><th class="hide-m">Photos</th><th>En ligne</th><th></th></tr></thead><tbody>
        ${list.map(p => `<tr><td><div class="prod"><img class="thumb" src="${esc(p.photos[0])}" alt=""><div><b>${esc(p.name)}</b><small>${esc(p.brand)} · ${esc(p.sku)}</small></div></div></td>
          <td class="hide-m">${esc(catName(p.cat))}</td><td class="r"><b>${eur(p.price)}</b>${p.old ? `<br><small class="muted" style="text-decoration:line-through">${eur(p.old)}</small>` : ""}</td>
          <td class="r hide-m" style="${p.stock <= 3 ? "color:var(--bad);font-weight:700" : ""}">${p.stock}</td><td class="hide-m">${p.photos.length}/6</td>
          <td>${sw(p.on, `data-pon="${p.id}"`)}</td><td class="r"><button class="btn sec sm" data-edit="${p.id}">${I.edit} Modifier</button></td></tr>`).join("")}
        </tbody></table></div>`;
    },
  },

  customers: {
    title: "Clients", tabs: [["list", "Clients", () => D.customers.length], ["news", "Newsletter", () => D.newsletter.length]],
    actions: t => t === "news" ? `<button class="btn sec" id="exportNews">${I.dl} Exporter CSV</button>` : "",
    render(t) {
      if (t === "news") return `<div class="tbl-wrap"><table><thead><tr><th>E-mail</th><th>Inscription</th></tr></thead><tbody>${D.newsletter.map(n => `<tr><td>${esc(n.email)}</td><td>${fdate(n.at)}</td></tr>`).join("")}</tbody></table>${D.newsletter.length ? "" : '<div class="empty">Aucun inscrit.</div>'}</div>`;
      const list = D.customers.filter(c => !q || (c.first + c.last + c.email + c.address.city).toLowerCase().includes(q));
      return `<div class="toolbar">${searchBox("Nom, e-mail, ville…")}</div><div class="tbl-wrap"><table><thead><tr><th>Client</th><th class="hide-m">Ville</th><th>Commandes</th><th class="r">Total dépensé</th><th class="hide-m">Depuis</th></tr></thead><tbody>
      ${list.map(c => { const os = custOrders(c); return `<tr class="click" data-cust="${c.id}"><td><b>${esc(c.first)} ${esc(c.last)}</b><br><small class="muted">${esc(c.email)}</small></td><td class="hide-m">${esc(c.address.city)}, ${esc(c.address.country)}</td><td>${os.length}</td><td class="r"><b>${eur(os.filter(isRevenue).reduce((s, o) => s + toEur(o, o.total), 0))}</b></td><td class="hide-m">${fdate(c.created)}</td></tr>`; }).join("")}
      </tbody></table></div>`;
    },
  },

  payments: {
    title: "Paiements", tabs: [["modules", "Modules de paiement"], ["tx", "Transactions"]],
    render(t) {
      if (t === "tx") {
        const list = D.orders.filter(o => o.status !== "pending" || o.payment === "transfer");
        return `<div class="tbl-wrap"><table><thead><tr><th>Date</th><th>Commande</th><th>Moyen</th><th>Statut</th><th class="r">Montant</th></tr></thead><tbody>
        ${list.map(o => `<tr class="click" data-order="${o.id}"><td>${fdate(o.created, true)}</td><td><b>${o.id}</b><br><small class="muted">${esc(o.name)}</small></td><td>${esc(payName(o.payment))}</td><td>${pill(o.status)}</td><td class="r"><b style="${o.status === "refunded" ? "color:var(--bad)" : ""}">${o.status === "refunded" ? "−" : ""}${om(o, o.total)}</b></td></tr>`).join("")}</tbody></table></div>`;
      }
      const P = D.settings.payments;
      const live = { card: P.card.secret_key_set, paypal: P.paypal.secret_set, cmi: P.cmi && P.cmi.store_key_set && P.cmi.client_id };
      const L = { card: ["Stripe", "#635bff", "#fff"], paypal: ["PayPal", "#ffc439", "#003087"], wallets: [" Pay", "#111", "#fff"], transfer: ["IBAN", "#e8f3ec", "#166534"], cmi: ["CMI", "#c1272d", "#fff"], cod: ["COD", "#fef3c7", "#92400e"] };
      const desc = { card: "Cartes Visa, Mastercard, American Express, CB et cartes du monde entier. 3D Secure, 135 devises.", paypal: "Paiement avec un compte PayPal ou une carte via PayPal, dans plus de 200 pays.", wallets: "Paiement express depuis iPhone, Mac et Android (via Stripe).", cmi: "La solution des commerçants au Maroc : cartes marocaines et internationales (Visa, Mastercard), 3D Secure, versement en dirhams sur le compte bancaire.", transfer: "La commande est expédiée dès réception du virement.", cod: "La cliente paie le livreur à la réception du colis." };
      const cfg = {
        card: `<div class="row"><div class="f"><label>Mode</label><select data-pk="card.mode"><option value="test" ${P.card.mode === "test" ? "selected" : ""}>Test</option><option value="live" ${P.card.mode === "live" ? "selected" : ""}>Production</option></select></div><div class="f"><label>Cartes affichées</label><input data-pk="card.brands" value="${esc(P.card.brands.join(", "))}"></div></div>
          <div class="row"><div class="f"><label>Clé publique (pk_…)</label><input data-pk="card.public_key" value="${esc(P.card.public_key)}" placeholder="pk_test_…"></div><div class="f"><label>Clé secrète (sk_…)</label><input type="password" data-pk="card.secret_key" placeholder="${P.card.secret_key_set ? "•••••••• enregistrée (laisser vide pour garder)" : "sk_test_…"}" autocomplete="off"></div></div>
          <p class="muted" style="font-size:12px">Clés disponibles sur dashboard.stripe.com → Développeurs → Clés API. Sans clé, le paiement est simulé (démo).</p>`,
        paypal: `<div class="row3"><div class="f"><label>Mode</label><select data-pk="paypal.mode"><option value="sandbox" ${P.paypal.mode === "sandbox" ? "selected" : ""}>Sandbox (test)</option><option value="live" ${P.paypal.mode === "live" ? "selected" : ""}>Production</option></select></div><div class="f"><label>Client ID</label><input data-pk="paypal.client_id" value="${esc(P.paypal.client_id)}"></div><div class="f"><label>Secret</label><input type="password" data-pk="paypal.secret" placeholder="${P.paypal.secret_set ? "•••••••• enregistré" : ""}" autocomplete="off"></div></div>
          <p class="muted" style="font-size:12px">Identifiants sur developer.paypal.com → Apps & Credentials. Sans identifiants, le paiement est simulé (démo).</p>`,
        cmi: `<div class="row3"><div class="f"><label>Mode</label><select data-pk="cmi.mode"><option value="test" ${P.cmi.mode === "test" ? "selected" : ""}>Test (testpayment.cmi.co.ma)</option><option value="live" ${P.cmi.mode === "live" ? "selected" : ""}>Production</option></select></div>
            <div class="f"><label>Client ID (identifiant marchand)</label><input data-pk="cmi.client_id" value="${esc(P.cmi.client_id)}" placeholder="ex. 600000000"></div>
            <div class="f"><label>Clé de magasin (store key)</label><input type="password" data-pk="cmi.store_key" placeholder="${P.cmi.store_key_set ? "•••••••• enregistrée" : ""}" autocomplete="off"></div></div>
          <p class="muted" style="font-size:12px">Le contrat se signe avec la banque du commerçant (Attijariwafa, BMCE, Banque Populaire, CIH…), puis le CMI envoie les identifiants de test. URL de notification à donner au CMI : <b>${esc(D.base)}/cmi-callback.php</b></p>`,
        wallets: `<p class="muted">Utilise les clés Stripe du module « Carte bancaire ». Activez Apple Pay et Google Pay dans votre tableau de bord Stripe (Paramètres → Moyens de paiement).</p>`,
        transfer: `<div class="row3"><div class="f"><label>Titulaire</label><input data-pk="transfer.holder" value="${esc(P.transfer.holder)}"></div><div class="f"><label>IBAN</label><input data-pk="transfer.iban" value="${esc(P.transfer.iban)}"></div><div class="f"><label>BIC</label><input data-pk="transfer.bic" value="${esc(P.transfer.bic)}"></div></div>`,
        cod: `<div class="row3"><div class="f"><label>Frais supplémentaires (€)</label><input type="number" step="0.01" min="0" data-pk="cod.fee" value="${P.cod.fee}"></div>
          <div class="f"><label>Montant maximum (€, 0 = sans limite)</label><input type="number" step="1" min="0" data-pk="cod.max" value="${P.cod.max || 0}"></div>
          <div class="f"><label>Pays autorisés (séparés par des virgules)</label><input data-pk="cod.countries" value="${esc((P.cod.countries || []).join(", "))}"></div></div>
          <p class="muted" style="font-size:12px">La cliente paie le livreur en espèces ou par carte. Dans Commandes, le bouton « Marquer comme encaissé » confirme le paiement.</p>`,
      };
      return `<div class="card" style="margin-bottom:14px;border-color:#f6c6dc;background:#fff7fb"><div style="display:flex;gap:16px;align-items:center;flex-wrap:wrap">
          <img src="assets/img/p/test-pay.webp" alt="" style="width:64px;height:84px;object-fit:cover;border-radius:10px">
          <div style="flex:1;min-width:240px"><h3>Tester un vrai paiement</h3><p class="sub" style="margin:0">Un article virtuel à 1 € (≈ 11 DH), sans livraison et invisible dans la boutique. Le commerçant l'achète avec sa propre carte pour vérifier que l'argent arrive bien, puis le rembourse depuis son espace marchand.</p></div>
          <button class="btn" id="mkTest">Obtenir le lien de test</button></div><div id="testOut"></div></div>
        <div class="note info" style="margin-bottom:14px">Activez ou désactivez chaque moyen de paiement avec l'interrupteur. Les modules sans clés restent en <b>mode démo</b> : la cliente voit un paiement simulé, rien n'est débité.</div>
      <div class="mods">${Object.keys(cfg).map(id => { const m = P[id]; const isLive = id === "wallets" ? live.card : live[id];
        return `<div class="mod" data-mod="${id}"><div class="mod-h"><span class="mod-logo" style="background:${L[id][1]};color:${L[id][2]}">${L[id][0]}</span>
          <div class="t"><b>${esc(m.name)} ${id in live || id === "wallets" ? `<span class="tag ${isLive ? "live" : "test"}">${isLive ? (m.mode === "live" || (id === "wallets" && P.card.mode === "live") ? "Production" : "Test") : "Démo"}</span>` : ""}</b><small>${desc[id]}</small>
          ${id === "card" ? `<div class="brands">${m.brands.map(b => `<span>${esc(b.toUpperCase())}</span>`).join("")}</div>` : ""}</div>
          <button class="btn sec sm" data-cfg="${id}">Configurer</button>${sw(m.on, `data-payon="${id}"`)}</div>
          <div class="mod-b"><div class="form">${cfg[id]}<div class="savebar"><button class="btn" data-savepay="${id}">${I.save} Enregistrer</button></div></div></div></div>`; }).join("")}</div>`;
    },
  },

  shipping: {
    title: "Livraison", tabs: [["carriers", "Transporteurs"], ["options", "Options"]],
    actions: t => t === "carriers" ? `<button class="btn sec" id="addCarrier">${I.plus} Transporteur</button>` : "",
    render(t) {
      const S = D.settings.shipping;
      if (t === "options") return `<div class="card" style="max-width:560px"><div class="form"><div class="f"><label>Livraison gratuite à partir de (€)</label><input type="number" min="0" step="1" id="freeFrom" value="${S.free_from}"><span class="hint">S'applique au premier transporteur (Colissimo). Mettez 0 pour toujours offrir.</span></div>
        <div class="savebar"><button class="btn" id="saveShip">${I.save} Enregistrer</button></div></div></div>`;
      return `<div class="tbl-wrap"><table><thead><tr><th>Transporteur</th><th>Délai</th><th class="r">Prix (€)</th><th class="hide-m">Lien de suivi ({code} = n° de colis)</th><th>Actif</th><th></th></tr></thead><tbody>
      ${S.carriers.map((c, i) => `<tr><td><input class="inline-in" style="width:170px;text-align:left" data-car="${i}.name" value="${esc(c.name)}"></td><td><input class="inline-in" style="width:130px;text-align:left" data-car="${i}.delay" value="${esc(c.delay)}"></td>
        <td class="r"><input class="inline-in" type="number" step="0.01" min="0" data-car="${i}.price" value="${c.price}"></td><td class="hide-m"><input class="inline-in" style="width:100%;min-width:260px;text-align:left" data-car="${i}.track" value="${esc(c.track)}"></td>
        <td>${sw(c.on, `data-car="${i}.on"`)}</td><td class="r"><button class="btn danger sm" data-cardel="${i}">${I.trash}</button></td></tr>`).join("")}
      </tbody></table></div><div class="savebar" style="margin-top:14px"><button class="btn" id="saveShip">${I.save} Enregistrer</button></div>`;
    },
  },

  promos: {
    title: "Promotions", tabs: [["coupons", "Codes promo"]],
    actions: () => `<button class="btn" id="addCoupon">${I.plus} Nouveau code</button>`,
    render() {
      return `<div class="tbl-wrap"><table><thead><tr><th>Code</th><th>Type</th><th class="r">Valeur</th><th class="r">Utilisations</th><th>Actif</th><th></th></tr></thead><tbody>
      ${D.settings.coupons.map((c, i) => `<tr><td><input class="inline-in" style="width:150px;text-align:left;text-transform:uppercase;font-weight:700" data-cp="${i}.code" value="${esc(c.code)}"></td>
        <td><select class="inline-in" style="width:140px;text-align:left" data-cp="${i}.type"><option value="percent" ${c.type === "percent" ? "selected" : ""}>Pourcentage</option><option value="amount" ${c.type === "amount" ? "selected" : ""}>Montant fixe</option></select></td>
        <td class="r"><input class="inline-in" type="number" min="0" step="0.01" data-cp="${i}.value" value="${c.value}"> ${c.type === "percent" ? "%" : "€"}</td><td class="r">${c.uses || 0}</td>
        <td>${sw(c.on, `data-cp="${i}.on"`)}</td><td class="r"><button class="btn danger sm" data-cpdel="${i}">${I.trash}</button></td></tr>`).join("")}
      </tbody></table></div><div class="savebar" style="margin-top:14px"><button class="btn" id="saveCoupons">${I.save} Enregistrer</button></div>`;
    },
  },

  intl: {
    title: "Devises & taxes", tabs: [["currencies", "Devises"], ["taxes", "Taxes (TVA)"]],
    actions: t => t === "currencies" ? `<button class="btn" id="addCur">${I.plus} Devise</button>` : `<button class="btn" id="addTax">${I.plus} Pays</button>`,
    render(t) {
      const S = D.settings;
      if (t === "taxes") {
        const T = S.tax;
        return `<div class="grid g2" style="margin-bottom:16px;max-width:980px">
          <div class="card"><h3>Mode de prix</h3><p class="sub">Comme sur PrestaShop : prix saisis TTC ou HT</p>
            <div style="display:flex;gap:12px;align-items:center">${sw(T.included, 'id="taxIncl"')}<b>Les prix du catalogue incluent la TVA (TTC)</b></div>
            <p class="muted" style="font-size:12px;margin-top:8px">Activé : le client paie le prix affiché, la TVA est indiquée « dont TVA ». Désactivé : la TVA du pays de livraison s'ajoute au panier.</p></div>
          <div class="card"><h3>Taux par défaut</h3><p class="sub">Pour les pays qui ne sont pas dans la liste</p>
            <div class="f" style="max-width:180px"><label>Taux (%)</label><input type="number" min="0" max="50" step="0.1" id="taxDef" value="${T.default_rate}"></div></div></div>
          <div class="tbl-wrap"><table><thead><tr><th>Pays de livraison</th><th class="r">Taux TVA (%)</th><th>Devise proposée</th><th>Actif</th><th></th></tr></thead><tbody>
          ${T.rates.map((r, i) => `<tr><td><input class="inline-in" style="width:200px;text-align:left" data-tx="${i}.country" value="${esc(r.country)}"></td>
            <td class="r"><input class="inline-in" type="number" min="0" max="50" step="0.1" data-tx="${i}.rate" value="${r.rate}"></td>
            <td><select class="inline-in" style="width:130px;text-align:left" data-tx="${i}.currency">${S.currencies.map(c => `<option value="${c.code}" ${c.code === r.currency ? "selected" : ""}>${c.code} — ${esc(c.symbol)}</option>`).join("")}</select></td>
            <td>${sw(r.on, `data-tx="${i}.on"`)}</td><td class="r"><button class="btn danger sm" data-txdel="${i}">${I.trash}</button></td></tr>`).join("")}
          </tbody></table></div>
          <p class="muted" style="font-size:12px;margin-top:10px">Quand la cliente choisit ce pays au moment de payer, la TVA du pays est appliquée et la devise proposée s'affiche automatiquement (ex. Maroc → MAD).</p>
          <div class="savebar" style="margin-top:14px"><button class="btn" id="saveTax">${I.save} Enregistrer les taxes</button></div>`;
      }
      const presets = [["MAD", "Dirham marocain", "DH", 10.85], ["USD", "Dollar américain", "$", 1.08], ["GBP", "Livre sterling", "£", 0.85], ["CHF", "Franc suisse", "CHF", 0.94], ["CAD", "Dollar canadien", "$CA", 1.5], ["TND", "Dinar tunisien", "DT", 3.38], ["DZD", "Dinar algérien", "DA", 145], ["XOF", "Franc CFA", "FCFA", 655.96]].filter(p => !S.currencies.some(c => c.code === p[0]));
      return `<div class="card" style="margin-bottom:14px;display:flex;gap:16px;align-items:center;flex-wrap:wrap"><div style="flex:1;min-width:220px"><h3>Devise par défaut de la boutique</h3><p class="sub" style="margin:0">Celle que voient les visiteurs en arrivant. Ils peuvent en changer en haut du site.</p></div>
          <div class="f" style="min-width:220px"><select id="curDefSel">${S.currencies.filter(c => c.code && (c.on || c.code === "EUR")).map(c => `<option value="${c.code}" ${(S.currency_default || "EUR") === c.code ? "selected" : ""}>${c.code} — ${esc(c.name)} (${esc(c.symbol)})</option>`).join("")}</select></div>
          <button class="btn" id="curDefSave">Appliquer</button></div>
        <div class="note info" style="margin-bottom:14px">Les prix sont saisis en <b>euros</b>. Chaque devise active apparaît dans le sélecteur en haut de la boutique, et la cliente paie dans cette devise (Stripe accepte le dirham ; PayPal facture en euros les devises qu'il ne gère pas).</div>
        <div class="tbl-wrap"><table><thead><tr><th>Devise</th><th>Nom</th><th>Symbole</th><th class="r">Taux (1 € =)</th><th class="hide-m">100 € =</th><th>Active</th><th>Par défaut</th><th></th></tr></thead><tbody>
        ${S.currencies.map((c, i) => { const eurRow = c.code === "EUR", isDef = (S.currency_default || "EUR") === c.code; return `<tr>
          <td>${c.code ? `<span class="tag" style="font-size:13px;padding:5px 10px;background:${isDef ? "var(--accent-soft)" : ""};color:${isDef ? "var(--accent)" : ""}">${esc(c.code)}</span>` : `<input class="inline-in" style="width:70px;text-align:left;font-weight:700;text-transform:uppercase" maxlength="3" data-cur="${i}.code" placeholder="ex. GBP">`}</td>
          <td><input class="inline-in" style="width:160px;text-align:left" data-cur="${i}.name" value="${esc(c.name)}"></td><td><input class="inline-in" style="width:64px;text-align:left" data-cur="${i}.symbol" value="${esc(c.symbol)}"></td>
          <td class="r"><input class="inline-in" type="number" min="0.0001" step="0.0001" data-cur="${i}.rate" value="${c.rate}" ${eurRow ? "disabled" : ""}></td>
          <td class="hide-m muted">${c.code ? fmtCur(100 * c.rate, c.code) : ""}</td>
          <td>${eurRow ? '<span class="muted" style="font-size:12px">toujours</span>' : sw(c.on, `data-cur="${i}.on"`)}</td>
          <td>${c.code ? (isDef ? '<span class="tag live">✓ Par défaut</span>' : `<button class="btn sec sm" data-curdef="${esc(c.code)}">Choisir</button>`) : ""}</td>
          <td class="r">${eurRow || isDef ? "" : `<button class="btn danger sm" data-curdel="${i}">${I.trash}</button>`}</td></tr>`; }).join("")}
        </tbody></table></div>
        ${presets.length ? `<div style="margin-top:14px;display:flex;gap:8px;flex-wrap:wrap;align-items:center"><span class="muted" style="font-size:13px">Ajout rapide :</span>${presets.map(p => `<button class="btn sec sm" data-preset="${p.join("|")}">${p[0]} · ${esc(p[1])}</button>`).join("")}</div>` : ""}
        <div class="savebar" style="margin-top:14px"><button class="btn" id="saveCur">${I.save} Enregistrer les devises</button></div>`;
    },
  },

  design: {
    title: "Apparence", tabs: [["templates", "Templates"], ["colors", "Couleurs & effets"], ["header", "En-tête & menu"], ["home", "Page d'accueil"], ["footer", "Pied de page"], ["logo", "Logo"]],
    actions: () => `<a class="btn sec" href="./" target="_blank">${I.eye} Voir la boutique</a>`,
    render(t) {
      const S = D.settings;
      if (t === "header") {
        const H = S.header;
        const types = [["home", "Accueil"], ["new", "Nouveautés"], ["promo", "Soldes"], ["track", "Suivre ma commande"], ["account", "Mon compte"], ["cat", "Catégorie…"], ["url", "Lien personnalisé…"]];
        return `<div class="grid g2" style="max-width:1000px;margin-bottom:16px">
          <div class="card"><h3>Bandeau promo</h3><p class="sub">Tout en haut du site</p>
            <div style="display:flex;gap:10px;align-items:center;margin-bottom:10px">${sw(H.promo_on, 'id="hPromoOn"')}<b>Afficher le bandeau</b></div>
            <div class="f"><input id="hPromo" value="${esc(S.home.promo)}"></div></div>
          <div class="card"><h3>Options</h3><p class="sub">Éléments de l'en-tête</p>
            <div style="display:flex;gap:10px;align-items:center">${sw(H.search, 'id="hSearch"')}<b>Barre de recherche</b></div>
            <p class="muted" style="font-size:12px;margin-top:10px">Le sélecteur de devise apparaît quand plusieurs devises sont actives (Devises & taxes). Sur mobile, il est dans le menu ☰.</p></div></div>
          <div class="card" style="max-width:1000px"><div style="display:flex;justify-content:space-between;align-items:center;gap:10px"><div><h3>Menu principal</h3><p class="sub">Liens du menu (ordinateur et menu ☰ sur mobile)</p></div><button class="btn sec sm" id="mAddItem">${I.plus} Lien</button></div>
          <div class="tbl-wrap"><table><thead><tr><th>Texte</th><th>Destination</th><th>Catégorie / adresse</th><th></th></tr></thead><tbody>
          ${H.menu.map((m, i) => `<tr><td><input class="inline-in" style="width:180px;text-align:left" data-mi="${i}.label" value="${esc(m.label)}"></td>
            <td><select class="inline-in" style="width:180px;text-align:left" data-mi="${i}.type">${types.map(([v, l]) => `<option value="${v}" ${v === m.type ? "selected" : ""}>${l}</option>`).join("")}</select></td>
            <td>${m.type === "cat" ? `<select class="inline-in" style="width:180px;text-align:left" data-mi="${i}.value">${D.categories.map(c => `<option value="${c.id}" ${c.id === m.value ? "selected" : ""}>${esc(c.name)}</option>`).join("")}</select>` : m.type === "url" ? `<input class="inline-in" style="width:240px;text-align:left" data-mi="${i}.value" value="${esc(m.value)}" placeholder="https://… ou page.php">` : '<span class="muted">—</span>'}</td>
            <td class="r" style="white-space:nowrap"><button class="btn sec sm" data-miup="${i}" ${i ? "" : "disabled"}>↑</button> <button class="btn sec sm" data-midown="${i}" ${i < H.menu.length - 1 ? "" : "disabled"}>↓</button> <button class="btn danger sm" data-midel="${i}">${I.trash}</button></td></tr>`).join("")}
          </tbody></table></div><div class="savebar" style="margin-top:14px"><button class="btn" id="saveHeader">${I.save} Enregistrer l'en-tête</button></div></div>`;
      }
      if (t === "footer") {
        const F = S.footer;
        return `<div class="card" style="max-width:1000px"><div class="form">
          <div class="f"><label>Texte de présentation</label><textarea id="fAbout">${esc(F.about)}</textarea></div>
          <div class="g3 grid">${F.columns.map((c, i) => `<div class="f"><label>Colonne ${i + 1} — titre</label><input data-fc="${i}.title" value="${esc(c.title)}"><label style="margin-top:6px">Liens (un par ligne : Texte | adresse)</label><textarea data-fc="${i}.links" style="min-height:130px">${esc(c.links)}</textarea></div>`).join("")}</div>
          <div class="row"><div class="f"><label>Copyright ({annee} = année en cours)</label><input id="fCopy" value="${esc(F.copyright)}"></div><div class="f"><label>Mention à droite</label><input id="fNote" value="${esc(F.note)}"></div></div>
          <h3 style="margin-top:6px">Réseaux sociaux</h3><div class="row">${["instagram", "facebook", "tiktok", "whatsapp"].map(k => `<div class="f"><label>${k[0].toUpperCase() + k.slice(1)}${k === "whatsapp" ? " (numéro ou lien)" : ""}</label><input data-soc="${k}" value="${esc(F.social[k] || "")}" placeholder="vide = masqué"></div>`).join("")}</div>
          <div class="savebar"><button class="btn" id="saveFooter">${I.save} Enregistrer le pied de page</button></div></div></div>`;
      }
      if (t === "home") {
        const h = S.home, opts = sel => D.products.map(p => `<option value="${p.id}" ${+sel === p.id ? "selected" : ""}>${esc(p.name)}</option>`).join("");
        return `<div class="card" style="max-width:900px"><div class="form">
          <div class="row3"><div class="f"><label>Avantage 1</label><input data-perk="0" value="${esc(h.perks[0] || "")}"></div><div class="f"><label>Avantage 2</label><input data-perk="1" value="${esc(h.perks[1] || "")}"></div><div class="f"><label>Avantage 3</label><input data-perk="2" value="${esc(h.perks[2] || "")}"></div></div>
          <div class="row"><div class="f"><label>Petit titre</label><input data-h="eyebrow" value="${esc(h.eyebrow)}"></div><div class="f"><label>Texte du bouton</label><input data-h="cta" value="${esc(h.cta)}"></div></div>
          <div class="row"><div class="f"><label>Titre (ligne 1)</label><input data-h="title" value="${esc(h.title)}"></div><div class="f"><label>Titre (ligne 2, en couleur)</label><input data-h="title_em" value="${esc(h.title_em)}"></div></div>
          <div class="f"><label>Texte de présentation</label><textarea data-h="text">${esc(h.text)}</textarea></div>
          <div class="row"><div class="f"><label>Grande photo 1</label><select data-h="hero1">${opts(h.hero1)}</select></div><div class="f"><label>Grande photo 2</label><select data-h="hero2">${opts(h.hero2)}</select></div></div>
          <div class="row"><div class="f"><label>Diaporama des photos</label><select data-h="slide_ms">${[[0, "Désactivé"], [1500, "Toutes les 1,5 s"], [2000, "Toutes les 2 s"], [3000, "Toutes les 3 s"], [5000, "Toutes les 5 s"]].map(([v, l]) => `<option value="${v}" ${+h.slide_ms === v ? "selected" : ""}>${l}</option>`).join("")}</select></div>
          <div class="f"><label>Titre newsletter</label><input data-h="news_title" value="${esc(h.news_title)}"></div></div>
          <div class="card" style="background:#fcfbfd"><div style="display:flex;justify-content:space-between;align-items:center;gap:10px"><div><h3>Diaporama du bandeau</h3><p class="sub" style="margin:0">Pour les templates avec diaporama (Riviera, Onyx, Boutique chic, Cristal, Studio) — 5 diapos max. Réglez le cadrage pour garder les visages visibles, et le style de la légende dans « Couleurs & effets ».</p></div>${(h.slides || []).length < 5 ? `<button class="btn sec sm" id="slAdd">${I.plus} Diapo</button>` : ""}</div>
            ${(h.slides || []).map((sl, i) => `<div style="display:grid;grid-template-columns:96px 1fr;gap:14px;padding:14px 0;border-top:1px solid var(--line);margin-top:12px">
              <div><img src="${esc(sl.image)}" style="width:96px;height:120px;object-fit:cover;border-radius:8px;background:var(--soft)" alt=""><div style="display:flex;gap:4px;margin-top:6px"><button class="btn sec sm" data-slimg="${i}" style="flex:1;padding:0 6px">Photo</button><button class="btn danger sm" data-sldel="${i}" style="padding:0 8px">✕</button></div></div>
              <div class="form" style="gap:8px"><div class="row"><div class="f"><label>Titre</label><input data-sl="${i}.title" value="${esc(sl.title)}"></div><div class="f"><label>Titre en couleur</label><input data-sl="${i}.em" value="${esc(sl.em)}"></div></div>
              <div class="f"><label>Texte</label><input data-sl="${i}.text" value="${esc(sl.text)}"></div>
              <div class="row3"><div class="f"><label>Cadrage horizontal (visage)</label><input type="range" min="0" max="100" data-sl="${i}.fx" value="${sl.fx ?? 50}"></div><div class="f"><label>Cadrage vertical</label><input type="range" min="0" max="100" data-sl="${i}.fy" value="${sl.fy ?? 30}"></div>
              <div class="f"><label>Texte placé</label><select data-sl="${i}.side">${[["left", "À gauche"], ["right", "À droite"], ["center", "Au centre"]].map(([v, l]) => `<option value="${v}" ${(sl.side || "left") === v ? "selected" : ""}>${l}</option>`).join("")}</select></div></div>
              <div class="row"><div class="f"><label>Bouton</label><input data-sl="${i}.cta" value="${esc(sl.cta)}"></div><div class="f"><label>Le bouton ouvre</label><select data-sl="${i}.link">${[["new", "Nouveautés"], ["promo", "Soldes"], ...D.categories.map(c => ["cat:" + c.id, "Catégorie : " + c.name]), ...D.products.map(p => ["p:" + p.id, "Produit : " + p.name])].map(([v, l]) => `<option value="${esc(v)}" ${v === sl.link ? "selected" : ""}>${esc(l)}</option>`).join("")}</select></div></div></div></div>`).join("")}
            <div id="slLib" style="display:none;margin-top:10px"><p class="muted" style="font-size:12px;margin-bottom:6px">Touchez une photo ou <button class="btn sec sm" id="slUp">envoyez la vôtre</button></p><div class="lib">${["assets/img/slides/s1.webp", "assets/img/slides/s2.webp", "assets/img/slides/s3.webp", "assets/img/slides/s4.webp", ...new Set(D.products.flatMap(p => p.photos))].map(src => `<img src="${esc(src)}" data-slpick="${esc(src)}" alt="">`).join("")}</div></div></div>
          <div class="row"><div class="f"><label>Titre de la liste de produits</label><input data-h="list_title" value="${esc(h.list_title || "Sélection")}"></div>
          <div class="f"><label>Sections</label><div style="display:flex;gap:18px;align-items:center;height:40px"><span style="display:flex;gap:8px;align-items:center">${sw(h.show_cats, 'id="hCats"')} Catégories rondes</span><span style="display:flex;gap:8px;align-items:center">${sw(h.show_news, 'id="hNews"')} Newsletter</span></div></div></div>
          <div class="savebar"><button class="btn" id="saveHome">${I.save} Enregistrer</button></div></div></div>`;
      }
      if (t === "colors") return themeEditor();
      if (t === "logo") return `<div class="grid g2" style="max-width:980px"><div class="card"><h3>Logo actuel</h3><p class="sub">PNG transparent conseillé</p>
          <div style="background:var(--soft);border-radius:10px;padding:26px;display:grid;place-items:center"><img src="${esc(S.logo)}" alt="" style="max-height:90px;max-width:100%"></div>
          <div class="savebar" style="justify-content:flex-start;margin-top:14px"><button class="btn" id="upLogo">${I.dl} Changer le logo</button>${S.logo !== "assets/img/logo.png" ? `<button class="btn sec" id="resetLogo">Logo d'origine</button>` : ""}</div></div>
        <div class="card"><h3>Couleur automatique</h3><p class="sub">Le logo prend la couleur du template choisi (rose, noir, violet, or, olive). Désactivez pour garder les couleurs d'origine d'un logo multicolore.</p>
          <div style="display:flex;gap:12px;align-items:center">${sw(S.logo_tint, 'id="logoTint"')}<b>Colorer le logo selon le template</b></div></div></div>`;
      return `<p class="muted" style="margin-bottom:14px">Choisissez le style de la boutique. Le changement est immédiat pour tous les visiteurs.</p>
      <div class="tpls">${Object.entries(D.templates).map(([id, tp]) => `<div class="tpl ${S.template === id ? "on" : ""}">
        <div class="pv"><iframe src="./?apercu=${id}" loading="lazy" tabindex="-1" title="Aperçu ${esc(tp.name)}"></iframe></div>
        <div class="bd"><div class="ln"><b style="font-size:15px">${esc(tp.name)} ${tp.hero === "slider" ? '<span class="tag" style="margin-left:4px">Diaporama</span>' : ""}</b><span class="sw-c">${tp.swatch.map(c => `<i style="background:${c}"></i>`).join("")}</span></div>
        <small class="muted">${esc(tp.desc)}</small>
        <div class="ln"><a class="btn sec sm" href="./?apercu=${id}" target="_blank">${I.eye} Aperçu</a>${S.template === id ? '<span class="tag live">✓ Actif</span>' : `<button class="btn sm" data-tpl="${id}">Activer</button>`}</div></div></div>`).join("")}</div>`;
    },
  },

  settings: {
    title: "Paramètres", tabs: [["shop", "Boutique"], ["admins", "Administrateurs"], ["demo", "Démo"]],
    render(t) {
      const s = D.settings.shop;
      if (t === "admins") return `<div class="grid g2"><div class="card"><h3>Administrateurs</h3><p class="sub">Personnes qui accèdent à cette administration</p>
          <table><tbody>${D.admins.map(a => `<tr><td><b>${esc(a.name)}</b><br><small class="muted">${esc(a.email)}</small></td><td class="r">${a.id === D.me ? '<span class="tag">Vous</span>' : `<button class="btn danger sm" data-admdel="${a.id}">${I.trash}</button>`}</td></tr>`).join("")}</tbody></table>
          <h3 style="margin-top:18px">Ajouter un administrateur</h3><div class="form" style="margin-top:10px"><div class="row"><div class="f"><label>Nom</label><input id="naName"></div><div class="f"><label>E-mail</label><input id="naMail" type="email"></div></div>
          <div class="f"><label>Mot de passe provisoire (10 caractères min.)</label><input id="naPw" type="password" autocomplete="new-password"></div><div class="savebar"><button class="btn" id="addAdmin">${I.plus} Ajouter</button></div></div></div>
        <div class="card"><h3>Mon mot de passe</h3><p class="sub">10 caractères minimum</p><div class="form"><div class="f"><label>Mot de passe actuel</label><input id="pwOld" type="password" autocomplete="current-password"></div>
          <div class="f"><label>Nouveau mot de passe</label><input id="pwNew" type="password" autocomplete="new-password"></div><div class="savebar"><button class="btn" id="savePw">${I.save} Changer</button></div></div></div></div>`;
      if (t === "demo") return `<div class="card" style="max-width:640px"><h3>Données de démonstration</h3><p class="sub">Remet les 14 produits, les catégories, des clients et des commandes d'exemple. Vos clés de paiement et vos comptes administrateur sont conservés.</p>
        <div class="note" style="margin-bottom:14px">Les commandes, clients et produits modifiés seront remplacés.</div><button class="btn danger" id="resetDemo">Réinitialiser la démo</button></div>`;
      return `<div class="card" style="max-width:900px"><div class="form">
        <div class="row"><div class="f"><label>Nom de la boutique</label><input data-shop="name" value="${esc(s.name)}"></div><div class="f"><label>Slogan</label><input data-shop="tagline" value="${esc(s.tagline)}"></div></div>
        <div class="row"><div class="f"><label>E-mail de contact</label><input data-shop="email" value="${esc(s.email)}"></div><div class="f"><label>Téléphone</label><input data-shop="phone" value="${esc(s.phone)}"></div></div>
        <div class="row"><div class="f"><label>WhatsApp de la boutique (contact clientes)</label><input data-shop="whatsapp" value="${esc(s.whatsapp || "")}" placeholder="+33 6 … ou +212 6 …"></div><div class="f"><label>Ville d'expédition des colis</label><input data-shop="origin" value="${esc(s.origin || "Paris")}"></div></div>
        <div class="f"><label>Adresse</label><input data-shop="address" value="${esc(s.address)}"></div>
        <div class="row"><div class="f"><label>Devise</label><select disabled><option>Euro (€)</option></select></div><div class="f"><label>Langue de la boutique</label><select disabled><option>Français</option></select></div></div>
        <div class="savebar"><button class="btn" id="saveShop">${I.save} Enregistrer</button></div></div></div>`;
    },
  },
};

const lowStock = () => D.products.filter(p => p.on && p.stock <= 3);
const custOrders = c => D.orders.filter(o => o.customer === c.id || o.email.toLowerCase() === c.email.toLowerCase());

/* ======================= NAVIGATION ======================= */
function go(hash) {
  const [p, t] = hash.replace("#", "").split("/");
  page = PAGES[p] ? p : "dashboard";
  const P = PAGES[page];
  tab = P.tabs.some(x => x[0] === t) ? t : P.tabs[0][0];
  q = "";
  if (location.hash !== `#${page}/${tab}`) history.replaceState(null, "", `#${page}/${tab}`);
  closeDrawer(); draw();
  $("#side").classList.remove("show"); $("#scrim").classList.remove("show");
}
function draw() {
  const P = PAGES[page];
  $$(".side nav button").forEach(b => b.classList.toggle("on", b.dataset.page === page));
  $("#pageTitle").textContent = P.title;
  $("#tabs").innerHTML = P.tabs.length > 1 ? P.tabs.map(([id, l, n]) => `<button data-tab="${id}" class="${id === tab ? "on" : ""}">${l}${n ? `<em>${n()}</em>` : ""}</button>`).join("") : "";
  $("#actions").innerHTML = P.actions ? P.actions(tab) : "";
  $("#content").innerHTML = (D.is_demo ? `<div class="note" style="margin-bottom:14px">👋 <b>Compte de démonstration</b> — testez librement. Les clés de paiement, les mots de passe et les comptes administrateur sont protégés. Paramètres → Démo pour tout remettre à zéro.</div>` : "") + P.render(tab);
  $("#content").scrollTop = 0;
  const todo = D.orders.filter(o => ["paid", "preparing"].includes(o.status)).length;
  $("#navOrders").textContent = todo || "";
  bindSearch();
}
function bindSearch() {
  const qi = $("#q"); if (!qi || qi._b) return; qi._b = 1;
  qi.addEventListener("input", () => {
    q = qi.value.trim().toLowerCase(); const pos = qi.selectionStart;
    $("#content").innerHTML = PAGES[page].render(tab);
    const n = $("#q"); n.focus(); n.setSelectionRange(pos, pos); bindSearch();
  });
}
async function reload() { D = await api("admin_data"); }

/* ======================= TIROIRS ======================= */
function drawer(title, body, foot = "") {
  $("#drIn").innerHTML = `<div class="dr-h"><h2>${title}</h2><button class="x" data-drclose>${I.x}</button></div><div class="dr-b">${body}</div>${foot ? `<div class="dr-f">${foot}</div>` : ""}`;
  $("#drawer").classList.add("show");
}
const closeDrawer = () => $("#drawer").classList.remove("show");

function openOrder(id) {
  const o = D.orders.find(x => x.id === id); if (!o) return;
  const C = D.settings.shipping.carriers;
  drawer(`Commande ${o.id} ${pill(o.status)}`, `
    <div class="grid g2">
      <div class="card"><h3>Client</h3><p style="margin-top:8px"><b>${esc(o.name)}</b><br>${esc(o.email)}<br><b style="font-size:15px">${esc(o.phone || "—")}</b></p>
        <div style="display:flex;gap:6px;flex-wrap:wrap;margin-top:10px">${o.phone ? `<a class="btn sm" href="tel:${esc(o.phone.replace(/\s/g, ""))}">📞 Appeler</a><a class="btn sm" style="background:#25d366" target="_blank" rel="noopener" href="${waLink(o.phone, waMsg(o))}">WhatsApp</a>` : ""}<a class="btn sec sm" href="mailto:${esc(o.email)}?subject=${encodeURIComponent("Votre commande " + o.id)}">E-mail</a></div></div>
      <div class="card"><h3>Livraison</h3><p style="margin-top:8px">${esc(o.address.street)}<br>${esc(o.address.zip)} ${esc(o.address.city)}<br>${esc(o.address.country)}</p></div>
    </div>
    <div class="card" style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;${needsLabel(o) ? "border-color:#f6c6dc;background:#fff7fb" : ""}"><div><h3>🖨 Étiquette d'expédition</h3><p class="sub" style="margin:0">Feuille A4 : un exemplaire à coller sur le colis, un à garder au magasin${o.label_printed ? ` · imprimée le ${fdate(o.label_printed)}` : ""}.</p></div><a class="btn" href="${labelUrl(o.id)}" target="_blank" data-labels="${o.id}">Imprimer l'étiquette A4</a></div>
    <div class="card"><h3>Traitement</h3><div class="form" style="margin-top:12px">
      <div class="row"><div class="f"><label>Statut</label><select id="oStatus">${Object.entries(D.statuses).map(([k, [l]]) => `<option value="${k}" ${k === o.status ? "selected" : ""}>${l}</option>`).join("")}</select></div>
      <div class="f"><label>Transporteur</label><select id="oCarrier">${C.map(c => `<option value="${c.id}" ${c.id === o.carrier ? "selected" : ""}>${esc(c.name)}</option>`).join("")}</select></div></div>
      <div class="row"><div class="f"><label>N° de suivi du colis</label><input id="oTrack" value="${esc(o.tracking)}" placeholder="ex. 6A123456789FR"></div>
      <div class="f"><label>Message visible par la cliente</label><input id="oMsg" placeholder="ex. Votre colis est parti !"></div></div>
      <div class="f"><label>Note interne</label><textarea id="oNote" style="min-height:60px">${esc(o.note || "")}</textarea></div>
      <p class="muted" style="font-size:12px">La cliente voit le statut, le transporteur et le n° de suivi dans son compte et sur la page « Suivre ma commande ».</p></div></div>
    ${o.payment === "cod" ? `<div class="card" style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;${o.cod_paid ? "" : "border-color:#fde7b0;background:#fffaf0"}"><div><h3>💶 Paiement à la livraison</h3><p class="sub" style="margin:0">${o.cod_paid ? "Encaissé ✓" : `Montant à encaisser par le livreur : <b style="color:var(--ink)">${om(o, o.total)}</b>`}</p></div>${o.cod_paid ? '<span class="tag live">Encaissé</span>' : `<button class="btn" id="codPaid" data-id="${o.id}">Marquer comme encaissé</button>`}</div>` : ""}
    <div class="card"><h3>Suivi du colis — ville par ville</h3><p class="sub">Chaque étape apparaît immédiatement chez la cliente (compte + page de suivi)</p>
      ${(o.tracking_events || []).length ? `<ul class="tl">${[...o.tracking_events].map((e, i) => ({ e, i })).reverse().map(({ e, i }) => `<li style="display:flex;justify-content:space-between;gap:10px"><div><b>📍 ${esc(e.city)}</b> — ${esc(e.text)}<small>${fdate(e.at, true)}</small></div><button class="btn danger sm" data-evdel="${i}" data-id="${o.id}" title="Supprimer">✕</button></li>`).join("")}</ul>` : '<p class="muted" style="margin-bottom:10px">Aucune étape pour l\'instant.</p>'}
      <div class="form" style="margin-top:12px;padding-top:12px;border-top:1px solid var(--line)">
        <div class="row3"><div class="f"><label>Ville</label><input id="evCity" list="cityList" placeholder="ex. Lyon, Casablanca"></div>
          <div class="f"><label>Étape</label><input id="evText" list="stepList" placeholder="ex. En transit"></div>
          <div class="f"><label>Date et heure</label><input id="evAt" type="datetime-local" value="${new Date(Date.now() - new Date().getTimezoneOffset() * 6e4).toISOString().slice(0, 16)}"></div></div>
        <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center">${[["Pris en charge", "shipped"], ["En transit — centre de tri", ""], ["Arrivé à l'agence de livraison", ""], ["En cours de livraison", ""], ["Colis livré", "delivered"]].map(([t, st]) => `<button class="btn sec sm" data-evq="${esc(t)}" data-evst="${st}">${esc(t)}</button>`).join("")}
          <button class="btn sm" id="evAdd" data-id="${o.id}" style="margin-left:auto">+ Ajouter l'étape</button></div>
        <datalist id="cityList">${[D.settings.shop.origin || "Paris", "Paris", "Lyon", "Marseille", "Lille", "Bordeaux", "Roissy CDG — export", "Milano", "Roma", "Casablanca", "Rabat", "Marrakech", "Tanger", "Fès", "Agadir", "Bruxelles", "Genève", o.address.city].filter((v, i, a) => a.indexOf(v) === i).map(c => `<option value="${esc(c)}">`).join("")}</datalist>
        <datalist id="stepList">${["Colis pris en charge par le transporteur", "En transit — arrivé au centre de tri", "Contrôle douanier terminé", "Arrivé à l'agence de livraison", "En cours de livraison", "Colis livré", "Livreur : tentative de livraison, client absent"].map(c => `<option value="${esc(c)}">`).join("")}</datalist>
      </div></div>
    <div class="card"><h3>Articles</h3>${o.items.map(i => `<div class="line-it"><img class="thumb" src="${esc(i.image)}" alt=""><div><b>${esc(i.name)}</b><br><small class="muted">${esc(i.color)} · Taille ${esc(i.size)} · × ${i.qty}</small></div><b>${om(o, i.price * i.qty)}</b></div>`).join("")}
      <div style="margin-top:10px"><div class="sum"><span>Sous-total</span><span>${om(o, o.subtotal)}</span></div>${o.discount ? `<div class="sum"><span>Code ${esc(o.coupon)}</span><span>−${om(o, o.discount)}</span></div>` : ""}
      <div class="sum"><span>Livraison (${esc(carrierName(o.carrier))})</span><span>${om(o, o.shipping)}</span></div>${o.fee ? `<div class="sum"><span>Frais</span><span>${om(o, o.fee)}</span></div>` : ""}${o.tax ? `<div class="sum"><span>${o.tax_included === false ? "TVA" : "Dont TVA"} (${o.tax_rate} % · ${esc(o.address.country)})</span><span>${om(o, o.tax)}</span></div>` : ""}<div class="sum t"><span>Total · ${esc(payName(o.payment))}</span><span>${om(o, o.total)}</span></div>${o.currency && o.currency !== "EUR" ? `<p class="muted" style="text-align:right;font-size:12px">Payé en ${o.currency} · ≈ ${eur(toEur(o, o.total))} (taux ${o.rate})</p>` : ""}</div></div>
    <div class="card"><h3>Historique</h3><ul class="tl" style="margin-top:12px">${[...o.history].reverse().map(h => `<li><b>${esc((D.statuses[h.status] || [h.status])[0])}</b><small>${fdate(h.at, true)} — ${esc(h.note)}</small></li>`).join("")}</ul></div>`,
    `<button class="btn sec" data-drclose>Fermer</button><button class="btn" id="saveOrder" data-id="${o.id}">${I.save} Enregistrer</button>`);
}

function openCustomer(id) {
  const c = D.customers.find(x => x.id === id); const os = custOrders(c);
  drawer(`${esc(c.first)} ${esc(c.last)}`, `<div class="grid g2"><div class="card"><h3>Contact</h3><p style="margin-top:8px">${esc(c.email)}<br>${esc(c.phone || "—")}<br><span class="muted">Newsletter : ${c.newsletter ? "oui" : "non"}</span></p></div>
    <div class="card"><h3>Adresse</h3><p style="margin-top:8px">${esc(c.address.street)}<br>${esc(c.address.zip)} ${esc(c.address.city)}<br>${esc(c.address.country)}</p></div></div>
    <div class="card"><h3>Commandes (${os.length})</h3><table style="margin-top:8px"><tbody>${os.map(o => `<tr class="click" data-order="${o.id}"><td><b>${o.id}</b><br><small class="muted">${fdate(o.created)}</small></td><td>${pill(o.status)}</td><td class="r"><b>${om(o, o.total)}</b></td></tr>`).join("") || '<tr><td class="muted">Aucune commande</td></tr>'}</tbody></table></div>`);
}

/* ---------- Éditeur de produit ---------- */
let EP = null;
function openProduct(id) {
  const p = id ? D.products.find(x => x.id === id) : null;
  EP = p ? JSON.parse(JSON.stringify(p)) : { id: 0, brand: D.settings.shop.name, name: "", cat: D.categories[0]?.id || "", price: "", old: null, isNew: true, on: true, stock: 10, sku: "", desc: "", comp: [], sizes: ["XS", "S", "M", "L", "XL"], out: [], colors: [["Noir", "#111111"]], photos: [] };
  drawProduct();
}
function drawProduct() {
  const p = EP;
  const lib = [...new Set(D.products.flatMap(x => x.photos))].filter(x => !p.photos.includes(x));
  drawer(p.id ? "Modifier le produit" : "Nouveau produit", `
    <div class="card"><h3>Photos <span class="muted" style="font-weight:500">(${p.photos.length}/6 — la 1re est la photo principale)</span></h3>
      <div class="photos" style="margin-top:12px">${p.photos.map((src, i) => `<div class="photo"><img src="${esc(src)}" alt="">${i === 0 ? '<span class="first">Principale</span>' : ""}
        <div class="pa"><button data-ph="left" data-i="${i}" title="Avant">‹</button><button data-ph="del" data-i="${i}" title="Retirer" style="color:var(--bad)">✕</button><button data-ph="right" data-i="${i}" title="Après">›</button></div></div>`).join("")}
        ${p.photos.length < 6 ? `<div class="photo add" id="phAdd">${I.plus.replace("<svg", '<svg width="22"')}<br>Ajouter<br>des photos</div>` : ""}</div>
      ${p.photos.length < 6 ? `<details style="margin-top:12px"><summary style="cursor:pointer;font-weight:600;font-size:13px;color:var(--ink-2)">Choisir dans la bibliothèque (${lib.length})</summary><div class="lib" style="margin-top:8px">${lib.map(src => `<img src="${esc(src)}" data-libadd="${esc(src)}" alt="">`).join("")}</div></details>` : ""}</div>
    <div class="card"><div class="form">
      <div class="row"><div class="f"><label>Nom du produit *</label><input data-p="name" value="${esc(p.name)}"></div><div class="f"><label>Marque</label><input data-p="brand" value="${esc(p.brand)}"></div></div>
      <div class="row3"><div class="f"><label>Prix (€) *</label><input type="number" step="0.01" min="0" data-p="price" value="${p.price}"></div><div class="f"><label>Ancien prix (barré)</label><input type="number" step="0.01" min="0" data-p="old" value="${p.old ?? ""}" placeholder="vide = pas de promo"></div><div class="f"><label>Stock</label><input type="number" min="0" data-p="stock" value="${p.stock}"></div></div>
      <div class="row3"><div class="f"><label>Catégorie</label><select data-p="cat">${D.categories.map(c => `<option value="${c.id}" ${c.id === p.cat ? "selected" : ""}>${esc(c.name)}</option>`).join("")}</select></div><div class="f"><label>Référence</label><input data-p="sku" value="${esc(p.sku)}" placeholder="auto"></div>
        <div class="f"><label>Options</label><div style="display:flex;gap:16px;align-items:center;height:40px"><span style="display:flex;gap:8px;align-items:center">${sw(p.on, 'data-pb="on"')} En ligne</span><span style="display:flex;gap:8px;align-items:center">${sw(p.isNew, 'data-pb="isNew"')} Nouveau</span></div></div></div>
      <div style="display:flex;gap:18px;flex-wrap:wrap"><span style="display:flex;gap:8px;align-items:center">${sw(p.virtual, 'data-pb="virtual"')} Article virtuel (sans livraison)</span><span style="display:flex;gap:8px;align-items:center">${sw(p.hidden, 'data-pb="hidden"')} Masqué du catalogue (accessible par lien)</span></div>
      <div class="f"><label>Description</label><textarea data-p="desc">${esc(p.desc)}</textarea></div>
      <div class="f"><label>Composition & entretien (une ligne par info)</label><textarea data-p="comp" style="min-height:70px">${esc(p.comp.join("\n"))}</textarea></div>
    </div></div>
    <div class="card"><h3>Tailles</h3><p class="sub">Touchez une taille pour la marquer épuisée</p>
      <div class="chipset">${p.sizes.map((s, i) => `<span class="sz ${p.out.includes(s) ? "out" : ""}" data-szout="${i}">${esc(s)}<button data-szdel="${i}" title="Supprimer">✕</button></span>`).join("")}</div>
      <div style="display:flex;gap:8px;margin-top:12px;flex-wrap:wrap"><input class="inline-in" style="width:120px;text-align:left" id="newSize" placeholder="ex. XXL"><button class="btn sec sm" id="addSize">${I.plus} Taille</button>
        <button class="btn sec sm" data-szset="XS,S,M,L,XL">XS → XL</button><button class="btn sec sm" data-szset="34,36,38,40,42,44">34 → 44</button><button class="btn sec sm" data-szset="Unique">Taille unique</button></div></div>
    <div class="card"><h3>Couleurs</h3><div class="chipset" style="margin-top:10px">${p.colors.map((c, i) => `<span><i style="background:${esc(c[1])}"></i>${esc(c[0])}<button data-coldel="${i}">✕</button></span>`).join("")}</div>
      <div style="display:flex;gap:8px;margin-top:12px;align-items:center"><input class="inline-in" style="width:150px;text-align:left" id="newColName" placeholder="Nom de la couleur"><input type="color" id="newColHex" value="#e63d8c" style="width:42px;height:32px;border:1px solid var(--line);border-radius:8px;padding:2px"><button class="btn sec sm" id="addCol">${I.plus} Couleur</button></div></div>`,
    `${p.id ? `<button class="btn danger" id="delProd" style="margin-right:auto">${I.trash} Supprimer</button>` : ""}<button class="btn sec" data-drclose>Annuler</button><button class="btn" id="saveProd">${I.save} Enregistrer</button>`);
}
function readProduct() {
  $$("[data-p]").forEach(el => { const k = el.dataset.p; EP[k] = k === "comp" ? el.value.split("\n").map(s => s.trim()).filter(Boolean) : el.value; });
  $$("[data-pb]").forEach(el => { EP[el.dataset.pb] = el.checked; });
}

/* ---------- Envoi de photos ---------- */
let uploadKind = "product";
async function uploadFiles(files) {
  for (const f of files) {
    if (uploadKind === "product" && EP.photos.length >= 6) { toast("6 photos maximum", true); break; }
    const fd = new FormData(); fd.append("file", f); fd.append("kind", uploadKind); fd.append("csrf", ADMIN.csrf);
    toast("Envoi de « " + f.name + " »…");
    const r = await fetch("api.php?a=upload", { method: "POST", body: fd, credentials: "same-origin", headers: { "X-CSRF": ADMIN.csrf } }).then(r => r.json()).catch(() => ({ error: "Envoi impossible" }));
    if (r.error) { toast(r.error, true); continue; }
    if (uploadKind === "logo") { await saveSetting("logo", r.path); D.settings.logo = r.path; draw(); toast("Logo mis à jour"); return; }
    if (uploadKind.startsWith("slide:")) { readSlides(); D.settings.home.slides[+uploadKind.slice(6)].image = r.path; draw(); toast("Photo ajoutée — pensez à enregistrer"); return; }
    if (uploadKind.startsWith("cat:")) { D.categories[+uploadKind.slice(4)].image = r.path; draw(); toast("Image mise à jour — pensez à enregistrer"); return; }
    readProduct(); EP.photos.push(r.path); drawProduct();
  }
  toast("Photos ajoutées");
}
$("#fileIn").addEventListener("change", e => { uploadFiles([...e.target.files]); e.target.value = ""; });

async function saveSetting(section, value) {
  const r = await api("settings_save", { section, value });
  if (r.error) { toast(r.error, true); return false; }
  return true;
}

/* ======================= ÉVÉNEMENTS ======================= */
document.addEventListener("click", async e => {
  const t = e.target.closest("button, a, tr.click, [data-libadd], [data-catimg], #phAdd, [data-szout]");
  if (!t) return;
  const d = t.dataset;
  if (d.page) return go(d.page);
  if (d.tab) { tab = d.tab; q = ""; history.replaceState(null, "", `#${page}/${tab}`); return draw(); }
  if (d.go) return go(d.go);
  if (d.drclose !== undefined) return closeDrawer();
  if (d.order) return openOrder(d.order);
  if (d.cust) return openCustomer(d.cust);
  if (t.id === "burger") { $("#side").classList.add("show"); $("#scrim").classList.add("show"); return; }
  if (t.id === "logout") { await api("logout", {}); location.href = "login.php?role=admin"; return; }

  /* Commandes */
  if (t.id === "saveOrder") {
    const r = await api("order_update", { id: d.id, status: $("#oStatus").value, carrier: $("#oCarrier").value, tracking: $("#oTrack").value, note: $("#oNote").value, message: $("#oMsg").value });
    if (r.error) return toast(r.error, true);
    await reload(); draw(); openOrder(d.id); toast("Commande mise à jour"); return;
  }
  if (d.evq !== undefined) { $("#evText").value = d.evq; $("#evText").dataset.st = d.evst || ""; if (!$("#evCity").value) $("#evCity").focus(); return; }
  if (t.id === "evAdd") {
    const r = await api("track_add", { id: d.id, city: $("#evCity").value.trim(), text: $("#evText").value.trim(), at: $("#evAt").value, status: $("#evText").dataset.st || "" });
    if (r.error) return toast(r.error, true);
    await reload(); draw(); openOrder(d.id); toast("Étape ajoutée — visible par la cliente"); return;
  }
  if (d.evdel !== undefined) { await api("track_del", { id: d.id, i: +d.evdel }); await reload(); draw(); openOrder(d.id); return toast("Étape supprimée"); }
  if (t.id === "codPaid") { const r = await api("cod_collect", { id: d.id }); if (r.error) return toast(r.error, true); await reload(); draw(); openOrder(d.id); return toast("Paiement encaissé"); }
  if (t.id === "exportOrders") {
    const rows = [["Commande", "Date", "Client", "E-mail", "Ville", "Pays", "Statut", "Paiement", "Transporteur", "Suivi", "Total"], ...D.orders.map(o => [o.id, o.created, o.name, o.email, o.address.city, o.address.country, D.statuses[o.status][0], payName(o.payment), carrierName(o.carrier), o.tracking, String(o.total).replace(".", ",")])];
    return csv("commandes.csv", rows);
  }

  /* Produits */
  if (d.edit) return openProduct(+d.edit);
  if (t.id === "addProd") return openProduct(0);
  if (t.id === "phAdd") { readProduct(); uploadKind = "product"; return $("#fileIn").click(); }
  if (d.libadd) { readProduct(); if (EP.photos.length < 6) EP.photos.push(d.libadd); return drawProduct(); }
  if (d.ph) { readProduct(); const i = +d.i, a = EP.photos; if (d.ph === "del") a.splice(i, 1); else { const j = d.ph === "left" ? i - 1 : i + 1; if (j >= 0 && j < a.length) [a[i], a[j]] = [a[j], a[i]]; } return drawProduct(); }
  if (d.szdel) { e.stopPropagation(); readProduct(); const s = EP.sizes.splice(+d.szdel, 1)[0]; EP.out = EP.out.filter(x => x !== s); return drawProduct(); }
  if (d.szout) { readProduct(); const s = EP.sizes[+d.szout]; EP.out = EP.out.includes(s) ? EP.out.filter(x => x !== s) : [...EP.out, s]; return drawProduct(); }
  if (d.szset) { readProduct(); EP.sizes = d.szset.split(","); EP.out = []; return drawProduct(); }
  if (t.id === "addSize") { readProduct(); const v = $("#newSize").value.trim(); if (v && !EP.sizes.includes(v)) EP.sizes.push(v); return drawProduct(); }
  if (d.coldel) { readProduct(); EP.colors.splice(+d.coldel, 1); return drawProduct(); }
  if (t.id === "addCol") { readProduct(); const n = $("#newColName").value.trim(); if (n) EP.colors.push([n, $("#newColHex").value]); return drawProduct(); }
  if (t.id === "saveProd") {
    readProduct();
    t.disabled = true; const r = await api("product_save", { product: EP }); t.disabled = false;
    if (r.error) return toast(r.error, true);
    await reload(); closeDrawer(); draw(); toast("Produit enregistré"); return;
  }
  if (t.id === "delProd") {
    if (!confirm("Supprimer définitivement « " + EP.name + " » ?")) return;
    await api("product_delete", { id: EP.id }); await reload(); closeDrawer(); draw(); toast("Produit supprimé"); return;
  }

  /* Catégories */
  if (d.catimg !== undefined) { uploadKind = "cat:" + d.catimg; return $("#fileIn").click(); }
  if (d.catdel) { if (!confirm("Supprimer cette catégorie ?")) return; D.categories.splice(+d.catdel, 1); return draw(); }
  if (t.id === "addCat") { const n = prompt("Nom de la nouvelle catégorie"); if (!n) return; D.categories.push({ id: n.toLowerCase().normalize("NFD").replace(/[\u0300-\u036f]/g, "").replace(/[^a-z0-9]+/g, "-").replace(/^-|-$/g, ""), name: n, image: D.products[0]?.photos[0] || "", on: true }); return draw(); }
  if (t.id === "saveCats") { $$("[data-catname]").forEach(i => D.categories[+i.dataset.catname].name = i.value); const r = await api("categories_save", { categories: D.categories }); if (r.error) return toast(r.error, true); await reload(); draw(); return toast("Catégories enregistrées"); }

  /* Clients */
  if (t.id === "exportNews") return csv("newsletter.csv", [["E-mail", "Inscription"], ...D.newsletter.map(n => [n.email, n.at])]);

  /* Paiements */
  if (d.cfg) { t.closest(".mod").classList.toggle("open"); return; }
  if (t.id === "mkTest") {
    const r = await api("test_product", {}); if (r.error) return toast(r.error, true);
    await reload();
    $("#testOut").innerHTML = `<div style="margin-top:14px;padding-top:14px;border-top:1px solid #f6c6dc;display:grid;gap:10px">
      <div style="display:flex;gap:8px;flex-wrap:wrap"><input class="inline-in" style="flex:1;min-width:220px;text-align:left;height:40px" readonly value="${esc(r.url)}" id="testUrl"><button class="btn sec" id="cpTest">Copier</button><a class="btn" href="${esc(r.url)}" target="_blank">Ouvrir</a></div>
      <ol style="margin-left:18px;font-size:13px;color:var(--ink-2);display:grid;gap:4px"><li>Activez le module de paiement à tester avec de <b>vraies clés</b> (CMI, PayPal ou Stripe) en mode Production.</li><li>Ouvrez le lien, ajoutez l'article et payez avec votre carte.</li><li>La commande apparaît dans <b>Commandes</b> avec le statut « Payée », et le montant dans votre espace marchand.</li><li>Remboursez-vous depuis l'espace marchand (CMI, PayPal ou Stripe).</li></ol></div>`;
    return;
  }
  if (t.id === "cpTest") { navigator.clipboard?.writeText($("#testUrl").value); return toast("Lien copié"); }
  if (d.savepay) {
    const P = JSON.parse(JSON.stringify(D.settings.payments));
    $$(`[data-mod="${d.savepay}"] [data-pk]`).forEach(el => { const [m, k] = el.dataset.pk.split("."); P[m][k] = (k === "brands" || k === "countries") ? el.value.split(",").map(s => s.trim()).filter(Boolean) : (k === "fee" || k === "max") ? +el.value : el.value.trim(); });
    if (await saveSetting("payments", P)) { await reload(); draw(); toast("Module enregistré"); }
    return;
  }

  /* Livraison */
  if (t.id === "addCarrier") { D.settings.shipping.carriers.push({ id: "c" + Date.now().toString(36), name: "Nouveau transporteur", delay: "3–5 jours", price: 5, on: true, track: "" }); return draw(); }
  if (d.cardel) { D.settings.shipping.carriers.splice(+d.cardel, 1); return draw(); }
  if (t.id === "saveShip") {
    const S = D.settings.shipping;
    $$("[data-car]").forEach(el => { const [i, k] = el.dataset.car.split("."); S.carriers[+i][k] = k === "on" ? el.checked : k === "price" ? +el.value : el.value; });
    if ($("#freeFrom")) S.free_from = +$("#freeFrom").value;
    if (await saveSetting("shipping", S)) toast("Livraison enregistrée");
    return;
  }

  /* Promotions */
  if (t.id === "addCoupon") { D.settings.coupons.unshift({ code: "PROMO" + Math.floor(Math.random() * 90 + 10), type: "percent", value: 10, on: true, uses: 0 }); return draw(); }
  if (d.cpdel) { D.settings.coupons.splice(+d.cpdel, 1); return draw(); }
  if (t.id === "saveCoupons") {
    $$("[data-cp]").forEach(el => { const [i, k] = el.dataset.cp.split("."); D.settings.coupons[+i][k] = k === "on" ? el.checked : k === "value" ? +el.value : k === "code" ? el.value.trim().toUpperCase() : el.value; });
    if (await saveSetting("coupons", D.settings.coupons)) { draw(); toast("Codes promo enregistrés"); }
    return;
  }

  /* Devises & taxes */
  if (t.id === "addCur") { readCur(); D.settings.currencies.push({ code: "", name: "", symbol: "", rate: 1, on: true }); return draw(); }
  if (d.preset) { readCur(); const [code, name, symbol, rate] = d.preset.split("|"); D.settings.currencies.push({ code, name, symbol, rate: +rate, on: true }); return draw(); }
  if (d.curdel) { readCur(); D.settings.currencies.splice(+d.curdel, 1); return draw(); }
  if (d.curdef || t.id === "curDefSave") {
    const code = d.curdef || $("#curDefSel").value;
    readCur(); const c = D.settings.currencies.find(x => x.code === code); if (c) c.on = true;
    if (await saveSetting("currencies", D.settings.currencies) && await saveSetting("currency_default", code)) { await reload(); draw(); toast(`Devise par défaut : ${code}`); }
    return;
  }
  if (t.id === "saveCur") { readCur(); if (await saveSetting("currencies", D.settings.currencies)) { await reload(); draw(); toast("Devises enregistrées"); } return; }
  if (t.id === "addTax") { readTax(); D.settings.tax.rates.push({ country: "", rate: 20, currency: "EUR", on: true }); draw(); const ins = $$("[data-tx$='.country']"); ins[ins.length - 1]?.focus(); return; }
  if (d.txdel) { readTax(); D.settings.tax.rates.splice(+d.txdel, 1); return draw(); }
  if (t.id === "saveTax") { readTax(); if (await saveSetting("tax", D.settings.tax)) { await reload(); draw(); toast("Taxes enregistrées"); } return; }

  /* Apparence */
  if (d.tpl) {
    if (await saveSetting("template", d.tpl)) {
      D.settings.template = d.tpl;
      const th = { ...D.settings.theme, ...(D.presets[d.tpl] || {}), on: false };
      if (await saveSetting("theme", th)) D.settings.theme = th;
      draw(); toast("Template « " + D.templates[d.tpl].name + " » activé — couleurs modifiables dans « Couleurs & effets »");
    }
    return;
  }
  if (t.id === "saveHome") {
    const h = { ...D.settings.home };
    $$("[data-h]").forEach(el => { const k = el.dataset.h; h[k] = ["hero1", "hero2", "slide_ms"].includes(k) ? +el.value : el.value; });
    h.perks = $$("[data-perk]").map(el => el.value); h.show_cats = $("#hCats").checked; h.show_news = $("#hNews").checked;
    readSlides(); h.slides = D.settings.home.slides;
    if (await saveSetting("home", h)) { D.settings.home = h; toast("Page d'accueil enregistrée"); }
    return;
  }
  if (t.id === "slAdd") { readSlides(); D.settings.home.slides.push({ image: D.products[0]?.photos[0] || "", title: "Nouveau", em: "titre", text: "", cta: "Découvrir", link: "new" }); return draw(); }
  if (d.sldel) { readSlides(); D.settings.home.slides.splice(+d.sldel, 1); return draw(); }
  if (d.slimg) { readSlides(); window._slIdx = +d.slimg; $("#slLib").style.display = ""; $("#slLib").scrollIntoView({ behavior: "smooth", block: "center" }); return; }
  if (d.slpick) { readSlides(); D.settings.home.slides[window._slIdx || 0].image = d.slpick; draw(); return toast("Photo choisie — pensez à enregistrer"); }
  if (t.id === "slUp") { uploadKind = "slide:" + (window._slIdx || 0); return $("#fileIn").click(); }
  if (t.id === "mAddItem") { readMenu(); D.settings.header.menu.push({ label: "Nouveau lien", type: "url", value: "" }); return draw(); }
  if (d.midel) { readMenu(); D.settings.header.menu.splice(+d.midel, 1); return draw(); }
  if (d.miup || d.midown) { readMenu(); const m = D.settings.header.menu, i = +(d.miup || d.midown), j = d.miup ? i - 1 : i + 1; [m[i], m[j]] = [m[j], m[i]]; return draw(); }
  if (t.id === "saveHeader") {
    readMenu(); const H = D.settings.header; H.promo_on = $("#hPromoOn").checked; H.search = $("#hSearch").checked;
    const home = { ...D.settings.home, promo: $("#hPromo").value };
    if (await saveSetting("header", H) && await saveSetting("home", home)) { D.settings.home = home; toast("En-tête enregistré"); }
    return;
  }
  if (t.id === "saveFooter") {
    const F = D.settings.footer; F.about = $("#fAbout").value; F.copyright = $("#fCopy").value; F.note = $("#fNote").value;
    $$("[data-fc]").forEach(el => { const [i, k] = el.dataset.fc.split("."); F.columns[+i][k] = el.value; });
    $$("[data-soc]").forEach(el => F.social[el.dataset.soc] = el.value.trim());
    if (await saveSetting("footer", F)) toast("Pied de page enregistré");
    return;
  }
  if (t.id === "upLogo") { uploadKind = "logo"; return $("#fileIn").click(); }
  if (t.id === "resetLogo") { await saveSetting("logo", "assets/img/logo.png"); D.settings.logo = "assets/img/logo.png"; draw(); return toast("Logo d'origine rétabli"); }

  /* Paramètres */
  if (t.id === "saveShop") { const s = { ...D.settings.shop }; $$("[data-shop]").forEach(el => s[el.dataset.shop] = el.value); if (await saveSetting("shop", s)) { D.settings.shop = s; toast("Paramètres enregistrés"); } return; }
  if (t.id === "savePw") { const r = await api("admin_password", { old: $("#pwOld").value, new: $("#pwNew").value }); if (r.error) return toast(r.error, true); $("#pwOld").value = $("#pwNew").value = ""; return toast("Mot de passe changé"); }
  if (t.id === "addAdmin") { const r = await api("admin_add", { name: $("#naName").value, email: $("#naMail").value, password: $("#naPw").value }); if (r.error) return toast(r.error, true); await reload(); draw(); return toast("Administrateur ajouté"); }
  if (d.admdel) { if (!confirm("Retirer cet administrateur ?")) return; await api("admin_remove", { id: d.admdel }); await reload(); draw(); return toast("Administrateur retiré"); }
  if (t.id === "resetDemo") { if (!confirm("Réinitialiser toutes les données de démonstration ?")) return; await api("demo_reset", {}); await reload(); draw(); return toast("Démo réinitialisée"); }
});

/* Interrupteurs et champs à enregistrement immédiat */
document.addEventListener("change", async e => {
  const el = e.target, d = el.dataset;
  if (d.pon) { const r = await api("product_quick", { id: +d.pon, on: el.checked }); if (r.error) return toast(r.error, true); D.products.find(p => p.id === +d.pon).on = el.checked; return toast(el.checked ? "Produit en ligne" : "Produit masqué"); }
  if (d.caton !== undefined) { D.categories[+d.caton].on = el.checked; return; }
  if (d.payon) {
    const P = JSON.parse(JSON.stringify(D.settings.payments)); P[d.payon].on = el.checked;
    if (await saveSetting("payments", P)) { D.settings.payments[d.payon].on = el.checked; toast(`${P[d.payon].name} ${el.checked ? "activé" : "désactivé"}`); }
    return;
  }
  if (d.mi && d.mi.endsWith(".type")) { readMenu(); const m = D.settings.header.menu[+d.mi.split(".")[0]]; m.value = m.type === "cat" ? (D.categories[0] || {}).id || "" : ""; return draw(); }
  if (el.id === "logoTint") { if (await saveSetting("logo_tint", el.checked)) { D.settings.logo_tint = el.checked; toast("Enregistré"); } return; }
});
document.addEventListener("keydown", async e => {
  const el = e.target;
  if (e.key === "Enter" && el.dataset.stock) {
    const r = await api("product_quick", { id: +el.dataset.stock, stock: +el.value });
    if (r.error) return toast(r.error, true);
    D.products.find(p => p.id === +el.dataset.stock).stock = +el.value; toast("Stock mis à jour"); el.blur();
  }
  if (e.key === "Escape") closeDrawer();
});
document.addEventListener("focusout", async e => {
  const el = e.target;
  if (el.dataset && el.dataset.stock && +el.value !== D.products.find(p => p.id === +el.dataset.stock).stock) {
    await api("product_quick", { id: +el.dataset.stock, stock: +el.value });
    D.products.find(p => p.id === +el.dataset.stock).stock = +el.value; toast("Stock mis à jour");
  }
});
$("#drawer").addEventListener("click", e => { if (e.target.id === "drawer") closeDrawer(); });
$("#scrim").addEventListener("click", () => { $("#side").classList.remove("show"); $("#scrim").classList.remove("show"); });
window.addEventListener("hashchange", () => go(location.hash));

function waLink(phone, text) {
  let n = String(phone || "").replace(/\D/g, "");
  if (n.startsWith("00")) n = n.slice(2);
  if (n.length === 10 && n[0] === "0") n = (/^0[67]/.test(n) && /maroc/i.test(window._waCountry || "") ? "212" : "33") + n.slice(1);
  return "https://wa.me/" + n + (text ? "?text=" + encodeURIComponent(text) : "");
}
function waMsg(o) {
  window._waCountry = o.address.country;
  const link = `${D.base}/suivi.php?o=${encodeURIComponent(o.id)}&e=${encodeURIComponent(o.email)}`;
  const first = o.name.split(" ")[0];
  return `Bonjour ${first}, ici ${D.settings.shop.name} 👋 Votre commande ${o.id} : ${(D.statuses[o.status] || [o.status])[0]}.` + (o.tracking ? ` N° de suivi ${o.tracking}.` : "") + (o.payment === "cod" && !o.cod_paid ? ` Montant à régler au livreur : ${om(o, o.total)}.` : "") + ` Suivez votre colis ici : ${link}`;
}
function readSlides() { D.settings.home.slides = D.settings.home.slides || []; $$("[data-sl]").forEach(el => { const [i, k] = el.dataset.sl.split("."); const sl = D.settings.home.slides[+i]; if (sl) sl[k] = el.value; }); }
function readMenu() { $$("[data-mi]").forEach(el => { const [i, k] = el.dataset.mi.split("."); const m = D.settings.header.menu[+i]; if (m) m[k] = el.value; }); }
function readCur() { $$("[data-cur]").forEach(el => { const [i, k] = el.dataset.cur.split("."); const c = D.settings.currencies[+i]; if (!c) return; c[k] = k === "on" ? el.checked : k === "rate" ? +el.value : k === "code" ? el.value.trim().toUpperCase() : el.value; }); }
function readTax() {
  const T = D.settings.tax;
  if ($("#taxIncl")) T.included = $("#taxIncl").checked;
  if ($("#taxDef")) T.default_rate = +$("#taxDef").value;
  $$("[data-tx]").forEach(el => { const [i, k] = el.dataset.tx.split("."); const r = T.rates[+i]; if (!r) return; r[k] = k === "on" ? el.checked : k === "rate" ? +el.value : el.value; });
}

function csv(name, rows) {
  const s = "\ufeff" + rows.map(r => r.map(v => `"${String(v ?? "").replace(/"/g, '""')}"`).join(";")).join("\n");
  const a = document.createElement("a"); a.href = URL.createObjectURL(new Blob([s], { type: "text/csv" })); a.download = name; a.click();
}

(async () => { await reload(); go(location.hash || "#dashboard"); })();

/* ======================= COULEURS & EFFETS ======================= */
let TH = null, thTimer = null, pvMode = "mobile";
function themeEditor() {
  TH = { ...(D.presets[D.settings.template] || {}), ...JSON.parse(JSON.stringify(D.settings.theme || {})) };
  const col = (k, l) => `<div class="f"><label>${l}</label><div class="colin"><input type="color" data-th="${k}" value="${esc(TH[k])}"><input class="hex" data-thx="${k}" value="${esc(TH[k])}" maxlength="7"></div></div>`;
  const rng = (k, l, min, max, unit = "") => `<div class="f"><label>${l} <b class="rv" data-rv="${k}">${TH[k]}${unit}</b></label><input type="range" min="${min}" max="${max}" data-th="${k}" data-unit="${unit}" value="${TH[k]}"></div>`;
  const opt = (k, l, list) => `<div class="f"><label>${l}</label><select data-th="${k}">${list.map(([v, t]) => `<option value="${v}" ${TH[k] === v ? "selected" : ""}>${t}</option>`).join("")}</select></div>`;
  const tog = (k, l) => `<label style="display:flex;gap:10px;align-items:center;cursor:pointer">${sw(TH[k], `data-th="${k}"`)}<b style="font-size:13px">${l}</b></label>`;
  return `<div class="th-wrap">
    <div class="th-form">
      <div class="card th-top"><div><h3>Personnalisation des couleurs</h3><p class="sub" style="margin:0">Désactivée = couleurs d'origine du template « ${esc(D.templates[D.settings.template].name)} ».</p></div>${sw(TH.on, 'data-th="on"')}</div>
      <div class="card"><h3>Couleurs principales</h3><p class="sub">Couleur de marque, fond et texte</p>
        <div class="row3">${col("accent", "Couleur principale")}${col("accent2", "2ᵉ couleur (dégradé)")}<div class="f"><label>Dégradé</label><div style="height:40px;display:flex;align-items:center">${tog("grad", "Dégradé 2 couleurs")}</div></div></div>
        <div class="row3">${col("bg", "Fond du site")}${col("surface", "Fond des cartes")}${col("ink", "Texte")}</div></div>
      <div class="card"><h3>En-tête vitré & bandeaux</h3><p class="sub">Transparence et effet verre dépoli de l'en-tête</p>
        <div class="row3">${col("head_bg", "Couleur de l'en-tête")}${rng("head_alpha", "Opacité", 0, 100, " %")}${rng("blur", "Flou (verre)", 0, 40, " px")}</div>
        <div class="row">${col("promo_bg", "Bandeau promo — fond")}${col("promo_ink", "Bandeau promo — texte")}</div>
        <div class="row">${col("foot_bg", "Pied de page — fond")}${col("foot_ink", "Pied de page — texte")}</div></div>
      <div class="card"><h3>Boutons & formes</h3>
        <div class="row3">${opt("btn", "Style des boutons", [["gloss", "Brillant (laqué)"], ["glass", "Verre transparent"], ["gradient", "Dégradé"], ["solid", "Plein"], ["outline", "Contour fin"]])}${rng("btn_radius", "Arrondi des boutons", 0, 40, " px")}${rng("radius", "Arrondi des cartes", 0, 32, " px")}</div>
        <div class="row">${opt("font", "Typographie", Object.entries(D.fonts))}<div class="f"><label>Cartes produits</label><div style="height:40px;display:flex;align-items:center">${tog("card_glass", "Cartes en verre dépoli")}</div></div></div></div>
      <div class="card"><h3>Diaporama</h3><p class="sub">Légende sur les photos du bandeau</p>
        <div class="row3">${opt("cap", "Style de la légende", [["glass", "Verre dépoli"], ["solid", "Opaque"], ["gradient", "Verre coloré (dégradé)"], ["none", "Texte seul"]])}${col("cap_bg", "Couleur de la légende")}${col("cap_ink", "Texte de la légende")}</div>
        <div class="row3">${rng("cap_alpha", "Opacité de la légende", 0, 100, " %")}${rng("cap_blur", "Flou de la légende", 0, 40, " px")}${rng("overlay", "Assombrir la photo", 0, 80, " %")}</div>
        <div class="row3">${rng("slider_h", "Hauteur (ordinateur)", 40, 95, " %")}${opt("mobile", "Sur mobile", [["below", "Texte sous la photo (conseillé)"], ["over", "Texte sur la photo"]])}${rng("mobile_ratio", "Hauteur photo (mobile)", 70, 150, " %")}</div></div>
      <div class="savebar" style="position:sticky;bottom:0;background:var(--bg);padding:12px 0"><button class="btn sec" id="thReset">Couleurs du template</button><button class="btn" id="thSave">${I.save} Enregistrer les couleurs</button></div>
    </div>
    <div class="th-pv"><div class="card" style="padding:12px"><div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px"><b style="font-size:13px">Aperçu en direct</b>
      <div class="seg"><button data-pvm="mobile" class="${pvMode === "mobile" ? "on" : ""}">Mobile</button><button data-pvm="desktop" class="${pvMode === "desktop" ? "on" : ""}">Ordinateur</button></div></div>
      <div class="pvbox ${pvMode}"><iframe id="thFrame" src="./?pv=${Date.now()}" title="Aperçu"></iframe></div>
      <p class="muted" style="font-size:11px;margin-top:8px">L'aperçu n'est visible que par vous tant que vous n'enregistrez pas.</p></div></div>
  </div>`;
}
async function thPreview() {
  const fr = $("#thFrame"); if (!fr) return;
  const r = await api("theme_preview", { value: TH }); if (r.error) return;
  const doc = fr.contentDocument; if (!doc || !doc.getElementById("themeCss")) return;
  if (!TH.on) { // revenir au template : on recharge la feuille sans couleurs
    doc.getElementById("themeCss").textContent = r.css;
  } else doc.getElementById("themeCss").textContent = r.css;
  (r.fonts || []).forEach(f => { const h = "https://cdn.jsdelivr.net/npm/" + f; if (!doc.querySelector(`link[href="${h}"]`)) { const l = doc.createElement("link"); l.rel = "stylesheet"; l.href = h; doc.head.appendChild(l); } });
  const sl = doc.getElementById("slider"); if (sl) { sl.classList.remove("m-below", "m-over"); sl.classList.add("m-" + r.mobile); }
}
function thQueue() { clearTimeout(thTimer); thTimer = setTimeout(thPreview, 180); }
function thSet(k, v) {
  const num = ["head_alpha", "blur", "radius", "btn_radius", "cap_alpha", "cap_blur", "overlay", "slider_h", "mobile_ratio"];
  TH[k] = num.includes(k) ? +v : v;
  if (k !== "on" && !TH.on) { TH.on = true; const t = $('[data-th="on"]'); if (t) t.checked = true; }
  const rv = $(`[data-rv="${k}"]`); if (rv) rv.textContent = v + ($(`[data-th="${k}"]`)?.dataset.unit || "");
  thQueue();
}
document.addEventListener("input", e => {
  const el = e.target;
  if (el.dataset.th !== undefined && el.type !== "checkbox") { const k = el.dataset.th; thSet(k, el.value); const x = $(`[data-thx="${k}"]`); if (x) x.value = el.value; }
  if (el.dataset.thx !== undefined && /^#[0-9a-f]{6}$/i.test(el.value)) { const k = el.dataset.thx; $(`[data-th="${k}"]`).value = el.value; thSet(k, el.value.toLowerCase()); }
});
document.addEventListener("change", e => {
  const el = e.target;
  if (el.dataset.th !== undefined && el.type === "checkbox") { TH[el.dataset.th] = el.checked; if (el.dataset.th !== "on" && !TH.on) { TH.on = true; $('[data-th="on"]').checked = true; } thQueue(); }
});
document.addEventListener("load", e => { if (e.target.id === "thFrame") thPreview(); }, true);
document.addEventListener("click", async e => {
  const b = e.target.closest("button"); if (!b) return;
  if (b.id === "thSave") { if (await saveSetting("theme", TH)) { D.settings.theme = { ...TH }; toast(TH.on ? "Couleurs enregistrées — visibles par tous les visiteurs" : "Couleurs d'origine du template"); } }
  if (b.id === "thReset") { D.settings.theme = { ...D.settings.theme, ...(D.presets[D.settings.template] || {}), on: false }; draw(); toast("Couleurs du template rechargées (pensez à enregistrer)"); }
  if (b.dataset.pvm) { pvMode = b.dataset.pvm; $$("[data-pvm]").forEach(x => x.classList.toggle("on", x === b)); const box = $(".pvbox"); box.className = "pvbox " + pvMode; }
});

/* ======================= ÉTIQUETTES & NOUVELLES COMMANDES ======================= */
document.addEventListener("click", e => {
  const a = e.target.closest("[data-labels]"); if (!a) return;
  e.stopPropagation();
  const ids = a.dataset.labels;
  setTimeout(async () => { await reload(); draw(); }, 2500); // l'étiquette est marquée « imprimée »
}, true);
let lastSeen = null;
async function pollOrders() {
  if (document.hidden) return;
  const r = await api("orders_poll"); if (!r || r.error) return;
  if (lastSeen === null) { lastSeen = r.latest; return; }
  if (r.latest && r.latest !== lastSeen) {
    const fresh = r.ids.slice(0, r.ids.indexOf(lastSeen) < 0 ? r.ids.length : r.ids.indexOf(lastSeen));
    lastSeen = r.latest;
    await reload(); draw();
    newOrderAlert(fresh);
  }
}
function newOrderAlert(ids) {
  if (!ids.length) return;
  try { const c = new (window.AudioContext || window.webkitAudioContext)(); [0, .18].forEach(t => { const o = c.createOscillator(), g = c.createGain(); o.frequency.value = 880; g.gain.value = .08; o.connect(g); g.connect(c.destination); o.start(c.currentTime + t); o.stop(c.currentTime + t + .12); }); } catch (e) {}
  let box = $("#newOrd");
  if (!box) { box = document.createElement("div"); box.id = "newOrd"; document.body.appendChild(box); }
  const o = D.orders.find(x => x.id === ids[0]);
  box.innerHTML = `<div><b>🛍 ${ids.length > 1 ? ids.length + " nouvelles commandes" : "Nouvelle commande " + esc(ids[0])}</b><small>${o ? esc(o.name) + " · " + esc(o.address.city) + " · " + om(o, o.total) : ""}</small></div>
    <a class="btn sm" href="${labelUrl(ids.join(","))}" target="_blank" data-labels="${esc(ids.join(","))}">🖨 Imprimer l'étiquette</a><button class="btn sec sm" id="newOrdX">✕</button>`;
  box.className = "show";
}
document.addEventListener("click", e => { if (e.target.id === "newOrdX" || e.target.closest("#newOrd [data-labels]")) { const b = $("#newOrd"); if (b) b.className = ""; } });
setInterval(pollOrders, 20000); pollOrders();
