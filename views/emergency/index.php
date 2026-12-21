<div class="alert alert-warning">
  <strong>Catat Nota Mati Lampu (Susulan):</strong> Gunakan halaman ini untuk memasukkan transaksi dari nota kertas yang dicatat saat listrik padam agar stok dan uang kas tetap tercatat rapi.
</div>

<div id="emg-alert"></div>

<div class="grid-pos">
  <div>
    <div class="card">
      <h3 class="card-title">Isi Data Nota Kertas &amp; Barang Terjual</h3>

      <div class="form-row">
        <div class="form-group">
          <label for="no-nota-manual">Nomor Nota Manual *</label>
          <input type="text" id="no-nota-manual" placeholder="Contoh: NOTA-DRT-001" required>
        </div>
        <div class="form-group">
          <label for="waktu-aktual">Tanggal &amp; Jam Kejadian Transaksi *</label>
          <input type="datetime-local" id="waktu-aktual" value="<?= date('Y-m-d\TH:i') ?>" required>
        </div>
      </div>

      <div class="form-row">
        <div class="form-group" style="flex:2;">
          <label for="emg-product">Pilih Barang (Klik Gambar di Bawah atau Pilih Daftar)</label>
          <select id="emg-product">
            <option value="">-- Pilih Barang --</option>
            <?php foreach ($products as $p): ?>
              <option value="<?= htmlspecialchars($p['kode_barcode']) ?>" <?= (int) $p['stok'] <= 0 ? 'disabled' : '' ?>>
                [<?= htmlspecialchars($p['kategori']) ?>] <?= htmlspecialchars($p['nama_barang']) ?> (<?= htmlspecialchars($p['ukuran']) ?>) - Rp <?= number_format((float) $p['harga_jual'], 0, ',', '.') ?> | Stok: <?= (int) $p['stok'] ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group" style="flex:0 0 100px;">
          <label for="emg-qty">Jumlah</label>
          <input type="number" id="emg-qty" min="1" value="1">
        </div>
        <div class="form-group" style="flex:0 0 auto; align-self:flex-end;">
          <button type="button" class="btn btn-primary" onclick="addEmgItem()">Tambah</button>
        </div>
      </div>

      <div class="table-wrap">
        <table class="table-bordered">
          <thead>
            <tr>
              <th>Barang</th>
              <th class="text-right">Harga</th>
              <th class="text-right">Jumlah</th>
              <th class="text-right">Subtotal</th>
              <th>Hapus</th>
            </tr>
          </thead>
          <tbody id="emg-cart-body">
            <tr><td colspan="5" style="text-align:center; color:var(--muted);">Belum ada item ditambahkan.</td></tr>
          </tbody>
        </table>
      </div>
    </div>

    <div class="card">
      <h3 class="card-title">
        <span>Pilih Barang dari Gambar</span>
        <span style="font-size:0.78rem; font-weight:500; color:var(--muted);">Klik gambar untuk langsung masuk daftar nota</span>
      </h3>

      <div class="catalog-layout">
        <aside class="catalog-sidebar">
          <div class="catalog-sidebar-title">Kategori</div>
          <div class="catalog-cat-list" id="emg-catalog-categories"></div>
        </aside>

        <div>
          <div class="catalog-toolbar">
            <input type="text" id="emg-catalog-search" class="catalog-search" placeholder="Cari nama pakaian, ukuran, atau kode...">
          </div>
          <div class="catalog-grid" id="emg-catalog-grid"></div>
        </div>
      </div>
    </div>
  </div>

  <div class="card">
    <h3 class="card-title">Ringkasan Pembayaran</h3>
    <div class="total-banner">
      <span>Total Nota</span>
      <span class="amount" id="emg-total">Rp 0</span>
    </div>

    <div class="form-group">
      <label for="emg-bayar">Uang Tunai yang Dibayarkan (Rp)</label>
      <input type="number" id="emg-bayar" min="0" step="500" placeholder="Masukkan uang tunai sesuai nota...">
    </div>

    <div class="total-banner" style="background:#f0fdf4; border-color:#bbf7d0;">
      <span>Kembalian</span>
      <span class="amount" id="emg-change" style="color:var(--success);">Rp 0</span>
    </div>

    <button type="button" class="btn btn-warning btn-block" onclick="submitEmergency()">
      Simpan Nota Susulan
    </button>
  </div>
</div>

