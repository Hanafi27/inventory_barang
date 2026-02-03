<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

// Redirect jika belum login
if (!isLoggedIn()) {
    redirect('/auth/login.php');
}

// Pastikan session user ada
if (!isset($_SESSION['user'])) {
    // Ambil data user dari database
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch();
    
    if ($user) {
        $_SESSION['user'] = $user;
    } else {
        // Jika user tidak ditemukan, logout
        session_destroy();
        redirect('/auth/login.php');
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistem Manajemen Stok Barang</title>
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    
    <!-- DataTables -->
    <link href="https://cdn.datatables.net/1.11.5/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    
    <!-- Custom CSS -->
    <link href="/assets/css/style.css" rel="stylesheet">
    <style>
        body {
            min-height: 100vh;
            background-color: #f8f9fa;
            overflow-x: hidden;
        }

        .wrapper {
            display: flex;
            width: 100%;
            align-items: stretch;
        }

        .sidebar {
            min-width: 250px;
            max-width: 250px;
            background: #fff !important;
            color: #333 !important;
            transition: all 0.3s ease;
            position: fixed;
            top: 0;
            left: 0;
            height: 100vh;
            z-index: 999;
            box-shadow: 2px 0 5px rgba(0,0,0,0.1);
            border-right: 1px solid #e0e0e0;
        }

        .sidebar.active {
            margin-left: -250px;
        }

        .sidebar .sidebar-header {
            padding: 20px;
            background: transparent !important;
            color: #333 !important;
        }

        .sidebar ul.components {
            padding: 20px 0;
        }

        .sidebar ul li a {
            padding: 10px 20px;
            font-size: 1.1em;
            display: block;
            color: #333 !important;
            text-decoration: none;
            transition: all 0.3s ease;
        }

        .sidebar ul li a:hover {
            background: #f5f5f5 !important;
            color: #007bff !important;
            padding-left: 25px;
        }

        .sidebar ul li ul {
            padding-left: 20px;
        }

        .sidebar ul li ul li a {
            padding: 8px 20px;
            font-size: 0.9em;
        }

        .sidebar ul li ul li a:hover {
            padding-left: 25px;
        }

        .sidebar ul li.active > a {
            background: #f5f5f5 !important;
            color: #007bff !important;
            border-left: 4px solid #0d6efd;
        }

        .sidebar ul li a i {
            margin-right: 10px;
            width: 20px;
            text-align: center;
        }

        .navbar {
            padding: 15px 10px;
            background: #fff;
            border: none;
            border-radius: 0;
            box-shadow: 0 2px 4px rgba(0,0,0,.1);
            position: fixed;
            top: 0;
            right: 0;
            left: 250px;
            z-index: 998;
            height: 60px;
            transition: all 0.3s ease;
        }

        .main-content {
            width: calc(100% - 250px);
            min-height: 100vh;
            transition: all 0.3s ease;
            position: absolute;
            top: 0;
            right: 0;
            padding: 80px 20px 20px 20px;
        }

        .content {
            margin-top: 20px;
        }

        /* Card Styling */
        .card {
            border: none;
            border-radius: 10px;
            box-shadow: 0 2px 4px rgba(0,0,0,.1);
            margin-bottom: 20px;
            transition: all 0.3s ease;
            cursor: pointer;
        }

        .card:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 15px rgba(0,0,0,.2);
        }

        .card-header {
            background-color: #fff;
            border-bottom: 1px solid #eee;
            padding: 15px 20px;
            border-radius: 10px 10px 0 0 !important;
        }

        .card-body {
            padding: 20px;
        }

        /* Statistic Cards */
        .card.bg-primary, .card.bg-success, .card.bg-info, .card.bg-warning {
            transition: all 0.3s ease;
        }

        .card.bg-primary:hover, .card.bg-success:hover, .card.bg-info:hover, .card.bg-warning:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 15px rgba(0,0,0,.3);
        }

        .card .card-title {
            font-size: 1rem;
            font-weight: 600;
            margin-bottom: 10px;
        }

        .card .card-text {
            font-size: 2rem;
            font-weight: 700;
            margin-bottom: 5px;
        }

        .card .card-text small {
            font-size: 0.875rem;
            opacity: 0.8;
        }

        /* Table Styling */
        .table {
            margin-bottom: 0;
        }

        .table th {
            font-weight: 600;
            border-top: none;
        }

        .table td {
            vertical-align: middle;
        }

        /* Alert Styling */
        .alert {
            border: none;
            border-radius: 10px;
            box-shadow: 0 2px 4px rgba(0,0,0,.1);
            margin-top: 20px;
        }

        /* Button Styling */
        .btn {
            border-radius: 5px;
            padding: 8px 16px;
            font-weight: 500;
            transition: all 0.3s ease;
        }

        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 2px 5px rgba(0,0,0,.2);
        }

        /* Dropdown Styling */
        .dropdown-menu {
            border: none;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,.1);
            padding: 10px 0;
        }

        .dropdown-item {
            padding: 8px 20px;
            transition: all 0.3s ease;
        }

        .dropdown-item:hover {
            background-color: #f8f9fa;
            padding-left: 25px;
        }

        @media (max-width: 768px) {
            .sidebar {
                margin-left: -250px;
            }
            .sidebar.active {
                margin-left: 0;
            }
            .navbar {
                left: 0;
            }
            .main-content {
                width: 100%;
            }
        }

        #sidebarCollapse {
            display: none;
        }

        @media (max-width: 768px) {
            #sidebarCollapse {
                display: block;
            }
        }
    </style>
