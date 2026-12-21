<?php
declare(strict_types=1);

namespace App\Services;

class EscPosPrinterService
{
    private const ESC = "\x1b";
    private const GS = "\x1d";
    private const LINE_WIDTH = 32; // Lebar standar kertas thermal 58mm

    private array $config;

    public function __construct(?array $config = null)
    {
        if ($config === null) {
            $appConfig = require dirname(__DIR__, 2) . '/config/app.php';
            $this->config = $appConfig;
        } else {
            $this->config = $config;
        }
    }

    /**
     * Cetak struk thermal ESC/POS dan kirim sinyal buka cash drawer RJ-11.
     */
    public function printReceiptAndOpenDrawer(array $transaction, bool $openDrawer = true): array
    {
        $escPosPayload = $this->buildReceiptPayload($transaction, $openDrawer);
        $previewText = $this->buildReadablePreview($transaction);
        $payloadLabel = $openDrawer ? 'Struk dan sinyal RJ-11' : 'Struk';

        $driver = $this->config['printer']['driver'] ?? 'file';
        $result = [
            'driver' => $driver,
            'printed' => false,
            'drawer_opened' => $openDrawer,
            'spool_file' => null,
            'message' => '',
        ];

        if ($driver === 'network') {
            $host = $this->config['printer']['host'] ?? '127.0.0.1';
            $port = (int) ($this->config['printer']['port'] ?? 9100);
            $fp = @fsockopen($host, $port, $errno, $errstr, 3);
            if ($fp) {
                fwrite($fp, $escPosPayload);
                fclose($fp);
                $result['printed'] = true;
                $result['message'] = "{$payloadLabel} terkirim ke printer {$host}:{$port}";
                return $result;
            }
            // Fallback ke spool file jika printer jaringan sedang offline
            $result['message'] = "Printer jaringan {$host}:{$port} tidak terjangkau ({$errstr}). Disimpan ke spool.";
        } elseif ($driver === 'windows_share') {
            $share = $this->config['printer']['share'] ?? '';
            if ($share !== '' && @file_put_contents($share, $escPosPayload) !== false) {
                $result['printed'] = true;
                $result['message'] = "{$payloadLabel} terkirim ke {$share}";
                return $result;
            }
            $result['message'] = 'Share printer Windows tidak terjangkau. Disimpan ke spool.';
        }

        $spoolDir = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'printer_spool';
        if (!is_dir($spoolDir)) {
            mkdir($spoolDir, 0775, true);
        }

        $baseName = $transaction['no_struk'];
        $binPath = $spoolDir . DIRECTORY_SEPARATOR . $baseName . '.escpos.bin';
        $txtPath = $spoolDir . DIRECTORY_SEPARATOR . $baseName . '.txt';

        file_put_contents($binPath, $escPosPayload);
        file_put_contents($txtPath, $previewText);

        $result['printed'] = true;
        $result['spool_file'] = $baseName . '.escpos.bin';
        if ($result['message'] === '') {
            $result['message'] = "{$payloadLabel} disimpan ke spool (mode simulasi).";
        }

        return $result;
    }

    /**
     * Sinyal biner ESC/POS untuk membuka laci kasir via port RJ-11: ESC p 0 25 250.
     */
    public function cashDrawerPulseCommand(): string
    {
        return self::ESC . "p\x00\x19\xfa";
    }

    public function buildReceiptPayload(array $transaction, bool $openDrawer = true): string
    {
        $storeName = $this->config['store_name'] ?? 'TOKO PAKAIAN IPAH KIDS';
        $storeAddr = $this->config['store_address'] ?? '';
        $storePhone = $this->config['store_phone'] ?? '';

        $out = '';
        // Init printer
        $out .= self::ESC . '@';
        // Center align header
        $out .= self::ESC . "a\x01";
        $out .= self::ESC . "E\x01" . $storeName . "\n" . self::ESC . "E\x00";
        if ($storeAddr !== '') {
            $out .= wordwrap($storeAddr, self::LINE_WIDTH) . "\n";
        }
        if ($storePhone !== '') {
            $out .= $storePhone . "\n";
        }
        $out .= str_repeat('-', self::LINE_WIDTH) . "\n";

        // Left align body
        $out .= self::ESC . "a\x00";
        $out .= "No   : " . $transaction['no_struk'] . "\n";
        $out .= "Tgl  : " . $transaction['waktu_transaksi'] . "\n";
        $out .= "Kasir: " . ($transaction['nama_kasir'] ?? '-') . "\n";
        if (($transaction['jenis_input'] ?? 'NORMAL') === 'DARURAT') {
            $out .= "Mode : SUSULAN (DARURAT)\n";
            $out .= "Nota : " . ($transaction['no_nota_manual'] ?? '-') . "\n";
        }
        $out .= str_repeat('-', self::LINE_WIDTH) . "\n";

        foreach ($transaction['items'] ?? [] as $item) {
            $name = mb_strimwidth((string) $item['nama_barang'], 0, self::LINE_WIDTH, '');
            $out .= $name . "\n";
            $qtyLine = sprintf(
                '%dx %s',
                (int) $item['jumlah_beli'],
                $this->formatRp((float) $item['harga_satuan'])
            );
            $subStr = $this->formatRp((float) $item['subtotal']);
            $out .= $this->padColumns($qtyLine, $subStr) . "\n";
        }

        $out .= str_repeat('-', self::LINE_WIDTH) . "\n";
        $out .= self::ESC . "E\x01";
        if (!empty($transaction['alasan_ubah_total'])) {
            $out .= $this->padColumns('TOTAL AWAL', $this->formatRp((float) $transaction['total_awal'])) . "\n";
        }
        $out .= $this->padColumns('TOTAL', $this->formatRp((float) $transaction['total_harga'])) . "\n";
        $out .= self::ESC . "E\x00";
        $out .= $this->padColumns(($transaction['metode_pembayaran'] ?? 'TUNAI'), $this->formatRp((float) $transaction['nominal_bayar'])) . "\n";
        if (($transaction['metode_pembayaran'] ?? 'TUNAI') !== 'TRANSFER') {
            $out .= $this->padColumns('KEMBALI', $this->formatRp((float) $transaction['kembalian'])) . "\n";
        }
        $out .= str_repeat('-', self::LINE_WIDTH) . "\n";

        // Footer center
        $out .= self::ESC . "a\x01";
        $out .= "Terima kasih telah berbelanja!\n";
        $out .= "Barang yg sudah dibeli tdk dpt\n";
        $out .= "ditukar kecuali cacat produksi.\n\n\n";

        // Partial cut
        $out .= self::GS . "V\x42\x00";

        // Cash drawer RJ-11 kick pulse
        if ($openDrawer) {
            $out .= $this->cashDrawerPulseCommand();
        }

        return $out;
    }

