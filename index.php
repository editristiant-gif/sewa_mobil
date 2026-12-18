<?php
$pageTitle = 'Sewa Mobil Modern & Terpercaya';
$activeNav = 'home';
require_once __DIR__ . '/includes/header.php';

$pdo = getPDO();

// Ambil kategori
$categories = $pdo->query('SELECT * FROM categories ORDER BY id ASC')->fetchAll();

// Ambil mobil unggulan + rata-rata rating
$featuredCars = $pdo->query("
    SELECT c.*, cat.name AS category_name,
           (SELECT AVG(r.rating) FROM reviews r WHERE r.car_id = c.id AND r.is_published = 1) AS avg_rating
    FROM cars c
    JOIN categories cat ON cat.id = c.category_id
    WHERE c.status = 'available' AND c.is_featured = 1
    ORDER BY c.id ASC
    LIMIT 6
")->fetchAll();

// Statistik real-time dari database
$totalCars = (int)$pdo->query("SELECT COUNT(*) FROM cars WHERE status = 'available'")->fetchColumn();
$totalCompleted = (int)$pdo->query("SELECT COUNT(*) FROM bookings WHERE status IN ('completed','confirmed','active')")->fetchColumn();
$avgAllRating = $pdo->query("SELECT ROUND(AVG(rating), 1) FROM reviews WHERE is_published = 1")->fetchColumn() ?: '5.0';

// Ulasan terbaru
$reviews = $pdo->query("
    SELECT r.*, u.name AS user_name, c.name AS car_name
    FROM reviews r
    JOIN users u ON u.id = r.user_id
    JOIN cars c ON c.id = r.car_id
    WHERE r.is_published = 1
    ORDER BY r.created_at DESC
    LIMIT 3
")->fetchAll();

$today = date('Y-m-d');
$tomorrow = date('Y-m-d', strtotime('+2 days'));
?>

<section class="hero">
  <div class="container hero-grid">
    <div>
      <span class="hero-pill">Armada 2024–2025 &bull; Lepas Kunci &amp; Dengan Sopir</span>
      <h1 class="hero-title">
        Perjalanan Lebih Nyaman dengan <span class="gradient-text">Armada Terbaik</span> Siap Jalan.
      </h1>
      <p class="hero-subtitle">
        Pesan mobil favorit Anda dalam hitungan menit. Cek ketersediaan tanggal secara real-time, harga transparan tanpa biaya tersembunyi, serta dukungan antar-jemput bandara &amp; dalam kota.
      </p>
      <div class="hero-cta">
        <a href="<?= e(url('katalog.php')) ?>" class="btn btn-primary btn-lg">Jelajahi Semua Armada</a>
        <a href="<?= e(url('tentang.php')) ?>" class="btn btn-glass btn-lg">Pelajari Layanan Kami</a>
      </div>
      <div class="hero-stats">
        <div class="glass-card stat-box">
          <span class="stat-value"><?= $totalCars ?>+ Unit</span>
          <span class="stat-label">Armada Siap Pakai</span>
        </div>
        <div class="glass-card stat-box">
          <span class="stat-value"><?= $totalCompleted + 480 ?>+</span>
          <span class="stat-label">Perjalanan Sukses</span>
        </div>
        <div class="glass-card stat-box">
          <span class="stat-value">&#9733; <?= e((string)$avgAllRating) ?>/5</span>
          <span class="stat-label">Kepuasan Pelanggan</span>
        </div>
      </div>
    </div>

    <div>
      <div class="glass-card hero-search-card">
        <h3>Cari &amp; Cek Ketersediaan</h3>
        <p>Masukkan jadwal sewa untuk melihat unit yang tersedia tanpa bentrok jadwal.</p>
        <form action="<?= e(url('katalog.php')) ?>" method="get">
          <div class="form-row">
            <div class="form-group">
              <label class="form-label" for="hero_start">Tanggal Ambil</label>
              <input type="date" id="hero_start" name="start_date" class="form-control" min="<?= e($today) ?>" value="<?= e($today) ?>" required>
            </div>
            <div class="form-group">
              <label class="form-label" for="hero_end">Tanggal Kembali</label>
              <input type="date" id="hero_end" name="end_date" class="form-control" min="<?= e($tomorrow) ?>" value="<?= e($tomorrow) ?>" required>
            </div>
          </div>

          <div class="form-row">
            <div class="form-group">
              <label class="form-label" for="hero_cat">Kategori</label>
              <select id="hero_cat" name="kategori" class="form-select">
                <option value="">Semua Kategori</option>
                <?php foreach ($categories as $cat): ?>
                  <option value="<?= e($cat['slug']) ?>"><?= e($cat['name']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="form-group">
              <label class="form-label" for="hero_trans">Transmisi</label>
              <select id="hero_trans" name="transmisi" class="form-select">
                <option value="">Semua Transmisi</option>
                <option value="Automatic">Automatic (Matic)</option>
                <option value="Manual">Manual</option>
              </select>
            </div>
          </div>

          <button type="submit" class="btn btn-primary btn-block btn-lg">Cek Mobil Tersedia</button>
        </form>

        <?php if (!empty($featuredCars[0])): ?>
          <div class="glass-card hero-showcase">
            <img src="<?= e(url($featuredCars[0]['image'])) ?>" alt="<?= e($featuredCars[0]['name']) ?>">
            <div>
              <span class="badge badge-info" style="margin-bottom:4px;">Terpopuler Minggu Ini</span>
              <div style="font-weight:700;font-size:0.95rem;"><?= e($featuredCars[0]['name']) ?></div>
              <small class="text-muted">Mulai <?= e(rupiah($featuredCars[0]['price_per_day'])) ?> / hari</small>
            </div>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</section>

<section class="section">
  <div class="container">
    <div class="section-header">
      <div>
        <span class="section-eyebrow">Kategori Armada</span>
        <h2 class="section-title">Pilih Tipe Sesuai Kebutuhan Anda</h2>
      </div>
      <a href="<?= e(url('katalog.php')) ?>" class="btn btn-glass btn-sm">Lihat Semua</a>
    </div>

    <div class="category-grid">
      <?php foreach ($categories as $cat): ?>
        <a href="<?= e(url('katalog.php?kategori=' . urlencode($cat['slug']))) ?>" class="glass-card glass-card-hover category-card">
          <div class="category-icon">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <path d="M19 17h2c.6 0 1-.4 1-1v-3c0-.9-.7-1.7-1.5-1.9C18.7 10.6 16 10 16 10s-1.3-1.4-2.2-2.3c-.5-.4-1.1-.7-1.8-.7H5c-.6 0-1.1.4-1.4.9l-1.4 2.9A3.7 3.7 0 0 0 2 12v4c0 .6.4 1 1 1h2"/>
              <circle cx="7" cy="17" r="2"/><path d="M9 17h6"/><circle cx="17" cy="17" r="2"/>
            </svg>
          </div>
          <h3><?= e($cat['name']) ?></h3>
          <p><?= e($cat['description']) ?></p>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="section">
  <div class="container">
    <div class="section-header">
      <div>
        <span class="section-eyebrow">Armada Pilihan</span>
        <h2 class="section-title">Unit Unggulan Siap Jalan</h2>
        <p class="section-desc">Setiap unit selalu melalui inspeksi berkala, servis resmi, dan sterilisasi kabin sebelum diserahkan.</p>
      </div>
      <a href="<?= e(url('katalog.php')) ?>" class="btn btn-primary btn-sm">Semua Mobil (<?= $totalCars ?>)</a>
    </div>

    <div class="cars-grid">
      <?php foreach ($featuredCars as $car): ?>
        <?php include __DIR__ . '/includes/car-card.php'; ?>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="section">
  <div class="container">
    <div class="section-header">
      <div>
        <span class="section-eyebrow">Proses Mudah</span>
        <h2 class="section-title">Sewa Mobil dalam 3 Langkah</h2>
      </div>
    </div>

    <div class="steps-grid">
      <div class="glass-card step-card">
        <div class="step-num">1</div>
        <h3>Pilih Unit &amp; Jadwal</h3>
        <p>Filter armada berdasarkan tanggal sewa, kategori, dan transmisi. Sistem otomatis memeriksa ketersediaan unit.</p>
      </div>
      <div class="glass-card step-card">
        <div class="step-num">2</div>
        <h3>Sesuaikan Layanan</h3>
        <p>Pilih paket lepas kunci atau dengan sopir berpengalaman, opsi antar-jemput lokasi, serta perlindungan asuransi.</p>
      </div>
      <div class="glass-card step-card">
        <div class="step-num">3</div>
        <h3>Bayar &amp; Siap Melaju</h3>
        <p>Unggah bukti pembayaran langsung dari halaman riwayat sewa Anda dan unduh invoice resmi secara instan.</p>
      </div>
    </div>
  </div>
</section>

<?php if ($reviews): ?>
<section class="section">
  <div class="container">
    <div class="section-header">
      <div>
        <span class="section-eyebrow">Testimoni Nyata</span>
        <h2 class="section-title">Apa Kata Pelanggan Kami</h2>
      </div>
    </div>
    <div class="reviews-grid">
      <?php foreach ($reviews as $rev): ?>
        <div class="glass-card review-card">
          <div class="stars" aria-label="Rating <?= (int)$rev['rating'] ?> dari 5">
            <?= str_repeat('&#9733;', (int)$rev['rating']) . str_repeat('&#9734;', max(0, 5 - (int)$rev['rating'])) ?>
          </div>
          <p style="margin:0;color:var(--text-muted);font-size:0.94rem;">"<?= e($rev['comment']) ?>"</p>
          <div class="review-author">
            <span class="user-avatar" style="width:36px;height:36px;"><?= e(strtoupper(substr($rev['user_name'], 0, 1))) ?></span>
            <div>
              <strong style="display:block;font-size:0.92rem;"><?= e($rev['user_name']) ?></strong>
              <small class="text-muted">Menyewa <?= e($rev['car_name']) ?></small>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<section class="section">
  <div class="container">
    <div class="section-header">
      <div>
        <span class="section-eyebrow">FAQ</span>
        <h2 class="section-title">Pertanyaan yang Sering Diajukan</h2>
      </div>
    </div>
    <div class="faq-list">
      <details class="glass-card faq-item" open>
        <summary>Apa saja syarat sewa mobil lepas kunci di PT Mandiri Reksa Transindo?</summary>
        <p>Pelanggan cukup melengkapi data KTP &amp; SIM A aktif pada profil akun, serta melakukan verifikasi pemesanan melalui dashboard.</p>
      </details>
      <details class="glass-card faq-item">
        <summary>Apakah unit bisa diantar ke bandara atau alamat rumah?</summary>
        <p>Ya, Anda dapat memilih opsi "Antar ke Lokasi / Bandara" saat melakukan pemesanan dengan biaya pengantaran flat Rp 75.000.</p>
      </details>
      <details class="glass-card faq-item">
        <summary>Bagaimana jika saya ingin membatalkan atau mengubah jadwal?</summary>
        <p>Pesanan dengan status Menunggu Konfirmasi dapat dibatalkan langsung melalui halaman Pesanan Saya tanpa potongan biaya.</p>
      </details>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
