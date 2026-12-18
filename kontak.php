<?php
require_once __DIR__ . '/includes/functions.php';

$pdo = getPDO();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrf();
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $subject = trim($_POST['subject'] ?? '');
    $message = trim($_POST['message'] ?? '');

    if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || $subject === '' || $message === '') {
        setFlash('error', 'Mohon lengkapi nama, email valid, subjek, dan isi pesan Anda.');
        redirect('kontak.php');
    }

    $stmt = $pdo->prepare('INSERT INTO contact_messages (name, email, phone, subject, message) VALUES (?, ?, ?, ?, ?)');
    $stmt->execute([$name, $email, $phone !== '' ? $phone : null, $subject, $message]);

    setFlash('success', 'Pesan Anda telah terkirim ke tim PT Mandiri Reksa Transindo. Kami akan segera menghubungi Anda.');
    redirect('kontak.php');
}

$pageTitle = 'Hubungi Kami';
$activeNav = 'kontak';
require_once __DIR__ . '/includes/header.php';
$user = currentUser();
?>

<section class="page-banner">
  <div class="container">
    <span class="section-eyebrow">Layanan Pelanggan</span>
    <h1>Hubungi PT Mandiri Reksa Transindo</h1>
    <p class="section-desc">Ada pertanyaan soal sewa korporat, paket pernikahan, atau jadwal khusus? Kirim pesan langsung ke tim kami.</p>
  </div>
</section>

<section class="section" style="padding-top:10px;">
  <div class="container detail-layout">
    <div class="glass-card detail-panel">
      <h2 style="margin-bottom:14px;">Kirim Pesan</h2>
      <form method="post">
        <?= csrfField() ?>
        <div class="form-row">
          <div class="form-group">
            <label class="form-label" for="c_name">Nama Lengkap</label>
            <input type="text" id="c_name" name="name" class="form-control" value="<?= e($user['name'] ?? '') ?>" required>
          </div>
          <div class="form-group">
            <label class="form-label" for="c_email">Email</label>
            <input type="email" id="c_email" name="email" class="form-control" value="<?= e($user['email'] ?? '') ?>" required>
          </div>
        </div>
        <div class="form-row">
          <div class="form-group">
            <label class="form-label" for="c_phone">No. HP / WhatsApp</label>
            <input type="text" id="c_phone" name="phone" class="form-control" value="<?= e($user['phone'] ?? '') ?>" placeholder="0812xxxx">
          </div>
          <div class="form-group">
            <label class="form-label" for="c_subject">Subjek</label>
            <input type="text" id="c_subject" name="subject" class="form-control" placeholder="Contoh: Sewa Bulanan / Paket Wisata" required>
          </div>
        </div>
        <div class="form-group">
          <label class="form-label" for="c_msg">Isi Pesan</label>
          <textarea id="c_msg" name="message" class="form-control" placeholder="Tuliskan kebutuhan sewa atau pertanyaan Anda..." required></textarea>
        </div>
        <button type="submit" class="btn btn-primary btn-lg">Kirim Pesan Sekarang</button>
      </form>
    </div>

    <aside class="glass-card detail-panel">
      <h3 style="margin-bottom:14px;">Informasi Kontak</h3>
      <div style="display:grid;gap:14px;">
        <div class="spec-box">
          <small>Alamat Kantor &amp; Pool</small>
          <strong>Jl. Jend. Sudirman Kav. 52, Senayan, Jakarta Selatan</strong>
        </div>
        <div class="spec-box">
          <small>WhatsApp Reservasi</small>
          <strong>+62 812-0000-1111</strong>
        </div>
        <div class="spec-box">
          <small>Email Resmi</small>
          <strong>halo@mandirireksatransindo.id</strong>
        </div>
        <div class="spec-box">
          <small>Jam Layanan</small>
          <strong>Senin – Minggu, 06.00 – 23.00 WIB</strong>
        </div>
      </div>
    </aside>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
