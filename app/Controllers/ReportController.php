<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Response;
use App\Core\Session;
use App\Models\Transaction;
use App\Services\ReportExportService;
use App\Services\TransactionService;
use Throwable;

class ReportController
{
    public function index(): void
    {
        [$startDate, $endDate, $periode, $jenisInput] = $this->resolveFilterParams();

        $summary = Transaction::summarizeByDateRange($startDate, $endDate, $jenisInput);
        $showCancelled = ($_GET['show_cancelled'] ?? null) === '1';
        $transactions = Transaction::filterByDateRange($startDate, $endDate, $jenisInput, $showCancelled);

        $itemsByReceipt = Transaction::itemsByReceipt(array_column($transactions, 'no_struk'));
        $soldItems = 0;
        $marginRows = [];
        $totalMargin = 0.0;
        $knownMargins = 0;
        foreach ($transactions as $transaction) {
            if ($transaction['status_transaksi'] === 'SELESAI') {
                $receipt = $transaction['no_struk'];
                $items = $itemsByReceipt[$receipt] ?? [];
                $quantity = array_sum(array_column($items, 'jumlah_beli'));
                $soldItems += $quantity;
                $cost = $items ? 0.0 : null;
                $estimated = false;
                $sale = (float) $transaction['total_harga'];
                foreach ($items as $item) {
                    $itemQuantity = (int) $item['jumlah_beli'];
                    $unitCost = $item['modal_satuan'] ?? $item['modal_saat_ini'];
                    if ($unitCost === null) {
                        $cost = null;
                        continue;
                    }
                    $itemCost = (float) $unitCost * $itemQuantity;
                    $itemEstimated = $item['modal_satuan'] === null;
                    $estimated = $estimated || $itemEstimated;
                    if ($cost !== null) {
                        $cost += $itemCost;
                    }
                }
                $margin = $cost === null ? null : round($sale - $cost, 2);
                if ($margin !== null) {
                    $totalMargin += $margin;
                    $knownMargins++;
                }
                $marginRows[] = ['receipt' => $transaction['no_struk'], 'quantity' => $quantity,
                    'sale' => $sale, 'cost' => $cost, 'margin' => $margin, 'estimated' => $estimated];
            }
        }


        Response::view('reports/index', [
            'title' => 'Laporan Pendapatan - Toko Pakaian Ipah Kids',
            'startDate' => $startDate,
            'endDate' => $endDate,
            'periode' => $periode,
            'jenisInput' => $jenisInput,
            'summary' => $summary,
            'transactions' => $transactions,
            'itemsByReceipt' => $itemsByReceipt,
            'soldItems' => $soldItems,
            'marginRows' => $marginRows,
            'totalMargin' => $totalMargin,
            'knownMargins' => $knownMargins,
            'showCancelled' => $showCancelled,
            'csrf' => Session::csrfToken(),
            'success' => Session::flash('success'),
            'error' => Session::flash('error'),
        ]);
    }

    public function cancelTransaction(): void
    {
        if (!Session::verifyCsrf($_POST['_csrf'] ?? null)) {
            Session::flash('error', 'Token keamanan tidak valid.');
            Response::redirect('/reports');
            return;
        }

        $noStruk = trim((string) ($_POST['no_struk'] ?? ''));
        $alasan = trim((string) ($_POST['catatan_koreksi'] ?? ''));

        try {
            $service = new TransactionService();
            $service->cancelTransaction($noStruk, $alasan);
            Session::flash('success', "Transaksi {$noStruk} berhasil dibatalkan dan stok barang dikembalikan.");
        } catch (Throwable $e) {
            Session::flash('error', 'Gagal membatalkan transaksi: ' . $e->getMessage());
        }

        [$startDate, $endDate, $periode, $jenisInput] = $this->resolveFilterParams();
        Response::redirect('/reports?' . http_build_query([
            'start_date' => $startDate,
            'end_date' => $endDate,
            'periode' => $periode,
            'jenis_input' => $jenisInput,
        ]));
    }

    public function exportExcel(): void
    {
        [$startDate, $endDate, , $jenisInput] = $this->resolveFilterParams();
        $summary = Transaction::summarizeByDateRange($startDate, $endDate, $jenisInput);
        $transactions = Transaction::filterByDateRange($startDate, $endDate, $jenisInput, true);

        $exporter = new ReportExportService();
        $xml = $exporter->buildExcelXml(
            'Laporan Pendapatan Toko Pakaian Ipah Kids',
            $startDate,
            $endDate,
            $summary,
            $transactions
        );

        $filename = "laporan-ipah-kids-{$startDate}-sd-{$endDate}.xls";
        header('Content-Type: application/vnd.ms-excel; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        echo $xml;
    }

    public function exportPdf(): void
    {
        [$startDate, $endDate, , $jenisInput] = $this->resolveFilterParams();
        $summary = Transaction::summarizeByDateRange($startDate, $endDate, $jenisInput);
        $transactions = Transaction::filterByDateRange($startDate, $endDate, $jenisInput, true);

        $exporter = new ReportExportService();
        $pdf = $exporter->buildPdf(
            'Laporan Pendapatan Toko Pakaian Ipah Kids',
            $startDate,
            $endDate,
            $summary,
            $transactions
        );

        $filename = "laporan-ipah-kids-{$startDate}-sd-{$endDate}.pdf";
        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        echo $pdf;
    }

    private function resolveFilterParams(): array
    {
        $periode = $_GET['periode'] ?? 'harian';
        $today = date('Y-m-d');

        if ($periode === 'bulanan') {
            $defaultStart = date('Y-m-01');
            $defaultEnd = date('Y-m-t');
        } elseif ($periode === 'tahunan') {
            $defaultStart = date('Y-01-01');
            $defaultEnd = date('Y-12-31');
        } else {
            $defaultStart = $today;
            $defaultEnd = $today;
        }

        $startDate = $this->sanitizeDate($_GET['start_date'] ?? $defaultStart, $defaultStart);
        $endDate = $this->sanitizeDate($_GET['end_date'] ?? $defaultEnd, $defaultEnd);
        if ($startDate > $endDate) {
            [$startDate, $endDate] = [$endDate, $startDate];
        }

        $jenisInput = strtoupper(trim((string) ($_GET['jenis_input'] ?? '')));
        if (!in_array($jenisInput, ['NORMAL', 'DARURAT'], true)) {
            $jenisInput = null;
        }

        return [$startDate, $endDate, $periode, $jenisInput];
    }

    private function sanitizeDate(string $value, string $fallback): string
    {
        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) ? $value : $fallback;
    }
}
