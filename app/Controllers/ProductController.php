<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Response;
use App\Core\Session;
use App\Models\Product;
use Throwable;

class ProductController
{
    public function index(): void
    {
        $kategori = trim((string) ($_GET['kategori'] ?? ''));
        $keyword = trim((string) ($_GET['q'] ?? ''));
        $products = Product::all($kategori ?: null, $keyword ?: null);

        Response::view('products/index', [
            'title' => 'Master Data Barang - Toko Pakaian Ipah Kids',
            'products' => $products,
            'categories' => Product::CATEGORIES,
            'selectedKategori' => $kategori,
            'keyword' => $keyword,
            'csrf' => Session::csrfToken(),
            'success' => Session::flash('success'),
            'error' => Session::flash('error'),
        ]);
    }

    public function store(): void
    {
        if (!Session::verifyCsrf($_POST['_csrf'] ?? null)) {
            Session::flash('error', 'Token keamanan tidak valid.');
            Response::redirect('/products');
            return;
        }

        $nama = trim((string) ($_POST['nama_barang'] ?? ''));
        $kategori = trim((string) ($_POST['kategori'] ?? ''));
        $ukuran = trim((string) ($_POST['ukuran'] ?? ''));
        $harga = (float) ($_POST['harga_jual'] ?? -1);
        $modal = $_POST['harga_modal'] ?? '';
        if (!is_string($modal) || ($modal !== '' && !preg_match('/^\d{1,10}(?:\.\d{1,2})?$/D', $modal))) {
            Session::flash('error', 'Harga modal harus berupa nominal yang valid atau dikosongkan.');
            Response::redirect('/products');
            return;
        }
        $stok = (int) ($_POST['stok'] ?? -1);

        if ($nama === '' || !in_array($kategori, Product::CATEGORIES, true) || $ukuran === '' || $harga < 0 || $stok < 0) {
            Session::flash('error', 'Semua field wajib diisi dengan nilai yang valid (harga & stok >= 0).');
            Response::redirect('/products');
            return;
        }

        try {
            $barcode = Product::createWithGeneratedBarcode([
                'nama_barang' => $nama,
                'kategori' => $kategori,
                'ukuran' => $ukuran,
                'harga_jual' => $harga,
                'harga_modal' => $modal === '' ? null : (float) $modal,
                'stok' => $stok,
            ]);

            if (!empty($_FILES['gambar']['name'] ?? '')) {
                $this->handleImageUpload($barcode, $_FILES['gambar']);
            }
            Session::flash('success', "Barang '{$nama}' berhasil ditambahkan dengan kode {$barcode}.");
        } catch (Throwable $e) {
            Session::flash('error', 'Gagal menambah barang: ' . $e->getMessage());
        }

        Response::redirect('/products');
    }

    public function update(): void
    {
        if (!Session::verifyCsrf($_POST['_csrf'] ?? null)) {
            Session::flash('error', 'Token keamanan tidak valid.');
            Response::redirect('/products');
            return;
        }

        $barcode = trim((string) ($_POST['kode_barcode'] ?? ''));
        $nama = trim((string) ($_POST['nama_barang'] ?? ''));
        $kategori = trim((string) ($_POST['kategori'] ?? ''));
        $ukuran = trim((string) ($_POST['ukuran'] ?? ''));
        $harga = (float) ($_POST['harga_jual'] ?? -1);
        $modal = $_POST['harga_modal'] ?? '';
        if (!is_string($modal) || ($modal !== '' && !preg_match('/^\d{1,10}(?:\.\d{1,2})?$/D', $modal))) {
            Session::flash('error', 'Harga modal harus berupa nominal yang valid atau dikosongkan.');
            Response::redirect('/products');
            return;
        }
        $stok = (int) ($_POST['stok'] ?? -1);

        if ($barcode === '' || $nama === '' || !in_array($kategori, Product::CATEGORIES, true) || $ukuran === '' || $harga < 0 || $stok < 0) {
            Session::flash('error', 'Data pembaruan barang tidak valid.');
            Response::redirect('/products');
            return;
        }

        try {
            $updated = Product::update($barcode, [
                'nama_barang' => $nama,
                'kategori' => $kategori,
                'ukuran' => $ukuran,
                'harga_jual' => $harga,
                'harga_modal' => $modal === '' ? null : (float) $modal,
                'stok' => $stok,
            ]);
            if ($updated && !empty($_FILES['gambar']['name'] ?? '')) {
                $this->handleImageUpload($barcode, $_FILES['gambar']);
            }
            Session::flash($updated ? 'success' : 'error', $updated ? "Barang '{$nama}' berhasil diperbarui." : 'Barang tidak ditemukan.');
        } catch (Throwable $e) {
            Session::flash('error', 'Gagal memperbarui barang: ' . $e->getMessage());
        }

        Response::redirect('/products');
    }

