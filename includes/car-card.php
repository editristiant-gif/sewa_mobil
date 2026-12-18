<?php
/**
 * Komponen Kartu Mobil (Reusable)
 * Mengharapkan array $car tersedia dalam scope pemanggil
 */
$detailQuery = '';
if (!empty($startDate) && !empty($endDate)) {
    $detailQuery = '&start_date=' . urlencode($startDate) . '&end_date=' . urlencode($endDate);
}
$carUrl = url('mobil.php?slug=' . urlencode($car['slug']) . $detailQuery);
$imgSrc = url($car['image']);
$avgRating = isset($car['avg_rating']) && $car['avg_rating'] !== null ? number_format((float)$car['avg_rating'], 1) : '5.0';
?>
<article class="glass-card glass-card-hover car-card">
  <a href="<?= e($carUrl) ?>" class="car-thumb">
    <img src="<?= e($imgSrc) ?>" alt="<?= e($car['name']) ?>" loading="lazy">
    <div class="car-thumb-badges">
      <span class="badge badge-primary"><?= e($car['category_name'] ?? 'Armada') ?></span>
      <?php if (!empty($car['is_booked_range'])): ?>
        <span class="badge badge-danger">Terbooking di Tanggal Ini</span>
      <?php else: ?>
        <span class="badge badge-success">Tersedia</span>
      <?php endif; ?>
    </div>
  </a>
  <div class="car-body">
    <div class="car-meta-top">
      <span><?= e($car['brand']) ?> &bull; <?= (int)$car['year'] ?></span>
      <span style="color:#fbbf24;font-weight:600;">&#9733; <?= e($avgRating) ?></span>
    </div>
    <h3 class="car-title">
      <a href="<?= e($carUrl) ?>"><?= e($car['name']) ?></a>
    </h3>
    <div class="car-specs">
      <div class="car-spec-item" title="Transmisi">
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1Z"/></svg>
        <span><?= e($car['transmission']) ?></span>
      </div>
      <div class="car-spec-item" title="Kapasitas Kursi">
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
        <span><?= (int)$car['seats'] ?> Kursi</span>
      </div>
      <div class="car-spec-item" title="Bahan Bakar">
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 22V6a2 2 0 0 1 2-2h6a2 2 0 0 1 2 2v16"/><path d="M13 10h4a2 2 0 0 1 2 2v6a2 2 0 0 0 4 0v-9l-3-3"/></svg>
        <span><?= e($car['fuel_type']) ?></span>
      </div>
    </div>
    <div class="car-footer">
      <div class="car-price">
        <strong><?= e(rupiah($car['price_per_day'])) ?></strong>
        <span>per hari</span>
      </div>
      <a href="<?= e($carUrl) ?>" class="btn btn-primary btn-sm">Sewa Sekarang</a>
    </div>
  </div>
</article>
