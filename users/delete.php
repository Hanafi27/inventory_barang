<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

// Redirect jika belum login atau bukan admin
if (!isLoggedIn() || !hasRole(ROLE_ADMIN)) {
    redirect('/auth/login.php');
}

$user_id = $_GET['id'] ?? 0;

// Validasi user yang akan dihapus
if ($user_id == $_SESSION['user_id']) {
    setFlashMessage('danger', 'Anda tidak dapat menghapus akun sendiri');
    redirect('/users');
}

try {
    // Ambil data user
    $stmt = $pdo->prepare("SELECT username FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch();
    
    if (!$user) {
        setFlashMessage('danger', 'Pengguna tidak ditemukan');
        redirect('/users');
    }

    // Hapus user
    $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
    $stmt->execute([$user_id]);

    logActivity('delete_user', "Menghapus pengguna: " . $user['username']);
    setFlashMessage('success', 'Pengguna berhasil dihapus');
} catch (Exception $e) {
    setFlashMessage('danger', 'Terjadi kesalahan: ' . $e->getMessage());
}

redirect('/users');
?> 