<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

// Redirect jika belum login
if (!isLoggedIn()) {
    redirect('/auth/login.php');
}

// Cek akses
if (!hasRole(ROLE_ADMIN) && !hasRole(ROLE_MANAGER) && !hasRole(ROLE_STAFF)) {
    setFlashMessage('danger', 'Anda tidak memiliki akses ke halaman ini!');
    redirect('/dashboard');
}

// Ambil data transaksi
$search = $_GET['search'] ?? '';
$type = $_GET['type'] ?? '';
$status = $_GET['status'] ?? '';
$warehouse_id = $_GET['warehouse_id'] ?? '';

$query = "
    SELECT t.*, i.name as item_name, i.sku, 
           w.name as warehouse_name,
           u1.username as created_by_username,
           u2.username as approved_by_username
    FROM transactions t
    JOIN items i ON t.item_id = i.id
    JOIN warehouses w ON t.warehouse_id = w.id
    JOIN users u1 ON t.created_by = u1.id
    LEFT JOIN users u2 ON t.approved_by = u2.id
    WHERE 1=1
";

$params = [];

if ($search) {
    $query .= " AND (i.name LIKE ? OR i.sku LIKE ? OR t.reference_number LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if ($type) {
    $query .= " AND t.type = ?";
    $params[] = $type;
}

if ($status) {
    $query .= " AND t.status = ?";
    $params[] = $status;
}

if ($warehouse_id) {
    $query .= " AND t.warehouse_id = ?";
    $params[] = $warehouse_id;
}

// Filter berdasarkan role
if (hasRole(ROLE_STAFF)) {
    $query .= " AND t.created_by = ?";
    $params[] = $_SESSION['user_id'];
}

$query .= " ORDER BY t.created_at DESC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$transactions = $stmt->fetchAll();

// Ambil data gudang untuk filter
$stmt = $pdo->query("SELECT * FROM warehouses ORDER BY name ASC");
$warehouses = $stmt->fetchAll();

include '../includes/header.php';
?>

