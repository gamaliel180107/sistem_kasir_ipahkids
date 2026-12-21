<style>
  .cart-table th,
  .cart-table td {
    padding: 0.65rem 0.45rem;
    vertical-align: middle;
  }

  .cart-table th:first-child,
  .cart-table td:first-child {
    padding-left: 0.75rem;
  }

  .cart-table .cart-center {
    text-align: center;
  }

  .cart-table td:first-child:not([colspan]) {
    width: 100%;
    min-width: 8.5rem;
  }

  .cart-table .cart-product-photo {
    width: 4rem;
    height: 4rem;
    margin-bottom: 0.4rem;
  }

  .cart-table .cart-product-photo img,
  .cart-table .cart-product-photo svg {
    width: 100%;
    height: 100%;
    object-fit: contain;
    border-radius: 0.35rem;
  }

  .cart-table .cart-product-name {
    display: block;
    line-height: 1.35;
    overflow-wrap: anywhere;
  }

  .cart-table .cart-product-details {
    display: flex;
    flex-wrap: wrap;
    gap: 0.15rem 0.55rem;
    margin-top: 0.3rem;
    color: var(--muted);
    line-height: 1.35;
  }

  .cart-table .cart-product-details span,
  .cart-table .cart-price {
    white-space: nowrap;
  }

  .cart-table .cart-quantity {
    display: inline-flex;
    align-items: center;
    gap: 0.25rem;
    font-weight: 700;
  }

  .cart-table .cart-quantity .btn {
    display: inline-grid;
    place-items: center;
    width: 1.7rem;
    height: 1.7rem;
    padding: 0;
  }
  .pos-workflow {
    position: relative;
    display: grid;
    grid-template-columns: minmax(0, 1.6fr) minmax(0, 1fr);
    gap: 1rem;
    align-items: start;
  }
  .pos-workflow > .card {
    margin: 0;
    padding: 1rem;
    min-width: 0;
    border-radius: .85rem;
    border: 2px solid #91d6df;
    background: linear-gradient(145deg, #367888, #2e6877);
    color: #f1fafb;
    box-shadow: 0 12px 32px #080f2080, 0 0 0 1px #91d6df88, 0 0 18px #68d1e34a, inset 0 2px 0 #b5eff360;
  }
  .pos-workflow .pos-search { grid-column: 1 / -1; }
  .pos-workflow .pos-search {
    border: 2px solid transparent;
    background: linear-gradient(145deg, #367888, #316b79) padding-box,
      linear-gradient(115deg, #79e1f0, #98e1ba, #ffb68a) border-box;
  }
  .pos-workflow .card-title { color: #f1fafb; gap: .6rem; }
  .pos-workflow > .card label { color: #f1fafb; }
  .pos-workflow .catalog-card { background: #264857; border-color: #638f9b; color: #f1fafb; }
  .pos-workflow .catalog-name { color: #f1fafb; }
  .pos-workflow .catalog-price { color: #ffd5ae; }
  .pos-workflow .catalog-stock.is-low { color: #ffd5ae; }
  .pos-workflow .catalog-stock.is-zero { color: #ffb9b9; }
  .pos-workflow #pos-search-results > .catalog-grid > div:only-child:not(.catalog-card) { color: #e1f0f2 !important; }
  .pos-workflow .pos-add { background: linear-gradient(#58c4cf, #32a6b5); color: #102d35; }

  .pos-workflow .table-wrap { border: 1px solid #638f9b; border-radius: .65rem; background: #243f4d; }
  .pos-workflow .cart-table thead { background: linear-gradient(90deg, #315563, #365e69, #3b646f); }
  .pos-workflow .cart-table th { background: transparent; color: #f1fafb; }
  .pos-workflow .cart-table th, .pos-workflow .cart-table td { border-color: #63838b; }
  .pos-workflow .cart-table .cart-product-details { color: #c4dce0; }
  .pos-workflow .cart-table .pos-cart-empty { padding: 1.25rem .6rem; text-align: center; }
  .pos-cart-empty strong, .pos-cart-empty small { display: block; }
  .pos-cart-empty small { color: #c4dce0; margin-top: .3rem; }
  .pos-cart-illustration { display: block; font-size: 3.6rem; line-height: 1.2; margin-bottom: .4rem; }
  .pos-cart-count { background: #fce6d6; color: #6f3a1e; }
  .pos-workflow .pos-total {
    flex-direction: column;
    align-items: flex-start;
    gap: .25rem;
    background: linear-gradient(120deg, #8fcfeb, #a6e1c0);
    border-color: #76bdc6;
    color: #153844;
  }
  .pos-workflow .pos-total .amount { font-size: 2rem; color: #153844; }
  .pos-payment-choices { display: flex; flex-wrap: wrap; gap: .5rem; }
  .pos-payment-choices .btn { flex: 1; white-space: nowrap; }
  .app-theme .pos-payment-choices .btn[aria-pressed="true"] { background: #397164; border-color: #9ad5ba; color: #fff; }
  #demo-qris-image:not([hidden]) { display: block; width: min(100%, 200px); height: auto; margin-inline: auto; }
  .pos-static-qr { width: min(100%, 224px); padding: 12px; margin-inline: auto; background: #fff; }
  .pos-static-qr-crop { position: relative; aspect-ratio: 1; overflow: hidden; }
  .pos-static-qr-crop img {
    position: absolute;
    width: 214.3%;
    max-width: none;
    height: auto;
    left: -57.1%;
    top: -125.7%;
  }
  .pos-workflow .pos-cart-card {
    align-self: stretch;
    display: flex;
    flex-direction: column;
  }

  .pos-workflow .pos-cart-card > .table-wrap { flex: 1; }

  .pos-workflow .pos-cart-card > .table-wrap:has(.pos-cart-empty) {
    display: flex;
  }

  .pos-workflow .pos-cart-card .cart-table:has(.pos-cart-empty) thead { height: 1px; }
  .pos-workflow .pos-cart-card .pos-cart-empty { vertical-align: middle; }
  @media (max-width: 820px) {
    .pos-workflow { grid-template-columns: minmax(0, 1fr); }
  }
  .pos-workflow #catalog-grid {
    grid-template-columns: repeat(auto-fill, minmax(min(100%, 134px), 148px));
    gap: .7rem;
  }
  .pos-workflow #catalog-grid .catalog-thumb { height: 105px; }
  .pos-workflow #catalog-grid .catalog-body { padding: .45rem .5rem .5rem; }
  .pos-workflow #catalog-grid .catalog-size-row { gap: .2rem; }
  .pos-workflow #catalog-grid .size-pill { padding: .11rem .24rem; white-space: nowrap; }
  .pos-workflow #catalog-grid .catalog-footer { padding-top: .25rem; }
  .pos-workflow .catalog-card.is-selected {
    border-color: #ffc45d;
    outline: 4px solid #ffc45d;
  }

  .pos-workflow .catalog-card.is-tapped::after {
    content: '';
    position: absolute;
    inset: 0;
    z-index: 2;
    pointer-events: none;
    border: 5px solid #ffe39a;
    border-radius: inherit;
    box-shadow: inset 0 0 0 1px #5b351f, inset 0 0 16px #ffc762a0;
    animation: pos-card-flash 720ms ease-out both;
  }

  @keyframes pos-card-flash {
    0%, 65% { opacity: 1; }
    35% { opacity: .5; }
    100% { opacity: 0; }
  }

  @media (prefers-reduced-motion: reduce) {
    .pos-workflow .catalog-card.is-tapped::after { animation: none; }
  }
  .pos-code-picker { position: relative; }
  .pos-code-options {
    position: absolute;
    z-index: 5;
    top: calc(100% + .35rem);
    left: 0;
    right: 0;
    max-height: 15rem;
    overflow: auto;
    padding: .3rem;
    border: 1px solid #8abdc7;
    border-radius: .55rem;
    background: #203d4c;
    box-shadow: 0 .45rem 1.2rem #101f2a88;
  }
  .pos-code-options button {
    display: block;
    width: 100%;
    padding: .5rem .65rem;
    border: 0;
    border-radius: .35rem;
    background: transparent;
    color: #eef7fa;
    text-align: left;
    cursor: pointer;
  }
  .pos-code-options button:hover,
  .pos-code-options button:focus-visible { background: #3b6471; }
</style>

<div id="pos-alert"></div>

<?php $isFollowUp = $isFollowUp ?? false; $isQrisDemo = !$isFollowUp && getenv('IPAH_QRIS_DEMO') === '1'; ?>
<div class="pos-workflow">
  <?php if ($isFollowUp): ?>
    <section class="card pos-search">
      <h2 class="card-title">Nota Susulan</h2>
      <div class="form-row">
        <div class="form-group">
          <label for="follow-up-date">Tanggal Transaksi</label>
          <input type="date" id="follow-up-date" required>
        </div>
        <div class="form-group">
          <label for="follow-up-time">Jam Transaksi (perkiraan)</label>
          <input type="time" id="follow-up-time" required>
        </div>
        <div class="form-group">
          <label for="follow-up-number">Nomor Nota Asli</label>
          <input type="text" id="follow-up-number" required placeholder="Contoh: NOTA-001">
        </div>
      </div>
    </section>
  <?php endif; ?>
    <div class="card pos-search">
      <h3 class="card-title">
        <span><span aria-hidden="true">📷</span> Cari Barang</span>
        <?php if (!$isFollowUp): ?>
          <button type="button" class="btn btn-sm pos-drawer" onclick="openDrawerManual()">Buka Laci Uang</button>
        <?php endif; ?>
      </h3>

      <div class="form-row">
        <div class="form-group" style="flex:2;">
          <label for="barcode-input">Ketik Kode Barang</label>
          <div class="pos-code-picker" id="pos-code-picker">
            <input type="text" id="barcode-input" placeholder="Contoh: ANK-PIY-01" autocomplete="off" aria-controls="pos-code-options" autofocus>
            <div class="pos-code-options" id="pos-code-options" role="group" aria-label="Pilihan kode barang" hidden></div>
          </div>
        </div>
        <div class="form-group" style="flex:0 0 auto; align-self:flex-end;">
          <button type="button" class="btn btn-primary pos-add" onclick="scanBarcode()">+ Tambah</button>
        </div>
      </div>

      <div class="form-group">
        <label for="catalog-search">Cari Nama Barang</label>
        <input type="search" id="catalog-search" placeholder="Contoh: Piyama atau kaos hitam">
      </div>
      <div id="pos-search-results" hidden>
        <div class="catalog-grid" id="catalog-grid" aria-live="polite"></div>
      </div>
    </div>

    <div class="card pos-cart-card">
      <h3 class="card-title"><span><span aria-hidden="true">🛒</span> Daftar Belanja Pelanggan</span><span class="badge pos-cart-count" id="pos-cart-count">0 Barang</span></h3>
      <div class="table-wrap">
        <table class="cart-table">
          <thead>
            <tr>
              <th>Barang</th>
              <th class="text-right">Harga</th>
              <th class="cart-center">Jumlah</th>
              <th class="text-right">Subtotal</th>
              <th class="cart-center">Hapus</th>
            </tr>
          </thead>
          <tbody id="cart-body">
            <tr><td colspan="5" class="pos-cart-empty"><span class="pos-cart-illustration" aria-hidden="true">🛒</span><strong>Belum ada barang di keranjang.</strong><small>Scan barcode atau cari nama barang untuk memulai.</small></td></tr>
          </tbody>
        </table>
      </div>
    </div>

    <div class="card">
      <h3 class="card-title"><span><span aria-hidden="true">💵</span> Pembayaran</span></h3>

      <div class="total-banner pos-total">
        <span>Total yang Harus Dibayar</span>
        <span class="amount" id="total-display">Rp 0</span>
      </div>
      <details id="total-adjustment" class="form-group">
        <summary style="cursor:pointer; font-weight:700;">Ubah Total</summary>
        <div class="form-group" style="margin-top:.6rem;">
          <label for="adjusted-total">Total Baru (Rp)</label>
          <input type="text" id="adjusted-total" inputmode="numeric" autocomplete="off">
        </div>
        <div class="form-group">
          <label for="adjustment-reason">Alasan Perubahan Total</label>
          <input type="text" id="adjustment-reason" list="adjustment-reasons" maxlength="160"
            placeholder="Pilih atau ketik alasan">
          <datalist id="adjustment-reasons">
            <option value="Menghabiskan stok lama">
            <option value="Pergantian musim tren">
            <option value="Produk ada cacat">
            <option value="Menarik minat pembeli">
          </datalist>
        </div>
      </details>

      <div class="form-group">
        <label id="payment-method-label">Metode Pembayaran</label>
        <?php if ($isFollowUp): ?>
          <input type="hidden" id="payment-method" value="TUNAI">
          <span class="badge badge-selesai">Tunai</span>
        <?php else: ?>
        <select id="payment-method" hidden>
          <option value="TUNAI">Tunai</option>
          <option value="QRIS">QRIS</option>
          <option value="TRANSFER">Transfer Bank</option>
        </select>
        <div class="pos-payment-choices" role="group" aria-labelledby="payment-method-label">
          <button type="button" class="btn btn-sm btn-outline" data-payment="TUNAI" aria-pressed="true">💵 Tunai</button>
          <button type="button" class="btn btn-sm btn-outline" data-payment="QRIS" aria-pressed="false">▦ QRIS</button>
          <button type="button" class="btn btn-sm btn-outline" data-payment="TRANSFER" aria-pressed="false">🏦 Transfer Bank</button>
        </div>
        <?php endif; ?>
      </div>
      <div id="qris-panel" class="form-group" hidden>
          <p><img src="/assets/images/qris-logo.svg" alt="QRIS" width="65" height="25"
            style="vertical-align:middle; background:#fff; border-radius:4px; padding:3px;">
            <strong>Ipah Kids</strong></p>
          <p>Total tagihan <strong id="qris-amount">Rp 0</strong> <span id="demo-qris-countdown" hidden></span></p>
        <?php if ($isQrisDemo): ?>
          <img id="demo-qris-image" alt="QR untuk membuka halaman pembayaran simulasi" width="200" height="200" hidden>
          <p id="demo-qris-status" role="status"></p>
        <?php else: ?>
        <div id="static-qris-details" hidden>
        <?php
        $qrisImage = '/assets/images/ipah-kids-qris.jpeg';
        ?>
        <?php if (is_file(dirname(__DIR__, 2) . '/public' . $qrisImage)): ?>
          <div class="pos-static-qr">
            <div class="pos-static-qr-crop">
              <img src="<?= htmlspecialchars($qrisImage) ?>" alt="Kode QRIS Ipah Kids">
            </div>
          </div>
          <p style="text-align:center;">Pindai kode dan masukkan jumlah tersebut di aplikasi pembayaran.</p>
        <?php else: ?>
          <p class="alert alert-warning">Kode QRIS toko belum tersedia.</p>
        <?php endif; ?>
        </div>
        <?php endif; ?>
      </div>

      <div id="transfer-panel" class="form-group" hidden>
        <p><strong>Jumlah transfer</strong> <span id="transfer-amount" aria-live="polite">Rp 0</span></p>
        <?php if ($bankTransfer['bank'] !== '' && $bankTransfer['account'] !== ''): ?>
          <p><?= htmlspecialchars($bankTransfer['bank']) ?> <strong><?= htmlspecialchars($bankTransfer['account']) ?></strong>
            <?= htmlspecialchars($bankTransfer['holder']) ?></p>
        <?php else: ?>
          <p>Gunakan rekening resmi toko yang disampaikan kasir.</p>
        <?php endif; ?>
        <p>Cocokkan nominal dengan mutasi rekening toko sebelum menyimpan.</p>
        <label for="transfer-confirmed" style="display:flex; align-items:center; gap:.5rem;">
          <input type="checkbox" id="transfer-confirmed" style="width:auto;">
          Dana sudah masuk ke rekening toko
        </label>
      </div>

      <p id="noncash-note" hidden>Catat setelah pembayaran berhasil di perangkat pembayaran toko.</p>

      <div id="cash-payment">
      <div class="form-group">
        <label for="nominal-bayar">Uang Tunai dari Pembeli (Rp)</label>
        <input type="text" inputmode="numeric" id="nominal-bayar" placeholder="Masukkan uang yang dibayarkan...">
      </div>

      <div class="form-row" style="margin-bottom:0.75rem;">
        <button type="button" class="btn btn-sm btn-outline" onclick="setExactCash()">Uang Pas</button>
        <button type="button" class="btn btn-sm btn-outline" onclick="addCash(50000)">+50.000</button>
        <button type="button" class="btn btn-sm btn-outline" onclick="addCash(100000)">+100.000</button>
      </div>

      <div class="total-banner" style="background:#dcefe5; border-color:#8ebda4; color:#204f3d;">
        <span>Kembalian</span>
        <span class="amount" id="change-display" style="color:var(--success);">Rp 0</span>
      </div>

      </div>
      <button type="button" id="btn-checkout" class="btn btn-success btn-block" onclick="submitCheckout()">
        <?= $isFollowUp ? 'Simpan Nota Susulan' : 'Simpan Pembayaran' ?>
      </button>
    </div>

</div>

<?php if ($isQrisDemo): ?><script src="/assets/qrcode-generator.js"></script><?php endif; ?>
<script src="/assets/product-thumbnails.js?v=<?= filemtime(dirname(__DIR__, 2) . '/public/assets/product-thumbnails.js') ?>" defer></script>
<script>
const CSRF_TOKEN = <?= json_encode($csrf) ?>;
const IS_FOLLOW_UP = <?= json_encode($isFollowUp) ?>;
const IS_QRIS_DEMO = <?= json_encode($isQrisDemo) ?>;
const DEMO_ORIGIN = <?= json_encode(getenv('IPAH_DEMO_ORIGIN') ?: '', JSON_HEX_TAG) ?>;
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

let cart = [];
let selectedBarcode = null;
const selectedSizes = {};

function getSizeOptions(prod) {
  let opts = [];
  if (prod.kategori === 'ANAK') {
    opts = ['S (1-2 Thn)', 'M (3-4 Thn)', 'L (5-6 Thn)', 'XL (7-8 Thn)'];
  } else if (prod.kategori === 'DEWASA') {
    opts = prod.ukuran === 'All Size'
      ? ['All Size', 'S', 'M', 'L', 'XL']
      : ['S', 'M', 'L', 'XL', 'XXL'];
  } else if (prod.kategori === 'SEPRAI') {
    opts = ['120x200', '160x200', '180x200'];
  }
  if (prod.ukuran && !opts.includes(prod.ukuran)) {
    opts.unshift(prod.ukuran);
  }
  return opts;
}

function getSelectedSize(prod) {
  return selectedSizes[prod.kode_barcode] || prod.ukuran;
}

function getCartQtyByBarcode(code) {
  return cart
    .filter(c => c.kode_barcode === code)
    .reduce((sum, c) => sum + c.jumlah_beli, 0);
}

const formatRp = (n) => 'Rp ' + Math.round(n).toLocaleString('id-ID');

function escapeHtml(str) {
  return String(str).replace(/[&<>"']/g, (m) => ({
    '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
  }[m]));
}

function getProductSvg(prod) {
  const name = prod.nama_barang.toLowerCase();
  if (prod.kategori === 'SEPRAI' || name.includes('seprai')) {
    return `<svg viewBox="0 0 64 64" fill="none" xmlns="http://www.w3.org/2000/svg">
      <rect x="8" y="20" width="48" height="28" rx="4" fill="#d9ece3" stroke="#2f6f55" stroke-width="2.2"/>
      <rect x="13" y="14" width="16" height="9" rx="3" fill="#ffffff" stroke="#2f6f55" stroke-width="2"/>
      <rect x="35" y="14" width="16" height="9" rx="3" fill="#ffffff" stroke="#2f6f55" stroke-width="2"/>
      <path d="M8 31H56" stroke="#2f6f55" stroke-width="2" stroke-dasharray="4 3"/>
    </svg>`;
  }
  if (name.includes('dress') || name.includes('gamis')) {
    const fill = prod.kategori === 'ANAK' ? '#f8d7da' : '#e6dcf7';
    const stroke = prod.kategori === 'ANAK' ? '#9f3a47' : '#5b3a99';
    return `<svg viewBox="0 0 64 64" fill="none" xmlns="http://www.w3.org/2000/svg">
      <path d="M23 12L17 22L22 25L24 21L16 52H48L40 21L42 25L47 22L41 12L36 15C33.5 16.5 30.5 16.5 28 15L23 12Z" fill="${fill}" stroke="${stroke}" stroke-width="2.2" stroke-linejoin="round"/>
      <path d="M23 29H41" stroke="${stroke}" stroke-width="1.8"/>
    </svg>`;
  }
  if (name.includes('kemeja')) {
    return `<svg viewBox="0 0 64 64" fill="none" xmlns="http://www.w3.org/2000/svg">
      <path d="M22 12L10 20L15 30L21 27V52H43V27L49 30L54 20L42 12L36 16C33.5 17.5 30.5 17.5 28 16L22 12Z" fill="#dbe6f6" stroke="#284b7e" stroke-width="2.2" stroke-linejoin="round"/>
      <path d="M32 17V52M25 13L32 20L39 13" stroke="#284b7e" stroke-width="1.8" stroke-linecap="round"/>
    </svg>`;
  }
  if (name.includes('piyama')) {
    return `<svg viewBox="0 0 64 64" fill="none" xmlns="http://www.w3.org/2000/svg">
      <path d="M22 10L11 18L15 27L21 24V37H43V24L49 27L53 18L42 10L36 13C33.5 14.5 30.5 14.5 28 13L22 10Z" fill="#e0ecf8" stroke="#2b5b84" stroke-width="2.1" stroke-linejoin="round"/>
      <path d="M21 39H43L46 54H35L32 45L29 54H18L21 39Z" fill="#cfe2f5" stroke="#2b5b84" stroke-width="2.1" stroke-linejoin="round"/>
    </svg>`;
  }
  const fill = prod.kategori === 'ANAK' ? '#e5efe2' : '#ebe4d8';
  const stroke = prod.kategori === 'ANAK' ? '#3d6338' : '#6b5335';
  return `<svg viewBox="0 0 64 64" fill="none" xmlns="http://www.w3.org/2000/svg">
    <path d="M22 12L10 20L15 30L21 27V52H43V27L49 30L54 20L42 12L36 16C33.5 17.5 30.5 17.5 28 16L22 12Z" fill="${fill}" stroke="${stroke}" stroke-width="2.2" stroke-linejoin="round"/>
  </svg>`;
}

function renderCatalog() {
  const grid = document.getElementById('catalog-grid');
  const keyword = (document.getElementById('catalog-search').value || '').trim().toLowerCase();
  const results = document.getElementById('pos-search-results');
  results.hidden = !keyword;
  if (!keyword) {
    grid.replaceChildren();
    return;
  }
  const terms = keyword.split(/\s+/);
  const items = Object.values(PRODUCTS_MAP).filter((product) => {
    const aliases = product.kode_barcode === 'KAO-CMB-01' ? ' kaos hitam' : '';
    const name = product.nama_barang.toLowerCase() + aliases;
    return terms.every(term => name.includes(term));
  });

  if (items.length === 0) {
    grid.innerHTML = '<div style="grid-column:1/-1; text-align:center; padding:1.5rem; color:var(--muted);">Tidak ada barang yang cocok.</div>';
    return;
  }

  grid.innerHTML = items.map((p) => {
    const qtyInCart = getCartQtyByBarcode(p.kode_barcode);
    const isOut = p.stok <= 0;
    const catClass = 'badge-' + p.kategori.toLowerCase();
    const stockClass = isOut ? 'is-zero' : (p.stok <= 5 ? 'is-low' : '');
    const activeSize = getSelectedSize(p);
    const sizeOptions = getSizeOptions(p);
    const imgUrl = p.image_url || '';

    return `
      <div class="catalog-card ${selectedBarcode === p.kode_barcode ? 'is-selected' : ''} ${isOut ? 'is-out' : ''}"
           onclick="selectProductCard('${escapeHtml(p.kode_barcode)}')"
           data-product-code="${escapeHtml(p.kode_barcode)}"
           title="Klik untuk memilih ${escapeHtml(p.nama_barang)} (${escapeHtml(activeSize)})">
        <div class="catalog-thumb">
          <span class="catalog-badge-cat ${catClass}">${escapeHtml(p.kategori)}</span>
          ${qtyInCart > 0 ? `<span class="catalog-badge-qty">${qtyInCart}x</span>` : ''}
          ${imgUrl ? `
            <img src="${imgUrl}" alt="${escapeHtml(p.nama_barang)}" loading="lazy"
                 onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
            <div style="display:none; width:100%; height:100%; align-items:center; justify-content:center;">
              ${getProductSvg(p)}
            </div>
          ` : `
            <div style="display:flex; width:100%; height:100%; align-items:center; justify-content:center;">
              ${getProductSvg(p)}
            </div>
          `}
        </div>
        <div class="catalog-body">
          <div class="catalog-name">${escapeHtml(p.nama_barang)}</div>
          <div class="catalog-size-row" onclick="event.stopPropagation()">
            ${sizeOptions.map(sz => `
              <button type="button"
                      class="size-pill ${sz === activeSize ? 'active' : ''}"
                      onclick="selectProductSize('${escapeHtml(p.kode_barcode)}', '${escapeHtml(sz)}', event)">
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

let productFlashTimer;

function flashProductCard(code) {
  const grid = document.getElementById('catalog-grid');
  grid.querySelector('.is-tapped')?.classList.remove('is-tapped');
  window.clearTimeout(productFlashTimer);
  const card = Array.from(grid.querySelectorAll('[data-product-code]'))
    .find(element => element.dataset.productCode === code);
  if (!card) return;
  card.classList.add('is-tapped');
  productFlashTimer = window.setTimeout(() => card.classList.remove('is-tapped'), 720);
}


function selectProductSize(code, size, event) {
  if (event) event.stopPropagation();
  selectedSizes[code] = size;
  renderCatalog();
  flashProductCard(code);
}

function selectProductCard(code) {
  clearAlert();
  const prod = PRODUCTS_MAP[code];
  if (!prod) return;
  if (prod.stok <= 0) {
    showAlert(`Stok "${prod.nama_barang}" habis.`);
    return;
  }
  selectedBarcode = code;
  addToCart(prod, getSelectedSize(prod));
  flashProductCard(code);
}

document.getElementById('catalog-search').addEventListener('input', renderCatalog);

function showAlert(msg, type = 'error') {
  const el = document.getElementById('pos-alert');
  el.innerHTML = `<div class="alert alert-${type}">${msg}</div>`;
}

function clearAlert() {
  document.getElementById('pos-alert').innerHTML = '';
}

const codePicker = document.getElementById('pos-code-picker');
const codeInput = document.getElementById('barcode-input');
const codeOptions = document.getElementById('pos-code-options');

function copyCodeToFollowUpNote() {
  const note = document.getElementById('follow-up-number');
  const code = codeInput.value.trim();
  if (note && code) note.value = code;
}


function showProductCodes() {
  const keyword = codeInput.value.trim().toLowerCase();
  const matches = Object.values(PRODUCTS_MAP).filter(product =>
    product.kode_barcode.toLowerCase().includes(keyword) || product.nama_barang.toLowerCase().includes(keyword)
  );

  codeOptions.replaceChildren(...matches.map(product => {
    const option = document.createElement('button');
    option.type = 'button';
    option.textContent = product.kode_barcode + ' · ' + product.nama_barang;
    option.addEventListener('click', () => {
      codeInput.value = product.kode_barcode;
      copyCodeToFollowUpNote();
      codeInput.focus();
      codeOptions.hidden = true;
    });
    return option;
  }));
  codeOptions.hidden = matches.length === 0;
}

codeInput.addEventListener('pointerenter', showProductCodes);
codeInput.addEventListener('focus', showProductCodes);
codeInput.addEventListener('click', showProductCodes);
codeInput.addEventListener('input', () => {
  copyCodeToFollowUpNote();
  showProductCodes();
});
codePicker.addEventListener('pointerleave', () => {
  if (!codePicker.contains(document.activeElement)) codeOptions.hidden = true;
});
codePicker.addEventListener('focusout', event => {
  if (!codePicker.contains(event.relatedTarget)) codeOptions.hidden = true;
});
document.addEventListener('pointerdown', event => {
  if (!codePicker.contains(event.target)) codeOptions.hidden = true;
});
codePicker.addEventListener('keydown', event => {
  if (event.key === 'Escape') {
    codeInput.focus();
    codeOptions.hidden = true;
  } else if (event.key === 'ArrowDown' && event.target === codeInput) {
    showProductCodes();
    const first = codeOptions.querySelector('button');
    if (first) {
      event.preventDefault();
      first.focus();
    }
  }
});


document.getElementById('barcode-input').addEventListener('keydown', (e) => {
  if (e.key === 'Enter') {
    e.preventDefault();
    scanBarcode();
  }
});

function readCashAmount() {
  return Number(document.getElementById('nominal-bayar').value.replace(/\D/g, ''));
}

function formatCashDigits(value) {
  return String(value).replace(/\D/g, '').replace(/\B(?=(\d{3})+(?!\d))/g, '.');
}

function formatAmountInput(input) {
  const digitsBeforeCaret = input.value.slice(0, input.selectionStart).replace(/\D/g, '').length;
  const formatted = formatCashDigits(input.value);
  input.value = formatted;

  let caret = 0;
  let digits = 0;
  while (caret < formatted.length && digits < digitsBeforeCaret) {
    if (formatted[caret] !== '.') digits++;
    caret++;
  }
  input.setSelectionRange(caret, caret);
}

document.getElementById('nominal-bayar').addEventListener('input', event => {
  formatAmountInput(event.currentTarget);
  updateSummary();
});

function updatePaymentMethod() {
  const method = document.getElementById('payment-method').value;
  const cash = method === 'TUNAI';
  document.querySelectorAll('.pos-payment-choices button').forEach(button => {
    button.setAttribute('aria-pressed', String(button.dataset.payment === method));
  });
  document.getElementById('qris-panel').hidden = IS_FOLLOW_UP || method !== 'QRIS';
  document.getElementById('cash-payment').hidden = !cash;
  document.getElementById('transfer-panel').hidden = IS_FOLLOW_UP || method !== 'TRANSFER';
  document.getElementById('transfer-confirmed').checked = false;
  updateSummary();
}

document.querySelectorAll('.pos-payment-choices button').forEach(button => {
  button.addEventListener('click', () => {
    document.getElementById('payment-method').value = button.dataset.payment;
    updatePaymentMethod();
  });
});

async function scanBarcode() {
  clearAlert();
  codeOptions.hidden = true;
  const input = codeInput;
  const code = input.value.trim();
  if (!code) return;

  let prod = PRODUCTS_MAP[code] || PRODUCTS_MAP[code.toUpperCase()];
  if (!prod) {
    const res = await fetch('/api/products?barcode=' + encodeURIComponent(code));
    const json = await res.json();
    if (!json.success) {
      showAlert('Kode barang tidak ditemukan. Periksa kode atau cari lewat nama barang.');
      input.focus();
      return;
    }
    prod = json.data;
    prod.harga_jual = parseFloat(prod.harga_jual);
    prod.stok = parseInt(prod.stok, 10);
    PRODUCTS_MAP[code] = prod;
  }

  document.getElementById('catalog-search').value = '';
  addToCart(prod);
  input.value = '';
  input.focus();
  codeOptions.hidden = true;
}

function addToCart(prod, chosenSize = null) {
  if (prod.stok <= 0) {
    showAlert(`Stok "${prod.nama_barang}" habis.`);
    return;
  }
  const size = chosenSize || getSelectedSize(prod);
  const totalInCart = getCartQtyByBarcode(prod.kode_barcode);
  if (totalInCart + 1 > prod.stok) {
    showAlert(`Stok "${prod.nama_barang}" hanya tersisa ${prod.stok}.`);
    return;
  }
  const existing = cart.find(i => i.kode_barcode === prod.kode_barcode && i.ukuran === size);
  if (existing) {
    existing.jumlah_beli += 1;
  } else {
    cart.push({
      kode_barcode: prod.kode_barcode,
      nama_barang: prod.nama_barang,
      kategori: prod.kategori,
      image_url: prod.image_url,
      ukuran: size,
      harga_jual: prod.harga_jual,
      stok: prod.stok,
      jumlah_beli: 1
    });
  }
  renderCart();
}

function changeQty(index, delta) {
  const item = cart[index];
  const nextQty = item.jumlah_beli + delta;
  if (nextQty <= 0) {
    cart.splice(index, 1);
  } else if (delta > 0 && getCartQtyByBarcode(item.kode_barcode) + delta > item.stok) {
    showAlert(`Stok "${item.nama_barang}" hanya tersisa ${item.stok}.`);
    return;
  } else {
    item.jumlah_beli = nextQty;
  }
  renderCart();
}

function removeItem(index) {
  cart.splice(index, 1);
  renderCart();
}

const adjustedTotal = document.getElementById('adjusted-total');
const adjustmentReason = document.getElementById('adjustment-reason');

function getCartTotal() {
  return Math.round(cart.reduce((sum, item) => sum + item.harga_jual * item.jumlah_beli, 0) * 100) / 100;
}

function getTotal() {
  return adjustedTotal.value !== '' && adjustedTotal.validity.valid ? Number(adjustedTotal.value.replace(/\./g, '')) : getCartTotal();
}

adjustedTotal.addEventListener('input', () => {
  formatAmountInput(adjustedTotal);
  const amount = Number(adjustedTotal.value.replace(/\./g, ''));
  const valid = adjustedTotal.value === '' || (amount >= 1 && amount <= 9999999999);
  adjustedTotal.setCustomValidity(valid ? '' : 'Masukkan total antara Rp 1 dan Rp 9.999.999.999.');
  document.getElementById('transfer-confirmed').checked = false;
  updateSummary();
});

function renderCart() {
  adjustedTotal.value = '';
  adjustedTotal.setCustomValidity('');
  adjustmentReason.value = '';
  const tbody = document.getElementById('cart-body');
  document.getElementById('transfer-confirmed').checked = false;
  const quantity = cart.reduce((sum, item) => sum + item.jumlah_beli, 0);
  document.getElementById('pos-cart-count').textContent = `${quantity} Barang`;
  if (cart.length === 0) {
    tbody.innerHTML = '<tr><td colspan="5" class="pos-cart-empty"><span class="pos-cart-illustration" aria-hidden="true">🛒</span><strong>Belum ada barang di keranjang.</strong><small>Scan barcode atau cari nama barang untuk memulai.</small></td></tr>';
  } else {
    tbody.innerHTML = cart.map((item, idx) => `
      <tr>
        <td>
          <div class="cart-product-photo">
            ${item.image_url ? `<img src="${escapeHtml(item.image_url)}" alt="${escapeHtml(item.nama_barang)}">` : getProductSvg(item)}
          </div>
          <strong class="cart-product-name">${escapeHtml(item.nama_barang)}</strong>
          <small class="cart-product-details">
            <span>Ukuran: <b>${escapeHtml(item.ukuran)}</b></span>
            <span>${escapeHtml(item.kode_barcode)}</span>
            <span>Stok: ${item.stok}</span>
          </small>
        </td>
        <td class="text-right cart-price">${formatRp(item.harga_jual)}</td>
        <td class="cart-center">
          <div class="cart-quantity">
            <button type="button" class="btn btn-sm btn-outline" aria-label="Kurangi jumlah" onclick="changeQty(${idx}, -1)">-</button>
            <span>${item.jumlah_beli}</span>
            <button type="button" class="btn btn-sm btn-outline" aria-label="Tambah jumlah" onclick="changeQty(${idx}, 1)">+</button>
          </div>
        </td>
        <td class="text-right cart-price"><strong>${formatRp(item.harga_jual * item.jumlah_beli)}</strong></td>
        <td class="cart-center"><button type="button" class="btn btn-sm btn-danger" onclick="removeItem(${idx})">Hapus</button></td>
      </tr>
    `).join('');
  }
  updateSummary();
  renderCatalog();
}

function updateSummary() {
  const total = getTotal();
  const bayar = readCashAmount();
  const change = Math.max(0, bayar - total);
  document.getElementById('total-display').textContent = formatRp(total);
  document.getElementById('transfer-amount').textContent = formatRp(total);
  const qrisAmount = document.getElementById('qris-amount');
  if (qrisAmount) qrisAmount.textContent = formatRp(total);
  const staticQris = document.getElementById('static-qris-details');
  const emptyPayment = cart.length === 0 || total <= 0;
  const qrisSelected = document.getElementById('payment-method').value === 'QRIS';
  if (staticQris) staticQris.hidden = emptyPayment;
  document.getElementById('noncash-note').hidden = IS_FOLLOW_UP || IS_QRIS_DEMO || !qrisSelected || emptyPayment;
  if (!IS_FOLLOW_UP) {
    document.getElementById('btn-checkout').textContent = qrisSelected && (IS_QRIS_DEMO || emptyPayment)
      ? 'Buat QR Pembayaran' : 'Simpan Pembayaran';
  }
  document.getElementById('change-display').textContent = formatRp(change);
}

function setExactCash() {
  document.getElementById('nominal-bayar').value = formatCashDigits(Math.round(getTotal()));
  updateSummary();
  renderCatalog();
}

function addCash(amount) {
  const input = document.getElementById('nominal-bayar');
  input.value = formatCashDigits(readCashAmount() + amount);
  updateSummary();
  renderCatalog();
}

function renderDemoQr(token) {
  const status = document.getElementById('demo-qris-status');
  const image = document.getElementById('demo-qris-image');
  const url = new URL('/simulasi-bayar/' + encodeURIComponent(token), DEMO_ORIGIN || window.location.origin);
  const qr = qrcode(0, 'M');
  qr.addData(url.href);
  qr.make();
  image.src = qr.createDataURL(5, 20);
  image.hidden = false;
  status.textContent = 'Menunggu konfirmasi di HP…';
}

async function waitForDemoPayment(token, expiresAt = null) {
  const status = document.getElementById('demo-qris-status');
  const button = document.getElementById('btn-checkout');
  const locked = document.querySelectorAll('.pos-search, .pos-cart-card, .pos-payment-choices, #total-adjustment');
  const countdown = document.getElementById('demo-qris-countdown');
  const updateCountdown = () => {
    if (!expiresAt) return;
    const seconds = Math.max(0, expiresAt - Math.floor(Date.now() / 1000));
    countdown.hidden = false;
    countdown.textContent = ' · ' + String(Math.floor(seconds / 60)).padStart(2, '0')
      + ':' + String(seconds % 60).padStart(2, '0');
    if (seconds === 0) document.getElementById('demo-qris-image').hidden = true;
  };
  renderDemoQr(token);
  locked.forEach(element => element.inert = true);
  button.disabled = true;
  updateCountdown();
  const timer = setInterval(updateCountdown, 1000);

  for (;;) {
    try {
      const response = await fetch('/api/transaksi/' + encodeURIComponent(token) + '/status', { cache: 'no-store' });
      if ([401, 403, 404].includes(response.status) || response.redirected) {
        status.textContent = 'Sesi konfirmasi berakhir. Periksa laporan demo sebelum membuat QR baru.';
        break;
      }
      if (!response.ok) throw new Error('Status belum tersedia.');
      const result = await response.json();
      expiresAt = result.expires_at;
      updateCountdown();
      if (result.status === 'PENDING') document.getElementById('qris-amount').textContent = formatRp(result.amount);
      if (result.status === 'PAID') {
        clearInterval(timer);
        countdown.hidden = true;
        sessionStorage.removeItem('ipah-demo-qris');
        document.getElementById('demo-qris-image').hidden = true;
        status.textContent = '✓ Pembayaran berhasil (Simulasi)';
        status.className = 'alert alert-success';
        await new Promise(resolve => setTimeout(resolve, 900));
        window.location.replace(result.receipt);
        return;
      }
      if (result.status === 'EXPIRED') {
        status.textContent = 'QR kedaluwarsa. Buat kode baru bila diperlukan.';
        break;
      }
      status.textContent = 'Menunggu konfirmasi di HP…';
    } catch (error) {
      status.textContent = 'Koneksi terputus. Status akan diperiksa kembali.';
    }
    await new Promise(resolve => setTimeout(resolve, 2000));
  }

  clearInterval(timer);
  countdown.hidden = true;
  sessionStorage.removeItem('ipah-demo-qris');
  document.getElementById('demo-qris-image').hidden = true;
  locked.forEach(element => element.inert = false);
  button.disabled = false;
}

if (IS_QRIS_DEMO && sessionStorage.getItem('ipah-demo-qris')) {
  document.getElementById('payment-method').value = 'QRIS';
  updatePaymentMethod();
  waitForDemoPayment(sessionStorage.getItem('ipah-demo-qris'));
}


async function submitCheckout() {
  clearAlert();
  const followUp = {};
  if (IS_FOLLOW_UP) {
    const date = document.getElementById('follow-up-date');
    const time = document.getElementById('follow-up-time');
    const number = document.getElementById('follow-up-number');
    if (!date.reportValidity() || !time.reportValidity() || !number.value.trim()) {
      showAlert('Isi tanggal, jam kejadian, dan nomor nota asli.');
      return;
    }
    followUp.waktu_transaksi = date.value + 'T' + time.value;
    followUp.no_nota_manual = number.value.trim();
  }

  if (cart.length === 0) {
    showAlert('Keranjang belanja masih kosong.');
    return;
  }
  if (!adjustedTotal.validity.valid) {
    document.getElementById('total-adjustment').open = true;
    adjustedTotal.reportValidity();
    return;
  }
  const total = getTotal();
  const originalTotal = getCartTotal();
  const reason = adjustmentReason.value.trim();
  if (total !== originalTotal && !reason) {
    document.getElementById('total-adjustment').open = true;
    adjustmentReason.focus();
    showAlert('Isi alasan perubahan total sebelum menyimpan pembayaran.');
    return;
  }
  const adjustment = total !== originalTotal ? { total_awal: originalTotal, total, alasan: reason } : null;
  const method = document.getElementById('payment-method').value;
  const cash = method === 'TUNAI';
  const bayar = cash ? readCashAmount() : total;
  if (bayar < total) {
    showAlert(`Pembayaran ditolak: Uang tunai (${formatRp(bayar)}) kurang dari total belanja (${formatRp(total)}).`);
    return;
  }

  if (!IS_FOLLOW_UP && method === 'TRANSFER' && !document.getElementById('transfer-confirmed').checked) {
    showAlert('Konfirmasi dana transfer sudah masuk sebelum menyimpan pembayaran.');
    return;
  }

  if (!IS_FOLLOW_UP && !IS_QRIS_DEMO && method === 'QRIS' && !window.confirm(`Konfirmasi pembayaran ${method} sebesar ${formatRp(total)} sudah berhasil?`)) return;

  const btn = document.getElementById('btn-checkout');
  const workflow = document.querySelector('.pos-workflow');
  btn.disabled = true;
  workflow.inert = true;

  try {
    const aggregatedItems = Object.values(cart.reduce((acc, item) => {
      if (!acc[item.kode_barcode]) {
        acc[item.kode_barcode] = { kode_barcode: item.kode_barcode, jumlah_beli: 0 };
      }
      acc[item.kode_barcode].jumlah_beli += item.jumlah_beli;
      return acc;
    }, {}));

    if (IS_QRIS_DEMO && method === 'QRIS') {
      const origin = new URL(DEMO_ORIGIN || window.location.origin);
      if (['localhost', '127.0.0.1', '[::1]'].includes(origin.hostname)) {
        showAlert('Buka halaman kasir memakai alamat IP laptop agar QR bisa dibuka di HP.');
        return;
      }
      const response = await fetch('/api/pos/qris-demo', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ _csrf: CSRF_TOKEN, items: aggregatedItems, total, penyesuaian_total: adjustment })
      });
      const result = await response.json();
      if (!response.ok || !result.token) {
        showAlert(result.message || 'QR simulasi belum bisa dibuat.');
        return;
      }
      sessionStorage.setItem('ipah-demo-qris', result.token);
      workflow.inert = false;
      await waitForDemoPayment(result.token, result.expires_at);
      return;
    }


    const res = await fetch(IS_FOLLOW_UP ? '/api/emergency/store' : '/api/pos/checkout', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        _csrf: CSRF_TOKEN,
        nominal_bayar: bayar,
        metode_pembayaran: method,
        transfer_confirmed: method === 'TRANSFER' && document.getElementById('transfer-confirmed').checked,
        ...followUp,
        items: aggregatedItems,
        penyesuaian_total: adjustment
      })
    });
    const json = await res.json();
    if (!json.success) {
      showAlert(json.message || 'Transaksi gagal.');
      return;
    }

    window.location.replace('/pos/receipt?no_struk=' + encodeURIComponent(json.data.transaction.no_struk));
  } catch (err) {
    showAlert('Gagal menghubungi server: ' + err.message);
  } finally {
    workflow.inert = false;
    btn.disabled = false;
  }
}

async function openDrawerManual() {
  const res = await fetch('/api/pos/open-drawer', { method: 'POST' });
  const json = await res.json();
  showAlert(json.message + ' (HEX: ' + json.command_hex + ')', 'success');
}

renderCatalog();
</script>
