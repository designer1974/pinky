'use strict';
{
const $=i=>document.getElementById(i),all=s=>[...document.querySelectorAll(s)];
let ar=false;const L=(f,a)=>ar?a:f;
/* ===== DONNÉES : envoyées par Laravel (App\Services\Boutique::donnees) ===== */
const D=JSON.parse($('donnees').textContent),FREE=D.gratuit,PROMO=D.promo,WHATSAPP=D.whatsapp,ZONES=D.zones,GR=D.unites.g;
const ok=p=>p.av,photo=p=>p.ph.length>0;
const un=p=>!ar&&p.s===1?p.u[0].replace(/s\b/g,''):t(p.u);
const P=D.produits.map(p=>({...p,u:D.unites[p.u]})).sort((a,b)=>ok(b)-ok(a)||photo(b)-photo(a));
const NOUV=P.filter(p=>p.nv).map(p=>p.id);
const CATS=[['','Tous les produits','كل المنتجات'],['new','Nouveautés','جديدنا'],...D.categories];
const R=D.regions,V=R.flatMap(r=>r.v);
const CSRF=document.querySelector('meta[name=csrf-token]').content;
const envoyer=(url,d)=>fetch(url,{method:'POST',headers:{'Content-Type':'application/json',Accept:'application/json','X-CSRF-TOKEN':CSRF},body:JSON.stringify(d)});
/* Code-barres UPC-A dessiné à partir du numéro d'origine */
function upc(n){const A=['0001101','0011001','0010011','0111101','0100011','0110001','0101111','0111011','0110111','0001011'],b='101'+[...n].map((d,i)=>(i===6?'01010':'')+(i<6?A[d]:A[d].replace(/./g,x=>1-x))).join('')+'101';return`<svg class="upc" viewBox="0 0 113 46" role="img" aria-label="${n}"><path fill="#fff" d="M0 0h113v46H0z"/><path fill="#000" d="${[...b].map((x,i)=>x==='1'?`M${i+9} 3h1v32h-1z`:'').join('')}"/><text x="56.5" y="44" font-size="9" text-anchor="middle" letter-spacing=".6">${n}</text></svg>`}
/* ===== ÉTAT ===== */
let S={cart:[],city:'',promo:false,lang:'fr'};
try{S={...S,...JSON.parse(localStorage.getItem('warqa')||'{}')}}catch(e){}
const save=()=>{try{localStorage.setItem('warqa',JSON.stringify(S))}catch(e){}};
const by=id=>P.find(p=>p.id===id),t=a=>a[ar?1:0];
S.alerts=S.alerts||[];S.cart=S.cart.filter(l=>by(l.id)&&ok(by(l.id))&&by(l.id).f.some(f=>f[0]===l.c)&&l.q>0);
ar=S.lang==='ar';let cat='',sel={},view={g:0,q:1},timer;
P.forEach(p=>sel[p.id]=p.f[0][0]);
const nf=(n,d=0)=>n.toLocaleString('fr-FR',{minimumFractionDigits:d,maximumFractionDigits:d});
const M=(n,d)=>'<bdi>'+nf(n,d)+' '+L('DH','درهم')+'</bdi>';
const F=(p,c)=>p.f.find(f=>f[0]===c),srv=(p,c)=>p.s?Math.round(c/p.s):0,cpd=(p,f)=>f[1]/f[0];
/* Coût et nombre de portions, si le fabricant précise la portion */
const cps=(p,f)=>srv(p,f[0])?M(f[1]/srv(p,f[0]),2)+' '+L('/ portion','/ حصة'):'';
/* Emplacement vide tant que la vraie photo n'est pas chargée */
function art(){return'data:image/svg+xml,'+encodeURIComponent(`<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 240 200" width="240" height="200"><g fill="none" stroke="#7d9a86" stroke-width="6" stroke-linejoin="round" stroke-linecap="round"><path d="M62 52h28l12-18h36l12 18h28a12 12 0 0 1 12 12v66a12 12 0 0 1-12 12H62a12 12 0 0 1-12-12V64a12 12 0 0 1 12-12z"/><circle cx="120" cy="95" r="25"/></g><text x="120" y="184" text-anchor="middle" font-family="Segoe UI,Roboto,Arial,sans-serif" font-size="24" fill="#53665a">${L('Photo à venir','الصورة قريباً')}</text></svg>`)}
const src=(p,c)=>p.fp[c]||p.ph[0]||art();
const lab=(p,f)=>(f[2]?f[2]+' × '+f[0]/f[2]:f[0])+' '+t(p.u);
const jr=(p,c,q=1)=>srv(p,c)?srv(p,c)*q+' '+L('portions','حصة'):'';
const ico=i=>`<svg class="i"><use href="#${i}"/></svg>`;
const city=()=>V.find(v=>v.n[0]===S.city);
function tot(){const sub=S.cart.reduce((s,l)=>s+F(by(l.id),l.c)[1]*l.q,0),dis=S.promo&&PROMO?Math.round(sub*PROMO.taux):0,net=sub-dis,v=city(),free=net>=FREE,fee=free?0:v?ZONES[v.z].fee:null;return{sub,dis,net,free,fee,all:net+(fee||0),n:S.cart.reduce((s,l)=>s+l.q,0)}}

/* ===== RENDU ===== */
const btns=(p,c)=>p.f.map(f=>`<button data-fmt="${p.id}:${f[0]}" aria-pressed="${f[0]===c}" aria-label="${lab(p,f)}">${f[2]?f[2]+' × '+f[0]/f[2]:f[0]}</button>`).join('');
const norm=s=>s.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g,'');
const words=s=>norm(s).split(/[^\p{L}\p{N}]+/u).filter(Boolean);
const match=(p,q)=>{const s=norm([p.brand,...p.n,...p.d,p.id,p.cat].join(' ')),W=words(s);return norm(q).split(/\s+/).every(w=>w.length<2?!w||W.includes(w):s.includes(w))};
/* 0 = expression exacte dans le nom, 1 = tous les mots dans le nom, 2 = ailleurs */
const rank=(p,q)=>{const n=' '+norm(p.n.join(' ')),k=norm(q);return n.includes(' '+k)?0:k.split(/\s+/).every(w=>n.includes(' '+w))?1:2};
/* Recherche instantanée : grandes photos, 12 résultats au maximum */
const hi=(s,q)=>{const i=q?norm(s).indexOf(norm(q)):-1;return i<0||norm(s).length!==s.length?s:s.slice(0,i)+'<mark>'+s.slice(i,i+q.length)+'</mark>'+s.slice(i+q.length)};
function find(){const q=$('q').value.trim(),a=P.filter(p=>match(p,q)).sort((x,y)=>rank(x,q)-rank(y,q)),e=$('sr');
 e.innerHTML=a.length?`<ul>${a.slice(0,12).map(p=>`<li><a href="#produit-${p.id}" data-hit${un_(p,sel[p.id])}><span class="p"><img src="${src(p,sel[p.id])}" alt="">${ruban(p)}</span><span class="x"><span class="sm mut">${p.brand}</span><b>${hi(t(p.n),q)}</b><strong>${M(F(p,sel[p.id])[1])}</strong>${ok(p)?'':`<span class="sm" style="color:#a63a06;font-weight:500">${L('Indisponible','غير متوفر')}</span>`}</span></a></li>`).join('')}</ul>${a.length>12?`<button class="b" data-seeall>${L('Voir les '+a.length+' produits','عرض كل المنتجات ('+a.length+')')}</button>`:''}`:`<div style="padding:10px 6px;display:grid;gap:12px;justify-items:start"><p>${L('Ce produit n’est pas encore en boutique.','هذا المنتج غير متوفر في المتجر حالياً.')}</p>${askB(q)}</div>`;
 const vv=self.visualViewport,h=(vv?vv.height+vv.offsetTop:innerHeight)-$('q').getBoundingClientRect().bottom-20;e.style.maxHeight=Math.max(220,h)+'px';e.hidden=false}
