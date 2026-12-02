<?php
/**
 * LisEdu - Admin Dashboard
 * Sesuai Desain Google Stitch (dashboard admin.png)
 */

$pageTitle = 'Dashboard Admin';
$activeMenu = 'dashboard';
require_once __DIR__ . '/../includes/header.php';
check_role(['admin']);

// Fetch Summary Statistics
$totalMhs    = fetchOne("SELECT COUNT(*) as count FROM mahasiswa")['count'] ?? 0;
$totalDosen  = fetchOne("SELECT COUNT(*) as count FROM dosen")['count'] ?? 0;
$totalMK     = fetchOne("SELECT COUNT(*) as count FROM mata_kuliah")['count'] ?? 0;
$totalKelas  = fetchOne("SELECT COUNT(*) as count FROM kelas")['count'] ?? 0;
$totalMateri = fetchOne("SELECT COUNT(*) as count FROM materi_pembelajaran")['count'] ?? 0;

// Fetch Recent Students
$recentStudents = fetchAll("
    SELECT m.*, k.nama_kelas 
    FROM mahasiswa m 
    LEFT JOIN kelas k ON m.id_kelas_aktif = k.id 
    ORDER BY m.id DESC LIMIT 5
");

// Fetch Recent Learning Materials & Activities
$recentActivities = fetchAll("
    SELECT m.judul_materi as judul, 'Materi Baru' as tipe, m.created_at, d.nama_dosen as author, 'bi-file-earmark-pdf-fill' as icon
    FROM materi_pembelajaran m
    JOIN dosen d ON m.id_dosen = d.id
    UNION ALL
    SELECT a.judul as judul, 'Aktivitas/Tugas' as tipe, a.created_at, d.nama_dosen as author, 'bi-clipboard-check-fill' as icon
    FROM aktivitas_pembelajaran a
    JOIN dosen d ON a.id_dosen = d.id
    ORDER BY created_at DESC LIMIT 5
");
?>

<!-- Welcome Banner -->
<div class="glass-card p-4 mb-4" style="background: linear-gradient(135deg, rgba(255, 255, 255, 0.9) 0%, rgba(253, 235, 243, 0.75) 100%);">
  <div class="row align-items-center">
    <div class="col-lg-8">
      <div class="d-flex align-items-center gap-2 mb-2">
        <span class="badge" style="background: #fce7f0; color: #b83265; font-weight: 600; border-radius: 8px;">
          <i class="bi bi-shield-check"></i> Administrator Utama
        </span>
        <span class="text-muted small">&bull; LisEdu Enterprise Platform</span>
      </div>
      <h3 class="fw-bold mb-1" style="color: #2d1e26;">Selamat Datang, <?= e($user['nama_lengkap']) ?>! 👋</h3>
      <p class="text-muted mb-0 small">
        Kelola seluruh operasional akademik kampus, data master, pembagian kelas, serta pantau riwayat pembelajaran mahasiswa secara terpadu.
      </p>
    </div>
    <div class="col-lg-4 text-lg-end mt-3 mt-lg-0">
      <a href="<?= BASE_URL ?>/admin/mahasiswa.php?action=tambah" class="btn btn-lisedu mb-1">
        <i class="bi bi-person-plus-fill"></i> Tambah Mahasiswa
      </a>
      <a href="<?= BASE_URL ?>/admin/kelas.php?action=tambah" class="btn btn-lisedu-soft mb-1 ms-1">
        <i class="bi bi-plus-circle"></i> Buka Kelas
      </a>
    </div>
  </div>
</div>

<!-- 4 Key Stat Cards (2x2 Grid) -->
<div class="row g-3 mb-4">
  <div class="col-6 col-lg-3">
    <div class="stat-card">
      <div class="stat-icon-wrapper">
        <i class="bi bi-mortarboard-fill"></i>
      </div>
      <div class="stat-value"><?= number_format($totalMhs) ?></div>
      <div class="stat-label">Total Mahasiswa</div>
      <div class="mt-2 small" style="color: #10b981; font-size: 0.75rem;">
        <i class="bi bi-arrow-up-right"></i> Data Terverifikasi
      </div>
    </div>
  </div>

  <div class="col-6 col-lg-3">
    <div class="stat-card">
      <div class="stat-icon-wrapper" style="background: #f3e8ff; color: #7e22ce;">
        <i class="bi bi-person-badge-fill"></i>
      </div>
      <div class="stat-value"><?= number_format($totalDosen) ?></div>
      <div class="stat-label">Total Dosen</div>
      <div class="mt-2 small" style="color: #7e22ce; font-size: 0.75rem;">
        <i class="bi bi-check2-circle"></i> Dosen Aktif Mengajar
      </div>
    </div>
  </div>

  <div class="col-6 col-lg-3">
    <div class="stat-card">
      <div class="stat-icon-wrapper" style="background: #fef3c7; color: #b45309;">
        <i class="bi bi-book-half"></i>
      </div>
      <div class="stat-value"><?= number_format($totalMK) ?></div>
      <div class="stat-label">Total Mata Kuliah</div>
      <div class="mt-2 small" style="color: #b45309; font-size: 0.75rem;">
        <i class="bi bi-journal-text"></i> Kurikulum Nasional
      </div>
    </div>
  </div>

  <div class="col-6 col-lg-3">
    <div class="stat-card">
      <div class="stat-icon-wrapper" style="background: #e0f2fe; color: #0284c7;">
        <i class="bi bi-door-open-fill"></i>
      </div>
      <div class="stat-value"><?= number_format($totalKelas) ?></div>
      <div class="stat-label">Total Kelas Aktif</div>
      <div class="mt-2 small" style="color: #0284c7; font-size: 0.75rem;">
        <i class="bi bi-calendar-week"></i> Semester Ganjil 24/25
      </div>
    </div>
  </div>
</div>

<!-- Charts Row -->
<div class="row g-4 mb-4">
  <!-- Chart: Distribusi Mahasiswa & Status -->
  <div class="col-lg-7">
    <div class="glass-card p-4 h-100">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
          <h6 class="fw-bold mb-0" style="color: #2d1e26;">Statistik Perkembangan Mahasiswa</h6>
          <span class="text-muted small" style="font-size: 0.78rem;">Sebaran mahasiswa per semester aktif</span>
        </div>
        <span class="badge" style="background: #fce7f0; color: #b83265;">Tahun 2024/2025</span>
      </div>
      <div style="height: 260px; position: relative;">
        <canvas id="studentStatChart"></canvas>
      </div>
    </div>
  </div>

  <!-- Chart: Aktivitas Pembelajaran -->
  <div class="col-lg-5">
    <div class="glass-card p-4 h-100">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
          <h6 class="fw-bold mb-0" style="color: #2d1e26;">Aktivitas Pembelajaran</h6>
          <span class="text-muted small" style="font-size: 0.78rem;">Rasio materi, kuis & tugas kelas</span>
        </div>
        <i class="bi bi-pie-chart text-muted"></i>
      </div>
      <div style="height: 260px; position: relative; display: flex; align-items: center; justify-content: center;">
        <canvas id="activityPieChart"></canvas>
      </div>
    </div>
  </div>
</div>

<!-- Tables & System Activities Row -->
<div class="row g-4">
  <!-- Recent Students Table -->
  <div class="col-lg-8">
    <div class="glass-card p-4">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
          <h6 class="fw-bold mb-0" style="color: #2d1e26;">Data Mahasiswa Terbaru</h6>
          <span class="text-muted small" style="font-size: 0.78rem;">Mahasiswa yang baru terdaftar pada sistem</span>
        </div>
        <a href="<?= BASE_URL ?>/admin/mahasiswa.php" class="small fw-semibold text-decoration-none" style="color: var(--primary-pink);">
          Lihat Semua <i class="bi bi-chevron-right"></i>
        </a>
      </div>

      <div class="table-responsive table-lisedu-container">
        <table class="table-lisedu mb-0">
          <thead>
            <tr>
              <th>Mahasiswa</th>
              <th>NIM</th>
              <th>Program Studi</th>
              <th>Kelas Aktif</th>
              <th>Status</th>
              <th>Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php if (!empty($recentStudents)): ?>
              <?php foreach ($recentStudents as $mhs): ?>
                <tr>
                  <td>
                    <div class="d-flex align-items-center gap-2">
                      <div style="width: 34px; height: 34px; border-radius: 50%; background: #fce7f0; color: #b83265; display: flex; align-items: center; justify-content: center; font-weight: 600; font-size: 0.85rem;">
                        <?= strtoupper(substr($mhs['nama_lengkap'], 0, 1)) ?>
                      </div>
                      <span class="fw-medium"><?= e($mhs['nama_lengkap']) ?></span>
                    </div>
                  </td>
                  <td><code class="small text-muted"><?= e($mhs['nim']) ?></code></td>
                  <td><?= e($mhs['prodi']) ?></td>
                  <td>
                    <span class="badge" style="background: #fdf2f6; color: #b83265; font-weight: 600;">
                      <?= e($mhs['nama_kelas'] ?? 'Belum Ada') ?>
                    </span>
                  </td>
                  <td>
                    <span class="badge badge-lisedu-success">
                      <?= e($mhs['status_mahasiswa']) ?>
                    </span>
                  </td>
                  <td>
                    <a href="<?= BASE_URL ?>/admin/riwayat_akademik.php?id_mhs=<?= $mhs['id'] ?>" class="btn btn-sm btn-lisedu-soft" style="padding: 4px 10px; font-size: 0.75rem;" title="Lihat Riwayat">
                      <i class="bi bi-journal-text"></i> Riwayat
                    </a>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php else: ?>
              <tr>
                <td colspan="6" class="text-center py-4 text-muted small">Belum ada data mahasiswa terdaftar.</td>
              </tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <!-- Recent System Feed -->
  <div class="col-lg-4">
    <div class="glass-card p-4">
      <h6 class="fw-bold mb-1" style="color: #2d1e26;">Aktivitas Terkini</h6>
      <span class="text-muted small d-block mb-3" style="font-size: 0.78rem;">Pembaruan modul & tugas dosen</span>

      <div class="timeline-feed">
        <?php if (!empty($recentActivities)): ?>
          <?php foreach ($recentActivities as $act): ?>
            <div class="d-flex align-items-start gap-3 mb-3 pb-3 border-bottom" style="border-color: rgba(240, 215, 226, 0.4) !important;">
              <div style="width: 36px; height: 36px; border-radius: 10px; background: #fce7f0; color: #b83265; display: flex; align-items: center; justify-content: center; font-size: 1.1rem; flex-shrink: 0;">
                <i class="bi <?= $act['icon'] ?>"></i>
              </div>
              <div style="min-width: 0;">
                <div class="fw-semibold small text-truncate" style="color: #2d1e26;">
                  <?= e($act['judul']) ?>
                </div>
                <div class="text-muted small" style="font-size: 0.75rem;">
                  Oleh: <?= e($act['author']) ?> &bull; <span class="badge badge-lisedu-pink"><?= e($act['tipe']) ?></span>
                </div>
              </div>
            </div>
          <?php endforeach; ?>
        <?php else: ?>
          <p class="text-muted small text-center py-3">Belum ada aktivitas baru.</p>
        <?php endif; ?>
      </div>

      <!-- Quick Shortcuts Box -->
      <div class="p-3 rounded-4 mt-3" style="background: rgba(253, 242, 246, 0.6); border: 1px dashed var(--primary-border);">
        <div class="small fw-bold mb-2" style="color: #b83265;">Pintasan Cepat Admin</div>
        <div class="d-grid gap-2">
          <a href="<?= BASE_URL ?>/admin/manajemen_kelas.php" class="btn btn-sm btn-lisedu-soft text-start">
            <i class="bi bi-sliders me-1"></i> Atur Mahasiswa Masuk Kelas
          </a>
          <a href="<?= BASE_URL ?>/admin/riwayat_akademik.php" class="btn btn-sm btn-lisedu-soft text-start">
            <i class="bi bi-journal-bookmark me-1"></i> Catat Riwayat Akademik Baru
          </a>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- Chart Scripts Initialization -->
<script>
document.addEventListener('DOMContentLoaded', function() {
  // 1. Student Distribution Bar Chart
  const ctxStudent = document.getElementById('studentStatChart');
  if (ctxStudent) {
    new Chart(ctxStudent, {
      type: 'bar',
      data: {
        labels: ['Sem 1', 'Sem 2', 'Sem 3', 'Sem 4', 'Sem 5', 'Sem 6', 'Sem 7', 'Sem 8'],
        datasets: [{
          label: 'Jumlah Mahasiswa',
          data: [45, 42, 38, 52, 30, 28, 20, 15],
          backgroundColor: '#b83265',
          borderRadius: 8,
          hoverBackgroundColor: '#9e2a55'
        }]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
          legend: { display: false }
        },
        scales: {
          y: {
            beginAtZero: true,
            grid: { color: 'rgba(240, 215, 226, 0.4)' },
            ticks: { color: '#7a6b74', font: { family: 'Poppins', size: 11 } }
          },
          x: {
            grid: { display: false },
            ticks: { color: '#7a6b74', font: { family: 'Poppins', size: 11 } }
          }
        }
      }
    });
  }

  // 2. Activity Distribution Donut Chart
  const ctxActivity = document.getElementById('activityPieChart');
  if (ctxActivity) {
    new Chart(ctxActivity, {
      type: 'doughnut',
      data: {
        labels: ['Modul PDF', 'Rekaman Video', 'Tugas Kuliah', 'Kuis Online'],
        datasets: [{
          data: [28, 14, 18, 10],
          backgroundColor: ['#b83265', '#d84b80', '#e979a3', '#f3afc9'],
          borderWidth: 2,
          borderColor: '#ffffff'
        }]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
          legend: {
            position: 'bottom',
            labels: { boxWidth: 12, font: { family: 'Poppins', size: 11 }, color: '#7a6b74' }
          }
        },
        cutout: '68%'
      }
    });
  }
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

