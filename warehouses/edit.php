<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

// Redirect jika belum login
if (!isLoggedIn()) {
    redirect('/auth/login.php');
}

$warehouse_id = $_GET['id'] ?? 0;
$errors = [];

// Ambil data gudang
try {
    $stmt = $pdo->prepare("SELECT * FROM warehouses WHERE id = ?");
    $stmt->execute([$warehouse_id]);
    $warehouse = $stmt->fetch();
    
    if (!$warehouse) {
        setFlashMessage('danger', 'Gudang tidak ditemukan');
        redirect('/warehouses');
    }
} catch (Exception $e) {
    setFlashMessage('danger', 'Terjadi kesalahan: ' . $e->getMessage());
    redirect('/warehouses');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $location = trim($_POST['location'] ?? '');

    // Validasi
    if (empty($name)) {
        $errors[] = 'Nama gudang harus diisi';
    } elseif (strlen($name) < 2) {
        $errors[] = 'Nama gudang minimal 2 karakter';
    }

    if (empty($location)) {
        $errors[] = 'Lokasi gudang harus diisi';
    }

    // Cek nama gudang sudah ada atau belum (kecuali gudang yang sedang diedit)
    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("SELECT id FROM warehouses WHERE name = ? AND id != ?");
            $stmt->execute([$name, $warehouse_id]);
            if ($stmt->fetch()) {
                $errors[] = 'Nama gudang sudah digunakan';
            }
        } catch (Exception $e) {
            $errors[] = 'Terjadi kesalahan: ' . $e->getMessage();
        }
    }

    // Update gudang
    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("
                UPDATE warehouses SET name = ?, location = ? 
                WHERE id = ?
            ");
            $stmt->execute([$name, $location, $warehouse_id]);

            logActivity('update_warehouse', "Mengupdate gudang: $name");
            setFlashMessage('success', 'Gudang berhasil diperbarui');
            redirect('/warehouses');
        } catch (Exception $e) {
            $errors[] = 'Terjadi kesalahan: ' . $e->getMessage();
        }
    }
}

include '../includes/header.php';
?>

<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 mb-0">Edit Gudang</h1>
        <a href="index.php" class="btn btn-secondary">
            <i class="fas fa-arrow-left"></i> Kembali
        </a>
    </div>

    <div class="card">
        <div class="card-header">
            <h5 class="card-title mb-0">Form Edit Gudang</h5>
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
                            <label for="name" class="form-label">Nama Gudang <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="name" name="name" 
                                   value="<?php echo htmlspecialchars($_POST['name'] ?? $warehouse['name']); ?>" required>
                        </div>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-12">
                        <div class="mb-3">
                            <label for="location" class="form-label">Lokasi <span class="text-danger">*</span></label>
                            <textarea class="form-control" id="location" name="location" rows="3" required><?php echo htmlspecialchars($_POST['location'] ?? $warehouse['location']); ?></textarea>
                        </div>
                    </div>
                </div>
                <div class="d-flex justify-content-end">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?> 