<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') | {{ config('app.name') }}</title>
    <link rel="stylesheet" href="{{ asset('plantation.css') }}">
    <script src="{{ asset('plantation.js') }}" defer></script>
</head>
<body class="admin-page">
    <a class="skip-link" href="#main">Lewati ke konten</a>
    <aside class="sidebar desktop-sidebar">
        @include('admin.navigation')
    </aside>
    <dialog class="mobile-sidebar" id="mobile-menu" aria-label="Navigasi admin">
        <aside class="sidebar">
            <form method="dialog" class="close-menu"><button class="icon-button" aria-label="Tutup menu">×</button></form>
            @include('admin.navigation')
        </aside>
    </dialog>
    <div class="admin-shell">
        <header class="topbar">
            <button class="icon-button menu-button" type="button" aria-label="Buka menu" aria-controls="mobile-menu"><span aria-hidden="true">☰</span></button>
            <span class="topbar-section">@yield('section', 'Dashboard')</span>
            <time datetime="{{ today()->toDateString() }}">{{ today()->locale('id')->translatedFormat('d F Y') }}</time>
        </header>
        <main class="main-content" id="main">
            @if (session('success'))
                <div class="flash success" role="status">{{ session('success') }}</div>
            @endif
            @yield('content')
        </main>
    </div>
</body>
</html>
