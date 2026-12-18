<?php
$adminTitle = 'Kelola Pemesanan';
$adminNav = 'bookings';
require_once __DIR__ . '/_layout_start.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'update_booking') {
    requireCsrf();
    $bookingId = (int)($_POST['booking_id'] ?? 0);
    $status = $_POST['status'] ?? 'pending';
    $paymentStatus = $_POST['payment_status'] ?? 'unpaid';
    $adminNotes = trim($_POST['admin_notes'] ?? '');

    $allowedStatus = ['pending', 'confirmed', 'active', 'completed', 'cancelled'];
    $allowedPay = ['unpaid', 'pending_verification', 'paid', 'refunded'];

    if (in_array($status, $allowedStatus, true) && in_array($paymentStatus, $allowedPay, true)) {
        $upd = $pdo->prepare('UPDATE bookings SET status = ?, payment_status = ?, admin_notes = ? WHERE id = ?');
        $upd->execute([$status, $paymentStatus, $adminNotes !== '' ? $adminNotes : null, $bookingId]);
        setFlash('success', 'Status pemesanan berhasil diperbarui.');
    }
    redirect('admin/bookings.php');
}

$filterStatus = trim($_GET['status'] ?? '');
$q = trim($_GET['q'] ?? '');

$sql = "
    SELECT b.*, u.name AS customer_name, u.phone AS customer_phone, c.name AS car_name, c.plate_number
    FROM bookings b
    JOIN users u ON u.id = b.user_id
    JOIN cars c ON c.id = b.car_id
    WHERE 1=1
";
$params = [];

if ($filterStatus !== '') {
    $sql .= ' AND b.status = ?';
    $params[] = $filterStatus;
}
if ($q !== '') {
    $sql .= ' AND (b.booking_code LIKE ? OR u.name LIKE ? OR c.name LIKE ?)';
    $like = '%' . $q . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}
$sql .= ' ORDER BY b.created_at DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$bookings = $stmt->fetchAll();
?>

<div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;margin-bottom:22px;">
  <div>
    <span class="section-eyebrow">Transaksi Sewa</span>
    <h1 style="margin:0;font-size:1.9rem;">Kelola Pemesanan</h1>
  </div>
</div>

<div class="glass-card" style="padding:18px;margin-bottom:20px;">
  <form method="get" style="display:flex;gap:12px;flex-wrap:wrap;align-items:center;">
    <input type="text" name="q" class="form-control" style="max-width:280px;" placeholder="Cari kode booking / nama..." value="<?= e($q) ?>">
    <select name="status" class="form-select" style="max-width:220px;">
      <option value="">Semua Status</option>
      <?php foreach (['pending', 'confirmed', 'active', 'completed', 'cancelled'] as $st): ?>
        <option value="<?= e($st) ?>" <?= $filterStatus === $st ? 'selected' : '' ?>><?= e(bookingStatusMeta($st)['label']) ?></option>
      <?php endforeach; ?>
    </select>
    <button type="submit" class="btn btn-primary btn-sm">Filter</button>
    <a href="<?= e(url('admin/bookings.php')) ?>" class="btn btn-glass btn-sm">Reset</a>
  </form>
</div>

<div style="display:grid;gap:16px;">
  <?php if (!$bookings): ?>
    <div class="glass-card" style="padding:36px;text-align:center;">
      <p class="text-muted" style="margin:0;">Tidak ada pemesanan yang cocok dengan filter.</p>
    </div>
  <?php else: ?>
    <?php foreach ($bookings as $b): ?>
      <?php
        $bMeta = bookingStatusMeta($b['status']);
        $pMeta = paymentStatusMeta($b['payment_status']);
      ?>
      <div class="glass-card" style="padding:20px;">
        <div style="display:flex;justify-content:space-between;flex-wrap:wrap;gap:12px;margin-bottom:14px;border-bottom:1px solid var(--border);padding-bottom:12px;">
          <div>
            <strong style="font-size:1.1rem;"><?= e($b['booking_code']) ?></strong>
            <span class="badge <?= e($bMeta['class']) ?>" style="margin-left:6px;"><?= e($bMeta['label']) ?></span>
            <span class="badge <?= e($pMeta['class']) ?>"><?= e($pMeta['label']) ?></span>
            <div class="text-muted" style="font-size:0.86rem;margin-top:4px;">
              Pelanggan: <strong><?= e($b['customer_name']) ?></strong> (<?= e($b['customer_phone']) ?>) &bull;
              Unit: <strong><?= e($b['car_name']) ?></strong> (<?= e($b['plate_number']) ?>)
            </div>
          </div>
          <div style="text-align:right;">
            <strong style="font-size:1.2rem;color:var(--primary-2);"><?= e(rupiah($b['total_price'])) ?></strong>
            <div class="text-muted" style="font-size:0.82rem;">
              <?= e(formatTanggal($b['start_date'])) ?> &ndash; <?= e(formatTanggal($b['end_date'])) ?> (<?= (int)$b['total_days'] ?> hari)
            </div>
          </div>
        </div>

        <form method="post" class="admin-booking-form">
          <?= csrfField() ?>
          <input type="hidden" name="action" value="update_booking">
          <input type="hidden" name="booking_id" value="<?= (int)$b['id'] ?>">

          <div>
            <label class="form-label">Status Sewa</label>
            <select name="status" class="form-select">
              <?php foreach (['pending', 'confirmed', 'active', 'completed', 'cancelled'] as $st): ?>
                <option value="<?= e($st) ?>" <?= $b['status'] === $st ? 'selected' : '' ?>><?= e(bookingStatusMeta($st)['label']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div>
            <label class="form-label">Status Bayar</label>
            <select name="payment_status" class="form-select">
              <?php foreach (['unpaid', 'pending_verification', 'paid', 'refunded'] as $ps): ?>
                <option value="<?= e($ps) ?>" <?= $b['payment_status'] === $ps ? 'selected' : '' ?>><?= e(paymentStatusMeta($ps)['label']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div>
            <label class="form-label">Catatan Admin</label>
            <input type="text" name="admin_notes" class="form-control" value="<?= e($b['admin_notes']) ?>" placeholder="Catatan verifikasi / serah terima">
          </div>
          <div style="display:flex;gap:8px;">
            <?php if ($b['payment_proof']): ?>
              <a href="<?= e(url($b['payment_proof'])) ?>" target="_blank" class="btn btn-glass btn-sm">Lihat Bukti</a>
            <?php endif; ?>
            <button type="submit" class="btn btn-primary btn-sm">Simpan</button>
          </div>
        </form>
      </div>
    <?php endforeach; ?>
  <?php endif; ?>
</div>

<?php require_once __DIR__ . '/_layout_end.php'; ?>
