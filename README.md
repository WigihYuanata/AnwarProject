# ANWAR — pengelolaan pesanan dan kebutuhan bahan UMKM

Prototype Laravel untuk pesanan WhatsApp, impor pesanan Tuka Tuku melalui CSV, resep/BOM, stok, dan perencanaan belanja. Desain dan rumus mengacu pada laporan Metodologi Penelitian yang dilampirkan pemilik proyek. **Impor CSV bukan koneksi langsung ke marketplace.**

## Prasyarat

- PHP 8.3+ dengan ekstensi yang diperlukan Laravel; Composer; MySQL/MariaDB; Node.js bila ingin membangun aset Vite. `composer.json` menetapkan Laravel `^13.0`.
- Bootstrap, Bootstrap Icons, dan font saat ini dimuat dari CDN oleh Blade; akses internet diperlukan untuk tampilannya. Vite/Tailwind dari skeleton proyek belum digunakan pada layout ANWAR.
- Database kerja baru yang kosong; jangan menjalankan skema awal pada database berisi data riil.

## Instalasi database kosong

1. Buat database MySQL/MariaDB kosong, misalnya `database_umkm_anwar` dengan encoding `utf8mb4`.
2. Skema sepuluh tabel dan tiga view tersedia di [skema tanpa data](database/schema/anwar_schema.sql). Migration ANWAR akan memasangnya otomatis saat `php artisan migrate` pada database kosong. Tidak perlu impor dump asli.
3. Salin `.env.example` menjadi `.env`; atur `DB_CONNECTION=mysql`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`, `SESSION_DRIVER=database`, `APP_URL`. Isi kredensial hanya di `.env` lokal; jangan commit file ini. `.env.example` sudah menunjuk ke MySQL tetapi nama database, username, dan password harus diisi sesuai hosting.
4. `composer install`, `php artisan key:generate`, lalu `php artisan migrate`. Migration skeleton membuat tabel pendukung Laravel; migration ANWAR membuat 10 tabel bisnis dan tiga view pada database kosong, lalu memperbaiki view stok bila perlu.
5. `php artisan storage:link` untuk foto produk, lalu `php artisan serve`. Daftar akun baru melalui `/register`.

Untuk database yang sudah berisi data, **buat backup dan tinjau migration** sebelum `php artisan migrate`; jangan impor ulang skema SQL. Migration baseline mendeteksi sepuluh tabel yang sudah ada dan tidak memasangnya ulang; migration perbaikan view mengganti definisi view dan hanya menghapus tabel stand-in `v_status_stok` jika impor sebelumnya berhenti di view tersebut. Verifikasi isi dan tipe objek tersebut lebih dulu bila pernah dimodifikasi secara manual.

## Pengujian

`php artisan test` menjalankan PHPUnit. Berkas `tests/Unit/KalkulatorBahanTest.php` berisi oracle numerik sintetis, terpisah dari data penelitian lapangan. `phpunit.xml` masih memakai SQLite in-memory untuk feature tests, sedangkan tabel bisnis dan view memakai MySQL; alur fitur end-to-end perlu konfigurasi database uji MySQL tersendiri sebelum diklaim lulus. Di lingkungan penyusunan paket ini PHP, Composer, dan server MySQL tidak tersedia, sehingga tes PHP dan impor SQL **belum dijalankan**.

## Aturan perencanaan saat ini

Periode memakai `tanggal_pengambilan` dan status `MENUNGGU`/`DIPROSES`; hasil merupakan snapshot. Kebutuhan kotor dari SQL `SUM(jumlah × takaran)`. Cadangan operasional = kotor × persen / 100; total rencana = kotor + cadangan; kebutuhan bersih = maksimum nol dan total dikurangi stok; stok proyeksi = stok dikurangi total. Jika pemakaian harian **dan** waktu tunggu > 0, ROP = hasil perkalian keduanya; jika tidak, ambang = batas minimum. Rekomendasi belanja = maksimum nol dan ambang dikurangi stok proyeksi; dengan ambang nonnegatif nilainya mencakup kekurangan produksi. Nilai tersimpan dibulatkan 3 desimal, setengah naik. Pemilik UMKM perlu memastikan nilai pemakaian harian representatif; aplikasi belum mempunyai data historis yang dapat membuktikannya sendiri.

Perhitungan ulang periode yang sama mengarsipkan snapshot aktif sebelumnya. Periode berbeda yang tumpang tindih ditolak sampai daftar lama diarsipkan melalui halaman Belanja. Arsip dan penghitungan tidak mengubah stok nyata.

**Belum selesai:** integrasi langsung berizin ke Tuka Tuku, pemeriksaan visual lintas viewport dan redesign seluruh modul, serta pembuktian runtime sembilan skenario. Lihat [audit fase awal](docs/AUDIT_FASE_0_1.md) dan [catatan fase berikutnya](docs/FASE_2_PROTOTIPE.md).

## Jalur cepat uji metodologi

Di komputer lokal dengan MySQL/MariaDB dan PHP 8.3+:

```bash
cp .env.example .env
# Isi DB_DATABASE, DB_USERNAME, DB_PASSWORD di .env sesuai database kosong milik Anda.
composer install
php artisan key:generate
php artisan migrate
php artisan storage:link
php artisan db:seed --class=AnwarDemoSeeder
php artisan serve
```

Seeder hanya diperbolehkan jika `APP_ENV=local` atau `testing`; akun demo `demo@anwar.test` memakai password uji bawaan `DemoAnwar2026!`. Jangan jalankan seeder demo pada hosting publik. Pada hosting publik, lakukan `composer install --no-dev --optimize-autoloader`, atur document root ke folder `public`, isi `.env` aman, jalankan migration pada **database kosong** dan daftar akun Anda sendiri. Hosting yang tidak mendukung PHP 8.3+, Composer, MySQL/MariaDB, document root `public`, atau CLI untuk migration belum cocok untuk paket ini.

Untuk menjalankan hanya tes numerik tanpa MySQL, gunakan `php artisan test --filter=KalkulatorBahanTest` sesudah `composer install`. Untuk skenario manual lengkap dan oracle BAB IV, baca [protokol uji](docs/PROTOKOL_UJI_BAB_IV.md). Impor Tuka Tuku adalah **simulasi CSV UTF-8 yang dapat diedit melalui Excel**; file `.xlsx` langsung tidak didukung dan tidak ada koneksi API.

Saat mengekstrak ZIP, pertahankan folder `storage/` dan `bootstrap/cache/` yang berisi `.gitignore`. Berikan izin tulis kepada proses PHP untuk kedua folder tersebut. Berkas `vendor/` tidak disertakan agar paket aman dan portabel; `composer install` memasang versi dependency sesuai `composer.lock`.


## Tampilan web responsif dan penggantian foto

Dashboard menggunakan banner foto, pintasan, statistik, tren, dan navigasi bawah di ponsel. Desktop memakai sidebar. Halaman login memakai panel foto. Semua gambar bawaan adalah berkas WEBP biasa dalam `public/images/` dengan petunjuk di [public/images/README.md](public/images/README.md). Untuk foto masing-masing produk, unggah melalui formulir Produk & BOM dan jalankan `php artisan storage:link`. Foto bawaan kartu produk berlaku apabila produk belum memiliki foto unggahan.

### Memasang ZIP revisi di atas instalasi yang sudah berhasil

Tutup server Laravel. Simpan salinan folder `anwar` lama terlebih dahulu, terutama `.env`, data foto `storage/app/public`, dan berkas pengguna lain. Ekstrak ZIP, lalu salin **isi folder `anwar` dari ZIP** ke folder `anwar` Anda dan setujui penggantian berkas yang sama. Jangan hapus dulu folder lama atau `vendor` yang sudah diinstal. ZIP tidak memuat `.env` dan `vendor`; `.env` lama tetap dapat dipakai atau salin `.env.example` ke `.env` dan isi kembali konfigurasi database Anda (port 3307 bila itu koneksi yang berhasil). Jika membuat `.env` baru, jalankan `php artisan key:generate`; jika mempertahankan `.env` lama, jangan ganti APP_KEY. Di terminal folder proyek jalankan `composer install`, `php artisan migrate`, `php artisan storage:link`, lalu `php artisan serve`. Buka alamat dari output Artisan dan tekan Ctrl+F5 bila browser masih menampilkan CSS lama. Aset tampilan ini disajikan langsung dari `public`, jadi tidak memerlukan `npm install` untuk sekadar mencoba aplikasi.

### Revisi tampilan antarmuka

Tampilan memakai Inter dan ikon Bootstrap Icons yang konsisten. Navigasi tidak menyediakan halaman profil karena tidak ada fitur profil dalam cakupan prototipe; nama usaha tampil sebagai informasi konteks dan tombol Keluar tersedia di bagian atas. Foto di `public/images/` tetap dapat ditimpa dengan nama dan ekstensi yang sama. Untuk penggantian file di Windows, lihat `PANDUAN_PENGGANTIAN_ANWAR.txt` di luar folder proyek dalam ZIP.


### Bahasa untuk pemilik usaha

Label layar dan pesan berhasil/gagal menggunakan bahasa sederhana. Pengaturan persediaan yang jarang digunakan ada di bagian tambahan; perhitungan rinci ada pada halaman hasil. Pemetaan istilah antarmuka ke istilah penelitian tersedia di `docs/BAHASA_ANTARMUKA.md`. Berkas `.env` lama tetap aman saat isi ZIP ditimpa; aplikasi memakai waktu Asia/Jakarta dan pesan validasi bahasa Indonesia.
