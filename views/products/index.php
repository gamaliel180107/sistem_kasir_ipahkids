<?php if (!empty($success)): ?>
  <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
<?php endif; ?>
<?php if (!empty($error)): ?>
  <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
<?php endif; ?>

<div class="card">
  <h3 class="card-title">Daftar Master Barang</h3>
  <form method="GET" action="/products" class="form-row" style="margin-bottom:1rem;">
    <div class="form-group">
      <select name="kategori">
        <option value="">-- Semua Kategori --</option>
        <?php foreach ($categories as $cat): ?>
          <option value="<?= $cat ?>" <?= $selectedKategori === $cat ? 'selected' : '' ?>><?= $cat ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="form-group" style="flex:2;">
      <input type="text" name="q" value="<?= htmlspecialchars($keyword) ?>" placeholder="Cari barcode, nama barang, atau ukuran...">
    </div>
    <div class="form-group" style="flex:0 0 auto;">
      <button type="submit" class="btn btn-outline">Filter</button>
    </div>
  </form>

<details style="margin-bottom:1rem;">
  <summary class="btn btn-primary">+ Tambah Barang</summary>
  <form method="POST" action="/products/store" enctype="multipart/form-data">
    <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf) ?>">
    <div class="form-row">
      <div class="form-group" style="flex:2;">
        <label>Nama Barang *</label>
        <input type="text" name="nama_barang" required placeholder="Contoh: Setelan Baju Anak Katun">
      </div>
      <div class="form-group">
        <label>Kategori *</label>
        <select name="kategori" required>
          <?php foreach ($categories as $cat): ?>
            <option value="<?= $cat ?>"><?= $cat ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group">
        <label>Ukuran *</label>
        <input type="text" name="ukuran" required placeholder="S / M / L / 180x200">
      </div>
      <div class="form-group">
        <label for="new-product-cost">Harga Modal (Rp)</label>
        <input type="number" id="new-product-cost" name="harga_modal" min="0" step="0.01" placeholder="Isi jika diketahui">
      </div>
      <div class="form-group">
        <label>Harga Jual (Rp) *</label>
        <input type="number" name="harga_jual" min="0" step="500" required>
      </div>
      <div class="form-group">
        <label>Stok Awal *</label>
        <input type="number" name="stok" min="0" required>
      </div>
      <div class="form-group" style="flex:1.4;">
        <label>Foto Baju (JPG/PNG/WEBP)</label>
        <input type="file" name="gambar" accept="image/jpeg,image/png,image/webp">
      </div>
    </div>
    <button type="submit" class="btn btn-primary">Simpan Barang</button>
  </form>
