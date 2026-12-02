<?php
/**
 * LisEdu - Secure Logout Handler
 */

require_once __DIR__ . '/config/database.php';

// Unset all session variables
$_SESSION = [];

// Delete session cookie
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params["path"],
        $params["domain"],
        $params["secure"],
        $params["httponly"]
    );
}

// Clear remember me cookie
if (isset($_COOKIE['lisedu_remember'])) {
    setcookie('lisedu_remember', '', time() - 3600, '/');
}

// Destroy session
session_destroy();

header("Location: " . BASE_URL . "/login.php?logout=1");
exit();

