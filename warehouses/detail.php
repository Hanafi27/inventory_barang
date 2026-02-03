<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

// Redirect jika belum login
if (!isLoggedIn()) {
    redirect('/auth/login.php');
}

$warehouse_id = $_GET['id'] ?? 0;

// Ambil data gudang
try {
    $stmt = $pdo->prepare("SELECT * FROM warehouses WHERE id = ?");
    $stmt->execute([$warehouse_id]);
    $warehouse = $stmt->fetch();
    
    if (!$warehouse) {
        setFlashMessage('danger', 'Gudang tidak ditemukan');
        redirect('/warehouses');
    }
} catch (Exception $e) {
    setFlashMessage('danger', 'Terjadi kesalahan: ' . $e->getMessage());
    redirect('/warehouses');
}

// Ambil stok barang di gudang ini
try {
    $stmt = $pdo->prepare("
        SELECT s.*, i.name as item_name, i.sku, i.minimum_stock, c.name as category_name
        FROM stock s
        JOIN items i ON s.item_id = i.id
        LEFT JOIN categories c ON i.category_id = c.id
        WHERE s.warehouse_id = ? AND s.quantity > 0
        ORDER BY i.name
    ");
    $stmt->execute([$warehouse_id]);
    $stocks = $stmt->fetchAll();
} catch (Exception $e) {
    setFlashMessage('danger', 'Terjadi kesalahan: ' . $e->getMessage());
    $stocks = [];
}

include '../includes/header.php';
?>

<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 mb-0">Detail Gudang: <?php echo htmlspecialchars($warehouse['name']); ?></h1>
        <a href="index.php" class="btn btn-secondary">
            <i class="fas fa-arrow-left"></i> Kembali
        </a>
    </div>

    <div class="row">
        <div class="col-md-4">
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="card-title mb-0">Informasi Gudang</h5>
                </div>
                <div class="card-body">
                    <table class="table table-borderless">
                        <tr>
                            <td><strong>Nama:</strong></td>
                            <td><?php echo htmlspecialchars($warehouse['name']); ?></td>
                        </tr>
                        <tr>
                            <td><strong>Lokasi:</strong></td>
                            <td><?php echo nl2br(htmlspecialchars($warehouse['location'])); ?></td>
                        </tr>
                        <tr>
                            <td><strong>Dibuat:</strong></td>
                            <td><?php echo date('d/m/Y H:i', strtotime($warehouse['created_at'])); ?></td>
                        </tr>
                        <tr>
                            <td><strong>Diperbarui:</strong></td>
                            <td><?php echo date('d/m/Y H:i', strtotime($warehouse['updated_at'])); ?></td>
                        </tr>
                    </table>
                </div>
            </div>
        </div>
        <div class="col-md-8">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">Stok Barang di Gudang Ini</h5>
                </div>
                <div class="card-body">
                    <?php if (!empty($stocks)): ?>
                        <div class="table-responsive">
                            <table class="table table-striped table-bordered">
                                <thead>
                                    <tr>
                                        <th>SKU</th>
                                        <th>Nama Barang</th>
                                        <th>Kategori</th>
                                        <th>Stok</th>
                                        <th>Minimum</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($stocks as $stock): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($stock['sku']); ?></td>
                                        <td><?php echo htmlspecialchars($stock['item_name']); ?></td>
                                        <td><?php echo htmlspecialchars($stock['category_name'] ?? '-'); ?></td>
                                        <td>
                                            <span class="badge bg-success"><?php echo number_format($stock['quantity']); ?></span>
                                        </td>
                                        <td><?php echo number_format($stock['minimum_stock']); ?></td>
                                        <td>
                                            <?php if ($stock['quantity'] <= $stock['minimum_stock']): ?>
                                                <span class="badge bg-danger">Stok Rendah</span>
                                            <?php else: ?>
                                                <span class="badge bg-success">Normal</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="alert alert-info">
                            Tidak ada stok barang di gudang ini.
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?> 