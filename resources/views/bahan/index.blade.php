@extends('layouts.app')
@section('title','Bahan & Stok')
@section('content')
<div class="page-heading"><div><p class="page-kicker">PERSEDIAAN</p><h1 class="page-title">Bahan &amp; Stok</h1><p class="page-description">Lihat dan perbarui jumlah bahan yang tersedia.</p></div><span class="badge" style="color:var(--anwar-green);background:var(--anwar-green-soft)"><i class="bi bi-box-seam me-1"></i>{{ $materials->count() }} bahan</span></div>

<section class="card mb-4">
    <div class="card-header"><i class="bi bi-plus-circle me-2" style="color:var(--anwar-green)"></i>Tambah bahan baku</div>
    <div class="card-body"><form method="POST" action="{{ route('bahan.store') }}">@csrf
        <div class="row g-3">
            <div class="col-12 col-md-4"><label class="form-label">Nama bahan</label><input class="form-control" name="nama_bahan" placeholder="Contoh: Tepung terigu" required></div>
            <div class="col-6 col-md-2"><label class="form-label">Satuan</label><select class="form-select" name="satuan_dasar" required><option value="">Pilih satuan</option>@foreach(['gram','kg','ml','liter','butir','pcs'] as $unit)<option value="{{ $unit }}">{{ $unit }}</option>@endforeach</select></div>
            <div class="col-6 col-md-2"><label class="form-label">Jumlah yang ada</label><input class="form-control" name="stok_awal" type="number" step="0.001" min="0" value="0" required></div>
            <div class="col-6 col-md-2"><label class="form-label">Ingatkan jika sisa di bawah</label><input class="form-control" name="batas_stok_minimum" type="number" step="0.001" min="0" value="0" required></div>
        </div>
        <details class="advanced-options mt-3"><summary>Pengaturan tambahan (opsional)</summary><div class="row g-3 mt-1">
            <div class="col-6 col-md-2"><label class="form-label">Tambahan untuk berjaga-jaga (%)</label><input class="form-control" name="persentase_cadangan" type="number" step="0.01" min="0" max="100" value="0" required></div>
            <div class="col-6 col-md-3"><label class="form-label">Rata-rata dipakai per hari</label><input class="form-control" name="rata_pemakaian_harian" type="number" step="0.001" min="0" placeholder="Opsional"></div>
            <div class="col-6 col-md-3"><label class="form-label">Waktu menunggu belanja tiba (hari)</label><input class="form-control" name="waktu_tunggu_hari" type="number" step="0.01" min="0" placeholder="Opsional"></div>
</div></details>
        
        <div class="d-grid d-sm-flex justify-content-sm-end mt-3"><button class="btn btn-anwar px-4"><i class="bi bi-plus-lg me-1"></i>Simpan bahan baku</button></div>
    </form></div>
</section>

