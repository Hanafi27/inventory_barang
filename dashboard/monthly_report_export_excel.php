<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

if (!hasRole(ROLE_ADMIN) && !hasRole(ROLE_MANAGER) && !hasRole(ROLE_STAFF)) {
    setFlashMessage('danger', 'Anda tidak memiliki akses ke halaman ini!');
    redirect('/dashboard');
}

$month = isset($_GET['month']) ? (int)$_GET['month'] : (int)date('m');
$year = isset($_GET['year']) ? (int)$_GET['year'] : (int)date('Y');

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment;filename="Laporan_Bulanan_' . $month . '_' . $year . '.csv"');
header('Cache-Control: max-age=0');
$output = fopen('php://output', 'w');
// BOM UTF-8
fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));

// Rekap Stok
fputcsv($output, ['Rekap Stok Akhir per Barang']);
fputcsv($output, ['SKU', 'Nama Barang', 'Kategori', 'Stok Akhir']);
$stmt = $pdo->prepare('SELECT i.sku, i.name, c.name as category_name, SUM(s.quantity) as total_stock FROM items i LEFT JOIN categories c ON i.category_id = c.id LEFT JOIN stock s ON i.id = s.item_id GROUP BY i.id ORDER BY i.name ASC');
$stmt->execute();
foreach ($stmt->fetchAll() as $item) {
    fputcsv($output, [$item['sku'], $item['name'], $item['category_name'], (int)$item['total_stock']]);
}
fputcsv($output, []);

// Rekap Transaksi
fputcsv($output, ['Rekap Transaksi Bulan Ini']);
fputcsv($output, ['Tipe', 'Total']);
$stmt = $pdo->prepare('SELECT type, SUM(quantity) as total_qty FROM transactions WHERE MONTH(created_at) = ? AND YEAR(created_at) = ? GROUP BY type');
$stmt->execute([$month, $year]);
$trans = $stmt->fetchAll();
foreach ($trans as $row) {
    fputcsv($output, [$row['type'], $row['total_qty']]);
}
fputcsv($output, []);

// Detail Transaksi
fputcsv($output, ['Detail Transaksi Bulan Ini']);
fputcsv($output, ['Tanggal', 'No. Referensi', 'Barang', 'SKU', 'Tipe', 'Gudang', 'Jumlah', 'Status', 'Dibuat Oleh', 'Disetujui Oleh']);
$stmt = $pdo->prepare('SELECT t.*, i.name as item_name, i.sku, w.name as warehouse_name, u1.username as created_by_username, u2.username as approved_by_username FROM transactions t JOIN items i ON t.item_id = i.id JOIN warehouses w ON t.warehouse_id = w.id JOIN users u1 ON t.created_by = u1.id LEFT JOIN users u2 ON t.approved_by = u2.id WHERE MONTH(t.created_at) = ? AND YEAR(t.created_at) = ? ORDER BY t.created_at DESC');
$stmt->execute([$month, $year]);
foreach ($stmt->fetchAll() as $tr) {
    fputcsv($output, [
        date('d/m/Y H:i', strtotime($tr['created_at'])),
        $tr['reference_number'],
        $tr['item_name'],
        $tr['sku'],
        $tr['type'],
        $tr['warehouse_name'],
        $tr['quantity'],
        $tr['status'],
        $tr['created_by_username'],
        $tr['approved_by_username'] ?: '-'
    ]);
}
fputcsv($output, []);

// Rekap Aktivitas
fputcsv($output, ['10 Aktivitas Terbanyak Bulan Ini']);
fputcsv($output, ['Aktivitas', 'Total']);
$stmt = $pdo->prepare('SELECT al.action, COUNT(*) as total FROM activity_logs al WHERE MONTH(al.created_at) = ? AND YEAR(al.created_at) = ? GROUP BY al.action ORDER BY total DESC LIMIT 10');
$stmt->execute([$month, $year]);
foreach ($stmt->fetchAll() as $act) {
    fputcsv($output, [$act['action'], $act['total']]);
}
fclose($output);
exit; 