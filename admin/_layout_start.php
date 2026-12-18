<?php
/**
 * Layout Awal Panel Admin PT Mandiri Reksa Transindo
 * Variabel opsional: $adminTitle, $adminNav
 */
require_once __DIR__ . '/../includes/functions.php';
$adminUser = requireAdmin();
$pdo = getPDO();
$flash = getFlash();
$adminNav = $adminNav ?? 'dashboard';
$title = isset($adminTitle) ? $adminTitle . ' — Admin ' . APP_NAME : 'Admin — ' . APP_NAME;

$pendingBookingsCount = (int)$pdo->query("SELECT COUNT(*) FROM bookings WHERE status = 'pending'")->fetchColumn();
$unreadMessagesCount = (int)$pdo->query("SELECT COUNT(*) FROM contact_messages WHERE is_read = 0")->fetchColumn();
?>
<!DOCTYPE html>
<html lang="id" data-theme="dark">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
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
  </div>

  <div class="admin-layout">
    <aside class="admin-sidebar">
      <div style="display:flex;align-items:center;justify-content:space-between;padding:4px 6px 16px;">
        <a href="<?= e(url('admin/index.php')) ?>" class="brand">
          <span class="brand-logo" style="width:34px;height:34px;border-radius:10px;flex-shrink:0;">M</span>
          <span class="brand-text" style="font-size:1.05rem;">MRT <strong>Admin</strong></span>
        </a>
        <button type="button" class="icon-btn theme-toggle" id="themeToggle" style="width:34px;height:34px;" title="Ganti Tema">
          <svg class="icon-sun" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="4"/><path d="M12 2v2"/><path d="M12 20v2"/><path d="m4.93 4.93 1.41 1.41"/><path d="m17.66 17.66 1.41 1.41"/><path d="M2 12h2"/><path d="M20 12h2"/></svg>
          <svg class="icon-moon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9Z"/></svg>
        </button>
      </div>

      <a href="<?= e(url('admin/index.php')) ?>" class="admin-nav-link <?= $adminNav === 'dashboard' ? 'active' : '' ?>">Dashboard</a>
      <a href="<?= e(url('admin/bookings.php')) ?>" class="admin-nav-link <?= $adminNav === 'bookings' ? 'active' : '' ?>">
        <span>Pemesanan</span>
        <?php if ($pendingBookingsCount > 0): ?>
          <span class="badge badge-warning" style="margin-left:auto;"><?= $pendingBookingsCount ?></span>
        <?php endif; ?>
      </a>
      <a href="<?= e(url('admin/mobil.php')) ?>" class="admin-nav-link <?= $adminNav === 'mobil' ? 'active' : '' ?>">Kelola Armada</a>
      <a href="<?= e(url('admin/users.php')) ?>" class="admin-nav-link <?= $adminNav === 'users' ? 'active' : '' ?>">Pelanggan</a>
      <a href="<?= e(url('admin/pesan.php')) ?>" class="admin-nav-link <?= $adminNav === 'pesan' ? 'active' : '' ?>">
        <span>Pesan Masuk</span>
        <?php if ($unreadMessagesCount > 0): ?>
          <span class="badge badge-info" style="margin-left:auto;"><?= $unreadMessagesCount ?></span>
        <?php endif; ?>
      </a>

      <div style="margin-top:auto;padding-top:16px;border-top:1px solid var(--border);display:grid;gap:8px;">
        <div style="padding:8px 10px;font-size:0.84rem;">
          <strong style="display:block;"><?= e($adminUser['name']) ?></strong>
          <small class="text-muted">Administrator</small>
        </div>
        <a href="<?= e(url('index.php')) ?>" class="btn btn-glass btn-sm">Lihat Website Publik</a>
        <a href="<?= e(url('logout.php')) ?>" class="btn btn-danger btn-sm">Keluar</a>
      </div>
    </aside>

    <div class="admin-main">
      <?php if ($flash): ?>
        <div class="alert alert-<?= e($flash['type']) ?>" style="margin-bottom:20px;">
          <span><?= e($flash['message']) ?></span>
          <button type="button" class="alert-close" onclick="this.parentElement.remove()">&times;</button>
        </div>
      <?php endif; ?>
