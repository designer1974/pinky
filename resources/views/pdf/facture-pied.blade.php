@php $m = array_filter(['ICE' => $g['ice'], 'IF' => $g['if'], 'RC' => $g['rc']]); @endphp
<div style="text-align:center;font-size:8pt;color:#53665a;border-top:0.2mm solid #d8e4d3;padding-top:3mm" dir="ltr">{{ $g['societe'] ?: $nom }}@foreach ($m as $k => $v) · {{ $k }} : {{ $v }}@endforeach · {PAGENO}/{nbpg}</div>
