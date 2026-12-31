@php
  $ar = $o->lang === 'ar'; $i = $ar ? 1 : 0; $L = fn ($f, $a) => $o->l($f, $a);
  $dh = fn ($n) => number_format($n, 0, ',', "\u{A0}").$L(' DH', ' درهم');
  $date = fn ($d, $f = 'dddd D MMMM') => $d->locale($ar ? 'ar_MA' : 'fr')->isoFormat($f);
  $etapes = ['nouvelle', 'confirmee', 'preparee', 'expediee', 'livree'];
  $dates = $o->events->pluck('created_at', 'status');
  $stop = in_array($o->status, ['annulee', 'retournee']);
@endphp
@extends('partials.page', ['titre' => $o->number.' · '.$c['entete']['nom'][$i], 'langue' => $o->lang])
@section('tete')<meta name="robots" content="noindex"><link rel="stylesheet" href="{{ asset('css/commande.css') }}?v={{ filemtime(public_path('css/commande.css')) }}">@endsection
@section('corps')
@include('partials.tete', ['langue' => $o->lang])
<main class="w pg">
@if ($o->status === 'nouvelle')
<h1>{{ $L("Merci $o->name, votre commande est enregistrée", "شكراً {$o->name}، تم تسجيل طلبك") }}</h1>
<p class="mut">{{ $L("Nous vous appelons au $o->phone pour la confirmer avant l’envoi. Gardez cette page : elle suit votre colis.", "سنتصل بك على الرقم \u{2068}$o->phone\u{2069} لتأكيده قبل الإرسال. احتفظ بهذه الصفحة لتتبع طردك.") }}</p>
@else
<h1>{{ $L('Commande', 'الطلب') }} <bdi>{{ $o->number }}</bdi> : {{ $ar ? $o->statut() : mb_strtolower($o->statut()) }}</h1>
@endif
<div class="act"><a class="b" href="{{ route('commande.facture', [$o->token, 'l' => $o->lang]) }}">{{ $o->invoice_number ? $L('Télécharger la facture PDF', 'تحميل الفاتورة PDF') : $L('Télécharger le bon en PDF', 'تحميل وصل الطلب PDF') }}</a>
<button class="b o" id="alerte" type="button" hidden><svg class="i"><use href="#bell"/></svg>{{ $L('M’avertir sur cet appareil', 'نبّهني على هذا الجهاز') }}</button>
@if ($g['whatsapp'])<a class="b o" target="_blank" rel="noopener" href="https://wa.me/{{ $g['whatsapp'] }}?text={{ rawurlencode($L("Bonjour, à propos de ma commande $o->number : ", "السلام عليكم، بخصوص طلبي $o->number: ")) }}"><svg class="i"><use href="#wa"/></svg>WhatsApp</a>@endif</div>
@if (! $o->paid && ! $stop && (App\Services\YouCanPay::actif() || App\Services\Cmi::actif()) && $o->pay_method === 'cmi')<div class="cpt"><svg class="i"><use href="#card"/></svg><span>{{ request('carte') === 'indisponible' ? $L('La page de paiement ne répond pas. Votre commande est enregistrée, réessayez dans un instant.', 'صفحة الدفع لا تستجيب. طلبك مسجل، حاول بعد قليل.') : (request('carte') ? $L('Le paiement n’est pas encore confirmé. S’il vient d’être accepté, cette page se met à jour toute seule.', 'لم يتأكد الدفع بعد. إذا تم قبوله للتو فستتحدث الصفحة تلقائياً.') : $L('Votre commande attend le paiement par carte.', 'طلبك في انتظار الدفع بالبطاقة.')) }} <a href="{{ route('payer', $o->token) }}">{{ $L('Payer maintenant', 'ادفع الآن') }}</a></span></div>@endif
<p class="sm mut" id="alerte-t" role="status" style="margin:-14px 0 20px" hidden></p>

@if (session('ok'))@php $m = explode('|', session('ok')); @endphp<p class="ok-m" role="status">{{ $m[$i] ?? $m[0] }}</p>@endif

