@extends('layouts.app')
@section('title','Daftar UMKM')
@section('content')
<div class="auth-page"><div class="auth-wrap">
    <div class="auth-brand"><span class="auth-wordmark">ANWAR</span><h1>Daftarkan UMKM Anda</h1><p>Satu akun digunakan untuk mengelola satu UMKM.</p></div>
    <div class="auth-card"><div class="section-title mb-1">Buat akun baru</div><div class="section-subtitle mb-4">Lengkapi informasi pemilik dan usaha.</div>
        <form method="POST" action="{{ route('register.store') }}">@csrf
            <div class="mb-3"><label class="form-label">Nama pemilik</label><input class="form-control" name="nama_pemilik" value="{{ old('nama_pemilik') }}" placeholder="Nama lengkap" required maxlength="100"></div>
            <div class="mb-3"><label class="form-label">Nama usaha</label><input class="form-control" name="nama_usaha" value="{{ old('nama_usaha') }}" placeholder="Nama UMKM" required maxlength="150"></div>
            <div class="mb-3"><label class="form-label">Email</label><input class="form-control" type="email" name="email" value="{{ old('email') }}" placeholder="nama@email.com" required></div>
            <div class="mb-3"><label class="form-label">Jenis usaha <span class="text-muted fw-normal">(opsional)</span></label><input class="form-control" name="jenis_usaha" value="{{ old('jenis_usaha') }}" placeholder="Contoh: Makanan dan minuman"></div>
            <div class="mb-3"><label class="form-label">Alamat usaha <span class="text-muted fw-normal">(opsional)</span></label><textarea class="form-control" name="alamat_usaha" rows="2" placeholder="Alamat usaha">{{ old('alamat_usaha') }}</textarea></div>
            <div class="row g-2"><div class="col-12 col-md-6"><label class="form-label">Password</label><input class="form-control" type="password" name="password" required minlength="8"></div><div class="col-12 col-md-6"><label class="form-label">Konfirmasi password</label><input class="form-control" type="password" name="password_confirmation" required></div></div>
            <button class="btn btn-anwar w-100 mt-4"><i class="bi bi-person-plus me-1"></i>Buat akun</button>
        </form>
        <p class="auth-switch">Sudah memiliki akun? <a href="{{ route('login') }}" class="fw-bold">Masuk</a></p>
    </div>
</div></div>
@endsection
