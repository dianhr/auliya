<?php
/**
 * Portal Khusus Pengajar PPG (SPA Modular — Modern Mobile-First UI)
 */
require_once __DIR__ . '/controllers/PpgController.php';
require_once __DIR__ . '/views/ppg_layout.php';

$ppg = new PpgController();
if (!$ppg->isLoggedIn()) {
    header("Location: ppg.php");
    exit;
}

$canAbsensi = $ppg->hasPermission('absensi_input');
$canCapaian = $ppg->hasPermission('kurikulum_capaian');
$canPeserta = $ppg->hasPermission('peserta') || $canAbsensi || $canCapaian;
$canNaikKelas = $canAbsensi || $canCapaian || $ppg->hasPermission('mapping');
$canEskul = $canAbsensi || $canCapaian || $ppg->hasPermission('bk_lapor');
$canUsulan = $canAbsensi || $canCapaian || $ppg->hasPermission('bk_lapor');
$canLaporBk = $ppg->hasPermission('bk_lapor') || $ppg->hasPermission('bk_dashboard');
if (!$canAbsensi && !$canCapaian && !$canLaporBk) {
    header("Location: " . $ppg->defaultPortalUrl());
    exit;
}

$csrfToken = $ppg->generateCSRFToken();
$currentUser = $ppg->currentUser();
$canOpenAdmin = $ppg->isAdminPpg() || $ppg->hasPermission('dashboard');

$allowedPages = [];
if ($canAbsensi) $allowedPages[] = 'absensi';
if ($canCapaian) $allowedPages[] = 'capaian';
if ($canPeserta) $allowedPages[] = 'peserta';
if ($canNaikKelas) $allowedPages[] = 'naik_kelas';
if ($canEskul) $allowedPages[] = 'eskul';
if ($canUsulan) $allowedPages[] = 'usulan';
if ($canLaporBk) $allowedPages[] = 'lapor_bk';

$page = $_GET['page'] ?? $allowedPages[0];
if (!in_array($page, $allowedPages, true)) {
    $page = $allowedPages[0];
}

$namaUser = $currentUser['nama_lengkap'] ?? 'Pengajar';
$inisialUser = strtoupper(substr(trim($namaUser), 0, 1));
$jmlBalasanBk = $canLaporBk ? count($ppg->getBkBalasanUntukPengajar()) : 0;
$allActiveKelasSwitch = $ppg->getAllActiveJadwalPublic();
$activeSessionKelasId = $ppg->getActiveJadwalId();
$activeSessionKelasNama = '';
foreach ($allActiveKelasSwitch as $aks) {
    if ((int)$aks['id'] === $activeSessionKelasId) {
        $activeSessionKelasNama = $aks['nama_kelas'] . ' (' . PpgController::jenjangLabel($aks['jenjang']) . ')';
        break;
    }
}

