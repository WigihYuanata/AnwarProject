# Protokol pengujian ANWAR untuk BAB IV

Ini adalah **instrumen pengujian**, bukan hasil pengujian yang sudah terjadi. Catat waktu, tangkapan layar, hasil aktual, dan status hanya setelah menjalankan aplikasi. Semua contoh bernama dan beralamat `demo` adalah sintetis.

## Persiapan

1. Gunakan database MySQL/MariaDB pengujian **kosong**, bukan database UMKM nyata. Salin `.env.example` menjadi `.env`, isi kredensial DB; jalankan `composer install`, `php artisan key:generate`, `php artisan migrate`, `php artisan storage:link`, `php artisan serve`.
2. Untuk skenario numerik cepat pada lingkungan `APP_ENV=local`, jalankan `php artisan db:seed --class=AnwarDemoSeeder`. Akun sintetis `demo@anwar.test` dengan password bawaan `DemoAnwar2026!` hanya untuk localhost; dapat diubah melalui `ANWAR_DEMO_PASSWORD` di `.env` sebelum seed. Jangan gunakan akun ini pada server publik. Seed idempotent; tidak mengganti data pengguna lain.
3. Login akun demo. Stok awal tepung 0,600 kg. Dua pesanan WhatsApp untuk pengambilan **dua hari setelah saat seed**: A sebanyak 2 × 0,250 kg, B sebanyak 3 × 0,100 kg. Pilih tanggal tersebut untuk awal dan akhir perencanaan. Jangan gabungkan dengan impor contoh CSV jika ingin memeriksa oracle 0,800 kg.
4. Untuk uji impor Tuka Tuku, unduh `public/sample_tuka_tuku.csv` melalui tombol pada halaman Pesanan. Bisa dibuka di Excel; ketika disimpan pilih **CSV UTF-8** dengan pemisah koma, bukan berkas `.xlsx`. Kode produk `TT-NA01` dan `TT-NG01` tersedia pada akun demo. Sampel berisi tanggal ambil 20 Januari 2027, sehingga rencanakan periode tersendiri.

## Oracle perhitungan yang harus diperiksa sebelum menjalankan sistem

| Variabel | Hitung manual | Harapan aplikasi |
| --- | --- | --- |
| Kebutuhan kotor tepung | (2 × 0,250) + (3 × 0,100) | 0,800 kg |
| Cadangan operasional | 0,800 × 10% | 0,080 kg |
| Total rencana | 0,800 + 0,080 | 0,880 kg |
| Kebutuhan bersih | max(0, 0,880 − 0,600) | 0,280 kg |
| Stok proyeksi | 0,600 − 0,880 | −0,280 kg |
| ROP jika input representatif | 0,200 × 2 | 0,400 kg |
| Saran pembelian termasuk pemulihan ambang | max(0, 0,400 − (−0,280)) | 0,680 kg |

## Lembar pencatatan Black Box (isi kolom actual setelah uji)

| ID | Langkah uji | Hasil yang diharapkan | Actual | Status/bukti |
| --- | --- | --- | --- | --- |
| BB-01 | Impor CSV sampel dan file dengan status tak dikenal | Satu pesanan simulasi masuk; status tak dikenal ditolak; bukan akses API | Belum diuji | NOT RUN |
| BB-02 | Form WhatsApp, dua item, tanggal ambil | Header dan detail disimpan pada akun sendiri | Belum diuji | NOT RUN |
| BB-03 | Impor CSV yang sama lagi; batalkan salah satu pesanan | Duplikat dilewati, pesanan batal dikecualikan dari perencanaan baru | Belum diuji | NOT RUN |
| BB-04 | Ubah kode marketplace / BOM, lalu coba produk tanpa BOM | Pemetaan tepat; produk tanpa BOM memunculkan pesan tindakan | Belum diuji | NOT RUN |
| BB-05 | Hitung dua pesanan demo pada tanggal pengambilan seed | Kotor tepung 0,800 kg | Belum diuji | NOT RUN |
| BB-06 | Periksa cadangan, total, bersih | 0,080; 0,880; 0,280 kg | Belum diuji | NOT RUN |
| BB-07 | Kosongkan pemakaian atau waktu tunggu | ROP tidak tampil; ambang memakai stok minimum | Belum diuji | NOT RUN |
| BB-08 | Hitung ulang periode sama; coba periode overlap | Saran 0,680; snapshot lama diarsipkan; overlap beda ditolak | Belum diuji | NOT RUN |
| BB-09 | Mutasi stok masuk lalu hitung ulang | Riwayat dan stok cocok, snapshot baru memakai stok terbaru | Belum diuji | NOT RUN |
| SEC-01 | Buat akun kedua dan coba ID URL daftar/bahan/produk akun demo | Akses tidak tersedia/404, tanpa mutasi lintas akun | Belum diuji | NOT RUN |
| UI-01 | Periksa 320, 390, 768, 1024, 1440 px | Navigasi berfungsi, tidak ada overflow halaman | Belum diuji | NOT RUN |

Catat evaluasi penggunaan untuk tiap peserta tanpa mengarang: kode peserta anonim, tugas (catat pesanan/baca belanja/perbarui stok), berhasil (ya/tidak), waktu detik, kesalahan, catatan pengamatan, persetujuan, tanggal, serta kondisi perangkat. BAB IV dalam laporan PDF asal masih placeholder; isi setelah memperoleh data nyata.
