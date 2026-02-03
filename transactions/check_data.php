<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

// Hanya untuk debugging - hapus setelah digunakan

echo "<h2>Pengecekan Data Transaksi dan Stok</h2>";

try {
    // Cek transaksi yang pending
    echo "<h3>Transaksi Pending:</h3>";
    $stmt = $pdo->query("
        SELECT t.*, i.name as item_name, w.name as warehouse_name
        FROM transactions t
        LEFT JOIN items i ON t.item_id = i.id
        LEFT JOIN warehouses w ON t.warehouse_id = w.id
        WHERE t.status = 'pending'
        ORDER BY t.created_at DESC
    ");
    $pendingTransactions = $stmt->fetchAll();
    
    if (empty($pendingTransactions)) {
        echo "<p>Tidak ada transaksi pending</p>";
    } else {
        echo "<table border='1' style='border-collapse: collapse;'>";
        echo "<tr><th>ID</th><th>Reference</th><th>Item</th><th>Warehouse</th><th>Type</th><th>Quantity</th><th>Status</th></tr>";
        foreach ($pendingTransactions as $t) {
            echo "<tr>";
            echo "<td>{$t['id']}</td>";
            echo "<td>{$t['reference_number']}</td>";
            echo "<td>" . ($t['item_name'] ?? 'Item tidak ditemukan') . "</td>";
            echo "<td>" . ($t['warehouse_name'] ?? 'Warehouse tidak ditemukan') . "</td>";
            echo "<td>{$t['type']}</td>";
            echo "<td>{$t['quantity']}</td>";
            echo "<td>{$t['status']}</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
    
    // Cek stok yang ada
    echo "<h3>Data Stok:</h3>";
    $stmt = $pdo->query("
        SELECT s.*, i.name as item_name, w.name as warehouse_name
        FROM stock s
        LEFT JOIN items i ON s.item_id = i.id
        LEFT JOIN warehouses w ON s.warehouse_id = w.id
        ORDER BY s.item_id, s.warehouse_id
    ");
    $stocks = $stmt->fetchAll();
    
    if (empty($stocks)) {
        echo "<p>Tidak ada data stok</p>";
    } else {
        echo "<table border='1' style='border-collapse: collapse;'>";
        echo "<tr><th>Item</th><th>Warehouse</th><th>Quantity</th></tr>";
        foreach ($stocks as $s) {
            echo "<tr>";
            echo "<td>" . ($s['item_name'] ?? 'Item tidak ditemukan') . "</td>";
            echo "<td>" . ($s['warehouse_name'] ?? 'Warehouse tidak ditemukan') . "</td>";
            echo "<td>{$s['quantity']}</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
    
    // Cek items yang ada
    echo "<h3>Data Items:</h3>";
    $stmt = $pdo->query("SELECT id, name, sku FROM items ORDER BY name");
    $items = $stmt->fetchAll();
    
    if (empty($items)) {
        echo "<p>Tidak ada data items</p>";
    } else {
        echo "<table border='1' style='border-collapse: collapse;'>";
        echo "<tr><th>ID</th><th>Name</th><th>SKU</th></tr>";
        foreach ($items as $i) {
            echo "<tr>";
            echo "<td>{$i['id']}</td>";
            echo "<td>{$i['name']}</td>";
            echo "<td>{$i['sku']}</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
    
    // Cek warehouses yang ada
    echo "<h3>Data Warehouses:</h3>";
    $stmt = $pdo->query("SELECT id, name FROM warehouses ORDER BY name");
    $warehouses = $stmt->fetchAll();
    
    if (empty($warehouses)) {
        echo "<p>Tidak ada data warehouses</p>";
    } else {
        echo "<table border='1' style='border-collapse: collapse;'>";
        echo "<tr><th>ID</th><th>Name</th></tr>";
        foreach ($warehouses as $w) {
            echo "<tr>";
            echo "<td>{$w['id']}</td>";
            echo "<td>{$w['name']}</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
    
} catch (Exception $e) {
    echo "<p style='color: red;'>Error: " . $e->getMessage() . "</p>";
}
?> 