<script>
const CSRF_TOKEN = <?= json_encode($csrf) ?>;
const PRODUCTS_MAP = {};
<?php foreach ($products as $p): ?>
PRODUCTS_MAP[<?= json_encode($p['kode_barcode']) ?>] = {
  kode_barcode: <?= json_encode($p['kode_barcode']) ?>,
  nama_barang: <?= json_encode($p['nama_barang']) ?>,
  kategori: <?= json_encode($p['kategori']) ?>,
  ukuran: <?= json_encode($p['ukuran']) ?>,
  harga_jual: <?= (float) $p['harga_jual'] ?>,
  stok: <?= (int) $p['stok'] ?>,
  image_url: <?= json_encode(\App\Models\Product::imageUrl($p['kode_barcode'])) ?>
};
<?php endforeach; ?>

let emgCart = [];
let emgActiveCategory = 'SEMUA';
let emgSelectedBarcode = null;
const emgSelectedSizes = {};

const formatRp = (n) => 'Rp ' + Math.round(n).toLocaleString('id-ID');

function escapeHtml(str) {
  return String(str).replace(/[&<>"']/g, (m) => ({
    '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
  }[m]));
}

function getEmgSizeOptions(prod) {
  let opts = [];
  if (prod.kategori === 'ANAK') {
    opts = ['S (1-2 Thn)', 'M (3-4 Thn)', 'L (5-6 Thn)', 'XL (7-8 Thn)'];
  } else if (prod.kategori === 'DEWASA') {
    opts = prod.ukuran === 'All Size' ? ['All Size', 'S', 'M', 'L', 'XL'] : ['S', 'M', 'L', 'XL', 'XXL'];
  } else if (prod.kategori === 'SEPRAI') {
    opts = ['120x200', '160x200', '180x200'];
  }
  if (prod.ukuran && !opts.includes(prod.ukuran)) opts.unshift(prod.ukuran);
  return opts;
}

function getEmgSelectedSize(prod) {
  return emgSelectedSizes[prod.kode_barcode] || prod.ukuran;
}

function getEmgQtyByBarcode(code) {
  return emgCart.filter(c => c.kode_barcode === code).reduce((s, c) => s + c.jumlah_beli, 0);
}

function getEmgFallbackSvg(prod) {
  const fill = prod.kategori === 'SEPRAI' ? '#d9ece3' : (prod.kategori === 'ANAK' ? '#e5efe2' : '#ebe4d8');
  const stroke = prod.kategori === 'SEPRAI' ? '#2f6f55' : (prod.kategori === 'ANAK' ? '#3d6338' : '#6b5335');
  return `<svg viewBox="0 0 64 64" fill="none" xmlns="http://www.w3.org/2000/svg">
    <path d="M22 12L10 20L15 30L21 27V52H43V27L49 30L54 20L42 12L36 16C33.5 17.5 30.5 17.5 28 16L22 12Z" fill="${fill}" stroke="${stroke}" stroke-width="2.2" stroke-linejoin="round"/>
  </svg>`;
}

function renderEmgCategories() {
  const container = document.getElementById('emg-catalog-categories');
  const all = Object.values(PRODUCTS_MAP);
  const counts = {
    SEMUA: all.length,
    ANAK: all.filter(p => p.kategori === 'ANAK').length,
    DEWASA: all.filter(p => p.kategori === 'DEWASA').length,
    SEPRAI: all.filter(p => p.kategori === 'SEPRAI').length
  };
  const labels = [
    ['SEMUA', 'Semua Produk'],
    ['ANAK', 'Baju Anak'],
    ['DEWASA', 'Baju Dewasa'],
    ['SEPRAI', 'Seprai']
  ];
  container.innerHTML = labels.map(([key, label]) => `
    <button type="button" class="catalog-cat-btn ${emgActiveCategory === key ? 'active' : ''}" onclick="setEmgCategory('${key}')">
      <span>${label}</span>
      <span class="catalog-cat-count">${counts[key]}</span>
    </button>
  `).join('');
}

function setEmgCategory(cat) {
  emgActiveCategory = cat;
  renderEmgCategories();
  renderEmgCatalog();
}

