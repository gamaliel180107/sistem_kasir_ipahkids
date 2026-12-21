<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Response;
use App\Core\Session;
use App\Models\Product;
use App\Models\Transaction;
use App\Services\EscPosPrinterService;
use App\Services\ReportExportService;
use App\Services\TransactionService;
use InvalidArgumentException;
use Throwable;

class PosController
{
    public function index(): void
    {
        $products = Product::all(activeOnly: true);
        $settings = require dirname(__DIR__, 2) . '/config/app.php';
        Response::view('pos/index', [
            'title' => 'Kasir POS - Toko Pakaian Ipah Kids',
            'products' => $products,
            'bankTransfer' => $settings['bank_transfer'],
            'user' => Session::user(),
            'csrf' => Session::csrfToken(),
        ]);
    }

    public function receipt(): void
    {
        $number = $_GET['no_struk'] ?? null;
        $transaction = is_string($number) && $number !== '' ? Transaction::findWithDetails($number) : null;
        $user = Session::user();
        if (!$transaction || (($user['role'] ?? '') !== 'PEMILIK'
            && (int) $transaction['id_pengguna'] !== (int) $user['id_pengguna'])) {
            Response::abort(404, 'Struk tidak ditemukan.');
            return;
        }

        $printer = new EscPosPrinterService();
        $preview = $printer->buildReadablePreview($transaction);
        if (($_GET['download'] ?? null) === 'pdf') {
            $pdf = (new ReportExportService())->buildReceiptPdf($preview,
                dirname(__DIR__, 2) . '/public/assets/images/ipah-kids-login.jpeg');
            $filename = preg_replace('/[^A-Za-z0-9_-]/', '-', $number) . '.pdf';
            header('Content-Type: application/pdf');
            header('Content-Disposition: attachment; filename="' . $filename . '"');
            header('Content-Length: ' . strlen($pdf));
            echo $pdf;
            return;
        }


        Response::view('pos/receipt', [
            'title' => 'Struk Belanja - Ipah Kids',
            'number' => $number,
            'isFollowUp' => $transaction['jenis_input'] === 'DARURAT',
            'preview' => $preview,
            'printerMessage' => Session::flash('receipt_printer_' . $number),
        ]);
    }


    public function lookupProduct(): void
    {
        $barcode = trim((string) ($_GET['barcode'] ?? ''));
        $keyword = trim((string) ($_GET['q'] ?? ''));

        if ($barcode !== '') {
            $product = Product::findByBarcode($barcode);
            if (!$product || !(int) $product['aktif']) {
                Response::json(['success' => false, 'message' => 'Barang tidak ditemukan.'], 404);
                return;
            }
            unset($product['harga_modal']);
            $product['image_url'] = Product::imageUrl($product['kode_barcode']);
            Response::json(['success' => true, 'data' => $product]);
            return;
        }

        $products = Product::all(null, $keyword, activeOnly: true);
        foreach ($products as &$product) {
            unset($product['harga_modal']);
        }
        unset($product);
        Response::json(['success' => true, 'data' => $products]);
    }

    public function checkout(): void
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
        $metodePembayaran = $payload['metode_pembayaran'] ?? 'TUNAI';
        if (getenv('IPAH_QRIS_DEMO') === '1' && $metodePembayaran === 'QRIS') {
            Response::json(['success' => false, 'message' => 'Konfirmasi QRIS demo dari HP.'], 422);
            return;
        }
        if (!is_string($metodePembayaran)) {
            Response::json(['success' => false, 'message' => 'Metode pembayaran tidak valid.'], 422);
            return;
        }
        if ($metodePembayaran === 'TRANSFER' && ($payload['transfer_confirmed'] ?? false) !== true) {
            Response::json(['success' => false, 'message' => 'Konfirmasi dana transfer sudah masuk.'], 422);
            return;
        }

        $user = Session::user();

        try {
            $service = new TransactionService();
            $result = $service->processTransaction(
                (int) $user['id_pengguna'],
                $items,
                $nominalBayar,
                'NORMAL',
                metodePembayaran: $metodePembayaran,
                adjustment: $payload['penyesuaian_total'] ?? null
            );

            Session::flash('receipt_printer_' . $result['transaction']['no_struk'], $result['printer']['message']);

            Response::json([
                'success' => true,
                'message' => 'Transaksi berhasil disimpan.',
                'data' => $result,
            ]);
        } catch (InvalidArgumentException $e) {
            Response::json(['success' => false, 'message' => $e->getMessage()], 422);
        } catch (Throwable $e) {
            Response::json(['success' => false, 'message' => 'Kesalahan sistem: ' . $e->getMessage()], 500);
        }
    }

    public function openDrawer(): void
    {
        $printer = new EscPosPrinterService();
        $pulse = $printer->cashDrawerPulseCommand();
        Response::json([
            'success' => true,
            'message' => 'Sinyal buka cash drawer RJ-11 (ESC p 0 25 250) dikirim.',
            'command_hex' => bin2hex($pulse),
        ]);
    }
}
