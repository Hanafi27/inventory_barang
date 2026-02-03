<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

// Redirect jika belum login
if (!isLoggedIn()) {
    redirect('/auth/login.php');
}

$category_id = $_GET['id'] ?? 0;

try {
    // Cek apakah kategori masih digunakan
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM items WHERE category_id = ?");
    $stmt->execute([$category_id]);
    $itemCount = $stmt->fetchColumn();

    if ($itemCount > 0) {
        setFlashMessage('danger', 'Kategori tidak dapat dihapus karena masih digunakan oleh ' . $itemCount . ' barang');
        redirect('/categories');
    }

    // Ambil data kategori
    $stmt = $pdo->prepare("SELECT name FROM categories WHERE id = ?");
    $stmt->execute([$category_id]);
    $category = $stmt->fetch();
    
    if (!$category) {
        setFlashMessage('danger', 'Kategori tidak ditemukan');
        redirect('/categories');
    }

    // Hapus kategori
    $stmt = $pdo->prepare("DELETE FROM categories WHERE id = ?");
    $stmt->execute([$category_id]);

    logActivity('delete_category', "Menghapus kategori: " . $category['name']);
    setFlashMessage('success', 'Kategori berhasil dihapus');
} catch (Exception $e) {
    setFlashMessage('danger', 'Terjadi kesalahan: ' . $e->getMessage());
}

redirect('/categories');
?> 