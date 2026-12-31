@php
  $ar = $o->lang === 'ar'; $i = $ar ? 1 : 0; $L = fn ($f, $a) => $o->l($f, $a); $dh = fn ($n) => number_format($n, 2, ',', "\u{A0}");
  $fin = $ar ? 'left' : 'right'; $deb = $ar ? 'right' : 'left'; $tva = (float) $g['tva'];
  $pp = ['deb' => "padding-$deb:14mm", 'fin' => "padding-$fin:14mm"];
@endphp
<style>
body{font-size:9.5pt;color:#13281c;line-height:1.45}table{width:100%;border-collapse:collapse}td,th{vertical-align:top}
.hd td{background:#07472a;color:#fff;padding-top:11mm;padding-bottom:9mm}.t{color:#0b7d3c;font-weight:bold;font-size:9pt}
.l th{background:#eef6e3;color:#07472a;font-size:9pt;padding:3mm 2mm}.l td{border-bottom:0.2mm solid #d8e4d3;padding:3mm 2mm}
.s td{padding:1.4mm 2mm}.m{color:#53665a;font-size:8.5pt}
</style>
<table class="hd"><tr><td style="{{ $pp['deb'] }};width:52%"><div style="font-size:19pt;font-weight:bold">{{ $nom }}</div><div style="font-size:9pt;color:#cfe6d3">{{ $g['societe'] }}@if ($g['adresse'])<br><span dir="ltr">{{ $g['adresse'] }}</span>@endif @if ($g['telephone'])<br><span dir="ltr">{{ $g['telephone'] }}</span>@endif @if ($g['email'])<br>{{ $g['email'] }}@endif</div></td>
<td style="{{ $pp['fin'] }};text-align:{{ $fin }}"><div style="font-size:15pt;font-weight:bold">{{ $o->invoice_number ? $L('Facture', 'فاتورة') : $L('Bon de commande', 'وصل الطلب') }}</div><div>{{ $o->invoice_number ?? $o->number }}</div><div style="font-size:9pt;color:#cfe6d3">{{ $L('Date', 'التاريخ') }} : {{ ($o->invoiced_at ?? $o->created_at)->format('d/m/Y') }}@if ($o->invoice_number)<br>{{ $L('Commande', 'الطلب') }} : {{ $o->number }}@endif</div></td></tr></table>
<table style="margin-top:9mm"><tr><td style="{{ $pp['deb'] }};width:55%"><div class="t">{{ $L('Client et adresse de livraison', 'الزبون وعنوان التوصيل') }}</div><b>{{ $o->name }}</b><br>{{ $o->address }}<br>{{ $o->postal_code }} {{ $ar ? $o->city_ar : $o->city }}<br><span dir="ltr">{{ $o->phone }}</span></td>
<td style="{{ $pp['fin'] }}"><div class="t">{{ $L('Paiement', 'الدفع') }}</div><b>{{ config("boutique.paiements.$o->pay_method")[$i] }}</b><br>{{ $o->paid ? ($o->payment_test ? $L('Paiement de test', 'دفع تجريبي') : $L('Payé', 'مدفوع')) : $L('À régler', 'في انتظار الدفع') }}
<div class="t" style="margin-top:3mm">{{ $L('Livraison prévue', 'التوصيل المتوقع') }}</div>{{ $o->eta_from->format('d/m/Y') }}@if (! $o->eta_from->eq($o->eta_to)) {{ $L('au', 'إلى') }} {{ $o->eta_to->format('d/m/Y') }}@endif</td></tr></table>
<div style="padding:9mm 14mm 0">
<table class="l"><thead><tr><th style="text-align:{{ $deb }}">{{ $L('Produit', 'المنتج') }}</th><th style="width:16mm;text-align:center">{{ $L('Qté', 'الكمية') }}</th><th style="width:30mm;text-align:{{ $fin }}">{{ $L('Prix unitaire', 'ثمن الوحدة') }}</th><th style="width:32mm;text-align:{{ $fin }}">{{ $L('Montant (DH)', 'المبلغ (درهم)') }}</th></tr></thead><tbody>
@foreach ($o->items as $x)<tr><td><b>{{ $x->name[$i] }}</b><br><span class="m">{{ $x->format[$i] }}@if ($x->barcode) · {{ $x->barcode }}@endif</span></td><td style="text-align:center">{{ $x->qty }}</td><td style="text-align:{{ $fin }}">{{ $dh($x->price) }}</td><td style="text-align:{{ $fin }}">{{ $dh($x->price * $x->qty) }}</td></tr>@endforeach
</tbody></table>
<table style="margin-top:5mm;page-break-inside:avoid"><tr><td style="width:50%"></td><td><table class="s">
<tr><td>{{ $L('Sous-total', 'المجموع الفرعي') }}</td><td style="text-align:{{ $fin }}">{{ $dh($o->subtotal) }}</td></tr>
@if ($o->discount)<tr><td>{{ $L('Remise', 'الخصم') }}</td><td style="text-align:{{ $fin }}" dir="ltr">- {{ $dh($o->discount) }}</td></tr>@endif
<tr><td>{{ $L('Livraison', 'التوصيل') }}</td><td style="text-align:{{ $fin }}">{{ $o->shipping ? $dh($o->shipping) : $L('Offerte', 'مجاني') }}</td></tr>
@if ($o->invoice_number && $tva > 0)<tr class="m"><td>{{ $L('Dont TVA', 'منها ضريبة') }} {{ rtrim(rtrim(number_format($tva, 2, ',', ''), '0'), ',') }} %</td><td style="text-align:{{ $fin }}">{{ $dh($o->total - $o->total / (1 + $tva / 100)) }}</td></tr>@endif
<tr><td style="background:#0b7d3c;color:#fff;font-weight:bold;font-size:12pt;padding:3mm 2mm">{{ $L('Total', 'المجموع') }}</td><td style="background:#0b7d3c;color:#fff;font-weight:bold;font-size:12pt;padding:3mm 2mm;text-align:{{ $fin }}">{{ $dh($o->total) }} {{ $L('DH', 'درهم') }}</td></tr>
</table></td></tr></table>
@if ($o->pay_method === 'cod' && ! $o->paid)<div style="margin-top:7mm;background:#eef6e3;padding:4mm;font-weight:bold;color:#07472a">{{ $L('À payer au livreur en espèces : ', 'يُدفع نقداً لعامل التوصيل: ') }}{{ $dh($o->total) }} {{ $L('DH', 'درهم') }}</div>
@elseif ($o->pay_method === 'vir' && ! $o->paid)<div style="margin-top:7mm;background:#eef6e3;padding:4mm;color:#07472a">{{ $L('Virement : ', 'التحويل: ') }}{{ $g['banque'] }} <b dir="ltr">{{ $g['rib'] }}</b></div>@endif
@if (! $o->invoice_number)<p class="m" style="margin-top:5mm">{{ $L('La facture est émise à la confirmation de la commande.', 'تصدر الفاتورة عند تأكيد الطلب.') }}</p>@endif
</div>
