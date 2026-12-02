<?php
/**
 * LisEdu - Data Master Kelas (CRUD Lengkap)
 */

$pageTitle = 'Data Kelas';
$activeMenu = 'kelas';
require_once __DIR__ . '/../includes/header.php';
check_role(['admin']);

// Handle POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validate_csrf()) {
        set_flash('danger', 'Token keamanan kedaluwarsa. Silakan ulangi.');
        header("Location: kelas.php");
        exit();
    }

    $action = $_POST['action'] ?? '';

    // TAMBAH KELAS
    if ($action === 'tambah') {
        $kode    = strtoupper(trim($_POST['kode_kelas'] ?? ''));
        $nama    = trim($_POST['nama_kelas'] ?? '');
        $prodi   = trim($_POST['prodi'] ?? 'Teknik Informatika');
        $sem     = (int)($_POST['semester'] ?? 1);
        $ta      = trim($_POST['tahun_akademik'] ?? '2024/2025 Genap');
        $idDosen = !empty($_POST['id_dosen_pengampu']) ? (int)$_POST['id_dosen_pengampu'] : null;
        $idMK    = !empty($_POST['id_mk']) ? (int)$_POST['id_mk'] : null;
        $hari    = $_POST['hari'] ?? 'Senin';
        $mulai   = $_POST['jam_mulai'] ?? '08:00';
        $selesai = $_POST['jam_selesai'] ?? '10:30';
        $ruang   = trim($_POST['ruangan'] ?? 'Lab Rekayasa 302');
        $kuota   = (int)($_POST['kuota'] ?? 40);

        if (empty($kode) || empty($nama)) {
            set_flash('danger', 'Kode Kelas dan Nama Kelas wajib diisi.');
        } else {
            $exists = fetchOne("SELECT id FROM kelas WHERE kode_kelas = ?", [$kode]);
            if ($exists) {
                set_flash('danger', "Kode kelas {$kode} sudah terdaftar.");
            } else {
                execute("
                    INSERT INTO kelas (kode_kelas, nama_kelas, prodi, semester, tahun_akademik, id_dosen_pengampu, id_mk, hari, jam_mulai, jam_selesai, ruangan, kuota)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ", [$kode, $nama, $prodi, $sem, $ta, $idDosen, $idMK, $hari, $mulai, $selesai, $ruang, $kuota]);
                set_flash('success', "Kelas {$nama} ({$kode}) berhasil ditambahkan!");
            }
        }
        header("Location: kelas.php");
        exit();
    }

    // EDIT KELAS
    if ($action === 'edit') {
        $id      = (int)($_POST['id'] ?? 0);
        $kode    = strtoupper(trim($_POST['kode_kelas'] ?? ''));
        $nama    = trim($_POST['nama_kelas'] ?? '');
        $prodi   = trim($_POST['prodi'] ?? 'Teknik Informatika');
        $sem     = (int)($_POST['semester'] ?? 1);
        $ta      = trim($_POST['tahun_akademik'] ?? '2024/2025 Genap');
        $idDosen = !empty($_POST['id_dosen_pengampu']) ? (int)$_POST['id_dosen_pengampu'] : null;
        $idMK    = !empty($_POST['id_mk']) ? (int)$_POST['id_mk'] : null;
        $hari    = $_POST['hari'] ?? 'Senin';
        $mulai   = $_POST['jam_mulai'] ?? '08:00';
        $selesai = $_POST['jam_selesai'] ?? '10:30';
        $ruang   = trim($_POST['ruangan'] ?? 'Lab Rekayasa 302');
        $kuota   = (int)($_POST['kuota'] ?? 40);

        execute("
            UPDATE kelas
            SET kode_kelas = ?, nama_kelas = ?, prodi = ?, semester = ?, tahun_akademik = ?, id_dosen_pengampu = ?, id_mk = ?, hari = ?, jam_mulai = ?, jam_selesai = ?, ruangan = ?, kuota = ?
            WHERE id = ?
        ", [$kode, $nama, $prodi, $sem, $ta, $idDosen, $idMK, $hari, $mulai, $selesai, $ruang, $kuota, $id]);

        set_flash('success', "Data kelas {$nama} berhasil diperbarui.");
        header("Location: kelas.php");
        exit();
    }

    // HAPUS KELAS
    if ($action === 'hapus') {
        $id = (int)($_POST['id'] ?? 0);
        execute("DELETE FROM kelas WHERE id = ?", [$id]);
        set_flash('success', "Kelas berhasil dihapus.");
        header("Location: kelas.php");
        exit();
    }
}

// Search & Filter
$search = trim($_GET['search'] ?? '');
$filterSemester = trim($_GET['semester'] ?? '');
$filterHari = trim($_GET['hari'] ?? '');

$where = ["1=1"];
$params = [];

if (!empty($search)) {
    $where[] = "(k.nama_kelas LIKE ? OR k.kode_kelas LIKE ? OR mk.nama_mk LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if (!empty($filterSemester)) {
    $where[] = "k.semester = ?";
    $params[] = $filterSemester;
}

if (!empty($filterHari)) {
    $where[] = "k.hari = ?";
    $params[] = $filterHari;
}

$whereClause = implode(" AND ", $where);

// Pagination
$page = max(1, (int)($_GET['page'] ?? 1));
$limit = 10;
$offset = ($page - 1) * $limit;

$totalRows = fetchOne("SELECT COUNT(*) as count FROM kelas k LEFT JOIN mata_kuliah mk ON k.id_mk = mk.id WHERE $whereClause", $params)['count'] ?? 0;
$totalPages = ceil($totalRows / $limit);

$kelasList = fetchAll("
    SELECT k.*, mk.nama_mk, mk.kode_mk, d.nama_dosen,
           (SELECT COUNT(*) FROM peserta_kelas pk WHERE pk.id_kelas = k.id) as total_peserta
    FROM kelas k
    LEFT JOIN mata_kuliah mk ON k.id_mk = mk.id
    LEFT JOIN dosen d ON k.id_dosen_pengampu = d.id
    WHERE $whereClause
    ORDER BY k.semester ASC, k.kode_kelas ASC
    LIMIT $limit OFFSET $offset
", $params);

$dosenList = fetchAll("SELECT id, nidn, nama_dosen FROM dosen ORDER BY nama_dosen ASC");
$mkList = fetchAll("SELECT id, kode_mk, nama_mk FROM mata_kuliah ORDER BY nama_mk ASC");
?>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
  <div>
    <h4 class="fw-bold mb-1" style="color: #2d1e26;">Data Master Kelas</h4>
    <p class="text-muted small mb-0">Kelola ruang kuliah, jadwal, dosen pengampu, dan kuota mahasiswa</p>
  </div>
  <button type="button" class="btn btn-lisedu" data-bs-toggle="modal" data-bs-target="#modalTambahKelas">
    <i class="bi bi-door-open-fill"></i> Tambah Kelas Baru
  </button>
</div>

<!-- Search & Filter Card -->
<div class="glass-card p-3 mb-4">
  <form method="GET" action="kelas.php" class="row g-2 align-items-center">
    <div class="col-md-5">
      <div class="input-icon-group">
        <i class="bi bi-search input-icon-left"></i>
        <input 
          type="text" 
          name="search" 
          class="form-control form-control-lisedu" 
          placeholder="Cari kode kelas, nama kelas, atau MK..." 
          value="<?= e($search) ?>"
        >
      </div>
    </div>
    <div class="col-md-3">
      <select name="semester" class="form-select form-control-lisedu">
        <option value="">Semua Semester</option>
        <?php for ($s = 1; $s <= 8; $s++): ?>
          <option value="<?= $s ?>" <?= $filterSemester == $s ? 'selected' : '' ?>>Semester <?= $s ?></option>
        <?php endfor; ?>
      </select>
    </div>
    <div class="col-md-2">
      <select name="hari" class="form-select form-control-lisedu">
        <option value="">Semua Hari</option>
        <option value="Senin" <?= $filterHari === 'Senin' ? 'selected' : '' ?>>Senin</option>
        <option value="Selasa" <?= $filterHari === 'Selasa' ? 'selected' : '' ?>>Selasa</option>
        <option value="Rabu" <?= $filterHari === 'Rabu' ? 'selected' : '' ?>>Rabu</option>
        <option value="Kamis" <?= $filterHari === 'Kamis' ? 'selected' : '' ?>>Kamis</option>
        <option value="Jumat" <?= $filterHari === 'Jumat' ? 'selected' : '' ?>>Jumat</option>
        <option value="Sabtu" <?= $filterHari === 'Sabtu' ? 'selected' : '' ?>>Sabtu</option>
      </select>
    </div>
    <div class="col-md-2 d-flex gap-2">
      <button type="submit" class="btn btn-lisedu-soft flex-grow-1">Filter</button>
      <?php if (!empty($search) || !empty($filterSemester) || !empty($filterHari)): ?>
        <a href="kelas.php" class="btn btn-light" title="Reset"><i class="bi bi-arrow-clockwise"></i></a>
      <?php endif; ?>
    </div>
  </form>
</div>

<!-- Table -->
<div class="table-lisedu-container mb-4">
  <div class="table-responsive">
    <table class="table-lisedu">
      <thead>
        <tr>
          <th>Kode Kelas</th>
          <th>Nama Kelas & Mata Kuliah</th>
          <th>Dosen Pengampu</th>
          <th>Jadwal & Ruang</th>
          <th>Kapasitas</th>
          <th>Semester</th>
          <th class="text-center">Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php if (!empty($kelasList)): ?>
          <?php foreach ($kelasList as $row): ?>
            <tr>
              <td>
                <span class="badge" style="background: #fdf2f6; color: #b83265; font-family: monospace; font-size: 0.85rem; font-weight: 700;">
                  <?= e($row['kode_kelas']) ?>
                </span>
              </td>
              <td>
                <div class="fw-semibold" style="color: #2d1e26;"><?= e($row['nama_kelas']) ?></div>
                <div class="text-muted small" style="font-size: 0.75rem;">
                  <i class="bi bi-book me-1"></i><?= e($row['nama_mk'] ?? 'Mata Kuliah Belum Terhubung') ?>
                </div>
              </td>
              <td>
                <div class="small fw-medium" style="color: #2d1e26;"><?= e($row['nama_dosen'] ?? 'Belum Ditugaskan') ?></div>
                <div class="text-muted small" style="font-size: 0.72rem;"><?= e($row['tahun_akademik']) ?></div>
              </td>
              <td>
                <div class="small fw-semibold text-muted">
                  <i class="bi bi-calendar3 me-1 text-primary"></i> <?= e($row['hari']) ?>, <?= substr($row['jam_mulai'], 0, 5) ?> - <?= substr($row['jam_selesai'], 0, 5) ?>
                </div>
                <div class="text-muted small" style="font-size: 0.72rem;">
                  <i class="bi bi-geo-alt me-1 text-danger"></i> <?= e($row['ruangan']) ?>
                </div>
              </td>
              <td>
                <span class="badge badge-lisedu-pink"><?= e($row['total_peserta']) ?> / <?= e($row['kuota']) ?> Mhs</span>
              </td>
              <td><span class="badge badge-lisedu-lavender">Semester <?= e($row['semester']) ?></span></td>
              <td class="text-center">
                <div class="btn-group btn-group-sm">
                  <!-- Manage Students in Class -->
                  <a href="<?= BASE_URL ?>/admin/manajemen_kelas.php?id_kelas=<?= $row['id'] ?>" class="btn btn-lisedu-soft" title="Kelola Mahasiswa Kelas">
                    <i class="bi bi-people"></i>
                  </a>
                  <!-- Edit Button -->
                  <button type="button" class="btn btn-lisedu-soft" data-bs-toggle="modal" data-bs-target="#modalEditKelas<?= $row['id'] ?>" title="Edit">
                    <i class="bi bi-pencil-square"></i>
                  </button>
                  <!-- Delete Button -->
                  <button type="button" class="btn btn-lisedu-soft text-danger" data-bs-toggle="modal" data-bs-target="#modalHapusKelas<?= $row['id'] ?>" title="Hapus">
                    <i class="bi bi-trash"></i>
                  </button>
                </div>

                <!-- Modal Edit Kelas -->
                <div class="modal fade" id="modalEditKelas<?= $row['id'] ?>" tabindex="-1" aria-hidden="true">
                  <div class="modal-dialog modal-dialog-centered">
                    <div class="modal-content glass-modal text-start">
                      <form method="POST" action="kelas.php">
                        <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
                        <input type="hidden" name="action" value="edit">
                        <input type="hidden" name="id" value="<?= $row['id'] ?>">

                        <div class="modal-header glass-modal-header">
                          <h6 class="modal-title fw-bold" style="color: #2d1e26;">Edit Data Kelas</h6>
                          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body glass-modal-body">
                          <div class="row g-2 mb-3">
                            <div class="col-6">
                              <label class="form-label small fw-semibold text-muted">Kode Kelas</label>
                              <input type="text" name="kode_kelas" class="form-control form-control-lisedu" value="<?= e($row['kode_kelas']) ?>" required>
                            </div>
                            <div class="col-6">
                              <label class="form-label small fw-semibold text-muted">Semester</label>
                              <select name="semester" class="form-select form-control-lisedu">
                                <?php for ($s = 1; $s <= 8; $s++): ?>
                                  <option value="<?= $s ?>" <?= $row['semester'] == $s ? 'selected' : '' ?>>Semester <?= $s ?></option>
                                <?php endfor; ?>
                              </select>
                            </div>
                          </div>
                          <div class="mb-3">
                            <label class="form-label small fw-semibold text-muted">Nama Kelas</label>
                            <input type="text" name="nama_kelas" class="form-control form-control-lisedu" value="<?= e($row['nama_kelas']) ?>" required>
                          </div>
                          <div class="mb-3">
                            <label class="form-label small fw-semibold text-muted">Mata Kuliah</label>
                            <select name="id_mk" class="form-select form-control-lisedu">
                              <option value="">-- Pilih Mata Kuliah --</option>
                              <?php foreach ($mkList as $mk): ?>
                                <option value="<?= $mk['id'] ?>" <?= $row['id_mk'] == $mk['id'] ? 'selected' : '' ?>>
                                  <?= e($mk['kode_mk']) ?> - <?= e($mk['nama_mk']) ?>
                                </option>
                              <?php endforeach; ?>
                            </select>
                          </div>
                          <div class="mb-3">
                            <label class="form-label small fw-semibold text-muted">Dosen Pengampu</label>
                            <select name="id_dosen_pengampu" class="form-select form-control-lisedu">
                              <option value="">-- Pilih Dosen Pengampu --</option>
                              <?php foreach ($dosenList as $d): ?>
                                <option value="<?= $d['id'] ?>" <?= $row['id_dosen_pengampu'] == $d['id'] ? 'selected' : '' ?>>
                                  <?= e($d['nama_dosen']) ?> (<?= e($d['nidn']) ?>)
                                </option>
                              <?php endforeach; ?>
                            </select>
                          </div>
                          <div class="row g-2 mb-3">
                            <div class="col-4">
                              <label class="form-label small fw-semibold text-muted">Hari</label>
                              <select name="hari" class="form-select form-control-lisedu">
                                <?php foreach (['Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'] as $h): ?>
                                  <option value="<?= $h ?>" <?= $row['hari'] === $h ? 'selected' : '' ?>><?= $h ?></option>
                                <?php endforeach; ?>
                              </select>
                            </div>
                            <div class="col-4">
                              <label class="form-label small fw-semibold text-muted">Mulai</label>
                              <input type="time" name="jam_mulai" class="form-control form-control-lisedu" value="<?= substr($row['jam_mulai'], 0, 5) ?>">
                            </div>
                            <div class="col-4">
                              <label class="form-label small fw-semibold text-muted">Selesai</label>
                              <input type="time" name="jam_selesai" class="form-control form-control-lisedu" value="<?= substr($row['jam_selesai'], 0, 5) ?>">
                            </div>
                          </div>
                          <div class="row g-2 mb-3">
                            <div class="col-8">
                              <label class="form-label small fw-semibold text-muted">Ruangan</label>
                              <input type="text" name="ruangan" class="form-control form-control-lisedu" value="<?= e($row['ruangan']) ?>">
                            </div>
                            <div class="col-4">
                              <label class="form-label small fw-semibold text-muted">Kuota</label>
                              <input type="number" name="kuota" class="form-control form-control-lisedu" value="<?= e($row['kuota']) ?>">
                            </div>
                          </div>
                        </div>
                        <div class="modal-footer glass-modal-footer">
                          <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Batal</button>
                          <button type="submit" class="btn btn-lisedu">Simpan Perubahan</button>
                        </div>
                      </form>
                    </div>
                  </div>
                </div>

                <!-- Modal Hapus Kelas -->
                <div class="modal fade" id="modalHapusKelas<?= $row['id'] ?>" tabindex="-1" aria-hidden="true">
                  <div class="modal-dialog modal-dialog-centered modal-sm">
                    <div class="modal-content glass-modal text-center p-3">
                      <form method="POST" action="kelas.php">
                        <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
                        <input type="hidden" name="action" value="hapus">
                        <input type="hidden" name="id" value="<?= $row['id'] ?>">

                        <div class="my-2">
                          <i class="bi bi-exclamation-triangle-fill text-danger fs-1"></i>
                        </div>
                        <h6 class="fw-bold mb-2">Hapus Kelas?</h6>
                        <p class="text-muted small mb-3">
                          Kelas <strong><?= e($row['nama_kelas']) ?></strong> (<?= e($row['kode_kelas']) ?>) akan dihapus dari sistem.
                        </p>
                        <div class="d-flex justify-content-center gap-2">
                          <button type="button" class="btn btn-light rounded-pill px-3" data-bs-dismiss="modal">Batal</button>
                          <button type="submit" class="btn btn-danger rounded-pill px-3">Hapus</button>
                        </div>
                      </form>
                    </div>
                  </div>
                </div>

              </td>
            </tr>
          <?php endforeach; ?>
        <?php else: ?>
          <tr>
            <td colspan="7" class="text-center py-4 text-muted small">Belum ada kelas yang cocok dengan kriteria pencarian.</td>
          </tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Pagination -->
<?php if ($totalPages > 1): ?>
  <div class="d-flex justify-content-between align-items-center">
    <div class="text-muted small">Menampilkan <?= count($kelasList) ?> dari total <?= $totalRows ?> kelas</div>
    <ul class="pagination pagination-sm mb-0">
      <?php for ($i = 1; $i <= $totalPages; $i++): ?>
        <li class="page-item <?= $i == $page ? 'active' : '' ?>">
          <a class="page-link rounded-circle mx-1" href="?page=<?= $i ?>&search=<?= urlencode($search) ?>&semester=<?= urlencode($filterSemester) ?>&hari=<?= urlencode($filterHari) ?>">
            <?= $i ?>
          </a>
        </li>
      <?php endfor; ?>
    </ul>
  </div>
<?php endif; ?>

<!-- Modal Tambah Kelas -->
<div class="modal fade" id="modalTambahKelas" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content glass-modal text-start">
      <form method="POST" action="kelas.php">
        <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
        <input type="hidden" name="action" value="tambah">

        <div class="modal-header glass-modal-header">
          <h6 class="modal-title fw-bold" style="color: #2d1e26;">Tambah Kelas Baru</h6>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body glass-modal-body">
          <div class="row g-2 mb-3">
            <div class="col-6">
              <label class="form-label small fw-semibold text-muted">Kode Kelas <span class="text-danger">*</span></label>
              <input type="text" name="kode_kelas" class="form-control form-control-lisedu" placeholder="Contoh: TI-05" required>
            </div>
            <div class="col-6">
              <label class="form-label small fw-semibold text-muted">Semester</label>
              <select name="semester" class="form-select form-control-lisedu">
                <?php for ($s = 1; $s <= 8; $s++): ?>
                  <option value="<?= $s ?>">Semester <?= $s ?></option>
                <?php endfor; ?>
              </select>
            </div>
          </div>
          <div class="mb-3">
            <label class="form-label small fw-semibold text-muted">Nama Kelas <span class="text-danger">*</span></label>
            <input type="text" name="nama_kelas" class="form-control form-control-lisedu" placeholder="Contoh: TI-05 Pemrograman Web" required>
          </div>
          <div class="mb-3">
            <label class="form-label small fw-semibold text-muted">Mata Kuliah</label>
            <select name="id_mk" class="form-select form-control-lisedu">
              <option value="">-- Pilih Mata Kuliah --</option>
              <?php foreach ($mkList as $mk): ?>
                <option value="<?= $mk['id'] ?>"><?= e($mk['kode_mk']) ?> - <?= e($mk['nama_mk']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="mb-3">
            <label class="form-label small fw-semibold text-muted">Dosen Pengampu</label>
            <select name="id_dosen_pengampu" class="form-select form-control-lisedu">
              <option value="">-- Pilih Dosen Pengampu --</option>
              <?php foreach ($dosenList as $d): ?>
                <option value="<?= $d['id'] ?>"><?= e($d['nama_dosen']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="row g-2 mb-3">
            <div class="col-4">
              <label class="form-label small fw-semibold text-muted">Hari</label>
              <select name="hari" class="form-select form-control-lisedu">
                <?php foreach (['Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'] as $h): ?>
                  <option value="<?= $h ?>"><?= $h ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-4">
              <label class="form-label small fw-semibold text-muted">Mulai</label>
              <input type="time" name="jam_mulai" class="form-control form-control-lisedu" value="08:00">
            </div>
            <div class="col-4">
              <label class="form-label small fw-semibold text-muted">Selesai</label>
              <input type="time" name="jam_selesai" class="form-control form-control-lisedu" value="10:30">
            </div>
          </div>
          <div class="row g-2 mb-3">
            <div class="col-8">
              <label class="form-label small fw-semibold text-muted">Ruangan</label>
              <input type="text" name="ruangan" class="form-control form-control-lisedu" value="Ruang Lab Rekayasa 302">
            </div>
            <div class="col-4">
              <label class="form-label small fw-semibold text-muted">Kuota</label>
              <input type="number" name="kuota" class="form-control form-control-lisedu" value="40">
            </div>
          </div>
        </div>
        <div class="modal-footer glass-modal-footer">
          <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Batal</button>
          <button type="submit" class="btn btn-lisedu">Simpan Kelas</button>
        </div>
      </form>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

