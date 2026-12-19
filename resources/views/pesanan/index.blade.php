@extends('layouts.app')
@section('title','Pesanan')
@section('content')
<div class="page-heading">
    <div><p class="page-kicker">TRANSAKSI</p><h1 class="page-title">Pesanan</h1><p class="page-description">Catat pesanan baru atau masukkan pesanan dari Tuka Tuku.</p></div>
    <span class="badge" style="color:var(--anwar-green);background:var(--anwar-green-soft)"><i class="bi bi-receipt me-1"></i>{{ $orders->count() }} pesanan</span>
</div>
<div class="row g-3 mb-4">
    <div class="col-12 col-xl-7">
        <section class="card h-100" id="form-whatsapp">
            <div class="card-header"><i class="bi bi-whatsapp me-2" style="color:var(--anwar-green)"></i>Catat pesanan WhatsApp</div>
            <div class="card-body">
                <form method="POST" action="{{ route('pesanan.whatsapp') }}">@csrf
                    <div class="row g-2">
                        <div class="col-12 col-md-6"><label class="form-label">Nama pelanggan</label><input class="form-control" name="nama_pelanggan" value="{{ old('nama_pelanggan') }}" placeholder="Nama pelanggan" required></div>
                        <div class="col-12 col-md-6"><label class="form-label">Tanggal pengambilan</label><input class="form-control" name="tanggal_pengambilan" type="date" min="{{ now()->toDateString() }}" value="{{ old('tanggal_pengambilan') }}" required></div>
                    </div>
                    <div class="d-flex justify-content-between align-items-center mt-4 mb-2"><div class="section-title">Menu yang dipesan</div></div>
                    <div id="order-items" data-next-index="1">
                        <div class="order-item mb-2">
                            <select class="form-select product-select" name="items[0][id_produk]" required><option value="">Pilih menu</option>@foreach($products as $p)<option value="{{ $p->id_produk }}">{{ $p->nama_produk }} ({{ $p->satuan_jual }})</option>@endforeach</select>
                            <div class="qty-stepper" aria-label="Jumlah produk"><button type="button" data-qty-step="-1" aria-label="Kurangi">−</button><input class="qty-input" type="number" inputmode="numeric" pattern="[0-9]*" step="1" min="1" value="1" name="items[0][jumlah]" required aria-label="Jumlah"><button type="button" data-qty-step="1" aria-label="Tambah">+</button></div>
                            <button class="remove-order-item" type="button" disabled aria-label="Hapus item"><i class="bi bi-x-lg"></i></button>
                        </div>
                    </div>
                    <button type="button" class="btn btn-outline-anwar btn-sm mt-1" id="add-order-item"><i class="bi bi-plus-lg me-1"></i>Tambah menu</button>
                    <div class="mt-3"><label class="form-label">Catatan (opsional)</label><textarea class="form-control" rows="2" name="catatan" placeholder="Catatan pesanan atau permintaan pelanggan"></textarea></div>
                    <div class="d-grid d-sm-flex justify-content-sm-end mt-3"><button class="btn btn-anwar px-4"><i class="bi bi-check2-circle me-1"></i>Simpan pesanan</button></div>
                </form>
            </div>
        </section>
    </div>
    <div class="col-12 col-xl-5">
        <section class="card h-100">
            <div class="card-header"><i class="bi bi-cloud-arrow-up me-2" style="color:var(--anwar-orange)"></i>Pesanan dari Tuka Tuku</div>
            <div class="card-body">
                <form method="POST" action="{{ route('pesanan.import') }}" enctype="multipart/form-data">@csrf
                    <label class="form-label">Pilih file pesanan</label><input class="form-control" type="file" name="file" accept=".csv,.txt,text/csv" required>
                    
                    <button class="btn btn-anwar w-100 mt-3"><i class="bi bi-upload me-1"></i>Masukkan pesanan</button>
                </form>
                <a class="btn btn-outline-anwar w-100 mt-2" href="{{ asset('sample_tuka_tuku.csv') }}" download><i class="bi bi-file-earmark-arrow-down me-1"></i>Unduh contoh file</a>
            </div>
        </section>
    </div>