/* Miniatures dans le champ, juste après le texte saisi (3 au maximum, selon la place) */
const pen=document.createElement('canvas').getContext('2d');
function mini(){const i=$('q'),q=i.value.trim(),c=getComputedStyle(i);pen.font=c.fontWeight+' '+c.fontSize+' '+c.fontFamily;
 const x=46+pen.measureText(i.value).width+10,n=Math.max(0,Math.min(3,Math.floor((i.clientWidth-x-40)/44)));$('qi').style.insetInlineStart=x+'px';
 $('qi').innerHTML=q?P.filter(p=>match(p,q)).sort((x,y)=>rank(x,q)-rank(y,q)).slice(0,n).map(p=>`<a href="#produit-${p.id}" data-hit${un_(p,sel[p.id])} tabindex="-1"><img src="${src(p,sel[p.id])}" alt=""></a>`).join(''):''}
const askU=q=>'https://wa.me/'+WHATSAPP+'?text='+encodeURIComponent(L('Bonjour, avez-vous ce produit : ','السلام عليكم، هل يتوفر هذا المنتج: ')+q);
const askB=q=>q?`<a class="wb" target="_blank" rel="noopener" href="${askU(q)}">${ico('wa')}${L('Demander ce produit sur WhatsApp','اطلب هذا المنتج عبر واتساب')}</a>`:'';
const shut=()=>$('sr').hidden=true,seeAll=()=>{shut();$('q').blur();if($('home').hidden)location.hash='catalogue';else $('catalogue').scrollIntoView()};
let shown=16,last2='';
const ruban=p=>ok(p)?'':`<span class="rb"><span>${L('Indisponible','غير متوفر')}</span></span>`;
const rouge=p=>ok(p)?'':`<span class="ind">${L('Indisponible','غير متوفر')}</span>`;
/* Un produit indisponible ouvre la fenêtre au lieu de la fiche */
const un_=(p,c)=>ok(p)?'':` data-un="${p.id}:${c}"`;
const bell=(p,c)=>S.alerts.includes(p.id)?`<button class="b al on" data-al="${p.id}:${c}">${ico('ok')}${L('Alerte demandée','تم طلب التنبيه')}</button>`:`<button class="b al" data-al="${p.id}:${c}">${ico('bell')}${L('Prévenez-moi','أعلمني')}</button>`;
const card=p=>{const c=sel[p.id],f=F(p,c);return`<article class="pc"><a class="im" href="#produit-${p.id}"${un_(p,c)}><img src="${src(p,c)}" alt="${p.brand} ${t(p.n)}"><em>${lab(p,f)}</em>${ruban(p)}${NOUV.includes(p.id)?`<span class="nw">${L('Nouveau','جديد')}</span>`:''}</a><div class="bd"><div class="br"><span class="sm mut">${p.brand}</span>${rouge(p)}</div><h3><a href="#produit-${p.id}"${un_(p,c)}>${t(p.n)}</a></h3><p class="sm mut d">${t(p.d)}</p><div class="fm" role="group" aria-label="${L('Format','الحجم')}">${btns(p,c)}</div><div class="pr"><b>${M(f[1])}</b><span class="sm mut">${cps(p,f)}</span></div>${ok(p)?`<button class="b" data-add="${p.id}:${c}">${ico('cart')}${L('Ajouter','أضف')}</button>`:bell(p,c)}</div></article>`};
addEventListener('resize',mini);document.fonts?.ready.then(mini);
function grid(){mini();const q=$('q').value.trim(),s=$('sort').value;
 let a=P.filter(p=>(!cat||(cat==='new'?NOUV.includes(p.id):p.cat===cat))&&(!$('brand').value||p.brand===$('brand').value)&&match(p,q));
 if(q)a.sort((x,y)=>rank(x,q)-rank(y,q));const pr=p=>F(p,sel[p.id])[1];if(s==='up')a.sort((x,y)=>pr(x)-pr(y));if(s==='down')a.sort((x,y)=>pr(y)-pr(x));if(s==='name')a.sort((x,y)=>t(x.n).localeCompare(t(y.n),ar?'ar':'fr'));
 $('cnt').textContent=ar?'عدد المنتجات: '+a.length:a.length+' produit'+(a.length>1?'s':'');
 const key=[cat,q,$('brand').value,s].join();if(key!==last2){last2=key;shown=16}$('more').hidden=a.length<=shown;$('more').textContent=L('Voir plus de produits','عرض المزيد')+' ('+(a.length-shown)+')';
 $('grid').innerHTML=a.slice(0,shown).map(card).join('')||`<p>${L('Aucun produit ne correspond.','لا يوجد منتج مطابق.')} <button class="lk" data-clear>${L('Tout afficher','عرض الكل')}</button></p>${askB(q)}`;
 $('ng').innerHTML=NOUV.map(by).filter(p=>p&&photo(p)).slice(0,4).map(card).join('');$('nouveautes').hidden=!$('ng').innerHTML;$('askL').href=askU(q)}
