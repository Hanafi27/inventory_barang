<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

// Redirect jika belum login
if (!isLoggedIn()) {
    redirect('/auth/login.php');
}

$warehouse_id = $_GET['id'] ?? 0;

try {
    // Cek apakah gudang masih memiliki stok
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM stock WHERE warehouse_id = ? AND quantity > 0");
    $stmt->execute([$warehouse_id]);
    $stockCount = $stmt->fetchColumn();

    if ($stockCount > 0) {
        setFlashMessage('danger', 'Gudang tidak dapat dihapus karena masih memiliki stok barang');
        redirect('/warehouses');
    }

    // Ambil data gudang
    $stmt = $pdo->prepare("SELECT name FROM warehouses WHERE id = ?");
    $stmt->execute([$warehouse_id]);
    $warehouse = $stmt->fetch();
    
    if (!$warehouse) {
        setFlashMessage('danger', 'Gudang tidak ditemukan');
        redirect('/warehouses');
    }

    // Hapus gudang
    $stmt = $pdo->prepare("DELETE FROM warehouses WHERE id = ?");
    $stmt->execute([$warehouse_id]);

    logActivity('delete_warehouse', "Menghapus gudang: " . $warehouse['name']);
    setFlashMessage('success', 'Gudang berhasil dihapus');
} catch (Exception $e) {
    setFlashMessage('danger', 'Terjadi kesalahan: ' . $e->getMessage());
}

redirect('/warehouses');
?> 