@extends('admin.cadre') @section('t', 'Tableau de bord')
@php $u = auth()->user(); $dh = fn ($n) => number_format($n, 0, ',', "\u{A0}").' DH'; $max = max(1, $ventes->max('t')); $argent = $u->role !== 'magasin' && $u->peut('commandes'); @endphp
@section('c')
<div class="hd"><h1>Bonjour {{ $u->name }}</h1></div>
@if ($u->peut('commandes') || $u->peut('visiteurs'))<dl class="hero" style="margin-top:0">
@if ($u->peut('visiteurs'))<div><dt><span class="pt"></span>En ligne maintenant</dt><dd id="enl">…</dd></div>@endif
@if ($u->peut('commandes'))<div><dt>À confirmer</dt><dd>{{ $n['nouvelle'] ?? 0 }}</dd></div><div><dt>À préparer et expédier</dt><dd>{{ ($n['confirmee'] ?? 0) + ($n['preparee'] ?? 0) }}</dd></div>@endif
@if ($argent)<div><dt>Commandes du jour</dt><dd>{{ $dh($jour->t) }}</dd></div>@endif</dl>@endif
<div class="g2"><div>
@if ($argent)<section class="bx"><h2>Commandes des 14 derniers jours, en DH</h2><div class="bars">@foreach ($ventes as $v)<div tabindex="0" aria-label="{{ $v['d']->format('d/m') }} : {{ $dh($v['t']) }}, {{ $v['n'] }} commandes"><span class="tp">{{ $dh($v['t']) }} · {{ $v['n'] }} cmd</span><i style="height:{{ round($v['t'] / $max * 100, 1) }}%"></i><small>{{ $v['d']->format('d/m') }}</small></div>@endforeach</div>
<details class="sm" style="margin-top:12px"><summary class="mut">Voir en tableau</summary><table><tr><th>Jour</th><th class="n">Commandes</th><th class="n">Montant</th></tr>@foreach ($ventes->reverse() as $v)<tr><td>{{ $v['d']->format('d/m/Y') }}</td><td class="n">{{ $v['n'] }}</td><td class="n">{{ $dh($v['t']) }}</td></tr>@endforeach</table></details>
<p class="sm mut" style="margin-top:12px">Reste à encaisser sur les commandes confirmées : <b>{{ $dh($encaisser) }}</b></p></section>@endif
@if ($u->peut('commandes'))<section class="bx"><h2>Dernières commandes</h2>@include('admin.lignes', ['l' => $l])</section>@endif
@if (! $u->peut('commandes'))<section class="bx"><h2>Votre espace</h2><div class="ac"><a class="b" href="{{ route('admin.produits') }}">Gérer les produits</a><a class="b o" href="{{ route('admin.site') }}">Modifier le site</a></div></section>@endif
</div>@if ($u->peut('visiteurs'))<section class="bx"><h2>Sur le site en ce moment</h2><ul class="vi" id="vis"><li class="mut">Chargement…</li></ul></section>@endif</div>
@endsection
