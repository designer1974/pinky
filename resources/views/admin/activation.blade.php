@extends('partials.page', ['titre' => 'Compte administrateur'])
@section('tete')<meta name="robots" content="noindex"><link rel="stylesheet" href="{{ asset('css/admin.css') }}?v={{ filemtime(public_path('css/admin.css')) }}">@endsection
@section('corps')
<main class="w cx"><a class="logo" href="/"><svg class="i"><use href="#leaf"/></svg>{{ App\Models\Setting::lire('contenu')['entete']['nom'][0] }}</a>
<form class="bx" method="post" action="{{ route('activation', $jeton) }}">@csrf<h1 style="font-size:24px;margin-bottom:6px">Compte administrateur</h1><p class="mut sm" style="margin-bottom:18px">Ce lien fonctionne une seule fois.</p>
@if ($errors->any())<p class="msg no" role="alert">{{ $errors->first() }}</p>@endif
<div class="f"><label for="name">Nom</label><input id="name" name="name" value="{{ old('name') }}" autocomplete="name" required></div>
<div class="f"><label for="email">E-mail</label><input id="email" name="email" type="email" autocomplete="username" value="{{ old('email') }}" required></div>
<div class="f"><label for="password">Mot de passe (12 caractères minimum)</label><input id="password" name="password" type="password" minlength="12" autocomplete="new-password" required></div>
<div class="f"><label for="pc">Répétez le mot de passe</label><input id="pc" name="password_confirmation" type="password" minlength="12" autocomplete="new-password" required></div>
<button class="b" style="width:100%">Créer mon compte</button></form></main>
@endsection
