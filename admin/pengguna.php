<?php
/**
 * LisEdu - Manajemen Pengguna (Admin)
 */

$pageTitle = 'Manajemen Pengguna';
$activeMenu = 'pengguna';
require_once __DIR__ . '/../includes/header.php';
check_role(['admin']);

// Handle POST actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validate_csrf()) {
        set_flash('danger', 'Token keamanan kedaluwarsa. Silakan ulangi.');
        header("Location: pengguna.php");
        exit();
    }

    $action = $_POST['action'] ?? '';

    // TAMBAH USER
    if ($action === 'tambah') {
        $username = trim($_POST['username'] ?? '');
        $email    = trim($_POST['email'] ?? '');
        $nama     = trim($_POST['nama_lengkap'] ?? '');
        $role     = $_POST['role'] ?? 'admin';
        $password = $_POST['password'] ?? 'password123';

        if (empty($username) || empty($email) || empty($nama)) {
            set_flash('danger', 'Semua kolom bertanda bintang wajib diisi.');
        } else {
            $exists = fetchOne("SELECT id FROM users WHERE username = ? OR email = ?", [$username, $email]);
            if ($exists) {
                set_flash('danger', 'Username atau email sudah digunakan.');
            } else {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                execute("
                    INSERT INTO users (username, email, password, role, nama_lengkap)
                    VALUES (?, ?, ?, ?, ?)
                ", [$username, $email, $hash, $role, $nama]);
                set_flash('success', "Pengguna {$nama} berhasil ditambahkan!");
            }
        }
        header("Location: pengguna.php");
        exit();
    }

    // EDIT USER
    if ($action === 'edit') {
        $id       = (int)($_POST['id'] ?? 0);
        $username = trim($_POST['username'] ?? '');
        $email    = trim($_POST['email'] ?? '');
        $nama     = trim($_POST['nama_lengkap'] ?? '');
        $role     = $_POST['role'] ?? 'admin';
        $newPass  = trim($_POST['password'] ?? '');

        if (!empty($newPass)) {
            $hash = password_hash($newPass, PASSWORD_DEFAULT);
            execute("UPDATE users SET username = ?, email = ?, nama_lengkap = ?, role = ?, password = ? WHERE id = ?", [$username, $email, $nama, $role, $hash, $id]);
        } else {
            execute("UPDATE users SET username = ?, email = ?, nama_lengkap = ?, role = ? WHERE id = ?", [$username, $email, $nama, $role, $id]);
        }

        set_flash('success', "Data pengguna {$nama} berhasil diperbarui.");
        header("Location: pengguna.php");
        exit();
    }

    // HAPUS USER
    if ($action === 'hapus') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id === (int)$_SESSION['user_id']) {
            set_flash('danger', 'Anda tidak dapat menghapus akun Anda sendiri saat sedang login.');
        } else {
            execute("DELETE FROM users WHERE id = ?", [$id]);
            set_flash('success', "Akun pengguna berhasil dihapus.");
        }
        header("Location: pengguna.php");
        exit();
    }
}

$search = trim($_GET['search'] ?? '');
$filterRole = trim($_GET['role'] ?? '');

$where = ["1=1"];
$params = [];

if (!empty($search)) {
    $where[] = "(username LIKE ? OR email LIKE ? OR nama_lengkap LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if (!empty($filterRole)) {
    $where[] = "role = ?";
    $params[] = $filterRole;
}

$whereClause = implode(" AND ", $where);
$userList = fetchAll("SELECT * FROM users WHERE $whereClause ORDER BY id ASC", $params);
?>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
  <div>
    <h4 class="fw-bold mb-1" style="color: #2d1e26;">Manajemen Pengguna</h4>
    <p class="text-muted small mb-0">Kelola kredensial akun login, peran akses (Admin, Dosen, Mahasiswa), dan reset kata sandi</p>
  </div>
  <button type="button" class="btn btn-lisedu" data-bs-toggle="modal" data-bs-target="#modalTambahUser">
    <i class="bi bi-person-plus-fill"></i> Tambah Akun Pengguna
  </button>
</div>

