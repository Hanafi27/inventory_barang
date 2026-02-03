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

// Ambil data kategori
$stmt = $pdo->query("SELECT * FROM categories ORDER BY name ASC");
$categories = $stmt->fetchAll();

// Ambil data gudang
$stmt = $pdo->query("SELECT * FROM warehouses ORDER BY name ASC");
$warehouses = $stmt->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $sku = $_POST['sku'] ?? '';
    $name = $_POST['name'] ?? '';
    $category_id = $_POST['category_id'] ?? '';
    $description = $_POST['description'] ?? '';
    $minimum_stock = $_POST['minimum_stock'] ?? 0;
    $warehouse_id = $_POST['warehouse_id'] ?? '';
    $initial_stock = $_POST['initial_stock'] ?? 0;

    // Validasi
    if (empty($sku) || empty($name)) {
        $error = 'SKU dan nama barang harus diisi';
    } else {
        // Cek SKU sudah ada atau belum
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM items WHERE sku = ?");
        $stmt->execute([$sku]);
        if ($stmt->fetchColumn() > 0) {
            $error = 'SKU sudah digunakan';
        } else {
            try {
                $pdo->beginTransaction();

                // Insert item
                $stmt = $pdo->prepare("
                    INSERT INTO items (sku, name, category_id, description, minimum_stock)
                    VALUES (?, ?, ?, ?, ?)
                ");
                $stmt->execute([$sku, $name, $category_id ?: null, $description, $minimum_stock]);
                $item_id = $pdo->lastInsertId();

                // Insert initial stock
                if ($warehouse_id && $initial_stock > 0) {
                    $stmt = $pdo->prepare("
                        INSERT INTO stock (item_id, warehouse_id, quantity)
                        VALUES (?, ?, ?)
                    ");
                    $stmt->execute([$item_id, $warehouse_id, $initial_stock]);

                    // Insert transaction record
                    $stmt = $pdo->prepare("
                        INSERT INTO transactions (type, item_id, warehouse_id, quantity, status, created_by)
                        VALUES ('in', ?, ?, ?, 'approved', ?)
                    ");
                    $stmt->execute([$item_id, $warehouse_id, $initial_stock, $_SESSION['user_id']]);

                    logActivity('Tambah Barang', "Menambahkan barang baru: {$name} (SKU: {$sku})");
                }

                $pdo->commit();
                setFlashMessage('success', 'Barang berhasil ditambahkan');
                redirect('/items');
            } catch (Exception $e) {
                $pdo->rollBack();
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
                <h1 class="h3">Tambah Barang Baru</h1>
                <a href="index.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Kembali
                </a>
            </div>

            <?php if ($error): ?>
            <div class="alert alert-danger"><?= $error ?></div>
            <?php endif; ?>

            <div class="card shadow">
                <div class="card-body">
                    <form method="POST" action="" id="createForm" onsubmit="return validateForm('createForm')">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="sku" class="form-label">SKU <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" id="sku" name="sku" required value="<?= htmlspecialchars($_POST['sku'] ?? '') ?>">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="name" class="form-label">Nama Barang <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" id="name" name="name" required value="<?= htmlspecialchars($_POST['name'] ?? '') ?>">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="category_id" class="form-label">Kategori</label>
                                    <select class="form-select" id="category_id" name="category_id">
                                        <option value="">Pilih Kategori</option>
                                        <?php foreach ($categories as $category): ?>
                                        <option value="<?= $category['id'] ?>" <?= (isset($_POST['category_id']) && $_POST['category_id'] == $category['id']) ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($category['name']) ?>
                                        </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="description" class="form-label">Deskripsi</label>
                                    <textarea class="form-control" id="description" name="description" rows="1"><?= htmlspecialchars($_POST['description'] ?? '') ?></textarea>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="minimum_stock" class="form-label">Stok Minimum</label>
                                    <input type="number" class="form-control" id="minimum_stock" name="minimum_stock" min="0" value="<?= htmlspecialchars($_POST['minimum_stock'] ?? '0') ?>">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="initial_stock" class="form-label">Stok Awal</label>
                                    <input type="number" class="form-control" id="initial_stock" name="initial_stock" min="0" value="<?= htmlspecialchars($_POST['initial_stock'] ?? '0') ?>">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="warehouse_id" class="form-label">Gudang Awal</label>
                                    <select class="form-select" id="warehouse_id" name="warehouse_id">
                                        <option value="">Pilih Gudang</option>
                                        <?php foreach ($warehouses as $warehouse): ?>
                                        <option value="<?= $warehouse['id'] ?>" <?= (isset($_POST['warehouse_id']) && $_POST['warehouse_id'] == $warehouse['id']) ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($warehouse['name']) ?>
                                        </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                        </div>
                        <div class="text-end">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save"></i> Simpan
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?> 