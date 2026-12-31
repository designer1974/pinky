@extends('partials.page', ['titre' => $c['entete']['nom'][0]])
@section('tete')<meta name="description" content="{{ $c['pied']['slogan'][0] }}">
<link rel="stylesheet" href="{{ asset('css/boutique.css') }}?v={{ filemtime(public_path('css/boutique.css')) }}">@endsection
@section('corps')
@include('partials.entete')

<main id="home">
<section class="hero" aria-roledescription="carousel" aria-label="Warqa Nature"><div class="st"><svg viewBox="0 0 1240 540" preserveAspectRatio="xMidYMax slice" aria-hidden="true">
<defs><linearGradient id="a" x1="0" y1="0" x2="1" y2="1"><stop stop-color="#1c9a4b"/><stop offset="1" stop-color="#0a6736"/></linearGradient><linearGradient id="c" x1="0" y1="0" x2="0" y2="1"><stop stop-color="#a7dc4a"/><stop offset="1" stop-color="#5fae2a"/></linearGradient></defs>
<path d="M470 540C440 250 640 40 1240-30V540Z" fill="url(#a)"/>
<g fill="none"><path d="M980 470C900 250 980 90 1210 10c50 190-20 380-230 460Z" fill="#0c7a3e"/><path d="M980 470C1010 300 1080 140 1200 25" stroke="#3aa75a" stroke-width="3"/><path d="M1012 350l110-40M1040 270l100-50M1085 190l70-45M1008 350l-50-90M1042 270l-46-90M1086 190l-20-70" stroke="#3aa75a" stroke-width="2"/></g>
<path d="M560 480C470 370 480 240 590 150c70 110 70 230-30 330Z" fill="#0e8443"/><path d="M560 480C545 370 555 260 588 160" stroke="#48b465" stroke-width="3" fill="none"/>
<path d="M430 500H1240V540H410Z" fill="url(#c)"/><path d="M430 500H1240v5H427Z" fill="#c9ee86"/></svg>
<div id="sl" tabindex="0">
@foreach ($c['diapo']['pages'] as $s) @if ($s['visible'])
<div data-fix><div class="w"><div class="t"><{{ $loop->first ? 'h1' : 'h2' }} data-ar="{{ $s['titre'][1] }}">{{ $s['titre'][0] }}</{{ $loop->first ? 'h1' : 'h2' }}>
<p data-ar="{{ $s['texte'][1] }}">{{ $s['texte'][0] }}</p>
<a class="b l" href="{{ $s['lien'] }}" data-ar="{{ $s['bouton'][1] }}">{{ $s['bouton'][0] }}</a></div>
@if ($s['image'])<div class="one"><img src="{{ $s['image'] }}" alt=""></div>
@else<div class="shelf">@foreach ($vitrine as $p)<a href="#produit-{{ $p->slug }}"><img src="{{ $p->photo($p->formats->last()) }}" alt="{{ $p->brand }} {{ $p->name[0] }}"></a>@endforeach</div>@endif
</div></div>
@endif @endforeach
</div></div>
<div class="ctl"><button class="ar" id="sp" aria-label="Précédent / السابق"><svg class="i"><use href="#prev"/></svg></button><div id="dots"></div><button class="ar" id="sn" aria-label="Suivant / التالي"><svg class="i"><use href="#next"/></svg></button><button id="pp" aria-label="Pause"><svg class="i"><use href="#pause"/></svg></button></div></section>
<div class="sure"><ul class="w">@foreach ($c['avantages']['liste'] as $x)<li><svg class="i"><use href="#{{ $x['icone'] }}"/></svg><span data-ar="{{ $x['texte'][1] }}">{{ $x['texte'][0] }}</span></li>@endforeach</ul></div>

