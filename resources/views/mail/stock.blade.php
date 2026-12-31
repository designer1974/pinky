@php $ar = $a->lang === 'ar'; $p = $a->product; @endphp
@extends('mail.cadre')
@section('m')
<p style="margin:0 0 16px;font-size:20px;font-weight:bold;color:#07472a">{{ $p->name[$ar ? 1 : 0] }} {{ $ar ? 'متوفر الآن' : 'est de nouveau disponible' }}</p>
<p style="margin:0 0 20px">{{ $ar ? 'طلبتَ أن ننبّهك عند توفره. المنتج غير محجوز لك.' : 'Vous aviez demandé à être averti. Le produit n’est pas réservé.' }}</p>
<a href="{{ url('/#produit-'.$p->slug) }}" style="display:inline-block;background:#0b7d3c;color:#fff;text-decoration:none;font-weight:bold;padding:13px 22px;border-radius:8px">{{ $ar ? 'عرض المنتج' : 'Voir le produit' }}</a>
@endsection