function prod(p){const c=sel[p.id],f=F(p,c),g=photo(p)?[src(p,c),...p.ph.slice(1)]:null;if(g)view.g=Math.min(view.g,g.length-1);
 $('prod').innerHTML=`<a class="lk" style="display:inline-flex;align-items:center" href="#catalogue">${L('Tous les produits','كل المنتجات')}</a><div class="pg"><div><div class="big">${ruban(p)}<img ${g&&g[view.g].startsWith('/img/')?'':'style="mix-blend-mode:normal"'} src="${g?g[view.g]:src(p,c)}" alt="${p.brand} ${t(p.n)}"></div>${photo(p)?'':`<p class="sm mut" style="margin-top:10px">${L('La photo du produit sera ajoutée.','ستُضاف صورة المنتج.')}</p>`}<div class="th">${(g&&g.length>1?g:[]).map((x,i)=>`<button data-g="${i}" aria-pressed="${i===view.g}" aria-label="${L('Photo','صورة')} ${i+1}"><img src="${x}" alt=""></button>`).join('')}</div>${p.photo&&p.photo!==c?`<p class="sm mut" style="margin-top:10px">${L('Photo du format','صورة الحجم')} ${p.photo} ${t(p.u)}</p>`:''}</div>
 <div class="inf"><div><div class="br"><span class="mut">${p.brand}</span>${rouge(p)}</div><h1>${t(p.n)}</h1></div><p>${t(p.d)}</p><div class="pr"><b>${M(f[1])}</b></div><div class="fo" role="group" aria-label="${L('Format','الحجم')}">${p.f.map(x=>{const sv=Math.round((1-cpd(p,x)/cpd(p,p.f[0]))*100);return`<button data-fmt="${p.id}:${x[0]}" aria-pressed="${x[0]===c}"><b>${lab(p,x)}</b><span><b>${M(x[1])}</b></span><span class="sm mut">${[jr(p,x[0]),sv>0?L(sv+' % moins cher par unité','أرخص بنسبة '+sv+'% للوحدة'):''].filter(Boolean).join(' · ')}</span><span class="sm mut">${cps(p,x)}</span></button>`}).join('')}</div>
 ${ok(p)?`<div class="buy"><span class="qt"><button data-pq="-1" aria-label="${L('Moins','أقل')}">−</button><output>${view.q}</output><button data-pq="1" aria-label="${L('Plus','أكثر')}">+</button></span><button class="b" data-add="${p.id}:${c}:${view.q}">${ico('cart')}${L('Ajouter au panier','أضف إلى السلة')}</button></div>
 <p class="sm" style="display:flex;gap:10px;align-items:center">${ico('cash')}${L('Vous payez en espèces à la réception.','تدفع نقداً عند الاستلام.')}</p>`:`<div class="na"><p>${L('Laissez votre WhatsApp ou votre e-mail. Vous recevrez un message dès que ce produit sera prêt.','اترك رقم واتساب أو بريدك الإلكتروني. ستصلك رسالة عندما يصبح المنتج جاهزاً.')}</p>${bell(p,c)}</div>`}</div></div>
 <section class="ds"><div><h2>${L('Description','الوصف')}</h2><p>${t(p.d)}.</p><p>${t(p.x)}</p></div><div><h2>${L('Fiche technique','البطاقة التقنية')}</h2><dl>${[[L('Marque','العلامة'),p.brand],[L('Format choisi','الحجم المختار'),lab(p,f)],srv(p,c)&&[L('Nombre de portions','عدد الحصص'),srv(p,c)],p.s&&p.u!==GR&&[L('Portion','الحصة'),p.s+' '+un(p)],[L('Conservation','الحفظ'),p.k?L('Au réfrigérateur','في الثلاجة'):L('Au frais et au sec','في مكان بارد وجاف')],p.z[c]&&[L('Code-barres','الرمز الشريطي'),upc(p.z[c])]].filter(Boolean).map(x=>`<div><dt>${x[0]}</dt><dd><bdi>${x[1]}</bdi></dd></div>`).join('')}</dl></div></section><div class="spec"><section><h2>${L('Composition','التركيبة')}</h2><p class="sm mut">${p.per?t(p.per):p.s&&p.u!==GR?L('Portion','الحصة')+' : '+p.s+' '+un(p):''}</p>${p.c.length?'':`<p>${L('Voir la composition complète sur l’étiquette du produit.','راجع التركيبة الكاملة على ملصق المنتج.')}</p>`}<dl>${p.c.map(x=>`<div><dt>${L(x[0],x[1])}</dt><dd><bdi>${x[2]}</bdi></dd></div>`).join('')}</dl></section><section><h2>${L('Conseils d’utilisation','طريقة الاستعمال')}</h2><p>${p.use?t(p.use):(p.s&&p.u!==GR?L('Portion du fabricant','حصة الشركة المصنّعة')+' : '+p.s+' '+un(p)+'. ':'')+L('Suivez le mode d’emploi de l’étiquette.','اتبع طريقة الاستعمال على الملصق.')}</p></section><section><h2>${L('Précautions','احتياطات')}</h2><p>${t(p.w)} ${L('Ne pas dépasser la dose indiquée.','لا تتجاوز الجرعة المحددة.')}</p></section></div><section class="rel"><h2>${L('Dans la même catégorie','من نفس الفئة')}</h2><div class="grid">${P.filter(x=>x.cat===p.cat&&x!==p).slice(0,4).map(card).join('')}</div></section>`}
