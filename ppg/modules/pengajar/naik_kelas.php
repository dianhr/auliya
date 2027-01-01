<?php
// Modul Pengajar: Naik Kelas Murid (Pergantian Tahun Ajaran — Mobile-First Card UI)
$myKelasList = $ppg->getJadwalForCurrentUser();
$allKelasTujuan = $ppg->getJadwal();

$validMyIds = array_map(function($k) { return (int)$k['id']; }, $myKelasList);
$dariJadwalId = isset($_GET['dari_jadwal_id']) ? (int)$_GET['dari_jadwal_id'] : $ppg->getActiveJadwalId();
if (!in_array($dariJadwalId, $validMyIds, true)) {
    $dariJadwalId = !empty($validMyIds) ? $validMyIds[0] : 0;
}

$kelasAsal = $dariJadwalId > 0 ? $ppg->getJadwalById($dariJadwalId) : null;
$muridAsal = $dariJadwalId > 0 ? $ppg->getPesertaByJadwal($dariJadwalId) : [];

$nextJenjang = $kelasAsal ? PpgController::nextJenjangKode($kelasAsal['jenjang']) : '';
$suggestedTargetId = 0;
if ($nextJenjang !== '' && $nextJenjang !== 'lulus') {
    foreach ($allKelasTujuan as $kt) {
        if ((int)$kt['id'] !== $dariJadwalId && $kt['jenjang'] === $nextJenjang) {
            $suggestedTargetId = (int)$kt['id'];
            break;
        }
    }
}
$defaultTahunAjaran = date('Y') . '/' . (date('Y') + 1);
$riwayatNk = $ppg->getRiwayatNaikKelas(8);
?>
<!-- Header Hero -->
<div class="pg-hero-card mb-3">
    <div class="d-flex justify-content-between align-items-center gap-2">
        <div>
            <div class="small opacity-75">Pergantian Tahun Ajaran</div>
            <h5 class="fw-bold mb-0"><i class="fas fa-graduation-cap me-2"></i>Naik Kelas Murid</h5>
        </div>
        <span class="badge bg-white text-dark rounded-pill px-3 py-2 fw-semibold" style="font-size: 11px;">
            TA <?= $ppg->escape($defaultTahunAjaran) ?>
        </span>
    </div>
</div>

<!-- Pilih Kelas Saya -->
<div class="pg-card p-3 mb-3">
    <form method="get" data-spa-filter class="row g-2 align-items-end">
        <input type="hidden" name="page" value="naik_kelas">
        <div class="col-12">
            <label class="form-label small fw-semibold mb-1 text-muted">Kelas yang Saya Ampu (Asal)</label>
            <select name="dari_jadwal_id" class="form-select form-select-sm rounded-3" onchange="this.form.requestSubmit ? this.form.requestSubmit() : this.form.dispatchEvent(new Event('submit',{cancelable:true,bubbles:true}))">
                <?php if (empty($myKelasList)): ?>
                    <option value="0">-- Belum ada kelas di-mapping --</option>
                <?php else: ?>
                    <?php foreach ($myKelasList as $ka): ?>
                        <option value="<?= (int)$ka['id'] ?>" <?= (int)$ka['id'] === $dariJadwalId ? 'selected' : '' ?>>
                            <?= $ppg->escape($ka['nama_kelas']) ?> — <?= PpgController::jenjangLabel($ka['jenjang']) ?> (<?= (int)($ka['jumlah_anggota'] ?? 0) ?> murid)
                        </option>
                    <?php endforeach; ?>
                <?php endif; ?>
            </select>
        </div>
    </form>
</div>

<?php if (empty($myKelasList)): ?>
    <div class="pg-card p-4 text-center text-muted">
        <i class="fas fa-chalkboard fa-2x mb-2 opacity-50"></i>
        <div class="fw-semibold mb-1">Belum Ada Kelas yang Di-mapping</div>
        <small>Hubungi Admin PPG untuk mengatur kelas Anda di <strong>Setting PPG</strong>.</small>
    </div>
<?php elseif (empty($muridAsal)): ?>
    <div class="pg-card p-4 text-center text-muted">
        <i class="fas fa-users-slash fa-2x mb-2 opacity-50"></i>
        <div>Tidak ada murid aktif di kelas <strong><?= $ppg->escape($kelasAsal['nama_kelas'] ?? '-') ?></strong>.</div>
    </div>
