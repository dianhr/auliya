<?php
// Modul Pengajar: Ceklis Capaian Materi (Modern Mobile-First Stepper Card UI)
$kelasListCap = $ppg->getJadwalForCurrentUser();
$selectedKelasCap = isset($_GET['jadwal_id']) ? (int)$_GET['jadwal_id'] : $ppg->getActiveJadwalId();
$validKelasIds = array_map(function($k) { return (int)$k['id']; }, $kelasListCap);
if (!in_array($selectedKelasCap, $validKelasIds, true)) {
    $selectedKelasCap = !empty($validKelasIds) ? $validKelasIds[0] : 0;
}
$materiOptionsCap = $selectedKelasCap > 0 ? $ppg->getMateriByJadwal($selectedKelasCap) : [];
$selectedMateriId = isset($_GET['materi_id']) ? (int)$_GET['materi_id'] : 0;
$validMateriIds = array_map(function($m) { return (int)$m['id']; }, $materiOptionsCap);
if (!in_array($selectedMateriId, $validMateriIds, true)) {
    $selectedMateriId = !empty($validMateriIds) ? $validMateriIds[0] : 0;
}
$capaianData = ($selectedMateriId > 0 && $selectedKelasCap > 0)
    ? $ppg->getCapaianByMateri($selectedMateriId, '', $selectedKelasCap)
    : ['materi' => null, 'rows' => []];
$selectedMateri = $capaianData['materi'];
$capaianRows = $capaianData['rows'];
?>
<!-- Header Hero -->
<div class="pg-hero-card mb-3">
    <div class="d-flex justify-content-between align-items-center">
        <div>
            <div class="small opacity-75">Progres Pengajian</div>
            <h5 class="fw-bold mb-0"><i class="fas fa-book-open me-2"></i>Capaian Materi</h5>
        </div>
        <?php if ($selectedMateri): ?>
            <span class="badge bg-white text-dark rounded-pill px-3 py-2 fw-semibold">
                Target <?= (int)$selectedMateri['jumlah_halaman'] ?> Hal
            </span>
        <?php endif; ?>
    </div>
</div>

<!-- Filter Kelas & Materi -->
<div class="pg-card p-3 mb-3">
    <form method="get" data-spa-filter class="row g-2">
        <input type="hidden" name="page" value="capaian">
        <div class="col-12 col-sm-6">
            <label class="form-label small fw-semibold mb-1 text-muted">Kelas Saya</label>
            <select name="jadwal_id" class="form-select form-select-sm rounded-3" onchange="this.form.requestSubmit ? this.form.requestSubmit() : this.form.dispatchEvent(new Event('submit',{cancelable:true,bubbles:true}))">
                <?php if (empty($kelasListCap)): ?>
                    <option value="0">-- Belum ada kelas --</option>
                <?php else: ?>
                    <?php foreach ($kelasListCap as $kl): ?>
                        <option value="<?= (int)$kl['id'] ?>" <?= (int)$kl['id'] === $selectedKelasCap ? 'selected' : '' ?>>
                            <?= $ppg->escape($kl['nama_kelas']) ?> (<?= (int)($kl['jumlah_anggota'] ?? 0) ?> santri)
                        </option>
                    <?php endforeach; ?>
                <?php endif; ?>
            </select>
        </div>
        <div class="col-12 col-sm-6">
            <label class="form-label small fw-semibold mb-1 text-muted">Materi / Kitab</label>
            <select name="materi_id" class="form-select form-select-sm rounded-3" <?= empty($materiOptionsCap) ? 'disabled' : '' ?> onchange="this.form.requestSubmit ? this.form.requestSubmit() : this.form.dispatchEvent(new Event('submit',{cancelable:true,bubbles:true}))">
                <?php if (empty($materiOptionsCap)): ?>
                    <option value="">-- Belum ada materi --</option>
                <?php else: ?>
                    <?php foreach ($materiOptionsCap as $ma): ?>
                        <option value="<?= (int)$ma['id'] ?>" <?= (int)$ma['id'] === $selectedMateriId ? 'selected' : '' ?>>
                            <?= $ppg->escape($ma['nama_materi']) ?> (<?= (int)$ma['jumlah_halaman'] ?> hal)
                        </option>
                    <?php endforeach; ?>
                <?php endif; ?>
            </select>
        </div>
    </form>
