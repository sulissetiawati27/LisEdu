<?php
/**
 * LisEdu - Data Master Mahasiswa (CRUD Lengkap)
 */

$pageTitle = 'Data Mahasiswa';
$activeMenu = 'mahasiswa';
require_once __DIR__ . '/../includes/header.php';
check_role(['admin']);

// Handle POST Actions (Create, Update, Delete)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validate_csrf()) {
        set_flash('danger', 'Token keamanan kedaluwarsa. Silakan ulangi.');
        header("Location: mahasiswa.php");
        exit();
    }

    $action = $_POST['action'] ?? '';

    // 1. TAMBAH MAHASISWA
    if ($action === 'tambah') {
        $nim       = trim($_POST['nim'] ?? '');
        $nama      = trim($_POST['nama_lengkap'] ?? '');
        $email     = trim($_POST['email'] ?? '');
        $password  = $_POST['password'] ?? 'password123';
        $jk        = $_POST['jenis_kelamin'] ?? 'P';
        $prodi     = trim($_POST['prodi'] ?? 'Teknik Informatika');
        $semester  = (int)($_POST['semester_aktif'] ?? 1);
        $kelasId   = !empty($_POST['id_kelas_aktif']) ? (int)$_POST['id_kelas_aktif'] : null;
        $status    = $_POST['status_mahasiswa'] ?? 'Aktif';

        if (empty($nim) || empty($nama) || empty($email)) {
            set_flash('danger', 'NIM, Nama Lengkap, dan Email wajib diisi.');
        } else {
            // Check if NIM or Email exists
            $exists = fetchOne("SELECT id FROM users WHERE email = ? OR username = ?", [$email, $nim]);
            if ($exists) {
                set_flash('danger', 'Email atau NIM sudah terdaftar pada sistem.');
            } else {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                // Insert User
                execute("
                    INSERT INTO users (username, email, password, role, nama_lengkap) 
                    VALUES (?, ?, ?, 'mahasiswa', ?)
                ", [$nim, $email, $hash, $nama]);
                $userId = lastInsertId();

                // Insert Mahasiswa
                execute("
                    INSERT INTO mahasiswa (user_id, nim, nama_lengkap, email, jenis_kelamin, prodi, semester_aktif, id_kelas_aktif, status_mahasiswa, ipk)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 3.50)
                ", [$userId, $nim, $nama, $email, $jk, $prodi, $semester, $kelasId, $status]);

                $mhsId = lastInsertId();

                // Assign to class if selected
                if ($kelasId) {
                    execute("INSERT IGNORE INTO peserta_kelas (id_kelas, id_mahasiswa) VALUES (?, ?)", [$kelasId, $mhsId]);
                    
                    // Also record to academic history as active class!
                    $kelasData = fetchOne("SELECT k.*, mk.nama_mk FROM kelas k LEFT JOIN mata_kuliah mk ON k.id_mk = mk.id WHERE k.id = ?", [$kelasId]);
                    if ($kelasData) {
                        execute("
                            INSERT INTO riwayat_akademik (id_mahasiswa, semester, tahun_akademik, id_kelas, nama_kelas, id_mk, nama_mk, sks, id_dosen, status)
                            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'Sedang Ditempuh')
                        ", [
                            $mhsId, 
                            $semester, 
                            $kelasData['tahun_akademik'], 
                            $kelasId, 
                            $kelasData['nama_kelas'], 
                            $kelasData['id_mk'], 
                            $kelasData['nama_mk'] ?? 'Mata Kuliah', 
                            3, 
                            $kelasData['id_dosen_pengampu']
                        ]);
                    }
                }

                set_flash('success', "Mahasiswa {$nama} ({$nim}) berhasil ditambahkan!");
            }
        }
        header("Location: mahasiswa.php");
        exit();
    }

    // 2. EDIT MAHASISWA
    if ($action === 'edit') {
        $id        = (int)($_POST['id'] ?? 0);
        $nim       = trim($_POST['nim'] ?? '');
        $nama      = trim($_POST['nama_lengkap'] ?? '');
        $email     = trim($_POST['email'] ?? '');
        $jk        = $_POST['jenis_kelamin'] ?? 'P';
        $prodi     = trim($_POST['prodi'] ?? 'Teknik Informatika');
        $semester  = (int)($_POST['semester_aktif'] ?? 1);
        $kelasId   = !empty($_POST['id_kelas_aktif']) ? (int)$_POST['id_kelas_aktif'] : null;
        $status    = $_POST['status_mahasiswa'] ?? 'Aktif';
        $newPass   = trim($_POST['password'] ?? '');

        $mhs = fetchOne("SELECT * FROM mahasiswa WHERE id = ?", [$id]);
        if ($mhs) {
            // Update users table
            if (!empty($newPass)) {
                $hash = password_hash($newPass, PASSWORD_DEFAULT);
                execute("UPDATE users SET email = ?, username = ?, nama_lengkap = ?, password = ? WHERE id = ?", [$email, $nim, $nama, $hash, $mhs['user_id']]);
            } else {
                execute("UPDATE users SET email = ?, username = ?, nama_lengkap = ? WHERE id = ?", [$email, $nim, $nama, $mhs['user_id']]);
            }

            // Update mahasiswa table
            execute("
                UPDATE mahasiswa 
                SET nim = ?, nama_lengkap = ?, email = ?, jenis_kelamin = ?, prodi = ?, semester_aktif = ?, id_kelas_aktif = ?, status_mahasiswa = ?
                WHERE id = ?
            ", [$nim, $nama, $email, $jk, $prodi, $semester, $kelasId, $status, $id]);

            // Sync peserta_kelas if changed
            if ($kelasId && $kelasId != $mhs['id_kelas_aktif']) {
                execute("INSERT IGNORE INTO peserta_kelas (id_kelas, id_mahasiswa) VALUES (?, ?)", [$kelasId, $id]);
            }

            set_flash('success', "Data mahasiswa {$nama} berhasil diperbarui.");
        }
        header("Location: mahasiswa.php");
        exit();
    }

    // 3. HAPUS MAHASISWA
    if ($action === 'hapus') {
        $id = (int)($_POST['id'] ?? 0);
        $mhs = fetchOne("SELECT user_id, nama_lengkap FROM mahasiswa WHERE id = ?", [$id]);
        if ($mhs) {
            // Cascade delete user
            execute("DELETE FROM users WHERE id = ?", [$mhs['user_id']]);
            set_flash('success', "Mahasiswa {$mhs['nama_lengkap']} berhasil dihapus dari sistem.");
        }
        header("Location: mahasiswa.php");
        exit();
    }
}

