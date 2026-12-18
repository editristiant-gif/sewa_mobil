<?php
$pageTitle = 'Tentang Kami';
$activeNav = 'tentang';
require_once __DIR__ . '/includes/header.php';
?>

<section class="page-banner">
  <div class="container">
    <span class="section-eyebrow">Profil Perusahaan</span>
    <h1>Tentang PT Mandiri Reksa Transindo</h1>
    <p class="section-desc">Partner mobilitas modern yang mengutamakan kenyamanan, kebersihan armada, dan transparansi layanan sejak hari pertama.</p>
  </div>
</section>

<section class="section" style="padding-top:12px;">
  <div class="container">
    <div class="steps-grid" style="margin-bottom:28px;">
      <div class="glass-card step-card">
        <span class="badge badge-primary" style="margin-bottom:10px;">Armada Terawat</span>
        <h3>Inspeksi 40 Titik</h3>
        <p>Setiap unit menjalani pengecekan mesin, rem, ban, AC, dan sterilisasi interior sebelum diserahkan kepada pelanggan.</p>
      </div>
      <div class="glass-card step-card">
        <span class="badge badge-success" style="margin-bottom:10px;">Transparan</span>
        <h3>Tanpa Biaya Tersembunyi</h3>
        <p>Kalkulasi harga dihitung otomatis di awal, mencakup pilihan sopir, pengantaran, hingga perlindungan asuransi.</p>
      </div>
      <div class="glass-card step-card">
        <span class="badge badge-info" style="margin-bottom:10px;">Dukungan 24/7</span>
        <h3>Bantuan Darurat Jalan</h3>
        <p>Tim operasional kami siap membantu 24 jam penuh termasuk penggantian unit apabila terjadi kendala teknis di perjalanan.</p>
      </div>
    </div>

    <div class="glass-card" style="padding:32px;">
      <h2 style="margin-bottom:10px;">Lokasi Pool &amp; Area Layanan</h2>
      <p class="text-muted" style="margin-bottom:20px;">
        Kantor pusat dan pool utama kami berlokasi di kawasan strategis Jakarta Selatan dengan jangkauan antar-jemput Jabodetabek serta Bandara Soekarno-Hatta dan Halim Perdanakusuma.
      </p>
      <div class="spec-grid">
        <div class="spec-box">
          <small>Pool Utama</small>
          <strong>Jl. Jend. Sudirman Kav. 52, Jakarta</strong>
        </div>
        <div class="spec-box">
          <small>Jam Operasional</small>
          <strong>Setiap Hari, 06.00 – 23.00 WIB</strong>
        </div>
        <div class="spec-box">
          <small>Hotline Darurat</small>
          <strong>+62 812-0000-1111 (24 Jam)</strong>
        </div>
      </div>
      <div style="margin-top:20px;display:flex;gap:12px;flex-wrap:wrap;">
        <a href="<?= e(url('katalog.php')) ?>" class="btn btn-primary">Lihat Armada Tersedia</a>
        <a href="<?= e(url('kontak.php')) ?>" class="btn btn-glass">Hubungi Tim Kami</a>
      </div>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
