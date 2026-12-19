# Mengganti gambar ANWAR

Ganti file di folder ini dengan gambar milik Anda **dengan nama dan ekstensi yang sama**. Setelah menyalin, lakukan hard refresh browser (Ctrl+F5). Semua foto ini adalah file biasa, bukan gambar yang ditanam permanen dalam CSS.

| File | Lokasi tampil | Saran ukuran |
| --- | --- | --- |
| `hero-ingredients.webp` | Banner dashboard | 1600 × 900, subjek di kanan |
| `login-cover.webp` | Panel gambar halaman login | 1000 × 1400 atau lebih besar |
| `product-placeholder.webp` | Foto bawaan kartu produk tanpa foto unggahan | 800 × 800 |

Gunakan format WEBP. Anda bisa mengonversi JPG/PNG ke WEBP terlebih dahulu, lalu beri nama seperti di tabel. Alternatif untuk setiap produk: gunakan tombol unggah foto di halaman **Produk & BOM**. Foto yang diunggah tersimpan di `storage/app/public` dan ditampilkan melalui `php artisan storage:link`; foto tersebut dapat diganti kembali lewat formulir produk.
