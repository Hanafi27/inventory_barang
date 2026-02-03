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

// Ambil nama kategori dan gudang untuk filter info
$filter_info = [];
if ($category_id) {
    $stmt = $pdo->prepare("SELECT name FROM categories WHERE id = ?");
    $stmt->execute([$category_id]);
    $filter_info[] = "Kategori: " . $stmt->fetchColumn();
}
if ($warehouse_id) {
    $stmt = $pdo->prepare("SELECT name FROM warehouses WHERE id = ?");
    $stmt->execute([$warehouse_id]);
    $filter_info[] = "Gudang: " . $stmt->fetchColumn();
}
if ($search) {
    $filter_info[] = "Pencarian: " . $search;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Barang - <?= date('d/m/Y H:i') ?></title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 20px;
            font-size: 12px;
        }
        .header {
            text-align: center;
            margin-bottom: 20px;
            border-bottom: 2px solid #333;
            padding-bottom: 10px;
        }
        .header h1 {
            margin: 0;
            color: #333;
        }
        .header p {
            margin: 5px 0;
            color: #666;
        }
        .filter-info {
            margin-bottom: 15px;
            padding: 10px;
            background-color: #f8f9fa;
            border-radius: 5px;
        }
        .filter-info strong {
            color: #333;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }
        th, td {
            border: 1px solid #ddd;
            padding: 8px;
            text-align: left;
        }
        th {
            background-color: #f2f2f2;
            font-weight: bold;
        }
        tr:nth-child(even) {
            background-color: #f9f9f9;
        }
        .stock-info {
            font-size: 11px;
            line-height: 1.3;
        }
        .footer {
            margin-top: 30px;
            text-align: center;
            font-size: 10px;
            color: #666;
            border-top: 1px solid #ddd;
            padding-top: 10px;
        }
        @media print {
            body { margin: 0; }
            .no-print { display: none; }
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>DATA BARANG</h1>
        <p>Sistem Manajemen Stok Barang</p>
        <p>Dicetak pada: <?= date('d/m/Y H:i:s') ?></p>
    </div>

    <?php if (!empty($filter_info)): ?>
    <div class="filter-info">
        <strong>Filter:</strong> <?= implode(' | ', $filter_info) ?>
    </div>
    <?php endif; ?>

    <table>
        <thead>
            <tr>
                <th>No</th>
                <th>SKU</th>
                <th>Nama Barang</th>
                <th>Kategori</th>
                <th>Stok</th>
                <th>Minimum</th>
                <th>Dibuat</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($items)): ?>
            <tr>
                <td colspan="7" style="text-align: center;">Tidak ada data barang</td>
            </tr>
            <?php else: ?>
                <?php foreach ($items as $index => $item): ?>
                <tr>
                    <td><?= $index + 1 ?></td>
                    <td><?= htmlspecialchars($item['sku']) ?></td>
                    <td><?= htmlspecialchars($item['name']) ?></td>
                    <td><?= htmlspecialchars($item['category_name'] ?? '-') ?></td>
                    <td class="stock-info">
                        <?php
                        if ($item['stock_info']) {
                            $stock_info = explode(', ', $item['stock_info']);
                            foreach ($stock_info as $stock) {
                                echo htmlspecialchars($stock) . '<br>';
                            }
                        } else {
                            echo 'Tidak ada stok';
                        }
                        ?>
                    </td>
                    <td><?= $item['minimum_stock'] ?></td>
                    <td><?= date('d/m/Y', strtotime($item['created_at'])) ?></td>
                </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>

    <div class="footer">
        <p>Total Barang: <?= count($items) ?> | Halaman 1</p>
        <p>Dicetak oleh: <?= $_SESSION['user']['username'] ?? 'Unknown' ?></p>
    </div>

    <script>
        // Auto print when page loads
        window.onload = function() {
            window.print();
        }
    </script>
</body>
</html> 