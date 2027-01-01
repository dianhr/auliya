<?php
require_once __DIR__ . '/controllers/AdminController.php';
require_once __DIR__ . '/models/TrackingSantri.php';
require_once __DIR__ . '/models/PendaftaranSantri.php';

$controller = new AdminController();
$conn = $controller->getConnection();
$trackingModel = new TrackingSantri($conn);

require_once __DIR__ . '/models/TrackingToken.php';
$tokenModel = new TrackingToken($conn);
$tracking_token = isset($_GET['token']) && is_string($_GET['token']) ? $_GET['token'] : '';
$is_token_valid = false;

if ($tracking_token !== '' && $tokenModel->isValid($tracking_token)) {
    $is_token_valid = true;
} elseif ($controller->isLoggedIn()) {
    $is_token_valid = true;
}

if (!$is_token_valid) {
    $token_error = $tracking_token !== '';
    ?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="theme-color" content="#1b5e3f">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <title>Masukkan Token</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body style="background:linear-gradient(135deg,#173b2c,#2d6a4f);min-height:100vh" class="d-flex align-items-center justify-content-center">
    <form method="GET" class="card p-4 text-center" style="max-width:360px;width:100%;border-radius:16px">
        <h5 class="mb-3">Masukkan Token</h5>
        <?php if ($token_error): ?><div class="alert alert-danger py-2">Token salah atau sudah kedaluwarsa.</div><?php endif; ?>
        <input type="text" name="token" class="form-control form-control-lg text-center mb-3" inputmode="numeric" pattern="\d{6}" maxlength="6" placeholder="6 angka" autocomplete="off" required autofocus style="letter-spacing:.4rem">
        <button type="submit" class="btn btn-success">Masuk</button>
    </form>
</body>
</html>
<?php
    exit();
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrf_token = $_SESSION['csrf_token'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $valid_csrf = isset($_POST['csrf_token'])
        && is_string($_POST['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $_POST['csrf_token']);

    if (!$valid_csrf) {
        $_SESSION['tracking_notice'] = ['success' => false, 'message' => 'Sesi formulir berakhir. Silakan coba kembali.'];
    } else {
        function filterDate($value) {
            $value = trim($value ?? '');
            return $value === '' ? null : $value;
        }
        
        $data = [
            'santri_id' => (int)($_POST['santri_id'] ?? 0),
            'tanggal_masuk' => filterDate($_POST['tanggal_masuk']),
            'tanggal_saringan' => filterDate($_POST['tanggal_saringan']),
            'tanggal_lulus_pondok' => filterDate($_POST['tanggal_lulus_pondok']),
            'tanggal_uji_kediri' => filterDate($_POST['tanggal_uji_kediri']),
            'tanggal_lulus_kediri' => filterDate($_POST['tanggal_lulus_kediri']),
            'tanggal_uji_kertosono' => filterDate($_POST['tanggal_uji_kertosono']),
            'tanggal_lulus_kertosono' => filterDate($_POST['tanggal_lulus_kertosono']),
            'lokasi_tugas1' => trim($_POST['lokasi_tugas1'] ?? '') ?: null,
            'lokasi_tugas2' => trim($_POST['lokasi_tugas2'] ?? '') ?: null,
            'tanggal_hadist_besar' => filterDate($_POST['tanggal_hadist_besar']),
            'pondok_hadist' => trim($_POST['pondok_hadist'] ?? '') ?: null
        ];

        $id = isset($_POST['id_tracking']) ? (int)$_POST['id_tracking'] : 0;

        if ($trackingModel->save($data, $id)) {
            $_SESSION['tracking_notice'] = ['success' => true, 'message' => 'Data tracking berhasil disimpan.'];
            header("Location: tracking_form.php" . ($tracking_token !== '' ? "?token=" . urlencode($tracking_token) : ''));
            exit();
        } else {
            $error = $conn->error;
            $_SESSION['tracking_notice'] = ['success' => false, 'message' => 'Gagal menyimpan data tracking. Error: ' . $error];
        }
    }

    unset($_SESSION['csrf_token']);
}

$edit_tracking = null;
if (isset($_GET['edit_tracking']) && is_numeric($_GET['edit_tracking'])) {
    $id = (int)$_GET['edit_tracking'];
    $edit_tracking = $trackingModel->getById($id);
    
    if ($edit_tracking && empty($edit_tracking['tanggal_masuk'])) {
        $stmt = $conn->prepare("SELECT created_at FROM pendaftaran_santri WHERE id = ?");
        $stmt->bind_param("i", $edit_tracking['santri_id']);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result && $result->num_rows > 0) {
            $santri = $result->fetch_assoc();
            $edit_tracking['tanggal_masuk'] = date('Y-m-d', strtotime($santri['created_at']));
        }
    }
}

$all_santri = $trackingModel->getAllSantriWithTrackingId();
$edit_url_base = 'tracking_form.php?' . ($tracking_token !== '' ? 'token=' . urlencode($tracking_token) . '&' : '') . 'edit_tracking=';

$tracking_notice = $_SESSION['tracking_notice'] ?? null;
unset($_SESSION['tracking_notice']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="theme-color" content="#1b5e3f">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <title><?= $edit_tracking ? 'Edit' : 'Tambah' ?> Data Tracking Santri</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    <style>
        :root {
            --green-900: #0f3d2a;
            --green-700: #1b5e3f;
            --green-500: #2e8b5a;
            --surface: #f1f5f2;
            --appbar-h: 56px;
            --bottom-h: 76px;
        }
        * { margin: 0; padding: 0; box-sizing: border-box; -webkit-tap-highlight-color: transparent; }
        html { scroll-behavior: smooth; }
        body {
            background: var(--surface);
            font-family: 'Roboto', 'Segoe UI', system-ui, sans-serif;
            color: #1f2a24;
            padding-top: calc(var(--appbar-h) + env(safe-area-inset-top));
            padding-bottom: calc(var(--bottom-h) + env(safe-area-inset-bottom) + 16px);
            overscroll-behavior-y: contain;
        }
        /* App bar */
        .app-bar {
            position: fixed; top: 0; left: 0; right: 0; z-index: 1030;
            height: calc(var(--appbar-h) + env(safe-area-inset-top));
            padding-top: env(safe-area-inset-top);
            background: var(--green-700);
            color: #fff;
            display: flex; align-items: center; gap: 4px;
            padding-left: 4px; padding-right: 12px;
            box-shadow: 0 2px 6px rgba(0,0,0,.3);
        }
        .app-bar .icon-btn {
            width: 48px; height: 48px; border-radius: 50%;
            display: inline-flex; align-items: center; justify-content: center;
            color: #fff; text-decoration: none; font-size: 22px;
        }
        .app-bar .icon-btn:active { background: rgba(255,255,255,.2); }
        .app-bar .title { font-size: 20px; font-weight: 500; line-height: 1.2; flex: 1; }
        .app-bar .subtitle { display: block; font-size: 12px; font-weight: 400; opacity: .8; }
        .page-container { max-width: 640px; margin: 0 auto; padding: 12px; }
        .form-card, .form-body { background: transparent; box-shadow: none; border-radius: 0; padding: 0; overflow: visible; }
        /* Section cards */
        .form-section {
            background: #fff;
            border-radius: 16px;
            padding: 16px;
            margin-bottom: 12px;
            box-shadow: 0 1px 3px rgba(0,0,0,.12);
        }
        .form-section-title {
            font-size: 13px; font-weight: 700; letter-spacing: .6px; text-transform: uppercase;
            color: var(--green-700);
            display: flex; align-items: center; gap: 10px;
            margin-bottom: 14px; padding: 0; border: 0;
        }
        .form-section-title i {
            width: 32px; height: 32px; border-radius: 50%;
            background: #e3f1e8; color: var(--green-700);
            display: inline-flex; align-items: center; justify-content: center; font-size: 16px;
        }
        .form-label { font-size: 12px; font-weight: 500; color: #5f6f66; margin-bottom: 4px; padding-left: 2px; }
        .form-control, .form-select {
            min-height: 52px; font-size: 16px;
            border: 0; border-bottom: 2px solid #c5d1ca; border-radius: 10px 10px 0 0;
            background: #eef3f0; padding: 12px 14px;
        }
        .form-control:focus, .form-select:focus {
            background: #e6efe9; border-bottom-color: var(--green-500); box-shadow: none;
        }
        .row > [class*="col-"] { margin-bottom: 12px !important; }
        .row > [class*="col-"]:last-child { margin-bottom: 0 !important; }
        .row { margin-bottom: 0; }
        /* Select2 */
        .select2-container .select2-selection--single {
            min-height: 52px; border: 0 !important; border-bottom: 2px solid #c5d1ca !important;
            border-radius: 10px 10px 0 0 !important; background: #eef3f0;
        }
        .select2-container .select2-selection--single .select2-selection__rendered { line-height: 50px; padding-left: 14px; font-size: 16px; }
        .select2-container .select2-selection--single .select2-selection__arrow { height: 50px; }
        .select2-container--open .select2-selection--single { border-bottom-color: var(--green-500) !important; }
        .select2-dropdown { border: 0; border-radius: 12px; box-shadow: 0 6px 20px rgba(0,0,0,.25); overflow: hidden; }
        .select2-search--dropdown .select2-search__field { font-size: 16px; min-height: 44px; border-radius: 8px; }
        .select2-results__option { padding: 14px 16px; font-size: 16px; }
        /* Bottom action bar */
        .bottom-bar {
            position: fixed; left: 0; right: 0; bottom: 0; z-index: 1030;
            background: #fff;
            padding: 12px 16px calc(12px + env(safe-area-inset-bottom));
            box-shadow: 0 -2px 8px rgba(0,0,0,.15);
            display: flex; gap: 12px; justify-content: center;
        }
        .bottom-bar .btn { min-height: 52px; border-radius: 26px; font-weight: 500; font-size: 16px; letter-spacing: .3px; }
        .bottom-bar .btn-submit {
            flex: 1; max-width: 420px; background: var(--green-700); color: #fff; border: 0;
            box-shadow: 0 3px 8px rgba(27,94,63,.45);
        }
        .bottom-bar .btn-submit:active { background: var(--green-900); transform: scale(.98); }
        .bottom-bar .btn-cancel { border: 0; color: var(--green-700); background: transparent; padding: 0 20px; }
        .bottom-bar .btn-cancel:active { background: #e3f1e8; }
        /* Snackbar-style notice */
        .snack {
            position: fixed; left: 12px; right: 12px; z-index: 1040;
            top: calc(var(--appbar-h) + env(safe-area-inset-top) + 8px);
            max-width: 616px; margin: 0 auto;
            border-radius: 12px; padding: 14px 16px; color: #fff; font-size: 14px;
            box-shadow: 0 4px 14px rgba(0,0,0,.3);
            display: flex; align-items: center; gap: 10px;
            animation: snackIn .3s ease, snackOut .4s ease 4.5s forwards;
        }
        .snack.ok { background: #2e7d32; }
        .snack.err { background: #c62828; }
        @keyframes snackIn { from { transform: translateY(-20px); opacity: 0; } to { transform: none; opacity: 1; } }
        @keyframes snackOut { to { opacity: 0; visibility: hidden; } }
        @media (min-width: 768px) {
            .form-section { padding: 20px; }
        }
    </style>
</head>
<body>
    <header class="app-bar">
        <a href="index.php" class="icon-btn" aria-label="Kembali"><i class="bi bi-arrow-left"></i></a>
        <div class="title">
            Tracking Santri
            <span class="subtitle"><?= $edit_tracking ? 'Edit data' : 'Tambah data' ?></span>
        </div>
    </header>

    <?php if ($tracking_notice): ?>
        <div class="snack <?= $tracking_notice['success'] ? 'ok' : 'err' ?>" role="alert">
            <i class="bi bi-<?= $tracking_notice['success'] ? 'check-circle-fill' : 'exclamation-triangle-fill' ?>"></i>
            <span><?= $controller->escape($tracking_notice['message']) ?></span>
        </div>
    <?php endif; ?>

    <div class="page-container">
        <div class="form-card">
            <div class="form-body">
                <form method="POST">
                    <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                    <?php if ($edit_tracking): ?>
                        <input type="hidden" name="id_tracking" value="<?= $edit_tracking['id'] ?>">
                    <?php endif; ?>

                    <div class="form-section">
                        <div class="form-section-title">
                            <i class="bi bi-person"></i> Data Santri
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Pilih Santri *</label>
                            <select name="santri_id" id="santriSelect" class="form-select" required>
                                <option value="">-- Pilih Santri --</option>
                                <?php foreach ($all_santri as $santri): ?>
                                    <option value="<?= (int)$santri['id'] ?>"
                                        <?= $santri['tracking_id'] ? 'data-tracking-id="' . (int)$santri['tracking_id'] . '"' : '' ?>
                                        <?= $edit_tracking && $edit_tracking['santri_id'] == $santri['id'] ? 'selected' : '' ?>>
                                        <?= $controller->escape($santri['nama_lengkap']) ?><?= $santri['tracking_id'] ? ' (sudah ada data)' : '' ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="form-section">
                        <div class="form-section-title">
                            <i class="bi bi-calendar-check"></i> Tanggal Perjalanan
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Tanggal Masuk Santri</label>
                                <input type="date" name="tanggal_masuk" class="form-control" value="<?= $edit_tracking ? $controller->escape($edit_tracking['tanggal_masuk']) : '' ?>">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Tanggal Masuk Saringan</label>
                                <input type="date" name="tanggal_saringan" class="form-control" value="<?= $edit_tracking ? $controller->escape($edit_tracking['tanggal_saringan']) : '' ?>">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Tanggal Lulus dari Pondok</label>
                                <input type="date" name="tanggal_lulus_pondok" class="form-control" value="<?= $edit_tracking ? $controller->escape($edit_tracking['tanggal_lulus_pondok']) : '' ?>">
                            </div>
                        </div>
                    </div>

                    <div class="form-section">
                        <div class="form-section-title">
                            <i class="bi bi-geo-alt"></i> Tahap Uji Kediri
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Tanggal Uji di Kediri</label>
                                <input type="date" name="tanggal_uji_kediri" class="form-control" value="<?= $edit_tracking ? $controller->escape($edit_tracking['tanggal_uji_kediri']) : '' ?>">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Tanggal Lulus dari Kediri</label>
                                <input type="date" name="tanggal_lulus_kediri" class="form-control" value="<?= $edit_tracking ? $controller->escape($edit_tracking['tanggal_lulus_kediri']) : '' ?>">
                            </div>
                        </div>
                    </div>

                    <div class="form-section">
                        <div class="form-section-title">
                            <i class="bi bi-geo"></i> Tahap Uji Kertosono
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Tanggal Uji di Kertosono</label>
                                <input type="date" name="tanggal_uji_kertosono" class="form-control" value="<?= $edit_tracking ? $controller->escape($edit_tracking['tanggal_uji_kertosono']) : '' ?>">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Tanggal Lulus dari Kertosono</label>
                                <input type="date" name="tanggal_lulus_kertosono" class="form-control" value="<?= $edit_tracking ? $controller->escape($edit_tracking['tanggal_lulus_kertosono']) : '' ?>">
                            </div>
                        </div>
                    </div>

                    <div class="form-section">
                        <div class="form-section-title">
                            <i class="bi bi-geo-fill"></i> Lokasi Tugas
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Lokasi Tugas Pertama</label>
                                <input type="text" name="lokasi_tugas1" class="form-control" maxlength="200" value="<?= $edit_tracking ? $controller->escape($edit_tracking['lokasi_tugas1']) : '' ?>">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Lokasi Tugas Kedua</label>
                                <input type="text" name="lokasi_tugas2" class="form-control" maxlength="200" value="<?= $edit_tracking ? $controller->escape($edit_tracking['lokasi_tugas2']) : '' ?>">
                            </div>
                        </div>
                    </div>

                    <div class="form-section">
                        <div class="form-section-title">
                            <i class="bi bi-book"></i> Hadist Besar
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Tanggal Hadist Besar</label>
                                <input type="date" name="tanggal_hadist_besar" class="form-control" value="<?= $edit_tracking ? $controller->escape($edit_tracking['tanggal_hadist_besar']) : '' ?>">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Nama Pondok Hadist</label>
                                <input type="text" name="pondok_hadist" class="form-control" maxlength="200" value="<?= $edit_tracking ? $controller->escape($edit_tracking['pondok_hadist']) : '' ?>">
                            </div>
                        </div>
                    </div>

                    <div class="bottom-bar">
                        <a href="index.php" class="btn btn-cancel">Batal</a>
                        <button type="submit" class="btn btn-submit">
                            <i class="bi bi-check2 me-2"></i>Simpan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    $(document).ready(function() {
        $('#santriSelect').select2({
            placeholder: 'Ketik minimal 3 huruf untuk mencari santri...',
            minimumInputLength: 3,
            width: '100%',
            allowClear: true,
            language: {
                inputTooShort: function(args) {
                    var remainingChars = args.minimum - args.input.length;
                    return "Masukkan minimal " + remainingChars + " huruf lagi";
                },
                noResults: function() {
                    return "Santri tidak ditemukan";
                },
                searching: function() {
                    return "Mencari santri...";
                }
            }
        });

        $('#santriSelect').on('select2:select', function(e) {
            var trackingId = $(e.params.data.element).data('tracking-id');
            if (trackingId && !$('input[name="id_tracking"]').length) {
                window.location.href = <?= json_encode($edit_url_base) ?> + trackingId;
                return;
            }
            var santriId = e.params.data.id;
            if (santriId) {
                $.ajax({
                    url: 'get_santri_data.php',
                    type: 'GET',
                    data: { id: santriId },
                    dataType: 'json',
                    success: function(response) {
                        if (response.success && response.created_at) {
                            var tanggalMasuk = new Date(response.created_at);
                            var formattedDate = tanggalMasuk.toISOString().split('T')[0];
                            var tanggalMasukField = $('input[name="tanggal_masuk"]');
                            if (!tanggalMasukField.val()) {
                                tanggalMasukField.val(formattedDate);
                            }
                        }
                    },
                    error: function(xhr, status, error) {
                        console.error('Error mengambil data santri:', error);
                    }
                });
            }
        });
    });
    </script>
</body>
</html>