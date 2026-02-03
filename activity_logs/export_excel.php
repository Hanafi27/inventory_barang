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

// Ambil parameter filter
$search = $_GET['search'] ?? '';
$user_id = $_GET['user_id'] ?? '';
$date_from = $_GET['date_from'] ?? '';
$date_to = $_GET['date_to'] ?? '';

// Query untuk data aktivitas
$query = "
    SELECT al.*, u.username
    FROM activity_logs al
    JOIN users u ON al.user_id = u.id
    WHERE 1=1
";

$params = [];

if ($search) {
    $query .= " AND (al.action LIKE ? OR al.description LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if ($user_id) {
    $query .= " AND al.user_id = ?";
    $params[] = $user_id;
}

if ($date_from) {
    $query .= " AND DATE(al.created_at) >= ?";
    $params[] = $date_from;
}

if ($date_to) {
    $query .= " AND DATE(al.created_at) <= ?";
    $params[] = $date_to;
}

$query .= " ORDER BY al.created_at DESC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$logs = $stmt->fetchAll();

// Set header untuk download Excel
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment;filename="Riwayat_Aktivitas_' . date('Y-m-d_H-i-s') . '.csv"');
header('Cache-Control: max-age=0');

// Buat file Excel sederhana dengan format CSV
$output = fopen('php://output', 'w');

// Tambahkan BOM untuk UTF-8 agar Excel membaca dengan benar
fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));

// Header Excel
fputcsv($output, ['No', 'Tanggal', 'User', 'Aktivitas', 'Detail', 'IP Address']);

// Data aktivitas
foreach ($logs as $index => $log) {
    $created_at = date('d/m/Y H:i:s', strtotime($log['created_at']));
    
    fputcsv($output, [
        $index + 1,
        $created_at,
        $log['username'],
        $log['action'],
        $log['description'],
        $log['ip_address'] ?? '-'
    ]);
}

fclose($output);
exit;
?> 