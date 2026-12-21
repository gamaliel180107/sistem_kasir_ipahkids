<style>
  .grid-cards.report-summary {
    grid-template-columns: repeat(6, minmax(0, 1fr));
    gap: .875rem;
  }
  .report-summary .stat-card {
    display: grid;
    grid-template-rows: 1fr auto;
    gap: .5rem;
    padding: 1rem;
    min-width: 0;
  }
  .report-summary .stat-label {
    line-height: 1.35;
    letter-spacing: .025em;
  }
  .report-summary .stat-value {
    margin: 0;
    font-size: clamp(1.1rem, 1.65vw, 1.4rem);
    line-height: 1.2;
    font-variant-numeric: tabular-nums;
    overflow-wrap: anywhere;
  }
  @media (max-width: 1180px) {
    .grid-cards.report-summary { grid-template-columns: repeat(3, minmax(0, 1fr)); }
  }
  @media (max-width: 620px) {
    .grid-cards.report-summary { grid-template-columns: repeat(2, minmax(0, 1fr)); }
  }
  @media (max-width: 360px) {
    .grid-cards.report-summary { grid-template-columns: minmax(0, 1fr); }
  }
  .app-theme .container > .report-table-card .table-wrap {
    border: 1px solid #829cad;
    border-radius: .7rem;
    background: #29374b;
  }

  .report-transactions {
    color: #eef4f8;
    background: #29374b;
    font-size: .88rem;
  }

  .app-theme .container > .report-table-card thead { background: #345669; }
  .app-theme .container > .report-table-card th,
  .app-theme .container > .report-table-card td {
    padding: .64rem .75rem;
    border: 0;
    border-right: 1px solid #71889b;
    border-bottom: 1px solid #71889b;
    vertical-align: top;
  }

  .app-theme .container > .report-table-card th {
    color: #e8f4f6;
    font-size: .75rem;
    letter-spacing: .025em;
  }

  .app-theme .container > .report-table-card tbody tr:nth-child(even) { background: #2e3e54; }
  .app-theme .container > .report-table-card tbody tr:hover { background: #394d64; }
  .app-theme .container > .report-table-card th:last-child,
  .app-theme .container > .report-table-card td:last-child { border-right: 0; }
  .app-theme .container > .report-table-card tbody tr:last-child td { border-bottom: 0; }

  .report-transactions .report-number {
    white-space: nowrap;
    font-variant-numeric: tabular-nums;
  }

  .report-transactions code { font-size: .8rem; color: #c8d4e2; }
  .report-receipt-link {
    color: #b4e8ff;
    text-decoration: underline;
    text-underline-offset: .2em;
  }
  .report-table-card .report-receipt-link code { color: inherit; }
  .report-receipt-link:hover { color: #fff; }
  .report-receipt-link:focus-visible { outline: 2px solid currentColor; }
  .report-transactions .report-products { min-width: 12rem; }
  .report-products ul { margin: 0; padding: 0; list-style: none; }
  .report-products li + li { margin-top: .35rem; }
  .report-products small { display: block; color: #c2cedb; }
  .report-empty { text-align: center; color: #c2cedb; }

  .report-transactions .badge,
  .report-transactions .report-method {
    display: inline-block;
    padding: .22rem .5rem;
    border: 1px solid #77889b;
    border-radius: .4rem;
    font-size: .77rem;
    font-weight: 800;
    line-height: 1.2;
    white-space: nowrap;
    color: #e2eaf2;
    background: #405168;
  }

  .report-transactions .badge-normal { color: #d1e1f4; background: #42546d; border-color: #7e94b0; }
  .report-transactions .badge-darurat { color: #f2dbac; background: #594735; border-color: #987d56; }
  .report-transactions .badge-selesai { color: #cbead6; background: #3b554c; border-color: #729783; }
  .report-transactions .badge-dibatalkan { color: #f2ced5; background: #5e414f; border-color: #9d7485; }
  .report-transactions .report-method-qris { color: #c5eaf2; background: #355663; border-color: #739aa7; }
  .report-transactions .report-method-cash { color: #d7e9be; background: #475741; border-color: #889b70; }
  .report-transactions .report-method-transfer { color: #f1d8bc; background: #5f4c40; border-color: #9c8067; }
  .report-time { display: inline-grid; gap: .15rem; white-space: nowrap; font-variant-numeric: tabular-nums; }
  .report-time span { color: #c2cedb; font-size: .8rem; }
</style>


<?php if (!empty($success)): ?>
  <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
<?php endif; ?>
<?php if (!empty($error)): ?>
  <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
<?php endif; ?>

<div class="card card-bordered">
  <h3 class="card-title">
    <span>Laporan Keuangan Toko</span>
    <div style="display:flex; gap:0.5rem;">
      <a href="/reports/export-excel?start_date=<?= urlencode($startDate) ?>&end_date=<?= urlencode($endDate) ?>&jenis_input=<?= urlencode((string) $jenisInput) ?>" class="btn btn-sm btn-success">Unduh Excel (.xls)</a>
      <a href="/reports/export-pdf?start_date=<?= urlencode($startDate) ?>&end_date=<?= urlencode($endDate) ?>&jenis_input=<?= urlencode((string) $jenisInput) ?>" class="btn btn-sm btn-danger">Unduh PDF (.pdf)</a>
    </div>
  </h3>

  <div class="form-row" style="margin-bottom:1rem;">
    <a href="/reports?periode=harian" class="btn btn-sm <?= $periode === 'harian' ? 'btn-primary' : 'btn-outline' ?>">Harian (Hari Ini)</a>
    <a href="/reports?periode=bulanan" class="btn btn-sm <?= $periode === 'bulanan' ? 'btn-primary' : 'btn-outline' ?>">Bulanan (Bulan Ini)</a>
    <a href="/reports?periode=tahunan" class="btn btn-sm <?= $periode === 'tahunan' ? 'btn-primary' : 'btn-outline' ?>">Tahunan (Tahun Ini)</a>
  </div>

  <form method="GET" action="/reports" class="form-row">
    <input type="hidden" name="periode" value="kustom">
    <div class="form-group">
      <label>Dari Tanggal</label>
      <input type="date" name="start_date" value="<?= htmlspecialchars($startDate) ?>" required>
    </div>
    <div class="form-group">
      <label>Sampai Tanggal</label>
      <input type="date" name="end_date" value="<?= htmlspecialchars($endDate) ?>" required>
    </div>
    <div class="form-group">
      <label>Jenis Transaksi</label>
      <select name="jenis_input">
        <option value="">-- Semua --</option>
        <option value="NORMAL" <?= $jenisInput === 'NORMAL' ? 'selected' : '' ?>>Normal (Kasir)</option>
        <option value="DARURAT" <?= $jenisInput === 'DARURAT' ? 'selected' : '' ?>>Nota Mati Lampu</option>
      </select>
    </div>
    <div class="form-group" style="flex:0 0 auto; align-self:flex-end;">
      <button type="submit" class="btn btn-primary">Tampilkan</button>
    </div>
  </form>
</div>

<div class="grid-cards report-summary">
  <div class="stat-card stat-card-green">
    <div class="stat-label">Total Omset</div>
    <div class="stat-value"><?= $marginRows && !$knownMargins ? '—' : 'Rp&nbsp;' . number_format($totalMargin, 0, ',', '.') ?></div>
  </div>
  <div class="stat-card stat-card-blue">
    <div class="stat-label">Total Pendapatan (Selesai)</div>
    <div class="stat-value">Rp&nbsp;<?= number_format($summary['total_pendapatan'], 0, ',', '.') ?></div>
  </div>
  <div class="stat-card stat-card-green">
    <div class="stat-label">Jumlah Pelanggan</div>
    <div class="stat-value"><?= number_format($summary['jumlah_transaksi'], 0, ',', '.') ?></div>
  </div>
  <div class="stat-card stat-card-sky">
    <div class="stat-label">Jumlah Barang Terjual</div>
    <div class="stat-value"><?= number_format($soldItems, 0, ',', '.') ?></div>
  </div>
  <div class="stat-card stat-card-sky">
    <div class="stat-label">Pendapatan Normal</div>
    <div class="stat-value">Rp&nbsp;<?= number_format($summary['pendapatan_normal'], 0, ',', '.') ?></div>
  </div>
  <div class="stat-card stat-card-amber">
    <div class="stat-label">Pendapatan Darurat (<?= (int) $summary['jumlah_darurat'] ?>)</div>
    <div class="stat-value">Rp&nbsp;<?= number_format($summary['pendapatan_darurat'], 0, ',', '.') ?></div>
  </div>
</div>

<div class="card card-bordered report-table-card">
  <h3 class="card-title" style="flex-wrap:wrap; gap:.5rem;">
    <span>Daftar Transaksi (<?= htmlspecialchars($startDate) ?> s/d <?= htmlspecialchars($endDate) ?>)</span>
    <?php $reportFilters = http_build_query(['start_date' => $startDate, 'end_date' => $endDate, 'periode' => $periode, 'jenis_input' => $jenisInput]); ?>
    <a class="btn btn-sm btn-outline" href="/reports?<?= htmlspecialchars($reportFilters) ?><?= $showCancelled ? '' : '&amp;show_cancelled=1' ?>">
      <?= $showCancelled ? 'Sembunyikan yang dibatalkan' : 'Tampilkan yang dibatalkan' ?>
    </a>
  </h3>
  <div class="table-wrap">
    <table class="table-bordered report-transactions">
      <thead>
        <tr>
          <th>No.</th>
          <th>No. Struk</th>
          <th>Waktu Transaksi</th>
          <th>Kasir</th>
          <th>Jenis</th>
          <th>Nota Manual</th>
          <th>Status</th>
          <th>Barang Dibeli</th>
          <th class="text-right">Total</th>
          <th>Metode Pembayaran</th>
          <th class="text-right">Nominal Bayar</th>
          <th class="text-right">Kembali</th>
          <th>Alasan Perubahan Total</th>
          <th>Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($transactions)): ?>
          <tr><td colspan="14" class="report-empty">Tidak ada transaksi pada periode ini.</td></tr>
        <?php else: ?>
          <?php foreach ($transactions as $index => $trx): ?>
            <tr>
              <td class="text-right report-number"><?= $index + 1 ?></td>
              <td class="report-number">
                <a class="report-receipt-link" href="/pos/receipt?no_struk=<?= rawurlencode($trx['no_struk']) ?>"><code><?= htmlspecialchars($trx['no_struk']) ?></code></a>
              </td>
              <td>
                <?php $timestamp = strtotime((string) $trx['waktu_transaksi']); ?>
                <?php if ($timestamp !== false): ?>
                  <time class="report-time" datetime="<?= date('c', $timestamp) ?>">
                    <strong><?= date('d/m/Y', $timestamp) ?></strong>
                    <span><?= date('H:i:s', $timestamp) ?></span>
                  </time>
                <?php else: ?>
                  <?= htmlspecialchars($trx['waktu_transaksi']) ?>
                <?php endif; ?>
              </td>
              <td><?= htmlspecialchars($trx['nama_kasir']) ?></td>
              <td>
                <span class="badge <?= $trx['jenis_input'] === 'DARURAT' ? 'badge-darurat' : 'badge-normal' ?>">
                  <?= htmlspecialchars($trx['jenis_input']) ?>
                </span>
              </td>
              <td><?= htmlspecialchars($trx['no_nota_manual'] ?? '-') ?></td>
              <td>
                <span class="badge <?= $trx['status_transaksi'] === 'SELESAI' ? 'badge-selesai' : 'badge-dibatalkan' ?>">
                  <?= htmlspecialchars($trx['status_transaksi']) ?>
                </span>
              </td>
              <td class="report-products">
                <?php $items = $itemsByReceipt[$trx['no_struk']] ?? []; ?>
                <?php if ($items): ?>
                  <ul>
                    <?php foreach ($items as $index => $item): ?>
                      <li>
                        <?php if (count($items) > 1): ?><?= $index + 1 ?>. <?php endif; ?>
                        <strong><?= (int) $item['jumlah_beli'] ?>×</strong> <?= htmlspecialchars($item['nama_barang']) ?>
                        <small><?= htmlspecialchars(ucfirst(strtolower($item['kategori']))) ?></small>
                      </li>
                    <?php endforeach; ?>
                  </ul>
                <?php else: ?>
                  —
                <?php endif; ?>
              </td>
              <td class="text-right report-number"><strong>Rp <?= number_format((float) $trx['total_harga'], 0, ',', '.') ?></strong></td>
              <td>
                <?php $method = $trx['metode_pembayaran'] ?? 'TUNAI'; ?>
                <?php $methodClass = match ($method) {
                    'QRIS' => 'report-method-qris',
                    'TUNAI' => 'report-method-cash',
                    'TRANSFER' => 'report-method-transfer',
                    default => '',
                }; ?>
                <span class="report-method <?= $methodClass ?>"><?= str_starts_with($trx['no_struk'], 'DEMO-') ? 'QRIS (Simulasi)' : htmlspecialchars($method) ?></span>
              </td>
              <td class="text-right report-number">Rp <?= number_format((float) $trx['nominal_bayar'], 0, ',', '.') ?></td>
              <td class="text-right report-number">Rp <?= number_format((float) $trx['kembalian'], 0, ',', '.') ?></td>
              <td><?php if (!empty($trx['alasan_ubah_total'])): ?>
                <strong><?= htmlspecialchars($trx['alasan_ubah_total']) ?></strong><br>
                <small>Dari Rp <?= number_format((float) $trx['total_awal'], 0, ',', '.') ?></small>
              <?php endif; ?></td>
              <td>
                <?php if ($trx['status_transaksi'] === 'SELESAI'): ?>
                  <form method="POST" action="/reports/cancel?<?= htmlspecialchars($reportFilters) ?>" onsubmit="return confirmReportDeletion(this)">
                    <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf) ?>">
                    <input type="hidden" name="no_struk" value="<?= htmlspecialchars($trx['no_struk']) ?>">
                    <input type="hidden" name="catatan_koreksi" value="">
                    <button type="submit" class="btn btn-sm btn-danger">Hapus</button>
                  </form>
                <?php else: ?>
                  <span><?= htmlspecialchars($trx['catatan_koreksi'] ?? 'Dibatalkan') ?></span>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<div class="card card-bordered report-table-card">
  <h3 class="card-title">Rincian Omset</h3>
  <?php if ($knownMargins < count($marginRows)): ?>
    <p>Transaksi tanpa data modal belum dimasukkan ke Total Omset.</p>
  <?php endif; ?>
  <div class="table-wrap">
    <table class="table-bordered report-transactions">
      <thead>
        <tr>
          <th>No.</th>
          <th>No. Struk</th>
          <th class="text-right">Unit</th>
          <th class="text-right">Total Jual</th>
          <th class="text-right">Total Modal</th>
          <th class="text-right">Omset</th>
          <th>Data Modal</th>
        </tr>
      </thead>
      <tbody>
        <?php if (!$marginRows): ?>
          <tr><td colspan="7" class="report-empty">Tidak ada transaksi selesai pada periode ini.</td></tr>
        <?php endif; ?>
        <?php foreach ($marginRows as $index => $row): ?>
          <tr>
            <td><?= $index + 1 ?></td>
            <td class="report-number">
              <a class="report-receipt-link" href="/pos/receipt?no_struk=<?= rawurlencode($row['receipt']) ?>"><code><?= htmlspecialchars($row['receipt']) ?></code></a>
            </td>
            <td class="text-right"><?= (int) $row['quantity'] ?></td>
            <td class="text-right report-number">Rp <?= number_format($row['sale'], 0, ',', '.') ?></td>
            <td class="text-right report-number"><?= $row['cost'] === null ? '—' : 'Rp ' . number_format($row['cost'], 0, ',', '.') ?></td>
            <td class="text-right report-number"><strong><?= $row['margin'] === null ? '—' : 'Rp ' . number_format($row['margin'], 0, ',', '.') ?></strong></td>
            <td><?= $row['cost'] === null ? 'Belum lengkap' : ($row['estimated'] ? 'Estimasi · modal katalog' : 'Modal saat penjualan') ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<script>
function confirmReportDeletion(form) {
  const reason = window.prompt('Hapus transaksi dari daftar aktif? Pendapatan akan dikoreksi dan stok dikembalikan. Masukkan alasan pembatalan:');
  if (!reason || !reason.trim()) return false;
  form.elements.catatan_koreksi.value = reason.trim();
  return true;
}
</script>
