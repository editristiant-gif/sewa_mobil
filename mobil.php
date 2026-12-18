<?php
require_once __DIR__ . '/includes/functions.php';

$pdo = getPDO();
$slug = trim($_GET['slug'] ?? '');
$id = (int)($_GET['id'] ?? 0);

if ($slug !== '') {
    $stmt = $pdo->prepare("
        SELECT c.*, cat.name AS category_name, cat.slug AS category_slug
        FROM cars c
        JOIN categories cat ON cat.id = c.category_id
        WHERE c.slug = ?
    ");
    $stmt->execute([$slug]);
} else {
    $stmt = $pdo->prepare("
        SELECT c.*, cat.name AS category_name, cat.slug AS category_slug
        FROM cars c
        JOIN categories cat ON cat.id = c.category_id
        WHERE c.id = ?
    ");
    $stmt->execute([$id]);
}

$car = $stmt->fetch();
if (!$car) {
    setFlash('error', 'Mobil yang Anda cari tidak ditemukan.');
    redirect('katalog.php');
}

// Proses Submit Booking
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'create_booking') {
    requireCsrf();
    $user = requireLogin();

    $startDate = trim($_POST['start_date'] ?? '');
    $endDate = trim($_POST['end_date'] ?? '');
    $withDriver = isset($_POST['with_driver']) ? 1 : 0;
    $deliveryOption = ($_POST['delivery_option'] ?? 'pickup') === 'delivery' ? 'delivery' : 'pickup';
    $insuranceOption = isset($_POST['insurance_option']) ? 1 : 0;
    $pickupLocation = trim($_POST['pickup_location'] ?? '');
    $paymentMethod = $_POST['payment_method'] ?? 'transfer_bca';
    $customerNotes = trim($_POST['customer_notes'] ?? '');

    $allowedPayments = ['transfer_bca', 'transfer_mandiri', 'qris', 'cash'];
    if (!in_array($paymentMethod, $allowedPayments, true)) {
        $paymentMethod = 'transfer_bca';
    }

    if ($car['status'] !== 'available') {
        setFlash('error', 'Maaf, unit ini sedang tidak tersedia untuk disewa.');
        redirect('mobil.php?slug=' . urlencode($car['slug']));
    }

    $today = date('Y-m-d');
    $sTs = strtotime($startDate);
    $eTs = strtotime($endDate);
    if (!$sTs || !$eTs || $startDate < $today || $endDate <= $startDate) {
        setFlash('error', 'Tanggal sewa tidak valid. Minimal sewa adalah 1 hari mulai hari ini atau setelahnya.');
        redirect('mobil.php?slug=' . urlencode($car['slug']));
    }

    $days = (int)round(($eTs - $sTs) / 86400);
    if ($days < 1 || $days > 60) {
        setFlash('error', 'Durasi sewa harus antara 1 hingga 60 hari.');
        redirect('mobil.php?slug=' . urlencode($car['slug']));
    }

    if ($pickupLocation === '') {
        $pickupLocation = $deliveryOption === 'pickup' ? 'Pool PT Mandiri Reksa Transindo Sudirman, Jakarta' : 'Alamat Pelanggan';
    }

    // Validasi bentrok jadwal di server-side
    if (!isCarAvailableForDates($pdo, (int)$car['id'], $startDate, $endDate)) {
        setFlash('error', 'Maaf, mobil ini sudah dibooking pada rentang tanggal tersebut. Silakan pilih tanggal lain.');
        redirect('mobil.php?slug=' . urlencode($car['slug']) . '&start_date=' . urlencode($startDate) . '&end_date=' . urlencode($endDate));
    }

    $carSubtotal = $days * (int)$car['price_per_day'];
    $driverSubtotal = $withDriver ? ($days * (int)$car['driver_fee_per_day']) : 0;
    $deliveryFee = $deliveryOption === 'delivery' ? DELIVERY_FEE : 0;
    $insuranceFee = $insuranceOption ? ($days * INSURANCE_FEE_PER_DAY) : 0;
    $totalPrice = $carSubtotal + $driverSubtotal + $deliveryFee + $insuranceFee;

    $bookingCode = generateBookingCode();

    $ins = $pdo->prepare("
        INSERT INTO bookings (
            booking_code, user_id, car_id, start_date, end_date, total_days,
            with_driver, delivery_option, insurance_option, pickup_location,
            car_subtotal, driver_subtotal, delivery_fee, insurance_fee, total_price,
            payment_method, payment_status, status, customer_notes
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'unpaid', 'pending', ?)
    ");
    $ins->execute([
        $bookingCode,
        $user['id'],
        $car['id'],
        $startDate,
        $endDate,
        $days,
        $withDriver,
        $deliveryOption,
        $insuranceOption,
        $pickupLocation,
        $carSubtotal,
        $driverSubtotal,
        $deliveryFee,
        $insuranceFee,
        $totalPrice,
        $paymentMethod,
        $customerNotes !== '' ? $customerNotes : null,
    ]);

    $newId = (int)$pdo->lastInsertId();
    setFlash('success', 'Pemesanan berhasil dibuat dengan kode ' . $bookingCode . '. Silakan selesaikan pembayaran Anda.');
    redirect('booking-detail.php?id=' . $newId);
}

// Proses Submit Ulasan
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'add_review') {
    requireCsrf();
    $user = requireLogin();
    $rating = max(1, min(5, (int)($_POST['rating'] ?? 5)));
    $comment = trim($_POST['comment'] ?? '');

    if (strlen($comment) < 5) {
        setFlash('error', 'Ulasan minimal 5 karakter.');
        redirect('mobil.php?slug=' . urlencode($car['slug']));
    }

    $stmtRev = $pdo->prepare('INSERT INTO reviews (user_id, car_id, rating, comment, is_published) VALUES (?, ?, ?, ?, 1)');
    $stmtRev->execute([$user['id'], $car['id'], $rating, $comment]);
    setFlash('success', 'Terima kasih! Ulasan Anda telah ditambahkan.');
    redirect('mobil.php?slug=' . urlencode($car['slug']));
}

$pageTitle = $car['name'];
$activeNav = 'katalog';
require_once __DIR__ . '/includes/header.php';

$features = json_decode((string)$car['features'], true);
if (!is_array($features)) {
    $features = [];
}

// Ulasan mobil ini
$revStmt = $pdo->prepare("
    SELECT r.*, u.name AS user_name
    FROM reviews r
    JOIN users u ON u.id = r.user_id
    WHERE r.car_id = ? AND r.is_published = 1
    ORDER BY r.created_at DESC
");
$revStmt->execute([$car['id']]);
$carReviews = $revStmt->fetchAll();

// Jadwal terbooking yang akan datang (untuk transparansi kalender pelanggan)
$upcomingBookedStmt = $pdo->prepare("
    SELECT start_date, end_date
    FROM bookings
    WHERE car_id = ? AND status IN ('pending','confirmed','active') AND end_date >= CURDATE()
    ORDER BY start_date ASC
");
$upcomingBookedStmt->execute([$car['id']]);
$upcomingBooked = $upcomingBookedStmt->fetchAll();

$defaultStart = $_GET['start_date'] ?? date('Y-m-d');
$defaultEnd = $_GET['end_date'] ?? date('Y-m-d', strtotime('+2 days'));
if ($defaultEnd <= $defaultStart) {
    $defaultEnd = date('Y-m-d', strtotime($defaultStart . ' +1 day'));
}
?>

<div class="container">
  <div style="padding-top:24px;">
    <a href="<?= e(url('katalog.php')) ?>" class="btn btn-glass btn-sm">&larr; Kembali ke Katalog</a>
  </div>

  <div class="detail-layout">
    <div>
      <div class="glass-card detail-gallery">
        <img src="<?= e(url($car['image'])) ?>" alt="<?= e($car['name']) ?>">
      </div>

      <div class="glass-card detail-panel" style="margin-top:22px;">
        <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;margin-bottom:8px;">
          <span class="badge badge-primary"><?= e($car['category_name']) ?></span>
          <?php $stMeta = carStatusMeta($car['status']); ?>
          <span class="badge <?= e($stMeta['class']) ?>"><?= e($stMeta['label']) ?></span>
        </div>

        <h1 style="font-size:2rem;margin-bottom:8px;"><?= e($car['name']) ?></h1>
        <p class="text-muted" style="margin-bottom:18px;"><?= e($car['description']) ?></p>

        <div class="spec-grid">
          <div class="spec-box"><small>Merek &amp; Tahun</small><strong><?= e($car['brand']) ?> (<?= (int)$car['year'] ?>)</strong></div>
          <div class="spec-box"><small>Transmisi</small><strong><?= e($car['transmission']) ?></strong></div>
          <div class="spec-box"><small>Bahan Bakar</small><strong><?= e($car['fuel_type']) ?></strong></div>
          <div class="spec-box"><small>Kapasitas</small><strong><?= (int)$car['seats'] ?> Penumpang</strong></div>
          <div class="spec-box"><small>Bagasi</small><strong><?= (int)$car['luggage'] ?> Koper</strong></div>
          <div class="spec-box"><small>Warna &amp; Plat</small><strong><?= e($car['color']) ?></strong></div>
        </div>

        <?php if ($features): ?>
          <h3 style="margin-top:22px;margin-bottom:8px;">Fitur &amp; Kelengkapan</h3>
          <div class="feature-chips">
            <?php foreach ($features as $feat): ?>
              <span class="feature-chip">&#10003; <?= e((string)$feat) ?></span>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>

        <?php if ($upcomingBooked): ?>
          <div style="margin-top:22px;padding:14px;border-radius:12px;border:1px solid var(--border);background:var(--input-bg);">
            <strong style="display:block;font-size:0.9rem;margin-bottom:6px;">Jadwal Sudah Terbooking:</strong>
            <div style="display:flex;flex-wrap:wrap;gap:8px;">
              <?php foreach ($upcomingBooked as $ub): ?>
                <span class="badge badge-warning"><?= e(formatTanggal($ub['start_date'])) ?> &ndash; <?= e(formatTanggal($ub['end_date'])) ?></span>
              <?php endforeach; ?>
            </div>
          </div>
        <?php endif; ?>
      </div>

      <div class="glass-card detail-panel" style="margin-top:22px;">
        <h3 style="margin-bottom:14px;">Ulasan Pelanggan (<?= count($carReviews) ?>)</h3>
        <?php if (!$carReviews): ?>
          <p class="text-muted">Belum ada ulasan untuk unit ini. Jadilah yang pertama memberikan ulasan!</p>
        <?php else: ?>
          <div style="display:grid;gap:14px;margin-bottom:20px;">
            <?php foreach ($carReviews as $rev): ?>
              <div style="padding:14px;border-radius:12px;border:1px solid var(--border);background:var(--input-bg);">
                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:6px;">
                  <strong><?= e($rev['user_name']) ?></strong>
                  <span class="stars"><?= str_repeat('&#9733;', (int)$rev['rating']) ?></span>
                </div>
                <p style="margin:0;color:var(--text-muted);font-size:0.9rem;"><?= e($rev['comment']) ?></p>
                <small class="text-muted" style="font-size:0.76rem;"><?= e(formatTanggal($rev['created_at'])) ?></small>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>

        <?php if (isLoggedIn()): ?>
          <form method="post" style="border-top:1px solid var(--border);padding-top:16px;">
            <?= csrfField() ?>
            <input type="hidden" name="action" value="add_review">
            <h4 style="margin-bottom:10px;">Tulis Ulasan Anda</h4>
            <div class="form-group">
              <label class="form-label" for="rating">Rating</label>
              <select name="rating" id="rating" class="form-select">
                <option value="5">5 Bintang — Sangat Memuaskan</option>
                <option value="4">4 Bintang — Bagus</option>
                <option value="3">3 Bintang — Cukup</option>
                <option value="2">2 Bintang — Kurang</option>
                <option value="1">1 Bintang — Buruk</option>
              </select>
            </div>
            <div class="form-group">
              <label class="form-label" for="comment">Pengalaman Anda</label>
              <textarea name="comment" id="comment" class="form-control" placeholder="Bagikan kenyamanan mobil atau pelayanan kami..." required></textarea>
            </div>
            <button type="submit" class="btn btn-glass btn-sm">Kirim Ulasan</button>
          </form>
        <?php endif; ?>
      </div>
    </div>

    <!-- Form Booking Sticky -->
    <aside class="glass-card detail-panel" style="position:sticky;top:94px;">
      <div style="display:flex;justify-content:space-between;align-items:baseline;margin-bottom:14px;">
        <div>
          <span class="text-muted" style="font-size:0.85rem;">Tarif Sewa</span>
          <div style="font-family:'Outfit',sans-serif;font-size:1.75rem;font-weight:700;">
            <?= e(rupiah($car['price_per_day'])) ?> <small style="font-size:0.85rem;font-weight:500;color:var(--text-muted);">/ hari</small>
          </div>
        </div>
      </div>

      <form method="post"
            id="bookingForm"
            data-price-per-day="<?= (int)$car['price_per_day'] ?>"
            data-driver-fee="<?= (int)$car['driver_fee_per_day'] ?>"
            data-delivery-fee="<?= DELIVERY_FEE ?>"
            data-insurance-fee="<?= INSURANCE_FEE_PER_DAY ?>">
        <?= csrfField() ?>
        <input type="hidden" name="action" value="create_booking">

        <div class="form-row">
          <div class="form-group">
            <label class="form-label" for="start_date">Tanggal Ambil</label>
            <input type="date" id="start_date" name="start_date" class="form-control" min="<?= date('Y-m-d') ?>" value="<?= e($defaultStart) ?>" required>
          </div>
          <div class="form-group">
            <label class="form-label" for="end_date">Tanggal Kembali</label>
            <input type="date" id="end_date" name="end_date" class="form-control" min="<?= date('Y-m-d', strtotime('+1 day')) ?>" value="<?= e($defaultEnd) ?>" required>
          </div>
        </div>

        <div class="form-group">
          <label class="form-label" for="delivery_option">Pengambilan Unit</label>
          <select id="delivery_option" name="delivery_option" class="form-select">
            <option value="pickup">Ambil di Pool PT Mandiri Reksa Transindo (Gratis)</option>
            <option value="delivery">Antar ke Lokasi / Bandara (+<?= e(rupiah(DELIVERY_FEE)) ?>)</option>
          </select>
        </div>

        <div class="form-group">
          <label class="form-label" for="pickup_location">Alamat Pengantaran / Lokasi Ambil</label>
          <input type="text" id="pickup_location" name="pickup_location" class="form-control" placeholder="Contoh: Pool PT Mandiri Reksa Transindo Sudirman / Bandara Soetta T3" value="Pool PT Mandiri Reksa Transindo Sudirman, Jakarta" required>
        </div>

        <label class="check-card">
          <input type="checkbox" id="with_driver" name="with_driver" value="1">
          <div>
            <strong>Tambah Sopir Profesional</strong>
            <div class="text-muted" style="font-size:0.82rem;">+<?= e(rupiah($car['driver_fee_per_day'])) ?> / hari (hemat tenaga, hafal rute)</div>
          </div>
        </label>

        <label class="check-card">
          <input type="checkbox" id="insurance_option" name="insurance_option" value="1" checked>
          <div>
            <strong>Asuransi All-Risk Shield</strong>
            <div class="text-muted" style="font-size:0.82rem;">+<?= e(rupiah(INSURANCE_FEE_PER_DAY)) ?> / hari (perlindungan lecet &amp; risiko jalan)</div>
          </div>
        </label>

        <div class="form-group" style="margin-top:12px;">
          <label class="form-label" for="payment_method">Metode Pembayaran</label>
          <select id="payment_method" name="payment_method" class="form-select">
            <option value="transfer_bca">Transfer Bank BCA</option>
            <option value="transfer_mandiri">Transfer Bank Mandiri</option>
            <option value="qris">QRIS Instant</option>
            <option value="cash">Bayar di Lokasi (COD)</option>
          </select>
        </div>

        <div class="form-group">
          <label class="form-label" for="customer_notes">Catatan Tambahan (Opsional)</label>
          <textarea id="customer_notes" name="customer_notes" class="form-control" style="min-height:68px;" placeholder="Misal: butuh baby car seat, ambil jam 08.00 WIB"></textarea>
        </div>

        <div class="price-summary">
          <div class="price-line"><span>Durasi Sewa</span><strong id="sumDays">2 hari</strong></div>
          <div class="price-line"><span>Sewa Unit</span><span id="sumCar">-</span></div>
          <div class="price-line"><span>Biaya Sopir</span><span id="sumDriver">Rp 0</span></div>
          <div class="price-line"><span>Antar-Jemput</span><span id="sumDelivery">Rp 0</span></div>
          <div class="price-line"><span>Asuransi</span><span id="sumInsurance">-</span></div>
          <div class="price-total">
            <span>Estimasi Total</span>
            <span id="sumTotal" class="gradient-text">-</span>
          </div>
        </div>

        <?php if ($car['status'] !== 'available'): ?>
          <button type="button" class="btn btn-glass btn-block" disabled>Unit Sedang Tidak Tersedia</button>
        <?php elseif (isLoggedIn()): ?>
          <button type="submit" class="btn btn-primary btn-block btn-lg">Konfirmasi Pemesanan</button>
        <?php else: ?>
          <a href="<?= e(url('login.php')) ?>" class="btn btn-primary btn-block btn-lg">Masuk untuk Memesan</a>
          <p class="text-muted" style="font-size:0.8rem;text-align:center;margin:10px 0 0;">Belum punya akun? <a href="<?= e(url('register.php')) ?>" style="color:var(--primary-2);">Daftar gratis dalam 30 detik</a>.</p>
        <?php endif; ?>
      </form>
    </aside>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
