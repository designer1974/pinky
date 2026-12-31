@extends('admin.cadre') @section('t', 'Réglages')
@php $ch = function ($k, $t, $x = '') use ($g) { return new Illuminate\Support\HtmlString('<div class="f"><label for="'.$k.'">'.e($t).'</label><input id="'.$k.'" name="'.$k.'" value="'.e(old($k, $g[$k])).'" '.$x.'></div>'); };
$ca = fn ($k, $t) => new Illuminate\Support\HtmlString('<label class="ck"><input type="checkbox" name="'.$k.'" value="1" '.((old('_token') ? old($k) : $g[$k]) ? 'checked' : '').'>'.e($t).'</label>'); @endphp
@section('c')
<div class="hd"><h1>Réglages</h1></div>
<form method="post" action="{{ route('admin.reglages') }}">@csrf<div class="g2"><div>
<section class="bx"><h2>Livraison</h2><table class="ta"><thead><tr><th>Zone</th><th>Frais en DH</th><th>Jours, minimum</th><th>Jours, maximum</th></tr></thead><tbody>@foreach (['a' => 'Casablanca', 'b' => 'Grandes villes', 'c' => 'Autres villes', 'd' => 'Sud et villes éloignées'] as $z => $t)<tr><td>{{ $t }}</td>@foreach (['Frais en DH', 'Jours, minimum', 'Jours, maximum'] as $j => $n)<td data-l="{{ $n }}"><input style="max-width:110px" type="number" min="{{ $j ? 1 : 0 }}" name="zones[{{ $z }}][{{ $j }}]" aria-label="{{ $t }}, {{ $n }}" value="{{ old("zones.$z.$j", $g['zones'][$z][$j]) }}" required></td>@endforeach</tr>@endforeach</tbody></table>
<div class="fr2" style="margin-top:14px">{{ $ch('gratuit', 'Livraison offerte dès (DH)', 'type="number" min="0" required') }}{{ $ch('creneau', 'Heures de livraison', 'required') }}</div></section>
<section class="bx"><h2>Entreprise (facture et étiquettes)</h2><div class="fr2">{{ $ch('societe', 'Raison sociale') }}{{ $ch('adresse', 'Adresse') }}{{ $ch('telephone', 'Téléphone') }}{{ $ch('email', 'E-mail', 'type="email"') }}{{ $ch('ice', 'ICE') }}{{ $ch('if', 'Identifiant fiscal (IF)') }}{{ $ch('rc', 'Registre de commerce (RC)') }}{{ $ch('tva', 'Taux de TVA inclus, en %', 'type="number" min="0" max="50" step="any"') }}</div></section>
</div><div>
<section class="bx"><h2>WhatsApp</h2>{{ $ch('whatsapp', 'Numéro international', 'inputmode="tel" placeholder="212612345678"') }}</section>
<section class="bx"><h2>Code promo</h2>{{ $ca('promo_active', 'Code actif') }}{{ $ch('promo_code', 'Code') }}{{ $ch('promo_taux', 'Remise en %', 'type="number" min="0" max="90" required') }}</section>
<section class="bx"><h2>Virement bancaire</h2>{{ $ca('virement', 'Proposer le virement') }}{{ $ch('banque', 'Banque') }}{{ $ch('rib', 'RIB') }}</section>
<section class="bx"><h2>Impression</h2>{{ $ca('impression_auto', 'Imprimer les étiquettes dès la confirmation') }}</section>
<button class="b" style="width:100%">Enregistrer les réglages</button></div></div></form>
@endsection
