<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

// Redirect jika belum login
if (!isLoggedIn()) {
    redirect('/auth/login.php');
}

// Ambil data gudang dengan informasi stok
try {
    $stmt = $pdo->query("
        SELECT w.*, 
               COUNT(DISTINCT s.item_id) as total_items,
               SUM(s.quantity) as total_stock
        FROM warehouses w 
        LEFT JOIN stock s ON w.id = s.warehouse_id 
        GROUP BY w.id 
        ORDER BY w.name ASC
    ");
    $warehouses = $stmt->fetchAll();
} catch (Exception $e) {
    setFlashMessage('danger', 'Terjadi kesalahan: ' . $e->getMessage());
    $warehouses = [];
}

include '../includes/header.php';
?>

<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 mb-0">Manajemen Multi-Gudang</h1>
        <div>
            <a href="transfer.php" class="btn btn-info me-2">
                <i class="fas fa-exchange-alt"></i> Transfer Antar Gudang
            </a>
            <a href="create.php" class="btn btn-primary">
                <i class="fas fa-plus"></i> Tambah Gudang
            </a>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h5 class="card-title mb-0">Daftar Gudang</h5>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table id="warehousesTable" class="table table-striped table-bordered">
                    <thead>
                        <tr>
                            <th class="text-center" style="background-color: #e3f2fd; color: #1565c0;">No</th>
                            <th class="text-center" style="background-color: #e3f2fd; color: #1565c0;">Nama Gudang</th>
                            <th class="text-center" style="background-color: #e3f2fd; color: #1565c0;">Lokasi</th>
                            <th class="text-center" style="background-color: #e3f2fd; color: #1565c0;">Jumlah Barang</th>
                            <th class="text-center" style="background-color: #e3f2fd; color: #1565c0;">Total Stok</th>
                            <th class="text-center" style="background-color: #e3f2fd; color: #1565c0;">Dibuat</th>
                            <th class="text-center" style="background-color: #e3f2fd; color: #1565c0;">Diperbarui</th>
                            <th class="text-center" style="background-color: #e3f2fd; color: #1565c0;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $no=1; foreach ($warehouses as $warehouse): ?>
                        <tr>
                            <td class="text-center"><?= $no++ ?></td>
                            <td><?php echo htmlspecialchars($warehouse['name']); ?></td>
                            <td><?php echo htmlspecialchars($warehouse['location']); ?></td>
                            <td>
                                <span class="badge bg-info"><?php echo $warehouse['total_items'] ?? 0; ?></span>
                            </td>
                            <td>
                                <span class="badge bg-success"><?php echo number_format($warehouse['total_stock'] ?? 0); ?></span>
                            </td>
                            <td><?php echo date('d/m/Y H:i', strtotime($warehouse['created_at'])); ?></td>
                            <td><?php echo date('d/m/Y H:i', strtotime($warehouse['updated_at'])); ?></td>
                            <td>
                                <a href="detail.php?id=<?php echo $warehouse['id']; ?>" class="btn btn-sm btn-info">
                                    <i class="fas fa-eye"></i>
                                </a>
                                <a href="edit.php?id=<?php echo $warehouse['id']; ?>" class="btn btn-sm btn-warning">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <?php if (($warehouse['total_items'] ?? 0) == 0): ?>
                                <button type="button" class="btn btn-sm btn-danger" 
                                        onclick="deleteWarehouse(<?php echo $warehouse['id']; ?>, '<?php echo htmlspecialchars($warehouse['name']); ?>')">
                                    <i class="fas fa-trash"></i>
                                </button>
                                <?php else: ?>
                                <button type="button" class="btn btn-sm btn-secondary" disabled title="Gudang masih memiliki stok">
                                    <i class="fas fa-trash"></i>
                                </button>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
$(document).ready(function() {
    $('#warehousesTable').DataTable({
        "language": {
            "url": "//cdn.datatables.net/plug-ins/1.10.24/i18n/Indonesian.json"
        }
    });
});

function deleteWarehouse(warehouseId, warehouseName) {
    if (confirm('Apakah Anda yakin ingin menghapus gudang "' + warehouseName + '"?')) {
        window.location.href = 'delete.php?id=' + warehouseId;
    }
}
</script>

<?php include '../includes/footer.php'; ?> 