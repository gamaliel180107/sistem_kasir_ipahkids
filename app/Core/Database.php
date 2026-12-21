<?php
declare(strict_types=1);

namespace App\Core;

use PDO;
use PDOException;
use RuntimeException;

class Database
{
    private static ?PDO $pdo = null;
    private static string $driver = 'sqlite';

    public static function getConnection(): PDO
    {
        if (self::$pdo !== null) {
            return self::$pdo;
        }

        $config = require dirname(__DIR__, 2) . '/config/database.php';
        self::$driver = $config['connection'] ?? 'sqlite';

        try {
            if (self::$driver === 'mysql') {
                $mysql = $config['mysql'];
                $dsn = sprintf(
                    'mysql:host=%s;port=%s;dbname=%s;charset=%s',
                    $mysql['host'],
                    $mysql['port'],
                    $mysql['database'],
                    $mysql['charset']
                );
                self::$pdo = new PDO($dsn, $mysql['username'], $mysql['password'], [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false,
                ]);
            } else {
                $dbPath = $config['sqlite']['database'];
                $dir = dirname($dbPath);
                if (!is_dir($dir)) {
                    mkdir($dir, 0775, true);
                }

                $isNew = !file_exists($dbPath) || filesize($dbPath) === 0;
                self::$pdo = new PDO('sqlite:' . $dbPath, null, null, [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                ]);
                self::$pdo->exec('PRAGMA foreign_keys = ON;');
                self::$pdo->exec('PRAGMA busy_timeout = 5000;');

                if ($isNew || !self::tableExists(self::$pdo, 'pengguna')) {
                    $schemaPath = dirname(__DIR__, 2) . '/database/schema_sqlite.sql';
                    $sql = file_get_contents($schemaPath);
                    if ($sql === false) {
                        throw new RuntimeException('Gagal membaca schema_sqlite.sql');
                    }
                    self::$pdo->exec($sql);
                }
                self::ensureColumn(self::$pdo, 'transaksi', 'metode_pembayaran',
                    "VARCHAR(8) NOT NULL DEFAULT 'TUNAI' CHECK (metode_pembayaran IN ('TUNAI', 'QRIS', 'DEBIT', 'TRANSFER'))");
                self::ensureTransferPayment(self::$pdo);
                self::ensureColumn(self::$pdo, 'detail_transaksi', 'modal_satuan', 'REAL NULL');
                self::ensureColumn(self::$pdo, 'transaksi', 'total_awal', 'REAL NULL');
                self::ensureColumn(self::$pdo, 'transaksi', 'alasan_ubah_total', 'TEXT NULL');
                self::ensureColumn(self::$pdo, 'barang', 'harga_modal', 'REAL NULL CHECK (harga_modal >= 0)');
                self::ensureColumn(self::$pdo, 'barang', 'aktif',
                    'INTEGER NOT NULL DEFAULT 1 CHECK (aktif IN (0, 1))');
                self::ensurePaymentColumns(self::$pdo);
            }
        } catch (PDOException $e) {
            throw new RuntimeException('Koneksi database gagal: ' . $e->getMessage(), 0, $e);
        }

        return self::$pdo;
    }

    public static function driver(): string
    {
        if (self::$pdo === null) {
            self::getConnection();
        }
        return self::$driver;
    }

    public static function resetConnection(): void
    {
        self::$pdo = null;
    }

    private static function ensureColumn(PDO $pdo, string $table, string $column, string $definition): void
    {
        $hasColumn = static fn (): bool => in_array($column, array_column(
            $pdo->query("PRAGMA table_info({$table})")->fetchAll(),
            'name'
        ), true);
        if ($hasColumn()) {
            return;
        }

        $pdo->exec('BEGIN IMMEDIATE');
        try {
            if (!$hasColumn()) {
                $pdo->exec("ALTER TABLE {$table} ADD COLUMN {$column} {$definition}");
            }
            $pdo->exec('COMMIT');
        } catch (\Throwable $e) {
            $pdo->exec('ROLLBACK');
            throw $e;
        }
    }

