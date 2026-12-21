<?php
use App\Core\Session;

$currentUser = Session::user();
$currentPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$isPemilik = ($currentUser['role'] ?? '') === 'PEMILIK';
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= htmlspecialchars($title ?? 'Sistem Kasir Ipah Kids') ?></title>
  <link rel="stylesheet" href="/assets/style.css?v=<?= filemtime(dirname(__DIR__, 2) . '/public/assets/style.css') ?>">
</head>
<body class="app-theme">
  <div class="app-decoration" aria-hidden="true">
    <span style="--x:4%;--y:21%">✦</span>
    <span style="--x:1%;--y:37%">👕</span>
    <span style="--x:4%;--y:77%">🧵</span>
    <span style="--x:92%;--y:24%">⭐</span>
    <span style="--x:94%;--y:38%">😊</span>
    <span style="--x:92%;--y:72%">☁️</span>
  </div>
  <header class="navbar">
    <div class="navbar-brand">
      <span>Kasir Ipah Kids</span>
    </div>
    <nav class="navbar-nav">
      <a href="/pos" class="nav-link <?= ($currentPath === '/' || $currentPath === '/pos') ? 'active' : '' ?>">Transaksi</a>
      <a href="/emergency" class="nav-link <?= $currentPath === '/emergency' ? 'active' : '' ?>">Nota Susulan</a>
      <?php if ($isPemilik): ?>
        <a href="/products" class="nav-link <?= $currentPath === '/products' ? 'active' : '' ?>">Data Produk</a>
        <a href="/reports" class="nav-link <?= $currentPath === '/reports' ? 'active' : '' ?>">Keuangan</a>
      <?php endif; ?>
    </nav>
    <div class="user-chip">
      <span><?= htmlspecialchars($currentUser['nama_lengkap'] ?? '') ?> (<strong><?= htmlspecialchars($currentUser['role'] ?? '') ?></strong>)</span>
      <form action="/logout" method="POST" style="margin:0;">
        <button type="submit" class="btn btn-sm btn-outline">Keluar</button>
      </form>
    </div>
  </header>

  <main class="container">
    <?= $content ?>
  </main>
</body>
</html>
