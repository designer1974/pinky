@extends('partials.page', ['titre' => $o->l('Paiement', 'الدفع'), 'langue' => $o->lang])
@section('tete')<meta name="robots" content="noindex"><link rel="stylesheet" href="{{ asset('css/commande.css') }}">@endsection
@section('corps')
<main class="w pg pt2"><h1>{{ $o->l('Paiement sécurisé', 'الدفع الآمن') }}</h1><p class="mut">{{ $o->l('Vous allez sur la page du CMI. Votre carte n’est jamais enregistrée ici.', 'ستنتقل إلى صفحة CMI. لا يتم حفظ بطاقتك هنا أبداً.') }}</p>
<form id="cmi" method="post" action="{{ $url }}" style="margin-top:20px">@foreach ($p as $k => $v)<input type="hidden" name="{{ $k }}" value="{{ $v }}">@endforeach<button class="b" style="width:100%">{{ $o->l('Payer', 'ادفع') }} {{ $o->total }} {{ $o->l('DH', 'درهم') }}</button></form></main>
<script>document.getElementById('cmi').submit()</script>
@endsection