const item=(l,i,ed)=>{const p=by(l.id),f=F(p,l.c),big=ed&&p.f.filter(x=>x[0]>l.c)[0];let up='';
 if(big&&l.q===1){const s=Math.round(cpd(p,f)*big[0]-big[1]);if(s>0)up=`<div class="up"><span>${L('Format','حجم')} ${lab(p,big)} : ${L('économisez','وفّر')} ${M(s)}</span><button class="lk" data-up="${i}:${big[0]}">${L('Changer','تغيير')}</button></div>`}
 return`<div class="it"><div><img src="${src(p,l.c)}" alt=""></div><div><h3>${t(p.n)}</h3><p class="sm mut">${lab(p,f)}${ed?(srv(p,l.c)?' · '+jr(p,l.c,l.q):''):' × '+l.q}</p>${ed?`<span class="qt" style="margin-top:8px"><button data-q="${i}:-1" aria-label="${L('Moins','أقل')}">−</button><output>${l.q}</output><button data-q="${i}:1" aria-label="${L('Plus','أكثر')}">+</button></span>`:''}</div><div class="r">${M(f[1]*l.q)}${ed?`<button class="ic" style="margin-inline-start:auto;color:var(--mut)" data-rm="${i}" aria-label="${L('Retirer','إزالة')} ${t(p.n)}">${ico('bin')}</button>`:''}</div>${up}</div>`};
const totals=x=>`<div class="tl"><span>${L('Sous-total','المجموع الفرعي')}</span><span>${M(x.sub)}</span></div>${x.dis?`<div class="tl"><span>${L('Remise','خصم')} ${PROMO.code}</span><span>−${M(x.dis)}</span></div>`:''}<div class="tl"><span>${L('Livraison','التوصيل')}${city()?' · '+t(city().n):''}</span><span>${x.free?L('Offerte','مجاني'):x.fee===null?L('Choisissez la ville','اختر المدينة'):M(x.fee)}</span></div><div class="tl T"><span>${L('Total','المجموع')}</span><span>${M(x.all)}</span></div>`;
const opts=()=>`<option value="">${L('Choisir une ville','اختر مدينة')}</option>`+R.map(r=>`<optgroup label="${t(r.n)}">${r.v.map(v=>`<option value="${v.n[0]}">${t(v.n)}</option>`).join('')}</optgroup>`).join('');
function cart(){const x=tot();save();$('n').textContent=x.n;$('n').hidden=!x.n;$('hTot').innerHTML=x.n?M(x.net):L('Panier','السلة');
 $('sumL').innerHTML=S.cart.map((l,i)=>item(l,i)).join('');$('sumT').innerHTML=totals(x);pay();
 if(!x.n){$('cb2').innerHTML=`<p style="padding:24px 0 16px">${L('Votre panier est vide.','سلتك فارغة.')}</p>`+rec();$('cf').innerHTML=`<button class="b" style="width:100%" data-close>${L('Continuer mes achats','متابعة التسوق')}</button>`;return}
 const left=FREE-x.net,y=$('cb2').scrollTop;
 $('cb2').innerHTML=`<div class="fr">${x.free?L('La livraison est offerte.','التوصيل مجاني.'):L('Encore '+M(left)+' pour la livraison offerte','أضف '+M(left)+' للحصول على توصيل مجاني')}<div><i style="width:${Math.min(100,x.net/FREE*100)}%"></i></div></div>${S.cart.map((l,i)=>item(l,i,1)).join('')}${rec()}
 <label for="v3" class="sm" style="display:block;margin:18px 0 6px;font-weight:500">${L('Ville de livraison','مدينة التوصيل')}</label><select id="v3" class="ville">${opts()}</select>
 ${!PROMO?'':S.promo?`<p style="margin-top:8px">${L('Code appliqué','تم تطبيق الرمز')} : ${PROMO.code} <button class="lk" data-nopromo>${L('Retirer','إزالة')}</button></p>`:`<div class="promo"><input id="code" placeholder="${L('Code promo','رمز الخصم')}" aria-label="${L('Code promo','رمز الخصم')}"><button class="b" data-promo>${L('Appliquer','تطبيق')}</button></div><p class="sm er" id="pm" style="margin-top:6px"></p>`}`;
 $('v3').value=S.city;$('cb2').scrollTop=y;
 $('cf').innerHTML=totals(x)+`<a class="b" style="width:100%;margin-top:10px" href="#commande" data-close>${L('Commander','إتمام الطلب')}</a>`}
