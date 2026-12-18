<?php
/**
 * Konfigurasi utama aplikasi PT Mandiri Reksa Transindo
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

date_default_timezone_set('Asia/Jakarta');

define('APP_NAME', 'PT Mandiri Reksa Transindo');
define('APP_TAGLINE', 'Rental Mobil Modern & Terpercaya');
define('APP_VERSION', '1.0.0');

// Konfigurasi Database MySQL (Default XAMPP)
define('DB_HOST', '127.0.0.1');
define('DB_PORT', '3306');
define('DB_NAME', 'mandiri_reksa_db');
define('DB_USER', 'root');
define('DB_PASS', '');

// Biaya Tambahan Default (dalam Rupiah)
define('DELIVERY_FEE', 75000);
define('INSURANCE_FEE_PER_DAY', 50000);

// Deteksi Base URL secara otomatis agar berjalan baik di root htdocs maupun subfolder
$scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
$basePath = preg_replace('#/admin(/.*)?$#', '', $scriptDir);
$basePath = rtrim($basePath, '/');
define('BASE_URL', $basePath === '' ? '' : $basePath);
define('ROOT_PATH', dirname(__DIR__));