<div class="d-flex justify-content-between align-items-center mb-3"><div><h2 class="section-title">Daftar bahan baku</h2></div></div>
<div class="row g-3">
@forelse($materials as $m)@php $s=$stockStatus[$m->id_bahan] ?? null; @endphp
<div class="col-12 col-xl-6"><article class="card h-100"><div class="card-body">
    <div class="d-flex justify-content-between align-items-start gap-2"><div class="d-flex align-items-center gap-3"><div class="stat-icon mb-0"><i class="bi bi-box-seam"></i></div><div><h3 class="section-title">{{ $m->nama_bahan }}</h3><div class="section-subtitle mt-1">Persediaan saat ini</div></div></div><span class="badge {{ ($s->status_stok ?? 'AMAN')==='PERLU_DIBELI'?'text-bg-warning':'text-bg-success' }}">{{ ($s->status_stok ?? 'AMAN')==='PERLU_DIBELI' ? 'Perlu dibeli' : 'Cukup' }}</span></div>
    <div class="d-flex align-items-baseline gap-2 mt-3"><span style="font-size:26px;font-weight:800;letter-spacing:-.05em">{{ number_format($m->stok_saat_ini,2,',','.') }}</span><span class="section-subtitle">{{ $m->satuan_dasar }}</span></div>
    <form class="border-top mt-3 pt-3" method="POST" action="{{ route('bahan.update',$m->id_bahan) }}">@csrf @method('PUT')
        <div class="section-title mb-2">Pengingat stok</div><div class="row g-2"><div class="col-6"><label class="form-label">Ingatkan jika sisa di bawah</label><input class="form-control" name="batas_stok_minimum" type="number" step="0.001" min="0" value="{{ $m->batas_stok_minimum }}" required></div></div><details class="advanced-options mt-3"><summary>Pengaturan tambahan (opsional)</summary><div class="row g-2 mt-1">
            
            <div class="col-6"><label class="form-label">Tambahan untuk berjaga-jaga (%)</label><input class="form-control" name="persentase_cadangan" type="number" step="0.01" min="0" max="100" value="{{ $m->persentase_cadangan }}" required></div>
            <div class="col-6"><label class="form-label">Rata-rata dipakai per hari</label><input class="form-control" name="rata_pemakaian_harian" type="number" step="0.001" min="0" value="{{ $m->rata_pemakaian_harian }}"></div>
            <div class="col-6"><label class="form-label">Waktu menunggu belanja tiba (hari)</label><input class="form-control" name="waktu_tunggu_hari" type="number" step="0.01" min="0" value="{{ $m->waktu_tunggu_hari }}"></div>
</div></details><button class="btn btn-outline-anwar btn-sm mt-3"><i class="bi bi-save me-1"></i>Simpan pengaturan</button>
    </form>
    <form class="border-top mt-3 pt-3" method="POST" action="{{ route('bahan.mutasi',$m->id_bahan) }}">@csrf
        <div class="section-title mb-2">Ubah jumlah stok</div><div class="row g-2 align-items-end">
            <div class="col-5"><label class="form-label">Perubahan</label><select class="form-select" name="jenis_perubahan"><option value="MASUK">Masuk</option><option value="KELUAR">Keluar</option><option value="PENYESUAIAN">Koreksi jumlah</option></select></div>
            <div class="col-7"><label class="form-label">Jumlah ({{ $m->satuan_dasar }})</label><input class="form-control" type="number" step="0.001" name="jumlah" placeholder="Contoh: 500" required></div>
            <div class="col-12"><label class="form-label">Catatan</label><input class="form-control" name="keterangan" placeholder="Contoh: Pembelian bahan hari ini"></div>
        </div><div class="form-text mt-2">Untuk koreksi, isi angka positif jika bertambah atau negatif jika berkurang.</div><button class="btn btn-anwar btn-sm mt-3"><i class="bi bi-arrow-left-right me-1"></i>Ubah jumlah stok</button>
    </form>
</div></article></div>
@empty<div class="col-12"><div class="empty-state card"><i class="bi bi-box-seam"></i>Belum ada bahan. Tambahkan bahan pertama Anda.</div></div>@endforelse
</div>

<section class="card mt-4"><div class="card-header"><i class="bi bi-clock-history me-2" style="color:var(--anwar-green)"></i>Riwayat perubahan stok</div><div class="table-responsive"><table class="table table-hover"><thead><tr><th>Waktu</th><th>Nomor bahan</th><th>Jenis</th><th>Perubahan</th><th>Saldo setelah</th><th>Catatan</th></tr></thead><tbody>@forelse($history as $h)<tr><td class="text-nowrap">{{ $h->waktu_perubahan }}</td><td>{{ $h->id_bahan }}</td><td>{{ $h->jenis_perubahan==='MASUK' ? 'Masuk' : ($h->jenis_perubahan==='KELUAR' ? 'Keluar' : 'Koreksi') }}</td><td>{{ $h->jumlah_perubahan }}</td><td class="fw-bold">{{ $h->stok_sesudah }}</td><td>{{ $h->keterangan }}</td></tr>@empty<tr><td colspan="6"><div class="empty-state">Belum ada perubahan stok.</div></td></tr>@endforelse</tbody></table></div></section>
@endsection
