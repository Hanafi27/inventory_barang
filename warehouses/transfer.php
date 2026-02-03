<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

// Redirect jika belum login
if (!isLoggedIn()) {
    redirect('/auth/login.php');
}

$errors = [];

// Ambil data gudang
try {
    $stmt = $pdo->query("SELECT * FROM warehouses ORDER BY name");
    $warehouses = $stmt->fetchAll();
} catch (Exception $e) {
    setFlashMessage('danger', 'Terjadi kesalahan: ' . $e->getMessage());
    $warehouses = [];
}

// Ambil data barang dengan stok
try {
    $stmt = $pdo->query("
        SELECT i.*, c.name as category_name, 
               GROUP_CONCAT(CONCAT(w.name, ': ', s.quantity) SEPARATOR ', ') as stock_info
        FROM items i
        LEFT JOIN categories c ON i.category_id = c.id
        LEFT JOIN stock s ON i.id = s.item_id
        LEFT JOIN warehouses w ON s.warehouse_id = w.id
        WHERE s.quantity > 0
        GROUP BY i.id
        ORDER BY i.name
    ");
    $items = $stmt->fetchAll();
} catch (Exception $e) {
    setFlashMessage('danger', 'Terjadi kesalahan: ' . $e->getMessage());
    $items = [];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $from_warehouse_id = $_POST['from_warehouse_id'] ?? '';
    $to_warehouse_id = $_POST['to_warehouse_id'] ?? '';
    $item_id = $_POST['item_id'] ?? '';
    $quantity = (int)($_POST['quantity'] ?? 0);
    $notes = trim($_POST['notes'] ?? '');

    // Validasi
    if (empty($from_warehouse_id)) {
        $errors[] = 'Gudang asal harus dipilih';
    }

    if (empty($to_warehouse_id)) {
        $errors[] = 'Gudang tujuan harus dipilih';
    }

    if ($from_warehouse_id === $to_warehouse_id) {
        $errors[] = 'Gudang asal dan tujuan tidak boleh sama';
    }

    if (empty($item_id)) {
        $errors[] = 'Barang harus dipilih';
    }

    if ($quantity <= 0) {
        $errors[] = 'Jumlah harus lebih dari 0';
    }

    // Cek stok tersedia
    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("SELECT quantity FROM stock WHERE item_id = ? AND warehouse_id = ?");
            $stmt->execute([$item_id, $from_warehouse_id]);
            $available_stock = $stmt->fetchColumn();

            if ($available_stock < $quantity) {
                $errors[] = 'Stok tidak mencukupi. Tersedia: ' . $available_stock;
            }
        } catch (Exception $e) {
            $errors[] = 'Terjadi kesalahan: ' . $e->getMessage();
        }
    }

    // Proses transfer
    if (empty($errors)) {
        try {
            $pdo->beginTransaction();

            // Kurangi stok dari gudang asal
            $stmt = $pdo->prepare("
                UPDATE stock SET quantity = quantity - ? 
                WHERE item_id = ? AND warehouse_id = ?
            ");
            $stmt->execute([$quantity, $item_id, $from_warehouse_id]);

            // Tambah stok ke gudang tujuan
            $stmt = $pdo->prepare("
                INSERT INTO stock (item_id, warehouse_id, quantity) 
                VALUES (?, ?, ?) 
                ON DUPLICATE KEY UPDATE quantity = quantity + ?
            ");
            $stmt->execute([$item_id, $to_warehouse_id, $quantity, $quantity]);

            // Catat transaksi
            $reference_number = 'TRF-' . date('YmdHis');
            $stmt = $pdo->prepare("
                INSERT INTO transactions (type, item_id, warehouse_id, quantity, reference_number, notes, created_by, status)
                VALUES ('transfer', ?, ?, ?, ?, ?, ?, 'approved')
            ");
            $stmt->execute([$item_id, $to_warehouse_id, $quantity, $reference_number, $notes, $_SESSION['user_id']]);

            $transaction_id = $pdo->lastInsertId();

            // Catat detail transfer
            $stmt = $pdo->prepare("
                INSERT INTO transfer_items (transaction_id, from_warehouse_id, to_warehouse_id)
                VALUES (?, ?, ?)
            ");
            $stmt->execute([$transaction_id, $from_warehouse_id, $to_warehouse_id]);

            $pdo->commit();

            // Ambil nama barang dan gudang untuk log
            $stmt = $pdo->prepare("SELECT name FROM items WHERE id = ?");
            $stmt->execute([$item_id]);
            $item_name = $stmt->fetchColumn();

            $stmt = $pdo->prepare("SELECT name FROM warehouses WHERE id = ?");
            $stmt->execute([$from_warehouse_id]);
            $from_warehouse_name = $stmt->fetchColumn();

            $stmt = $pdo->prepare("SELECT name FROM warehouses WHERE id = ?");
            $stmt->execute([$to_warehouse_id]);
            $to_warehouse_name = $stmt->fetchColumn();

            logActivity('transfer_stock', "Transfer $quantity $item_name dari $from_warehouse_name ke $to_warehouse_name");
            setFlashMessage('success', 'Transfer berhasil dilakukan');
            redirect('/warehouses');
        } catch (Exception $e) {
            $pdo->rollBack();
            $errors[] = 'Terjadi kesalahan: ' . $e->getMessage();
        }
    }
}

include '../includes/header.php';
?>

<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 mb-0">Transfer Antar Gudang</h1>
        <a href="index.php" class="btn btn-secondary">
            <i class="fas fa-arrow-left"></i> Kembali
        </a>
    </div>

    <div class="card">
        <div class="card-header">
            <h5 class="card-title mb-0">Form Transfer Barang</h5>
        </div>
        <div class="card-body">
            <?php if (!empty($errors)): ?>
                <div class="alert alert-danger">
                    <ul class="mb-0">
                        <?php foreach ($errors as $error): ?>
                            <li><?php echo htmlspecialchars($error); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form method="POST">
                <div class="row">
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label for="from_warehouse_id" class="form-label">Gudang Asal <span class="text-danger">*</span></label>
                            <select class="form-select" id="from_warehouse_id" name="from_warehouse_id" required>
                                <option value="">Pilih Gudang Asal</option>
                                <?php foreach ($warehouses as $warehouse): ?>
                                <option value="<?php echo $warehouse['id']; ?>" 
                                        <?php echo ($_POST['from_warehouse_id'] ?? '') == $warehouse['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($warehouse['name']); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label for="to_warehouse_id" class="form-label">Gudang Tujuan <span class="text-danger">*</span></label>
                            <select class="form-select" id="to_warehouse_id" name="to_warehouse_id" required>
                                <option value="">Pilih Gudang Tujuan</option>
                                <?php foreach ($warehouses as $warehouse): ?>
                                <option value="<?php echo $warehouse['id']; ?>" 
                                        <?php echo ($_POST['to_warehouse_id'] ?? '') == $warehouse['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($warehouse['name']); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label for="item_id" class="form-label">Barang <span class="text-danger">*</span></label>
                            <select class="form-select" id="item_id" name="item_id" required>
                                <option value="">Pilih Barang</option>
                                <?php foreach ($items as $item): ?>
                                <option value="<?php echo $item['id']; ?>" 
                                        <?php echo ($_POST['item_id'] ?? '') == $item['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($item['name']); ?> 
                                    (<?php echo htmlspecialchars($item['stock_info']); ?>)
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label for="quantity" class="form-label">Jumlah <span class="text-danger">*</span></label>
                            <input type="number" class="form-control" id="quantity" name="quantity" 
                                   value="<?php echo htmlspecialchars($_POST['quantity'] ?? ''); ?>" min="1" required>
                        </div>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-12">
                        <div class="mb-3">
                            <label for="notes" class="form-label">Catatan</label>
                            <textarea class="form-control" id="notes" name="notes" rows="3"><?php echo htmlspecialchars($_POST['notes'] ?? ''); ?></textarea>
                        </div>
                    </div>
                </div>
                <div class="d-flex justify-content-end">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-exchange-alt"></i> Proses Transfer
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?> 