<!-- Search & Filter -->
<div class="glass-card p-3 mb-4">
  <form method="GET" action="pengguna.php" class="row g-2 align-items-center">
    <div class="col-md-7">
      <div class="input-icon-group">
        <i class="bi bi-search input-icon-left"></i>
        <input 
          type="text" 
          name="search" 
          class="form-control form-control-lisedu" 
          placeholder="Cari username, nama, atau email..." 
          value="<?= e($search) ?>"
        >
      </div>
    </div>
    <div class="col-md-3">
      <select name="role" class="form-select form-control-lisedu">
        <option value="">Semua Peran (Role)</option>
        <option value="admin" <?= $filterRole === 'admin' ? 'selected' : '' ?>>Administrator</option>
        <option value="dosen" <?= $filterRole === 'dosen' ? 'selected' : '' ?>>Dosen</option>
        <option value="mahasiswa" <?= $filterRole === 'mahasiswa' ? 'selected' : '' ?>>Mahasiswa</option>
      </select>
    </div>
    <div class="col-md-2 d-flex gap-2">
      <button type="submit" class="btn btn-lisedu-soft flex-grow-1">Filter</button>
      <?php if (!empty($search) || !empty($filterRole)): ?>
        <a href="pengguna.php" class="btn btn-light" title="Reset"><i class="bi bi-arrow-clockwise"></i></a>
      <?php endif; ?>
    </div>
  </form>
</div>

<!-- Users Table -->
<div class="table-lisedu-container mb-4">
  <div class="table-responsive">
    <table class="table-lisedu">
      <thead>
        <tr>
          <th>Pengguna</th>
          <th>Username</th>
          <th>Email</th>
          <th>Role Hak Akses</th>
          <th>Terdaftar</th>
          <th class="text-center">Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($userList as $u): ?>
          <tr>
            <td>
              <div class="d-flex align-items-center gap-2">
                <div style="width: 36px; height: 36px; border-radius: 50%; background: #fce7f0; color: #b83265; display: flex; align-items: center; justify-content: center; font-weight: 600; font-size: 0.9rem;">
                  <?= strtoupper(substr($u['nama_lengkap'], 0, 1)) ?>
                </div>
                <div class="fw-semibold" style="color: #2d1e26;"><?= e($u['nama_lengkap']) ?></div>
              </div>
            </td>
            <td><code class="small text-muted"><?= e($u['username']) ?></code></td>
            <td><?= e($u['email']) ?></td>
            <td>
              <?php if ($u['role'] === 'admin'): ?>
                <span class="badge" style="background: #fce7f0; color: #b83265; font-weight: 600;"><i class="bi bi-shield-lock-fill me-1"></i> Admin</span>
              <?php elseif ($u['role'] === 'dosen'): ?>
                <span class="badge badge-lisedu-lavender"><i class="bi bi-person-video3 me-1"></i> Dosen</span>
              <?php else: ?>
                <span class="badge" style="background: #e0f2fe; color: #0284c7;"><i class="bi bi-mortarboard-fill me-1"></i> Mahasiswa</span>
              <?php endif; ?>
            </td>
            <td class="small text-muted"><?= date('d M Y', strtotime($u['created_at'])) ?></td>
            <td class="text-center">
              <div class="btn-group btn-group-sm">
                <!-- Edit Button -->
                <button type="button" class="btn btn-lisedu-soft" data-bs-toggle="modal" data-bs-target="#modalEditUser<?= $u['id'] ?>" title="Edit">
                  <i class="bi bi-pencil-square"></i>
                </button>
                <!-- Delete Button -->
                <?php if ($u['id'] !== (int)$_SESSION['user_id']): ?>
                  <button type="button" class="btn btn-lisedu-soft text-danger" data-bs-toggle="modal" data-bs-target="#modalHapusUser<?= $u['id'] ?>" title="Hapus">
                    <i class="bi bi-trash"></i>
                  </button>
                <?php endif; ?>
              </div>

              <!-- Modal Edit User -->
              <div class="modal fade" id="modalEditUser<?= $u['id'] ?>" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered">
                  <div class="modal-content glass-modal text-start">
                    <form method="POST" action="pengguna.php">
                      <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
                      <input type="hidden" name="action" value="edit">
                      <input type="hidden" name="id" value="<?= $u['id'] ?>">

                      <div class="modal-header glass-modal-header">
                        <h6 class="modal-title fw-bold">Edit Akun Pengguna</h6>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                      </div>
                      <div class="modal-body glass-modal-body">
                        <div class="mb-3">
                          <label class="form-label small fw-semibold text-muted">Nama Lengkap</label>
                          <input type="text" name="nama_lengkap" class="form-control form-control-lisedu" value="<?= e($u['nama_lengkap']) ?>" required>
                        </div>
                        <div class="row g-2 mb-3">
                          <div class="col-6">
                            <label class="form-label small fw-semibold text-muted">Username</label>
                            <input type="text" name="username" class="form-control form-control-lisedu" value="<?= e($u['username']) ?>" required>
                          </div>
                          <div class="col-6">
                            <label class="form-label small fw-semibold text-muted">Role</label>
                            <select name="role" class="form-select form-control-lisedu">
                              <option value="admin" <?= $u['role'] === 'admin' ? 'selected' : '' ?>>Admin</option>
                              <option value="dosen" <?= $u['role'] === 'dosen' ? 'selected' : '' ?>>Dosen</option>
                              <option value="mahasiswa" <?= $u['role'] === 'mahasiswa' ? 'selected' : '' ?>>Mahasiswa</option>
                            </select>
                          </div>
                        </div>
                        <div class="mb-3">
                          <label class="form-label small fw-semibold text-muted">Email</label>
                          <input type="email" name="email" class="form-control form-control-lisedu" value="<?= e($u['email']) ?>" required>
                        </div>
                        <div class="mb-2">
                          <label class="form-label small fw-semibold text-muted">Reset Kata Sandi (Kosongkan jika tetap)</label>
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

              <!-- Modal Hapus User -->
              <div class="modal fade" id="modalHapusUser<?= $u['id'] ?>" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered modal-sm">
                  <div class="modal-content glass-modal text-center p-3">
                    <form method="POST" action="pengguna.php">
                      <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
                      <input type="hidden" name="action" value="hapus">
                      <input type="hidden" name="id" value="<?= $u['id'] ?>">

                      <div class="my-2"><i class="bi bi-trash3-fill text-danger fs-1"></i></div>
                      <h6 class="fw-bold mb-2">Hapus Akun Pengguna?</h6>
                      <p class="text-muted small mb-3">
                        Akun <strong><?= e($u['nama_lengkap']) ?></strong> (<?= e($u['username']) ?>) akan dihapus secara permanen.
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
      </tbody>
    </table>
  </div>
