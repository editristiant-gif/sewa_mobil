<?php
/**
 * Koneksi PDO MySQL dengan Auto-Setup Database Pertama Kali
 */

require_once __DIR__ . '/config.php';

function getPDO(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
        DB_HOST,
        DB_PORT,
        DB_NAME
    );

    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ];

    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        ensureSchemaSeeded($pdo);
        return $pdo;
    } catch (PDOException $e) {
        // Jika database belum ada (Error 1049), buat otomatis dari mandiri_reksa.sql
        if ((int)($e->errorInfo[1] ?? 0) === 1049 || str_contains($e->getMessage(), 'Unknown database')) {
            try {
                $serverDsn = sprintf('mysql:host=%s;port=%s;charset=utf8mb4', DB_HOST, DB_PORT);
                $serverPdo = new PDO($serverDsn, DB_USER, DB_PASS, $options);
                installDatabaseFromSql($serverPdo);
                $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
                ensureSchemaSeeded($pdo);
                return $pdo;
            } catch (Throwable $installEx) {
                renderDatabaseSetupError($installEx->getMessage());
            }
        }
        renderDatabaseSetupError($e->getMessage());
    }
}

function ensureSchemaSeeded(PDO $pdo): void
{
    static $checked = false;
    if ($checked) {
        return;
    }
    $checked = true;

    try {
        $stmt = $pdo->query("SHOW TABLES LIKE 'cars'");
        if (!$stmt->fetch()) {
            installDatabaseFromSql($pdo);
        }

        // Pastikan seed user menggunakan bcrypt password_hash() asli
        $seedStmt = $pdo->query("SELECT id, password_hash FROM users WHERE password_hash LIKE 'SEED:%'");
        $seedUsers = $seedStmt->fetchAll();
        if ($seedUsers) {
            $upd = $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
            foreach ($seedUsers as $su) {
                $plain = substr($su['password_hash'], 5);
                $upd->execute([password_hash($plain, PASSWORD_DEFAULT), $su['id']]);
            }
        }
    } catch (Throwable $e) {
        // Biarkan ditangani pemanggil jika terjadi kesalahan skema
    }
}

function installDatabaseFromSql(PDO $pdo): void
{
    $sqlFile = ROOT_PATH . '/database/mandiri_reksa.sql';
    if (!file_exists($sqlFile)) {
        throw new RuntimeException('File skema database/mandiri_reksa.sql tidak ditemukan.');
    }

    $sql = file_get_contents($sqlFile);
    $lines = preg_split('/\R/', $sql);
    $cleanLines = [];
    foreach ($lines as $line) {
        $trimmed = trim($line);
        if ($trimmed === '' || str_starts_with($trimmed, '--')) {
            continue;
        }
        $cleanLines[] = $line;
    }
    $cleanSql = implode("\n", $cleanLines);
    $statements = preg_split('/;\s*(?:\r?\n|$)/', $cleanSql);

    foreach ($statements as $statement) {
        $statement = trim($statement);
        if ($statement !== '') {
            $pdo->exec($statement);
        }
    }
}

function renderDatabaseSetupError(string $errorMessage): never
{
    http_response_code(503);
    $safeError = htmlspecialchars($errorMessage, ENT_QUOTES, 'UTF-8');
    echo <<<HTML
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Setup Database — PT Mandiri Reksa Transindo</title>
  <style>
    body { font-family: system-ui, -apple-system, sans-serif; background: #090d16; color: #e2e8f0; margin: 0; min-height: 100vh; display: grid; place-items: center; padding: 24px; }
    .card { max-width: 620px; width: 100%; background: rgba(255,255,255,0.04); border: 1px solid rgba(255,255,255,0.12); border-radius: 20px; padding: 32px; box-shadow: 0 25px 60px rgba(0,0,0,0.45); }
    h1 { margin-top: 0; font-size: 1.5rem; color: #fff; }
    .badge { display: inline-block; padding: 4px 12px; border-radius: 999px; background: rgba(239,68,68,0.18); color: #fca5a5; font-size: 0.8rem; font-weight: 600; margin-bottom: 12px; }
    code { background: rgba(255,255,255,0.08); padding: 2px 6px; border-radius: 6px; color: #93c5fd; }
    .err { background: rgba(0,0,0,0.35); border: 1px solid rgba(255,255,255,0.08); padding: 14px; border-radius: 12px; font-size: 0.85rem; color: #fda4af; overflow-x: auto; margin: 16px 0; }
    ol { line-height: 1.75; color: #cbd5e1; padding-left: 20px; }
    .btn { display: inline-block; margin-top: 12px; padding: 10px 20px; border-radius: 10px; background: linear-gradient(135deg, #6366f1, #06b6d4); color: #fff; text-decoration: none; font-weight: 600; }
  </style>
</head>
<body>
  <div class="card">
    <span class="badge">Koneksi MySQL Diperlukan</span>
    <h1>Database PT Mandiri Reksa Transindo Belum Terhubung</h1>
    <p>Aplikasi sudah siap, namun koneksi ke server MySQL gagal. Pastikan layanan <strong>MySQL</strong> di XAMPP Control Panel sedang berjalan.</p>
    <div class="err">{$safeError}</div>
    <ol>
      <li>Buka <strong>XAMPP Control Panel</strong> dan klik <strong>Start</strong> pada <strong>Apache</strong> &amp; <strong>MySQL</strong>.</li>
      <li>Periksa kredensial di <code>config/config.php</code> (default: host <code>127.0.0.1</code>, user <code>root</code>, password kosong).</li>
      <li>Database <code>mandiri_reksa_db</code> akan dibuat otomatis saat koneksi berhasil, atau Anda dapat mengimpor <code>database/mandiri_reksa.sql</code> di phpMyAdmin.</li>
    </ol>
    <a href="" class="btn">Coba Hubungkan Lagi</a>
  </div>
</body>
</html>
HTML;
    exit;
}
