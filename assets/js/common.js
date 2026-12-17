/* Pinky store — fonctions communes : panier, favoris, tiroirs, toast, API */
const S = window.STORE;
const $ = s => document.querySelector(s);
const $$ = s => [...document.querySelectorAll(s)];
/* Devises : les prix du catalogue sont en euros, affichés dans la devise choisie */
const CURS = (window.STORE.settings.currencies || [{ code: "EUR", rate: 1, symbol: "€" }]);
let CUR = CURS[0];
try { const saved = localStorage.getItem("pinky_cur"); CUR = CURS.find(c => c.code === saved) || CURS[0]; } catch (e) {}
const fmtCur = (n, code) => { try { return new Intl.NumberFormat("fr-FR", { style: "currency", currency: code || "EUR" }).format(+n || 0); } catch (e) { return (+n || 0).toFixed(2) + " " + code; } };
const eur = n => fmtCur((+n || 0) * CUR.rate, CUR.code);
function setCurrency(code) { const c = CURS.find(x => x.code === code); if (!c) return; CUR = c; try { localStorage.setItem("pinky_cur", code); } catch (e) {} }
const esc = s => String(s ?? "").replace(/[&<>"']/g, c => ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" }[c]));
const byId = id => S.products.find(p => p.id === id);
const FREE_SHIP = S.settings.free_from;
const SHIP_COST = (S.settings.carriers[0] || { price: 0 }).price;

async function api(action, data) {
  const opt = data === undefined ? {} : { method: "POST", headers: { "Content-Type": "application/json", "X-CSRF": S.csrf }, body: JSON.stringify(data) };
  const r = await fetch("api.php?a=" + action, { credentials: "same-origin", ...opt });
  let j = {};
  try { j = await r.json(); } catch (e) { j = { error: "Erreur réseau, réessayez." }; }
  if (!r.ok && !j.error) j.error = "Erreur " + r.status;
  return j;
}

const IC = {
  heart: `<svg fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M12 20s-7-4.4-7-10a4 4 0 0 1 7-2.6A4 4 0 0 1 19 10c0 5.6-7 10-7 10z"/></svg>`,
  prev: `<svg fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path d="M15 5l-7 7 7 7"/></svg>`,
  next: `<svg fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path d="M9 5l7 7-7 7"/></svg>`,
  x: `<svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M6 6l12 12M18 6 6 18"/></svg>`,
  bag: `<svg fill="none" stroke="currentColor" stroke-width="1.4" viewBox="0 0 24 24"><path d="M5 8h14l-1 12H6L5 8z"/><path d="M9 8V6a3 3 0 0 1 6 0v2"/></svg>`,
  lock: `<svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><rect x="4" y="10" width="16" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/></svg>`,
};
const pic = (src, eager) => `<div class="ph"><img src="${esc(src)}" alt="" ${eager ? "" : 'loading="lazy"'} decoding="async"></div>`;
const pct = p => p.old ? Math.round((1 - p.price / p.old) * 100) : 0;
const priceHTML = p => `<div class="price"><span class="now ${p.old ? "red" : ""}">${eur(p.price)}</span>${p.old ? `<span class="old">${eur(p.old)}</span><span style="color:var(--sale);font-size:13px">−${pct(p)} %</span>` : ""}</div>`;

function watchImages(root = document) {
  root.querySelectorAll(".ph img").forEach(im => {
    const box = im.parentElement;
    if (box.dataset.w) return; box.dataset.w = 1;
    const ok = () => box.classList.add("loaded"), ko = () => box.classList.add("failed");
    if (im.complete && im.naturalWidth) ok(); else { im.addEventListener("load", ok); im.addEventListener("error", ko); }
  });
}

/* ---------- État partagé ---------- */
let cart = [], favs = new Set();
try {
  cart = (JSON.parse(localStorage.getItem("pinky_cart")) || []).filter(l => byId(l.id));
  favs = new Set(JSON.parse(localStorage.getItem("pinky_favs")) || []);
} catch (e) {}
const save = () => { try { localStorage.setItem("pinky_cart", JSON.stringify(cart)); localStorage.setItem("pinky_favs", JSON.stringify([...favs])); } catch (e) {} };

function addToCart(id, size, color) {
  id = +id; size = String(size ?? ""); color = String(color ?? "");
  const line = cart.find(l => +l.id === id && String(l.size) === size && String(l.color) === color);
  line ? line.qty++ : cart.push({ id, size, color, qty: 1 });
  save(); updateCart();
  const p = byId(id);
  toast("Ajouté au panier", true, p ? p.photos[0] : "", p ? p.name : "");
}
/* fusionne les lignes identiques déjà présentes dans un ancien panier */
cart = cart.reduce((acc, l) => { const k = acc.find(x => +x.id === +l.id && String(x.size) === String(l.size) && String(x.color) === String(l.color)); k ? k.qty += l.qty : acc.push({ ...l, id: +l.id }); return acc; }, []);

