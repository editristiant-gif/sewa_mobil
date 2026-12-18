<?php
/**
 * Fungsi Helper Global (Keamanan, Autentikasi, Format, Upload, Status)
 */

require_once __DIR__ . '/../config/database.php';

function e(?string $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function url(string $path = ''): string
{
    $path = ltrim($path, '/');
    return (BASE_URL !== '' ? BASE_URL : '') . ($path !== '' ? '/' . $path : '/');
}

function redirect(string $path): never
{
    header('Location: ' . url($path));
    exit;
}

function rupiah(int|float $amount): string
{
    return 'Rp ' . number_format((float)$amount, 0, ',', '.');
}

function formatTanggal(string $date): string
{
    if (!$date) {
        return '-';
    }
    $bulan = [
        1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
        5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
        9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des'
    ];
    $ts = strtotime($date);
    if ($ts === false) {
        return e($date);
    }
    $m = (int)date('n', $ts);
    return date('d', $ts) . ' ' . ($bulan[$m] ?? date('M', $ts)) . ' ' . date('Y', $ts);
}

// ============================================================================
// CSRF PROTECTION
// ============================================================================

function csrfToken(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrfField(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrfToken()) . '">';
}

function verifyCsrf(): bool
{
    $token = $_POST['csrf_token'] ?? '';
    return is_string($token) && !empty($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

function requireCsrf(): void
{
    if (!verifyCsrf()) {
        setFlash('error', 'Sesi formulir tidak valid atau telah kedaluwarsa. Silakan coba lagi.');
        $referer = $_SERVER['HTTP_REFERER'] ?? url('index.php');
        header('Location: ' . $referer);
        exit;
    }
}

// ============================================================================
// FLASH MESSAGES
// ============================================================================

function setFlash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function getFlash(): ?array
{
    if (!empty($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

// ============================================================================
// AUTENTIKASI & ROLE
// ============================================================================

function currentUser(): ?array
{
    if (empty($_SESSION['user_id'])) {
        return null;
    }
    static $cached = null;
    if ($cached !== null && (int)$cached['id'] === (int)$_SESSION['user_id']) {
        return $cached;
    }
    $pdo = getPDO();
    $stmt = $pdo->prepare('SELECT id, name, email, phone, role, address, id_card_number, created_at FROM users WHERE id = ?');
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch();
    if (!$user) {
        unset($_SESSION['user_id']);
        return null;
    }
    $cached = $user;
    return $user;
}

function isLoggedIn(): bool
{
    return currentUser() !== null;
}

function isAdmin(): bool
{
    $user = currentUser();
    return $user !== null && $user['role'] === 'admin';
}

function requireLogin(): array
{
    $user = currentUser();
    if (!$user) {
        setFlash('warning', 'Silakan masuk terlebih dahulu untuk melanjutkan.');
        $_SESSION['intended_url'] = $_SERVER['REQUEST_URI'] ?? url('index.php');
        redirect('login.php');
    }
    return $user;
}

function requireAdmin(): array
{
    $user = requireLogin();
    if ($user['role'] !== 'admin') {
        setFlash('error', 'Akses ditolak. Halaman ini khusus administrator.');
        redirect('index.php');
    }
    return $user;
}

// ============================================================================
// STATUS & LABEL PEMESANAN
// ============================================================================

function bookingStatusMeta(string $status): array
{
    return match ($status) {
        'pending'   => ['label' => 'Menunggu Konfirmasi', 'class' => 'badge-warning'],
        'confirmed' => ['label' => 'Dikonfirmasi', 'class' => 'badge-info'],
        'active'    => ['label' => 'Sedang Disewa', 'class' => 'badge-primary'],
        'completed' => ['label' => 'Selesai', 'class' => 'badge-success'],
        'cancelled' => ['label' => 'Dibatalkan', 'class' => 'badge-danger'],
        default     => ['label' => ucfirst($status), 'class' => 'badge-muted'],
    };
}

function paymentStatusMeta(string $status): array
{
    return match ($status) {
        'unpaid'               => ['label' => 'Belum Dibayar', 'class' => 'badge-warning'],
        'pending_verification' => ['label' => 'Menunggu Verifikasi', 'class' => 'badge-info'],
        'paid'                 => ['label' => 'Lunas', 'class' => 'badge-success'],
        'refunded'             => ['label' => 'Dikembalikan', 'class' => 'badge-muted'],
        default                => ['label' => ucfirst($status), 'class' => 'badge-muted'],
    };
}

function paymentMethodLabel(string $method): string
{
    return match ($method) {
        'transfer_bca'     => 'Transfer Bank BCA',
        'transfer_mandiri' => 'Transfer Bank Mandiri',
        'qris'             => 'QRIS Instant',
        'cash'             => 'Bayar di Lokasi (COD)',
        default            => ucfirst($method),
    };
}

function carStatusMeta(string $status): array
{
    return match ($status) {
        'available'   => ['label' => 'Tersedia', 'class' => 'badge-success'],
        'maintenance' => ['label' => 'Perawatan', 'class' => 'badge-warning'],
        'inactive'    => ['label' => 'Nonaktif', 'class' => 'badge-danger'],
        default       => ['label' => ucfirst($status), 'class' => 'badge-muted'],
    };
}

// ============================================================================
// LOGIKA KETERSEDIAAN MOBIL & SLUG
// ============================================================================

function isCarAvailableForDates(PDO $pdo, int $carId, string $startDate, string $endDate, ?int $excludeBookingId = null): bool
{
    $sql = "SELECT COUNT(*) FROM bookings
            WHERE car_id = ?
              AND status IN ('pending', 'confirmed', 'active')
              AND start_date < ?
              AND end_date > ?";
    $params = [$carId, $endDate, $startDate];
    if ($excludeBookingId !== null) {
        $sql .= ' AND id != ?';
        $params[] = $excludeBookingId;
    }
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return (int)$stmt->fetchColumn() === 0;
}

function slugify(string $text): string
{
    $text = strtolower(trim($text));
    $text = preg_replace('/[^a-z0-9]+/', '-', $text);
    return trim($text, '-') ?: 'item-' . time();
}

function generateBookingCode(): string
{
    return 'MRT-' . date('Ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 4));
}

// ============================================================================
// UPLOAD GAMBAR AMAN
// ============================================================================

function handleImageUpload(array $file, string $subDir, int $maxSizeBytes = 2097152): array
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return ['ok' => false, 'error' => 'Tidak ada file yang dipilih.'];
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'error' => 'Gagal mengunggah file (kode error: ' . (int)$file['error'] . ').'];
    }
    if (($file['size'] ?? 0) > $maxSizeBytes) {
        return ['ok' => false, 'error' => 'Ukuran gambar maksimal 2 MB.'];
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);
    $allowed = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];
    if (!isset($allowed[$mime])) {
        return ['ok' => false, 'error' => 'Format file harus JPG, PNG, atau WebP.'];
    }

    $targetDir = ROOT_PATH . '/uploads/' . trim($subDir, '/');
    if (!is_dir($targetDir) && !mkdir($targetDir, 0755, true) && !is_dir($targetDir)) {
        return ['ok' => false, 'error' => 'Gagal membuat direktori penyimpanan.'];
    }

    $filename = bin2hex(random_bytes(12)) . '.' . $allowed[$mime];
    $dest = $targetDir . '/' . $filename;
    if (!move_uploaded_file($file['tmp_name'], $dest)) {
        return ['ok' => false, 'error' => 'Gagal menyimpan file gambar.'];
    }

    return ['ok' => true, 'path' => 'uploads/' . trim($subDir, '/') . '/' . $filename];
}
