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

// Ambil ID transaksi
$id = $_GET['id'] ?? 0;

// Cek apakah transaksi ada dan masih pending
$stmt = $pdo->prepare("
    SELECT t.*, i.name as item_name, w.name as warehouse_name
    FROM transactions t
    JOIN items i ON t.item_id = i.id
    JOIN warehouses w ON t.warehouse_id = w.id
    WHERE t.id = ? AND t.status = 'pending'
");
$stmt->execute([$id]);
$transaction = $stmt->fetch();

if (!$transaction) {
    setFlashMessage('danger', 'Transaksi tidak ditemukan atau sudah diproses!');
    redirect('/transactions');
}

try {
    $pdo->beginTransaction();

    // Update status transaksi
    $stmt = $pdo->prepare("
        UPDATE transactions 
        SET status = 'approved', approved_by = ?
        WHERE id = ?
    ");
    $stmt->execute([$_SESSION['user_id'], $id]);

    // Update stok berdasarkan tipe transaksi
    if ($transaction['type'] === 'in') {
        // Barang masuk - tambah stok
        $stmt = $pdo->prepare("
            INSERT INTO stock (item_id, warehouse_id, quantity)
            VALUES (?, ?, ?)
            ON DUPLICATE KEY UPDATE quantity = quantity + ?
        ");
        $stmt->execute([
            $transaction['item_id'], 
            $transaction['warehouse_id'], 
            $transaction['quantity'],
            $transaction['quantity']
        ]);
        
    } elseif ($transaction['type'] === 'out') {
        // Barang keluar - kurangi stok
        // Cek stok tersedia
        $stmt = $pdo->prepare("
            SELECT quantity FROM stock 
            WHERE item_id = ? AND warehouse_id = ?
        ");
        $stmt->execute([$transaction['item_id'], $transaction['warehouse_id']]);
        $currentStock = $stmt->fetchColumn();
        
        if ($currentStock < $transaction['quantity']) {
            throw new Exception("Stok tidak mencukupi. Tersedia: $currentStock, Dibutuhkan: {$transaction['quantity']}");
        }
        
        $stmt = $pdo->prepare("
            UPDATE stock 
            SET quantity = quantity - ?
            WHERE item_id = ? AND warehouse_id = ?
        ");
        $stmt->execute([$transaction['quantity'], $transaction['item_id'], $transaction['warehouse_id']]);
        
    } elseif ($transaction['type'] === 'transfer') {
        // Transfer antar gudang
        // Ambil detail transfer
        $stmt = $pdo->prepare("
            SELECT from_warehouse_id, to_warehouse_id 
            FROM transfer_items 
            WHERE transaction_id = ?
        ");
        $stmt->execute([$id]);
        $transferDetail = $stmt->fetch();
        
        if (!$transferDetail) {
            throw new Exception("Detail transfer tidak ditemukan");
        }
        
        // Cek stok di gudang asal
        $stmt = $pdo->prepare("
            SELECT quantity FROM stock 
            WHERE item_id = ? AND warehouse_id = ?
        ");
        $stmt->execute([$transaction['item_id'], $transferDetail['from_warehouse_id']]);
        $currentStock = $stmt->fetchColumn();
        
        if ($currentStock < $transaction['quantity']) {
            throw new Exception("Stok tidak mencukupi di gudang asal. Tersedia: $currentStock, Dibutuhkan: {$transaction['quantity']}");
        }
        
        // Kurangi stok dari gudang asal
        $stmt = $pdo->prepare("
            UPDATE stock 
            SET quantity = quantity - ?
            WHERE item_id = ? AND warehouse_id = ?
        ");
        $stmt->execute([$transaction['quantity'], $transaction['item_id'], $transferDetail['from_warehouse_id']]);

        // Tambah stok ke gudang tujuan
        $stmt = $pdo->prepare("
            INSERT INTO stock (item_id, warehouse_id, quantity)
            VALUES (?, ?, ?)
            ON DUPLICATE KEY UPDATE quantity = quantity + ?
        ");
        $stmt->execute([
            $transaction['item_id'], 
            $transferDetail['to_warehouse_id'], 
            $transaction['quantity'],
            $transaction['quantity']
        ]);
    }

    logActivity('approve_transaction', "Menyetujui transaksi #{$transaction['reference_number']} - {$transaction['item_name']}");

    $pdo->commit();
    setFlashMessage('success', 'Transaksi berhasil disetujui');
} catch (Exception $e) {
    $pdo->rollBack();
    setFlashMessage('danger', 'Terjadi kesalahan: ' . $e->getMessage());
}

redirect('/transactions'); 