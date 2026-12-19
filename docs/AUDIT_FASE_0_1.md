# ANWAR — Baseline dan audit fase 0–1 (19 Desember 2026)

## Sumber dan batas pemeriksaan

- **Instruksi utama:** `MASTER_PROMPT_ANWAR_PENGEMBANGAN_LENGKAP(1).md`; dibaca seluruh bagian A–J. Pengembangan tetap satu codebase Laravel, mobile-first, menjaga data dan hasil penelitian.
- **Laporan:** `[BACKUP] Backup 10 halaman(1).pdf` sebenarnya 15 halaman; PDF dapat diekstrak sebagai teks. BAB II rumus ada di halaman PDF 4–6, BAB III kebutuhan dan sembilan skenario ada di halaman PDF 10–11; BAB IV halaman PDF 12 masih memuat placeholder `Blablabla`. Persamaan matematika yang terformat dalam gambar tidak seluruhnya muncul pada ekstraksi teks; definisi variabel dan penjelasan di sekitarnya terbaca, serta contoh numerik di master prompt dipakai sebagai oracle sintetis. Tidak ada klaim temuan BAB IV.
- **Kode:** ZIP `anwar(1).zip` berisi sekitar 12.058 entri termasuk `vendor` dan file `storage/framework/sessions`; `.env` dan `.env.infinityfree` juga ada. Salinan kerja ini hanya menyimpan source terpilih (79 file sebelum perubahan), tanpa kedua `.env`, file sesi, vendor, atau foto unggahan. Jangan membagikan ZIP asli maupun dump mentah.
- **SQL:** `database_umkm(1).sql`, MariaDB 10.11 menurut header. Sepuluh tabel utama, tiga view (`v_rekap_pesanan`, `v_pengingat_stok`, `v_status_stok`), FK berpasangan `id_pengguna` dan objek, tipe DECIMAL(14,3), data contoh, dan DEFINER root@localhost. View terakhir pada dump memiliki `CASE ... ELSE ... AS end END` yang bukan sintaks SQL yang sah. Belum diuji dengan server database.
- **Gambar:** `image(2).webp` menunjukkan dashboard hijau zamrud/putih, latar netral, bento cards, radius besar, floating rail, header pil, grafik, ruang lapang. Isi finansial pada referensi tidak relevan untuk ANWAR.

## Keadaan aplikasi dari pembacaan kode

| Area | Bukti kode | Temuan |
| --- | --- | --- |
| Teknologi | `composer.json`, `package.json`, `vite.config.js`, `resources/views/layouts/app.blade.php` | PHP ^8.3, Laravel ^13.0, Blade. Bootstrap + icons + Montserrat memakai CDN; Tailwind/Vite skeleton ada tetapi tidak memuat CSS ANWAR. |
| Auth dan tenancy | `routes/web.php`, `config/auth.php`, `AuthController.php`, controller modul | Route privat memakai `auth`, provider `Pengguna`, mayoritas query menapis `id_pengguna`; mutasi berdasarkan URL cek tenant. Uji IDOR otomatis belum ada. |
| Pesanan | `PesananController.php`, `pesanan/index.blade.php` | WhatsApp multi-item memakai transaksi. Tuka Tuku hanya impor CSV, status unknown sebelumnya menjadi MENUNGGU; kini unknown ditolak. Rekap masih berdasarkan baris detail, tanpa filter; CSV invalid sebagian belum memiliki laporan hasil terstruktur per baris. |
| Produk/BOM | `ProdukController.php` | Produk, foto, dan komposisi ada. Perubahan BOM menghapus/mengisi ulang komposisi; satuan lama dan kelengkapan BOM perlu pemeriksaan lebih jauh. |
| Stok | `BahanBakuController.php`, SQL `v_status_stok` | Mutasi stok memakai transaksi dan lock. View dump rusak sehingga halaman stok gagal jika dump asli diimpor langsung. Unit baru sekarang dibatasi; data lama `satuan_dasar = 1000` tetap harus direkonsiliasi secara manual dengan pemilik data. |
| Perencanaan | `PerencanaanService.php`, `PerencanaanController.php` | Status eligible dan tanggal pengambilan sesuai laporan. Sebelumnya float untuk perhitungan; kini hasil per bahan memakai decimal 3 angka. Snapshot aktif tumpang tindih masih dapat menggandakan pengingat, butuh kebijakan dan alur mengganti/menutup daftar. |
| Dashboard | `DashboardController.php`, `dashboard.blade.php` | Hitungan akun tersaring. Pesanan terbaru sebelumnya memakai view satu baris per item; kini header pesanan digunakan. Periode dan tren belum tersedia. |
| Migrasi/tes | `database/migrations/`, `tests/` | Sebelumnya hanya migration skeleton (users/cache/jobs), `ExampleTest`, belum ada migration tabel bisnis. Disediakan skema kosong yang diperbaiki dan migration view, bukan migrasi lengkap seluruh tabel bisnis. PHP/MySQL tidak tersedia pada lingkungan ini. |

