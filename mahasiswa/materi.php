<?php
/**
 * LisEdu - Materi Pembelajaran (Portal Mahasiswa)
 */

$pageTitle = 'Materi Pembelajaran';
$activeMenu = 'materi';
require_once __DIR__ . '/../includes/header.php';
check_role(['mahasiswa']);

$mhsId = $user['profile']['id'] ?? 1;
$filterMK = (int)($_GET['id_mk'] ?? 0);

$where = ["m.status = 'publik'"];
$params = [];

if ($filterMK > 0) {
    $where[] = "m.id_mk = ?";
    $params[] = $filterMK;
}

$whereClause = implode(" AND ", $where);

$materiList = fetchAll("
    SELECT m.*, mk.nama_mk, mk.kode_mk, d.nama_dosen
    FROM materi_pembelajaran m
    JOIN mata_kuliah mk ON m.id_mk = mk.id
    JOIN dosen d ON m.id_dosen = d.id
    WHERE $whereClause
    ORDER BY m.id DESC
", $params);

$mkList = fetchAll("
    SELECT DISTINCT mk.id, mk.kode_mk, mk.nama_mk 
    FROM peserta_kelas pk
    JOIN kelas k ON pk.id_kelas = k.id
    JOIN mata_kuliah mk ON k.id_mk = mk.id
    WHERE pk.id_mahasiswa = ?
    ORDER BY mk.nama_mk ASC
", [$mhsId]);

if (empty($mkList)) {
    $mkList = fetchAll("SELECT id, kode_mk, nama_mk FROM mata_kuliah LIMIT 4");
}
?>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
  <div>
    <h4 class="fw-bold mb-1" style="color: #2d1e26;">Materi & Berkas Kuliah</h4>
    <p class="text-muted small mb-0">Unduh modul perkuliahan, slide presentasi, dan akses rekaman video materi dosen</p>
  </div>
</div>

<!-- Filter by Course -->
<div class="glass-card p-3 mb-4">
  <form method="GET" action="materi.php" class="row g-2 align-items-center">
    <div class="col-md-9">
      <div class="input-icon-group">
        <i class="bi bi-book input-icon-left"></i>
        <select name="id_mk" class="form-select form-control-lisedu" onchange="this.form.submit()">
          <option value="0">Semua Mata Kuliah</option>
          <?php foreach ($mkList as $mk): ?>
            <option value="<?= $mk['id'] ?>" <?= $filterMK == $mk['id'] ? 'selected' : '' ?>>
              <?= e($mk['kode_mk']) ?> - <?= e($mk['nama_mk']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
    </div>
    <div class="col-md-3">
      <?php if ($filterMK > 0): ?>
        <a href="materi.php" class="btn btn-lisedu-soft w-100"><i class="bi bi-arrow-clockwise me-1"></i> Tampilkan Semua</a>
      <?php else: ?>
        <button type="submit" class="btn btn-lisedu-soft w-100">Filter Materi</button>
      <?php endif; ?>
    </div>
  </form>
</div>

<!-- List of Materials -->
<div class="row g-3">
  <?php if (!empty($materiList)): ?>
    <?php foreach ($materiList as $row): ?>
      <div class="col-md-6 col-lg-4">
        <div class="glass-card p-4 h-100 d-flex flex-column justify-content-between glass-card-hover">
          <div>
            <div class="d-flex justify-content-between align-items-center mb-3">
              <div style="width: 44px; height: 44px; border-radius: 12px; background: #fce7f0; color: #b83265; display: flex; align-items: center; justify-content: center; font-size: 1.4rem;">
                <?php if ($row['tipe_file'] === 'video_link'): ?>
                  <i class="bi bi-play-circle-fill"></i>
                <?php elseif ($row['tipe_file'] === 'pptx'): ?>
                  <i class="bi bi-file-earmark-slides-fill"></i>
                <?php else: ?>
                  <i class="bi bi-file-earmark-pdf-fill"></i>
                <?php endif; ?>
              </div>
              <span class="badge badge-lisedu-pink"><?= strtoupper($row['tipe_file']) ?></span>
            </div>

            <div class="badge badge-lisedu-lavender mb-2" style="font-size: 0.72rem;">
              <?= e($row['nama_mk']) ?>
            </div>

            <h5 class="fw-bold mb-1" style="color: #2d1e26; font-size: 1rem;"><?= e($row['judul_materi']) ?></h5>
            <div class="text-muted small mb-2" style="font-size: 0.74rem;">
              <i class="bi bi-person me-1"></i> Dosen: <?= e($row['nama_dosen']) ?>
            </div>

            <p class="text-muted small mb-3" style="font-size: 0.78rem; line-height: 1.5;">
              <?= e($row['deskripsi'] ?: 'Pelajari materi ini untuk memperkuat pemahaman perkuliahan Anda.') ?>
            </p>
          </div>

          <div class="pt-3 border-top" style="border-color: rgba(240, 215, 226, 0.4) !important;">
            <div class="d-flex justify-content-between align-items-center text-muted small mb-3" style="font-size: 0.74rem;">
              <span><i class="bi bi-hdd me-1"></i> <?= e($row['ukuran_file']) ?></span>
              <span class="badge badge-lisedu-success"><i class="bi bi-check2"></i> Terverifikasi</span>
            </div>

            <?php if ($row['tipe_file'] === 'video_link' && !empty($row['link_eksternal'])): ?>
              <a href="<?= BASE_URL ?>/download_materi.php?id=<?= $row['id'] ?>" target="_blank" class="btn btn-sm btn-lisedu w-100">
                <i class="bi bi-play-circle-fill me-1"></i> Putar Video Perkuliahan
              </a>
            <?php elseif ($row['file_path']): ?>
              <a href="<?= BASE_URL ?>/download_materi.php?id=<?= $row['id'] ?>" class="btn btn-sm btn-lisedu w-100">
                <i class="bi bi-download me-1"></i> Unduh Modul (<?= e($row['ukuran_file']) ?>)
              </a>
            <?php else: ?>
              <button type="button" class="btn btn-sm btn-lisedu w-100" onclick="alert('Berkas materi digital siap dibaca!');">
                <i class="bi bi-book-half me-1"></i> Buka Materi
              </button>
            <?php endif; ?>
          </div>
        </div>
      </div>
    <?php endforeach; ?>
  <?php else: ?>
    <div class="col-12">
      <div class="glass-card p-5 text-center text-muted">
        <i class="bi bi-journal-x fs-1 text-muted d-block mb-2"></i>
        Belum ada materi pembelajaran yang dipublikasikan untuk kategori ini.
      </div>
    </div>
  <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

