<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>QRIS Simulasi · Ipah Kids</title>
  <link rel="stylesheet" href="/assets/style.css">
</head>
<body class="app-theme">
  <main class="container" style="max-width: 28rem; padding-top: 2rem;">
    <section class="card" style="text-align:center;">
      <img src="/assets/images/ipah-kids-login.jpeg" alt="Ipah Kids" width="64" height="64"
        style="object-fit:cover; clip-path:circle(46% at 50% 50.6%);">
      <h1 style="margin:.5rem 0;">Ipah Kids</h1>
      <p>TOTAL PEMBAYARAN</p>
      <p>Kode transaksi <strong>DM-<?= htmlspecialchars(strtoupper(substr($token, -8))) ?></strong></p>
      <p style="font-size:1.5rem;"><strong>Rp <?= number_format((float) $amount, 0, ',', '.') ?></strong></p>
      <?php if ($paid): ?>
        <p class="alert alert-success">✓ TELAH SUKSES</p>
      <?php elseif ($expired): ?>
        <p class="alert alert-warning">Kode kedaluwarsa. Minta kasir membuat QR baru.</p>
      <?php else: ?>
        <?php if ($error): ?><p class="alert alert-error"><?= htmlspecialchars($error) ?></p><?php endif; ?>
        <form method="post" action="/simulasi-bayar/<?= rawurlencode($token) ?>">
          <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf) ?>">
          <button class="btn btn-success btn-block" type="submit">BAYAR SEKARANG</button>
        </form>
      <?php endif; ?>
    </section>
  </main>
</body>
</html>