function rec(){const o=P.filter(p=>ok(p)&&!S.cart.some(l=>l.id===p.id)).slice(0,2);return o.length?`<div class="rec"><h3>${L('À ajouter à votre commande','أضف إلى طلبك')}</h3>${o.map(p=>`<div class="it"><div><img src="${src(p,p.f[0][0])}" alt=""></div><div><h3>${t(p.n)}</h3><p class="sm mut">${lab(p,p.f[0])} · ${M(p.f[0][1])}</p></div><button class="lk" data-add="${p.id}:${p.f[0][0]}" data-stay>${L('Ajouter','أضف')}</button></div>`).join('')}</div>`:''}
function pay(){const m=document.querySelector('[name=pay]:checked').value;$('go').innerHTML=m==='cmi'?L('Continuer vers le paiement','المتابعة إلى الدفع'):L('Confirmer la commande','تأكيد الطلب');$('go').disabled=!S.cart.length}
function place(fill){all('select.ville').forEach(s=>s.value=S.city);const v=city();if(fill&&v)$('cp').value=v.cp;
 $('r1').innerHTML=v?t(v.n)+' <bdi>'+v.cp+'</bdi>':L('Sélectionnez votre ville','اختر مدينتك');$('r2').textContent=v?t(ZONES[v.z].d):'–';$('r3').innerHTML=v?M(ZONES[v.z].fee):'–';cart()}
function lang(){document.documentElement.lang=ar?'ar':'fr';document.documentElement.dir=ar?'rtl':'ltr';
 all('[data-ar]').forEach(e=>{e.dataset.fr??=e.textContent;e.textContent=ar?e.dataset.ar:e.dataset.fr});
 $('lg').dataset.l=$('lg').lang=ar?'fr':'ar';$('lg').textContent=ar?'FR':'عربي';$('lg').ariaLabel=ar?'Français':'العربية';slides();$('q').placeholder=L('Rechercher un produit','ابحث عن منتج');
 const s=$('sort').value||'def';$('sort').innerHTML=[['def','Pertinence','الأهمية'],['up','Prix croissant','السعر من الأقل'],['down','Prix décroissant','السعر من الأعلى'],['name','Nom','الاسم']].map(o=>`<option value="${o[0]}">${L(o[1],o[2])}</option>`).join('');$('sort').value=s;
 $("waLink").href='https://wa.me/'+WHATSAPP+'?text='+encodeURIComponent(L('Bonjour, j’ai une question sur vos produits.','السلام عليكم، لدي سؤال حول منتجاتكم.'));const bv=$('brand').value;$('brand').innerHTML=`<option value="">${L('Toutes','الكل')}</option>`+[...new Set(P.map(p=>p.brand))].map(b=>`<option>${b}</option>`).join('');$('brand').value=bv;
 $('fp').innerHTML=P.slice(0,4).map(p=>`<li><a href="#produit-${p.id}">${t(p.n)}</a></li>`).join('');$('v1').innerHTML=$('v2').innerHTML=opts();all('.er').forEach(e=>e.textContent='');all('.bad').forEach(e=>e.classList.remove('bad'));cats();grid();place(!$('cp').value);route(true);save()}
