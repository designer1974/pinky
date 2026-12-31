@extends('admin.cadre') @section('t', 'Visiteurs')
@php $barres = function ($l) { $m = max(1, collect($l)->max(fn ($x) => $x[1])); return collect($l)->map(fn ($x) => [$x[0], $x[1], round($x[1] / $m * 100, 1)]); }; @endphp
@section('c')
<div class="hd"><h1>Visiteurs</h1></div>
<dl class="hero" style="margin-top:0"><div><dt><span class="pt"></span>En ligne maintenant</dt><dd id="enl">…</dd></div><div><dt>Visites, 7 jours</dt><dd>{{ $visites }}</dd></div><div><dt>Pages vues, 7 jours</dt><dd>{{ $vues }}</dd></div><div><dt>Commandes, 7 jours</dt><dd>{{ $commandes }}</dd></div></dl>
<div class="g2"><section class="bx"><h2>Produits les plus vus, 7 jours</h2>@forelse ($barres($produits) as $x)<div class="hb"><div><span>{{ $x[0] }}</span><b>{{ $x[1] }}</b></div><i style="width:{{ $x[2] }}%"></i></div>@empty<p class="mut">Pas encore de visite.</p>@endforelse</section>
<div><section class="bx"><h2>En direct</h2><ul class="vi" id="vis"><li class="mut">Chargement…</li></ul></section>
<section class="bx"><h2>Pages, 7 jours</h2>@forelse ($barres($pages) as $x)<div class="hb"><div><span>{{ $x[0] }}</span><b>{{ $x[1] }}</b></div><i style="width:{{ $x[2] }}%"></i></div>@empty<p class="mut">Pas encore de visite.</p>@endforelse</section>
<section class="bx"><h2>Appareils, 7 jours</h2><ul class="vi">@forelse ($appareils as $k => $n)<li><span>{{ $k }}</span><b>{{ $n }}</b></li>@empty<li class="mut">Pas encore de visite.</li>@endforelse</ul></section></div></div>
<p class="sm mut">Mesure anonyme : ni nom, ni adresse IP. Actualisation toutes les 10 secondes.</p>
@endsection