function renderEmgCatalog() {
  const grid = document.getElementById('emg-catalog-grid');
  const keyword = (document.getElementById('emg-catalog-search').value || '').trim().toLowerCase();
  const items = Object.values(PRODUCTS_MAP).filter((p) => {
    if (emgActiveCategory !== 'SEMUA' && p.kategori !== emgActiveCategory) return false;
    if (!keyword) return true;
    return p.nama_barang.toLowerCase().includes(keyword)
      || p.ukuran.toLowerCase().includes(keyword)
      || p.kode_barcode.toLowerCase().includes(keyword);
  });

  if (items.length === 0) {
    grid.innerHTML = '<div style="grid-column:1/-1; text-align:center; padding:1.5rem; color:var(--muted);">Tidak ada barang yang cocok.</div>';
    return;
  }

  grid.innerHTML = items.map((p) => {
    const qtyInCart = getEmgQtyByBarcode(p.kode_barcode);
    const isOut = p.stok <= 0;
    const catClass = 'badge-' + p.kategori.toLowerCase();
    const stockClass = isOut ? 'is-zero' : (p.stok <= 5 ? 'is-low' : '');
    const activeSize = getEmgSelectedSize(p);
    const sizeOptions = getEmgSizeOptions(p);
    const imgUrl = p.image_url || '';

    return `
      <div class="catalog-card ${emgSelectedBarcode === p.kode_barcode ? 'is-selected' : ''} ${isOut ? 'is-out' : ''}"
           onclick="selectEmgCard('${escapeHtml(p.kode_barcode)}')"
           title="Klik untuk menambahkan ${escapeHtml(p.nama_barang)} (${escapeHtml(activeSize)})">
        <div class="catalog-thumb">
          <span class="catalog-badge-cat ${catClass}">${escapeHtml(p.kategori)}</span>
          ${qtyInCart > 0 ? `<span class="catalog-badge-qty">${qtyInCart}x</span>` : ''}
          ${imgUrl ? `
            <img src="${imgUrl}" alt="${escapeHtml(p.nama_barang)}" loading="lazy"
                 onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
            <div style="display:none; width:100%; height:100%; align-items:center; justify-content:center;">
              ${getEmgFallbackSvg(p)}
            </div>
          ` : `
            <div style="display:flex; width:100%; height:100%; align-items:center; justify-content:center;">
              ${getEmgFallbackSvg(p)}
            </div>
          `}
        </div>
        <div class="catalog-body">
          <div class="catalog-name">${escapeHtml(p.nama_barang)}</div>
          <div class="catalog-size-row" onclick="event.stopPropagation()">
            ${sizeOptions.map(sz => `
              <button type="button"
                      class="size-pill ${sz === activeSize ? 'active' : ''}"
                      onclick="selectEmgSize('${escapeHtml(p.kode_barcode)}', '${escapeHtml(sz)}', event)">
                ${escapeHtml(sz)}
              </button>
            `).join('')}
          </div>
          <div class="catalog-footer">
            <span class="catalog-price">${formatRp(p.harga_jual)}</span>
            <span class="catalog-stock ${stockClass}">${isOut ? 'Habis' : 'Stok: ' + p.stok}</span>
          </div>
        </div>
      </div>
    `;
  }).join('');
}

function selectEmgSize(code, size, event) {
  if (event) event.stopPropagation();
  emgSelectedSizes[code] = size;
  renderEmgCatalog();
}

function selectEmgCard(code) {
  const prod = PRODUCTS_MAP[code];
  if (!prod) return;
  if (prod.stok <= 0) {
    showEmgAlert(`Stok "${prod.nama_barang}" habis.`);
    return;
  }
  emgSelectedBarcode = code;
  const select = document.getElementById('emg-product');
  if (select) select.value = code;
  const qty = parseInt(document.getElementById('emg-qty').value || '1', 10);
  addProductToEmgCart(prod, qty > 0 ? qty : 1, getEmgSelectedSize(prod));
}

document.getElementById('emg-catalog-search').addEventListener('input', renderEmgCatalog);

function showEmgAlert(msg, type = 'error') {
  document.getElementById('emg-alert').innerHTML = `<div class="alert alert-${type}">${msg}</div>`;
}

document.getElementById('emg-bayar').addEventListener('input', updateEmgSummary);

function addEmgItem() {
  const code = document.getElementById('emg-product').value;
  const qty = parseInt(document.getElementById('emg-qty').value || '1', 10);
  if (!code || !PRODUCTS_MAP[code] || qty <= 0) return;
  const prod = PRODUCTS_MAP[code];
  addProductToEmgCart(prod, qty, getEmgSelectedSize(prod));
}

