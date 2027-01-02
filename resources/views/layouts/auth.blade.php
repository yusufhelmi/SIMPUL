<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Autentikasi') — SIMPUL</title>

    {{-- Favicon SIMPUL --}}
    <link rel="icon" type="image/svg+xml" href="{{ asset('images/logo-simpul.svg') }}?v={{ filemtime(public_path('images/logo-simpul.svg')) }}">
    <link rel="shortcut icon" href="{{ asset('images/logo-simpul.svg') }}?v={{ filemtime(public_path('images/logo-simpul.svg')) }}">
    <link rel="apple-touch-icon" href="{{ asset('images/logo-simpul.svg') }}?v={{ filemtime(public_path('images/logo-simpul.svg')) }}">

    {{-- Google Fonts: Plus Jakarta Sans --}}
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">

    {{-- Bootstrap 5 CSS (CDN) --}}
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">

    {{-- Bootstrap Icons (CDN) --}}
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    {{-- Custom SIMPUL Stylesheet --}}
    <link rel="stylesheet" href="{{ asset('css/simpul.css') }}">
</head>
<body class="simpul-auth-body">
    <main class="simpul-auth-wrapper">
        @yield('content')
    </main>

    {{-- Bootstrap 5 Bundle JS (CDN) --}}
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>

    @stack('scripts')
</body>
</html>
