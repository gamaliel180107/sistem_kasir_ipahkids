<?php
declare(strict_types=1);

namespace App\Services;

class ReportExportService
{
    public function buildExcelXml(string $title, string $startDate, string $endDate, array $summary, array $transactions): string
    {
        $esc = static fn (string $v): string => htmlspecialchars($v, ENT_XML1 | ENT_QUOTES, 'UTF-8');

        $rowsXml = '';
        $rowsXml .= $this->xmlRow([$title], 'Title');
        $rowsXml .= $this->xmlRow(["Periode: {$startDate} s/d {$endDate}"], 'SubTitle');
        $rowsXml .= $this->xmlRow([
            'Total Transaksi (Selesai): ' . $summary['jumlah_transaksi'],
            'Total Pendapatan: Rp ' . number_format($summary['total_pendapatan'], 0, ',', '.'),
            'Normal: Rp ' . number_format($summary['pendapatan_normal'], 0, ',', '.'),
            'Darurat: Rp ' . number_format($summary['pendapatan_darurat'], 0, ',', '.'),
        ], 'Summary');
        $rowsXml .= $this->xmlRow([]);
        $rowsXml .= $this->xmlRow([
            'No Struk',
            'Waktu Transaksi',
            'Kasir',
            'Jenis Input',
            'No Nota Manual',
            'Status',
            'Total Harga (Rp)',
            'Metode Pembayaran',
            'Nominal Bayar (Rp)',
            'Kembalian (Rp)',
        ], 'Header');

        foreach ($transactions as $trx) {
            $rowsXml .= $this->xmlRow([
                $trx['no_struk'],
                $trx['waktu_transaksi'],
                $trx['nama_kasir'],
                $trx['jenis_input'],
                $trx['no_nota_manual'] ?? '-',
                $trx['status_transaksi'],
                (float) $trx['total_harga'],
                $trx['metode_pembayaran'] ?? 'TUNAI',
                (float) $trx['nominal_bayar'],
                (float) $trx['kembalian'],
            ]);
        }

        return '<?xml version="1.0" encoding="UTF-8"?>' . "\n"
            . '<?mso-application progid="Excel.Sheet"?>' . "\n"
            . '<Workbook xmlns="urn:schemas-microsoft-com:office:spreadsheet" '
            . 'xmlns:ss="urn:schemas-microsoft-com:office:spreadsheet">' . "\n"
            . '<Styles>'
            . '<Style ss:ID="Title"><Font ss:Bold="1" ss:Size="14"/></Style>'
            . '<Style ss:ID="SubTitle"><Font ss:Italic="1" ss:Size="10"/></Style>'
            . '<Style ss:ID="Summary"><Font ss:Bold="1" ss:Size="10"/></Style>'
            . '<Style ss:ID="Header"><Font ss:Bold="1" ss:Color="#FFFFFF"/><Interior ss:Color="#1E3A8A" ss:Pattern="Solid"/></Style>'
            . '</Styles>'
            . '<Worksheet ss:Name="' . $esc('Laporan Pendapatan') . '">'
            . '<Table>' . $rowsXml . '</Table>'
            . '</Worksheet></Workbook>';
    }

    /**
     * Menghasilkan dokumen PDF 1.4 valid (tanpa dependensi eksternal).
     */
    public function buildPdf(string $title, string $startDate, string $endDate, array $summary, array $transactions): string
    {
        $lines = [
            $title,
            "Periode: {$startDate} s/d {$endDate}",
            sprintf(
                'Total Transaksi: %d | Total Pendapatan: Rp %s',
                $summary['jumlah_transaksi'],
                number_format($summary['total_pendapatan'], 0, ',', '.')
            ),
            sprintf(
                'Normal: Rp %s | Darurat (%d trx): Rp %s',
                number_format($summary['pendapatan_normal'], 0, ',', '.'),
                $summary['jumlah_darurat'],
                number_format($summary['pendapatan_darurat'], 0, ',', '.')
            ),
            str_repeat('-', 92),
            sprintf('%-24s %-19s %-7s %-10s %-8s %11s %-9s', 'No Struk', 'Waktu', 'Jenis', 'Status', 'Metode', 'Total (Rp)', 'Kasir'),
            str_repeat('-', 92),
        ];

        foreach ($transactions as $trx) {
            $lines[] = sprintf(
                '%-24s %-19s %-7s %-10s %-8s %11s %-9s',
                substr((string) $trx['no_struk'], 0, 24),
                substr((string) $trx['waktu_transaksi'], 0, 19),
                substr((string) $trx['jenis_input'], 0, 8),
                substr((string) $trx['status_transaksi'], 0, 10),
                $trx['metode_pembayaran'] ?? 'TUNAI',
                number_format((float) $trx['total_harga'], 0, ',', '.'),
                substr((string) $trx['nama_kasir'], 0, 9)
            );
        }

        return $this->buildTextPdf(array_chunk($lines, 46), 595, 842, 9, 40, 800);
    }