<div class="container-fluid py-4">
    <div class="row">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h1 class="h3">Transaksi</h1>
                <?php if (hasRole(ROLE_ADMIN) || hasRole(ROLE_STAFF)): ?>
                <a href="create.php" class="btn btn-primary">
                    <i class="fas fa-plus"></i> Transaksi Baru
                </a>
                <?php endif; ?>
            </div>

            <!-- Filter -->
            <div class="card mb-4">
                <div class="card-body">
                    <form method="GET" class="row g-3">
                        <div class="col-md-3">
                            <label for="search" class="form-label">Cari</label>
                            <input type="text" class="form-control" id="search" name="search" 
                                   value="<?= htmlspecialchars($search) ?>" placeholder="Cari barang...">
                        </div>
                        <div class="col-md-2">
                            <label for="type" class="form-label">Tipe</label>
                            <select class="form-select" id="type" name="type">
                                <option value="">Semua Tipe</option>
                                <option value="in" <?= $type === 'in' ? 'selected' : '' ?>>Barang Masuk</option>
                                <option value="out" <?= $type === 'out' ? 'selected' : '' ?>>Barang Keluar</option>
                                <option value="transfer" <?= $type === 'transfer' ? 'selected' : '' ?>>Transfer</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label for="status" class="form-label">Status</label>
                            <select class="form-select" id="status" name="status">
                                <option value="">Semua Status</option>
                                <option value="pending" <?= $status === 'pending' ? 'selected' : '' ?>>Pending</option>
                                <option value="approved" <?= $status === 'approved' ? 'selected' : '' ?>>Disetujui</option>
                                <option value="rejected" <?= $status === 'rejected' ? 'selected' : '' ?>>Ditolak</option>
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

            <!-- Tabel Transaksi -->
            <div class="card shadow">
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-bordered" id="transactionsTable">
                            <thead>
                                <tr>
                                    <th class="text-center" style="background-color: #e3f2fd; color: #1565c0;">Tanggal</th>
                                    <th class="text-center" style="background-color: #e3f2fd; color: #1565c0;">No. Referensi</th>
                                    <th class="text-center" style="background-color: #e3f2fd; color: #1565c0;">Barang</th>
                                    <th class="text-center" style="background-color: #e3f2fd; color: #1565c0;">Tipe</th>
                                    <th class="text-center" style="background-color: #e3f2fd; color: #1565c0;">Gudang</th>
                                    <th class="text-center" style="background-color: #e3f2fd; color: #1565c0;">Jumlah</th>
                                    <th class="text-center" style="background-color: #e3f2fd; color: #1565c0;">Status</th>
                                    <th class="text-center" style="background-color: #e3f2fd; color: #1565c0;">Dibuat Oleh</th>
                                    <th class="text-center" style="background-color: #e3f2fd; color: #1565c0;">Disetujui Oleh</th>
                                    <?php if (hasRole(ROLE_ADMIN) || hasRole(ROLE_MANAGER)): ?>
                                    <th class="text-center" style="background-color: #e3f2fd; color: #1565c0;">Aksi</th>
                                    <?php endif; ?>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($transactions as $transaction): ?>
                                <tr>
                                    <td><?= date('d/m/Y H:i', strtotime($transaction['created_at'])) ?></td>
                                    <td><?= htmlspecialchars($transaction['reference_number']) ?></td>
                                    <td>
                                        <?= htmlspecialchars($transaction['item_name']) ?>
                                        <br>
                                        <small class="text-muted"><?= htmlspecialchars($transaction['sku']) ?></small>
                                    </td>
                                    <td>
                                        <span class="badge bg-<?= $transaction['type'] === 'in' ? 'success' : ($transaction['type'] === 'out' ? 'danger' : 'info') ?>">
                                            <?= $transaction['type'] === 'in' ? 'Masuk' : ($transaction['type'] === 'out' ? 'Keluar' : 'Transfer') ?>
                                        </span>
                                    </td>
                                    <td><?= htmlspecialchars($transaction['warehouse_name']) ?></td>
                                    <td><?= number_format($transaction['quantity']) ?></td>
                                    <td>
                                        <span class="badge bg-<?= $transaction['status'] === 'approved' ? 'success' : ($transaction['status'] === 'rejected' ? 'danger' : 'warning') ?>">
                                            <?= $transaction['status'] === 'approved' ? 'Disetujui' : ($transaction['status'] === 'rejected' ? 'Ditolak' : 'Pending') ?>
                                        </span>
                                    </td>
                                    <td><?= htmlspecialchars($transaction['created_by_username']) ?></td>
                                    <td><?= $transaction['approved_by_username'] ? htmlspecialchars($transaction['approved_by_username']) : '-' ?></td>
                                    <?php if (hasRole(ROLE_ADMIN) || hasRole(ROLE_MANAGER)): ?>
                                    <td>
                                        <?php if ($transaction['status'] === 'pending'): ?>
                                        <button type="button" class="btn btn-sm btn-success" 
                                                onclick="approveTransaction(<?= $transaction['id'] ?>)">
                                            <i class="fas fa-check"></i>
                                        </button>
                                        <button type="button" class="btn btn-sm btn-danger" 
                                                onclick="rejectTransaction(<?= $transaction['id'] ?>)">
                                            <i class="fas fa-times"></i>
                                        </button>
                                        <?php endif; ?>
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

<?php if (hasRole(ROLE_ADMIN) || hasRole(ROLE_MANAGER)): ?>
<script>
function approveTransaction(id) {
    if (confirm('Apakah Anda yakin ingin menyetujui transaksi ini?')) {
        window.location.href = `approve.php?id=${id}`;
    }
}

function rejectTransaction(id) {
    if (confirm('Apakah Anda yakin ingin menolak transaksi ini?')) {
        window.location.href = `reject.php?id=${id}`;
    }
}
</script>
<?php endif; ?>

<?php include '../includes/footer.php'; ?>