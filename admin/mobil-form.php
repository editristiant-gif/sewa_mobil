<?php
require_once __DIR__ . '/../includes/functions.php';
$adminUser = requireAdmin();
$pdo = getPDO();

$id = (int)($_GET['id'] ?? 0);
$car = null;
if ($id > 0) {
    $stmt = $pdo->prepare('SELECT * FROM cars WHERE id = ?');
    $stmt->execute([$id]);
    $car = $stmt->fetch();
    if (!$car) {
        setFlash('error', 'Data mobil tidak ditemukan.');
        redirect('admin/mobil.php');
    }
}

$categories = $pdo->query('SELECT * FROM categories ORDER BY id ASC')->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrf();

    $name = trim($_POST['name'] ?? '');
    $categoryId = (int)($_POST['category_id'] ?? 0);
    $brand = trim($_POST['brand'] ?? '');
    $year = (int)($_POST['year'] ?? date('Y'));
    $plate = strtoupper(trim($_POST['plate_number'] ?? ''));
    $color = trim($_POST['color'] ?? '');
    $transmission = in_array($_POST['transmission'] ?? '', ['Automatic', 'Manual'], true) ? $_POST['transmission'] : 'Automatic';
    $fuelType = in_array($_POST['fuel_type'] ?? '', ['Bensin', 'Diesel', 'Listrik', 'Hybrid'], true) ? $_POST['fuel_type'] : 'Bensin';
    $seats = max(2, min(16, (int)($_POST['seats'] ?? 5)));
    $luggage = max(1, min(10, (int)($_POST['luggage'] ?? 2)));
    $pricePerDay = max(50000, (int)($_POST['price_per_day'] ?? 300000));
    $driverFee = max(0, (int)($_POST['driver_fee_per_day'] ?? 150000));
    $status = in_array($_POST['status'] ?? '', ['available', 'maintenance', 'inactive'], true) ? $_POST['status'] : 'available';
    $isFeatured = isset($_POST['is_featured']) ? 1 : 0;
    $description = trim($_POST['description'] ?? '');

    $featuresRaw = trim($_POST['features_text'] ?? '');
    $featuresArr = array_values(array_filter(array_map('trim', explode(',', $featuresRaw))));
    $featuresJson = json_encode($featuresArr, JSON_UNESCAPED_UNICODE);

    $imagePath = $car['image'] ?? trim($_POST['preset_image'] ?? 'assets/images/cars/avanza.jpg');
    if (!empty($_FILES['image_file']['name'])) {
        $up = handleImageUpload($_FILES['image_file'], 'cars');
        if (!$up['ok']) {
            setFlash('error', $up['error']);
            redirect('admin/mobil-form.php' . ($id ? '?id=' . $id : ''));
        }
        $imagePath = $up['path'];
    } elseif (!empty($_POST['preset_image'])) {
        $imagePath = trim($_POST['preset_image']);
    }

    if ($name === '' || $brand === '' || $plate === '') {
        setFlash('error', 'Nama mobil, merek, dan nomor plat wajib diisi.');
        redirect('admin/mobil-form.php' . ($id ? '?id=' . $id : ''));
    }

    $slugBase = slugify($name);
    $slug = $slugBase;
    $slugCheck = $pdo->prepare('SELECT id FROM cars WHERE slug = ? AND id != ?');
    $slugCheck->execute([$slug, $id]);
    if ($slugCheck->fetch()) {
        $slug = $slugBase . '-' . substr(bin2hex(random_bytes(2)), 0, 4);
    }

    if ($car) {
        $upd = $pdo->prepare("
            UPDATE cars SET
              category_id = ?, name = ?, slug = ?, brand = ?, year = ?, plate_number = ?, color = ?,
              transmission = ?, fuel_type = ?, seats = ?, luggage = ?, price_per_day = ?, driver_fee_per_day = ?,
              image = ?, features = ?, description = ?, status = ?, is_featured = ?
            WHERE id = ?
        ");
        $upd->execute([
            $categoryId, $name, $slug, $brand, $year, $plate, $color,
            $transmission, $fuelType, $seats, $luggage, $pricePerDay, $driverFee,
            $imagePath, $featuresJson, $description, $status, $isFeatured, $id
        ]);
        setFlash('success', 'Data mobil "' . $name . '" berhasil diperbarui.');
    } else {
        $ins = $pdo->prepare("
            INSERT INTO cars (
              category_id, name, slug, brand, year, plate_number, color,
              transmission, fuel_type, seats, luggage, price_per_day, driver_fee_per_day,
              image, features, description, status, is_featured
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $ins->execute([
            $categoryId, $name, $slug, $brand, $year, $plate, $color,
            $transmission, $fuelType, $seats, $luggage, $pricePerDay, $driverFee,
            $imagePath, $featuresJson, $description, $status, $isFeatured
        ]);
        setFlash('success', 'Armada baru "' . $name . '" berhasil ditambahkan.');
    }
    redirect('admin/mobil.php');
}

$adminTitle = $car ? 'Edit Mobil: ' . $car['name'] : 'Tambah Mobil Baru';
$adminNav = 'mobil';
require_once __DIR__ . '/_layout_start.php';

$featList = '';
if ($car && $car['features']) {
    $decoded = json_decode($car['features'], true);
    if (is_array($decoded)) {
        $featList = implode(', ', $decoded);
    }
}
?>

<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px;">
  <div>
    <span class="section-eyebrow">Form Armada</span>
    <h1 style="margin:0;font-size:1.85rem;"><?= e($adminTitle) ?></h1>
  </div>
  <a href="<?= e(url('admin/mobil.php')) ?>" class="btn btn-glass btn-sm">&larr; Kembali</a>
</div>

<div class="glass-card" style="padding:28px;max-width:900px;">
  <form method="post" enctype="multipart/form-data">
    <?= csrfField() ?>
    <div class="form-row">
      <div class="form-group">
        <label class="form-label" for="name">Nama Model Mobil</label>
        <input type="text" id="name" name="name" class="form-control" value="<?= e($car['name'] ?? '') ?>" placeholder="Contoh: Mitsubishi Xpander Ultimate" required>
      </div>
      <div class="form-group">
        <label class="form-label" for="category_id">Kategori</label>
        <select id="category_id" name="category_id" class="form-select" required>
          <?php foreach ($categories as $cat): ?>
            <option value="<?= (int)$cat['id'] ?>" <?= (int)($car['category_id'] ?? 0) === (int)$cat['id'] ? 'selected' : '' ?>>
              <?= e($cat['name']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
    </div>

    <div class="form-row">
      <div class="form-group">
        <label class="form-label" for="brand">Merek</label>
        <input type="text" id="brand" name="brand" class="form-control" value="<?= e($car['brand'] ?? '') ?>" placeholder="Toyota / Honda / Hyundai" required>
      </div>
      <div class="form-group">
        <label class="form-label" for="year">Tahun Pembuatan</label>
        <input type="number" id="year" name="year" class="form-control" value="<?= (int)($car['year'] ?? date('Y')) ?>" min="2015" max="2030" required>
      </div>
    </div>

    <div class="form-row">
      <div class="form-group">
        <label class="form-label" for="plate_number">Nomor Plat</label>
        <input type="text" id="plate_number" name="plate_number" class="form-control" value="<?= e($car['plate_number'] ?? '') ?>" placeholder="B 1234 VLR" required>
      </div>
      <div class="form-group">
        <label class="form-label" for="color">Warna</label>
        <input type="text" id="color" name="color" class="form-control" value="<?= e($car['color'] ?? 'Silver Metallic') ?>" required>
      </div>
    </div>

    <div class="form-row">
      <div class="form-group">
        <label class="form-label" for="transmission">Transmisi</label>
        <select id="transmission" name="transmission" class="form-select">
          <option value="Automatic" <?= ($car['transmission'] ?? '') === 'Automatic' ? 'selected' : '' ?>>Automatic</option>
          <option value="Manual" <?= ($car['transmission'] ?? '') === 'Manual' ? 'selected' : '' ?>>Manual</option>
        </select>
      </div>
      <div class="form-group">
        <label class="form-label" for="fuel_type">Bahan Bakar</label>
        <select id="fuel_type" name="fuel_type" class="form-select">
          <?php foreach (['Bensin', 'Diesel', 'Hybrid', 'Listrik'] as $f): ?>
            <option value="<?= e($f) ?>" <?= ($car['fuel_type'] ?? '') === $f ? 'selected' : '' ?>><?= e($f) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
    </div>

    <div class="form-row">
      <div class="form-group">
        <label class="form-label" for="seats">Jumlah Kursi</label>
        <input type="number" id="seats" name="seats" class="form-control" value="<?= (int)($car['seats'] ?? 7) ?>" min="2" max="16" required>
      </div>
      <div class="form-group">
        <label class="form-label" for="luggage">Kapasitas Bagasi (Koper)</label>
        <input type="number" id="luggage" name="luggage" class="form-control" value="<?= (int)($car['luggage'] ?? 3) ?>" min="1" max="10" required>
      </div>
    </div>

    <div class="form-row">
      <div class="form-group">
        <label class="form-label" for="price_per_day">Tarif Sewa / Hari (Rp)</label>
        <input type="number" id="price_per_day" name="price_per_day" class="form-control" value="<?= (int)($car['price_per_day'] ?? 350000) ?>" step="5000" required>
      </div>
      <div class="form-group">
        <label class="form-label" for="driver_fee_per_day">Tarif Sopir / Hari (Rp)</label>
        <input type="number" id="driver_fee_per_day" name="driver_fee_per_day" class="form-control" value="<?= (int)($car['driver_fee_per_day'] ?? 150000) ?>" step="5000" required>
      </div>
    </div>

    <div class="form-row">
      <div class="form-group">
        <label class="form-label" for="image_file">Upload Foto Mobil (Opsional)</label>
        <input type="file" id="image_file" name="image_file" class="form-control" accept="image/jpeg,image/png,image/webp">
      </div>
      <div class="form-group">
        <label class="form-label" for="preset_image">Atau Gunakan Path Gambar</label>
        <input type="text" id="preset_image" name="preset_image" class="form-control" value="<?= e($car['image'] ?? 'assets/images/cars/avanza.jpg') ?>">
      </div>
    </div>

    <div class="form-group">
      <label class="form-label" for="features_text">Fitur (pisahkan dengan koma)</label>
      <input type="text" id="features_text" name="features_text" class="form-control" value="<?= e($featList) ?>" placeholder="AC Double Blower, Apple CarPlay, Kamera Mundur">
    </div>

    <div class="form-group">
      <label class="form-label" for="description">Deskripsi Singkat</label>
      <textarea id="description" name="description" class="form-control"><?= e($car['description'] ?? '') ?></textarea>
    </div>

    <div class="form-row">
      <div class="form-group">
        <label class="form-label" for="status">Status Unit</label>
        <select id="status" name="status" class="form-select">
          <option value="available" <?= ($car['status'] ?? 'available') === 'available' ? 'selected' : '' ?>>Tersedia</option>
          <option value="maintenance" <?= ($car['status'] ?? '') === 'maintenance' ? 'selected' : '' ?>>Dalam Perawatan</option>
          <option value="inactive" <?= ($car['status'] ?? '') === 'inactive' ? 'selected' : '' ?>>Nonaktif</option>
        </select>
      </div>
      <div class="form-group" style="display:flex;align-items:flex-end;">
        <label class="check-card" style="width:100%;margin-bottom:0;">
          <input type="checkbox" name="is_featured" value="1" <?= !empty($car['is_featured']) ? 'checked' : '' ?>>
          <span>Tampilkan di Beranda (Mobil Unggulan)</span>
        </label>
      </div>
    </div>

    <button type="submit" class="btn btn-primary btn-lg" style="margin-top:8px;">Simpan Armada</button>
  </form>
</div>

<?php require_once __DIR__ . '/_layout_end.php'; ?>
