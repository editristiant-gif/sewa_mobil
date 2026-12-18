<?php
$adminTitle = 'Dashboard Admin';
$adminNav = 'dashboard';
require_once __DIR__ . '/_layout_start.php';

$totalRevenue = (int)$pdo->query("SELECT COALESCE(SUM(total_price), 0) FROM bookings WHERE payment_status = 'paid' AND status != 'cancelled'")->fetchColumn();
$activeBookings = (int)$pdo->query("SELECT COUNT(*) FROM bookings WHERE status IN ('pending','confirmed','active')")->fetchColumn();
$totalCars = (int)$pdo->query("SELECT COUNT(*) FROM cars")->fetchColumn();
$availableCars = (int)$pdo->query("SELECT COUNT(*) FROM cars WHERE status = 'available'")->fetchColumn();
$totalCustomers = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role = 'customer'")->fetchColumn();

$recentBookings = $pdo->query("
    SELECT b.*, u.name AS customer_name, c.name AS car_name
    FROM bookings b
    JOIN users u ON u.id = b.user_id
    JOIN cars c ON c.id = b.car_id
    ORDER BY b.created_at DESC
    LIMIT 6
")->fetchAll();

$popularCars = $pdo->query("
    SELECT c.name, c.price_per_day, COUNT(b.id) AS total_orders
    FROM cars c
    LEFT JOIN bookings b ON b.car_id = c.id AND b.status != 'cancelled'
    GROUP BY c.id
    ORDER BY total_orders DESC, c.id ASC
    LIMIT 5
")->fetchAll();
$maxOrders = max(1, (int)($popularCars[0]['total_orders'] ?? 1));
?>

<div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;margin-bottom:24px;">
  <div>
    <span class="section-eyebrow">Ringkasan Operasional</span>
    <h1 style="margin:0;font-size:1.9rem;">Dashboard PT Mandiri Reksa Transindo</h1>
  </div>
  <a href="<?= e(url('admin/mobil-form.php')) ?>" class="btn btn-primary btn-sm">+ Tambah Armada Baru</a>
</div>

<div class="kpi-grid">
  <div class="glass-card kpi-card">
    <small>Pendapatan Terverifikasi</small>
    <strong class="gradient-text"><?= e(rupiah($totalRevenue)) ?></strong>
  </div>
  <div class="glass-card kpi-card">
    <small>Pesanan Aktif / Pending</small>
    <strong><?= $activeBookings ?> Pesanan</strong>
  </div>
  <div class="glass-card kpi-card">
    <small>Armada Tersedia</small>
    <strong><?= $availableCars ?> / <?= $totalCars ?> Unit</strong>
  </div>
  <div class="glass-card kpi-card">
    <small>Total Pelanggan</small>
    <strong><?= $totalCustomers ?> Akun</strong>
  </div>
</div>

<div class="detail-layout" style="padding:0;grid-template-columns:1.35fr 0.65fr;">
  <div class="glass-card" style="padding:22px;">
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:14px;">
      <h3 style="margin:0;">Pemesanan Terbaru</h3>
      <a href="<?= e(url('admin/bookings.php')) ?>" class="btn btn-glass btn-sm">Kelola Semua</a>
    </div>
    <div class="table-wrap">
      <table class="data-table">
        <thead>
          <tr>
            <th>Kode</th>
            <th>Pelanggan</th>
            <th>Mobil</th>
            <th>Jadwal</th>
            <th>Total</th>
            <th>Status</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($recentBookings as $rb): ?>
            <?php $bMeta = bookingStatusMeta($rb['status']); ?>
            <tr>
              <td><a href="<?= e(url('admin/bookings.php?q=' . urlencode($rb['booking_code']))) ?>" style="color:var(--primary-2);font-weight:600;"><?= e($rb['booking_code']) ?></a></td>
              <td><?= e($rb['customer_name']) ?></td>
              <td><?= e($rb['car_name']) ?></td>
              <td><?= e(formatTanggal($rb['start_date'])) ?></td>
              <td><?= e(rupiah($rb['total_price'])) ?></td>
              <td><span class="badge <?= e($bMeta['class']) ?>"><?= e($bMeta['label']) ?></span></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>

  <div class="glass-card" style="padding:22px;">
    <h3 style="margin-bottom:14px;">Armada Terpopuler</h3>
    <div style="display:grid;gap:14px;">
      <?php foreach ($popularCars as $pc): ?>
        <?php $pct = (int)round(((int)$pc['total_orders'] / $maxOrders) * 100); ?>
        <div>
          <div style="display:flex;justify-content:space-between;font-size:0.88rem;margin-bottom:5px;">
            <strong><?= e($pc['name']) ?></strong>
            <span class="text-muted"><?= (int)$pc['total_orders'] ?> sewa</span>
          </div>
          <div style="height:8px;border-radius:999px;background:var(--input-bg);overflow:hidden;">
            <div style="height:100%;width:<?= max(8, $pct) ?>%;background:linear-gradient(90deg,var(--primary),var(--primary-2));border-radius:999px;"></div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/_layout_end.php'; ?>
