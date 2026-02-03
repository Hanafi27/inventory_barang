<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

// Redirect jika belum login atau bukan admin
if (!isLoggedIn() || !hasRole(ROLE_ADMIN)) {
    redirect('/auth/login.php');
}

// Ambil data pengguna
try {
    $stmt = $pdo->query("
        SELECT id, username, role, created_at, updated_at 
        FROM users 
        ORDER BY created_at DESC
    ");
    $users = $stmt->fetchAll();
} catch (Exception $e) {
    setFlashMessage('danger', 'Terjadi kesalahan: ' . $e->getMessage());
    $users = [];
}

include '../includes/header.php';
?>

<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 mb-0">Manajemen Pengguna</h1>
        <a href="create.php" class="btn btn-primary">
            <i class="fas fa-plus"></i> Tambah Pengguna
        </a>
    </div>

    <div class="card">
        <div class="card-header">
            <h5 class="card-title mb-0">Daftar Pengguna</h5>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table id="usersTable" class="table table-striped table-bordered">
                    <thead>
                        <tr>
                            <th class="text-center" style="background-color: #e3f2fd; color: #1565c0;">ID</th>
                            <th class="text-center" style="background-color: #e3f2fd; color: #1565c0;">Username</th>
                            <th class="text-center" style="background-color: #e3f2fd; color: #1565c0;">Role</th>
                            <th class="text-center" style="background-color: #e3f2fd; color: #1565c0;">Dibuat</th>
                            <th class="text-center" style="background-color: #e3f2fd; color: #1565c0;">Diperbarui</th>
                            <th class="text-center" style="background-color: #e3f2fd; color: #1565c0;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $user): ?>
                        <tr>
                            <td><?php echo $user['id']; ?></td>
                            <td><?php echo htmlspecialchars($user['username']); ?></td>
                            <td>
                                <span class="badge bg-<?php 
                                    echo $user['role'] === 'admin' ? 'danger' : 
                                        ($user['role'] === 'manager' ? 'warning' : 'info'); 
                                ?>">
                                    <?php echo ucfirst($user['role']); ?>
                                </span>
                            </td>
                            <td><?php echo date('d/m/Y H:i', strtotime($user['created_at'])); ?></td>
                            <td><?php echo date('d/m/Y H:i', strtotime($user['updated_at'])); ?></td>
                            <td>
                                <a href="edit.php?id=<?php echo $user['id']; ?>" class="btn btn-sm btn-warning">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <?php if ($user['id'] != $_SESSION['user_id']): ?>
                                <button type="button" class="btn btn-sm btn-danger" 
                                        onclick="deleteUser(<?php echo $user['id']; ?>, '<?php echo htmlspecialchars($user['username']); ?>')">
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
    $('#usersTable').DataTable({
        "language": {
            "url": "//cdn.datatables.net/plug-ins/1.10.24/i18n/Indonesian.json"
        }
    });
});

function deleteUser(userId, username) {
    if (confirm('Apakah Anda yakin ingin menghapus pengguna "' + username + '"?')) {
        window.location.href = 'delete.php?id=' + userId;
    }
}
</script>

<?php include '../includes/footer.php'; ?> 