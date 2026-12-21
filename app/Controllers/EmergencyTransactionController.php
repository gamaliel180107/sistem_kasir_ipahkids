<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Response;
use App\Core\Session;
use App\Models\Product;
use App\Services\TransactionService;
use InvalidArgumentException;
use Throwable;

class EmergencyTransactionController
{
    public function index(): void
    {
        $products = Product::all(activeOnly: true);
        Response::view('pos/index', [
            'title' => 'Nota Susulan - Ipah Kids',
            'products' => $products,
            'isFollowUp' => true,
            'bankTransfer' => ['bank' => '', 'account' => '', 'holder' => ''],
            'csrf' => Session::csrfToken(),
            'success' => Session::flash('success'),
            'error' => Session::flash('error'),
        ]);
    }

    public function store(): void
    {
        $raw = file_get_contents('php://input');
        $payload = json_decode($raw ?: '', true);
        if (!is_array($payload)) {
            Response::json(['success' => false, 'message' => 'Payload JSON tidak valid.'], 400);
            return;
        }

        if (!Session::verifyCsrf($payload['_csrf'] ?? null)) {
            Response::json(['success' => false, 'message' => 'Token CSRF tidak valid.'], 403);
            return;
        }

        $items = $payload['items'] ?? [];
        $nominalBayar = (float) ($payload['nominal_bayar'] ?? 0);
        $noNotaManual = trim((string) ($payload['no_nota_manual'] ?? ''));
        $waktuAktual = trim((string) ($payload['waktu_transaksi'] ?? ''));
        $method = $payload['metode_pembayaran'] ?? 'TUNAI';
        if ($method !== 'TUNAI') {
            Response::json(['success' => false, 'message' => 'Nota susulan hanya menerima pembayaran tunai.'], 422);
            return;
        }
        $user = Session::user();

        try {
            $service = new TransactionService();
            $result = $service->processTransaction(
                (int) $user['id_pengguna'],
                $items,
                $nominalBayar,
                'DARURAT',
                $noNotaManual,
                $waktuAktual,
                $method,
                adjustment: $payload['penyesuaian_total'] ?? null
            );

            Response::json([
                'success' => true,
                'message' => 'Nota susulan berhasil disinkronkan ke database, stok, dan saldo kas.',
                'data' => $result,
            ]);
        } catch (InvalidArgumentException $e) {
            Response::json(['success' => false, 'message' => $e->getMessage()], 422);
        } catch (Throwable $e) {
            Response::json(['success' => false, 'message' => 'Kesalahan sistem: ' . $e->getMessage()], 500);
        }
    }
}
