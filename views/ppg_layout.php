<?php
/**
 * Shared Layout Helper untuk Portal PPG (ppg.php, ppg_admin.php, ppg_pengajar.php, ppg_bk.php)
 */
function ppgRenderHead($title = 'Dashboard Pengajian PPG - Auliya', $primaryColor = '#0d5c63', $secondaryColor = '#14919b', $sidebarBg = '#0a464c') {
    $safeTitle = htmlspecialchars($title, ENT_QUOTES, 'UTF-8');
    echo <<<HTML
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="theme-color" content="{$primaryColor}">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="PPG Auliya">
    <link rel="manifest" href="ppg-manifest.json">
    <link rel="apple-touch-icon" href="admin-icon-192.png">
    <title>{$safeTitle}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <style>
        :root {
            --ppg-primary: {$primaryColor};
            --ppg-secondary: {$secondaryColor};
            --ppg-sidebar-bg: {$sidebarBg};
            --ppg-sidebar-w: 260px;
            --ppg-navbar-h: 60px;
        }
        body {
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
            background-color: #f4f7f8;
            color: #1f2937;
            overflow-x: hidden;
        }
        .ppg-login-wrapper {
            min-height: 100vh;
            background: linear-gradient(135deg, #0d5c63 0%, #14919b 60%, #1e7f74 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .ppg-login-card {
            width: 100%;
            max-width: 430px;
            border: none;
            border-radius: 16px;
            box-shadow: 0 20px 50px rgba(0, 0, 0, 0.25);
        }
        .ppg-topbar {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            height: var(--ppg-navbar-h);
            background: var(--ppg-primary);
            color: #fff;
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 18px;
            z-index: 1030;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.12);
        }
        .ppg-sidebar {
            position: fixed;
            top: var(--ppg-navbar-h);
            left: 0;
            width: var(--ppg-sidebar-w);
            height: calc(100vh - var(--ppg-navbar-h));
            background: var(--ppg-sidebar-bg);
            color: #fff;
            padding: 18px 12px;
            overflow-y: auto;
            z-index: 1020;
            transition: transform 0.25s ease;
        }
        .ppg-sidebar-overlay {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(0, 0, 0, 0.45);
            z-index: 1015;
        }
        .ppg-sidebar-overlay.show { display: block; }
        .ppg-nav-link {
            display: flex;
            align-items: center;
            gap: 12px;
            color: rgba(255, 255, 255, 0.84);
            text-decoration: none;
            padding: 11px 14px;
            border-radius: 10px;
            margin-bottom: 5px;
            font-weight: 500;
            transition: all 0.2s;
        }
        .ppg-nav-link:hover, .ppg-nav-link.active {
            background: rgba(255, 255, 255, 0.16);
            color: #fff;
        }
        .ppg-nav-link i {
            width: 20px;
            text-align: center;
        }
        .ppg-main {
            margin-top: var(--ppg-navbar-h);
            margin-left: var(--ppg-sidebar-w);
            padding: 24px;
            min-height: calc(100vh - var(--ppg-navbar-h));
            transition: margin-left 0.25s ease;
        }
        @media (min-width: 992px) {
            body.ppg-sidebar-collapsed .ppg-sidebar {
                transform: translateX(-100%);
            }
            body.ppg-sidebar-collapsed .ppg-main {
                margin-left: 0;
            }
        }
        @media (max-width: 991.98px) {
            :root { --ppg-navbar-h: 56px; }
            .ppg-topbar { padding: 0 12px; }
            .ppg-sidebar {
                transform: translateX(-100%);
                width: min(82vw, 280px);
                top: 0;
                height: 100vh;
                z-index: 1045;
                padding-top: 14px;
            }
            .ppg-sidebar.open { transform: translateX(0); }
            .ppg-sidebar-overlay { z-index: 1040; }
            .ppg-main {
                margin-left: 0;
                padding: 14px 12px calc(84px + env(safe-area-inset-bottom));
            }
        }
        .ppg-bottom-nav {
            position: fixed;
            bottom: 0;
            left: 0;
            right: 0;
            background: #ffffff;
            border-top: 1px solid #e5e7eb;
            display: flex;
            justify-content: space-around;
            align-items: stretch;
            padding: 6px 4px calc(6px + env(safe-area-inset-bottom));
            z-index: 1030;
            box-shadow: 0 -4px 16px rgba(15, 23, 42, 0.08);
        }
        .ppg-bottom-nav a,
        .ppg-bottom-nav button {
            flex: 1;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 3px;
            text-decoration: none;
            background: none;
            border: none;
            color: #6b7280;
            font-size: 11px;
            font-weight: 600;
            padding: 4px 2px;
            border-radius: 8px;
        }
        .ppg-bottom-nav a i,
        .ppg-bottom-nav button i { font-size: 18px; }
        .ppg-bottom-nav a.active {
            color: var(--ppg-primary);
            background: rgba(13, 92, 99, 0.09);
        }
        .table-responsive { -webkit-overflow-scrolling: touch; }
        @media (max-width: 767.98px) {
            body { font-size: 14px; }
            h4 { font-size: 1.15rem; }
            .card-clean.p-4 { padding: 14px !important; }
            .stat-card { padding: 12px !important; }
            .stat-card .fs-3 { font-size: 1.4rem !important; }
            .stat-icon { width: 38px; height: 38px; font-size: 16px; border-radius: 10px; }
            input.form-control, select.form-select, textarea.form-control { font-size: 16px !important; }
            .btn { min-height: 38px; }
            .btn-sm { min-height: 34px; }
            .nav-pills {
                flex-wrap: nowrap;
                overflow-x: auto;
                -webkit-overflow-scrolling: touch;
                gap: 6px;
                padding-bottom: 4px;
                scrollbar-width: none;
            }
            .nav-pills::-webkit-scrollbar { display: none; }
            .nav-pills .nav-link { white-space: nowrap; font-size: 13px; padding: 8px 12px; }
            .table > :not(caption) > * > * { padding: 0.55rem 0.5rem; }
            .modal-dialog { margin: 0.6rem; }
            .modal-content { border-radius: 14px; }
            .btn-mobile-full { width: 100%; }
        }
        .stat-card {
            border: none;
            border-radius: 14px;
            box-shadow: 0 2px 12px rgba(15, 23, 42, 0.06);
            transition: transform 0.2s;
        }
        .stat-card:hover { transform: translateY(-2px); }
        .stat-icon {
            width: 48px;
            height: 48px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
        }
        .btn-ppg {
            background-color: var(--ppg-primary);
            border-color: var(--ppg-primary);
            color: #fff;
        }
        .btn-ppg:hover {
            background-color: var(--ppg-secondary);
            border-color: var(--ppg-secondary);
            color: #fff;
        }
        .card-clean {
            border: none;
            border-radius: 14px;
            box-shadow: 0 2px 12px rgba(15, 23, 42, 0.06);
        }
        #ppgSpaLoader {
            position: fixed;
            top: 0;
            left: 0;
            height: 3px;
            width: 0%;
            background: #f59e0b;
            z-index: 2100;
            opacity: 0;
            transition: width 0.2s ease, opacity 0.2s ease;
        }
        #ppgSpaView {
            transition: opacity 0.15s ease;
        }
    </style>
