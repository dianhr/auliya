<?php
/**
 * Gerbang Login & Router Otomatis Dashboard Pengajian PPG
 * Nuansa Pondok Pesantren Pendidikan Remaja & Gapura Panca Waluya
 * - Setelah login, otomatis diarahkan ke:
 *   - ppg_admin.php    (Role Admin PPG / Manajemen)
 *   - ppg_pengajar.php (Role Pengajar)
 *   - ppg_bk.php       (Role BK / Bimbingan Konseling)
 */
$controllerFile = __DIR__ . '/controllers/PpgController.php';
if (!file_exists($controllerFile)) {
    http_response_code(500);
    die('File controllers/PpgController.php belum diupload ke server.');
}
require_once $controllerFile;
require_once __DIR__ . '/views/ppg_layout.php';

$ppg = new PpgController();

// Handle Logout PPG
if (isset($_GET['logout'])) {
    $ppg->logout();
}

// Jika sudah login, langsung arahkan ke portal sesuai role
if ($ppg->isLoggedIn()) {
    header("Location: " . $ppg->defaultPortalUrl());
    exit;
}

$csrfToken = $ppg->generateCSRFToken();
$loginError = '';
$daftarKelasLogin = $ppg->getAllActiveJadwalPublic();
$selectedLoginKelas = isset($_POST['jadwal_id']) ? (int)$_POST['jadwal_id'] : 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ppg_login'])) {
    $res = $ppg->login(
        $_POST['username'] ?? '',
        $_POST['password'] ?? '',
        $_POST['csrf_token'] ?? '',
        $selectedLoginKelas
    );
    if ($res['success']) {
        header("Location: " . $ppg->defaultPortalUrl());
        exit;
    }
    $loginError = $res['message'];
}

