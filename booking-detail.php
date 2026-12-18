<?php
require_once __DIR__ . '/includes/functions.php';
$user = requireLogin();
$pdo = getPDO();

$bookingId = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare("
    SELECT b.*, c.name AS car_name, c.slug AS car_slug, c.image AS car_image, c.plate_number, c.transmission, c.fuel_type
    FROM bookings b
    JOIN cars c ON c.id = b.car_id
    WHERE b.id = ? AND (b.user_id = ? OR ? = 'admin')
");
$stmt->execute([$bookingId, $user['id'], $user['role']]);
$booking = $stmt->fetch();

if (!$booking) {
    setFlash('error', 'Data pemesanan tidak ditemukan.');
    redirect('riwayat.php');
}

// Upload bukti bayar
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'upload_proof') {
    requireCsrf();
    if ($booking['status'] === 'cancelled') {
        setFlash('error', 'Pesanan yang telah dibatalkan tidak dapat dibayar.');
        redirect('booking-detail.php?id=' . $bookingId);
    }

    $upload = handleImageUpload($_FILES['payment_proof'] ?? [], 'payments');
    if (!$upload['ok']) {
        setFlash('error', $upload['error']);
        redirect('booking-detail.php?id=' . $bookingId);
    }

    $upd = $pdo->prepare("UPDATE bookings SET payment_proof = ?, payment_status = 'pending_verification' WHERE id = ?");
    $upd->execute([$upload['path'], $bookingId]);

    setFlash('success', 'Bukti pembayaran berhasil diunggah! Admin akan segera memverifikasi pembayaran Anda.');
    redirect('booking-detail.php?id=' . $bookingId);
}

// Batalkan pesanan jika masih pending
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'cancel_booking') {
    requireCsrf();
    if ($booking['status'] !== 'pending') {
        setFlash('error', 'Hanya pesanan berstatus Menunggu Konfirmasi yang dapat dibatalkan sendiri.');
        redirect('booking-detail.php?id=' . $bookingId);
    }

    $upd = $pdo->prepare("UPDATE bookings SET status = 'cancelled' WHERE id = ?");
    $upd->execute([$bookingId]);
    setFlash('info', 'Pemesanan ' . $booking['booking_code'] . ' telah dibatalkan.');
    redirect('booking-detail.php?id=' . $bookingId);
}

$pageTitle = 'Detail Pesanan ' . $booking['booking_code'];
$activeNav = 'riwayat';
require_once __DIR__ . '/includes/header.php';

$bMeta = bookingStatusMeta($booking['status']);
$pMeta = paymentStatusMeta($booking['payment_status']);
?>