## Matriks kesesuaian kebutuhan penelitian

| Kebutuhan | Bukti laporan | Implementasi | Status sesudah paket awal | Gap dan prioritas |
| --- | --- | --- | --- | --- |
| BB-01 Pesanan Tuka Tuku baca-saja sesuai izin | BAB III §3.3 dan Tabel 3.1, PDF hlm. 10–11 | `PesananController::importTukaTuku`, CSV | Sebagian | Hanya CSV, belum koneksi langsung berizin; validasi per baris/encoding dan konfirmasi aturan status perlu dituntaskan. P1. |
| BB-02 Pesanan WhatsApp | BAB III §3.3, PDF hlm. 10 | `storeWhatsApp`, form `pesanan/index` | Sebagian | Transaksi ada; validasi tanggal masa lalu dan double-submit perlu tes/penyempurnaan. P1. |
| BB-03 Status dan duplikasi | Tabel 3.1, PDF hlm. 11 | Unique SQL eksternal per tenant, status service | Sebagian | Status unknown kini ditolak; status antarbaris disamakan; perilaku import bersamaan dan perubahan status setelah snapshot belum diuji. P0/P1. |
| BB-04 Pemetaan produk dan BOM | BAB III §3.3–3.4, PDF hlm. 10–11 | `ProdukController`, `komposisi_bahan` | Sebagian | Kode unik per tenant, BOM kosong terdeteksi saat perencanaan; validasi kompatibilitas satuan data lama belum selesai. P0. |
| BB-05 Kebutuhan kotor | BAB II §2.2.1, PDF hlm. 4–5; Tabel 3.1 | `PerencanaanService` SQL SUM | Sebagian | Perlu uji integrasi dua produk pada MySQL dan kasus unit tidak valid. P0. |
| BB-06 Cadangan dan kebutuhan bersih | BAB II §2.2.1, PDF hlm. 5–6; Tabel 3.1 | `KalkulatorBahan`, `PerencanaanService` | Sebagian | Oracle dan unit test tersedia tetapi belum dieksekusi. P0. |
| BB-07 ROP atau fallback minimum | BAB II §2.2.2, PDF hlm. 6; Tabel 3.1 | `KalkulatorBahan`, view stok | Sebagian | Input positif disyaratkan; representativitas data pemakaian belum dapat dibuktikan otomatis. P0/P1. |
| BB-08 Daftar belanja dan pengingat | BAB III §3.3–3.5, PDF hlm. 10–11 | Snapshot dan `v_pengingat_stok` | Sebagian | Overlap snapshot aktif, tampilan kekurangan vs pemulihan ambang, freshness stok belum tuntas. P0. |
| BB-09 Pembaruan stok | BAB III §3.3 dan Tabel 3.1 | `BahanBakuController::mutasi` | Sebagian | Lock/transaksi sudah ada; perlu tes rollback dan isolasi tenant pada MySQL. P1. |
| Sederhana dan mudah dipelajari | BAB III §3.3, PDF hlm. 10–11 | Blade lama | Sebagian | Beberapa label/angka terlalu kecil, tabel sempit; revisi UX belum dimulai. P2. |
| Akses ponsel | BAB III §3.3, PDF hlm. 10–11 | Bootstrap grid dan offcanvas | Sebagian | Belum ada bottom nav; overflow tabel dan target sentuh perlu pengujian viewport. P2. |
| Istilah familiar dan minimisasi data marketplace | BAB III §3.3, PDF hlm. 10–11 | Label BOM, form CSV | Sebagian | Jelaskan resep/BOM dan batas data CSV; contoh CSV menampilkan atribut minimum. P1/P2. |

## Backlog urutan kerja

- **P0:** uji impor skema pada DB kosong; validasi unit data lama tanpa mengubahnya diam-diam; tes perhitungan MySQL dan IDOR; tentukan kebijakan snapshot overlap dan pengingat agar tidak menyesatkan. Perbaikan view dan status unknown dalam paket ini masih menunggu uji runtime.
- **P1:** migration tabel bisnis yang independen dari dump; filter rekap order per header; perbaiki laporan CSV per baris, batas ukuran, transaksi paralel; kelengkapan BOM dan stok; feature tests sembilan skenario.
- **P2:** layout shell mobile (bottom nav), desain desktop bento berbasis data nyata, detail order dan kartu stok, tipografi/kontras/empty/loading states, responsivitas 320/390/768/1024/1440 px.
- **P3:** profil opsional, PWA hanya bila ada kebutuhan dan bukti pengujian. Integrasi API Tuka Tuku perlu dokumentasi/izin resmi terlebih dahulu.

