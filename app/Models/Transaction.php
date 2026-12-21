<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use PDO;

class Transaction
{
    public static function findWithDetails(string $noStruk): ?array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'SELECT t.*, p.nama_lengkap AS nama_kasir, p.username AS username_kasir
             FROM transaksi t
             JOIN pengguna p ON p.id_pengguna = t.id_pengguna
             WHERE t.no_struk = ? AND t.payment_status = \'PAID\' LIMIT 1'
        );
        $stmt->execute([$noStruk]);
        $trx = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$trx) {
            return null;
        }

        $detailStmt = $pdo->prepare(
            'SELECT d.*, b.nama_barang, b.kategori, b.ukuran
             FROM detail_transaksi d
             JOIN barang b ON b.kode_barcode = d.kode_barcode
             WHERE d.no_struk = ?
             ORDER BY d.id_detail ASC'
        );
        $detailStmt->execute([$noStruk]);
        $trx['items'] = $detailStmt->fetchAll(PDO::FETCH_ASSOC);

        return $trx;
    }

    public static function filterByDateRange(string $startDate, string $endDate, ?string $jenisInput = null, bool $includeCancelled = true): array
    {
        $pdo = Database::getConnection();
        $sql = 'SELECT t.*, p.nama_lengkap AS nama_kasir
                FROM transaksi t
                JOIN pengguna p ON p.id_pengguna = t.id_pengguna
                WHERE t.waktu_transaksi >= ? AND t.waktu_transaksi <= ? AND t.payment_status = \'PAID\'';
        $params = [$startDate . ' 00:00:00', $endDate . ' 23:59:59'];

        if (!$includeCancelled) {
            $sql .= " AND t.status_transaksi = 'SELESAI'";
        }

        if ($jenisInput !== null && in_array($jenisInput, ['NORMAL', 'DARURAT'], true)) {
            $sql .= ' AND t.jenis_input = ?';
            $params[] = $jenisInput;
        }

        $sql .= ' ORDER BY t.waktu_transaksi DESC';
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function itemsByReceipt(array $receiptNumbers): array
    {
        $items = [];
        $pdo = Database::getConnection();
        foreach (array_chunk($receiptNumbers, 500) as $numbers) {
            $placeholders = implode(', ', array_fill(0, count($numbers), '?'));
            $statement = $pdo->prepare(
                "SELECT d.no_struk, d.jumlah_beli, b.nama_barang, b.kategori,
                        d.modal_satuan, b.harga_modal AS modal_saat_ini
                 FROM detail_transaksi d
                 JOIN barang b ON b.kode_barcode = d.kode_barcode
                 WHERE d.no_struk IN ({$placeholders})
                 ORDER BY d.id_detail ASC"
            );
            $statement->execute($numbers);
            foreach ($statement->fetchAll(PDO::FETCH_ASSOC) as $item) {
                $items[$item['no_struk']][] = $item;
            }
        }
        return $items;
    }


    public static function summarizeByDateRange(string $startDate, string $endDate, ?string $jenisInput = null): array
    {
        $pdo = Database::getConnection();
        $sql = "SELECT
                    COUNT(*) AS jumlah_transaksi,
                    COALESCE(SUM(total_harga), 0) AS total_pendapatan,
                    COALESCE(SUM(CASE WHEN jenis_input = 'NORMAL' THEN total_harga ELSE 0 END), 0) AS pendapatan_normal,
                    COALESCE(SUM(CASE WHEN jenis_input = 'DARURAT' THEN total_harga ELSE 0 END), 0) AS pendapatan_darurat,
                    COALESCE(SUM(CASE WHEN jenis_input = 'DARURAT' THEN 1 ELSE 0 END), 0) AS jumlah_darurat
                FROM transaksi
                WHERE status_transaksi = 'SELESAI' AND payment_status = 'PAID'
                  AND waktu_transaksi >= ? AND waktu_transaksi <= ?";
        $params = [$startDate . ' 00:00:00', $endDate . ' 23:59:59'];

        if ($jenisInput !== null && in_array($jenisInput, ['NORMAL', 'DARURAT'], true)) {
            $sql .= ' AND jenis_input = ?';
            $params[] = $jenisInput;
        }

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return [
            'jumlah_transaksi' => (int) ($row['jumlah_transaksi'] ?? 0),
            'total_pendapatan' => (float) ($row['total_pendapatan'] ?? 0),
            'pendapatan_normal' => (float) ($row['pendapatan_normal'] ?? 0),
            'pendapatan_darurat' => (float) ($row['pendapatan_darurat'] ?? 0),
            'jumlah_darurat' => (int) ($row['jumlah_darurat'] ?? 0),
        ];
    }
}
