@php $e = (string) (isset($exception) ? $exception->getStatusCode() : 500); $t = ['403' => ['Accès non autorisé', 'دخول غير مسموح', 'Votre compte n’a pas accès à cette page.', 'حسابك لا يملك صلاحية هذه الصفحة.'], '404' => ['Page introuvable', 'الصفحة غير موجودة', 'Le lien est incorrect ou n’est plus valable.', 'الرابط غير صحيح أو لم يعد صالحاً.'], '419' => ['La page a expiré', 'انتهت صلاحية الصفحة', 'Revenez en arrière, rechargez la page et réessayez.', 'ارجع إلى الخلف وأعد تحميل الصفحة ثم حاول.'], '429' => ['Trop d’essais', 'محاولات كثيرة', 'Attendez quelques minutes avant de réessayer.', 'انتظر بضع دقائق ثم حاول.']][$e] ?? ['Un problème est survenu', 'حدث خطأ', 'Réessayez dans un instant.', 'حاول بعد قليل.']; @endphp
@extends('partials.page', ['titre' => $t[0]])
@section('tete')<link rel="stylesheet" href="{{ asset('css/commande.css') }}">@endsection
@section('corps')
<div class="top"><div class="w"><a class="logo" href="/"><svg class="i"><use href="#leaf"/></svg>{{ config('app.name') }}</a></div></div>
<main class="w pg pt2"><h1 data-ar="{{ $t[1] }}">{{ $t[0] }}</h1><p class="mut" data-ar="{{ $t[3] }}">{{ $t[2] }}</p><a class="b" style="margin-top:22px" href="{{ request()->is('admin*') ? '/admin' : '/' }}" data-ar="{{ request()->is('admin*') ? 'الإدارة' : 'العودة إلى المتجر' }}">{{ request()->is('admin*') ? 'Aller à l’administration' : 'Retour à la boutique' }}</a></main>
@include('partials.langue-js')
@endsection