## Arsitektur informasi dan wireframe deskriptif

| Permukaan | Mobile-first | Desktop |
| --- | --- | --- |
| Shell | Header nama usaha dan akses menu; konten satu kolom; bottom nav Beranda, Pesanan, Produk, Stok, Belanja; Perencanaan dapat diakses jelas dari Belanja. | Top bar putih melayang, rail menu hijau, canvas abu netral, konten maksimum lebar, kartu putih beradius. |
| Beranda | Sapaan, CTA catat pesanan, dua kartu statistik, pengingat, pesanan terbaru; bar tren hanya dari pesanan nyata. | Bento: ringkasan pesanan lintas sumber, bahan butuh perhatian, grafik periode, pesanan terbaru, pintasan rencana. |
| Pesanan dan Produk | Form input berlabel, item repeatable, kartu order dengan expand; resep per unit produk dalam daftar yang mudah diubah. | Filter dan tabel order per header; panel input, kartu produk dan BOM terpisah. |
| Stok dan Belanja | Kartu stok dengan status teks, aksi mutasi, riwayat; belanja dibedakan `kurang untuk produksi` dan `untuk mencapai ambang`. | Dua kolom stok serta riwayat; alur periode → perhitungan → rincian → daftar belanja. |

Warna dan whitespace mengambil prinsip dari gambar referensi; tidak ada wallet, transaksi pembayaran, saldo, atau pendapatan rekaan. Rancangan ini **belum dirender atau diuji secara visual**.

## Perubahan paket awal

- `database/schema/anwar_schema.sql`: DDL 10 tabel/3 view tanpa data dan tanpa DEFINER root; koreksi `v_status_stok`. Untuk database kosong saja.
- `database/migrations/2026_12_19_000001_repair_status_stok_view.php`: koreksi view pada DB yang sudah punya tabel `bahan_baku`; tindakan `down` sengaja tidak mengembalikan view rusak.
- `app/Http/Controllers/PesananController.php`: status tidak dikenal ditolak, format tanggal ambil diperketat, mismatch antarbaris dijelaskan, baris invalid tidak hilang diam-diam.
- `app/Http/Controllers/BahanBakuController.php` dan `resources/views/bahan/index.blade.php`: unit baru dipilih dari daftar valid; form parameter tidak bisa mengganti satuan via hidden input.
- `app/Http/Controllers/DashboardController.php` dan `resources/views/dashboard.blade.php`: pesanan terbaru dihitung per header.
- `app/Services/KalkulatorBahan.php`, `app/Services/PerencanaanService.php`, `tests/Unit/KalkulatorBahanTest.php`: rumus decimal dan oracle sintetis 0,800/0,080/0,880/0,280/0,400/0,680 kg; cadangan bukan safety stock statistik.
- `README.md`: instruksi setup aman dan keterbatasan.

## Status pengujian dan bukti

| Pemeriksaan | Expected | Actual | Status |
| --- | --- | --- | --- |
| Pemeriksaan integritas ZIP (`unzip -t`) | Berkas dapat dibuka | Tidak ada kesalahan arsip | PASS |
| Inventaris statis SQL dan source | 10 tabel utama, 3 view, route dan service ada | Teridentifikasi | PASS |
| Sanitasi skema | Tidak ada `INSERT INTO` atau `DEFINER=root` | Diperiksa dengan pencarian teks setelah pembuatan | PASS (statis) |
| Perhitungan contoh manual | Kotor 0,800; saran 0,680 kg | Oracle manual pada laporan/master prompt cocok dengan kode yang ditulis | NOT RUN (kode PHP) |
| Unit test PHP | 3 skenario numerik lulus | PHP/Composer tidak tersedia | BLOCKED |
| Impor SQL MariaDB/MySQL | 10 tabel dan 3 view tanpa error | Tidak ada server database | BLOCKED |
| BB-01 s.d. BB-09 end-to-end, tenant isolation | Sesuai Tabel 3.1 | Belum dijalankan | NOT RUN |
| Render responsive 320–1440 px | Navigasi, tabel, form nyaman | Tidak ada aplikasi server yang dapat dirender | BLOCKED |

Bukti kode bukan bukti lolos tes pengguna. BAB IV tetap placeholder hingga pengujian nyata berlangsung. Langkah berikutnya: jalankan schema+tes pada PHP/MySQL, perbaiki hasil yang gagal, lalu lanjutkan kebijakan snapshot dan redesign antarmuka.
