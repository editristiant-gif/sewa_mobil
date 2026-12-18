<?php
$pageTitle = 'Katalog Armada Mobil';
$activeNav = 'katalog';
require_once __DIR__ . '/includes/header.php';

$pdo = getPDO();
$categories = $pdo->query('SELECT * FROM categories ORDER BY id ASC')->fetchAll();

// Ambil parameter filter
$q = trim($_GET['q'] ?? '');
$kategori = trim($_GET['kategori'] ?? '');
$transmisi = trim($_GET['transmisi'] ?? '');
$fuel = trim($_GET['fuel'] ?? '');
$minSeats = (int)($_GET['seats'] ?? 0);
$maxPrice = (int)($_GET['max_price'] ?? 0);
$startDate = trim($_GET['start_date'] ?? '');
$endDate = trim($_GET['end_date'] ?? '');
$sort = trim($_GET['sort'] ?? 'featured');

$validDates = false;
if ($startDate && $endDate && strtotime($startDate) && strtotime($endDate) && $endDate > $startDate) {
    $validDates = true;
}

$sql = "
    SELECT c.*, cat.name AS category_name, cat.slug AS category_slug,
           (SELECT AVG(r.rating) FROM reviews r WHERE r.car_id = c.id AND r.is_published = 1) AS avg_rating
    FROM cars c
    JOIN categories cat ON cat.id = c.category_id
    WHERE c.status = 'available'
";
$params = [];

if ($q !== '') {
    $sql .= " AND (c.name LIKE ? OR c.brand LIKE ? OR c.description LIKE ?)";
    $like = '%' . $q . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}

if ($kategori !== '') {
    $sql .= " AND cat.slug = ?";
    $params[] = $kategori;
}

if (in_array($transmisi, ['Automatic', 'Manual'], true)) {
    $sql .= " AND c.transmission = ?";
    $params[] = $transmisi;
}

if (in_array($fuel, ['Bensin', 'Diesel', 'Listrik', 'Hybrid'], true)) {
    $sql .= " AND c.fuel_type = ?";
    $params[] = $fuel;
}

if ($minSeats > 0) {
    $sql .= " AND c.seats >= ?";
    $params[] = $minSeats;
}

if ($maxPrice > 0) {
    $sql .= " AND c.price_per_day <= ?";
    $params[] = $maxPrice;
}

$orderBy = match ($sort) {
    'price_asc'  => 'c.price_per_day ASC',
    'price_desc' => 'c.price_per_day DESC',
    'newest'     => 'c.year DESC, c.id DESC',
    default      => 'c.is_featured DESC, c.id ASC',
};
$sql .= " ORDER BY $orderBy";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$cars = $stmt->fetchAll();

// Tandai mobil yang sedang terbooking pada rentang tanggal yang dicari
if ($validDates && $cars) {
    foreach ($cars as &$car) {
        $car['is_booked_range'] = !isCarAvailableForDates($pdo, (int)$car['id'], $startDate, $endDate);
    }
    unset($car);
}
?>

<section class="page-banner">
  <div class="container">
    <span class="section-eyebrow">Eksplorasi Unit</span>
    <h1>Katalog Armada PT Mandiri Reksa Transindo</h1>
    <p class="section-desc">Temukan <?= count($cars) ?> unit mobil terbaik sesuai kebutuhan perjalanan dan anggaran Anda.</p>
  </div>
</section>