    public function buildReadablePreview(array $transaction): string
    {
        $number = $transaction['no_struk'];
        if (str_starts_with($number, 'DEMO-')) {
            $number = 'DM-' . strtoupper(substr($number, -8));
        }
        $storeName = $this->config['store_name'] ?? 'TOKO PAKAIAN IPAH KIDS';
        $lines = [
            $this->centerText($storeName),
            ...array_map($this->centerText(...), explode("\n", wordwrap($this->config['store_address'] ?? '', self::LINE_WIDTH))),
            $this->centerText($this->config['store_phone'] ?? ''),
            str_repeat('-', self::LINE_WIDTH),
            'No   : ' . $number,
            'Tgl  : ' . $transaction['waktu_transaksi'],
            'Kasir: ' . ($transaction['nama_kasir'] ?? '-'),
        ];
        if (($transaction['jenis_input'] ?? 'NORMAL') === 'DARURAT') {
            $lines[] = 'Mode : SUSULAN (DARURAT)';
            $lines[] = 'Nota : ' . ($transaction['no_nota_manual'] ?? '-');
        }
        $lines[] = str_repeat('-', self::LINE_WIDTH);

        foreach ($transaction['items'] ?? [] as $item) {
            $lines[] = mb_strimwidth((string) $item['nama_barang'], 0, self::LINE_WIDTH, '');
            $qtyLine = sprintf('%dx %s', (int) $item['jumlah_beli'], $this->formatRp((float) $item['harga_satuan']));
            $lines[] = $this->padColumns($qtyLine, $this->formatRp((float) $item['subtotal']));
        }

        $lines[] = str_repeat('-', self::LINE_WIDTH);
        if (!empty($transaction['alasan_ubah_total'])) {
            $lines[] = $this->padColumns('TOTAL AWAL', $this->formatRp((float) $transaction['total_awal']));
        }
        $lines[] = $this->padColumns('TOTAL', $this->formatRp((float) $transaction['total_harga']));
        $lines[] = $this->padColumns(str_starts_with($transaction['no_struk'], 'DEMO-') ? 'QRIS (SIMULASI)' : ($transaction['metode_pembayaran'] ?? 'TUNAI'), $this->formatRp((float) $transaction['nominal_bayar']));
        if (($transaction['metode_pembayaran'] ?? 'TUNAI') !== 'TRANSFER') {
            $lines[] = $this->padColumns('KEMBALI', $this->formatRp((float) $transaction['kembalian']));
        }
        $lines[] = str_repeat('-', self::LINE_WIDTH);
        $lines[] = $this->centerText('Terima kasih telah berbelanja!');
        return implode("\n", array_filter($lines, static fn ($l) => $l !== ''));
    }

    private function padColumns(string $left, string $right): string
    {
        $space = max(1, self::LINE_WIDTH - mb_strlen($left) - mb_strlen($right));
        return $left . str_repeat(' ', $space) . $right;
    }

    private function centerText(string $text): string
    {
        if ($text === '') {
            return '';
        }
        $len = mb_strlen($text);
        if ($len >= self::LINE_WIDTH) {
            return $text;
        }
        $pad = (int) floor((self::LINE_WIDTH - $len) / 2);
        return str_repeat(' ', $pad) . $text;
    }

    private function formatRp(float $amount): string
    {
        return 'Rp ' . number_format($amount, 0, ',', '.');
    }
}
