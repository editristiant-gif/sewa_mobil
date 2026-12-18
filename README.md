# PT Mandiri Reksa Transindo — Website Sewa Mobil (PHP Native + MySQL PDO)

Aplikasi web sewa mobil lengkap dengan tampilan **Modern Dark/Light Glassmorphism** dalam Bahasa Indonesia dan koneksi database MySQL (`PDO`).

## Fitur Utama

### Halaman Pelanggan
- **Beranda (`index.php`)**: Widget cek ketersediaan tanggal, statistik armada, kategori populer, mobil unggulan, cara kerja 3 langkah, testimoni pelanggan, dan FAQ.
- **Katalog Armada (`katalog.php`)**: Filter berdasarkan kata kunci, kategori, transmisi, bahan bakar, kapasitas kursi, harga maksimal, pengurutan, dan cek bentrok tanggal booking secara real-time.
- **Detail & Booking (`mobil.php`)**: Spesifikasi lengkap, fitur mobil, jadwal yang sudah terbooking, kalkulator tarif otomatis (lepas kunci vs sopir, antar-jemput, asuransi), serta ulasan pelanggan.
- **Autentikasi & Akun (`login.php`, `register.php`, `profil.php`)**: Registrasi, login aman dengan `password_hash()` / `password_verify()`, CSRF protection, dan pengelolaan profil KTP/SIM.
- **Riwayat, Pembayaran & Invoice (`riwayat.php`, `booking-detail.php`, `invoice.php`)**: Pantau status pesanan, unggah bukti pembayaran (JPG/PNG/WebP), batalkan pesanan pending, dan cetak/simpan PDF invoice.
- **Tentang & Kontak (`tentang.php`, `kontak.php`)**: Profil layanan serta formulir kontak yang tersimpan ke database.

### Panel Admin (`admin/`)
- **Dashboard (`admin/index.php`)**: KPI pendapatan terverifikasi, pesanan aktif, ketersediaan armada, jumlah pelanggan, dan grafik armada terpopuler.
- **Kelola Armada (`admin/mobil.php`, `admin/mobil-form.php`)**: Tambah, edit, nonaktifkan/hapus mobil, dan upload foto unit.
- **Kelola Pemesanan (`admin/bookings.php`)**: Filter status, lihat bukti transfer pelanggan, update status sewa & pembayaran, serta catatan admin.
- **Pelanggan & Pesan (`admin/users.php`, `admin/pesan.php`)**: Rekap transaksi pelanggan dan kotak masuk pesan kontak.

## Cara Menjalankan di XAMPP

1. Pastikan **XAMPP** sudah terpasang dan aktifkan modul **Apache** serta **MySQL** di XAMPP Control Panel.
2. Folder proyek ini berada di `c:\xampp\htdocs\`.
3. Buka browser dan akses:
   - `http://localhost/`
4. **Setup Database Otomatis**:
   - Saat pertama kali dibuka dan MySQL aktif, `config/database.php` akan otomatis membuat database `mandiri_reksa_db` beserta seluruh tabel dan data awal dari `database/mandiri_reksa.sql`.
   - Jika ingin mengimpor manual, buka `http://localhost/phpmyadmin` lalu impor file `database/mandiri_reksa.sql`.
5. Sesuaikan host/user/password MySQL di `config/config.php` jika diperlukan (default: `127.0.0.1`, user `root`, password kosong).

## Akun Demo

- **Admin**: `admin@mandirireksatransindo.id` / `admin123`
- **Pelanggan**: `raka@contoh.id` / `user123`
