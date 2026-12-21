<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Database;
use App\Core\Response;
use App\Core\Session;
use App\Models\Product;
use App\Models\Transaction;
use App\Services\TransactionService;
use InvalidArgumentException;
use PDO;

final class DemoQrisController
{
    private const EXPIRY_SECONDS = 900;

    private function database(): PDO
    {
        $db = Database::getConnection();
        $db->exec('CREATE TABLE IF NOT EXISTS qris_demo (
            token VARCHAR(32) NOT NULL PRIMARY KEY, id_pengguna INTEGER NOT NULL,
            items TEXT NOT NULL, amount BIGINT NOT NULL, expires BIGINT NOT NULL
        )');
        return $db;
    }

    public function start(): void
    {
        $payload = json_decode(file_get_contents('php://input') ?: '', true);
        $csrf = $payload['_csrf'] ?? null;
        if (!is_string($csrf) || !Session::verifyCsrf($csrf)) {
            Response::json(['message' => 'Sesi kasir tidak valid.'], 403);
            return;
        }

        $items = $payload['items'] ?? null;
        if (!is_array($items) || !$items) {
            Response::json(['message' => 'Tambahkan barang terlebih dahulu.'], 422);
            return;
        }

        $quantities = [];
        foreach ($items as $item) {
            $code = $item['kode_barcode'] ?? null;
            $quantity = $item['jumlah_beli'] ?? null;
            if (!is_string($code) || $code === '' || !is_int($quantity) || $quantity < 1 || $quantity > 999999) {
                Response::json(['message' => 'Kode atau jumlah barang tidak valid.'], 422);
                return;
            }
            $quantities[$code] = ($quantities[$code] ?? 0) + $quantity;
        }

        $snapshot = [];
        $total = 0.0;
        foreach ($quantities as $code => $quantity) {
            $product = Product::findByBarcode((string) $code);
            if (!$product || !(int) $product['aktif'] || (int) $product['stok'] < $quantity) {
                Response::json(['message' => 'Periksa ketersediaan barang sebelum membuat QR.'], 422);
                return;
            }
            $total += (float) $product['harga_jual'] * $quantity;
            $snapshot[] = ['kode_barcode' => (string) $code, 'jumlah_beli' => $quantity];
        }
        $adjustment = $payload['penyesuaian_total'] ?? null;
        try {
            [$total] = TransactionService::resolveAdjustedTotal($total, $adjustment);
        } catch (InvalidArgumentException $failure) {
            Response::json(['message' => $failure->getMessage()], 422);
            return;
        }
        if ($total <= 0 || floor($total) !== $total || $total > PHP_INT_MAX || $total !== (float) ($payload['total'] ?? -1)) {
            Response::json(['message' => 'Total tidak valid atau harga berubah. Muat ulang halaman kasir.'], 422);
            return;
        }

        $token = bin2hex(random_bytes(16));
        $insert = $this->database()->prepare('INSERT INTO qris_demo (token, id_pengguna, items, amount, expires) VALUES (?, ?, ?, ?, ?)');
        $insert->execute([$token, Session::user()['id_pengguna'], json_encode(['items' => $snapshot, 'adjustment' => $adjustment], JSON_THROW_ON_ERROR), (int) $total, time() + self::EXPIRY_SECONDS]);
        Response::json(['token' => $token]);
    }

    private function find(string $token): ?array
    {
        if (!preg_match('/\A[0-9a-f]{32}\z/', $token)) return null;
        $query = $this->database()->prepare('SELECT * FROM qris_demo WHERE token = ?');
        $query->execute([$token]);
        return $query->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    private function reference(string $token): string
    {
        return 'DEMO-' . $token;
    }

    public function status(): void
    {
        header('Cache-Control: no-store');
        $token = (string) ($_GET['kode'] ?? '');
        $payment = $this->find($token);
        if (!$payment || (int) $payment['id_pengguna'] !== (int) Session::user()['id_pengguna']) {
            Response::json(['message' => 'QR simulasi tidak ditemukan.'], 404);
            return;
        }

        $receipt = Transaction::findWithDetails($this->reference($token));
        if ($receipt) {
            Response::json(['status' => 'paid', 'receipt' => '/pos/receipt?no_struk=' . rawurlencode($receipt['no_struk'])]);
            return;
        }
        Response::json(['status' => (int) $payment['expires'] < time() ? 'expired' : 'pending', 'amount' => (int) $payment['amount']]);
    }

    public function pay(): void
    {
        header('Cache-Control: no-store');
        header('Referrer-Policy: no-referrer');
        $token = (string) ($_GET['kode'] ?? '');
        $payment = $this->find($token);
        if (!$payment) {
            Response::abort(404, 'Kode pembayaran simulasi tidak ditemukan.');
            return;
        }

        $reference = $this->reference($token);
        $paid = Transaction::findWithDetails($reference) !== null;
        $expired = !$paid && (int) $payment['expires'] < time();
        $error = null;
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && !$expired && !$paid) {
            $csrf = $_POST['_csrf'] ?? null;
            if (!is_string($csrf) || !Session::verifyCsrf($csrf)) {
                Response::abort(403, 'Sesi konfirmasi tidak valid. Muat ulang halaman.');
                return;
            }
            try {
                $snapshot = json_decode($payment['items'], true, flags: JSON_THROW_ON_ERROR);
                (new TransactionService())->processTransaction(
                    (int) $payment['id_pengguna'],
                    $snapshot['items'] ?? $snapshot,
                    (float) $payment['amount'],
                    metodePembayaran: 'QRIS',
                    demoReceipt: $reference,
                    adjustment: $snapshot['adjustment'] ?? null
                );
                $paid = true;
            } catch (\Throwable $failure) {
                $paid = Transaction::findWithDetails($reference) !== null;
                if (!$paid) {
                    $error = $failure instanceof InvalidArgumentException ? $failure->getMessage() : 'Konfirmasi belum tersimpan. Coba lagi.';
                }
            }
        }

        Response::view('pos/demo-pay', [
            'token' => $token, 'amount' => $payment['amount'], 'csrf' => Session::csrfToken(),
            'paid' => $paid, 'expired' => $expired, 'error' => $error,
        ], null);
    }
}
