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

$error = '';
$success = '';

// Ambil ID barang
$id = $_GET['id'] ?? 0;

// Ambil data barang
$stmt = $pdo->prepare("SELECT * FROM items WHERE id = ?");
$stmt->execute([$id]);
$item = $stmt->fetch();

if (!$item) {
    setFlashMessage('danger', 'Barang tidak ditemukan!');
    redirect('/items');
}

// Ambil data kategori
$stmt = $pdo->query("SELECT * FROM categories ORDER BY name ASC");
$categories = $stmt->fetchAll();

// Ambil data stok per gudang
$stmt = $pdo->prepare("
    SELECT s.*, w.name as warehouse_name
    FROM stock s
    JOIN warehouses w ON s.warehouse_id = w.id
    WHERE s.item_id = ?
");
$stmt->execute([$id]);
$stocks = $stmt->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $sku = $_POST['sku'] ?? '';
    $name = $_POST['name'] ?? '';
    $category_id = $_POST['category_id'] ?? '';
    $description = $_POST['description'] ?? '';
    $minimum_stock = $_POST['minimum_stock'] ?? 0;

    // Validasi
    if (empty($sku) || empty($name)) {
        $error = 'SKU dan nama barang harus diisi';
    } else {
        // Cek SKU sudah ada atau belum (kecuali untuk item ini)
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM items WHERE sku = ? AND id != ?");
        $stmt->execute([$sku, $id]);
        if ($stmt->fetchColumn() > 0) {
            $error = 'SKU sudah digunakan';
        } else {
            try {
                // Update item
                $stmt = $pdo->prepare("
                    UPDATE items 
                    SET sku = ?, name = ?, category_id = ?, description = ?, minimum_stock = ?
                    WHERE id = ?
                ");
                $stmt->execute([$sku, $name, $category_id ?: null, $description, $minimum_stock, $id]);

                logActivity('Edit Barang', "Mengedit barang: {$name} (SKU: {$sku})");

                setFlashMessage('success', 'Barang berhasil diperbarui');
                redirect('/items');
            } catch (Exception $e) {
                $error = 'Terjadi kesalahan: ' . $e->getMessage();
            }
        }
    }
}

include '../includes/header.php';
?>

<div class="container-fluid py-4">
    <div class="row">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h1 class="h3">Edit Barang</h1>
                <a href="index.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Kembali
                </a>
            </div>

            <?php if ($error): ?>
            <div class="alert alert-danger"><?= $error ?></div>
            <?php endif; ?>

            <div class="card shadow">
                <div class="card-body">
                    <form method="POST" action="" id="editForm" onsubmit="return validateForm('editForm')">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="sku" class="form-label">SKU <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" id="sku" name="sku" required
                                           value="<?= htmlspecialchars($item['sku']) ?>">
                                </div>

                                <div class="mb-3">
                                    <label for="name" class="form-label">Nama Barang <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" id="name" name="name" required
                                           value="<?= htmlspecialchars($item['name']) ?>">
                                </div>

                                <div class="mb-3">
                                    <label for="category_id" class="form-label">Kategori</label>
                                    <select class="form-select" id="category_id" name="category_id">
                                        <option value="">Pilih Kategori</option>
                                        <?php foreach ($categories as $category): ?>
                                        <option value="<?= $category['id'] ?>"
                                                <?= $item['category_id'] == $category['id'] ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($category['name']) ?>
                                        </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="description" class="form-label">Deskripsi</label>
                                    <textarea class="form-control" id="description" name="description" rows="3"><?= htmlspecialchars($item['description']) ?></textarea>
                                </div>

                                <div class="mb-3">
                                    <label for="minimum_stock" class="form-label">Stok Minimum</label>
                                    <input type="number" class="form-control" id="minimum_stock" name="minimum_stock" 
                                           min="0" value="<?= $item['minimum_stock'] ?>">
                                </div>
                            </div>
                        </div>

                        <!-- Tabel Stok -->
                        <div class="mt-4">
                            <h5>Stok per Gudang</h5>
                            <div class="table-responsive">
                                <table class="table table-bordered">
                                    <thead>
                                        <tr>
                                            <th>Gudang</th>
                                            <th>Stok</th>
                                            <th>Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($stocks as $stock): ?>
                                        <tr>
                                            <td><?= htmlspecialchars($stock['warehouse_name']) ?></td>
                                            <td><?= $stock['quantity'] ?></td>
                                            <td>
                                                <?php if ($stock['quantity'] <= $item['minimum_stock']): ?>
                                                <span class="badge bg-danger">Stok Rendah</span>
                                                <?php else: ?>
                                                <span class="badge bg-success">Stok Aman</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <div class="text-end mt-4">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save"></i> Simpan Perubahan
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?> 