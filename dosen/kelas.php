<?php
/**
 * LisEdu - Kelas yang Diampu Dosen
 */

$pageTitle = 'Kelas yang Diampu';
$activeMenu = 'kelas';
require_once __DIR__ . '/../includes/header.php';
check_role(['dosen']);

$dosenId = $user['profile']['id'] ?? 0;

$kelasList = fetchAll("
    SELECT k.*, mk.nama_mk, mk.kode_mk, mk.sks,
           (SELECT COUNT(*) FROM peserta_kelas pk WHERE pk.id_kelas = k.id) as total_peserta
    FROM kelas k
    JOIN mata_kuliah mk ON k.id_mk = mk.id
    WHERE k.id_dosen_pengampu = ? OR ? = 0
    ORDER BY k.semester ASC, k.kode_kelas ASC
", [$dosenId, $dosenId]);

if (empty($kelasList)) {
    $kelasList = fetchAll("
        SELECT k.*, mk.nama_mk, mk.kode_mk, mk.sks,
               (SELECT COUNT(*) FROM peserta_kelas pk WHERE pk.id_kelas = k.id) as total_peserta
        FROM kelas k
        JOIN mata_kuliah mk ON k.id_mk = mk.id
        ORDER BY k.semester ASC, k.kode_kelas ASC
    ");
}
?>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
  <div>
    <h4 class="fw-bold mb-1" style="color: #2d1e26;">Kelas yang Diampu</h4>
    <p class="text-muted small mb-0">Kelola ruang kuliah, jadwal tatap muka, dan daftar mahasiswa bimbingan Anda</p>
  </div>
</div>

<div class="row g-4">
  <?php foreach ($kelasList as $k): ?>
    <div class="col-md-6 col-lg-4">
      <div class="glass-card p-4 h-100 d-flex flex-column justify-content-between glass-card-hover">
        <div>
          <div class="d-flex justify-content-between align-items-center mb-2">
            <span class="badge" style="background: #fce7f0; color: #b83265; font-family: monospace; font-size: 0.85rem; font-weight: 700;">
              <?= e($k['kode_kelas']) ?>
            </span>
            <span class="badge badge-lisedu-lavender">Semester <?= e($k['semester']) ?></span>
          </div>

          <h5 class="fw-bold mb-1" style="color: #2d1e26;"><?= e($k['nama_kelas']) ?></h5>
          <div class="text-muted small mb-3">
            <i class="bi bi-book me-1"></i> <?= e($k['nama_mk']) ?> (<?= e($k['sks']) ?> SKS)
          </div>

          <div class="p-3 rounded-4 mb-3" style="background: rgba(253, 242, 246, 0.6); border: 1px solid var(--border-light);">
            <div class="d-flex align-items-center gap-2 small text-muted mb-2">
              <i class="bi bi-calendar3" style="color: var(--primary-pink);"></i>
              <span><?= e($k['hari']) ?>, <?= substr($k['jam_mulai'], 0, 5) ?> - <?= substr($k['jam_selesai'], 0, 5) ?> WIB</span>
            </div>
            <div class="d-flex align-items-center gap-2 small text-muted">
              <i class="bi bi-geo-alt-fill text-danger"></i>
              <span><?= e($k['ruangan']) ?></span>
            </div>
          </div>
        </div>

        <div class="pt-3 border-top" style="border-color: rgba(240, 215, 226, 0.4) !important;">
          <div class="d-flex justify-content-between align-items-center mb-3">
            <span class="badge badge-lisedu-pink"><?= e($k['total_peserta']) ?> / <?= e($k['kuota']) ?> Mahasiswa</span>
            <span class="badge badge-lisedu-success"><i class="bi bi-check-circle me-1"></i> Aktif Berjalan</span>
          </div>
          <div class="d-flex gap-2">
            <a href="<?= BASE_URL ?>/dosen/mahasiswa.php?id_kelas=<?= $k['id'] ?>" class="btn btn-sm btn-lisedu w-100">
              <i class="bi bi-people-fill me-1"></i> Lihat Mahasiswa
            </a>
          </div>
        </div>
      </div>
    </div>
  <?php endforeach; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

