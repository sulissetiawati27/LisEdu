<?php
/**
 * LisEdu - Pengaturan Sistem (Admin)
 */

$pageTitle = 'Pengaturan Sistem';
$activeMenu = 'pengaturan';
require_once __DIR__ . '/../includes/header.php';
check_role(['admin']);

// Handle POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validate_csrf()) {
        set_flash('danger', 'Token keamanan kedaluwarsa. Silakan ulangi.');
        header("Location: pengaturan.php");
        exit();
    }

    $settings = $_POST['settings'] ?? [];
    foreach ($settings as $key => $val) {
        execute("UPDATE pengaturan SET setting_value = ? WHERE setting_key = ?", [trim($val), $key]);
    }

    set_flash('success', 'Pengaturan sistem berhasil diperbarui.');
    header("Location: pengaturan.php");
    exit();
}

$rawSettings = fetchAll("SELECT * FROM pengaturan");
$settings = [];
foreach ($rawSettings as $row) {
    $settings[$row['setting_key']] = $row;
}
?>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
  <div>
    <h4 class="fw-bold mb-1" style="color: #2d1e26;">Pengaturan Platform LisEdu</h4>
    <p class="text-muted small mb-0">Konfigurasi parameter global, tahun akademik berjalan, dan kebijakan kampus</p>
  </div>
</div>

<div class="row justify-content-center">
  <div class="col-lg-8">
    <div class="glass-card p-4">
      <form method="POST" action="pengaturan.php">
        <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">

        <div class="mb-4 pb-3 border-bottom" style="border-color: rgba(240, 215, 226, 0.6) !important;">
          <h6 class="fw-bold mb-1" style="color: #2d1e26;">Identitas & Lembaga Akademik</h6>
          <span class="text-muted small" style="font-size: 0.78rem;">Informasi yang ditampilkan pada laporan dan kop dokumen</span>
        </div>

        <div class="mb-3">
          <label class="form-label small fw-semibold text-muted">Nama Instansi / Lembaga</label>
          <input 
            type="text" 
            name="settings[nama_instansi]" 
            class="form-control form-control-lisedu" 
            value="<?= e($settings['nama_instansi']['setting_value'] ?? 'LisEdu LMS Platform') ?>" 
            required
          >
          <div class="form-text small text-muted"><?= e($settings['nama_instansi']['deskripsi'] ?? '') ?></div>
        </div>

        <div class="row g-3 mb-3">
          <div class="col-md-6">
            <label class="form-label small fw-semibold text-muted">Tahun Akademik Aktif</label>
            <input 
              type="text" 
              name="settings[tahun_akademik_aktif]" 
              class="form-control form-control-lisedu" 
              value="<?= e($settings['tahun_akademik_aktif']['setting_value'] ?? '2024/2025 Genap') ?>" 
              required
            >
          </div>
          <div class="col-md-6">
            <label class="form-label small fw-semibold text-muted">Semester Aktif</label>
            <select name="settings[semester_aktif]" class="form-select form-control-lisedu">
              <option value="Ganjil" <?= ($settings['semester_aktif']['setting_value'] ?? '') === 'Ganjil' ? 'selected' : '' ?>>Ganjil</option>
              <option value="Genap" <?= ($settings['semester_aktif']['setting_value'] ?? '') === 'Genap' ? 'selected' : '' ?>>Genap</option>
            </select>
          </div>
        </div>

        <div class="row g-3 mb-4">
          <div class="col-md-6">
            <label class="form-label small fw-semibold text-muted">Email Layanan Bantuan / Support</label>
            <input 
              type="email" 
              name="settings[email_kontak]" 
              class="form-control form-control-lisedu" 
              value="<?= e($settings['email_kontak']['setting_value'] ?? 'support@lisedu.ac.id') ?>" 
              required
            >
          </div>
          <div class="col-md-6">
            <label class="form-label small fw-semibold text-muted">Kapasitas Baku Kelas (Default)</label>
            <input 
              type="number" 
              name="settings[kuota_default_kelas]" 
              class="form-control form-control-lisedu" 
              value="<?= e($settings['kuota_default_kelas']['setting_value'] ?? '45') ?>" 
              required
            >
          </div>
        </div>

        <div class="p-3 rounded-4 mb-4" style="background: #fdf2f6; border: 1px dashed var(--primary-border);">
          <div class="d-flex align-items-center gap-2 mb-1">
            <i class="bi bi-shield-check" style="color: var(--primary-pink);"></i>
            <span class="small fw-bold" style="color: #2d1e26;">Status Sistem LisEdu</span>
          </div>
          <div class="text-muted small" style="font-size: 0.78rem;">
            PHP Native &bull; MySQL Relasional &bull; Session Secured &bull; XAMPP Localhost Ready
          </div>
        </div>

        <div class="d-flex justify-content-end gap-2">
          <button type="submit" class="btn btn-lisedu px-4">
            <i class="bi bi-check2"></i> Simpan Pengaturan
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

