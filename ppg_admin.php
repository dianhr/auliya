<?php
/**
 * Portal Khusus Admin PPG (SPA Modular)
 * Memuat modul terpisah dari ppg/modules/admin/*.php tanpa reload halaman penuh.
 */
require_once __DIR__ . '/controllers/PpgController.php';
require_once __DIR__ . '/views/ppg_layout.php';

$ppg = new PpgController();
if (!$ppg->isLoggedIn()) {
    header("Location: ppg.php");
    exit;
}

$hasAdminMenu = $ppg->isAdminPpg()
    || $ppg->hasPermission('dashboard')
    || $ppg->hasPermission('peserta')
    || $ppg->hasPermission('pengajar')
    || $ppg->hasPermission('jadwal')
    || $ppg->hasPermission('mapping')
    || $ppg->hasPermission('kurikulum_materi')
    || $ppg->hasPermission('kurikulum_rekap')
    || $ppg->hasPermission('absensi_rekap')
    || $ppg->hasPermission('users');
if (!$hasAdminMenu) {
    header("Location: " . $ppg->defaultPortalUrl());
    exit;
}

$csrfToken = $ppg->generateCSRFToken();
$currentUser = $ppg->currentUser();
$isAdminPpg = $ppg->isAdminPpg();
$isScopedRole = $ppg->isScopedToOwnClasses();

$allowedPages = ['dashboard', 'users', 'setting_ppg', 'peserta', 'naik_kelas', 'kurikulum', 'absensi', 'laporan', 'musyawaroh', 'jadwal', 'mapping', 'update'];
$page = $_GET['page'] ?? 'dashboard';
if (!in_array($page, $allowedPages, true)) {
    $page = 'dashboard';
}
$activeStep = isset($_GET['step']) ? (int)$_GET['step'] : 1;
$activeLapTab = $_GET['tab'] ?? 'kehadiran';
$musySumNav = $ppg->getMusyawarohSummary();
$jmlUsulanPending = (int)($musySumNav['baru'] ?? 0) + (int)($musySumNav['diagendakan'] ?? 0);

