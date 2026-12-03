<?php
/**
 * LisEdu - Learning Management System
 * Database Configuration & Core System Helpers
 */

// Tahan output agar header() tetap bisa dikirim setelah HTML dicetak.
ob_start();

if (session_status() === PHP_SESSION_NONE) {
    // Set secure session cookie parameters if supported
    ini_set('session.cookie_httponly', 1);
    ini_set('session.use_only_cookies', 1);
    session_start();
}

// Database Credentials (Default XAMPP)
define('DB_HOST', 'localhost');
define('DB_PORT', '3306');
define('DB_NAME', 'lisedu_db');
define('DB_USER', 'root');
define('DB_PASS', '');

// Base URL detection
$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' || (isset($_SERVER['SERVER_PORT']) && $_SERVER['SERVER_PORT'] == 443)) ? "https://" : "http://";
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';
$scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME']));
$basePath = preg_replace('#/(admin|dosen|mahasiswa|includes|config|database|uploads)(/.*)?$#i', '', $scriptDir);
$basePath = rtrim($basePath, '/');
define('BASE_URL', $protocol . $host . $basePath);

/**
 * Redirect aman: tetap berjalan walau output HTML sudah terkirim.
 */
function redirect($url) {
    if (!headers_sent()) {
        header("Location: " . $url);
    } else {
        $u = htmlspecialchars($url, ENT_QUOTES, 'UTF-8');
        echo "<meta http-equiv='refresh' content='0;url={$u}'>";
        echo "<script>window.location.replace(" . json_encode($url) . ");</script>";
    }
    exit();
}

/**
 * Get PDO Database Connection
 * @return PDO|null
 */
function db() {
    static $pdo = null;
    if ($pdo === null) {
        try {
            $dsn = "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME . ";charset=utf8mb4";
            $options = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ];
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            // Display clean friendly error if database not yet migrated
            $errorMsg = htmlspecialchars($e->getMessage());
            die("
            <div style='font-family: Poppins, -apple-system, sans-serif; max-width: 650px; margin: 60px auto; padding: 32px; background: #fff5f8; border: 1px solid #f8c9dc; border-radius: 20px; box-shadow: 0 10px 30px rgba(184,50,101,0.08); text-align: center; color: #2d1e26;'>
                <div style='display:inline-block; width:64px; height:64px; line-height:64px; border-radius:50%; background:#fce7f0; color:#b83265; font-size:32px; margin-bottom:16px;'>⚠️</div>
                <h2 style='margin:0 0 10px; color:#b83265;'>Koneksi Database LisEdu Terkendala</h2>
                <p style='color:#7a6b74; font-size:14px; line-height:1.6;'>Sistem belum dapat terhubung ke database <strong>" . DB_NAME . "</strong> pada MySQL XAMPP.</p>
                <div style='text-align:left; background:#ffffff; border-radius:12px; padding:16px 20px; margin:20px 0; font-size:13px; color:#555;'>
                    <strong>Langkah Mudah Mengatasi:</strong>
                    <ol style='margin:8px 0 0; padding-left:20px;'>
                        <li>Buka aplikasi <strong>XAMPP Control Panel</strong>.</li>
                        <li>Pastikan modul <strong>Apache</strong> dan <strong>MySQL</strong> berstatus <strong>Start</strong> (berwarna hijau).</li>
                        <li>Buka browser ke <a href='http://localhost/phpmyadmin' target='_blank' style='color:#b83265; font-weight:600;'>http://localhost/phpmyadmin</a>.</li>
                        <li>Buat database baru bernama <code>lisedu_db</code> lalu impor file <code>database/lisedu_db.sql</code>.</li>
                    </ol>
                </div>
                <p style='font-size:12px; color:#a08d98; margin:0;'>Pesan Teknis: $errorMsg</p>
            </div>
            ");
        }
    }
    return $pdo;
}

/**
 * Execute a query with prepared statement
 */
function query($sql, $params = []) {
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt;
}

/**
 * Fetch a single row
 */
function fetchOne($sql, $params = []) {
    return query($sql, $params)->fetch();
}

/**
 * Fetch all matching rows
 */
function fetchAll($sql, $params = []) {
    return query($sql, $params)->fetchAll();
}

/**
 * Execute INSERT, UPDATE, DELETE query
 */
function execute($sql, $params = []) {
    $stmt = db()->prepare($sql);
    return $stmt->execute($params);
}

/**
 * Get Last Insert ID
 */
function lastInsertId() {
    return db()->lastInsertId();
}

/**
 * Generate or get CSRF Token
 */
function csrf_token() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Validate CSRF Token
 */
function validate_csrf($token = null) {
    if ($token === null) {
        $token = $_POST['csrf_token'] ?? '';
    }
    return !empty($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Sanitize Output String
 */
function e($string) {
    return htmlspecialchars((string)$string, ENT_QUOTES, 'UTF-8');
}

/**
 * Set Flash Message
 */
function set_flash($type, $message) {
    $_SESSION['flash_message'] = [
        'type'    => $type, // 'success', 'danger', 'warning', 'info'
        'message' => $message
    ];
}

/**
 * Render Flash Message HTML
 */
function render_flash() {
    if (isset($_SESSION['flash_message'])) {
        $flash = $_SESSION['flash_message'];
        unset($_SESSION['flash_message']);
        $type = $flash['type'] === 'danger' ? 'danger' : ($flash['type'] === 'success' ? 'success' : 'info');
        $icon = $type === 'success' ? 'bi-check-circle-fill' : ($type === 'danger' ? 'bi-exclamation-triangle-fill' : 'bi-info-circle-fill');
        return "
        <div class='alert alert-{$type} alert-dismissible fade show d-flex align-items-center' role='alert' style='border-radius: 16px; border:none; backdrop-filter: blur(10px); margin-bottom: 20px;'>
            <i class='bi {$icon} me-2 fs-5'></i>
            <div>" . e($flash['message']) . "</div>
            <button type='button' class='btn-close' data-bs-dismiss='alert' aria-label='Close'></button>
        </div>";
    }
    return '';
}

/**
 * Format Date to Indonesian
 */
function format_indo_date($dateStr) {
    if (!$dateStr) return '-';
    $time = strtotime($dateStr);
    $bulan = [
        1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
    ];
    $day = date('d', $time);
    $month = $bulan[(int)date('m', $time)];
    $year = date('Y', $time);
    return "$day $month $year";
}

