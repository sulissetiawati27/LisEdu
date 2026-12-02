<?php
/**
 * LisEdu - Mata Kuliah Saya (Portal Mahasiswa)
 */

$pageTitle = 'Mata Kuliah Saya';
$activeMenu = 'mata_kuliah';
require_once __DIR__ . '/../includes/header.php';
check_role(['mahasiswa']);

$mhsId = $user['profile']['id'] ?? 1;

$courses = fetchAll("
    SELECT k.*, mk.kode_mk, mk.nama_mk, mk.sks, mk.deskripsi, d.nama_dosen, d.email as email_dosen,
           (SELECT COUNT(*) FROM materi_pembelajaran m WHERE m.id_mk = mk.id) as total_materi
    FROM peserta_kelas pk
    JOIN kelas k ON pk.id_kelas = k.id
    JOIN mata_kuliah mk ON k.id_mk = mk.id
    LEFT JOIN dosen d ON k.id_dosen_pengampu = d.id
    WHERE pk.id_mahasiswa = ?
    ORDER BY mk.kode_mk ASC
", [$mhsId]);

if (empty($courses)) {
    $courses = fetchAll("
        SELECT k.*, mk.kode_mk, mk.nama_mk, mk.sks, mk.deskripsi, d.nama_dosen, d.email as email_dosen,
               (SELECT COUNT(*) FROM materi_pembelajaran m WHERE m.id_mk = mk.id) as total_materi
        FROM kelas k
        JOIN mata_kuliah mk ON k.id_mk = mk.id
        LEFT JOIN dosen d ON k.id_dosen_pengampu = d.id
        WHERE k.semester = 4
    ");
}
?>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
  <div>
    <h4 class="fw-bold mb-1" style="color: #2d1e26;">Mata Kuliah Saya</h4>
    <p class="text-muted small mb-0">Daftar mata kuliah aktif pada semester yang sedang Anda tempuh</p>
  </div>
</div>

<div class="row g-4">
  <?php foreach ($courses as $c): ?>
    <div class="col-md-6 col-lg-4">
      <div class="glass-card p-4 h-100 d-flex flex-column justify-content-between glass-card-hover">
        <div>
          <div class="d-flex justify-content-between align-items-center mb-2">
            <span class="badge" style="background: #fdf2f6; color: #b83265; font-family: monospace; font-size: 0.85rem; font-weight: 700;">
              <?= e($c['kode_mk']) ?>
            </span>
            <span class="badge badge-lisedu-solid"><?= e($c['sks']) ?> SKS</span>
          </div>

          <h5 class="fw-bold mb-1" style="color: #2d1e26;"><?= e($c['nama_mk']) ?></h5>
          <div class="text-muted small mb-3">
            <i class="bi bi-person me-1"></i> <?= e($c['nama_dosen'] ?? 'Dosen Pengampu') ?>
          </div>

          <p class="text-muted small mb-3" style="font-size: 0.8rem; line-height: 1.5;">
            <?= e($c['deskripsi'] ?: 'Silabus terakreditasi dan mendukung penguasaan kompetensi terpadu.') ?>
          </p>
        </div>

        <div class="pt-3 border-top" style="border-color: rgba(240, 215, 226, 0.4) !important;">
          <div class="d-flex justify-content-between align-items-center mb-3 text-muted small" style="font-size: 0.74rem;">
            <span><i class="bi bi-door-open me-1 text-primary"></i> Kelas <?= e($c['kode_kelas']) ?></span>
            <span><i class="bi bi-folder me-1" style="color: var(--primary-pink);"></i> <?= e($c['total_materi']) ?> Materi Tersedia</span>
          </div>
          <div class="d-flex gap-2">
            <a href="<?= BASE_URL ?>/mahasiswa/materi.php?id_mk=<?= $c['id_mk'] ?>" class="btn btn-sm btn-lisedu w-100">
              <i class="bi bi-collection-play me-1"></i> Buka Materi Kuliah
            </a>
          </div>
        </div>
      </div>
    </div>
  <?php endforeach; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

