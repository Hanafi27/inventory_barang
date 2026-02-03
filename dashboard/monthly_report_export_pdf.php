<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

if (!hasRole(ROLE_ADMIN) && !hasRole(ROLE_MANAGER) && !hasRole(ROLE_STAFF)) {
    setFlashMessage('danger', 'Anda tidak memiliki akses ke halaman ini!');
    redirect('/dashboard');
}

$month = isset($_GET['month']) ? (int)$_GET['month'] : (int)date('m');
$year = isset($_GET['year']) ? (int)$_GET['year'] : (int)date('Y');

$lastDay = date('Y-m-t', strtotime("$year-$month-01"));
$stmt = $pdo->prepare('
    SELECT i.id, i.sku, i.name, c.name as category_name
    FROM items i
    LEFT JOIN categories c ON i.category_id = c.id
    ORDER BY i.name ASC
');
$stmt->execute();
$items = $stmt->fetchAll();
$stockData = [];
foreach ($items as $item) {
    $stok_awal = 0;
    $stmtIn = $pdo->prepare("SELECT SUM(quantity) FROM transactions WHERE item_id = ? AND type = 'in' AND created_at <= ?");
    $stmtIn->execute([$item['id'], $lastDay.' 23:59:59']);
    $masuk = (int)$stmtIn->fetchColumn();
    $stmtOut = $pdo->prepare("SELECT SUM(quantity) FROM transactions WHERE item_id = ? AND type = 'out' AND created_at <= ?");
    $stmtOut->execute([$item['id'], $lastDay.' 23:59:59']);
    $keluar = (int)$stmtOut->fetchColumn();
    $stok_akhir = $stok_awal + $masuk - $keluar;
    $stockData[] = [
        'sku' => $item['sku'],
        'name' => $item['name'],
        'category_name' => $item['category_name'],
        'total_stock' => $stok_akhir
    ];
}

$stmt = $pdo->prepare('
    SELECT t.*, i.name as item_name, i.sku, w.name as warehouse_name, u1.username as created_by_username, u2.username as approved_by_username
    FROM transactions t
    JOIN items i ON t.item_id = i.id
    JOIN warehouses w ON t.warehouse_id = w.id
    JOIN users u1 ON t.created_by = u1.id
    LEFT JOIN users u2 ON t.approved_by = u2.id
    WHERE MONTH(t.created_at) = ? AND YEAR(t.created_at) = ?
    ORDER BY t.created_at DESC
');
$stmt->execute([$month, $year]);
$transactions = $stmt->fetchAll();

$stmt = $pdo->prepare('
    SELECT al.action, COUNT(*) as total
    FROM activity_logs al
    WHERE MONTH(al.created_at) = ? AND YEAR(al.created_at) = ?
    GROUP BY al.action
    ORDER BY total DESC
    LIMIT 10
');
$stmt->execute([$month, $year]);
$activitySummary = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Laporan Bulanan Gabungan - <?= date('F', mktime(0,0,0,$month,1)) ?> <?= $year ?></title>
    <style>
        body { font-family: Arial, sans-serif; font-size: 12px; margin: 20px; }
        .report-header { width: 100%; margin-bottom: 20px; padding-bottom: 15px; border-bottom: 1px solid #333; }
        .report-header table { width: 100%; border-collapse: collapse; }
        .report-header td { vertical-align: top; padding: 0; border: none; }
        .logo { max-width: 70px; }
        .company-name { font-size: 14px; line-height: 1.2; text-align: right; font-weight: bold; }
        .address-details { text-align: center; font-size: 10px; padding-top: 10px; line-height: 1.3; }
        h1, h3 { text-align: center; margin-top: 20px; }
        p { text-align: center; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
        th, td { border: 1px solid #ddd; padding: 6px; text-align: left; }
        th { background-color: #f2f2f2; }
    </style>
</head>
<body>
    <div class="report-header">
        <table>
            <tr>
                <td style="width: 80px;">
                    <img src="../assets/logo.png" alt="Logo" class="logo">
                </td>
                <td>
                    <div class="company-name">PT Melia Sehat<br>Sejahtera</div>
                </td>
            </tr>
            <tr>
                <td colspan="2" class="address-details">
                    JL. Minangkabau No 58, Pasar Manggis, Setia Budi Jakarta Selatan, Indonesia 12970<br>
                    Telp +6221 83702657, Fax +6221 83702766, Website: www.meliasehatsejahtera.co.
                </td>
            </tr>
        </table>
    </div>

    <h1>Laporan Bulanan Gabungan</h1>
    <p>Bulan: <?= date('F', mktime(0,0,0,$month,1)) ?> <?= $year ?></p>

    <h3>Rekap Stok Akhir per Barang</h3>
    <table>
        <thead>
            <tr>
                <th>SKU</th>
                <th>Nama Barang</th>
                <th>Kategori</th>
                <th>Stok Akhir</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($stockData as $item): ?>
            <tr>
                <td><?= htmlspecialchars($item['sku']) ?></td>
                <td><?= htmlspecialchars($item['name']) ?></td>
                <td><?= htmlspecialchars($item['category_name']) ?></td>
                <td><?= (int)$item['total_stock'] ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <h3>Detail Transaksi Bulan Ini</h3>
    <table>
        <thead>
            <tr>
                <th>Tanggal</th>
                <th>No. Referensi</th>
                <th>Barang</th>
                <th>SKU</th>
                <th>Tipe</th>
                <th>Gudang</th>
                <th>Jumlah</th>
                <th>Status</th>
                <th>Dibuat Oleh</th>
                <th>Disetujui Oleh</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($transactions as $tr): ?>
            <tr>
                <td><?= date('d/m/Y H:i', strtotime($tr['created_at'])) ?></td>
                <td><?= htmlspecialchars($tr['reference_number']) ?></td>
                <td><?= htmlspecialchars($tr['item_name']) ?></td>
                <td><?= htmlspecialchars($tr['sku']) ?></td>
                <td><?= htmlspecialchars($tr['type']) ?></td>
                <td><?= htmlspecialchars($tr['warehouse_name']) ?></td>
                <td><?= number_format($tr['quantity']) ?></td>
                <td><?= htmlspecialchars($tr['status']) ?></td>
                <td><?= htmlspecialchars($tr['created_by_username']) ?></td>
                <td><?= $tr['approved_by_username'] ? htmlspecialchars($tr['approved_by_username']) : '-' ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <h3>10 Aktivitas Terbanyak Bulan Ini</h3>
    <table>
        <thead>
            <tr>
                <th>Aktivitas</th>
                <th>Total</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($activitySummary as $act): ?>
            <tr>
                <td><?= htmlspecialchars($act['action']) ?></td>
                <td><?= $act['total'] ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <script>
        window.onload = function() {
            window.print();
        }
    </script>
</body>
</html> 