/* Pinky store — page boutique : grille, filtres, fiche produit, galerie, diaporama */
const CATS = S.settings.categories;
const SLIDE_MS = +S.settings.home.slide_ms || 2000;
let filter = "all", sortBy = "pop", query = "";

function renderCats() {
  $("#cats").innerHTML = CATS.map(c => `<div class="cat" data-cat="${esc(c.id)}">${pic(c.image, true)}<b>${esc(c.name)}</b></div>`).join("");
  $("#chips").innerHTML = [["all", "Tout"], ...CATS.map(c => [c.id, c.name]), ["promo", "En promo"]]
    .map(([v, l]) => `<button class="chip" data-chip="${esc(v)}">${esc(l)}</button>`).join("");
  watchImages($("#cats"));
}

function render() {
  const list = S.products.filter(p => !p.hidden &&
      (filter === "all" || (filter === "promo" ? p.old : filter === "new" ? p.isNew : filter === "fav" ? favs.has(p.id) : p.cat === filter)) &&
      (p.name + " " + p.brand + " " + p.cat).toLowerCase().includes(query))
    .sort((a, b) => sortBy === "asc" ? a.price - b.price : sortBy === "desc" ? b.price - a.price
      : sortBy === "new" ? (b.isNew - a.isNew) || (b.pop - a.pop) : b.pop - a.pop);
  $("#listTitle").textContent = filter === "fav" ? "Mes favoris" : filter === "new" ? "Nouveautés" : filter === "promo" ? "Soldes" : (CATS.find(c => c.id === filter) || {}).name || S.settings.home.list_title || "Sélection";
  $("#resCount").textContent = `${list.length} article${list.length > 1 ? "s" : ""}`;
  $$(".chip").forEach(c => c.classList.toggle("on", c.dataset.chip === filter));
  $$(".cat").forEach(c => c.classList.toggle("on", c.dataset.cat === filter));
  $("#grid").innerHTML = list.length ? list.map((p, i) => `
    <article class="card" data-id="${p.id}">
      <div class="media">
        <div class="track">${p.photos.map((src, j) => pic(src, i < 8 && j === 0)).join("")}</div>
        ${p.old ? `<span class="tag sale">−${pct(p)} %</span>` : p.isNew ? `<span class="tag">Nouveau</span>` : ""}
        <button class="fav ${favs.has(p.id) ? "on" : ""}" data-fav="${p.id}" aria-label="Favoris">${IC.heart}</button>
        <button class="arrow prev" data-slide="-1" aria-label="Photo précédente">${IC.prev}</button>
        <button class="arrow next" data-slide="1" aria-label="Photo suivante">${IC.next}</button>
        <div class="dots">${p.photos.map((_, j) => `<i class="${j ? "" : "on"}"></i>`).join("")}</div>
      </div>
      <div class="info">
        <div class="brand">${esc(p.brand)}</div>
        <div class="name">${esc(p.name)}</div>
        ${priceHTML(p)}
        <div class="swatches">${p.colors.map(c => `<i style="background:${esc(c[1])}" title="${esc(c[0])}"></i>`).join("")}
          <small>${p.photos.length} photos</small></div>
      </div>
    </article>`).join("") : `<div class="empty">${filter === "fav" ? "Aucun favori pour l'instant : touchez le ♥ d'un article." : "Aucun article ne correspond à votre recherche."}</div>`;
  $$("#grid .track").forEach(t => { bindTrack(t); autoPlay(t); });
  watchImages($("#grid"));
}
function showFavs() { filter = "fav"; render(); $("#shop").scrollIntoView({ behavior: "smooth" }); }

/* ---------- Défilement des photos ---------- */
function bindTrack(track, onChange) {
  const dots = track.parentElement.querySelectorAll(".dots i");
  let t;
  track.addEventListener("scroll", () => {
    clearTimeout(t);
    t = setTimeout(() => {
      const i = Math.round(track.scrollLeft / track.clientWidth);
      dots.forEach((d, j) => d.classList.toggle("on", j === i));
      if (typeof onChange === "function") onChange(i);
    }, 60);
  }, { passive: true });
}
const goTo = (track, i) => { const n = track.children.length; i = (i + n) % n; track.scrollTo({ left: i * track.clientWidth }); return i; };
const curIdx = track => Math.round(track.scrollLeft / track.clientWidth);

const visible = new Set();
const io = new IntersectionObserver(es => es.forEach(e => e.isIntersecting ? visible.add(e.target) : visible.delete(e.target)), { threshold: 0.5 });
const hold = (t, ms) => { t._holdUntil = Date.now() + ms; };
function autoPlay(track) {
  if (track._auto) return; track._auto = true;
  io.observe(track);
  const box = track.closest(".media, .stage");
  box.addEventListener("mouseenter", () => { track._hover = true; });
  box.addEventListener("mouseleave", () => { track._hover = false; });
  ["touchstart", "pointerdown", "wheel"].forEach(ev => box.addEventListener(ev, () => hold(track, 6000), { passive: true }));
  box.addEventListener("click", () => hold(track, 6000));
}
if (SLIDE_MS > 0) setInterval(() => {
  if (document.hidden || $("#lightbox").classList.contains("show")) return;
  const now = Date.now();
  visible.forEach(t => {
    if (!t.isConnected) { visible.delete(t); return; }
    if (t._hover || (t._holdUntil || 0) > now || t.children.length < 2) return;
    goTo(t, curIdx(t) + 1);
  });
}, SLIDE_MS);

