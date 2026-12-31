@extends('compte.cadre') @section('t', 'Créer un compte') @section('l', 'pt2')
@section('m')
<h1 data-ar="إنشاء حساب">Créer mon compte</h1><p class="mut" data-ar="تتبع طلباتك واطلب أسرع في المرة القادمة.">Suivez vos commandes et commandez plus vite la prochaine fois.</p>
<form class="bx sf" method="post" action="{{ route('client.inscription') }}" style="margin-top:20px">@csrf<input type="hidden" name="langue" value="fr"><input type="hidden" name="commande" value="{{ old('commande', $o?->token) }}"><input type="hidden" name="suite" value="{{ old('suite', $suite) }}">
<div class="f"><label for="n" data-ar="الاسم الكامل">Nom complet</label><input id="n" name="name" autocomplete="name" value="{{ old('name', $o?->name) }}" required></div>
<div class="f"><label for="t" data-ar="رقم الهاتف">Téléphone</label><input id="t" name="phone" type="tel" dir="ltr" autocomplete="tel" value="{{ old('phone', $o?->phone) }}" required></div>
<div class="f"><label for="e" data-ar="البريد الإلكتروني (اختياري، لاستعادة كلمة المرور)">E-mail (facultatif, pour récupérer le mot de passe)</label><input id="e" name="email" type="email" dir="ltr" autocomplete="email" value="{{ old('email', $o?->email) }}"></div>
<div class="f"><label for="p" data-ar="كلمة المرور (8 أحرف على الأقل)">Mot de passe (8 caractères minimum)</label><input id="p" name="password" type="password" dir="ltr" minlength="8" autocomplete="new-password" required></div>
<div class="f"><label for="q" data-ar="أعد كتابة كلمة المرور">Répétez le mot de passe</label><input id="q" name="password_confirmation" type="password" dir="ltr" minlength="8" autocomplete="new-password" required></div>
<button class="b" style="width:100%" data-ar="إنشاء حسابي">Créer mon compte</button></form>
<p class="ce"><span data-ar="لديك حساب؟">Déjà un compte ?</span> <a class="lk" href="{{ route('client.connexion', array_filter(['commande' => $o?->token, 'suite' => $suite])) }}" data-ar="تسجيل الدخول">Se connecter</a></p>
@endsection
