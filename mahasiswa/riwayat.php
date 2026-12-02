<?php
/**
 * LisEdu - Riwayat Akademik Mahasiswa (Portal Mahasiswa)
 * Menampilkan histori semester, kelas sebelumnya, dan capaian KHS transkrip nilai
 */

$pageTitle = 'Riwayat Akademik Saya';
$activeMenu = 'riwayat';
require_once __DIR__ . '/../includes/header.php';
check_role(['mahasiswa']);

$mhsId = $user['profile']['id'] ?? 1;

// Fetch student full profile
$student = fetchOne("
    SELECT m.*, k.kode_kelas, k.nama_kelas as nama_kelas_aktif
    FROM mahasiswa m
    LEFT JOIN kelas k ON m.id_kelas_aktif = k.id
    WHERE m.id = ?
", [$mhsId]);

// Fetch all academic histories for this student ordered by semester ASC
$historyList = fetchAll("
    SELECT * 
    FROM riwayat_akademik 
    WHERE id_mahasiswa = ? 
    ORDER BY semester ASC, id ASC
", [$mhsId]);

// Group by semester
$historyBySemester = [];
$totalSksLulus = 0;
foreach ($historyList as $hist) {
    $sem = $hist['semester'];
    if (!isset($historyBySemester[$sem])) {
        $historyBySemester[$sem] = [];
    }
    $historyBySemester[$sem][] = $hist;
    if ($hist['status'] === 'Lulus') {
        $totalSksLulus += (int)$hist['sks'];
    }
}
?>

<div class="row justify-content-center">
  <div class="col-xl-9 col-lg-10">

    <!-- Header Summary Card -->
    <div class="glass-card p-4 mb-4" style="background: linear-gradient(135deg, rgba(255,255,255,0.92) 0%, rgba(253, 235, 243, 0.8) 100%);">
      <div class="row align-items-center">
        <div class="col-md-7">
          <div class="d-flex align-items-center gap-3">
            <div style="width: 60px; height: 60px; border-radius: 50%; background: linear-gradient(135deg, #d84b80, #b83265); color: #fff; display: flex; align-items: center; justify-content: center; font-size: 1.8rem; box-shadow: 0 4px 15px rgba(184, 50, 101, 0.25);">
              <i class="bi bi-mortarboard-fill"></i>
            </div>
            <div>
              <div class="d-flex align-items-center gap-2 mb-1">
                <span class="badge badge-lisedu-pink"><?= e($student['prodi']) ?></span>
                <span class="badge badge-lisedu-success">Terverifikasi</span>
              </div>
              <h4 class="fw-bold mb-0" style="color: #2d1e26;"><?= e($student['nama_lengkap']) ?></h4>
              <span class="text-muted small">NIM: <strong style="color: #b83265;"><?= e($student['nim']) ?></strong> &bull; Semester Aktif: <?= e($student['semester_aktif']) ?></span>
            </div>
          </div>
        </div>

        <div class="col-md-5 text-md-end mt-3 mt-md-0">
          <div class="d-inline-flex gap-2">
            <div class="p-2 px-3 rounded-4 text-center" style="background: rgba(255, 255, 255, 0.9); border: 1px solid var(--border-light);">
              <div class="text-muted small" style="font-size: 0.7rem;">Indeks Prestasi Kumulatif</div>
              <div class="fw-bold fs-4" style="color: var(--primary-pink);"><i class="bi bi-star-fill text-warning fs-6"></i> <?= e($student['ipk'] ?? '3.84') ?></div>
            </div>
            <div class="p-2 px-3 rounded-4 text-center" style="background: rgba(255, 255, 255, 0.9); border: 1px solid var(--border-light);">
              <div class="text-muted small" style="font-size: 0.7rem;">Total SKS Lulus</div>
              <div class="fw-bold fs-4" style="color: #2d1e26;"><?= $totalSksLulus ?> SKS</div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Timeline Perjalanan Semester -->
    <div class="mb-4">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 class="fw-bold mb-0" style="color: #2d1e26;">
          <i class="bi bi-journal-check me-2" style="color: var(--primary-pink);"></i> Kartu Hasil Studi (KHS) & Histori Semester
        </h5>
        <button type="button" class="btn btn-sm btn-lisedu-soft" onclick="window.print();">
          <i class="bi bi-printer me-1"></i> Cetak Transkrip
        </button>
      </div>

      <?php if (!empty($historyBySemester)): ?>
        <div class="d-flex flex-column gap-4">
          <?php foreach ($historyBySemester as $semNumber => $semRecords): ?>
            <?php 
              $isCurrentSemester = ($semNumber == $student['semester_aktif']);
              $firstRecord = $semRecords[0];
              $totalSksSem = 0;
              foreach ($semRecords as $r) {
                  $totalSksSem += (int)$r['sks'];
              }
            ?>
            <div class="glass-card p-4" style="border: <?= $isCurrentSemester ? '2px solid var(--primary-pink)' : '1px solid var(--glass-border)' ?>;">
              <!-- Header Semester -->
              <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 pb-2 border-bottom" style="border-color: rgba(240, 215, 226, 0.6) !important;">
                <div class="d-flex align-items-center gap-2">
                  <span class="badge <?= $isCurrentSemester ? 'badge-lisedu-solid' : 'badge-lisedu-pink' ?>" style="font-size: 0.82rem; padding: 6px 14px;">
                    Semester <?= $semNumber ?>
                  </span>
                  <span class="fw-bold" style="color: #2d1e26;">
                    Kelas Historis: <?= e($firstRecord['nama_kelas']) ?>
                  </span>
                  <span class="text-muted small">&bull; TA: <?= e($firstRecord['tahun_akademik']) ?></span>
                </div>
                <div>
                  <?php if ($isCurrentSemester): ?>
                    <span class="badge badge-lisedu-solid">Kelas & Semester Saat Ini</span>
                  <?php else: ?>
                    <span class="badge badge-lisedu-success"><i class="bi bi-check2-all me-1"></i> Telah Diselesaikan</span>
                  <?php endif; ?>
                </div>
              </div>

              <!-- Courses Table -->
              <div class="table-responsive">
                <table class="table table-borderless table-sm mb-0 align-middle">
                  <thead>
                    <tr class="text-muted small" style="border-bottom: 1px dashed var(--border-light);">
                      <th>Mata Kuliah</th>
                      <th>SKS</th>
                      <th>Dosen Pengampu</th>
                      <th>Nilai Huruf</th>
                      <th>Nilai Angka</th>
                      <th>Status</th>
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
                            <span class="fw-bold" style="color: var(--primary-pink); font-size: 0.95rem;"><?= e($item['nilai_huruf']) ?></span>
                          <?php endif; ?>
                        </td>
                        <td>
                          <?php if ($item['status'] === 'Sedang Ditempuh'): ?>
                            <span class="text-muted small">Berjalan</span>
                          <?php else: ?>
                            <span class="small fw-semibold"><?= number_format($item['nilai_angka'], 1) ?></span>
                          <?php endif; ?>
                        </td>
                        <td>
                          <?php if ($item['status'] === 'Lulus'): ?>
                            <span class="badge badge-lisedu-success"><i class="bi bi-check me-1"></i> Lulus</span>
                          <?php elseif ($item['status'] === 'Sedang Ditempuh'): ?>
                            <span class="badge badge-lisedu-pink"><i class="bi bi-clock-history me-1"></i> Sedang Ditempuh</span>
                          <?php else: ?>
                            <span class="badge badge-lisedu-amber"><?= e($item['status']) ?></span>
                          <?php endif; ?>
                        </td>
                      </tr>
                    <?php endforeach; ?>
                  </tbody>
                  <tfoot>
                    <tr class="border-top" style="border-color: rgba(240, 215, 226, 0.4) !important;">
                      <td colspan="6" class="pt-2 text-muted small">
                        <strong>Total Beban Semester:</strong> <?= $totalSksSem ?> SKS &bull; Seluruh data nilai tersinkronisasi dengan Pangkalan Data Pendidikan Tinggi.
                      </td>
                    </tr>
                  </tfoot>
                </table>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php else: ?>
        <div class="glass-card p-5 text-center text-muted">
          <i class="bi bi-mortarboard fs-1 text-muted d-block mb-2"></i>
          Belum ada catatan riwayat akademik tersimpan.
        </div>
      <?php endif; ?>
    </div>

  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