</head>
<body>
    <div class="wrapper">
        <!-- Sidebar -->
        <nav class="sidebar">
            <div class="sidebar-header text-center">
                <img src="../assets/logo.png" alt="Logo" style="max-width: 110px; display: block; margin: 0 auto 8px auto;">
                <h3 style="font-size: 1.1rem; font-weight: 600; margin-bottom: 0; color: #333;">Sistem Stok Barang</h3>
            </div>

            <ul class="list-unstyled components">
                <li class="<?php echo strpos($_SERVER['REQUEST_URI'], '/dashboard') !== false ? 'active' : ''; ?>">
                    <a href="<?= BASE_URL ?>/dashboard">
                        <i class="fas fa-home"></i> Dashboard
                    </a>
                </li>
                <?php if (hasRole(ROLE_ADMIN) || hasRole(ROLE_MANAGER) || hasRole(ROLE_STAFF)): ?>
                <li class="<?php echo strpos($_SERVER['REQUEST_URI'], '/items') !== false ? 'active' : ''; ?>">
                    <a href="<?= BASE_URL ?>/items">
                        <i class="fas fa-box"></i> Barang
                    </a>
                </li>
                <li class="<?php echo strpos($_SERVER['REQUEST_URI'], '/categories') !== false ? 'active' : ''; ?>">
                    <a href="<?= BASE_URL ?>/categories">
                        <i class="fas fa-tags"></i> Kategori
                    </a>
                </li>
                <li class="<?php echo strpos($_SERVER['REQUEST_URI'], '/warehouses') !== false ? 'active' : ''; ?>">
                    <a href="<?= BASE_URL ?>/warehouses">
                        <i class="fas fa-warehouse"></i> Gudang
                    </a>
                </li>
                <li class="<?php echo strpos($_SERVER['REQUEST_URI'], '/transactions') !== false ? 'active' : ''; ?>">
                    <a href="<?= BASE_URL ?>/transactions">
                        <i class="fas fa-exchange-alt"></i> Transaksi
                    </a>
                </li>
                <?php endif; ?>
                <?php if (hasRole(ROLE_ADMIN) || hasRole(ROLE_MANAGER) || hasRole(ROLE_STAFF)): ?>
                <li class="<?php echo strpos($_SERVER['REQUEST_URI'], '/dashboard/monthly_report.php') !== false || strpos($_SERVER['REQUEST_URI'], '/dashboard/category_report.php') !== false ? 'active' : ''; ?>">
                    <a href="#laporanSubmenu" data-bs-toggle="collapse" aria-expanded="false" class="dropdown-toggle">
                        <i class="fas fa-file-alt"></i> Laporan
                    </a>
                    <ul class="collapse list-unstyled" id="laporanSubmenu">
                        <li>
                            <a href="<?= BASE_URL ?>/dashboard/category_report.php">
                                <i class="fas fa-tags"></i> Laporan per Kategori
                            </a>
                        </li>
                        <li>
                            <a href="<?= BASE_URL ?>/dashboard/monthly_report.php">
                                <i class="fas fa-calendar-alt"></i> Laporan Bulanan
                            </a>
                        </li>
                    </ul>
                </li>
                <?php endif; ?>
                <?php if (hasRole(ROLE_ADMIN)): ?>
                <li class="<?php echo strpos($_SERVER['REQUEST_URI'], '/activity_logs') !== false ? 'active' : ''; ?>">
                    <a href="<?= BASE_URL ?>/activity_logs">
                        <i class="fas fa-history"></i> Riwayat Aktivitas
                    </a>
                </li>
                <?php endif; ?>
                <?php if (hasRole(ROLE_ADMIN)): ?>
                <li class="<?php echo strpos($_SERVER['REQUEST_URI'], '/users') !== false ? 'active' : ''; ?>">
                    <a href="<?= BASE_URL ?>/users">
                        <i class="fas fa-users"></i> Pengguna
                    </a>
                </li>
                <?php endif; ?>
            </ul>
        </nav>

        <!-- Page Content -->
        <div class="main-content">
            <!-- Navbar -->
            <nav class="navbar navbar-expand-lg navbar-light">
                <div class="container-fluid">
                    <button type="button" id="sidebarCollapse" class="btn btn-dark">
                        <i class="fas fa-bars"></i>
                    </button>
                    <span class="navbar-brand fw-bold">
                        <?php
                            $role = isset($_SESSION['role']) ? ($_SESSION['role'] === 'admin' ? 'Admin gudang' : ucfirst($_SESSION['role'])) : '';
                            echo $role ? $role . ' Dashboard' : 'Dashboard';
                        ?>
                    </span>
                    <ul class="navbar-nav ms-auto">
                        <li class="nav-item d-flex align-items-center">
                            <span class="nav-link"><i class="fas fa-user"></i> <?php echo htmlspecialchars($_SESSION['user']['username']); ?></span>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="<?= BASE_URL ?>/auth/logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
                        </li>
                    </ul>
                </div>
            </nav>

            <?php 
            $flash = getFlashMessage();
            if ($flash): ?>
            <div class="alert alert-<?php echo $flash['type']; ?> alert-dismissible fade show">
                <?php echo $flash['message']; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php endif; ?>

            <!-- Content will be inserted here -->
            <div class="content"> 