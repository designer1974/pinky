@extends('admin.cadre') @section('t', 'Site')
@section('c')
<div class="hd"><div><h1>Modifier le site</h1><p class="mut" style="margin-top:6px">Les sections suivent l’ordre de la page, de l’en-tête au pied de page. Chaque section s’enregistre seule.</p></div></div>
@foreach ($schema as $s => [$titre, $champs, $listes])<details class="se" id="s-{{ $s }}"><summary>{{ $titre }}</summary><form method="post" enctype="multipart/form-data" action="{{ route('admin.site.enregistrer', $s) }}">@csrf
@foreach ($champs as $k => $def)@include('admin.champ', ['k' => $k, 'def' => $def, 'v' => $c[$s][$k] ?? null])@endforeach
@foreach ($listes as $lk => [$lt, $item])<h3 style="margin:10px 0">{{ $lt }}</h3>
@foreach ([...$c[$s][$lk], null] as $i => $x)@if ($x === null)<template id="m-{{ $s }}-{{ $lk }}">@php $i = '__i__'; @endphp @endif<div class="ri">@foreach ($item as $k => $def)@include('admin.champ', ['k' => $lk.'['.$i.']['.$k.']', 'def' => $def, 'v' => $x[$k] ?? null, 'fichier' => $lk.'_fichier['.$i.']'])@endforeach<div class="out"><button type="button" data-op="h">Monter</button><button type="button" data-op="b">Descendre</button><button type="button" data-op="x">Retirer</button></div></div>@if ($x === null)</template>@endif @endforeach
<button class="b o p" type="button" data-op="plus" data-m="m-{{ $s }}-{{ $lk }}">Ajouter</button>@endforeach
<div style="margin-top:18px"><button class="b">Enregistrer</button></div></form></details>@endforeach
@endsection
@section('js')@include('admin.liste-js')<script>{const d=$(location.hash.slice(1));if(d?.matches('details'))d.open=true}</script>@endsection
