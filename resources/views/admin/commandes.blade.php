@extends('admin.cadre') @section('t', 'Commandes')
@section('c')
<div class="hd"><h1>Commandes</h1></div>
<form class="rc"><input type="search" name="q" value="{{ $q }}" placeholder="Numéro, nom, téléphone ou ville" aria-label="Rechercher une commande">@if ($s)<input type="hidden" name="statut" value="{{ $s }}">@endif<button class="b">Chercher</button></form>
<div class="fl"><a href="{{ route('admin.commandes', array_filter(['q' => $q])) }}" @if (! $s) aria-current="true" @endif>Toutes</a>@foreach (config('boutique.statuts') as $k => $x)<a href="{{ route('admin.commandes', array_filter(['statut' => $k, 'q' => $q])) }}" @if ($s === $k) aria-current="true" @endif>{{ $x[0] }} <b>{{ $n[$k] ?? 0 }}</b></a>@endforeach</div>
<section class="bx">@include('admin.lignes')</section>@include('admin.pages')
@endsection
