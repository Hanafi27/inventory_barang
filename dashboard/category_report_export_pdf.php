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

// Hitung summary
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
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Laporan Per Kategori - <?= $category_id ? $categoryName : 'Semua Kategori' ?> - <?= date('F', mktime(0,0,0,$month,1)) ?> <?= $year ?></title>
    <style>
        body { 
            font-family: Arial, sans-serif; 
            font-size: 12px; 
            margin: 20px; 
            line-height: 1.4;
        }
        .report-header { 
            width: 100%; 
            margin-bottom: 20px; 
            padding-bottom: 15px; 
            border-bottom: 2px solid #333; 
        }
        .report-header table { 
            width: 100%; 
            border-collapse: collapse; 
        }
        .report-header td { 
            vertical-align: top; 
            padding: 0; 
            border: none; 
        }
        .logo { 
            max-width: 70px; 
        }
        .company-name { 
            font-size: 16px; 
            line-height: 1.2; 
            text-align: right; 
            font-weight: bold; 
        }
        .address-details { 
            text-align: center; 
            font-size: 10px; 
            padding-top: 10px; 
            line-height: 1.3; 
        }
        h1, h2, h3 { 
            text-align: center; 
            margin-top: 20px; 
            margin-bottom: 15px;
        }
        h1 { font-size: 18px; }
        h2 { font-size: 16px; }
        h3 { font-size: 14px; }
        p { 
            text-align: center; 
            margin-bottom: 10px;
        }
        .summary-box {
            border: 1px solid #ddd;
            padding: 10px;
            margin: 15px 0;
            background-color: #f9f9f9;
        }
        .summary-grid {
            display: table;
            width: 100%;
            border-collapse: collapse;
        }
        .summary-item {
            display: table-cell;
            width: 25%;
            text-align: center;
            padding: 10px;
            border: 1px solid #ddd;
            background-color: white;
        }
        .summary-label {
            font-weight: bold;
            font-size: 11px;
            margin-bottom: 5px;
        }
        .summary-value {
            font-size: 16px;
            font-weight: bold;
        }
        .in { color: #28a745; }
        .out { color: #dc3545; }
        .net { color: #17a2b8; }
        .items { color: #ffc107; }
        table { 
            width: 100%; 
            border-collapse: collapse; 
            margin-bottom: 20px; 
        }
        th, td { 
            border: 1px solid #ddd; 
            padding: 8px; 
            text-align: left; 
            font-size: 11px;
        }
        th { 
            background-color: #f2f2f2; 
            font-weight: bold;
        }
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .positive { color: #28a745; }
        .negative { color: #dc3545; }
        .footer {
            margin-top: 30px;
            text-align: center;
            font-size: 10px;
            color: #666;
        }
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

    <h1>LAPORAN PER KATEGORI - BARANG MASUK & KELUAR</h1>
    <p><strong>Periode:</strong> <?= date('F', mktime(0,0,0,$month,1)) ?> <?= $year ?></p>
    <?php if ($category_id): ?>
    <p><strong>Kategori:</strong> <?= htmlspecialchars($categoryName) ?></p>
    <?php endif; ?>

    <!-- Summary Box -->
    <div class="summary-box">
        <h3 style="margin-top: 0; text-align: center;">RINGKASAN</h3>
        <div class="summary-grid">
            <div class="summary-item">
                <div class="summary-label in">Total Barang Masuk</div>
                <div class="summary-value in"><?= number_format($totalIn) ?></div>
            </div>
            <div class="summary-item">
                <div class="summary-label out">Total Barang Keluar</div>
                <div class="summary-value out"><?= number_format($totalOut) ?></div>
            </div>
            <div class="summary-item">
                <div class="summary-label net">Perubahan Netto</div>
                <div class="summary-value net"><?= number_format($netChange) ?></div>
            </div>
            <div class="summary-item">
                <div class="summary-label items">Jumlah Item</div>
                <div class="summary-value items"><?= number_format($totalItems) ?></div>
            </div>
        </div>
    </div>

    <!-- Data Table -->
    <?php if ($category_id): ?>
        <h3>DETAIL BARANG PER KATEGORI - <?= htmlspecialchars($categoryName) ?></h3>
        <table>
            <thead>
                <tr>
                    <th>SKU</th>
                    <th>Nama Barang</th>
                    <th>Kategori</th>
                    <th class="text-center">Barang Masuk</th>
                    <th class="text-center">Barang Keluar</th>
                    <th class="text-center">Perubahan Netto</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($categoryData)): ?>
                    <?php foreach ($categoryData as $data): ?>
                    <tr>
                        <td><?= htmlspecialchars(isset($data['sku']) ? $data['sku'] : '') ?></td>
                        <td><?= htmlspecialchars(isset($data['item_name']) ? $data['item_name'] : '') ?></td>
                        <td><?= htmlspecialchars(isset($data['category_name']) ? $data['category_name'] : '') ?></td>
                        <td class="text-center in"><?= number_format(isset($data['total_in']) ? $data['total_in'] : 0) ?></td>
                        <td class="text-center out"><?= number_format(isset($data['total_out']) ? $data['total_out'] : 0) ?></td>
                        <td class="text-center <?= (isset($data['net_change']) ? $data['net_change'] : 0) >= 0 ? 'positive' : 'negative' ?>">
                            <?= number_format(isset($data['net_change']) ? $data['net_change'] : 0) ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="6" class="text-center">Tidak ada data untuk periode yang dipilih</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    <?php else: ?>
        <h3>RINGKASAN PER KATEGORI</h3>
        <table>
            <thead>
                <tr>
                    <th>Kategori</th>
                    <th class="text-center">Jumlah Item</th>
                    <th class="text-center">Barang Masuk</th>
                    <th class="text-center">Barang Keluar</th>
                    <th class="text-center">Perubahan Netto</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($categoryData)): ?>
                    <?php foreach ($categoryData as $data): ?>
                    <tr>
                        <td><?= htmlspecialchars(isset($data['category_name']) ? $data['category_name'] : '') ?></td>
                        <td class="text-center"><?= number_format(isset($data['total_items']) ? $data['total_items'] : 0) ?></td>
                        <td class="text-center in"><?= number_format(isset($data['total_in']) ? $data['total_in'] : 0) ?></td>
                        <td class="text-center out"><?= number_format(isset($data['total_out']) ? $data['total_out'] : 0) ?></td>
                        <td class="text-center <?= (isset($data['net_change']) ? $data['net_change'] : 0) >= 0 ? 'positive' : 'negative' ?>">
                            <?= number_format(isset($data['net_change']) ? $data['net_change'] : 0) ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="5" class="text-center">Tidak ada data untuk periode yang dipilih</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    <?php endif; ?>

    <div class="footer">
        <p>Dicetak pada: <?= date('d/m/Y H:i:s') ?></p>
        <p>Oleh: <?= htmlspecialchars(isset($_SESSION['user']['username']) ? $_SESSION['user']['username'] : 'System') ?></p>
    </div>

    <script>
        window.onload = function() {
            window.print();
        }
    </script>
</body>
</html> 