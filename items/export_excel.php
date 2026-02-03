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

// Ambil parameter filter
$search = $_GET['search'] ?? '';
$category_id = $_GET['category_id'] ?? '';
$warehouse_id = $_GET['warehouse_id'] ?? '';

// Query untuk data barang
$query = "
    SELECT i.*, c.name as category_name, 
           GROUP_CONCAT(DISTINCT CONCAT(w.name, ' (', s.quantity, ')') SEPARATOR ', ') as stock_info
    FROM items i
    LEFT JOIN categories c ON i.category_id = c.id
    LEFT JOIN stock s ON i.id = s.item_id
    LEFT JOIN warehouses w ON s.warehouse_id = w.id
    WHERE 1=1
";

$params = [];

if ($search) {
    $query .= " AND (i.name LIKE ? OR i.sku LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if ($category_id) {
    $query .= " AND i.category_id = ?";
    $params[] = $category_id;
}

if ($warehouse_id) {
    $query .= " AND s.warehouse_id = ?";
    $params[] = $warehouse_id;
}

$query .= " GROUP BY i.id ORDER BY i.name ASC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$items = $stmt->fetchAll();

// Set header untuk download Excel
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment;filename="Data_Barang_' . date('Y-m-d_H-i-s') . '.csv"');
header('Cache-Control: max-age=0');

// Buat file Excel sederhana dengan format CSV (lebih mudah tanpa library tambahan)
$output = fopen('php://output', 'w');

// Tambahkan BOM untuk UTF-8 agar Excel membaca dengan benar
fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));

// Header Excel
fputcsv($output, ['SKU', 'Nama Barang', 'Kategori', 'Deskripsi', 'Stok', 'Minimum Stok', 'Dibuat', 'Diperbarui']);

// Data barang
foreach ($items as $item) {
    $stock_info = $item['stock_info'] ?: 'Tidak ada stok';
    $created_at = date('d/m/Y H:i', strtotime($item['created_at']));
    $updated_at = date('d/m/Y H:i', strtotime($item['updated_at']));
    
    fputcsv($output, [
        $item['sku'],
        $item['name'],
        $item['category_name'] ?: '-',
        $item['description'] ?: '-',
        $stock_info,
        $item['minimum_stock'],
        $created_at,
        $updated_at
    ]);
}

fclose($output);
exit;
?> 