<?php
/**
 * LisEdu - Common Header & Topbar Component
 */

require_once __DIR__ . '/auth_check.php';

$user = current_user();
$pageTitle = $pageTitle ?? 'Dashboard';
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($pageTitle) ?> - LisEdu LMS</title>
  <!-- Google Fonts: Poppins -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
  <!-- Bootstrap 5 CSS -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <!-- Bootstrap Icons -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
  <!-- Chart.js for Dashboards -->
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
  <!-- LisEdu Custom Glassmorphism Styles -->
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
</head>
<body>

  <!-- Render Role-Based Sidebar -->
  <?php require_once __DIR__ . '/sidebar.php'; ?>

  <!-- Main Content Wrapper -->
  <div class="main-wrapper">
    <!-- Top Sticky Navbar -->
    <header class="top-navbar">
      <div class="d-flex align-items-center gap-3">
        <!-- Mobile Sidebar Toggle -->
        <button class="btn btn-sm btn-lisedu-soft d-lg-none" id="sidebar-toggle" style="padding: 6px 10px;">
          <i class="bi bi-list fs-5"></i>
        </button>

        <div>
          <h5 class="fw-bold mb-0" style="color: var(--text-main); letter-spacing: -0.3px;"><?= e($pageTitle) ?></h5>
          <span class="text-muted small d-none d-md-inline" style="font-size: 0.78rem;">
            Semester Ganjil 2024/2025 &bull; LisEdu Academic Platform
          </span>
        </div>
      </div>

      <!-- Right Topbar Controls -->
      <div class="d-flex align-items-center gap-3">
        <!-- Notifications Bell -->
        <div class="dropdown">
          <button class="btn btn-lisedu-soft position-relative" type="button" data-bs-toggle="dropdown" aria-expanded="false" style="width: 42px; height: 42px; padding: 0; border-radius: 50%;">
            <i class="bi bi-bell"></i>
            <span class="position-absolute top-0 start-100 translate-middle p-1 bg-danger border border-light rounded-circle" style="transform: translate(-10px, 10px) !important;"></span>
          </button>
          <ul class="dropdown-menu dropdown-menu-end glass-card p-2 border-0 shadow-lg" style="width: 290px;">
            <li class="p-2 border-bottom"><span class="small fw-bold text-muted">Notifikasi Sistem</span></li>
            <li class="p-2 small text-muted">
              <i class="bi bi-info-circle text-primary me-1"></i> Selamat datang di LisEdu LMS!
            </li>
            <li class="p-2 small text-muted">
              <i class="bi bi-calendar-check text-success me-1"></i> Perkuliahan Semester 4 Aktif.
            </li>
          </ul>
        </div>

        <!-- User Avatar & Dropdown -->
        <div class="dropdown">
          <button class="btn p-0 d-flex align-items-center gap-2 border-0" type="button" data-bs-toggle="dropdown" aria-expanded="false">
            <div style="position: relative;">
              <div style="width: 42px; height: 42px; border-radius: 50%; background: linear-gradient(135deg, #d84b80, #b83265); color: #fff; display: flex; align-items: center; justify-content: center; font-weight: 600; font-size: 0.95rem; box-shadow: 0 4px 10px rgba(184, 50, 101, 0.2);">
                <?= strtoupper(substr($user['nama_lengkap'], 0, 1)) ?>
              </div>
              <span class="position-absolute bottom-0 end-0 p-1 bg-success border border-white rounded-circle" style="width: 10px; height: 10px;"></span>
            </div>
            <div class="d-none d-sm-block text-start" style="line-height: 1.2;">
              <div class="small fw-bold text-truncate" style="max-width: 140px; color: #2d1e26;"><?= e($user['nama_lengkap']) ?></div>
              <span class="badge" style="background: #fce7f0; color: #b83265; font-size: 0.68rem; padding: 2px 6px;"><?= ucfirst($user['role']) ?></span>
            </div>
          </button>
          <ul class="dropdown-menu dropdown-menu-end glass-card p-2 border-0 shadow-lg mt-2">
            <li>
              <a class="dropdown-item rounded-3 small py-2" href="<?= BASE_URL ?>/<?= $user['role'] ?>/profil.php">
                <i class="bi bi-person me-2 text-muted"></i> Profil Saya
              </a>
            </li>
            <li><hr class="dropdown-divider my-1"></li>
            <li>
              <a class="dropdown-item rounded-3 small py-2 text-danger" href="<?= BASE_URL ?>/logout.php">
                <i class="bi bi-box-arrow-right me-2"></i> Keluar
              </a>
            </li>
          </ul>
        </div>
      </div>
    </header>

    <!-- Body Container -->
    <main class="content-body">
      <?= render_flash() ?>

