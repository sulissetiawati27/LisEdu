<?php
/**
 * LisEdu - Aktivitas & Pengumpulan Tugas (Portal Mahasiswa)
 */

$pageTitle = 'Aktivitas & Tugas';
$activeMenu = 'dashboard';
require_once __DIR__ . '/../includes/header.php';
check_role(['mahasiswa']);

$mhsId = $user['profile']['id'] ?? 1;

// Handle File Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validate_csrf()) {
        set_flash('danger', 'Token keamanan kedaluwarsa. Silakan muat ulang halaman.');
        header("Location: aktivitas.php");
        exit();
    }

    $idAktivitas = (int)($_POST['id_aktivitas'] ?? 0);
    $catatan     = trim($_POST['catatan_mahasiswa'] ?? '');
    $filePath    = null;

    if ($idAktivitas > 0) {
        if (isset($_FILES['file_jawaban']) && $_FILES['file_jawaban']['error'] === UPLOAD_ERR_OK) {
            $fileName = $_FILES['file_jawaban']['name'];
            $fileTmp  = $_FILES['file_jawaban']['tmp_name'];
            $ext      = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

            $allowed = ['pdf', 'zip', 'docx', 'doc', 'pptx'];
            if (!in_array($ext, $allowed)) {
                set_flash('danger', 'Format berkas tidak didukung. Hanya PDF, ZIP, atau DOCX.');
                header("Location: aktivitas.php");
                exit();
            }

            $newName = 'tugas_' . $mhsId . '_' . time() . '.' . $ext;
            $targetDir = __DIR__ . '/../uploads/tugas/';
            if (!is_dir($targetDir)) {
                mkdir($targetDir, 0777, true);
            }
            if (move_uploaded_file($fileTmp, $targetDir . $newName)) {
                $filePath = 'uploads/tugas/' . $newName;
            }
        }

        // Check if existing submission
        $existing = fetchOne("SELECT id FROM pengumpulan_tugas WHERE id_aktivitas = ? AND id_mahasiswa = ?", [$idAktivitas, $mhsId]);
        if ($existing) {
            if ($filePath) {
                execute("UPDATE pengumpulan_tugas SET file_jawaban = ?, catatan_mahasiswa = ?, submitted_at = NOW() WHERE id = ?", [$filePath, $catatan, $existing['id']]);
            } else {
                execute("UPDATE pengumpulan_tugas SET catatan_mahasiswa = ?, submitted_at = NOW() WHERE id = ?", [$catatan, $existing['id']]);
            }
            set_flash('success', 'Pengumpulan tugas Anda berhasil diperbarui!');
        } else {
            execute("
                INSERT INTO pengumpulan_tugas (id_aktivitas, id_mahasiswa, file_jawaban, catatan_mahasiswa, status_pengumpulan)
                VALUES (?, ?, ?, ?, 'Menunggu Dinilai')
            ", [$idAktivitas, $mhsId, $filePath, $catatan]);
            set_flash('success', 'Tugas berhasil dikumpulkan ke dosen pengampu!');
        }
    }
    header("Location: aktivitas.php");
    exit();
}

