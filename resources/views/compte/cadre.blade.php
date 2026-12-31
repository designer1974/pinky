@php $m2 = fn ($t) => array_pad(explode('|', $t, 2), 2, null); @endphp
@extends('partials.page', ['titre' => trim($__env->yieldContent('t')).' · '.$c['entete']['nom'][0]])
@section('tete')<meta name="robots" content="noindex"><link rel="stylesheet" href="{{ asset('css/commande.css') }}?v={{ filemtime(public_path('css/commande.css')) }}">@endsection
@section('corps')
@include('partials.tete')
<main class="w pg @yield('l')">
@if (session('ok'))@php [$a, $b] = $m2(session('ok')); @endphp<p class="ok-m" role="status" data-ar="{{ $b ?? $a }}">{{ $a }}</p>@endif
@if ($errors->any())<div class="no-m" role="alert">@foreach (array_unique($errors->all()) as $e)@php [$a, $b] = $m2($e); @endphp<div data-ar="{{ $b ?? $a }}">{{ $a }}</div>@endforeach</div>@endif
@yield('m')
</main>
@include('partials.langue-js')
@endsection
