<?php
/**
 * LisEdu - Profil Dosen
 */

$pageTitle = 'Profil Saya';
$activeMenu = 'profil';
require_once __DIR__ . '/../includes/header.php';
check_role(['dosen']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validate_csrf()) {
        set_flash('danger', 'Token keamanan kedaluwarsa.');
        header("Location: profil.php");
        exit();
    }

    $nama    = trim($_POST['nama_dosen'] ?? '');
    $email   = trim($_POST['email'] ?? '');
    $noHp    = trim($_POST['no_hp'] ?? '');
    $oldPass = $_POST['old_password'] ?? '';
    $newPass = $_POST['new_password'] ?? '';

    if (empty($nama) || empty($email)) {
        set_flash('danger', 'Nama lengkap dan email tidak boleh kosong.');
    } else {
        $userRow = fetchOne("SELECT * FROM users WHERE id = ?", [$_SESSION['user_id']]);
        if (!empty($newPass)) {
            if (!password_verify($oldPass, $userRow['password']) && $userRow['password'] !== $oldPass) {
                set_flash('danger', 'Kata sandi lama Anda tidak sesuai.');
                header("Location: profil.php");
                exit();
            }
            $hash = password_hash($newPass, PASSWORD_DEFAULT);
            execute("UPDATE users SET nama_lengkap = ?, email = ?, password = ? WHERE id = ?", [$nama, $email, $hash, $_SESSION['user_id']]);
        } else {
            execute("UPDATE users SET nama_lengkap = ?, email = ? WHERE id = ?", [$nama, $email, $_SESSION['user_id']]);
        }

        execute("UPDATE dosen SET nama_dosen = ?, email = ?, no_hp = ? WHERE user_id = ?", [$nama, $email, $noHp, $_SESSION['user_id']]);

        $_SESSION['nama_lengkap'] = $nama;
        $_SESSION['email'] = $email;
        set_flash('success', 'Profil Dosen berhasil diperbarui.');
    }
    header("Location: profil.php");
    exit();
}
?>

<div class="row justify-content-center">
  <div class="col-lg-7">
    <div class="glass-card p-4">
      <div class="text-center mb-4">
        <div style="width: 80px; height: 80px; border-radius: 50%; background: linear-gradient(135deg, #d84b80, #b83265); color: #fff; display: inline-flex; align-items: center; justify-content: center; font-size: 2.2rem; box-shadow: 0 6px 20px rgba(184, 50, 101, 0.3);">
          <i class="bi bi-person-fill"></i>
        </div>
        <h4 class="fw-bold mt-3 mb-1" style="color: #2d1e26;"><?= e($user['nama_lengkap']) ?></h4>
        <span class="badge" style="background: #fce7f0; color: #b83265; font-size: 0.8rem;">
          NIDN: <?= e($user['profile']['nidn'] ?? '-') ?> &bull; <?= e($user['profile']['prodi'] ?? 'Teknik Informatika') ?>
        </span>
      </div>

      <form method="POST" action="profil.php">
        <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">

        <div class="mb-3">
          <label class="form-label small fw-semibold text-muted">Nama Lengkap & Gelar</label>
          <input type="text" name="nama_dosen" class="form-control form-control-lisedu" value="<?= e($user['nama_lengkap']) ?>" required>
        </div>

        <div class="row g-2 mb-3">
          <div class="col-6">
            <label class="form-label small fw-semibold text-muted">Email</label>
            <input type="email" name="email" class="form-control form-control-lisedu" value="<?= e($user['email']) ?>" required>
          </div>
          <div class="col-6">
            <label class="form-label small fw-semibold text-muted">Nomor WhatsApp / Telepon</label>
            <input type="text" name="no_hp" class="form-control form-control-lisedu" value="<?= e($user['profile']['no_hp'] ?? '') ?>">
          </div>
        </div>

        <hr class="my-4" style="border-color: var(--border-light);">

        <h6 class="fw-bold mb-3" style="color: #2d1e26;">Ganti Kata Sandi</h6>

        <div class="mb-3">
          <label class="form-label small fw-semibold text-muted">Kata Sandi Saat Ini</label>
          <input type="password" name="old_password" class="form-control form-control-lisedu" placeholder="Masukkan sandi lama jika ingin mengganti">
        </div>

        <div class="mb-4">
          <label class="form-label small fw-semibold text-muted">Kata Sandi Baru</label>
          <input type="password" name="new_password" class="form-control form-control-lisedu" placeholder="Minimal 6 karakter">
        </div>

        <div class="d-flex justify-content-end gap-2">
          <a href="<?= BASE_URL ?>/dosen/dashboard.php" class="btn btn-light rounded-pill px-4">Kembali</a>
          <button type="submit" class="btn btn-lisedu px-4">Simpan Perubahan</button>
        </div>
      </form>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

