<?php
/**
 * LisEdu - Data Master Kategori (CRUD Lengkap)
 */

$pageTitle = 'Data Kategori';
$activeMenu = 'kategori';
require_once __DIR__ . '/../includes/header.php';
check_role(['admin']);

// Handle POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validate_csrf()) {
        set_flash('danger', 'Token keamanan kedaluwarsa. Silakan ulangi.');
        header("Location: kategori.php");
        exit();
    }

    $action = $_POST['action'] ?? '';

    // TAMBAH KATEGORI
    if ($action === 'tambah') {
        $nama = trim($_POST['nama_kategori'] ?? '');
        $desk = trim($_POST['deskripsi'] ?? '');

        if (empty($nama)) {
            set_flash('danger', 'Nama kategori wajib diisi.');
        } else {
            execute("INSERT INTO kategori (nama_kategori, deskripsi) VALUES (?, ?)", [$nama, $desk]);
            set_flash('success', "Kategori '{$nama}' berhasil ditambahkan.");
        }
        header("Location: kategori.php");
        exit();
    }

    // EDIT KATEGORI
    if ($action === 'edit') {
        $id   = (int)($_POST['id'] ?? 0);
        $nama = trim($_POST['nama_kategori'] ?? '');
        $desk = trim($_POST['deskripsi'] ?? '');

        execute("UPDATE kategori SET nama_kategori = ?, deskripsi = ? WHERE id = ?", [$nama, $desk, $id]);
        set_flash('success', "Kategori '{$nama}' berhasil diperbarui.");
        header("Location: kategori.php");
        exit();
    }

    // HAPUS KATEGORI
    if ($action === 'hapus') {
        $id = (int)($_POST['id'] ?? 0);
        execute("DELETE FROM kategori WHERE id = ?", [$id]);
        set_flash('success', "Kategori berhasil dihapus.");
        header("Location: kategori.php");
        exit();
    }
}

$search = trim($_GET['search'] ?? '');
$params = [];
$sql = "
    SELECT kat.*, 
           (SELECT COUNT(*) FROM mata_kuliah mk WHERE mk.id_kategori = kat.id) as total_mk
    FROM kategori kat
";
if (!empty($search)) {
    $sql .= " WHERE kat.nama_kategori LIKE ? OR kat.deskripsi LIKE ?";
    $params[] = "%$search%";
    $params[] = "%$search%";
}
$sql .= " ORDER BY kat.id ASC";

$kategoriList = fetchAll($sql, $params);
?>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
  <div>
    <h4 class="fw-bold mb-1" style="color: #2d1e26;">Data Master Kategori</h4>
    <p class="text-muted small mb-0">Kelola kelompok bidang ilmu dan konsentrasi mata kuliah LisEdu</p>
  </div>
  <button type="button" class="btn btn-lisedu" data-bs-toggle="modal" data-bs-target="#modalTambahKat">
    <i class="bi bi-folder-plus"></i> Tambah Kategori
  </button>
</div>