    private static function ensureTransferPayment(PDO $pdo): void
    {
        $definition = static fn (): string => (string) $pdo->query(
            "SELECT sql FROM sqlite_master WHERE type = 'table' AND name = 'transaksi'"
        )->fetchColumn();

        if (str_contains($definition(), "'TRANSFER'")) {
            return;
        }

        $pdo->exec('PRAGMA foreign_keys = OFF');
        $pdo->exec('BEGIN IMMEDIATE');
        try {
            $sql = $definition();
            if (!str_contains($sql, "'TRANSFER'")) {
                $indexes = $pdo->query("SELECT sql FROM sqlite_master WHERE type = 'index'
                    AND tbl_name = 'transaksi' AND sql IS NOT NULL")->fetchAll(PDO::FETCH_COLUMN);
                $replacement = str_replace(
                    ["CREATE TABLE transaksi", "metode_pembayaran VARCHAR(5)", "('TUNAI', 'QRIS', 'DEBIT')"],
                    ["CREATE TABLE transaksi_transfer", "metode_pembayaran VARCHAR(8)", "('TUNAI', 'QRIS', 'DEBIT', 'TRANSFER')"],
                    $sql
                );
                if (!str_contains($replacement, 'CREATE TABLE transaksi_transfer') || !str_contains($replacement, "'TRANSFER'")) {
                    throw new RuntimeException('Skema transaksi tidak dikenali.');
                }
                $pdo->exec($replacement);
                $pdo->exec('INSERT INTO transaksi_transfer SELECT * FROM transaksi');
                $pdo->exec('DROP TABLE transaksi');
                $pdo->exec('ALTER TABLE transaksi_transfer RENAME TO transaksi');
                foreach ($indexes as $index) {
                    $pdo->exec($index);
                }
                if ($pdo->query('PRAGMA foreign_key_check(detail_transaksi)')->fetch()) {
                    throw new RuntimeException('Migrasi pembayaran tidak lolos pemeriksaan detail transaksi.');
                }
            }
            $pdo->exec('COMMIT');
        } catch (\Throwable $e) {
            $pdo->exec('ROLLBACK');
            throw $e;
        } finally {
            $pdo->exec('PRAGMA foreign_keys = ON');
        }
    }

    public static function ensurePaymentColumns(PDO $pdo): void
    {
        $columns = [
            'payment_method' => 'VARCHAR(8) NULL',
            'payment_status' => "VARCHAR(8) NOT NULL DEFAULT 'PAID'",
            'paid_at' => 'DATETIME NULL',
        ];
        if ($pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql') {
            $existing = $pdo->query('SHOW COLUMNS FROM transaksi')->fetchAll(PDO::FETCH_COLUMN);
            foreach (array_diff_key($columns, array_flip($existing)) as $name => $definition) {
                $pdo->exec("ALTER TABLE transaksi ADD COLUMN $name $definition");
            }
        } else {
            foreach ($columns as $name => $definition) {
                self::ensureColumn($pdo, 'transaksi', $name, $definition);
            }
        }
        if (!$pdo->query('SELECT 1 FROM transaksi WHERE payment_method IS NULL LIMIT 1')->fetchColumn()) {
            return;
        }
        $pdo->exec("UPDATE transaksi SET payment_method = CASE WHEN metode_pembayaran = 'TUNAI'
            THEN 'CASH' ELSE metode_pembayaran END, paid_at = waktu_transaksi WHERE payment_method IS NULL");
    }

    private static function tableExists(PDO $pdo, string $table): bool
    {
        $stmt = $pdo->prepare("SELECT name FROM sqlite_master WHERE type = 'table' AND name = ?");
        $stmt->execute([$table]);
        return (bool) $stmt->fetchColumn();
    }
}
