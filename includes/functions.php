<?php
// includes/functions.php

// Jalankan session jika belum dimulai
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!defined('BASE_URL')) {
    define('BASE_URL', 'http://localhost/PetAdoption');
}

/**
 * Membersihkan input teks dari karakter berbahaya (Mencegah XSS)
 */
function sanitize(string $data): string {
    return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
}

/**
 * Membuat Flash Message (Pesan Notifikasi Sementara)
 */
function set_flash_message(string $type, string $message): void {
    $_SESSION['flash'] = [
        'type' => $type, // 'success', 'danger', 'warning', 'info'
        'message' => $message
    ];
}

/**
 * Menampilkan dan menghapus Flash Message
 */
function display_flash_message(): void {
    if (isset($_SESSION['flash'])) {
        $type = $_SESSION['flash']['type'];
        $message = $_SESSION['flash']['message'];
        
        echo "
        <div class='alert alert-{$type} alert-dismissible fade show container mt-3' role='alert'>
            {$message}
            <button type='button' class='btn-close' data-bs-dismiss='alert' aria-label='Close'></button>
        </div>
        ";
        
        // Hapus setelah ditampilkan agar tidak muncul lagi saat refresh
        unset($_SESSION['flash']);
    }
}

/**
 * Memeriksa apakah user sudah login
 */
function is_logged_in(): bool {
    return isset($_SESSION['user_id']);
}

/**
 * Memeriksa role user
 */
function is_shelter(): bool {
    return is_logged_in() && $_SESSION['user_role'] === 'shelter';
}

/**
 * Redirect halaman dengan cepat
 */
function redirect(string $url): void
{
    // Jika URL sudah lengkap (http:// atau https://),
    // langsung gunakan URL tersebut.
    if (preg_match('#^https?://#i', $url)) {
        header("Location: {$url}");
        exit();
    }

    // Pastikan URL diawali /
    $url = '/' . ltrim($url, '/');

    // Tambahkan BASE_URL project
    header('Location: ' . BASE_URL . $url);
    exit();
}

?>