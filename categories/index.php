<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

// Redirect jika belum login
if (!isLoggedIn()) {
    redirect('/auth/login.php');
}

// Ambil data kategori
try {
    $stmt = $pdo->query("
        SELECT c.*, COUNT(i.id) as item_count 
        FROM categories c 
        LEFT JOIN items i ON c.id = i.category_id 
        GROUP BY c.id 
        ORDER BY c.name ASC
    ");
    $categories = $stmt->fetchAll();
} catch (Exception $e) {
    setFlashMessage('danger', 'Terjadi kesalahan: ' . $e->getMessage());
    $categories = [];
}

include '../includes/header.php';
?>

<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 mb-0">Manajemen Kategori Barang</h1>
        <a href="create.php" class="btn btn-primary">
            <i class="fas fa-plus"></i> Tambah Kategori
        </a>
    </div>

    <div class="card">
        <div class="card-header">
            <h5 class="card-title mb-0">Daftar Kategori</h5>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table id="categoriesTable" class="table table-striped table-bordered">
                    <thead>
                        <tr>
                            <th class="text-center" style="background-color: #e3f2fd; color: #1565c0;">No</th>
                            <th class="text-center" style="background-color: #e3f2fd; color: #1565c0;">Nama Kategori</th>
                            <th class="text-center" style="background-color: #e3f2fd; color: #1565c0;">Deskripsi</th>
                            <th class="text-center" style="background-color: #e3f2fd; color: #1565c0;">Jumlah Barang</th>
                            <th class="text-center" style="background-color: #e3f2fd; color: #1565c0;">Dibuat</th>
                            <th class="text-center" style="background-color: #e3f2fd; color: #1565c0;">Diperbarui</th>
                            <th class="text-center" style="background-color: #e3f2fd; color: #1565c0;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $no=1; foreach ($categories as $category): ?>
                        <tr>
                            <td class="text-center"><?= $no++ ?></td>
                            <td><?php echo htmlspecialchars($category['name']); ?></td>
                            <td><?php echo htmlspecialchars($category['description'] ?? '-'); ?></td>
                            <td>
                                <span class="badge bg-info"><?php echo $category['item_count']; ?></span>
                            </td>
                            <td><?php echo date('d/m/Y H:i', strtotime($category['created_at'])); ?></td>
                            <td><?php echo date('d/m/Y H:i', strtotime($category['updated_at'])); ?></td>
                            <td>
                                <a href="edit.php?id=<?php echo $category['id']; ?>" class="btn btn-sm btn-warning">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <?php if ($category['item_count'] == 0): ?>
                                <button type="button" class="btn btn-sm btn-danger" 
                                        onclick="deleteCategory(<?php echo $category['id']; ?>, '<?php echo htmlspecialchars($category['name']); ?>')">
                                    <i class="fas fa-trash"></i>
                                </button>
                                <?php else: ?>
                                <button type="button" class="btn btn-sm btn-secondary" disabled title="Kategori masih digunakan">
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
    $('#categoriesTable').DataTable({
        "language": {
            "url": "//cdn.datatables.net/plug-ins/1.10.24/i18n/Indonesian.json"
        }
    });
});

function deleteCategory(categoryId, categoryName) {
    if (confirm('Apakah Anda yakin ingin menghapus kategori "' + categoryName + '"?')) {
        window.location.href = 'delete.php?id=' + categoryId;
    }
}
</script>

<?php include '../includes/footer.php'; ?> 