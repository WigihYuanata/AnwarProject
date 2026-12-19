@extends('layouts.app')
@section('title','Masuk')
@section('content')
<div class="auth-page auth-login"><div class="auth-visual"><img src="{{ asset('images/login-cover.webp') }}" alt="Inspirasi usaha makanan ANWAR"><div class="auth-visual-shade"></div><div class="auth-visual-copy"><span>ANWAR · UMKM</span><h2>Pesanan dan bahan usaha, tertata.</h2><p></p></div></div><div class="auth-wrap">
    <div class="auth-brand"><span class="auth-wordmark">ANWAR</span><h1>Selamat datang di ANWAR</h1><p></p></div>
    <div class="auth-card"><div class="section-title mb-1">Masuk ke akun</div><div class="section-subtitle mb-4"></div>
        <form method="POST" action="{{ route('login.store') }}">@csrf
            <div class="mb-3"><label class="form-label">Email</label><input class="form-control" type="email" name="email" value="{{ old('email') }}" placeholder="nama@email.com" required autocomplete="username"></div>
            <div class="mb-4"><label class="form-label">Password</label><input class="form-control" type="password" name="password" placeholder="Masukkan password" required autocomplete="current-password"></div>
            <button class="btn btn-anwar w-100"><i class="bi bi-box-arrow-in-right me-1"></i>Masuk</button>
        </form>
        <p class="auth-switch">Belum memiliki akun? <a href="{{ route('register') }}" class="fw-bold">Daftar UMKM</a></p>
    </div>
    <div class="text-center section-subtitle mt-3"></div>
</div></div>
@endsection