<div class="container">
  <div style="padding-top:24px;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;">
    <a href="<?= e(url('riwayat.php')) ?>" class="btn btn-glass btn-sm">&larr; Kembali ke Riwayat</a>
    <a href="<?= e(url('invoice.php?id=' . (int)$booking['id'])) ?>" class="btn btn-primary btn-sm">Lihat / Cetak Invoice</a>
  </div>

  <div class="detail-layout">
    <div class="glass-card detail-panel">
      <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;margin-bottom:14px;">
        <div>
          <span class="section-eyebrow">Kode Pemesanan</span>
          <h1 style="margin:0;font-size:1.75rem;"><?= e($booking['booking_code']) ?></h1>
        </div>
        <div style="display:flex;gap:8px;flex-wrap:wrap;">
          <span class="badge <?= e($bMeta['class']) ?>"><?= e($bMeta['label']) ?></span>
          <span class="badge <?= e($pMeta['class']) ?>"><?= e($pMeta['label']) ?></span>
        </div>
      </div>

      <div style="display:flex;gap:16px;align-items:center;padding:14px;border-radius:14px;border:1px solid var(--border);background:var(--input-bg);margin-bottom:18px;flex-wrap:wrap;">
        <img src="<?= e(url($booking['car_image'])) ?>" alt="<?= e($booking['car_name']) ?>" style="width:130px;height:84px;object-fit:cover;border-radius:10px;">
        <div>
          <h3 style="margin-bottom:4px;"><?= e($booking['car_name']) ?></h3>
          <div class="text-muted" style="font-size:0.86rem;">
            Plat: <?= e($booking['plate_number']) ?> &bull; <?= e($booking['transmission']) ?> &bull; <?= e($booking['fuel_type']) ?>
          </div>
        </div>
      </div>

      <div class="spec-grid">
        <div class="spec-box"><small>Tanggal Ambil</small><strong><?= e(formatTanggal($booking['start_date'])) ?></strong></div>
        <div class="spec-box"><small>Tanggal Kembali</small><strong><?= e(formatTanggal($booking['end_date'])) ?></strong></div>
        <div class="spec-box"><small>Durasi</small><strong><?= (int)$booking['total_days'] ?> Hari</strong></div>
        <div class="spec-box"><small>Layanan Sopir</small><strong><?= $booking['with_driver'] ? 'Dengan Sopir' : 'Lepas Kunci' ?></strong></div>
        <div class="spec-box"><small>Pengambilan</small><strong><?= $booking['delivery_option'] === 'delivery' ? 'Diantar ke Lokasi' : 'Ambil di Pool' ?></strong></div>
        <div class="spec-box"><small>Metode Bayar</small><strong><?= e(paymentMethodLabel($booking['payment_method'])) ?></strong></div>
      </div>

      <div class="spec-box" style="margin-bottom:16px;">
        <small>Lokasi Pengambilan / Antar</small>
        <strong><?= e($booking['pickup_location']) ?></strong>
      </div>

      <?php if ($booking['customer_notes']): ?>
        <div class="spec-box" style="margin-bottom:16px;">
          <small>Catatan Pelanggan</small>
          <span><?= e($booking['customer_notes']) ?></span>
        </div>
      <?php endif; ?>

      <?php if ($booking['admin_notes']): ?>
        <div class="alert alert-info" style="margin-bottom:16px;">
          <div><strong>Catatan Admin:</strong> <?= e($booking['admin_notes']) ?></div>
        </div>
      <?php endif; ?>

      <div class="price-summary">
        <div class="price-line"><span>Sewa Mobil (<?= (int)$booking['total_days'] ?> hari)</span><span><?= e(rupiah($booking['car_subtotal'])) ?></span></div>
        <div class="price-line"><span>Jasa Sopir</span><span><?= e(rupiah($booking['driver_subtotal'])) ?></span></div>
        <div class="price-line"><span>Antar-Jemput</span><span><?= e(rupiah($booking['delivery_fee'])) ?></span></div>
        <div class="price-line"><span>Asuransi All-Risk</span><span><?= e(rupiah($booking['insurance_fee'])) ?></span></div>
        <div class="price-total">
          <span>Total Pembayaran</span>
          <span class="gradient-text"><?= e(rupiah($booking['total_price'])) ?></span>
        </div>
      </div>

      <?php if ($booking['status'] === 'pending'): ?>
        <form method="post" onsubmit="return confirm('Yakin ingin membatalkan pesanan ini?');">
          <?= csrfField() ?>
          <input type="hidden" name="action" value="cancel_booking">
          <button type="submit" class="btn btn-danger btn-sm">Batalkan Pemesanan</button>
        </form>
      <?php endif; ?>
    </div>

    <!-- Panel Pembayaran -->
    <aside class="glass-card detail-panel">
      <h3 style="margin-bottom:10px;">Pembayaran &amp; Bukti Transfer</h3>
      <p class="text-muted" style="font-size:0.9rem;margin-bottom:16px;">
        Silakan lakukan pembayaran sejumlah <strong><?= e(rupiah($booking['total_price'])) ?></strong> melalui metode yang Anda pilih:
      </p>

      <div class="spec-box" style="margin-bottom:14px;">
        <?php if ($booking['payment_method'] === 'transfer_bca'): ?>
          <small>Bank BCA — PT Mandiri Reksa Transindo</small>
          <strong style="font-size:1.1rem;">5480-9912-8810</strong>
        <?php elseif ($booking['payment_method'] === 'transfer_mandiri'): ?>
          <small>Bank Mandiri — PT Mandiri Reksa Transindo</small>
          <strong style="font-size:1.1rem;">1240-0088-7712-9</strong>
        <?php elseif ($booking['payment_method'] === 'qris'): ?>
          <small>QRIS Merchant</small>
          <strong>PT Mandiri Reksa Transindo (NMID: ID1020304050)</strong>
        <?php else: ?>
          <small>Bayar di Lokasi (COD)</small>
          <strong>Pembayaran dilakukan saat serah terima kunci unit.</strong>
        <?php endif; ?>
      </div>

      <?php if ($booking['payment_proof']): ?>
        <div style="margin-bottom:16px;">
          <small class="form-label">Bukti Pembayaran Terunggah:</small>
          <img src="<?= e(url($booking['payment_proof'])) ?>" alt="Bukti Pembayaran" style="border-radius:12px;border:1px solid var(--border);max-height:260px;object-fit:contain;width:100%;background:rgba(0,0,0,0.2);">
        </div>
      <?php endif; ?>

      <?php if ($booking['status'] !== 'cancelled' && $booking['payment_status'] !== 'paid'): ?>
        <form method="post" enctype="multipart/form-data">
          <?= csrfField() ?>
          <input type="hidden" name="action" value="upload_proof">
          <div class="form-group">
            <label class="form-label" for="payment_proof">Unggah Bukti Transfer (JPG/PNG/WebP, maks 2 MB)</label>
            <input type="file" id="payment_proof" name="payment_proof" class="form-control" accept="image/jpeg,image/png,image/webp" required>
          </div>
          <button type="submit" class="btn btn-primary btn-block">Kirim Bukti Pembayaran</button>
        </form>
      <?php elseif ($booking['payment_status'] === 'paid'): ?>
        <div class="alert alert-success">
          <span>Pembayaran telah lunas dan diverifikasi. Terima kasih!</span>
        </div>
      <?php endif; ?>
    </aside>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
