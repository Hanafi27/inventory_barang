<?php
require_once '../config/config.php';
require_once '../config/database.php';

// Redirect jika belum login
if (!isLoggedIn()) {
    redirect('/auth/login.php');
}

$user_id = $_SESSION['user_id'];
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

if (!$user) {
    setFlashMessage('danger', 'User tidak ditemukan!');
    redirect('/dashboard');
}

include '../includes/header.php';
?>
<div class="container py-4">
    <div class="row justify-content-center">
        <div class="col-md-6">
            <div class="card shadow">
                <div class="card-header bg-primary text-white">
                    <h4 class="mb-0"><i class="fas fa-user"></i> Profil Saya</h4>
                </div>
                <div class="card-body">
                    <dl class="row mb-0">
                        <dt class="col-sm-4">Username</dt>
                        <dd class="col-sm-8"><?= htmlspecialchars($user['username']) ?></dd>
                        <dt class="col-sm-4">Role</dt>
                        <dd class="col-sm-8"><span class="badge bg-info text-dark text-capitalize"><?= htmlspecialchars($user['role']) ?></span></dd>
                        <dt class="col-sm-4">Dibuat</dt>
                        <dd class="col-sm-8"><?= date('d/m/Y H:i', strtotime($user['created_at'])) ?></dd>
                        <dt class="col-sm-4">Diperbarui</dt>
                        <dd class="col-sm-8"><?= date('d/m/Y H:i', strtotime($user['updated_at'])) ?></dd>
                    </dl>
                </div>
                <div class="card-footer text-end">
                    <a href="edit.php?id=<?= $user['id'] ?>" class="btn btn-warning"><i class="fas fa-edit"></i> Edit Profil</a>
                </div>
            </div>
        </div>
    </div>
</div>
<?php include '../includes/footer.php'; ?> 