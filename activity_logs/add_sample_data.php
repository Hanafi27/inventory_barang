<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

// Hanya untuk development/testing
// Hapus file ini setelah digunakan

try {
    // Ambil user admin
    $stmt = $pdo->prepare("SELECT id FROM users WHERE username = 'admin' LIMIT 1");
    $stmt->execute();
    $admin = $stmt->fetch();
    
    if ($admin) {
        // Insert sample activity logs
        $sampleActivities = [
            ['login', 'User admin berhasil login ke sistem'],
            ['create_category', 'Membuat kategori baru: Elektronik'],
            ['create_warehouse', 'Membuat gudang baru: Gudang Utama di Jakarta'],
            ['create_item', 'Membuat barang baru: Laptop ASUS dengan SKU LAP001'],
            ['stock_in', 'Stok masuk: 10 unit Laptop ASUS ke Gudang Utama'],
            ['stock_out', 'Stok keluar: 2 unit Laptop ASUS dari Gudang Utama'],
            ['transfer_stock', 'Transfer 5 unit Laptop ASUS dari Gudang Utama ke Gudang Cabang'],
            ['update_item', 'Mengupdate informasi barang: Laptop ASUS'],
            ['delete_category', 'Menghapus kategori: Kategori Lama'],
            ['system_backup', 'Melakukan backup database sistem'],
            ['user_management', 'Mengelola pengguna: Menambah user baru'],
            ['report_generation', 'Membuat laporan stok bulanan'],
            ['inventory_check', 'Melakukan pengecekan inventori gudang'],
            ['settings_update', 'Mengupdate pengaturan sistem'],
            ['data_export', 'Mengekspor data barang ke Excel']
        ];
        
        foreach ($sampleActivities as $activity) {
            $stmt = $pdo->prepare("
                INSERT INTO activity_logs (user_id, action, description, created_at)
                VALUES (?, ?, ?, DATE_SUB(NOW(), INTERVAL FLOOR(RAND() * 30) DAY))
            ");
            $stmt->execute([$admin['id'], $activity[0], $activity[1]]);
        }
        
        echo "Sample activity data berhasil ditambahkan!";
    } else {
        echo "User admin tidak ditemukan!";
    }
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?> 