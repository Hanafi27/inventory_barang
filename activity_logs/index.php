<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

// Redirect jika belum login
if (!isLoggedIn()) {
    redirect('/auth/login.php');
}

// Cek akses
if (!hasRole(ROLE_ADMIN) && !hasRole(ROLE_MANAGER)) {
    setFlashMessage('danger', 'Anda tidak memiliki akses ke halaman ini!');
    redirect('/dashboard');
}

// Ambil data aktivitas
$search = $_GET['search'] ?? '';
$user_id = $_GET['user_id'] ?? '';
$date_from = $_GET['date_from'] ?? '';
$date_to = $_GET['date_to'] ?? '';

$query = "
    SELECT al.*, u.username
    FROM activity_logs al
    JOIN users u ON al.user_id = u.id
    WHERE 1=1
";

$params = [];

if ($search) {
    $query .= " AND (al.action LIKE ? OR al.description LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if ($user_id) {
    $query .= " AND al.user_id = ?";
    $params[] = $user_id;
}

if ($date_from) {
    $query .= " AND DATE(al.created_at) >= ?";
    $params[] = $date_from;
}

if ($date_to) {
    $query .= " AND DATE(al.created_at) <= ?";
    $params[] = $date_to;
}

$query .= " ORDER BY al.created_at DESC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$logs = $stmt->fetchAll();

// Ambil data user untuk filter
$stmt = $pdo->query("SELECT * FROM users ORDER BY username ASC");
$users = $stmt->fetchAll();

include '../includes/header.php';
?>

