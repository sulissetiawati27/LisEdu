<?php
/**
 * LisEdu - Authentication & Role-Based Access Control Guard
 */

require_once __DIR__ . '/../config/database.php';

// Check if user session is active
if (!isset($_SESSION['user_id']) || empty($_SESSION['user_id'])) {
    header("Location: " . BASE_URL . "/login.php?msg=silakan_login");
    exit();
}

/**
 * Get current logged in user details including profile data
 * @return array|null
 */
function current_user() {
    static $currentUser = null;
    if ($currentUser === null && isset($_SESSION['user_id'])) {
        $user = fetchOne("SELECT * FROM users WHERE id = ?", [$_SESSION['user_id']]);
        if ($user) {
            // Attach role specific profile
            if ($user['role'] === 'dosen') {
                $profile = fetchOne("SELECT * FROM dosen WHERE user_id = ?", [$user['id']]);
                $user['profile'] = $profile ?: [];
            } elseif ($user['role'] === 'mahasiswa') {
                $profile = fetchOne("
                    SELECT m.*, k.kode_kelas, k.nama_kelas 
                    FROM mahasiswa m 
                    LEFT JOIN kelas k ON m.id_kelas_aktif = k.id 
                    WHERE m.user_id = ?
                ", [$user['id']]);
                $user['profile'] = $profile ?: [];
            } else {
                $user['profile'] = [];
            }
            $currentUser = $user;
        }
    }
    return $currentUser;
}

/**
 * Enforce role access on a page
 * @param array|string $allowedRoles E.g. ['admin'], ['dosen'], ['mahasiswa']
 */
function check_role($allowedRoles) {
    if (!is_array($allowedRoles)) {
        $allowedRoles = [$allowedRoles];
    }
    
    $currentRole = $_SESSION['role'] ?? '';
    
    if (!in_array($currentRole, $allowedRoles)) {
        // Redirect unauthorized access to their proper role dashboard
        set_flash('danger', 'Akses ditolak: Anda tidak memiliki izin mengakses halaman tersebut.');
        if ($currentRole === 'admin') {
            header("Location: " . BASE_URL . "/admin/dashboard.php");
        } elseif ($currentRole === 'dosen') {
            header("Location: " . BASE_URL . "/dosen/dashboard.php");
        } elseif ($currentRole === 'mahasiswa') {
            header("Location: " . BASE_URL . "/mahasiswa/dashboard.php");
        } else {
            header("Location: " . BASE_URL . "/login.php");
        }
        exit();
    }
}