    public function buildReceiptPdf(string $preview, ?string $logoPath = null): string
    {
        $encoded = function_exists('iconv') ? iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE', $preview) : false;
        $lines = explode("\n", rtrim($encoded === false ? $preview : $encoded, "\r\n"));
        $columns = max(1, ...array_map('strlen', $lines));
        $width = 227;
        $fontSize = min(10, floor(($width - 32) / ($columns * 0.6) * 10) / 10);
        $left = ($width - $columns * $fontSize * 0.6) / 2;
        $chunks = array_chunk($lines, 60);
        $logo = $logoPath !== null && is_file($logoPath) ? file_get_contents($logoPath) : false;
        $image = $logo === false ? false : getimagesizefromstring($logo);
        $headerSpace = $image && $image[2] === IMAGETYPE_JPEG ? 64 : 0;
        $height = max(112, 44 + count($chunks[0]) * 14) + $headerSpace;

        return $this->buildTextPdf($chunks, $width, $height, $fontSize, $left, $height - 22 - $headerSpace,
            $headerSpace ? [$logo, $image[0], $image[1]] : null);
    }

    private function buildTextPdf(array $chunks, int $width, int $height, float $fontSize, float $left, int $top, ?array $logo = null): string
    {
        $objects = [];
        $pageObjectIds = [];
        $nextId = 4; // 1=Catalog, 2=Pages, 3=Font

        if ($logo !== null) {
            [$jpeg, $imageWidth, $imageHeight] = $logo;
            $objects[$nextId++] = "<< /Type /XObject /Subtype /Image /Width {$imageWidth} /Height {$imageHeight}"
                . " /ColorSpace /DeviceRGB /BitsPerComponent 8 /Filter /DCTDecode /Length " . strlen($jpeg)
                . " >>\nstream\n" . $jpeg . "\nendstream";
        }

        foreach ($chunks as $pageIndex => $chunk) {
            $stream = sprintf("BT\n/F1 %.2F Tf\n%.2F %d Td\n14 TL\n", $fontSize, $left, $top);
            foreach ($chunk as $i => $line) {
                $escaped = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $line);
                $stream .= ($i === 0 ? "({$escaped}) Tj\n" : "T* ({$escaped}) Tj\n");
            }
            $stream .= "ET\n";
            $resources = '/Font << /F1 3 0 R >>';
            if ($logo !== null && $pageIndex === 0) {
                $resources .= ' /XObject << /Logo 4 0 R >>';
                $stream .= sprintf("q 53 0 0 53 %.2F %d cm\n", ($width - 53) / 2, $height - 65)
                    . "0.5 1 m 0.776 1 1 0.776 1 0.5 c 1 0.224 0.776 0 0.5 0 c "
                    . "0.224 0 0 0.224 0 0.5 c 0 0.776 0.224 1 0.5 1 c h W n\n"
                    . "1.082 0 0 1.101 -0.041 -0.057 cm /Logo Do Q\n";
            }

            $contentId = $nextId++;
            $pageId = $nextId++;
            $objects[$contentId] = "<< /Length " . strlen($stream) . " >>\nstream\n{$stream}\nendstream";
            $objects[$pageId] = "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 {$width} {$height}] /Resources << {$resources} >> /Contents {$contentId} 0 R >>";
            $pageObjectIds[] = "{$pageId} 0 R";
        }

        $objects[1] = '<< /Type /Catalog /Pages 2 0 R >>';
        $objects[2] = '<< /Type /Pages /Kids [' . implode(' ', $pageObjectIds) . '] /Count ' . count($pageObjectIds) . ' >>';
        $objects[3] = '<< /Type /Font /Subtype /Type1 /BaseFont /Courier /Encoding /WinAnsiEncoding >>';

        ksort($objects);
        $pdf = "%PDF-1.4\n";
        $offsets = [0];
        foreach ($objects as $id => $body) {
            $offsets[$id] = strlen($pdf);
            $pdf .= "{$id} 0 obj\n{$body}\nendobj\n";
        }

        $xrefOffset = strlen($pdf);
        $count = count($objects) + 1;
        $pdf .= "xref\n0 {$count}\n0000000000 65535 f \n";
        for ($i = 1; $i < $count; $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
        }
        $pdf .= "trailer\n<< /Size {$count} /Root 1 0 R >>\nstartxref\n{$xrefOffset}\n%%EOF";

        return $pdf;
    }

    private function xmlRow(array $cells, ?string $styleId = null): string
    {
        $row = '<Row>';
        $styleAttr = $styleId !== null ? ' ss:StyleID="' . $styleId . '"' : '';
        foreach ($cells as $cell) {
            if (is_int($cell) || is_float($cell)) {
                $row .= '<Cell' . $styleAttr . '><Data ss:Type="Number">' . $cell . '</Data></Cell>';
            } else {
                $val = htmlspecialchars((string) $cell, ENT_XML1 | ENT_QUOTES, 'UTF-8');
                $row .= '<Cell' . $styleAttr . '><Data ss:Type="String">' . $val . '</Data></Cell>';
            }
        }
        $row .= '</Row>';
        return $row;
    }
}
