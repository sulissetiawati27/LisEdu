<?php
/**
 * LisEdu - Data Mahasiswa (Portal Dosen)
 * Dosen dapat melihat daftar mahasiswa dalam kelas yang diampu tanpa mengubah data master
 */

$pageTitle = 'Data Mahasiswa Bimbingan';
$activeMenu = 'mahasiswa';
require_once __DIR__ . '/../includes/header.php';
check_role(['dosen']);

$dosenId = $user['profile']['id'] ?? 0;
$filterKelas = (int)($_GET['id_kelas'] ?? 0);
$search = trim($_GET['search'] ?? '');

$kelasList = fetchAll("
    SELECT id, kode_kelas, nama_kelas 
    FROM kelas 
    WHERE id_dosen_pengampu = ? OR ? = 0
    ORDER BY kode_kelas ASC
", [$dosenId, $dosenId]);

if (empty($kelasList)) {
    $kelasList = fetchAll("SELECT id, kode_kelas, nama_kelas FROM kelas ORDER BY kode_kelas ASC");
}

$where = ["(k.id_dosen_pengampu = ? OR ? = 0)"];
$params = [$dosenId, $dosenId];

if ($filterKelas > 0) {
    $where[] = "pk.id_kelas = ?";
    $params[] = $filterKelas;
}

if (!empty($search)) {
    $where[] = "(m.nama_lengkap LIKE ? OR m.nim LIKE ? OR m.email LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

$whereClause = implode(" AND ", $where);

$students = fetchAll("
    SELECT m.*, k.kode_kelas, k.nama_kelas, pk.status_kehadiran
    FROM peserta_kelas pk
    JOIN mahasiswa m ON pk.id_mahasiswa = m.id
    JOIN kelas k ON pk.id_kelas = k.id
    WHERE $whereClause
    ORDER BY k.kode_kelas ASC, m.nama_lengkap ASC
", $params);
?>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
  <div>
    <h4 class="fw-bold mb-1" style="color: #2d1e26;">Data Mahasiswa Kelas</h4>
    <p class="text-muted small mb-0">Daftar mahasiswa terdaftar pada kelas mata kuliah yang Anda bimbing</p>
  </div>
</div>

<!-- Search & Class Filter -->
<div class="glass-card p-3 mb-4">
  <form method="GET" action="mahasiswa.php" class="row g-2 align-items-center">
    <div class="col-md-6">
      <div class="input-icon-group">
        <i class="bi bi-search input-icon-left"></i>
        <input 
          type="text" 
          name="search" 
          class="form-control form-control-lisedu" 
          placeholder="Cari nama, NIM, atau email mahasiswa..." 
          value="<?= e($search) ?>"
        >
      </div>
    </div>
    <div class="col-md-4">
      <select name="id_kelas" class="form-select form-control-lisedu">
        <option value="0">Semua Kelas yang Diampu</option>
        <?php foreach ($kelasList as $k): ?>
          <option value="<?= $k['id'] ?>" <?= $filterKelas == $k['id'] ? 'selected' : '' ?>>
            <?= e($k['kode_kelas']) ?> - <?= e($k['nama_kelas']) ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-md-2 d-flex gap-2">
      <button type="submit" class="btn btn-lisedu-soft flex-grow-1">Filter</button>
      <?php if (!empty($search) || $filterKelas > 0): ?>
        <a href="mahasiswa.php" class="btn btn-light" title="Reset"><i class="bi bi-arrow-clockwise"></i></a>
      <?php endif; ?>
    </div>
  </form>
</div>

<!-- Students Table -->
<div class="table-lisedu-container mb-4">
  <div class="table-responsive">
    <table class="table-lisedu">
      <thead>
        <tr>
          <th>Mahasiswa</th>
          <th>NIM</th>
          <th>Kelas</th>
          <th>Program Studi</th>
          <th>Semester</th>
          <th>Kehadiran</th>
          <th class="text-center">Detail</th>
        </tr>
      </thead>
      <tbody>
        <?php if (!empty($students)): ?>
          <?php foreach ($students as $row): ?>
            <tr>
              <td>
                <div class="d-flex align-items-center gap-2">
                  <div style="width: 36px; height: 36px; border-radius: 50%; background: #fce7f0; color: #b83265; display: flex; align-items: center; justify-content: center; font-weight: 600; font-size: 0.9rem;">
                    <?= strtoupper(substr($row['nama_lengkap'], 0, 1)) ?>
                  </div>
                  <div>
                    <div class="fw-semibold" style="color: #2d1e26;"><?= e($row['nama_lengkap']) ?></div>
                    <div class="text-muted small" style="font-size: 0.74rem;"><?= e($row['email']) ?></div>
                  </div>
                </div>
              </td>
              <td><span class="badge" style="background: #fdf2f6; color: #b83265; font-family: monospace; font-size: 0.82rem;"><?= e($row['nim']) ?></span></td>
              <td>
                <span class="badge" style="background: #fdf2f6; color: #b83265; font-weight: 600;">
                  <?= e($row['kode_kelas']) ?>
                </span>
              </td>
              <td><?= e($row['prodi']) ?></td>
              <td><span class="badge badge-lisedu-lavender">Semester <?= e($row['semester_aktif']) ?></span></td>
              <td><span class="badge badge-lisedu-success"><?= e($row['status_kehadiran']) ?></span></td>
              <td class="text-center">
                <button type="button" class="btn btn-sm btn-lisedu-soft" data-bs-toggle="modal" data-bs-target="#modalDetailMhs<?= $row['id'] ?>">
                  <i class="bi bi-info-circle"></i> Info
                </button>

                <!-- Modal Detail Mahasiswa for Lecturer -->
                <div class="modal fade" id="modalDetailMhs<?= $row['id'] ?>" tabindex="-1" aria-hidden="true">
                  <div class="modal-dialog modal-dialog-centered">
                    <div class="modal-content glass-modal text-start">
                      <div class="modal-header glass-modal-header">
                        <h6 class="modal-title fw-bold" style="color: #2d1e26;">Informasi Mahasiswa</h6>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                      </div>
                      <div class="modal-body glass-modal-body">
                        <div class="text-center mb-3">
                          <div style="width: 64px; height: 64px; border-radius: 50%; background: #fce7f0; color: #b83265; display: inline-flex; align-items: center; justify-content: center; font-size: 1.8rem; font-weight: 700;">
                            <?= strtoupper(substr($row['nama_lengkap'], 0, 1)) ?>
                          </div>
                          <h5 class="fw-bold mt-2 mb-0"><?= e($row['nama_lengkap']) ?></h5>
                          <span class="text-muted small">NIM: <?= e($row['nim']) ?></span>
                        </div>

                        <ul class="list-group list-group-flush rounded-4">
                          <li class="list-group-item d-flex justify-content-between px-0 bg-transparent">
                            <span class="text-muted small">Program Studi:</span>
                            <span class="fw-semibold small"><?= e($row['prodi']) ?></span>
                          </li>
                          <li class="list-group-item d-flex justify-content-between px-0 bg-transparent">
                            <span class="text-muted small">Semester:</span>
                            <span class="fw-semibold small">Semester <?= e($row['semester_aktif']) ?></span>
                          </li>
                          <li class="list-group-item d-flex justify-content-between px-0 bg-transparent">
                            <span class="text-muted small">Kelas:</span>
                            <span class="fw-semibold small"><?= e($row['nama_kelas']) ?></span>
                          </li>
                          <li class="list-group-item d-flex justify-content-between px-0 bg-transparent">
                            <span class="text-muted small">Status:</span>
                            <span class="badge badge-lisedu-success"><?= e($row['status_mahasiswa']) ?></span>
                          </li>
                        </ul>
                      </div>
                      <div class="modal-footer glass-modal-footer">
                        <button type="button" class="btn btn-lisedu-soft rounded-pill px-4" data-bs-dismiss="modal">Tutup</button>
                      </div>
                    </div>
                  </div>
                </div>

              </td>
            </tr>
          <?php endforeach; ?>
        <?php else: ?>
          <tr>
            <td colspan="7" class="text-center py-4 text-muted small">Belum ada mahasiswa yang sesuai kriteria.</td>
          </tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

