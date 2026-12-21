ALTER TABLE transaksi
    ADD COLUMN metode_pembayaran VARCHAR(5) NOT NULL DEFAULT 'TUNAI'
    CHECK (metode_pembayaran IN ('TUNAI', 'QRIS', 'DEBIT'));
