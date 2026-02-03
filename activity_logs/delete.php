<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

// Redirect jika belum login
if (!isLoggedIn()) {
    redirect('/auth/login.php');
}

// Cek akses - hanya admin yang bisa hapus
if (!hasRole(ROLE_ADMIN)) {
    setFlashMessage('danger', 'Anda tidak memiliki akses ke halaman ini!');
    redirect('/activity_logs');
}

$id = $_GET['id'] ?? 0;

if (!$id) {
    setFlashMessage('danger', 'ID riwayat aktivitas tidak valid!');
    redirect('/activity_logs');
}

try {
    // Cek apakah riwayat aktivitas ada
    $stmt = $pdo->prepare("SELECT * FROM activity_logs WHERE id = ?");
    $stmt->execute([$id]);
    $log = $stmt->fetch();

    if (!$log) {
        setFlashMessage('danger', 'Riwayat aktivitas tidak ditemukan!');
        redirect('/activity_logs');
    }

    // Hapus riwayat aktivitas
    $stmt = $pdo->prepare("DELETE FROM activity_logs WHERE id = ?");
    $stmt->execute([$id]);

    setFlashMessage('success', 'Riwayat aktivitas berhasil dihapus!');
    
    // Log aktivitas penghapusan
    logActivity('delete_activity_log', "Menghapus riwayat aktivitas ID: {$id}");

} catch (Exception $e) {
    setFlashMessage('danger', 'Terjadi kesalahan: ' . $e->getMessage());
}

redirect('/activity_logs');
?> 