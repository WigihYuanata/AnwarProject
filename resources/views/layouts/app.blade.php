<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#174d39">
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <title>@yield('title', 'ANWAR') · Pengelolaan UMKM</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="{{ asset('css/anwar.css').'?v=5' }}" rel="stylesheet">
    @stack('styles')
</head>
<body class="anwar-body">
@auth
<header class="topbar">
    <div class="topbar-left">
        <button class="icon-button menu-trigger" type="button" data-bs-toggle="offcanvas" data-bs-target="#anwarSidebar" aria-controls="anwarSidebar" aria-label="Buka menu"><i class="bi bi-list"></i></button>
        <a class="brand-lockup" href="{{ route('dashboard') }}" aria-label="Ke beranda ANWAR"><span class="brand-word">ANWAR</span></a>
    </div>
    <div class="topbar-right"><span class="topbar-business">{{ auth()->user()->nama_usaha }}</span><form method="POST" action="{{ route('logout') }}">@csrf<button class="topbar-logout" type="submit">Keluar</button></form></div>
</header>
<div class="offcanvas offcanvas-start anwar-sidebar" tabindex="-1" id="anwarSidebar" aria-labelledby="anwarSidebarLabel">
    <div class="sidebar-head"><a class="brand-lockup" href="{{ route('dashboard') }}"><span class="brand-word" id="anwarSidebarLabel">ANWAR</span></a><button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Tutup menu"></button></div>
    <nav class="sidebar-nav" aria-label="Menu utama">
        <a class="sidebar-link {{ request()->routeIs('dashboard') ? 'active' : '' }}" href="{{ route('dashboard') }}"><i class="bi bi-house" aria-hidden="true"></i><span>Beranda</span></a>
        <a class="sidebar-link {{ request()->routeIs('pesanan.*') ? 'active' : '' }}" href="{{ route('pesanan.index') }}"><i class="bi bi-receipt" aria-hidden="true"></i><span>Pesanan</span></a>
        <a class="sidebar-link {{ request()->routeIs('produk.*') ? 'active' : '' }}" href="{{ route('produk.index') }}"><i class="bi bi-bag" aria-hidden="true"></i><span>Menu</span></a>
        <a class="sidebar-link {{ request()->routeIs('bahan.*') ? 'active' : '' }}" href="{{ route('bahan.index') }}"><i class="bi bi-box" aria-hidden="true"></i><span>Bahan &amp; stok</span></a>
        <a class="sidebar-link {{ request()->routeIs('perencanaan.*') ? 'active' : '' }}" href="{{ route('perencanaan.index') }}"><i class="bi bi-list-check" aria-hidden="true"></i><span>Belanja</span></a>
    </nav>
    <div class="sidebar-bottom"><form method="POST" action="{{ route('logout') }}">@csrf<button class="sidebar-logout" type="submit"><i class="bi bi-box-arrow-right" aria-hidden="true"></i> Keluar</button></form></div>
</div>
@endauth

<main class="app-main">
    <div class="app-container">
        @if(session('success'))
            <div class="alert anwar-alert alert-success alert-dismissible fade show" role="alert"><i class="bi bi-check-circle-fill me-2"></i>{{ session('success') }}<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button></div>
        @endif
        @if($errors->any())
            <div class="alert anwar-alert alert-danger alert-dismissible fade show" role="alert"><strong><i class="bi bi-exclamation-circle-fill me-2"></i>Periksa input berikut:</strong><ul class="mb-0 mt-2">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul><button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button></div>
        @endif
        @if(session('import_report'))
            <div class="alert anwar-alert alert-info alert-dismissible fade show" role="alert"><strong><i class="bi bi-cloud-check me-2"></i>Hasil memasukkan pesanan:</strong> {{ session('import_report')['inserted'] }} pesanan berhasil ditambahkan; {{ session('import_report')['duplicates'] }} pesanan yang sudah ada dilewati.
                @if(count(session('import_report')['skipped']))<ul class="mb-0 mt-2">@foreach(session('import_report')['skipped'] as $msg)<li>{{ $msg }}</li>@endforeach</ul>@endif
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
            </div>
        @endif
        @yield('content')
    </div>
</main>
@auth
<nav class="mobile-nav" aria-label="Navigasi utama ponsel">
    <a href="{{ route('dashboard') }}" class="{{ request()->routeIs('dashboard') ? 'active' : '' }}" @if(request()->routeIs('dashboard')) aria-current="page" @endif><i class="bi bi-house" aria-hidden="true"></i><span>Beranda</span></a>
    <a href="{{ route('pesanan.index') }}" class="{{ request()->routeIs('pesanan.*') ? 'active' : '' }}" @if(request()->routeIs('pesanan.*')) aria-current="page" @endif><i class="bi bi-receipt" aria-hidden="true"></i><span>Pesanan</span></a>
    <a href="{{ route('produk.index') }}" class="{{ request()->routeIs('produk.*') ? 'active' : '' }}" @if(request()->routeIs('produk.*')) aria-current="page" @endif><i class="bi bi-bag" aria-hidden="true"></i><span>Produk</span></a>
    <a href="{{ route('bahan.index') }}" class="{{ request()->routeIs('bahan.*') ? 'active' : '' }}" @if(request()->routeIs('bahan.*')) aria-current="page" @endif><i class="bi bi-box" aria-hidden="true"></i><span>Stok</span></a>
    <a href="{{ route('perencanaan.index') }}" class="{{ request()->routeIs('perencanaan.*') ? 'active' : '' }}" @if(request()->routeIs('perencanaan.*')) aria-current="page" @endif><i class="bi bi-list-check" aria-hidden="true"></i><span>Belanja</span></a>
</nav>
@endauth

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/js/bootstrap.bundle.min.js"></script>
<script src="{{ asset('js/anwar.js') }}"></script>
@stack('scripts')
</body>
</html>