// Search & Filter Parameters
$search   = trim($_GET['search'] ?? '');
$filterProdi = trim($_GET['prodi'] ?? '');
$filterStatus = trim($_GET['status'] ?? '');

$where = ["1=1"];
$params = [];

if (!empty($search)) {
    $where[] = "(m.nama_lengkap LIKE ? OR m.nim LIKE ? OR m.email LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if (!empty($filterProdi)) {
    $where[] = "m.prodi = ?";
    $params[] = $filterProdi;
}

if (!empty($filterStatus)) {
    $where[] = "m.status_mahasiswa = ?";
    $params[] = $filterStatus;
}

$whereClause = implode(" AND ", $where);

// Pagination
$page = max(1, (int)($_GET['page'] ?? 1));
$limit = 10;
$offset = ($page - 1) * $limit;

$totalRows = fetchOne("SELECT COUNT(*) as count FROM mahasiswa m WHERE $whereClause", $params)['count'] ?? 0;
$totalPages = ceil($totalRows / $limit);

$mhsList = fetchAll("
    SELECT m.*, k.nama_kelas, k.kode_kelas
    FROM mahasiswa m
    LEFT JOIN kelas k ON m.id_kelas_aktif = k.id
    WHERE $whereClause
    ORDER BY m.id DESC
    LIMIT $limit OFFSET $offset
", $params);

// Fetch all classes for select dropdown
$kelasList = fetchAll("SELECT id, kode_kelas, nama_kelas, semester FROM kelas ORDER BY kode_kelas ASC");
?>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
  <div>
    <h4 class="fw-bold mb-1" style="color: #2d1e26;">Data Master Mahasiswa</h4>
    <p class="text-muted small mb-0">Kelola identitas, kelas aktif, program studi, dan akun mahasiswa LisEdu</p>
  </div>
  <button type="button" class="btn btn-lisedu" data-bs-toggle="modal" data-bs-target="#modalTambahMhs">
    <i class="bi bi-person-plus-fill"></i> Tambah Mahasiswa
  </button>
</div>

<!-- Search & Filter Card -->
<div class="glass-card p-3 mb-4">
  <form method="GET" action="mahasiswa.php" class="row g-2 align-items-center">
    <div class="col-md-5">
      <div class="input-icon-group">
        <i class="bi bi-search input-icon-left"></i>
        <input 
          type="text" 
          name="search" 
          class="form-control form-control-lisedu" 
          placeholder="Cari berdasarkan nama, NIM, atau email..." 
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
        <option value="Lulus" <?= $filterStatus === 'Lulus' ? 'selected' : '' ?>>Lulus</option>
        <option value="Non-Aktif" <?= $filterStatus === 'Non-Aktif' ? 'selected' : '' ?>>Non-Aktif</option>
      </select>
    </div>
    <div class="col-md-2 d-flex gap-2">
      <button type="submit" class="btn btn-lisedu-soft flex-grow-1">Filter</button>
      <?php if (!empty($search) || !empty($filterProdi) || !empty($filterStatus)): ?>
        <a href="mahasiswa.php" class="btn btn-light" title="Reset"><i class="bi bi-arrow-clockwise"></i></a>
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
          <th>NIM</th>
          <th>Nama Mahasiswa</th>
          <th>Gender</th>
          <th>Program Studi</th>
          <th>Semester</th>
          <th>Kelas Aktif</th>
          <th>Status</th>
          <th class="text-center">Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php if (!empty($mhsList)): ?>
          <?php foreach ($mhsList as $row): ?>
            <tr>
              <td><span class="badge" style="background: #fdf2f6; color: #b83265; font-family: monospace; font-size: 0.85rem;"><?= e($row['nim']) ?></span></td>
              <td>
                <div class="d-flex align-items-center gap-2">
                  <div style="width: 34px; height: 34px; border-radius: 50%; background: #fce7f0; color: #b83265; display: flex; align-items: center; justify-content: center; font-weight: 600; font-size: 0.85rem;">
                    <?= strtoupper(substr($row['nama_lengkap'], 0, 1)) ?>
                  </div>
                  <div>
                    <div class="fw-semibold" style="color: #2d1e26;"><?= e($row['nama_lengkap']) ?></div>
                    <div class="text-muted small" style="font-size: 0.75rem;"><?= e($row['email']) ?></div>
                  </div>
                </div>
              </td>
              <td><?= $row['jenis_kelamin'] === 'L' ? '<span class="badge" style="background:#e0f2fe; color:#0369a1;">L</span>' : '<span class="badge" style="background:#fce7f0; color:#b83265;">P</span>' ?></td>
              <td><?= e($row['prodi']) ?></td>
              <td><span class="badge badge-lisedu-lavender">Semester <?= e($row['semester_aktif']) ?></span></td>
              <td>
                <span class="badge" style="background: #fdf2f6; color: #b83265; font-weight: 600;">
                  <?= e($row['nama_kelas'] ?? 'Belum Ditentukan') ?>
                </span>
              </td>
              <td>
                <span class="badge <?= $row['status_mahasiswa'] === 'Aktif' ? 'badge-lisedu-success' : 'badge-lisedu-amber' ?>">
                  <?= e($row['status_mahasiswa']) ?>
                </span>
              </td>
              <td class="text-center">
                <div class="btn-group btn-group-sm">
                  <!-- Detail Button -->
                  <a href="<?= BASE_URL ?>/admin/riwayat_akademik.php?id_mhs=<?= $row['id'] ?>" class="btn btn-lisedu-soft" title="Riwayat Akademik">
                    <i class="bi bi-journal-text"></i>
                  </a>
                  <!-- Edit Button -->
                  <button type="button" class="btn btn-lisedu-soft" data-bs-toggle="modal" data-bs-target="#modalEditMhs<?= $row['id'] ?>" title="Edit">
                    <i class="bi bi-pencil-square"></i>
                  </button>
                  <!-- Delete Button -->
                  <button type="button" class="btn btn-lisedu-soft text-danger" data-bs-toggle="modal" data-bs-target="#modalHapusMhs<?= $row['id'] ?>" title="Hapus">
                    <i class="bi bi-trash"></i>
                  </button>
                </div>

                <!-- Modal Edit -->
                <div class="modal fade" id="modalEditMhs<?= $row['id'] ?>" tabindex="-1" aria-hidden="true">
                  <div class="modal-dialog modal-dialog-centered">
                    <div class="modal-content glass-modal text-start">
                      <form method="POST" action="mahasiswa.php">
                        <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
                        <input type="hidden" name="action" value="edit">
                        <input type="hidden" name="id" value="<?= $row['id'] ?>">

                        <div class="modal-header glass-modal-header">
                          <h6 class="modal-title fw-bold" style="color: #2d1e26;">Edit Data Mahasiswa</h6>
                          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body glass-modal-body">
                          <div class="mb-3">
                            <label class="form-label small fw-semibold text-muted">NIM</label>
                            <input type="text" name="nim" class="form-control form-control-lisedu" value="<?= e($row['nim']) ?>" required>
                          </div>
                          <div class="mb-3">
                            <label class="form-label small fw-semibold text-muted">Nama Lengkap</label>
                            <input type="text" name="nama_lengkap" class="form-control form-control-lisedu" value="<?= e($row['nama_lengkap']) ?>" required>
                          </div>
                          <div class="mb-3">
                            <label class="form-label small fw-semibold text-muted">Email</label>
                            <input type="email" name="email" class="form-control form-control-lisedu" value="<?= e($row['email']) ?>" required>
                          </div>
                          <div class="row g-2 mb-3">
                            <div class="col-6">
                              <label class="form-label small fw-semibold text-muted">Jenis Kelamin</label>
                              <select name="jenis_kelamin" class="form-select form-control-lisedu">
                                <option value="L" <?= $row['jenis_kelamin'] === 'L' ? 'selected' : '' ?>>Laki-laki</option>
                                <option value="P" <?= $row['jenis_kelamin'] === 'P' ? 'selected' : '' ?>>Perempuan</option>
                              </select>
                            </div>
                            <div class="col-6">
                              <label class="form-label small fw-semibold text-muted">Semester Aktif</label>
                              <input type="number" name="semester_aktif" class="form-control form-control-lisedu" value="<?= e($row['semester_aktif']) ?>" min="1" max="14" required>
                            </div>
                          </div>
                          <div class="mb-3">
                            <label class="form-label small fw-semibold text-muted">Program Studi</label>
                            <select name="prodi" class="form-select form-control-lisedu">
                              <option value="Teknik Informatika" <?= $row['prodi'] === 'Teknik Informatika' ? 'selected' : '' ?>>Teknik Informatika</option>
                              <option value="Sistem Informasi" <?= $row['prodi'] === 'Sistem Informasi' ? 'selected' : '' ?>>Sistem Informasi</option>
                            </select>
                          </div>
                          <div class="mb-3">
                            <label class="form-label small fw-semibold text-muted">Kelas Saat Ini</label>
                            <select name="id_kelas_aktif" class="form-select form-control-lisedu">
                              <option value="">-- Pilih Kelas Aktif --</option>
                              <?php foreach ($kelasList as $k): ?>
                                <option value="<?= $k['id'] ?>" <?= $row['id_kelas_aktif'] == $k['id'] ? 'selected' : '' ?>>
                                  <?= e($k['kode_kelas']) ?> - <?= e($k['nama_kelas']) ?> (Sem <?= $k['semester'] ?>)
                                </option>
                              <?php endforeach; ?>
                            </select>
                          </div>
                          <div class="mb-3">
                            <label class="form-label small fw-semibold text-muted">Status Mahasiswa</label>
                            <select name="status_mahasiswa" class="form-select form-control-lisedu">
                              <option value="Aktif" <?= $row['status_mahasiswa'] === 'Aktif' ? 'selected' : '' ?>>Aktif</option>
                              <option value="Cuti" <?= $row['status_mahasiswa'] === 'Cuti' ? 'selected' : '' ?>>Cuti</option>
                              <option value="Lulus" <?= $row['status_mahasiswa'] === 'Lulus' ? 'selected' : '' ?>>Lulus</option>
                              <option value="Non-Aktif" <?= $row['status_mahasiswa'] === 'Non-Aktif' ? 'selected' : '' ?>>Non-Aktif</option>
                            </select>
                          </div>
                          <div class="mb-2">
                            <label class="form-label small fw-semibold text-muted">Ubah Kata Sandi (Kosongkan jika tetap)</label>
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

                <!-- Modal Hapus -->
                <div class="modal fade" id="modalHapusMhs<?= $row['id'] ?>" tabindex="-1" aria-hidden="true">
                  <div class="modal-dialog modal-dialog-centered modal-sm">
                    <div class="modal-content glass-modal text-center p-3">
                      <form method="POST" action="mahasiswa.php">
                        <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
                        <input type="hidden" name="action" value="hapus">
                        <input type="hidden" name="id" value="<?= $row['id'] ?>">

                        <div class="my-2">
                          <i class="bi bi-exclamation-triangle-fill text-danger fs-1"></i>
                        </div>
                        <h6 class="fw-bold mb-2">Hapus Data Mahasiswa?</h6>
                        <p class="text-muted small mb-3">
                          Mahasiswa <strong><?= e($row['nama_lengkap']) ?></strong> (NIM: <?= e($row['nim']) ?>) dan riwayat terkait akan dihapus secara permanen.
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
            <td colspan="8" class="text-center py-4 text-muted small">
              Tidak ada data mahasiswa yang cocok dengan kriteria.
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
    <div class="text-muted small">Menampilkan <?= count($mhsList) ?> dari total <?= $totalRows ?> mahasiswa</div>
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

<!-- Modal Tambah Mahasiswa -->
<div class="modal fade" id="modalTambahMhs" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content glass-modal text-start">
      <form method="POST" action="mahasiswa.php">
        <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
        <input type="hidden" name="action" value="tambah">

        <div class="modal-header glass-modal-header">
          <h6 class="modal-title fw-bold" style="color: #2d1e26;">Tambah Data Mahasiswa Baru</h6>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body glass-modal-body">
          <div class="mb-3">
            <label class="form-label small fw-semibold text-muted">Nomor Induk Mahasiswa (NIM) <span class="text-danger">*</span></label>
            <input type="text" name="nim" class="form-control form-control-lisedu" placeholder="Contoh: 2024010499" required>
          </div>
          <div class="mb-3">
            <label class="form-label small fw-semibold text-muted">Nama Lengkap <span class="text-danger">*</span></label>
            <input type="text" name="nama_lengkap" class="form-control form-control-lisedu" placeholder="Nama lengkap mahasiswa" required>
          </div>
          <div class="mb-3">
            <label class="form-label small fw-semibold text-muted">Email Kampus <span class="text-danger">*</span></label>
            <input type="email" name="email" class="form-control form-control-lisedu" placeholder="mhs@student.lisedu.ac.id" required>
          </div>
          <div class="row g-2 mb-3">
            <div class="col-6">
              <label class="form-label small fw-semibold text-muted">Jenis Kelamin</label>
              <select name="jenis_kelamin" class="form-select form-control-lisedu">
                <option value="P">Perempuan</option>
                <option value="L">Laki-laki</option>
              </select>
            </div>
            <div class="col-6">
              <label class="form-label small fw-semibold text-muted">Semester Masuk</label>
              <input type="number" name="semester_aktif" class="form-control form-control-lisedu" value="1" min="1" max="14" required>
            </div>
          </div>
          <div class="mb-3">
            <label class="form-label small fw-semibold text-muted">Program Studi</label>
            <select name="prodi" class="form-select form-control-lisedu">
              <option value="Teknik Informatika">Teknik Informatika</option>
              <option value="Sistem Informasi">Sistem Informasi</option>
            </select>
          </div>
          <div class="mb-3">
            <label class="form-label small fw-semibold text-muted">Kelas Saat Ini</label>
            <select name="id_kelas_aktif" class="form-select form-control-lisedu">
              <option value="">-- Pilih Kelas Aktif --</option>
              <?php foreach ($kelasList as $k): ?>
                <option value="<?= $k['id'] ?>"><?= e($k['kode_kelas']) ?> - <?= e($k['nama_kelas']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="mb-3">
            <label class="form-label small fw-semibold text-muted">Status</label>
            <select name="status_mahasiswa" class="form-select form-control-lisedu">
              <option value="Aktif">Aktif</option>
              <option value="Cuti">Cuti</option>
            </select>
          </div>
          <div class="mb-2">
            <label class="form-label small fw-semibold text-muted">Kata Sandi Awal (Default: password123)</label>
            <input type="password" name="password" class="form-control form-control-lisedu" value="password123">
          </div>
        </div>
        <div class="modal-footer glass-modal-footer">
          <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Batal</button>
          <button type="submit" class="btn btn-lisedu">Simpan Mahasiswa</button>
        </div>
      </form>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

