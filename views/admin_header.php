<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="theme-color" content="#0f5132">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <link rel="manifest" href="admin-manifest.json">
    <link rel="apple-touch-icon" href="admin-icon-192.png">
    <title>Admin Panel - Ponpes Auliya</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <style>
        :root {
            --primary-color: #0f5132;
            --secondary-color: #198754;
            --sidebar-width: 250px;
            --sidebar-collapsed-width: 70px;
            --navbar-height: 60px;
        }
        * {
            box-sizing: border-box;
        }
        body {
            font-family: 'Poppins', sans-serif;
            background-color: #f8f9fa;
            overflow-x: hidden;
        }
        /* Top Navbar */
        .top-navbar {
            position: fixed;
            top: 0;
            right: 0;
            left: 0;
            height: var(--navbar-height);
            background: var(--primary-color);
            z-index: 999;
            display: flex;
            align-items: center;
            padding: 0 15px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .menu-toggle {
            background: none;
            border: none;
            color: white;
            font-size: 24px;
            cursor: pointer;
            padding: 5px 10px;
            margin-right: 15px;
        }
        .navbar-brand-mobile {
            color: white;
            font-size: 18px;
            font-weight: 600;
        }
        /* Sidebar */
        .sidebar {
            width: var(--sidebar-width);
            height: calc(100vh - var(--navbar-height));
            position: fixed;
            top: var(--navbar-height);
            background: var(--primary-color);
            color: white;
            padding: 20px 0;
            z-index: 1000;
            transition: left 0.3s ease, width 0.3s ease;
            overflow-y: auto;
            overflow-x: hidden;
            box-shadow: 2px 0 15px rgba(0,0,0,0.2);
        }
        /* Desktop default: sidebar terbuka */
        @media (min-width: 992px) {
            .sidebar {
                left: 0 !important;
            }
            .sidebar.collapsed {
                width: var(--sidebar-collapsed-width);
                left: 0 !important;
            }
        }
        /* Mobile default: sidebar selalu tertutup */
        @media (max-width: 991px) {
            .sidebar {
                left: -100% !important;
                width: 85%;
                max-width: var(--sidebar-width);
            }
            .sidebar.open {
                left: 0 !important;
            }
        }
        .sidebar-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            z-index: 998;
            opacity: 0;
            visibility: hidden;
            transition: all 0.3s ease;
        }
        .sidebar-overlay.active {
            opacity: 1;
            visibility: visible;
        }
        .sidebar-brand {
            padding: 0 20px 30px;
            border-bottom: 1px solid rgba(255,255,255,0.1);
            white-space: nowrap;
            overflow: hidden;
        }
        .sidebar.collapsed .sidebar-brand {
            padding: 0 15px 20px;
        }
        .sidebar.collapsed .sidebar-brand h4,
        .sidebar.collapsed .sidebar-brand small {
            display: none;
        }
        .sidebar-menu {
            list-style: none;
            padding: 0;
            margin: 20px 0;
        }
        .sidebar-menu li a {
            color: rgba(255,255,255,0.8);
            text-decoration: none;
            padding: 15px 25px;
            display: flex;
            align-items: center;
            transition: all 0.3s;
            white-space: nowrap;
            border-radius: 8px;
            margin: 5px 10px;
        }
        .sidebar-menu li a i {
            min-width: 25px;
            font-size: 18px;
        }
        .sidebar-menu li a span.menu-text {
            margin-left: 10px;
        }
        .sidebar.collapsed .sidebar-menu li a span.menu-text,
        .sidebar.collapsed .sidebar-menu li a span.badge {
            display: none;
        }
        .sidebar.collapsed .sidebar-menu li a {
            padding: 15px;
            justify-content: center;
            margin: 5px;
        }
        .sidebar-menu li a:hover, .sidebar-menu li a.active {
            background: rgba(255,255,255,0.15);
            color: white;
        }
        /* Main Content */
        .main-content {
            margin-top: var(--navbar-height);
            padding: 20px 15px;
            min-height: 100vh;
            transition: margin-left 0.3s ease;
        }
        /* Desktop Styles (lg and above) - ini sudah benar */
        @media (min-width: 992px) {
            .main-content {
                margin-left: var(--sidebar-width);
                transition: margin-left 0.3s ease;
            }
            .sidebar.collapsed + .main-content {
                margin-left: var(--sidebar-collapsed-width);
            }
            .top-navbar {
                left: var(--sidebar-width);
                transition: left 0.3s ease;
            }
            .sidebar.collapsed ~ .top-navbar {
                left: var(--sidebar-collapsed-width);
            }
        }
        /* Mobile Styles - sudah digabung di atas */
        /* Android App Style Cards */
        .card {
            border: none;
            border-radius: 16px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.08);
            margin-bottom: 20px;
            overflow: hidden;
        }
        .stat-card {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            border-radius: 16px;
            padding: 25px 20px;
        }
        .stat-card h5 {
            font-size: 14px;
            opacity: 0.9;
            margin-bottom: 10px;
        }
        .stat-card h2 {
            font-size: 32px;
            font-weight: 700;
            margin: 0;
        }
        .btn {
            border-radius: 10px;
            font-weight: 500;
            padding: 10px 20px;
        }
        .btn-sm {
            padding: 6px 12px;
            font-size: 13px;
        }
        .table {
            font-size: 14px;
        }
        .badge {
            font-size: 12px;
            padding: 5px 10px;
            border-radius: 20px;
        }
        .lazy-image {
            loading: lazy;
        }
        /* Android Modal Style */
        .modal-content {
            border-radius: 20px;
            border: none;
        }
        .modal-header {
            border-bottom: 1px solid #eee;
            padding: 20px;
        }
        .modal-body {
            padding: 20px;
        }
        #pendaftaranModal .modal-dialog {
            width: calc(100vw - 2rem);
            max-width: 1320px;
            height: calc(100vh - 2rem);
            height: calc(100dvh - 2rem);
            margin: 1rem auto;
        }
        #pendaftaranModal .modal-content {
            display: flex;
            height: 100%;
            max-height: 100%;
            overflow: hidden;
        }
        #pendaftaranModal .modal-content > form {
            display: flex;
            flex: 1 1 auto;
            flex-direction: column;
            min-height: 0;
        }
        #pendaftaranModal .modal-body {
            flex: 1 1 auto;
            min-height: 0;
            overflow-y: auto;
            overscroll-behavior: contain;
        }
        /* Touch friendly elements */
        .sidebar-menu li a {
            min-height: 48px;
        }
        .menu-toggle {
            min-width: 44px;
            min-height: 44px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .pwa-install-button {
            position: fixed;
            top: 8px;
            right: 12px;
            z-index: 1101;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            min-height: 44px;
            padding: 8px 14px;
            border: 1px solid rgba(255,255,255,.55);
            border-radius: 8px;
            background: #fff;
            color: var(--primary-color);
            font-weight: 600;
            box-shadow: 0 2px 8px rgba(0,0,0,.15);
        }
        .pwa-install-button[hidden] {
            display: none;
        }
    </style>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
</head>
<body>
<button id="installPwaButton" class="pwa-install-button" type="button" hidden>
    <i class="fas fa-download" aria-hidden="true"></i>
    <span>Pasang aplikasi</span>
</button>
<?php if ($controller->isLoggedIn()): ?>
    <!-- Sidebar Overlay -->
    <div class="sidebar-overlay" id="sidebarOverlay"></div>
    
    <!-- Sidebar -->
    <div class="sidebar" id="sidebar">
        <div class="sidebar-brand">
            <h4><i class="fas fa-mosque me-2"></i>Ponpes Auliya</h4>
            <small>Admin Panel</small>
        </div>
        <ul class="sidebar-menu">
            <li><a href="admin2021.php?page=dashboard" class="<?= (!isset($_GET['page']) || $_GET['page'] == 'dashboard') ? 'active' : '' ?>">
                <i class="fas fa-tachometer-alt"></i>
                <span class="menu-text">Dashboard</span>
            </a></li>
            <li><a href="admin2021.php?page=slider" class="<?= (isset($_GET['page']) && $_GET['page'] == 'slider') ? 'active' : '' ?>">
                <i class="fas fa-images"></i>
                <span class="menu-text">Kelola Slider</span>
            </a></li>
            <li><a href="admin2021.php?page=galeri" class="<?= (isset($_GET['page']) && $_GET['page'] == 'galeri') ? 'active' : '' ?>">
                <i class="fas fa-photo-film"></i>
                <span class="menu-text">Galeri Foto</span>
            </a></li>
            <li><a href="admin2021.php?page=berita" class="<?= (isset($_GET['page']) && $_GET['page'] == 'berita') ? 'active' : '' ?>">
                <i class="fas fa-newspaper"></i>
                <span class="menu-text">Manajemen Berita</span>
            </a></li>
            <li><a href="admin2021.php?page=guru" class="<?= (isset($_GET['page']) && $_GET['page'] == 'guru') ? 'active' : '' ?>">
                <i class="fas fa-user-tie"></i>
                <span class="menu-text">Kelola Guru</span>
            </a></li>
            <li><a href="admin2021.php?page=pengurus" class="<?= (isset($_GET['page']) && $_GET['page'] == 'pengurus') ? 'active' : '' ?>">
                <i class="fas fa-users"></i>
                <span class="menu-text">Kelola Pengurus</span>
            </a></li>
            <li><a href="admin2021.php?page=alumni" class="<?= (isset($_GET['page']) && $_GET['page'] == 'alumni') ? 'active' : '' ?>">
                <i class="fas fa-graduation-cap"></i>
                <span class="menu-text">Kelola Alumni</span>
                <?php 
                $conn = $controller->getConnection();
                $stmt = $conn->prepare("SELECT COUNT(*) as count FROM alumni WHERE status_approval = 0");
                $stmt->execute();
                $result = $stmt->get_result();
                $pending = $result->fetch_assoc();
                if($pending['count']>0) echo '<span class="badge bg-danger ms-1">'.$pending['count'].'</span>'; 
                ?>
            </a></li>
            <li><a href="admin2021.php?page=users" class="<?= (isset($_GET['page']) && $_GET['page'] == 'users') ? 'active' : '' ?>">
                <i class="fas fa-user-cog"></i>
                <span class="menu-text">Manajemen User</span>
            </a></li>
            <li><a href="admin2021.php?page=pendaftaran" class="<?= (isset($_GET['page']) && $_GET['page'] == 'pendaftaran') ? 'active' : '' ?>">
                <i class="fas fa-user-plus"></i>
                <span class="menu-text">Pendaftaran Santri</span>
                <?php $count = $controller->getPendaftaranSantris(); $baru = array_filter($count, fn($p) => $p['status_pendaftaran'] == 'baru'); if(count($baru)>0) echo '<span class="badge bg-danger ms-1">'.count($baru).'</span>'; ?>
            </a></li>
            <li><a href="tracking_santri.php" class="<?= (basename($_SERVER['PHP_SELF']) == 'tracking_santri.php') ? 'active' : '' ?>">
                <i class="fas fa-chart-line"></i>
                <span class="menu-text">Tracking Santri</span>
            </a></li>
            <li><a href="admin2021.php?page=tracking_token" class="<?= (isset($_GET['page']) && $_GET['page'] == 'tracking_token') ? 'active' : '' ?>">
                <i class="fas fa-key"></i>
                <span class="menu-text">Token Tracking</span>
            </a></li>
            <li><a href="admin2021.php?logout=1">
                <i class="fas fa-sign-out-alt"></i>
                <span class="menu-text">Logout</span>
            </a></li>
        </ul>
    </div>
    
    <!-- Top Navbar -->
    <nav class="top-navbar">
        <button class="menu-toggle" id="menuToggle">
            <i class="fas fa-bars"></i>
        </button>
        <span class="navbar-brand-mobile">Ponpes Auliya Admin</span>
    </nav>
    
    <!-- Main Content -->
    <div class="main-content">
<?php endif; ?>
<!-- JavaScript for Sidebar Toggle -->
<?php if ($controller->isLoggedIn()): ?>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const sidebar = document.getElementById('sidebar');
            const sidebarOverlay = document.getElementById('sidebarOverlay');
            const menuToggle = document.getElementById('menuToggle');
            
            // FUNGSI INISIALISASI - JALANKAN SAAT HALAMAN MUAT
            function initSidebar() {
                if (window.innerWidth < 992) {
                    // DI MOBILE: SELALU TUTUP SAAT AWAL
                    sidebar.classList.remove('open');
                    sidebar.classList.remove('collapsed');
                    sidebarOverlay.classList.remove('active');
                } else {
                    // DI DESKTOP: SELALU TERBUKA SAAT AWAL
                    sidebar.classList.remove('open');
                    sidebar.classList.remove('collapsed');
                    sidebarOverlay.classList.remove('active');
                }
            }
            
            // FUNGSI TOGGLE SIDEBAR
            function toggleSidebar() {
                if (window.innerWidth >= 992) {
                    // DESKTOP: MINIMALKAN/MAKSIMALKAN SIDEBAR
                    sidebar.classList.toggle('collapsed');
                } else {
                    // MOBILE: BUKA/TUTUP SIDEBAR
                    if (sidebar.classList.contains('open')) {
                        // SIDEBAR SUDAH TERBUKA, TUTUP
                        closeMobileSidebar();
                    } else {
                        // SIDEBAR TERTUTUP, BUKA
                        sidebar.classList.add('open');
                        sidebarOverlay.classList.add('active');
                    }
                }
            }
            
            // FUNGSI TUTUP SIDEBAR MOBILE
            function closeMobileSidebar() {
                sidebar.classList.remove('open');
                sidebarOverlay.classList.remove('active');
            }
            
            // JALANKAN INISIALISASI
            initSidebar();
            
            // EVENT LISTENER TOMBOL MENU
            menuToggle.addEventListener('click', toggleSidebar);
            
            // EVENT LISTENER CLICK OVERLAY (TUTUP SIDEBAR)
            sidebarOverlay.addEventListener('click', closeMobileSidebar);
            
            // EVENT LISTENER SEMUA MENU LINK (TUTUP SIDEBAR SAAT KLIK MENU DI HP)
            const menuLinks = document.querySelectorAll('.sidebar-menu li a');
            menuLinks.forEach(link => {
                link.addEventListener('click', function() {
                    if (window.innerWidth < 992) {
                        closeMobileSidebar();
                    }
                });
            });
            
            // HANDLE WINDOW RESIZE
            window.addEventListener('resize', function() {
                if (window.innerWidth >= 992) {
                    // PINDAH KE DESKTOP: PASTIKAN SIDEBAR TERBUKA
                    sidebarOverlay.classList.remove('active');
                    sidebar.classList.remove('open');
                } else {
                    // PINDAH KE MOBILE: PASTIKAN SIDEBAR TERTUTUP
                    closeMobileSidebar();
                }
            });
        });
    </script>
<?php endif; ?>