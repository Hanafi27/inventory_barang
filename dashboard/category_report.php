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

include '../includes/header.php';
?>

<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 mb-0">
            <?php if ($category_id): ?>
                <?php 
                $categoryName = 'Kategori';
                foreach ($categories as $cat) {
                    if ($cat['id'] == $category_id) {
                        $categoryName = $cat['name'];
                        break;
                    }
                }
                ?>
                Laporan per Kategori - <?= htmlspecialchars($categoryName) ?>
            <?php else: ?>
                Laporan per Kategori
            <?php endif; ?>
        </h1>
        <?php if (!hasRole(ROLE_MANAGER)): ?>
        <div class="d-flex gap-2">
            <a href="category_report_export_excel.php?month=<?= $month ?>&year=<?= $year ?>&category_id=<?= $category_id ?>" class="btn btn-success">
                <i class="fas fa-file-excel"></i> Download Excel
            </a>
            <a href="category_report_export_pdf.php?month=<?= $month ?>&year=<?= $year ?>&category_id=<?= $category_id ?>" class="btn btn-danger">
                <i class="fas fa-file-pdf"></i> Download PDF
            </a>
        </div>
        <?php endif; ?>
    </div>

    <!-- Filter Form -->
    <div class="card mb-4">
        <div class="card-body">
            <form method="get" class="row g-3">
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
                <div class="col-md-4">
                    <label for="category_id" class="form-label">Kategori</label>
                    <select name="category_id" id="category_id" class="form-select">
                        <option value="">Semua Kategori</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= $cat['id'] ?>" <?= $cat['id'] == $category_id ? 'selected' : '' ?>>
                                <?= htmlspecialchars($cat['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2 align-self-end">
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="fas fa-search"></i> Tampilkan
                    </button>
                </div>
                <div class="col-md-2 align-self-end">
                    <a href="category_report.php" class="btn btn-secondary w-100">
                        <i class="fas fa-refresh"></i> Reset
                    </a>
                </div>
            </form>
        </div>
    </div>

    <!-- Summary Cards -->
    <div class="row mb-4">
        <div class="col-md-3">
            <div class="card bg-success text-white">
                <div class="card-body">
                    <h5 class="card-title">Total Barang Masuk</h5>
                    <h2 class="card-text">
                        <?php 
                        $totalIn = 0;
                        foreach ($categoryData as $data) {
                            $totalIn += isset($data['total_in']) ? $data['total_in'] : 0;
                        }
                        echo number_format($totalIn);
                        ?>
                    </h2>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-danger text-white">
                <div class="card-body">
                    <h5 class="card-title">Total Barang Keluar</h5>
                    <h2 class="card-text">
                        <?php 
                        $totalOut = 0;
                        foreach ($categoryData as $data) {
                            $totalOut += isset($data['total_out']) ? $data['total_out'] : 0;
                        }
                        echo number_format($totalOut);
                        ?>
                    </h2>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-info text-white">
                <div class="card-body">
                    <h5 class="card-title">Perubahan Netto</h5>
                    <h2 class="card-text">
                        <?php 
                        $netChange = 0;
                        foreach ($categoryData as $data) {
                            $netChange += isset($data['net_change']) ? $data['net_change'] : 0;
                        }
                        echo number_format($netChange);
                        ?>
                    </h2>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-warning text-white">
                <div class="card-body">
                    <h5 class="card-title">Jumlah Item</h5>
                    <h2 class="card-text">
                        <?php 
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
                        echo number_format($totalItems);
                        ?>
                    </h2>
                </div>
            </div>
        </div>
    </div>

    <!-- Data Table -->
    <div class="card">
        <div class="card-header">
            <h5 class="card-title mb-0">
                <?php if ($category_id): ?>
                    <?php 
                    $categoryName = 'Kategori';
                    foreach ($categories as $cat) {
                        if ($cat['id'] == $category_id) {
                            $categoryName = $cat['name'];
                            break;
                        }
                    }
                    ?>
                    Detail Barang per Kategori - <?= htmlspecialchars($categoryName) ?>
                <?php else: ?>
                    Ringkasan per Kategori
                <?php endif; ?>
            </h5>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered table-striped">
                    <thead>
                        <tr>
                            <?php if ($category_id): ?>
                                <th>SKU</th>
                                <th>Nama Barang</th>
                                <th>Kategori</th>
                            <?php else: ?>
                                <th>Kategori</th>
                                <th>Jumlah Item</th>
                            <?php endif; ?>
                            <th class="text-center text-success">Barang Masuk</th>
                            <th class="text-center text-danger">Barang Keluar</th>
                            <th class="text-center text-info">Perubahan Netto</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($categoryData)): ?>
                            <?php foreach ($categoryData as $data): ?>
                            <tr>
                                <?php if ($category_id): ?>
                                    <td><?= htmlspecialchars(isset($data['sku']) ? $data['sku'] : '') ?></td>
                                    <td><?= htmlspecialchars(isset($data['item_name']) ? $data['item_name'] : '') ?></td>
                                    <td><?= htmlspecialchars(isset($data['category_name']) ? $data['category_name'] : '') ?></td>
                                <?php else: ?>
                                    <td>
                                        <a href="?month=<?= $month ?>&year=<?= $year ?>&category_id=<?= isset($data['id']) ? $data['id'] : '' ?>" class="text-decoration-none">
                                            <?= htmlspecialchars(isset($data['category_name']) ? $data['category_name'] : '') ?>
                                        </a>
                                    </td>
                                    <td><?= number_format(isset($data['total_items']) ? $data['total_items'] : 0) ?></td>
                                <?php endif; ?>
                                <td class="text-center text-success"><?= number_format(isset($data['total_in']) ? $data['total_in'] : 0) ?></td>
                                <td class="text-center text-danger"><?= number_format(isset($data['total_out']) ? $data['total_out'] : 0) ?></td>
                                <td class="text-center">
                                    <span class="badge bg-<?= (isset($data['net_change']) ? $data['net_change'] : 0) >= 0 ? 'success' : 'danger' ?>">
                                        <?= number_format(isset($data['net_change']) ? $data['net_change'] : 0) ?>
                                    </span>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="<?= $category_id ? '6' : '5' ?>" class="text-center">Tidak ada data untuk periode yang dipilih</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?> 