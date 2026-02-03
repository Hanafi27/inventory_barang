<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

// Redirect jika belum login
if (!isLoggedIn()) {
    redirect('/auth/login.php');
}

// Cek akses
if (!hasRole(ROLE_ADMIN)) {
    setFlashMessage('danger', 'Anda tidak memiliki akses ke halaman ini!');
    redirect('/dashboard');
}

// Ambil ID barang
$id = $_GET['id'] ?? 0;

// Cek apakah barang ada
$stmt = $pdo->prepare("SELECT * FROM items WHERE id = ?");
$stmt->execute([$id]);
$item = $stmt->fetch();

if (!$item) {
    setFlashMessage('danger', 'Barang tidak ditemukan!');
    redirect('/items');
}

try {
    $pdo->beginTransaction();

    // Hapus stok
    $stmt = $pdo->prepare("DELETE FROM stock WHERE item_id = ?");
    $stmt->execute([$id]);

    // Hapus transaksi
    $stmt = $pdo->prepare("DELETE FROM transactions WHERE item_id = ?");
    $stmt->execute([$id]);

    // Hapus item
    $stmt = $pdo->prepare("DELETE FROM items WHERE id = ?");
    $stmt->execute([$id]);

    logActivity('Hapus Barang', "Menghapus barang: {$item['name']} (SKU: {$item['sku']})");

    $pdo->commit();
    setFlashMessage('success', 'Barang berhasil dihapus');
} catch (Exception $e) {
    $pdo->rollBack();
    setFlashMessage('danger', 'Terjadi kesalahan: ' . $e->getMessage());
}

redirect('/items'); 