/* ---------- Fiche produit ---------- */
let cur = null, mSize = null, mColor = null;
function openProduct(id) {
  const p = byId(id); if (!p) return;
  cur = p; mSize = p.sizes.length === 1 ? p.sizes[0] : null; mColor = p.colors[0][0];
  const low = p.stock > 0 && p.stock <= 3;
  $("#mBox").innerHTML = `
    <button class="close" data-close aria-label="Fermer">${IC.x}</button>
    <div class="gal">
      <div class="thumbs">${p.photos.map((src, j) => `<button class="${j ? "" : "on"}" data-thumb="${j}" aria-label="Photo ${j + 1}">${pic(src, true)}</button>`).join("")}</div>
      <div class="stage">
        <div class="track" id="mTrack">${p.photos.map((src, j) => pic(src, j < 2)).join("")}</div>
        ${p.old ? `<span class="tag sale">−${pct(p)} %</span>` : p.isNew ? `<span class="tag">Nouveau</span>` : ""}
        <button class="arrow prev" data-mslide="-1" aria-label="Photo précédente">${IC.prev}</button>
        <button class="arrow next" data-mslide="1" aria-label="Photo suivante">${IC.next}</button>
        <span class="counter" id="mCounter">1 / ${p.photos.length}</span>
        <div class="dots">${p.photos.map((_, j) => `<i class="${j ? "" : "on"}"></i>`).join("")}</div>
      </div>
    </div>
    <div class="ptxt">
      <div class="brand">${esc(p.brand)}</div>
      <h3>${esc(p.name)}</h3>
      ${priceHTML(p)}
      <div class="vat">TVA incluse · Livraison gratuite dès ${FREE_SHIP} €${p.stock === 0 ? ' · <b style="color:var(--sale)">Rupture de stock</b>' : low ? ` · <b style="color:var(--sale)">Plus que ${p.stock} en stock</b>` : ""}</div>
      <div class="label"><span>Couleur : <em id="mColorName">${esc(mColor)}</em></span></div>
      <div class="colors">${p.colors.map((c, j) => `<button class="${j ? "" : "on"}" data-color="${esc(c[0])}" style="background:${esc(c[1])}" aria-label="${esc(c[0])}"></button>`).join("")}</div>
      <div class="label"><span>Taille</span><a href="#">Guide des tailles</a></div>
      <div class="sizes">${p.sizes.map(s => `<button class="size ${mSize === s ? "on" : ""}" data-msize="${esc(s)}" ${p.out.includes(s) ? "disabled" : ""}>${esc(s)}</button>`).join("")}</div>
      <div class="err" id="mErr"></div>
      <div class="acts">
        <button class="btn" id="mAdd" ${p.stock === 0 ? "disabled" : ""}>${p.stock === 0 ? "Bientôt de retour" : "Ajouter au panier"}</button>
        <button class="fav ${favs.has(p.id) ? "on" : ""}" data-fav="${p.id}" aria-label="Favoris">${IC.heart}</button>
      </div>
      <details open><summary>Description</summary><p>${esc(p.desc)}</p></details>
      <details><summary>Composition & entretien</summary><ul>${p.comp.map(c => `<li>${esc(c)}</li>`).join("")}</ul></details>
      <details><summary>Livraison & retours</summary><p>${S.settings.carriers.map(c => `${esc(c.name)} (${esc(c.delay)}) : ${c.price ? eur(c.price) : "offert"}`).join(" · ")}. Livraison standard offerte dès ${FREE_SHIP} €. Retour gratuit sous 100 jours.</p></details>
    </div>`;
  const track = $("#mTrack");
  bindTrack(track, i => { $("#mCounter").textContent = `${i + 1} / ${p.photos.length}`; $$("[data-thumb]").forEach((b, j) => b.classList.toggle("on", j === i)); });
  autoPlay(track);
  watchImages($("#mBox"));
  $("#mBox").scrollTop = 0;
  openPanel("modal");
}

let lbIdx = 0;
function openLightbox(i) { lbIdx = i; $("#lightbox").classList.add("show"); drawLightbox(); }
function drawLightbox() {
  const n = cur.photos.length; lbIdx = (lbIdx + n) % n;
  $("#lbCount").textContent = `${cur.name} — ${lbIdx + 1} / ${n}`;
  $("#lbStage").innerHTML = pic(cur.photos[lbIdx], true) +
    `<button class="arrow prev" data-lb="-1" aria-label="Précédente">${IC.prev}</button><button class="arrow next" data-lb="1" aria-label="Suivante">${IC.next}</button>`;
  watchImages($("#lbStage"));
}