function updateCart() {
  const count = cart.reduce((s, l) => s + l.qty, 0);
  const sub = cart.reduce((s, l) => s + byId(l.id).price * l.qty, 0);
  const saved = cart.reduce((s, l) => { const p = byId(l.id); return s + (p.old ? (p.old - p.price) * l.qty : 0); }, 0);
  const ship = sub === 0 || sub >= FREE_SHIP ? 0 : SHIP_COST;
  $("#cartCount").textContent = count; $("#cartCount").classList.toggle("show", count > 0);
  $("#favCount").textContent = favs.size; $("#favCount").classList.toggle("show", favs.size > 0);
  $("#dCount").textContent = count ? `(${count})` : "";
  const left = FREE_SHIP - sub;
  $("#ship").innerHTML = (left > 0 ? `Plus que <strong>${eur(left)}</strong> pour la livraison gratuite`
    : `<strong style="color:var(--ok)">✓ Livraison gratuite</strong> débloquée`) +
    `<div class="bar"><i style="width:${Math.min(100, sub / FREE_SHIP * 100)}%"></i></div>`;
  if (!cart.length) {
    $("#dBody").innerHTML = `<div class="d-empty">${IC.bag}<p><strong style="color:var(--ink)">Votre panier est vide</strong></p><p>Découvrez nos nouveautés de la saison.</p></div>`;
    $("#dFoot").innerHTML = `<button class="btn full" data-close>Continuer mes achats</button>`;
    return;
  }
  $("#dBody").innerHTML = cart.map((l, i) => {
    const p = byId(l.id);
    return `<div class="line">${pic(p.photos[0], true)}
      <div>
        <div class="top"><div><div class="brand">${esc(p.brand)}</div><div class="name" style="white-space:normal;margin:0">${esc(p.name)}</div></div>
          <div style="text-align:right;font-weight:600;white-space:nowrap">${eur(p.price * l.qty)}</div></div>
        <div class="meta">${esc(l.color)} · Taille ${esc(l.size)}${p.old ? ` · <span style="color:var(--sale)">−${pct(p)} %</span>` : ""}</div>
        <div class="row">
          <div class="qty"><button data-dec="${i}" aria-label="Moins">−</button><span>${l.qty}</span><button data-inc="${i}" aria-label="Plus">+</button></div>
          <button class="remove" data-del="${i}">Supprimer</button>
        </div>
      </div></div>`;
  }).join("");
  watchImages($("#dBody"));
  const brands = [];
  S.settings.payments.forEach(m => { if (m.id === "card") brands.push(...(m.brands || []).map(b => b.toUpperCase())); else if (m.id === "paypal") brands.push("PAYPAL"); else if (m.id === "wallets") brands.push("APPLE PAY", "GOOGLE PAY"); });
  $("#dFoot").innerHTML = `
    <div class="sum"><span>Sous-total</span><span>${eur(sub)}</span></div>
    ${saved ? `<div class="sum" style="color:var(--sale)"><span>Vos économies</span><span>−${eur(saved)}</span></div>` : ""}
    <div class="sum"><span>Livraison estimée</span><span>${ship ? eur(ship) : "Gratuite"}</span></div>
    <div class="sum total"><span>Total<small>${S.settings.tax.included ? "TVA incluse" : "hors taxes"}</small></span><span>${eur(sub + ship)}</span></div>
    <a class="btn full" href="checkout.php">${IC.lock.replace("<svg", '<svg width="16"')} Commander en toute sécurité</a>
    <div class="pay">${brands.map(b => `<span>${b}</span>`).join("")}</div>`;
}

/* ---------- Tiroirs & toast ---------- */
function openPanel(which) {
  ["#drawer", "#mnav", "#modal"].forEach(s => $(s) && $(s).classList.remove("show"));
  const el = $(which === "cart" ? "#drawer" : which === "menu" ? "#mnav" : "#modal");
  el.classList.add("show");
  $("#overlay").classList.add("show"); document.body.style.overflow = "hidden";
}
function closeAll() {
  ["#drawer", "#mnav", "#modal"].forEach(s => $(s) && $(s).classList.remove("show"));
  $("#overlay").classList.remove("show"); document.body.style.overflow = "";
}
let tt;
function toast(msg, withCart, img, sub) {
  const t = $("#toast");
  $("#toastMsg").innerHTML = `${img ? `<img src="${esc(img)}" alt="">` : withCart ? "" : ""}<span><b>${esc(msg)}</b>${sub ? `<small>${esc(sub)}</small>` : ""}</span>`;
  $("#toastBtn").style.display = withCart ? "" : "none";
  t.classList.toggle("ok", !!withCart);
  t.classList.add("show");
  clearTimeout(tt); tt = setTimeout(() => t.classList.remove("show"), withCart ? 2400 : 2800);
}

document.addEventListener("click", e => {
  const t = e.target.closest("button, a");
  if (!t) return;
  if (t.matches("[data-close]")) return closeAll();
  if (t.dataset.inc) { cart[+t.dataset.inc].qty++; save(); return updateCart(); }
  if (t.dataset.dec) { const l = cart[+t.dataset.dec]; l.qty > 1 ? l.qty-- : cart.splice(+t.dataset.dec, 1); save(); return updateCart(); }
  if (t.dataset.del) { cart.splice(+t.dataset.del, 1); save(); return updateCart(); }
  if (t.id === "openCart" || t.id === "toastBtn") { $("#toast").classList.remove("show"); return openPanel("cart"); }
  if (t.id === "burger") return openPanel("menu");
  if (t.id === "favBtn") { if (typeof showFavs === "function") showFavs(); else location.href = "./#favoris"; return; }
});
$("#overlay").addEventListener("click", closeAll);
document.addEventListener("keydown", e => { if (e.key === "Escape" && !($("#lightbox") && $("#lightbox").classList.contains("show"))) closeAll(); });
["curSel", "curSelM"].forEach(id => { const el = document.getElementById(id); if (el) { el.value = CUR.code; el.addEventListener("change", () => { setCurrency(el.value); location.reload(); }); } });
document.getElementById("logoutBtn")?.addEventListener("click", async () => { await api("logout", {}); location.href = "./"; });
updateCart(); watchImages();
