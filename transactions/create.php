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

$error = '';
$success = '';

// Ambil data barang
$stmt = $pdo->query("SELECT * FROM items ORDER BY name ASC");
$items = $stmt->fetchAll();

// Ambil data gudang
$stmt = $pdo->query("SELECT * FROM warehouses ORDER BY name ASC");
$warehouses = $stmt->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $type = $_POST['type'] ?? '';
    $item_id = $_POST['item_id'] ?? '';
    $warehouse_id = $_POST['warehouse_id'] ?? '';
    $quantity = $_POST['quantity'] ?? 0;
    $reference_number = $_POST['reference_number'] ?? '';
    $notes = $_POST['notes'] ?? '';
    $to_warehouse_id = $_POST['to_warehouse_id'] ?? '';

    // Validasi
    if (empty($type) || empty($item_id) || empty($warehouse_id) || $quantity <= 0) {
        $error = 'Semua field harus diisi dengan benar';
    } elseif ($type === 'transfer' && empty($to_warehouse_id)) {
        $error = 'Gudang tujuan harus dipilih untuk transfer';
    } elseif ($type === 'transfer' && $warehouse_id === $to_warehouse_id) {
        $error = 'Gudang asal dan tujuan tidak boleh sama';
    } else {
        try {
            $pdo->beginTransaction();

            // Generate nomor referensi jika kosong
            if (empty($reference_number)) {
                $reference_number = date('YmdHis') . rand(1000, 9999);
            }

            // Insert transaksi
            $stmt = $pdo->prepare("
                INSERT INTO transactions (type, item_id, warehouse_id, quantity, reference_number, notes, status, created_by)
                VALUES (?, ?, ?, ?, ?, ?, 'pending', ?)
            ");
            $stmt->execute([$type, $item_id, $warehouse_id, $quantity, $reference_number, $notes, $_SESSION['user_id']]);
            $transaction_id = $pdo->lastInsertId();

            // Insert data transfer jika tipe transfer
            if ($type === 'transfer') {
                $stmt = $pdo->prepare("
                    INSERT INTO transfer_items (transaction_id, from_warehouse_id, to_warehouse_id)
                    VALUES (?, ?, ?)
                ");
                $stmt->execute([$transaction_id, $warehouse_id, $to_warehouse_id]);
            }

            logActivity('Buat Transaksi', "Membuat transaksi baru #{$reference_number}");

            $pdo->commit();
            setFlashMessage('success', 'Transaksi berhasil dibuat dan menunggu persetujuan');
            redirect('/transactions');
        } catch (Exception $e) {
            $pdo->rollBack();
            $error = 'Terjadi kesalahan: ' . $e->getMessage();
        }
    }
}

include '../includes/header.php';
?>

<div class="container-fluid py-4">
    <div class="row">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h1 class="h3">Buat Transaksi Baru</h1>
                <a href="index.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Kembali
                </a>
            </div>

            <?php if ($error): ?>
            <div class="alert alert-danger"><?= $error ?></div>
            <?php endif; ?>

            <div class="card shadow">
                <div class="card-body">
                    <form method="POST" class="needs-validation" novalidate>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="type" class="form-label">Tipe Transaksi</label>
                                    <select class="form-select" id="type" name="type" required>
                                        <option value="">Pilih Tipe</option>
                                        <option value="in" <?= (isset($_POST['type']) && $_POST['type'] === 'in') ? 'selected' : '' ?>>
                                            Barang Masuk
                                        </option>
                                        <option value="out" <?= (isset($_POST['type']) && $_POST['type'] === 'out') ? 'selected' : '' ?>>
                                            Barang Keluar
                                        </option>
                                        <option value="transfer" <?= (isset($_POST['type']) && $_POST['type'] === 'transfer') ? 'selected' : '' ?>>
                                            Transfer Antar Gudang
                                        </option>
                                    </select>
                                </div>

                                <div class="mb-3">
                                    <label for="item_id" class="form-label">Barang</label>
                                    <select class="form-select" id="item_id" name="item_id" required>
                                        <option value="">Pilih Barang</option>
                                        <?php foreach ($items as $item): ?>
                                        <option value="<?= $item['id'] ?>"
                                                <?= (isset($_POST['item_id']) && $_POST['item_id'] == $item['id']) ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($item['name']) ?> (<?= htmlspecialchars($item['sku']) ?>)
                                        </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div class="mb-3">
                                    <label for="warehouse_id" class="form-label">Gudang</label>
                                    <select class="form-select" id="warehouse_id" name="warehouse_id" required>
                                        <option value="">Pilih Gudang</option>
                                        <?php foreach ($warehouses as $warehouse): ?>
                                        <option value="<?= $warehouse['id'] ?>"
                                                <?= (isset($_POST['warehouse_id']) && $_POST['warehouse_id'] == $warehouse['id']) ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($warehouse['name']) ?>
                                        </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="quantity" class="form-label">Jumlah</label>
                                    <input type="number" class="form-control" id="quantity" name="quantity" 
                                           min="1" value="<?= htmlspecialchars($_POST['quantity'] ?? '') ?>" required>
                                </div>

                                <div class="mb-3">
                                    <label for="reference_number" class="form-label">Nomor Referensi</label>
                                    <input type="text" class="form-control" id="reference_number" name="reference_number" 
                                           value="<?= htmlspecialchars($_POST['reference_number'] ?? '') ?>" 
                                           placeholder="Kosongkan untuk generate otomatis">
                                </div>

                                <div class="mb-3">
                                    <label for="notes" class="form-label">Catatan</label>
                                    <textarea class="form-control" id="notes" name="notes" rows="3"><?= htmlspecialchars($_POST['notes'] ?? '') ?></textarea>
                                </div>

                                <div class="mb-3 transfer-only" style="display: none;">
                                    <label for="to_warehouse_id" class="form-label">Gudang Tujuan</label>
                                    <select class="form-select" id="to_warehouse_id" name="to_warehouse_id">
                                        <option value="">Pilih Gudang Tujuan</option>
                                        <?php foreach ($warehouses as $warehouse): ?>
                                        <option value="<?= $warehouse['id'] ?>"
                                                <?= (isset($_POST['to_warehouse_id']) && $_POST['to_warehouse_id'] == $warehouse['id']) ? 'selected' : '' ?>>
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

<script>
document.getElementById('type').addEventListener('change', function() {
    const transferOnly = document.querySelectorAll('.transfer-only');
    const toWarehouseSelect = document.getElementById('to_warehouse_id');
    
    if (this.value === 'transfer') {
        transferOnly.forEach(el => el.style.display = 'block');
        toWarehouseSelect.required = true;
    } else {
        transferOnly.forEach(el => el.style.display = 'none');
        toWarehouseSelect.required = false;
    }
});
</script>

<?php include '../includes/footer.php'; ?> 