</div>

<?php if (empty($kelasListCap)): ?>
    <div class="pg-card p-4 text-center text-muted">
        <i class="fas fa-chalkboard fa-2x mb-2 opacity-50"></i>
        <div class="fw-semibold mb-1">Belum Ada Kelas yang Di-mapping</div>
        <small>Hubungi Admin PPG untuk mengatur <strong>Setting PPG</strong>.</small>
    </div>
<?php elseif (!$selectedMateri): ?>
    <div class="pg-card p-4 text-center text-muted">
        <i class="fas fa-book-open fa-2x mb-2 opacity-50"></i>
        <div class="fw-semibold mb-1">Belum Ada Materi untuk Kelas Ini</div>
        <small>Hubungi Admin PPG untuk menambahkan materi di <strong>Langkah 4: Mapping Pengajar</strong>.</small>
    </div>
<?php elseif (empty($capaianRows)): ?>
    <div class="pg-card p-4 text-center text-muted">Belum ada anggota santri di kelas ini.</div>
<?php else: ?>
    <?php $targetHal = max(1, (int)$selectedMateri['jumlah_halaman']); ?>
    <div class="d-flex justify-content-between align-items-center mb-2 px-1">
        <span class="small text-muted fw-semibold"><?= $ppg->escape($selectedMateri['nama_materi']) ?></span>
        <span class="small text-muted"><?= count($capaianRows) ?> santri</span>
    </div>

    <!-- Tool Cepat: Tandai Rentang Halaman Pertemuan Hari Ini ke Semua Santri -->
    <div class="pg-card p-2 px-3 mb-3">
        <div class="row g-2 align-items-center">
            <div class="col-12 small fw-semibold text-success">
                <i class="fas fa-bolt me-1"></i>Tandai Cepat Semua Santri (Pertemuan Hari Ini)
            </div>
            <div class="col-5">
                <input type="number" id="batch_range_from" class="form-control form-control-sm rounded-3" min="1" max="<?= $targetHal ?>" placeholder="Dari hal">
            </div>
            <div class="col-5">
                <input type="number" id="batch_range_to" class="form-control form-control-sm rounded-3" min="1" max="<?= $targetHal ?>" placeholder="Sampai hal">
            </div>
            <div class="col-2 d-grid">
                <button type="button" class="btn btn-sm btn-success rounded-3" onclick="applyBatchRangeAll(<?= $targetHal ?>, true)" title="Centang ke semua santri">
                    <i class="fas fa-check"></i>
                </button>
            </div>
        </div>
    </div>

    <form method="post" data-spa-form>
        <input type="hidden" name="csrf_token" value="<?= $ppg->escape($csrfToken) ?>">
        <input type="hidden" name="materi_id" value="<?= (int)$selectedMateri['id'] ?>">
        <input type="hidden" name="filter_jadwal_id" value="<?= (int)$selectedKelasCap ?>">

        <?php foreach ($capaianRows as $i => $cr):
            $pid = (int)$cr['peserta_id'];
            $halInfo = PpgController::buildCapaianHalamanInfo($cr['halaman_selesai'] ?? '', $cr['halaman_dicapai'] ?? 0, $targetHal);
            $hal = $halInfo['done_count'];
            $pct = round(($hal / $targetHal) * 100, 1);
            $barColor = $pct >= 100 ? 'bg-success' : ($pct >= 50 ? 'bg-info' : 'bg-warning');
            $badgeCls = $pct >= 100 ? 'bg-success' : ($pct >= 50 ? 'bg-info text-dark' : 'bg-warning text-dark');
            $init = strtoupper(substr(trim($cr['nama_lengkap']), 0, 1));
        ?>
            <div class="pg-student-card">
                <input type="hidden" name="halaman_selesai[<?= $pid ?>]" id="hal_selesai_<?= $pid ?>" value="<?= $ppg->escape($halInfo['done_ranges']) ?>">
                <input type="hidden" name="halaman_mode_grid[<?= $pid ?>]" id="hal_mode_grid_<?= $pid ?>" value="<?= !empty($cr['halaman_selesai']) ? '1' : '0' ?>">

                <div class="d-flex align-items-center justify-content-between gap-2 mb-2">
                    <div class="d-flex align-items-center gap-2 min-w-0">
                        <div class="pg-avatar"><?= $ppg->escape($init) ?></div>
                        <div class="min-w-0">
                            <div class="fw-bold text-truncate" style="font-size: 15px;"><?= $ppg->escape($cr['nama_lengkap']) ?></div>
                            <span class="badge <?= PpgController::jenjangBadgeClass($cr['jenjang']) ?>" style="font-size: 10px;"><?= PpgController::jenjangLabel($cr['jenjang']) ?></span>
                        </div>
                    </div>
                    <span id="pct_text_<?= $pid ?>" class="badge rounded-pill <?= $badgeCls ?> px-2 py-1">
                        <?= $pct >= 100 ? 'Khatam ✓' : ($pct . '%') ?>
                    </span>
                </div>

                <!-- Progress Bar -->
                <div class="progress rounded-pill mb-2" style="height: 8px;">
                    <div id="bar_<?= $pid ?>" class="progress-bar <?= $barColor ?>" style="width: <?= $pct ?>%"></div>
                </div>

                <!-- Badge Halaman Bolong (jika ada yang terlewat) -->
                <div id="bolong_wrap_<?= $pid ?>" class="mb-2 <?= $halInfo['bolong_count'] > 0 ? '' : 'd-none' ?>">
                    <?php if ($halInfo['bolong_count'] > 0): ?>
                        <span class="badge bg-danger bg-opacity-10 text-danger border border-danger-subtle fw-normal" style="font-size: 11px;">
                            <i class="fas fa-circle-exclamation me-1"></i>Bolong: Hal. <?= $ppg->escape($halInfo['bolong_text']) ?>
                        </span>
                    <?php endif; ?>
                </div>

                <!-- Stepper Controls (- / input / + / Grid Halaman / Khatam) -->
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                    <div class="cap-stepper">
                        <button type="button" class="cap-step-btn" onclick="stepCapaian(<?= $pid ?>, -1, <?= $targetHal ?>)" aria-label="Kurangi halaman">−</button>
                        <input type="number" name="halaman_dicapai[<?= $pid ?>]" id="hal_input_<?= $pid ?>" class="form-control cap-input" min="0" max="<?= $targetHal ?>" value="<?= $hal ?>" oninput="updateProgressRow(<?= $pid ?>, <?= $targetHal ?>)">
                        <button type="button" class="cap-step-btn" onclick="stepCapaian(<?= $pid ?>, 1, <?= $targetHal ?>)" aria-label="Tambah halaman">+</button>
                        <span class="small text-muted fw-semibold">/ <?= $targetHal ?></span>
                    </div>
                    <div class="d-flex gap-1">
                        <button type="button" class="btn btn-outline-primary cap-khatam-btn" onclick='openCapaianGrid(<?= $pid ?>, <?= json_encode($cr["nama_lengkap"]) ?>, <?= json_encode($selectedMateri["nama_materi"]) ?>, <?= $targetHal ?>)'>
                            <i class="fas fa-table-cells me-1"></i>Ceklis Hal
                        </button>
                        <button type="button" class="btn btn-outline-success cap-khatam-btn" onclick="setKhatamRow(<?= $pid ?>, <?= $targetHal ?>)">
                            <i class="fas fa-check me-1"></i>Khatam
                        </button>
                    </div>
                </div>

                <input type="text" name="catatan_capaian[<?= $pid ?>]" class="form-control form-control-sm border-0 bg-light rounded-3 px-3" value="<?= $ppg->escape($cr['catatan']) ?>" placeholder="Catatan capaian (opsional)...">
            </div>
        <?php endforeach; ?>

        <div class="pg-sticky-save">
            <button type="submit" name="save_capaian" class="pg-save-btn">
                <i class="fas fa-save me-2"></i>Simpan Capaian Materi
            </button>
        </div>
    </form>
<?php endif; ?>
