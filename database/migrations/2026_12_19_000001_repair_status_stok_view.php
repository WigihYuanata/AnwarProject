<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        // The supplied dump contains a malformed v_status_stok definition.
        // CREATE OR REPLACE keeps the underlying bahan_baku rows intact.
        $existing = DB::selectOne("SELECT TABLE_TYPE AS type FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'v_status_stok'");
        if ($existing && $existing->type === 'BASE TABLE') {
            // phpMyAdmin's empty stand-in remains if import stopped at its broken view.
            if (DB::table('v_status_stok')->exists()) {
                throw new \RuntimeException('v_status_stok berisi data; hentikan migration dan periksa tabel ini terlebih dahulu.');
            }
            DB::statement('DROP TABLE v_status_stok');
        }
        DB::statement(<<<'SQL'
CREATE OR REPLACE VIEW v_status_stok AS
SELECT b.id_pengguna, b.id_bahan, b.nama_bahan, b.satuan_dasar,
       b.stok_saat_ini, b.batas_stok_minimum,
       b.rata_pemakaian_harian, b.waktu_tunggu_hari,
       CASE WHEN b.rata_pemakaian_harian > 0 AND b.waktu_tunggu_hari > 0
            THEN b.rata_pemakaian_harian * b.waktu_tunggu_hari ELSE NULL END AS nilai_rop,
       CASE WHEN b.rata_pemakaian_harian > 0 AND b.waktu_tunggu_hari > 0
            THEN b.rata_pemakaian_harian * b.waktu_tunggu_hari
            ELSE b.batas_stok_minimum END AS ambang_pengingat,
       CASE WHEN b.stok_saat_ini <=
                 CASE WHEN b.rata_pemakaian_harian > 0 AND b.waktu_tunggu_hari > 0
                      THEN b.rata_pemakaian_harian * b.waktu_tunggu_hari
                      ELSE b.batas_stok_minimum END
            THEN 'PERLU_DIBELI' ELSE 'AMAN' END AS status_stok
FROM bahan_baku b WHERE b.status_aktif = 1
SQL);
    }

    public function down(): void
    {
        // Do not remove a view used by the stock page on rollback.
        // Restoring the broken source definition would make the application unusable.
    }
};
