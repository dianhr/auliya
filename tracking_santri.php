<?php
require_once __DIR__ . '/controllers/AdminController.php';
require_once __DIR__ . '/models/TrackingSantri.php';
require_once __DIR__ . '/models/PendaftaranSantri.php';

$controller = new AdminController();
if (!$controller->isLoggedIn()) {
    header("Location: admin2021.php");
    exit();
}

$conn = $controller->getConnection();
$trackingModel = new TrackingSantri($conn);

// CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrf_token = $_SESSION['csrf_token'];

// Process form submission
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
        } else {
            $error = $conn->error;
            $_SESSION['tracking_notice'] = ['success' => false, 'message' => 'Gagal menyimpan data tracking. Error: ' . $error];
        }
    }

    unset($_SESSION['csrf_token']);
    header("Location: tracking_santri.php");
    exit();
}

// Process delete
if (isset($_GET['delete_tracking']) && is_numeric($_GET['delete_tracking'])) {
    $id = (int)$_GET['delete_tracking'];
    if ($trackingModel->delete($id)) {
        $_SESSION['tracking_notice'] = ['success' => true, 'message' => 'Data tracking berhasil dihapus.'];
    } else {
        $_SESSION['tracking_notice'] = ['success' => false, 'message' => 'Gagal menghapus data tracking.'];
    }
    header("Location: tracking_santri.php");
    exit();
}

// Process fill tanggal_masuk otomatis
if (isset($_GET['fill_tanggal_masuk']) && $_GET['fill_tanggal_masuk'] == '1') {
    $result = $conn->query("SELECT t.id, t.santri_id, p.created_at 
                            FROM tracking_santri t 
                            JOIN pendaftaran_santri p ON t.santri_id = p.id 
                            WHERE t.tanggal_masuk IS NULL OR t.tanggal_masuk = ''");
    
    $updated_count = 0;
    if ($result && $result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $tanggal_masuk = date('Y-m-d', strtotime($row['created_at']));
            $update_stmt = $conn->prepare("UPDATE tracking_santri SET tanggal_masuk = ? WHERE id = ?");
            $update_stmt->bind_param("si", $tanggal_masuk, $row['id']);
            if ($update_stmt->execute()) {
                $updated_count++;
            }
        }
    }
    
    if ($updated_count > 0) {
        $_SESSION['tracking_notice'] = ['success' => true, 'message' => "Berhasil mengisi tanggal masuk untuk $updated_count santri."];
    } else {
        $_SESSION['tracking_notice'] = ['success' => true, 'message' => 'Semua data tracking sudah memiliki tanggal masuk.'];
    }
    header("Location: tracking_santri.php");
    exit();
}

