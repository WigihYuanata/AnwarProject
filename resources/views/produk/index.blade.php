@extends('layouts.app')
@section('title','Menu')
@section('content')
<div class="page-heading">
    <div><p class="page-kicker">KATALOG UMKM</p><h1 class="page-title">Menu</h1><p class="page-description">Tambahkan menu jualan dan bahan yang dibutuhkan untuk membuatnya.</p></div>
    <span class="badge" style="color:var(--anwar-green);background:var(--anwar-green-soft)"><i class="bi bi-box-seam me-1"></i>{{ $products->count() }} produk</span>
</div>

<section class="card mb-4">
    <div class="card-header"><i class="bi bi-plus-circle me-2" style="color:var(--anwar-green)"></i>Tambah menu baru</div>
    <div class="card-body">
        <form method="POST" action="{{ route('produk.store') }}" enctype="multipart/form-data">@csrf
            <div class="row g-3 align-items-start">
                <div class="col-12 col-md-4">
                    <label class="form-label">Foto produk <span class="text-muted fw-normal">(opsional)</span></label>
                    <label class="image-uploader w-100" data-image-uploader>
                        <input type="file" name="gambar_produk" accept="image/jpeg,image/png,image/webp" data-image-input>
                        <div class="upload-placeholder"><i class="bi bi-cloud-arrow-up"></i><strong>Unggah foto produk</strong><span>JPG, PNG, atau WEBP · Maks. 2 MB</span></div>
                        <img class="image-preview" data-image-preview alt="Pratinjau foto produk">
                    </label>
                </div>
                <div class="col-12 col-md-8">
                    <div class="row g-3">
                        <div class="col-12 col-md-7"><label class="form-label">Nama menu</label><input class="form-control" name="nama_produk" value="{{ old('nama_produk') }}" placeholder="Contoh: Nasi Ayam" required></div>
                        <div class="col-6 col-md-5"><label class="form-label">Dijual per</label><input class="form-control" name="satuan_jual" value="{{ old('satuan_jual','porsi') }}" placeholder="porsi" required></div>
                        <div class="col-12"><label class="form-label">Kode menu Tuka Tuku <span class="text-muted fw-normal">(opsional)</span></label><input class="form-control" name="kode_produk_tuka_tuku" value="{{ old('kode_produk_tuka_tuku') }}" placeholder="Contoh: TT-NA01"><div class="form-text">Isi jika menu ini juga dijual lewat Tuka Tuku.</div></div>
                    </div>
                </div>
            </div>
            <div class="form-section mt-4 pt-3 border-top">
                <div class="section-title mb-1">Bahan untuk satu porsi</div><div class="section-subtitle mb-3">Isi jumlah bahan yang dipakai untuk membuat satu porsi.</div>
                @if($materials->count())
                    <div class="row g-2">@foreach($materials as $m)<div class="col-6 col-md-4 col-lg-3"><label class="form-label">{{ $m->nama_bahan }} <span class="text-muted">({{ $m->satuan_dasar }})</span></label><input class="form-control" type="number" step="0.001" min="0" name="komposisi[{{ $m->id_bahan }}]" placeholder="0"></div>@endforeach</div>
                @else
                    <div class="alert alert-warning mb-0">Tambahkan bahan baku terlebih dahulu sebelum mengisi bahan menu.</div>
                @endif
            </div>
            <div class="d-grid d-sm-flex justify-content-sm-end mt-4"><button class="btn btn-anwar px-4"><i class="bi bi-check2-circle me-1"></i>Simpan menu</button></div>
        </form>
    </div>
</section>

<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3"><div><h2 class="section-title">Menu tersimpan</h2></div></div>
<div class="row g-3">
@forelse($products as $p)
    <div class="col-12 col-xl-6">
        <article class="product-card h-100">
            <div class="product-card-head">
                <div class="product-image">
                    @if(!empty($p->gambar_produk))<img src="{{ asset('storage/'.$p->gambar_produk) }}" alt="{{ $p->nama_produk }}">@else<img src="{{ asset('images/product-placeholder.webp') }}" alt="Foto bawaan produk, dapat diganti">@endif
                </div>
                <div class="min-w-0 flex-grow-1"><div class="product-card-title">{{ $p->nama_produk }}</div><div class="product-card-meta">Satuan: {{ $p->satuan_jual }}</div><div class="mt-2"><span class="badge {{ $p->kode_produk_tuka_tuku?'text-bg-success':'text-bg-secondary' }}">{{ $p->kode_produk_tuka_tuku?'Tuka Tuku: '.$p->kode_produk_tuka_tuku:'Dijual lewat WhatsApp' }}</span></div></div>
            </div>
            <div class="product-card-body">
                <form method="POST" action="{{ route('produk.update',$p->id_produk) }}" enctype="multipart/form-data">@csrf @method('PUT')
                    <div class="row g-2">
                        <div class="col-12"><label class="form-label">Ganti foto produk <span class="text-muted fw-normal">(opsional)</span></label>
                            <label class="image-uploader w-100" style="min-height:112px" data-image-uploader>
                                <input type="file" name="gambar_produk" accept="image/jpeg,image/png,image/webp" data-image-input>
                                <div class="upload-placeholder"><i class="bi bi-camera"></i><strong>Pilih foto baru</strong><span>Biarkan kosong jika tidak ingin mengganti foto.</span></div>
                                <img class="image-preview" data-image-preview alt="Pratinjau foto baru">
                            </label>
                        </div>
                        <div class="col-12 col-md-7"><label class="form-label">Nama produk</label><input class="form-control" name="nama_produk" value="{{ $p->nama_produk }}" required></div>
                        <div class="col-12 col-md-5"><label class="form-label">Dijual per</label><input class="form-control" name="satuan_jual" value="{{ $p->satuan_jual }}" required></div>
                        <div class="col-12"><label class="form-label">Kode menu di Tuka Tuku</label><input class="form-control" name="kode_produk_tuka_tuku" value="{{ $p->kode_produk_tuka_tuku }}" placeholder="Kosongkan jika tidak dijual di Tuka Tuku"></div>
                    </div>
                    <div class="border-top mt-3 pt-3"><div class="section-title mb-1">Bahan untuk satu porsi</div>
                        <div class="row g-2">@foreach($materials as $m)@php $current=optional(($bom[$p->id_produk] ?? collect())->firstWhere('id_bahan',$m->id_bahan))->jumlah_bahan_per_produk; @endphp<div class="col-6 col-md-4"><label class="form-label">{{ $m->nama_bahan }} <span class="text-muted">({{ $m->satuan_dasar }})</span></label><input class="form-control" type="number" step="0.001" min="0" name="komposisi[{{ $m->id_bahan }}]" value="{{ $current ?? '' }}"></div>@endforeach</div>
                    </div>
                    <div class="d-flex justify-content-end mt-3"><button class="btn btn-outline-anwar btn-sm"><i class="bi bi-save me-1"></i>Simpan perubahan</button></div>
                </form>
            </div>
        </article>
    </div>
@empty
    <div class="col-12"><div class="empty-state card"><i class="bi bi-basket"></i>Belum ada menu. Tambahkan menu pertama Anda.</div></div>
@endforelse
</div>
@endsection
