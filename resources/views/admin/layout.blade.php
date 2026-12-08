<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title') | {{ config('app.name') }}</title>
    <link rel="stylesheet" href="{{ asset('templates/plugins/fontawesome-free/css/all.min.css') }}">
    <link rel="stylesheet" href="{{ asset('templates/dist/css/adminlte.min.css') }}">
    <link rel="stylesheet" href="{{ asset('admin-brand.css') }}">
    <link rel="stylesheet" href="{{ asset('admin-content.css') }}">
    @stack('styles')
</head>
<body class="hold-transition sidebar-mini layout-fixed">
    <a class="skip-link" href="#main">Lewati ke konten</a>
    <div class="wrapper">
        <nav class="main-header navbar navbar-expand navbar-dark" aria-label="Navigasi atas">
            <ul class="navbar-nav">
                <li class="nav-item"><button class="nav-link btn btn-link" data-widget="pushmenu" type="button" aria-label="Buka atau tutup menu"><i class="fas fa-bars" aria-hidden="true"></i></button></li>
                <li class="nav-item"><span class="nav-link">@yield('section', 'Dashboard')</span></li>
            </ul>
            <ul class="navbar-nav ml-auto align-items-center">
                <li class="nav-item d-none d-sm-block"><time class="pr-3 text-white small" datetime="{{ today()->toDateString() }}">{{ today()->locale('id')->translatedFormat('d F Y') }}</time></li>
                <li class="nav-item"><button class="nav-link btn btn-link text-white" type="button" data-toggle="modal" data-target="#logout-modal"><i class="fas fa-sign-out-alt mr-1" aria-hidden="true"></i>Keluar</button></li>
            </ul>
        </nav>
        <aside class="main-sidebar sidebar-dark-primary elevation-4">
            <a class="brand-link" href="{{ route('home') }}"><i class="fas fa-seedling brand-image mt-1" aria-hidden="true"></i><span class="brand-text font-weight-light">{{ config('app.name') }}</span></a>
            <div class="sidebar">
                <div class="user-panel mt-3 pb-3 mb-3 d-flex align-items-center">
                    <div class="account-avatar ml-2" aria-hidden="true">{{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</div>
                    <div class="info text-white"><span class="d-block">{{ auth()->user()->name }}</span><small>{{ auth()->user()->typeLabel() }}</small></div>
                </div>
                @include('admin.navigation')
            </div>
        </aside>
        <div class="content-wrapper">
            <main class="main-content" id="main">
                @if (session('success'))
                    <div class="alert alert-success" role="status">{{ session('success') }}</div>
                @endif
                @yield('content')
            </main>
        </div>
        <footer class="main-footer"><strong>{{ config('app.name') }}</strong><span class="float-right d-none d-sm-inline">Manajemen Perkebunan</span></footer>
    </div>
    <div class="modal fade" id="logout-modal" tabindex="-1" aria-labelledby="logout-modal-title" aria-describedby="logout-modal-description" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="modal-title h5" id="logout-modal-title">Konfirmasi Keluar</h2>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button>
                </div>
                <div class="modal-body"><p id="logout-modal-description">Apakah Anda yakin ingin keluar dari aplikasi?</p></div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                    <form method="post" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="btn btn-danger"><i class="fas fa-sign-out-alt mr-1" aria-hidden="true"></i>Ya, Keluar</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
    <script src="{{ asset('templates/plugins/jquery/jquery.min.js') }}"></script>
    <script src="{{ asset('templates/plugins/bootstrap/js/bootstrap.bundle.min.js') }}"></script>
    <script src="{{ asset('templates/dist/js/adminlte.min.js') }}"></script>
    @stack('scripts')
</body>
</html>
