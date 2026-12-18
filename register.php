<?php
require_once __DIR__ . '/includes/functions.php';

if (isLoggedIn()) {
    redirect('index.php');
}

$pdo = getPDO();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrf();
    $name = trim($_POST['name'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $phone = trim($_POST['phone'] ?? '');
    $password = (string)($_POST['password'] ?? '');
    $confirm = (string)($_POST['confirm_password'] ?? '');

    if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || $phone === '') {
        setFlash('error', 'Mohon isi nama, email valid, dan nomor HP/WhatsApp.');
        redirect('register.php');
    }
    if (strlen($password) < 6) {
        setFlash('error', 'Kata sandi minimal 6 karakter.');
        redirect('register.php');
    }
    if ($password !== $confirm) {
        setFlash('error', 'Konfirmasi kata sandi tidak cocok.');
        redirect('register.php');
    }

    $exists = $pdo->prepare('SELECT id FROM users WHERE email = ?');
    $exists->execute([$email]);
    if ($exists->fetch()) {
        setFlash('error', 'Email sudah terdaftar. Silakan masuk atau gunakan email lain.');
        redirect('register.php');
    }

    $stmt = $pdo->prepare('INSERT INTO users (name, email, phone, password_hash, role) VALUES (?, ?, ?, ?, ?)');
    $stmt->execute([$name, $email, $phone, password_hash($password, PASSWORD_DEFAULT), 'customer']);

    session_regenerate_id(true);
    $_SESSION['user_id'] = (int)$pdo->lastInsertId();
    setFlash('success', 'Pendaftaran berhasil! Selamat datang di PT Mandiri Reksa Transindo, ' . $name . '.');
    redirect('katalog.php');
}

$pageTitle = 'Daftar Akun';
require_once __DIR__ . '/includes/header.php';
?>

<div class="auth-wrap">
  <div class="glass-card auth-card">
    <span class="section-eyebrow">Registrasi Pelanggan</span>
    <h1 style="font-size:1.8rem;margin-bottom:6px;">Buat Akun Baru</h1>
    <p class="text-muted" style="margin-bottom:22px;font-size:0.92rem;">Daftar sekali untuk memesan armada, memantau status, dan mencetak invoice.</p>

    <form method="post">
      <?= csrfField() ?>
      <div class="form-group">
        <label class="form-label" for="name">Nama Lengkap</label>
        <input type="text" id="name" name="name" class="form-control" placeholder="Nama sesuai KTP" required>
      </div>
      <div class="form-row">
        <div class="form-group">
          <label class="form-label" for="email">Email</label>
          <input type="email" id="email" name="email" class="form-control" placeholder="nama@email.com" required>
        </div>
        <div class="form-group">
          <label class="form-label" for="phone">No. WhatsApp</label>
          <input type="text" id="phone" name="phone" class="form-control" placeholder="0812xxxx" required>
        </div>
      </div>
      <div class="form-row">
        <div class="form-group">
          <label class="form-label" for="password">Kata Sandi</label>
          <input type="password" id="password" name="password" class="form-control" minlength="6" placeholder="Min. 6 karakter" required>
        </div>
        <div class="form-group">
          <label class="form-label" for="confirm_password">Ulangi Sandi</label>
          <input type="password" id="confirm_password" name="confirm_password" class="form-control" minlength="6" placeholder="Ulangi kata sandi" required>
        </div>
      </div>
      <button type="submit" class="btn btn-primary btn-block btn-lg">Daftar Sekarang</button>
    </form>

    <p class="text-muted" style="text-align:center;margin:20px 0 0;font-size:0.9rem;">
      Sudah punya akun? <a href="<?= e(url('login.php')) ?>" style="color:var(--primary-2);font-weight:600;">Masuk di sini</a>
    </p>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
