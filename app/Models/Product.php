<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use PDO;

class Product
{
    public const CATEGORIES = ['ANAK', 'DEWASA', 'SEPRAI'];

    public static function all(?string $kategori = null, ?string $keyword = null, bool $activeOnly = false): array
    {
        $pdo = Database::getConnection();
        $sql = 'SELECT * FROM barang WHERE 1=1';
        $params = [];
        if ($activeOnly) {
            $sql .= ' AND aktif = 1';
        }

        if ($kategori !== null && $kategori !== '' && in_array($kategori, self::CATEGORIES, true)) {
            $sql .= ' AND kategori = ?';
            $params[] = $kategori;
        }

        if ($keyword !== null && $keyword !== '') {
            $sql .= ' AND (kode_barcode LIKE ? OR nama_barang LIKE ? OR ukuran LIKE ?)';
            $like = '%' . $keyword . '%';
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }

        $sql .= ' ORDER BY kategori ASC, nama_barang ASC';
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function findByBarcode(string $barcode): ?array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('SELECT * FROM barang WHERE kode_barcode = ? LIMIT 1');
        $stmt->execute([$barcode]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public static function createWithGeneratedBarcode(array $data): string
    {
        $words = preg_split('/[^A-Z0-9]+/', strtoupper($data['nama_barang']), -1, PREG_SPLIT_NO_EMPTY);
        $prefix = substr($words[0] ?? 'BRG', 0, 3) . '-' . substr($words[1] ?? $data['kategori'], 0, 3) . '-';
        $stmt = Database::getConnection()->prepare('SELECT kode_barcode FROM barang WHERE kode_barcode LIKE ?');
        $stmt->execute([$prefix . '%']);
        $next = 1;
        foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $existing) {
            $suffix = substr($existing, strlen($prefix));
            if (ctype_digit($suffix)) {
                $next = max($next, (int) $suffix + 1);
            }
        }

        while (true) {
            $barcode = $prefix . str_pad((string) $next, 2, '0', STR_PAD_LEFT);
            $data['kode_barcode'] = $barcode;
            try {
                self::create($data);
                return $barcode;
            } catch (\PDOException $error) {
                if ((string) $error->getCode() !== '23000' || !self::findByBarcode($barcode)) {
                    throw $error;
                }
                $next++;
            }
        }
    }


    public static function create(array $data): void
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'INSERT INTO barang (kode_barcode, nama_barang, kategori, ukuran, harga_jual, harga_modal, stok) VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $data['kode_barcode'],
            $data['nama_barang'],
            $data['kategori'],
            $data['ukuran'],
            (float) $data['harga_jual'],
            $data['harga_modal'] ?? null,
            (int) $data['stok'],
        ]);
    }

    public static function update(string $kodeBarcode, array $data): bool
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'UPDATE barang SET nama_barang = ?, kategori = ?, ukuran = ?, harga_jual = ?, harga_modal = ?, stok = ?, updated_at = ? WHERE kode_barcode = ?'
        );
        $stmt->execute([
            $data['nama_barang'],
            $data['kategori'],
            $data['ukuran'],
            (float) $data['harga_jual'],
            $data['harga_modal'] ?? null,
            (int) $data['stok'],
            date('Y-m-d H:i:s'),
            $kodeBarcode,
        ]);
        return $stmt->rowCount() > 0;
    }

    public static function setActive(string $kodeBarcode, bool $active): bool
    {
        $stmt = Database::getConnection()->prepare('UPDATE barang SET aktif = ? WHERE kode_barcode = ?');
        $stmt->execute([(int) $active, $kodeBarcode]);
        return $stmt->rowCount() > 0;
    }

    public static function delete(string $kodeBarcode): bool
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('DELETE FROM barang WHERE kode_barcode = ?');
        $stmt->execute([$kodeBarcode]);
        return $stmt->rowCount() > 0;
    }

    public static function imageDirectory(): string
    {
        return dirname(__DIR__, 2) . '/public/assets/images/products';
    }

    public static function safeImageBase(string $kodeBarcode): string
    {
        return preg_replace('/[^A-Za-z0-9_-]/', '', $kodeBarcode) ?: 'item';
    }

    public static function imageUrl(string $kodeBarcode): ?string
    {
        $dir = self::imageDirectory();
        $base = self::safeImageBase($kodeBarcode);
        foreach (['jpg', 'jpeg', 'png', 'webp'] as $ext) {
            $path = $dir . '/' . $base . '.' . $ext;
            if (is_file($path)) {
                return '/assets/images/products/' . rawurlencode($base . '.' . $ext) . '?v=' . filemtime($path);
            }
        }
        return null;
    }
}
