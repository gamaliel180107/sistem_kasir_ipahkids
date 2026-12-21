<?php
declare(strict_types=1);

namespace App\Middleware;

use App\Core\Response;
use App\Core\Session;

class AuthMiddleware
{
    public function handle(?string $param = null): bool
    {
        if (!Session::isLoggedIn()) {
            if (str_starts_with($_SERVER['REQUEST_URI'] ?? '', '/api/')) {
                Response::json(['success' => false, 'message' => 'Sesi berakhir. Silakan login kembali.'], 401);
                return false;
            }
            Session::flash('error', 'Silakan login terlebih dahulu.');
            Response::redirect('/login');
            return false;
        }
        return true;
    }
}
