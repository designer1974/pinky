@php
  $cb = 'data:image/svg+xml;base64,'.base64_encode(App\Services\Documents::codeBarres($o->number));
  $dir = fn ($t) => preg_match('/\p{Arabic}/u', (string) $t) ? 'rtl' : 'ltr'; $al = fn ($t) => $dir($t) === 'rtl' ? 'right' : 'left'; $n = $o->items->sum('qty');
@endphp
@if (! $pdf)<!DOCTYPE html><html lang="fr"><head><meta charset="utf-8"><title>Etiquettes {{ $o->number }}</title>@endif
<style>
@if (! $pdf) @page{size:A4 portrait;margin:0} html,body{margin:0} .d{height:148mm;overflow:hidden;box-sizing:border-box} @endif
body{font-family:{!! $pdf ? 'dejavusans' : '"DejaVu Sans",Tahoma,Arial,sans-serif' !!};color:#000;font-size:10pt;line-height:1.3}
table{width:100%;border-collapse:collapse}td{padding:0;vertical-align:top}.d{padding:8mm 10mm 0}.c{border:0.5mm solid #000}.c td{border:0.3mm solid #000;padding:3mm}.t{font-size:8pt;font-weight:bold}
</style>
@if (! $pdf)</head><body>@endif
@foreach (['Exemplaire colis', 'Exemplaire magasin'] as $j => $ex)
@if ($pdf)<div style="position:absolute;left:0;top:{{ $j * 148.5 }}mm;width:210mm;height:148mm">@endif
<div class="d" @if ($j) style="border-top:0.2mm dashed #000" @endif>
<table><tr><td style="font-size:17pt;font-weight:bold">{{ $nom }}</td><td style="text-align:right"><b>{{ $ex }}</b><br>{{ $o->created_at->format('d/m/Y') }}</td></tr></table>
<table class="c" style="margin-top:3mm">
<tr><td style="width:38%"><div class="t">EXPÉDITEUR</div><b>{{ $g['societe'] ?: $nom }}</b><br>{{ $g['adresse'] }}@if ($g['telephone'])<br>Tél. {{ $g['telephone'] }}@endif</td>
<td rowspan="2" style="padding:4mm"><div class="t">DESTINATAIRE</div>
<div style="font-size:18pt;font-weight:bold;text-align:{{ $al($o->name) }}" dir="{{ $dir($o->name) }}">{{ $o->name }}</div>
<div style="font-size:15pt;font-weight:bold">Tél. {{ $o->phone }}</div>
<div style="font-size:13pt;margin-top:2mm;text-align:{{ $al($o->address) }}" dir="{{ $dir($o->address) }}">{{ $o->address }}</div>
<div style="font-size:21pt;font-weight:bold;margin-top:2mm">{{ $o->postal_code }} {{ $o->city }}</div>
@if ($o->note)<div style="margin-top:2mm;text-align:{{ $al($o->note) }}" dir="{{ $dir($o->note) }}">{{ $o->note }}</div>@endif</td></tr>
<tr><td><div class="t">LIVRAISON PRÉVUE</div><b>{{ $o->eta_from->format('d/m/Y') }}@if (! $o->eta_from->eq($o->eta_to)) au {{ $o->eta_to->format('d/m/Y') }}@endif</b><br>{{ $g['creneau'] }}@if ($o->carrier)<br>{{ $o->carrier }} {{ $o->tracking_number }}@endif</td></tr>
<tr><td style="text-align:center"><span style="font-size:10pt">{{ $o->aEncaisser() ? ($o->pay_method === 'cod' ? 'À encaisser en espèces' : 'En attente de paiement') : 'Déjà payé' }}</span><br><b style="font-size:23pt">{{ number_format($o->aEncaisser(), 0, ',', ' ') }} DH</b></td>
<td style="text-align:center"><img src="{{ $cb }}" style="width:95mm;height:15mm"><br><b style="font-size:13pt">{{ $o->number }}</b>@if ($o->invoice_number) · {{ $o->invoice_number }}@endif</td></tr>
</table>
<div style="margin-top:2.5mm;font-size:8.5pt"><b>Contenu : {{ $n }} article{{ $n > 1 ? 's' : '' }}</b>@foreach ($o->items->take(6) as $x)<br>{{ $x->qty }} × {{ $x->name[0] }}, {{ $x->format[0] }}@endforeach @if ($o->items->count() > 6)<br>+ {{ $o->items->count() - 6 }} autres produits, voir la facture @endif</div>
</div>@if ($pdf)</div>@endif
@endforeach
@if (! $pdf)</body></html>@endif