function cats(){$('cats').innerHTML=CATS.map(c=>`<button data-c="${c[0]}" aria-pressed="${c[0]===cat}">${L(c[1],c[2])}</button>`).join('')+`<a href="#livraison">${L('Livraison','التوصيل')}</a><a href="#paiement">${L('Paiement','الدفع')}</a><a href="/compte">${L('Mon compte','حسابي')}</a>`}
/* ===== DIAPORAMA : message + une diapositive par produit (8 au maximum) ===== */
let cur=0,auto=!matchMedia('(prefers-reduced-motion:reduce)').matches,wait=0;
const sl=$('sl'),pos=i=>sl.children[i].offsetLeft-sl.children[0].offsetLeft;
function slides(){sl.querySelectorAll(':scope>:not([data-fix])').forEach(e=>e.remove());if(D.diapo_produits||!sl.children.length)sl.insertAdjacentHTML('beforeend',P.filter(p=>photo(p)&&ok(p)).slice(0,8).map(p=>`<div><div class="w"><div class="t"><h2>${t(p.n)}</h2><p>${t(p.d)}</p><div class="c"><strong>${M(p.f[0][1])}</strong><a class="b l" href="#produit-${p.id}">${L('Voir le produit','عرض المنتج')}</a></div></div><div class="one"><img src="${src(p,p.f[0][0])}" alt="${p.brand} ${t(p.n)}"></div></div></div>`).join(''));
 $('dots').innerHTML=[...sl.children].map((_,i)=>`<button data-s="${i}" aria-label="${L('Diapositive','شريحة')} ${i+1}"></button>`).join('');mark();sl.scrollTo({left:pos(cur),behavior:'instant'})}
function mark(){[...$('dots').children].forEach((b,i)=>b.setAttribute('aria-current',i===cur));$('pp').innerHTML=ico(auto?'pause':'play');$('pp').ariaLabel=auto?L('Mettre en pause','إيقاف مؤقت'):L('Lancer le diaporama','تشغيل العرض')}
function go(i){cur=(i+sl.children.length)%sl.children.length;sl.scrollTo({left:pos(cur),behavior:matchMedia('(prefers-reduced-motion:reduce)').matches?'instant':'smooth'});mark();wait=0}
const menu=o=>{$('nav').classList.toggle('open',o);$('burger').setAttribute('aria-expanded',o)};
function route(keep){const h=location.hash.slice(1),p=h.startsWith('produit-')&&by(h.slice(8));let v=p?'prod':h==='commande'&&S.cart.length?'check':'home';
 ['home','prod','check'].forEach(i=>$(i).hidden=i!==v);if(p){if(!keep)view={g:0,q:1};prod(p)}vue(p?h:v==='check'?'commande':h&&$(h)?h:'accueil',keep);
 if(keep!==true){const s=v==='home'&&h&&$(h);if(s&&h!=='home')s.scrollIntoView();else scrollTo({top:0,behavior:'instant'})}}
