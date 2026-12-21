<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Database;
use App\Core\Response;
use App\Core\Session;
use App\Models\Product;
use App\Services\TransactionService;
use InvalidArgumentException;
use PDO;

final class DemoQrisController
{
    private const EXPIRY_SECONDS = 300;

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

        $token = bin2hex(random_bytes(12));
        $expires = time() + self::EXPIRY_SECONDS;
        $userId = (int) Session::user()['id_pengguna'];
        $db = $this->database();
        $db->beginTransaction();
        try {
            $insert = $db->prepare('INSERT INTO transaksi
                (no_struk, id_pengguna, waktu_transaksi, total_harga, nominal_bayar, kembalian,
                 metode_pembayaran, payment_method, payment_status)
                VALUES (?, ?, ?, ?, ?, 0, \'QRIS\', \'QRIS\', \'PENDING\')');
            // nominal_bayar memenuhi batas skema lama; pengakuan pembayaran memakai payment_status.
            $insert->execute([$this->reference($token), $userId, date('Y-m-d H:i:s'), $total, $total]);
            $insert = $db->prepare('INSERT INTO qris_demo (token, id_pengguna, items, amount, expires) VALUES (?, ?, ?, ?, ?)');
            $insert->execute([$token, $userId, json_encode(['items' => $snapshot, 'adjustment' => $adjustment], JSON_THROW_ON_ERROR), (int) $total, $expires]);
            $db->commit();
        } catch (\Throwable $error) {
            $db->rollBack();
            throw $error;
        }
        Response::json(['token' => $token, 'expires_at' => $expires]);
    }

    private function find(string $token): ?array
    {
        if (!preg_match('/\A(?:[0-9a-f]{24}|[0-9a-f]{32})\z/', $token)) return null;
        $db = $this->database();
        $query = $db->prepare('SELECT q.*, t.payment_status FROM qris_demo q
            JOIN transaksi t ON t.no_struk = ? AND t.id_pengguna = q.id_pengguna WHERE q.token = ?');
        $args = [$this->reference($token), $token];
        $query->execute($args);
        $payment = $query->fetch(PDO::FETCH_ASSOC);
        if ($payment && $payment['payment_status'] === 'PENDING' && (int) $payment['expires'] <= time()) {
            $expire = $db->prepare("UPDATE transaksi SET payment_status = 'EXPIRED' WHERE no_struk = ? AND payment_status = 'PENDING'");
            $expire->execute([$args[0]]);
            $query->execute($args);
            $payment = $query->fetch(PDO::FETCH_ASSOC);
        }
        return $payment ?: null;
    }

    private function reference(string $token): string
    {
        return 'DEMO-' . $token;
    }

    public function status(?string $code = null): void
    {
        header('Cache-Control: no-store');
        $token = $code ?? (string) ($_GET['kode'] ?? '');
        $payment = $this->find($token);
        if (!$payment || (int) $payment['id_pengguna'] !== (int) Session::user()['id_pengguna']) {
            Response::json(['message' => 'QR simulasi tidak ditemukan.'], 404);
            return;
        }

        $status = $payment['payment_status'];
        $result = ['status' => $code === null ? strtolower($status) : $status,
            'amount' => (int) $payment['amount'], 'expires_at' => (int) $payment['expires']];
        if ($status === 'PAID') {
            $result['receipt'] = '/pos/receipt?no_struk=' . rawurlencode($this->reference($token));
        }
        Response::json($result);
    }

    public function pay(?string $code = null): void
    {
        header('Cache-Control: no-store');
        header('Referrer-Policy: no-referrer');
        $token = $code ?? (string) ($_GET['kode'] ?? '');
        $payment = $this->find($token);
        if (!$payment) {
            Response::abort(404, 'Kode pembayaran simulasi tidak ditemukan.');
            return;
        }

        $reference = $this->reference($token);
        $paid = $payment['payment_status'] === 'PAID';
        $expired = $payment['payment_status'] === 'EXPIRED';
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
                $status = $this->find($token)['payment_status'] ?? null;
                $paid = $status === 'PAID';
                $expired = $status === 'EXPIRED';
                if (!$paid && !$expired) {
                    $error = $failure instanceof InvalidArgumentException ? $failure->getMessage() : 'Konfirmasi belum tersimpan. Coba lagi.';
                }
            }
        }

        Response::view('pos/demo-pay', [
            'token' => $token, 'reference' => $reference,
            'amount' => $payment['amount'], 'csrf' => Session::csrfToken(),
            'paid' => $paid, 'expired' => $expired, 'error' => $error,
        ], null);
    }
}
