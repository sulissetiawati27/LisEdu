<?php
/**
 * LisEdu - Index Router
 */

require_once __DIR__ . '/config/database.php';

if (isset($_SESSION['user_id']) && isset($_SESSION['role'])) {
    if ($_SESSION['role'] === 'admin') {
        header("Location: " . BASE_URL . "/admin/dashboard.php");
        exit();
    } elseif ($_SESSION['role'] === 'dosen') {
        header("Location: " . BASE_URL . "/dosen/dashboard.php");
        exit();
    } elseif ($_SESSION['role'] === 'mahasiswa') {
        header("Location: " . BASE_URL . "/mahasiswa/dashboard.php");
        exit();
    }
}

// Redirect to login page
header("Location: " . BASE_URL . "/login.php");
exit();

