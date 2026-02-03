<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

// Redirect jika belum login
if (!isLoggedIn()) {
    redirect('/auth/login.php');
}

// Inisialisasi variabel
$totalItems = 0;
$totalCategories = 0;
$totalWarehouses = 0;
$totalTransactions = 0;
$lowStockItems = [];
$recentTransactions = [];
$transactionData = [];
$categoryData = [];

// Ambil data untuk dashboard berdasarkan role
try {
    // Total barang
    $stmt = $pdo->query("SELECT COUNT(*) FROM items");
    $totalItems = $stmt->fetchColumn();

    // Total kategori
    $stmt = $pdo->query("SELECT COUNT(*) FROM categories");
    $totalCategories = $stmt->fetchColumn();

    // Total gudang
    $stmt = $pdo->query("SELECT COUNT(*) FROM warehouses");
    $totalWarehouses = $stmt->fetchColumn();

    // Total transaksi
    $stmt = $pdo->query("SELECT COUNT(*) FROM transactions");
    $totalTransactions = $stmt->fetchColumn();

    // Barang dengan stok rendah
    $stmt = $pdo->query("
        SELECT i.*, c.name as category_name, 
               GROUP_CONCAT(CONCAT(w.name, ': ', s.quantity) SEPARATOR ', ') as stock_info
        FROM items i
        LEFT JOIN categories c ON i.category_id = c.id
        LEFT JOIN stock s ON i.id = s.item_id
        LEFT JOIN warehouses w ON s.warehouse_id = w.id
        GROUP BY i.id
        HAVING MIN(s.quantity) <= i.minimum_stock
        ORDER BY MIN(s.quantity) ASC
        LIMIT 5
    ");
    $lowStockItems = $stmt->fetchAll();

    // Transaksi terbaru
    $stmt = $pdo->query("
        SELECT t.*, i.name as item_name, u.username
        FROM transactions t
        JOIN items i ON t.item_id = i.id
        JOIN users u ON t.created_by = u.id
        ORDER BY t.created_at DESC
        LIMIT 5
    ");
    $recentTransactions = $stmt->fetchAll();

    // Data untuk grafik transaksi
    $stmt = $pdo->query("
        SELECT DATE(created_at) as date, 
               COUNT(*) as total,
               SUM(CASE WHEN type = 'in' THEN 1 ELSE 0 END) as in_count,
               SUM(CASE WHEN type = 'out' THEN 1 ELSE 0 END) as out_count
        FROM transactions
        WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
        GROUP BY DATE(created_at)
        ORDER BY date
    ");
    $transactionData = $stmt->fetchAll();

    // Data untuk grafik stok per kategori
    $stmt = $pdo->query("
        SELECT c.name, COUNT(i.id) as total_items
        FROM categories c
        LEFT JOIN items i ON c.id = i.category_id
        GROUP BY c.id
        ORDER BY total_items DESC
        LIMIT 5
    ");
    $categoryData = $stmt->fetchAll();

} catch (Exception $e) {
    setFlashMessage('danger', 'Terjadi kesalahan: ' . $e->getMessage());
}

include '../includes/header.php';
?>

<div class="row mb-4">
    <?php if (hasRole(ROLE_ADMIN) || hasRole(ROLE_MANAGER)): ?>
    <div class="col-md-3">
        <div class="card bg-primary text-white">
            <div class="card-body">
                <h5 class="card-title">Total Barang</h5>
                <h2 class="card-text"><?php echo number_format($totalItems); ?></h2>
                <p class="card-text"><small>Jumlah barang dalam sistem</small></p>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card bg-success text-white">
            <div class="card-body">
                <h5 class="card-title">Total Kategori</h5>
                <h2 class="card-text"><?php echo number_format($totalCategories); ?></h2>
                <p class="card-text"><small>Jumlah kategori barang</small></p>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card bg-info text-white">
            <div class="card-body">
                <h5 class="card-title">Total Gudang</h5>
                <h2 class="card-text"><?php echo number_format($totalWarehouses); ?></h2>
                <p class="card-text"><small>Jumlah gudang aktif</small></p>
            </div>
        </div>
    </div>
    <?php endif; ?>
    <div class="col-md-<?php echo hasRole(ROLE_ADMIN) || hasRole(ROLE_MANAGER) ? '3' : '12'; ?>">
        <div class="card bg-warning text-white">
            <div class="card-body">
                <h5 class="card-title">Total Transaksi</h5>
                <h2 class="card-text"><?php echo number_format($totalTransactions); ?></h2>
                <p class="card-text"><small>Jumlah transaksi</small></p>
            </div>
        </div>
    </div>
</div>

<?php if (hasRole(ROLE_ADMIN) || hasRole(ROLE_MANAGER)): ?>
<div class="row">
    <div class="col-md-8">
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="card-title mb-0">Grafik Transaksi 7 Hari Terakhir</h5>
            </div>
            <div class="card-body">
                <canvas id="transactionChart"></canvas>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="card-title mb-0">Distribusi Stok per Kategori</h5>
            </div>
            <div class="card-body">
                <canvas id="categoryChart"></canvas>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<div class="row">
    <div class="col-md-6">
        <div class="card mb-4">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="card-title mb-0">Barang dengan Stok Rendah</h5>
                <?php if (hasRole(ROLE_ADMIN) || hasRole(ROLE_MANAGER)): ?>
                <a href="<?= BASE_URL ?>/items" class="btn btn-primary btn-sm">Lihat Semua</a>
                <?php endif; ?>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-bordered">
                        <thead>
                            <tr>
                                <th class="text-center" style="background-color: #6c757d; color: #fff;">Kode Produk</th>
                                <th class="text-center" style="background-color: #6c757d; color: #fff;">Nama Produk</th>
                                <th class="text-center" style="background-color: #6c757d; color: #fff;">Stok</th>
                                <th class="text-center" style="background-color: #6c757d; color: #fff;">Minimum</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($lowStockItems)): ?>
                                <?php foreach ($lowStockItems as $item): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($item['sku']); ?></td>
                                    <td><?php echo htmlspecialchars($item['name']); ?></td>
                                    <td><?php echo htmlspecialchars($item['stock_info']); ?></td>
                                    <td><?php echo $item['minimum_stock']; ?></td>
                                </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="4" class="text-center">Tidak ada barang dengan stok rendah</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card mb-4">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="card-title mb-0">Transaksi Terbaru</h5>
                <?php if (hasRole(ROLE_ADMIN) || hasRole(ROLE_MANAGER)): ?>
                <a href="<?= BASE_URL ?>/transactions" class="btn btn-primary btn-sm">Lihat Semua</a>
                <?php endif; ?>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-bordered">
                        <thead>
                            <tr>
                                <th class="text-center" style="background-color: #17a2b8; color: #fff;">Tanggal</th>
                                <th class="text-center" style="background-color: #17a2b8; color: #fff;">Nama Produk</th>
                                <th class="text-center" style="background-color: #17a2b8; color: #fff;">Tipe</th>
                                <th class="text-center" style="background-color: #17a2b8; color: #fff;">Jumlah</th>
                                <th class="text-center" style="background-color: #17a2b8; color: #fff;">User</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($recentTransactions)): ?>
                                <?php foreach ($recentTransactions as $transaction): ?>
                                <tr>
                                    <td><?php echo date('d/m/Y H:i', strtotime($transaction['created_at'])); ?></td>
                                    <td><?php echo htmlspecialchars($transaction['item_name']); ?></td>
                                    <td>
                                        <span class="badge bg-<?php echo $transaction['type'] === 'in' ? 'success' : 'danger'; ?>">
                                            <?php echo $transaction['type'] === 'in' ? 'Masuk' : 'Keluar'; ?>
                                        </span>
                                    </td>
                                    <td><?php echo number_format($transaction['quantity']); ?></td>
                                    <td><?php echo htmlspecialchars($transaction['username']); ?></td>
                                </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="5" class="text-center">Belum ada transaksi</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php if (hasRole(ROLE_ADMIN) || hasRole(ROLE_MANAGER)): ?>
<!-- Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<script>
// Grafik Transaksi
const transactionCtx = document.getElementById('transactionChart').getContext('2d');
new Chart(transactionCtx, {
    type: 'line',
    data: {
        labels: <?php echo json_encode(array_column($transactionData, 'date')); ?>,
        datasets: [{
            label: 'Transaksi Masuk',
            data: <?php echo json_encode(array_column($transactionData, 'in_count')); ?>,
            borderColor: 'rgb(75, 192, 192)',
            tension: 0.1
        }, {
            label: 'Transaksi Keluar',
            data: <?php echo json_encode(array_column($transactionData, 'out_count')); ?>,
            borderColor: 'rgb(255, 99, 132)',
            tension: 0.1
        }]
    },
    options: {
        responsive: true,
        scales: {
            y: {
                beginAtZero: true
            }
        }
    }
});

// Grafik Kategori
const categoryCtx = document.getElementById('categoryChart').getContext('2d');
new Chart(categoryCtx, {
    type: 'doughnut',
    data: {
        labels: <?php echo json_encode(array_column($categoryData, 'name')); ?>,
        datasets: [{
            data: <?php echo json_encode(array_column($categoryData, 'total_items')); ?>,
            backgroundColor: [
                'rgb(255, 99, 132)',
                'rgb(54, 162, 235)',
                'rgb(255, 205, 86)',
                'rgb(75, 192, 192)',
                'rgb(153, 102, 255)'
            ]
        }]
    },
    options: {
        responsive: true,
        plugins: {
            legend: {
                position: 'bottom'
            }
        }
    }
});
</script>
<?php endif; ?>

<?php include '../includes/footer.php'; ?> 