ppgRenderHead('Portal PPG — Pondok Pesantren Pendidikan Remaja Auliya', '#0f4c3a', '#166534', '#0a3628');
?>
<style>
    /* ==================== TEMA PONDOK PESANTREN PENDIDIKAN REMAJA ==================== */
    .pesantren-bg {
        min-height: 100vh;
        background:
            radial-gradient(circle at 12% 18%, rgba(212, 160, 23, 0.22) 0%, transparent 42%),
            radial-gradient(circle at 88% 82%, rgba(20, 184, 166, 0.18) 0%, transparent 44%),
            linear-gradient(145deg, #07291e 0%, #0f4c3a 48%, #0c3d2e 100%);
        position: relative;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 20px 14px;
        overflow: hidden;
    }
    /* Pola Geometri Islami 8-bintang halus */
    .pesantren-bg::before {
        content: "";
        position: absolute;
        inset: 0;
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='96' height='96' viewBox='0 0 96 96'%3E%3Cg fill='none' stroke='%23facc15' stroke-opacity='0.075' stroke-width='1'%3E%3Cpolygon points='48,8 58,30 82,30 63,44 70,68 48,54 26,68 33,44 14,30 38,30'/%3E%3Ccircle cx='48' cy='48' r='22'/%3E%3Cpath d='M0 48 Q24 28 48 48 T96 48'/%3E%3C/g%3E%3C/svg%3E");
        pointer-events: none;
    }
    .pesantren-shell {
        position: relative;
        z-index: 2;
        width: 100%;
        max-width: 960px;
        border-radius: 24px;
        overflow: hidden;
        background: #ffffff;
        box-shadow: 0 24px 64px rgba(4, 24, 18, 0.45);
        border: 1.5px solid rgba(250, 204, 21, 0.38);
    }
    .pesantren-hero {
        background: linear-gradient(160deg, #0a3628 0%, #0f4c3a 55%, #166534 100%);
        color: #ffffff;
        padding: 36px 32px;
        position: relative;
        overflow: hidden;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
    }
    .pesantren-hero::after {
        content: "";
        position: absolute;
        bottom: -8px;
        left: 0;
        right: 0;
        height: 110px;
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 600 120' preserveAspectRatio='none'%3E%3Cpath d='M0,120 L0,92 L42,92 L42,74 Q58,52 74,74 L74,92 L125,92 L125,68 C125,35 170,18 190,4 C210,18 255,35 255,68 L255,92 L292,92 L292,50 L300,32 L308,50 L308,92 L345,92 L345,68 C345,35 390,18 410,4 C430,18 475,35 475,68 L475,92 L526,92 L526,74 Q542,52 558,74 L558,92 L600,92 L600,120 Z' fill='%23facc15' fill-opacity='0.10'/%3E%3C/svg%3E");
        background-size: cover;
        background-repeat: no-repeat;
        pointer-events: none;
    }
    .pesantren-hero > * {
        position: relative;
        z-index: 1;
    }
    .bismillah-text {
        font-family: 'Traditional Arabic', 'Amiri', 'Times New Roman', serif;
        font-size: 22px;
        color: #fef08a;
        letter-spacing: 0.5px;
    }
    .pesantren-feature-box {
        background: rgba(255, 255, 255, 0.09);
        border: 1px solid rgba(250, 204, 21, 0.25);
        border-radius: 14px;
        padding: 11px 13px;
        backdrop-filter: blur(4px);
    }
    .pesantren-feature-icon {
        width: 34px;
        height: 34px;
        border-radius: 10px;
        background: rgba(250, 204, 21, 0.18);
        color: #fde047;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        font-size: 14px;
    }
    .pw-tag {
        display: inline-block;
        padding: 3px 9px;
        border-radius: 999px;
        font-size: 10.5px;
        font-weight: 600;
        background: rgba(250, 204, 21, 0.16);
        border: 1px solid rgba(250, 204, 21, 0.4);
        color: #fef9c3;
    }
    .pesantren-form-pane {
        padding: 36px 32px;
        background: #fdfcf8;
        display: flex;
        flex-direction: column;
        justify-content: center;
    }
    .pesantren-logo-ring {
        width: 72px;
        height: 72px;
        border-radius: 50%;
        object-fit: contain;
        background: #ffffff;
        padding: 5px;
        border: 2.5px solid #d4a017;
        box-shadow: 0 6px 18px rgba(15, 76, 58, 0.18);
    }
    .btn-pesantren {
        background: linear-gradient(135deg, #0f4c3a 0%, #166534 100%);
        border: 1px solid #d4a017;
        color: #ffffff;
        border-radius: 12px;
        padding: 11px 16px;
        font-weight: 700;
        box-shadow: 0 8px 20px rgba(15, 76, 58, 0.28);
        transition: all 0.18s ease;
    }
    .btn-pesantren:hover {
        background: linear-gradient(135deg, #0a3628 0%, #0f4c3a 100%);
        color: #fef9c3;
        transform: translateY(-1px);
    }
    .pesantren-input-group .input-group-text {
        background: #eef5f0;
        border-color: #d6e4da;
        color: #0f4c3a;
    }
    .pesantren-input-group .form-control {
        border-color: #d6e4da;
        background: #ffffff;
    }
    .pesantren-input-group .form-control:focus {
        border-color: #0f4c3a;
        box-shadow: 0 0 0 0.2rem rgba(15, 76, 58, 0.15);
    }
    @media (max-width: 991.98px) {
        .pesantren-hero {
            padding: 22px 20px 26px;
        }
        .pesantren-form-pane {
            padding: 26px 20px;
        }
        .bismillah-text {
            font-size: 19px;
        }
    }
</style>

<div class="pesantren-bg">
    <div class="pesantren-shell">
        <div class="row g-0">
            <!-- Panel Kiri: Identitas Pondok Pesantren Pendidikan Remaja -->
            <div class="col-lg-6 pesantren-hero">
                <div>
                    <div class="d-flex align-items-center justify-content-between gap-2 mb-3">
                        <span class="badge rounded-pill px-3 py-2 fw-semibold" style="background: rgba(250, 204, 21, 0.18); color: #fef08a; border: 1px solid rgba(250, 204, 21, 0.45); font-size: 11px;">
                            <i class="fas fa-mosque me-1"></i> Pondok Pesantren Auliya
                        </span>
                        <span class="small opacity-75 d-none d-sm-inline" style="font-size: 11px;">Tatar Pasundan · Jawa Barat</span>
                    </div>

                    <div class="bismillah-text mb-1">بِسْمِ اللَّهِ الرَّحْمَٰنِ الرَّحِيمِ</div>
                    <h3 class="fw-bold lh-sm mb-2">Pendidikan Remaja &amp; Generasi Pengajian PPG</h3>
                    <p class="small mb-3" style="color: #dcfce7; line-height: 1.55;">
                        Membina generasi muda <strong>Alim-Faqih, Berakhlakul Karimah, dan Mandiri</strong> sejak Cabe Rawit (PAUD), SD, SMP, SMA, Remaja, hingga Pra-Nikah.
                    </p>

                    <!-- 3 Pilar Keunggulan (tersembunyi rapi di layar HP sangat kecil agar login tetap cepat) -->
                    <div class="d-none d-lg-flex flex-column gap-2 mb-3">
                        <div class="pesantren-feature-box d-flex align-items-center gap-3">
                            <span class="pesantren-feature-icon"><i class="fas fa-book-quran"></i></span>
                            <div class="small">
                                <div class="fw-bold text-white lh-sm">Kajian Al-Qur'an &amp; Hadits Terukur</div>
                                <div style="color: #d1fae5; font-size: 11.5px;">Ceklis capaian kitab per halaman lengkap dengan deteksi halaman tertinggal.</div>
                            </div>
                        </div>
                        <div class="pesantren-feature-box d-flex align-items-center gap-3">
                            <span class="pesantren-feature-icon"><i class="fas fa-users-rays"></i></span>
                            <div class="small">
                                <div class="fw-bold text-white lh-sm">Pembinaan Karakter Remaja Islami</div>
                                <div style="color: #d1fae5; font-size: 11.5px;">Pengelompokan kelas usia dini hingga pra-nikah bersama pengajar pilihan.</div>
                            </div>
                        </div>
                        <div class="pesantren-feature-box d-flex align-items-center gap-3">
                            <span class="pesantren-feature-icon"><i class="fas fa-hand-holding-heart"></i></span>
                            <div class="small">
                                <div class="fw-bold text-white lh-sm">Pendampingan BK &amp; AWS Cerdas</div>
                                <div style="color: #d1fae5; font-size: 11.5px;">Pemantauan kehadiran dan komunikasi hangat berbasis Silih Asah, Asih, Asuh.</div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Strip 5 Pilar Gapura Panca Waluya -->
                <div class="pt-2 border-top border-light border-opacity-25">
                    <div class="small fw-semibold mb-1" style="color: #fef08a; font-size: 11px;">
                        <i class="fas fa-star-and-crescent me-1"></i>Nilai Karakter Gapura Panca Waluya:
                    </div>
                    <div class="d-flex flex-wrap gap-1">
                        <span class="pw-tag">Cageur</span>
                        <span class="pw-tag">Bageur</span>
                        <span class="pw-tag">Bener</span>
                        <span class="pw-tag">Pinter</span>
                        <span class="pw-tag">Singer</span>
                    </div>
                </div>
            </div>

            <!-- Panel Kanan: Form Login Portal PPG -->
            <div class="col-lg-6 pesantren-form-pane">
                <div class="text-center mb-4">
                    <img src="config/auliya.jpeg" alt="Logo Pondok Pesantren Auliya" class="pesantren-logo-ring mb-2">
                    <h4 class="fw-bold mb-1" style="color: #0f4c3a;">Gerbang Portal PPG</h4>
                    <p class="text-muted small mb-2">Silakan masuk menggunakan akun Pengurus, Pengajar, atau BK</p>
                    <div class="d-flex justify-content-center flex-wrap gap-1">
                        <span class="badge bg-success bg-opacity-10 text-success border border-success-subtle">Admin PPG</span>
                        <span class="badge bg-warning bg-opacity-25 text-dark border border-warning-subtle">Pengajar</span>
                        <span class="badge bg-info bg-opacity-10 text-dark border border-info-subtle">Bimbingan Konseling</span>
                    </div>
                </div>

                <?php if ($loginError !== ''): ?>
                    <div class="alert alert-danger py-2 small rounded-3">
                        <i class="fas fa-exclamation-circle me-1"></i><?= $ppg->escape($loginError) ?>
                    </div>
                <?php endif; ?>

                <form method="post" autocomplete="off">
                    <input type="hidden" name="csrf_token" value="<?= $ppg->escape($csrfToken) ?>">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold" style="color: #0f4c3a;">Username</label>
                        <div class="input-group pesantren-input-group">
                            <span class="input-group-text"><i class="fas fa-user"></i></span>
                            <input type="text" name="username" class="form-control" required autofocus placeholder="Masukkan username PPG">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold" style="color: #0f4c3a;">Password</label>
                        <div class="input-group pesantren-input-group">
                            <span class="input-group-text"><i class="fas fa-lock"></i></span>
                            <input type="password" name="password" id="ppg_login_password" class="form-control" required placeholder="Masukkan password">
                            <button type="button" class="btn btn-outline-secondary" id="toggleLoginPassword" aria-label="Tampilkan/Sembunyikan Password" title="Tampilkan Password">
                                <i class="fas fa-eye" id="toggleLoginPasswordIcon"></i>
                            </button>
                        </div>
                    </div>
                    <?php if (!empty($daftarKelasLogin)): ?>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold d-flex justify-content-between align-items-center" style="color: #0f4c3a;">
                            <span><i class="fas fa-chalkboard-user me-1 text-warning"></i>Mengajar di Kelas Mana?</span>
                            <span class="badge bg-success bg-opacity-10 text-success fw-normal" style="font-size: 10px;">Khusus Pengajar</span>
                        </label>
                        <div class="input-group pesantren-input-group">
                            <span class="input-group-text"><i class="fas fa-school"></i></span>
                            <select name="jadwal_id" class="form-select">
                                <option value="0">-- Otomatis / Sesuai Kelas Ampu --</option>
                                <?php foreach ($daftarKelasLogin as $kl): ?>
                                    <option value="<?= (int)$kl['id'] ?>" <?= $selectedLoginKelas === (int)$kl['id'] ? 'selected' : '' ?>>
                                        <?= $ppg->escape($kl['nama_kelas']) ?> (<?= PpgController::jenjangLabel($kl['jenjang']) ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <small class="text-muted" style="font-size: 11px;">Pilih kelas yang akan diajar sesi ini (Admin/BK biarkan otomatis).</small>
                    </div>
                    <?php endif; ?>
                    <button type="submit" name="ppg_login" class="btn btn-pesantren w-100 mt-1">
                        <i class="fas fa-door-open me-2"></i>Masuk Portal PPG
                    </button>
                </form>

                <div class="text-center mt-4 pt-3 border-top">
                    <button type="button" class="btn btn-outline-success btn-sm w-100 mb-2 d-none ppg-install-btn rounded-3">
                        <i class="fas fa-download me-1"></i> Install Aplikasi PPG di HP
                    </button>
                    <div class="alert alert-light border small text-start py-2 px-3 d-none ppg-ios-hint rounded-3">
                        <i class="fas fa-mobile-screen me-1 text-success"></i>
                        Untuk install di iPhone/iPad: tekan ikon <strong>Bagikan (Share)</strong> lalu pilih <strong>Tambah ke Layar Utama (Add to Home Screen)</strong>.
                    </div>
                    <a href="index.php" class="text-decoration-none small fw-semibold" style="color: #0f4c3a;">
                        <i class="fas fa-arrow-left me-1"></i> Kembali ke Website Pondok Pesantren Auliya
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php ppgRenderFooterScripts(); ?>
<script>
const toggleLoginPwBtn = document.getElementById('toggleLoginPassword');
const loginPwInput = document.getElementById('ppg_login_password');
const toggleLoginPwIcon = document.getElementById('toggleLoginPasswordIcon');
if (toggleLoginPwBtn && loginPwInput && toggleLoginPwIcon) {
    toggleLoginPwBtn.addEventListener('click', () => {
        const isHidden = loginPwInput.type === 'password';
        loginPwInput.type = isHidden ? 'text' : 'password';
        toggleLoginPwIcon.className = isHidden ? 'fas fa-eye-slash' : 'fas fa-eye';
        toggleLoginPwBtn.title = isHidden ? 'Sembunyikan Password' : 'Tampilkan Password';
    });
}
</script>
</body>
</html>
