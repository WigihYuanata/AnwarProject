-- ================================================================
-- DATABASE SISTEM PENGELOLAAN PESANAN DAN KEBUTUHAN BAHAN BAKU UMKM
-- Rancangan: 10 tabel fisik + 3 VIEW
-- Target: MySQL 8.0.16+ / MariaDB 10.4+
--
-- Prinsip desain:
-- 1. Satu akun pengguna mewakili satu UMKM.
-- 2. Seluruh produk disimpan dalam satu tabel `produk`.
-- 3. Sumber pesanan dibedakan melalui `pesanan.sumber_pesanan`.
-- 4. Tidak menggunakan tabel riwayat impor, pemetaan produk,
--    maupun pengingat stok tersendiri.
-- 5. Data antar-UMKM dijaga menggunakan foreign key komposit
--    yang menyertakan `id_pengguna`.
-- 6. Perhitungan bisnis dijalankan oleh Laravel. VIEW hanya
--    menyajikan data yang berasal dari tabel fisik.
--
-- CATATAN PENTING:
-- `produk.kode_produk_tuka_tuku` mengasumsikan satu produk internal
-- memiliki maksimal satu kode/listing produk Tuka Tuku.
-- Jika satu produk internal kelak memiliki banyak listing marketplace,
-- diperlukan tabel tambahan untuk menyimpan beberapa kode eksternal.
--
-- Untuk detail pesanan Tuka Tuku yang kodenya belum dikenal:
-- pengguna perlu menambahkan/melengkapi produk pada tabel `produk`
-- (termasuk kode Tuka Tuku) sebelum detail pesanan disimpan dan
-- dihitung menggunakan komposisi bahan.
-- ================================================================

CREATE DATABASE IF NOT EXISTS database_umkm
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE database_umkm;

-- ================================================================
-- 1. PENGGUNA
-- Identitas akun login sekaligus identitas UMKM.
-- Satu akun = satu UMKM.
-- ================================================================