<section class="nv w" id="nouveautes"><div class="hd"><h2 data-ar="{{ $c['nouveautes']['titre'][1] }}">{{ $c['nouveautes']['titre'][0] }}</h2><button class="lk" data-c="new" data-ar="{{ $c['nouveautes']['lien'][1] }}">{{ $c['nouveautes']['lien'][0] }}</button></div><div class="grid" id="ng"></div></section>
<section class="cat w" id="catalogue"><div class="hd"><div><h2 data-ar="{{ $c['catalogue']['titre'][1] }}">{{ $c['catalogue']['titre'][0] }}</h2><p class="mut sm" id="cnt" aria-live="polite"></p></div>
<div class="ft"><label><span data-ar="العلامة">Marque</span><select id="brand"></select></label><label><span data-ar="ترتيب حسب">Trier par</span><select id="sort"></select></label></div></div>
<div class="grid" id="grid"></div>
<button class="b more" id="more" hidden></button>
<div class="ask"><div><h3 data-ar="{{ $c['catalogue']['demande_titre'][1] }}">{{ $c['catalogue']['demande_titre'][0] }}</h3><p class="mut" data-ar="{{ $c['catalogue']['demande_texte'][1] }}">{{ $c['catalogue']['demande_texte'][0] }}</p></div><a class="wb" id="askL" target="_blank" rel="noopener" href="https://wa.me/"><svg class="i"><use href="#wa"/></svg><span data-ar="اطلب عبر واتساب">Demander sur WhatsApp</span></a></div></section>

<section class="liv" id="livraison"><div class="w"><div><h2 data-ar="{{ $c['livraison']['titre'][1] }}">{{ $c['livraison']['titre'][0] }}</h2>
<form><label for="v1" data-ar="المدينة">Ville</label><select id="v1" class="ville"></select></form></div>
<dl class="res" aria-live="polite"><div><dt data-ar="المدينة والرمز البريدي">Ville et code postal</dt><dd id="r1"></dd></div><div><dt data-ar="مدة التوصيل">Délai</dt><dd id="r2"></dd></div><div><dt data-ar="رسوم التوصيل">Frais</dt><dd id="r3"></dd></div></dl></div></section>
<section class="pay w" id="paiement"><h2 data-ar="{{ $c['paiement']['titre'][1] }}">{{ $c['paiement']['titre'][0] }}</h2><ul @class(['seul' => count($paiements) === 1])>@foreach ($paiements as $m)
<li><svg class="i"><use href="#{{ ['cod' => 'cash', 'cmi' => 'card', 'vir' => 'bank'][$m] }}"/></svg><h3 data-ar="{{ config("boutique.paiements.$m")[1] }}">{{ config("boutique.paiements.$m")[0] }}</h3><p data-ar="{{ $c['paiement'][$m][1] }}">{{ $c['paiement'][$m][0] }}</p></li>@endforeach
</ul></section>
<section class="faq w"><h2 data-ar="{{ $c['faq']['titre'][1] }}">{{ $c['faq']['titre'][0] }}</h2>
@foreach ($c['faq']['liste'] as $x)<details><summary data-ar="{{ $x['q'][1] }}">{{ $x['q'][0] }}</summary><p data-ar="{{ $x['r'][1] }}">{{ $x['r'][0] }}</p></details>
@endforeach</section>
</main>

<main id="prod" class="w pp" hidden></main>

<main id="check" class="co" hidden><div class="w"><h1 style="font-size:clamp(28px,3.4vw,38px)" data-ar="إتمام الطلب">Finaliser la commande</h1>
<form class="cg" id="form" novalidate><div>
<div class="bx"><h2 data-ar="عنوان التوصيل">Adresse de livraison</h2>@if (! $data['client'])<p class="sm" style="margin:-6px 0 14px"><span data-ar="لديك حساب؟">Déjà client ?</span> <a style="color:var(--g);font-weight:600" href="{{ route('client.connexion', ['suite' => 'commande']) }}" data-ar="سجّل الدخول">Connectez-vous</a></p>@endif<div class="fs">
<div class="f"><label for="nom" data-ar="الاسم الكامل">Nom complet</label><input id="nom" autocomplete="name"><p class="er" id="e-nom"></p></div>
<div class="f"><label for="tel" data-ar="رقم الهاتف">Téléphone</label><input id="tel" type="tel" inputmode="tel" autocomplete="tel" dir="ltr" placeholder="06 00 00 00 00"><p class="er" id="e-tel"></p></div>
<div><label for="v2" data-ar="المدينة">Ville</label><select id="v2" class="ville"></select><p class="er" id="e-v2"></p></div>
<div><label for="cp" data-ar="الرمز البريدي (تلقائي)">Code postal (automatique)</label><input id="cp" inputmode="numeric" maxlength="5" dir="ltr"><p class="er" id="e-cp"></p></div>
<div class="f"><label for="mail" data-ar="البريد الإلكتروني (اختياري، لتتبع الطلب)">E-mail (facultatif, pour suivre la commande)</label><input id="mail" type="email" autocomplete="email" dir="ltr"><p class="er" id="e-mail"></p></div>
<div class="f"><label for="adr" data-ar="العنوان والحي">Adresse et quartier</label><input id="adr" autocomplete="street-address"><p class="er" id="e-adr"></p></div>
<div class="f"><label for="note" data-ar="ملاحظة لعامل التوصيل (اختياري)">Note pour le livreur (facultatif)</label><input id="note"></div>
</div></div>
<div class="bx"><h2 data-ar="طريقة الدفع">Mode de paiement</h2><fieldset class="py">@foreach ($paiements as $m)
<label><input type="radio" name="pay" id="p-{{ $m }}" value="{{ $m }}" @checked($loop->first)><svg class="i"><use href="#{{ ['cod' => 'cash', 'cmi' => 'card', 'vir' => 'bank'][$m] }}"/></svg><span><b data-ar="{{ config("boutique.paiements.$m")[1] }}">{{ config("boutique.paiements.$m")[0] }}</b>@if ($m === 'cod')<span class="sm mut" data-ar="نقداً لعامل التوصيل، بدون رسوم إضافية">En espèces au livreur, sans supplément</span>@elseif ($m === 'vir')<span class="sm mut" data-ar="تجد رقم الحساب في صفحة تأكيد الطلب">Le RIB s’affiche sur la confirmation de commande</span>@endif</span></label>@endforeach
</fieldset></div></div>
<aside class="bx sum"><h2 data-ar="ملخص الطلب">Votre commande</h2><div id="sumL"></div><div id="sumC"></div><div id="sumT" style="margin-top:12px"></div><p class="er" id="e-form" role="alert" style="margin-top:12px"></p><button class="b" id="go" style="width:100%;margin-top:12px"></button></aside></form></div></main>

