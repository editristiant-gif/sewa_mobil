-- Database: mandiri_reksa_db
-- Platform Sewa Mobil Modern - PT Mandiri Reksa Transindo

CREATE DATABASE IF NOT EXISTS `mandiri_reksa_db`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `mandiri_reksa_db`;

-- 1. Tabel Pengguna (Admin & Pelanggan)
CREATE TABLE IF NOT EXISTS `users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL,
  `email` VARCHAR(120) NOT NULL,
  `phone` VARCHAR(25) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `role` ENUM('customer', 'admin') NOT NULL DEFAULT 'customer',
  `address` TEXT NULL,
  `id_card_number` VARCHAR(40) NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_users_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Tabel Kategori Mobil
CREATE TABLE IF NOT EXISTS `categories` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(60) NOT NULL,
  `slug` VARCHAR(60) NOT NULL,
  `description` VARCHAR(255) NULL,
  `icon` VARCHAR(40) NOT NULL DEFAULT 'car',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_categories_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Tabel Armada Mobil
CREATE TABLE IF NOT EXISTS `cars` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `category_id` INT UNSIGNED NOT NULL,
  `name` VARCHAR(120) NOT NULL,
  `slug` VARCHAR(140) NOT NULL,
  `brand` VARCHAR(60) NOT NULL,
  `year` SMALLINT UNSIGNED NOT NULL,
  `plate_number` VARCHAR(20) NOT NULL,
  `color` VARCHAR(40) NOT NULL,
  `transmission` ENUM('Automatic', 'Manual') NOT NULL DEFAULT 'Automatic',
  `fuel_type` ENUM('Bensin', 'Diesel', 'Listrik', 'Hybrid') NOT NULL DEFAULT 'Bensin',
  `seats` TINYINT UNSIGNED NOT NULL DEFAULT 5,
  `luggage` TINYINT UNSIGNED NOT NULL DEFAULT 2,
  `price_per_day` INT UNSIGNED NOT NULL,
  `driver_fee_per_day` INT UNSIGNED NOT NULL DEFAULT 150000,
  `image` VARCHAR(255) NOT NULL,
  `features` TEXT NULL COMMENT 'JSON array fitur mobil',
  `description` TEXT NULL,
  `status` ENUM('available', 'maintenance', 'inactive') NOT NULL DEFAULT 'available',
  `is_featured` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_cars_slug` (`slug`),
  KEY `idx_cars_category` (`category_id`),
  KEY `idx_cars_status` (`status`),
  CONSTRAINT `fk_cars_category` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Tabel Pemesanan / Booking
CREATE TABLE IF NOT EXISTS `bookings` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `booking_code` VARCHAR(24) NOT NULL,
  `user_id` INT UNSIGNED NOT NULL,
  `car_id` INT UNSIGNED NOT NULL,
  `start_date` DATE NOT NULL,
  `end_date` DATE NOT NULL,
  `total_days` INT UNSIGNED NOT NULL,
  `with_driver` TINYINT(1) NOT NULL DEFAULT 0,
  `delivery_option` ENUM('pickup', 'delivery') NOT NULL DEFAULT 'pickup',
  `insurance_option` TINYINT(1) NOT NULL DEFAULT 0,
  `pickup_location` VARCHAR(255) NOT NULL,
  `car_subtotal` INT UNSIGNED NOT NULL,
  `driver_subtotal` INT UNSIGNED NOT NULL DEFAULT 0,
  `delivery_fee` INT UNSIGNED NOT NULL DEFAULT 0,
  `insurance_fee` INT UNSIGNED NOT NULL DEFAULT 0,
  `total_price` INT UNSIGNED NOT NULL,
  `payment_method` ENUM('transfer_bca', 'transfer_mandiri', 'qris', 'cash') NOT NULL DEFAULT 'transfer_bca',
  `payment_status` ENUM('unpaid', 'pending_verification', 'paid', 'refunded') NOT NULL DEFAULT 'unpaid',
  `payment_proof` VARCHAR(255) NULL,
  `status` ENUM('pending', 'confirmed', 'active', 'completed', 'cancelled') NOT NULL DEFAULT 'pending',
  `customer_notes` TEXT NULL,
  `admin_notes` TEXT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_bookings_code` (`booking_code`),
  KEY `idx_bookings_user` (`user_id`),
  KEY `idx_bookings_car_dates` (`car_id`, `start_date`, `end_date`),
  KEY `idx_bookings_status` (`status`),
  CONSTRAINT `fk_bookings_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_bookings_car` FOREIGN KEY (`car_id`) REFERENCES `cars` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Tabel Ulasan Pelanggan
CREATE TABLE IF NOT EXISTS `reviews` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `car_id` INT UNSIGNED NOT NULL,
  `booking_id` INT UNSIGNED NULL,
  `rating` TINYINT UNSIGNED NOT NULL,
  `comment` TEXT NOT NULL,
  `is_published` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_reviews_car` (`car_id`),
  CONSTRAINT `fk_reviews_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_reviews_car` FOREIGN KEY (`car_id`) REFERENCES `cars` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. Tabel Pesan Kontak
