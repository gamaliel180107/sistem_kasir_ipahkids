<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use PDO;

class User
{
    public static function findByUsername(string $username): ?array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('SELECT * FROM pengguna WHERE username = ? LIMIT 1');
        $stmt->execute([$username]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public static function updateLastLogin(int $idPengguna): void
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('UPDATE pengguna SET last_login_at = ? WHERE id_pengguna = ?');
        $stmt->execute([date('Y-m-d H:i:s'), $idPengguna]);
    }
}