ppgRenderHead('Portal Pengajar PPG - Gapura Panca Waluya Jawa Barat', '#0f4c3a', '#166534', '#0a3628');
?>
<style>
    /* ==================== TEMA JAWA BARAT & GAPURA PANCA WALUYA (PORTAL PENGAJAR) ==================== */
    :root {
        --jabar-green: #0f4c3a;
        --jabar-green-mid: #166534;
        --jabar-gold: #d4a017;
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
    }
    .ppg-nav-link.active {
        background: linear-gradient(90deg, rgba(212, 160, 23, 0.28) 0%, rgba(212, 160, 23, 0.08) 100%);
        border-left-color: var(--jabar-gold);
        color: #fef9c3 !important;
        font-weight: 600;
    }
    .ppg-nav-link.active i { color: #facc15; }
    .pg-hero-card {
        background: linear-gradient(145deg, #07291e 0%, #0f4c3a 55%, #166534 100%);
        color: #fff;
        border-radius: 18px;
        padding: 16px 18px;
        border: 1.5px solid rgba(250, 204, 21, 0.45);
        box-shadow: 0 10px 26px rgba(7, 41, 30, 0.22);
        position: relative;
        overflow: hidden;
    }
    .pg-hero-card::after {
        content: "";
        position: absolute;
        bottom: -6px;
        left: 0;
        right: 0;
        height: 62px;
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 600 120' preserveAspectRatio='none'%3E%3Cpath d='M0,120 L0,92 L42,92 L42,74 Q58,52 74,74 L74,92 L125,92 L125,68 C125,35 170,18 190,4 C210,18 255,35 255,68 L255,92 L292,92 L292,50 L300,32 L308,50 L308,92 L345,92 L345,68 C345,35 390,18 410,4 C430,18 475,35 475,68 L475,92 L526,92 L526,74 Q542,52 558,74 L558,92 L600,92 L600,120 Z' fill='%23facc15' fill-opacity='0.12'/%3E%3C/svg%3E");
        background-size: cover;
        background-repeat: no-repeat;
        pointer-events: none;
    }
    .pg-hero-card > * { position: relative; z-index: 1; }
    .pg-card {
        background: #ffffff;
        border: 1px solid rgba(15, 76, 58, 0.12);
        border-top: 3px solid var(--jabar-green);
        border-radius: 16px;
        box-shadow: 0 3px 14px rgba(15, 76, 58, 0.06);
    }
    .pg-student-card {
        background: #ffffff;
        border: 1px solid rgba(212, 160, 23, 0.25);
        border-radius: 16px;
        padding: 14px;
        margin-bottom: 10px;
        box-shadow: 0 2px 10px rgba(15, 76, 58, 0.05);
        transition: border-color 0.15s ease, box-shadow 0.15s ease;
    }
    .pg-student-card:hover {
        border-color: var(--jabar-gold);
    }
    .pg-avatar {
        width: 38px;
        height: 38px;
        border-radius: 12px;
        background: linear-gradient(135deg, #fef3c7, #fde68a);
        color: #0f4c3a;
        border: 1px solid rgba(212, 160, 23, 0.45);
        font-weight: 700;
        font-size: 15px;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }
    .pw-mini-strip {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 6px;
        padding: 8px 12px;
        margin-bottom: 12px;
        border-radius: 14px;
        background: linear-gradient(135deg, rgba(15, 76, 58, 0.08), rgba(212, 160, 23, 0.12));
        border: 1px solid rgba(212, 160, 23, 0.35);
        font-size: 11px;
        color: #0f4c3a;
    }
    .pw-mini-pill {
        display: inline-block;
        padding: 2px 8px;
        border-radius: 999px;
        background: #ffffff;
        border: 1px solid rgba(212, 160, 23, 0.45);
        color: #0f4c3a;
        font-weight: 600;
        font-size: 10px;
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
    /* Segmented 1-tap attendance pills */
    .att-group {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 6px;
    }
    .att-radio {
        display: none;
    }
    .att-pill {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        padding: 8px 4px;
        border-radius: 12px;
        border: 1.5px solid #e2e8f0;
        background: #f8fafc;
        color: #64748b;
        font-size: 12px;
        font-weight: 600;
        cursor: pointer;
        user-select: none;
        transition: all 0.15s ease;
        min-height: 44px;
    }
    .att-pill small {
        font-size: 10px;
        font-weight: 500;
        opacity: 0.85;
    }
    .att-radio[value="hadir"]:checked + .att-pill {
        background: #ecfdf5;
        border-color: #10b981;
        color: #047857;
        box-shadow: 0 2px 8px rgba(16, 185, 129, 0.2);
    }
    .att-radio[value="izin"]:checked + .att-pill {
        background: #eff6ff;
        border-color: #3b82f6;
        color: #1d4ed8;
        box-shadow: 0 2px 8px rgba(59, 130, 246, 0.2);
    }
    .att-radio[value="sakit"]:checked + .att-pill {
        background: #fffbeb;
        border-color: #f59e0b;
        color: #b45309;
        box-shadow: 0 2px 8px rgba(245, 158, 11, 0.2);
    }
    .att-radio[value="alfa"]:checked + .att-pill {
        background: #fef2f2;
        border-color: #ef4444;
        color: #b91c1c;
        box-shadow: 0 2px 8px rgba(239, 68, 68, 0.2);
    }
    /* Live summary chips */
    .pg-stat-strip {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 6px;
    }
    .pg-stat-chip {
        background: #fff;
        border-radius: 12px;
        padding: 8px 6px;
        text-align: center;
        border: 1px solid #e5eef0;
    }
    .pg-stat-chip .num {
        font-size: 1.15rem;
        font-weight: 800;
        line-height: 1.1;
    }
    .pg-stat-chip .lbl {
        font-size: 11px;
        color: #64748b;
    }
    /* Stepper buttons for Capaian Materi */
    .cap-stepper {
        display: flex;
        align-items: center;
        gap: 6px;
    }
    .cap-step-btn {
        width: 40px;
        height: 40px;
        border-radius: 12px;
        border: 1.5px solid #cbd5e1;
        background: #f8fafc;
        color: #0f766e;
        font-size: 18px;
        font-weight: 700;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }
    .cap-step-btn:active {
        transform: scale(0.94);
        background: #ccfbf1;
    }
    .cap-input {
        width: 74px;
        height: 40px;
        text-align: center;
        font-weight: 700;
        border-radius: 12px !important;
        border: 1.5px solid #cbd5e1;
    }
    .cap-khatam-btn {
        height: 40px;
        border-radius: 12px;
        font-size: 12px;
        font-weight: 600;
        padding: 0 12px;
        white-space: nowrap;
    }
    /* Sticky save bar on mobile */
    .pg-sticky-save {
        position: sticky;
        bottom: 14px;
        z-index: 20;
        margin-top: 14px;
    }
    @media (max-width: 991.98px) {
        .pg-sticky-save {
            bottom: calc(74px + env(safe-area-inset-bottom));
        }
        .ppg-main {
            padding: 12px 12px calc(105px + env(safe-area-inset-bottom));
        }
    }
    .pg-save-btn {
        background: linear-gradient(135deg, #0f4c3a 0%, #166534 100%);
        color: #fff;
        border: 1px solid #d4a017;
        border-radius: 14px;
        padding: 13px 20px;
        font-weight: 700;
        font-size: 15px;
        box-shadow: 0 8px 20px rgba(15, 76, 58, 0.32);
        width: 100%;
    }
    .pg-save-btn:hover {
        color: #fef9c3;
        filter: brightness(1.06);
    }
    .ppg-bottom-nav {
        border-top: 2px solid rgba(212, 160, 23, 0.45);
        border-radius: 20px 20px 0 0;
        box-shadow: 0 -6px 24px rgba(15, 76, 58, 0.12);
    }
    .ppg-bottom-nav a.active {
        color: #0f4c3a;
        background: rgba(212, 160, 23, 0.18);
        border-radius: 12px;
    }
</style>

<div class="ppg-sidebar-overlay" id="ppgOverlay"></div>

<header class="ppg-topbar">
    <div class="d-flex align-items-center gap-2">
        <button type="button" class="btn btn-link text-white p-1" id="ppgMenuBtn" aria-label="Buka/Tutup Menu">
            <i class="fas fa-bars fa-lg"></i>
        </button>
        <img src="config/auliya.jpeg" alt="Logo" width="36" height="36" class="rounded-circle bg-white p-1 border border-2 border-warning" style="object-fit: contain;">
        <div>
            <div class="fw-bold lh-1 d-flex align-items-center gap-1">
                <span>Pengajar PPG</span>
                <span class="badge bg-warning text-dark d-none d-sm-inline" style="font-size: 9px;">PESANTREN REMAJA</span>
            </div>
            <small class="opacity-75" style="font-size: 11px; color: #fef3c7 !important;">Pondok Pesantren Auliya · <?= $ppg->escape($namaUser) ?></small>
        </div>
    </div>
    <div class="d-flex align-items-center gap-2">
        <button type="button" class="btn btn-sm btn-warning fw-semibold rounded-pill px-3 d-none ppg-install-btn">
            <i class="fas fa-download"></i><span class="ms-1">Install</span>
        </button>
        <div class="rounded-circle bg-white text-success fw-bold d-flex align-items-center justify-content-center" style="width:34px;height:34px;font-size:14px;">
            <?= $ppg->escape($inisialUser) ?>
        </div>
    </div>
</header>

<aside class="ppg-sidebar" id="ppgSidebar">
    <div class="d-flex d-lg-none align-items-center justify-content-between px-2 pb-3 mb-3 border-bottom border-light border-opacity-25">
        <div>
            <div class="fw-bold small lh-sm"><?= $ppg->escape($namaUser) ?></div>
            <span class="badge bg-info text-dark mt-1" style="font-size: 10px;"><?= $ppg->escape($ppg->currentRoleName()) ?></span>
        </div>
        <button type="button" class="btn btn-sm btn-outline-light border-0" id="ppgCloseSidebarBtn"><i class="fas fa-times fa-lg"></i></button>
    </div>

    <div class="small text-uppercase opacity-50 px-3 mb-2" style="font-size: 11px; letter-spacing: 0.8px;">Menu Pengajar</div>
    <?php if ($canAbsensi): ?>
        <a href="ppg_pengajar.php?page=absensi" data-spa-link data-spa-nav="absensi" class="ppg-nav-link <?= $page === 'absensi' ? 'active' : '' ?>">
            <i class="fas fa-clipboard-check"></i><span>Absensi Santri</span>
        </a>
    <?php endif; ?>
    <?php if ($canCapaian): ?>
        <a href="ppg_pengajar.php?page=capaian" data-spa-link data-spa-nav="capaian" class="ppg-nav-link <?= $page === 'capaian' ? 'active' : '' ?>">
            <i class="fas fa-book-open"></i><span>Capaian Materi</span>
        </a>
    <?php endif; ?>
    <?php if ($canPeserta): ?>
        <a href="ppg_pengajar.php?page=peserta" data-spa-link data-spa-nav="peserta" class="ppg-nav-link <?= $page === 'peserta' ? 'active' : '' ?>">
            <i class="fas fa-children"></i><span>Data Murid PPG</span>
        </a>
    <?php endif; ?>
    <?php if ($canNaikKelas): ?>
        <a href="ppg_pengajar.php?page=naik_kelas" data-spa-link data-spa-nav="naik_kelas" class="ppg-nav-link <?= $page === 'naik_kelas' ? 'active' : '' ?>">
            <i class="fas fa-graduation-cap"></i><span>Naik Kelas</span>
        </a>
    <?php endif; ?>
    <?php if ($canEskul): ?>
        <a href="ppg_pengajar.php?page=eskul" data-spa-link data-spa-nav="eskul" class="ppg-nav-link <?= $page === 'eskul' ? 'active' : '' ?>">
            <i class="fas fa-trophy"></i><span>Ekstrakurikuler</span>
        </a>
    <?php endif; ?>
    <?php if ($canUsulan): ?>
        <a href="ppg_pengajar.php?page=usulan" data-spa-link data-spa-nav="usulan" class="ppg-nav-link <?= $page === 'usulan' ? 'active' : '' ?>">
            <i class="fas fa-lightbulb"></i><span>Usulan Musyawaroh</span>
        </a>
    <?php endif; ?>
    <?php if ($canLaporBk): ?>
        <a href="ppg_pengajar.php?page=lapor_bk" data-spa-link data-spa-nav="lapor_bk" class="ppg-nav-link justify-content-between <?= $page === 'lapor_bk' ? 'active' : '' ?>">
            <span class="d-flex align-items-center gap-2"><i class="fas fa-comments"></i><span>Lapor &amp; Balasan BK</span></span>
            <?php if ($jmlBalasanBk > 0): ?>
                <span class="badge bg-danger rounded-pill"><?= $jmlBalasanBk ?></span>
            <?php endif; ?>
        </a>
    <?php endif; ?>

    <hr class="border-light opacity-25 my-3">
    <?php if ($canOpenAdmin): ?>
        <a href="ppg_admin.php" class="ppg-nav-link text-light">
            <i class="fas fa-arrow-left"></i><span>Kembali ke Portal Admin</span>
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

<main class="ppg-main">
    <div style="max-width: 760px; margin: 0 auto;">
        <!-- Strip Ringkas Pesantren Remaja & Panca Waluya (Mobile-Friendly) -->
        <div class="pw-mini-strip">
            <div class="fw-bold d-flex align-items-center gap-1">
                <i class="fas fa-mosque text-warning"></i>
                <span>Pesantren Remaja Auliya · Panca Waluya</span>
            </div>
            <div class="d-flex flex-wrap gap-1">
                <span class="pw-mini-pill">Cageur</span>
                <span class="pw-mini-pill">Bageur</span>
                <span class="pw-mini-pill">Bener</span>
                <span class="pw-mini-pill">Pinter</span>
                <span class="pw-mini-pill">Singer</span>
            </div>
        </div>

        <?php if (!empty($allActiveKelasSwitch)): ?>
        <!-- Bar Kelas Mengajar Aktif (Bisa Ganti Kelas Kapan Saja) -->
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 px-3 py-2 mb-3 rounded-3 bg-white border" style="border-color: rgba(212,160,23,0.45) !important; box-shadow: 0 2px 8px rgba(15,76,58,0.06);">
            <div class="small d-flex align-items-center gap-2">
                <span class="badge bg-success rounded-pill"><i class="fas fa-chalkboard-user me-1"></i>Kelas Mengajar</span>
                <span class="fw-bold text-dark" id="activeKelasLabel">
                    <?= $activeSessionKelasNama !== '' ? $ppg->escape($activeSessionKelasNama) : 'Sesuai Kelas Ampu' ?>
                </span>
            </div>
            <form method="post" data-spa-form class="d-flex align-items-center gap-1" id="switchKelasForm" onsubmit="syncSwitchKelasCurrentPage()">
                <input type="hidden" name="csrf_token" value="<?= $ppg->escape($csrfToken) ?>">
                <input type="hidden" name="set_active_jadwal" value="1">
                <input type="hidden" name="current_page" id="switch_current_page" value="<?= $ppg->escape($page) ?>">
                <select name="jadwal_id" id="switch_jadwal_id" class="form-select form-select-sm rounded-3" style="max-width: 210px; font-size: 12px;"
                        onchange="onSwitchActiveKelasChange(this)">
                    <option value="0">-- Default Kelas Ampu --</option>
                    <?php foreach ($allActiveKelasSwitch as $aks): ?>
                        <option value="<?= (int)$aks['id'] ?>" <?= (int)$aks['id'] === $activeSessionKelasId ? 'selected' : '' ?>>
                            <?= $ppg->escape($aks['nama_kelas']) ?> (<?= PpgController::jenjangLabel($aks['jenjang']) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </form>
        </div>
        <?php endif; ?>
    </div>
    <div id="ppgSpaView" data-portal="pengajar" data-base-page="ppg_pengajar.php" style="max-width: 760px; margin: 0 auto;">
        <?php include __DIR__ . '/ppg/modules/pengajar/' . $page . '.php'; ?>
    </div>
</main>

<nav class="ppg-bottom-nav d-lg-none" aria-label="Navigasi Pengajar">
    <?php if ($canAbsensi): ?>
        <a href="ppg_pengajar.php?page=absensi" data-spa-link data-spa-nav="absensi" class="<?= $page === 'absensi' ? 'active' : '' ?>">
            <i class="fas fa-clipboard-check"></i><span>Absensi</span>
        </a>
    <?php endif; ?>
    <?php if ($canCapaian): ?>
        <a href="ppg_pengajar.php?page=capaian" data-spa-link data-spa-nav="capaian" class="<?= $page === 'capaian' ? 'active' : '' ?>">
            <i class="fas fa-book-open"></i><span>Capaian</span>
        </a>
    <?php endif; ?>
    <?php if ($canNaikKelas): ?>
        <a href="ppg_pengajar.php?page=naik_kelas" data-spa-link data-spa-nav="naik_kelas" class="<?= $page === 'naik_kelas' ? 'active' : '' ?>">
            <i class="fas fa-graduation-cap"></i><span>Naik Kelas</span>
        </a>
    <?php endif; ?>
    <?php if ($canLaporBk): ?>
        <a href="ppg_pengajar.php?page=lapor_bk" data-spa-link data-spa-nav="lapor_bk" class="position-relative <?= $page === 'lapor_bk' ? 'active' : '' ?>">
            <i class="fas fa-comments"></i><span>BK<?= $jmlBalasanBk > 0 ? ' (' . $jmlBalasanBk . ')' : '' ?></span>
        </a>
    <?php endif; ?>
    <button type="button" id="ppgBottomMenuBtn">
        <i class="fas fa-bars"></i><span>Menu</span>
    </button>
</nav>

<?php ppgRenderFooterScripts(true); ?>
<script>
function updateAbsensiCounters() {
    const counts = { hadir: 0, izin: 0, sakit: 0, alfa: 0 };
    document.querySelectorAll('.att-radio:checked').forEach(r => {
        if (counts[r.value] !== undefined) counts[r.value]++;
    });
    Object.keys(counts).forEach(k => {
        const el = document.getElementById('cnt_' + k);
        if (el) el.textContent = counts[k];
    });
}
function setAllHadir() {
    document.querySelectorAll('.att-radio[value="hadir"]').forEach(r => { r.checked = true; });
    updateAbsensiCounters();
}
function getWeeklyMaxHari() {
    const el = document.getElementById('wk_jumlah_hari');
    let v = el ? parseInt(el.value, 10) : 3;
    if (isNaN(v) || v < 1) v = 1;
    if (v > 7) v = 7;
    if (el) el.value = v;
    return v;
}
function stepWeeklyHari(delta) {
    const el = document.getElementById('wk_jumlah_hari');
    if (!el) return;
    let v = parseInt(el.value, 10);
    if (isNaN(v)) v = 3;
    el.value = Math.max(1, Math.min(7, v + delta));
    onWeeklyHariChange();
}
function onWeeklyHariChange() {
    const maxH = getWeeklyMaxHari();
    document.querySelectorAll('.wk-student-row').forEach(row => {
        const pid = parseInt(row.getAttribute('data-pid'), 10);
        recalcWeeklyRow(pid, maxH);
    });
}
function stepWeeklyField(pid, field, delta) {
    const el = document.getElementById('wk_' + field + '_' + pid);
    if (!el) return;
    const maxH = getWeeklyMaxHari();
    let v = parseInt(el.value, 10);
    if (isNaN(v)) v = 0;
    el.value = Math.max(0, Math.min(maxH, v + delta));
    recalcWeeklyRow(pid, maxH, field);
}
function recalcWeeklyRow(pid, maxHariArg, changedField) {
    const maxH = maxHariArg || getWeeklyMaxHari();
    const hEl = document.getElementById('wk_hadir_' + pid);
    const iEl = document.getElementById('wk_izin_' + pid);
    const sEl = document.getElementById('wk_sakit_' + pid);
    if (!hEl || !iEl || !sEl) return;

    let h = Math.max(0, Math.min(maxH, parseInt(hEl.value, 10) || 0));
    let iz = Math.max(0, Math.min(maxH, parseInt(iEl.value, 10) || 0));
    let sk = Math.max(0, Math.min(maxH, parseInt(sEl.value, 10) || 0));

    // Jika total melebihi jumlah hari, kurangi field lain agar tetap valid
    let overflow = (h + iz + sk) - maxH;
    if (overflow > 0) {
        if (changedField === 'hadir') {
            const cutI = Math.min(iz, overflow); iz -= cutI; overflow -= cutI;
            const cutS = Math.min(sk, overflow); sk -= cutS; overflow -= cutS;
        } else if (changedField === 'izin') {
            const cutH = Math.min(h, overflow); h -= cutH; overflow -= cutH;
            const cutS = Math.min(sk, overflow); sk -= cutS; overflow -= cutS;
        } else if (changedField === 'sakit') {
            const cutI = Math.min(iz, overflow); iz -= cutI; overflow -= cutI;
            const cutH = Math.min(h, overflow); h -= cutH; overflow -= cutH;
        } else {
            const cutS = Math.min(sk, overflow); sk -= cutS; overflow -= cutS;
            const cutI = Math.min(iz, overflow); iz -= cutI; overflow -= cutI;
            const cutH = Math.min(h, overflow); h -= cutH; overflow -= cutH;
        }
    }
    hEl.value = h; iEl.value = iz; sEl.value = sk;
    const alfa = Math.max(0, maxH - (h + iz + sk));
    const badge = document.getElementById('wk_alfa_badge_' + pid);
    if (badge) {
        badge.textContent = 'Alfa: ' + alfa;
        badge.className = 'badge rounded-pill ' + (alfa > 0 ? 'bg-danger' : 'bg-light text-muted border');
    }
}
function setWeeklyAllHadir() {
    const maxH = getWeeklyMaxHari();
    document.querySelectorAll('.wk-student-row').forEach(row => {
        const pid = parseInt(row.getAttribute('data-pid'), 10);
        const hEl = document.getElementById('wk_hadir_' + pid);
        const iEl = document.getElementById('wk_izin_' + pid);
        const sEl = document.getElementById('wk_sakit_' + pid);
        if (hEl) hEl.value = maxH;
        if (iEl) iEl.value = 0;
        if (sEl) sEl.value = 0;
        recalcWeeklyRow(pid, maxH);
    });
}
function stepCapaian(pid, delta, maxHal) {
    const input = document.getElementById('hal_input_' + pid);
    if (!input) return;
    let val = parseInt(input.value, 10);
    if (isNaN(val)) val = 0;
    val = Math.max(0, Math.min(maxHal, val + delta));
    input.value = val;
    const selInp = document.getElementById('hal_selesai_' + pid);
    const modeInp = document.getElementById('hal_mode_grid_' + pid);
    if (selInp) selInp.value = val > 0 ? ('1' + (val > 1 ? '-' + val : '')) : '';
    if (modeInp) modeInp.value = '0';
    const bw = document.getElementById('bolong_wrap_' + pid);
    if (bw) { bw.innerHTML = ''; bw.classList.add('d-none'); }
    updateProgressRow(pid, maxHal);
}
function updateProgressRow(pid, maxHal) {
    const input = document.getElementById('hal_input_' + pid);
    if (!input) return;
    let val = parseInt(input.value, 10);
    if (isNaN(val) || val < 0) val = 0;
    if (val > maxHal) val = maxHal;
    const pct = Math.round((val / maxHal) * 1000) / 10;
    const pctBadge = document.getElementById('pct_text_' + pid);
    const bar = document.getElementById('bar_' + pid);
    if (pctBadge) {
        pctBadge.textContent = pct >= 100 ? 'Khatam ✓' : (pct + '%');
        pctBadge.className = 'badge rounded-pill ' + (pct >= 100 ? 'bg-success' : (pct >= 50 ? 'bg-info text-dark' : 'bg-warning text-dark'));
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
function toggleInlineEskul(forceState) {
    const wrap = document.getElementById('inlineEskulWrap');
    const inp = document.getElementById('inlineEskulInput');
    const msg = document.getElementById('inlineEskulMsg');
    if (!wrap) return;
    const show = typeof forceState === 'boolean' ? forceState : wrap.classList.contains('d-none');
    wrap.classList.toggle('d-none', !show);
    if (show && inp) {
        inp.value = '';
        if (msg) { msg.className = 'd-block mt-1 text-muted'; msg.textContent = 'Ketik nama eskul baru lalu tekan Enter atau klik Tambah.'; }
        setTimeout(() => inp.focus(), 50);
    }
}
async function saveInlineEskul() {
    const inp = document.getElementById('inlineEskulInput');
    const btn = document.getElementById('inlineEskulSaveBtn');
    const msg = document.getElementById('inlineEskulMsg');
    const sel = document.getElementById('eskul_select');
    const csrf = document.getElementById('eskul_csrf_token');
    if (!inp || !sel) return;
    const nama = inp.value.trim();
    if (!nama) {
        if (msg) { msg.className = 'd-block mt-1 text-danger'; msg.textContent = 'Nama eskul wajib diisi.'; }
        inp.focus();
        return;
    }
    if (btn) btn.disabled = true;
    try {
        const fd = new FormData();
        fd.append('add_eskul', '1');
        fd.append('csrf_token', csrf ? csrf.value : '');
        fd.append('nama_eskul', nama);
        const res = await fetch('ppg/api/fragment.php?portal=pengajar', {
            method: 'POST',
            body: fd,
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'same-origin'
        });
        const json = await res.json();
        if (json.success && Array.isArray(json.list)) {
            sel.innerHTML = '<option value="">-- Pilih Ekstrakurikuler --</option>';
            json.list.forEach(item => {
                const opt = document.createElement('option');
                opt.value = item;
                opt.textContent = item;
                sel.appendChild(opt);
            });
            sel.value = json.nama_eskul || nama;
            toggleInlineEskul(false);
        } else if (msg) {
            msg.className = 'd-block mt-1 text-danger';
            msg.textContent = json.message || 'Gagal menambahkan eskul.';
        }
    } catch (err) {
        if (msg) { msg.className = 'd-block mt-1 text-danger'; msg.textContent = 'Gagal terhubung ke server.'; }
    } finally {
        if (btn) btn.disabled = false;
    }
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
    if (metaEl) metaEl.textContent = 'Pengajar: ' + (cls.nama_pengajar || '-') + ' · Jadwal: ' + (cls.jadwal || '-');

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
    document.querySelectorAll('.mapping-item').forEach(item => {
        const cb = item.querySelector('.mapping-checkbox');
        if (cb && item.getAttribute('data-jenjang') === _activeEnrollJenjang) cb.checked = true;
    });
    updateMappingCount();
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
function syncSwitchKelasCurrentPage() {
    const inp = document.getElementById('switch_current_page');
    if (inp) {
        const params = new URLSearchParams(window.location.search);
        inp.value = params.get('page') || 'absensi';
    }
}
function onSwitchActiveKelasChange(sel) {
    syncSwitchKelasCurrentPage();
    const lbl = document.getElementById('activeKelasLabel');
    if (lbl && sel.selectedIndex >= 0) {
        lbl.textContent = Number(sel.value) > 0 ? sel.options[sel.selectedIndex].text : 'Sesuai Kelas Ampu';
    }
    const form = sel.form;
    if (form) {
        if (form.requestSubmit) form.requestSubmit();
        else form.dispatchEvent(new Event('submit', { cancelable: true, bubbles: true }));
    }
}
</script>
<?php include __DIR__ . '/views/ppg_capaian_grid_modal.php'; ?>
<?php include __DIR__ . '/views/ppg_peserta_camera_js.php'; ?>
</body>
</html>
