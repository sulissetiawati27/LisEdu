<?php
/**
 * LisEdu - Data Master Mata Kuliah (CRUD Lengkap)
 */

$pageTitle = 'Data Mata Kuliah';
$activeMenu = 'mata_kuliah';
require_once __DIR__ . '/../includes/header.php';
check_role(['admin']);

// Handle POST Actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validate_csrf()) {
        set_flash('danger', 'Token keamanan kedaluwarsa. Silakan ulangi.');
        redirect("mata_kuliah.php");
    }

    $action = $_POST['action'] ?? '';

    // 1. TAMBAH MATA KULIAH
    if ($action === 'tambah') {
        $kode      = strtoupper(trim($_POST['kode_mk'] ?? ''));
        $nama      = trim($_POST['nama_mk'] ?? '');
        $sks       = (int)($_POST['sks'] ?? 3);
        $semester  = (int)($_POST['semester'] ?? 1);
        $kategori  = !empty($_POST['id_kategori']) ? (int)$_POST['id_kategori'] : null;
        $deskripsi = trim($_POST['deskripsi'] ?? '');

        if (empty($kode) || empty($nama)) {
            set_flash('danger', 'Kode Mata Kuliah dan Nama Mata Kuliah wajib diisi.');
        } else {
            $exists = fetchOne("SELECT id FROM mata_kuliah WHERE kode_mk = ?", [$kode]);
            if ($exists) {
                set_flash('danger', "Kode mata kuliah {$kode} sudah digunakan.");
            } else {
                execute("
                    INSERT INTO mata_kuliah (kode_mk, nama_mk, sks, semester, id_kategori, deskripsi)
                    VALUES (?, ?, ?, ?, ?, ?)
                ", [$kode, $nama, $sks, $semester, $kategori, $deskripsi]);
                set_flash('success', "Mata kuliah {$nama} ({$kode}) berhasil ditambahkan!");
            }
        }
        redirect("mata_kuliah.php");
    }

    // 2. EDIT MATA KULIAH
    if ($action === 'edit') {
        $id        = (int)($_POST['id'] ?? 0);
        $kode      = strtoupper(trim($_POST['kode_mk'] ?? ''));
        $nama      = trim($_POST['nama_mk'] ?? '');
        $sks       = (int)($_POST['sks'] ?? 3);
        $semester  = (int)($_POST['semester'] ?? 1);
        $kategori  = !empty($_POST['id_kategori']) ? (int)$_POST['id_kategori'] : null;
        $deskripsi = trim($_POST['deskripsi'] ?? '');

        execute("
            UPDATE mata_kuliah
            SET kode_mk = ?, nama_mk = ?, sks = ?, semester = ?, id_kategori = ?, deskripsi = ?
            WHERE id = ?
        ", [$kode, $nama, $sks, $semester, $kategori, $deskripsi, $id]);

        set_flash('success', "Mata kuliah {$nama} berhasil diperbarui.");
        redirect("mata_kuliah.php");
    }

    // 3. HAPUS MATA KULIAH
    if ($action === 'hapus') {
        $id = (int)($_POST['id'] ?? 0);
        $mk = fetchOne("SELECT nama_mk FROM mata_kuliah WHERE id = ?", [$id]);
        if ($mk) {
            execute("DELETE FROM mata_kuliah WHERE id = ?", [$id]);
            set_flash('success', "Mata kuliah {$mk['nama_mk']} berhasil dihapus.");
        }
        redirect("mata_kuliah.php");
    }
}

// Search & Filter
$search = trim($_GET['search'] ?? '');
$filterSemester = trim($_GET['semester'] ?? '');
$filterKategori = trim($_GET['kategori'] ?? '');

$where = ["1=1"];
$params = [];

if ($search !== '') {
    if (ctype_digit($search)) {
        // Input angka dianggap ID mata kuliah (pencocokan persis)
        $where[] = "mk.id = ?";
        $params[] = (int)$search;
    } else {
        $where[] = "(mk.nama_mk LIKE ? OR mk.kode_mk LIKE ?)";
        $params[] = "%$search%";
        $params[] = "%$search%";
    }
}

if (!empty($filterSemester)) {
    $where[] = "mk.semester = ?";
    $params[] = $filterSemester;
}

if (!empty($filterKategori)) {
    $where[] = "mk.id_kategori = ?";
    $params[] = $filterKategori;
}

$whereClause = implode(" AND ", $where);

// Pagination
$page = max(1, (int)($_GET['page'] ?? 1));
$limit = 10;
$offset = ($page - 1) * $limit;

$totalRows = fetchOne("SELECT COUNT(*) as count FROM mata_kuliah mk WHERE $whereClause", $params)['count'] ?? 0;
$totalPages = ceil($totalRows / $limit);

$mkList = fetchAll("
    SELECT mk.*, kat.nama_kategori,
           (SELECT COUNT(*) FROM kelas k WHERE k.id_mk = mk.id) as total_kelas_aktif,
           (SELECT GROUP_CONCAT(DISTINCT d.nama_dosen ORDER BY d.nama_dosen SEPARATOR '||')
              FROM kelas k
              JOIN dosen d ON d.id = k.id_dosen_pengampu
             WHERE k.id_mk = mk.id) as dosen_pengampu
    FROM mata_kuliah mk
    LEFT JOIN kategori kat ON mk.id_kategori = kat.id
    WHERE $whereClause
    ORDER BY mk.semester ASC, mk.kode_mk ASC
    LIMIT $limit OFFSET $offset
", $params);

$kategoriList = fetchAll("SELECT * FROM kategori ORDER BY nama_kategori ASC");
?>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
  <div>
    <h4 class="fw-bold mb-1" style="color: #2d1e26;">Data Master Mata Kuliah</h4>
    <p class="text-muted small mb-0">Kelola silabus, bobot SKS, pembagian semester, dan kategori bidang ilmu</p>
  </div>
  <button type="button" class="btn btn-lisedu" data-bs-toggle="modal" data-bs-target="#modalTambahMK">
    <i class="bi bi-journal-plus"></i> Tambah Mata Kuliah
  </button>
</div>

<!-- Search & Filter Card -->
<div class="glass-card p-3 mb-4">
  <form method="GET" action="mata_kuliah.php" class="row g-2 align-items-center">
    <div class="col-md-5">
      <div class="input-icon-group">
        <i class="bi bi-search input-icon-left"></i>
        <input 
          type="text" 
          name="search" 
          class="form-control form-control-lisedu" 
          placeholder="Cari ID, kode, atau nama mata kuliah..." 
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
      <select name="kategori" class="form-select form-control-lisedu">
        <option value="">Semua Kategori</option>
        <?php foreach ($kategoriList as $kat): ?>
          <option value="<?= $kat['id'] ?>" <?= $filterKategori == $kat['id'] ? 'selected' : '' ?>><?= e($kat['nama_kategori']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-md-2 d-flex gap-2">
      <button type="submit" class="btn btn-lisedu-soft flex-grow-1">Filter</button>
      <?php if (!empty($search) || !empty($filterSemester) || !empty($filterKategori)): ?>
        <a href="mata_kuliah.php" class="btn btn-light" title="Reset"><i class="bi bi-arrow-clockwise"></i></a>
      <?php endif; ?>
    </div>
  </form>
</div>

<!-- Data Table -->
<div class="table-lisedu-container mb-4">
  <div class="table-responsive">
    <table class="table-lisedu">
      <thead>
        <tr>
          <th style="width: 70px;">ID</th>
          <th>Kode MK</th>
          <th>Nama Mata Kuliah</th>
          <th>Bobot</th>
          <th>Semester</th>
          <th>Kategori</th>
          <th>Dosen Pengampu</th>
          <th>Kelas Berjalan</th>
          <th class="text-center">Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php if (!empty($mkList)): ?>
          <?php foreach ($mkList as $row): ?>
            <tr>
              <td><span class="badge badge-lisedu-lavender"><?= (int)$row['id'] ?></span></td>
              <td>
                <span class="badge" style="background: #fdf2f6; color: #b83265; font-family: monospace; font-size: 0.85rem; font-weight: 700;">
                  <?= e($row['kode_mk']) ?>
                </span>
              </td>
              <td>
                <div class="fw-semibold" style="color: #2d1e26;"><?= e($row['nama_mk']) ?></div>
                <div class="text-muted small text-truncate" style="max-width: 320px; font-size: 0.75rem;">
                  <?= e($row['deskripsi'] ?: 'Silabus terakreditasi program studi.') ?>
                </div>
              </td>
              <td><span class="badge badge-lisedu-solid"><?= e($row['sks']) ?> SKS</span></td>
              <td><span class="badge badge-lisedu-lavender">Semester <?= e($row['semester']) ?></span></td>
              <td>
                <span class="badge" style="background: #fdf2f6; color: #b83265;">
                  <?= e($row['nama_kategori'] ?? 'Umum') ?>
                </span>
              </td>
              <td>
                <?php $pengampu = !empty($row['dosen_pengampu']) ? explode('||', $row['dosen_pengampu']) : []; ?>
                <?php if (!empty($pengampu)): ?>
                  <?php foreach ($pengampu as $namaDosen): ?>
                    <div class="small" style="color: #2d1e26;"><i class="bi bi-person-badge text-muted"></i> <?= e($namaDosen) ?></div>
                  <?php endforeach; ?>
                <?php else: ?>
                  <span class="text-muted small">Belum ada pengampu</span>
                <?php endif; ?>
              </td>
              <td>
                <span class="badge badge-lisedu-pink"><?= e($row['total_kelas_aktif']) ?> Kelas Aktif</span>
              </td>
              <td class="text-center">
                <div class="btn-group btn-group-sm">
                  <!-- Edit Button -->
                  <button type="button" class="btn btn-lisedu-soft" data-bs-toggle="modal" data-bs-target="#modalEditMK<?= $row['id'] ?>" title="Edit">
                    <i class="bi bi-pencil-square"></i>
                  </button>
                  <!-- Delete Button -->
                  <button type="button" class="btn btn-lisedu-soft text-danger" data-bs-toggle="modal" data-bs-target="#modalHapusMK<?= $row['id'] ?>" title="Hapus">
                    <i class="bi bi-trash"></i>
                  </button>
                </div>

                <!-- Modal Edit Mata Kuliah -->
                <div class="modal fade" id="modalEditMK<?= $row['id'] ?>" tabindex="-1" aria-hidden="true">
                  <div class="modal-dialog modal-dialog-centered">
                    <div class="modal-content glass-modal text-start">
                      <form method="POST" action="mata_kuliah.php">
                        <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
                        <input type="hidden" name="action" value="edit">
                        <input type="hidden" name="id" value="<?= $row['id'] ?>">

                        <div class="modal-header glass-modal-header">
                          <h6 class="modal-title fw-bold" style="color: #2d1e26;">Edit Mata Kuliah</h6>
                          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body glass-modal-body">
                          <div class="row g-2 mb-3">
                            <div class="col-6">
                              <label class="form-label small fw-semibold text-muted">Kode MK</label>
                              <input type="text" name="kode_mk" class="form-control form-control-lisedu" value="<?= e($row['kode_mk']) ?>" required>
                            </div>
                            <div class="col-6">
                              <label class="form-label small fw-semibold text-muted">Bobot SKS</label>
                              <input type="number" name="sks" class="form-control form-control-lisedu" value="<?= e($row['sks']) ?>" min="1" max="6" required>
                            </div>
                          </div>
                          <div class="mb-3">
                            <label class="form-label small fw-semibold text-muted">Nama Mata Kuliah</label>
                            <input type="text" name="nama_mk" class="form-control form-control-lisedu" value="<?= e($row['nama_mk']) ?>" required>
                          </div>
                          <div class="row g-2 mb-3">
                            <div class="col-6">
                              <label class="form-label small fw-semibold text-muted">Semester</label>
                              <select name="semester" class="form-select form-control-lisedu">
                                <?php for ($s = 1; $s <= 8; $s++): ?>
                                  <option value="<?= $s ?>" <?= $row['semester'] == $s ? 'selected' : '' ?>>Semester <?= $s ?></option>
                                <?php endfor; ?>
                              </select>
                            </div>
                            <div class="col-6">
                              <label class="form-label small fw-semibold text-muted">Kategori</label>
                              <select name="id_kategori" class="form-select form-control-lisedu">
                                <option value="">-- Pilih Kategori --</option>
                                <?php foreach ($kategoriList as $kat): ?>
                                  <option value="<?= $kat['id'] ?>" <?= $row['id_kategori'] == $kat['id'] ? 'selected' : '' ?>><?= e($kat['nama_kategori']) ?></option>
                                <?php endforeach; ?>
                              </select>
                            </div>
                          </div>
                          <div class="mb-2">
                            <label class="form-label small fw-semibold text-muted">Deskripsi Silabus</label>
                            <textarea name="deskripsi" class="form-control form-control-lisedu" rows="3"><?= e($row['deskripsi']) ?></textarea>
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

                <!-- Modal Hapus Mata Kuliah -->
                <div class="modal fade" id="modalHapusMK<?= $row['id'] ?>" tabindex="-1" aria-hidden="true">
                  <div class="modal-dialog modal-dialog-centered modal-sm">
                    <div class="modal-content glass-modal text-center p-3">
                      <form method="POST" action="mata_kuliah.php">
                        <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
                        <input type="hidden" name="action" value="hapus">
                        <input type="hidden" name="id" value="<?= $row['id'] ?>">

                        <div class="my-2">
                          <i class="bi bi-exclamation-triangle-fill text-danger fs-1"></i>
                        </div>
                        <h6 class="fw-bold mb-2">Hapus Mata Kuliah?</h6>
                        <p class="text-muted small mb-3">
                          Mata kuliah <strong><?= e($row['nama_mk']) ?></strong> (<?= e($row['kode_mk']) ?>) akan dihapus dari sistem.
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
            <td colspan="9" class="text-center py-4 text-muted small">
              Tidak ada mata kuliah yang cocok dengan kriteria.
            </td>
          </tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Pagination -->
<?php if ($totalPages > 1): ?>
  <div class="d-flex justify-content-between align-items-center">
    <div class="text-muted small">Menampilkan <?= count($mkList) ?> dari total <?= $totalRows ?> mata kuliah</div>
    <ul class="pagination pagination-sm mb-0">
      <?php for ($i = 1; $i <= $totalPages; $i++): ?>
        <li class="page-item <?= $i == $page ? 'active' : '' ?>">
          <a class="page-link rounded-circle mx-1" href="?page=<?= $i ?>&search=<?= urlencode($search) ?>&semester=<?= urlencode($filterSemester) ?>&kategori=<?= urlencode($filterKategori) ?>">
            <?= $i ?>
          </a>
        </li>
      <?php endfor; ?>
    </ul>
  </div>
<?php endif; ?>

<!-- Modal Tambah Mata Kuliah -->
<div class="modal fade" id="modalTambahMK" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content glass-modal text-start">
      <form method="POST" action="mata_kuliah.php">
        <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
        <input type="hidden" name="action" value="tambah">

        <div class="modal-header glass-modal-header">
          <h6 class="modal-title fw-bold" style="color: #2d1e26;">Tambah Mata Kuliah Baru</h6>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body glass-modal-body">
          <div class="row g-2 mb-3">
            <div class="col-6">
              <label class="form-label small fw-semibold text-muted">Kode MK <span class="text-danger">*</span></label>
              <input type="text" name="kode_mk" class="form-control form-control-lisedu" placeholder="Contoh: TIF405" required>
            </div>
            <div class="col-6">
              <label class="form-label small fw-semibold text-muted">Bobot SKS <span class="text-danger">*</span></label>
              <input type="number" name="sks" class="form-control form-control-lisedu" value="3" min="1" max="6" required>
            </div>
          </div>
          <div class="mb-3">
            <label class="form-label small fw-semibold text-muted">Nama Mata Kuliah <span class="text-danger">*</span></label>
            <input type="text" name="nama_mk" class="form-control form-control-lisedu" placeholder="Nama mata kuliah" required>
          </div>
          <div class="row g-2 mb-3">
            <div class="col-6">
              <label class="form-label small fw-semibold text-muted">Semester</label>
              <select name="semester" class="form-select form-control-lisedu">
                <?php for ($s = 1; $s <= 8; $s++): ?>
                  <option value="<?= $s ?>">Semester <?= $s ?></option>
                <?php endfor; ?>
              </select>
            </div>
            <div class="col-6">
              <label class="form-label small fw-semibold text-muted">Kategori</label>
              <select name="id_kategori" class="form-select form-control-lisedu">
                <option value="">-- Pilih Kategori --</option>
                <?php foreach ($kategoriList as $kat): ?>
                  <option value="<?= $kat['id'] ?>"><?= e($kat['nama_kategori']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>
          <div class="mb-2">
            <label class="form-label small fw-semibold text-muted">Deskripsi Silabus</label>
            <textarea name="deskripsi" class="form-control form-control-lisedu" rows="3" placeholder="Ringkasan capaian pembelajaran..."></textarea>
          </div>
        </div>
        <div class="modal-footer glass-modal-footer">
          <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Batal</button>
          <button type="submit" class="btn btn-lisedu">Simpan Mata Kuliah</button>
        </div>
      </form>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

