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
<div class="top"><div class="w"><a class="logo" href="/"><svg class="i"><use href="#leaf"/></svg>{{ $c['entete']['nom'][$i] }}</a><a class="lk" style="display:inline-flex;align-items:center" href="/#catalogue">{{ $L('Retour à la boutique', 'العودة إلى المتجر') }}</a></div></div>
<main class="w pg">
@if ($o->status === 'nouvelle')
<h1>{{ $L("Merci $o->name, votre commande est enregistrée", "شكراً {$o->name}، تم تسجيل طلبك") }}</h1>
<p class="mut">{{ $L("Nous vous appelons au $o->phone pour la confirmer avant l’envoi. Gardez cette page : elle suit votre colis.", "سنتصل بك على الرقم \u{2068}$o->phone\u{2069} لتأكيده قبل الإرسال. احتفظ بهذه الصفحة لتتبع طردك.") }}</p>
@else
<h1>{{ $L('Commande', 'الطلب') }} <bdi>{{ $o->number }}</bdi> : {{ $ar ? $o->statut() : mb_strtolower($o->statut()) }}</h1>
@endif
<div class="act"><a class="b" href="{{ route('commande.facture', $o->token) }}">{{ $o->invoice_number ? $L('Télécharger la facture PDF', 'تحميل الفاتورة PDF') : $L('Télécharger le bon en PDF', 'تحميل وصل الطلب PDF') }}</a>
<button class="b o" id="alerte" type="button" hidden><svg class="i"><use href="#bell"/></svg>{{ $L('M’avertir sur cet appareil', 'نبّهني على هذا الجهاز') }}</button>
@if ($g['whatsapp'])<a class="b o" target="_blank" rel="noopener" href="https://wa.me/{{ $g['whatsapp'] }}?text={{ rawurlencode($L("Bonjour, à propos de ma commande $o->number : ", "السلام عليكم، بخصوص طلبي $o->number: ")) }}"><svg class="i"><use href="#wa"/></svg>WhatsApp</a>@endif</div>
@if (! $o->paid && ! $stop && App\Services\Cmi::actif() && $o->pay_method === 'cmi')<div class="cpt"><svg class="i"><use href="#card"/></svg><span>{{ request('carte') ? $L('Le paiement n’est pas encore confirmé. S’il vient d’être accepté, cette page se met à jour toute seule.', 'لم يتأكد الدفع بعد. إذا تم قبوله للتو فستتحدث الصفحة تلقائياً.') : $L('Votre commande attend le paiement par carte.', 'طلبك في انتظار الدفع بالبطاقة.') }} <a href="{{ route('payer', $o->token) }}">{{ $L('Payer maintenant', 'ادفع الآن') }}</a></span></div>@endif
<p class="sm mut" id="alerte-t" role="status" style="margin:-14px 0 20px" hidden></p>

@if (! $o->customer_id)<p class="cpt np"><svg class="i"><use href="#user"/></svg><span>{{ $L('Retrouvez toutes vos commandes au même endroit.', 'اعثر على جميع طلباتك في مكان واحد.') }} <a href="{{ route('client.inscription', ['commande' => $o->token]) }}">{{ $L('Créer mon compte', 'إنشاء حساب') }}</a></span></p>@endif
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
<div><h3>{{ $L('Paiement', 'الدفع') }}</h3><b>{{ config("boutique.paiements.$o->pay_method")[$i] }}</b><br>{{ $o->paid ? $L('Payé', 'مدفوع') : $L('À régler', 'في انتظار الدفع') }}
@if ($o->pay_method === 'vir' && ! $o->paid)<br>{{ $g['banque'] }}<br><b dir="ltr">{{ $g['rib'] }}</b><br><span class="sm">{{ $L("Motif : $o->number", "المرجع: $o->number") }}</span>@endif</div></div>
@foreach ($o->items as $x)<div class="li">@if ($x->photo)<img src="{{ $x->photo }}" alt="">@else<span></span>@endif<div><b>{{ $x->name[$i] }}</b><div class="sm mut">{{ $x->format[$i] }} · {{ $x->qty }} × {{ $dh($x->price) }}</div></div><div class="r">{{ $dh($x->price * $x->qty) }}</div></div>@endforeach
<div class="to"><div><span>{{ $L('Sous-total', 'المجموع الفرعي') }}</span><span>{{ $dh($o->subtotal) }}</span></div>
@if ($o->discount)<div><span>{{ $L('Remise', 'الخصم') }}</span><span><bdi>−</bdi> {{ $dh($o->discount) }}</span></div>@endif
<div><span>{{ $L('Livraison', 'التوصيل') }}</span><span>{{ $o->shipping ? $dh($o->shipping) : $L('Offerte', 'مجاني') }}</span></div><div class="T"><span>{{ $L('Total', 'المجموع') }}</span><span>{{ $dh($o->total) }}</span></div></div>
@if ($o->pay_method === 'cod' && ! $o->paid && ! $stop)<div class="cd"><span>{{ $L('À payer au livreur', 'المبلغ المستحق عند الاستلام') }}</span><span>{{ $dh($o->total) }}</span></div>@endif</section>
</main>
<script>
{const maj={{ $o->updated_at->timestamp }},url={{ Js::from(route('commande.etat', $o->token)) }},fini={{ $stop || $o->status === "livree" ? "true" : "false" }},b=document.getElementById('alerte'),m=document.getElementById('alerte-t');
const T={{ Js::from(['on' => $L('C’est activé. Laissez cette page ouverte, même en arrière-plan, pour être averti.', 'تم التفعيل. اترك هذه الصفحة مفتوحة ولو في الخلفية ليصلك التنبيه.'), 'non' => $L('Les notifications sont bloquées dans votre navigateur. Cette page se met quand même à jour toute seule.', 'الإشعارات محظورة في متصفحك. هذه الصفحة تتحدث تلقائياً على أي حال.'), 'titre' => $L("Commande $o->number", "الطلب $o->number")]) }};
const dit=t=>{m.textContent=t;m.hidden=false;b.hidden=true};
if('serviceWorker' in navigator)navigator.serviceWorker.register('/sw.js').catch(()=>{});
if(!fini&&'Notification' in window&&'serviceWorker' in navigator){if(Notification.permission==='granted')dit(T.on);else if(Notification.permission==='default')b.hidden=false}
b.onclick=async()=>dit(await Notification.requestPermission()==='granted'?T.on:T.non);
if(!fini)setInterval(async()=>{try{const d=await(await fetch(url)).json();if(d.maj===maj)return;
 if('Notification' in window&&Notification.permission==='granted'){const r=await navigator.serviceWorker.getRegistration();await r?.showNotification(T.titre,{body:d.texte,icon:'/icones/192.png',tag:url,data:{url:location.href}})}
 location.reload()}catch(e){}},30000)}
</script>
@endsection