</head>
<body>
<div id="ppgSpaLoader"></div>
HTML;
}

function ppgRenderFooterScripts($enableSpa = false) {
    $spaVer = @filemtime(dirname(__DIR__) . DIRECTORY_SEPARATOR . 'ppg' . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'ppg-spa.js') ?: time();
    $spaTag = $enableSpa ? "\n<script src=\"ppg/assets/ppg-spa.js?v={$spaVer}\"></script>" : '';
    echo <<<'HTML'
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
const menuBtn = document.getElementById('ppgMenuBtn');
const sidebar = document.getElementById('ppgSidebar');
const overlay = document.getElementById('ppgOverlay');
if (menuBtn && sidebar && overlay) {
    const isDesktop = () => window.innerWidth >= 992;

    if (isDesktop() && localStorage.getItem('ppg_sidebar_collapsed') === '1') {
        document.body.classList.add('ppg-sidebar-collapsed');
    }

    menuBtn.addEventListener('click', () => {
        if (isDesktop()) {
            const collapsed = document.body.classList.toggle('ppg-sidebar-collapsed');
            localStorage.setItem('ppg_sidebar_collapsed', collapsed ? '1' : '0');
        } else {
            sidebar.classList.toggle('open');
            overlay.classList.toggle('show');
        }
    });

    const closeDrawer = () => {
        sidebar.classList.remove('open');
        overlay.classList.remove('show');
    };
    overlay.addEventListener('click', closeDrawer);
    const closeSidebarBtn = document.getElementById('ppgCloseSidebarBtn');
    if (closeSidebarBtn) closeSidebarBtn.addEventListener('click', closeDrawer);
    const bottomMenuBtn = document.getElementById('ppgBottomMenuBtn');
    if (bottomMenuBtn) {
        bottomMenuBtn.addEventListener('click', () => {
            sidebar.classList.toggle('open');
            overlay.classList.toggle('show');
        });
    }
    sidebar.querySelectorAll('.ppg-nav-link').forEach(link => {
        link.addEventListener('click', () => {
            if (!isDesktop() && !link.hasAttribute('data-bs-toggle')) closeDrawer();
        });
    });
    window.addEventListener('resize', () => { if (isDesktop()) closeDrawer(); });
}

if ('serviceWorker' in navigator) {
    window.addEventListener('load', () => {
        navigator.serviceWorker.register('./ppg-service-worker.js').catch(() => {});
    });
}

let ppgDeferredPrompt = null;
const ppgInstallBtns = document.querySelectorAll('.ppg-install-btn');
const isStandaloneMode = window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true;
const isIosDevice = /iphone|ipad|ipod/i.test(window.navigator.userAgent);
if (!isStandaloneMode && isIosDevice) {
    document.querySelectorAll('.ppg-ios-hint').forEach(el => el.classList.remove('d-none'));
}
window.addEventListener('beforeinstallprompt', (e) => {
    e.preventDefault();
    ppgDeferredPrompt = e;
    if (!isStandaloneMode) ppgInstallBtns.forEach(btn => btn.classList.remove('d-none'));
});
ppgInstallBtns.forEach(btn => {
    btn.addEventListener('click', async () => {
        if (!ppgDeferredPrompt) return;
        ppgDeferredPrompt.prompt();
        const choice = await ppgDeferredPrompt.userChoice;
        if (choice && choice.outcome === 'accepted') ppgInstallBtns.forEach(b => b.classList.add('d-none'));
        ppgDeferredPrompt = null;
    });
});
window.addEventListener('appinstalled', () => {
    ppgDeferredPrompt = null;
    ppgInstallBtns.forEach(btn => btn.classList.add('d-none'));
});
</script>
HTML;
    echo $spaTag;
}
?>
