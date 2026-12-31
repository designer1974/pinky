<!DOCTYPE html>
<html lang="{{ $langue ?? 'fr' }}" dir="{{ ($langue ?? 'fr') === 'ar' ? 'rtl' : 'ltr' }}">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<meta name="theme-color" content="#07472a">
<title>{{ $titre }}</title>
<link rel="manifest" href="/manifest.webmanifest"><link rel="icon" href="/icones/192.png"><link rel="apple-touch-icon" href="/icones/192.png">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Readex+Pro:wght@300;400;500;600;700&display=swap">
<link rel="stylesheet" href="{{ asset('css/base.css') }}?v={{ filemtime(public_path('css/base.css')) }}">
@yield('tete')
</head>
<body>
@include('partials.icones')
<script src="{{ asset('js/ancre.js') }}?v={{ filemtime(public_path('js/ancre.js')) }}"></script>
@yield('corps')
<script src="{{ asset('js/oeil.js') }}?v={{ filemtime(public_path('js/oeil.js')) }}" defer></script>
</body>
</html>
