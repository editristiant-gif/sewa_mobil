<?php
/**
 * Header & Navbar Publik PT Mandiri Reksa Transindo
 * Variabel opsional sebelum include: $pageTitle, $pageDescription, $activeNav
 */
require_once __DIR__ . '/functions.php';

$user = currentUser();
$flash = getFlash();
$activeNav = $activeNav ?? '';
$title = isset($pageTitle) ? $pageTitle . ' — ' . APP_NAME : APP_NAME . ' — ' . APP_TAGLINE;
$desc = $pageDescription ?? 'Sewa mobil modern lepas kunci atau dengan sopir profesional. Proses cepat, armada terawat, harga transparan.';
?>
<!DOCTYPE html>
<html lang="id" data-theme="dark">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="description" content="<?= e($desc) ?>">
  <title><?= e($title) ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@500;600;700;800&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= e(url('assets/css/style.css')) ?>">
  <script>
    (function() {
      var saved = localStorage.getItem('mrt_theme');
      if (saved === 'light' || saved === 'dark') {
        document.documentElement.setAttribute('data-theme', saved);
      }
    })();
  </script>
</head>
<body>
  <div class="ambient-bg" aria-hidden="true">
    <div class="ambient-orb orb-1"></div>
    <div class="ambient-orb orb-2"></div>
    <div class="ambient-orb orb-3"></div>
  </div>

  <header class="site-header" id="siteHeader">
    <div class="container nav-inner">
      <a href="<?= e(url('index.php')) ?>" class="brand">
        <span class="brand-logo" aria-hidden="true">
          <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M19 17h2c.6 0 1-.4 1-1v-3c0-.9-.7-1.7-1.5-1.9C18.7 10.6 16 10 16 10s-1.3-1.4-2.2-2.3c-.5-.4-1.1-.7-1.8-.7H5c-.6 0-1.1.4-1.4.9l-1.4 2.9A3.7 3.7 0 0 0 2 12v4c0 .6.4 1 1 1h2"/>
            <circle cx="7" cy="17" r="2"/>
            <path d="M9 17h6"/>
            <circle cx="17" cy="17" r="2"/>
          </svg>
        </span>
        <span class="brand-text">PT Mandiri Reksa <strong>Transindo</strong></span>
      </a>

      <nav class="nav-links" id="navLinks" aria-label="Navigasi Utama">
        <a href="<?= e(url('index.php')) ?>" class="nav-link <?= $activeNav === 'home' ? 'active' : '' ?>">Beranda</a>
        <a href="<?= e(url('katalog.php')) ?>" class="nav-link <?= $activeNav === 'katalog' ? 'active' : '' ?>">Armada Mobil</a>
        <a href="<?= e(url('tentang.php')) ?>" class="nav-link <?= $activeNav === 'tentang' ? 'active' : '' ?>">Tentang Kami</a>
        <a href="<?= e(url('kontak.php')) ?>" class="nav-link <?= $activeNav === 'kontak' ? 'active' : '' ?>">Kontak</a>
        <?php if ($user): ?>
          <a href="<?= e(url('riwayat.php')) ?>" class="nav-link <?= $activeNav === 'riwayat' ? 'active' : '' ?>">Pesanan Saya</a>
        <?php endif; ?>
        <?php if ($user && $user['role'] === 'admin'): ?>
          <a href="<?= e(url('admin/index.php')) ?>" class="nav-link nav-admin">Panel Admin</a>
        <?php endif; ?>
      </nav>

      <div class="nav-actions">
        <button type="button" class="icon-btn theme-toggle" id="themeToggle" title="Ganti Tema Terang / Gelap" aria-label="Ganti Tema">
          <svg class="icon-sun" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="4"/><path d="M12 2v2"/><path d="M12 20v2"/><path d="m4.93 4.93 1.41 1.41"/><path d="m17.66 17.66 1.41 1.41"/><path d="M2 12h2"/><path d="M20 12h2"/><path d="m6.34 17.66-1.41 1.41"/><path d="m19.07 4.93-1.41 1.41"/></svg>
          <svg class="icon-moon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9Z"/></svg>
        </button>

        <?php if ($user): ?>
          <div class="user-menu">
            <button type="button" class="user-pill" id="userMenuBtn">
              <span class="user-avatar"><?= e(strtoupper(substr($user['name'], 0, 1))) ?></span>
              <span class="user-name"><?= e(explode(' ', $user['name'])[0]) ?></span>
              <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m6 9 6 6 6-6"/></svg>
            </button>
            <div class="user-dropdown glass-card" id="userDropdown">
              <div class="dropdown-header">
                <strong><?= e($user['name']) ?></strong>
                <small><?= e($user['email']) ?></small>
              </div>
              <a href="<?= e(url('riwayat.php')) ?>">Riwayat Sewa</a>
              <a href="<?= e(url('profil.php')) ?>">Profil &amp; Akun</a>
              <?php if ($user['role'] === 'admin'): ?>
                <a href="<?= e(url('admin/index.php')) ?>">Dashboard Admin</a>
              <?php endif; ?>
              <div class="dropdown-divider"></div>
              <a href="<?= e(url('logout.php')) ?>" class="text-danger">Keluar</a>
            </div>
          </div>
        <?php else: ?>
          <a href="<?= e(url('login.php')) ?>" class="btn btn-ghost btn-sm hide-mobile">Masuk</a>
          <a href="<?= e(url('register.php')) ?>" class="btn btn-primary btn-sm">Daftar</a>
        <?php endif; ?>

        <button type="button" class="icon-btn mobile-toggle" id="mobileToggle" aria-label="Buka Menu">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
        </button>
      </div>
    </div>
  </header>

  <?php if ($flash): ?>
    <div class="container flash-wrap">
      <div class="alert alert-<?= e($flash['type']) ?>" role="alert">
        <span><?= e($flash['message']) ?></span>
        <button type="button" class="alert-close" onclick="this.parentElement.remove()" aria-label="Tutup">&times;</button>
      </div>
    </div>
  <?php endif; ?>

  <main class="main-content">
