<?php
/**
 * LisEdu - Aktivitas Pembelajaran (Tugas, Kuis, Presensi) - Portal Dosen
 */

$pageTitle = 'Aktivitas Pembelajaran';
$activeMenu = 'aktivitas';
require_once __DIR__ . '/../includes/header.php';
check_role(['dosen']);

$dosenId = $user['profile']['id'] ?? 0;

// Handle POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validate_csrf()) {
        set_flash('danger', 'Token keamanan kedaluwarsa.');
        header("Location: aktivitas.php");
        exit();
    }

    $action = $_POST['action'] ?? '';

    if ($action === 'tambah') {
        $judul    = trim($_POST['judul'] ?? '');
        $idKelas  = (int)($_POST['id_kelas'] ?? 0);
        $tipe     = $_POST['tipe_aktivitas'] ?? 'tugas';
        $desk     = trim($_POST['deskripsi'] ?? '');
        $deadline = !empty($_POST['deadline']) ? $_POST['deadline'] : null;
        $bobot    = (int)($_POST['bobot'] ?? 15);

        $kelas = fetchOne("SELECT id_mk FROM kelas WHERE id = ?", [$idKelas]);
        $idMK  = $kelas['id_mk'] ?? 1;

        execute("
            INSERT INTO aktivitas_pembelajaran (id_kelas, id_mk, id_dosen, tipe_aktivitas, judul, deskripsi, deadline, bobot, status)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'aktif')
        ", [$idKelas, $idMK, $dosenId, $tipe, $judul, $desk, $deadline, $bobot]);

        set_flash('success', "Aktivitas '{$judul}' berhasil diterbitkan!");
        header("Location: aktivitas.php");
        exit();
    }

    if ($action === 'beri_nilai') {
        $subId    = (int)($_POST['id_submission'] ?? 0);
        $nilai    = (float)($_POST['nilai'] ?? 0);
        $feedback = trim($_POST['feedback_dosen'] ?? '');

        execute("
            UPDATE pengumpulan_tugas 
            SET nilai = ?, feedback_dosen = ?, status_pengumpulan = 'Sudah Dinilai' 
            WHERE id = ?
        ", [$nilai, $feedback, $subId]);

        set_flash('success', "Penilaian tugas mahasiswa berhasil disimpan!");
        header("Location: aktivitas.php");
        exit();
    }

    if ($action === 'hapus') {
        $id = (int)($_POST['id'] ?? 0);
        execute("DELETE FROM aktivitas_pembelajaran WHERE id = ? AND id_dosen = ?", [$id, $dosenId]);
        set_flash('success', "Aktivitas berhasil dihapus.");
        header("Location: aktivitas.php");
        exit();
    }
}

