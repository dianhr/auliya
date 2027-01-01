<?php
// Modul Pengajar: Absensi Santri (2 Mode: Presensi Harian & Rekap Mingguan — Mobile-First Card UI)
$absMode = ($_GET['mode'] ?? 'harian') === 'mingguan' ? 'mingguan' : 'harian';

$tanggal = $_GET['tanggal'] ?? date('Y-m-d');
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal)) $tanggal = date('Y-m-d');

// Hitung rentang Senin–Minggu untuk mode Rekap Mingguan
$mingguInput = $_GET['minggu'] ?? date('Y-m-d');
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $mingguInput)) $mingguInput = date('Y-m-d');
$dtWk = new DateTime($mingguInput);
$dowWk = (int)$dtWk->format('N');
if ($dowWk > 1) $dtWk->modify('-' . ($dowWk - 1) . ' days');
$mingguMulai = $dtWk->format('Y-m-d');
$dtWkEnd = clone $dtWk;
$dtWkEnd->modify('+6 days');
$mingguSelesai = $dtWkEnd->format('Y-m-d');

$kelasListAbs = $ppg->getJadwalForCurrentUser();
$selectedKelasAbs = isset($_GET['jadwal_id']) ? (int)$_GET['jadwal_id'] : $ppg->getActiveJadwalId();
$validAbsIds = array_map(function($k) { return (int)$k['id']; }, $kelasListAbs);
if (!in_array($selectedKelasAbs, $validAbsIds, true)) {
    $selectedKelasAbs = !empty($validAbsIds) ? $validAbsIds[0] : 0;
}
$pesertaAktif = $selectedKelasAbs > 0 ? $ppg->getPesertaByJadwal($selectedKelasAbs) : [];

if ($absMode === 'harian') {
    $existingAbsensi = $ppg->getAbsensiByDate($tanggal, '');
    // Hitung ringkasan awal (default status belum diabsen = izin)
    $cntInit = ['hadir' => 0, 'izin' => 0, 'sakit' => 0, 'alfa' => 0];
    foreach ($pesertaAktif as $pa) {
        $st = $existingAbsensi[(int)$pa['id']]['status_kehadiran'] ?? 'izin';
        if (isset($cntInit[$st])) $cntInit[$st]++;
    }
} else {
    $existingMingguan = $selectedKelasAbs > 0 ? $ppg->getAbsensiMingguan($mingguMulai, $selectedKelasAbs) : [];
    // Ambil default jumlah_hari dari data tersimpan jika ada, atau dari jumlah hari jadwal kelas (default 3)
    $defaultJumlahHari = 3;
    if (!empty($existingMingguan)) {
        $firstRec = reset($existingMingguan);
        $defaultJumlahHari = max(1, min(7, (int)($firstRec['jumlah_hari'] ?? 3)));
    } else {
        foreach ($kelasListAbs as $kl) {
            if ((int)$kl['id'] === $selectedKelasAbs && !empty($kl['hari'])) {
                $partsH = array_filter(array_map('trim', explode(',', $kl['hari'])));
                if (count($partsH) > 0) {
                    $defaultJumlahHari = max(1, min(7, count($partsH)));
                }
                break;
            }
        }
    }
}
?>
<!-- Header Hero -->
<div class="pg-hero-card mb-3">
    <div class="d-flex justify-content-between align-items-center gap-2">
        <div>
            <div class="small opacity-75"><?= $absMode === 'mingguan' ? 'Rekap Presensi Mingguan' : 'Presensi Harian' ?></div>
            <h5 class="fw-bold mb-0"><i class="fas fa-clipboard-check me-2"></i>Absensi Santri</h5>
        </div>
        <span class="badge bg-white text-dark rounded-pill px-3 py-2 fw-semibold" style="font-size: 11px;">
            <?php if ($absMode === 'mingguan'): ?>
                <?= $ppg->escape(date('d M', strtotime($mingguMulai))) ?> – <?= $ppg->escape(date('d M Y', strtotime($mingguSelesai))) ?>
            <?php else: ?>
                <?= $ppg->escape(date('d M Y', strtotime($tanggal))) ?>
            <?php endif; ?>
        </span>
    </div>
</div>

<!-- Switcher Mode: Harian vs Rekap Mingguan -->
<div class="row g-2 mb-3">
    <div class="col-6">
        <a data-spa-link href="ppg_pengajar.php?page=absensi&mode=harian&tanggal=<?= urlencode($tanggal) ?>&jadwal_id=<?= (int)$selectedKelasAbs ?>"
           class="btn btn-sm w-100 rounded-3 fw-semibold py-2 <?= $absMode === 'harian' ? 'btn-success shadow-sm' : 'btn-white border bg-white text-muted' ?>">
            <i class="fas fa-calendar-day me-1"></i> Presensi Harian
        </a>
    </div>
    <div class="col-6">
        <a data-spa-link href="ppg_pengajar.php?page=absensi&mode=mingguan&minggu=<?= urlencode($mingguMulai) ?>&jadwal_id=<?= (int)$selectedKelasAbs ?>"
           class="btn btn-sm w-100 rounded-3 fw-semibold py-2 <?= $absMode === 'mingguan' ? 'btn-success shadow-sm' : 'btn-white border bg-white text-muted' ?>">
            <i class="fas fa-calendar-week me-1"></i> Rekap Mingguan
        </a>
    </div>
