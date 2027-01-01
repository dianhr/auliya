<?php
// Modul Pengajar: Absensi Santri (Modern Mobile-First Card UI)
$tanggal = $_GET['tanggal'] ?? date('Y-m-d');
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal)) $tanggal = date('Y-m-d');
$kelasListAbs = $ppg->getJadwalForCurrentUser();
$selectedKelasAbs = isset($_GET['jadwal_id']) ? (int)$_GET['jadwal_id'] : 0;
$validAbsIds = array_map(function($k) { return (int)$k['id']; }, $kelasListAbs);
if (!in_array($selectedKelasAbs, $validAbsIds, true)) {
    $selectedKelasAbs = !empty($validAbsIds) ? $validAbsIds[0] : 0;
}
$pesertaAktif = $selectedKelasAbs > 0 ? $ppg->getPesertaByJadwal($selectedKelasAbs) : [];
$existingAbsensi = $ppg->getAbsensiByDate($tanggal, '');

// Hitung ringkasan awal (default status belum diabsen = izin)
$cntInit = ['hadir' => 0, 'izin' => 0, 'sakit' => 0, 'alfa' => 0];
foreach ($pesertaAktif as $pa) {
    $st = $existingAbsensi[(int)$pa['id']]['status_kehadiran'] ?? 'izin';
    if (isset($cntInit[$st])) $cntInit[$st]++;
}
?>
<!-- Header Hero -->
<div class="pg-hero-card mb-3">
    <div class="d-flex justify-content-between align-items-center">
        <div>
            <div class="small opacity-75">Presensi Harian</div>
            <h5 class="fw-bold mb-0"><i class="fas fa-clipboard-check me-2"></i>Absensi Santri</h5>
        </div>
        <span class="badge bg-white text-dark rounded-pill px-3 py-2 fw-semibold">
            <?= $ppg->escape(date('d M Y', strtotime($tanggal))) ?>
        </span>
    </div>
</div>

<!-- Filter Tanggal & Kelas -->
<div class="pg-card p-3 mb-3">
    <form method="get" data-spa-filter class="row g-2 align-items-end">
        <input type="hidden" name="page" value="absensi">
        <div class="col-5">
            <label class="form-label small fw-semibold mb-1 text-muted">Tanggal</label>
            <input type="date" name="tanggal" class="form-control form-control-sm rounded-3" value="<?= $ppg->escape($tanggal) ?>" onchange="this.form.requestSubmit ? this.form.requestSubmit() : this.form.dispatchEvent(new Event('submit',{cancelable:true,bubbles:true}))">
        </div>
        <div class="col-7">
            <label class="form-label small fw-semibold mb-1 text-muted">Kelas Saya</label>
            <select name="jadwal_id" class="form-select form-select-sm rounded-3" onchange="this.form.requestSubmit ? this.form.requestSubmit() : this.form.dispatchEvent(new Event('submit',{cancelable:true,bubbles:true}))">
                <?php if (empty($kelasListAbs)): ?>
                    <option value="0">-- Belum ada kelas --</option>
                <?php else: ?>
                    <?php foreach ($kelasListAbs as $jw): ?>
                        <option value="<?= (int)$jw['id'] ?>" <?= (int)$jw['id'] === $selectedKelasAbs ? 'selected' : '' ?>>
                            <?= $ppg->escape($jw['nama_kelas']) ?> (<?= (int)($jw['jumlah_anggota'] ?? 0) ?>)
                        </option>
                    <?php endforeach; ?>
                <?php endif; ?>
            </select>
        </div>
    </form>
</div>

<?php if (empty($kelasListAbs)): ?>
    <div class="pg-card p-4 text-center text-muted">
        <i class="fas fa-chalkboard fa-2x mb-2 opacity-50"></i>
        <div class="fw-semibold mb-1">Belum Ada Kelas yang Di-mapping</div>
        <small>Hubungi Admin PPG untuk menautkan akun Anda di <strong>Setting PPG</strong>.</small>
    </div>
<?php elseif (empty($pesertaAktif)): ?>
    <div class="pg-card p-4 text-center text-muted">
        <i class="fas fa-users-slash fa-2x mb-2 opacity-50"></i>
        <div>Belum ada anggota santri aktif di kelas ini.</div>
    </div>