@include('partials.pied')

<dialog id="cart-d" aria-labelledby="ct"><div class="ch"><h2 id="ct" data-ar="سلة التسوق">Votre panier</h2><button class="ic" id="closeCart" aria-label="Fermer / إغلاق"><svg class="i"><use href="#x"/></svg></button></div><div class="cb2" id="cb2"></div><div class="cf" id="cf"></div></dialog>
<dialog id="al-d" aria-labelledby="al-t"><div class="hh"><img id="al-i" alt=""><div><span class="ind" data-ar="غير متوفر">Indisponible</span><h2 id="al-t"></h2><p id="al-p" class="mut"></p></div><button class="ic" id="al-x" aria-label="Fermer / إغلاق"><svg class="i"><use href="#x"/></svg></button></div>
<div id="al-1"><p data-ar="هذا المنتج غير متوفر حالياً. هل تريد أن نُعلمك عندما يصبح متوفراً؟">Ce produit n’est pas disponible pour le moment. Voulez-vous être prévenu dès qu’il le sera ?</p><button class="b" id="al-yes" data-ar="نعم، أعلموني">Oui, prévenez-moi</button><button class="b no" id="al-no" data-ar="لا، شكراً">Non merci</button><a class="lk" id="al-v" href="#" data-ar="عرض بطاقة المنتج">Voir la fiche du produit</a></div>
<form id="al-f" novalidate hidden><p data-ar="املأ واتساب أو البريد الإلكتروني، أو كليهما.">Indiquez votre WhatsApp, votre e-mail, ou les deux.</p>
<div><label for="al-tel">WhatsApp</label><input id="al-tel" type="tel" inputmode="tel" autocomplete="tel" dir="ltr" placeholder="06 00 00 00 00"><p class="er" id="e-al-tel"></p></div>
<div><label for="al-mail" data-ar="البريد الإلكتروني">E-mail</label><input id="al-mail" type="email" autocomplete="email" dir="ltr" placeholder="nom@exemple.com"><p class="er" id="e-al-mail"></p></div>
<div><label class="ck" for="al-c"><input type="checkbox" id="al-c"><span data-ar="أوافق على تلقي رسالة عند توفر هذا المنتج فقط.">J’accepte de recevoir un message quand ce produit sera disponible, et seulement pour cela.</span></label><p class="er" id="e-al-c"></p></div>
<button class="b" data-ar="تفعيل التنبيه">Activer l’alerte</button></form>
<div id="al-ok" hidden></div></dialog>
<div class="toast" id="toast" role="status" hidden></div>
<script type="application/json" id="donnees">{!! json_encode($data, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) !!}</script>
<script src="{{ asset('js/boutique.js') }}?v={{ filemtime(public_path('js/boutique.js')) }}"></script>
@endsection