</div>

<section class="card mb-4">
    <div class="card-header">Cari pesanan</div>
    <div class="card-body"><form method="GET" action="{{ route('pesanan.index') }}" class="row g-2 align-items-end">
        <div class="col-12 col-md-3"><label class="form-label" for="cari-pesanan">Nama pelanggan atau nomor pesanan</label><input class="form-control" id="cari-pesanan" name="cari" value="{{ request('cari') }}" placeholder="Cari pesanan"></div>
        <div class="col-6 col-md-2"><label class="form-label" for="sumber-pesanan">Sumber</label><select class="form-select" id="sumber-pesanan" name="sumber"><option value="">Semua</option>@foreach(['WHATSAPP','TUKA_TUKU'] as $source)<option value="{{ $source }}" @selected(request('sumber')===$source)>{{ str_replace('_',' ',$source) }}</option>@endforeach</select></div>
        <div class="col-6 col-md-2"><label class="form-label" for="status-pesanan">Status</label><select class="form-select" id="status-pesanan" name="status"><option value="">Semua</option>@foreach(['MENUNGGU','DIPROSES','SELESAI','DIBATALKAN'] as $status)<option value="{{ ucfirst(strtolower($status)) }}" @selected(request('status')===$status)>{{ ucfirst(strtolower($status)) }}</option>@endforeach</select></div>
        <div class="col-6 col-md-2"><label class="form-label" for="dari-pesanan">Ambil dari</label><input class="form-control" id="dari-pesanan" type="date" name="dari" value="{{ request('dari') }}"></div>
        <div class="col-6 col-md-2"><label class="form-label" for="sampai-pesanan">Sampai</label><input class="form-control" id="sampai-pesanan" type="date" name="sampai" value="{{ request('sampai') }}"></div>
        <div class="col-12 col-md-1"><button class="btn btn-anwar w-100" type="submit">Cari</button></div>
    </form></div>
</section>
<section class="card">
    <div class="card-header">Semua pesanan · {{ $orders->total() }} pesanan</div>
    <div class="table-responsive"><table class="table table-hover align-middle"><thead><tr><th>Tanggal ambil</th><th>Sumber</th><th>Pelanggan / kode</th><th>Produk dan jumlah</th><th>Status</th></tr></thead><tbody>
        @forelse($orders as $o)<tr><td class="text-nowrap">{{ $o->tanggal_pengambilan }}</td><td><span class="badge {{ $o->sumber_pesanan==='TUKA_TUKU'?'text-bg-warning':'text-bg-success' }}">{{ str_replace('_',' ',$o->sumber_pesanan) }}</span></td><td>{{ $o->nama_pelanggan ?? '—' }}<div class="section-subtitle">{{ $o->kode_pesanan_sumber ?? 'WA-'.$o->id_pesanan }}</div></td><td>@foreach($details[$o->id_pesanan] ?? [] as $item)<div>{{ $item->nama_produk_saat_pesan }} × {{ $item->jumlah }}</div>@endforeach</td><td><form method="POST" action="{{ route('pesanan.status',$o->id_pesanan) }}" class="d-flex gap-1 align-items-center">@csrf @method('PATCH')<label class="visually-hidden" for="status-{{ $o->id_pesanan }}">Status pesanan</label><select class="form-select form-select-sm" id="status-{{ $o->id_pesanan }}" name="status_pesanan" aria-label="Status pesanan {{ $o->id_pesanan }}">@foreach(['MENUNGGU','DIPROSES','SELESAI','DIBATALKAN'] as $status)<option value="{{ ucfirst(strtolower($status)) }}" @selected($o->status_pesanan===$status)>{{ ucfirst(strtolower($status)) }}</option>@endforeach</select><button class="btn btn-outline-anwar btn-sm">Simpan</button></form></td></tr>
        @empty<tr><td colspan="5"><div class="empty-state"><i class="bi bi-receipt"></i>Tidak ada pesanan yang cocok.</div></td></tr>@endforelse
    </tbody></table></div><div class="card-footer">{{ $orders->links('pagination::bootstrap-5') }}</div>
</section>
@endsection