CREATE TABLE IF NOT EXISTS pengguna (
    id_pengguna BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nama_pemilik VARCHAR(100) NOT NULL,
    nama_usaha VARCHAR(150) NOT NULL,
    email VARCHAR(191) NOT NULL,
    password VARCHAR(255) NOT NULL,
    alamat_usaha TEXT NULL,
    jenis_usaha VARCHAR(80) NULL,
    status_aktif TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    CONSTRAINT uq_pengguna_email UNIQUE (email),
    CONSTRAINT chk_pengguna_status
        CHECK (status_aktif IN (0, 1))
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;


-- ================================================================
-- 2. PRODUK
-- Master seluruh produk UMKM, untuk pesanan WhatsApp maupun
-- Tuka Tuku. Kode Tuka Tuku bersifat opsional.
-- ================================================================

CREATE TABLE IF NOT EXISTS produk (
    id_produk BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_pengguna BIGINT UNSIGNED NOT NULL,
    nama_produk VARCHAR(150) NOT NULL,
    satuan_jual VARCHAR(30) NOT NULL,
    kode_produk_tuka_tuku VARCHAR(100) NULL,
    status_aktif TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    -- Dibutuhkan sebagai target foreign key komposit.
    CONSTRAINT uq_produk_pengguna_id
        UNIQUE (id_pengguna, id_produk),

    -- Mencegah kode listing Tuka Tuku yang sama tercatat dua kali
    -- pada satu akun. Banyak nilai NULL tetap diperbolehkan.
    CONSTRAINT uq_produk_kode_tuka_tuku
        UNIQUE (id_pengguna, kode_produk_tuka_tuku),

    CONSTRAINT fk_produk_pengguna
        FOREIGN KEY (id_pengguna)
        REFERENCES pengguna(id_pengguna)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,

    CONSTRAINT chk_produk_status
        CHECK (status_aktif IN (0, 1)),

    INDEX idx_produk_nama (id_pengguna, nama_produk)
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;


-- ================================================================
-- 3. BAHAN BAKU
-- Menyimpan saldo stok terkini dan parameter pengingat.
-- ROP = rata_pemakaian_harian * waktu_tunggu_hari.
-- Persentase cadangan operasional disimpan terpisah dari ROP.
-- ================================================================

CREATE TABLE IF NOT EXISTS bahan_baku (
    id_bahan BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_pengguna BIGINT UNSIGNED NOT NULL,
    nama_bahan VARCHAR(120) NOT NULL,
    satuan_dasar VARCHAR(30) NOT NULL,
    stok_saat_ini DECIMAL(14,3) NOT NULL DEFAULT 0,
    batas_stok_minimum DECIMAL(14,3) NOT NULL DEFAULT 0,
    rata_pemakaian_harian DECIMAL(14,3) NULL,
    waktu_tunggu_hari DECIMAL(10,2) NULL,
    persentase_cadangan DECIMAL(5,2) NOT NULL DEFAULT 0.00,
    status_aktif TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    CONSTRAINT uq_bahan_pengguna_id
        UNIQUE (id_pengguna, id_bahan),

    CONSTRAINT uq_bahan_nama_per_pengguna
        UNIQUE (id_pengguna, nama_bahan),

    CONSTRAINT fk_bahan_pengguna
        FOREIGN KEY (id_pengguna)
        REFERENCES pengguna(id_pengguna)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,

    CONSTRAINT chk_bahan_stok
        CHECK (stok_saat_ini >= 0),

    CONSTRAINT chk_bahan_minimum
        CHECK (batas_stok_minimum >= 0),

    CONSTRAINT chk_bahan_pemakaian
        CHECK (
            rata_pemakaian_harian IS NULL
            OR rata_pemakaian_harian >= 0
        ),

    CONSTRAINT chk_bahan_lead_time
        CHECK (
            waktu_tunggu_hari IS NULL
            OR waktu_tunggu_hari >= 0
        ),

    CONSTRAINT chk_bahan_cadangan
        CHECK (persentase_cadangan >= 0 AND persentase_cadangan <= 100),

    CONSTRAINT chk_bahan_status
        CHECK (status_aktif IN (0, 1)),

    INDEX idx_bahan_status (id_pengguna, status_aktif)
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;


-- ================================================================
-- 4. KOMPOSISI_BAHAN
-- Tabel penghubung M:N antara produk dan bahan baku.
-- Setiap baris menunjukkan kebutuhan satu bahan untuk satu unit produk.
-- Satuan jumlah_bahan_per_produk harus sama dengan satuan_dasar bahan.
-- ================================================================

CREATE TABLE IF NOT EXISTS komposisi_bahan (
    id_pengguna BIGINT UNSIGNED NOT NULL,
    id_produk BIGINT UNSIGNED NOT NULL,
    id_bahan BIGINT UNSIGNED NOT NULL,
    jumlah_bahan_per_produk DECIMAL(14,3) NOT NULL,
    created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    PRIMARY KEY (id_produk, id_bahan),

    CONSTRAINT fk_komposisi_produk
        FOREIGN KEY (id_pengguna, id_produk)
        REFERENCES produk(id_pengguna, id_produk)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,

    CONSTRAINT fk_komposisi_bahan
        FOREIGN KEY (id_pengguna, id_bahan)
        REFERENCES bahan_baku(id_pengguna, id_bahan)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,

    CONSTRAINT chk_komposisi_jumlah
        CHECK (jumlah_bahan_per_produk > 0),

    INDEX idx_komposisi_pengguna_produk (id_pengguna, id_produk),
    INDEX idx_komposisi_pengguna_bahan (id_pengguna, id_bahan)
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;


-- ================================================================
-- 5. PESANAN
-- Menyimpan header pesanan dari WhatsApp maupun Tuka Tuku.
-- Kode pesanan sumber wajib diisi untuk pesanan Tuka Tuku agar
-- impor berulang tidak membuat pesanan eksternal yang duplikat.
-- Untuk WhatsApp, kode sumber boleh NULL.
-- ================================================================

CREATE TABLE IF NOT EXISTS pesanan (
    id_pesanan BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_pengguna BIGINT UNSIGNED NOT NULL,
    sumber_pesanan ENUM('WHATSAPP', 'TUKA_TUKU') NOT NULL,
    kode_pesanan_sumber VARCHAR(100) NULL,
    nama_pelanggan VARCHAR(120) NULL,
    tanggal_pemesanan DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    tanggal_pengambilan DATE NOT NULL,
    status_pesanan ENUM(
        'MENUNGGU',
        'DIPROSES',
        'SELESAI',
        'DIBATALKAN'
    ) NOT NULL DEFAULT 'MENUNGGU',
    status_pesanan_sumber VARCHAR(60) NULL,
    catatan TEXT NULL,
    created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    CONSTRAINT uq_pesanan_pengguna_id
        UNIQUE (id_pengguna, id_pesanan),

    CONSTRAINT uq_pesanan_sumber_eksternal
        UNIQUE (id_pengguna, sumber_pesanan, kode_pesanan_sumber),

    CONSTRAINT fk_pesanan_pengguna
        FOREIGN KEY (id_pengguna)
        REFERENCES pengguna(id_pengguna)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,

    CONSTRAINT chk_pesanan_kode_tuka_tuku
        CHECK (
            sumber_pesanan <> 'TUKA_TUKU'
            OR kode_pesanan_sumber IS NOT NULL
        ),

    INDEX idx_pesanan_periode_status
        (id_pengguna, tanggal_pengambilan, status_pesanan),

    INDEX idx_pesanan_sumber_tanggal
        (id_pengguna, sumber_pesanan, tanggal_pemesanan)
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;


-- ================================================================
-- 6. DETAIL_PESANAN
-- Satu pesanan memiliki satu atau lebih rincian produk.
-- Kedua sumber pesanan menggunakan id_produk yang sama.
-- nama_produk_saat_pesan adalah snapshot nama produk agar riwayat
-- pesanan tetap terbaca jika nama master produk berubah.
-- ================================================================

CREATE TABLE IF NOT EXISTS detail_pesanan (
    id_detail_pesanan BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_pengguna BIGINT UNSIGNED NOT NULL,
    id_pesanan BIGINT UNSIGNED NOT NULL,
    id_produk BIGINT UNSIGNED NOT NULL,
    nama_produk_saat_pesan VARCHAR(150) NOT NULL,
    jumlah DECIMAL(12,3) NOT NULL,
    catatan_item VARCHAR(255) NULL,
    created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    CONSTRAINT fk_detail_pesanan_header
        FOREIGN KEY (id_pengguna, id_pesanan)
        REFERENCES pesanan(id_pengguna, id_pesanan)
        ON UPDATE CASCADE
        ON DELETE CASCADE,

    CONSTRAINT fk_detail_pesanan_produk
        FOREIGN KEY (id_pengguna, id_produk)
        REFERENCES produk(id_pengguna, id_produk)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,

    CONSTRAINT chk_detail_pesanan_jumlah
        CHECK (jumlah > 0),

    INDEX idx_detail_pesanan_produk (id_pengguna, id_produk),
    INDEX idx_detail_pesanan_header (id_pengguna, id_pesanan)
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;


-- ================================================================
-- 7. RIWAYAT_STOK
-- Menyimpan seluruh perubahan stok.
-- jumlah_perubahan menggunakan tanda:
--   MASUK        : positif
--   KELUAR       : negatif
--   PENYESUAIAN  : positif atau negatif
-- Pembaruan tabel bahan_baku dan INSERT riwayat_stok harus dilakukan
-- oleh Laravel dalam satu DB transaction.
-- ================================================================

CREATE TABLE IF NOT EXISTS riwayat_stok (
    id_riwayat_stok BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_pengguna BIGINT UNSIGNED NOT NULL,
    id_bahan BIGINT UNSIGNED NOT NULL,
    jenis_perubahan ENUM('MASUK', 'KELUAR', 'PENYESUAIAN') NOT NULL,
    jumlah_perubahan DECIMAL(14,3) NOT NULL,
    stok_sebelum DECIMAL(14,3) NOT NULL,
    stok_sesudah DECIMAL(14,3) NOT NULL,
    keterangan VARCHAR(255) NULL,
    waktu_perubahan TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_riwayat_stok_bahan
        FOREIGN KEY (id_pengguna, id_bahan)
        REFERENCES bahan_baku(id_pengguna, id_bahan)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,

    CONSTRAINT chk_riwayat_stok_jumlah
        CHECK (jumlah_perubahan <> 0),

    CONSTRAINT chk_riwayat_stok_sebelum
        CHECK (stok_sebelum >= 0),

    CONSTRAINT chk_riwayat_stok_sesudah
        CHECK (stok_sesudah >= 0),

    CONSTRAINT chk_riwayat_stok_jenis
        CHECK (
            (jenis_perubahan = 'MASUK' AND jumlah_perubahan > 0)
            OR
            (jenis_perubahan = 'KELUAR' AND jumlah_perubahan < 0)
            OR
            (jenis_perubahan = 'PENYESUAIAN' AND jumlah_perubahan <> 0)
        ),

    CONSTRAINT chk_riwayat_stok_konsisten
        CHECK (stok_sesudah = stok_sebelum + jumlah_perubahan),

    INDEX idx_riwayat_stok_bahan_waktu
        (id_pengguna, id_bahan, waktu_perubahan)
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;


-- ================================================================
-- 8. DAFTAR_BELANJA
-- Menyimpan satu hasil perencanaan untuk satu periode pesanan.
-- Status AKTIF digunakan oleh VIEW v_pengingat_stok.
-- Beberapa snapshot untuk periode yang sama diperbolehkan.
-- ================================================================

CREATE TABLE IF NOT EXISTS daftar_belanja (
    id_daftar_belanja BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_pengguna BIGINT UNSIGNED NOT NULL,
    tanggal_mulai DATE NOT NULL,
    tanggal_selesai DATE NOT NULL,
    status_daftar ENUM(
        'DRAF',
        'AKTIF',
        'SELESAI',
        'DIBATALKAN'
    ) NOT NULL DEFAULT 'DRAF',
    catatan TEXT NULL,
    created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    CONSTRAINT uq_daftar_belanja_pengguna_id
        UNIQUE (id_pengguna, id_daftar_belanja),

    CONSTRAINT fk_daftar_belanja_pengguna
        FOREIGN KEY (id_pengguna)
        REFERENCES pengguna(id_pengguna)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,

    CONSTRAINT chk_daftar_belanja_periode
        CHECK (tanggal_selesai >= tanggal_mulai),

    INDEX idx_daftar_belanja_status_periode
        (id_pengguna, status_daftar, tanggal_mulai, tanggal_selesai)
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;


-- ================================================================
-- 9. PESANAN_DAFTAR_BELANJA
-- Tabel penghubung M:N antara pesanan dan daftar_belanja.
-- Satu pesanan dapat masuk ke beberapa snapshot perhitungan,
-- dan satu daftar belanja dapat menggunakan banyak pesanan.
-- ================================================================

CREATE TABLE IF NOT EXISTS pesanan_daftar_belanja (
    id_pengguna BIGINT UNSIGNED NOT NULL,
    id_daftar_belanja BIGINT UNSIGNED NOT NULL,
    id_pesanan BIGINT UNSIGNED NOT NULL,
    created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (id_daftar_belanja, id_pesanan),

    CONSTRAINT fk_pdb_daftar_belanja
        FOREIGN KEY (id_pengguna, id_daftar_belanja)
        REFERENCES daftar_belanja(id_pengguna, id_daftar_belanja)
        ON UPDATE CASCADE
        ON DELETE CASCADE,

    CONSTRAINT fk_pdb_pesanan
        FOREIGN KEY (id_pengguna, id_pesanan)
        REFERENCES pesanan(id_pengguna, id_pesanan)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,

    INDEX idx_pdb_pengguna_daftar (id_pengguna, id_daftar_belanja),
    INDEX idx_pdb_pengguna_pesanan (id_pengguna, id_pesanan)
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;


-- ================================================================
-- 10. DETAIL_DAFTAR_BELANJA
-- Menyimpan snapshot hasil perhitungan untuk setiap bahan baku.
-- Satu bahan hanya muncul satu kali dalam satu daftar belanja.
--
-- kebutuhan_kotor          = SUM(jumlah pesanan * komposisi bahan)
-- jumlah_cadangan          = kebutuhan_kotor * persentase_cadangan / 100
-- total_kebutuhan_rencana  = kebutuhan_kotor + jumlah_cadangan
-- kebutuhan_bersih         = GREATEST(total_kebutuhan_rencana - stok_tersedia, 0)
-- stok_proyeksi            = stok_tersedia - total_kebutuhan_rencana
-- nilai_rop                = rata_pemakaian_harian * waktu_tunggu_hari
-- ambang_digunakan         = nilai_rop jika parameter tersedia,
--                            selain itu batas stok minimum
-- jumlah_disarankan        = GREATEST(ambang_digunakan - stok_proyeksi, 0)
--
-- Nilai disimpan sebagai snapshot agar hasil periode lama tidak berubah
-- ketika stok, parameter, atau komposisi bahan diperbarui.
-- ================================================================

CREATE TABLE IF NOT EXISTS detail_daftar_belanja (
    id_detail_daftar_belanja BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_pengguna BIGINT UNSIGNED NOT NULL,
    id_daftar_belanja BIGINT UNSIGNED NOT NULL,
    id_bahan BIGINT UNSIGNED NOT NULL,

    kebutuhan_kotor DECIMAL(14,3) NOT NULL DEFAULT 0,
    persentase_cadangan DECIMAL(5,2) NOT NULL DEFAULT 0.00,
    jumlah_cadangan DECIMAL(14,3) NOT NULL DEFAULT 0,
    total_kebutuhan_rencana DECIMAL(14,3) NOT NULL DEFAULT 0,

    stok_tersedia DECIMAL(14,3) NOT NULL DEFAULT 0,
    kebutuhan_bersih DECIMAL(14,3) NOT NULL DEFAULT 0,
    stok_proyeksi DECIMAL(14,3) NOT NULL DEFAULT 0,

    nilai_rop DECIMAL(14,3) NULL,
    ambang_digunakan DECIMAL(14,3) NOT NULL DEFAULT 0,
    dasar_ambang ENUM('ROP', 'MINIMUM') NOT NULL,
    jumlah_disarankan DECIMAL(14,3) NOT NULL DEFAULT 0,

    created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT uq_detail_daftar_bahan
        UNIQUE (id_daftar_belanja, id_bahan),

    CONSTRAINT fk_detail_daftar_header
        FOREIGN KEY (id_pengguna, id_daftar_belanja)
        REFERENCES daftar_belanja(id_pengguna, id_daftar_belanja)
        ON UPDATE CASCADE
        ON DELETE CASCADE,

    CONSTRAINT fk_detail_daftar_bahan
        FOREIGN KEY (id_pengguna, id_bahan)
        REFERENCES bahan_baku(id_pengguna, id_bahan)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,

    CONSTRAINT chk_detail_kebutuhan_kotor
        CHECK (kebutuhan_kotor >= 0),

    CONSTRAINT chk_detail_persentase_cadangan
        CHECK (persentase_cadangan >= 0 AND persentase_cadangan <= 100),

    CONSTRAINT chk_detail_jumlah_cadangan
        CHECK (jumlah_cadangan >= 0),

    CONSTRAINT chk_detail_total_rencana
        CHECK (total_kebutuhan_rencana >= 0),

    CONSTRAINT chk_detail_stok_tersedia
        CHECK (stok_tersedia >= 0),

    CONSTRAINT chk_detail_kebutuhan_bersih
        CHECK (kebutuhan_bersih >= 0),

    CONSTRAINT chk_detail_nilai_rop
        CHECK (nilai_rop IS NULL OR nilai_rop >= 0),

    CONSTRAINT chk_detail_ambang
        CHECK (ambang_digunakan >= 0),

    CONSTRAINT chk_detail_jumlah_disarankan
        CHECK (jumlah_disarankan >= 0),

    INDEX idx_detail_daftar_pengguna_daftar (id_pengguna, id_daftar_belanja),
    INDEX idx_detail_daftar_pengguna_bahan (id_pengguna, id_bahan)
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;


-- ================================================================
-- VIEW 1. V_STATUS_STOK
-- Menampilkan stok aktual dan ambang pengingat masing-masing bahan.
-- ROP hanya dihitung jika kedua parameternya tersedia.
-- ================================================================

CREATE OR REPLACE VIEW v_status_stok AS
SELECT
    b.id_pengguna,
    b.id_bahan,
    b.nama_bahan,
    b.satuan_dasar,
    b.stok_saat_ini,
    b.batas_stok_minimum,
    b.rata_pemakaian_harian,
    b.waktu_tunggu_hari,

    CASE
        WHEN b.rata_pemakaian_harian IS NOT NULL
             AND b.waktu_tunggu_hari IS NOT NULL
        THEN b.rata_pemakaian_harian * b.waktu_tunggu_hari
        ELSE NULL
    END AS nilai_rop,

    CASE
        WHEN b.rata_pemakaian_harian IS NOT NULL
             AND b.waktu_tunggu_hari IS NOT NULL
        THEN b.rata_pemakaian_harian * b.waktu_tunggu_hari
        ELSE b.batas_stok_minimum
    END AS ambang_pengingat,

    CASE
        WHEN b.stok_saat_ini <=
            CASE
                WHEN b.rata_pemakaian_harian IS NOT NULL
                     AND b.waktu_tunggu_hari IS NOT NULL
                THEN b.rata_pemakaian_harian * b.waktu_tunggu_hari
                ELSE b.batas_stok_minimum
            END
        THEN 'PERLU_DIBELI'
        ELSE 'AMAN'
    END AS status_stok

FROM bahan_baku AS b
WHERE b.status_aktif = 1;


-- ================================================================
-- VIEW 2. V_PENGINGAT_STOK
-- Menampilkan bahan yang perlu dibeli berdasarkan daftar belanja
-- yang berstatus AKTIF. Pengingat memakai stok proyeksi setelah
-- kebutuhan pesanan diperhitungkan, bukan hanya stok aktual.
--
-- Laravel perlu mengubah status daftar menjadi AKTIF ketika
-- daftar belanja siap digunakan dan menjadi SELESAI ketika ditutup.
-- ================================================================

CREATE OR REPLACE VIEW v_pengingat_stok AS
SELECT
    d.id_pengguna,
    d.id_daftar_belanja,
    db.tanggal_mulai,
    db.tanggal_selesai,
    d.id_bahan,
    b.nama_bahan,
    b.satuan_dasar,
    d.kebutuhan_bersih,
    d.stok_tersedia,
    d.stok_proyeksi,
    d.nilai_rop,
    d.ambang_digunakan,
    d.dasar_ambang,
    d.jumlah_disarankan,

    CASE
        WHEN d.kebutuhan_bersih > 0 THEN 'ADA_KEKURANGAN'
        WHEN d.stok_proyeksi <= d.ambang_digunakan THEN 'DI_BAWAH_AMBANG'
        ELSE 'AMAN'
    END AS alasan_pengingat

FROM detail_daftar_belanja AS d
INNER JOIN daftar_belanja AS db
    ON db.id_pengguna = d.id_pengguna
   AND db.id_daftar_belanja = d.id_daftar_belanja
INNER JOIN bahan_baku AS b
    ON b.id_pengguna = d.id_pengguna
   AND b.id_bahan = d.id_bahan
WHERE db.status_daftar = 'AKTIF'
  AND (
      d.kebutuhan_bersih > 0
      OR d.stok_proyeksi <= d.ambang_digunakan
  );


-- ================================================================
-- VIEW 3. V_REKAP_PESANAN
-- Menggabungkan pesanan WhatsApp dan Tuka Tuku.
-- Satu baris hasil VIEW mewakili satu detail produk dalam pesanan.
-- ================================================================

CREATE OR REPLACE VIEW v_rekap_pesanan AS
SELECT
    p.id_pengguna,
    p.id_pesanan,
    p.kode_pesanan_sumber,
    p.sumber_pesanan,
    p.nama_pelanggan,
    p.tanggal_pemesanan,
    p.tanggal_pengambilan,
    p.status_pesanan,

    dp.id_detail_pesanan,
    dp.id_produk,
    COALESCE(dp.nama_produk_saat_pesan, pr.nama_produk) AS nama_produk,
    dp.jumlah,
    pr.satuan_jual,
    pr.kode_produk_tuka_tuku

FROM pesanan AS p
INNER JOIN detail_pesanan AS dp
    ON dp.id_pengguna = p.id_pengguna
   AND dp.id_pesanan = p.id_pesanan
INNER JOIN produk AS pr
    ON pr.id_pengguna = dp.id_pengguna
   AND pr.id_produk = dp.id_produk;


-- ================================================================
-- SELESAI
--
-- Contoh pemakaian VIEW:
-- SELECT * FROM v_status_stok WHERE id_pengguna = 1;
-- SELECT * FROM v_pengingat_stok WHERE id_pengguna = 1;
-- SELECT * FROM v_rekap_pesanan WHERE id_pengguna = 1;
--
-- Catatan implementasi Laravel:
-- 1. Batasi semua query berdasarkan id_pengguna dari sesi login.
-- 2. Jangan menerima id_pengguna dari input form tanpa validasi otorisasi.
-- 3. Saat mengubah stok, gunakan DB::transaction() dan SELECT ... FOR UPDATE.
-- 4. Simpan perubahan bahan_baku dan riwayat_stok dalam transaksi yang sama.
-- 5. Saat membuat daftar belanja, hitung BOM di Laravel lalu simpan
--    header, pesanan penghubung, dan detail snapshot dalam satu transaksi.
-- 6. Saat impor Tuka Tuku, gunakan kode_pesanan_sumber untuk mencegah
--    impor header pesanan eksternal yang sama lebih dari satu kali.
-- ================================================================
