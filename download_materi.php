<?php
/**
 * LisEdu - Secure Material Download Handler & Counter
 */

require_once __DIR__ . '/includes/auth_check.php';

$id = (int)($_GET['id'] ?? 0);

if ($id > 0) {
    $materi = fetchOne("SELECT * FROM materi_pembelajaran WHERE id = ?", [$id]);

    if ($materi) {
        // Increment download counter
        execute("UPDATE materi_pembelajaran SET diunduh_count = diunduh_count + 1 WHERE id = ?", [$id]);

        if ($materi['tipe_file'] === 'video_link' && !empty($materi['link_eksternal'])) {
            header("Location: " . $materi['link_eksternal']);
            exit();
        } elseif (!empty($materi['file_path'])) {
            $filePath = __DIR__ . '/' . $materi['file_path'];
            if (file_exists($filePath)) {
                $fileName = basename($filePath);
                header('Content-Description: File Transfer');
                header('Content-Type: application/octet-stream');
                header('Content-Disposition: attachment; filename="' . $fileName . '"');
                header('Expires: 0');
                header('Cache-Control: must-revalidate');
                header('Pragma: public');
                header('Content-Length: ' . filesize($filePath));
                readfile($filePath);
                exit();
            }
        }
    }
}

set_flash('danger', 'Berkas materi tidak ditemukan atau telah dihapus.');
$redirectRole = $_SESSION['role'] ?? 'mahasiswa';
header("Location: " . BASE_URL . "/{$redirectRole}/materi.php");
exit();

