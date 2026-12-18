<?php
require_once __DIR__ . '/includes/functions.php';
$user = requireLogin();
$pdo = getPDO();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'update_profile') {
        $name = trim($_POST['name'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $idCard = trim($_POST['id_card_number'] ?? '');
        $address = trim($_POST['address'] ?? '');

        if ($name === '' || $phone === '') {
            setFlash('error', 'Nama dan nomor HP tidak boleh kosong.');
            redirect('profil.php');
        }

        $upd = $pdo->prepare('UPDATE users SET name = ?, phone = ?, id_card_number = ?, address = ? WHERE id = ?');
        $upd->execute([$name, $phone, $idCard !== '' ? $idCard : null, $address !== '' ? $address : null, $user['id']]);
        setFlash('success', 'Profil akun berhasil diperbarui.');
        redirect('profil.php');
    }

    if ($action === 'change_password') {
        $oldPass = (string)($_POST['old_password'] ?? '');
        $newPass = (string)($_POST['new_password'] ?? '');
        $confPass = (string)($_POST['confirm_password'] ?? '');

        $stmt = $pdo->prepare('SELECT password_hash FROM users WHERE id = ?');
        $stmt->execute([$user['id']]);
        $hash = (string)$stmt->fetchColumn();

        if (!password_verify($oldPass, $hash)) {
            setFlash('error', 'Kata sandi lama tidak sesuai.');
            redirect('profil.php');
        }
        if (strlen($newPass) < 6 || $newPass !== $confPass) {
            setFlash('error', 'Kata sandi baru minimal 6 karakter dan harus sama dengan konfirmasi.');
            redirect('profil.php');
        }

        $upd = $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
        $upd->execute([password_hash($newPass, PASSWORD_DEFAULT), $user['id']]);
        setFlash('success', 'Kata sandi berhasil diubah.');
        redirect('profil.php');
    }
}

$pageTitle = 'Profil Saya';
require_once __DIR__ . '/includes/header.php';
$user = currentUser();
?>

<section class="page-banner">
  <div class="container">
    <span class="section-eyebrow">Pengaturan Akun</span>
    <h1>Profil &amp; Keamanan</h1>
  </div>
</section>

<div class="container detail-layout" style="padding-top:10px;">
  <div class="glass-card detail-panel">
    <h3 style="margin-bottom:16px;">Informasi Pribadi</h3>
    <form method="post">
      <?= csrfField() ?>
      <input type="hidden" name="action" value="update_profile">
      <div class="form-row">
        <div class="form-group">
          <label class="form-label" for="name">Nama Lengkap</label>
          <input type="text" id="name" name="name" class="form-control" value="<?= e($user['name']) ?>" required>
        </div>
        <div class="form-group">
          <label class="form-label">Email (Tidak dapat diubah)</label>
          <input type="email" class="form-control" value="<?= e($user['email']) ?>" disabled>
        </div>
      </div>
      <div class="form-row">
        <div class="form-group">
          <label class="form-label" for="phone">No. HP / WhatsApp</label>
          <input type="text" id="phone" name="phone" class="form-control" value="<?= e($user['phone']) ?>" required>
        </div>
        <div class="form-group">
          <label class="form-label" for="id_card_number">No. KTP / SIM A</label>
          <input type="text" id="id_card_number" name="id_card_number" class="form-control" value="<?= e($user['id_card_number']) ?>" placeholder="16 digit NIK / No. SIM">
        </div>
      </div>
      <div class="form-group">
        <label class="form-label" for="address">Alamat Lengkap</label>
        <textarea id="address" name="address" class="form-control"><?= e($user['address']) ?></textarea>
      </div>
      <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
    </form>
  </div>

  <div class="glass-card detail-panel">
    <h3 style="margin-bottom:16px;">Ubah Kata Sandi</h3>
    <form method="post">
      <?= csrfField() ?>
      <input type="hidden" name="action" value="change_password">
      <div class="form-group">
        <label class="form-label" for="old_password">Kata Sandi Lama</label>
        <input type="password" id="old_password" name="old_password" class="form-control" required>
      </div>
      <div class="form-group">
        <label class="form-label" for="new_password">Kata Sandi Baru</label>
        <input type="password" id="new_password" name="new_password" class="form-control" minlength="6" required>
      </div>
      <div class="form-group">
        <label class="form-label" for="confirm_password">Konfirmasi Kata Sandi Baru</label>
        <input type="password" id="confirm_password" name="confirm_password" class="form-control" minlength="6" required>
      </div>
      <button type="submit" class="btn btn-glass">Perbarui Kata Sandi</button>
    </form>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
