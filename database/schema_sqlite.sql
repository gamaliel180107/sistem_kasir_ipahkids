-- ============================================================================
-- Sistem Kasir Penjualan Toko Pakaian (Ipah Kids)
-- Skema Database SQLite (untuk lingkungan lokal cepat & pengujian otomatis)
-- ============================================================================

PRAGMA foreign_keys = ON;

CREATE TABLE IF NOT EXISTS pengguna (
    id_pengguna INTEGER PRIMARY KEY AUTOINCREMENT,
    nama_lengkap TEXT NOT NULL,
    username TEXT NOT NULL UNIQUE,
    password_hash TEXT NOT NULL,
    role TEXT NOT NULL CHECK (role IN ('KASIR', 'PEMILIK')),
    status_aktif INTEGER NOT NULL DEFAULT 1,
    last_login_at TEXT NULL,
    created_at TEXT NOT NULL DEFAULT (datetime('now', 'localtime'))
);

CREATE TABLE IF NOT EXISTS barang (
    aktif INTEGER NOT NULL DEFAULT 1 CHECK (aktif IN (0, 1)),
    kode_barcode TEXT PRIMARY KEY,
    nama_barang TEXT NOT NULL,
    kategori TEXT NOT NULL CHECK (kategori IN ('ANAK', 'DEWASA', 'SEPRAI')),
    ukuran TEXT NOT NULL,
    harga_jual REAL NOT NULL CHECK (harga_jual >= 0),
    harga_modal REAL NULL CHECK (harga_modal >= 0),
    stok INTEGER NOT NULL DEFAULT 0 CHECK (stok >= 0),
    created_at TEXT NOT NULL DEFAULT (datetime('now', 'localtime')),
    updated_at TEXT NOT NULL DEFAULT (datetime('now', 'localtime'))
);

CREATE TABLE IF NOT EXISTS transaksi (
    no_struk TEXT PRIMARY KEY,
    id_pengguna INTEGER NOT NULL,
    waktu_transaksi TEXT NOT NULL,
    total_harga REAL NOT NULL,
    total_awal REAL NULL,
    alasan_ubah_total TEXT NULL,
    metode_pembayaran VARCHAR(8) NOT NULL DEFAULT 'TUNAI' CHECK (metode_pembayaran IN ('TUNAI', 'QRIS', 'DEBIT', 'TRANSFER')),
    nominal_bayar REAL NOT NULL CHECK (nominal_bayar >= total_harga),
    kembalian REAL NOT NULL CHECK (kembalian >= 0),
    jenis_input TEXT NOT NULL DEFAULT 'NORMAL' CHECK (jenis_input IN ('NORMAL', 'DARURAT')),
    no_nota_manual TEXT NULL,
    status_transaksi TEXT NOT NULL DEFAULT 'SELESAI' CHECK (status_transaksi IN ('SELESAI', 'DIBATALKAN')),
    catatan_koreksi TEXT NULL,
    created_at TEXT NOT NULL DEFAULT (datetime('now', 'localtime')),
    FOREIGN KEY (id_pengguna) REFERENCES pengguna(id_pengguna)
        ON UPDATE CASCADE ON DELETE RESTRICT
);

CREATE TABLE IF NOT EXISTS detail_transaksi (
    id_detail INTEGER PRIMARY KEY AUTOINCREMENT,
    no_struk TEXT NOT NULL,
    kode_barcode TEXT NOT NULL,
    jumlah_beli INTEGER NOT NULL CHECK (jumlah_beli > 0),
    harga_satuan REAL NOT NULL,
    modal_satuan REAL NULL,
    subtotal REAL NOT NULL,
    FOREIGN KEY (no_struk) REFERENCES transaksi(no_struk)
        ON UPDATE CASCADE ON DELETE CASCADE,
    FOREIGN KEY (kode_barcode) REFERENCES barang(kode_barcode)
        ON UPDATE CASCADE ON DELETE RESTRICT
);

CREATE INDEX IF NOT EXISTS idx_barang_kategori ON barang(kategori);
CREATE INDEX IF NOT EXISTS idx_barang_nama ON barang(nama_barang);
CREATE INDEX IF NOT EXISTS idx_transaksi_waktu ON transaksi(waktu_transaksi);
CREATE INDEX IF NOT EXISTS idx_transaksi_jenis ON transaksi(jenis_input);
CREATE INDEX IF NOT EXISTS idx_transaksi_status ON transaksi(status_transaksi);
CREATE INDEX IF NOT EXISTS idx_detail_struk ON detail_transaksi(no_struk);
CREATE INDEX IF NOT EXISTS idx_detail_barcode ON detail_transaksi(kode_barcode);

INSERT OR IGNORE INTO pengguna (id_pengguna, nama_lengkap, username, password_hash, role, status_aktif) VALUES
(1, 'Siti Rahmawati', 'kasir1', '$2y$12$yN2ZDDdbQJBZ/GusWFtQ6O8hbB8qKpKMAlwsb2dJMa4KrEVrfWFn2', 'KASIR', 1),
(2, 'Hj. Ipah', 'pemilik1', '$2y$12$91maWLXt5o62I2D/I2dsluJ2lrTWZsXUeZ.RFG2NAo9Qf7MvaQGOC', 'PEMILIK', 1);

INSERT OR IGNORE INTO barang (kode_barcode, nama_barang, kategori, ukuran, harga_jual, stok) VALUES
('ANK-SET-01', 'Setelan Kaos & Celana Anak Dino', 'ANAK', 'M (3-4 Thn)', 65000.00, 25),
('ANK-DRS-01', 'Dress Katun Bunga Anak Perempuan', 'ANAK', 'L (5-6 Thn)', 85000.00, 18),
('ANK-PIY-01', 'Piyama Tidur Anak Motif Astronot', 'ANAK', 'XL (7-8 Thn)', 75000.00, 20),
('KMJ-LIN-01', 'Kemeja Linen Lengan Pendek Pria', 'DEWASA', 'L', 135000.00, 15),
('GMS-RAY-01', 'Gamis Rayon Premium Motif Polos', 'DEWASA', 'All Size', 165000.00, 12),
('KAO-CMB-01', 'Kaos Polos Combed 30s Dewasa', 'DEWASA', 'XL', 55000.00, 40),
('SPR-180-KTJ', 'Seprai Katun Jepang King 180x200', 'SEPRAI', '180x200', 195000.00, 10),
('SPR-160-MCR', 'Seprai Microtex Queen 160x200', 'SEPRAI', '160x200', 125000.00, 14),
('SPR-SGL-KRT', 'Seprai Single Anak Motif Kartun', 'SEPRAI', '120x200', 95000.00, 16);
