<?php
declare(strict_types=1);

// Layani file statis jika dijalankan lewat PHP built-in server
if (PHP_SAPI === 'cli-server') {
    $file = __DIR__ . parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    if (is_file($file)) {
        return false;
    }
}

spl_autoload_register(static function (string $class): void {
    $prefix = 'App\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }
    $relative = substr($class, strlen($prefix));
    $path = dirname(__DIR__) . '/app/' . str_replace('\\', '/', $relative) . '.php';
    if (file_exists($path)) {
        require_once $path;
    }
});

$appConfig = require dirname(__DIR__) . '/config/app.php';
date_default_timezone_set($appConfig['timezone'] ?? 'Asia/Jakarta');

use App\Controllers\AuthController;
use App\Controllers\EmergencyTransactionController;
use App\Controllers\PosController;
use App\Controllers\ProductController;
use App\Controllers\ReportController;
use App\Core\Response;
use App\Core\Router;
use App\Core\Session;
use App\Middleware\AuthMiddleware;
use App\Middleware\RoleMiddleware;

Session::start();

$router = new Router();

// Auth Routes
$router->get('/login', [AuthController::class, 'showLogin']);
$router->post('/login', [AuthController::class, 'login']);
$router->post('/logout', [AuthController::class, 'logout'], [AuthMiddleware::class]);

// POS Routes (KASIR & PEMILIK)
$router->get('/', [PosController::class, 'index'], [AuthMiddleware::class]);
$router->get('/pos', [PosController::class, 'index'], [AuthMiddleware::class]);
$router->get('/emergency', [EmergencyTransactionController::class, 'index'], [AuthMiddleware::class]);
$router->post('/api/emergency/store', [EmergencyTransactionController::class, 'store'], [AuthMiddleware::class]);
$router->get('/pos/receipt', [PosController::class, 'receipt'], [AuthMiddleware::class]);
$router->get('/api/products', [PosController::class, 'lookupProduct'], [AuthMiddleware::class]);
$router->post('/api/pos/checkout', [PosController::class, 'checkout'], [AuthMiddleware::class]);
$router->post('/api/pos/open-drawer', [PosController::class, 'openDrawer'], [AuthMiddleware::class]);


if (getenv('IPAH_QRIS_DEMO') === '1') {
    $router->post('/api/pos/qris-demo', [\App\Controllers\DemoQrisController::class, 'start'], [AuthMiddleware::class]);
    $router->get('/api/pos/qris-demo', [\App\Controllers\DemoQrisController::class, 'status'], [AuthMiddleware::class]);
    $router->get('/qris-bayar', [\App\Controllers\DemoQrisController::class, 'pay']);
    $router->post('/qris-bayar', [\App\Controllers\DemoQrisController::class, 'pay']);
    $router->get('/simulasi-bayar/{trx_code}', [\App\Controllers\DemoQrisController::class, 'pay']);
    $router->post('/simulasi-bayar/{trx_code}', [\App\Controllers\DemoQrisController::class, 'pay']);
    $router->get('/api/transaksi/{trx_code}/status', [\App\Controllers\DemoQrisController::class, 'status'], [AuthMiddleware::class]);
}

// Master Barang (Khusus PEMILIK)
$pemilikOnly = [AuthMiddleware::class, RoleMiddleware::class . ':PEMILIK'];
$router->get('/products', [ProductController::class, 'index'], $pemilikOnly);
$router->post('/products/store', [ProductController::class, 'store'], $pemilikOnly);
$router->post('/products/update', [ProductController::class, 'update'], $pemilikOnly);
$router->post('/products/status', [ProductController::class, 'updateStatus'], $pemilikOnly);
$router->post('/products/delete', [ProductController::class, 'destroy'], $pemilikOnly);

// Laporan Pendapatan & Otorisasi Koreksi (Khusus PEMILIK)
$router->get('/reports', [ReportController::class, 'index'], $pemilikOnly);
$router->post('/reports/cancel', [ReportController::class, 'cancelTransaction'], $pemilikOnly);
$router->get('/reports/export-excel', [ReportController::class, 'exportExcel'], $pemilikOnly);
$router->get('/reports/export-pdf', [ReportController::class, 'exportPdf'], $pemilikOnly);

try {
    $router->dispatch($_SERVER['REQUEST_METHOD'] ?? 'GET', $_SERVER['REQUEST_URI'] ?? '/');
} catch (Throwable $e) {
    Response::abort(500, 'Terjadi kesalahan internal: ' . $e->getMessage());
}
