<?php
/**
 * Portal Khusus BK (Bimbingan Konseling) PPG (SPA Modular)
 * Memuat modul dari ppg/modules/bk/*.php tanpa reload halaman penuh.
 */
require_once __DIR__ . '/controllers/PpgController.php';
require_once __DIR__ . '/views/ppg_layout.php';

$ppg = new PpgController();
if (!$ppg->isLoggedIn()) {
    header("Location: ppg.php");
    exit;
}
if (!$ppg->hasPermission('bk_dashboard')) {
    header("Location: " . $ppg->defaultPortalUrl());
    exit;
}

$csrfToken = $ppg->generateCSRFToken();
$currentUser = $ppg->currentUser();
$canOpenAdmin = $ppg->isAdminPpg() || $ppg->hasPermission('dashboard');

$page = $_GET['page'] ?? 'beranda';
if (!in_array($page, ['beranda', 'masalah', 'kehadiran'], true)) {
    $page = 'beranda';
}

ppgRenderHead('Portal BK PPG - Gapura Panca Waluya Jawa Barat', '#0f4c3a', '#166534', '#0a3628');
?>
<style>
    /* ==================== TEMA JAWA BARAT & GAPURA PANCA WALUYA (PORTAL BK — SENADA) ==================== */
    :root {
        --jabar-green: #0f4c3a;
        --jabar-green-mid: #166534;
        --jabar-green-dark: #0a3628;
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
    .ppg-nav-link.active i { color: #facc15; }
    .pw-banner-bk {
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
    .pw-banner-bk::after {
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
    .pw-banner-bk > * { position: relative; z-index: 1; }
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
    }
    .pw-pill i { color: #facc15; font-size: 10px; }
    .card-clean, .stat-card {
        background: #ffffff;
        border: 1px solid rgba(15, 76, 58, 0.12) !important;
        border-top: 3px solid var(--jabar-green) !important;
        border-radius: 16px !important;
        box-shadow: 0 4px 16px rgba(15, 76, 58, 0.06) !important;
    }
    .stat-card { border-top-color: var(--jabar-gold) !important; }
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
    .modal-header .btn-close { filter: invert(1) grayscale(100%) brightness(200%); }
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
                <span>Portal BP/BK PPG</span>
                <span class="badge bg-warning text-dark d-none d-md-inline" style="font-size: 9px;">PESANTREN REMAJA</span>
            </div>
            <small class="opacity-75" style="font-size: 11px; color: #fef3c7 !important;">Pondok Pesantren Auliya · Silih Asah, Asih, Asuh</small>
        </div>
    </div>
    <div class="d-flex align-items-center gap-2 gap-sm-3">
        <button type="button" class="btn btn-sm btn-warning fw-semibold d-none ppg-install-btn">
            <i class="fas fa-download"></i><span class="d-none d-sm-inline ms-1">Install</span>
        </button>
        <div class="text-end d-none d-sm-block">
            <div class="small fw-semibold lh-1">
                <?= $ppg->escape($currentUser['nama_lengkap'] ?? 'Petugas BK') ?>
                <span class="badge bg-light text-danger ms-1" style="font-size: 10px;"><?= $ppg->escape($ppg->currentRoleName()) ?></span>
            </div>
            <small class="opacity-75" style="font-size: 11px;"><?= $ppg->escape($currentUser['jabatan'] ?? '') ?></small>
        </div>
    </div>
</header>

<aside class="ppg-sidebar" id="ppgSidebar">
    <div class="d-flex d-lg-none align-items-center justify-content-between px-2 pb-3 mb-3 border-bottom border-light border-opacity-25">
        <div>
            <div class="fw-bold small lh-sm"><?= $ppg->escape($currentUser['nama_lengkap'] ?? 'Petugas BK') ?></div>
            <span class="badge bg-light text-danger mt-1" style="font-size: 10px;"><?= $ppg->escape($ppg->currentRoleName()) ?></span>
        </div>
        <button type="button" class="btn btn-sm btn-outline-light border-0" id="ppgCloseSidebarBtn"><i class="fas fa-times fa-lg"></i></button>
    </div>

    <div class="small text-uppercase opacity-50 px-3 mb-2" style="font-size: 11px; letter-spacing: 0.8px;">Menu BK</div>
    <a href="ppg_bk.php?page=beranda" data-spa-link data-spa-nav="beranda" class="ppg-nav-link <?= $page === 'beranda' ? 'active' : '' ?>">
        <i class="fas fa-house-medical"></i><span>Beranda BK</span>
    </a>
    <a href="ppg_bk.php?page=masalah" data-spa-link data-spa-nav="masalah" class="ppg-nav-link <?= $page === 'masalah' ? 'active' : '' ?>">
        <i class="fas fa-file-pen"></i><span>Catatan Masalah</span>
    </a>
    <a href="ppg_bk.php?page=kehadiran" data-spa-link data-spa-nav="kehadiran" class="ppg-nav-link <?= $page === 'kehadiran' ? 'active' : '' ?>">
        <i class="fas fa-user-clock"></i><span>Kehadiran Bermasalah</span>
    </a>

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
    <!-- Strip Budaya Jawa Barat & 5 Pilar Panca Waluya (BK) -->
    <div class="pw-banner-bk d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div class="d-flex align-items-center gap-2">
            <span class="d-inline-flex align-items-center justify-content-center rounded-circle flex-shrink-0" style="width: 38px; height: 38px; background: rgba(250, 204, 21, 0.18); border: 1.5px solid #facc15;">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                    <path d="M16.5 3C13 4.5 9.5 7.5 8.5 11.5C7.8 14.2 9.2 16 10 17.5L7.5 21H10.5L12.5 17.8C14.8 16.5 17 13.8 17.5 10.5C17.9 7.8 17.2 5 16.5 3Z" fill="#facc15"/>
                    <circle cx="13.5" cy="9.5" r="1.1" fill="#0f4c3a"/>
                    <circle cx="12.6" cy="12" r="0.9" fill="#0f4c3a"/>
                </svg>
            </span>
            <div>
                <div class="fw-bold small lh-sm"><i class="fas fa-mosque text-warning me-1"></i>Bimbingan Konseling · Pondok Pesantren Pendidikan Remaja Auliya</div>
                <div style="font-size: 11px; color: #dcfce7;">Pendampingan Akhlak &amp; Kehadiran Santri Berlandaskan Silih Asah, Silih Asih, Silih Asuh</div>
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

    <div id="ppgSpaView" data-portal="bk" data-base-page="ppg_bk.php">
        <?php include __DIR__ . '/ppg/modules/bk/' . $page . '.php'; ?>
    </div>
</main>

<nav class="ppg-bottom-nav d-lg-none" aria-label="Navigasi BK">
    <a href="ppg_bk.php?page=beranda" data-spa-link data-spa-nav="beranda" class="<?= $page === 'beranda' ? 'active' : '' ?>">
        <i class="fas fa-house-medical"></i><span>Beranda</span>
    </a>
    <a href="ppg_bk.php?page=masalah" data-spa-link data-spa-nav="masalah" class="<?= $page === 'masalah' ? 'active' : '' ?>">
        <i class="fas fa-file-pen"></i><span>Masalah</span>
    </a>
    <a href="ppg_bk.php?page=kehadiran" data-spa-link data-spa-nav="kehadiran" class="<?= $page === 'kehadiran' ? 'active' : '' ?>">
        <i class="fas fa-user-clock"></i><span>Kehadiran</span>
    </a>
    <button type="button" data-bs-toggle="modal" data-bs-target="#bkModal" onclick="resetBkForm()">
        <i class="fas fa-plus-circle text-success"></i><span>Input BK</span>
    </button>
    <button type="button" id="ppgBottomMenuBtn">
        <i class="fas fa-bars"></i><span>Menu</span>
    </button>
</nav>

<?php ppgRenderFooterScripts(true); ?>
<script>
function resetBkForm() {
    document.getElementById('bkModalTitle').textContent = 'Input Masalah / Catatan BK';
    document.getElementById('bk_id').value = 0;
    document.getElementById('bk_peserta_id').value = '';
    document.getElementById('bk_tanggal').value = new Date().toISOString().slice(0, 10);
    document.getElementById('bk_kategori').value = 'kehadiran';
    document.getElementById('bk_prioritas').value = 'sedang';
    document.getElementById('bk_status').value = 'baru';
    document.getElementById('bk_judul').value = '';
    document.getElementById('bk_deskripsi').value = '';
    document.getElementById('bk_tindak_lanjut').value = '';
}
function editBk(b) {
    document.getElementById('bkModalTitle').textContent = 'Edit / Update Tindak Lanjut BK';
    document.getElementById('bk_id').value = b.id || 0;
    document.getElementById('bk_peserta_id').value = b.peserta_id || '';
    document.getElementById('bk_tanggal').value = b.tanggal || new Date().toISOString().slice(0, 10);
    document.getElementById('bk_kategori').value = b.kategori || 'kehadiran';
    document.getElementById('bk_prioritas').value = b.tingkat_prioritas || 'sedang';
    document.getElementById('bk_status').value = b.status || 'baru';
    document.getElementById('bk_judul').value = b.judul_masalah || '';
    document.getElementById('bk_deskripsi').value = b.deskripsi_masalah || '';
    document.getElementById('bk_tindak_lanjut').value = b.tindak_lanjut || '';
    new bootstrap.Modal(document.getElementById('bkModal')).show();
}
function catatKehadiranBk(pesertaId, nama, alfaCount, pctHadir, bulan) {
    resetBkForm();
    document.getElementById('bk_peserta_id').value = pesertaId;
    document.getElementById('bk_kategori').value = 'kehadiran';
    document.getElementById('bk_prioritas').value = alfaCount >= 3 || pctHadir < 50 ? 'tinggi' : 'sedang';
    document.getElementById('bk_judul').value = 'Kehadiran perlu diperhatikan (' + bulan + ')';
    document.getElementById('bk_deskripsi').value = 'Santri ' + nama + ' tercatat ' + alfaCount + ' kali alfa dengan tingkat kehadiran ' + pctHadir + '% pada bulan ' + bulan + '.';
    new bootstrap.Modal(document.getElementById('bkModal')).show();
}
function openReplyPengajar(b) {
    document.getElementById('bkr_id').value = b.id || 0;
    document.getElementById('bkr_santri').textContent = 'Santri: ' + (b.nama_lengkap || '-');
    const kelasTxt = b.nama_kelas_santri ? b.nama_kelas_santri : 'Belum masuk kelas';
    const pengajarTxt = b.nama_pengajar_kelas ? b.nama_pengajar_kelas : 'Pengajar belum diatur';
    document.getElementById('bkr_kelas_pengajar').textContent = 'Kelas: ' + kelasTxt + ' · Pengajar: ' + pengajarTxt;
    document.getElementById('bkr_judul').textContent = 'Masalah: ' + (b.judul_masalah || '-');
    document.getElementById('bkr_balasan').value = b.balasan_pengajar || '';
    document.getElementById('bkr_status').value = (b.status === 'selesai') ? 'selesai' : 'dipantau';
    new bootstrap.Modal(document.getElementById('bkReplyModal')).show();
}
function getBkWaSentMap() {
    try { return JSON.parse(localStorage.getItem('ppg_bk_wa_sent') || '{}'); } catch (e) { return {}; }
}
function markBkWaSent(key, btnEl) {
    const map = getBkWaSentMap();
    map[key] = Date.now();
    try { localStorage.setItem('ppg_bk_wa_sent', JSON.stringify(map)); } catch (e) {}
    if (btnEl) {
        btnEl.classList.remove('btn-success');
        btnEl.classList.add('btn-outline-success');
        const sp = btnEl.querySelector('span');
        if (sp) sp.textContent = 'WA Terkirim ✓';
    }
}
function syncBkWaSentBadges() {
    const map = getBkWaSentMap();
    document.querySelectorAll('.bk-wa-send-btn[data-wa-key]').forEach(btn => {
        const k = btn.getAttribute('data-wa-key');
        if (k && map[k]) {
            btn.classList.remove('btn-success');
            btn.classList.add('btn-outline-success');
            const sp = btn.querySelector('span');
            if (sp) sp.textContent = 'WA Terkirim ✓';
        }
    });
}
document.addEventListener('DOMContentLoaded', syncBkWaSentBadges);
(function() {
    const spaView = document.getElementById('ppgSpaView');
    if (spaView && typeof MutationObserver !== 'undefined') {
        new MutationObserver(() => setTimeout(syncBkWaSentBadges, 30)).observe(spaView, { childList: true });
    }
})();
</script>
</body>
</html>