</details>

  <div class="table-wrap">
    <table id="master-products">
      <thead>
        <tr>
          <th scope="col">No.</th>
          <th>Foto</th>
          <th scope="col" class="product-barcode">Barcode</th>
          <th scope="col" class="product-name">Nama Barang</th>
          <th>Kategori</th>
          <th scope="col" class="product-size">Ukuran</th>
          <th class="text-right">Harga Modal</th>
          <th class="text-right">Harga Jual</th>
          <th class="text-right">Stok</th>
          <th>Status</th>
          <th>Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($products as $index => $p): ?>
          <?php $imgUrl = \App\Models\Product::imageUrl($p['kode_barcode']); ?>
          <?php $formId = 'edit-product-' . $index; ?>
          <tr>
              <td class="product-row-number"><?= $index + 1 ?></td>
              <td>
                <div class="master-thumb-cell">
                  <?php if ($imgUrl): ?>
                    <img src="<?= htmlspecialchars($imgUrl) ?>" alt="<?= htmlspecialchars($p['nama_barang']) ?>" class="master-thumb-img">
                  <?php else: ?>
                    <img src="" alt="" class="master-thumb-img" style="display:none;">
                    <div class="master-thumb-empty">Belum<br>ada foto</div>
                  <?php endif; ?>
                  <label hidden data-edit-field class="btn btn-sm btn-outline master-upload-btn" title="Pilih foto baru lalu klik Simpan">
                    Ganti Foto
                    <input type="file" name="gambar" form="<?= $formId ?>" accept="image/jpeg,image/png,image/webp" style="display:none;" onchange="previewRowImage(this)">
                  </label>
                </div>
              </td>
              <td class="product-barcode"><code><?= htmlspecialchars($p['kode_barcode']) ?></code></td>
              <td class="product-name"><span class="product-name-label" data-read-field><?= htmlspecialchars($p['nama_barang']) ?></span><input hidden disabled data-edit-field form="<?= $formId ?>" type="text" name="nama_barang" value="<?= htmlspecialchars($p['nama_barang']) ?>" required></td>
              <td>
                <span data-read-field><?= htmlspecialchars($p['kategori']) ?></span>
                <select hidden disabled data-edit-field form="<?= $formId ?>" name="kategori">
                  <?php foreach ($categories as $cat): ?>
                    <option value="<?= $cat ?>" <?= $p['kategori'] === $cat ? 'selected' : '' ?>><?= $cat ?></option>
                  <?php endforeach; ?>
                </select>
              </td>
              <td class="product-size"><span class="product-size-label" data-read-field><?= htmlspecialchars($p['ukuran']) ?></span><input hidden disabled data-edit-field form="<?= $formId ?>" type="text" name="ukuran" value="<?= htmlspecialchars($p['ukuran']) ?>" required style="width:110px;"></td>
              <td class="text-right product-price">
                <span data-read-field><?= $p['harga_modal'] === null ? '—' : 'Rp ' . number_format((float) $p['harga_modal'], (float) $p['harga_modal'] === floor((float) $p['harga_modal']) ? 0 : 2, ',', '.') ?></span>
                <input hidden disabled data-edit-field form="<?= $formId ?>" type="number" name="harga_modal" value="<?= htmlspecialchars((string) $p['harga_modal']) ?>" min="0" step="0.01" aria-label="Harga modal">
              </td>
              <td class="text-right product-price"><span data-read-field><?= 'Rp ' . number_format((float) $p['harga_jual'], 0, ',', '.') ?></span><input hidden disabled data-edit-field form="<?= $formId ?>" type="number" name="harga_jual" value="<?= (float) $p['harga_jual'] ?>" min="0" step="500" required style="width:115px;"></td>
              <td><span data-read-field><?= (int) $p['stok'] ?></span><input hidden disabled data-edit-field form="<?= $formId ?>" type="number" name="stok" value="<?= (int) $p['stok'] ?>" min="0" required style="width:80px;"></td>
              <td><?= (int) $p['aktif'] === 1 ? 'Aktif' : 'Nonaktif' ?></td>
              <td style="white-space:nowrap;">
                <button type="button" class="btn btn-sm btn-outline" data-read-field onclick="setProductEditing(this, true)">Edit</button>
                <form id="<?= $formId ?>" method="POST" action="/products/update" enctype="multipart/form-data" style="display:inline;">
                  <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf) ?>">
                  <input type="hidden" name="kode_barcode" value="<?= htmlspecialchars($p['kode_barcode']) ?>">
                  <button hidden disabled data-edit-field type="submit" class="btn btn-sm btn-success">Simpan</button>
                  <button hidden data-edit-field type="button" class="btn btn-sm btn-outline" onclick="setProductEditing(this, false)">Batal</button>
                </form>
                <form data-read-field method="POST" action="/products/status" style="display:inline;">
                  <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf) ?>">
                  <input type="hidden" name="kode_barcode" value="<?= htmlspecialchars($p['kode_barcode']) ?>">
                  <input type="hidden" name="aktif" value="<?= (int) $p['aktif'] === 1 ? '0' : '1' ?>">
                  <button type="submit" class="btn btn-sm btn-outline"><?= (int) $p['aktif'] === 1 ? 'Nonaktifkan' : 'Aktifkan' ?></button>
                </form>
              </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<style>
  #master-products .product-size { min-width: 8.75rem; text-align: center; }
  #master-products .product-size-label {
    display: inline-block;
    padding: .18rem .38rem;
    border: 1px solid #7796a4;
    border-radius: .35rem;
    background: #365768;
    color: #edf6fa;
    white-space: nowrap;
  }
  #master-products [hidden] { display: none; }
  form[action="/products/store"] .form-row {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(min(100%, 165px), 1fr));
    align-items: start;
  }
  .app-theme .container #master-products th,
  .app-theme .container #master-products td {
    padding: .65rem .75rem;
    border: 1px solid #6b8898;
    vertical-align: middle;
  }
  .app-theme .container #master-products tbody tr:nth-child(even) { background: #2c4d5c; }
  #master-products .product-row-number { text-align: center; font-weight: 700; }
  #master-products .product-row-number,
  #master-products .product-price { white-space: nowrap; font-variant-numeric: tabular-nums; }
  #master-products input[name="harga_modal"] { width: 115px; }
  #master-products .product-name { min-width: 13rem; text-align: left; }
  #master-products .product-name-label {
    font-weight: 600;
    line-height: 1.45;
    white-space: normal;
    overflow-wrap: anywhere;
    text-wrap: pretty;
  }
  #master-products .product-name input { min-width: 0; }
  #master-products .product-barcode { text-align: center; white-space: nowrap; }
  #master-products .product-barcode code {
    display: inline-block;
    padding: .16rem .4rem;
    border: 1px solid #668896;
    border-radius: .3rem;
    background: #294957;
    color: #e2f1f5;
    font: .8rem/1.35 Consolas, 'Courier New', monospace;
  }
</style>
<script src="/assets/product-thumbnails.js?v=<?= filemtime(dirname(__DIR__, 2) . '/public/assets/product-thumbnails.js') ?>" defer></script>
<script>
function setProductEditing(button, editing) {
  const row = button.closest('tr');
  const form = row.querySelector('form[action="/products/update"]');
  if (!editing) {
    form.reset();
    const image = row.querySelector('.master-thumb-img');
    const placeholder = row.querySelector('.master-thumb-empty');
    image.src = image.dataset.initialSrc;
    image.style.display = image.dataset.initialSrc ? 'block' : 'none';
    if (placeholder) placeholder.style.display = image.dataset.initialSrc ? 'none' : '';
    form.querySelector('button[type="submit"]').textContent = 'Simpan';
  } else {
    const image = row.querySelector('.master-thumb-img');
    image.dataset.initialSrc = image.getAttribute('src') || '';
  }
  row.querySelectorAll('[data-read-field]').forEach(field => field.hidden = editing);
  row.querySelectorAll('[data-edit-field]').forEach(field => {
    field.hidden = !editing;
    if ('disabled' in field) field.disabled = !editing;
  });
}
function previewRowImage(input) {
  const file = input.files && input.files[0];
  if (!file) return;
  const cell = input.closest('.master-thumb-cell');
  const img = cell.querySelector('.master-thumb-img');
  const empty = cell.querySelector('.master-thumb-empty');
  const reader = new FileReader();
  reader.onload = function (e) {
    img.src = e.target.result;
    img.style.display = 'block';
    if (empty) empty.style.display = 'none';
  };
  reader.readAsDataURL(file);

  const row = input.closest('tr');
  const saveBtn = row && row.querySelector('button[type="submit"].btn-success');
  if (saveBtn) {
    saveBtn.textContent = 'Simpan *';
  }
}
</script>
