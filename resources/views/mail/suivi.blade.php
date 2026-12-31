@php $ar = $o->lang === 'ar'; $i = $ar ? 1 : 0; $j = fn ($d) => $d->locale($ar ? 'ar_MA' : 'fr')->isoFormat('dddd D MMMM'); @endphp
@extends('mail.cadre')
@section('m')
<p style="margin:0 0 12px">{{ $o->l("Bonjour $o->name,", "السلام عليكم {$o->name}،") }}</p>
<p style="margin:0 0 16px;font-size:20px;font-weight:bold;color:#07472a">{{ $o->l('Commande', 'الطلب') }} {{ $o->number }} : {{ $ar ? $o->statut() : mb_strtolower($o->statut()) }}</p>
@if (! in_array($o->status, ['livree', 'annulee', 'retournee']))<p style="margin:0 0 16px">{{ $o->l('Livraison prévue : ', 'التوصيل المتوقع: ') }}{{ $j($o->eta_from) }}@if (! $o->eta_from->eq($o->eta_to)) {{ $o->l('au', 'إلى') }} {{ $j($o->eta_to) }}@endif</p>@endif
@foreach ($o->items as $x)<p style="margin:0;padding:8px 0;border-bottom:1px solid #d8e4d3">{{ $x->qty }} × {{ $x->name[$i] }}, {{ $x->format[$i] }}</p>@endforeach
<p style="margin:16px 0 20px;font-weight:bold">{{ $o->l('Total', 'المجموع') }} : {{ $o->total }} {{ $o->l('DH', 'درهم') }}</p>
<a href="{{ route('commande', $o->token) }}" style="display:inline-block;background:#0b7d3c;color:#fff;text-decoration:none;font-weight:bold;padding:13px 22px;border-radius:8px">{{ $o->l('Suivre ma commande', 'تتبع طلبي') }}</a>
@if ($o->status === 'nouvelle' && ! $o->customer_id)<p style="margin:22px 0 8px;font-weight:bold">{{ $o->l('Votre compte est presque prêt', 'حسابك شبه جاهز') }}</p><p style="margin:0">{{ $o->l('Vos coordonnées sont déjà enregistrées. Il ne manque qu’un mot de passe.', 'معلوماتك مسجلة. بقي فقط اختيار كلمة المرور.') }} <a href="{{ route('commande', $o->token) }}#compte" style="color:#0b7d3c;font-weight:bold">{{ $o->l('Activer mon compte', 'تفعيل حسابي') }}</a></p>@endif
@endsection
