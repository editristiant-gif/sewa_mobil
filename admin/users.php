<?php
$adminTitle = 'Daftar Pelanggan';
$adminNav = 'users';
require_once __DIR__ . '/_layout_start.php';

$users = $pdo->query("
    SELECT u.*, COUNT(b.id) AS total_bookings, COALESCE(SUM(CASE WHEN b.status != 'cancelled' THEN b.total_price ELSE 0 END), 0) AS total_spent
    FROM users u
    LEFT JOIN bookings b ON b.user_id = u.id
    GROUP BY u.id
    ORDER BY u.created_at DESC
")->fetchAll();
?>

<div style="margin-bottom:22px;">
  <span class="section-eyebrow">Manajemen Akun</span>
  <h1 style="margin:0;font-size:1.9rem;">Pengguna Terdaftar</h1>
</div>

<div class="glass-card" style="padding:20px;">
  <div class="table-wrap">
    <table class="data-table">
      <thead>
        <tr>
          <th>Nama</th>
          <th>Email &amp; WhatsApp</th>
          <th>Role</th>
          <th>Total Sewa</th>
          <th>Total Transaksi</th>
          <th>Bergabung</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($users as $u): ?>
          <tr>
            <td><strong><?= e($u['name']) ?></strong></td>
            <td>
              <div><?= e($u['email']) ?></div>
              <small class="text-muted"><?= e($u['phone']) ?></small>
            </td>
            <td>
              <span class="badge <?= $u['role'] === 'admin' ? 'badge-primary' : 'badge-muted' ?>">
                <?= $u['role'] === 'admin' ? 'Admin' : 'Pelanggan' ?>
              </span>
            </td>
            <td><?= (int)$u['total_bookings'] ?> kali</td>
            <td><?= e(rupiah($u['total_spent'])) ?></td>
            <td><?= e(formatTanggal($u['created_at'])) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require_once __DIR__ . '/_layout_end.php'; ?>
