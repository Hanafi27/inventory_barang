<?php
session_start();

// Konfigurasi URL
define('BASE_URL', 'http://localhost/stok_barang');

// Konfigurasi Role
define('ROLE_ADMIN', 'admin');
define('ROLE_MANAGER', 'manager');
define('ROLE_STAFF', 'staff');

// Fungsi untuk mengecek login
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

// Fungsi untuk mengecek role
function hasRole($role) {
    return isset($_SESSION['role']) && $_SESSION['role'] === $role;
}

// Fungsi untuk redirect
function redirect($path) {
    header("Location: " . BASE_URL . $path);
    exit();
}

// Fungsi untuk menampilkan pesan flash
function setFlashMessage($type, $message) {
    $_SESSION['flash'] = [
        'type' => $type,
        'message' => $message
    ];
}

function getFlashMessage() {
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

// Fungsi untuk mencatat aktivitas
function logActivity($action, $details = '') {
    global $pdo;
    
    if (!isLoggedIn()) {
        return;
    }

    try {
        $stmt = $pdo->prepare("
            INSERT INTO activity_logs (user_id, action, description)
            VALUES (?, ?, ?)
        ");
        $stmt->execute([$_SESSION['user_id'], $action, $details]);
    } catch (Exception $e) {
        // Log error jika gagal mencatat aktivitas
        error_log('Failed to log activity: ' . $e->getMessage());
    }
}
?> 