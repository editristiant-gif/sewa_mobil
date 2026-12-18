<?php
require_once __DIR__ . '/includes/functions.php';
$user = requireLogin();
$pdo = getPDO();

$stmt = $pdo->prepare("
    SELECT b.*, c.name AS car_name, c.slug AS car_slug, c.image AS car_image, c.transmission, c.plate_number
    FROM bookings b
    JOIN cars c ON c.id = b.car_id
    WHERE b.user_id = ?
    ORDER BY b.created_at DESC
");
$stmt->execute([$user['id']]);
$bookings = $stmt->fetchAll();

$pageTitle = 'Pesanan Saya';
$activeNav = 'riwayat';
require_once __DIR__ . '/includes/header.php';
?>

<section class="page-banner">
  <div class="container" style="display:flex;justify-content:space-between;align-items:flex-end;flex-wrap:wrap;gap:16px;">
    <div>
      <span class="section-eyebrow">Dashboard Pelanggan</span>
      <h1>Riwayat Pemesanan Sewa</h1>
      <p class="section-desc">Pantau status konfirmasi, unggah bukti pembayaran, atau cetak invoice sewa Anda.</p>
    </div>
    <a href="<?= e(url('katalog.php')) ?>" class="btn btn-primary">+ Sewa Mobil Lagi</a>
  </div>
</section>

<section class="section" style="padding-top:10px;">
  <div class="container">
    <?php if (!$bookings): ?>
      <div class="glass-card" style="padding:48px 24px;text-align:center;">
        <h3>Belum Ada Riwayat Sewa</h3>
        <p class="text-muted">Anda belum pernah melakukan pemesanan mobil. Yuk pilih armada favorit Anda sekarang!</p>
        <a href="<?= e(url('katalog.php')) ?>" class="btn btn-primary">Jelajahi Armada</a>
      </div>
    <?php else: ?>
      <div style="display:grid;gap:16px;">
        <?php foreach ($bookings as $b): ?>
          <?php
            $bMeta = bookingStatusMeta($b['status']);
            $pMeta = paymentStatusMeta($b['payment_status']);
          ?>
          <div class="glass-card" style="padding:20px;display:flex;flex-wrap:wrap;gap:20px;align-items:center;justify-content:space-between;">
            <div style="display:flex;gap:16px;align-items:center;flex-wrap:wrap;">
              <img src="<?= e(url($b['car_image'])) ?>" alt="<?= e($b['car_name']) ?>" style="width:120px;height:78px;object-fit:cover;border-radius:12px;">
              <div>
                <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;margin-bottom:6px;">
                  <strong style="font-family:'Outfit',sans-serif;font-size:1.05rem;"><?= e($b['booking_code']) ?></strong>
                  <span class="badge <?= e($bMeta['class']) ?>"><?= e($bMeta['label']) ?></span>
                  <span class="badge <?= e($pMeta['class']) ?>"><?= e($pMeta['label']) ?></span>
                </div>
                <div style="font-weight:700;font-size:1.08rem;margin-bottom:4px;"><?= e($b['car_name']) ?></div>
                <div class="text-muted" style="font-size:0.86rem;">
                  <?= e(formatTanggal($b['start_date'])) ?> &ndash; <?= e(formatTanggal($b['end_date'])) ?> (<?= (int)$b['total_days'] ?> hari)
                  &bull; <?= $b['with_driver'] ? 'Dengan Sopir' : 'Lepas Kunci' ?>
                </div>
              </div>
            </div>

            <div style="display:flex;align-items:center;gap:14px;flex-wrap:wrap;">
              <div style="text-align:right;">
                <small class="text-muted" style="display:block;font-size:0.78rem;">Total Biaya</small>
                <strong style="font-family:'Outfit',sans-serif;font-size:1.2rem;"><?= e(rupiah($b['total_price'])) ?></strong>
              </div>
              <a href="<?= e(url('booking-detail.php?id=' . (int)$b['id'])) ?>" class="btn btn-primary btn-sm">Detail &amp; Bayar</a>
              <a href="<?= e(url('invoice.php?id=' . (int)$b['id'])) ?>" class="btn btn-glass btn-sm">Invoice</a>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
