@extends('partials.page', ['titre' => 'Suivre ma commande · '.$c['entete']['nom'][0]])
@section('tete')<link rel="stylesheet" href="{{ asset('css/commande.css') }}?v={{ filemtime(public_path('css/commande.css')) }}">@endsection
@section('corps')
<div class="top"><div class="w"><a class="logo" href="/"><svg class="i"><use href="#leaf"/></svg><span data-ar="{{ $c['entete']['nom'][1] }}">{{ $c['entete']['nom'][0] }}</span></a><button class="lk" id="lg" type="button">عربي</button></div></div>
<main class="w pg" style="max-width:520px"><h1 data-ar="تتبع طلبي">Suivre ma commande</h1><p class="mut" style="margin-bottom:24px" data-ar="أدخل رقم الطلب ورقم الهاتف المستعمل عند الطلب.">Entrez le numéro de commande et le téléphone donné à la commande.</p>
<form class="bx sf" method="post" action="{{ route('suivi.chercher') }}">@csrf
<div class="f"><label for="numero" data-ar="رقم الطلب">Numéro de commande</label><input id="numero" name="numero" dir="ltr" placeholder="WN123456" autocapitalize="characters" value="{{ old('numero') }}" required></div>
<div class="f"><label for="tel" data-ar="رقم الهاتف">Téléphone</label><input id="tel" name="tel" type="tel" dir="ltr" autocomplete="tel" value="{{ old('tel') }}" required></div>
@if ($errors->any())<p class="er" role="alert" style="margin-bottom:14px" data-ar="لا يوجد طلب بهذا الرقم وهذا الهاتف. تحقق منهما.">Aucune commande avec ce numéro et ce téléphone. Vérifiez les deux.</p>@endif
<button class="b" style="width:100%" data-ar="عرض التتبع">Voir le suivi</button></form></main>
<script>
{let s={};try{s=JSON.parse(localStorage.getItem('warqa')||'{}')}catch(e){}
const mets=()=>{const ar=s.lang==='ar';document.documentElement.lang=ar?'ar':'fr';document.documentElement.dir=ar?'rtl':'ltr';document.querySelectorAll('[data-ar]').forEach(e=>{e.dataset.fr??=e.textContent;e.textContent=ar?e.dataset.ar:e.dataset.fr});document.getElementById('lg').textContent=ar?'Français':'عربي'};
document.getElementById('lg').onclick=()=>{s.lang=s.lang==='ar'?'fr':'ar';try{localStorage.setItem('warqa',JSON.stringify(s))}catch(e){}mets()};mets()}
</script>
@endsection
