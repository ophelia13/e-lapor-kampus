<?php
// Pastikan session sudah berjalan
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function wajib_login() {
    if (!isset($_SESSION['id_user']) || !isset($_SESSION['role'])) {
        header("Location: ../auth/login.php?pesan=belum_login");
        exit;
    }
}

function wajib_admin() {
    wajib_login();
    if ($_SESSION['role'] !== 'admin') {
        header("Location: ../user/dashboard.php");
        exit;
    }
}

function wajib_user() {
    wajib_login();
    if ($_SESSION['role'] !== 'user') {
        header("Location: ../admin/dashboard.php");
        exit;
    }
}
?>