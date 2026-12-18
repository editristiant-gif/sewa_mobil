  </main>

  <footer class="site-footer">
    <div class="container footer-grid">
      <div class="footer-brand">
        <a href="<?= e(url('index.php')) ?>" class="brand">
          <span class="brand-logo" aria-hidden="true">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
              <path d="M19 17h2c.6 0 1-.4 1-1v-3c0-.9-.7-1.7-1.5-1.9C18.7 10.6 16 10 16 10s-1.3-1.4-2.2-2.3c-.5-.4-1.1-.7-1.8-.7H5c-.6 0-1.1.4-1.4.9l-1.4 2.9A3.7 3.7 0 0 0 2 12v4c0 .6.4 1 1 1h2"/>
              <circle cx="7" cy="17" r="2"/><path d="M9 17h6"/><circle cx="17" cy="17" r="2"/>
            </svg>
          </span>
          <span class="brand-text">PT Mandiri Reksa <strong>Transindo</strong></span>
        </a>
        <p class="footer-desc">
          Solusi sewa mobil modern dengan armada terawat, harga transparan tanpa biaya tersembunyi, dan pemesanan instan 24/7.
        </p>
        <div class="footer-meta">
          <span>Jl. Jend. Sudirman Kav. 52, Jakarta Selatan</span>
          <span>WhatsApp: +62 812-0000-1111</span>
          <span>Email: halo@mandirireksatransindo.id</span>
        </div>
      </div>

      <div>
        <h4 class="footer-title">Navigasi</h4>
        <ul class="footer-links">
          <li><a href="<?= e(url('index.php')) ?>">Beranda</a></li>
          <li><a href="<?= e(url('katalog.php')) ?>">Armada Mobil</a></li>
          <li><a href="<?= e(url('tentang.php')) ?>">Tentang Kami</a></li>
          <li><a href="<?= e(url('kontak.php')) ?>">Hubungi Kami</a></li>
        </ul>
      </div>

      <div>
        <h4 class="footer-title">Kategori Populer</h4>
        <ul class="footer-links">
          <li><a href="<?= e(url('katalog.php?kategori=mpv-keluarga')) ?>">MPV Keluarga</a></li>
          <li><a href="<?= e(url('katalog.php?kategori=suv-tangguh')) ?>">SUV Tangguh</a></li>
          <li><a href="<?= e(url('katalog.php?kategori=city-car')) ?>">City Car Hemat</a></li>
          <li><a href="<?= e(url('katalog.php?kategori=mobil-listrik')) ?>">Mobil Listrik</a></li>
          <li><a href="<?= e(url('katalog.php?kategori=luxury-vip')) ?>">Luxury VIP</a></li>
        </ul>
      </div>

      <div>
        <h4 class="footer-title">Layanan &amp; Akun</h4>
        <ul class="footer-links">
          <li><a href="<?= e(url('login.php')) ?>">Masuk Pelanggan</a></li>
          <li><a href="<?= e(url('register.php')) ?>">Daftar Akun Baru</a></li>
          <li><a href="<?= e(url('riwayat.php')) ?>">Cek Status Pesanan</a></li>
          <li><a href="<?= e(url('katalog.php?transmisi=Automatic')) ?>">Sewa Mobil Matic</a></li>
        </ul>
      </div>
    </div>

    <div class="container footer-bottom">
      <p>&copy; <?= date('Y') ?> PT Mandiri Reksa Transindo. Dibuat untuk performa &amp; kenyamanan perjalanan Anda.</p>
      <p>PHP Native + MySQL (PDO)</p>
    </div>
  </footer>

  <script src="<?= e(url('assets/js/app.js')) ?>"></script>
</body>
</html>
