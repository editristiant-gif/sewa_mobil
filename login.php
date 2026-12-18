<?php
require_once __DIR__ . '/includes/functions.php';

if (isLoggedIn()) {
    redirect(isAdmin() ? 'admin/index.php' : 'index.php');
}

$pdo = getPDO();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrf();
    $email = strtolower(trim($_POST['email'] ?? ''));
    $password = (string)($_POST['password'] ?? '');

    $stmt = $pdo->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int)$user['id'];
        setFlash('success', 'Selamat datang kembali, ' . $user['name'] . '!');

        if (!empty($_SESSION['intended_url'])) {
            $dest = $_SESSION['intended_url'];
            unset($_SESSION['intended_url']);
            header('Location: ' . $dest);
            exit;
        }
        redirect($user['role'] === 'admin' ? 'admin/index.php' : 'index.php');
    }

    setFlash('error', 'Email atau kata sandi salah. Silakan periksa kembali.');
    redirect('login.php');
}

$pageTitle = 'Masuk Akun';
require_once __DIR__ . '/includes/header.php';
?>

<div class="auth-wrap">
  <div class="glass-card auth-card">
    <span class="section-eyebrow">Akses Akun</span>
    <h1 style="font-size:1.6rem;margin-bottom:6px;">Masuk ke PT Mandiri Reksa Transindo</h1>
    <p class="text-muted" style="margin-bottom:22px;font-size:0.92rem;">Kelola pemesanan sewa mobil dan riwayat perjalanan Anda.</p>

    <form method="post">
      <?= csrfField() ?>
      <div class="form-group">
        <label class="form-label" for="email">Alamat Email</label>
        <input type="email" id="email" name="email" class="form-control" placeholder="nama@email.com" required autofocus>
      </div>
      <div class="form-group">
        <label class="form-label" for="password">Kata Sandi</label>
        <input type="password" id="password" name="password" class="form-control" placeholder="Masukkan kata sandi" required>
      </div>
      <button type="submit" class="btn btn-primary btn-block btn-lg">Masuk Sekarang</button>
    </form>

    <div class="demo-box">
      <strong>Akun Demo Siap Uji:</strong>
      <div class="text-muted" style="margin-top:4px;">
        Pelanggan: <code>raka@contoh.id</code> / <code>user123</code><br>
        Admin: <code>admin@mandirireksatransindo.id</code> / <code>admin123</code>
      </div>
      <div class="demo-actions">
        <button type="button" class="btn btn-glass btn-sm" onclick="fillDemoLogin('raka@contoh.id','user123')">Isi Demo Pelanggan</button>
        <button type="button" class="btn btn-glass btn-sm" onclick="fillDemoLogin('admin@mandirireksatransindo.id','admin123')">Isi Demo Admin</button>
      </div>
    </div>

    <p class="text-muted" style="text-align:center;margin:20px 0 0;font-size:0.9rem;">
      Belum memiliki akun? <a href="<?= e(url('register.php')) ?>" style="color:var(--primary-2);font-weight:600;">Daftar Gratis</a>
    </p>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
