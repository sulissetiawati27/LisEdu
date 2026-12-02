<?php
/**
 * LisEdu - Mahasiswa Dashboard
 * Sesuai Desain Google Stitch (dashboard mahasiswa.png)
 */

$pageTitle = 'Dashboard Mahasiswa';
$activeMenu = 'dashboard';
require_once __DIR__ . '/../includes/header.php';
check_role(['mahasiswa']);

// Fetch Student Profile
$mhsId = $user['profile']['id'] ?? 1;

// Fetch Student Courses
$courses = fetchAll("
    SELECT k.*, mk.kode_mk, mk.nama_mk, mk.sks, d.nama_dosen
    FROM peserta_kelas pk
    JOIN kelas k ON pk.id_kelas = k.id
    JOIN mata_kuliah mk ON k.id_mk = mk.id
    LEFT JOIN dosen d ON k.id_dosen_pengampu = d.id
    WHERE pk.id_mahasiswa = ?
", [$mhsId]);

// Fallback to active semester courses if none enrolled
if (empty($courses)) {
    $courses = fetchAll("
        SELECT k.*, mk.kode_mk, mk.nama_mk, mk.sks, d.nama_dosen
        FROM kelas k
        JOIN mata_kuliah mk ON k.id_mk = mk.id
        LEFT JOIN dosen d ON k.id_dosen_pengampu = d.id
        WHERE k.semester = 4
        LIMIT 4
    ");
}

// Calculate total active SKS
$totalSks = 0;
foreach ($courses as $c) {
    $totalSks += (int)$c['sks'];
}

// Recent activities/tasks for student
$activities = fetchAll("
    SELECT a.*, mk.nama_mk, d.nama_dosen
    FROM aktivitas_pembelajaran a
    JOIN mata_kuliah mk ON a.id_mk = mk.id
    JOIN dosen d ON a.id_dosen = d.id
    ORDER BY a.deadline ASC
    LIMIT 2
");

// Recent module uploaded
$recentModule = fetchOne("
    SELECT m.*, mk.nama_mk, d.nama_dosen
    FROM materi_pembelajaran m
    JOIN mata_kuliah mk ON m.id_mk = mk.id
    JOIN dosen d ON m.id_dosen = d.id
    ORDER BY m.id DESC LIMIT 1
");
?>

<div class="row justify-content-center">
  <div class="col-xl-9 col-lg-10">

    <!-- Profile Header Card (Sesuai Stitch) -->
    <div class="glass-card p-4 mb-4">
      <div class="d-flex align-items-center gap-3">
        <div style="position: relative;">
          <div style="width: 64px; height: 64px; border-radius: 50%; background: linear-gradient(135deg, #fce7f0, #d84b80); color: #fff; display: flex; align-items: center; justify-content: center; font-size: 1.8rem; box-shadow: 0 4px 15px rgba(184, 50, 101, 0.25);">
            <i class="bi bi-person-fill"></i>
          </div>
          <span class="position-absolute bottom-0 end-0 p-1 bg-success border border-2 border-white rounded-circle" style="width: 14px; height: 14px;"></span>
        </div>

        <div class="flex-grow-1">
          <div class="d-flex align-items-center gap-2 mb-1">
            <span class="badge" style="background: #fce7f0; color: #b83265; font-size: 0.72rem; font-weight: 700;">Mahasiswa Aktif</span>
            <span class="badge" style="background: #fdf2f6; color: #b83265; font-size: 0.72rem; font-weight: 600;">
              <i class="bi bi-star-fill text-warning me-1"></i> IPK <?= e($user['profile']['ipk'] ?? '3.84') ?>
            </span>
          </div>
          <h4 class="fw-bold mb-1" style="color: #2d1e26;">
            <?= e($user['nama_lengkap']) ?>
          </h4>
          <p class="text-muted small mb-0">
            NIM <?= e($user['profile']['nim'] ?? '2024010488') ?> &bull; <?= e($user['profile']['prodi'] ?? 'Teknik Informatika') ?>
          </p>
        </div>
      </div>

      <!-- Subcards: Periode Semester & Kelas Saat Ini -->
      <div class="row g-2 mt-3">
        <div class="col-6">
          <div class="p-2 px-3 rounded-4 d-flex align-items-center gap-2" style="background: rgba(253, 242, 246, 0.6); border: 1px solid var(--border-light);">
            <i class="bi bi-calendar3" style="color: var(--primary-pink); font-size: 1.1rem;"></i>
            <div>
              <div class="text-muted" style="font-size: 0.7rem;">Periode</div>
              <div class="fw-bold" style="font-size: 0.82rem; color: #2d1e26;">Semester 4 (Genap)</div>
            </div>
          </div>
        </div>
        <div class="col-6">
          <div class="p-2 px-3 rounded-4 d-flex align-items-center gap-2" style="background: rgba(253, 242, 246, 0.6); border: 1px solid var(--border-light);">
            <i class="bi bi-people" style="color: #7942b0; font-size: 1.1rem;"></i>
            <div>
              <div class="text-muted" style="font-size: 0.7rem;">Kelas Saat Ini</div>
              <div class="fw-bold" style="font-size: 0.82rem; color: #2d1e26;">TI-04 Pagi</div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Jadwal Kuliah Hari Ini (Sesuai Stitch) -->
    <div class="mb-4">
      <div class="d-flex justify-content-between align-items-center mb-2">
        <div class="d-flex align-items-center gap-2">
          <span style="width: 8px; height: 8px; background: var(--primary-pink); border-radius: 50%;"></span>
          <h6 class="fw-bold mb-0" style="color: #2d1e26;">Jadwal Kuliah Hari Ini</h6>
        </div>
        <span class="small text-muted" style="font-size: 0.78rem;">Senin, Pukul 08.00 WIB</span>
      </div>

      <div class="glass-card p-4" style="border: 1.5px solid var(--primary-pink);">
        <div class="d-flex align-items-center gap-2 mb-2">
          <span class="badge" style="background: #fce7f0; color: #b83265; font-size: 0.72rem;">3 SKS &bull; Teori & Praktik</span>
          <span class="badge" style="background: #fdf2f6; color: #b83265; font-size: 0.72rem;">TI-04</span>
        </div>

        <div class="d-flex justify-content-between align-items-start">
          <div>
            <h5 class="fw-bold mb-1" style="color: #2d1e26;">Rekayasa Perangkat Lunak</h5>
            <div class="text-muted small mb-3">
              <i class="bi bi-person me-1"></i> Dr. Hendra Saputra, M.T.
            </div>
          </div>
          <div style="width: 36px; height: 36px; border-radius: 10px; background: #fce7f0; color: #b83265; display: flex; align-items: center; justify-content: center; font-size: 1.1rem;">
            <i class="bi bi-terminal"></i>
          </div>
        </div>

        <div class="d-flex flex-wrap gap-4 text-muted small mb-3" style="font-size: 0.8rem;">
          <span><i class="bi bi-clock me-1 text-danger"></i> 08.00 - 10.30 WIB</span>
          <span><i class="bi bi-geo-alt me-1 text-primary"></i> Ruang Lab RPL 3</span>
        </div>

        <div class="d-flex gap-2">
          <button type="button" onclick="alert('Presensi QR Berhasil Dicatat! Anda dinyatakan Hadir.');" class="btn btn-lisedu py-2 px-3 flex-grow-1" style="font-size: 0.85rem;">
            <i class="bi bi-qr-code"></i> Presensi QR
          </button>
          <button type="button" onclick="alert('Membuka ruang kelas daring Google Meet / Zoom LisEdu...');" class="btn btn-lisedu-outline py-2 px-3" style="font-size: 0.85rem;">
            <i class="bi bi-camera-video"></i> Kelas Daring
          </button>
        </div>
      </div>
    </div>

    <!-- Aktivitas & Tugas Baru (Sesuai Stitch) -->
    <div class="mb-4">
      <div class="d-flex justify-content-between align-items-center mb-2">
        <h6 class="fw-bold mb-0" style="color: #2d1e26;">Aktivitas & Tugas Baru</h6>
        <span class="small text-muted" style="font-size: 0.78rem;">Update 12j lalu</span>
      </div>

      <div class="d-flex flex-column gap-2">
        <!-- New Material Item -->
        <div class="p-3 rounded-4 d-flex align-items-center justify-content-between" style="background: rgba(255, 255, 255, 0.85); border: 1px solid var(--border-light);">
          <div class="d-flex align-items-center gap-3">
            <div style="width: 42px; height: 42px; border-radius: 12px; background: #fce7f0; color: #b83265; display: flex; align-items: center; justify-content: center; font-size: 1.25rem;">
              <i class="bi bi-book-half"></i>
            </div>
            <div>
              <div class="d-flex align-items-center gap-2 mb-1">
                <span class="badge" style="background: #fce7f0; color: #b83265; font-size: 0.68rem;">Materi Baru</span>
                <span class="text-muted small" style="font-size: 0.72rem;">Kemarin</span>
              </div>
              <div class="fw-semibold small text-truncate" style="color: #2d1e26; max-width: 320px;">
                Modul 07: Desain Pattern MVP & MVVM
              </div>
              <div class="text-muted small" style="font-size: 0.72rem;">
                Rekayasa Perangkat Lunak &bull; Diunggah Dr. Hendra
              </div>
            </div>
          </div>
          <a href="<?= BASE_URL ?>/mahasiswa/materi.php" class="btn btn-sm btn-lisedu-soft" style="width: 36px; height: 36px; padding: 0; display: flex; align-items: center; justify-content: center; border-radius: 50%;">
            <i class="bi bi-download"></i>
          </a>
        </div>

        <!-- New Assignment Item -->
        <div class="p-3 rounded-4 d-flex align-items-center justify-content-between" style="background: rgba(255, 255, 255, 0.85); border: 1px solid var(--border-light);">
          <div class="d-flex align-items-center gap-3">
            <div style="width: 42px; height: 42px; border-radius: 12px; background: #fef3c7; color: #b45309; display: flex; align-items: center; justify-content: center; font-size: 1.25rem;">
              <i class="bi bi-file-text-fill"></i>
            </div>
            <div>
              <div class="d-flex align-items-center gap-2 mb-1">
                <span class="badge" style="background: #fef3c7; color: #b45309; font-size: 0.68rem;">
                  <i class="bi bi-clock me-1"></i> Deadline Besok, 23:59 WIB
                </span>
              </div>
              <div class="fw-semibold small text-truncate" style="color: #2d1e26; max-width: 320px;">
                Tugas 03: Normalisasi Database LisEdu
              </div>
              <div class="text-muted small" style="font-size: 0.72rem;">
                Basis Data Lanjut &bull; Bobot 15%
              </div>
            </div>
          </div>
          <a href="<?= BASE_URL ?>/mahasiswa/aktivitas.php" class="btn btn-sm btn-lisedu" style="width: 36px; height: 36px; padding: 0; display: flex; align-items: center; justify-content: center; border-radius: 50%;" title="Kumpulkan Tugas">
            <i class="bi bi-arrow-right"></i>
          </a>
        </div>
      </div>
    </div>

    <!-- Mata Kuliah Semester 4 (Sesuai Stitch) -->
    <div class="mb-4">
      <div class="d-flex justify-content-between align-items-center mb-1">
        <h6 class="fw-bold mb-0" style="color: #2d1e26;">Mata Kuliah Semester 4</h6>
        <a href="<?= BASE_URL ?>/mahasiswa/mata_kuliah.php" class="small fw-semibold text-decoration-none" style="color: var(--primary-pink); font-size: 0.8rem;">
          Semua <i class="bi bi-chevron-right"></i>
        </a>
      </div>
      <span class="text-muted small d-block mb-3" style="font-size: 0.78rem;"><?= count($courses) ?> Mata Kuliah Aktif &bull; Total <?= $totalSks ?> SKS</span>

      <div class="d-flex flex-column gap-3">
        <?php 
          $progressList = [
            ['prog' => 75, 'week' => 'Minggu 9 dari 12', 'badge' => '1 Tugas', 'badge_class' => 'badge-lisedu-pink', 'icon' => 'bi-bell'],
            ['prog' => 80, 'week' => 'Minggu 10 dari 12', 'badge' => 'Materi Baru', 'badge_class' => 'badge-lisedu-pink', 'icon' => 'bi-book'],
            ['prog' => 60, 'week' => 'Minggu 7 dari 12', 'badge' => 'Reguler', 'badge_class' => 'badge-lisedu-lavender', 'icon' => ''],
            ['prog' => 90, 'week' => 'Minggu 11 dari 12', 'badge' => 'Mendekati Ujian', 'badge_class' => 'badge-lisedu-success', 'icon' => 'bi-check-circle']
          ];
        ?>
        <?php foreach ($courses as $idx => $course): ?>
          <?php $meta = $progressList[$idx % count($progressList)]; ?>
          <div class="glass-card p-3">
            <div class="d-flex justify-content-between align-items-center mb-1">
              <span class="badge" style="background: #fce7f0; color: #b83265; font-size: 0.72rem;">
                <?= e($course['kode_kelas']) ?> &bull; <?= e($course['sks']) ?> SKS
              </span>
              <span class="badge <?= $meta['badge_class'] ?>" style="font-size: 0.7rem;">
                <?php if ($meta['icon']): ?><i class="bi <?= $meta['icon'] ?> me-1"></i><?php endif; ?>
                <?= $meta['badge'] ?>
              </span>
            </div>

            <h6 class="fw-bold mb-1" style="color: #2d1e26;"><?= e($course['nama_mk']) ?></h6>
            <div class="text-muted small mb-2" style="font-size: 0.78rem;">
              Dosen: <?= e($course['nama_dosen'] ?? 'Dosen Pengampu') ?>
            </div>

            <!-- Progress Bar -->
            <div class="d-flex justify-content-between align-items-center text-muted small mb-1" style="font-size: 0.72rem;">
              <span>Progres Kuliah (<?= $meta['week'] ?>)</span>
              <span class="fw-bold" style="color: var(--primary-pink);"><?= $meta['prog'] ?>%</span>
            </div>
            <div class="progress" style="height: 6px; border-radius: 999px; background: rgba(240, 215, 226, 0.6);">
              <div class="progress-bar" role="progressbar" style="width: <?= $meta['prog'] ?>%; background: var(--primary-pink); border-radius: 999px;"></div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    </div>

    <!-- Riwayat Semester 1 - 3 Banner Pintasan (Sesuai Stitch) -->
    <a href="<?= BASE_URL ?>/mahasiswa/riwayat.php" class="text-decoration-none d-block mb-4">
      <div class="p-3 px-4 rounded-4 d-flex align-items-center justify-content-between text-white" style="background: linear-gradient(135deg, #a62758 0%, #7d1c42 100%); box-shadow: 0 8px 25px rgba(166, 39, 88, 0.28); transition: var(--transition);">
        <div class="d-flex align-items-center gap-3">
          <div style="width: 44px; height: 44px; border-radius: 12px; background: rgba(255, 255, 255, 0.2); display: flex; align-items: center; justify-content: center; font-size: 1.4rem;">
            <i class="bi bi-mortarboard"></i>
          </div>
          <div>
            <div class="fw-bold fs-6">Riwayat Semester 1 – 3</div>
            <div class="small opacity-75">Lihat KHS, transkrip nilai, & capaian SKS...</div>
          </div>
        </div>
        <div style="width: 36px; height: 36px; border-radius: 50%; background: rgba(255, 255, 255, 0.2); display: flex; align-items: center; justify-content: center;">
          <i class="bi bi-chevron-right"></i>
        </div>
      </div>
    </a>

    <!-- Tips Belajar Minggu Ini -->
    <div class="glass-card p-3 mb-4">
      <div class="d-flex align-items-center gap-3">
        <div style="width: 42px; height: 42px; border-radius: 12px; background: #fdf2f6; color: #b83265; display: flex; align-items: center; justify-content: center; font-size: 1.3rem; flex-shrink: 0;">
          <i class="bi bi-lightbulb-fill"></i>
        </div>
        <div>
          <div class="text-muted small fw-bold" style="font-size: 0.72rem; color: #b83265 !important;">Tips Belajar Minggu Ini</div>
          <div class="fw-bold small" style="color: #2d1e26;">Tuntaskan Tugas Proyek Lebih Awal</div>
          <p class="text-muted small mb-0" style="font-size: 0.75rem;">
            Gunakan forum diskusi kelompok di modul RPL untuk memverifikasi use-case diagram sebelum evaluasi mingguan.
          </p>
        </div>
      </div>
    </div>

    <!-- Sistem LisEdu Mahasiswa Terverifikasi Footer Note -->
    <div class="text-center p-3 rounded-4 mb-4" style="background: rgba(253, 242, 246, 0.6); border: 1px dashed var(--primary-border);">
      <div class="d-flex align-items-center justify-content-center gap-1 mb-1">
        <i class="bi bi-shield-check" style="color: var(--primary-pink);"></i>
        <span class="small fw-bold" style="color: #2d1e26; font-size: 0.78rem;">Sistem LisEdu Mahasiswa terverifikasi</span>
      </div>
      <p class="text-muted small mb-0" style="font-size: 0.74rem;">
        Untuk perubahan data identitas utama atau perbaikan NIM, hubungi Bagian Tata Usaha & Admin Akademik.
      </p>
    </div>

  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

