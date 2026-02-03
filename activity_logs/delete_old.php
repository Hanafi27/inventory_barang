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

try {
    // Hitung jumlah riwayat aktivitas lama sebelum dihapus
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM activity_logs WHERE created_at < DATE_SUB(NOW(), INTERVAL 30 DAY)");
    $stmt->execute();
    $oldLogs = $stmt->fetchColumn();

    if ($oldLogs == 0) {
        setFlashMessage('info', 'Tidak ada riwayat aktivitas lama (lebih dari 30 hari) untuk dihapus!');
        redirect('/activity_logs');
    }

    // Hapus riwayat aktivitas yang lebih dari 30 hari
    $stmt = $pdo->prepare("DELETE FROM activity_logs WHERE created_at < DATE_SUB(NOW(), INTERVAL 30 DAY)");
    $stmt->execute();
    $deletedRows = $stmt->rowCount();

    setFlashMessage('success', "Berhasil menghapus {$deletedRows} riwayat aktivitas lama (lebih dari 30 hari)!");
    
    // Log aktivitas penghapusan riwayat lama
    logActivity('delete_old_activity_logs', "Menghapus riwayat aktivitas lama ({$deletedRows} data)");

} catch (Exception $e) {
    setFlashMessage('danger', 'Terjadi kesalahan: ' . $e->getMessage());
}

redirect('/activity_logs');
?> 