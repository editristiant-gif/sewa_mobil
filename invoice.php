<?php
require_once __DIR__ . '/includes/functions.php';
$user = requireLogin();
$pdo = getPDO();

$bookingId = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare("
    SELECT b.*, c.name AS car_name, c.plate_number, c.brand, c.year, c.transmission,
           u.name AS customer_name, u.email AS customer_email, u.phone AS customer_phone, u.address AS customer_address
    FROM bookings b
    JOIN cars c ON c.id = b.car_id
    JOIN users u ON u.id = b.user_id
    WHERE b.id = ? AND (b.user_id = ? OR ? = 'admin')
");
$stmt->execute([$bookingId, $user['id'], $user['role']]);
$b = $stmt->fetch();

if (!$b) {
    setFlash('error', 'Invoice tidak ditemukan.');
    redirect('riwayat.php');
}

$pageTitle = 'Invoice ' . $b['booking_code'];
require_once __DIR__ . '/includes/header.php';
$bMeta = bookingStatusMeta($b['status']);
$pMeta = paymentStatusMeta($b['payment_status']);
?>

<div class="container" style="padding:32px 0 64px;max-width:860px;">
  <div class="no-print" style="display:flex;justify-content:space-between;align-items:center;margin-bottom:18px;gap:12px;">
    <a href="<?= e(url('booking-detail.php?id=' . (int)$b['id'])) ?>" class="btn btn-glass btn-sm">&larr; Kembali</a>
    <button type="button" onclick="window.print()" class="btn btn-primary btn-sm">Cetak / Simpan PDF</button>
  </div>

  <div class="glass-card" style="padding:36px;">
    <div style="display:flex;justify-content:space-between;flex-wrap:wrap;gap:20px;border-bottom:1px solid var(--border);padding-bottom:22px;margin-bottom:22px;">
      <div>
        <div class="brand" style="margin-bottom:8px;">
          <span class="brand-text" style="font-size:1.45rem;">PT Mandiri Reksa <strong>Transindo</strong></span>
        </div>
        <div class="text-muted" style="font-size:0.86rem;">
          Jl. Jend. Sudirman Kav. 52, Jakarta Selatan<br>
          halo@mandirireksatransindo.id &bull; +62 812-0000-1111
        </div>
      </div>
      <div style="text-align:right;">
        <span class="section-eyebrow" style="margin-bottom:2px;">INVOICE RESMI</span>
        <h1 style="margin:0;font-size:1.5rem;"><?= e($b['booking_code']) ?></h1>
        <small class="text-muted">Dibuat: <?= e(formatTanggal($b['created_at'])) ?></small>
        <div style="margin-top:8px;display:flex;gap:6px;justify-content:flex-end;">
          <span class="badge <?= e($bMeta['class']) ?>"><?= e($bMeta['label']) ?></span>
          <span class="badge <?= e($pMeta['class']) ?>"><?= e($pMeta['label']) ?></span>
        </div>
      </div>
    </div>

    <div class="form-row" style="margin-bottom:24px;">
      <div class="spec-box">
        <small>Ditagihkan Kepada</small>
        <strong><?= e($b['customer_name']) ?></strong>
        <div class="text-muted" style="font-size:0.85rem;margin-top:4px;">
          <?= e($b['customer_email']) ?> &bull; <?= e($b['customer_phone']) ?><br>
          <?= e($b['customer_address'] ?: '-') ?>
        </div>
      </div>
      <div class="spec-box">
        <small>Detail Unit &amp; Jadwal</small>
        <strong><?= e($b['car_name']) ?> (<?= e($b['plate_number']) ?>)</strong>
        <div class="text-muted" style="font-size:0.85rem;margin-top:4px;">
          <?= e(formatTanggal($b['start_date'])) ?> s/d <?= e(formatTanggal($b['end_date'])) ?> (<?= (int)$b['total_days'] ?> hari)<br>
          Lokasi: <?= e($b['pickup_location']) ?>
        </div>
      </div>
    </div>

    <div class="table-wrap">
      <table class="data-table">
        <thead>
          <tr>
            <th>Deskripsi Layanan</th>
            <th style="text-align:right;">Rincian</th>
            <th style="text-align:right;">Subtotal</th>
          </tr>
        </thead>
        <tbody>
          <tr>
            <td>Sewa Mobil — <?= e($b['car_name']) ?></td>
            <td style="text-align:right;"><?= (int)$b['total_days'] ?> hari</td>
            <td style="text-align:right;"><?= e(rupiah($b['car_subtotal'])) ?></td>
          </tr>
          <?php if ((int)$b['driver_subtotal'] > 0): ?>
          <tr>
            <td>Layanan Sopir Profesional</td>
            <td style="text-align:right;"><?= (int)$b['total_days'] ?> hari</td>
            <td style="text-align:right;"><?= e(rupiah($b['driver_subtotal'])) ?></td>
          </tr>
          <?php endif; ?>
          <?php if ((int)$b['delivery_fee'] > 0): ?>
          <tr>
            <td>Biaya Antar-Jemput Lokasi</td>
            <td style="text-align:right;">1x perjalanan</td>
            <td style="text-align:right;"><?= e(rupiah($b['delivery_fee'])) ?></td>
          </tr>
          <?php endif; ?>
          <?php if ((int)$b['insurance_fee'] > 0): ?>
          <tr>
            <td>Asuransi All-Risk Shield</td>
            <td style="text-align:right;"><?= (int)$b['total_days'] ?> hari</td>
            <td style="text-align:right;"><?= e(rupiah($b['insurance_fee'])) ?></td>
          </tr>
          <?php endif; ?>
        </tbody>
        <tfoot>
          <tr>
            <th colspan="2" style="text-align:right;font-size:1rem;">TOTAL TAGIHAN</th>
            <th style="text-align:right;font-size:1.2rem;color:var(--primary-2);"><?= e(rupiah($b['total_price'])) ?></th>
          </tr>
        </tfoot>
      </table>
    </div>

    <p class="text-muted" style="margin-top:24px;font-size:0.84rem;text-align:center;">
      Terima kasih telah mempercayakan perjalanan Anda kepada PT Mandiri Reksa Transindo. Invoice ini sah diterbitkan secara elektronik.
    </p>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