<?php else: ?>
    <form method="post" data-spa-form onsubmit="return confirm('Naikkan kelas / luluskan murid yang dicentang sekarang?')">
        <input type="hidden" name="csrf_token" value="<?= $ppg->escape($csrfToken) ?>">
        <input type="hidden" name="dari_jadwal_id" value="<?= (int)$kelasAsal['id'] ?>">

        <!-- Tujuan Kenaikan -->
        <div class="pg-card p-3 mb-3">
            <div class="row g-2">
                <div class="col-6">
                    <label class="form-label small fw-semibold mb-1 text-muted">Aksi</label>
                    <select name="aksi_naik" id="nk_aksi" class="form-select form-select-sm rounded-3" onchange="toggleNaikKelasAksi()">
                        <option value="naik_kelas" <?= $nextJenjang !== 'lulus' ? 'selected' : '' ?>>Naik ke Kelas Tujuan</option>
                        <option value="lulus" <?= $nextJenjang === 'lulus' ? 'selected' : '' ?>>Luluskan Santri</option>
                    </select>
                </div>
                <div class="col-6">
                    <label class="form-label small fw-semibold mb-1 text-muted">Tahun Ajaran</label>
                    <input type="text" name="tahun_ajaran" class="form-control form-control-sm rounded-3" required value="<?= $ppg->escape($defaultTahunAjaran) ?>">
                </div>
                <div class="col-12" id="nk_target_wrap" style="<?= $nextJenjang === 'lulus' ? 'display:none;' : '' ?>">
                    <label class="form-label small fw-semibold mb-1 text-muted">Kelas Tujuan *</label>
                    <select name="ke_jadwal_id" id="nk_ke_jadwal_id" class="form-select form-select-sm rounded-3">
                        <option value="0">-- Pilih Kelas Tujuan --</option>
                        <?php foreach ($allKelasTujuan as $kt):
                            if ((int)$kt['id'] === $dariJadwalId) continue;
                        ?>
                            <option value="<?= (int)$kt['id'] ?>" <?= (int)$kt['id'] === $suggestedTargetId ? 'selected' : '' ?>>
                                <?= $ppg->escape($kt['nama_kelas']) ?> — <?= PpgController::jenjangLabel($kt['jenjang']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-12">
                    <input type="text" name="catatan" class="form-control form-control-sm border-0 bg-light rounded-3 px-3" placeholder="Catatan kenaikan kelas (opsional)...">
                </div>
                <div class="col-12">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="hapus_dari_asal" id="nk_hapus_asal" value="1" checked>
                        <label class="form-check-label small fw-semibold text-muted" for="nk_hapus_asal">
                            Keluarkan dari kelas ini setelah dinaikkan
                        </label>
                    </div>
                </div>
            </div>
        </div>

        <!-- Bar Kontrol Pilih Murid -->
        <div class="d-flex justify-content-between align-items-center mb-2 px-1">
            <span class="small fw-bold text-success" id="nkCountBadge"><?= count($muridAsal) ?> murid dipilih</span>
            <div class="d-flex gap-1">
                <button type="button" class="btn btn-sm btn-outline-success py-0 px-2 rounded-pill" style="font-size: 11px;" onclick="toggleAllNk(true)">Semua</button>
                <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2 rounded-pill" style="font-size: 11px;" onclick="toggleAllNk(false)">Kosongkan</button>
            </div>
        </div>

        <!-- Daftar Murid Kelas Saya -->
        <?php foreach ($muridAsal as $ma):
            $init = strtoupper(substr(trim($ma['nama_lengkap']), 0, 1));
        ?>
            <label class="pg-student-card d-flex align-items-center gap-3 mb-2" style="cursor: pointer;">
                <input type="checkbox" name="peserta_ids[]" value="<?= (int)$ma['id'] ?>" class="form-check-input mt-0 nk-checkbox" style="width: 22px; height: 22px;" checked onchange="updateNkCount()">
                <div class="pg-avatar"><?= $ppg->escape($init) ?></div>
                <div class="flex-grow-1 min-w-0">
                    <div class="fw-bold text-truncate" style="font-size: 15px;"><?= $ppg->escape($ma['nama_lengkap']) ?></div>
                    <span class="badge <?= PpgController::jenjangBadgeClass($ma['jenjang']) ?>" style="font-size: 10px;"><?= PpgController::jenjangLabel($ma['jenjang']) ?></span>
                    <?php if (!empty($ma['kelompok'])): ?>
                        <span class="small text-muted ms-1"><?= $ppg->escape($ma['kelompok']) ?></span>
                    <?php endif; ?>
                </div>
            </label>
        <?php endforeach; ?>

        <div class="pg-sticky-save">
            <button type="submit" name="proses_naik_kelas" class="pg-save-btn">
                <i class="fas fa-graduation-cap me-2"></i>Proses Naik Kelas
            </button>
        </div>
    </form>
<?php endif; ?>

<?php if (!empty($riwayatNk)): ?>
    <div class="pg-card p-3 mt-4">
        <div class="fw-bold small mb-2"><i class="fas fa-clock-rotate-left text-success me-1"></i>Riwayat Kenaikan Terbaru</div>
        <div class="d-flex flex-column gap-2">
            <?php foreach ($riwayatNk as $rw): ?>
                <div class="p-2 rounded-3 bg-light border small">
                    <div class="d-flex justify-content-between">
                        <strong><?= $ppg->escape($rw['dari_kelas']) ?> → <?= $ppg->escape($rw['ke_kelas']) ?></strong>
                        <span class="badge bg-success"><?= (int)$rw['jumlah_peserta'] ?> murid</span>
                    </div>
                    <div class="text-muted" style="font-size: 11px;">
                        TA <?= $ppg->escape($rw['tahun_ajaran']) ?> · <?= $ppg->escape(date('d M Y', strtotime($rw['created_at']))) ?> · <?= $ppg->escape($rw['diproses_oleh'] ?: '-') ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
<?php endif; ?>
