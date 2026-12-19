<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        $tables = ['pengguna', 'pesanan', 'detail_pesanan', 'produk', 'komposisi_bahan',
            'bahan_baku', 'riwayat_stok', 'daftar_belanja', 'pesanan_daftar_belanja',
            'detail_daftar_belanja'];
        $existing = array_filter($tables, fn (string $table) => Schema::hasTable($table));

        if (count($existing) === count($tables)) {
            // An existing ANWAR database is managed in place, never re-imported.
            return;
        }
        if ($existing) {
            throw new \RuntimeException('Skema bisnis ANWAR hanya terpasang sebagian; periksa database dan backup sebelum melanjutkan.');
        }
        if (!in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            throw new \RuntimeException('Skema ANWAR memerlukan koneksi MySQL/MariaDB. Atur DB_CONNECTION=mysql.');
        }

        $sql = file_get_contents(database_path('schema/anwar_schema.sql'));
        if ($sql === false) {
            throw new \RuntimeException('Skema ANWAR tidak ditemukan.');
        }
        // The checked-in dump contains DDL only, without routines or semicolons inside values.
        foreach (preg_split('/;\s*(?:\r?\n|$)/', $sql) as $statement) {
            if (trim(preg_replace('/^\s*--[^\n]*(?:\n|$)/m', '', $statement)) !== '') {
                DB::unprepared($statement);
            }
        }
    }

    public function down(): void
    {
        // This migration may have adopted an existing database. Never drop user data.
    }
};
