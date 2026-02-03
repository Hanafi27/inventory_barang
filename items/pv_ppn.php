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
$query = "
    SELECT i.*, c.name as category_name, 
           GROUP_CONCAT(DISTINCT CONCAT(w.name, ' (', s.quantity, ')') SEPARATOR ', ') as stock_info
    FROM items i
    LEFT JOIN categories c ON i.category_id = c.id
    LEFT JOIN stock s ON i.id = s.item_id
    LEFT JOIN warehouses w ON s.warehouse_id = w.id
    GROUP BY i.id
    ORDER BY i.sku ASC
";
$stmt = $pdo->prepare($query);
$stmt->execute();
$items = $stmt->fetchAll();

include '../includes/header.php';
?>

<div class="container-fluid py-4">
    <div class="row">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h1 class="h3 mb-0">Informasi Produk</h1>
                <div class="d-flex gap-2">
                    <a href="pv_ppn_excel.php" class="btn btn-success">
                        <i class="fas fa-file-excel"></i> Export Excel
                    </a>
                    <a href="pv_ppn_pdf.php" class="btn btn-danger">
                        <i class="fas fa-file-pdf"></i> Export PDF
                    </a>
                    <a href="index.php" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> Kembali ke Daftar Barang
                    </a>
                </div>
            </div>
            <div class="card shadow">
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-bordered">
                            <thead>
                                <tr>
                                    <th class="text-center" style="background-color: #e3f2fd; color: #1565c0;">No</th>
                                    <th class="text-center" style="background-color: #e3f2fd; color: #1565c0;">Kode Produk</th>
                                    <th class="text-center" style="background-color: #e3f2fd; color: #1565c0;">Nama Produk</th>
                                    <th class="text-center" style="background-color: #e3f2fd; color: #1565c0;">Jumlah Saat Ini</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($items)): ?>
                                    <?php $no = 1; foreach ($items as $item): ?>
                                    <tr>
                                        <td class="text-center"><?= $no++ ?></td>
                                        <td><?= htmlspecialchars($item['sku']) ?></td>
                                        <td><?= htmlspecialchars($item['name']) ?></td>
                                        <td class="text-center">
                                            <?php
                                            // Hitung total qty dari stock_info
                                            $qty = 0;
                                            if (!empty($item['stock_info'])) {
                                                $stock_info = explode(', ', $item['stock_info']);
                                                foreach ($stock_info as $stock) {
                                                    if (preg_match('/\((\d+)\)/', $stock, $matches)) {
                                                        $qty += (int)$matches[1];
                                                    }
                                                }
                                            }
                                            echo $qty;
                                            ?>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="4" class="text-center">Tidak ada data produk</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?> 