ppgRenderHead('Portal Admin PPG - Gapura Panca Waluya Jawa Barat', '#0f4c3a', '#157347', '#0a3628');
?>
<style>
    /* ==================== TEMA JAWA BARAT & GAPURA PANCA WALUYA ==================== */
    :root {
        --jabar-green: #0f4c3a;
        --jabar-green-mid: #166534;
        --jabar-green-dark: #0a3628;
        --jabar-gold: #d4a017;
        --jabar-gold-soft: #fef3c7;
        --jabar-blue: #0369a1;
        --jabar-cream: #f6f4ec;
    }
    body {
        background-color: var(--jabar-cream);
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='96' height='96' viewBox='0 0 96 96'%3E%3Cg fill='none' stroke='%230f4c3a' stroke-opacity='0.045' stroke-width='1'%3E%3Cpolygon points='48,8 58,30 82,30 63,44 70,68 48,54 26,68 33,44 14,30 38,30'/%3E%3Ccircle cx='48' cy='48' r='22'/%3E%3Cpath d='M0 48 Q24 28 48 48 T96 48'/%3E%3C/g%3E%3C/svg%3E");
    }
    .ppg-topbar {
        background: linear-gradient(135deg, #07291e 0%, #0f4c3a 55%, #166534 100%);
        border-bottom: 3px solid var(--jabar-gold);
        box-shadow: 0 4px 18px rgba(7, 41, 30, 0.28);
    }
    .ppg-sidebar {
        background: linear-gradient(180deg, #07291e 0%, #0f4c3a 65%, #0c3d2e 100%);
        border-right: 1px solid rgba(212, 160, 23, 0.32);
        background-image:
            linear-gradient(180deg, rgba(7, 41, 30, 0.96) 0%, rgba(15, 76, 58, 0.95) 100%),
            url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='96' height='96' viewBox='0 0 96 96'%3E%3Cg fill='none' stroke='%23facc15' stroke-opacity='0.12' stroke-width='1'%3E%3Cpolygon points='48,8 58,30 82,30 63,44 70,68 48,54 26,68 33,44 14,30 38,30'/%3E%3C/g%3E%3C/svg%3E");
    }
    .ppg-nav-link {
        border-left: 3px solid transparent;
        transition: all 0.16s ease;
    }
    .ppg-nav-link:hover {
        background: rgba(212, 160, 23, 0.15);
        border-left-color: rgba(212, 160, 23, 0.65);
    }
    .ppg-nav-link.active {
        background: linear-gradient(90deg, rgba(212, 160, 23, 0.28) 0%, rgba(212, 160, 23, 0.08) 100%);
        border-left-color: var(--jabar-gold);
        color: #fef9c3 !important;
        font-weight: 600;
    }
    .ppg-nav-link.active i {
        color: #facc15;
    }
    /* Banner Pesantren Pendidikan Remaja & Gapura Panca Waluya di atas semua halaman admin */
    .pw-banner {
        background: linear-gradient(145deg, #07291e 0%, #0f4c3a 52%, #166534 100%);
        color: #ffffff;
        border-radius: 18px;
        padding: 14px 18px;
        margin-bottom: 18px;
        border: 1.5px solid rgba(250, 204, 21, 0.45);
        box-shadow: 0 10px 28px rgba(7, 41, 30, 0.20);
        position: relative;
        overflow: hidden;
    }
    .pw-banner::after {
        content: "";
        position: absolute;
        bottom: -6px;
        left: 0;
        right: 0;
        height: 78px;
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 600 120' preserveAspectRatio='none'%3E%3Cpath d='M0,120 L0,92 L42,92 L42,74 Q58,52 74,74 L74,92 L125,92 L125,68 C125,35 170,18 190,4 C210,18 255,35 255,68 L255,92 L292,92 L292,50 L300,32 L308,50 L308,92 L345,92 L345,68 C345,35 390,18 410,4 C430,18 475,35 475,68 L475,92 L526,92 L526,74 Q542,52 558,74 L558,92 L600,92 L600,120 Z' fill='%23facc15' fill-opacity='0.11'/%3E%3C/svg%3E");
        background-size: cover;
        background-repeat: no-repeat;
        pointer-events: none;
    }
    .pw-banner > * {
        position: relative;
        z-index: 1;
    }
    .pw-pill {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 4px 10px;
        border-radius: 999px;
        font-size: 11px;
        font-weight: 600;
        background: rgba(255, 255, 255, 0.13);
        border: 1px solid rgba(250, 204, 21, 0.42);
        color: #fef9c3;
        backdrop-filter: blur(4px);
    }
    .pw-pill i {
        color: #facc15;
        font-size: 10px;
    }
    /* Cards, Tables, Buttons & Modals bernuansa Pasundan */
    .card-clean, .stat-card {
        background: #ffffff;
        border: 1px solid rgba(15, 76, 58, 0.12) !important;
        border-top: 3px solid var(--jabar-green) !important;
        border-radius: 16px !important;
        box-shadow: 0 4px 16px rgba(15, 76, 58, 0.06) !important;
    }
    .stat-card {
        border-top-color: var(--jabar-gold) !important;
    }
    .btn-ppg {
        background: linear-gradient(135deg, #0f4c3a 0%, #166534 100%) !important;
        border: 1px solid #0a3628 !important;
        color: #ffffff !important;
        box-shadow: 0 3px 10px rgba(15, 76, 58, 0.22);
    }
    .btn-ppg:hover {
        background: linear-gradient(135deg, #0a3628 0%, #0f4c3a 100%) !important;
        color: #fef9c3 !important;
    }
    .table-light, .table thead.table-light th {
        background-color: #eef5f0 !important;
        color: #0f4c3a !important;
        border-bottom-color: rgba(212, 160, 23, 0.35) !important;
    }
    .modal-header {
        background: linear-gradient(135deg, #0f4c3a 0%, #166534 100%);
        color: #ffffff;
        border-bottom: 2px solid var(--jabar-gold);
    }
    .modal-header .btn-close {
        filter: invert(1) grayscale(100%) brightness(200%);
    }
    .nav-pills .nav-link.active {
        background: linear-gradient(135deg, #0f4c3a 0%, #166534 100%) !important;
        border: 1px solid var(--jabar-gold);
        color: #fef9c3 !important;
    }
    .ppg-bottom-nav {
        background: #ffffff;
        border-top: 2px solid rgba(212, 160, 23, 0.45);
        box-shadow: 0 -4px 18px rgba(15, 76, 58, 0.12);
    }
    .ppg-bottom-nav a.active {
        color: #0f4c3a !important;
        background: rgba(212, 160, 23, 0.16);
        border-radius: 10px;
    }
    .jabar-sidebar-badge {
        margin-top: 16px;
        padding: 10px 12px;
        border-radius: 12px;
        background: rgba(212, 160, 23, 0.12);
        border: 1px dashed rgba(250, 204, 21, 0.4);
        color: #fef9c3;
        font-size: 11px;
    }
    /* ==================== FORMAT CETAK KERTAS F4 (215mm x 330mm) ==================== */
    @page {
        size: 215mm 330mm;
        margin: 12mm 12mm 14mm 12mm;
    }
    @media print {
        body {
            background: #ffffff !important;
            background-image: none !important;
            color: #000000 !important;
            font-size: 11px !important;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }
        .ppg-topbar, .ppg-sidebar, .ppg-sidebar-overlay, .ppg-bottom-nav,
        .pw-banner, .btn, form[data-spa-filter], #ppgToastContainer {
            display: none !important;
        }
        .ppg-main {
            margin: 0 !important;
            padding: 0 !important;
            width: 100% !important;
        }
        .card-clean, .stat-card {
            box-shadow: none !important;
            border: 1px solid #cbd5e1 !important;
            border-top: 2px solid #0f4c3a !important;
            border-radius: 8px !important;
            break-inside: avoid;
            page-break-inside: avoid;
            margin-bottom: 10px !important;
        }
        .table-responsive {
            overflow: visible !important;
        }
        table {
            font-size: 10.5px !important;
        }
        .progress {
            border: 1px solid #cbd5e1;
        }
    }
</style>

<div class="ppg-sidebar-overlay" id="ppgOverlay"></div>

<!-- Top Navbar Admin -->
<header class="ppg-topbar">
    <div class="d-flex align-items-center gap-2">
        <button type="button" class="btn btn-link text-white p-1" id="ppgMenuBtn" aria-label="Buka/Tutup Menu">
            <i class="fas fa-bars fa-lg"></i>
        </button>
        <img src="config/auliya.jpeg" alt="Logo" width="36" height="36" class="rounded-circle bg-white p-1 border border-2 border-warning" style="object-fit: contain;">
        <div>
            <div class="fw-bold lh-1 d-flex align-items-center gap-1">
                <span>Portal Admin PPG</span>
                <span class="badge bg-warning text-dark d-none d-md-inline" style="font-size: 9px;">PESANTREN REMAJA</span>
            </div>
            <small class="opacity-75" style="font-size: 11px; color: #fef3c7 !important;">Pondok Pesantren Auliya · Gapura Panca Waluya</small>
        </div>
    </div>
    <div class="d-flex align-items-center gap-2 gap-sm-3">
        <button type="button" class="btn btn-sm btn-warning fw-semibold d-none ppg-install-btn">
            <i class="fas fa-download"></i><span class="d-none d-sm-inline ms-1">Install</span>
        </button>
        <div class="text-end d-none d-sm-block">
            <div class="small fw-semibold lh-1">
                <?= $ppg->escape($currentUser['nama_lengkap'] ?? 'Admin PPG') ?>
                <span class="badge ms-1 <?= PpgController::roleBadgeClass($ppg->currentRole()) ?>" style="font-size: 10px;">
                    <?= $ppg->escape($ppg->currentRoleName()) ?>
                </span>
            </div>
            <small class="opacity-75" style="font-size: 11px;"><?= $ppg->escape($currentUser['jabatan'] ?? '') ?></small>
        </div>
        <a href="index.php" class="btn btn-sm btn-outline-light" title="Lihat Website">
            <i class="fas fa-globe"></i><span class="d-none d-md-inline ms-1">Website</span>
        </a>
    </div>
</header>

<!-- Sidebar Admin (SPA Links) -->
<aside class="ppg-sidebar" id="ppgSidebar">
    <div class="d-flex d-lg-none align-items-center justify-content-between px-2 pb-3 mb-3 border-bottom border-light border-opacity-25">
        <div>
            <div class="fw-bold small lh-sm"><?= $ppg->escape($currentUser['nama_lengkap'] ?? 'Admin PPG') ?></div>
            <span class="badge <?= PpgController::roleBadgeClass($ppg->currentRole()) ?> mt-1" style="font-size: 10px;">
                <?= $ppg->escape($ppg->currentRoleName()) ?>
            </span>
        </div>
        <button type="button" class="btn btn-sm btn-outline-light border-0" id="ppgCloseSidebarBtn"><i class="fas fa-times fa-lg"></i></button>
    </div>

    <div class="small text-uppercase opacity-50 px-3 mb-2" style="font-size: 11px; letter-spacing: 0.8px;">Menu Utama Admin</div>
    <?php if ($ppg->hasPermission('dashboard')): ?>
        <a href="ppg_admin.php?page=dashboard" data-spa-link data-spa-nav="dashboard" class="ppg-nav-link <?= $page === 'dashboard' ? 'active' : '' ?>">
            <i class="fas fa-house"></i><span>Beranda</span>
        </a>
    <?php endif; ?>
    <?php if ($ppg->hasPermission('users')): ?>
        <a href="ppg_admin.php?page=users" data-spa-link data-spa-nav="users" class="ppg-nav-link <?= $page === 'users' ? 'active' : '' ?>">
            <i class="fas fa-user-shield"></i><span>1. CRUD User &amp; Role</span>
        </a>
    <?php endif; ?>

    <?php
    $canSettingPpgMenu = $ppg->hasPermission('jadwal') || $ppg->hasPermission('mapping') || $ppg->hasPermission('kurikulum_materi');
    $isSettingGroupOpen = in_array($page, ['setting_ppg', 'jadwal', 'mapping'], true);
    ?>
    <?php if ($canSettingPpgMenu): ?>
        <a href="ppg_admin.php?page=setting_ppg&step=1" data-spa-link data-spa-nav="setting_ppg" class="ppg-nav-link <?= $isSettingGroupOpen ? 'active' : '' ?>">
            <i class="fas fa-sliders"></i><span>2. Setting PPG</span>
        </a>
        <div class="ps-3 mb-1">
            <a href="ppg_admin.php?page=setting_ppg&step=1" data-spa-link data-spa-nav="setting_ppg" class="ppg-nav-link py-1 small <?= ($page === 'setting_ppg' && $activeStep === 1) ? 'active' : 'opacity-75' ?>">
                <i class="fas fa-book-open"></i><span>a. Setting Materi</span>
            </a>
            <a href="ppg_admin.php?page=setting_ppg&step=2" data-spa-link data-spa-nav="setting_ppg" class="ppg-nav-link py-1 small <?= ($page === 'setting_ppg' && $activeStep === 2) ? 'active' : 'opacity-75' ?>">
                <i class="fas fa-school"></i><span>b. Setting Kelas</span>
            </a>
            <a href="ppg_admin.php?page=setting_ppg&step=3" data-spa-link data-spa-nav="setting_ppg" class="ppg-nav-link py-1 small <?= ($page === 'setting_ppg' && $activeStep === 3) ? 'active' : 'opacity-75' ?>">
                <i class="fas fa-users-gear"></i><span>c. Mapping Anggota</span>
            </a>
        </div>
    <?php endif; ?>

    <hr class="border-light opacity-25 my-3">
    <div class="small text-uppercase opacity-50 px-3 mb-2" style="font-size: 11px; letter-spacing: 0.8px;">Data Pendukung &amp; Portal</div>
    <?php if ($ppg->hasPermission('peserta')): ?>
        <a href="ppg_admin.php?page=peserta" data-spa-link data-spa-nav="peserta" class="ppg-nav-link <?= $page === 'peserta' ? 'active' : '' ?>">
            <i class="fas fa-children"></i><span>Data Murid PPG</span>
        </a>
    <?php endif; ?>
    <?php if ($ppg->hasPermission('mapping') || $isAdminPpg): ?>
        <a href="ppg_admin.php?page=naik_kelas" data-spa-link data-spa-nav="naik_kelas" class="ppg-nav-link <?= $page === 'naik_kelas' ? 'active' : '' ?>">
            <i class="fas fa-graduation-cap"></i><span>Naik Kelas</span>
        </a>
    <?php endif; ?>
    <?php if ($ppg->hasPermission('absensi_input') || $ppg->hasPermission('absensi_rekap')): ?>
        <a href="ppg_admin.php?page=absensi" data-spa-link data-spa-nav="absensi" class="ppg-nav-link <?= $page === 'absensi' ? 'active' : '' ?>">
            <i class="fas fa-clipboard-check"></i><span>Rekap Absensi</span>
        </a>
    <?php endif; ?>
    <?php if ($ppg->hasPermission('kurikulum_rekap')): ?>
        <a href="ppg_admin.php?page=kurikulum&tab=rekap" data-spa-link data-spa-nav="kurikulum" class="ppg-nav-link <?= $page === 'kurikulum' ? 'active' : '' ?>">
            <i class="fas fa-chart-simple"></i><span>Rekap Capaian</span>
        </a>
    <?php endif; ?>
    <?php if ($isAdminPpg || $ppg->hasPermission('dashboard') || $ppg->hasPermission('absensi_rekap') || $ppg->hasPermission('kurikulum_rekap')): ?>
        <a href="ppg_admin.php?page=laporan&tab=kehadiran" data-spa-link data-spa-nav="laporan" class="ppg-nav-link <?= $page === 'laporan' ? 'active' : '' ?>">
            <i class="fas fa-file-lines"></i><span>Laporan PPG</span>
        </a>
        <div class="ps-3 mb-1">
            <a href="ppg_admin.php?page=laporan&tab=kehadiran" data-spa-link data-spa-nav="laporan" class="ppg-nav-link py-1 small <?= ($page === 'laporan' && $activeLapTab === 'kehadiran') ? 'active' : 'opacity-75' ?>">
                <i class="fas fa-clipboard-check"></i><span>1. Kehadiran per Kelas</span>
            </a>
            <a href="ppg_admin.php?page=laporan&tab=materi" data-spa-link data-spa-nav="laporan" class="ppg-nav-link py-1 small <?= ($page === 'laporan' && $activeLapTab === 'materi') ? 'active' : 'opacity-75' ?>">
                <i class="fas fa-book-open"></i><span>2. Ketercapaian Materi</span>
            </a>
            <a href="ppg_admin.php?page=laporan&tab=masalah" data-spa-link data-spa-nav="laporan" class="ppg-nav-link py-1 small <?= ($page === 'laporan' && $activeLapTab === 'masalah') ? 'active' : 'opacity-75' ?>">
                <i class="fas fa-triangle-exclamation"></i><span>3. Permasalahan</span>
            </a>
            <a href="ppg_admin.php?page=laporan&tab=jumlah_siswa" data-spa-link data-spa-nav="laporan" class="ppg-nav-link py-1 small <?= ($page === 'laporan' && $activeLapTab === 'jumlah_siswa') ? 'active' : 'opacity-75' ?>">
                <i class="fas fa-users"></i><span>4. Jumlah Siswa (L+P)</span>
            </a>
            <a href="ppg_admin.php?page=laporan&tab=eskul" data-spa-link data-spa-nav="laporan" class="ppg-nav-link py-1 small <?= ($page === 'laporan' && $activeLapTab === 'eskul') ? 'active' : 'opacity-75' ?>">
                <i class="fas fa-trophy"></i><span>5. Ekstrakurikuler</span>
            </a>
        </div>
    <?php endif; ?>
    <?php if ($isAdminPpg || $ppg->hasPermission('dashboard')): ?>
        <a href="ppg_admin.php?page=musyawaroh" data-spa-link data-spa-nav="musyawaroh" class="ppg-nav-link justify-content-between <?= $page === 'musyawaroh' ? 'active' : '' ?>">
            <span class="d-flex align-items-center gap-2"><i class="fas fa-handshake"></i><span>Usulan Musyawaroh</span></span>
            <?php if ($jmlUsulanPending > 0): ?>
                <span class="badge bg-warning text-dark rounded-pill"><?= $jmlUsulanPending ?></span>
            <?php endif; ?>
        </a>
    <?php endif; ?>
    <?php if ($ppg->hasPermission('absensi_input') || $ppg->hasPermission('kurikulum_capaian')): ?>
        <a href="ppg_pengajar.php" class="ppg-nav-link">
            <i class="fas fa-chalkboard-user"></i><span>Portal Pengajar</span>
        </a>
    <?php endif; ?>
    <?php if ($ppg->hasPermission('bk_dashboard')): ?>
        <a href="ppg_bk.php" class="ppg-nav-link">
            <i class="fas fa-hand-holding-heart"></i><span>Portal BK</span>
        </a>
    <?php endif; ?>
    <?php if ($isAdminPpg): ?>
        <a href="ppg_admin.php?page=update" data-spa-link data-spa-nav="update" class="ppg-nav-link <?= $page === 'update' ? 'active' : '' ?>">
            <i class="fas fa-cloud-arrow-down"></i><span>Update Sistem</span>
        </a>
    <?php endif; ?>
    <a href="ppg.php?logout=1" class="ppg-nav-link text-warning">
        <i class="fas fa-sign-out-alt"></i><span>Logout PPG</span>
    </a>
    <button type="button" class="ppg-nav-link w-100 border-0 bg-transparent text-start text-info d-none ppg-install-btn">
        <i class="fas fa-download"></i><span>Install Aplikasi PPG</span>
    </button>

    <div class="jabar-sidebar-badge">
        <div class="fw-bold text-warning mb-1"><i class="fas fa-landmark me-1"></i>Gapura Panca Waluya</div>
        <div class="opacity-75 lh-sm">Cageur · Bageur · Bener · Pinter · Singer</div>
    </div>
</aside>

<!-- Main SPA Container -->
<main class="ppg-main">
    <!-- Strip Budaya Jawa Barat & 5 Pilar Panca Waluya -->
    <div class="pw-banner d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div class="d-flex align-items-center gap-2">
            <span class="d-inline-flex align-items-center justify-content-center rounded-circle flex-shrink-0" style="width: 38px; height: 38px; background: rgba(250, 204, 21, 0.18); border: 1.5px solid #facc15;">
                <!-- Siluet Kujang Sunda SVG -->
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                    <path d="M16.5 3C13 4.5 9.5 7.5 8.5 11.5C7.8 14.2 9.2 16 10 17.5L7.5 21H10.5L12.5 17.8C14.8 16.5 17 13.8 17.5 10.5C17.9 7.8 17.2 5 16.5 3Z" fill="#facc15"/>
                    <circle cx="13.5" cy="9.5" r="1.1" fill="#0f4c3a"/>
                    <circle cx="12.6" cy="12" r="0.9" fill="#0f4c3a"/>
                </svg>
            </span>
            <div>
                <div class="fw-bold small lh-sm d-flex flex-wrap align-items-center gap-2" style="letter-spacing: 0.2px;">
                    <span><i class="fas fa-mosque text-warning me-1"></i>Pondok Pesantren Pendidikan Remaja Auliya · Gapura Panca Waluya</span>
                </div>
                <div style="font-size: 11px; color: #dcfce7;">Membina Generasi Alim-Faqih, Berakhlakul Karimah &amp; Mandiri (Cabe Rawit s.d. Pra-Nikah)</div>
            </div>
        </div>
        <div class="d-flex flex-wrap gap-1">
            <span class="pw-pill" title="Sehat jasmani dan rohani"><i class="fas fa-heart-pulse"></i>Cageur</span>
            <span class="pw-pill" title="Baik budi pekerti dan berakhlak mulia"><i class="fas fa-hands-holding-heart"></i>Bageur</span>
            <span class="pw-pill" title="Benar, jujur, dan berintegritas"><i class="fas fa-scale-balanced"></i>Bener</span>
            <span class="pw-pill" title="Cerdas, berilmu, dan kompeten"><i class="fas fa-book-open-reader"></i>Pinter</span>
            <span class="pw-pill" title="Terampil, kreatif, dan mawas diri"><i class="fas fa-sparkles"></i>Singer</span>
        </div>
    </div>

    <div id="ppgSpaView" data-portal="admin" data-base-page="ppg_admin.php">
        <?php include __DIR__ . '/ppg/modules/admin/' . $page . '.php'; ?>
    </div>
</main>

<!-- Bottom Nav Mobile Admin -->
<nav class="ppg-bottom-nav d-lg-none" aria-label="Navigasi Mobile Admin PPG">
    <?php if ($ppg->hasPermission('dashboard')): ?>
        <a href="ppg_admin.php?page=dashboard" data-spa-link data-spa-nav="dashboard" class="<?= $page === 'dashboard' ? 'active' : '' ?>">
            <i class="fas fa-house"></i><span>Beranda</span>
        </a>
    <?php endif; ?>
    <?php if ($ppg->hasPermission('users')): ?>
        <a href="ppg_admin.php?page=users" data-spa-link data-spa-nav="users" class="<?= $page === 'users' ? 'active' : '' ?>">
            <i class="fas fa-user-shield"></i><span>User</span>
        </a>
    <?php endif; ?>
    <?php if ($canSettingPpgMenu): ?>
        <a href="ppg_admin.php?page=setting_ppg&step=1" data-spa-link data-spa-nav="setting_ppg" class="<?= $isSettingGroupOpen ? 'active' : '' ?>">
            <i class="fas fa-sliders"></i><span>Setting</span>
        </a>
    <?php endif; ?>
    <?php if ($ppg->hasPermission('peserta')): ?>
        <a href="ppg_admin.php?page=peserta" data-spa-link data-spa-nav="peserta" class="<?= $page === 'peserta' ? 'active' : '' ?>">
            <i class="fas fa-children"></i><span>Murid</span>
        </a>
    <?php endif; ?>
    <button type="button" id="ppgBottomMenuBtn">
        <i class="fas fa-bars"></i><span>Menu</span>
    </button>
</nav>

<?php ppgRenderFooterScripts(true); ?>
<!-- SheetJS CDN untuk Download Template & Import Excel (.xlsx/.xls/.csv) -->
<script defer src="https://cdn.sheetjs.com/xlsx-0.20.3/package/dist/xlsx.full.min.js" onerror="var s=document.createElement('script');s.defer=true;s.src='https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js';document.head.appendChild(s);"></script>
<!-- Chart.js CDN untuk Grafik Batang Murid per Kelas di Beranda -->
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
<script>
let _berandaChartInstance = null;
let _berandaMonthlyChartInstance = null;
function initBerandaMonthlyChart() {
    const canvas = document.getElementById('berandaKehadiranBulananChart');
    const dataEl = document.getElementById('berandaKehadiranBulananData');
    if (!canvas || !dataEl || typeof window.Chart === 'undefined') return;
    if (_berandaMonthlyChartInstance) {
        _berandaMonthlyChartInstance.destroy();
        _berandaMonthlyChartInstance = null;
    }
    let items = [];
    try { items = JSON.parse(dataEl.textContent || '[]'); } catch (e) { return; }
    if (!Array.isArray(items) || items.length === 0) return;

    const labels = items.map(it => it.label || it.ym);
    _berandaMonthlyChartInstance = new Chart(canvas.getContext('2d'), {
        type: 'bar',
        data: {
            labels: labels,
            datasets: [
                {
                    type: 'line',
                    label: '% Kehadiran',
                    data: items.map(it => Number(it.persen_hadir || 0)),
                    borderColor: '#16a34a',
                    backgroundColor: 'rgba(22, 163, 74, 0.14)',
                    borderWidth: 2.5,
                    tension: 0.32,
                    pointRadius: 4,
                    pointBackgroundColor: '#0f4c3a',
                    pointBorderColor: '#ffffff',
                    pointBorderWidth: 1.5,
                    yAxisID: 'yPct',
                    order: 0
                },
                {
                    label: 'Hadir',
                    data: items.map(it => Number(it.hadir || 0)),
                    backgroundColor: '#0f4c3a',
                    stack: 'abs',
                    maxBarThickness: 38,
                    order: 2
                },
                {
                    label: 'Izin',
                    data: items.map(it => Number(it.izin || 0)),
                    backgroundColor: '#d4a017',
                    stack: 'abs',
                    maxBarThickness: 38,
                    order: 2
                },
                {
                    label: 'Sakit',
                    data: items.map(it => Number(it.sakit || 0)),
                    backgroundColor: '#0284c7',
                    stack: 'abs',
                    maxBarThickness: 38,
                    order: 2
                },
                {
                    label: 'Alfa',
                    data: items.map(it => Number(it.alfa || 0)),
                    backgroundColor: '#dc2626',
                    borderRadius: { topLeft: 4, topRight: 4 },
                    stack: 'abs',
                    maxBarThickness: 38,
                    order: 2
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            interaction: { mode: 'index', intersect: false },
            plugins: {
                legend: { position: 'bottom', labels: { boxWidth: 12, font: { size: 11 } } },
                tooltip: {
                    callbacks: {
                        label: function(ctx) {
                            if (ctx.dataset.yAxisID === 'yPct') {
                                return ' ' + ctx.dataset.label + ': ' + ctx.parsed.y + '%';
                            }
                            return ' ' + ctx.dataset.label + ': ' + ctx.parsed.y + ' catatan';
                        }
                    }
                }
            },
            scales: {
                x: { stacked: true, grid: { display: false } },
                y: {
                    stacked: true,
                    beginAtZero: true,
                    position: 'left',
                    title: { display: true, text: 'Jumlah Catatan', font: { size: 11 } },
                    ticks: { precision: 0 }
                },
                yPct: {
                    beginAtZero: true,
                    max: 100,
                    position: 'right',
                    grid: { drawOnChartArea: false },
                    title: { display: true, text: '% Kehadiran', font: { size: 11 } },
                    ticks: { callback: v => v + '%' }
                }
            }
        }
    });
}
function initBerandaChart() {
    initBerandaMonthlyChart();
    const canvas = document.getElementById('berandaMuridBarChart');
    const dataEl = document.getElementById('berandaMuridChartData');
    if (!canvas || !dataEl || typeof window.Chart === 'undefined') return;
    if (_berandaChartInstance) {
        _berandaChartInstance.destroy();
        _berandaChartInstance = null;
    }
    let payload = { labels: [], laki: [], perempuan: [], meta: [] };
    try { payload = JSON.parse(dataEl.textContent || '{}'); } catch (e) { return; }
    if (!Array.isArray(payload.labels) || payload.labels.length === 0) return;

    _berandaChartInstance = new Chart(canvas.getContext('2d'), {
        type: 'bar',
        data: {
            labels: payload.labels,
            datasets: [
                {
                    label: 'Laki-laki',
                    data: payload.laki || [],
                    backgroundColor: '#0f4c3a',
                    borderRadius: { bottomLeft: 6, bottomRight: 6 },
                    maxBarThickness: 44
                },
                {
                    label: 'Perempuan',
                    data: payload.perempuan || [],
                    backgroundColor: '#d4a017',
                    borderRadius: { topLeft: 6, topRight: 6 },
                    maxBarThickness: 44
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            interaction: {
                mode: 'index',
                intersect: false
            },
            plugins: {
                legend: {
                    display: true,
                    position: 'top',
                    labels: { usePointStyle: true, boxWidth: 10, font: { size: 11 } }
                },
                tooltip: {
                    callbacks: {
                        footer: function(items) {
                            if (!items || !items.length) return '';
                            const idx = items[0].dataIndex;
                            const m = payload.meta && payload.meta[idx];
                            if (!m) return '';
                            return 'Total: ' + m.total + ' murid\nJenjang: ' + m.jenjang + '\nPengajar: ' + m.pengajar + '\nKehadiran: ' + m.persen + '%';
                        }
                    }
                }
            },
            scales: {
                x: {
                    stacked: true,
                    grid: { display: false }
                },
                y: {
                    stacked: true,
                    beginAtZero: true,
                    ticks: { precision: 0, stepSize: 1 }
                }
            }
        }
    });
}
document.addEventListener('DOMContentLoaded', initBerandaChart);
(function() {
    const spaView = document.getElementById('ppgSpaView');
    if (spaView && typeof MutationObserver !== 'undefined') {
        new MutationObserver(() => setTimeout(initBerandaChart, 30)).observe(spaView, { childList: true });
    }
})();

// ==================== EXPORT EXCEL BERANDA (SheetJS CDN) & CETAK F4 ====================
function exportBerandaExcel() {
    if (!ensureXlsxLoaded()) return;
    const dataEl = document.getElementById('berandaExportData');
    if (!dataEl) {
        alert('Data beranda tidak ditemukan.');
        return;
    }
    let payload = null;
    try { payload = JSON.parse(dataEl.textContent || '{}'); } catch (e) {
        alert('Gagal membaca data beranda.');
        return;
    }

    const wb = XLSX.utils.book_new();

    // Sheet 1: Rekap Kehadiran & Jumlah Murid per Kelas
    const rekapHeader = [
        'No', 'Nama Kelas', 'Jenjang', 'Pengajar Pengampu',
        'Murid L', 'Murid P', 'Total Murid',
        'Hadir', 'Izin', 'Sakit', 'Alfa', 'Total Catatan', 'Kehadiran (%)'
    ];
    const rekapRows = (payload.rekap_kelas || []).map((r, i) => [
        i + 1, r.nama_kelas, r.jenjang, r.pengajar,
        r.laki, r.perempuan, r.total_murid,
        r.hadir, r.izin, r.sakit, r.alfa, r.total_catatan, r.persen_hadir
    ]);
    const wsRekap = XLSX.utils.aoa_to_sheet([
        ['LAPORAN REKAPITULASI KEHADIRAN & JUMLAH MURID PER KELAS PPG'],
        ['Periode: ' + (payload.periode_label || '-') + ' | Dicetak: ' + (payload.tanggal_cetak || '-')],
        [],
        rekapHeader,
        ...rekapRows
    ]);
    wsRekap['!cols'] = [
        { wch: 5 }, { wch: 24 }, { wch: 16 }, { wch: 20 },
        { wch: 9 }, { wch: 9 }, { wch: 12 },
        { wch: 8 }, { wch: 8 }, { wch: 8 }, { wch: 8 }, { wch: 13 }, { wch: 14 }
    ];
    XLSX.utils.book_append_sheet(wb, wsRekap, 'Rekap_Kehadiran_Kelas');

    // Sheet 1B: Analisis Kehadiran per Bulan
    if (Array.isArray(payload.analisis_bulanan) && payload.analisis_bulanan.length > 0) {
        const abHeader = ['Bulan', 'Kode', 'Hadir', 'Izin', 'Sakit', 'Alfa', 'Total Catatan', 'Kehadiran (%)', 'Alfa (%)'];
        const abRows = payload.analisis_bulanan.map(b => [
            b.label, b.ym, b.hadir, b.izin, b.sakit, b.alfa, b.total, b.persen_hadir, b.persen_alfa
        ]);
        const wsAb = XLSX.utils.aoa_to_sheet([
            ['ANALISIS KEHADIRAN PER BULAN PPG'],
            ['Dicetak: ' + (payload.tanggal_cetak || '-')],
            [],
            abHeader,
            ...abRows
        ]);
        XLSX.utils.book_append_sheet(wb, wsAb, 'Analisis_Bulanan');
    }

    // Sheet 2: AWS ML Risiko Kehadiran & Prediksi Solusi
    const awsHeader = [
        'No', 'Nama Murid', 'Kelas', 'Jenjang',
        'Total Sesi', 'Hadir', 'Izin', 'Sakit', 'Alfa', 'Kehadiran (%)',
        'Skor Risiko ML (%)', 'Kategori AWS', 'Analisis Pola', 'Prediksi Solusi / Rekomendasi', 'Status BK'
    ];
    const awsRows = (payload.aws_items || []).map((a, i) => [
        i + 1, a.nama_lengkap, a.nama_kelas, a.jenjang,
        a.total_sesi, a.hadir, a.izin, a.sakit, a.alfa, a.persen_hadir,
        a.risk_score, a.kategori, a.alasan, a.solusi, a.status_bk
    ]);
    const wsAws = XLSX.utils.aoa_to_sheet([
        ['LAPORAN AWS (ALERT WARNING SYSTEM) PREDIKSI ABSENSI ML'],
        ['Dicetak: ' + (payload.tanggal_cetak || '-')],
        [],
        awsHeader,
        ...awsRows
    ]);
    wsAws['!cols'] = [
        { wch: 5 }, { wch: 24 }, { wch: 18 }, { wch: 14 },
        { wch: 10 }, { wch: 7 }, { wch: 7 }, { wch: 7 }, { wch: 7 }, { wch: 13 },
        { wch: 16 }, { wch: 16 }, { wch: 30 }, { wch: 44 }, { wch: 20 }
    ];
    XLSX.utils.book_append_sheet(wb, wsAws, 'AWS_ML_Risiko');

    // Sheet 3: Ringkasan Statistik & Model ML
    const st = payload.stats || {};
    const md = payload.model || {};
    const wsRingkasan = XLSX.utils.aoa_to_sheet([
        ['RINGKASAN BERANDA & MODEL AWS ML'],
        [],
        ['Parameter', 'Nilai'],
        ['Tanggal Export', payload.tanggal_cetak || '-'],
        ['Periode Rekap', payload.periode_label || '-'],
        ['Total Murid PPG Aktif', st.total_murid || 0],
        ['Total Kelas Aktif', st.total_kelas || 0],
        ['Kehadiran Bulan Ini', st.kehadiran_bulan_ini || '0%'],
        ['AWS Kategori Khusus (Masuk BK)', st.aws_khusus || 0],
        ['AWS Waspada', st.aws_waspada || 0],
        ['AWS Aman', st.aws_aman || 0],
        ['Mode Model AWS ML', md.mode || '-'],
        ['Sampel Latih', md.sample_count || 0],
        ['Kasus Risiko Latih', md.positive_count || 0],
        ['Akurasi Model (%)', md.accuracy || 0],
        ['Terakhir Dilatih', md.last_trained_at || '-'],
        ['Jadwal Auto-Latih Berikutnya', md.next_scheduled_at || '-']
    ]);
    wsRingkasan['!cols'] = [{ wch: 32 }, { wch: 30 }];
    XLSX.utils.book_append_sheet(wb, wsRingkasan, 'Ringkasan_Model_ML');

    const tglFile = new Date().toISOString().slice(0, 10);
    XLSX.writeFile(wb, `Laporan_Beranda_PPG_${tglFile}.xlsx`);
}

function printBerandaF4() {
    // Pastikan chart sudah selesai render sebelum dialog print F4 dibuka
    if (_berandaChartInstance) {
        _berandaChartInstance.resize();
    }
    setTimeout(() => window.print(), 120);
}
let _pesertaRawImage = null;
let _pesertaCamStream = null;
let _pesertaCamFacing = 'environment';
let _pesertaCamMeterTimer = null;

function setPesertaFotoPreview(src, infoText, showDelete) {
    const img = document.getElementById('p_foto_preview');
    const ph = document.getElementById('p_foto_placeholder');
    const btnDel = document.getElementById('p_btn_hapus_foto');
    const info = document.getElementById('p_foto_info');
    if (src) {
        if (img) { img.src = src; img.classList.remove('d-none'); }
        if (ph) ph.classList.add('d-none');
        if (btnDel) btnDel.classList.toggle('d-none', !showDelete);
    } else {
        if (img) { img.src = ''; img.classList.add('d-none'); }
        if (ph) ph.classList.remove('d-none');
        if (btnDel) btnDel.classList.add('d-none');
    }
    if (info && infoText !== undefined) info.textContent = infoText;
}

function closePesertaCamera() {
    if (_pesertaCamMeterTimer) {
        clearInterval(_pesertaCamMeterTimer);
        _pesertaCamMeterTimer = null;
    }
    if (_pesertaCamStream) {
        _pesertaCamStream.getTracks().forEach(t => t.stop());
        _pesertaCamStream = null;
    }
    const video = document.getElementById('p_cam_video');
    if (video) video.srcObject = null;
    const panel = document.getElementById('p_camera_panel');
    if (panel) panel.classList.add('d-none');
}

async function openPesertaCamera() {
    closePesertaCamera();
    // Jika browser tidak mendukung getUserMedia (mis. HTTP non-localhost), langsung buka kamera bawaan HP
    if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
        const camInp = document.getElementById('p_foto_camera_input');
        if (camInp) camInp.click();
        return;
    }
    try {
        const stream = await navigator.mediaDevices.getUserMedia({
            video: { facingMode: { ideal: _pesertaCamFacing }, width: { ideal: 1280 }, height: { ideal: 1280 } },
            audio: false
        });
        _pesertaCamStream = stream;
        const panel = document.getElementById('p_camera_panel');
        const video = document.getElementById('p_cam_video');
        if (panel) panel.classList.remove('d-none');
        if (video) {
            video.srcObject = stream;
            await video.play();
        }
        startCameraLightMeter();
    } catch (err) {
        // Fallback otomatis ke kamera bawaan HP jika izin/stream tidak tersedia
        const camInp = document.getElementById('p_foto_camera_input');
        if (camInp) camInp.click();
    }
}

async function switchPesertaCamera() {
    _pesertaCamFacing = (_pesertaCamFacing === 'environment') ? 'user' : 'environment';
    await openPesertaCamera();
}

function startCameraLightMeter() {
    if (_pesertaCamMeterTimer) clearInterval(_pesertaCamMeterTimer);
    const meterEl = document.getElementById('p_cam_light_meter');
    const video = document.getElementById('p_cam_video');
    const probeCanvas = document.createElement('canvas');
    probeCanvas.width = 48;
    probeCanvas.height = 48;
    const pCtx = probeCanvas.getContext('2d', { willReadFrequently: true });

    _pesertaCamMeterTimer = setInterval(() => {
        if (!video || video.readyState < 2 || !meterEl) return;
        pCtx.drawImage(video, 0, 0, 48, 48);
        const d = pCtx.getImageData(0, 0, 48, 48).data;
        let sum = 0;
        for (let i = 0; i < d.length; i += 4) {
            sum += 0.299 * d[i] + 0.587 * d[i + 1] + 0.114 * d[i + 2];
        }
        const avg = sum / (48 * 48);
        if (avg < 85) {
            meterEl.className = 'badge bg-warning text-dark';
            meterEl.innerHTML = '<i class="fas fa-moon me-1"></i>Agak Gelap · AI Siap Cerahkan';
        } else if (avg > 195) {
            meterEl.className = 'badge bg-info text-dark';
            meterEl.innerHTML = '<i class="fas fa-sun me-1"></i>Terang · AI Siap Seimbangkan';
        } else {
            meterEl.className = 'badge bg-success';
            meterEl.innerHTML = '<i class="fas fa-check me-1"></i>Cahaya Optimal';
        }
    }, 500);
}

function snapPesertaCamera() {
    const video = document.getElementById('p_cam_video');
    if (!video || video.readyState < 2) return;
    const snapCanvas = document.createElement('canvas');
    snapCanvas.width = video.videoWidth || 720;
    snapCanvas.height = video.videoHeight || 720;
    const sCtx = snapCanvas.getContext('2d');
    sCtx.drawImage(video, 0, 0, snapCanvas.width, snapCanvas.height);

    const img = new Image();
    img.onload = function() {
        _pesertaRawImage = img;
        document.getElementById('p_hapus_foto').value = '0';
        const aiCb = document.getElementById('p_ai_enhance');
        if (aiCb) aiCb.checked = true;
        const rc = document.getElementById('p_resize_controls');
        if (rc) rc.classList.remove('d-none');
        closePesertaCamera();
        applyPesertaFotoResize();
    };
    img.src = snapCanvas.toDataURL('image/jpeg', 0.95);
}

function onPesertaFotoSelected(input, fromCamera) {
    const file = input && input.files && input.files[0];
    if (!file) return;
    if (!file.type || !file.type.startsWith('image/')) {
        alert('Pilih file gambar (JPG, PNG, atau WebP).');
        input.value = '';
        return;
    }
    const reader = new FileReader();
    reader.onload = function(ev) {
        const img = new Image();
        img.onload = function() {
            _pesertaRawImage = img;
            document.getElementById('p_hapus_foto').value = '0';
            const aiCb = document.getElementById('p_ai_enhance');
            if (aiCb && fromCamera) aiCb.checked = true;
            const rc = document.getElementById('p_resize_controls');
            if (rc) rc.classList.remove('d-none');
            closePesertaCamera();
            applyPesertaFotoResize();
        };
        img.src = ev.target.result;
    };
    reader.readAsDataURL(file);
}

// On-Device AI/ML Light & Photo Optimizer (Auto-Exposure Gamma, White Balance, Adaptive Contrast & Unsharp Mask)
function enhancePhotoWithML(ctx, w, h, level) {
    const imgData = ctx.getImageData(0, 0, w, h);
    const data = imgData.data;
    const totalPixels = w * h;
    if (totalPixels === 0) return '';

    // 1. Analisis histogram cahaya & saluran warna
    const hist = new Uint32Array(256);
    let sumR = 0, sumG = 0, sumB = 0, sumY = 0;
    for (let i = 0; i < data.length; i += 4) {
        const r = data[i], g = data[i + 1], b = data[i + 2];
        const y = Math.min(255, Math.max(0, Math.round(0.299 * r + 0.587 * g + 0.114 * b)));
        hist[y]++;
        sumR += r; sumG += g; sumB += b; sumY += y;
    }
    const meanY = sumY / totalPixels;
    const meanR = sumR / totalPixels;
    const meanG = sumG / totalPixels;
    const meanB = sumB / totalPixels;
    const meanGray = (meanR + meanG + meanB) / 3 || 1;

    // Cari persentil 2% & 98% untuk contrast stretching yang aman tanpa clipping wajah
    let acc = 0, pLow = 0, pHigh = 255;
    const lowTarget = totalPixels * 0.02;
    const highTarget = totalPixels * 0.98;
    for (let v = 0; v < 256; v++) {
        acc += hist[v];
        if (acc <= lowTarget) pLow = v;
        if (acc <= highTarget) pHigh = v;
    }
    if (pHigh - pLow < 30) { pLow = 0; pHigh = 255; }

    // 2. Hitung parameter adaptif berdasarkan level AI & kondisi cahaya
    const strength = level === 'strong' ? 1.0 : (level === 'soft' ? 0.5 : 0.78);
    const targetMean = level === 'strong' ? 148 : 134;
    let gamma = 1.0;
    if (meanY < targetMean - 8) {
        const ratio = Math.max(0.45, meanY / targetMean);
        gamma = 1.0 - (1.0 - Math.pow(ratio, 0.55)) * strength;
        gamma = Math.max(0.55, Math.min(1.0, gamma));
    } else if (meanY > 180) {
        gamma = 1.0 + Math.min(0.32, ((meanY - 175) / 140) * strength);
    }

    // Gray-World White Balance teredam (menjaga warna kulit tetap alami)
    const wbMix = 0.42 * strength;
    const gainR = 1 + (Math.max(0.82, Math.min(1.22, meanGray / (meanR || 1))) - 1) * wbMix;
    const gainG = 1 + (Math.max(0.82, Math.min(1.22, meanGray / (meanG || 1))) - 1) * wbMix;
    const gainB = 1 + (Math.max(0.82, Math.min(1.22, meanGray / (meanB || 1))) - 1) * wbMix;

    // Precompute LUT gamma + contrast stretch
    const stretchMix = 0.45 * strength;
    const lut = new Uint8ClampedArray(256);
    for (let v = 0; v < 256; v++) {
        const stretched = ((v - pLow) / (pHigh - pLow)) * 255;
        const blended = v * (1 - stretchMix) + Math.max(0, Math.min(255, stretched)) * stretchMix;
        const gammaVal = 255 * Math.pow(blended / 255, gamma);
        // Shadow lift halus untuk foto backlight
        const shadowBoost = (meanY < 115 && v < 90) ? ((90 - v) * 0.22 * strength) : 0;
        lut[v] = Math.max(0, Math.min(255, Math.round(gammaVal + shadowBoost)));
    }

    // Terapkan WB + LUT + sedikit vibrance alami
    const satBoost = 1 + 0.08 * strength;
    for (let i = 0; i < data.length; i += 4) {
        let r = lut[Math.min(255, Math.max(0, Math.round(data[i] * gainR)))];
        let g = lut[Math.min(255, Math.max(0, Math.round(data[i + 1] * gainG)))];
        let b = lut[Math.min(255, Math.max(0, Math.round(data[i + 2] * gainB)))];
        const luma = 0.299 * r + 0.587 * g + 0.114 * b;
        data[i]     = Math.min(255, Math.max(0, Math.round(luma + (r - luma) * satBoost)));
        data[i + 1] = Math.min(255, Math.max(0, Math.round(luma + (g - luma) * satBoost)));
        data[i + 2] = Math.min(255, Math.max(0, Math.round(luma + (b - luma) * satBoost)));
    }

    // 3. Unsharp Mask halus (3x3) untuk ketajaman wajah pas foto
    const sharpAmt = 0.28 * strength;
    const copy = new Uint8ClampedArray(data);
    for (let y = 1; y < h - 1; y++) {
        for (let x = 1; x < w - 1; x++) {
            const idx = (y * w + x) * 4;
            for (let c = 0; c < 3; c++) {
                const center = copy[idx + c];
                const blur = (
                    copy[idx - 4 + c] + copy[idx + 4 + c] +
                    copy[idx - w * 4 + c] + copy[idx + w * 4 + c]
                ) * 0.25;
                data[idx + c] = Math.min(255, Math.max(0, Math.round(center + (center - blur) * sharpAmt)));
            }
        }
    }

    ctx.putImageData(imgData, 0, 0);

    // Ringkasan hasil optimasi AI
    const notes = [];
    if (gamma < 0.96) notes.push('Cahaya +' + Math.round((1 - gamma) * 100) + '%');
    else if (gamma > 1.05) notes.push('Overexposure diseimbangkan');
    else notes.push('Cahaya seimbang');
    notes.push('White Balance & Ketajaman AI');
    return 'AI Aktif: ' + notes.join(' · ');
}

function applyPesertaFotoResize() {
    if (!_pesertaRawImage) return;
    const maxPx = parseInt(document.getElementById('p_resize_max').value, 10) || 0;
    const mode = document.getElementById('p_resize_mode').value || 'square';
    const qualityPct = parseInt(document.getElementById('p_resize_quality').value, 10) || 82;
    const aiEnabled = !!(document.getElementById('p_ai_enhance') && document.getElementById('p_ai_enhance').checked);
    const aiLevel = (document.getElementById('p_ai_level') && document.getElementById('p_ai_level').value) || 'auto';
    const qLbl = document.getElementById('p_resize_quality_lbl');
    if (qLbl) qLbl.textContent = qualityPct + '%';

    const srcW = _pesertaRawImage.naturalWidth || _pesertaRawImage.width;
    const srcH = _pesertaRawImage.naturalHeight || _pesertaRawImage.height;
    let sx = 0, sy = 0, sw = srcW, sh = srcH;
    let dw = srcW, dh = srcH;

    if (mode === 'square') {
        const side = Math.min(srcW, srcH);
        sx = Math.floor((srcW - side) / 2);
        // Bias ke bagian atas (35%) agar kepala/wajah pas foto tidak terpotong
        sy = Math.floor((srcH - side) * 0.35);
        sw = side;
        sh = side;
        const target = (maxPx > 0 && side > maxPx) ? maxPx : side;
        dw = target;
        dh = target;
    } else if (maxPx > 0 && (srcW > maxPx || srcH > maxPx)) {
        const ratio = Math.min(maxPx / srcW, maxPx / srcH);
        dw = Math.max(1, Math.round(srcW * ratio));
        dh = Math.max(1, Math.round(srcH * ratio));
    }

    const canvas = document.createElement('canvas');
    canvas.width = dw;
    canvas.height = dh;
    const ctx = canvas.getContext('2d', { willReadFrequently: true });
    ctx.fillStyle = '#ffffff';
    ctx.fillRect(0, 0, dw, dh);
    ctx.imageSmoothingEnabled = true;
    ctx.imageSmoothingQuality = 'high';
    ctx.drawImage(_pesertaRawImage, sx, sy, sw, sh, 0, 0, dw, dh);

    const aiStatusEl = document.getElementById('p_ai_status');
    const aiBadgeEl = document.getElementById('p_ai_badge');
    if (aiEnabled) {
        const summary = enhancePhotoWithML(ctx, dw, dh, aiLevel);
        if (aiStatusEl) { aiStatusEl.textContent = summary; aiStatusEl.classList.remove('d-none'); }
        if (aiBadgeEl) aiBadgeEl.classList.remove('d-none');
    } else {
        if (aiStatusEl) aiStatusEl.classList.add('d-none');
        if (aiBadgeEl) aiBadgeEl.classList.add('d-none');
    }

    const dataUrl = canvas.toDataURL('image/jpeg', qualityPct / 100);
    document.getElementById('p_foto_resized').value = dataUrl;
    const estKb = Math.max(1, Math.round((dataUrl.length * 3) / 4 / 1024));
    setPesertaFotoPreview(dataUrl, `Hasil resize: ${dw}×${dh} px (~${estKb} KB) — siap disimpan.`, true);
}

function clearPesertaFoto() {
    closePesertaCamera();
    _pesertaRawImage = null;
    const f = document.getElementById('p_foto_file'); if (f) f.value = '';
    const fc = document.getElementById('p_foto_camera_input'); if (fc) fc.value = '';
    const r = document.getElementById('p_foto_resized'); if (r) r.value = '';
    const h = document.getElementById('p_hapus_foto'); if (h) h.value = '1';
    const rc = document.getElementById('p_resize_controls'); if (rc) rc.classList.add('d-none');
    const aiStatusEl = document.getElementById('p_ai_status'); if (aiStatusEl) aiStatusEl.classList.add('d-none');
    const aiBadgeEl = document.getElementById('p_ai_badge'); if (aiBadgeEl) aiBadgeEl.classList.add('d-none');
    setPesertaFotoPreview('', 'Foto akan dihapus saat disimpan.', false);
}

// Otomatis matikan kamera jika modal Peserta ditutup
document.addEventListener('hidden.bs.modal', (ev) => {
    if (ev.target && ev.target.id === 'pesertaModal') {
        closePesertaCamera();
    }
});

function toggleInlineKelompok(forceState) {
    const wrap = document.getElementById('inlineKelompokWrap');
    const inp = document.getElementById('inlineKelompokInput');
    const msg = document.getElementById('inlineKelompokMsg');
    if (!wrap) return;
    const show = typeof forceState === 'boolean' ? forceState : wrap.classList.contains('d-none');
    wrap.classList.toggle('d-none', !show);
    if (show && inp) {
        inp.value = '';
        if (msg) { msg.className = 'd-block mt-1 text-muted'; msg.textContent = 'Tekan Enter atau klik Tambah untuk menyimpan ke daftar.'; }
        setTimeout(() => inp.focus(), 50);
    }
}

async function saveInlineKelompok() {
    const inp = document.getElementById('inlineKelompokInput');
    const btn = document.getElementById('inlineKelompokSaveBtn');
    const msg = document.getElementById('inlineKelompokMsg');
    const sel = document.getElementById('p_kelompok');
    const csrf = document.getElementById('p_csrf_token');
    if (!inp || !sel) return;
    const nama = inp.value.trim();
    if (!nama) {
        if (msg) { msg.className = 'd-block mt-1 text-danger'; msg.textContent = 'Nama kelompok wajib diisi.'; }
        inp.focus();
        return;
    }
    if (btn) btn.disabled = true;
    try {
        const fd = new FormData();
        fd.append('add_kelompok', '1');
        fd.append('csrf_token', csrf ? csrf.value : '');
        fd.append('nama_kelompok', nama);
        const res = await fetch('ppg/api/fragment.php?portal=admin', {
            method: 'POST',
            body: fd,
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'same-origin'
        });
        const json = await res.json();
        if (json.success && Array.isArray(json.list)) {
            sel.innerHTML = '<option value="">-- Pilih Kelompok --</option>';
            json.list.forEach(item => {
                const opt = document.createElement('option');
                opt.value = item;
                opt.textContent = item;
                sel.appendChild(opt);
            });
            sel.value = json.nama_kelompok || nama;
            toggleInlineKelompok(false);
        } else if (msg) {
            msg.className = 'd-block mt-1 text-danger';
            msg.textContent = json.message || 'Gagal menambahkan kelompok.';
        }
    } catch (err) {
        if (msg) { msg.className = 'd-block mt-1 text-danger'; msg.textContent = 'Gagal terhubung ke server.'; }
    } finally {
        if (btn) btn.disabled = false;
    }
}

function setKelompokSelectValue(val) {
    const sel = document.getElementById('p_kelompok');
    if (!sel) return;
    const v = (val || '').trim();
    if (v !== '' && !Array.from(sel.options).some(o => o.value === v)) {
        const opt = document.createElement('option');
        opt.value = v;
        opt.textContent = v;
        sel.appendChild(opt);
    }
    sel.value = v;
}

// ==================== IMPORT & TEMPLATE EXCEL PESERTA PPG (SheetJS CDN) ====================
function ensureXlsxLoaded() {
    if (typeof window.XLSX === 'undefined') {
        alert('Library Excel (SheetJS CDN) belum termuat. Pastikan perangkat terhubung ke internet lalu muat ulang halaman.');
        return false;
    }
    return true;
}

function downloadTemplatePesertaExcel() {
    if (!ensureXlsxLoaded()) return;
    const header = [
        'nama_lengkap', 'nama_panggilan', 'jenis_kelamin', 'tanggal_lahir',
        'kelompok', 'nama_orangtua', 'no_hp_orangtua',
        'alamat', 'status', 'catatan'
    ];
    const contohRows = [
        ['Ahmad Fauzan', 'Fauzan', 'L', '2016-05-14', 'Kelompok A', 'Bpk. Budi Santoso', '081234567890', 'Jl. Melati No. 12', 'aktif', 'Sudah lancar Iqro 4'],
        ['Siti Aisyah', 'Aisyah', 'P', '2019-08-20', 'Cabe Rawit 1', 'Ibu Rina', '085678901234', 'Jl. Mawar No. 5', 'aktif', '']
    ];
    const wsData = XLSX.utils.aoa_to_sheet([header, ...contohRows]);
    wsData['!cols'] = [
        { wch: 24 }, { wch: 15 }, { wch: 14 }, { wch: 14 },
        { wch: 16 }, { wch: 22 }, { wch: 16 },
        { wch: 26 }, { wch: 10 }, { wch: 24 }
    ];

    const panduan = [
        ['Kolom', 'Keterangan / Aturan Pengisian'],
        ['nama_lengkap', 'Wajib diisi'],
        ['nama_panggilan', 'Opsional'],
        ['jenis_kelamin', 'L (Laki-laki) atau P (Perempuan)'],
        ['tanggal_lahir', 'Format YYYY-MM-DD (contoh: 2016-05-14)'],
        ['kelompok', 'Opsional, nama kelompok baru otomatis masuk ke dropdown'],
        ['nama_orangtua', 'Opsional'],
        ['no_hp_orangtua', 'Opsional, format 08xxxxxxxxxx (untuk fitur WA Ortu di Portal BK)'],
        ['alamat', 'Opsional'],
        ['status', 'aktif / nonaktif / lulus (default: aktif)'],
        ['catatan', 'Opsional'],
        ['Catatan Jenjang', 'Jenjang PPG tidak perlu diisi di Excel — otomatis mengikuti kelas saat Enroll Siswa di Setting PPG Langkah 3']
    ];
    const wsPanduan = XLSX.utils.aoa_to_sheet(panduan);
    wsPanduan['!cols'] = [{ wch: 20 }, { wch: 68 }];

    const wb = XLSX.utils.book_new();
    XLSX.utils.book_append_sheet(wb, wsData, 'Data_Peserta_PPG');
    XLSX.utils.book_append_sheet(wb, wsPanduan, 'Panduan_Pengisian');
    XLSX.writeFile(wb, 'Template_Data_Peserta_PPG.xlsx');
}

function resetImportPesertaModal() {
    const f = document.getElementById('imp_excel_file'); if (f) f.value = '';
    const j = document.getElementById('imp_rows_json'); if (j) j.value = '[]';
    const tb = document.getElementById('imp_preview_tbody'); if (tb) tb.innerHTML = '';
    const pw = document.getElementById('imp_preview_wrap'); if (pw) pw.classList.add('d-none');
    const sb = document.getElementById('imp_status_bar');
    if (sb) { sb.className = 'small text-muted mb-2'; sb.textContent = 'Belum ada file yang dipilih.'; }
    const btn = document.getElementById('imp_submit_btn');
    if (btn) { btn.disabled = true; btn.innerHTML = '<i class="fas fa-upload me-1"></i> Mulai Import Data'; }
}

function normalizeExcelDate(val) {
    if (val === null || val === undefined || val === '') return '';
    if (typeof val === 'number' && window.XLSX && XLSX.SSF && XLSX.SSF.parse_date_code) {
        const d = XLSX.SSF.parse_date_code(val);
        if (d && d.y && d.m && d.d) {
            return String(d.y).padStart(4, '0') + '-' + String(d.m).padStart(2, '0') + '-' + String(d.d).padStart(2, '0');
        }
    }
    const s = String(val).trim();
    if (/^\d{4}-\d{2}-\d{2}$/.test(s)) return s;
    const m = s.match(/^(\d{1,2})[\/\-](\d{1,2})[\/\-](\d{4})$/);
    if (m) {
        return m[3] + '-' + m[2].padStart(2, '0') + '-' + m[1].padStart(2, '0');
    }
    return '';
}

function previewNormalizeJenjang(raw) {
    const val = String(raw || '').toLowerCase().trim();
    if (!val) return 'PAUD';
    const labels = {
        paud: 'Cabe Rawit / PAUD',
        sd_1: 'SD Kelas 1', sd_2: 'SD Kelas 2', sd_3: 'SD Kelas 3',
        sd_4: 'SD Kelas 4', sd_5: 'SD Kelas 5', sd_6: 'SD Kelas 6',
        smp_7: 'SMP Kelas 7', smp_8: 'SMP Kelas 8', smp_9: 'SMP Kelas 9',
        sma_10: 'SMA Kelas 10', sma_11: 'SMA Kelas 11', sma_12: 'SMA Kelas 12',
        remaja: 'Remaja', pra_nikah: 'Pra Nikah'
    };
    if (labels[val]) return labels[val];
    const clean = val.replace(/([a-z])([0-9])/gi, '$1 $2').replace(/([0-9])([a-z])/gi, '$1 $2').replace(/[^a-z0-9]+/g, ' ').trim();
    if (clean.includes('paud') || clean.includes('cabe') || clean.includes('usia dini') || /\btk\b/.test(clean)) return labels.paud;
    if (clean.includes('pra nikah') || clean.includes('pranikah') || clean.includes('nikah')) return labels.pra_nikah;
    if (clean.includes('remaja') && !clean.includes('pra remaja')) return labels.remaja;
    let m;
    if ((m = clean.match(/\b(10|11|12)\b/))) return labels['sma_' + m[1]];
    if ((m = clean.match(/\b(7|8|9)\b/))) return labels['smp_' + m[1]];
    if ((m = clean.match(/\b([1-6])\b/))) return labels['sd_' + m[1]];
    return labels.paud;
}

function escHtml(str) {
    return String(str || '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
}

function onExcelPesertaFileSelected(input) {
    if (!ensureXlsxLoaded()) { input.value = ''; return; }
    const file = input && input.files && input.files[0];
    if (!file) { resetImportPesertaModal(); return; }

    const sb = document.getElementById('imp_status_bar');
    if (sb) { sb.className = 'small text-primary mb-2'; sb.textContent = 'Membaca file Excel...'; }

    const reader = new FileReader();
    reader.onload = function(ev) {
        try {
            const data = new Uint8Array(ev.target.result);
            const wb = XLSX.read(data, { type: 'array' });
            const firstSheet = wb.Sheets[wb.SheetNames[0]];
            const rawRows = XLSX.utils.sheet_to_json(firstSheet, { defval: '' });

            const parsed = [];
            rawRows.forEach(row => {
                // Normalisasi nama kolom (fleksibel: huruf besar/kecil/spasi)
                const norm = {};
                Object.keys(row).forEach(k => {
                    const nk = String(k).toLowerCase().trim().replace(/[^a-z0-9]+/g, '_');
                    norm[nk] = row[k];
                });
                const nama = String(norm.nama_lengkap || norm.nama || norm.nama_peserta || norm.nama_murid || '').trim();
                if (!nama) return;
                parsed.push({
                    nama_lengkap: nama,
                    nama_panggilan: String(norm.nama_panggilan || norm.panggilan || '').trim(),
                    jenis_kelamin: String(norm.jenis_kelamin || norm.jk || norm.gender || 'L').trim(),
                    tanggal_lahir: normalizeExcelDate(norm.tanggal_lahir || norm.tgl_lahir || ''),
                    kelompok: String(norm.kelompok || norm.grup || '').trim(),
                    nama_orangtua: String(norm.nama_orangtua || norm.nama_orang_tua || norm.orang_tua || norm.wali || '').trim(),
                    no_hp_orangtua: String(norm.no_hp_orangtua || norm.no_hp || norm.hp || norm.wa || '').trim(),
                    alamat: String(norm.alamat || '').trim(),
                    status: String(norm.status || 'aktif').trim(),
                    catatan: String(norm.catatan || norm.keterangan || '').trim()
                });
            });

            document.getElementById('imp_rows_json').value = JSON.stringify(parsed);
            const tb = document.getElementById('imp_preview_tbody');
            const pw = document.getElementById('imp_preview_wrap');
            const btn = document.getElementById('imp_submit_btn');

            if (parsed.length === 0) {
                if (pw) pw.classList.add('d-none');
                if (btn) btn.disabled = true;
                if (sb) { sb.className = 'small text-danger fw-semibold mb-2'; sb.textContent = 'Tidak ditemukan baris valid. Pastikan header kolom menggunakan template (minimal kolom nama_lengkap).'; }
                return;
            }

            if (tb) {
                tb.innerHTML = parsed.slice(0, 100).map((r, i) => `
                    <tr>
                        <td class="text-muted">${i + 1}</td>
                        <td class="fw-semibold">${escHtml(r.nama_lengkap)}</td>
                        <td>${escHtml(r.nama_panggilan || '-')}</td>
                        <td>${escHtml(r.jenis_kelamin)}</td>
                        <td>${escHtml(r.tanggal_lahir || '-')}</td>
                        <td>${escHtml(r.kelompok || '-')}</td>
                        <td>${escHtml(r.nama_orangtua || '-')}${r.no_hp_orangtua ? ' · ' + escHtml(r.no_hp_orangtua) : ''}</td>
                        <td>${escHtml(r.status || 'aktif')}</td>
                    </tr>
                `).join('');
            }
            if (pw) pw.classList.remove('d-none');
            if (btn) {
                btn.disabled = false;
                btn.innerHTML = `<i class="fas fa-upload me-1"></i> Import ${parsed.length} Peserta`;
            }
            if (sb) {
                sb.className = 'small text-success fw-semibold mb-2';
                sb.textContent = `Ditemukan ${parsed.length} baris peserta siap diimpor` + (parsed.length > 100 ? ' (menampilkan 100 baris pertama).' : '.');
            }
        } catch (err) {
            resetImportPesertaModal();
            if (sb) { sb.className = 'small text-danger fw-semibold mb-2'; sb.textContent = 'Gagal membaca file Excel: ' + (err && err.message ? err.message : 'Format tidak didukung.'); }
        }
    };
    reader.readAsArrayBuffer(file);
}

let _currentDetailPeserta = null;

function previewPesertaFoto(src, nama) {
    if (!src) return;
    const img = document.getElementById('fp_img');
    const title = document.getElementById('fp_title');
    if (img) img.src = src;
    if (title) title.textContent = 'Foto: ' + (nama || 'Peserta PPG');
    new bootstrap.Modal(document.getElementById('fotoPreviewModal')).show();
}

function viewPesertaDetail(p) {
    _currentDetailPeserta = p;
    const nama = p.nama_lengkap || '-';
    const inisial = nama.trim().charAt(0).toUpperCase() || 'S';

    const fotoEl = document.getElementById('dt_foto');
    const avEl = document.getElementById('dt_avatar');
    if (p.foto) {
        if (fotoEl) { fotoEl.src = p.foto; fotoEl.classList.remove('d-none'); }
        if (avEl) avEl.classList.add('d-none');
    } else {
        if (fotoEl) { fotoEl.src = ''; fotoEl.classList.add('d-none'); }
        if (avEl) { avEl.textContent = inisial; avEl.classList.remove('d-none'); }
    }

    document.getElementById('dt_nama').textContent = nama;
    const pangEl = document.getElementById('dt_panggilan');
    if (pangEl) pangEl.textContent = p.nama_panggilan ? ('Panggilan: ' + p.nama_panggilan) : '';

    const jenEl = document.getElementById('dt_jenjang_badge');
    if (jenEl) {
        jenEl.textContent = p.jenjang_label || 'Belum di kelas';
        jenEl.className = 'badge ' + (p.jenjang_badge || 'bg-light text-dark');
    }
    const kelEl = document.getElementById('dt_kelompok_badge');
    if (kelEl) {
        if (p.kelompok) {
            kelEl.textContent = 'Kelompok: ' + p.kelompok;
            kelEl.classList.remove('d-none');
        } else {
            kelEl.classList.add('d-none');
        }
    }
    const stEl = document.getElementById('dt_status_badge');
    if (stEl) {
        const st = p.status || 'aktif';
        stEl.textContent = st.charAt(0).toUpperCase() + st.slice(1);
        stEl.className = 'badge ' + (st === 'aktif' ? 'bg-success' : (st === 'lulus' ? 'bg-info text-dark' : 'bg-secondary'));
    }

    document.getElementById('dt_jk').textContent = p.jenis_kelamin === 'P' ? 'Perempuan' : 'Laki-laki';
    document.getElementById('dt_tgl_lahir').textContent = p.tanggal_lahir || '-';
    document.getElementById('dt_usia').textContent = p.usia_text || '-';
    document.getElementById('dt_ortu').textContent = p.nama_orangtua || '-';
    document.getElementById('dt_hp').textContent = p.no_hp_orangtua || '-';
    document.getElementById('dt_alamat').textContent = p.alamat || '-';
    document.getElementById('dt_catatan').textContent = p.catatan || '-';

    const waBtn = document.getElementById('dt_wa_btn');
    if (waBtn) {
        let hp = String(p.no_hp_orangtua || '').replace(/[^0-9]/g, '');
        if (hp.startsWith('0')) hp = '62' + hp.slice(1);
        if (hp) {
            waBtn.href = 'https://wa.me/' + hp;
            waBtn.classList.remove('d-none');
        } else {
            waBtn.classList.add('d-none');
        }
    }

    const editBtn = document.getElementById('dt_btn_edit');
    if (editBtn) {
        editBtn.onclick = function() {
            const detModal = bootstrap.Modal.getInstance(document.getElementById('pesertaDetailModal'));
            if (detModal) detModal.hide();
            setTimeout(() => editPeserta(p), 220);
        };
    }

    new bootstrap.Modal(document.getElementById('pesertaDetailModal')).show();
}

function resetPesertaForm() {
    closePesertaCamera();
    _pesertaRawImage = null;
    document.getElementById('pesertaModalTitle').textContent = 'Tambah Peserta PPG';
    document.getElementById('peserta_id').value = 0;
    ['p_nama_lengkap','p_nama_panggilan','p_tanggal_lahir','p_nama_orangtua','p_no_hp_orangtua','p_alamat','p_catatan','p_foto_resized'].forEach(id => {
        const el = document.getElementById(id); if (el) el.value = '';
    });
    const f = document.getElementById('p_foto_file'); if (f) f.value = '';
    const fc = document.getElementById('p_foto_camera_input'); if (fc) fc.value = '';
    const h = document.getElementById('p_hapus_foto'); if (h) h.value = '0';
    const rc = document.getElementById('p_resize_controls'); if (rc) rc.classList.add('d-none');
    const aiS = document.getElementById('p_ai_status'); if (aiS) aiS.classList.add('d-none');
    const aiB = document.getElementById('p_ai_badge'); if (aiB) aiB.classList.add('d-none');
    setPesertaFotoPreview('', 'Ambil langsung dari kamera HP atau galeri. Otomatis dioptimalkan cahaya & di-resize.', false);
    setKelompokSelectValue('');
    toggleInlineKelompok(false);
    document.getElementById('p_jenis_kelamin').value = 'L';
    if (document.getElementById('p_jenjang')) document.getElementById('p_jenjang').value = '';
    document.getElementById('p_status').value = 'aktif';
}
function editPeserta(p) {
    closePesertaCamera();
    _pesertaRawImage = null;
    document.getElementById('pesertaModalTitle').textContent = 'Edit Peserta PPG';
    document.getElementById('peserta_id').value = p.id || 0;
    document.getElementById('p_nama_lengkap').value = p.nama_lengkap || '';
    document.getElementById('p_nama_panggilan').value = p.nama_panggilan || '';
    document.getElementById('p_jenis_kelamin').value = p.jenis_kelamin || 'L';
    document.getElementById('p_tanggal_lahir').value = p.tanggal_lahir || '';
    if (document.getElementById('p_jenjang')) document.getElementById('p_jenjang').value = p.jenjang || '';
    setKelompokSelectValue(p.kelompok || '');
    toggleInlineKelompok(false);
    document.getElementById('p_nama_orangtua').value = p.nama_orangtua || '';
    document.getElementById('p_no_hp_orangtua').value = p.no_hp_orangtua || '';
    document.getElementById('p_alamat').value = p.alamat || '';
    document.getElementById('p_status').value = p.status || 'aktif';
    document.getElementById('p_catatan').value = p.catatan || '';
    const f = document.getElementById('p_foto_file'); if (f) f.value = '';
    const fc = document.getElementById('p_foto_camera_input'); if (fc) fc.value = '';
    const r = document.getElementById('p_foto_resized'); if (r) r.value = '';
    const h = document.getElementById('p_hapus_foto'); if (h) h.value = '0';
    const rc = document.getElementById('p_resize_controls'); if (rc) rc.classList.add('d-none');
    const aiS = document.getElementById('p_ai_status'); if (aiS) aiS.classList.add('d-none');
    const aiB = document.getElementById('p_ai_badge'); if (aiB) aiB.classList.add('d-none');
    if (p.foto) {
        setPesertaFotoPreview(p.foto, 'Foto tersimpan. Ambil foto baru dari kamera atau galeri untuk mengganti.', true);
    } else {
        setPesertaFotoPreview('', 'Belum ada foto. Klik Ambil Foto (Kamera) atau Galeri.', false);
    }
    new bootstrap.Modal(document.getElementById('pesertaModal')).show();
}
function onSelectPengajarUser() {
    const sel = document.getElementById('g_user_id');
    const namaInput = document.getElementById('g_nama_lengkap');
    if (sel && namaInput && sel.selectedIndex > 0) {
        const nama = sel.options[sel.selectedIndex].getAttribute('data-nama') || '';
        if (nama) namaInput.value = nama;
    }
}
function resetPengajarForm() {
    document.getElementById('pengajarModalTitle').textContent = 'Tambah Pengajar PPG';
    document.getElementById('pengajar_id').value = 0;
    if (document.getElementById('g_user_id')) document.getElementById('g_user_id').value = '';
    ['g_nama_lengkap','g_gelar','g_bidang_materi','g_no_hp','g_alamat'].forEach(id => {
        const el = document.getElementById(id); if (el) el.value = '';
    });
    document.getElementById('g_jenis_kelamin').value = 'L';
    if (document.getElementById('g_jenjang_binaan')) document.getElementById('g_jenjang_binaan').value = 'semua';
    document.getElementById('g_status').value = 'aktif';
}
function editPengajar(g) {
    document.getElementById('pengajarModalTitle').textContent = 'Edit Pengajar PPG';
    document.getElementById('pengajar_id').value = g.id || 0;
    if (document.getElementById('g_user_id')) document.getElementById('g_user_id').value = g.linked_user_id || '';
    document.getElementById('g_nama_lengkap').value = g.nama_lengkap || '';
    document.getElementById('g_gelar').value = g.gelar || '';
    document.getElementById('g_jenis_kelamin').value = g.jenis_kelamin || 'L';
    if (document.getElementById('g_jenjang_binaan')) document.getElementById('g_jenjang_binaan').value = g.jenjang_binaan || 'semua';
    document.getElementById('g_bidang_materi').value = g.bidang_materi || '';
    document.getElementById('g_no_hp').value = g.no_hp || '';
    document.getElementById('g_alamat').value = g.alamat || '';
    document.getElementById('g_status').value = g.status || 'aktif';
    new bootstrap.Modal(document.getElementById('pengajarModal')).show();
}
function resetJadwalForm() {
    document.getElementById('jadwalModalTitle').textContent = 'Tambah Kelas PPG';
    document.getElementById('jadwal_id').value = 0;
    document.getElementById('j_nama_kelas').value = '';
    document.getElementById('j_jenjang').value = 'paud';
    if (document.getElementById('j_pengajar_user_id')) document.getElementById('j_pengajar_user_id').value = '0';
    if (document.getElementById('j_jam_mulai')) document.getElementById('j_jam_mulai').value = '16:00';
    if (document.getElementById('j_jam_selesai')) document.getElementById('j_jam_selesai').value = '17:30';
    if (document.getElementById('j_tempat')) document.getElementById('j_tempat').value = '';
    if (document.getElementById('j_materi')) document.getElementById('j_materi').value = '';
    document.querySelectorAll('.j-hari-cb').forEach(cb => { cb.checked = (cb.value === 'Minggu'); });
    document.querySelectorAll('.j-materi-cb').forEach(cb => { cb.checked = false; });
    document.getElementById('j_aktif').checked = true;
}
function editJadwal(j) {
    document.getElementById('jadwalModalTitle').textContent = 'Edit Setting Kelas PPG';
    document.getElementById('jadwal_id').value = j.id || 0;
    document.getElementById('j_nama_kelas').value = j.nama_kelas || '';
    document.getElementById('j_jenjang').value = j.jenjang || 'paud';
    if (document.getElementById('j_pengajar_user_id')) document.getElementById('j_pengajar_user_id').value = j.pengajar_user_id ? String(j.pengajar_user_id) : '0';
    if (document.getElementById('j_jam_mulai')) document.getElementById('j_jam_mulai').value = (j.jam_mulai || '16:00').substring(0, 5);
    if (document.getElementById('j_jam_selesai')) document.getElementById('j_jam_selesai').value = (j.jam_selesai || '17:30').substring(0, 5);
    if (document.getElementById('j_tempat')) document.getElementById('j_tempat').value = j.tempat || '';
    if (document.getElementById('j_materi')) document.getElementById('j_materi').value = j.materi || '';
    const hariArr = String(j.hari || '').split(',').map(s => s.trim()).map(s => s === 'Ahad' ? 'Minggu' : s);
    document.querySelectorAll('.j-hari-cb').forEach(cb => { cb.checked = hariArr.includes(cb.value); });
    const materiIds = Array.isArray(j.materi_ids) ? j.materi_ids.map(Number) : [];
    document.querySelectorAll('.j-materi-cb').forEach(cb => { cb.checked = materiIds.includes(Number(cb.value)); });
    document.getElementById('j_aktif').checked = Number(j.aktif) === 1;
    new bootstrap.Modal(document.getElementById('jadwalModal')).show();
}
function togglePengajarLinkField() {
    const roleEl = document.getElementById('u_role');
    const wrap = document.getElementById('u_pengajar_wrap');
    if (roleEl && wrap) {
        const opt = roleEl.options[roleEl.selectedIndex];
        wrap.style.display = (opt && opt.getAttribute('data-scope') === '1') ? '' : 'none';
    }
}
function toggleRolePerms(checked) {
    document.querySelectorAll('.role-perm-checkbox').forEach(cb => { if (!cb.disabled) cb.checked = checked; });
}
function resetRoleForm() {
    document.getElementById('roleModalTitle').textContent = 'Tambah Role Baru';
    document.getElementById('role_id').value = 0;
    document.getElementById('r_nama_role').value = '';
    const kodeEl = document.getElementById('r_kode_role');
    kodeEl.value = ''; kodeEl.readOnly = false;
    document.getElementById('r_deskripsi').value = '';
    const sc = document.getElementById('r_scope_kelas_saja');
    sc.checked = false; sc.disabled = false;
    document.querySelectorAll('.role-perm-checkbox').forEach(cb => { cb.checked = false; cb.disabled = false; });
}
function editRole(r) {
    document.getElementById('roleModalTitle').textContent = 'Edit Role: ' + (r.nama_role || '');
    document.getElementById('role_id').value = r.id || 0;
    document.getElementById('r_nama_role').value = r.nama_role || '';
    const kodeEl = document.getElementById('r_kode_role');
    kodeEl.value = r.kode_role || ''; kodeEl.readOnly = true;
    document.getElementById('r_deskripsi').value = r.deskripsi || '';
    const isAdminRole = r.kode_role === 'admin_ppg';
    const sc = document.getElementById('r_scope_kelas_saja');
    sc.checked = Number(r.scope_kelas_saja) === 1; sc.disabled = isAdminRole;
    const perms = Array.isArray(r.permissions_list) ? r.permissions_list : [];
    document.querySelectorAll('.role-perm-checkbox').forEach(cb => {
        cb.checked = isAdminRole || perms.includes(cb.value);
        cb.disabled = isAdminRole;
    });
    new bootstrap.Modal(document.getElementById('roleModal')).show();
}
function resetUserForm() {
    document.getElementById('userModalTitle').textContent = 'Tambah User PPG';
    document.getElementById('user_id').value = 0;
    document.getElementById('u_username').value = '';
    document.getElementById('u_nama_lengkap').value = '';
    document.getElementById('u_role').value = 'pengajar';
    if (document.getElementById('u_pengajar_id')) document.getElementById('u_pengajar_id').value = '';
    document.getElementById('u_jabatan').value = 'Pengajar PPG';
    document.getElementById('u_password').value = '';
    document.getElementById('u_password').required = true;
    togglePengajarLinkField();
}
function editUser(u) {
    document.getElementById('userModalTitle').textContent = 'Edit User & Role PPG';
    document.getElementById('user_id').value = u.id || 0;
    document.getElementById('u_username').value = u.username || '';
    document.getElementById('u_nama_lengkap').value = u.nama_lengkap || '';
    document.getElementById('u_role').value = u.role || 'admin_ppg';
    if (document.getElementById('u_pengajar_id')) document.getElementById('u_pengajar_id').value = u.pengajar_id || '';
    document.getElementById('u_jabatan').value = u.jabatan || '';
    document.getElementById('u_password').value = '';
    document.getElementById('u_password').required = false;
    togglePengajarLinkField();
    new bootstrap.Modal(document.getElementById('userModal')).show();
}
function setAllHadir() {
    document.querySelectorAll('.absensi-status-select').forEach(sel => sel.value = 'hadir');
}
function resetMateriForm() {
    document.getElementById('materiModalTitle').textContent = 'Tambah Materi / Kitab Hadits';
    document.getElementById('materi_id').value = 0;
    document.getElementById('m_kategori').value = 'hadist';
    document.getElementById('m_nama_materi').value = '';
    document.getElementById('m_jenjang').value = 'semua';
    document.getElementById('m_jumlah_halaman').value = 100;
    document.getElementById('m_keterangan').value = '';
    document.getElementById('m_aktif').checked = true;
    toggleInlineMateriKategori(false);
}
function editMateri(m) {
    document.getElementById('materiModalTitle').textContent = 'Edit Materi / Kitab Hadits';
    document.getElementById('materi_id').value = m.id || 0;
    document.getElementById('m_kategori').value = m.kategori || 'hadist';
    document.getElementById('m_nama_materi').value = m.nama_materi || '';
    document.getElementById('m_jenjang').value = m.jenjang || 'semua';
    document.getElementById('m_jumlah_halaman').value = m.jumlah_halaman || 1;
    document.getElementById('m_keterangan').value = m.keterangan || '';
    document.getElementById('m_aktif').checked = Number(m.aktif) === 1;
    const katSel = document.getElementById('m_kategori');
    if (katSel && m.kategori) {
        if (!Array.from(katSel.options).some(o => o.value === m.kategori)) {
            const opt = document.createElement('option');
            opt.value = m.kategori;
            opt.textContent = m.kategori;
            katSel.appendChild(opt);
        }
        katSel.value = m.kategori;
    }
    toggleInlineMateriKategori(false);
    new bootstrap.Modal(document.getElementById('materiModal')).show();
}
function toggleInlineMateriKategori(forceState) {
    const wrap = document.getElementById('inlineMateriKatWrap');
    const inp = document.getElementById('inlineMateriKatInput');
    const msg = document.getElementById('inlineMateriKatMsg');
    if (!wrap) return;
    const show = typeof forceState === 'boolean' ? forceState : wrap.classList.contains('d-none');
    wrap.classList.toggle('d-none', !show);
    if (show && inp) {
        inp.value = '';
        if (msg) { msg.className = 'd-block mt-1 text-muted'; msg.textContent = 'Ketik nama kategori baru lalu tekan Enter atau klik Tambah.'; }
        setTimeout(() => inp.focus(), 50);
    }
}
async function saveInlineMateriKategori() {
    const inp = document.getElementById('inlineMateriKatInput');
    const btn = document.getElementById('inlineMateriKatSaveBtn');
    const msg = document.getElementById('inlineMateriKatMsg');
    const sel = document.getElementById('m_kategori');
    const csrf = document.getElementById('m_csrf_token');
    if (!inp || !sel) return;
    const nama = inp.value.trim();
    if (!nama) {
        if (msg) { msg.className = 'd-block mt-1 text-danger'; msg.textContent = 'Nama kategori tidak boleh kosong.'; }
        inp.focus();
        return;
    }
    if (btn) btn.disabled = true;
    try {
        const fd = new FormData();
        fd.append('add_materi_kategori', '1');
        fd.append('csrf_token', csrf ? csrf.value : '');
        fd.append('nama_kategori', nama);
        const res = await fetch('ppg/api/fragment.php?portal=admin', {
            method: 'POST',
            body: fd,
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'same-origin'
        });
        const json = await res.json();
        if (json.success && json.list && typeof json.list === 'object') {
            sel.innerHTML = '';
            Object.keys(json.list).forEach(k => {
                const opt = document.createElement('option');
                opt.value = k;
                opt.textContent = json.list[k];
                sel.appendChild(opt);
            });
            sel.value = json.nama_kategori || nama;
            toggleInlineMateriKategori(false);
        } else if (msg) {
            msg.className = 'd-block mt-1 text-danger';
            msg.textContent = json.message || 'Gagal menambahkan kategori.';
        }
    } catch (err) {
        if (msg) { msg.className = 'd-block mt-1 text-danger'; msg.textContent = 'Gagal terhubung ke server.'; }
    } finally {
        if (btn) btn.disabled = false;
    }
}
function updateProgressRow(pid, maxHal) {
    const input = document.getElementById('hal_input_' + pid);
    if (!input) return;
    let val = parseInt(input.value, 10);
    if (isNaN(val) || val < 0) val = 0;
    if (val > maxHal) val = maxHal;
    const pct = Math.round((val / maxHal) * 1000) / 10;
    const pctText = document.getElementById('pct_text_' + pid);
    const statusText = document.getElementById('status_text_' + pid);
    const bar = document.getElementById('bar_' + pid);
    if (pctText) pctText.textContent = pct + '%';
    if (statusText) {
        statusText.textContent = pct >= 100 ? 'Khatam' : (val + ' hal');
        statusText.className = pct >= 100 ? 'text-success fw-semibold' : 'text-muted';
    }
    if (bar) {
        bar.style.width = pct + '%';
        bar.className = 'progress-bar ' + (pct >= 100 ? 'bg-success' : (pct >= 50 ? 'bg-info' : 'bg-warning'));
    }
}
function setKhatamRow(pid, maxHal) {
    const input = document.getElementById('hal_input_' + pid);
    if (input) { input.value = maxHal; }
    const selInp = document.getElementById('hal_selesai_' + pid);
    const modeInp = document.getElementById('hal_mode_grid_' + pid);
    if (selInp) selInp.value = maxHal > 1 ? ('1-' + maxHal) : '1';
    if (modeInp) modeInp.value = '1';
    const bw = document.getElementById('bolong_wrap_' + pid);
    if (bw) { bw.innerHTML = ''; bw.classList.add('d-none'); }
    updateProgressRow(pid, maxHal);
}
function toggleNaikKelasAksi() {
    const sel = document.getElementById('nk_aksi');
    const wrap = document.getElementById('nk_target_wrap');
    if (sel && wrap) {
        wrap.style.display = (sel.value === 'lulus') ? 'none' : '';
    }
}
function updateNkCount() {
    const cnt = document.querySelectorAll('.nk-checkbox:checked').length;
    const b = document.getElementById('nkCountBadge');
    if (b) b.textContent = cnt + ' murid dipilih';
}
function toggleAllNk(checked) {
    document.querySelectorAll('.nk-checkbox').forEach(cb => { cb.checked = checked; });
    updateNkCount();
}

let _activeEnrollJenjang = '';

function openEnrollModal(cls) {
    _activeEnrollJenjang = cls.jenjang || '';
    const jidEl = document.getElementById('enr_jadwal_id');
    if (jidEl) jidEl.value = cls.id || 0;
    const subEl = document.getElementById('enr_modal_sub');
    if (subEl) subEl.textContent = (cls.nama_kelas || '-') + ' · ' + (cls.jenjang_label || '');
    const namaEl = document.getElementById('enr_kelas_nama');
    if (namaEl) namaEl.textContent = (cls.nama_kelas || '-') + ' (' + (cls.jenjang_label || '') + ')';
    const metaEl = document.getElementById('enr_kelas_meta');
    if (metaEl) metaEl.textContent = 'Pengajar: ' + (cls.nama_pengajar || 'Belum diatur') + ' · Jadwal: ' + (cls.jadwal || '-');

    const selectedSet = new Set((cls.anggota_ids || []).map(Number));
    document.querySelectorAll('.mapping-checkbox').forEach(cb => {
        cb.checked = selectedSet.has(Number(cb.value));
    });

    const searchInp = document.getElementById('mappingSearchInput');
    if (searchInp) searchInp.value = '';
    const jenjangSel = document.getElementById('mappingJenjangFilter');
    if (jenjangSel) jenjangSel.value = '';
    const matchBtn = document.getElementById('enr_btn_match_jenjang');
    if (matchBtn) matchBtn.style.display = (_activeEnrollJenjang && _activeEnrollJenjang !== 'semua') ? '' : 'none';

    filterMappingList();
    updateMappingCount();
    new bootstrap.Modal(document.getElementById('enrollKelasModal')).show();
}

function selectEnrollByClassJenjang() {
    if (!_activeEnrollJenjang || _activeEnrollJenjang === 'semua') return;
    selectMappingByJenjang(_activeEnrollJenjang);
}

function updateMappingCount() {
    const count = document.querySelectorAll('.mapping-checkbox:checked').length;
    const badge = document.getElementById('mappingCountBadge');
    if (badge) badge.textContent = count + ' murid terpilih';
}
function toggleAllMapping(checked) {
    document.querySelectorAll('.mapping-item').forEach(item => {
        if (item.style.display !== 'none') {
            const cb = item.querySelector('.mapping-checkbox');
            if (cb) cb.checked = checked;
        }
    });
    updateMappingCount();
}
function selectMappingByJenjang(jenjang) {
    document.querySelectorAll('.mapping-item').forEach(item => {
        const cb = item.querySelector('.mapping-checkbox');
        if (cb && item.getAttribute('data-jenjang') === jenjang) cb.checked = true;
    });
    updateMappingCount();
}
function filterMappingList() {
    const q = (document.getElementById('mappingSearchInput')?.value || '').toLowerCase().trim();
    const jf = (document.getElementById('mappingJenjangFilter')?.value || '').trim();
    document.querySelectorAll('.mapping-item').forEach(item => {
        const name = item.getAttribute('data-name') || '';
        const jen = item.getAttribute('data-jenjang') || '';
        const matchQ = (q === '' || name.includes(q));
        const matchJ = (jf === '' || jen === jf);
        item.style.display = (matchQ && matchJ) ? '' : 'none';
    });
}
function openMusyawarohModal(u) {
    document.getElementById('ms_id').value = u.id || 0;
    document.getElementById('ms_judul').textContent = u.judul_usulan || '-';
    document.getElementById('ms_meta').textContent = 'Pengusul: ' + (u.pengusul_nama || '-') + (u.nama_kelas ? ' · Kelas: ' + u.nama_kelas : '') + ' · Tanggal: ' + (u.tanggal_usulan || '-');
    document.getElementById('ms_uraian').textContent = u.uraian_usulan || '';
    document.getElementById('ms_status').value = u.status || 'diagendakan';
    document.getElementById('ms_periode').value = u.periode_musyawaroh || '';
    document.getElementById('ms_keputusan').value = u.keputusan_musyawaroh || '';
    new bootstrap.Modal(document.getElementById('musyawarohModal')).show();
}
function exportMusyawarohExcel(rows) {
    if (!Array.isArray(rows) || rows.length === 0) {
        alert('Belum ada data usulan musyawaroh untuk diexport.');
        return;
    }
    if (typeof XLSX === 'undefined') {
        alert('Library Excel (SheetJS) belum termuat. Pastikan koneksi internet aktif lalu coba lagi.');
        return;
    }
    const header = ['No', 'Tanggal', 'Periode Forum', 'Pengusul', 'Kelas', 'Kategori', 'Prioritas', 'Judul Usulan', 'Uraian Usulan', 'Saran/Solusi', 'Status', 'Keputusan Musyawaroh'];
    const aoa = [header].concat(rows.map(r => [
        r.no, r.tanggal, r.periode, r.pengusul, r.kelas, r.kategori, r.prioritas, r.judul, r.uraian, r.solusi, r.status, r.keputusan
    ]));
    const ws = XLSX.utils.aoa_to_sheet(aoa);
    ws['!cols'] = [
        { wch: 5 }, { wch: 12 }, { wch: 22 }, { wch: 20 }, { wch: 16 }, { wch: 20 },
        { wch: 10 }, { wch: 30 }, { wch: 42 }, { wch: 30 }, { wch: 18 }, { wch: 38 }
    ];
    const wb = XLSX.utils.book_new();
    XLSX.utils.book_append_sheet(wb, ws, 'Usulan Musyawaroh');
    const tgl = new Date().toISOString().slice(0, 10);
    XLSX.writeFile(wb, 'Rekap_Usulan_Musyawaroh_PPG_' + tgl + '.xlsx');
}
function exportLaporanPpgExcel() {
    const el = document.getElementById('laporanExportData');
    if (!el) return;
    let payload = null;
    try { payload = JSON.parse(el.textContent || '{}'); } catch (e) { payload = null; }
    if (!payload || !Array.isArray(payload.rows) || payload.rows.length === 0) {
        alert('Belum ada data pada laporan ini untuk diexport.');
        return;
    }
    if (typeof XLSX === 'undefined') {
        alert('Library Excel (SheetJS) belum termuat. Pastikan koneksi internet aktif lalu coba lagi.');
        return;
    }
    const aoa = [payload.headers].concat(payload.rows);
    const ws = XLSX.utils.aoa_to_sheet(aoa);
    const wb = XLSX.utils.book_new();
    const sheetName = String(payload.tab || 'Laporan').substring(0, 28);
    XLSX.utils.book_append_sheet(wb, ws, sheetName);
    const tgl = new Date().toISOString().slice(0, 10);
    XLSX.writeFile(wb, 'Laporan_PPG_' + sheetName + '_' + tgl + '.xlsx');
}
</script>
<?php include __DIR__ . '/views/ppg_capaian_grid_modal.php'; ?>
</body>
</html>
