<?php
/**
 * ========================================
 * CHECK ADMIN MIDDLEWARE
 * ========================================
 * File: config/check_admin.php
 * Fungsi: Memastikan hanya administrator yang bisa mengakses halaman tertentu
 */

require_once __DIR__ . '/app_url.php';

// Pastikan session sudah dimulai
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Cek apakah user sudah login
if (!isset($_SESSION['login']) || $_SESSION['login'] !== true) {
    redirect_to_app_path('auth/login.php');
}

// Cek apakah user memiliki role administrator
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'administrator') {
    // User bukan administrator, redirect ke dashboard dengan pesan error
    $_SESSION['error_message'] = 'Akses ditolak! Anda tidak memiliki izin untuk mengakses halaman ini.';
    redirect_to_app_path('index.php');
}

// Jika sampai sini, user adalah administrator dan boleh melanjutkan
?>