<section class="bx"><h2>{{ $L('Suivi de la livraison', 'تتبع التوصيل') }}</h2>
@if ($stop)<p class="stop">{{ $L('Commande', 'الطلب') }} {{ $ar ? $o->statut() : mb_strtolower($o->statut()) }} · {{ $date($o->updated_at) }}</p>
@else<ol class="et" style="list-style:none">@foreach ($etapes as $e)
<li @class(['ok' => isset($dates[$e])])><i><svg class="i"><use href="#ok"/></svg></i>{{ config("boutique.statuts.$e")[$i] }}@isset($dates[$e])<small>{{ $date($dates[$e], 'D MMM, HH:mm') }}</small>@endisset</li>@endforeach</ol>
@if ($o->status !== 'livree')<div class="eta"><svg class="i"><use href="#truck"/></svg><div><b>{{ $L('Livraison prévue', 'التوصيل المتوقع') }} {{ $o->eta_from->eq($o->eta_to) ? $date($o->eta_from) : $L('entre le ', 'بين ').$date($o->eta_from).$L(' et le ', ' و').$date($o->eta_to) }}</b><span class="sm">{{ $L('Entre ', 'ما بين ') }}<bdi>{{ $ar ? preg_replace('/(\d+) h à (\d+) h/', '$1:00 – $2:00', $g['creneau']) : str_replace(' à ', ' et ', $g['creneau']) }}</bdi>. {{ $L('Le livreur appelle avant de passer.', 'يتصل عامل التوصيل قبل المرور.') }}</span></div></div>@endif
@php $et = $o->events->where('status', 'etape')->reverse(); @endphp
@if ($et->count())<ul class="tr">@foreach ($et as $e)<li><b><bdi>{{ $ar ? (App\Services\Boutique::ville($e->place)['n'][1] ?? $e->place) : $e->place }}</bdi></b><span>{{ $ar ? config('boutique.etapes')[$e->note] ?? $e->note : $e->note }}</span><small><bdi>{{ $date($e->created_at, 'D MMM, HH:mm') }}</bdi></small></li>@endforeach</ul>@endif
@if ($o->carrier || $o->tracking_number)<p style="margin-top:14px">{{ $o->carrier ?: $L('Transporteur', 'شركة الشحن') }}@if ($o->tracking_number) : <b dir="ltr">{{ $o->tracking_number }}</b>@endif @if ($o->lienTransporteur()) <a style="color:var(--g);font-weight:600" target="_blank" rel="noopener" href="{{ $o->lienTransporteur() }}">{{ $L('Suivre chez le transporteur', 'التتبع لدى شركة الشحن') }}</a>@endif</p>@endif
@endif</section>