const esc=s=>s.replace(/[&<>"']/g,c=>'&#'+c.charCodeAt()+';');
function toast(m,undo){clearTimeout(timer);const e=$('toast');($('cart-d').open?$('cart-d'):document.body).append(e);e.innerHTML=`<span>${m}</span>`+(undo?`<button class="lk">${L('Annuler','تراجع')}</button>`:'');e.hidden=false;if(undo)e.querySelector('button').onclick=()=>{undo();e.hidden=true;cart()};timer=setTimeout(()=>e.hidden=true,5000)}
function add(id,c,q){const l=S.cart.find(l=>l.id===id&&l.c===c);l?l.q+=q:S.cart.push({id,c,q});cart()}

/* ===== ÉVÉNEMENTS ===== */
document.addEventListener('click',e=>{const b=e.target.closest('button,a');if(!b)return;const d=b.dataset;
 if(d.l){ar=d.l==='ar';S.lang=d.l;lang()}
 else if('c'in d){cat=d.c;$('q').value='';$('brand').value='';cats();grid();if($('home').hidden)location.hash='catalogue';else $('catalogue').scrollIntoView()}
 else if(d.fmt){const[i,c]=d.fmt.split(':');sel[i]=+c;grid();if(!$('prod').hidden)prod(by(location.hash.slice(9)));document.querySelector(`main:not([hidden]) [data-fmt="${d.fmt}"]`)?.focus({preventScroll:true})}
 else if(d.add){const[i,c,q]=d.add.split(':');add(i,+c,+(q||1));if(!('stay'in d)){$('cart-d').showModal();$('cb2').scrollTop=0}}
 else if(d.g){view.g=+d.g;prod(by(location.hash.slice(9)))}
 else if(d.pq){view.q=Math.max(1,Math.min(20,view.q+ +d.pq));prod(by(location.hash.slice(9)))}
 else if(d.q){const[i,n]=d.q.split(':').map(Number);if(S.cart[i].q+n<1)rm(i);else{S.cart[i].q+=n;cart()}}
 else if(d.rm)rm(+d.rm);
 else if(d.up){const[i,c]=d.up.split(':').map(Number),old=S.cart.map(l=>({...l})),id=S.cart[i].id;S.cart.splice(i,1);add(id,c,1);toast(L('Format changé','تم تغيير الحجم'),()=>S.cart=old)}
 else if('promo'in d){if($('code').value.trim().toUpperCase()===PROMO.code.toUpperCase()){S.promo=true;cart()}else $('pm').textContent=L('Ce code n’est pas valide.','هذا الرمز غير صالح.')}
 else if('nopromo'in d){S.promo=false;cart()}
 else if('hit'in d){$('q').value='';grid();shut()}
 else if('seeall'in d)seeAll();
 else if('clear'in d){cat='';$('q').value='';$('brand').value='';cats();grid()}
 if('close'in d)$('cart-d').close()});
function rm(i){const old=S.cart.map(l=>({...l}));S.cart.splice(i,1);cart();if(!S.cart.length&&location.hash==='#commande')location.hash='catalogue';toast(L('Produit retiré','تمت إزالة المنتج'),()=>S.cart=old)}
$('burger').onclick=()=>menu(!$('nav').classList.contains('open'));$('nav').addEventListener('click',e=>{if(e.target.closest('a,button'))menu(false)});
document.addEventListener('keydown',e=>{if(e.key==='Escape')menu(false)});document.addEventListener('pointerdown',e=>{if(!e.target.closest('header'))menu(false)});
$('sp').onclick=()=>go(cur-1);$('sn').onclick=()=>go(cur+1);$('pp').onclick=()=>{auto=!auto;wait=0;mark()};$('dots').onclick=e=>{const b=e.target.closest('[data-s]');if(b)go(+b.dataset.s)};
sl.onkeydown=e=>{const k={ArrowRight:1,ArrowLeft:-1}[e.key];if(k&&e.target===sl){e.preventDefault();go(cur+(ar?-k:k))}};
let st;sl.addEventListener('scroll',()=>{wait=0;clearTimeout(st);st=setTimeout(()=>{if(!sl.clientWidth)return;const i=Math.round(Math.abs(sl.scrollLeft)/sl.clientWidth);if(i!==cur){cur=i;mark()}},120)});
addEventListener('resize',()=>{if(sl.clientWidth)sl.scrollTo({left:pos(cur),behavior:'instant'})});
/* 5 secondes par diapositive ; en attente si on lit, si on touche ou si la page est cachée */
setInterval(()=>{if(!auto||document.hidden||$('home').hidden||$('cart-d').open||!$('sr').hidden||sl.matches(':hover,:focus-within')||scrollY>400){wait=0;return}if(++wait>=5)go(cur+1)},1000);
let alp=null;
const step=n=>{$('al-1').hidden=n!==1;$('al-f').hidden=n!==2;$('al-ok').hidden=n!==3};
document.addEventListener('click',e=>{const b=e.target.closest('[data-al],[data-un]');if(!b||e.ctrlKey||e.metaKey)return;e.preventDefault();const[i,c]=(b.dataset.al||b.dataset.un).split(':');alp={p:by(i),c:+c};
 $('al-t').textContent=t(alp.p.n);$('al-p').textContent=lab(alp.p,F(alp.p,alp.c))+' · '+F(alp.p,alp.c)[1]+' '+L('DH','درهم');$('al-i').src=src(alp.p,alp.c);$('al-v').href='#produit-'+i;
 ['al-tel','al-mail','al-c'].forEach(x=>err(x,''));step(b.dataset.al?2:1);$('al-d').showModal()});
$('al-yes').onclick=()=>{step(2);$('al-tel').focus()};$('al-no').onclick=$('al-v').onclick=()=>$('al-d').close();
$('al-x').onclick=()=>$('al-d').close();$('al-d').addEventListener('click',e=>{if(e.target===$('al-d'))$('al-d').close()});
$('al-f').onsubmit=async e=>{e.preventDefault();const w=$('al-tel').value.replace(/[\s.()-]/g,''),m=$('al-mail').value.trim();
 const bad=[err('al-tel',!w&&!m?L('Indiquez au moins un moyen de vous joindre.','أدخل وسيلة اتصال واحدة على الأقل.'):w&&!/^(0[5-7]\d{8}|(\+|00)[1-9]\d{7,14})$/.test(w)?L('Numéro non valide, par exemple 06 00 00 00 00.','رقم غير صالح، مثال: 0600000000.'):''),
 err('al-mail',m&&!/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(m)?L('Adresse e-mail non valide.','بريد إلكتروني غير صالح.'):''),err('al-c',$('al-c').checked?'':L('Cochez cette case pour continuer.','ضع علامة للمتابعة.'))].filter(Boolean);
 if(bad.length){$(bad[0]).focus();return}
 const n=t(alp.p.n)+' ('+lab(alp.p,F(alp.p,alp.c))+')';const rep=await envoyer(D.url.alerte,{produit:alp.p.id,format:alp.c,whatsapp:w,email:m,langue:ar?'ar':'fr'}).catch(()=>null);if(!rep?.ok){err('al-c',L('La demande n’est pas partie. Réessayez.','لم يتم إرسال الطلب. حاول مجدداً.'));return}
 if(!S.alerts.includes(alp.p.id))S.alerts.push(alp.p.id);save();$('al-f').reset();step(3);
 $('al-ok').innerHTML=`<h3>${L('C’est noté','تم التسجيل')}</h3><p>${L('Vous serez prévenu ici :','سيتم إعلامك عبر:')} <bdi>${esc([w,m].filter(Boolean).join(' · '))}</bdi></p>${WHATSAPP?`<a class="wb" target="_blank" rel="noopener" href="https://wa.me/${WHATSAPP}?text=${encodeURIComponent(L('Bonjour, prévenez-moi quand ce produit sera disponible : ','السلام عليكم، أعلموني عند توفر هذا المنتج: ')+n)}">${ico('wa')}${L('Confirmer sur WhatsApp','تأكيد عبر واتساب')}</a>`:''}`;
 grid();if(!$('prod').hidden)prod(by(location.hash.slice(9)))};
$('openCart').onclick=()=>$('cart-d').showModal();$('closeCart').onclick=()=>$('cart-d').close();
$('cart-d').addEventListener('click',e=>{if(e.target===$('cart-d'))$('cart-d').close()});
$('q').oninput=()=>{grid();if(document.activeElement===$('q'))find()};$('q').onfocus=find;
$('q').onkeydown=e=>{if(e.key==='Enter')seeAll();if(e.key==='Escape')shut();if(e.key==='ArrowDown'){e.preventDefault();$('sr').querySelector('a')?.focus()}};
$('sr').onkeydown=e=>{if(e.key==='Escape'){$('q').focus();shut()}};
document.addEventListener('pointerdown',e=>{if(!e.target.closest('.search'))shut()});
document.querySelector('.search').addEventListener('focusout',e=>{if(e.relatedTarget&&!e.relatedTarget.closest('.search'))shut()});
self.visualViewport?.addEventListener('resize',()=>{if(!$('sr').hidden)find()});
$('sort').onchange=$('brand').onchange=grid;$('more').onclick=()=>{shown+=16;grid()};
document.addEventListener('change',e=>{if(e.target.matches('.ville')){S.city=e.target.value;if(!S.city)$('cp').value='';place(true);err('v2','');err('cp','')}if(e.target.name==='pay')pay()});
$('cp').oninput=()=>{const c=$('cp').value,v=V.find(v=>v.cp===c);if(v){S.city=v.n[0];place();err('v2','')}};
function err(i,m){$('e-'+i).textContent=m;$(i).classList.toggle('bad',!!m);$(i).setAttribute('aria-invalid',!!m);return m?i:null}
document.querySelector('.liv form').onsubmit=e=>e.preventDefault();
$('form').onsubmit=e=>{e.preventDefault();if(!S.cart.length)return;const val=i=>$(i).value.trim(),bad=[
 err('nom',val('nom').length<3?L('Indiquez votre nom complet.','أدخل اسمك الكامل.'):''),
 err('tel',/^(\+212|00212|0)[5-7]\d{8}$/.test(val('tel').replace(/[\s.-]/g,''))?'':L('Numéro marocain à 10 chiffres, par exemple 06 00 00 00 00.','رقم مغربي من 10 أرقام، مثال: 0600000000.')),
 err('v2',S.city?'':L('Choisissez votre ville.','اختر مدينتك.')),err('cp',/^\d{5}$/.test(val('cp'))?'':L('Code postal à 5 chiffres.','رمز بريدي من 5 أرقام.')),
 err('mail',val('mail')&&!/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(val('mail'))?L('Adresse e-mail non valide.','بريد إلكتروني غير صالح.'):''),err('adr',val('adr').length<5?L('Indiquez la rue et le quartier.','أدخل الشارع والحي.'):'')].filter(Boolean);
 if(bad.length){$(bad[0]).focus();return}
 const go=$('go'),fin=m=>{go.disabled=false;pay();$('e-form').textContent=m};go.disabled=true;go.textContent=L('Envoi en cours…','جارٍ الإرسال…');$('e-form').textContent='';
 envoyer(D.url.commander,{nom:val('nom'),tel:val('tel'),email:val('mail'),ville:S.city,cp:val('cp'),adresse:val('adr'),note:val('note'),paiement:document.querySelector('[name=pay]:checked').value,promo:S.promo&&PROMO?PROMO.code:'',langue:ar?'ar':'fr',articles:S.cart})
 .then(async r=>{const d=await r.json().catch(()=>({}));if(r.ok&&d.url){S.cart=[];S.promo=false;save();location.href=d.url;return}
  fin(r.status===419?L('La page a expiré. Rechargez-la, votre panier est conservé.','انتهت صلاحية الصفحة. أعد تحميلها، سلتك محفوظة.'):r.status===429?L('Trop de commandes en peu de temps. Réessayez dans quelques minutes.','طلبات كثيرة في وقت قصير. حاول بعد دقائق.'):r.status===422&&d.errors?.articles?d.errors.articles[0]:L('La commande n’est pas partie. Vérifiez vos informations et réessayez.','لم يتم إرسال الطلب. تحقق من معلوماتك وحاول مجدداً.'))})
 .catch(()=>fin(L('Pas de connexion. Votre panier est conservé, réessayez.','لا يوجد اتصال. سلتك محفوظة، حاول مجدداً.')))};
/* ===== AUDIENCE ANONYME : identifiant aléatoire, effacé à la fermeture de l'onglet ===== */
let vid='',page='accueil';try{vid=sessionStorage.getItem('v')||'';if(!vid){vid=([1e7]+-1e3+-4e3+-8e3+-1e11).replace(/[018]/g,c=>(c^crypto.getRandomValues(new Uint8Array(1))[0]&15>>c/4).toString(16));sessionStorage.setItem('v',vid)}}catch(e){}
const ping=v=>{if(vid&&navigator.doNotTrack!=='1'&&!document.hidden)envoyer(D.url.visite,{vid,page,langue:ar?'ar':'fr',panier:S.cart.reduce((s,l)=>s+l.q,0),vue:v}).catch(()=>{})};
function vue(p,meme){page=p;if(meme!==true)ping(true)}
setInterval(ping,20000,false);
addEventListener('hashchange',()=>route());
lang();route();
/* ===== CLIENT CONNECTÉ : coordonnées préremplies ===== */
if(D.client){const c=D.client;$('nom').value||=c.nom;$('tel').value||=c.tel;$('mail').value||=c.mail||'';$('adr').value||=c.adr||'';if(c.ville&&!S.city)S.city=c.ville;place(true)}
}
if('serviceWorker' in navigator)navigator.serviceWorker.register('/sw.js').catch(()=>{});
