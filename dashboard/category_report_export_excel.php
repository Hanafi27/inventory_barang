<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

if (!hasRole(ROLE_ADMIN) && !hasRole(ROLE_MANAGER) && !hasRole(ROLE_STAFF)) {
    setFlashMessage('danger', 'Anda tidak memiliki akses ke halaman ini!');
    redirect('/dashboard');
}

$month = isset($_GET['month']) ? (int)$_GET['month'] : (int)date('m');
$year = isset($_GET['year']) ? (int)$_GET['year'] : (int)date('Y');
$category_id = isset($_GET['category_id']) ? (int)$_GET['category_id'] : '';

// Ambil semua kategori
$stmt = $pdo->query("SELECT id, name FROM categories ORDER BY name");
$categories = $stmt->fetchAll();

// Data laporan per kategori
$categoryData = [];
if ($category_id) {
    // Ambil data barang masuk dan keluar untuk kategori tertentu
    $stmt = $pdo->prepare("
        SELECT 
            i.id,
            i.sku,
            i.name as item_name,
            c.name as category_name,
            SUM(CASE WHEN t.type = 'in' THEN t.quantity ELSE 0 END) as total_in,
            SUM(CASE WHEN t.type = 'out' THEN t.quantity ELSE 0 END) as total_out,
            SUM(CASE WHEN t.type = 'in' THEN t.quantity ELSE 0 END) - SUM(CASE WHEN t.type = 'out' THEN t.quantity ELSE 0 END) as net_change
        FROM items i
        LEFT JOIN categories c ON i.category_id = c.id
        LEFT JOIN transactions t ON i.id = t.item_id 
            AND MONTH(t.created_at) = ? 
            AND YEAR(t.created_at) = ?
            AND t.status = 'approved'
        WHERE i.category_id = ?
        GROUP BY i.id, i.sku, i.name, c.name
        ORDER BY i.name
    ");
    $stmt->execute([$month, $year, $category_id]);
    $categoryData = $stmt->fetchAll();
} else {
    // Ambil ringkasan per kategori
    $stmt = $pdo->prepare("
        SELECT 
            c.id,
            c.name as category_name,
            COUNT(DISTINCT i.id) as total_items,
            SUM(CASE WHEN t.type = 'in' THEN t.quantity ELSE 0 END) as total_in,
            SUM(CASE WHEN t.type = 'out' THEN t.quantity ELSE 0 END) as total_out,
            SUM(CASE WHEN t.type = 'in' THEN t.quantity ELSE 0 END) - SUM(CASE WHEN t.type = 'out' THEN t.quantity ELSE 0 END) as net_change
        FROM categories c
        LEFT JOIN items i ON c.id = i.category_id
        LEFT JOIN transactions t ON i.id = t.item_id 
            AND MONTH(t.created_at) = ? 
            AND YEAR(t.created_at) = ?
            AND t.status = 'approved'
        GROUP BY c.id, c.name
        ORDER BY c.name
    ");
    $stmt->execute([$month, $year]);
    $categoryData = $stmt->fetchAll();
}

// Set header untuk download CSV
$categoryName = '';
if ($category_id) {
    foreach ($categories as $cat) {
        if ($cat['id'] == $category_id) {
            $categoryName = $cat['name'];
            break;
        }
    }
    if (empty($categoryName)) {
        $categoryName = 'Kategori';
    }
    $filename = "Laporan_Kategori_{$categoryName}_" . date('F', mktime(0,0,0,$month,1)) . "_{$year}.csv";
} else {
    $filename = "Laporan_Semua_Kategori_" . date('F', mktime(0,0,0,$month,1)) . "_{$year}.csv";
}

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment;filename="' . $filename . '"');
header('Cache-Control: max-age=0');
$output = fopen('php://output', 'w');
// BOM UTF-8
fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));

// Header laporan
fputcsv($output, ['LAPORAN PER KATEGORI - BARANG MASUK & KELUAR']);
fputcsv($output, ['Periode: ' . date('F', mktime(0,0,0,$month,1)) . ' ' . $year]);
if ($category_id) {
    fputcsv($output, ['Kategori: ' . $categoryName]);
}
fputcsv($output, []);

// Summary
$totalIn = 0;
$totalOut = 0;
$netChange = 0;
$totalItems = 0;
if ($category_id) {
    // Jika kategori tertentu dipilih, hitung jumlah item dari data yang ada
    $totalItems = count($categoryData);
} else {
    // Jika semua kategori, gunakan field total_items
    foreach ($categoryData as $data) {
        $totalItems += isset($data['total_items']) ? $data['total_items'] : 0;
    }
}
foreach ($categoryData as $data) {
    $totalIn += isset($data['total_in']) ? $data['total_in'] : 0;
    $totalOut += isset($data['total_out']) ? $data['total_out'] : 0;
    $netChange += isset($data['net_change']) ? $data['net_change'] : 0;
}

fputcsv($output, ['RINGKASAN']);
fputcsv($output, ['Total Barang Masuk', number_format($totalIn)]);
fputcsv($output, ['Total Barang Keluar', number_format($totalOut)]);
fputcsv($output, ['Perubahan Netto', number_format($netChange)]);
fputcsv($output, ['Jumlah Item', number_format($totalItems)]);
fputcsv($output, []);

// Data detail
if ($category_id) {
    fputcsv($output, ['DETAIL BARANG PER KATEGORI - ' . $categoryName]);
    fputcsv($output, ['SKU', 'Nama Barang', 'Kategori', 'Barang Masuk', 'Barang Keluar', 'Perubahan Netto']);
    foreach ($categoryData as $data) {
        fputcsv($output, [
            isset($data['sku']) ? $data['sku'] : '',
            isset($data['item_name']) ? $data['item_name'] : '',
            isset($data['category_name']) ? $data['category_name'] : '',
            number_format(isset($data['total_in']) ? $data['total_in'] : 0),
            number_format(isset($data['total_out']) ? $data['total_out'] : 0),
            number_format(isset($data['net_change']) ? $data['net_change'] : 0)
        ]);
    }
} else {
    fputcsv($output, ['RINGKASAN PER KATEGORI']);
    fputcsv($output, ['Kategori', 'Jumlah Item', 'Barang Masuk', 'Barang Keluar', 'Perubahan Netto']);
    foreach ($categoryData as $data) {
        fputcsv($output, [
            isset($data['category_name']) ? $data['category_name'] : '',
            number_format(isset($data['total_items']) ? $data['total_items'] : 0),
            number_format(isset($data['total_in']) ? $data['total_in'] : 0),
            number_format(isset($data['total_out']) ? $data['total_out'] : 0),
            number_format(isset($data['net_change']) ? $data['net_change'] : 0)
        ]);
    }
}

fputcsv($output, []);
fputcsv($output, ['Dicetak pada: ' . date('d/m/Y H:i:s')]);
fputcsv($output, ['Oleh: ' . (isset($_SESSION['user']['username']) ? $_SESSION['user']['username'] : 'System')]);

fclose($output);
exit; 