document.addEventListener("click", e => {
  const t = e.target.closest("button, .card, .cat, [data-open], a[data-goto]");
  if (!t) return;
  if (t.dataset.goto) { e.preventDefault(); filter = t.dataset.goto; closeAll(); render(); $("#shop").scrollIntoView({ behavior: "smooth" }); return; }
  if (t.id === "lbClose") return $("#lightbox").classList.remove("show");
  if (t.dataset.lb) { lbIdx += +t.dataset.lb; return drawLightbox(); }
  if (t.dataset.fav) {
    e.stopPropagation(); const id = +t.dataset.fav;
    favs.has(id) ? favs.delete(id) : favs.add(id);
    $$(`[data-fav="${id}"]`).forEach(b => b.classList.toggle("on", favs.has(id)));
    save(); updateCart(); toast(favs.has(id) ? "Ajouté à vos favoris ♥" : "Retiré de vos favoris");
    if (filter === "fav") render();
    return;
  }
  if (t.dataset.slide) { e.stopPropagation(); const tr = t.closest(".media").querySelector(".track"); goTo(tr, curIdx(tr) + +t.dataset.slide); return; }
  if (t.dataset.mslide) { const tr = $("#mTrack"); goTo(tr, curIdx(tr) + +t.dataset.mslide); return; }
  if (t.dataset.thumb) { goTo($("#mTrack"), +t.dataset.thumb); return; }
  if (t.dataset.color) { mColor = t.dataset.color; $("#mColorName").textContent = mColor; $$("[data-color]").forEach(b => b.classList.toggle("on", b === t)); return; }
  if (t.dataset.msize) { mSize = t.dataset.msize; $("#mErr").textContent = ""; $$("[data-msize]").forEach(b => b.classList.toggle("on", b === t)); return; }
  if (t.id === "mAdd") {
    if (!mSize) { $("#mErr").textContent = "Veuillez choisir une taille."; return; }
    addToCart(cur.id, mSize, mColor); closeAll(); return;
  }
  if (t.dataset.chip) { filter = t.dataset.chip; return render(); }
  if (t.matches(".cat")) { filter = filter === t.dataset.cat ? "all" : t.dataset.cat; render(); $("#shop").scrollIntoView({ behavior: "smooth" }); return; }
  if (t.dataset.open) return openProduct(+t.dataset.open);
  if (t.matches(".card")) return openProduct(+t.dataset.id);
});
document.addEventListener("click", e => { const ph = e.target.closest("#mTrack .ph"); if (ph) openLightbox([...ph.parentElement.children].indexOf(ph)); });
document.addEventListener("keydown", e => {
  const lb = $("#lightbox").classList.contains("show");
  if (e.key === "Escape" && lb) return $("#lightbox").classList.remove("show");
  if (lb && (e.key === "ArrowRight" || e.key === "ArrowLeft")) { lbIdx += e.key === "ArrowRight" ? 1 : -1; return drawLightbox(); }
  if ($("#modal").classList.contains("show") && (e.key === "ArrowRight" || e.key === "ArrowLeft")) { const tr = $("#mTrack"); goTo(tr, curIdx(tr) + (e.key === "ArrowRight" ? 1 : -1)); }
});
$("#sort").addEventListener("change", e => { sortBy = e.target.value; render(); });
$("#q").addEventListener("input", e => { query = e.target.value.trim().toLowerCase(); render(); });
$("#newsForm")?.addEventListener("submit", async e => {
  e.preventDefault();
  const r = await api("newsletter", { email: e.target.email.value });
  if (r.error) return toast(r.error);
  e.target.reset(); toast("Merci ! Votre code −10 % : BIENVENUE10");
});

renderCats();
if (location.hash === "#favoris") filter = "fav";
const fq = new URLSearchParams(location.search).get("f");
if (fq) filter = fq;
const qp = new URLSearchParams(location.search).get("p");
render();
if (qp) openProduct(+qp);

/* ---------- Diaporama du bandeau (templates avec slider) ---------- */
(() => {
  const tr = $("#sTrack"); if (!tr || tr.children.length < 2) return;
  const n = tr.children.length, dots = $$("[data-sd]");
  let i = 0, holdUntil = 0;
  const show = k => { i = (k + n) % n; tr.scrollTo({ left: i * tr.clientWidth, behavior: "smooth" }); };
  tr.addEventListener("scroll", () => { const k = Math.round(tr.scrollLeft / tr.clientWidth); if (k !== i) i = k; dots.forEach((d, j) => d.classList.toggle("on", j === i)); }, { passive: true });
  $$("[data-s]").forEach(b => b.addEventListener("click", () => { holdUntil = Date.now() + 8000; show(i + +b.dataset.s); }));
  dots.forEach(d => d.addEventListener("click", () => { holdUntil = Date.now() + 8000; show(+d.dataset.sd); }));
  ["touchstart", "pointerdown"].forEach(ev => tr.addEventListener(ev, () => holdUntil = Date.now() + 8000, { passive: true }));
  setInterval(() => { if (!document.hidden && Date.now() > holdUntil) show(i + 1); }, 4500);
})();