    public function updateStatus(): void
    {
        $active = $_POST['aktif'] ?? null;
        $barcode = trim((string) ($_POST['kode_barcode'] ?? ''));
        if (!Session::verifyCsrf($_POST['_csrf'] ?? null) || !in_array($active, ['0', '1'], true) || $barcode === '') {
            Session::flash('error', 'Permintaan perubahan status tidak valid.');
            Response::redirect('/products');
            return;
        }

        $updated = Product::setActive($barcode, $active === '1');
        Session::flash($updated ? 'success' : 'error', $updated
            ? ($active === '1' ? 'Barang diaktifkan kembali.' : 'Barang dinonaktifkan.')
            : 'Status barang tidak berubah.');
        Response::redirect('/products');
    }

    public function destroy(): void
    {
        if (!Session::verifyCsrf($_POST['_csrf'] ?? null)) {
            Session::flash('error', 'Token keamanan tidak valid.');
            Response::redirect('/products');
            return;
        }

        $barcode = trim((string) ($_POST['kode_barcode'] ?? ''));
        try {
            $deleted = Product::delete($barcode);
            if ($deleted) {
                $this->removeExistingImages($barcode);
            }
            Session::flash($deleted ? 'success' : 'error', $deleted ? 'Barang berhasil dihapus.' : 'Barang tidak ditemukan.');
        } catch (Throwable $e) {
            Session::flash('error', 'Barang tidak dapat dihapus karena sudah tercatat pada riwayat transaksi.');
        }

        Response::redirect('/products');
    }

    private function handleImageUpload(string $barcode, array $file): void
    {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            throw new \RuntimeException('Upload gambar gagal (kode error: ' . (int) ($file['error'] ?? -1) . ').');
        }
        if (($file['size'] ?? 0) > 5 * 1024 * 1024) {
            throw new \RuntimeException('Ukuran gambar maksimal 5 MB.');
        }

        $tmpPath = (string) ($file['tmp_name'] ?? '');
        $info = @getimagesize($tmpPath);
        $mime = is_array($info) ? ($info['mime'] ?? '') : '';
        $extMap = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
        ];
        if (!isset($extMap[$mime])) {
            throw new \RuntimeException('Format gambar harus JPG, PNG, atau WEBP.');
        }

        $dir = Product::imageDirectory();
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }

        $this->removeExistingImages($barcode);
        $dest = $dir . '/' . Product::safeImageBase($barcode) . '.' . $extMap[$mime];
        if (!move_uploaded_file($tmpPath, $dest)) {
            throw new \RuntimeException('Gagal menyimpan file gambar ke server.');
        }
    }

    private function removeExistingImages(string $barcode): void
    {
        $dir = Product::imageDirectory();
        $base = Product::safeImageBase($barcode);
        foreach (['jpg', 'jpeg', 'png', 'webp'] as $ext) {
            $path = $dir . '/' . $base . '.' . $ext;
            if (is_file($path)) {
                @unlink($path);
            }
        }
    }
}
