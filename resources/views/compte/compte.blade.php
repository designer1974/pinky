@extends('compte.cadre') @section('t', 'Mon compte')
@section('m')
<style>.pg{max-width:1080px}</style>
<div class="ho"><h1 style="margin:0"><span data-ar="مرحباً">Bonjour</span> <bdi>{{ $u->name }}</bdi></h1><form method="post" action="{{ route('client.sortie') }}">@csrf<button class="lk" data-ar="تسجيل الخروج">Se déconnecter</button></form></div>
<div class="cc"><section class="bx"><h2 data-ar="طلباتي">Mes commandes</h2>
@forelse ($l as $o)<a class="co" href="{{ route('commande', $o->token) }}"><b><bdi>{{ $o->number }}</bdi></b><b>{{ $o->total }} <span data-ar="درهم">DH</span></b><span class="sm mut">{{ $o->created_at->format('d/m/Y') }} · {{ $o->items->sum('qty') }} <span data-ar="منتجات">article(s)</span></span><span class="s" data-ar="{{ config("boutique.statuts.$o->status")[1] }}">{{ config("boutique.statuts.$o->status")[0] }}</span></a>
@empty<p class="mut" data-ar="لا توجد طلبات بعد.">Aucune commande pour le moment.</p><a class="b" style="margin-top:14px" href="/#catalogue" data-ar="عرض المنتجات">Voir les produits</a>@endforelse
@if ($l->hasPages())<div class="act" style="margin-bottom:0">@if (! $l->onFirstPage())<a class="b o" href="{{ $l->previousPageUrl() }}" data-ar="السابق">Précédent</a>@endif @if ($l->hasMorePages())<a class="b o" href="{{ $l->nextPageUrl() }}" data-ar="التالي">Suivant</a>@endif</div>@endif</section>
<div><form class="bx sf" method="post" action="{{ route('compte') }}">@csrf<h2 data-ar="معلوماتي">Mes informations</h2>
<div class="f"><label for="n" data-ar="الاسم الكامل">Nom complet</label><input id="n" name="name" value="{{ old('name', $u->name) }}" required></div>
<div class="f"><label for="t" data-ar="رقم الهاتف">Téléphone</label><input id="t" name="phone" type="tel" dir="ltr" value="{{ old('phone', $u->phone) }}" required></div>
<div class="f"><label for="e" data-ar="البريد الإلكتروني">E-mail</label><input id="e" name="email" type="email" dir="ltr" value="{{ old('email', $u->email) }}"></div>
<div class="f"><label for="v" data-ar="المدينة">Ville</label><select id="v" name="city"><option value="" data-ar="اختر مدينة">Choisir une ville</option>@foreach ($regions as $r)@foreach ($r['v'] as $v)<option value="{{ $v['n'][0] }}" data-ar="{{ $v['n'][1] }}" @selected(old('city', $u->city) === $v['n'][0])>{{ $v['n'][0] }}</option>@endforeach @endforeach</select></div>
<div class="f"><label for="a" data-ar="العنوان والحي">Adresse et quartier</label><input id="a" name="address" value="{{ old('address', $u->address) }}"></div>
<button class="b" style="width:100%" data-ar="حفظ">Enregistrer</button></form>
<details class="bx sf"><summary data-ar="تغيير كلمة المرور">Changer le mot de passe</summary><form method="post" action="{{ route('client.mdp') }}">@csrf
<div class="f"><label for="c1" data-ar="كلمة المرور الحالية">Mot de passe actuel</label><input id="c1" name="actuel" type="password" dir="ltr" autocomplete="current-password" required></div>
<div class="f"><label for="c2" data-ar="كلمة المرور الجديدة (8 أحرف على الأقل)">Nouveau mot de passe (8 caractères minimum)</label><input id="c2" name="password" type="password" dir="ltr" minlength="8" autocomplete="new-password" required></div>
<div class="f"><label for="c3" data-ar="أعد كتابة كلمة المرور">Répétez le mot de passe</label><input id="c3" name="password_confirmation" type="password" dir="ltr" autocomplete="new-password" required></div><button class="b o" data-ar="تغيير">Changer</button></form></details>
<details class="bx sf"><summary data-ar="حذف حسابي">Supprimer mon compte</summary><p class="sm mut" style="margin-bottom:12px" data-ar="يُحذف الحساب نهائياً. تبقى فواتير طلباتك محفوظة لدى المتجر.">Le compte est supprimé définitivement. La boutique conserve les factures de vos commandes.</p><form method="post" action="{{ route('client.supprimer') }}">@csrf<div class="f"><label for="s1" data-ar="كلمة المرور الحالية">Mot de passe actuel</label><input id="s1" name="actuel" type="password" dir="ltr" autocomplete="current-password" required></div><button class="b o" style="color:#a3231b;border-color:#d99a96" data-ar="حذف الحساب">Supprimer le compte</button></form></details></div></div>
@endsection
