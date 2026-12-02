<?php
/**
 * LisEdu - Common Footer & Mobile Bottom Navigation Component
 */

$userRole = $_SESSION['role'] ?? 'admin';
$activeMenu = $activeMenu ?? 'dashboard';
?>
    </main>

    <!-- Desktop Sub-footer -->
    <footer class="px-4 py-3 text-center text-muted small border-top" style="background: rgba(255, 255, 255, 0.4); border-color: var(--border-light) !important; font-size: 0.78rem;">
      <div class="d-flex flex-column flex-sm-row justify-content-between align-items-center gap-2">
        <div>&copy; 2025 <strong>LisEdu LMS</strong>. Sistem Informasi & Pembelajaran Akademik Terpadu.</div>
        <div class="d-flex align-items-center gap-3">
          <span class="d-flex align-items-center gap-1 text-muted">
            <i class="bi bi-shield-check text-success"></i> Keamanan SSL Terproteksi
          </span>
          <span class="text-muted">&bull; Versi 1.0.0</span>
        </div>
      </div>
    </footer>
  </div>

  <!-- Mobile Bottom Navigation Bar (Sesuai Desain Mobile Stitch) -->
  <nav class="mobile-bottom-nav d-lg-none">
    <?php if ($userRole === 'admin'): ?>
      <a href="<?= BASE_URL ?>/admin/dashboard.php" class="nav-item <?= $activeMenu === 'dashboard' ? 'active' : '' ?>">
        <i class="bi bi-grid-fill"></i>
        <span>Dashboard</span>
      </a>
      <a href="<?= BASE_URL ?>/admin/mahasiswa.php" class="nav-item <?= $activeMenu === 'mahasiswa' ? 'active' : '' ?>">
        <i class="bi bi-mortarboard-fill"></i>
        <span>Mahasiswa</span>
      </a>
      <a href="<?= BASE_URL ?>/admin/kelas.php" class="nav-item <?= $activeMenu === 'kelas' ? 'active' : '' ?>">
        <i class="bi bi-door-open-fill"></i>
        <span>Kelas</span>
      </a>
      <a href="<?= BASE_URL ?>/admin/pengaturan.php" class="nav-item <?= $activeMenu === 'pengaturan' ? 'active' : '' ?>">
        <i class="bi bi-gear-fill"></i>
        <span>Pengaturan</span>
      </a>

    <?php elseif ($userRole === 'dosen'): ?>
      <a href="<?= BASE_URL ?>/dosen/dashboard.php" class="nav-item <?= $activeMenu === 'dashboard' ? 'active' : '' ?>">
        <i class="bi bi-grid-fill"></i>
        <span>Beranda</span>
      </a>
      <a href="<?= BASE_URL ?>/dosen/kelas.php" class="nav-item <?= $activeMenu === 'kelas' ? 'active' : '' ?>">
        <i class="bi bi-door-open-fill"></i>
        <span>Kelas Saya</span>
      </a>
      <!-- Floating Action Button: Unggah Materi -->
      <a href="<?= BASE_URL ?>/dosen/materi.php?action=tambah" class="mobile-fab-center text-decoration-none">
        <i class="bi bi-plus-lg"></i>
      </a>
      <a href="<?= BASE_URL ?>/dosen/aktivitas.php" class="nav-item <?= $activeMenu === 'aktivitas' ? 'active' : '' ?>">
        <i class="bi bi-clipboard-check-fill"></i>
        <span>Aktivitas</span>
      </a>
      <a href="<?= BASE_URL ?>/dosen/profil.php" class="nav-item <?= $activeMenu === 'profil' ? 'active' : '' ?>">
        <i class="bi bi-person-circle"></i>
        <span>Profil</span>
      </a>

    <?php else: ?>
      <a href="<?= BASE_URL ?>/mahasiswa/dashboard.php" class="nav-item <?= $activeMenu === 'dashboard' ? 'active' : '' ?>">
        <i class="bi bi-grid-fill"></i>
        <span>Dashboard</span>
      </a>
      <a href="<?= BASE_URL ?>/mahasiswa/kelas.php" class="nav-item <?= $activeMenu === 'kelas' ? 'active' : '' ?>">
        <i class="bi bi-door-open-fill"></i>
        <span>Kelas Saya</span>
      </a>
      <a href="<?= BASE_URL ?>/mahasiswa/riwayat.php" class="nav-item <?= $activeMenu === 'riwayat' ? 'active' : '' ?>">
        <i class="bi bi-journal-bookmark-fill"></i>
        <span>Riwayat</span>
      </a>
      <a href="<?= BASE_URL ?>/mahasiswa/profil.php" class="nav-item <?= $activeMenu === 'profil' ? 'active' : '' ?>">
        <i class="bi bi-person-circle"></i>
        <span>Profil</span>
      </a>
    <?php endif; ?>
  </nav>

  <!-- Bootstrap 5 Bundle JS -->
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
  <!-- LisEdu Core Interaction JS -->
  <script src="<?= BASE_URL ?>/assets/js/app.js"></script>
</body>
</html>

