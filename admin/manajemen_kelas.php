<?php
/**
 * LisEdu - Manajemen Kelas & Peserta Kelas
 */

$pageTitle = 'Manajemen Kelas';
$activeMenu = 'manajemen_kelas';
require_once __DIR__ . '/../includes/header.php';
check_role(['admin']);

// Selected Class filter
$selectedKelasId = (int)($_GET['id_kelas'] ?? 0);
$allKelas = fetchAll("
    SELECT k.*, mk.nama_mk, d.nama_dosen,
           (SELECT COUNT(*) FROM peserta_kelas pk WHERE pk.id_kelas = k.id) as total_peserta
    FROM kelas k
    LEFT JOIN mata_kuliah mk ON k.id_mk = mk.id
    LEFT JOIN dosen d ON k.id_dosen_pengampu = d.id
    ORDER BY k.semester ASC, k.kode_kelas ASC
");

if ($selectedKelasId === 0 && !empty($allKelas)) {
    $selectedKelasId = (int)$allKelas[0]['id'];
}

// Handle POST actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validate_csrf()) {
        set_flash('danger', 'Token keamanan kedaluwarsa. Silakan ulangi.');
        header("Location: manajemen_kelas.php?id_kelas={$selectedKelasId}");
        exit();
    }

    $action = $_POST['action'] ?? '';

    // 1. TAMBAH MAHASISWA KE KELAS
    if ($action === 'tambah_peserta') {
        $kelasId = (int)($_POST['id_kelas'] ?? 0);
        $mhsId   = (int)($_POST['id_mahasiswa'] ?? 0);

        if ($kelasId && $mhsId) {
            $exists = fetchOne("SELECT id FROM peserta_kelas WHERE id_kelas = ? AND id_mahasiswa = ?", [$kelasId, $mhsId]);
            if ($exists) {
                set_flash('warning', 'Mahasiswa tersebut sudah terdaftar di kelas ini.');
            } else {
                execute("INSERT INTO peserta_kelas (id_kelas, id_mahasiswa) VALUES (?, ?)", [$kelasId, $mhsId]);

                // Update active class in mahasiswa table if empty
                execute("UPDATE mahasiswa SET id_kelas_aktif = ? WHERE id = ? AND (id_kelas_aktif IS NULL OR id_kelas_aktif = 0)", [$kelasId, $mhsId]);

                // Record in academic history
                $kelasInfo = fetchOne("SELECT k.*, mk.nama_mk FROM kelas k LEFT JOIN mata_kuliah mk ON k.id_mk = mk.id WHERE k.id = ?", [$kelasId]);
                if ($kelasInfo) {
                    execute("
                        INSERT INTO riwayat_akademik (id_mahasiswa, semester, tahun_akademik, id_kelas, nama_kelas, id_mk, nama_mk, sks, id_dosen, status, catatan)
                        VALUES (?, ?, ?, ?, ?, ?, ?, 3, ?, 'Sedang Ditempuh', 'Terdaftar di kelas')
                    ", [
                        $mhsId,
                        $kelasInfo['semester'],
                        $kelasInfo['tahun_akademik'],
                        $kelasId,
                        $kelasInfo['nama_kelas'],
                        $kelasInfo['id_mk'],
                        $kelasInfo['nama_mk'] ?? 'Mata Kuliah',
                        $kelasInfo['id_dosen_pengampu']
                    ]);
                }

                set_flash('success', 'Mahasiswa berhasil ditambahkan ke kelas.');
            }
        }
        header("Location: manajemen_kelas.php?id_kelas={$kelasId}");
        exit();
    }

    // 2. PINDAHKAN MAHASISWA KE KELAS LAIN
    if ($action === 'pindah_kelas') {
        $fromKelasId = (int)($_POST['from_kelas_id'] ?? 0);
        $toKelasId   = (int)($_POST['to_kelas_id'] ?? 0);
        $mhsId       = (int)($_POST['id_mahasiswa'] ?? 0);

        if ($fromKelasId && $toKelasId && $mhsId) {
            // Remove from old class
            execute("DELETE FROM peserta_kelas WHERE id_kelas = ? AND id_mahasiswa = ?", [$fromKelasId, $mhsId]);

            // Add to new class
            execute("INSERT IGNORE INTO peserta_kelas (id_kelas, id_mahasiswa) VALUES (?, ?)", [$toKelasId, $mhsId]);

            // Update student's active class
            execute("UPDATE mahasiswa SET id_kelas_aktif = ? WHERE id = ?", [$toKelasId, $mhsId]);

            // Record in academic history
            $kelasBaru = fetchOne("SELECT k.*, mk.nama_mk FROM kelas k LEFT JOIN mata_kuliah mk ON k.id_mk = mk.id WHERE k.id = ?", [$toKelasId]);
            if ($kelasBaru) {
                execute("
                    INSERT INTO riwayat_akademik (id_mahasiswa, semester, tahun_akademik, id_kelas, nama_kelas, id_mk, nama_mk, sks, id_dosen, status, catatan)
                    VALUES (?, ?, ?, ?, ?, ?, ?, 3, ?, 'Sedang Ditempuh', 'Mutasi pindah kelas')
                ", [
                    $mhsId,
                    $kelasBaru['semester'],
                    $kelasBaru['tahun_akademik'],
                    $toKelasId,
                    $kelasBaru['nama_kelas'],
                    $kelasBaru['id_mk'],
                    $kelasBaru['nama_mk'] ?? 'Mata Kuliah',
                    $kelasBaru['id_dosen_pengampu']
                ]);
            }

            set_flash('success', 'Mahasiswa berhasil dipindahkan ke kelas tujuan dan dicatat dalam histori.');
        }
        header("Location: manajemen_kelas.php?id_kelas={$toKelasId}");
        exit();
    }

    // 3. KELUARKAN MAHASISWA DARI KELAS
    if ($action === 'keluarkan_peserta') {
        $kelasId = (int)($_POST['id_kelas'] ?? 0);
        $mhsId   = (int)($_POST['id_mahasiswa'] ?? 0);

        execute("DELETE FROM peserta_kelas WHERE id_kelas = ? AND id_mahasiswa = ?", [$kelasId, $mhsId]);
        execute("UPDATE mahasiswa SET id_kelas_aktif = NULL WHERE id = ? AND id_kelas_aktif = ?", [$mhsId, $kelasId]);

        set_flash('success', 'Mahasiswa telah dikeluarkan dari kelas.');
        header("Location: manajemen_kelas.php?id_kelas={$kelasId}");
        exit();
    }
}

