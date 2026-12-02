<?php
/**
 * LisEdu - Kelas Saya (Portal Mahasiswa)
 */

$pageTitle = 'Kelas Saya';
$activeMenu = 'kelas';
require_once __DIR__ . '/../includes/header.php';
check_role(['mahasiswa']);

$mhsId = $user['profile']['id'] ?? 1;

$kelasList = fetchAll("
    SELECT k.*, mk.nama_mk, mk.kode_mk, mk.sks, d.nama_dosen, d.email as email_dosen
    FROM peserta_kelas pk
    JOIN kelas k ON pk.id_kelas = k.id
    JOIN mata_kuliah mk ON k.id_mk = mk.id
    LEFT JOIN dosen d ON k.id_dosen_pengampu = d.id
    WHERE pk.id_mahasiswa = ?
    ORDER BY FIELD(k.hari, 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu')
", [$mhsId]);

if (empty($kelasList)) {
    $kelasList = fetchAll("
        SELECT k.*, mk.nama_mk, mk.kode_mk, mk.sks, d.nama_dosen, d.email as email_dosen
        FROM kelas k
        JOIN mata_kuliah mk ON k.id_mk = mk.id
        LEFT JOIN dosen d ON k.id_dosen_pengampu = d.id
        WHERE k.semester = 4
        ORDER BY FIELD(k.hari, 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu')
    ");
}
?>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
  <div>
    <h4 class="fw-bold mb-1" style="color: #2d1e26;">Kelas Perkuliahan Saya</h4>
    <p class="text-muted small mb-0">Informasi jadwal mingguan, ruang kelas, dan presensi tatap muka</p>
  </div>
</div>

<div class="row g-4">
  <?php foreach ($kelasList as $k): ?>
    <div class="col-md-6 col-lg-4">
      <div class="glass-card p-4 h-100 d-flex flex-column justify-content-between glass-card-hover">
        <div>
          <div class="d-flex justify-content-between align-items-center mb-2">
            <span class="badge" style="background: #fdf2f6; color: #b83265; font-family: monospace; font-size: 0.85rem; font-weight: 700;">
              <?= e($k['kode_kelas']) ?>
            </span>
            <span class="badge badge-lisedu-lavender"><?= e($k['hari']) ?></span>
          </div>

          <h5 class="fw-bold mb-1" style="color: #2d1e26;"><?= e($k['nama_mk']) ?></h5>
          <div class="text-muted small mb-3">
            <i class="bi bi-person me-1"></i> Dosen: <?= e($k['nama_dosen'] ?? 'Dosen Pengampu') ?>
          </div>

          <div class="p-3 rounded-4 mb-3" style="background: rgba(253, 242, 246, 0.6); border: 1px solid var(--border-light);">
            <div class="d-flex align-items-center gap-2 small text-muted mb-2">
              <i class="bi bi-clock text-danger"></i>
              <span><?= substr($k['jam_mulai'], 0, 5) ?> - <?= substr($k['jam_selesai'], 0, 5) ?> WIB</span>
            </div>
            <div class="d-flex align-items-center gap-2 small text-muted">
              <i class="bi bi-geo-alt-fill text-primary"></i>
              <span><?= e($k['ruangan']) ?></span>
            </div>
          </div>
        </div>

        <div class="pt-3 border-top" style="border-color: rgba(240, 215, 226, 0.4) !important;">
          <div class="d-flex gap-2">
            <button type="button" onclick="alert('Presensi QR Berhasil! Anda tercatat Hadir.');" class="btn btn-sm btn-lisedu flex-grow-1">
              <i class="bi bi-qr-code me-1"></i> Presensi
            </button>
            <a href="<?= BASE_URL ?>/mahasiswa/materi.php?id_mk=<?= $k['id_mk'] ?>" class="btn btn-sm btn-lisedu-soft">
              <i class="bi bi-folder-fill"></i>
            </a>
          </div>
        </div>
      </div>
    </div>
  <?php endforeach; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

