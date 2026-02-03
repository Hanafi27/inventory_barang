<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

// Redirect jika belum login
if (!isLoggedIn()) {
    redirect('/auth/login.php');
}

// Cek akses
if (!hasRole(ROLE_ADMIN) && !hasRole(ROLE_MANAGER)) {
    setFlashMessage('danger', 'Anda tidak memiliki akses ke halaman ini!');
    redirect('/dashboard');
}

// Ambil ID transaksi
$id = $_GET['id'] ?? 0;

// Cek apakah transaksi ada dan masih pending
$stmt = $pdo->prepare("SELECT * FROM transactions WHERE id = ? AND status = 'pending'");
$stmt->execute([$id]);
$transaction = $stmt->fetch();

if (!$transaction) {
    setFlashMessage('danger', 'Transaksi tidak ditemukan atau sudah diproses!');
    redirect('/transactions');
}

try {
    // Update status transaksi
    $stmt = $pdo->prepare("
        UPDATE transactions 
        SET status = 'rejected', approved_by = ?
        WHERE id = ?
    ");
    $stmt->execute([$_SESSION['user_id'], $id]);

    logActivity('Tolak Transaksi', "Menolak transaksi #{$transaction['reference_number']}");

    setFlashMessage('danger', 'Transaksi ditolak');
} catch (Exception $e) {
    setFlashMessage('danger', 'Terjadi kesalahan: ' . $e->getMessage());
}

redirect('/transactions'); 