<div class="container catalog-layout">
  <aside class="glass-card filter-panel">
    <h3 style="margin-bottom:14px;">Filter Pencarian</h3>
    <form action="<?= e(url('katalog.php')) ?>" method="get">
      <div class="form-group">
        <label class="form-label" for="q">Cari Nama / Merek</label>
        <input type="text" id="q" name="q" class="form-control" placeholder="Contoh: Innova, Brio, Listrik" value="<?= e($q) ?>">
      </div>

      <div class="form-row">
        <div class="form-group">
          <label class="form-label" for="start_date">Tgl Ambil</label>
          <input type="date" id="start_date" name="start_date" class="form-control" min="<?= date('Y-m-d') ?>" value="<?= e($startDate) ?>">
        </div>
        <div class="form-group">
          <label class="form-label" for="end_date">Tgl Kembali</label>
          <input type="date" id="end_date" name="end_date" class="form-control" min="<?= date('Y-m-d', strtotime('+1 day')) ?>" value="<?= e($endDate) ?>">
        </div>
      </div>

      <div class="form-group">
        <label class="form-label" for="kategori">Kategori</label>
        <select id="kategori" name="kategori" class="form-select">
          <option value="">Semua Kategori</option>
          <?php foreach ($categories as $cat): ?>
            <option value="<?= e($cat['slug']) ?>" <?= $kategori === $cat['slug'] ? 'selected' : '' ?>>
              <?= e($cat['name']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="form-row">
        <div class="form-group">
          <label class="form-label" for="transmisi">Transmisi</label>
          <select id="transmisi" name="transmisi" class="form-select">
            <option value="">Semua</option>
            <option value="Automatic" <?= $transmisi === 'Automatic' ? 'selected' : '' ?>>Automatic</option>
            <option value="Manual" <?= $transmisi === 'Manual' ? 'selected' : '' ?>>Manual</option>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label" for="fuel">Bahan Bakar</label>
          <select id="fuel" name="fuel" class="form-select">
            <option value="">Semua</option>
            <?php foreach (['Bensin', 'Diesel', 'Hybrid', 'Listrik'] as $f): ?>
              <option value="<?= e($f) ?>" <?= $fuel === $f ? 'selected' : '' ?>><?= e($f) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>

      <div class="form-row">
        <div class="form-group">
          <label class="form-label" for="seats">Min. Kursi</label>
          <select id="seats" name="seats" class="form-select">
            <option value="0">Bebas</option>
            <option value="5" <?= $minSeats === 5 ? 'selected' : '' ?>>5+ Kursi</option>
            <option value="7" <?= $minSeats === 7 ? 'selected' : '' ?>>7+ Kursi</option>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label" for="max_price">Maks. Harga/Hari</label>
          <select id="max_price" name="max_price" class="form-select">
            <option value="0">Semua Harga</option>
            <option value="400000" <?= $maxPrice === 400000 ? 'selected' : '' ?>>&le; Rp 400 rb</option>
            <option value="750000" <?= $maxPrice === 750000 ? 'selected' : '' ?>>&le; Rp 750 rb</option>
            <option value="1300000" <?= $maxPrice === 1300000 ? 'selected' : '' ?>>&le; Rp 1,3 jt</option>
          </select>
        </div>
      </div>

      <div class="form-group">
        <label class="form-label" for="sort">Urutkan</label>
        <select id="sort" name="sort" class="form-select">
          <option value="featured" <?= $sort === 'featured' ? 'selected' : '' ?>>Paling Populer</option>
          <option value="price_asc" <?= $sort === 'price_asc' ? 'selected' : '' ?>>Harga Termurah</option>
          <option value="price_desc" <?= $sort === 'price_desc' ? 'selected' : '' ?>>Harga Termahal</option>
          <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>Tahun Terbaru</option>
        </select>
      </div>

      <button type="submit" class="btn btn-primary btn-block">Terapkan Filter</button>
      <a href="<?= e(url('katalog.php')) ?>" class="btn btn-ghost btn-block" style="margin-top:8px;">Reset Filter</a>
    </form>
  </aside>

  <div>
    <?php if ($validDates): ?>
      <div class="alert alert-info" style="margin-bottom:20px;">
        <span>Menampilkan ketersediaan untuk jadwal <strong><?= e(formatTanggal($startDate)) ?></strong> s/d <strong><?= e(formatTanggal($endDate)) ?></strong>.</span>
      </div>
    <?php endif; ?>

    <?php if (!$cars): ?>
      <div class="glass-card" style="padding:48px 24px;text-align:center;">
        <h3>Armada Tidak Ditemukan</h3>
        <p class="text-muted">Tidak ada mobil yang cocok dengan kriteria pencarian Anda. Coba ubah atau reset filter.</p>
        <a href="<?= e(url('katalog.php')) ?>" class="btn btn-primary">Lihat Semua Mobil</a>
      </div>
    <?php else: ?>
      <div class="cars-grid" style="grid-template-columns: repeat(2, minmax(0, 1fr));">
        <?php foreach ($cars as $car): ?>
          <?php include __DIR__ . '/includes/car-card.php'; ?>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
