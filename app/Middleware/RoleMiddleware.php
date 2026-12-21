<?php
declare(strict_types=1);

namespace App\Middleware;

use App\Core\Response;
use App\Core\Session;

class RoleMiddleware
{
    public function handle(?string $param = null): bool
    {
        if (!Session::isLoggedIn()) {
            Response::abort(401, 'Autentikasi diperlukan.');
            return false;
        }

        $allowedRoles = array_filter(array_map('trim', explode(',', (string) $param)));
        $userRole = Session::user()['role'] ?? '';

        if (!in_array($userRole, $allowedRoles, true)) {
            Response::abort(403, 'Akses ditolak (RBAC): Peran Anda (' . $userRole . ') tidak memiliki otorisasi untuk fitur ini.');
            return false;
        }

        return true;
    }
}
