<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class AnwarDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (!app()->environment('local', 'testing')) {
            throw new \RuntimeException('Data sintetis hanya untuk lingkungan local/testing.');
        }

        DB::transaction(function () {
            $email = 'demo@anwar.test';
            if (DB::table('pengguna')->where('email', $email)->exists()) {
                $this->command?->info('Data demo sudah ada; tidak ditambahkan ulang.');
                return;
            }
            $now = now();
            $uid = DB::table('pengguna')->insertGetId([
                'nama_pemilik' => 'Pengguna Demo', 'nama_usaha' => 'UMKM Contoh ANWAR',
                'email' => $email, 'password' => Hash::make(env('ANWAR_DEMO_PASSWORD', 'DemoAnwar2026!')),
                'status_aktif' => 1, 'created_at' => $now, 'updated_at' => $now,
            ]);
            $tepung = DB::table('bahan_baku')->insertGetId([
                'id_pengguna' => $uid, 'nama_bahan' => 'Tepung contoh', 'satuan_dasar' => 'kg',
                'stok_saat_ini' => '0.600', 'batas_stok_minimum' => '0.100',
                'rata_pemakaian_harian' => '0.200', 'waktu_tunggu_hari' => '2.00',
                'persentase_cadangan' => '10.00', 'status_aktif' => 1,
                'created_at' => $now, 'updated_at' => $now,
            ]);
            DB::table('riwayat_stok')->insert([
                'id_pengguna' => $uid, 'id_bahan' => $tepung, 'jenis_perubahan' => 'PENYESUAIAN',
                'jumlah_perubahan' => '0.600', 'stok_sebelum' => '0.000', 'stok_sesudah' => '0.600',
                'keterangan' => 'Data sintetis untuk pengujian', 'waktu_perubahan' => $now,
            ]);
            foreach ([['Produk A contoh', 'TT-NA01', '0.250', 2], ['Produk B contoh', 'TT-NG01', '0.100', 3]] as [$name, $code, $qtyBahan, $qtyPesanan]) {
                $product = DB::table('produk')->insertGetId([
                    'id_pengguna' => $uid, 'nama_produk' => $name, 'satuan_jual' => 'pcs',
                    'kode_produk_tuka_tuku' => $code, 'status_aktif' => 1,
                    'created_at' => $now, 'updated_at' => $now,
                ]);
                DB::table('komposisi_bahan')->insert([
                    'id_pengguna' => $uid, 'id_produk' => $product, 'id_bahan' => $tepung,
                    'jumlah_bahan_per_produk' => $qtyBahan, 'created_at' => $now, 'updated_at' => $now,
                ]);
                $order = DB::table('pesanan')->insertGetId([
                    'id_pengguna' => $uid, 'sumber_pesanan' => 'WHATSAPP',
                    'nama_pelanggan' => 'Pelanggan sintetis', 'tanggal_pemesanan' => $now,
                    'tanggal_pengambilan' => now()->addDays(2)->toDateString(),
                    'status_pesanan' => 'MENUNGGU', 'created_at' => $now, 'updated_at' => $now,
                ]);
                DB::table('detail_pesanan')->insert([
                    'id_pengguna' => $uid, 'id_pesanan' => $order, 'id_produk' => $product,
                    'nama_produk_saat_pesan' => $name, 'jumlah' => $qtyPesanan,
                    'created_at' => $now, 'updated_at' => $now,
                ]);
            }
        });
    }
}
