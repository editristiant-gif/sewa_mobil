<?php
$adminTitle = 'Kelola Armada Mobil';
$adminNav = 'mobil';
require_once __DIR__ . '/_layout_start.php';

// Hapus armada jika diminta
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete_car') {
    requireCsrf();
    $carId = (int)($_POST['car_id'] ?? 0);

    $check = $pdo->prepare('SELECT COUNT(*) FROM bookings WHERE car_id = ?');
    $check->execute([$carId]);
    if ((int)$check->fetchColumn() > 0) {
        $upd = $pdo->prepare("UPDATE cars SET status = 'inactive' WHERE id = ?");
        $upd->execute([$carId]);
        setFlash('warning', 'Mobil memiliki riwayat booking sehingga dinonaktifkan (tidak dihapus permanen).');
    } else {
        $del = $pdo->prepare('DELETE FROM cars WHERE id = ?');
        $del->execute([$carId]);
        setFlash('success', 'Unit mobil berhasil dihapus.');
    }
    redirect('admin/mobil.php');
}

$cars = $pdo->query("
    SELECT c.*, cat.name AS category_name
    FROM cars c
    JOIN categories cat ON cat.id = c.category_id
    ORDER BY c.id DESC
")->fetchAll();
?>

<div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;margin-bottom:22px;">
  <div>
    <span class="section-eyebrow">Manajemen Inventaris</span>
    <h1 style="margin:0;font-size:1.9rem;">Kelola Armada Mobil</h1>
  </div>
  <a href="<?= e(url('admin/mobil-form.php')) ?>" class="btn btn-primary btn-sm">+ Tambah Mobil</a>
</div>

<div class="glass-card" style="padding:20px;">
  <div class="table-wrap">
    <table class="data-table">
      <thead>
        <tr>
          <th>Unit</th>
          <th>Kategori</th>
          <th>Plat &amp; Tahun</th>
          <th>Tarif / Hari</th>
          <th>Status</th>
          <th>Unggulan</th>
          <th style="text-align:right;">Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($cars as $c): ?>
          <?php $st = carStatusMeta($c['status']); ?>
          <tr>
            <td>
              <div style="display:flex;align-items:center;gap:12px;">
                <img src="<?= e(url($c['image'])) ?>" alt="<?= e($c['name']) ?>" style="width:68px;height:44px;object-fit:cover;border-radius:8px;">
                <div>
                  <strong style="display:block;"><?= e($c['name']) ?></strong>
                  <small class="text-muted"><?= e($c['transmission']) ?> &bull; <?= (int)$c['seats'] ?> Kursi &bull; <?= e($c['fuel_type']) ?></small>
                </div>
              </div>
            </td>
            <td><?= e($c['category_name']) ?></td>
            <td><?= e($c['plate_number']) ?> (<?= (int)$c['year'] ?>)</td>
            <td><strong><?= e(rupiah($c['price_per_day'])) ?></strong></td>
            <td><span class="badge <?= e($st['class']) ?>"><?= e($st['label']) ?></span></td>
            <td><?= $c['is_featured'] ? '<span class="badge badge-primary">Ya</span>' : '<span class="text-muted">-</span>' ?></td>
            <td style="text-align:right;white-space:nowrap;">
              <a href="<?= e(url('admin/mobil-form.php?id=' . (int)$c['id'])) ?>" class="btn btn-glass btn-sm">Edit</a>
              <form method="post" style="display:inline;" onsubmit="return confirm('Hapus / nonaktifkan unit ini?');">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="delete_car">
                <input type="hidden" name="car_id" value="<?= (int)$c['id'] ?>">
                <button type="submit" class="btn btn-danger btn-sm">Hapus</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require_once __DIR__ . '/_layout_end.php'; ?>
