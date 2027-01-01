<?php
// Modul Admin: Update Sistem PPG (Cek & Tarik Update dari GitHub + Info Versi + Sinkronisasi DB)
if (!$ppg->isAdminPpg()) {
    echo '<div class="alert alert-danger small">Hanya Admin PPG yang memiliki akses ke menu Update Sistem.</div>';
    return;
}

$verInfo = $ppg->getLocalVersionInfo();
$updCfg = $ppg->getUpdateConfig();
$lastCheck = !empty($updCfg['last_check_json']) ? (json_decode($updCfg['last_check_json'], true) ?: null) : null;
$hasCurl = function_exists('curl_init');
$hasZip = class_exists('ZipArchive');
$isUpdateAvailable = $lastCheck && !empty($lastCheck['sha']) && ($updCfg['last_commit'] === '' || $updCfg['last_commit'] !== $lastCheck['sha']);
?>
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
    <div>
        <h4 class="fw-bold mb-1"><i class="fas fa-cloud-arrow-down text-success me-2"></i>Update Sistem PPG</h4>
        <p class="text-muted small mb-0">Cek versi terbaru, tarik pembaruan otomatis dari GitHub, dan sinkronisasi struktur database PPG.</p>
    </div>
    <span class="badge bg-success px-3 py-2">
        <i class="fas fa-tag me-1"></i>Versi <?= $ppg->escape($verInfo['version']) ?>
    </span>
</div>

