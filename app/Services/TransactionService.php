<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Models\Transaction;
use InvalidArgumentException;
use PDO;
use RuntimeException;
use Throwable;

class TransactionService
{
    private EscPosPrinterService $printer;

    public function __construct(?EscPosPrinterService $printer = null)
    {
        $this->printer = $printer ?? new EscPosPrinterService();
    }

    /**
     * Proses transaksi NORMAL maupun DARURAT (nota susulan) secara atomik.
     *
     * @param int $idPengguna
     * @param array<int, array{kode_barcode: string, jumlah_beli: int}> $items
     * @param float $nominalBayar
     * @param string $jenisInput 'NORMAL' | 'DARURAT'
     * @param string|null $noNotaManual Wajib diisi jika $jenisInput === 'DARURAT'
     * @param string|null $waktuAktual Format 'Y-m-d H:i:s' atau 'Y-m-d\TH:i'
     * @return array{transaction: array, printer: array, receipt_preview: string}
     */
    public function processTransaction(
        int $idPengguna,
        array $items,
        float $nominalBayar,
        string $jenisInput = 'NORMAL',
        ?string $noNotaManual = null,
        ?string $waktuAktual = null,
        string $metodePembayaran = 'TUNAI',
        ?string $demoReceipt = null,
        mixed $adjustment = null
    ): array {
        if (!in_array($jenisInput, ['NORMAL', 'DARURAT'], true)) {
            throw new InvalidArgumentException('Jenis input transaksi tidak valid.');
        }

        if (!in_array($metodePembayaran, ['TUNAI', 'QRIS', 'TRANSFER'], true)
            || ($jenisInput === 'DARURAT' && $metodePembayaran !== 'TUNAI')) {
            throw new InvalidArgumentException('Metode pembayaran tidak valid.');
        }

        if (!is_finite($nominalBayar)) {
            throw new InvalidArgumentException('Nominal pembayaran tidak valid.');
        }

        if ($demoReceipt !== null && (getenv('IPAH_QRIS_DEMO') !== '1'
            || $metodePembayaran !== 'QRIS' || !preg_match('/\ADEMO-(?:[0-9a-f]{24}|[0-9a-f]{32})\z/', $demoReceipt))) {
            throw new InvalidArgumentException('Referensi transaksi demo tidak valid.');
        }

        if (empty($items)) {
            throw new InvalidArgumentException('Keranjang belanja masih kosong.');
        }

        if ($jenisInput === 'DARURAT') {
            $noNotaManual = trim((string) $noNotaManual);
            if ($noNotaManual === '') {
                throw new InvalidArgumentException('Nomor nota manual wajib diisi untuk transaksi susulan (SOP Darurat).');
            }
            $waktuTransaksi = $this->normalizeDateTime($waktuAktual);
        } else {
            $noNotaManual = null;
            $waktuTransaksi = date('Y-m-d H:i:s');
        }

        // Gabungkan item dengan kode_barcode yang sama agar pengecekan stok akurat
        $aggregated = [];
        foreach ($items as $item) {
            $barcode = trim((string) ($item['kode_barcode'] ?? ''));
            $qty = (int) ($item['jumlah_beli'] ?? 0);
            if ($barcode === '' || $qty <= 0) {
                throw new InvalidArgumentException('Kode barcode dan jumlah beli (> 0) harus valid.');
            }
            $aggregated[$barcode] = ($aggregated[$barcode] ?? 0) + $qty;
        }

        $pdo = Database::getConnection();
        $pdo->beginTransaction();

        try {
            $totalHarga = 0.0;
            $resolvedItems = [];
            $now = date('Y-m-d H:i:s');
            if ($demoReceipt !== null) {
                $clock = Database::driver() === 'mysql' ? 'UNIX_TIMESTAMP()' : "CAST(strftime('%s', 'now') AS INTEGER)";
                $claim = $pdo->prepare("UPDATE transaksi SET payment_status = 'PAID', paid_at = ?
                    WHERE no_struk = ? AND id_pengguna = ? AND payment_status = 'PENDING'
                    AND EXISTS (SELECT 1 FROM qris_demo WHERE token = ? AND expires > $clock)");
                $claim->execute([$now, $demoReceipt, $idPengguna, substr($demoReceipt, 5)]);
                if ($claim->rowCount() !== 1) {
                    throw new InvalidArgumentException('Tagihan sudah dibayar atau kedaluwarsa.');
                }
            }

            $selectStmt = $pdo->prepare('SELECT kode_barcode, nama_barang, harga_jual, harga_modal, stok FROM barang WHERE kode_barcode = ? AND aktif = 1 LIMIT 1');
            $decrementStmt = $pdo->prepare(
                'UPDATE barang SET stok = stok - ?, updated_at = ? WHERE kode_barcode = ? AND aktif = 1 AND stok >= ?'
            );

            foreach ($aggregated as $barcode => $qty) {
                $selectStmt->execute([$barcode]);
                $product = $selectStmt->fetch(PDO::FETCH_ASSOC);

                if (!$product) {
                    throw new InvalidArgumentException("Barang dengan barcode '{$barcode}' tidak ditemukan.");
                }

                if ((int) $product['stok'] < $qty) {
                    throw new InvalidArgumentException(
                        "Stok '{$product['nama_barang']}' tidak mencukupi (tersedia: {$product['stok']}, diminta: {$qty})."
                    );
                }

                // Pengurangan stok atomik dengan guard stok >= qty
                $decrementStmt->execute([$qty, $now, $barcode, $qty]);
                if ($decrementStmt->rowCount() !== 1) {
                    throw new RuntimeException("Gagal mengurangi stok '{$product['nama_barang']}' karena perubahan bersamaan.");
                }

                $hargaSatuan = (float) $product['harga_jual'];
                $subtotal = round($hargaSatuan * $qty, 2);
                $totalHarga += $subtotal;

                $resolvedItems[] = [
                    'kode_barcode' => $barcode,
                    'nama_barang' => $product['nama_barang'],
                    'jumlah_beli' => $qty,
                    'harga_satuan' => $hargaSatuan,
                    'modal_satuan' => $product['harga_modal'],
                    'subtotal' => $subtotal,
                ];
            }

            $totalAwal = round($totalHarga, 2);
            [$totalHarga, $adjustmentReason] = self::resolveAdjustedTotal($totalAwal, $adjustment);
            if ($metodePembayaran !== 'TUNAI' && round($nominalBayar, 2) !== $totalHarga) {
                throw new InvalidArgumentException('Total belanja berubah. Periksa harga terbaru sebelum mencatat pembayaran.');
            }
            if ($nominalBayar < $totalHarga) {
                throw new InvalidArgumentException(
                    sprintf(
                        'Uang tunai kurang! Total belanja Rp %s, sedangkan uang dibayar Rp %s.',
                        number_format($totalHarga, 0, ',', '.'),
                        number_format($nominalBayar, 0, ',', '.')
                    )
                );
            }

            $kembalian = round($nominalBayar - $totalHarga, 2);
            $noStruk = $demoReceipt ?? $this->generateNoStruk($jenisInput);

            $original = $adjustmentReason !== null ? $totalAwal : null;
            if ($demoReceipt === null) {
                $insertTrx = $pdo->prepare(
                    'INSERT INTO transaksi
                     (no_struk, id_pengguna, waktu_transaksi, total_harga, nominal_bayar, kembalian, jenis_input,
                      no_nota_manual, status_transaksi, metode_pembayaran, total_awal, alasan_ubah_total,
                      payment_method, payment_status, paid_at)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
                );
                $insertTrx->execute([
                    $noStruk, $idPengguna, $waktuTransaksi, $totalHarga, $nominalBayar, $kembalian, $jenisInput,
                    $noNotaManual, 'SELESAI', $metodePembayaran, $original, $adjustmentReason,
                    $metodePembayaran === 'TUNAI' ? 'CASH' : $metodePembayaran, 'PAID', $now,
                ]);
            } else {
                $updateTrx = $pdo->prepare('UPDATE transaksi SET waktu_transaksi = ?, total_awal = ?, alasan_ubah_total = ? WHERE no_struk = ?');
                $updateTrx->execute([$waktuTransaksi, $original, $adjustmentReason, $noStruk]);
            }

            $insertDetail = $pdo->prepare(
                'INSERT INTO detail_transaksi (no_struk, kode_barcode, jumlah_beli, harga_satuan, subtotal, modal_satuan)
                 VALUES (?, ?, ?, ?, ?, ?)'
            );
            foreach ($resolvedItems as $line) {
                $insertDetail->execute([
                    $noStruk,
                    $line['kode_barcode'],
                    $line['jumlah_beli'],
                    $line['harga_satuan'],
                    $line['subtotal'],
                    $line['modal_satuan'],
                ]);
            }

            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }

        $transaction = Transaction::findWithDetails($noStruk);
        $openDrawer = $jenisInput === 'NORMAL' && $metodePembayaran === 'TUNAI';
        $printerResult = $demoReceipt !== null
            ? ['printed' => false, 'drawer_opened' => false, 'message' => 'QRIS simulasi.']
            : $this->printer->printReceiptAndOpenDrawer($transaction, $openDrawer);
        $preview = $this->printer->buildReadablePreview($transaction);

        return [
            'transaction' => $transaction,
            'printer' => $printerResult,
            'receipt_preview' => $preview,
        ];
    }

    /**
     * Pembatalan / koreksi transaksi (khusus PEMILIK) sekaligus mengembalikan stok barang.
     */
    public static function resolveAdjustedTotal(float $original, mixed $adjustment): array
    {
        $original = round($original, 2);
        if ($adjustment === null) return [$original, null];

        $base = $adjustment['total_awal'] ?? null;
        $total = $adjustment['total'] ?? null;
        $reason = $adjustment['alasan'] ?? null;
        if (!is_array($adjustment) || !is_numeric($base) || !is_numeric($total)
            || !is_finite((float) $base) || !is_finite((float) $total)
            || (float) $total <= 0 || (float) $total > 9999999999.99) {
            throw new InvalidArgumentException('Total penyesuaian tidak valid.');
        }
        if (round((float) $base, 2) !== $original) {
            throw new InvalidArgumentException('Harga barang berubah. Periksa ulang total dan alasan.');
        }

        $total = round((float) $total, 2);
        if ($total <= 0) throw new InvalidArgumentException('Total penyesuaian harus lebih dari nol.');
        if ($total === $original) return [$original, null];
        if (!is_string($reason) || trim($reason) === '' || strlen(trim($reason)) > 500
            || preg_match('/[\x00-\x1F\x7F]/', $reason)) {
            throw new InvalidArgumentException('Isi alasan perubahan total yang valid, maksimal 500 byte.');
        }
        return [$total, trim($reason)];
    }

    public function cancelTransaction(string $noStruk, string $alasan): void
    {
        $alasan = trim($alasan);
        if ($alasan === '') {
            throw new InvalidArgumentException('Alasan pembatalan/koreksi wajib diisi.');
        }

        $pdo = Database::getConnection();
        $pdo->beginTransaction();

        try {
            $trx = Transaction::findWithDetails($noStruk);
            if (!$trx) {
                throw new InvalidArgumentException('Transaksi tidak ditemukan.');
            }
            if ($trx['status_transaksi'] === 'DIBATALKAN') {
                throw new InvalidArgumentException('Transaksi ini sudah dibatalkan sebelumnya.');
            }

            $now = date('Y-m-d H:i:s');
            $updateTrx = $pdo->prepare(
                "UPDATE transaksi SET status_transaksi = 'DIBATALKAN', catatan_koreksi = ? WHERE no_struk = ? AND status_transaksi = 'SELESAI' AND payment_status = 'PAID'"
            );
            $updateTrx->execute([$alasan, $noStruk]);
            if ($updateTrx->rowCount() !== 1) {
                throw new InvalidArgumentException('Transaksi ini sudah dibatalkan.');
            }

            $restoreStock = $pdo->prepare(
                'UPDATE barang SET stok = stok + ?, updated_at = ? WHERE kode_barcode = ?'
            );
            foreach ($trx['items'] as $item) {
                $restoreStock->execute([(int) $item['jumlah_beli'], $now, $item['kode_barcode']]);
            }

            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    private function generateNoStruk(string $jenisInput): string
    {
        $prefix = $jenisInput === 'DARURAT' ? 'DRT' : 'TRX';
        $datePart = date('YmdHis');
        $randPart = strtoupper(substr(bin2hex(random_bytes(2)), 0, 4));
        return "{$prefix}-{$datePart}-{$randPart}";
    }

    private function normalizeDateTime(?string $input): string
    {
        $input = trim((string) $input);
        if ($input === '') {
            throw new InvalidArgumentException('Waktu aktual transaksi darurat wajib diisi.');
        }
        $input = str_replace('T', ' ', $input);
        $format = strlen($input) === 16 ? 'Y-m-d H:i' : 'Y-m-d H:i:s';
        $date = \DateTimeImmutable::createFromFormat('!' . $format, $input);
        if (!$date || $date->format($format) !== $input) {
            throw new InvalidArgumentException('Format waktu aktual tidak valid.');
        }
        return $date->format('Y-m-d H:i:s');
    }
}
