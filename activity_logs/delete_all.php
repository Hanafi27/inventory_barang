<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

// Redirect jika belum login
if (!isLoggedIn()) {
    redirect('/auth/login.php');
}

// Cek akses - hanya admin yang bisa hapus semua
if (!hasRole(ROLE_ADMIN)) {
    setFlashMessage('danger', 'Anda tidak memiliki akses ke halaman ini!');
    redirect('/activity_logs');
}

try {
    // Hitung jumlah riwayat aktivitas sebelum dihapus
    $stmt = $pdo->query("SELECT COUNT(*) FROM activity_logs");
    $totalLogs = $stmt->fetchColumn();

    if ($totalLogs == 0) {
        setFlashMessage('info', 'Tidak ada riwayat aktivitas untuk dihapus!');
        redirect('/activity_logs');
    }

    // Hapus semua riwayat aktivitas
    $stmt = $pdo->query("DELETE FROM activity_logs");
    $deletedRows = $stmt->rowCount();

    setFlashMessage('success', "Berhasil menghapus {$deletedRows} riwayat aktivitas!");
    
    // Log aktivitas penghapusan massal
    logActivity('delete_all_activity_logs', "Menghapus semua riwayat aktivitas ({$deletedRows} data)");

} catch (Exception $e) {
    setFlashMessage('danger', 'Terjadi kesalahan: ' . $e->getMessage());
}

redirect('/activity_logs');
?> 