<section class="fa"><div class="hd"><span class="logo"><svg class="i"><use href="#leaf"/></svg>{{ $c['entete']['nom'][$i] }}</span>
<dl><dt>{{ $o->invoice_number ? $L('Facture', 'فاتورة') : $L('Bon de commande', 'وصل الطلب') }}</dt><dd><bdi>{{ $o->invoice_number ?? $o->number }}</bdi></dd>@if ($o->invoice_number)<dt>{{ $L('Commande', 'الطلب') }}</dt><dd><bdi>{{ $o->number }}</bdi></dd>@endif<dt>{{ $L('Date', 'التاريخ') }}</dt><dd><bdi>{{ ($o->invoiced_at ?? $o->created_at)->format('d/m/Y') }}</bdi></dd></dl></div>
<div class="ad"><div><h3>{{ $L('Livraison à', 'التوصيل إلى') }}</h3><b>{{ $o->name }}</b><br>{{ $o->address }}<br><bdi>{{ $o->postal_code }}</bdi> {{ $ar ? $o->city_ar : $o->city }}<br><bdi>{{ $o->phone }}</bdi>@if ($o->note)<br><span class="mut sm">{{ $o->note }}</span>@endif</div>
<div><h3>{{ $L('Paiement', 'الدفع') }}</h3><b>{{ config("boutique.paiements.$o->pay_method")[$i] }}</b><br>{{ $o->paid ? ($o->payment_test ? $L('Paiement de test, aucun débit', 'دفع تجريبي بدون خصم') : $L('Payé', 'مدفوع')) : $L('À régler', 'في انتظار الدفع') }}
@if ($o->pay_method === 'vir' && ! $o->paid)<br>{{ $g['banque'] }}<br><b dir="ltr">{{ $g['rib'] }}</b><br><span class="sm">{{ $L("Motif : $o->number", "المرجع: $o->number") }}</span>@endif</div></div>
@foreach ($o->items as $x)<div class="li">@if ($x->photo)<img src="{{ $x->photo }}" alt="">@else<span></span>@endif<div><b>{{ $x->name[$i] }}</b><div class="sm mut">{{ $x->format[$i] }} · {{ $x->qty }} × {{ $dh($x->price) }}</div></div><div class="r">{{ $dh($x->price * $x->qty) }}</div></div>@endforeach
<div class="to"><div><span>{{ $L('Sous-total', 'المجموع الفرعي') }}</span><span>{{ $dh($o->subtotal) }}</span></div>
@if ($o->discount)<div><span>{{ $L('Remise', 'الخصم') }}</span><span><bdi>−</bdi> {{ $dh($o->discount) }}</span></div>@endif
<div><span>{{ $L('Livraison', 'التوصيل') }}</span><span>{{ $o->shipping ? $dh($o->shipping) : $L('Offerte', 'مجاني') }}</span></div><div class="T"><span>{{ $L('Total', 'المجموع') }}</span><span>{{ $dh($o->total) }}</span></div></div>
@if ($o->pay_method === 'cod' && ! $o->paid && ! $stop)<div class="cd"><span>{{ $L('À payer au livreur', 'المبلغ المستحق عند الاستلام') }}</span><span>{{ $dh($o->total) }}</span></div>@endif</section>
@if (! $o->customer_id && ! auth('client')->check())<section class="bx np" id="compte"><h2 style="margin-bottom:6px">{{ $L('Votre compte est presque prêt', 'حسابك شبه جاهز') }}</h2>
@if ($connu)<p>{{ $L('Vous avez déjà un compte avec ce téléphone ou cet e-mail.', 'لديك حساب بهذا الهاتف أو البريد.') }} <a class="lk" href="{{ route('client.connexion', ['commande' => $o->token]) }}">{{ $L('Ajouter cette commande à mon compte', 'إضافة هذا الطلب إلى حسابي') }}</a></p>
@else<p class="mut">{{ $L('Vos coordonnées sont déjà enregistrées. Choisissez seulement un mot de passe pour retrouver vos commandes.', 'معلوماتك مسجلة. اختر فقط كلمة مرور للعودة إلى طلباتك.') }}</p>
@if ($errors->has('password'))@php $m = explode('|', $errors->first('password')); @endphp<p class="er" role="alert" style="margin-top:8px">{{ $m[$i] ?? $m[0] }}</p>@endif
<form class="mp" method="post" action="{{ route('commande.compte', [$o->token, 'l' => $o->lang]) }}">@csrf<div><label for="mp" class="sm">{{ $L('Mot de passe (8 caractères minimum)', 'كلمة المرور (8 أحرف على الأقل)') }}</label><input id="mp" name="password" type="password" dir="ltr" minlength="8" autocomplete="new-password" required></div><button class="b">{{ $L('Activer mon compte', 'تفعيل حسابي') }}</button></form>
<p class="sm mut">{{ $L('C’est facultatif : votre commande est déjà enregistrée.', 'هذا اختياري: طلبك مسجل بالفعل.') }}</p>@endif</section>@endif
<script type="application/json" id="cd">{!! json_encode(['maj' => $o->updated_at->timestamp, 'url' => route('commande.etat', [$o->token, 'l' => $o->lang]), 'fini' => $stop || $o->status === 'livree', 'T' => ['on' => $L('C’est activé. Laissez cette page ouverte, même en arrière-plan, pour être averti.', 'تم التفعيل. اترك هذه الصفحة مفتوحة ولو في الخلفية ليصلك التنبيه.'), 'non' => $L('Les notifications sont bloquées dans votre navigateur. Cette page se met quand même à jour toute seule.', 'الإشعارات محظورة في متصفحك. هذه الصفحة تتحدث تلقائياً على أي حال.'), 'titre' => $L("Commande $o->number", "الطلب $o->number")]], JSON_HEX_TAG | JSON_UNESCAPED_UNICODE) !!}</script>
</main>
<script>
/* Changement de langue sur place : position et saisie conservées */
let boucle;const demarre=()=>{clearInterval(boucle);const c=JSON.parse(document.getElementById('cd').textContent),b=document.getElementById('alerte'),m=document.getElementById('alerte-t'),T=c.T;
const dit=t=>{m.textContent=t;m.hidden=false;b.hidden=true};
if(!c.fini&&'Notification' in window&&'serviceWorker' in navigator){if(Notification.permission==='granted')dit(T.on);else if(Notification.permission==='default')b.hidden=false}
b.onclick=async()=>dit(await Notification.requestPermission()==='granted'?T.on:T.non);
document.getElementById('lg').onclick=async e=>{const l=document.documentElement.lang==='ar'?'fr':'ar',h=document.documentElement,u=new URL(location.href);u.searchParams.set('l',l);u.hash='';e.currentTarget.disabled=true;
 try{const m=ancre();const d=new DOMParser().parseFromString(await(await fetch(u)).text(),'text/html'),v={};document.querySelectorAll('main input:not([type=hidden])').forEach(i=>v[i.id]=i.value);
 document.querySelector('.top').replaceWith(d.querySelector('.top'));document.querySelector('main').replaceWith(d.querySelector('main'));h.lang=l;h.dir=l==='ar'?'rtl':'ltr';document.title=d.title;history.replaceState(null,'',u);
 for(const k in v){const i=document.getElementById(k);if(i)i.value=v[k]}try{const s=JSON.parse(localStorage.getItem('warqa')||'{}');s.lang=l;localStorage.setItem('warqa',JSON.stringify(s))}catch(x){}
 self.oeil?.();demarre();m()}catch(x){location.href=u}};
if(!c.fini)boucle=setInterval(async()=>{try{const d=await(await fetch(c.url)).json();if(d.maj===c.maj)return;
 if('Notification' in window&&Notification.permission==='granted'){const r=await navigator.serviceWorker.getRegistration();await r?.showNotification(T.titre,{body:d.texte,icon:'/icones/192.png',tag:c.url,data:{url:location.href}})}
 if(!document.getElementById('mp')?.value)location.reload()}catch(e){}},30000)};
if('serviceWorker' in navigator)navigator.serviceWorker.register('/sw.js').catch(()=>{});demarre();
</script>
@endsection