CREATE TABLE IF NOT EXISTS `contact_messages` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL,
  `email` VARCHAR(120) NOT NULL,
  `phone` VARCHAR(25) NULL,
  `subject` VARCHAR(150) NOT NULL,
  `message` TEXT NOT NULL,
  `is_read` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- DATA AWAL (SEEDER)
-- ============================================================================

INSERT INTO `categories` (`id`, `name`, `slug`, `description`, `icon`) VALUES
(1, 'MPV Keluarga', 'mpv-keluarga', 'Kabin luas dan nyaman untuk perjalanan keluarga maupun rombongan.', 'users'),
(2, 'SUV Tangguh', 'suv-tangguh', 'Ground clearance tinggi dan bertenaga untuk segala medan.', 'compass'),
(3, 'City Car', 'city-car', 'Lincah, hemat bahan bakar, dan mudah parkir di perkotaan.', 'zap'),
(4, 'Mobil Listrik', 'mobil-listrik', 'Zero emission dengan teknologi futuristik dan bebas ganjil genap.', 'battery'),
(5, 'Luxury VIP', 'luxury-vip', 'Kenyamanan kelas satu untuk tamu penting dan acara spesial.', 'crown');

-- Password default (otomatis di-hash aman dengan bcrypt oleh aplikasi saat pertama kali dijalankan):
-- Admin: admin123 | Customer: user123
INSERT INTO `users` (`id`, `name`, `email`, `phone`, `password_hash`, `role`, `address`, `id_card_number`) VALUES
(1, 'Administrator PT Mandiri Reksa Transindo', 'admin@mandirireksatransindo.id', '081200001111', 'SEED:admin123', 'admin', 'Jl. Jend. Sudirman Kav. 52, Jakarta Selatan', '3174010101900001'),
(2, 'Raka Pratama', 'raka@contoh.id', '081398765432', 'SEED:user123', 'customer', 'Jl. Kemang Raya No. 18, Jakarta Selatan', '3174051208960004'),
(3, 'Sinta Maharani', 'sinta@contoh.id', '085612349876', 'SEED:user123', 'customer', 'Jl. Dago Pakar No. 7, Bandung', '3273025504980002');

INSERT INTO `cars` (`id`, `category_id`, `name`, `slug`, `brand`, `year`, `plate_number`, `color`, `transmission`, `fuel_type`, `seats`, `luggage`, `price_per_day`, `driver_fee_per_day`, `image`, `features`, `description`, `status`, `is_featured`) VALUES
(1, 1, 'Toyota All New Avanza', 'toyota-all-new-avanza', 'Toyota', 2024, 'B 1842 VLR', 'Silver Metallic', 'Automatic', 'Bensin', 7, 3, 350000, 150000, 'assets/images/cars/avanza.jpg', '["AC Double Blower","Apple CarPlay & Android Auto","Kamera Mundur","Keyless Entry","Dual SRS Airbag"]', 'MPV favorit keluarga Indonesia dengan kabin lega, suspensi empuk, serta konsumsi bahan bakar yang sangat efisien untuk perjalanan dalam maupun luar kota.', 'available', 1),
(2, 1, 'Toyota Kijang Innova Zenix', 'toyota-kijang-innova-zenix', 'Toyota', 2025, 'B 2109 VLR', 'Attitude Black', 'Automatic', 'Hybrid', 7, 4, 650000, 175000, 'assets/images/cars/innova-zenix.jpg', '["Hybrid EV Engine","Panoramic Sunroof","Captain Seat","Wireless Charger","Toyota Safety Sense"]', 'Perpaduan kemewahan dan efisiensi teknologi Hybrid generasi terbaru. Sangat senyap, bertenaga, dan dilengkapi fitur keselamatan aktif lengkap.', 'available', 1),
(3, 3, 'Honda Brio RS Urbanite', 'honda-brio-rs-urbanite', 'Honda', 2024, 'B 1455 VLR', 'Phoenix Orange', 'Automatic', 'Bensin', 5, 2, 275000, 150000, 'assets/images/cars/brio.jpg', '["Sporty Aero Kit","Touchscreen Audio 7 inci","ABS + EBD","Eco Indicator","USB Fast Charging"]', 'City car lincah dengan desain sporty yang cocok untuk mobilitas harian di tengah kota, irit BBM, dan mudah bermanuver di jalan sempit.', 'available', 1),
(4, 2, 'Toyota Fortuner GR Sport', 'toyota-fortuner-gr-sport', 'Toyota', 2024, 'B 1998 VLR', 'Platinum White', 'Automatic', 'Diesel', 7, 4, 1100000, 200000, 'assets/images/cars/fortuner.jpg', '["Mesin Diesel 2.8L Turbo","Kamera 360 Derajat","Power Backdoor","Leather Seat","Cruise Control"]', 'SUV flagship bertenaga besar dengan tampilan gagah dan fitur premium. Ideal untuk perjalanan bisnis, touring jarak jauh, maupun medan menantang.', 'available', 1),
(5, 4, 'Hyundai IONIQ 5 Signature', 'hyundai-ioniq-5-signature', 'Hyundai', 2025, 'B 1005 VLR', 'Gravity Gold Matte', 'Automatic', 'Listrik', 5, 3, 1250000, 200000, 'assets/images/cars/ioniq5.jpg', '["100% Full Electric (451 km)","Bebas Ganjil Genap Jakarta","Vehicle-to-Load (V2L)","Relaxation Comfort Seat","BOSE Premium Audio"]', 'Mobil listrik futuristik pemenang berbagai penghargaan internasional. Pengisian daya super cepat, kabin luas dengan lantai rata, dan bebas aturan ganjil genap.', 'available', 1),
(6, 5, 'Toyota Alphard HEV Executive', 'toyota-alphard-hev-executive', 'Toyota', 2025, 'B 88 VLR', 'Black Pearl', 'Automatic', 'Hybrid', 7, 4, 2400000, 250000, 'assets/images/cars/alphard.jpg', '["Executive Ottoman Lounge","Rear Seat Entertainment","Dual Power Sliding Door","Ambient Lighting","Peredam Kabin Ultra Senyap"]', 'Standar tertinggi kenyamanan VIP untuk tamu korporat, pernikahan, maupun perjalanan keluarga eksklusif dengan layanan prima.', 'available', 1);

