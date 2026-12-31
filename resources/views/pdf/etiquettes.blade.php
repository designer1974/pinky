@php
  $px = fn ($n) => round($n * $k, 2); $cb = 'data:image/svg+xml;base64,'.base64_encode(App\Services\Documents::codeBarres($o->number));
  $arabe = fn ($t) => preg_match('/\p{Arabic}/u', $t) ? 'rtl' : 'ltr'; $n = $o->items->sum('qty');
@endphp
@if (! $pdf)<!DOCTYPE html><html lang="fr"><head><meta charset="utf-8"><title>Etiquettes {{ $o->number }}</title>@endif
<style>
@if (! $pdf) @page{size:{{ $k > 1 ? '105mm 148mm' : '74mm 105mm' }};margin:0} html,body{margin:0} .p{height:{{ $k > 1 ? 147.5 : 104.5 }}mm;overflow:hidden;break-after:page} .p:last-child{break-after:auto} @endif
body{font-family:{!! $pdf ? 'dejavusans' : '"DejaVu Sans",Tahoma,Arial,sans-serif' !!};color:#000;font-size:{{ $px(7.5) }}pt;line-height:1.25}
table{width:100%;border-collapse:collapse}td{padding:0;vertical-align:top}.p{padding:{{ $px(3) }}mm {{ $px(3.5) }}mm;box-sizing:border-box}
</style>
@if (! $pdf)</head><body>@endif
@foreach (['Exemplaire colis', 'Exemplaire magasin'] as $j => $ex)
@if ($pdf && $j)<pagebreak />@endif
<div class="p">
<table><tr><td style="font-size:{{ $px(10) }}pt;font-weight:bold">{{ $nom }}</td><td style="text-align:right;font-size:{{ $px(6.5) }}pt">{{ $ex }}<br>{{ $o->created_at->format('d/m/Y') }}</td></tr></table>
@if ($g['telephone'] || $g['adresse'])<div style="font-size:{{ $px(6.5) }}pt">{{ $g['adresse'] }} {{ $g['telephone'] }}</div>@endif
<div style="border-top:0.4mm solid #000;margin-top:{{ $px(1.5) }}mm;padding-top:{{ $px(2) }}mm">
<div style="font-size:{{ $px(12) }}pt;font-weight:bold" dir="{{ $arabe($o->name) }}">{{ $o->name }}</div>
<div style="font-size:{{ $px(11) }}pt;font-weight:bold" dir="ltr">{{ $o->phone }}</div>
<div style="font-size:{{ $px(9) }}pt;margin-top:{{ $px(1) }}mm" dir="{{ $arabe($o->address) }}">{{ $o->address }}</div>
<div style="font-size:{{ $px(14) }}pt;font-weight:bold;margin-top:{{ $px(1) }}mm">{{ $o->postal_code }} {{ $o->city }}</div>
@if ($o->note)<div style="margin-top:{{ $px(1) }}mm" dir="{{ $arabe($o->note) }}">{{ $o->note }}</div>@endif</div>
<table style="margin-top:{{ $px(2) }}mm"><tr><td style="border:0.6mm solid #000;padding:{{ $px(1.5) }}mm {{ $px(2) }}mm;text-align:center"><span style="font-size:{{ $px(8) }}pt">{{ $o->aEncaisser() ? ($o->pay_method === 'cod' ? 'À encaisser' : 'En attente de virement') : 'Déjà payé' }}</span><br><b style="font-size:{{ $px(16) }}pt">{{ $o->aEncaisser() ? number_format($o->aEncaisser(), 0, ',', ' ').' DH' : '0 DH' }}</b></td></tr></table>
<div style="text-align:center;margin-top:{{ $px(2.5) }}mm"><img src="{{ $cb }}" style="width:{{ $px(58) }}mm;height:{{ $px(13) }}mm"><br><b style="font-size:{{ $px(9) }}pt">{{ $o->number }}</b></div>
@if ($j)<div style="border-top:0.2mm solid #000;margin-top:{{ $px(1.5) }}mm;padding-top:{{ $px(1) }}mm;font-size:{{ $px(6.5) }}pt">@foreach ($o->items->take(5) as $x)<div>{{ $x->qty }} × {{ Str::limit($x->name[0], 30) }}, {{ $x->size }}</div>@endforeach @if ($o->items->count() > 5)<div>+ {{ $o->items->count() - 5 }} autres produits</div>@endif</div>
@else<div style="margin-top:{{ $px(1.5) }}mm;font-size:{{ $px(7) }}pt;text-align:center">{{ $n }} article{{ $n > 1 ? 's' : '' }} · livraison le {{ $o->eta_from->format('d/m') }}@if (! $o->eta_from->eq($o->eta_to)) au {{ $o->eta_to->format('d/m') }}@endif · {{ $g['creneau'] }}</div>@endif
</div>
@endforeach
@if (! $pdf)</body></html>@endif
