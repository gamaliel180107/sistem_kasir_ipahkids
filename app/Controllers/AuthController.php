<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Response;
use App\Core\Session;
use App\Models\User;

class AuthController
{
    public function showLogin(): void
    {
        if (Session::isLoggedIn()) {
            Response::redirect('/pos');
            return;
        }
        Response::view('auth/login', [
            'title' => 'Login - Toko Pakaian Ipah Kids',
            'error' => Session::flash('error'),
        ], null);
    }

    public function login(): void
    {
        $username = trim((string) ($_POST['username'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');

        if (!Session::verifyCsrf($_POST['_csrf'] ?? null)) {
            Session::flash('error', 'Token keamanan tidak valid. Silakan muat ulang halaman.');
            Response::redirect('/login');
            return;
        }

        if ($username === '' || $password === '') {
            Session::flash('error', 'Username dan password wajib diisi.');
            Response::redirect('/login');
            return;
        }

        $user = User::findByUsername($username);
        if (!$user || (int) $user['status_aktif'] !== 1 || !password_verify($password, $user['password_hash'])) {
            Session::flash('error', 'Username atau password salah, atau akun tidak aktif.');
            Response::redirect('/login');
            return;
        }

        if (session_status() === PHP_SESSION_ACTIVE && PHP_SAPI !== 'cli') {
            session_regenerate_id(true);
        }

        User::updateLastLogin((int) $user['id_pengguna']);
        Session::set('user', [
            'id_pengguna' => (int) $user['id_pengguna'],
            'nama_lengkap' => $user['nama_lengkap'],
            'username' => $user['username'],
            'role' => $user['role'],
        ]);

        Response::redirect('/pos');
    }

    public function logout(): void
    {
        Session::destroy();
        Response::redirect('/login');
    }
}
