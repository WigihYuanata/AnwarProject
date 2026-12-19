<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PerencanaanService
{
    /** Build a stored calculation snapshot for the selected pickup period. */
    public function generate(int $userId, string $start, string $end): int
    {
        return DB::transaction(function () use ($userId, $start, $end) {
        // Serialise planning for the same UMKM, including concurrent requests.
        DB::table('pengguna')->where('id_pengguna', $userId)->lockForUpdate()->first();
        $overlapping = DB::table('daftar_belanja')->where('id_pengguna', $userId)
            ->where('status_daftar', 'AKTIF')
            ->where('tanggal_mulai', '<=', $end)->where('tanggal_selesai', '>=', $start)
            ->get();
        foreach ($overlapping as $previous) {
            if ($previous->tanggal_mulai !== $start || $previous->tanggal_selesai !== $end) {
                throw ValidationException::withMessages(['periode' =>
                    'Tanggal ini sudah tercakup dalam daftar belanja #'.$previous->id_daftar_belanja.
                    '. Tandai daftar itu selesai sebelum membuat daftar baru.']);
            }
        }
        $orders=DB::table('pesanan')->where('id_pengguna',$userId)
            ->whereBetween('tanggal_pengambilan',[$start,$end])
            ->whereIn('status_pesanan',['MENUNGGU','DIPROSES'])
            ->orderBy('id_pesanan')->get();
        if ($orders->isEmpty()) throw ValidationException::withMessages(['periode'=>'Belum ada pesanan yang menunggu atau sedang dikerjakan pada tanggal tersebut.']);
        $orderIds=$orders->pluck('id_pesanan')->all();
        $details=DB::table('detail_pesanan')->where('id_pengguna',$userId)->whereIn('id_pesanan',$orderIds)->get();
        if ($details->isEmpty()) throw ValidationException::withMessages(['periode'=>'Pesanan pada tanggal ini belum memiliki menu.']);

        $productIds=$details->pluck('id_produk')->unique()->all();
        $mapped=DB::table('komposisi_bahan')->where('id_pengguna',$userId)->whereIn('id_produk',$productIds)->pluck('id_produk')->unique()->all();
        $missing=array_values(array_diff($productIds,$mapped));
        if ($missing) {
            $names=DB::table('produk')->where('id_pengguna',$userId)->whereIn('id_produk',$missing)->pluck('nama_produk')->all();
            throw ValidationException::withMessages(['periode'=>'Isi bahan untuk menu berikut terlebih dahulu: '.implode(', ',$names)]);
        }

        $gross=DB::table('detail_pesanan as dp')
            ->join('pesanan as p',function($j){$j->on('p.id_pengguna','=','dp.id_pengguna')->on('p.id_pesanan','=','dp.id_pesanan');})
            ->join('komposisi_bahan as kb',function($j){$j->on('kb.id_pengguna','=','dp.id_pengguna')->on('kb.id_produk','=','dp.id_produk');})
            ->join('bahan_baku as b',function($j){$j->on('b.id_pengguna','=','kb.id_pengguna')->on('b.id_bahan','=','kb.id_bahan');})
            ->where('p.id_pengguna',$userId)->whereIn('p.id_pesanan',$orderIds)
            ->select('b.id_bahan','b.nama_bahan','b.satuan_dasar','b.stok_saat_ini','b.batas_stok_minimum',
                'b.rata_pemakaian_harian','b.waktu_tunggu_hari','b.persentase_cadangan')
            ->selectRaw('SUM(dp.jumlah * kb.jumlah_bahan_per_produk) AS kebutuhan_kotor')
            ->groupBy('b.id_bahan','b.nama_bahan','b.satuan_dasar','b.stok_saat_ini','b.batas_stok_minimum','b.rata_pemakaian_harian','b.waktu_tunggu_hari','b.persentase_cadangan')
            ->get();
        if ($gross->isEmpty()) throw ValidationException::withMessages(['periode'=>'Isi bahan untuk menu yang dipesan terlebih dahulu.']);

            // An exact-period recalculation replaces the current active snapshot.
            foreach ($overlapping as $previous) {
                DB::table('daftar_belanja')->where('id_pengguna', $userId)
                    ->where('id_daftar_belanja', $previous->id_daftar_belanja)
                    ->update(['status_daftar' => 'DIBATALKAN', 'updated_at' => now()]);
            }
            $calculator = new KalkulatorBahan();
            $listId=DB::table('daftar_belanja')->insertGetId([
                'id_pengguna'=>$userId,'tanggal_mulai'=>$start,'tanggal_selesai'=>$end,
                'status_daftar'=>'AKTIF','catatan'=>'Snapshot perhitungan otomatis ANWAR. Status AKTIF menunjukkan daftar digunakan sebagai acuan pengingat, bukan bukti pembelian.',
                'created_at'=>now(),'updated_at'=>now(),
            ]);
            foreach ($orders as $order) DB::table('pesanan_daftar_belanja')->insert([
                'id_pengguna'=>$userId,'id_daftar_belanja'=>$listId,'id_pesanan'=>$order->id_pesanan,'created_at'=>now(),
            ]);
            foreach ($gross as $row) {
                $result=$calculator->hitung((string)$row->kebutuhan_kotor,
                    (string)$row->persentase_cadangan, (string)$row->stok_saat_ini,
                    (string)$row->batas_stok_minimum, $row->rata_pemakaian_harian,
                    $row->waktu_tunggu_hari);
                DB::table('detail_daftar_belanja')->insert([
                    'id_pengguna'=>$userId,'id_daftar_belanja'=>$listId,'id_bahan'=>$row->id_bahan,
                    'persentase_cadangan'=>$row->persentase_cadangan,
                    ...$result,
                    'created_at'=>now(),
                ]);
            }
            return $listId;
        });
    }
}