// Fetch details for currently selected class
$currentKelas = fetchOne("
    SELECT k.*, mk.nama_mk, mk.kode_mk, mk.sks, d.nama_dosen, d.nidn,
           (SELECT COUNT(*) FROM peserta_kelas pk WHERE pk.id_kelas = k.id) as total_peserta
    FROM kelas k
    LEFT JOIN mata_kuliah mk ON k.id_mk = mk.id
    LEFT JOIN dosen d ON k.id_dosen_pengampu = d.id
    WHERE k.id = ?
", [$selectedKelasId]);

// Fetch enrolled students in this class
$pesertaList = fetchAll("
    SELECT pk.*, m.nim, m.nama_lengkap, m.email, m.prodi, m.semester_aktif, m.status_mahasiswa
    FROM peserta_kelas pk
    JOIN mahasiswa m ON pk.id_mahasiswa = m.id
    WHERE pk.id_kelas = ?
    ORDER BY m.nama_lengkap ASC
", [$selectedKelasId]);

// Fetch students NOT yet enrolled in this class for the "Tambah Mahasiswa" dropdown
$unenrolledStudents = fetchAll("
    SELECT m.id, m.nim, m.nama_lengkap, m.prodi, m.semester_aktif
    FROM mahasiswa m
    WHERE m.id NOT IN (
        SELECT pk.id_mahasiswa FROM peserta_kelas pk WHERE pk.id_kelas = ?
    )
    ORDER BY m.nama_lengkap ASC
", [$selectedKelasId]);
?>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
  <div>
    <h4 class="fw-bold mb-1" style="color: #2d1e26;">Manajemen Kelas & Peserta</h4>
    <p class="text-muted small mb-0">Kelola penetapan mahasiswa per kelas, mutasi ruang kuliah, dan kapasitas peserta</p>
  </div>
  <?php if ($currentKelas): ?>
    <button type="button" class="btn btn-lisedu" data-bs-toggle="modal" data-bs-target="#modalTambahPeserta">
      <i class="bi bi-person-plus-fill"></i> Tambah Mahasiswa ke Kelas
    </button>
  <?php endif; ?>
</div>

<!-- Class Selector -->
<div class="glass-card p-3 mb-4">
  <form method="GET" action="manajemen_kelas.php" class="row g-2 align-items-center">
    <div class="col-md-9">
      <div class="input-icon-group">
        <i class="bi bi-door-open input-icon-left"></i>
        <select name="id_kelas" class="form-select form-control-lisedu" onchange="this.form.submit()">
          <?php foreach ($allKelas as $k): ?>
            <option value="<?= $k['id'] ?>" <?= $selectedKelasId == $k['id'] ? 'selected' : '' ?>>
              <?= e($k['kode_kelas']) ?> &bull; <?= e($k['nama_kelas']) ?> (<?= e($k['total_peserta']) ?>/<?= e($k['kuota']) ?> Mahasiswa) &bull; Sem <?= e($k['semester']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
    </div>
    <div class="col-md-3">
      <button type="submit" class="btn btn-lisedu-soft w-100">
        <i class="bi bi-arrow-repeat me-1"></i> Buka Kelas Ini
      </button>
    </div>
  </form>
</div>

<?php if ($currentKelas): ?>
  <!-- Active Class Card -->
  <div class="glass-card p-4 mb-4" style="border: 1.5px solid var(--primary-pink);">
    <div class="row align-items-center">
      <div class="col-lg-8">
        <div class="d-flex align-items-center gap-2 mb-1">
          <span class="badge" style="background: #fdf2f6; color: #b83265; font-family: monospace; font-size: 0.85rem; font-weight: 700;">
            <?= e($currentKelas['kode_kelas']) ?>
          </span>
          <span class="badge badge-lisedu-lavender">Semester <?= e($currentKelas['semester']) ?></span>
          <span class="badge badge-lisedu-pink"><?= e($currentKelas['tahun_akademik']) ?></span>
        </div>
        <h4 class="fw-bold mb-1" style="color: #2d1e26;"><?= e($currentKelas['nama_kelas']) ?></h4>
        <div class="text-muted small mb-2">
          <i class="bi bi-book me-1"></i> <?= e($currentKelas['nama_mk'] ?? 'Mata Kuliah') ?> (<?= e($currentKelas['sks'] ?? 3) ?> SKS) &bull; Dosen: <strong><?= e($currentKelas['nama_dosen'] ?? 'Belum Ditugaskan') ?></strong>
        </div>
        <div class="d-flex flex-wrap gap-3 text-muted small" style="font-size: 0.8rem;">
          <span><i class="bi bi-calendar3 text-primary me-1"></i> <?= e($currentKelas['hari']) ?>, <?= substr($currentKelas['jam_mulai'], 0, 5) ?> - <?= substr($currentKelas['jam_selesai'], 0, 5) ?> WIB</span>
          <span><i class="bi bi-geo-alt text-danger me-1"></i> <?= e($currentKelas['ruangan']) ?></span>
        </div>
      </div>
      <div class="col-lg-4 text-lg-end mt-3 mt-lg-0">
        <div class="p-3 rounded-4 d-inline-block text-center" style="background: #fdf2f6; border: 1px solid var(--border-light); min-width: 140px;">
          <div class="text-muted small" style="font-size: 0.72rem;">Kapasitas Kelas</div>
          <div class="fw-bold fs-4" style="color: var(--primary-pink);"><?= e($currentKelas['total_peserta']) ?> / <?= e($currentKelas['kuota']) ?></div>
          <div class="small text-muted" style="font-size: 0.72rem;">Mahasiswa Terdaftar</div>
        </div>
      </div>
    </div>
  </div>

  <!-- Students List in this Class -->
  <div class="glass-card p-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
      <div>
        <h6 class="fw-bold mb-0" style="color: #2d1e26;">Daftar Mahasiswa Dalam Kelas</h6>
        <span class="text-muted small" style="font-size: 0.78rem;">Total <?= count($pesertaList) ?> mahasiswa aktif terdaftar</span>
      </div>
      <div class="input-group input-group-sm" style="max-width: 260px;">
        <span class="input-group-text bg-white border-end-0"><i class="bi bi-search text-muted"></i></span>
        <input type="text" id="tableSearchInput" class="form-control border-start-0" placeholder="Cari nama atau NIM...">
      </div>
    </div>

    <div class="table-responsive table-lisedu-container">
      <table class="table-lisedu">
        <thead>
          <tr>
            <th>No</th>
            <th>NIM</th>
            <th>Nama Mahasiswa</th>
            <th>Program Studi</th>
            <th>Semester</th>
            <th>Status Kehadiran</th>
            <th class="text-center">Aksi Mutasi</th>
          </tr>
        </thead>
        <tbody>
          <?php if (!empty($pesertaList)): ?>
            <?php foreach ($pesertaList as $idx => $p): ?>
              <tr>
                <td><?= $idx + 1 ?></td>
                <td><span class="badge" style="background: #fdf2f6; color: #b83265; font-family: monospace; font-size: 0.82rem;"><?= e($p['nim']) ?></span></td>
                <td>
                  <div class="fw-semibold" style="color: #2d1e26;"><?= e($p['nama_lengkap']) ?></div>
                  <div class="text-muted small" style="font-size: 0.72rem;"><?= e($p['email']) ?></div>
                </td>
                <td><?= e($p['prodi']) ?></td>
                <td><span class="badge badge-lisedu-lavender">Semester <?= e($p['semester_aktif']) ?></span></td>
                <td><span class="badge badge-lisedu-success"><?= e($p['status_kehadiran']) ?></span></td>
                <td class="text-center">
                  <div class="btn-group btn-group-sm">
                    <!-- Move Class Button -->
                    <button type="button" class="btn btn-lisedu-soft" data-bs-toggle="modal" data-bs-target="#modalPindahMhs<?= $p['id_mahasiswa'] ?>" title="Pindahkan ke Kelas Lain">
                      <i class="bi bi-arrow-left-right"></i> Pindah
                    </button>
                    <!-- Remove from Class -->
                    <button type="button" class="btn btn-lisedu-soft text-danger" data-bs-toggle="modal" data-bs-target="#modalKeluarkanMhs<?= $p['id_mahasiswa'] ?>" title="Keluarkan dari Kelas">
                      <i class="bi bi-x-circle"></i>
                    </button>
                  </div>

                  <!-- Modal Pindah Kelas Mahasiswa -->
                  <div class="modal fade" id="modalPindahMhs<?= $p['id_mahasiswa'] ?>" tabindex="-1" aria-hidden="true">
                    <div class="modal-dialog modal-dialog-centered">
                      <div class="modal-content glass-modal text-start">
                        <form method="POST" action="manajemen_kelas.php">
                          <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
                          <input type="hidden" name="action" value="pindah_kelas">
                          <input type="hidden" name="from_kelas_id" value="<?= $currentKelas['id'] ?>">
                          <input type="hidden" name="id_mahasiswa" value="<?= $p['id_mahasiswa'] ?>">

                          <div class="modal-header glass-modal-header">
                            <h6 class="modal-title fw-bold" style="color: #2d1e26;">Pindahkan Mahasiswa ke Kelas Lain</h6>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                          </div>
                          <div class="modal-body glass-modal-body">
                            <div class="alert alert-info small rounded-4 mb-3 border-0" style="background: #fdf2f6; color: #b83265;">
                              Pindahkan mahasiswa <strong><?= e($p['nama_lengkap']) ?></strong> (NIM: <?= e($p['nim']) ?>) dari kelas <strong><?= e($currentKelas['nama_kelas']) ?></strong> ke kelas tujuan.
                            </div>
                            <div class="mb-3">
                              <label class="form-label small fw-semibold text-muted">Pilih Kelas Tujuan</label>
                              <select name="to_kelas_id" class="form-select form-control-lisedu" required>
                                <option value="">-- Pilih Kelas Tujuan --</option>
                                <?php foreach ($allKelas as $k): ?>
                                  <?php if ($k['id'] != $currentKelas['id']): ?>
                                    <option value="<?= $k['id'] ?>">
                                      <?= e($k['kode_kelas']) ?> - <?= e($k['nama_kelas']) ?> (Sem <?= e($k['semester']) ?>)
                                    </option>
                                  <?php endif; ?>
                                <?php endforeach; ?>
                              </select>
                            </div>
                          </div>
                          <div class="modal-footer glass-modal-footer">
                            <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Batal</button>
                            <button type="submit" class="btn btn-lisedu">Konfirmasi Pindah Kelas</button>
                          </div>
                        </form>
                      </div>
                    </div>
                  </div>

                  <!-- Modal Keluarkan Mahasiswa -->
                  <div class="modal fade" id="modalKeluarkanMhs<?= $p['id_mahasiswa'] ?>" tabindex="-1" aria-hidden="true">
                    <div class="modal-dialog modal-dialog-centered modal-sm">
                      <div class="modal-content glass-modal text-center p-3">
                        <form method="POST" action="manajemen_kelas.php">
                          <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
                          <input type="hidden" name="action" value="keluarkan_peserta">
                          <input type="hidden" name="id_kelas" value="<?= $currentKelas['id'] ?>">
                          <input type="hidden" name="id_mahasiswa" value="<?= $p['id_mahasiswa'] ?>">

                          <div class="my-2"><i class="bi bi-person-x-fill text-danger fs-1"></i></div>
                          <h6 class="fw-bold mb-2">Keluarkan Mahasiswa?</h6>
                          <p class="text-muted small mb-3">
                            Mahasiswa <strong><?= e($p['nama_lengkap']) ?></strong> akan dikeluarkan dari kelas <?= e($currentKelas['kode_kelas']) ?>.
                          </p>
                          <div class="d-flex justify-content-center gap-2">
                            <button type="button" class="btn btn-light rounded-pill px-3" data-bs-dismiss="modal">Batal</button>
                            <button type="submit" class="btn btn-danger rounded-pill px-3">Keluarkan</button>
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
                Belum ada mahasiswa yang didaftarkan ke kelas ini. Klik tombol "Tambah Mahasiswa ke Kelas".
              </td>
            </tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

  <!-- Modal Tambah Mahasiswa ke Kelas -->
  <div class="modal fade" id="modalTambahPeserta" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content glass-modal text-start">
        <form method="POST" action="manajemen_kelas.php">
          <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
          <input type="hidden" name="action" value="tambah_peserta">
          <input type="hidden" name="id_kelas" value="<?= $currentKelas['id'] ?>">

          <div class="modal-header glass-modal-header">
            <h6 class="modal-title fw-bold" style="color: #2d1e26;">Tambah Mahasiswa ke Kelas <?= e($currentKelas['kode_kelas']) ?></h6>
            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
          </div>
          <div class="modal-body glass-modal-body">
            <div class="mb-3">
              <label class="form-label small fw-semibold text-muted">Pilih Mahasiswa</label>
              <select name="id_mahasiswa" class="form-select form-control-lisedu" required>
                <option value="">-- Pilih Mahasiswa --</option>
                <?php foreach ($unenrolledStudents as $um): ?>
                  <option value="<?= $um['id'] ?>">
                    <?= e($um['nama_lengkap']) ?> (NIM: <?= e($um['nim']) ?> - Sem <?= e($um['semester_aktif']) ?>)
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
            <p class="text-muted small mb-0" style="font-size: 0.75rem;">
              <i class="bi bi-info-circle me-1"></i> Penambahan ini akan otomatis mencatat kelas ini di riwayat akademik mahasiswa.
            </p>
          </div>
          <div class="modal-footer glass-modal-footer">
            <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Batal</button>
            <button type="submit" class="btn btn-lisedu">Tambahkan ke Kelas</button>
          </div>
        </form>
      </div>
    </div>
  </div>

<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

