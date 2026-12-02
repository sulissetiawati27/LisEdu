<?php
/**
 * LisEdu - Modern Glassmorphism Login Page
 * Sesuai Desain Google Stitch (login.png)
 */

require_once __DIR__ . '/config/database.php';

// If already logged in, redirect to respective dashboard
if (isset($_SESSION['user_id']) && isset($_SESSION['role'])) {
    if ($_SESSION['role'] === 'admin') {
        header("Location: " . BASE_URL . "/admin/dashboard.php");
        exit();
    } elseif ($_SESSION['role'] === 'dosen') {
        header("Location: " . BASE_URL . "/dosen/dashboard.php");
        exit();
    } elseif ($_SESSION['role'] === 'mahasiswa') {
        header("Location: " . BASE_URL . "/mahasiswa/dashboard.php");
        exit();
    }
}

$error = '';
$success = '';

// Check URL parameters for messages
if (isset($_GET['logout'])) {
    $success = 'Anda telah berhasil keluar dari sistem LisEdu.';
} elseif (isset($_GET['msg']) && $_GET['msg'] === 'silakan_login') {
    $error = 'Silakan masuk terlebih dahulu untuk mengakses sistem.';
}

// Process POST Login
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validate_csrf()) {
        $error = 'Sesi form kedaluwarsa. Silakan muat ulang halaman.';
    } else {
        $identifier   = trim($_POST['identifier'] ?? '');
        $password     = $_POST['password'] ?? '';
        $selectedRole = trim($_POST['role'] ?? '');
        $remember     = isset($_POST['remember']);

        if (empty($identifier) || empty($password)) {
            $error = 'Email/NIM/Username dan Kata Sandi wajib diisi.';
        } else {
            // Find user by email, username, NIM (mahasiswa), or NIDN (dosen)
            $sql = "
                SELECT u.*, m.nim, d.nidn 
                FROM users u
                LEFT JOIN mahasiswa m ON m.user_id = u.id
                LEFT JOIN dosen d ON d.user_id = u.id
                WHERE u.email = ? OR u.username = ? OR m.nim = ? OR d.nidn = ?
                LIMIT 1
            ";
            $user = fetchOne($sql, [$identifier, $identifier, $identifier, $identifier]);

            if (!$user) {
                $error = 'Akun tidak ditemukan. Periksa kembali email, NIM, atau username Anda.';
            } else {
                // Verify Role if user explicitly chose one
                if (!empty($selectedRole) && $selectedRole !== 'all' && $user['role'] !== $selectedRole) {
                    $error = "Akun terdaftar sebagai role " . ucfirst($user['role']) . ", bukan " . ucfirst($selectedRole) . ".";
                } else {
                    // Password verification (supports bcrypt and fallback plain)
                    $passOk = password_verify($password, $user['password']) || ($user['password'] === $password);

                    if (!$passOk) {
                        $error = 'Kata sandi yang Anda masukkan salah.';
                    } else {
                        // Upgrade hash if necessary
                        if ($user['password'] === $password || password_needs_rehash($user['password'], PASSWORD_DEFAULT)) {
                            $newHash = password_hash($password, PASSWORD_DEFAULT);
                            execute("UPDATE users SET password = ? WHERE id = ?", [$newHash, $user['id']]);
                        }

                        // Regenerate session id
                        session_regenerate_id(true);

                        $_SESSION['user_id']      = $user['id'];
                        $_SESSION['username']     = $user['username'];
                        $_SESSION['email']        = $user['email'];
                        $_SESSION['role']         = $user['role'];
                        $_SESSION['nama_lengkap'] = $user['nama_lengkap'];
                        $_SESSION['foto']         = $user['foto'] ?: 'default-avatar.png';

                        // Set remember cookie if requested
                        if ($remember) {
                            $token = bin2hex(random_bytes(32));
                            execute("UPDATE users SET remember_token = ? WHERE id = ?", [$token, $user['id']]);
                            setcookie('lisedu_remember', $token, time() + (86400 * 30), "/", "", false, true);
                        }

                        // Redirect to role dashboard
                        if ($user['role'] === 'admin') {
                            header("Location: " . BASE_URL . "/admin/dashboard.php");
                        } elseif ($user['role'] === 'dosen') {
                            header("Location: " . BASE_URL . "/dosen/dashboard.php");
                        } else {
                            header("Location: " . BASE_URL . "/mahasiswa/dashboard.php");
                        }
                        exit();
                    }
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Masuk - LisEdu Learning Management System</title>
  <!-- Google Fonts: Poppins -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
  <!-- Bootstrap 5 CSS -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <!-- Bootstrap Icons -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
  <!-- Custom Glassmorphism Styles -->
  <link rel="stylesheet" href="assets/css/style.css">
  <style>
    body {
      min-height: 100vh;
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 30px 16px;
      background: radial-gradient(circle at 50% 20%, #fdeff5 0%, #fae6ef 45%, #f2e9f8 100%);
    }

    .login-container {
      width: 100%;
      max-width: 440px;
      margin: 0 auto;
    }

    .brand-glow {
      position: relative;
      display: inline-block;
      margin-bottom: 12px;
    }

    .brand-glow::after {
      content: '';
      position: absolute;
      top: 50%;
      left: 50%;
      transform: translate(-50%, -50%);
      width: 90px;
      height: 90px;
      background: rgba(216, 75, 128, 0.22);
      border-radius: 50%;
      filter: blur(20px);
      z-index: 0;
    }

    .brand-glow img, .brand-glow svg {
      position: relative;
      z-index: 1;
      border-radius: 20px;
    }

    .demo-pill-btn {
      background: #ffffff;
      border: 1px solid rgba(240, 215, 226, 0.8);
      border-radius: 14px;
      padding: 10px 14px;
      display: flex;
      align-items: center;
      justify-content: space-between;
      width: 100%;
      margin-bottom: 8px;
      cursor: pointer;
      transition: var(--transition);
      text-decoration: none;
      color: var(--text-main);
    }

    .demo-pill-btn:hover {
      background: #fdf2f6;
      border-color: var(--primary-pink);
      transform: translateY(-1px);
    }
  </style>
</head>
<body>

  <div class="login-container">
    <!-- Header Branding -->
    <div class="text-center mb-4">
      <div class="brand-glow">
        <img src="assets/images/logo.svg" alt="LisEdu Logo" width="68" height="68">
      </div>
      <h3 class="fw-bold mb-1" style="color: #2d1e26; letter-spacing: -0.5px;">LisEdu LMS</h3>
      <p class="text-muted small mb-0" style="font-size: 0.85rem;">Sistem Informasi & Pembelajaran Akademik Terpadu</p>
    </div>

    <!-- Alert Notifications -->
    <?php if (!empty($error)): ?>
      <div class="alert alert-danger d-flex align-items-center" role="alert" style="border-radius: 16px; border:none; background: #fee2e2; color: #991b1b; font-size: 0.88rem;">
        <i class="bi bi-exclamation-circle-fill me-2 fs-5"></i>
        <div><?= e($error) ?></div>
      </div>
    <?php endif; ?>

    <?php if (!empty($success)): ?>
      <div class="alert alert-success d-flex align-items-center" role="alert" style="border-radius: 16px; border:none; background: #dcfce7; color: #166534; font-size: 0.88rem;">
        <i class="bi bi-check-circle-fill me-2 fs-5"></i>
        <div><?= e($success) ?></div>
      </div>
    <?php endif; ?>

    <!-- Main Glassmorphism Form Card -->
    <div class="glass-card p-4 p-sm-4 mb-3">
      <form action="login.php" method="POST" autocomplete="off">
        <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">

        <!-- Username / Email / NIM -->
        <div class="mb-3">
          <div class="input-icon-group">
            <i class="bi bi-person input-icon-left"></i>
            <input 
              type="text" 
              name="identifier" 
              id="login-username" 
              class="form-control form-control-lisedu" 
              placeholder="nama@univ.ac.id atau NIM" 
              value="<?= e($_POST['identifier'] ?? '') ?>"
              required
            >
          </div>
        </div>

        <!-- Password -->
        <div class="mb-3">
          <div class="d-flex justify-content-between align-items-center mb-1">
            <label class="form-label small fw-medium text-muted mb-0" for="login-password">Kata Sandi</label>
          </div>
          <div class="input-icon-group">
            <i class="bi bi-lock input-icon-left"></i>
            <input 
              type="password" 
              name="password" 
              id="login-password" 
              class="form-control form-control-lisedu" 
              placeholder="Masukkan kata sandi" 
              required
            >
            <button type="button" class="password-toggle-btn" data-target="login-password" title="Tampilkan sandi">
              <i class="bi bi-eye-slash"></i>
            </button>
          </div>
        </div>

        <!-- Role Selector Option -->
        <div class="mb-3">
          <label class="form-label small fw-medium text-muted mb-1" for="login-role">Masuk Sebagai (Role)</label>
          <div class="input-icon-group">
            <i class="bi bi-shield-check input-icon-left"></i>
            <select name="role" id="login-role" class="form-select form-control-lisedu" style="padding-left: 46px;">
              <option value="all">Deteksi Otomatis Sesuai Akun</option>
              <option value="admin">Administrator (Admin)</option>
              <option value="dosen">Dosen Pengajar</option>
              <option value="mahasiswa">Mahasiswa</option>
            </select>
          </div>
        </div>

        <!-- Remember Me & Forgot Password -->
        <div class="d-flex justify-content-between align-items-center mb-4 mt-2">
          <div class="form-check">
            <input class="form-check-input" type="checkbox" name="remember" id="rememberMe" style="border-color: #d84b80; accent-color: var(--primary-pink);">
            <label class="form-check-label small text-muted" for="rememberMe">Ingat saya</label>
          </div>
          <a href="#" onclick="alert('Untuk mereset kata sandi, hubungi Administrator Akademik di support@lisedu.ac.id'); return false;" class="small fw-semibold text-decoration-none" style="color: var(--primary-pink); font-size: 0.82rem;">
            Lupa Password?
          </a>
        </div>

        <!-- Submit Button -->
        <button type="submit" class="btn btn-lisedu w-100 py-3 fs-6">
          <span>Masuk ke Sistem LisEdu</span>
          <i class="bi bi-arrow-right"></i>
        </button>
      </form>
    </div>

    <!-- Quick Demo Credentials Card (From Stitch Design) -->
    <div class="glass-card p-3 mb-4" style="background: rgba(255, 255, 255, 0.7);">
      <div class="d-flex justify-content-between align-items-center mb-2">
        <div class="d-flex align-items-center gap-2">
          <i class="bi bi-shield-lock" style="color: var(--primary-pink);"></i>
          <span class="small fw-bold" style="color: #2d1e26;">Akses Uji Coba Cepat (Demo)</span>
        </div>
        <span class="badge" style="background: #fce7f0; color: var(--primary-pink); font-size: 0.72rem; border-radius: 8px;">Tap untuk isi</span>
      </div>
      <p class="text-muted small mb-2" style="font-size: 0.8rem;">Pilih profil kredensial demo untuk mengisi formulir langsung:</p>

      <!-- Admin Demo -->
      <div class="demo-pill-btn" data-user="admin@lisedu.ac.id" data-pass="password123" data-role="admin">
        <div class="d-flex align-items-center gap-2">
          <span class="badge" style="background: #fce7f0; color: #b83265; font-weight: 600;">Admin</span>
          <span class="small text-muted font-monospace">admin@lisedu.ac.id</span>
        </div>
        <i class="bi bi-box-arrow-in-down-right" style="color: #b83265;"></i>
      </div>

      <!-- Dosen Demo -->
      <div class="demo-pill-btn" data-user="dr.sarah@lisedu.ac.id" data-pass="password123" data-role="dosen">
        <div class="d-flex align-items-center gap-2">
          <span class="badge" style="background: #fce7f0; color: #b83265; font-weight: 600;">Dosen</span>
          <span class="small text-muted font-monospace">dr.sarah@lisedu.ac.id</span>
        </div>
        <i class="bi bi-box-arrow-in-down-right" style="color: #b83265;"></i>
      </div>

      <!-- Mahasiswa Demo -->
      <div class="demo-pill-btn" data-user="2024010488" data-pass="password123" data-role="mahasiswa">
        <div class="d-flex align-items-center gap-2">
          <span class="badge" style="background: #ede9fe; color: #6d28d9; font-weight: 600;">Mhs</span>
          <span class="small text-muted font-monospace">NIM: 2024010488</span>
        </div>
        <i class="bi bi-box-arrow-in-down-right" style="color: #6d28d9;"></i>
      </div>
    </div>

    <!-- Trust Security & Copyright Footer -->
    <div class="text-center text-muted small" style="font-size: 0.78rem;">
      <div class="d-flex align-items-center justify-content-center gap-1 mb-1">
        <i class="bi bi-lock-fill" style="color: #a82d5a;"></i>
        <span>Keamanan Terenkripsi SSL 256-bit</span>
      </div>
      <div>&copy; 2025 LisEdu Platform. Seluruh Hak Cipta Dilindungi.</div>
    </div>
  </div>

  <!-- Bootstrap & App Scripts -->
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
  <script src="assets/js/app.js"></script>
</body>
</html>

