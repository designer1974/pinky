@extends('partials.page', ['titre' => 'Connexion'])
@section('tete')<meta name="robots" content="noindex"><link rel="stylesheet" href="{{ asset('css/admin.css') }}?v={{ filemtime(public_path('css/admin.css')) }}">@endsection
@section('corps')
<main class="w cx"><a class="logo" href="/"><svg class="i"><use href="#leaf"/></svg>{{ App\Models\Setting::lire('contenu')['entete']['nom'][0] }}</a>
<form class="bx" method="post" action="{{ route('login') }}">@csrf<h1 style="font-size:24px;margin-bottom:18px">Administration</h1>
@if (session('ok'))<p class="msg" role="status">{{ explode('|', session('ok'))[0] }}</p>@endif
@if ($errors->any())<p class="msg no" role="alert">{{ $errors->first() }}</p>@endif
<div class="f"><label for="email">E-mail</label><input id="email" name="email" type="email" autocomplete="username" value="{{ old('email') }}" required autofocus></div>
<div class="f"><label for="password">Mot de passe</label><input id="password" name="password" type="password" autocomplete="current-password" required></div>
<label class="ck" style="margin-bottom:12px"><input type="checkbox" name="rester" value="1">Rester connecté</label><button class="b" style="width:100%">Entrer</button><p style="text-align:center;margin-top:12px"><a class="lk" href="{{ route('admin.oubli') }}">Mot de passe oublié ?</a></p></form></main>
@endsection
