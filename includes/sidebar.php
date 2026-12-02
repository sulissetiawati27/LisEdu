<?php
/**
 * LisEdu - Dynamic Role Sidebar Component
 * Sesuai Desain Google Stitch (dashboard admin.png)
 */

$user = current_user() ?: [
    'nama_lengkap' => $_SESSION['nama_lengkap'] ?? 'Pengguna',
    'role' => $_SESSION['role'] ?? 'admin',
    'foto' => $_SESSION['foto'] ?? 'default-avatar.png'
];

$role = $user['role'];
$activeMenu = $activeMenu ?? 'dashboard';
?>

<!-- Overlay for Mobile Drawer -->
<div id="sidebar-overlay" class="d-none position-fixed top-0 start-0 w-100 h-100" style="background: rgba(45,30,38,0.4); backdrop-filter: blur(4px); z-index: 1035;"></div>

<!-- Sidebar Container -->
<aside class="sidebar-container" id="app-sidebar">
  <!-- Sidebar Header -->
  <div class="sidebar-header d-flex align-items-center justify-content-between">
    <div class="d-flex align-items-center gap-2">
      <img src="<?= BASE_URL ?>/assets/images/logo.svg" alt="LisEdu" width="38" height="38" style="border-radius: 10px;">
      <span class="fs-4 fw-bold" style="color: var(--text-main); letter-spacing: -0.5px;">LisEdu</span>
    </div>
    <!-- Close Button (Mobile) -->
    <button type="button" class="btn btn-sm text-muted d-lg-none" id="sidebar-close" style="font-size: 1.3rem;">
      <i class="bi bi-x-lg"></i>
    </button>
  </div>

  <!-- User Profile Quick Card -->
  <div class="p-3">
    <div class="p-3 rounded-4" style="background: rgba(255, 255, 255, 0.9); border: 1px solid var(--border-light); box-shadow: 0 4px 15px rgba(184, 50, 101, 0.04);">
      <div class="d-flex align-items-center justify-content-between mb-2">
        <span class="badge" style="background: #fce7f0; color: #b83265; font-weight: 600; border-radius: 8px; font-size: 0.72rem;">
          <?= ucfirst($role) ?> Aktif
        </span>
        <a href="<?= BASE_URL ?>/logout.php" class="small fw-semibold text-decoration-none d-flex align-items-center gap-1" style="color: #b83265; font-size: 0.78rem;">
          <i class="bi bi-box-arrow-right"></i> Keluar
        </a>
      </div>

      <div class="d-flex align-items-center gap-2 mt-1">
        <div style="width: 42px; height: 42px; border-radius: 50%; background: linear-gradient(135deg, #d84b80, #b83265); color: #fff; display: flex; align-items: center; justify-content: center; font-size: 1.2rem; flex-shrink: 0; box-shadow: 0 4px 10px rgba(184, 50, 101, 0.2);">
          <?php if ($role === 'admin'): ?>
            <i class="bi bi-shield-lock-fill"></i>
          <?php elseif ($role === 'dosen'): ?>
            <i class="bi bi-person-video3"></i>
          <?php else: ?>
            <i class="bi bi-mortarboard-fill"></i>
          <?php endif; ?>
        </div>
        <div style="min-width: 0;">
          <div class="fw-bold text-truncate" style="font-size: 0.88rem; color: #2d1e26;">
            <?= e($user['nama_lengkap']) ?>
          </div>
          <div class="text-muted small text-truncate" style="font-size: 0.75rem;">
            <?php 
              if ($role === 'admin') echo 'Administrator Sistem';
              elseif ($role === 'dosen') echo e($user['profile']['nidn'] ?? 'Dosen Pengajar');
              else echo 'NIM: ' . e($user['profile']['nim'] ?? '2024010488');
            ?>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Sidebar Menu Items -->
  <div class="sidebar-menu">
    <?php if ($role === 'admin'): ?>
      <div class="sidebar-menu-title">MENU ADMIN</div>
      <a href="<?= BASE_URL ?>/admin/dashboard.php" class="sidebar-link <?= $activeMenu === 'dashboard' ? 'active' : '' ?>">
        <i class="bi bi-grid-fill"></i>
        <span>Dashboard</span>
      </a>
      <a href="<?= BASE_URL ?>/admin/mahasiswa.php" class="sidebar-link <?= $activeMenu === 'mahasiswa' ? 'active' : '' ?>">
        <i class="bi bi-mortarboard-fill"></i>
        <span>Data Mahasiswa</span>
      </a>
      <a href="<?= BASE_URL ?>/admin/dosen.php" class="sidebar-link <?= $activeMenu === 'dosen' ? 'active' : '' ?>">
        <i class="bi bi-person-badge-fill"></i>
        <span>Data Dosen</span>
      </a>
      <a href="<?= BASE_URL ?>/admin/mata_kuliah.php" class="sidebar-link <?= $activeMenu === 'mata_kuliah' ? 'active' : '' ?>">
        <i class="bi bi-book-half"></i>
        <span>Data Mata Kuliah</span>
      </a>
      <a href="<?= BASE_URL ?>/admin/kelas.php" class="sidebar-link <?= $activeMenu === 'kelas' ? 'active' : '' ?>">
        <i class="bi bi-door-open-fill"></i>
        <span>Data Kelas</span>
      </a>
      <a href="<?= BASE_URL ?>/admin/kategori.php" class="sidebar-link <?= $activeMenu === 'kategori' ? 'active' : '' ?>">
        <i class="bi bi-collection-fill"></i>
        <span>Data Kategori</span>
      </a>
      <a href="<?= BASE_URL ?>/admin/riwayat_akademik.php" class="sidebar-link <?= $activeMenu === 'riwayat_akademik' ? 'active' : '' ?>">
        <i class="bi bi-journal-bookmark-fill"></i>
        <span>Riwayat Akademik Mahasiswa</span>
      </a>
      <a href="<?= BASE_URL ?>/admin/manajemen_kelas.php" class="sidebar-link <?= $activeMenu === 'manajemen_kelas' ? 'active' : '' ?>">
        <i class="bi bi-sliders"></i>
        <span>Manajemen Kelas</span>
      </a>
      <a href="<?= BASE_URL ?>/admin/pengguna.php" class="sidebar-link <?= $activeMenu === 'pengguna' ? 'active' : '' ?>">
        <i class="bi bi-people-fill"></i>
        <span>Manajemen Pengguna</span>
      </a>
      <a href="<?= BASE_URL ?>/admin/pengaturan.php" class="sidebar-link <?= $activeMenu === 'pengaturan' ? 'active' : '' ?>">
        <i class="bi bi-gear-fill"></i>
        <span>Pengaturan</span>
      </a>

    <?php elseif ($role === 'dosen'): ?>
      <div class="sidebar-menu-title">MENU DOSEN</div>
      <a href="<?= BASE_URL ?>/dosen/dashboard.php" class="sidebar-link <?= $activeMenu === 'dashboard' ? 'active' : '' ?>">
        <i class="bi bi-grid-fill"></i>
        <span>Dashboard</span>
      </a>
      <a href="<?= BASE_URL ?>/dosen/mata_kuliah.php" class="sidebar-link <?= $activeMenu === 'mata_kuliah' ? 'active' : '' ?>">
        <i class="bi bi-book-half"></i>
        <span>Mata Kuliah Saya</span>
      </a>
      <a href="<?= BASE_URL ?>/dosen/kelas.php" class="sidebar-link <?= $activeMenu === 'kelas' ? 'active' : '' ?>">
        <i class="bi bi-door-open-fill"></i>
        <span>Kelas yang Diampu</span>
      </a>
      <a href="<?= BASE_URL ?>/dosen/mahasiswa.php" class="sidebar-link <?= $activeMenu === 'mahasiswa' ? 'active' : '' ?>">
        <i class="bi bi-people-fill"></i>
        <span>Data Mahasiswa</span>
      </a>
      <a href="<?= BASE_URL ?>/dosen/materi.php" class="sidebar-link <?= $activeMenu === 'materi' ? 'active' : '' ?>">
        <i class="bi bi-folder-fill"></i>
        <span>Materi Pembelajaran</span>
      </a>
      <a href="<?= BASE_URL ?>/dosen/aktivitas.php" class="sidebar-link <?= $activeMenu === 'aktivitas' ? 'active' : '' ?>">
        <i class="bi bi-clipboard-check-fill"></i>
        <span>Aktivitas Pembelajaran</span>
      </a>
      <a href="<?= BASE_URL ?>/dosen/profil.php" class="sidebar-link <?= $activeMenu === 'profil' ? 'active' : '' ?>">
        <i class="bi bi-person-circle"></i>
        <span>Profil Saya</span>
      </a>

    <?php else: ?>
      <div class="sidebar-menu-title">MENU MAHASISWA</div>
      <a href="<?= BASE_URL ?>/mahasiswa/dashboard.php" class="sidebar-link <?= $activeMenu === 'dashboard' ? 'active' : '' ?>">
        <i class="bi bi-grid-fill"></i>
        <span>Dashboard</span>
      </a>
      <a href="<?= BASE_URL ?>/mahasiswa/mata_kuliah.php" class="sidebar-link <?= $activeMenu === 'mata_kuliah' ? 'active' : '' ?>">
        <i class="bi bi-book-half"></i>
        <span>Mata Kuliah Saya</span>
      </a>
      <a href="<?= BASE_URL ?>/mahasiswa/kelas.php" class="sidebar-link <?= $activeMenu === 'kelas' ? 'active' : '' ?>">
        <i class="bi bi-door-open-fill"></i>
        <span>Kelas Saya</span>
      </a>
      <a href="<?= BASE_URL ?>/mahasiswa/materi.php" class="sidebar-link <?= $activeMenu === 'materi' ? 'active' : '' ?>">
        <i class="bi bi-folder-fill"></i>
        <span>Materi Pembelajaran</span>
      </a>
      <a href="<?= BASE_URL ?>/mahasiswa/riwayat.php" class="sidebar-link <?= $activeMenu === 'riwayat' ? 'active' : '' ?>">
        <i class="bi bi-journal-bookmark-fill"></i>
        <span>Riwayat Akademik</span>
      </a>
      <a href="<?= BASE_URL ?>/mahasiswa/profil.php" class="sidebar-link <?= $activeMenu === 'profil' ? 'active' : '' ?>">
        <i class="bi bi-person-circle"></i>
        <span>Profil Saya</span>
      </a>
    <?php endif; ?>
  </div>

  <!-- Sidebar Footer Action (From Stitch Design) -->
  <div class="sidebar-footer">
    <div class="d-flex align-items-center gap-2">
      <a href="<?= BASE_URL ?>/<?= $role ?>/profil.php" class="btn btn-lisedu-soft flex-grow-1" style="border-radius: 12px; font-size: 0.82rem; padding: 10px;">
        <i class="bi bi-person-circle"></i>
        <span>Profil <?= ucfirst($role) ?></span>
      </a>
      <a href="<?= BASE_URL ?>/logout.php" class="btn btn-lisedu-soft" style="width: 40px; height: 40px; padding: 0; display: flex; align-items: center; justify-content: center; border-radius: 12px;" title="Keluar">
        <i class="bi bi-box-arrow-right"></i>
      </a>
    </div>
  </div>
</aside>

