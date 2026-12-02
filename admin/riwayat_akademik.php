<?php
/**
 * LisEdu - Riwayat Akademik Mahasiswa (Fitur Utama LisEdu)
 * Memisahkan histori semester secara permanen dari kelas aktif
 */

$pageTitle = 'Riwayat Akademik Mahasiswa';
$activeMenu = 'riwayat_akademik';
require_once __DIR__ . '/../includes/header.php';
check_role(['admin']);

// Selected Student filter
$selectedMhsId = (int)($_GET['id_mhs'] ?? 0);
$allMahasiswa = fetchAll("SELECT id, nim, nama_lengkap, prodi, semester_aktif FROM mahasiswa ORDER BY nama_lengkap ASC");

// Default to first student if none selected
if ($selectedMhsId === 0 && !empty($allMahasiswa)) {
    $selectedMhsId = (int)$allMahasiswa[0]['id'];
}

// Handle POST actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validate_csrf()) {
        set_flash('danger', 'Token keamanan kedaluwarsa. Silakan ulangi.');
        header("Location: riwayat_akademik.php?id_mhs={$selectedMhsId}");
        exit();
    }

    $action = $_POST['action'] ?? '';

    // 1. TAMBAH CATATAN RIWAYAT AKADEMIK
    if ($action === 'tambah_riwayat') {
        $mhsId     = (int)($_POST['id_mahasiswa'] ?? 0);
        $sem       = (int)($_POST['semester'] ?? 1);
        $ta        = trim($_POST['tahun_akademik'] ?? '2024/2025 Genap');
        $namaKelas = trim($_POST['nama_kelas'] ?? '');
        $namaMK    = trim($_POST['nama_mk'] ?? '');
        $sks       = (int)($_POST['sks'] ?? 3);
        $namaDosen = trim($_POST['nama_dosen'] ?? '');
        $nilaiAng  = (float)($_POST['nilai_angka'] ?? 0);
        $nilaiHur  = trim($_POST['nilai_huruf'] ?? 'A');
        $status    = $_POST['status'] ?? 'Lulus';
        $catatan   = trim($_POST['catatan'] ?? '');

        if (empty($namaKelas) || empty($namaMK)) {
            set_flash('danger', 'Nama kelas dan nama mata kuliah wajib diisi.');
        } else {
            execute("
                INSERT INTO riwayat_akademik (id_mahasiswa, semester, tahun_akademik, nama_kelas, nama_mk, sks, nama_dosen, nilai_angka, nilai_huruf, status, catatan)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ", [$mhsId, $sem, $ta, $namaKelas, $namaMK, $sks, $namaDosen, $nilaiAng, $nilaiHur, $status, $catatan]);

            set_flash('success', "Catatan riwayat akademik berhasil ditambahkan.");
        }
        header("Location: riwayat_akademik.php?id_mhs={$mhsId}");
        exit();
    }

    // 2. EDIT CATATAN RIWAYAT AKADEMIK
    if ($action === 'edit_riwayat') {
        $id        = (int)($_POST['id'] ?? 0);
        $mhsId     = (int)($_POST['id_mahasiswa'] ?? 0);
        $sem       = (int)($_POST['semester'] ?? 1);
        $ta        = trim($_POST['tahun_akademik'] ?? '');
        $namaKelas = trim($_POST['nama_kelas'] ?? '');
        $namaMK    = trim($_POST['nama_mk'] ?? '');
        $sks       = (int)($_POST['sks'] ?? 3);
        $namaDosen = trim($_POST['nama_dosen'] ?? '');
        $nilaiAng  = (float)($_POST['nilai_angka'] ?? 0);
        $nilaiHur  = trim($_POST['nilai_huruf'] ?? 'A');
        $status    = $_POST['status'] ?? 'Lulus';
        $catatan   = trim($_POST['catatan'] ?? '');

        execute("
            UPDATE riwayat_akademik 
            SET semester = ?, tahun_akademik = ?, nama_kelas = ?, nama_mk = ?, sks = ?, nama_dosen = ?, nilai_angka = ?, nilai_huruf = ?, status = ?, catatan = ?
            WHERE id = ?
        ", [$sem, $ta, $namaKelas, $namaMK, $sks, $namaDosen, $nilaiAng, $nilaiHur, $status, $catatan, $id]);

        set_flash('success', "Riwayat akademik berhasil diperbarui.");
        header("Location: riwayat_akademik.php?id_mhs={$mhsId}");
        exit();
    }

    // 3. HAPUS RIWAYAT AKADEMIK
    if ($action === 'hapus_riwayat') {
        $id    = (int)($_POST['id'] ?? 0);
        $mhsId = (int)($_POST['id_mahasiswa'] ?? 0);
        execute("DELETE FROM riwayat_akademik WHERE id = ?", [$id]);
        set_flash('success', "Catatan riwayat akademik berhasil dihapus.");
        header("Location: riwayat_akademik.php?id_mhs={$mhsId}");
        exit();
    }

    // 4. PINDAHKAN MAHASISWA KE KELAS BARU & NAIK SEMESTER
    if ($action === 'pindah_kelas_semester') {
        $mhsId       = (int)($_POST['id_mahasiswa'] ?? 0);
        $newSemester = (int)($_POST['new_semester'] ?? 1);
        $newKelasId  = (int)($_POST['new_id_kelas'] ?? 0);
        $ta          = trim($_POST['tahun_akademik'] ?? '2024/2025 Genap');

        $kelasBaru = fetchOne("SELECT k.*, mk.nama_mk FROM kelas k LEFT JOIN mata_kuliah mk ON k.id_mk = mk.id WHERE k.id = ?", [$newKelasId]);
        $dosenBaru = $kelasBaru['id_dosen_pengampu'] ? fetchOne("SELECT nama_dosen FROM dosen WHERE id = ?", [$kelasBaru['id_dosen_pengampu']]) : null;

        if ($kelasBaru) {
            // Update active student class and semester
            execute("
                UPDATE mahasiswa 
                SET semester_aktif = ?, id_kelas_aktif = ? 
                WHERE id = ?
            ", [$newSemester, $newKelasId, $mhsId]);

            // Add to peserta_kelas
            execute("INSERT IGNORE INTO peserta_kelas (id_kelas, id_mahasiswa) VALUES (?, ?)", [$newKelasId, $mhsId]);

            // RECORD IN ACADEMIC HISTORY AS NEW ENTRY WITHOUT OVERWRITING PREVIOUS HISTORIES!
            execute("
                INSERT INTO riwayat_akademik (id_mahasiswa, semester, tahun_akademik, id_kelas, nama_kelas, id_mk, nama_mk, sks, id_dosen, nama_dosen, status, catatan)
                VALUES (?, ?, ?, ?, ?, ?, ?, 3, ?, ?, 'Sedang Ditempuh', 'Mahasiswa resmi dipindahkan ke kelas baru')
            ", [
                $mhsId,
                $newSemester,
                $ta,
                $newKelasId,
                $kelasBaru['nama_kelas'],
                $kelasBaru['id_mk'],
                $kelasBaru['nama_mk'] ?? 'Mata Kuliah Semester',
                $kelasBaru['id_dosen_pengampu'],
                $dosenBaru['nama_dosen'] ?? 'Dosen Pengampu'
            ]);

            set_flash('success', "Mahasiswa berhasil dipindahkan ke {$kelasBaru['nama_kelas']} (Semester {$newSemester}) dan dicatat dalam histori akademik.");
        }
        header("Location: riwayat_akademik.php?id_mhs={$mhsId}");
        exit();
    }
}

// Fetch Selected Student details
$currentStudent = fetchOne("
    SELECT m.*, k.kode_kelas, k.nama_kelas as nama_kelas_aktif, k.ruangan
    FROM mahasiswa m
    LEFT JOIN kelas k ON m.id_kelas_aktif = k.id
    WHERE m.id = ?
", [$selectedMhsId]);

// Fetch All History Records for this student ordered by semester ASC
$historyList = fetchAll("
    SELECT * 
    FROM riwayat_akademik 
    WHERE id_mahasiswa = ? 
    ORDER BY semester ASC, id ASC
", [$selectedMhsId]);

// Group history by semester for clean timeline presentation
$historyBySemester = [];
foreach ($historyList as $hist) {
    $sem = $hist['semester'];
    if (!isset($historyBySemester[$sem])) {
        $historyBySemester[$sem] = [];
    }
    $historyBySemester[$sem][] = $hist;
}

// Fetch all available classes for transfer
$availableClasses = fetchAll("SELECT id, kode_kelas, nama_kelas, semester, tahun_akademik FROM kelas ORDER BY semester ASC, kode_kelas ASC");
?>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
  <div>
    <h4 class="fw-bold mb-1" style="color: #2d1e26;">Riwayat Akademik Mahasiswa</h4>
    <p class="text-muted small mb-0">Pantau perjalanan semester, kelas historis, dan histori mutasi kelas tanpa menimpa data masa lalu</p>
  </div>
  <div class="d-flex gap-2">
    <button type="button" class="btn btn-lisedu-soft" data-bs-toggle="modal" data-bs-target="#modalPindahKelas">
      <i class="bi bi-arrow-left-right"></i> Pindahkan Kelas & Semester
    </button>
    <button type="button" class="btn btn-lisedu" data-bs-toggle="modal" data-bs-target="#modalTambahRiwayat">
      <i class="bi bi-plus-circle"></i> Tambah Catatan Riwayat
    </button>
  </div>
</div>

<!-- Student Selector Bar -->
<div class="glass-card p-3 mb-4">
  <form method="GET" action="riwayat_akademik.php" class="row g-2 align-items-center">
    <div class="col-md-9">
      <div class="input-icon-group">
        <i class="bi bi-person-check input-icon-left"></i>
        <select name="id_mhs" class="form-select form-control-lisedu" onchange="this.form.submit()">
          <?php foreach ($allMahasiswa as $m): ?>
            <option value="<?= $m['id'] ?>" <?= $selectedMhsId == $m['id'] ? 'selected' : '' ?>>
              <?= e($m['nama_lengkap']) ?> &bull; NIM: <?= e($m['nim']) ?> &bull; Semester <?= e($m['semester_aktif']) ?> (<?= e($m['prodi']) ?>)
            </option>
          <?php endforeach; ?>
        </select>
      </div>
    </div>
    <div class="col-md-3">
      <button type="submit" class="btn btn-lisedu-soft w-100">
        <i class="bi bi-search me-1"></i> Tampilkan Riwayat
      </button>
    </div>
  </form>
</div>

<?php if ($currentStudent): ?>
  <!-- Student Profile Card (Sesuai Stitch) -->
  <div class="glass-card p-4 mb-4">
    <div class="row align-items-center">
      <div class="col-lg-7">
        <div class="d-flex align-items-center gap-3">
          <div style="width: 58px; height: 58px; border-radius: 50%; background: linear-gradient(135deg, #fce7f0, #b83265); color: #fff; display: flex; align-items: center; justify-content: center; font-size: 1.6rem; font-weight: 700; box-shadow: 0 4px 15px rgba(184, 50, 101, 0.2);">
            <?= strtoupper(substr($currentStudent['nama_lengkap'], 0, 1)) ?>
          </div>
          <div>
            <div class="d-flex align-items-center gap-2 mb-1">
              <span class="badge badge-lisedu-pink"><?= e($currentStudent['status_mahasiswa']) ?></span>
              <span class="badge" style="background: #fdf2f6; color: #b83265; font-weight: 600;">
                <i class="bi bi-star-fill text-warning me-1"></i> IPK <?= e($currentStudent['ipk'] ?? '3.84') ?>
              </span>
            </div>
            <h5 class="fw-bold mb-0" style="color: #2d1e26;"><?= e($currentStudent['nama_lengkap']) ?></h5>
            <span class="text-muted small">
              NIM: <code style="color: #b83265;"><?= e($currentStudent['nim']) ?></code> &bull; <?= e($currentStudent['prodi']) ?>
            </span>
          </div>
        </div>
      </div>

      <div class="col-lg-5 text-lg-end mt-3 mt-lg-0">
        <div class="d-inline-flex gap-2">
          <div class="p-2 px-3 rounded-4 text-start" style="background: rgba(253, 242, 246, 0.7); border: 1px solid var(--border-light);">
            <div class="text-muted small" style="font-size: 0.7rem;">Semester Aktif</div>
            <div class="fw-bold" style="color: #b83265; font-size: 0.9rem;">Semester <?= e($currentStudent['semester_aktif']) ?></div>
          </div>
          <div class="p-2 px-3 rounded-4 text-start" style="background: rgba(253, 242, 246, 0.7); border: 1px solid var(--border-light);">
            <div class="text-muted small" style="font-size: 0.7rem;">Kelas Saat Ini</div>
            <div class="fw-bold" style="color: #2d1e26; font-size: 0.9rem;"><?= e($currentStudent['nama_kelas_aktif'] ?? 'Belum Ada') ?></div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Timeline Riwayat Akademik Per Semester -->
  <div class="mb-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
      <h6 class="fw-bold mb-0" style="color: #2d1e26;">
        <i class="bi bi-clock-history me-1" style="color: var(--primary-pink);"></i> Garis Waktu Riwayat Semester
      </h6>
      <span class="text-muted small"><?= count($historyList) ?> Mata Kuliah Tercatat</span>
    </div>

    <?php if (!empty($historyBySemester)): ?>
      <div class="d-flex flex-column gap-4">
        <?php foreach ($historyBySemester as $semNumber => $semRecords): ?>
          <?php 
            $isCurrentSemester = ($semNumber == $currentStudent['semester_aktif']);
            $firstRecord = $semRecords[0];
          ?>
          <div class="glass-card p-4" style="border: <?= $isCurrentSemester ? '2px solid var(--primary-pink)' : '1px solid var(--glass-border)' ?>;">
            <!-- Semester Header -->
            <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 pb-2 border-bottom" style="border-color: rgba(240, 215, 226, 0.6) !important;">
              <div class="d-flex align-items-center gap-2">
                <span class="badge <?= $isCurrentSemester ? 'badge-lisedu-solid' : 'badge-lisedu-pink' ?>" style="font-size: 0.82rem; padding: 6px 14px;">
                  Semester <?= $semNumber ?>
                </span>
                <span class="fw-bold" style="color: #2d1e26;">
                  Kelas: <?= e($firstRecord['nama_kelas']) ?>
                </span>
                <span class="text-muted small">&bull; Tahun Akademik: <?= e($firstRecord['tahun_akademik']) ?></span>
              </div>
              <div>
                <?php if ($isCurrentSemester): ?>
                  <span class="badge badge-lisedu-solid"><i class="bi bi-circle-fill text-warning me-1" style="font-size: 0.5rem;"></i> Semester Sedang Berjalan</span>
                <?php else: ?>
                  <span class="badge badge-lisedu-success"><i class="bi bi-check-all me-1"></i> Telah Diselesaikan</span>
                <?php endif; ?>
              </div>
            </div>

            <!-- Table of Courses in this Semester -->
            <div class="table-responsive">
              <table class="table table-borderless table-sm mb-0 align-middle">
                <thead>
                  <tr class="text-muted small" style="border-bottom: 1px dashed var(--border-light);">
                    <th>Mata Kuliah</th>
                    <th>SKS</th>
                    <th>Dosen Pengampu</th>
                    <th>Nilai Akhir</th>
                    <th>Status</th>
                    <th>Catatan</th>
                    <th class="text-end">Aksi</th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($semRecords as $item): ?>
                    <tr>
                      <td>
                        <div class="fw-semibold" style="color: #2d1e26; font-size: 0.88rem;"><?= e($item['nama_mk']) ?></div>
                      </td>
                      <td><span class="badge badge-lisedu-lavender"><?= e($item['sks']) ?> SKS</span></td>
                      <td><span class="small text-muted"><?= e($item['nama_dosen'] ?: '-') ?></span></td>
                      <td>
                        <?php if ($item['status'] === 'Sedang Ditempuh'): ?>
                          <span class="text-muted small">-</span>
                        <?php else: ?>
                          <span class="fw-bold" style="color: var(--primary-pink);"><?= e($item['nilai_huruf']) ?></span>
                          <span class="text-muted small">(<?= number_format($item['nilai_angka'], 1) ?>)</span>
                        <?php endif; ?>
                      </td>
                      <td>
                        <?php if ($item['status'] === 'Lulus'): ?>
                          <span class="badge badge-lisedu-success">Lulus</span>
                        <?php elseif ($item['status'] === 'Sedang Ditempuh'): ?>
                          <span class="badge badge-lisedu-pink">Sedang Ditempuh</span>
                        <?php else: ?>
                          <span class="badge badge-lisedu-amber"><?= e($item['status']) ?></span>
                        <?php endif; ?>
                      </td>
                      <td><span class="small text-muted"><?= e($item['catatan'] ?: '-') ?></span></td>
                      <td class="text-end">
                        <div class="btn-group btn-group-sm">
                          <!-- Edit Button -->
                          <button type="button" class="btn btn-sm btn-lisedu-soft" data-bs-toggle="modal" data-bs-target="#modalEditRiwayat<?= $item['id'] ?>" title="Edit">
                            <i class="bi bi-pencil"></i>
                          </button>
                          <!-- Delete Button -->
                          <button type="button" class="btn btn-sm btn-lisedu-soft text-danger" data-bs-toggle="modal" data-bs-target="#modalHapusRiwayat<?= $item['id'] ?>" title="Hapus">
                            <i class="bi bi-trash"></i>
                          </button>
                        </div>

                        <!-- Modal Edit Riwayat Entry -->
                        <div class="modal fade" id="modalEditRiwayat<?= $item['id'] ?>" tabindex="-1" aria-hidden="true">
                          <div class="modal-dialog modal-dialog-centered">
                            <div class="modal-content glass-modal text-start">
                              <form method="POST" action="riwayat_akademik.php">
                                <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
                                <input type="hidden" name="action" value="edit_riwayat">
                                <input type="hidden" name="id" value="<?= $item['id'] ?>">
                                <input type="hidden" name="id_mahasiswa" value="<?= $currentStudent['id'] ?>">

                                <div class="modal-header glass-modal-header">
                                  <h6 class="modal-title fw-bold">Edit Riwayat Akademik</h6>
                                  <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                </div>
                                <div class="modal-body glass-modal-body">
                                  <div class="row g-2 mb-3">
                                    <div class="col-4">
                                      <label class="form-label small fw-semibold text-muted">Semester</label>
                                      <input type="number" name="semester" class="form-control form-control-lisedu" value="<?= e($item['semester']) ?>" required>
                                    </div>
                                    <div class="col-8">
                                      <label class="form-label small fw-semibold text-muted">Tahun Akademik</label>
                                      <input type="text" name="tahun_akademik" class="form-control form-control-lisedu" value="<?= e($item['tahun_akademik']) ?>" required>
                                    </div>
                                  </div>
                                  <div class="row g-2 mb-3">
                                    <div class="col-6">
                                      <label class="form-label small fw-semibold text-muted">Nama Kelas</label>
                                      <input type="text" name="nama_kelas" class="form-control form-control-lisedu" value="<?= e($item['nama_kelas']) ?>" required>
                                    </div>
                                    <div class="col-6">
                                      <label class="form-label small fw-semibold text-muted">SKS</label>
                                      <input type="number" name="sks" class="form-control form-control-lisedu" value="<?= e($item['sks']) ?>" required>
                                    </div>
                                  </div>
                                  <div class="mb-3">
                                    <label class="form-label small fw-semibold text-muted">Nama Mata Kuliah</label>
                                    <input type="text" name="nama_mk" class="form-control form-control-lisedu" value="<?= e($item['nama_mk']) ?>" required>
                                  </div>
                                  <div class="mb-3">
                                    <label class="form-label small fw-semibold text-muted">Dosen Pengampu</label>
                                    <input type="text" name="nama_dosen" class="form-control form-control-lisedu" value="<?= e($item['nama_dosen']) ?>">
                                  </div>
                                  <div class="row g-2 mb-3">
                                    <div class="col-4">
                                      <label class="form-label small fw-semibold text-muted">Nilai Angka</label>
                                      <input type="number" step="0.1" name="nilai_angka" class="form-control form-control-lisedu" value="<?= e($item['nilai_angka']) ?>">
                                    </div>
                                    <div class="col-4">
                                      <label class="form-label small fw-semibold text-muted">Nilai Huruf</label>
                                      <input type="text" name="nilai_huruf" class="form-control form-control-lisedu" value="<?= e($item['nilai_huruf']) ?>">
                                    </div>
                                    <div class="col-4">
                                      <label class="form-label small fw-semibold text-muted">Status</label>
                                      <select name="status" class="form-select form-control-lisedu">
                                        <option value="Lulus" <?= $item['status'] === 'Lulus' ? 'selected' : '' ?>>Lulus</option>
                                        <option value="Sedang Ditempuh" <?= $item['status'] === 'Sedang Ditempuh' ? 'selected' : '' ?>>Sedang Ditempuh</option>
                                        <option value="Mengulang" <?= $item['status'] === 'Mengulang' ? 'selected' : '' ?>>Mengulang</option>
                                        <option value="Batal" <?= $item['status'] === 'Batal' ? 'selected' : '' ?>>Batal</option>
                                      </select>
                                    </div>
                                  </div>
                                  <div class="mb-2">
                                    <label class="form-label small fw-semibold text-muted">Catatan</label>
                                    <input type="text" name="catatan" class="form-control form-control-lisedu" value="<?= e($item['catatan']) ?>">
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

                        <!-- Modal Hapus Riwayat Entry -->
                        <div class="modal fade" id="modalHapusRiwayat<?= $item['id'] ?>" tabindex="-1" aria-hidden="true">
                          <div class="modal-dialog modal-dialog-centered modal-sm">
                            <div class="modal-content glass-modal text-center p-3">
                              <form method="POST" action="riwayat_akademik.php">
                                <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
                                <input type="hidden" name="action" value="hapus_riwayat">
                                <input type="hidden" name="id" value="<?= $item['id'] ?>">
                                <input type="hidden" name="id_mahasiswa" value="<?= $currentStudent['id'] ?>">

                                <div class="my-2"><i class="bi bi-trash3-fill text-danger fs-1"></i></div>
                                <h6 class="fw-bold mb-2">Hapus Catatan Riwayat?</h6>
                                <p class="text-muted small mb-3">
                                  Mata kuliah <strong><?= e($item['nama_mk']) ?></strong> di Semester <?= e($item['semester']) ?> akan dihapus dari histori.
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
        <?php endforeach; ?>
      </div>
    <?php else: ?>
      <div class="glass-card p-4 text-center text-muted">
        <i class="bi bi-journal-x fs-1 text-muted d-block mb-2"></i>
        Belum ada riwayat akademik untuk mahasiswa ini. Silakan tambahkan riwayat atau mutasi kelas baru.
      </div>
    <?php endif; ?>
  </div>

  <!-- Modal Pindahkan Kelas & Semester Baru (Without overwriting history!) -->
  <div class="modal fade" id="modalPindahKelas" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content glass-modal text-start">
        <form method="POST" action="riwayat_akademik.php">
          <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
          <input type="hidden" name="action" value="pindah_kelas_semester">
          <input type="hidden" name="id_mahasiswa" value="<?= $currentStudent['id'] ?>">

          <div class="modal-header glass-modal-header">
            <div>
              <h6 class="modal-title fw-bold" style="color: #2d1e26;">Pindahkan Mahasiswa ke Kelas / Semester Baru</h6>
              <span class="text-muted small" style="font-size: 0.75rem;">Histori semester sebelumnya tetap tersimpan rapi</span>
            </div>
            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
          </div>
          <div class="modal-body glass-modal-body">
            <div class="alert alert-info small rounded-4 mb-3 border-0" style="background: #fdf2f6; color: #b83265;">
              <i class="bi bi-info-circle-fill me-1"></i>
              Mahasiswa <strong><?= e($currentStudent['nama_lengkap']) ?></strong> saat ini berada di <strong>Semester <?= e($currentStudent['semester_aktif']) ?></strong> (Kelas: <?= e($currentStudent['nama_kelas_aktif'] ?? 'Belum Ada') ?>).
            </div>

            <div class="mb-3">
              <label class="form-label small fw-semibold text-muted">Semester Baru yang Dituju</label>
              <input type="number" name="new_semester" class="form-control form-control-lisedu" value="<?= e($currentStudent['semester_aktif'] + 1) ?>" min="1" max="14" required>
            </div>

            <div class="mb-3">
              <label class="form-label small fw-semibold text-muted">Tahun Akademik</label>
              <input type="text" name="tahun_akademik" class="form-control form-control-lisedu" value="2024/2025 Genap" required>
            </div>

            <div class="mb-3">
              <label class="form-label small fw-semibold text-muted">Pilih Kelas Baru</label>
              <select name="new_id_kelas" class="form-select form-control-lisedu" required>
                <option value="">-- Pilih Kelas Baru --</option>
                <?php foreach ($availableClasses as $c): ?>
                  <option value="<?= $c['id'] ?>">
                    <?= e($c['kode_kelas']) ?> - <?= e($c['nama_kelas']) ?> (Semester <?= e($c['semester']) ?>)
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>
          <div class="modal-footer glass-modal-footer">
            <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Batal</button>
            <button type="submit" class="btn btn-lisedu">Proses Perpindahan Kelas</button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <!-- Modal Tambah Riwayat Manual -->
  <div class="modal fade" id="modalTambahRiwayat" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content glass-modal text-start">
        <form method="POST" action="riwayat_akademik.php">
          <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
          <input type="hidden" name="action" value="tambah_riwayat">
          <input type="hidden" name="id_mahasiswa" value="<?= $currentStudent['id'] ?>">

          <div class="modal-header glass-modal-header">
            <h6 class="modal-title fw-bold" style="color: #2d1e26;">Tambah Catatan Riwayat Akademik</h6>
            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
          </div>
          <div class="modal-body glass-modal-body">
            <div class="row g-2 mb-3">
              <div class="col-4">
                <label class="form-label small fw-semibold text-muted">Semester <span class="text-danger">*</span></label>
                <input type="number" name="semester" class="form-control form-control-lisedu" value="<?= e($currentStudent['semester_aktif']) ?>" required>
              </div>
              <div class="col-8">
                <label class="form-label small fw-semibold text-muted">Tahun Akademik <span class="text-danger">*</span></label>
                <input type="text" name="tahun_akademik" class="form-control form-control-lisedu" value="2024/2025 Genap" required>
              </div>
            </div>
            <div class="row g-2 mb-3">
              <div class="col-6">
                <label class="form-label small fw-semibold text-muted">Nama Kelas <span class="text-danger">*</span></label>
                <input type="text" name="nama_kelas" class="form-control form-control-lisedu" placeholder="Contoh: TI-04" required>
              </div>
              <div class="col-6">
                <label class="form-label small fw-semibold text-muted">SKS</label>
                <input type="number" name="sks" class="form-control form-control-lisedu" value="3" required>
              </div>
            </div>
            <div class="mb-3">
              <label class="form-label small fw-semibold text-muted">Nama Mata Kuliah <span class="text-danger">*</span></label>
              <input type="text" name="nama_mk" class="form-control form-control-lisedu" placeholder="Nama mata kuliah" required>
            </div>
            <div class="mb-3">
              <label class="form-label small fw-semibold text-muted">Dosen Pengampu</label>
              <input type="text" name="nama_dosen" class="form-control form-control-lisedu" placeholder="Nama dosen pengajar">
            </div>
            <div class="row g-2 mb-3">
              <div class="col-4">
                <label class="form-label small fw-semibold text-muted">Nilai Angka</label>
                <input type="number" step="0.1" name="nilai_angka" class="form-control form-control-lisedu" value="85.0">
              </div>
              <div class="col-4">
                <label class="form-label small fw-semibold text-muted">Nilai Huruf</label>
                <input type="text" name="nilai_huruf" class="form-control form-control-lisedu" value="A">
              </div>
              <div class="col-4">
                <label class="form-label small fw-semibold text-muted">Status</label>
                <select name="status" class="form-select form-control-lisedu">
                  <option value="Lulus">Lulus</option>
                  <option value="Sedang Ditempuh">Sedang Ditempuh</option>
                  <option value="Mengulang">Mengulang</option>
                  <option value="Batal">Batal</option>
                </select>
              </div>
            </div>
            <div class="mb-2">
              <label class="form-label small fw-semibold text-muted">Catatan Evaluasi</label>
              <input type="text" name="catatan" class="form-control form-control-lisedu" placeholder="Catatan kelulusan...">
            </div>
          </div>
          <div class="modal-footer glass-modal-footer">
            <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Batal</button>
            <button type="submit" class="btn btn-lisedu">Simpan Catatan</button>
          </div>
        </form>
      </div>
    </div>
  </div>

<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