$aktivitasList = fetchAll("
    SELECT a.*, k.kode_kelas, k.nama_kelas, mk.nama_mk
    FROM aktivitas_pembelajaran a
    JOIN kelas k ON a.id_kelas = k.id
    JOIN mata_kuliah mk ON a.id_mk = mk.id
    WHERE a.id_dosen = ? OR ? = 0
    ORDER BY a.deadline DESC
", [$dosenId, $dosenId]);

$kelasList = fetchAll("SELECT id, kode_kelas, nama_kelas FROM kelas WHERE id_dosen_pengampu = ? OR ? = 0", [$dosenId, $dosenId]);
?>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
  <div>
    <h4 class="fw-bold mb-1" style="color: #2d1e26;">Aktivitas & Evaluasi Pembelajaran</h4>
    <p class="text-muted small mb-0">Kelola rilis tugas praktikum, kuis berkala, dan evaluasi capaian mahasiswa</p>
  </div>
  <button type="button" class="btn btn-lisedu" data-bs-toggle="modal" data-bs-target="#modalTambahAktivitas">
    <i class="bi bi-plus-circle"></i> Buat Evaluasi Baru
  </button>
</div>

<div class="row g-3">
  <?php if (!empty($aktivitasList)): ?>
    <?php foreach ($aktivitasList as $row): ?>
      <div class="col-md-6 col-lg-4">
        <div class="glass-card p-4 h-100 d-flex flex-column justify-content-between glass-card-hover">
          <div>
            <div class="d-flex justify-content-between align-items-center mb-2">
              <span class="badge" style="background: #fdf2f6; color: #b83265; font-weight: 600;">
                <?= e($row['kode_kelas']) ?> &bull; <?= e($row['nama_mk']) ?>
              </span>
              <span class="badge badge-lisedu-lavender"><?= strtoupper($row['tipe_aktivitas']) ?></span>
            </div>

            <h5 class="fw-bold mb-2" style="color: #2d1e26; font-size: 1.05rem;"><?= e($row['judul']) ?></h5>
            <p class="text-muted small mb-3" style="font-size: 0.8rem; line-height: 1.5;">
              <?= e($row['deskripsi'] ?: 'Kerjakan evaluasi sesuai instruksi dan kumpulkan sebelum batas waktu.') ?>
            </p>
          </div>

          <div class="pt-3 border-top" style="border-color: rgba(240, 215, 226, 0.4) !important;">
            <div class="d-flex justify-content-between align-items-center mb-3">
              <span class="badge badge-lisedu-amber">
                <i class="bi bi-clock me-1"></i> <?= $row['deadline'] ? date('d M Y, H:i', strtotime($row['deadline'])) : 'Tidak Ada Batas' ?>
              </span>
              <span class="badge badge-lisedu-solid">Bobot <?= e($row['bobot']) ?>%</span>
            </div>

            <div class="d-flex gap-2">
              <button type="button" class="btn btn-sm btn-lisedu flex-grow-1" data-bs-toggle="modal" data-bs-target="#modalSubmissions<?= $row['id'] ?>">
                <i class="bi bi-people-fill me-1"></i> Periksa Jawaban
              </button>
              <form method="POST" action="aktivitas.php" onsubmit="return confirm('Hapus aktivitas ini?');">
                <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
                <input type="hidden" name="action" value="hapus">
                <input type="hidden" name="id" value="<?= $row['id'] ?>">
                <button type="submit" class="btn btn-sm btn-lisedu-soft text-danger"><i class="bi bi-trash"></i></button>
              </form>
            </div>
          </div>
        </div>

        <!-- Modal Rekap Pengumpulan Mahasiswa -->
        <?php 
          $subs = fetchAll("
              SELECT pt.*, m.nama_lengkap, m.nim 
              FROM pengumpulan_tugas pt 
              JOIN mahasiswa m ON pt.id_mahasiswa = m.id 
              WHERE pt.id_aktivitas = ? 
              ORDER BY pt.submitted_at DESC
          ", [$row['id']]);
        ?>
        <div class="modal fade" id="modalSubmissions<?= $row['id'] ?>" tabindex="-1" aria-hidden="true">
          <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content glass-modal text-start">
              <div class="modal-header glass-modal-header">
                <div>
                  <h6 class="modal-title fw-bold" style="color: #2d1e26;">Rekap Pengumpulan: <?= e($row['judul']) ?></h6>
                  <span class="text-muted small"><?= count($subs) ?> mahasiswa telah mengumpulkan</span>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
              </div>
              <div class="modal-body glass-modal-body">
                <?php if (!empty($subs)): ?>
                  <div class="table-responsive">
                    <table class="table table-sm table-borderless align-middle mb-0">
                      <thead>
                        <tr class="text-muted small border-bottom">
                          <th>Mahasiswa</th>
                          <th>Waktu Kirim</th>
                          <th>Berkas</th>
                          <th>Nilai</th>
                          <th>Feedback</th>
                          <th class="text-end">Aksi</th>
                        </tr>
                      </thead>
                      <tbody>
                        <?php foreach ($subs as $s): ?>
                          <tr>
                            <td>
                              <div class="fw-semibold small"><?= e($s['nama_lengkap']) ?></div>
                              <span class="text-muted small" style="font-size: 0.72rem;">NIM: <?= e($s['nim']) ?></span>
                            </td>
                            <td class="small text-muted" style="font-size: 0.72rem;">
                              <?= date('d M, H:i', strtotime($s['submitted_at'])) ?>
                            </td>
                            <td>
                              <?php if ($s['file_jawaban']): ?>
                                <a href="<?= BASE_URL ?>/<?= e($s['file_jawaban']) ?>" download class="btn btn-sm btn-lisedu-soft" style="font-size: 0.72rem; padding: 2px 8px;">
                                  <i class="bi bi-download"></i> Berkas
                                </a>
                              <?php else: ?>
                                <span class="text-muted small">-</span>
                              <?php endif; ?>
                            </td>
                            <td>
                              <?php if ($s['nilai'] !== null): ?>
                                <span class="badge badge-lisedu-success"><?= number_format($s['nilai'], 1) ?></span>
                              <?php else: ?>
                                <span class="badge badge-lisedu-amber">Belum</span>
                              <?php endif; ?>
                            </td>
                            <td>
                              <span class="small text-muted text-truncate d-inline-block" style="max-width: 140px; font-size: 0.72rem;">
                                <?= e($s['feedback_dosen'] ?: 'Belum ada feedback') ?>
                              </span>
                            </td>
                            <td class="text-end">
                              <button type="button" class="btn btn-sm btn-lisedu" style="font-size: 0.72rem; padding: 2px 8px;" data-bs-toggle="collapse" data-bs-target="#formNilai<?= $s['id'] ?>">
                                Nilai
                              </button>
                            </td>
                          </tr>
                          <tr class="collapse" id="formNilai<?= $s['id'] ?>">
                            <td colspan="6" class="p-3 rounded-4" style="background: rgba(253, 242, 246, 0.7);">
                              <form method="POST" action="aktivitas.php" class="row g-2 align-items-center">
                                <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
                                <input type="hidden" name="action" value="beri_nilai">
                                <input type="hidden" name="id_submission" value="<?= $s['id'] ?>">
                                <div class="col-md-3">
                                  <label class="form-label small fw-semibold text-muted mb-1">Nilai (0 - 100)</label>
                                  <input type="number" step="0.5" name="nilai" class="form-control form-control-sm form-control-lisedu" value="<?= e($s['nilai'] ?? 85) ?>" min="0" max="100" required>
                                </div>
                                <div class="col-md-6">
                                  <label class="form-label small fw-semibold text-muted mb-1">Feedback / Catatan Evaluasi</label>
                                  <input type="text" name="feedback_dosen" class="form-control form-control-sm form-control-lisedu" value="<?= e($s['feedback_dosen'] ?? '') ?>" placeholder="Tulis catatan evaluasi...">
                                </div>
                                <div class="col-md-3 mt-4">
                                  <button type="submit" class="btn btn-sm btn-lisedu w-100">Simpan Nilai</button>
                                </div>
                              </form>
                            </td>
                          </tr>
                        <?php endforeach; ?>
                      </tbody>
                    </table>
                  </div>
                <?php else: ?>
                  <p class="text-center text-muted small my-3">Belum ada mahasiswa yang mengumpulkan tugas ini.</p>
                <?php endif; ?>
              </div>
              <div class="modal-footer glass-modal-footer">
                <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Tutup</button>
              </div>
            </div>
          </div>
        </div>
      </div>
    <?php endforeach; ?>
  <?php else: ?>
    <div class="col-12">
      <div class="glass-card p-5 text-center text-muted">
        <i class="bi bi-clipboard-plus fs-1 text-muted d-block mb-2"></i>
        Belum ada aktivitas evaluasi atau tugas yang dibuat.
      </div>
    </div>
  <?php endif; ?>
</div>

<!-- Modal Tambah Aktivitas -->
<div class="modal fade" id="modalTambahAktivitas" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content glass-modal text-start">
      <form method="POST" action="aktivitas.php">
        <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
        <input type="hidden" name="action" value="tambah">

        <div class="modal-header glass-modal-header">
          <h6 class="modal-title fw-bold" style="color: #2d1e26;">Buat Tugas / Kuis Baru</h6>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body glass-modal-body">
          <div class="mb-3">
            <label class="form-label small fw-semibold text-muted">Judul Aktivitas <span class="text-danger">*</span></label>
            <input type="text" name="judul" class="form-control form-control-lisedu" placeholder="Contoh: Tugas 04: Query Optimization & Indexing" required>
          </div>
          <div class="row g-2 mb-3">
            <div class="col-6">
              <label class="form-label small fw-semibold text-muted">Kelas Tujuan <span class="text-danger">*</span></label>
              <select name="id_kelas" class="form-select form-control-lisedu" required>
                <?php foreach ($kelasList as $k): ?>
                  <option value="<?= $k['id'] ?>"><?= e($k['kode_kelas']) ?> - <?= e($k['nama_kelas']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-6">
              <label class="form-label small fw-semibold text-muted">Tipe</label>
              <select name="tipe_aktivitas" class="form-select form-control-lisedu">
                <option value="tugas">Tugas Kuliah</option>
                <option value="kuis">Kuis Online</option>
                <option value="presensi">Presensi Sesi</option>
                <option value="pengumuman">Pengumuman</option>
              </select>
            </div>
          </div>
          <div class="row g-2 mb-3">
            <div class="col-7">
              <label class="form-label small fw-semibold text-muted">Tenggat Waktu (Deadline)</label>
              <input type="datetime-local" name="deadline" class="form-control form-control-lisedu">
            </div>
            <div class="col-5">
              <label class="form-label small fw-semibold text-muted">Bobot Nilai (%)</label>
              <input type="number" name="bobot" class="form-control form-control-lisedu" value="15" min="1" max="100">
            </div>
          </div>
          <div class="mb-2">
            <label class="form-label small fw-semibold text-muted">Petunjuk Pengerjaan</label>
            <textarea name="deskripsi" class="form-control form-control-lisedu" rows="3" placeholder="Deskripsikan format pengumpulan tugas..."></textarea>
          </div>
        </div>
        <div class="modal-footer glass-modal-footer">
          <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Batal</button>
          <button type="submit" class="btn btn-lisedu">Terbitkan Aktivitas</button>
        </div>
      </form>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