<?php else: ?>
    <!-- Ringkasan Live Counter -->
    <div class="pg-stat-strip mb-2">
        <div class="pg-stat-chip">
            <div class="num text-success" id="cnt_hadir"><?= $cntInit['hadir'] ?></div>
            <div class="lbl">Hadir</div>
        </div>
        <div class="pg-stat-chip">
            <div class="num text-primary" id="cnt_izin"><?= $cntInit['izin'] ?></div>
            <div class="lbl">Izin</div>
        </div>
        <div class="pg-stat-chip">
            <div class="num text-warning" id="cnt_sakit"><?= $cntInit['sakit'] ?></div>
            <div class="lbl">Sakit</div>
        </div>
        <div class="pg-stat-chip">
            <div class="num text-danger" id="cnt_alfa"><?= $cntInit['alfa'] ?></div>
            <div class="lbl">Alfa</div>
        </div>
    </div>

    <div class="d-flex justify-content-between align-items-center mb-2 px-1">
        <span class="small text-muted fw-semibold"><?= count($pesertaAktif) ?> Santri — default Izin, ketuk Hadir jika masuk</span>
        <button type="button" class="btn btn-sm btn-outline-success rounded-pill px-3 py-1 fw-semibold" onclick="setAllHadir()">
            <i class="fas fa-check-double me-1"></i>Semua Hadir
        </button>
    </div>

    <form method="post" data-spa-form>
        <input type="hidden" name="csrf_token" value="<?= $ppg->escape($csrfToken) ?>">
        <input type="hidden" name="tanggal" value="<?= $ppg->escape($tanggal) ?>">
        <input type="hidden" name="jadwal_id" value="<?= (int)$selectedKelasAbs ?>">
        <input type="hidden" name="filter_jadwal_id" value="<?= (int)$selectedKelasAbs ?>">

        <?php foreach ($pesertaAktif as $i => $pa):
            $pid = (int)$pa['id'];
            $savedRow = $existingAbsensi[$pid] ?? null;
            $stVal = $savedRow['status_kehadiran'] ?? 'izin';
            $catVal = $savedRow['catatan'] ?? '';
            $init = strtoupper(substr(trim($pa['nama_lengkap']), 0, 1));
        ?>
            <div class="pg-student-card">
                <div class="d-flex align-items-center gap-2 mb-2">
                    <div class="pg-avatar"><?= $ppg->escape($init) ?></div>
                    <div class="flex-grow-1 min-w-0">
                        <div class="fw-bold text-truncate" style="font-size: 15px;"><?= $ppg->escape($pa['nama_lengkap']) ?></div>
                        <span class="badge <?= PpgController::jenjangBadgeClass($pa['jenjang']) ?>" style="font-size: 10px;"><?= PpgController::jenjangLabel($pa['jenjang']) ?></span>
                    </div>
                    <span class="badge bg-light text-muted border">#<?= $i + 1 ?></span>
                    <input type="hidden" name="peserta_jenjang[<?= $pid ?>]" value="<?= $ppg->escape($pa['jenjang']) ?>">
                </div>

                <!-- 4 Tombol Pill 1-Tap -->
                <div class="att-group mb-2">
                    <?php foreach (['hadir' => ['H', 'Hadir'], 'izin' => ['I', 'Izin'], 'sakit' => ['S', 'Sakit'], 'alfa' => ['A', 'Alfa']] as $val => $lbls): ?>
                        <div>
                            <input type="radio" class="att-radio" name="status_kehadiran[<?= $pid ?>]" id="att_<?= $pid ?>_<?= $val ?>" value="<?= $val ?>" <?= $stVal === $val ? 'checked' : '' ?> onchange="updateAbsensiCounters()">
                            <label class="att-pill" for="att_<?= $pid ?>_<?= $val ?>">
                                <span><?= $lbls[0] ?></span>
                                <small><?= $lbls[1] ?></small>
                            </label>
                        </div>
                    <?php endforeach; ?>
                </div>

                <input type="text" name="catatan_absensi[<?= $pid ?>]" class="form-control form-control-sm border-0 bg-light rounded-3 px-3" value="<?= $ppg->escape($catVal) ?>" placeholder="Catatan opsional...">
            </div>
        <?php endforeach; ?>

        <div class="pg-sticky-save">
            <button type="submit" name="save_absensi" class="pg-save-btn">
                <i class="fas fa-save me-2"></i>Simpan Absensi (<?= count($pesertaAktif) ?> Santri)
            </button>
        </div>
    </form>
<?php endif; ?>
