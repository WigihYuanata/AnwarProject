@extends('layouts.app')
@section('title','Daftar Belanja')
@section('content')
<div class="page-heading"><div><h1 class="page-title">Daftar belanja</h1><p class="page-description">Pilih tanggal pesanan yang ingin disiapkan.</p></div></div>
<section class="card mb-4"><div class="card-header">Buat daftar belanja</div><div class="card-body"><form method="POST" action="{{ route('perencanaan.store') }}" class="row g-3 align-items-end">@csrf
<div class="col-12 col-md-4"><label class="form-label" for="belanja-mulai">Dari tanggal</label><input id="belanja-mulai" class="form-control" type="date" name="tanggal_mulai" value="{{ old('tanggal_mulai') }}" required></div>
<div class="col-12 col-md-4"><label class="form-label" for="belanja-selesai">Sampai tanggal</label><input id="belanja-selesai" class="form-control" type="date" name="tanggal_selesai" value="{{ old('tanggal_selesai') }}" required></div>
<div class="col-12 col-md-4"><button class="btn btn-anwar w-100">Buat daftar</button></div>
</form></div></section>
<section class="card mb-4"><div class="card-header">Bahan yang perlu dibeli</div><div class="table-responsive"><table class="table table-hover"><thead><tr><th>Bahan</th><th>Perlu dibeli</th><th>Keterangan</th></tr></thead><tbody>
@forelse($reminders as $r)<tr><td class="fw-bold">{{ $r->nama_bahan }}</td><td class="fw-bold">{{ number_format($r->jumlah_disarankan,2,',','.') }} {{ $r->satuan_dasar }}</td><td>{{ $r->stok_proyeksi < $r->ambang_digunakan ? 'Stok hampir habis' : 'Untuk pesanan' }}</td></tr>
@empty<tr><td colspan="3"><div class="empty-state">Belum ada daftar aktif. Pilih tanggal lalu tekan Buat daftar.</div></td></tr>@endforelse
</tbody></table></div></section>
<section class="card"><div class="card-header">Daftar sebelumnya</div><div class="table-responsive"><table class="table table-hover"><thead><tr><th>Tanggal pesanan</th><th>Status</th><th></th></tr></thead><tbody>
@forelse($lists as $l)<tr><td>{{ $l->tanggal_mulai }} – {{ $l->tanggal_selesai }}</td><td>{{ $l->status_daftar === 'AKTIF' ? 'Sedang dipakai' : 'Selesai' }}</td><td><div class="d-flex flex-wrap gap-2"><a class="btn btn-outline-anwar btn-sm" href="{{ route('perencanaan.show',$l->id_daftar_belanja) }}">Lihat daftar</a>@if($l->status_daftar === 'AKTIF')<form method="POST" action="{{ route('perencanaan.archive',$l->id_daftar_belanja) }}" onsubmit="return confirm('Selesaikan daftar ini? Anda dapat melihatnya kembali di daftar sebelumnya.')">@csrf<button class="btn btn-sm btn-outline-secondary">Tandai selesai</button></form>@endif</div></td></tr>
@empty<tr><td colspan="3"><div class="empty-state">Belum ada daftar belanja.</div></td></tr>@endforelse
</tbody></table></div></section>
@endsection