INSERT INTO `bookings` (`id`, `booking_code`, `user_id`, `car_id`, `start_date`, `end_date`, `total_days`, `with_driver`, `delivery_option`, `insurance_option`, `pickup_location`, `car_subtotal`, `driver_subtotal`, `delivery_fee`, `insurance_fee`, `total_price`, `payment_method`, `payment_status`, `status`, `customer_notes`, `admin_notes`) VALUES
(1, 'MRT-20261201-8421', 2, 2, '2026-12-05', '2026-12-08', 3, 1, 'delivery', 1, 'Bandara Soekarno-Hatta Terminal 3', 1950000, 525000, 75000, 150000, 2700000, 'transfer_bca', 'paid', 'completed', 'Tolong unit disiapkan bersih dan wangi.', 'Pembayaran terverifikasi, unit kembali tepat waktu.'),
(2, 'MRT-20261214-3190', 3, 5, '2026-12-19', '2026-12-21', 2, 0, 'pickup', 1, 'Pool PT Mandiri Reksa Transindo Sudirman', 2500000, 0, 0, 100000, 2600000, 'qris', 'paid', 'confirmed', 'Akan ambil pukul 09.00 WIB.', 'Siap serah terima dengan baterai 100%.'),
(3, 'MRT-20261217-5502', 2, 1, '2026-12-24', '2026-12-27', 3, 0, 'pickup', 0, 'Pool PT Mandiri Reksa Transindo Sudirman', 1050000, 0, 0, 0, 1050000, 'transfer_mandiri', 'pending_verification', 'pending', 'Perjalanan liburan keluarga ke Puncak.', NULL);

INSERT INTO `reviews` (`id`, `user_id`, `car_id`, `booking_id`, `rating`, `comment`, `is_published`) VALUES
(1, 2, 2, 1, 5, 'Innova Zenix-nya super bersih, irit banget karena hybrid, dan sopirnya sangat ramah serta hafal rute. Pasti sewa lagi di PT Mandiri Reksa Transindo!', 1),
(2, 3, 5, NULL, 5, 'Pengalaman pertama bawa IONIQ 5 dari PT Mandiri Reksa Transindo. Baterai penuh saat diambil, serasa naik pesawat di jalan raya, bebas ganjil genap pula.', 1),
(3, 2, 4, NULL, 5, 'Fortuner GR Sport sangat bertenaga saat dibawa ke area pegunungan. Proses booking online cepat dan transparan tanpa biaya tersembunyi.', 1);

INSERT INTO `contact_messages` (`id`, `name`, `email`, `phone`, `subject`, `message`, `is_read`) VALUES
(1, 'Budi Santoso', 'budi.santoso@corp.id', '081122334455', 'Penawaran Sewa Bulanan Perusahaan', 'Halo tim PT Mandiri Reksa Transindo, apakah tersedia paket sewa korporat 3 unit Avanza untuk kontrak 6 bulan?', 0);
