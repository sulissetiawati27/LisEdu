<?php
/**
 * LisEdu - Profil Mahasiswa
 */

$pageTitle = 'Profil Saya';
$activeMenu = 'profil';
require_once __DIR__ . '/../includes/header.php';
check_role(['mahasiswa']);

$mhsId = $user['profile']['id'] ?? 1;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validate_csrf()) {
        set_flash('danger', 'Token keamanan kedaluwarsa.');
        header("Location: profil.php");
        exit();
    }

    $email   = trim($_POST['email'] ?? '');
    $oldPass = $_POST['old_password'] ?? '';
    $newPass = $_POST['new_password'] ?? '';

    if (empty($email)) {
        set_flash('danger', 'Email tidak boleh kosong.');
    } else {
        $userRow = fetchOne("SELECT * FROM users WHERE id = ?", [$_SESSION['user_id']]);
        if (!empty($newPass)) {
            if (!password_verify($oldPass, $userRow['password']) && $userRow['password'] !== $oldPass) {
                set_flash('danger', 'Kata sandi lama Anda tidak sesuai.');
                header("Location: profil.php");
                exit();
            }
            $hash = password_hash($newPass, PASSWORD_DEFAULT);
            execute("UPDATE users SET email = ?, password = ? WHERE id = ?", [$email, $hash, $_SESSION['user_id']]);
        } else {
            execute("UPDATE users SET email = ? WHERE id = ?", [$email, $_SESSION['user_id']]);
        }

        execute("UPDATE mahasiswa SET email = ? WHERE user_id = ?", [$email, $_SESSION['user_id']]);

        $_SESSION['email'] = $email;
        set_flash('success', 'Profil mahasiswa berhasil diperbarui.');
    }
    header("Location: profil.php");
    exit();
}
?>

<div class="row justify-content-center">
  <div class="col-lg-7">
    <div class="glass-card p-4">
      <div class="text-center mb-4">
        <div style="width: 80px; height: 80px; border-radius: 50%; background: linear-gradient(135deg, #fce7f0, #d84b80); color: #fff; display: inline-flex; align-items: center; justify-content: center; font-size: 2.2rem; box-shadow: 0 6px 20px rgba(184, 50, 101, 0.3);">
          <i class="bi bi-person-fill"></i>
        </div>
        <h4 class="fw-bold mt-3 mb-1" style="color: #2d1e26;"><?= e($user['nama_lengkap']) ?></h4>
        <div class="d-flex justify-content-center gap-2 mt-1">
          <span class="badge" style="background: #fdf2f6; color: #b83265;">NIM: <?= e($user['profile']['nim'] ?? '2024010488') ?></span>
          <span class="badge badge-lisedu-lavender"><?= e($user['profile']['prodi'] ?? 'Teknik Informatika') ?></span>
          <span class="badge badge-lisedu-success">IPK <?= e($user['profile']['ipk'] ?? '3.84') ?></span>
        </div>
      </div>

      <form method="POST" action="profil.php">
        <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">

        <div class="mb-3">
          <label class="form-label small fw-semibold text-muted">Nama Lengkap (Sesuai Ijazah)</label>
          <input type="text" class="form-control form-control-lisedu" value="<?= e($user['nama_lengkap']) ?>" readonly style="background: rgba(240, 215, 226, 0.3);">
          <div class="form-text small text-muted">Perubahan nama resmi wajib melalui Tata Usaha Akademik.</div>
        </div>

        <div class="row g-2 mb-3">
          <div class="col-6">
            <label class="form-label small fw-semibold text-muted">Nomor Induk Mahasiswa (NIM)</label>
            <input type="text" class="form-control form-control-lisedu" value="<?= e($user['profile']['nim'] ?? '2024010488') ?>" readonly style="background: rgba(240, 215, 226, 0.3);">
          </div>
          <div class="col-6">
            <label class="form-label small fw-semibold text-muted">Semester Aktif</label>
            <input type="text" class="form-control form-control-lisedu" value="Semester <?= e($user['profile']['semester_aktif'] ?? 4) ?>" readonly style="background: rgba(240, 215, 226, 0.3);">
          </div>
        </div>

        <div class="mb-3">
          <label class="form-label small fw-semibold text-muted">Email Mahasiswa</label>
          <input type="email" name="email" class="form-control form-control-lisedu" value="<?= e($user['email']) ?>" required>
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
          <a href="<?= BASE_URL ?>/mahasiswa/dashboard.php" class="btn btn-light rounded-pill px-4">Kembali</a>
          <button type="submit" class="btn btn-lisedu px-4">Simpan Perubahan</button>
        </div>
      </form>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