</div>

<!-- Modal Tambah User -->
<div class="modal fade" id="modalTambahUser" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content glass-modal text-start">
      <form method="POST" action="pengguna.php">
        <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
        <input type="hidden" name="action" value="tambah">

        <div class="modal-header glass-modal-header">
          <h6 class="modal-title fw-bold" style="color: #2d1e26;">Tambah Akun Pengguna Baru</h6>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body glass-modal-body">
          <div class="mb-3">
            <label class="form-label small fw-semibold text-muted">Nama Lengkap <span class="text-danger">*</span></label>
            <input type="text" name="nama_lengkap" class="form-control form-control-lisedu" placeholder="Nama lengkap pengguna" required>
          </div>
          <div class="row g-2 mb-3">
            <div class="col-6">
              <label class="form-label small fw-semibold text-muted">Username <span class="text-danger">*</span></label>
              <input type="text" name="username" class="form-control form-control-lisedu" placeholder="Username unik" required>
            </div>
            <div class="col-6">
              <label class="form-label small fw-semibold text-muted">Peran / Role</label>
              <select name="role" class="form-select form-control-lisedu">
                <option value="admin">Administrator (Admin)</option>
                <option value="dosen">Dosen</option>
                <option value="mahasiswa">Mahasiswa</option>
              </select>
            </div>
          </div>
          <div class="mb-3">
            <label class="form-label small fw-semibold text-muted">Email <span class="text-danger">*</span></label>
            <input type="email" name="email" class="form-control form-control-lisedu" placeholder="email@lisedu.ac.id" required>
          </div>
          <div class="mb-2">
            <label class="form-label small fw-semibold text-muted">Kata Sandi Awal</label>
            <input type="password" name="password" class="form-control form-control-lisedu" value="password123">
          </div>
        </div>
        <div class="modal-footer glass-modal-footer">
          <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Batal</button>
          <button type="submit" class="btn btn-lisedu">Simpan Akun</button>
        </div>
      </form>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

