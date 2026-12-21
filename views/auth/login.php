<?php
use App\Core\Session;
$csrf = Session::csrfToken();
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= htmlspecialchars($title ?? 'Login - Ipah Kids') ?></title>
  <link rel="stylesheet" href="/assets/style.css">
</head>
<body>
  <div class="login-wrapper">
    <svg class="login-scene" viewBox="0 0 1344 756" preserveAspectRatio="xMidYMid slice" aria-hidden="true" focusable="false">
      <defs>
        <linearGradient id="login-wave" x2="1" y2=".22" gradientUnits="objectBoundingBox">
          <stop stop-color="#95dcb0"/><stop offset=".48" stop-color="#6eb7d7"/>
          <stop offset=".78" stop-color="#8cccb0"/><stop offset="1" stop-color="#ffab70"/>
        </linearGradient>
        <linearGradient id="login-rim-light" x2="1" y2="0">
          <stop stop-color="#a2e6c5"/><stop offset=".53" stop-color="#b1dfed"/><stop offset="1" stop-color="#ffd0a0"/>
        </linearGradient>
        <symbol id="login-cloud" viewBox="0 0 76 48">
          <path fill="#c5e5ec" d="M16 40a12 12 0 0 1 0-24c3-7 10-9 16-6a16 16 0 0 1 29 8 11 11 0 0 1 0 22z"/>
          <g fill="#426879"><circle cx="29" cy="27" r="2"/><circle cx="47" cy="27" r="2"/></g>
          <path d="M36 29q3 4 6 0" fill="none" stroke="#426879" stroke-linecap="round"/>
          <g fill="#eea49a" opacity=".75"><ellipse cx="24" cy="31" rx="3" ry="2"/><ellipse cx="52" cy="31" rx="3" ry="2"/></g>
        </symbol>
        <symbol id="login-spark" viewBox="0 0 30 30">
          <path fill="#ffd29c" d="M15 0Q17 12 30 15Q18 18 15 30Q12 18 0 15Q12 12 15 0Z"/>
        </symbol>
        <symbol id="login-wire" viewBox="0 0 70 46">
          <path d="M29 10a6 6 0 1 1 11 4l-5 6v4L8 37q-5 4 0 5h54q5-1 0-5L35 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/>
        </symbol>
      </defs>
      <path d="M0 397C149 535 301 412 419 391S732 464 901 335 1137 136 1344 192V380C1201 271 1114 378 991 426S754 494 592 455 364 470 245 551 65 625 0 580Z" fill="url(#login-wave)" opacity=".53"/>
      <path d="M0 540C154 613 258 477 420 422S736 482 920 400 1160 179 1344 234" fill="none" stroke="url(#login-rim-light)" stroke-width="16" opacity=".2" class="login-scene-glow"/>
      <path d="M0 540C154 613 258 477 420 422S736 482 920 400 1160 179 1344 234" fill="none" stroke="url(#login-rim-light)" stroke-width="3" opacity=".73"/>
      <g class="login-clouds">
        <use href="#login-cloud" x="285" y="244" width="80" height="51"/>
        <use href="#login-cloud" x="1012" y="157" width="84" height="53"/>
      </g>
      <g class="login-clouds">
        <use href="#login-spark" x="349" y="170" width="25" height="25"/>
        <use href="#login-spark" x="967" y="112" width="29" height="29"/>
        <use href="#login-spark" x="971" y="569" width="24" height="24"/>
        <use href="#login-spark" x="350" y="586" width="27" height="27"/>
        <use href="#login-spark" x="957" y="219" width="17" height="17"/>
      </g>
      <use href="#login-wire" x="325" y="337" width="48" height="32" transform="rotate(-13 350 353)" color="#a7d9de" opacity=".48"/>
      <use href="#login-wire" x="970" y="467" width="72" height="48" transform="rotate(15 1006 490)" color="#ffc496" opacity=".58"/>
    </svg>
    <div class="card login-card">
      <div class="login-brand-art" aria-hidden="true">
        <svg class="login-brand-pattern" viewBox="0 0 460 260" aria-hidden="true" focusable="false">
          <defs>
            <symbol id="login-shirt-outline" viewBox="0 0 60 56">
              <path d="M17 6l7-3q6 8 12 0l7 3 14 12-8 10-7-5v27q-12 5-24 0V23l-7 5-8-10z"/>
            </symbol>
            <symbol id="login-dress-outline" viewBox="0 0 50 62">
              <path d="M11 3l6-1q2 12 8 12t8-12l6 1-4 15 1 8 11 28q-5 5-12 2-5 6-10 1-5 5-10-1-7 3-12-2l11-28 1-8zM14 26q11 5 22 0M19 32l-4 15m15-15 4 15"/>
            </symbol>
            <symbol id="login-shorts-outline" viewBox="0 0 52 48">
              <path d="M8 4h36l5 38-17 2-6-18-6 18-17-2zM7 11h38M13 12l-5 9m31-9 5 9M26 12v10"/>
            </symbol>
            <symbol id="login-jacket-outline" viewBox="0 0 62 58">
              <path d="M23 4h16l14 8 7 29-9 3-7-23v31H18V21l-7 23-9-3 7-29zM23 4l8 12 8-12m-8 12v36m-8-46-3 14 11-4 11 4-3-14M21 36h6m8 0h6"/>
            </symbol>
            <symbol id="login-card-wire" viewBox="0 0 70 48">
              <path d="M28 11a7 7 0 1 1 11 6l-4 4v4L7 39q-5 5 1 6h54q6-1 1-6L35 25"/>
            </symbol>
          </defs>
          <use href="#login-shirt-outline" x="126" y="-6" width="53" height="53" transform="rotate(-18 153 20)"/>
          <use href="#login-shirt-outline" x="314" y="12" width="52" height="52" transform="rotate(13 340 38)"/>
          <use href="#login-shirt-outline" x="390" y="11" width="56" height="56" transform="rotate(16 418 39)"/>
          <use href="#login-dress-outline" x="4" y="70" width="47" height="58" transform="rotate(-10 27 99)"/>
          <use href="#login-shorts-outline" x="39" y="140" width="44" height="43" transform="rotate(14 61 162)"/>
          <use href="#login-shorts-outline" x="369" y="133" width="43" height="43" transform="rotate(15 390 154)"/>
          <use href="#login-shirt-outline" x="-7" y="201" width="63" height="55" transform="rotate(-20 25 228)"/>
          <use href="#login-jacket-outline" x="394" y="197" width="62" height="57" transform="rotate(14 425 225)"/>
          <use class="login-pattern-hanger-accent" href="#login-card-wire" x="58" y="20" width="63" height="45" transform="rotate(-18 90 42)"/>
          <use href="#login-card-wire" x="397" y="94" width="53" height="38" transform="rotate(19 423 113)"/>
          <path d="M46 3l3 5 6 1-4 4 1 6-6-3-5 3 1-6-4-4 6-1zM75 92q2 7 9 9-7 2-9 9-2-7-9-9 7-2 9-9zM292 24q2 5 7 7-5 2-7 7-2-5-7-7 5-2 7-7z"/>
        </svg>
        <span class="login-brand-spark login-brand-spark-left">✦</span>
        <span class="login-brand-spark login-brand-spark-right">✦</span>
        <svg class="login-hanger" viewBox="0 0 110 68" aria-hidden="true" focusable="false">
          <path d="M46 13a9 9 0 1 1 15 6l-6 6v7L10 55q-8 4-4 9 2 2 10 2h15m48 0h15q8 0 10-2 4-5-4-9L55 32M45 57q10 11 20 0"/>
        </svg>
        <div class="login-wordmark"><span>IPAH</span><span>KIDS</span></div>
      </div>
      <h2 class="card-title">Toko Pakaian Ipah Kids</h2>
      <p class="login-intro">
        Silakan masuk sesuai akun Kasir atau Pemilik Toko
      </p>

      <?php if (!empty($error)): ?>
        <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
      <?php endif; ?>

      <form method="POST" action="/login">
        <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf) ?>">
        <div class="form-group login-field login-user-field">
          <label for="username">Username</label>
          <input type="text" id="username" name="username" required autofocus placeholder="Contoh: kasir1 atau pemilik1">
        </div>
        <div class="form-group login-field login-password-field">
          <label for="password">Password</label>
          <input type="password" id="password" name="password" required placeholder="Masukkan password">
        </div>
        <button type="submit" class="btn btn-primary btn-block">Masuk <span aria-hidden="true">→</span></button>
      </form>
    </div>
  </div>
</body>
</html>
