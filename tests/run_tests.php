<?php
declare(strict_types=1);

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

date_default_timezone_set('Asia/Jakarta');

use App\Core\Database;
use App\Core\Session;
use App\Middleware\RoleMiddleware;
use App\Models\Product;
use App\Models\Transaction;
use App\Models\User;
use App\Services\EscPosPrinterService;
use App\Services\ReportExportService;
use App\Services\TransactionService;

// Gunakan database SQLite sementara khusus pengujian
$testDb = dirname(__DIR__) . '/storage/test_ipah_kids.sqlite';
if (file_exists($testDb)) {
    unlink($testDb);
}
putenv('DB_CONNECTION=sqlite');
putenv('DB_SQLITE_PATH=' . $testDb);
Database::resetConnection();

$passed = 0;
$failed = 0;

function assertTrue(bool $condition, string $label): void
{
    global $passed, $failed;
    if ($condition) {
        $passed++;
        echo "[PASS] {$label}\n";
    } else {
        $failed++;
        echo "[FAIL] {$label}\n";
    }
}

// 1. Seed data & login
$kasir = User::findByUsername('kasir1');
$pemilik = User::findByUsername('pemilik1');
assertTrue($kasir !== null && $kasir['role'] === 'KASIR', 'Seed akun KASIR tersedia');
assertTrue($pemilik !== null && $pemilik['role'] === 'PEMILIK', 'Seed akun PEMILIK tersedia');
assertTrue(password_verify('kasir123', $kasir['password_hash']), 'Verifikasi password bcrypt kasir1');
assertTrue(password_verify('pemilik123', $pemilik['password_hash']), 'Verifikasi password bcrypt pemilik1');

// 2. RBAC Middleware test
Session::start();
$_SERVER['REQUEST_URI'] = '/api/test';
Session::set('user', ['id_pengguna' => 1, 'role' => 'KASIR', 'nama_lengkap' => 'Siti']);
$rbac = new RoleMiddleware();
ob_start();
$kasirAllowed = $rbac->handle('PEMILIK');
ob_end_clean();
assertTrue($kasirAllowed === false, 'RBAC menolak KASIR mengakses rute PEMILIK');

Session::set('user', ['id_pengguna' => 2, 'role' => 'PEMILIK', 'nama_lengkap' => 'Hj. Ipah']);
$pemilikAllowed = $rbac->handle('PEMILIK');
assertTrue($pemilikAllowed === true, 'RBAC mengizinkan PEMILIK mengakses rute PEMILIK');

// 3. Lookup barang (barcode & manual)
$bajuAnak = Product::findByBarcode('ANK-SET-01');
assertTrue($bajuAnak !== null && $bajuAnak['kategori'] === 'ANAK', 'Lookup barang berdasarkan kode_barcode');
$sepraiList = Product::all('SEPRAI');
assertTrue(count($sepraiList) >= 3, 'Filter barang kategori SEPRAI');

// 4. Validasi uang kurang -> ditolak & stok tidak berkurang
$service = new TransactionService(new EscPosPrinterService());
$stokAwal = (int) $bajuAnak['stok'];
$rejected = false;
try {
    $service->processTransaction(1, [['kode_barcode' => 'ANK-SET-01', 'jumlah_beli' => 2]], 50000, 'NORMAL');
} catch (InvalidArgumentException $e) {
    $rejected = str_contains($e->getMessage(), 'Uang tunai kurang');
}
assertTrue($rejected, 'Transaksi ditolak jika nominal_bayar < total_harga');
$bajuAfterFail = Product::findByBarcode('ANK-SET-01');
assertTrue((int) $bajuAfterFail['stok'] === $stokAwal, 'Stok tetap utuh setelah pembayaran ditolak');

// 5. Transaksi NORMAL berhasil -> stok berkurang, kembalian tepat, ESC/POS & RJ-11 pulse dibuat
$resNormal = $service->processTransaction(1, [['kode_barcode' => 'ANK-SET-01', 'jumlah_beli' => 2]], 150000, 'NORMAL');
$trxNormal = $resNormal['transaction'];
assertTrue((float) $trxNormal['total_harga'] === 130000.0, 'Total harga dihitung otomatis (2 x 65.000 = 130.000)');
assertTrue((float) $trxNormal['kembalian'] === 20000.0, 'Kembalian dihitung tepat (150.000 - 130.000 = 20.000)');
$bajuAfterOk = Product::findByBarcode('ANK-SET-01');
assertTrue((int) $bajuAfterOk['stok'] === $stokAwal - 2, 'Stok berkurang secara atomik setelah transaksi sukses');

$spoolBin = dirname(__DIR__) . '/storage/printer_spool/' . $resNormal['printer']['spool_file'];
assertTrue(file_exists($spoolBin), 'File spool biner ESC/POS tercipta');
$binContent = file_get_contents($spoolBin);
assertTrue(str_contains($binContent, "\x1bp\x00\x19\xfa"), 'Payload ESC/POS memuat sinyal buka cash drawer RJ-11 (ESC p 0 25 250)');

// 6. Transaksi DARURAT (Nota Susulan)
$resDarurat = $service->processTransaction(
    1,
    [['kode_barcode' => 'SPR-180-KTJ', 'jumlah_beli' => 1]],
    200000,
    'DARURAT',
    'NOTA-MANUAL-099',
    date('Y-m-d') . ' 10:15:00'
);
$trxDarurat = $resDarurat['transaction'];
assertTrue($trxDarurat['jenis_input'] === 'DARURAT' && $trxDarurat['no_nota_manual'] === 'NOTA-MANUAL-099', 'Nota susulan DARURAT tersimpan beserta no_nota_manual');

// 7. Pembatalan transaksi oleh PEMILIK & pemulihan stok
$service->cancelTransaction($trxNormal['no_struk'], 'Koreksi salah input qty');
$bajuAfterCancel = Product::findByBarcode('ANK-SET-01');
assertTrue((int) $bajuAfterCancel['stok'] === $stokAwal, 'Stok dikembalikan saat transaksi dibatalkan oleh PEMILIK');

// 8. Laporan & Ekspor Excel / PDF
$today = date('Y-m-d');
$summary = Transaction::summarizeByDateRange($today, $today);
$list = Transaction::filterByDateRange($today, $today);
assertTrue($summary['jumlah_transaksi'] === 1 && (float) $summary['total_pendapatan'] === 195000.0, 'Rekap laporan hanya menghitung transaksi SELESAI');

$exporter = new ReportExportService();
$pdf = $exporter->buildPdf('Laporan Uji', $today, $today, $summary, $list);
$xls = $exporter->buildExcelXml('Laporan Uji', $today, $today, $summary, $list);
assertTrue(str_starts_with($pdf, '%PDF-1.4'), 'Ekspor PDF menghasilkan header %PDF-1.4 valid');
assertTrue(str_contains($xls, '<Workbook') && str_contains($xls, 'NOTA-MANUAL-099'), 'Ekspor Excel XML memuat data transaksi');

// Cleanup test database
Database::resetConnection();
if (file_exists($testDb)) {
    unlink($testDb);
}

echo "\nRingkasan Pengujian: {$passed} PASS, {$failed} FAIL\n";
exit($failed > 0 ? 1 : 0);
