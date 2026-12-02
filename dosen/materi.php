<?php
/**
 * LisEdu - Pengelolaan Materi Pembelajaran (Portal Dosen)
 * Upload file PDF, PPTX, Doc, atau Link Video Cloud
 */

$pageTitle = 'Materi Pembelajaran';
$activeMenu = 'materi';
require_once __DIR__ . '/../includes/header.php';
check_role(['dosen']);

$dosenId = $user['profile']['id'] ?? 0;

// Handle POST Actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validate_csrf()) {
        set_flash('danger', 'Token keamanan kedaluwarsa. Silakan ulangi.');
        header("Location: materi.php");
        exit();
    }

    $action = $_POST['action'] ?? '';

    // 1. TAMBAH / UNGGAH MATERI
    if ($action === 'tambah') {
        $judul    = trim($_POST['judul_materi'] ?? '');
        $idMK     = (int)($_POST['id_mk'] ?? 0);
        $idKelas  = !empty($_POST['id_kelas']) ? (int)$_POST['id_kelas'] : null;
        $tipe     = $_POST['tipe_file'] ?? 'pdf';
        $desk     = trim($_POST['deskripsi'] ?? '');
        $status   = $_POST['status'] ?? 'publik';
        $videoUrl = trim($_POST['link_eksternal'] ?? '');

        $filePath = null;
        $fileSize = '4.0 MB';

        if (empty($judul) || empty($idMK)) {
            set_flash('danger', 'Judul materi dan mata kuliah wajib diisi.');
        } else {
            // Handle File Upload if not pure video link
            if ($tipe !== 'video_link' && isset($_FILES['file_materi']) && $_FILES['file_materi']['error'] === UPLOAD_ERR_OK) {
                $fileTmp  = $_FILES['file_materi']['tmp_name'];
                $fileName = $_FILES['file_materi']['name'];
                $fileBytes= $_FILES['file_materi']['size'];
                $ext      = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

                $allowedExts = ['pdf', 'pptx', 'ppt', 'docx', 'doc', 'zip'];
                if (!in_array($ext, $allowedExts)) {
                    set_flash('danger', 'Format file tidak diizinkan. Hanya PDF, PPTX, DOCX, atau ZIP.');
                    header("Location: materi.php");
                    exit();
                }

                // Format friendly file size
                if ($fileBytes >= 1048576) {
                    $fileSize = number_format($fileBytes / 1048576, 1) . ' MB';
                } else {
                    $fileSize = number_format($fileBytes / 1024, 0) . ' KB';
                }

                $newFileName = 'materi_' . time() . '_' . uniqid() . '.' . $ext;
                $targetDir   = __DIR__ . '/../uploads/materi/';
                if (!is_dir($targetDir)) {
                    mkdir($targetDir, 0777, true);
                }
                $targetPath  = $targetDir . $newFileName;

                if (move_uploaded_file($fileTmp, $targetPath)) {
                    $filePath = 'uploads/materi/' . $newFileName;
                }
            } elseif ($tipe === 'video_link') {
                $fileSize = 'Streaming HD';
            }

            execute("
                INSERT INTO materi_pembelajaran (id_kelas, id_mk, id_dosen, judul_materi, deskripsi, tipe_file, file_path, link_eksternal, ukuran_file, status)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ", [$idKelas, $idMK, $dosenId, $judul, $desk, $tipe, $filePath, $videoUrl, $fileSize, $status]);

            set_flash('success', "Materi '{$judul}' berhasil diunggah!");
        }
        header("Location: materi.php");
        exit();
    }

    // 2. EDIT MATERI
    if ($action === 'edit') {
        $id       = (int)($_POST['id'] ?? 0);
        $judul    = trim($_POST['judul_materi'] ?? '');
        $idMK     = (int)($_POST['id_mk'] ?? 0);
        $idKelas  = !empty($_POST['id_kelas']) ? (int)$_POST['id_kelas'] : null;
        $tipe     = $_POST['tipe_file'] ?? 'pdf';
        $desk     = trim($_POST['deskripsi'] ?? '');
        $status   = $_POST['status'] ?? 'publik';
        $videoUrl = trim($_POST['link_eksternal'] ?? '');

        execute("
            UPDATE materi_pembelajaran
            SET id_kelas = ?, id_mk = ?, judul_materi = ?, deskripsi = ?, tipe_file = ?, link_eksternal = ?, status = ?
            WHERE id = ? AND id_dosen = ?
        ", [$idKelas, $idMK, $judul, $desk, $tipe, $videoUrl, $status, $id, $dosenId]);

        set_flash('success', "Materi '{$judul}' berhasil diperbarui.");
        header("Location: materi.php");
        exit();
    }

    // 3. HAPUS MATERI
    if ($action === 'hapus') {
        $id = (int)($_POST['id'] ?? 0);
        $materi = fetchOne("SELECT * FROM materi_pembelajaran WHERE id = ? AND (id_dosen = ? OR ? = 0)", [$id, $dosenId, $dosenId]);
        if ($materi) {
            if ($materi['file_path'] && file_exists(__DIR__ . '/../' . $materi['file_path'])) {
                unlink(__DIR__ . '/../' . $materi['file_path']);
            }
            execute("DELETE FROM materi_pembelajaran WHERE id = ?", [$id]);
            set_flash('success', "Materi berhasil dihapus.");
        }
        header("Location: materi.php");
        exit();
    }
}

// Fetch Lecturer's Materials
$materiList = fetchAll("
    SELECT m.*, mk.nama_mk, mk.kode_mk, k.nama_kelas, k.kode_kelas
    FROM materi_pembelajaran m
    JOIN mata_kuliah mk ON m.id_mk = mk.id
    LEFT JOIN kelas k ON m.id_kelas = k.id
    WHERE m.id_dosen = ? OR ? = 0
    ORDER BY m.id DESC
", [$dosenId, $dosenId]);

// Courses & Classes for Dropdown
$mkList = fetchAll("SELECT id, kode_mk, nama_mk FROM mata_kuliah ORDER BY nama_mk ASC");
$kelasList = fetchAll("SELECT id, kode_kelas, nama_kelas FROM kelas WHERE id_dosen_pengampu = ? OR ? = 0", [$dosenId, $dosenId]);
?>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
  <div>
    <h4 class="fw-bold mb-1" style="color: #2d1e26;">Materi & Berkas Pembelajaran</h4>
    <p class="text-muted small mb-0">Publikasikan modul PDF, slide presentasi, dokumen silabus, dan tautan rekaman kuliah</p>
  </div>
  <button type="button" class="btn btn-lisedu" data-bs-toggle="modal" data-bs-target="#modalUnggahMateri">
    <i class="bi bi-file-earmark-arrow-up"></i> Unggah Materi Baru
  </button>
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
              <div class="d-flex align-items-center gap-1">
                <span class="badge <?= $row['status'] === 'publik' ? 'badge-lisedu-success' : 'badge-lisedu-amber' ?>">
                  <?= ucfirst($row['status']) ?>
                </span>
                <span class="badge badge-lisedu-pink"><?= strtoupper($row['tipe_file']) ?></span>
              </div>
            </div>

            <div class="badge badge-lisedu-lavender mb-2" style="font-size: 0.72rem;">
              <?= e($row['nama_mk']) ?> <?= $row['kode_kelas'] ? '&bull; ' . e($row['kode_kelas']) : '' ?>
            </div>

            <h5 class="fw-bold mb-2" style="color: #2d1e26; font-size: 1rem;"><?= e($row['judul_materi']) ?></h5>
            <p class="text-muted small mb-3" style="font-size: 0.78rem; line-height: 1.5;">
              <?= e($row['deskripsi'] ?: 'Bahan ajar perkuliahan untuk pendalaman mahasiswa.') ?>
            </p>
          </div>

          <div class="pt-3 border-top" style="border-color: rgba(240, 215, 226, 0.4) !important;">
            <div class="d-flex justify-content-between align-items-center text-muted small mb-3" style="font-size: 0.74rem;">
              <span><i class="bi bi-hdd me-1"></i> <?= e($row['ukuran_file']) ?></span>
              <span><i class="bi bi-download me-1"></i> Diunduh <?= e($row['diunduh_count']) ?>x</span>
            </div>

            <div class="d-flex gap-2">
              <?php if ($row['tipe_file'] === 'video_link' && !empty($row['link_eksternal'])): ?>
                <a href="<?= e($row['link_eksternal']) ?>" target="_blank" class="btn btn-sm btn-lisedu flex-grow-1">
                  <i class="bi bi-play-circle me-1"></i> Tonton Video
                </a>
              <?php elseif ($row['file_path']): ?>
                <a href="<?= BASE_URL ?>/<?= e($row['file_path']) ?>" download class="btn btn-sm btn-lisedu flex-grow-1">
                  <i class="bi bi-download me-1"></i> Unduh File
                </a>
              <?php else: ?>
                <button type="button" class="btn btn-sm btn-lisedu flex-grow-1" onclick="alert('Berkas sedang disinkronkan.');">
                  <i class="bi bi-eye"></i> Pratinjau
                </button>
              <?php endif; ?>

              <button type="button" class="btn btn-sm btn-lisedu-soft text-danger" data-bs-toggle="modal" data-bs-target="#modalHapusMateri<?= $row['id'] ?>">
                <i class="bi bi-trash"></i>
              </button>
            </div>
          </div>
        </div>

        <!-- Modal Hapus Materi -->
        <div class="modal fade" id="modalHapusMateri<?= $row['id'] ?>" tabindex="-1" aria-hidden="true">
          <div class="modal-dialog modal-dialog-centered modal-sm">
            <div class="modal-content glass-modal text-center p-3">
              <form method="POST" action="materi.php">
                <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
                <input type="hidden" name="action" value="hapus">
                <input type="hidden" name="id" value="<?= $row['id'] ?>">

                <div class="my-2"><i class="bi bi-trash3-fill text-danger fs-1"></i></div>
                <h6 class="fw-bold mb-2">Hapus Materi?</h6>
                <p class="text-muted small mb-3">
                  Materi <strong><?= e($row['judul_materi']) ?></strong> akan dihapus permanen.
                </p>
                <div class="d-flex justify-content-center gap-2">
                  <button type="button" class="btn btn-light rounded-pill px-3" data-bs-dismiss="modal">Batal</button>
                  <button type="submit" class="btn btn-danger rounded-pill px-3">Hapus</button>
                </div>
              </form>
            </div>
          </div>
        </div>

      </div>
    <?php endforeach; ?>
  <?php else: ?>
    <div class="col-12">
      <div class="glass-card p-5 text-center text-muted">
        <i class="bi bi-folder-plus fs-1 text-muted d-block mb-2"></i>
        Belum ada materi pembelajaran yang diunggah. Klik tombol "Unggah Materi Baru" di atas.
      </div>
    </div>
  <?php endif; ?>
</div>

<!-- Modal Unggah Materi Baru -->
<div class="modal fade" id="modalUnggahMateri" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content glass-modal text-start">
      <form method="POST" action="materi.php" enctype="multipart/form-data">
        <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
        <input type="hidden" name="action" value="tambah">

        <div class="modal-header glass-modal-header">
          <h6 class="modal-title fw-bold" style="color: #2d1e26;">Unggah Materi Pembelajaran</h6>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body glass-modal-body">
          <div class="mb-3">
            <label class="form-label small fw-semibold text-muted">Judul Materi <span class="text-danger">*</span></label>
            <input type="text" name="judul_materi" class="form-control form-control-lisedu" placeholder="Contoh: Modul 08: Clean Architecture & Microservices" required>
          </div>
          <div class="row g-2 mb-3">
            <div class="col-6">
              <label class="form-label small fw-semibold text-muted">Mata Kuliah <span class="text-danger">*</span></label>
              <select name="id_mk" class="form-select form-control-lisedu" required>
                <option value="">-- Pilih MK --</option>
                <?php foreach ($mkList as $mk): ?>
                  <option value="<?= $mk['id'] ?>"><?= e($mk['nama_mk']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-6">
              <label class="form-label small fw-semibold text-muted">Untuk Kelas (Opsional)</label>
              <select name="id_kelas" class="form-select form-control-lisedu">
                <option value="">Semua Kelas MK Ini</option>
                <?php foreach ($kelasList as $k): ?>
                  <option value="<?= $k['id'] ?>"><?= e($k['kode_kelas']) ?> - <?= e($k['nama_kelas']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>
          <div class="row g-2 mb-3">
            <div class="col-6">
              <label class="form-label small fw-semibold text-muted">Tipe Format</label>
              <select name="tipe_file" id="tipeFileSelect" class="form-select form-control-lisedu" onchange="toggleFileInput(this.value)">
                <option value="pdf">Dokumen PDF (.pdf)</option>
                <option value="pptx">Slide Presentasi (.pptx)</option>
                <option value="doc">Dokumen Word (.docx)</option>
                <option value="video_link">Link Video Online / YouTube</option>
              </select>
            </div>
            <div class="col-6">
              <label class="form-label small fw-semibold text-muted">Status Akses</label>
              <select name="status" class="form-select form-control-lisedu">
                <option value="publik">Publik (Bisa Diakses Mahasiswa)</option>
                <option value="draft">Draft (Hanya Dosen)</option>
              </select>
            </div>
          </div>

          <div id="fileUploadContainer" class="mb-3">
            <label class="form-label small fw-semibold text-muted">Pilih Berkas File</label>
            <input type="file" name="file_materi" class="form-control form-control-lisedu">
            <div class="form-text small text-muted">Maksimal ukuran file: 20 MB (PDF, PPTX, DOCX, ZIP)</div>
          </div>

          <div id="videoLinkContainer" class="mb-3 d-none">
            <label class="form-label small fw-semibold text-muted">Tautan URL Video</label>
            <input type="url" name="link_eksternal" class="form-control form-control-lisedu" placeholder="https://youtube.com/watch?v=...">
          </div>

          <div class="mb-2">
            <label class="form-label small fw-semibold text-muted">Ringkasan Materi / Petunjuk</label>
            <textarea name="deskripsi" class="form-control form-control-lisedu" rows="3" placeholder="Tuliskan petunjuk pembelajaran bagi mahasiswa..."></textarea>
          </div>
        </div>
        <div class="modal-footer glass-modal-footer">
          <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Batal</button>
          <button type="submit" class="btn btn-lisedu">Unggah Sekarang</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
function toggleFileInput(val) {
  const fileBox = document.getElementById('fileUploadContainer');
  const videoBox = document.getElementById('videoLinkContainer');
  if (val === 'video_link') {
    fileBox.classList.add('d-none');
    videoBox.classList.remove('d-none');
  } else {
    fileBox.classList.remove('d-none');
    videoBox.classList.add('d-none');
  }
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