<!-- Baris 1: Info Versi Lokal & Status Update GitHub -->
<div class="row g-3 mb-4">
    <div class="col-lg-5">
        <div class="card card-clean p-3 p-md-4 h-100 d-flex flex-column">
            <h6 class="fw-bold mb-3"><i class="fas fa-circle-info text-success me-2"></i>Informasi Sistem Lokal</h6>
            <div class="small flex-grow-1">
                <div class="d-flex justify-content-between py-2 border-bottom">
                    <span class="text-muted">Versi Aplikasi</span>
                    <strong class="text-success">v<?= $ppg->escape($verInfo['version']) ?></strong>
                </div>
                <div class="d-flex justify-content-between py-2 border-bottom">
                    <span class="text-muted">Nama Rilis</span>
                    <strong class="text-end"><?= $ppg->escape($verInfo['release_name']) ?></strong>
                </div>
                <div class="d-flex justify-content-between py-2 border-bottom">
                    <span class="text-muted">Commit Terpasang</span>
                    <code><?= !empty($updCfg['last_commit']) ? $ppg->escape(substr($updCfg['last_commit'], 0, 7)) : 'Manual / Awal' ?></code>
                </div>
                <div class="d-flex justify-content-between py-2 border-bottom">
                    <span class="text-muted">Terakhir Diperbarui</span>
                    <span><?= !empty($updCfg['last_updated_at']) ? $ppg->escape($updCfg['last_updated_at']) : '-' ?></span>
                </div>
                <div class="d-flex justify-content-between py-2 border-bottom">
                    <span class="text-muted">PHP Server</span>
                    <strong>PHP <?= $ppg->escape(PHP_VERSION) ?></strong>
                </div>
                <div class="d-flex justify-content-between py-2">
                    <span class="text-muted">Dukungan Server</span>
                    <div class="d-flex gap-1">
                        <span class="badge <?= $hasCurl ? 'bg-success' : 'bg-danger' ?>">cURL <?= $hasCurl ? 'OK' : 'Off' ?></span>
                        <span class="badge <?= $hasZip ? 'bg-success' : 'bg-danger' ?>">ZIP <?= $hasZip ? 'OK' : 'Off' ?></span>
                    </div>
                </div>
            </div>

            <form method="post" data-spa-form class="mt-3 pt-2 border-top">
                <input type="hidden" name="csrf_token" value="<?= $ppg->escape($csrfToken) ?>">
                <button type="submit" name="sync_system_db" class="btn btn-outline-success btn-sm w-100">
                    <i class="fas fa-database me-1"></i> Sinkronisasi &amp; Migrasi Database PPG
                </button>
            </form>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="card card-clean p-3 p-md-4 h-100 d-flex flex-column">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <h6 class="fw-bold mb-0"><i class="fab fa-github text-dark me-2"></i>Cek &amp; Tarik Update GitHub</h6>
                <?php if (!empty($updCfg['repo'])): ?>
                    <span class="badge bg-light text-dark border"><code><?= $ppg->escape($updCfg['repo']) ?></code> (<?= $ppg->escape($updCfg['branch']) ?>)</span>
                <?php else: ?>
                    <span class="badge bg-warning text-dark">Repository belum diatur</span>
                <?php endif; ?>
            </div>

            <?php if ($lastCheck): ?>
                <div class="p-3 rounded-3 border mb-3 small" style="background: <?= $isUpdateAvailable ? '#fffbeb' : '#ecfdf5' ?>;">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                        <?php if ($isUpdateAvailable): ?>
                            <span class="badge bg-warning text-dark"><i class="fas fa-sparkles me-1"></i>Update Tersedia</span>
                        <?php else: ?>
                            <span class="badge bg-success"><i class="fas fa-check-circle me-1"></i>Sudah Versi Terbaru</span>
                        <?php endif; ?>
                        <span class="text-muted" style="font-size: 11px;">Dicek: <?= $ppg->escape($lastCheck['checked_at'] ?? '-') ?></span>
                    </div>
                    <div class="mb-1">
                        <strong>Commit Terbaru:</strong> <code><?= $ppg->escape($lastCheck['short_sha'] ?? '-') ?></code>
                        <?php if (!empty($lastCheck['remote_version'])): ?>
                            · <span class="badge bg-success bg-opacity-10 text-success border border-success-subtle">v<?= $ppg->escape($lastCheck['remote_version']) ?></span>
                        <?php endif; ?>
                    </div>
                    <div class="mb-1"><strong>Pesan Commit:</strong> <?= $ppg->escape($lastCheck['message'] ?? '-') ?></div>
                    <div class="text-muted" style="font-size: 11px;">
                        Oleh: <?= $ppg->escape($lastCheck['author'] ?? '-') ?>
                        <?= !empty($lastCheck['date']) ? ' · ' . $ppg->escape(date('d M Y H:i', strtotime($lastCheck['date']))) : '' ?>
                    </div>
                </div>
            <?php else: ?>
                <div class="alert alert-light border small text-muted mb-3">
                    <i class="fas fa-info-circle me-1 text-success"></i>
                    Belum pernah melakukan pengecekan update. Atur <strong>Repository GitHub</strong> di bawah lalu klik <strong>Cek Update Sekarang</strong>.
                </div>
            <?php endif; ?>

            <div class="alert alert-light border small py-2 mb-3" style="font-size: 11.5px;">
                <i class="fas fa-shield-halved text-success me-1"></i>
                <strong>Proteksi Otomatis:</strong> File <code>config/database.php</code>, folder <code>uploads/</code>, dan file <code>.htaccess</code> <strong>tidak akan tertimpa</strong> saat menarik update.
            </div>

            <div class="mt-auto d-flex flex-wrap gap-2">
                <form method="post" data-spa-form class="flex-grow-1">
                    <input type="hidden" name="csrf_token" value="<?= $ppg->escape($csrfToken) ?>">
                    <button type="submit" name="check_system_update" class="btn btn-outline-primary btn-sm w-100" <?= empty($updCfg['repo']) || !$hasCurl ? 'disabled' : '' ?>>
                        <i class="fas fa-magnifying-glass me-1"></i> Cek Update Sekarang
                    </button>
                </form>
                <form method="post" data-spa-form class="flex-grow-1" onsubmit="return confirm('Tarik dan terapkan update terbaru dari GitHub sekarang? File config/database.php dan uploads/ tetap aman.')">
                    <input type="hidden" name="csrf_token" value="<?= $ppg->escape($csrfToken) ?>">
                    <button type="submit" name="apply_system_update" class="btn btn-ppg btn-sm w-100" <?= empty($updCfg['repo']) || !$hasCurl || !$hasZip ? 'disabled' : '' ?>>
                        <i class="fas fa-download me-1"></i> Tarik &amp; Terapkan Update
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Baris 2: Pengaturan Repository & Changelog -->
<div class="row g-3">
    <div class="col-lg-6">
        <div class="card card-clean p-3 p-md-4 h-100">
            <h6 class="fw-bold mb-3"><i class="fas fa-gear text-success me-2"></i>Pengaturan Repository GitHub</h6>
            <form method="post" data-spa-form>
                <input type="hidden" name="csrf_token" value="<?= $ppg->escape($csrfToken) ?>">
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Repository GitHub (owner/repo) *</label>
                    <input type="text" name="github_repo" class="form-control form-control-sm" value="<?= $ppg->escape($updCfg['repo']) ?>" placeholder="cth: username/auliya-ppg">
                    <small class="text-muted" style="font-size: 11px;">Boleh diisi format <code>owner/repo</code> atau URL GitHub penuh.</small>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Branch</label>
                    <input type="text" name="github_branch" class="form-control form-control-sm" value="<?= $ppg->escape($updCfg['branch'] ?: 'main') ?>" placeholder="main">
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">GitHub Personal Access Token <span class="text-muted fw-normal">(opsional, hanya untuk repo private)</span></label>
                    <input type="password" name="github_token" class="form-control form-control-sm" value="<?= !empty($updCfg['token']) ? '********' : '' ?>" placeholder="ghp_xxxxxxxxxxxx (kosongkan jika repo publik)">
                </div>
                <button type="submit" name="save_update_config" class="btn btn-ppg btn-sm">
                    <i class="fas fa-save me-1"></i> Simpan Pengaturan Repo
                </button>
            </form>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card card-clean p-3 p-md-4 h-100">
            <h6 class="fw-bold mb-3"><i class="fas fa-list-check text-success me-2"></i>Catatan Perubahan — v<?= $ppg->escape($verInfo['version']) ?></h6>
            <div class="small text-muted mb-2">Rilis: <strong><?= $ppg->escape($verInfo['release_date']) ?></strong></div>
            <?php if (empty($verInfo['changelog'])): ?>
                <div class="small text-muted">Belum ada catatan perubahan.</div>
            <?php else: ?>
                <ul class="small mb-0 ps-3">
                    <?php foreach ($verInfo['changelog'] as $cl): ?>
                        <li class="mb-1"><?= $ppg->escape($cl) ?></li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>
    </div>
</div>
