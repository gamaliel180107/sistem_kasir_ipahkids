-- MySQL 8.0.16+. Run once for an existing database.
SET @previous_check = (
  SELECT tc.CONSTRAINT_NAME
  FROM information_schema.TABLE_CONSTRAINTS AS tc
  JOIN information_schema.CHECK_CONSTRAINTS AS cc
    ON cc.CONSTRAINT_SCHEMA = tc.CONSTRAINT_SCHEMA AND cc.CONSTRAINT_NAME = tc.CONSTRAINT_NAME
  WHERE tc.TABLE_SCHEMA = DATABASE() AND tc.TABLE_NAME = 'transaksi'
    AND tc.CONSTRAINT_TYPE = 'CHECK' AND cc.CHECK_CLAUSE LIKE '%metode_pembayaran%'
  LIMIT 1
);
SET @migration = CONCAT('ALTER TABLE transaksi ',
  IF(@previous_check IS NULL, '', CONCAT('DROP CHECK `', REPLACE(@previous_check, '`', '``'), '`, ')),
  'MODIFY metode_pembayaran VARCHAR(8) NOT NULL DEFAULT ''TUNAI'', ',
  'ADD CONSTRAINT chk_transaksi_metode CHECK (metode_pembayaran IN (''TUNAI'', ''QRIS'', ''DEBIT'', ''TRANSFER''))');
PREPARE migrate_transfer FROM @migration;
EXECUTE migrate_transfer;
DEALLOCATE PREPARE migrate_transfer;
