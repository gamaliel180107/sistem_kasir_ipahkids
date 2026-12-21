-- ============================================================================
-- Sistem Kasir Penjualan Toko Pakaian (Ipah Kids)
-- Skema Database MySQL (DDL + Seed Data)
-- ============================================================================

CREATE DATABASE IF NOT EXISTS ipah_kids_kasir
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE ipah_kids_kasir;

-- ----------------------------------------------------------------------------
-- 1. Tabel PENGGUNA
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS pengguna (
    id_pengguna INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nama_lengkap VARCHAR(100) NOT NULL,
    username VARCHAR(50) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('KASIR', 'PEMILIK') NOT NULL,
    status_aktif TINYINT(1) NOT NULL DEFAULT 1,
    last_login_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 2. Tabel BARANG
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS barang (
    aktif INTEGER NOT NULL DEFAULT 1 CHECK (aktif IN (0, 1)),
    kode_barcode VARCHAR(50) PRIMARY KEY,
    nama_barang VARCHAR(150) NOT NULL,
    kategori ENUM('ANAK', 'DEWASA', 'SEPRAI') NOT NULL,
    ukuran VARCHAR(30) NOT NULL,
    harga_jual DECIMAL(12, 2) NOT NULL,
    harga_modal DECIMAL(12, 2) NULL CHECK (harga_modal >= 0),
    stok INT NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT chk_barang_harga CHECK (harga_jual >= 0),
    CONSTRAINT chk_barang_stok CHECK (stok >= 0),
    INDEX idx_barang_kategori (kategori),
    INDEX idx_barang_nama (nama_barang)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 3. Tabel TRANSAKSI
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS transaksi (
    no_struk VARCHAR(37) PRIMARY KEY,
    id_pengguna INT UNSIGNED NOT NULL,
    waktu_transaksi DATETIME NOT NULL,
    total_harga DECIMAL(12, 2) NOT NULL,
    total_awal DECIMAL(12, 2) NULL,
    alasan_ubah_total VARCHAR(500) NULL,
    metode_pembayaran VARCHAR(8) NOT NULL DEFAULT 'TUNAI' CHECK (metode_pembayaran IN ('TUNAI', 'QRIS', 'DEBIT', 'TRANSFER')),
    payment_method VARCHAR(8) NULL,
    payment_status VARCHAR(8) NOT NULL DEFAULT 'PAID' CHECK (payment_status IN ('PENDING', 'PAID', 'EXPIRED')),
    paid_at DATETIME NULL,
    nominal_bayar DECIMAL(12, 2) NOT NULL,
    kembalian DECIMAL(12, 2) NOT NULL,
    jenis_input ENUM('NORMAL', 'DARURAT') NOT NULL DEFAULT 'NORMAL',
    no_nota_manual VARCHAR(50) NULL,
    status_transaksi ENUM('SELESAI', 'DIBATALKAN') NOT NULL DEFAULT 'SELESAI',
    catatan_koreksi VARCHAR(255) NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_transaksi_pengguna
        FOREIGN KEY (id_pengguna) REFERENCES pengguna(id_pengguna)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT chk_transaksi_bayar CHECK (nominal_bayar >= total_harga),
    CONSTRAINT chk_transaksi_kembalian CHECK (kembalian >= 0),
    INDEX idx_transaksi_waktu (waktu_transaksi),
    INDEX idx_transaksi_jenis (jenis_input),
    INDEX idx_transaksi_status (status_transaksi)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 4. Tabel DETAIL_TRANSAKSI (Relasi Memuat)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS detail_transaksi (
    id_detail BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    no_struk VARCHAR(37) NOT NULL,
    kode_barcode VARCHAR(50) NOT NULL,
    jumlah_beli INT NOT NULL,
    harga_satuan DECIMAL(12, 2) NOT NULL,
    modal_satuan DECIMAL(12, 2) NULL,
    subtotal DECIMAL(12, 2) NOT NULL,
    CONSTRAINT fk_detail_transaksi
        FOREIGN KEY (no_struk) REFERENCES transaksi(no_struk)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_detail_barang
        FOREIGN KEY (kode_barcode) REFERENCES barang(kode_barcode)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT chk_detail_jumlah CHECK (jumlah_beli > 0),
    INDEX idx_detail_struk (no_struk),
    INDEX idx_detail_barcode (kode_barcode)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- SEED DATA CONTOH
-- Password default:
--   kasir1   -> kasir123
--   pemilik1 -> pemilik123
-- ============================================================================
INSERT INTO pengguna (nama_lengkap, username, password_hash, role, status_aktif) VALUES
('Siti Rahmawati', 'kasir1', '$2y$12$yN2ZDDdbQJBZ/GusWFtQ6O8hbB8qKpKMAlwsb2dJMa4KrEVrfWFn2', 'KASIR', 1),
('Hj. Ipah', 'pemilik1', '$2y$12$91maWLXt5o62I2D/I2dsluJ2lrTWZsXUeZ.RFG2NAo9Qf7MvaQGOC', 'PEMILIK', 1)
ON DUPLICATE KEY UPDATE nama_lengkap = VALUES(nama_lengkap);

INSERT INTO barang (kode_barcode, nama_barang, kategori, ukuran, harga_jual, stok) VALUES
('ANK-SET-01', 'Setelan Kaos & Celana Anak Dino', 'ANAK', 'M (3-4 Thn)', 65000.00, 25),
('ANK-DRS-01', 'Dress Katun Bunga Anak Perempuan', 'ANAK', 'L (5-6 Thn)', 85000.00, 18),
('ANK-PIY-01', 'Piyama Tidur Anak Motif Astronot', 'ANAK', 'XL (7-8 Thn)', 75000.00, 20),
('KMJ-LIN-01', 'Kemeja Linen Lengan Pendek Pria', 'DEWASA', 'L', 135000.00, 15),
('GMS-RAY-01', 'Gamis Rayon Premium Motif Polos', 'DEWASA', 'All Size', 165000.00, 12),
('KAO-CMB-01', 'Kaos Polos Combed 30s Dewasa', 'DEWASA', 'XL', 55000.00, 40),
('SPR-180-KTJ', 'Seprai Katun Jepang King 180x200', 'SEPRAI', '180x200', 195000.00, 10),
('SPR-160-MCR', 'Seprai Microtex Queen 160x200', 'SEPRAI', '160x200', 125000.00, 14),
('SPR-SGL-KRT', 'Seprai Single Anak Motif Kartun', 'SEPRAI', '120x200', 95000.00, 16)
ON DUPLICATE KEY UPDATE nama_barang = VALUES(nama_barang);
