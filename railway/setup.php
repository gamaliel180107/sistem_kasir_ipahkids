<?php
declare(strict_types=1);

use App\Core\Database;

require dirname(__DIR__) . '/app/Core/Database.php';

if (getenv('DB_CONNECTION') !== 'mysql' || !getenv('DB_HOST') || !getenv('DB_DATABASE')) {
    fwrite(STDERR, "Konfigurasikan koneksi MySQL Railway sebelum menyalakan web.\n");
    exit(1);
}

try {
    $db = Database::getConnection();
    $schema = file_get_contents(dirname(__DIR__) . '/database/schema_mysql.sql');
    if ($schema === false) {
        throw new RuntimeException('Skema MySQL tidak dapat dibaca.');
    }
    $createStart = strpos($schema, 'CREATE TABLE IF NOT EXISTS pengguna');
    $userSeedStart = strpos($schema, 'INSERT INTO pengguna');
    $productSeedStart = strpos($schema, 'INSERT INTO barang');
    if ($createStart === false || $userSeedStart === false || $productSeedStart === false) {
        throw new RuntimeException('Struktur skema MySQL tidak sesuai.');
    }
    foreach (explode(';', substr($schema, $createStart, $userSeedStart - $createStart)) as $statement) {
        $statement = trim($statement);
        if ($statement !== '' && stripos($statement, 'CREATE TABLE') !== false) {
            $db->exec($statement);
        }
    }

    Database::ensurePaymentColumns($db);
    if ((int) $db->query('SELECT COUNT(*) FROM pengguna')->fetchColumn() === 0) {
        $passwords = [getenv('IPAH_OWNER_PASSWORD'), getenv('IPAH_CASHIER_PASSWORD')];
        if (strlen((string) $passwords[0]) < 12 || strlen((string) $passwords[1]) < 12 || $passwords[0] === $passwords[1]) {
            throw new RuntimeException('Siapkan dua sandi akun uji yang berbeda, masing-masing minimal 12 karakter.');
        }
        $db->beginTransaction();
        $insert = $db->prepare('INSERT INTO pengguna (nama_lengkap, username, password_hash, role) VALUES (?, ?, ?, ?)');
        $insert->execute(['Pemilik Uji', 'pemilik-uji', password_hash($passwords[0], PASSWORD_DEFAULT), 'PEMILIK']);
        $insert->execute(['Kasir Uji', 'kasir-uji', password_hash($passwords[1], PASSWORD_DEFAULT), 'KASIR']);
        if ((int) $db->query('SELECT COUNT(*) FROM barang')->fetchColumn() === 0) {
            $db->exec(substr($schema, $productSeedStart));
            $db->exec("UPDATE barang SET harga_modal = harga_jual - CASE kategori
                WHEN 'DEWASA' THEN 35000 WHEN 'SEPRAI' THEN 40000 ELSE 20000 END");
        }
        $db->commit();
    }
    fwrite(STDOUT, "Database uji MySQL siap.\n");
} catch (Throwable $error) {
    if (isset($db) && $db->inTransaction()) {
        $db->rollBack();
    }
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
