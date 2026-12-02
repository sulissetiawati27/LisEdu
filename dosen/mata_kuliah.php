<?php
/**
 * LisEdu - Mata Kuliah Dosen
 */

$pageTitle = 'Mata Kuliah Saya';
$activeMenu = 'mata_kuliah';
require_once __DIR__ . '/../includes/header.php';
check_role(['dosen']);

$dosenId = $user['profile']['id'] ?? 0;

$courses = fetchAll("
    SELECT mk.*, kat.nama_kategori,
           (SELECT COUNT(*) FROM kelas k WHERE k.id_mk = mk.id AND (k.id_dosen_pengampu = ? OR ? = 0)) as total_kelas,
           (SELECT COUNT(*) FROM materi_pembelajaran m WHERE m.id_mk = mk.id AND (m.id_dosen = ? OR ? = 0)) as total_materi
    FROM mata_kuliah mk
    LEFT JOIN kategori kat ON mk.id_kategori = kat.id
    WHERE mk.id IN (
        SELECT id_mk FROM kelas WHERE id_dosen_pengampu = ? OR ? = 0
    )
    ORDER BY mk.semester ASC
", [$dosenId, $dosenId, $dosenId, $dosenId, $dosenId, $dosenId]);

// Fallback to general list if lecturer has no classes assigned yet
if (empty($courses)) {
    $courses = fetchAll("
        SELECT mk.*, kat.nama_kategori,
               (SELECT COUNT(*) FROM kelas k WHERE k.id_mk = mk.id) as total_kelas,
               (SELECT COUNT(*) FROM materi_pembelajaran m WHERE m.id_mk = mk.id) as total_materi
        FROM mata_kuliah mk
        LEFT JOIN kategori kat ON mk.id_kategori = kat.id
        ORDER BY mk.semester ASC
        LIMIT 4
    ");
}
?>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
  <div>
    <h4 class="fw-bold mb-1" style="color: #2d1e26;">Mata Kuliah Saya</h4>
    <p class="text-muted small mb-0">Daftar silabus mata kuliah yang Anda bina pada semester aktif</p>
  </div>
</div>

<div class="row g-4">
  <?php foreach ($courses as $mk): ?>
    <div class="col-md-6 col-lg-4">
      <div class="glass-card p-4 h-100 d-flex flex-column justify-content-between glass-card-hover">
        <div>
          <div class="d-flex justify-content-between align-items-center mb-2">
            <span class="badge" style="background: #fdf2f6; color: #b83265; font-family: monospace; font-size: 0.85rem; font-weight: 700;">
              <?= e($mk['kode_mk']) ?>
            </span>
            <span class="badge badge-lisedu-solid"><?= e($mk['sks']) ?> SKS</span>
          </div>

          <h5 class="fw-bold mb-2" style="color: #2d1e26;"><?= e($mk['nama_mk']) ?></h5>
          
          <div class="badge badge-lisedu-lavender mb-3">
            <?= e($mk['nama_kategori'] ?? 'Teknik Informatika') ?> &bull; Semester <?= e($mk['semester']) ?>
          </div>

          <p class="text-muted small mb-3" style="font-size: 0.82rem; line-height: 1.5;">
            <?= e($mk['deskripsi'] ?: 'Silabus terakreditasi dan terintegrasi standar kompetensi industri teknologi.') ?>
          </p>
        </div>

        <div class="pt-3 border-top" style="border-color: rgba(240, 215, 226, 0.4) !important;">
          <div class="d-flex justify-content-between align-items-center text-muted small mb-3">
            <span><i class="bi bi-door-open me-1 text-primary"></i> <?= e($mk['total_kelas']) ?> Kelas Aktif</span>
            <span><i class="bi bi-folder me-1" style="color: var(--primary-pink);"></i> <?= e($mk['total_materi']) ?> Modul/Berkas</span>
          </div>
          <div class="d-flex gap-2">
            <a href="<?= BASE_URL ?>/dosen/materi.php" class="btn btn-sm btn-lisedu-soft flex-grow-1">
              <i class="bi bi-file-earmark-arrow-up"></i> Materi
            </a>
            <a href="<?= BASE_URL ?>/dosen/kelas.php" class="btn btn-sm btn-lisedu flex-grow-1">
              <i class="bi bi-eye"></i> Lihat Kelas
            </a>
          </div>
        </div>
      </div>
    </div>
  <?php endforeach; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