</div>

<?php if ($absMode === 'harian'): ?>
    <!-- ==================== MODE 1: PRESENSI HARIAN ==================== -->
    <div class="pg-card p-3 mb-3">
        <form method="get" data-spa-filter class="row g-2 align-items-end">
            <input type="hidden" name="page" value="absensi">
            <input type="hidden" name="mode" value="harian">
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

<?php else: ?>
    <!-- ==================== MODE 2: REKAP ABSENSI MINGGUAN ==================== -->
    <div class="pg-card p-3 mb-3">
        <form method="get" data-spa-filter class="row g-2 align-items-end">
            <input type="hidden" name="page" value="absensi">
            <input type="hidden" name="mode" value="mingguan">
            <div class="col-5">
                <label class="form-label small fw-semibold mb-1 text-muted">Pilih Tanggal di Minggu Ini</label>
                <input type="date" name="minggu" class="form-control form-control-sm rounded-3" value="<?= $ppg->escape($mingguMulai) ?>" onchange="this.form.requestSubmit ? this.form.requestSubmit() : this.form.dispatchEvent(new Event('submit',{cancelable:true,bubbles:true}))">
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
            <div class="col-12">
                <div class="small text-muted" style="font-size: 11px;">
                    <i class="far fa-calendar-check text-success me-1"></i>Periode terpilih: <strong>Senin, <?= $ppg->escape(date('d M Y', strtotime($mingguMulai))) ?></strong> s.d. <strong>Minggu, <?= $ppg->escape(date('d M Y', strtotime($mingguSelesai))) ?></strong>
                </div>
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
        <form method="post" data-spa-form>
            <input type="hidden" name="csrf_token" value="<?= $ppg->escape($csrfToken) ?>">
            <input type="hidden" name="minggu_mulai" value="<?= $ppg->escape($mingguMulai) ?>">
            <input type="hidden" name="jadwal_id" value="<?= (int)$selectedKelasAbs ?>">

            <!-- Pengaturan 1. Jumlah Hari Pertemuan Minggu Ini -->
            <div class="pg-card p-3 mb-3">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <div>
                        <div class="fw-bold small" style="color: #0f4c3a;"><i class="fas fa-calendar-days me-1"></i>1. Jumlah Hari Pertemuan Minggu Ini</div>
                        <div class="text-muted" style="font-size: 11px;">Sisa dari (Hadir + Izin + Sakit) otomatis dihitung sebagai <strong>Alfa</strong>.</div>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <div class="cap-stepper">
                            <button type="button" class="cap-step-btn" onclick="stepWeeklyHari(-1)" aria-label="Kurangi hari">−</button>
                            <input type="number" name="jumlah_hari" id="wk_jumlah_hari" class="form-control cap-input" style="width: 60px;" min="1" max="7" value="<?= (int)$defaultJumlahHari ?>" oninput="onWeeklyHariChange()">
                            <button type="button" class="cap-step-btn" onclick="stepWeeklyHari(1)" aria-label="Tambah hari">+</button>
                        </div>
                        <button type="button" class="btn btn-sm btn-outline-success rounded-pill px-2 py-1 fw-semibold" style="font-size: 11px;" onclick="setWeeklyAllHadir()">
                            <i class="fas fa-check-double me-1"></i>Semua Penuh
                        </button>
                    </div>
                </div>
            </div>

            <!-- Kartu Input Mingguan per Santri -->
            <?php foreach ($pesertaAktif as $i => $pa):
                $pid = (int)$pa['id'];
                $savedW = $existingMingguan[$pid] ?? null;
                $jHadir = $savedW ? (int)$savedW['jumlah_hadir'] : 0;
                $jIzin = $savedW ? (int)$savedW['jumlah_izin'] : $defaultJumlahHari;
                $jSakit = $savedW ? (int)$savedW['jumlah_sakit'] : 0;
                $jAlfa = max(0, $defaultJumlahHari - $jHadir - $jIzin - $jSakit);
                $catW = $savedW['catatan'] ?? '';
                $init = strtoupper(substr(trim($pa['nama_lengkap']), 0, 1));
            ?>
                <div class="pg-student-card wk-student-row" data-pid="<?= $pid ?>">
                    <input type="hidden" name="peserta_jenjang[<?= $pid ?>]" value="<?= $ppg->escape($pa['jenjang']) ?>">
                    <div class="d-flex align-items-center justify-content-between gap-2 mb-2">
                        <div class="d-flex align-items-center gap-2 min-w-0">
                            <div class="pg-avatar"><?= $ppg->escape($init) ?></div>
                            <div class="min-w-0">
                                <div class="fw-bold text-truncate" style="font-size: 15px;"><?= $ppg->escape($pa['nama_lengkap']) ?></div>
                                <span class="badge <?= PpgController::jenjangBadgeClass($pa['jenjang']) ?>" style="font-size: 10px;"><?= PpgController::jenjangLabel($pa['jenjang']) ?></span>
                            </div>
                        </div>
                        <span id="wk_alfa_badge_<?= $pid ?>" class="badge rounded-pill <?= $jAlfa > 0 ? 'bg-danger' : 'bg-light text-muted border' ?>">
                            Alfa: <?= $jAlfa ?>
                        </span>
                    </div>

                    <!-- 2. Jumlah Hadir, 3. Jumlah Izin, 4. Jumlah Sakit -->
                    <div class="row g-2 mb-2">
                        <div class="col-4">
                            <div class="p-2 rounded-3 text-center border" style="background: #ecfdf5; border-color: #a7f3d0 !important;">
                                <div class="fw-semibold text-success mb-1" style="font-size: 11px;">Hadir</div>
                                <div class="d-flex align-items-center justify-content-center gap-1">
                                    <button type="button" class="btn btn-sm btn-outline-success py-0 px-2" onclick="stepWeeklyField(<?= $pid ?>, 'hadir', -1)">−</button>
                                    <input type="number" name="jml_hadir[<?= $pid ?>]" id="wk_hadir_<?= $pid ?>" class="form-control form-control-sm text-center fw-bold px-1" style="width: 42px;" min="0" max="7" value="<?= $jHadir ?>" oninput="recalcWeeklyRow(<?= $pid ?>)">
                                    <button type="button" class="btn btn-sm btn-outline-success py-0 px-2" onclick="stepWeeklyField(<?= $pid ?>, 'hadir', 1)">+</button>
                                </div>
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="p-2 rounded-3 text-center border" style="background: #eff6ff; border-color: #bfdbfe !important;">
                                <div class="fw-semibold text-primary mb-1" style="font-size: 11px;">Izin</div>
                                <div class="d-flex align-items-center justify-content-center gap-1">
                                    <button type="button" class="btn btn-sm btn-outline-primary py-0 px-2" onclick="stepWeeklyField(<?= $pid ?>, 'izin', -1)">−</button>
                                    <input type="number" name="jml_izin[<?= $pid ?>]" id="wk_izin_<?= $pid ?>" class="form-control form-control-sm text-center fw-bold px-1" style="width: 42px;" min="0" max="7" value="<?= $jIzin ?>" oninput="recalcWeeklyRow(<?= $pid ?>)">
                                    <button type="button" class="btn btn-sm btn-outline-primary py-0 px-2" onclick="stepWeeklyField(<?= $pid ?>, 'izin', 1)">+</button>
                                </div>
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="p-2 rounded-3 text-center border" style="background: #fffbeb; border-color: #fde68a !important;">
                                <div class="fw-semibold text-warning-emphasis mb-1" style="font-size: 11px;">Sakit</div>
                                <div class="d-flex align-items-center justify-content-center gap-1">
                                    <button type="button" class="btn btn-sm btn-outline-warning py-0 px-2" onclick="stepWeeklyField(<?= $pid ?>, 'sakit', -1)">−</button>
                                    <input type="number" name="jml_sakit[<?= $pid ?>]" id="wk_sakit_<?= $pid ?>" class="form-control form-control-sm text-center fw-bold px-1" style="width: 42px;" min="0" max="7" value="<?= $jSakit ?>" oninput="recalcWeeklyRow(<?= $pid ?>)">
                                    <button type="button" class="btn btn-sm btn-outline-warning py-0 px-2" onclick="stepWeeklyField(<?= $pid ?>, 'sakit', 1)">+</button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <input type="text" name="catatan_mingguan[<?= $pid ?>]" class="form-control form-control-sm border-0 bg-light rounded-3 px-3" value="<?= $ppg->escape($catW) ?>" placeholder="Catatan mingguan (opsional)...">
                </div>
            <?php endforeach; ?>

            <div class="pg-sticky-save">
                <button type="submit" name="save_absensi_mingguan" class="pg-save-btn">
                    <i class="fas fa-save me-2"></i>Simpan Rekap Mingguan (<?= count($pesertaAktif) ?> Santri)
                </button>
            </div>
        </form>
    <?php endif; ?>
<?php endif; ?>
