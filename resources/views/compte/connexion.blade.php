@extends('compte.cadre') @section('t', 'Connexion') @section('l', 'pt2')
@section('m')
<h1 data-ar="تسجيل الدخول">Connexion</h1>
<form class="bx sf" method="post" action="{{ route('client.connexion') }}" style="margin-top:20px">@csrf<input type="hidden" name="commande" value="{{ old('commande', $commande) }}"><input type="hidden" name="suite" value="{{ old('suite', $suite) }}">
<div class="f"><label for="i" data-ar="رقم الهاتف أو البريد الإلكتروني">Téléphone ou e-mail</label><input id="i" name="identifiant" dir="ltr" autocomplete="username" value="{{ old('identifiant') }}" required></div>
<div class="f"><label for="p" data-ar="كلمة المرور">Mot de passe</label><input id="p" name="password" type="password" dir="ltr" autocomplete="current-password" required></div>
<label class="ck"><input type="checkbox" name="rester" value="1" checked><span data-ar="البقاء متصلاً">Rester connecté</span></label>
<button class="b" style="width:100%;margin-top:6px" data-ar="دخول">Se connecter</button>
<p class="ce"><a class="lk" href="{{ route('client.oubli') }}" data-ar="نسيت كلمة المرور؟">Mot de passe oublié ?</a></p></form>
<p class="ce"><span data-ar="ليس لديك حساب؟">Pas encore de compte ?</span> <a class="lk" href="{{ route('client.inscription', array_filter(['commande' => $commande, 'suite' => $suite])) }}" data-ar="إنشاء حساب">Créer mon compte</a></p>
<p class="ce sm mut" data-ar="يمكنك أيضاً الطلب بدون حساب.">Vous pouvez aussi commander sans compte.</p>
@endsection
