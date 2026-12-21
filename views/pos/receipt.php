<style>
  .container > .receipt-page {
    width: 100%;
    max-width: 42rem;
    margin-inline: auto;
    padding: clamp(1rem, 4vw, 2rem);
  }

  .receipt-page .card-title { justify-content: center; text-align: center; }
  .receipt-page-note { text-align: center; color: var(--muted); margin: 0 0 1rem; }

  .receipt-page .receipt-box {
    width: 100%;
    max-width: 33rem;
    margin-inline: auto;
    padding: clamp(.65rem, 3vw, 1.5rem);
    white-space: normal;
  }

  .receipt-page pre {
    width: max-content;
    min-width: max-content;
    margin: 0 auto;
    font: 1rem/1.55 Consolas, 'Courier New', monospace;
    white-space: pre;
  }

  .receipt-page-logo {
    display: block;
    width: 5rem;
    height: auto;
    margin: 0 auto .75rem;
    clip-path: ellipse(44.2% 43.5% at 50% 50.6%);
  }

  .receipt-page-actions { display: flex; justify-content: center; flex-wrap: wrap; gap: .75rem; margin-top: 1.25rem; }

  @media (max-width: 420px) {
    .receipt-page pre { font-size: .85rem; }
  }
</style>
<section class="card receipt-page" aria-labelledby="receipt-heading">
  <h1 class="card-title" id="receipt-heading">Struk Belanja</h1>
  <?php if ($printerMessage): ?>
    <p class="receipt-page-note"><?= htmlspecialchars($printerMessage) ?></p>
  <?php endif; ?>
  <div class="receipt-box">
    <img class="receipt-page-logo" src="/assets/images/ipah-kids-login.jpeg" alt="Logo Ipah Kids" width="1572" height="1600">
    <pre><?= htmlspecialchars($preview) ?></pre>
  </div>
  <div class="receipt-page-actions">
    <a class="btn btn-primary" href="/pos/receipt?no_struk=<?= rawurlencode($number) ?>&amp;download=pdf">Unduh Struk (.pdf)</a>
    <a class="btn btn-outline" href="<?= $isFollowUp ? '/emergency' : '/pos' ?>">Kembali ke <?= $isFollowUp ? 'Nota Susulan' : 'Transaksi' ?></a>
  </div>
</section>
