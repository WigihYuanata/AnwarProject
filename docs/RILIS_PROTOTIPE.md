# Rilis prototipe ANWAR — untuk pengujian Metodologi Penelitian

## Isi paket

Source Laravel yang diperbaiki dari ZIP pengguna; `composer.json`/`composer.lock`; konfigurasi contoh tanpa kunci; sepuluh tabel bisnis dan tiga view pada `database/schema/anwar_schema.sql`; migration pembuatan skema dan perbaikan view; seeder sintetis; contoh CSV Tuka Tuku; unit test aritmetika; Blade/CSS/JS; README; audit dan protokol uji BAB IV. Paket tidak menyertakan dump dengan identitas pelanggan, `.env`, vendor, sesi, log, atau cache hasil eksekusi.

## Fungsi tersedia dari pembacaan kode

- Registrasi, login, logout per akun UMKM; halaman privat memakai middleware `auth`.
- Pesanan WhatsApp multi-item, rekap per header pesanan, filter periode/sumber/status/cari, perubahan status lokal.
- Simulasi data Tuka Tuku dengan unggah CSV UTF-8; deduplikasi kode eksternal, validasi kode produk milik akun, penolakan status tidak dikenal. **Bukan integrasi API.**
- Produk dan takaran bahan per produk (BOM), bahan/stok serta mutasi atomik dan riwayat, perhitungan cadangan dan ROP, daftar belanja dan pengingat.
- Ringkasan dashboard berdasarkan data pengguna dan tanggal pengambilan, navigasi lima modul pada ponsel, sidebar pada desktop.

## Satu jalur pemasangan untuk dicoba

1. Ekstrak ZIP tanpa membuang direktori `storage` dan `bootstrap/cache`.
2. Siapkan PHP 8.3+, Composer, MySQL/MariaDB, dan database **kosong**. Atur document root hosting ke `anwar/public` serta izin tulis `storage` dan `bootstrap/cache`.
3. `cp .env.example .env`, isi `APP_URL` dan DB_* lokal pada `.env` (jangan unggah konfigurasi asli orang lain).
4. `composer install`, `php artisan key:generate`, `php artisan migrate`, `php artisan storage:link`.
5. Untuk localhost saja: `php artisan db:seed --class=AnwarDemoSeeder`, lalu `php artisan serve`; login akun uji sesuai README. Pada hosting publik, lewati seeder dan daftar akun melalui aplikasi.
6. Jalankan `php artisan test --filter=KalkulatorBahanTest`. Ikuti `docs/PROTOKOL_UJI_BAB_IV.md` untuk skenario sistem dan catat hasil aktual.

## Bukti faktual dan batas klaim

| Pemeriksaan | Aktual | Status |
| --- | --- | --- |
| ZIP asal | `unzip -t` tanpa kesalahan | PASS |
| Skema tanpa data | 10 tabel utama, 3 view; tidak mengandung INSERT data/DEFINER root | PASS statis |
| Route Blade | Semua nama route yang digunakan ditemukan pada `routes/web.php` | PASS statis |
| JavaScript | `node --check public/js/anwar.js` tidak melaporkan kesalahan | PASS |
| PHP unit test / MySQL migration / UI browser / BB-01–09 | Belum dapat dieksekusi di lingkungan penulis paket karena PHP, Composer, dan server MySQL tidak tersedia | BLOCKED / NOT RUN |

Ini rilis **untuk dicoba**, bukan bukti sembilan skenario telah lulus. Jika instalasi atau uji pada perangkat Anda menemukan error, kirim pesan error dan tindakan yang memicunya agar revisi berdasarkan bukti. Jangan menyatakan efektivitas pengguna atau mengisi placeholder BAB IV sebelum pengujian nyata.