<!-- Search Card -->
<div class="glass-card p-3 mb-4">
  <form method="GET" action="kategori.php" class="row g-2 align-items-center">
    <div class="col-md-10">
      <div class="input-icon-group">
        <i class="bi bi-search input-icon-left"></i>
        <input 
          type="text" 
          name="search" 
          class="form-control form-control-lisedu" 
          placeholder="Cari nama atau deskripsi kategori..." 
          value="<?= e($search) ?>"
        >
      </div>
    </div>
    <div class="col-md-2 d-flex gap-2">
      <button type="submit" class="btn btn-lisedu-soft flex-grow-1">Cari</button>
      <?php if (!empty($search)): ?>
        <a href="kategori.php" class="btn btn-light" title="Reset"><i class="bi bi-arrow-clockwise"></i></a>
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
          <th style="width: 80px;">ID</th>
          <th>Nama Kategori</th>
          <th>Deskripsi Bidang</th>
          <th>Mata Kuliah Terkait</th>
          <th class="text-center" style="width: 120px;">Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php if (!empty($kategoriList)): ?>
          <?php foreach ($kategoriList as $row): ?>
            <tr>
              <td><span class="badge" style="background: #fdf2f6; color: #b83265; font-weight: 700;">#<?= $row['id'] ?></span></td>
              <td>
                <div class="fw-bold" style="color: #2d1e26;"><?= e($row['nama_kategori']) ?></div>
              </td>
              <td>
                <span class="text-muted small"><?= e($row['deskripsi'] ?: '-') ?></span>
              </td>
              <td>
                <span class="badge badge-lisedu-pink"><?= e($row['total_mk']) ?> Mata Kuliah</span>
              </td>
              <td class="text-center">
                <div class="btn-group btn-group-sm">
                  <!-- Edit Button -->
                  <button type="button" class="btn btn-lisedu-soft" data-bs-toggle="modal" data-bs-target="#modalEditKat<?= $row['id'] ?>" title="Edit">
                    <i class="bi bi-pencil-square"></i>
                  </button>
                  <!-- Delete Button -->
                  <button type="button" class="btn btn-lisedu-soft text-danger" data-bs-toggle="modal" data-bs-target="#modalHapusKat<?= $row['id'] ?>" title="Hapus">
                    <i class="bi bi-trash"></i>
                  </button>
                </div>

                <!-- Modal Edit Kategori -->
                <div class="modal fade" id="modalEditKat<?= $row['id'] ?>" tabindex="-1" aria-hidden="true">
                  <div class="modal-dialog modal-dialog-centered">
                    <div class="modal-content glass-modal text-start">
                      <form method="POST" action="kategori.php">
                        <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
                        <input type="hidden" name="action" value="edit">
                        <input type="hidden" name="id" value="<?= $row['id'] ?>">

                        <div class="modal-header glass-modal-header">
                          <h6 class="modal-title fw-bold" style="color: #2d1e26;">Edit Kategori</h6>
                          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body glass-modal-body">
                          <div class="mb-3">
                            <label class="form-label small fw-semibold text-muted">Nama Kategori</label>
                            <input type="text" name="nama_kategori" class="form-control form-control-lisedu" value="<?= e($row['nama_kategori']) ?>" required>
                          </div>
                          <div class="mb-2">
                            <label class="form-label small fw-semibold text-muted">Deskripsi</label>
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

                <!-- Modal Hapus Kategori -->
                <div class="modal fade" id="modalHapusKat<?= $row['id'] ?>" tabindex="-1" aria-hidden="true">
                  <div class="modal-dialog modal-dialog-centered modal-sm">
                    <div class="modal-content glass-modal text-center p-3">
                      <form method="POST" action="kategori.php">
                        <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
                        <input type="hidden" name="action" value="hapus">
                        <input type="hidden" name="id" value="<?= $row['id'] ?>">

                        <div class="my-2">
                          <i class="bi bi-exclamation-triangle-fill text-danger fs-1"></i>
                        </div>
                        <h6 class="fw-bold mb-2">Hapus Kategori?</h6>
                        <p class="text-muted small mb-3">
                          Kategori <strong><?= e($row['nama_kategori']) ?></strong> akan dihapus. Mata kuliah terkait akan dialihkan ke kategori default.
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
            <td colspan="5" class="text-center py-4 text-muted small">Belum ada kategori yang ditambahkan.</td>
          </tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Modal Tambah Kategori -->
<div class="modal fade" id="modalTambahKat" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content glass-modal text-start">
      <form method="POST" action="kategori.php">
        <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
        <input type="hidden" name="action" value="tambah">

        <div class="modal-header glass-modal-header">
          <h6 class="modal-title fw-bold" style="color: #2d1e26;">Tambah Kategori Baru</h6>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body glass-modal-body">
          <div class="mb-3">
            <label class="form-label small fw-semibold text-muted">Nama Kategori <span class="text-danger">*</span></label>
            <input type="text" name="nama_kategori" class="form-control form-control-lisedu" placeholder="Contoh: Rekayasa Perangkat Lunak" required>
          </div>
          <div class="mb-2">
            <label class="form-label small fw-semibold text-muted">Deskripsi</label>
            <textarea name="deskripsi" class="form-control form-control-lisedu" rows="3" placeholder="Penjelasan bidang keilmuan..."></textarea>
          </div>
        </div>
        <div class="modal-footer glass-modal-footer">
          <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Batal</button>
          <button type="submit" class="btn btn-lisedu">Simpan Kategori</button>
        </div>
      </form>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

