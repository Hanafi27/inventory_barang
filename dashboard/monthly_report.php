<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

// Akses untuk Admin, Manajer & Staff
if (!hasRole(ROLE_ADMIN) && !hasRole(ROLE_MANAGER) && !hasRole(ROLE_STAFF)) {
    setFlashMessage('danger', 'Anda tidak memiliki akses ke halaman ini!');
    redirect('/dashboard');
}

// Ambil bulan & tahun dari filter (default: bulan ini)
$month = isset($_GET['month']) ? (int)$_GET['month'] : (int)date('m');
$year = isset($_GET['year']) ? (int)$_GET['year'] : (int)date('Y');

// Hitung stok akhir per barang per akhir bulan yang dipilih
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
    // Total masuk
    $stmtIn = $pdo->prepare("SELECT SUM(quantity) FROM transactions WHERE item_id = ? AND type = 'in' AND created_at <= ?");
    $stmtIn->execute([$item['id'], $lastDay.' 23:59:59']);
    $masuk = (int)$stmtIn->fetchColumn();
    // Total keluar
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

// Data transaksi masuk/keluar bulan ini
$stmt = $pdo->prepare('
    SELECT type, SUM(quantity) as total_qty
    FROM transactions
    WHERE MONTH(created_at) = ? AND YEAR(created_at) = ?
    GROUP BY type
');
$stmt->execute([$month, $year]);
$transactionSummary = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

// Data aktivitas utama bulan ini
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

include '../includes/header.php';
?>
<div class="container-fluid py-4">
    <h1 class="h3 mb-4">Laporan Bulanan Gabungan</h1>
    <?php if (!hasRole(ROLE_MANAGER)): ?>
    <div class="mb-3 d-flex gap-2">
        <a href="monthly_report_export_excel.php?month=<?= $month ?>&year=<?= $year ?>" class="btn btn-success">
            <i class="fas fa-file-excel"></i> Download Excel
        </a>
        <a href="monthly_report_export_pdf.php?month=<?= $month ?>&year=<?= $year ?>" class="btn btn-danger">
            <i class="fas fa-file-pdf"></i> Download PDF
        </a>
    </div>
    <?php endif; ?>
    <form method="get" class="row g-3 mb-4">
        <div class="col-md-2">
            <label for="month" class="form-label">Bulan</label>
            <select name="month" id="month" class="form-select">
                <?php for ($m = 1; $m <= 12; $m++): ?>
                    <option value="<?= $m ?>" <?= $m == $month ? 'selected' : '' ?>><?= date('F', mktime(0,0,0,$m,1)) ?></option>
                <?php endfor; ?>
            </select>
        </div>
        <div class="col-md-2">
            <label for="year" class="form-label">Tahun</label>
            <select name="year" id="year" class="form-select">
                <?php for ($y = date('Y')-3; $y <= date('Y'); $y++): ?>
                    <option value="<?= $y ?>" <?= $y == $year ? 'selected' : '' ?>><?= $y ?></option>
                <?php endfor; ?>
            </select>
        </div>
        <div class="col-md-2 align-self-end">
            <button type="submit" class="btn btn-primary">Tampilkan</button>
        </div>
    </form>

    <div class="card mb-4">
        <div class="card-header"><strong>Rekap Stok Akhir per Barang</strong></div>
        <div class="card-body table-responsive">
            <table class="table table-bordered">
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
        </div>
    </div>

    <div class="row mb-4">
        <div class="col-md-6">
            <div class="card">
                <div class="card-header"><strong>Rekap Transaksi Bulan Ini</strong></div>
                <div class="card-body">
                    <ul class="list-group mb-3">
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            Transaksi Masuk
                            <span class="badge bg-success rounded-pill"><?= $transactionSummary['in'] ?? 0 ?></span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            Transaksi Keluar
                            <span class="badge bg-danger rounded-pill"><?= $transactionSummary['out'] ?? 0 ?></span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            Transfer
                            <span class="badge bg-info rounded-pill"><?= $transactionSummary['transfer'] ?? 0 ?></span>
                        </li>
                    </ul>
                    <?php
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
                    ?>
                    <div class="table-responsive">
                        <table class="table table-bordered table-striped">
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
                                    <td>
                                        <span class="badge bg-<?= $tr['type'] === 'in' ? 'success' : ($tr['type'] === 'out' ? 'danger' : 'info') ?>">
                                            <?= $tr['type'] === 'in' ? 'Masuk' : ($tr['type'] === 'out' ? 'Keluar' : 'Transfer') ?>
                                        </span>
                                    </td>
                                    <td><?= htmlspecialchars($tr['warehouse_name']) ?></td>
                                    <td><?= number_format($tr['quantity']) ?></td>
                                    <td>
                                        <span class="badge bg-<?= $tr['status'] === 'approved' ? 'success' : ($tr['status'] === 'rejected' ? 'danger' : 'warning') ?>">
                                            <?= $tr['status'] === 'approved' ? 'Disetujui' : ($tr['status'] === 'rejected' ? 'Ditolak' : 'Pending') ?>
                                        </span>
                                    </td>
                                    <td><?= htmlspecialchars($tr['created_by_username']) ?></td>
                                    <td><?= $tr['approved_by_username'] ? htmlspecialchars($tr['approved_by_username']) : '-' ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card">
                <div class="card-header"><strong>10 Aktivitas Terbanyak Bulan Ini</strong></div>
                <div class="card-body">
                    <ul class="list-group">
                        <?php foreach ($activitySummary as $act): ?>
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            <?= htmlspecialchars($act['action']) ?>
                            <span class="badge bg-primary rounded-pill"><?= $act['total'] ?></span>
                        </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>
<?php include '../includes/footer.php'; ?> 