function addProductToEmgCart(prod, qty, chosenSize) {
  const currentQty = getEmgQtyByBarcode(prod.kode_barcode);
  if (currentQty + qty > prod.stok) {
    showEmgAlert(`Stok "${prod.nama_barang}" tidak mencukupi (sisa ${prod.stok}).`);
    return;
  }

  const existing = emgCart.find(i => i.kode_barcode === prod.kode_barcode && i.ukuran === chosenSize);
  if (existing) {
    existing.jumlah_beli += qty;
  } else {
    emgCart.push({
      kode_barcode: prod.kode_barcode,
      nama_barang: prod.nama_barang,
      ukuran: chosenSize,
      harga_jual: prod.harga_jual,
      image_url: prod.image_url,
      jumlah_beli: qty
    });
  }
  renderEmgCart();
}

function removeEmgItem(idx) {
  emgCart.splice(idx, 1);
  renderEmgCart();
}

function renderEmgCart() {
  const tbody = document.getElementById('emg-cart-body');
  if (emgCart.length === 0) {
    tbody.innerHTML = '<tr><td colspan="5" style="text-align:center; color:var(--muted);">Belum ada item ditambahkan.</td></tr>';
  } else {
    tbody.innerHTML = emgCart.map((i, idx) => `
      <tr>
        <td>
          <div style="display:flex; align-items:center; gap:0.5rem;">
            ${i.image_url ? `<img src="${i.image_url}" alt="" style="width:36px; height:36px; object-fit:cover; border-radius:6px; border:1px solid #e2d9ca;">` : ''}
            <div>
              <strong>${escapeHtml(i.nama_barang)}</strong><br>
              <small style="color:var(--muted);">Ukuran: <b>${escapeHtml(i.ukuran)}</b></small>
            </div>
          </div>
        </td>
        <td class="text-right">${formatRp(i.harga_jual)}</td>
        <td class="text-right">${i.jumlah_beli}</td>
        <td class="text-right"><strong>${formatRp(i.harga_jual * i.jumlah_beli)}</strong></td>
        <td><button type="button" class="btn btn-sm btn-danger" onclick="removeEmgItem(${idx})">Hapus</button></td>
      </tr>
    `).join('');
  }
  updateEmgSummary();
  renderEmgCatalog();
}

function updateEmgSummary() {
  const total = emgCart.reduce((s, i) => s + i.harga_jual * i.jumlah_beli, 0);
  const bayar = parseFloat(document.getElementById('emg-bayar').value || '0');
  document.getElementById('emg-total').textContent = formatRp(total);
  document.getElementById('emg-change').textContent = formatRp(Math.max(0, bayar - total));
}

async function submitEmergency() {
  const noNota = document.getElementById('no-nota-manual').value.trim();
  const waktu = document.getElementById('waktu-aktual').value;
  const bayar = parseFloat(document.getElementById('emg-bayar').value || '0');

  if (!noNota) { showEmgAlert('Nomor nota manual wajib diisi.'); return; }
  if (!waktu) { showEmgAlert('Waktu transaksi aktual wajib diisi.'); return; }
  if (emgCart.length === 0) { showEmgAlert('Tambahkan minimal 1 barang.'); return; }

  const aggregatedItems = Object.values(emgCart.reduce((acc, item) => {
    if (!acc[item.kode_barcode]) {
      acc[item.kode_barcode] = { kode_barcode: item.kode_barcode, jumlah_beli: 0 };
    }
    acc[item.kode_barcode].jumlah_beli += item.jumlah_beli;
    return acc;
  }, {}));

  const res = await fetch('/api/emergency/store', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({
      _csrf: CSRF_TOKEN,
      no_nota_manual: noNota,
      waktu_transaksi: waktu,
      nominal_bayar: bayar,
      items: aggregatedItems
    })
  });
  const json = await res.json();
  if (!json.success) {
    showEmgAlert(json.message);
    return;
  }

  showEmgAlert(`Nota susulan ${json.data.transaction.no_struk} (Ref: ${noNota}) berhasil disinkronkan!`, 'success');
  emgCart.forEach(item => {
    if (PRODUCTS_MAP[item.kode_barcode]) {
      PRODUCTS_MAP[item.kode_barcode].stok -= item.jumlah_beli;
    }
  });
  emgCart = [];
  emgSelectedBarcode = null;
  document.getElementById('no-nota-manual').value = '';
  document.getElementById('emg-bayar').value = '';
  document.getElementById('emg-product').value = '';
  renderEmgCart();
}

renderEmgCategories();
renderEmgCatalog();
</script>
