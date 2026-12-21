ALTER TABLE barang ADD COLUMN harga_modal DECIMAL(12, 2) NULL CHECK (harga_modal >= 0);
