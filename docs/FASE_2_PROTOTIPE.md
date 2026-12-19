# ANWAR — Fase 2: paket prototipe untuk uji metodologi

## Sasaran

Prototipe ini dibuat agar alur penelitian dapat dicoba dalam lingkungan PHP/MySQL yang disiapkan, bukan layanan operasional tanpa henti. ZIP berisi source Laravel, `composer.lock`, `.env.example`, migration, skema SQL kosong, Blade, CSS/JS, README, dan tes; tidak memuat `.env`, data sesi, dump pelanggan, `vendor`, atau `node_modules`. Men-deploy tetap membutuhkan kredensial database milik pengguna dan `composer install` pada server yang mendukung PHP 8.3+.

## Perubahan setelah audit

| File | Tindakan |
| --- | --- |
| `database/migrations/2026_12_19_000000_create_anwar_schema.php` | Membuat skema sepuluh tabel/tiga view saat `php artisan migrate` pada database kosong; mengadopsi sepuluh tabel yang sudah ada tanpa impor ulang; menolak skema parsial. |
| `.env.example`, `README.md` | Default MySQL aman tanpa kredensial, langkah setup satu jalur lewat migration. |
| `app/Services/PerencanaanService.php` | Perencanaan dalam satu transaksi dan kunci tenant. Snapshot periode sama diarsipkan pada penghitungan ulang; periode berbeda yang bertumpang tindih ditolak dengan pesan tindakan. |
| `app/Http/Controllers/PerencanaanController.php`, `routes/web.php`, `resources/views/perencanaan/index.blade.php` | Arsipkan daftar aktif milik akun sendiri agar pengingat tidak ganda; aksi POST ber-CSRF dan konfirmasi. |
| `resources/views/layouts/app.blade.php`, `public/css/anwar.css` | Navigasi lima tujuan utama ponsel, target input/tombol lebih besar, padding safe area, dan reduced motion. Tampilan belum diverifikasi di browser. |

## Kebijakan snapshot untuk pengujian

Setiap snapshot mencatat pesanan eligible dan nilai stok pada saat dihitung. Daftar yang diarsipkan tetap tersimpan sebagai bukti tetapi tidak tampil sebagai pengingat aktif; penghentian pengingat **tidak** menandakan pembelian bahan atau penggunaan stok. Satu akun tidak dapat menyimpan dua daftar aktif dengan periode produksi tumpang tindih. Jika pesanan/stok berubah, hitung ulang periode yang sama untuk membuat snapshot baru. Jika harus memilih periode berbeda yang tumpang tindih, arsipkan daftar lama terlebih dahulu. Tindakan arsip mengubah status daftar saja.

## Rencana eksekusi uji BAB III (hasil belum diisi)

| ID | Input uji sintetis / langkah | Expected | Actual/status saat penulisan |
| --- | --- | --- | --- |
| BB-01 | Impor CSV berizin dengan kolom contoh, status dikenal dan tidak dikenal | Yang dikenal masuk; tidak dikenal ditolak; CSV tidak mengubah marketplace | NOT RUN |
| BB-02 | Buat pesanan WA dua item, tanggal valid | Header satu, detail dua, tenant sesuai | NOT RUN |
| BB-03 | Impor CSV sama dua kali; pesanan `DIBATALKAN` | Tidak ada duplikasi; batal tidak masuk rencana | NOT RUN |
| BB-04 | Peta kode produk ke BOM dengan satuan gram/kg sesuai stok | Hanya produk milik akun yang terkait; BOM tepat | NOT RUN |
| BB-05 | Produk A 2×0,250 kg dan B 3×0,100 kg | Kotor 0,800 kg | NOT RUN |
| BB-06 | Kotor 0,800; cadangan 10%; stok 0,600 kg | Cadangan 0,080; total 0,880; bersih 0,280 kg | NOT RUN |
| BB-07 | Pemakaian 0,200 kg/hari dan lead time 2 hari; lalu hapus parameter | ROP 0,400 kg; fallback minimum tanpa ROP palsu | NOT RUN |
| BB-08 | Hitung periode sama dua kali lalu periode overlap | Snapshot lama diarsipkan; overlap berbeda ditolak; saran 0,680 kg untuk contoh | NOT RUN |
| BB-09 | Mutasi masuk dan keluar, hitung ulang; coba keluar melebihi stok | Riwayat konsisten, stok terbaru dipakai; saldo negatif ditolak | NOT RUN |
| SEC-01 | Login akun B, akses URL daftar/stok/produk akun A | 404 atau tidak ada data lintas akun | NOT RUN |
| UI-01 | Browser lebar 320, 390, 768, 1024, 1440 px | Navigasi dapat disentuh, tanpa overflow halaman | BLOCKED (server PHP tidak tersedia) |

Catat saat eksekusi: tanggal, data masukan, hasil aktual, status PASS/FAIL/BLOCKED, tangkapan layar bila nyata, dan alasan selisih. Hasil uji pengguna (keberhasilan tugas, waktu, kesalahan) belum tersedia dan tidak boleh diisi berdasarkan dugaan.

## Pemeriksaan yang sungguh dilakukan pada penyusunan ZIP

- `unzip -t` terhadap ZIP asli: tidak ditemukan kerusakan.
- Inventaris dan cek statis skema: 10 tabel utama, 3 view, tanpa baris data dan DEFINER root pada salinan skema.
- `node --check public/js/anwar.js`: lulus.
- Tidak ada PHP, Composer, MySQL/MariaDB pada lingkungan penyusunan; migration, PHPUnit, halaman Blade, dan uji responsif belum bisa dieksekusi/dirender. **ZIP ini belum terbukti siap jalan sampai dites pada lingkungan target.**