// Get edit data
$edit_tracking = null;
if (isset($_GET['edit_tracking']) && is_numeric($_GET['edit_tracking'])) {
    $id = (int)$_GET['edit_tracking'];
    $edit_tracking = $trackingModel->getById($id);
    
    // Jika tanggal_masuk masih kosong, ambil dari created_at pendaftaran santri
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

// Get available santri for dropdown
$available_santri = $trackingModel->getAvailableSantri();
if ($edit_tracking) {
    // Jika dalam mode edit, tambahkan santri yang sedang di-edit ke daftar available
    $available_santri[] = [
        'id' => $edit_tracking['santri_id'],
        'nama_lengkap' => $edit_tracking['nama_lengkap'],
        'jenis_kelamin' => $edit_tracking['jenis_kelamin']
    ];
    // Urutkan kembali berdasarkan nama
    usort($available_santri, function($a, $b) {
        return strcmp($a['nama_lengkap'], $b['nama_lengkap']);
    });
}

// Pagination
$limit = 12;
$page = isset($_GET['p']) && is_numeric($_GET['p']) ? (int)$_GET['p'] : 1;
$offset = ($page - 1) * $limit;
$tracking_list = $trackingModel->getPage($limit, $offset);
$tracking_total = $trackingModel->countAll();
$total_pages = ceil($tracking_total / $limit);
$format_tracking_date = static function ($date) {
    $date = trim($date ?? '');
    return $date !== '' ? date('d/m/Y', strtotime($date)) : 'Belum diisi';
};

// Get notice
$tracking_notice = $_SESSION['tracking_notice'] ?? null;
unset($_SESSION['tracking_notice']);

// Include header
include 'views/admin_header.php';
?>

<style>
    .tracking-page {
        max-width: 1440px;
        margin: 0 auto;
        padding-bottom: 32px;
    }
    .tracking-page-heading h2 {
        color: #173b2c;
        font-size: clamp(1.35rem, 2.5vw, 1.8rem);
        font-weight: 700;
        letter-spacing: -.03em;
    }
    .tracking-page-heading p {
        margin: 6px 0 0;
        color: #738078;
    }
    .tracking-total-pill {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        min-height: 38px;
        padding: 8px 13px;
        background: #e7f3eb;
        color: #14532d;
        font-size: .85rem;
        font-weight: 700;
    }
    .tracking-stats {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 14px;
        margin: 22px 0;
    }
    .tracking-stat {
        min-height: 110px;
        margin: 0;
        padding: 18px !important;
        border-radius: 18px;
        box-shadow: 0 5px 16px rgba(17, 46, 31, .09);
    }
    .tracking-stat h6 {
        font-size: .8rem;
        font-weight: 600;
        opacity: .9;
    }
    .tracking-stat h3 {
        font-size: 1.7rem;
        font-weight: 750;
    }
    .tracking-list-card {
        border-radius: 20px;
    }
    .tracking-list-card > .card-body {
        padding: 20px;
    }
    .tracking-mobile-list {
        display: none;
    }
    .tracking-mobile-card {
        padding: 17px;
        border: 1px solid #e8eee9;
        border-radius: 18px;
        background: #fff;
        box-shadow: 0 5px 18px rgba(22, 54, 35, .055);
    }
    .tracking-mobile-card + .tracking-mobile-card {
        margin-top: 12px;
    }
    .tracking-mobile-card-header {
        display: flex;
        align-items: flex-start;
        gap: 12px;
    }
    .tracking-avatar {
        display: grid;
        flex: 0 0 46px;
        width: 46px;
        height: 46px;
        place-items: center;
        border-radius: 15px;
        background: #e7f3eb;
        color: #14532d;
        font-size: 1rem;
        font-weight: 750;
        text-transform: uppercase;
    }
    .tracking-student-name {
        min-width: 0;
        margin: 1px 0 5px;
        color: #1d3127;
        font-size: 1rem;
        font-weight: 700;
        overflow-wrap: anywhere;
    }
    .tracking-student-meta {
        color: #77837b;
        font-size: .8rem;
    }
    .tracking-status {
        flex: 0 0 auto;
        margin-left: auto;
        padding: 6px 9px;
        border-radius: 99px;
        background: #fff4d6;
        color: #8a5b00;
        font-size: .7rem;
        font-weight: 700;
    }
    .tracking-status.is-graduated {
        background: #e7f3eb;
        color: #14532d;
    }
    .tracking-progress {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 8px;
        margin: 17px 0;
        padding: 14px 0;
        border-top: 1px solid #edf1ed;
        border-bottom: 1px solid #edf1ed;
    }
    .tracking-progress-item {
        min-width: 0;
        color: #768178;
        font-size: .68rem;
        line-height: 1.4;
    }
    .tracking-progress-item strong {
        display: block;
        margin-top: 4px;
        color: #24352b;
        font-size: .78rem;
        font-weight: 650;
    }
    .tracking-mobile-actions {
        display: flex;
        gap: 9px;
    }
    .tracking-mobile-actions .btn {
        display: inline-flex;
        min-height: 44px;
        align-items: center;
        justify-content: center;
        gap: 8px;
    }
    .tracking-mobile-actions .btn-warning {
        flex: 1;
    }
    .tracking-modal .modal-dialog {
        width: calc(100vw - 2rem);
        max-width: 900px;
        margin: 1rem auto;
    }
    .tracking-modal .modal-content {
        overflow: hidden;
    }
    .tracking-modal form {
        display: flex;
        flex-direction: column;
        min-height: 0;
    }
    .tracking-modal .modal-header {
        flex: 0 0 auto;
    }
    .tracking-modal .modal-title {
        color: #173b2c;
        font-size: 1.1rem;
        font-weight: 750;
    }
    .tracking-modal .modal-body {
        overflow-y: auto;
        overscroll-behavior: contain;
    }
    .tracking-form-section {
        margin-bottom: 20px;
        padding: 16px;
        border: 1px solid #e9efea;
        border-radius: 16px;
        background: #fbfcfb;
    }
    .tracking-form-section h6 {
        display: flex;
        align-items: center;
        gap: 9px;
        margin: 0 0 15px;
        color: #14532d;
        font-size: .94rem;
        font-weight: 700;
    }
    .tracking-form-section h6 i {
        width: 19px;
        text-align: center;
    }
    .tracking-modal .form-label {
        margin-bottom: 7px;
        color: #47554c;
        font-size: .82rem;
        font-weight: 600;
    }
    .tracking-modal .form-control,
    .tracking-modal .form-select {
        min-height: 48px;
        border-color: #dce5de;
        border-radius: 12px;
        background-color: #fff;
        font-size: 16px;
    }
    .tracking-modal .modal-footer {
        flex: 0 0 auto;
        gap: 9px;
        padding: 15px 20px;
        border-top: 1px solid #edf1ed;
        background: #fff;
    }
    .tracking-modal .modal-footer .btn {
        min-height: 48px;
    }
    .tracking-modal .select2-container .select2-selection--single {
        height: 48px;
        border: 1px solid #dce5de;
        border-radius: 12px;
    }
    .tracking-modal .select2-container .select2-selection__rendered {
        padding-top: 9px;
        padding-left: 13px;
    }
    .tracking-modal .select2-container .select2-selection__arrow {
        top: 10px;
        right: 6px;
    }
    @media (min-width: 576px) {
        .tracking-heading-actions {
            width: auto !important;
        }
        .tracking-heading-actions .btn {
            width: auto !important;
        }
    }
    @media (max-width: 767.98px) {
        .tracking-page {
            padding: 8px 0 calc(20px + env(safe-area-inset-bottom));
        }
        .tracking-page-heading {
            align-items: stretch !important;
            gap: 15px !important;
            margin-bottom: 18px !important;
        }
        .tracking-page-heading p {
            font-size: .84rem;
        }
        .tracking-page-heading .tracking-heading-actions {
            display: grid !important;
            grid-template-columns: 1fr auto;
            align-items: center !important;
            gap: 10px !important;
        }
        .tracking-page-heading .tracking-heading-actions .btn {
            min-height: 50px !important;
            border-radius: 15px;
            font-weight: 700;
        }
        .tracking-total-pill {
            min-height: 40px;
            margin: 0 !important;
        }
        .tracking-stats {
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 10px;
            margin: 18px 0;
        }
        .tracking-stat {
            min-height: 94px;
            padding: 14px !important;
            border-radius: 16px;
        }
        .tracking-stat h6 {
            min-height: 2em;
            margin-bottom: 6px;
            font-size: .73rem;
        }
        .tracking-stat h3 {
            font-size: 1.45rem;
        }
        .tracking-list-card {
            margin: 0 -4px 12px;
            border-radius: 20px;
            background: transparent;
            box-shadow: none;
        }
        .tracking-list-card > .card-body {
            padding: 0;
        }
        .tracking-list-title {
            margin: 0 0 12px;
            color: #24352b;
            font-size: 1rem;
            font-weight: 700;
        }
        .tracking-table-wrap {
            display: none;
        }
        .tracking-mobile-list {
            display: block;
        }
        .tracking-mobile-card {
            padding: 15px;
            border-radius: 18px;
        }
        .tracking-modal .modal-dialog {
            width: 100%;
            max-width: none;
            display: flex;
            align-items: stretch;
            min-height: 100%;
            height: 100%;
            height: 100dvh;
            margin: 0;
        }
        .tracking-modal .modal-content {
            display: flex;
            flex: 1 1 auto;
            flex-direction: column;
            height: 100%;
            max-height: 100%;
            min-height: 0;
            border-radius: 0;
        }
        .tracking-modal form {
            flex: 1 1 auto;
            height: 100%;
            min-height: 0;
        }
        .tracking-modal .modal-header {
            padding: 16px 18px;
            padding-top: calc(16px + env(safe-area-inset-top));
        }
        .tracking-modal .modal-body {
            flex: 1 1 0%;
            min-height: 0;
            padding: 16px;
            overflow-x: hidden;
            overflow-y: scroll;
            overscroll-behavior-y: contain;
            -webkit-overflow-scrolling: touch;
            touch-action: pan-y;
        }
        .tracking-form-section {
            margin-bottom: 13px;
            padding: 14px;
            border-radius: 15px;
        }
        .tracking-form-section .row {
            --bs-gutter-x: 0;
        }
        .tracking-modal .modal-footer {
            padding: 12px 16px calc(12px + env(safe-area-inset-bottom));
        }
        .tracking-modal .modal-footer .btn {
            flex: 1;
            border-radius: 13px;
            font-weight: 700;
            padding-right: 10px;
            padding-left: 10px;
            white-space: nowrap;
        }
    }
</style>

<!-- Header Tracking Santri Responsif -->
<div class="container-fluid px-3 px-md-4 tracking-page">
    <div class="d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center mb-4 gap-3 tracking-page-heading">
        <div>
            <h2 class="mb-0">Perjalanan Santri</h2>
            <p>Pantau tahapan pendidikan dan penugasan santri.</p>
        </div>
        <div class="d-flex flex-column flex-sm-row align-items-start align-items-sm-center gap-2 w-100 w-sm-auto tracking-heading-actions">
            <?php if ($edit_tracking): ?>
            <a href="tracking_santri.php" class="btn btn-success w-100 w-sm-auto" style="min-height: 48px; display: flex; align-items: center; justify-content: center;">
                <i class="fas fa-arrow-left me-2"></i>Kembali
            </a>
            <?php else: ?>
            <button type="button" class="btn btn-success w-100 w-sm-auto" style="min-height: 48px; display: flex; align-items: center; justify-content: center;" data-bs-toggle="modal" data-bs-target="#trackingModal">
                <i class="fas fa-plus me-2"></i>Tambah Data
            </button>
            <a href="tracking_santri.php?fill_tanggal_masuk=1" class="btn btn-outline-primary w-100 w-sm-auto" style="min-height: 48px; display: flex; align-items: center; justify-content: center;">
                <i class="fas fa-calendar-plus me-2"></i>Isi Tgl Masuk Otomatis
            </a>
            <?php endif; ?>
            <span class="badge tracking-total-pill"><i class="fas fa-users" aria-hidden="true"></i><?= $tracking_total ?> Santri</span>
        </div>
    </div>
    
    <?php if ($tracking_notice): ?>
    <div class="alert alert-<?= $tracking_notice['success'] ? 'success' : 'danger' ?>">
        <?= $controller->escape($tracking_notice['message']) ?>
    </div>
    <?php endif; ?>
    
    <!-- Statistik Tracking -->
    <div class="tracking-stats">
        <div class="card stat-card tracking-stat text-white" style="background: linear-gradient(135deg,#127c68,#24a184)">
            <h6 class="mb-2">Total Tracking</h6>
            <h3 class="mb-0"><?= $tracking_total ?></h3>
        </div>
        <div class="card stat-card tracking-stat text-white" style="background: linear-gradient(135deg,#a86908,#e1a42b)">
            <h6 class="mb-2">Santri Aktif</h6>
            <h3 class="mb-0"><?= count(array_filter($tracking_list, function($t) { return empty($t['tanggal_lulus_pondok']); })) ?></h3>
        </div>
        <div class="card stat-card tracking-stat text-white" style="background: linear-gradient(135deg,#167344,#24a15e)">
            <h6 class="mb-2">Lulus Pondok</h6>
            <h3 class="mb-0"><?= count(array_filter($tracking_list, function($t) { return !empty($t['tanggal_lulus_pondok']); })) ?></h3>
        </div>
        <div class="card stat-card tracking-stat text-white" style="background: linear-gradient(135deg,#43536b,#687a95)">
            <h6 class="mb-2">Lulus Hadist</h6>
            <h3 class="mb-0"><?= count(array_filter($tracking_list, function($t) { return !empty($t['tanggal_hadist_besar']); })) ?></h3>
        </div>
    </div>
    
    <!-- Tabel Tracking Responsif -->
    <div class="card shadow-sm tracking-list-card">
        <div class="card-body">
            <h3 class="tracking-list-title">Daftar perjalanan</h3>
            <div class="table-responsive tracking-table-wrap">
                <table class="table table-striped table-hover">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Nama Santri</th>
                            <th>Tgl Masuk</th>
                            <th>Tgl Saringan</th>
                            <th>Tgl Lulus Pondok</th>
                            <th>Tgl Uji Kediri</th>
                            <th>Tgl Lulus Kediri</th>
                            <th>Tgl Uji Kertosono</th>
                            <th>Tgl Lulus Kertosono</th>
                            <th>Lokasi Tugas 1</th>
                            <th>Lokasi Tugas 2</th>
                            <th>Tgl Hadist Besar</th>
                            <th>Pondok Hadist</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($tracking_list as $index => $tracking): ?>
                        <tr>
                            <td><?= $offset + $index + 1 ?></td>
                            <td><?= $controller->escape($tracking['nama_lengkap']) ?></td>
                            <td><?= $format_tracking_date($tracking['tanggal_masuk']) ?></td>
                            <td><?= $format_tracking_date($tracking['tanggal_saringan']) ?></td>
                            <td><?= $format_tracking_date($tracking['tanggal_lulus_pondok']) ?></td>
                            <td><?= $format_tracking_date($tracking['tanggal_uji_kediri']) ?></td>
                            <td><?= $format_tracking_date($tracking['tanggal_lulus_kediri']) ?></td>
                            <td><?= $format_tracking_date($tracking['tanggal_uji_kertosono']) ?></td>
                            <td><?= $format_tracking_date($tracking['tanggal_lulus_kertosono']) ?></td>
                            <td><?= $controller->escape($tracking['lokasi_tugas1'] ?? '-') ?></td>
                            <td><?= $controller->escape($tracking['lokasi_tugas2'] ?? '-') ?></td>
                            <td><?= $format_tracking_date($tracking['tanggal_hadist_besar']) ?></td>
                            <td><?= $controller->escape($tracking['pondok_hadist'] ?? '-') ?></td>
                            <td>
                                <div class="d-flex gap-1">
                                    <a href="tracking_santri.php?edit_tracking=<?= $tracking['id'] ?>" class="btn btn-sm btn-warning" style="min-width: 44px; min-height: 44px; display: flex; align-items: center; justify-content: center;">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <a href="tracking_santri.php?delete_tracking=<?= $tracking['id'] ?>" class="btn btn-sm btn-danger delete-btn" style="min-width: 44px; min-height: 44px; display: flex; align-items: center; justify-content: center;">
                                        <i class="fas fa-trash"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (empty($tracking_list)): ?>
                        <tr>
                            <td colspan="14" class="text-center">Belum ada data tracking santri.</td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <div class="tracking-mobile-list">
                <?php foreach ($tracking_list as $index => $tracking): ?>
                <?php
                    $is_graduated = !empty($tracking['tanggal_lulus_pondok']);
                    $tracking_status = !empty($tracking['tanggal_hadist_besar'])
                        ? 'Lulus Hadist'
                        : ($is_graduated ? 'Lulus Pondok' : 'Aktif');
                ?>
                <article class="tracking-mobile-card">
                    <div class="tracking-mobile-card-header">
                        <div class="tracking-avatar" aria-hidden="true"><?= $controller->escape(strtoupper(substr($tracking['nama_lengkap'], 0, 1))) ?></div>
                        <div class="flex-grow-1">
                            <h4 class="tracking-student-name"><?= $controller->escape($tracking['nama_lengkap']) ?></h4>
                            <div class="tracking-student-meta">
                                <?= $offset + $index + 1 ?> · <?= ($tracking['jenis_kelamin'] ?? '') === 'L' ? 'Laki-laki' : 'Perempuan' ?>
                            </div>
                        </div>
                        <span class="tracking-status <?= $is_graduated ? 'is-graduated' : '' ?>"><?= $tracking_status ?></span>
                    </div>
                    <div class="tracking-progress">
                        <div class="tracking-progress-item">
                            Masuk pondok
                            <strong><?= $format_tracking_date($tracking['tanggal_masuk'] ?? null) ?></strong>
                        </div>
                        <div class="tracking-progress-item">
                            Lulus pondok
                            <strong><?= $format_tracking_date($tracking['tanggal_lulus_pondok'] ?? null) ?></strong>
                        </div>
                        <div class="tracking-progress-item">
                            Hadist besar
                            <strong><?= $format_tracking_date($tracking['tanggal_hadist_besar'] ?? null) ?></strong>
                        </div>
                    </div>
                    <details class="tracking-mobile-details">
                        <summary class="mb-3 text-success fw-semibold">Lihat perjalanan lainnya</summary>
                        <div class="tracking-progress">
                            <div class="tracking-progress-item">
                                Masuk saringan
                                <strong><?= $format_tracking_date($tracking['tanggal_saringan'] ?? null) ?></strong>
                            </div>
                            <div class="tracking-progress-item">
                                Uji Kediri
                                <strong><?= $format_tracking_date($tracking['tanggal_uji_kediri'] ?? null) ?></strong>
                            </div>
                            <div class="tracking-progress-item">
                                Lulus Kediri
                                <strong><?= $format_tracking_date($tracking['tanggal_lulus_kediri'] ?? null) ?></strong>
                            </div>
                            <div class="tracking-progress-item">
                                Uji Kertosono
                                <strong><?= $format_tracking_date($tracking['tanggal_uji_kertosono'] ?? null) ?></strong>
                            </div>
                            <div class="tracking-progress-item">
                                Lulus Kertosono
                                <strong><?= $format_tracking_date($tracking['tanggal_lulus_kertosono'] ?? null) ?></strong>
                            </div>
                            <div class="tracking-progress-item">
                                Pondok Hadist
                                <strong><?= $controller->escape($tracking['pondok_hadist'] ?? 'Belum diisi') ?></strong>
                            </div>
                        </div>
                        <?php if (!empty($tracking['lokasi_tugas1']) || !empty($tracking['lokasi_tugas2'])): ?>
                        <div class="tracking-student-meta mb-2">
                            <strong>Lokasi tugas:</strong>
                            <?= $controller->escape(implode(' · ', array_filter([$tracking['lokasi_tugas1'] ?? '', $tracking['lokasi_tugas2'] ?? '']))) ?>
                        </div>
                        <?php endif; ?>
                    </details>
                    <div class="tracking-mobile-actions">
                        <a href="tracking_santri.php?edit_tracking=<?= (int)$tracking['id'] ?>" class="btn btn-warning">
                            <i class="fas fa-pen" aria-hidden="true"></i>Edit data
                        </a>
                        <a href="tracking_santri.php?delete_tracking=<?= (int)$tracking['id'] ?>" class="btn btn-outline-danger delete-btn" aria-label="Hapus tracking <?= $controller->escape($tracking['nama_lengkap']) ?>">
                            <i class="fas fa-trash" aria-hidden="true"></i>
                        </a>
                    </div>
                </article>
                <?php endforeach; ?>
                <?php if (empty($tracking_list)): ?>
                <div class="tracking-mobile-card text-center py-5">
                    <div class="tracking-avatar mx-auto mb-3"><i class="fas fa-route" aria-hidden="true"></i></div>
                    <h4 class="tracking-student-name">Belum ada data tracking</h4>
                    <p class="tracking-student-meta mb-0">Tambahkan perjalanan santri untuk mulai memantau progresnya.</p>
                </div>
                <?php endif; ?>
            </div>
            
            <!-- Pagination -->
            <?php if ($total_pages > 1): ?>
            <nav aria-label="Page navigation" class="mt-4">
                <ul class="pagination justify-content-center">
                    <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                        <a class="page-link" href="tracking_santri.php?p=<?= $page - 1 ?>">Sebelumnya</a>
                    </li>
                    <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                    <li class="page-item <?= $page == $i ? 'active' : '' ?>">
                        <a class="page-link" href="tracking_santri.php?p=<?= $i ?>"><?= $i ?></a>
                    </li>
                    <?php endfor; ?>
                    <li class="page-item <?= $page >= $total_pages ? 'disabled' : '' ?>">
                        <a class="page-link" href="tracking_santri.php?p=<?= $page + 1 ?>">Berikutnya</a>
                    </li>
                </ul>
            </nav>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Modal Form Tracking -->
<div class="modal fade tracking-modal" id="trackingModal" tabindex="-1" aria-labelledby="trackingModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                <?php if ($edit_tracking): ?>
                <input type="hidden" name="id_tracking" value="<?= $edit_tracking['id'] ?>">
                <?php endif; ?>
                <div class="modal-header">
                    <div>
                        <h5 class="modal-title" id="trackingModalTitle"><?= $edit_tracking ? 'Edit' : 'Tambah' ?> Data Tracking Santri</h5>
                        <small class="text-muted">Isi tahapan perjalanan santri di bawah ini.</small>
                    </div>
                    <?php if ($edit_tracking): ?>
                    <a href="tracking_santri.php" class="btn-close"></a>
                    <?php else: ?>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    <?php endif; ?>
                </div>
                <div class="modal-body">
                    <section class="tracking-form-section">
                        <h6><i class="fas fa-user-graduate" aria-hidden="true"></i>Data Santri</h6>
                        <div class="row">
                        <div class="col-12 mb-3">
                            <label class="form-label">Pilih Santri *</label>
                            <select name="santri_id" id="santriSelect" class="form-select" required style="min-height: 48px;">
                                <option value="">Pilih santri...</option>
                                <?php foreach ($available_santri as $santri): ?>
                                <option value="<?= $santri['id'] ?>" <?= ($edit_tracking && $edit_tracking['santri_id'] == $santri['id']) ? 'selected' : '' ?>>
                                    <?= $controller->escape($santri['nama_lengkap']) ?> (<?= $santri['jenis_kelamin'] == 'L' ? 'Laki-laki' : 'Perempuan' ?>)
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        </div>
                    </section>

                    <section class="tracking-form-section">
                    <h6><i class="fas fa-mosque" aria-hidden="true"></i>Perjalanan di Pondok</h6>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Tanggal Masuk Santri</label>
                            <input type="date" name="tanggal_masuk" class="form-control" value="<?= $edit_tracking ? $controller->escape($edit_tracking['tanggal_masuk']) : '' ?>" style="min-height: 48px;">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Tanggal Masuk Saringan</label>
                            <input type="date" name="tanggal_saringan" class="form-control" value="<?= $edit_tracking ? $controller->escape($edit_tracking['tanggal_saringan']) : '' ?>" style="min-height: 48px;">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Tanggal Lulus dari Pondok</label>
                            <input type="date" name="tanggal_lulus_pondok" class="form-control" value="<?= $edit_tracking ? $controller->escape($edit_tracking['tanggal_lulus_pondok']) : '' ?>" style="min-height: 48px;">
                        </div>
                    </div>
                    </section>

                    <section class="tracking-form-section">
                    <h6><i class="fas fa-book-open" aria-hidden="true"></i>Perjalanan di Kediri</h6>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Tanggal Uji di Kediri</label>
                            <input type="date" name="tanggal_uji_kediri" class="form-control" value="<?= $edit_tracking ? $controller->escape($edit_tracking['tanggal_uji_kediri']) : '' ?>" style="min-height: 48px;">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Tanggal Lulus dari Kediri</label>
                            <input type="date" name="tanggal_lulus_kediri" class="form-control" value="<?= $edit_tracking ? $controller->escape($edit_tracking['tanggal_lulus_kediri']) : '' ?>" style="min-height: 48px;">
                        </div>
                    </div>
                    </section>

                    <section class="tracking-form-section">
                    <h6><i class="fas fa-graduation-cap" aria-hidden="true"></i>Perjalanan di Kertosono</h6>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Tanggal Uji di Kertosono</label>
                            <input type="date" name="tanggal_uji_kertosono" class="form-control" value="<?= $edit_tracking ? $controller->escape($edit_tracking['tanggal_uji_kertosono']) : '' ?>" style="min-height: 48px;">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Tanggal Lulus dari Kertosono</label>
                            <input type="date" name="tanggal_lulus_kertosono" class="form-control" value="<?= $edit_tracking ? $controller->escape($edit_tracking['tanggal_lulus_kertosono']) : '' ?>" style="min-height: 48px;">
                        </div>
                    </div>
                    </section>

                    <section class="tracking-form-section">
                    <h6><i class="fas fa-map-marker-alt" aria-hidden="true"></i>Lokasi Tugas <span class="text-muted fw-normal">(opsional)</span></h6>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Lokasi Tugas Pertama</label>
                            <input type="text" name="lokasi_tugas1" class="form-control" maxlength="200" value="<?= $edit_tracking ? $controller->escape($edit_tracking['lokasi_tugas1']) : '' ?>" style="min-height: 48px;">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Lokasi Tugas Kedua</label>
                            <input type="text" name="lokasi_tugas2" class="form-control" maxlength="200" value="<?= $edit_tracking ? $controller->escape($edit_tracking['lokasi_tugas2']) : '' ?>" style="min-height: 48px;">
                        </div>
                    </div>
                    </section>

                    <section class="tracking-form-section mb-0">
                    <h6><i class="fas fa-book" aria-hidden="true"></i>Hadist Besar</h6>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Tanggal Hadist Besar</label>
                            <input type="date" name="tanggal_hadist_besar" class="form-control" value="<?= $edit_tracking ? $controller->escape($edit_tracking['tanggal_hadist_besar']) : '' ?>" style="min-height: 48px;">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Nama Pondok Hadist</label>
                            <input type="text" name="pondok_hadist" class="form-control" maxlength="200" value="<?= $edit_tracking ? $controller->escape($edit_tracking['pondok_hadist']) : '' ?>" style="min-height: 48px;">
                        </div>
                    </div>
                    </section>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-success"><i class="fas fa-check me-2" aria-hidden="true"></i>Simpan Data</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Tambahkan jQuery dan CSS/JS Select2 (Select2 membutuhkan jQuery) -->
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const modal = new bootstrap.Modal(document.getElementById('trackingModal'));
    modal.show();
    
    // Inisialisasi Select2 setelah modal terbuka
    setTimeout(function() {
        initSelect2();
    }, 500);
});
</script>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Inisialisasi Select2 saat modal dibuka
    document.getElementById('trackingModal').addEventListener('shown.bs.modal', function() {
        initSelect2();
    });
});

function initSelect2() {
    // Hancurkan instance Select2 yang sudah ada jika ada
    if ($('#santriSelect').data('select2')) {
        $('#santriSelect').select2('destroy');
    }
    
    $('#santriSelect').select2({
        placeholder: 'Ketik minimal 3 huruf untuk mencari santri...',
        minimumInputLength: 3,
        width: '100%',
        dropdownParent: $('#trackingModal'),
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

    // Event ketika santri dipilih
    $('#santriSelect').on('select2:select', function(e) {
        var santriId = e.params.data.id;
        if (santriId) {
            // Ambil data santri untuk mendapatkan created_at
            $.ajax({
                url: 'get_santri_data.php',
                type: 'GET',
                data: { id: santriId },
                dataType: 'json',
                success: function(response) {
                    if (response.success && response.created_at) {
                        // Ubah format tanggal dari created_at menjadi format input date (YYYY-MM-DD)
                        var tanggalMasuk = new Date(response.created_at);
                        var formattedDate = tanggalMasuk.toISOString().split('T')[0];
                        
                        // Isi field tanggal_masuk jika masih kosong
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
}
</script>

<?php
include 'views/admin_footer.php';
?>