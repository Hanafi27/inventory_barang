<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

// Redirect jika belum login
if (!isLoggedIn()) {
    redirect('/auth/login.php');
}

$errors = [];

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

    // Cek nama gudang sudah ada atau belum
    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("SELECT id FROM warehouses WHERE name = ?");
            $stmt->execute([$name]);
            if ($stmt->fetch()) {
                $errors[] = 'Nama gudang sudah digunakan';
            }
        } catch (Exception $e) {
            $errors[] = 'Terjadi kesalahan: ' . $e->getMessage();
        }
    }

    // Simpan gudang baru
    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO warehouses (name, location) 
                VALUES (?, ?)
            ");
            $stmt->execute([$name, $location]);

            logActivity('create_warehouse', "Membuat gudang baru: $name di $location");
            setFlashMessage('success', 'Gudang berhasil ditambahkan');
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
        <h1 class="h3 mb-0">Tambah Gudang</h1>
        <a href="index.php" class="btn btn-secondary">
            <i class="fas fa-arrow-left"></i> Kembali
        </a>
    </div>

    <div class="card">
        <div class="card-header">
            <h5 class="card-title mb-0">Form Tambah Gudang</h5>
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
                                   value="<?php echo htmlspecialchars($_POST['name'] ?? ''); ?>" required>
                        </div>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-12">
                        <div class="mb-3">
                            <label for="location" class="form-label">Lokasi <span class="text-danger">*</span></label>
                            <textarea class="form-control" id="location" name="location" rows="3" required><?php echo htmlspecialchars($_POST['location'] ?? ''); ?></textarea>
                        </div>
                    </div>
                </div>
                <div class="d-flex justify-content-end">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> Simpan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?> 