// Fetch Tasks for student
$tasks = fetchAll("
    SELECT a.*, mk.nama_mk, mk.kode_mk, d.nama_dosen,
           pt.id as submit_id, pt.file_jawaban, pt.nilai, pt.feedback_dosen, pt.status_pengumpulan, pt.submitted_at
    FROM aktivitas_pembelajaran a
    JOIN mata_kuliah mk ON a.id_mk = mk.id
    JOIN dosen d ON a.id_dosen = d.id
    LEFT JOIN pengumpulan_tugas pt ON pt.id_aktivitas = a.id AND pt.id_mahasiswa = ?
    ORDER BY a.deadline ASC
", [$mhsId]);
?>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
  <div>
    <h4 class="fw-bold mb-1" style="color: #2d1e26;">Aktivitas & Evaluasi Kuliah</h4>
    <p class="text-muted small mb-0">Pantau tenggat waktu tugas, kuis, dan serahkan berkas laporan perkuliahan</p>
  </div>
</div>

<div class="row g-4">
  <?php if (!empty($tasks)): ?>
    <?php foreach ($tasks as $t): ?>
      <?php 
        $isSubmitted = !empty($t['submit_id']);
        $isOverdue = (!$isSubmitted && $t['deadline'] && strtotime($t['deadline']) < time());
      ?>
      <div class="col-md-6 col-lg-4">
        <div class="glass-card p-4 h-100 d-flex flex-column justify-content-between glass-card-hover" style="border: <?= $isSubmitted ? '1.5px solid #10b981' : ($isOverdue ? '1.5px solid #ef4444' : '1px solid var(--border-light)') ?>;">
          <div>
            <div class="d-flex justify-content-between align-items-center mb-2">
              <span class="badge" style="background: #fdf2f6; color: #b83265; font-weight: 600;">
                <?= e($t['nama_mk']) ?>
              </span>
              <?php if ($isSubmitted): ?>
                <span class="badge badge-lisedu-success"><i class="bi bi-check-circle-fill me-1"></i> Terkumpul</span>
              <?php elseif ($isOverdue): ?>
                <span class="badge" style="background: #fee2e2; color: #991b1b;"><i class="bi bi-exclamation-triangle-fill me-1"></i> Terlambat</span>
              <?php else: ?>
                <span class="badge badge-lisedu-amber"><i class="bi bi-clock-history me-1"></i> Aktif</span>
              <?php endif; ?>
            </div>

            <h5 class="fw-bold mb-1" style="color: #2d1e26; font-size: 1.05rem;"><?= e($t['judul']) ?></h5>
            <div class="text-muted small mb-2" style="font-size: 0.74rem;">
              Dosen: <strong><?= e($t['nama_dosen']) ?></strong> &bull; Bobot: <?= e($t['bobot']) ?>%
            </div>

            <p class="text-muted small mb-3" style="font-size: 0.8rem; line-height: 1.5;">
              <?= e($t['deskripsi'] ?: 'Kerjakan tugas sesuai format baku dan serahkan sebelum batas waktu.') ?>
            </p>
          </div>

          <div class="pt-3 border-top" style="border-color: rgba(240, 215, 226, 0.4) !important;">
            <div class="d-flex justify-content-between align-items-center mb-3 small text-muted" style="font-size: 0.74rem;">
              <span><i class="bi bi-calendar-event me-1 text-danger"></i> Batas: <?= $t['deadline'] ? date('d M, H:i', strtotime($t['deadline'])) : 'Terbuka' ?></span>
              <?php if ($t['nilai'] !== null): ?>
                <span class="fw-bold text-success" style="font-size: 0.85rem;"><i class="bi bi-star-fill text-warning"></i> Nilai: <?= number_format($t['nilai'], 1) ?></span>
              <?php endif; ?>
            </div>

            <button type="button" class="btn btn-sm btn-lisedu w-100" data-bs-toggle="modal" data-bs-target="#modalSubmit<?= $t['id'] ?>">
              <i class="bi <?= $isSubmitted ? 'bi-pencil-square' : 'bi-upload' ?> me-1"></i>
              <?= $isSubmitted ? 'Lihat / Perbarui Jawaban' : 'Kumpulkan Tugas' ?>
            </button>
          </div>
        </div>

        <!-- Modal Submit Tugas -->
        <div class="modal fade" id="modalSubmit<?= $t['id'] ?>" tabindex="-1" aria-hidden="true">
          <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content glass-modal text-start">
              <form method="POST" action="aktivitas.php" enctype="multipart/form-data">
                <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
                <input type="hidden" name="id_aktivitas" value="<?= $t['id'] ?>">

                <div class="modal-header glass-modal-header">
                  <h6 class="modal-title fw-bold" style="color: #2d1e26;"><?= e($t['judul']) ?></h6>
                  <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body glass-modal-body">
                  <?php if ($t['nilai'] !== null): ?>
                    <div class="alert alert-success rounded-4 p-3 mb-3 border-0">
                      <div class="d-flex justify-content-between align-items-center mb-1">
                        <span class="fw-bold">Nilai Anda: <?= number_format($t['nilai'], 1) ?> / 100</span>
                        <span class="badge badge-lisedu-success">Telah Dinilai</span>
                      </div>
                      <p class="small mb-0 text-muted">Feedback Dosen: <em>"<?= e($t['feedback_dosen'] ?: 'Pengerjaan baik.') ?>"</em></p>
                    </div>
                  <?php endif; ?>

                  <div class="mb-3">
                    <label class="form-label small fw-semibold text-muted">Unggah Berkas Laporan / Tugas</label>
                    <input type="file" name="file_jawaban" class="form-control form-control-lisedu">
                    <div class="form-text small text-muted">Format: PDF, ZIP, DOCX (Maks 15 MB)</div>
                    <?php if ($t['file_jawaban']): ?>
                      <div class="mt-2 small">
                        <a href="<?= BASE_URL ?>/<?= e($t['file_jawaban']) ?>" download class="text-decoration-none" style="color: var(--primary-pink);">
                          <i class="bi bi-paperclip"></i> Berkas yang sudah dikumpulkan
                        </a>
                      </div>
                    <?php endif; ?>
                  </div>

                  <div class="mb-2">
                    <label class="form-label small fw-semibold text-muted">Catatan Tambahan untuk Dosen</label>
                    <textarea name="catatan_mahasiswa" class="form-control form-control-lisedu" rows="3" placeholder="Tulis catatan jika ada..."></textarea>
                  </div>
                </div>
                <div class="modal-footer glass-modal-footer">
                  <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Tutup</button>
                  <button type="submit" class="btn btn-lisedu">Kirim Pengumpulan</button>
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
        <i class="bi bi-clipboard-check fs-1 text-muted d-block mb-2"></i>
        Belum ada tugas atau aktivitas yang perlu dikerjakan.
      </div>
    </div>
  <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

