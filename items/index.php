<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

// Redirect jika belum login
if (!isLoggedIn()) {
    redirect('/auth/login.php');
}

// Cek akses
if (!hasRole(ROLE_ADMIN) && !hasRole(ROLE_STAFF)) {
    setFlashMessage('danger', 'Anda tidak memiliki akses ke halaman ini!');
    redirect('/dashboard');
}

// Ambil data barang
$search = $_GET['search'] ?? '';
$category_id = $_GET['category_id'] ?? '';
$warehouse_id = $_GET['warehouse_id'] ?? '';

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

// Ambil data kategori untuk filter
$stmt = $pdo->query("SELECT * FROM categories ORDER BY name ASC");
$categories = $stmt->fetchAll();

// Ambil data gudang untuk filter
$stmt = $pdo->query("SELECT * FROM warehouses ORDER BY name ASC");
$warehouses = $stmt->fetchAll();

include '../includes/header.php';
?>

<div class="container-fluid py-4">
    <div class="row">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h1 class="h3">Data Barang</h1>
                    <p class="text-muted mb-0">Total: <?= count($items) ?> barang</p>
                </div>
                <div class="d-flex gap-2">
                    <?php if (hasRole(ROLE_ADMIN) || hasRole(ROLE_STAFF)): ?>
                    <a href="export_excel.php?search=<?= urlencode($search) ?>&category_id=<?= $category_id ?>&warehouse_id=<?= $warehouse_id ?>" class="btn btn-success">
                        <i class="fas fa-file-excel"></i> CSV
                    </a>
                    <a href="export_pdf.php?search=<?= urlencode($search) ?>&category_id=<?= $category_id ?>&warehouse_id=<?= $warehouse_id ?>" class="btn btn-danger">
                        <i class="fas fa-file-pdf"></i> PDF
                    </a>
                    <?php endif; ?>
                    <?php if (hasRole(ROLE_ADMIN)): ?>
                    <a href="create.php" class="btn btn-primary">
                        <i class="fas fa-plus"></i> Tambah Barang
                    </a>
                    <?php endif; ?>
                    <a href="pv_ppn.php" class="btn btn-info">
                        <i class="fas fa-info-circle"></i> Informasi Produk
                    </a>
                </div>
            </div>

            <!-- Filter -->
            <div class="card shadow mb-4">
                <div class="card-body">
                    <form method="GET" class="row g-3">
                        <div class="col-md-4">
                            <label for="search" class="form-label">Cari</label>
                            <input type="text" class="form-control" id="search" name="search" 
                                   value="<?= htmlspecialchars($search) ?>" 
                                   placeholder="Cari nama atau SKU...">
                        </div>
                        <div class="col-md-3">
                            <label for="category_id" class="form-label">Kategori</label>
                            <select class="form-select" id="category_id" name="category_id">
                                <option value="">Semua Kategori</option>
                                <?php foreach ($categories as $category): ?>
                                <option value="<?= $category['id'] ?>" 
                                        <?= $category_id == $category['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($category['name']) ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label for="warehouse_id" class="form-label">Gudang</label>
                            <select class="form-select" id="warehouse_id" name="warehouse_id">
                                <option value="">Semua Gudang</option>
                                <?php foreach ($warehouses as $warehouse): ?>
                                <option value="<?= $warehouse['id'] ?>"
                                        <?= $warehouse_id == $warehouse['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($warehouse['name']) ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">&nbsp;</label>
                            <button type="submit" class="btn btn-primary w-100">
                                <i class="fas fa-search"></i> Filter
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Tabel Barang -->
            <div class="card shadow">
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-bordered" id="itemsTable">
                            <thead>
                                <tr>
                                    <th class="text-center" style="background-color: #e3f2fd; color: #1565c0;">No</th>
                                    <th class="text-center" style="background-color: #e3f2fd; color: #1565c0;">Kode Produk</th>
                                    <th class="text-center" style="background-color: #e3f2fd; color: #1565c0;">Nama Produk</th>
                                    <th class="text-center" style="background-color: #e3f2fd; color: #1565c0;">Kategori</th>
                                    <th class="text-center" style="background-color: #e3f2fd; color: #1565c0;">Stok</th>
                                    <th class="text-center" style="background-color: #e3f2fd; color: #1565c0;">Minimum</th>
                                    <?php if (hasRole(ROLE_ADMIN)): ?>
                                    <th class="text-center" style="background-color: #e3f2fd; color: #1565c0;">Aksi</th>
                                    <?php endif; ?>
                                </tr>
                            </thead>
                            <tbody>
                                <?php $no=1; foreach ($items as $item): ?>
                                <tr>
                                    <td class="text-center"><?= $no++ ?></td>
                                    <td><?= htmlspecialchars($item['sku']) ?></td>
                                    <td><?= htmlspecialchars($item['name']) ?></td>
                                    <td><?= htmlspecialchars($item['category_name'] ?? '-') ?></td>
                                    <td>
                                        <?php
                                        $stock_info = explode(', ', $item['stock_info']);
                                        foreach ($stock_info as $stock) {
                                            echo '<div>' . htmlspecialchars($stock) . '</div>';
                                        }
                                        ?>
                                    </td>
                                    <td><?= $item['minimum_stock'] ?></td>
                                    <?php if (hasRole(ROLE_ADMIN)): ?>
                                    <td>
                                        <a href="edit.php?id=<?= $item['id'] ?>" class="btn btn-sm btn-warning">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <button type="button" class="btn btn-sm btn-danger" 
                                                onclick="confirmDelete(<?= $item['id'] ?>)">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </td>
                                    <?php endif; ?>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Inisialisasi DataTable
$(document).ready(function() {
    $('#itemsTable').DataTable({
        language: {
            url: '//cdn.datatables.net/plug-ins/1.10.24/i18n/Indonesian.json'
        }
    });
});

// Konfirmasi hapus
function confirmDelete(id) {
    if (confirm('Apakah Anda yakin ingin menghapus barang ini?')) {
        window.location.href = `delete.php?id=${id}`;
    }
}
</script>

<?php include '../includes/footer.php'; ?> 