<div class="container-fluid py-4">
    <div class="row">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h1 class="h3">Riwayat Aktivitas</h1>
                    <p class="text-muted mb-0">
                        Total: <?= count($logs) ?> aktivitas
                        <?php if (hasRole(ROLE_ADMIN)): ?>
                        | <span class="badge bg-danger">Admin</span>
                        <?php elseif (hasRole(ROLE_MANAGER)): ?>
                        | <span class="badge bg-warning">Manager</span>
                        <?php endif; ?>
                    </p>
                    <?php if (hasRole(ROLE_MANAGER)): ?>
                    <p class="text-info mb-0"><small><i class="fas fa-info-circle"></i> Anda dapat melihat riwayat aktivitas. Hanya Admin yang dapat menghapus data.</small></p>
                    <?php endif; ?>
                </div>
                <?php if (hasRole(ROLE_ADMIN)): ?>
                <div class="d-flex gap-2">
                    <a href="export_excel.php?search=<?= urlencode($search) ?>&user_id=<?= $user_id ?>&date_from=<?= $date_from ?>&date_to=<?= $date_to ?>" class="btn btn-success">
                        <i class="fas fa-file-excel"></i> Export CSV
                    </a>
                    <button type="button" class="btn btn-warning" onclick="confirmDeleteOld()">
                        <i class="fas fa-clock"></i> Hapus Riwayat Lama
                    </button>
                    <button type="button" class="btn btn-danger" onclick="confirmDeleteAll()">
                        <i class="fas fa-trash"></i> Hapus Semua
                    </button>
                </div>
                <?php elseif (hasRole(ROLE_MANAGER)): ?>
                <div class="d-flex gap-2">
                    <a href="export_excel.php?search=<?= urlencode($search) ?>&user_id=<?= $user_id ?>&date_from=<?= $date_from ?>&date_to=<?= $date_to ?>" class="btn btn-success">
                        <i class="fas fa-file-excel"></i> Export CSV
                    </a>
                </div>
                <?php endif; ?>
            </div>

            <!-- Filter -->
            <div class="card mb-4">
                <div class="card-header">
                    <h6 class="mb-0">
                        <i class="fas fa-filter"></i> Filter Data
                        <?php if (hasRole(ROLE_ADMIN)): ?>
                        <span class="badge bg-danger ms-2">Admin - Akses Penuh</span>
                        <?php elseif (hasRole(ROLE_MANAGER)): ?>
                        <span class="badge bg-warning ms-2">Manager - Akses Terbatas</span>
                        <?php endif; ?>
                    </h6>
                </div>
                <div class="card-body">
                    <form method="GET" class="row g-3">
                        <div class="col-md-3">
                            <label for="search" class="form-label">Cari</label>
                            <input type="text" class="form-control" id="search" name="search" 
                                   value="<?= htmlspecialchars($search) ?>" placeholder="Cari aktivitas...">
                        </div>
                        <div class="col-md-3">
                            <label for="user_id" class="form-label">User</label>
                            <select class="form-select" id="user_id" name="user_id">
                                <option value="">Semua User</option>
                                <?php foreach ($users as $user): ?>
                                <option value="<?= $user['id'] ?>"
                                        <?= $user_id == $user['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($user['username']) ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label for="date_from" class="form-label">Dari Tanggal</label>
                            <input type="date" class="form-control" id="date_from" name="date_from" 
                                   value="<?= htmlspecialchars($date_from) ?>">
                        </div>
                        <div class="col-md-2">
                            <label for="date_to" class="form-label">Sampai Tanggal</label>
                            <input type="date" class="form-control" id="date_to" name="date_to" 
                                   value="<?= htmlspecialchars($date_to) ?>">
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

            <!-- Tabel Aktivitas -->
            <div class="card shadow">
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-bordered" id="activityLogsTable">
                            <thead>
                                <tr>
                                    <th class="text-center" style="background-color: #e3f2fd; color: #1565c0;">Tanggal</th>
                                    <th class="text-center" style="background-color: #e3f2fd; color: #1565c0;">User</th>
                                    <th class="text-center" style="background-color: #e3f2fd; color: #1565c0;">Aktivitas</th>
                                    <th class="text-center" style="background-color: #e3f2fd; color: #1565c0;">Detail</th>
                                    <?php if (hasRole(ROLE_ADMIN)): ?>
                                    <th class="text-center" style="background-color: #e3f2fd; color: #1565c0;">Aksi</th>
                                    <?php endif; ?>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($logs as $log): ?>
                                <tr>
                                    <td><?= date('d/m/Y H:i:s', strtotime($log['created_at'])) ?></td>
                                    <td><?= htmlspecialchars($log['username']) ?></td>
                                    <td>
                                        <span class="badge bg-info"><?= htmlspecialchars($log['action']) ?></span>
                                    </td>
                                    <td><?= htmlspecialchars($log['description']) ?></td>
                                    <?php if (hasRole(ROLE_ADMIN)): ?>
                                    <td>
                                        <button type="button" class="btn btn-sm btn-danger" 
                                                onclick="confirmDelete(<?= $log['id'] ?>)">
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

            <!-- Informasi Akses -->
            <?php if (hasRole(ROLE_MANAGER)): ?>
            <div class="alert alert-info">
                <h6><i class="fas fa-info-circle"></i> Informasi Akses Manager</h6>
                <ul class="mb-0">
                    <li>Anda dapat melihat semua riwayat aktivitas</li>
                    <li>Anda dapat menggunakan filter untuk mencari data</li>
                    <li>Anda dapat export data ke CSV</li>
                    <li>Hanya Admin yang dapat menghapus data</li>
                </ul>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
$(document).ready(function() {
    $('#activityLogsTable').DataTable({
        "language": {
            "url": "//cdn.datatables.net/plug-ins/1.10.24/i18n/Indonesian.json"
        },
        "order": [[0, "desc"]], // Sort by date descending
        "pageLength": 25
    });
});

// Konfirmasi hapus
function confirmDelete(id) {
    if (confirm('Apakah Anda yakin ingin menghapus riwayat aktivitas ini?')) {
        window.location.href = `delete.php?id=${id}`;
    }
}

// Konfirmasi hapus semua
function confirmDeleteAll() {
    if (confirm('PERHATIAN! Anda akan menghapus SEMUA riwayat aktivitas. Tindakan ini tidak dapat dibatalkan. Apakah Anda yakin?')) {
        if (confirm('Konfirmasi sekali lagi: Anda yakin ingin menghapus semua riwayat aktivitas?')) {
            window.location.href = 'delete_all.php';
        }
    }
}

// Konfirmasi hapus riwayat lama
function confirmDeleteOld() {
    if (confirm('Anda akan menghapus riwayat aktivitas yang lebih dari 30 hari. Apakah Anda yakin?')) {
        window.location.href = 'delete_old.php';
    }
}
</script>

<?php include '../includes/footer.php'; ?> 