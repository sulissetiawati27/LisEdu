<?php
/**
 * LisEdu - Data Master Dosen (CRUD Lengkap)
 */

$pageTitle = 'Data Dosen';
$activeMenu = 'dosen';
require_once __DIR__ . '/../includes/header.php';
check_role(['admin']);

// Handle POST Actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validate_csrf()) {
        set_flash('danger', 'Token keamanan kedaluwarsa. Silakan ulangi.');
        header("Location: dosen.php");
        exit();
    }

    $action = $_POST['action'] ?? '';

    // 1. TAMBAH DOSEN
    if ($action === 'tambah') {
        $nidn     = trim($_POST['nidn'] ?? '');
        $nama     = trim($_POST['nama_dosen'] ?? '');
        $email    = trim($_POST['email'] ?? '');
        $no_hp    = trim($_POST['no_hp'] ?? '');
        $prodi    = trim($_POST['prodi'] ?? 'Teknik Informatika');
        $status   = $_POST['status_dosen'] ?? 'Aktif';
        $password = $_POST['password'] ?? 'password123';

        if (empty($nidn) || empty($nama) || empty($email)) {
            set_flash('danger', 'NIDN, Nama Dosen, dan Email wajib diisi.');
        } else {
            // Check existence
            $exists = fetchOne("SELECT id FROM users WHERE email = ? OR username = ?", [$email, $nidn]);
            if ($exists) {
                set_flash('danger', 'Email atau NIDN sudah terdaftar pada sistem.');
            } else {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                // Insert User
                execute("
                    INSERT INTO users (username, email, password, role, nama_lengkap)
                    VALUES (?, ?, ?, 'dosen', ?)
                ", [$nidn, $email, $hash, $nama]);
                $userId = lastInsertId();

                // Insert Dosen
                execute("
                    INSERT INTO dosen (user_id, nidn, nama_dosen, email, no_hp, prodi, status_dosen)
                    VALUES (?, ?, ?, ?, ?, ?, ?)
                ", [$userId, $nidn, $nama, $email, $no_hp, $prodi, $status]);

                set_flash('success', "Dosen {$nama} ({$nidn}) berhasil ditambahkan!");
            }
        }
        header("Location: dosen.php");
        exit();
    }

    // 2. EDIT DOSEN
    if ($action === 'edit') {
        $id       = (int)($_POST['id'] ?? 0);
        $nidn     = trim($_POST['nidn'] ?? '');
        $nama     = trim($_POST['nama_dosen'] ?? '');
        $email    = trim($_POST['email'] ?? '');
        $no_hp    = trim($_POST['no_hp'] ?? '');
        $prodi    = trim($_POST['prodi'] ?? 'Teknik Informatika');
        $status   = $_POST['status_dosen'] ?? 'Aktif';
        $newPass  = trim($_POST['password'] ?? '');

        $dosen = fetchOne("SELECT * FROM dosen WHERE id = ?", [$id]);
        if ($dosen) {
            if (!empty($newPass)) {
                $hash = password_hash($newPass, PASSWORD_DEFAULT);
                execute("UPDATE users SET email = ?, username = ?, nama_lengkap = ?, password = ? WHERE id = ?", [$email, $nidn, $nama, $hash, $dosen['user_id']]);
            } else {
                execute("UPDATE users SET email = ?, username = ?, nama_lengkap = ? WHERE id = ?", [$email, $nidn, $nama, $dosen['user_id']]);
            }

            execute("
                UPDATE dosen 
                SET nidn = ?, nama_dosen = ?, email = ?, no_hp = ?, prodi = ?, status_dosen = ?
                WHERE id = ?
            ", [$nidn, $nama, $email, $no_hp, $prodi, $status, $id]);

            set_flash('success', "Data dosen {$nama} berhasil diperbarui.");
        }
        header("Location: dosen.php");
        exit();
    }

    // 3. HAPUS DOSEN
    if ($action === 'hapus') {
        $id = (int)($_POST['id'] ?? 0);
        $dosen = fetchOne("SELECT user_id, nama_dosen FROM dosen WHERE id = ?", [$id]);
        if ($dosen) {
            execute("DELETE FROM users WHERE id = ?", [$dosen['user_id']]);
            set_flash('success', "Dosen {$dosen['nama_dosen']} berhasil dihapus dari sistem.");
        }
        header("Location: dosen.php");
        exit();
    }
}

// Search & Filter
$search = trim($_GET['search'] ?? '');
$filterProdi = trim($_GET['prodi'] ?? '');
$filterStatus = trim($_GET['status'] ?? '');

$where = ["1=1"];
$params = [];

if (!empty($search)) {
    $where[] = "(d.nama_dosen LIKE ? OR d.nidn LIKE ? OR d.email LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if (!empty($filterProdi)) {
    $where[] = "d.prodi = ?";
    $params[] = $filterProdi;
}

if (!empty($filterStatus)) {
    $where[] = "d.status_dosen = ?";
    $params[] = $filterStatus;
}

$whereClause = implode(" AND ", $where);

// Pagination
$page = max(1, (int)($_GET['page'] ?? 1));
$limit = 10;
$offset = ($page - 1) * $limit;

$totalRows = fetchOne("SELECT COUNT(*) as count FROM dosen d WHERE $whereClause", $params)['count'] ?? 0;
$totalPages = ceil($totalRows / $limit);

$dosenList = fetchAll("
    SELECT d.*, 
           (SELECT COUNT(*) FROM kelas k WHERE k.id_dosen_pengampu = d.id) as total_kelas,
           (SELECT COUNT(*) FROM materi_pembelajaran m WHERE m.id_dosen = d.id) as total_materi
    FROM dosen d
    WHERE $whereClause
    ORDER BY d.id ASC
    LIMIT $limit OFFSET $offset
", $params);
?>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
  <div>
    <h4 class="fw-bold mb-1" style="color: #2d1e26;">Data Master Dosen</h4>
    <p class="text-muted small mb-0">Kelola tenaga pendidik, NIDN, program studi, dan akun pengajar LisEdu</p>
  </div>
  <button type="button" class="btn btn-lisedu" data-bs-toggle="modal" data-bs-target="#modalTambahDosen">
    <i class="bi bi-person-plus-fill"></i> Tambah Dosen
  </button>
</div>

<!-- Search & Filter Card -->
<div class="glass-card p-3 mb-4">
  <form method="GET" action="dosen.php" class="row g-2 align-items-center">
    <div class="col-md-5">
      <div class="input-icon-group">
        <i class="bi bi-search input-icon-left"></i>
        <input 
          type="text" 
          name="search" 
          class="form-control form-control-lisedu" 
          placeholder="Cari berdasarkan nama, NIDN, atau email..." 
          value="<?= e($search) ?>"
        >
      </div>
    </div>
    <div class="col-md-3">
      <select name="prodi" class="form-select form-control-lisedu">
        <option value="">Semua Program Studi</option>
        <option value="Teknik Informatika" <?= $filterProdi === 'Teknik Informatika' ? 'selected' : '' ?>>Teknik Informatika</option>
        <option value="Sistem Informasi" <?= $filterProdi === 'Sistem Informasi' ? 'selected' : '' ?>>Sistem Informasi</option>
      </select>
    </div>
    <div class="col-md-2">
      <select name="status" class="form-select form-control-lisedu">
        <option value="">Semua Status</option>
        <option value="Aktif" <?= $filterStatus === 'Aktif' ? 'selected' : '' ?>>Aktif</option>
        <option value="Cuti" <?= $filterStatus === 'Cuti' ? 'selected' : '' ?>>Cuti</option>
        <option value="Tugas Belajar" <?= $filterStatus === 'Tugas Belajar' ? 'selected' : '' ?>>Tugas Belajar</option>
      </select>
    </div>
    <div class="col-md-2 d-flex gap-2">
      <button type="submit" class="btn btn-lisedu-soft flex-grow-1">Filter</button>
      <?php if (!empty($search) || !empty($filterProdi) || !empty($filterStatus)): ?>
        <a href="dosen.php" class="btn btn-light" title="Reset"><i class="bi bi-arrow-clockwise"></i></a>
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
          <th>NIDN</th>
          <th>Nama Dosen</th>
          <th>Kontak</th>
          <th>Program Studi</th>
          <th>Beban Mengajar</th>
          <th>Status</th>
          <th class="text-center">Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php if (!empty($dosenList)): ?>
          <?php foreach ($dosenList as $row): ?>
            <tr>
              <td><span class="badge" style="background: #fdf2f6; color: #b83265; font-family: monospace; font-size: 0.85rem;"><?= e($row['nidn']) ?></span></td>
              <td>
                <div class="d-flex align-items-center gap-2">
                  <div style="width: 34px; height: 34px; border-radius: 50%; background: #f3e8ff; color: #7e22ce; display: flex; align-items: center; justify-content: center; font-weight: 600; font-size: 0.85rem;">
                    <?= strtoupper(substr($row['nama_dosen'], 0, 1)) ?>
                  </div>
                  <div>
                    <div class="fw-semibold" style="color: #2d1e26;"><?= e($row['nama_dosen']) ?></div>
                    <div class="text-muted small" style="font-size: 0.75rem;"><?= e($row['email']) ?></div>
                  </div>
                </div>
              </td>
              <td>
                <span class="small text-muted"><i class="bi bi-telephone me-1"></i><?= e($row['no_hp'] ?: '-') ?></span>
              </td>
              <td><?= e($row['prodi']) ?></td>
              <td>
                <span class="badge badge-lisedu-pink"><?= e($row['total_kelas']) ?> Kelas</span>
                <span class="badge badge-lisedu-lavender"><?= e($row['total_materi']) ?> Modul</span>
              </td>
              <td>
                <span class="badge <?= $row['status_dosen'] === 'Aktif' ? 'badge-lisedu-success' : 'badge-lisedu-amber' ?>">
                  <?= e($row['status_dosen']) ?>
                </span>
              </td>
              <td class="text-center">
                <div class="btn-group btn-group-sm">
                  <!-- Edit Button -->
                  <button type="button" class="btn btn-lisedu-soft" data-bs-toggle="modal" data-bs-target="#modalEditDosen<?= $row['id'] ?>" title="Edit">
                    <i class="bi bi-pencil-square"></i>
                  </button>
                  <!-- Delete Button -->
                  <button type="button" class="btn btn-lisedu-soft text-danger" data-bs-toggle="modal" data-bs-target="#modalHapusDosen<?= $row['id'] ?>" title="Hapus">
                    <i class="bi bi-trash"></i>
                  </button>
                </div>

                <!-- Modal Edit Dosen -->
                <div class="modal fade" id="modalEditDosen<?= $row['id'] ?>" tabindex="-1" aria-hidden="true">
                  <div class="modal-dialog modal-dialog-centered">
                    <div class="modal-content glass-modal text-start">
                      <form method="POST" action="dosen.php">
                        <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
                        <input type="hidden" name="action" value="edit">
                        <input type="hidden" name="id" value="<?= $row['id'] ?>">

                        <div class="modal-header glass-modal-header">
                          <h6 class="modal-title fw-bold" style="color: #2d1e26;">Edit Data Dosen</h6>
                          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body glass-modal-body">
                          <div class="mb-3">
                            <label class="form-label small fw-semibold text-muted">NIDN / NIP</label>
                            <input type="text" name="nidn" class="form-control form-control-lisedu" value="<?= e($row['nidn']) ?>" required>
                          </div>
                          <div class="mb-3">
                            <label class="form-label small fw-semibold text-muted">Nama Lengkap & Gelar</label>
                            <input type="text" name="nama_dosen" class="form-control form-control-lisedu" value="<?= e($row['nama_dosen']) ?>" required>
                          </div>
                          <div class="mb-3">
                            <label class="form-label small fw-semibold text-muted">Email Institusi</label>
                            <input type="email" name="email" class="form-control form-control-lisedu" value="<?= e($row['email']) ?>" required>
                          </div>
                          <div class="mb-3">
                            <label class="form-label small fw-semibold text-muted">Nomor Telepon / WhatsApp</label>
                            <input type="text" name="no_hp" class="form-control form-control-lisedu" value="<?= e($row['no_hp']) ?>">
                          </div>
                          <div class="row g-2 mb-3">
                            <div class="col-6">
                              <label class="form-label small fw-semibold text-muted">Program Studi</label>
                              <select name="prodi" class="form-select form-control-lisedu">
                                <option value="Teknik Informatika" <?= $row['prodi'] === 'Teknik Informatika' ? 'selected' : '' ?>>Teknik Informatika</option>
                                <option value="Sistem Informasi" <?= $row['prodi'] === 'Sistem Informasi' ? 'selected' : '' ?>>Sistem Informasi</option>
                              </select>
                            </div>
                            <div class="col-6">
                              <label class="form-label small fw-semibold text-muted">Status Dosen</label>
                              <select name="status_dosen" class="form-select form-control-lisedu">
                                <option value="Aktif" <?= $row['status_dosen'] === 'Aktif' ? 'selected' : '' ?>>Aktif</option>
                                <option value="Cuti" <?= $row['status_dosen'] === 'Cuti' ? 'selected' : '' ?>>Cuti</option>
                                <option value="Tugas Belajar" <?= $row['status_dosen'] === 'Tugas Belajar' ? 'selected' : '' ?>>Tugas Belajar</option>
                              </select>
                            </div>
                          </div>
                          <div class="mb-2">
                            <label class="form-label small fw-semibold text-muted">Ubah Kata Sandi (Kosongkan jika tidak diganti)</label>
                            <input type="password" name="password" class="form-control form-control-lisedu" placeholder="Minimal 6 karakter">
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

                <!-- Modal Hapus Dosen -->
                <div class="modal fade" id="modalHapusDosen<?= $row['id'] ?>" tabindex="-1" aria-hidden="true">
                  <div class="modal-dialog modal-dialog-centered modal-sm">
                    <div class="modal-content glass-modal text-center p-3">
                      <form method="POST" action="dosen.php">
                        <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
                        <input type="hidden" name="action" value="hapus">
                        <input type="hidden" name="id" value="<?= $row['id'] ?>">

                        <div class="my-2">
                          <i class="bi bi-exclamation-triangle-fill text-danger fs-1"></i>
                        </div>
                        <h6 class="fw-bold mb-2">Hapus Data Dosen?</h6>
                        <p class="text-muted small mb-3">
                          Dosen <strong><?= e($row['nama_dosen']) ?></strong> (NIDN: <?= e($row['nidn']) ?>) akan dihapus secara permanen dari sistem.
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
            <td colspan="7" class="text-center py-4 text-muted small">
              Tidak ada data dosen yang cocok dengan kriteria.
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
    <div class="text-muted small">Menampilkan <?= count($dosenList) ?> dari total <?= $totalRows ?> dosen</div>
    <ul class="pagination pagination-sm mb-0">
      <?php for ($i = 1; $i <= $totalPages; $i++): ?>
        <li class="page-item <?= $i == $page ? 'active' : '' ?>">
          <a class="page-link rounded-circle mx-1" href="?page=<?= $i ?>&search=<?= urlencode($search) ?>&prodi=<?= urlencode($filterProdi) ?>&status=<?= urlencode($filterStatus) ?>">
            <?= $i ?>
          </a>
        </li>
      <?php endfor; ?>
    </ul>
  </div>
<?php endif; ?>

<!-- Modal Tambah Dosen -->
<div class="modal fade" id="modalTambahDosen" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content glass-modal text-start">
      <form method="POST" action="dosen.php">
        <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
        <input type="hidden" name="action" value="tambah">

        <div class="modal-header glass-modal-header">
          <h6 class="modal-title fw-bold" style="color: #2d1e26;">Tambah Dosen Baru</h6>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body glass-modal-body">
          <div class="mb-3">
            <label class="form-label small fw-semibold text-muted">NIDN / NIP <span class="text-danger">*</span></label>
            <input type="text" name="nidn" class="form-control form-control-lisedu" placeholder="Contoh: 0412088510" required>
          </div>
          <div class="mb-3">
            <label class="form-label small fw-semibold text-muted">Nama Lengkap & Gelar <span class="text-danger">*</span></label>
            <input type="text" name="nama_dosen" class="form-control form-control-lisedu" placeholder="Dr. ..., M.Cs. / S.Kom., M.T." required>
          </div>
          <div class="mb-3">
            <label class="form-label small fw-semibold text-muted">Email Institusi <span class="text-danger">*</span></label>
            <input type="email" name="email" class="form-control form-control-lisedu" placeholder="nama.dosen@lisedu.ac.id" required>
          </div>
          <div class="mb-3">
            <label class="form-label small fw-semibold text-muted">Nomor Telepon / WhatsApp</label>
            <input type="text" name="no_hp" class="form-control form-control-lisedu" placeholder="08123456789">
          </div>
          <div class="row g-2 mb-3">
            <div class="col-6">
              <label class="form-label small fw-semibold text-muted">Program Studi</label>
              <select name="prodi" class="form-select form-control-lisedu">
                <option value="Teknik Informatika">Teknik Informatika</option>
                <option value="Sistem Informasi">Sistem Informasi</option>
              </select>
            </div>
            <div class="col-6">
              <label class="form-label small fw-semibold text-muted">Status</label>
              <select name="status_dosen" class="form-select form-control-lisedu">
                <option value="Aktif">Aktif</option>
                <option value="Cuti">Cuti</option>
                <option value="Tugas Belajar">Tugas Belajar</option>
              </select>
            </div>
          </div>
          <div class="mb-2">
            <label class="form-label small fw-semibold text-muted">Kata Sandi Akun (Default: password123)</label>
            <input type="password" name="password" class="form-control form-control-lisedu" value="password123">
          </div>
        </div>
        <div class="modal-footer glass-modal-footer">
          <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Batal</button>
          <button type="submit" class="btn btn-lisedu">Simpan Dosen</button>
        </div>
      </form>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

