@extends('compte.cadre') @section('t', 'Nouveau mot de passe') @section('l', 'pt2')
@section('m')
@if ($x)<h1 data-ar="كلمة مرور جديدة">Nouveau mot de passe</h1><p class="mut" data-ar="للحساب {{ $x->name }}">Pour le compte de {{ $x->name }}</p>
<form class="bx sf" method="post" action="{{ route('mdp', $jeton) }}" style="margin-top:20px">@csrf
<div class="f"><label for="p" data-ar="كلمة المرور ({{ $admin ? 12 : 8 }} أحرف على الأقل)">Mot de passe ({{ $admin ? 12 : 8 }} caractères minimum)</label><input id="p" name="password" type="password" dir="ltr" minlength="{{ $admin ? 12 : 8 }}" autocomplete="new-password" required></div>
<div class="f"><label for="q" data-ar="أعد كتابة كلمة المرور">Répétez le mot de passe</label><input id="q" name="password_confirmation" type="password" dir="ltr" autocomplete="new-password" required></div>
<button class="b" style="width:100%" data-ar="حفظ">Enregistrer</button></form>
@else<h1 data-ar="انتهت صلاحية هذا الرابط">Ce lien n’est plus valable</h1><p class="mut" data-ar="يعمل الرابط مرة واحدة ولمدة محدودة. اطلب رابطاً جديداً.">Il fonctionne une seule fois et pour une durée limitée. Demandez-en un nouveau.</p><a class="b" style="margin-top:20px" href="{{ route('client.oubli') }}" data-ar="طلب رابط جديد">Demander un nouveau lien</a>@endif
@endsection
