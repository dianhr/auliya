<?php
// Modul Admin: Beranda PPG
// 3 Card Utama:
// 1. Rekapitulasi Kehadiran per Kelas
// 2. Jumlah Murid PPG dengan Bar Grafik per Kelas
// 3. EWS Prediksi Absensi berbasis ML (Kategori Khusus otomatis masuk Dashboard BK)

$periodeDays = isset($_GET['days']) ? (int)$_GET['days'] : 30;
if (!in_array($periodeDays, [30, 60, 0], true)) {
    $periodeDays = 30;
}
$trendMonths = isset($_GET['months']) ? (int)$_GET['months'] : 6;
if (!in_array($trendMonths, [6, 12], true)) {
    $trendMonths = 6;
}

$stats = $ppg->getDashboardStats();
$rekapKelas = $ppg->getRekapKehadiranPerKelas($periodeDays);
$analisisBulanan = $ppg->getAnalisisKehadiranBulanan($trendMonths);
$ewsData = $ppg->getEwsAbsensiMlData(60);
$ewsItems = $ewsData['items'] ?? [];
$ewsSummary = $ewsData['summary'] ?? ['khusus' => 0, 'waspada' => 0, 'aman' => 0, 'synced_bk' => 0];
$ewsModel = $ewsData['model'] ?? ['mode' => 'cold_start', 'sample_count' => 0, 'positive_count' => 0, 'accuracy' => 0, 'last_trained_at' => null];

// Siapkan data Stacked Bar Chart Chart.js (Jumlah Murid Laki-laki & Perempuan per Kelas)
$chartLabels = [];
$chartLaki = [];
$chartPerempuan = [];
$chartMeta = [];
$totalMappedL = 0;
$totalMappedP = 0;
foreach ($rekapKelas as $rk) {
    $lCnt = (int)($rk['jumlah_laki'] ?? 0);
    $pCnt = (int)($rk['jumlah_perempuan'] ?? 0);
    $totalMappedL += $lCnt;
    $totalMappedP += $pCnt;
    $chartLabels[] = $rk['nama_kelas'];
    $chartLaki[] = $lCnt;
    $chartPerempuan[] = $pCnt;
    $chartMeta[] = [
        'jenjang' => PpgController::jenjangLabel($rk['jenjang']),
        'pengajar' => $rk['nama_pengajar'] ?: 'Belum diatur',
        'persen' => $rk['persen_hadir'],
        'total' => $lCnt + $pCnt,
    ];
}
$chartPayload = [
    'labels' => $chartLabels,
    'laki' => $chartLaki,
    'perempuan' => $chartPerempuan,
    'meta' => $chartMeta,
];

// Payload JSON lengkap untuk Export Excel (SheetJS CDN)
$exportBerandaPayload = [
    'tanggal_cetak' => date('Y-m-d H:i') . ' WIB',
    'periode_label' => $periodeDays === 0 ? 'Semua Waktu' : ($periodeDays . ' Hari Terakhir'),
    'stats' => [
        'total_murid' => (int)$stats['total_peserta_aktif'],
        'total_kelas' => count($rekapKelas),
        'kehadiran_bulan_ini' => $stats['persen_hadir_bulan_ini'] . '%',
        'aws_khusus' => (int)$ewsSummary['khusus'],
        'aws_waspada' => (int)$ewsSummary['waspada'],
        'aws_aman' => (int)$ewsSummary['aman'],
    ],
    'model' => [
        'mode' => ($ewsModel['mode'] ?? '') === 'auto_learned' ? 'Auto-Learned Aktif' : 'Cold-Start',
        'sample_count' => (int)($ewsModel['sample_count'] ?? 0),
        'positive_count' => (int)($ewsModel['positive_count'] ?? 0),
        'accuracy' => (float)($ewsModel['accuracy'] ?? 0),
        'last_trained_at' => $ewsModel['last_trained_at'] ?? '-',
        'next_scheduled_at' => $ewsModel['next_scheduled_at'] ?? 'Minggu 21:00 WIB',
    ],
    'rekap_kelas' => array_map(function($rk) {
        return [
            'nama_kelas' => $rk['nama_kelas'],
            'jenjang' => PpgController::jenjangLabel($rk['jenjang']),
            'pengajar' => $rk['nama_pengajar'] ?: 'Belum diatur',
            'laki' => (int)($rk['jumlah_laki'] ?? 0),
            'perempuan' => (int)($rk['jumlah_perempuan'] ?? 0),
            'total_murid' => (int)($rk['jumlah_anggota'] ?? 0),
            'hadir' => (int)$rk['hadir'],
            'izin' => (int)$rk['izin'],
            'sakit' => (int)$rk['sakit'],
            'alfa' => (int)$rk['alfa'],
            'total_catatan' => (int)$rk['total_catatan'],
            'persen_hadir' => (float)$rk['persen_hadir'],
        ];
    }, $rekapKelas),
    'analisis_bulanan' => $analisisBulanan['items'] ?? [],
    'aws_items' => array_map(function($ew) {
        return [
            'nama_lengkap' => $ew['nama_lengkap'],
            'nama_kelas' => $ew['nama_kelas'],
            'jenjang' => PpgController::jenjangLabel($ew['jenjang']),
            'total_sesi' => (int)$ew['total_sesi'],
            'hadir' => (int)$ew['hadir'],
            'izin' => (int)$ew['izin'],
            'sakit' => (int)$ew['sakit'],
            'alfa' => (int)$ew['alfa'],
            'persen_hadir' => (float)$ew['persen_hadir'],
            'risk_score' => (int)$ew['risk_score'],
            'kategori' => ($ew['kategori_ews'] ?? '') === 'khusus' ? 'Kategori Khusus' : 'Waspada',
            'alasan' => $ew['alasan'] ?? '',
            'solusi' => $ew['rekomendasi_solusi'] ?? '',
            'status_bk' => !empty($ew['in_bk']) ? 'Masuk Dashboard BK' : 'Belum di BK',
        ];
    }, $ewsItems),
];
?>
<!-- Kop Cetak Resmi F4 (Hanya tampil saat print) -->
<div class="d-none d-print-block mb-3 pb-2 border-bottom border-2 border-dark">
    <div class="d-flex align-items-center justify-content-between">
        <div class="d-flex align-items-center gap-3">
            <img src="config/auliya.jpeg" alt="Logo" width="52" height="52" style="object-fit: contain;">
            <div>
                <div class="fw-bold fs-5 lh-sm text-uppercase">Laporan Beranda Pengajian PPG — Auliya</div>
                <div class="small">Gapura Panca Waluya Jawa Barat (Cageur · Bageur · Bener · Pinter · Singer)</div>
            </div>
        </div>
        <div class="text-end small">
            <div><strong>Periode:</strong> <?= $ppg->escape($exportBerandaPayload['periode_label']) ?></div>
            <div><strong>Dicetak:</strong> <?= $ppg->escape($exportBerandaPayload['tanggal_cetak']) ?></div>
        </div>
    </div>
</div>
<script type="application/json" id="berandaExportData"><?= json_encode($exportBerandaPayload, JSON_UNESCAPED_UNICODE) ?></script>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2 d-print-none">
    <div>
        <h4 class="fw-bold mb-1"><i class="fas fa-house text-success me-2"></i>Beranda Admin PPG</h4>
        <p class="text-muted small mb-0">Ringkasan kehadiran per kelas, sebaran jumlah murid, dan Alert Warning System (AWS) prediksi absensi berbasis Machine Learning.</p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <button type="button" class="btn btn-outline-success btn-sm" onclick="exportBerandaExcel()">
            <i class="fas fa-file-excel me-1"></i> Export Excel
        </button>
        <button type="button" class="btn btn-outline-dark btn-sm" onclick="printBerandaF4()">
            <i class="fas fa-print me-1"></i> Cetak (F4)
        </button>
        <a data-spa-link href="ppg_admin.php?page=setting_ppg&step=1" class="btn btn-ppg btn-sm">
            <i class="fas fa-sliders me-1"></i> Setting PPG
        </a>
        <a href="ppg_bk.php" class="btn btn-outline-danger btn-sm">
            <i class="fas fa-hand-holding-heart me-1"></i> Dashboard BK
        </a>
    </div>
</div>

<?php if ((int)$ewsSummary['synced_bk'] > 0): ?>
    <div class="alert alert-danger d-flex flex-wrap justify-content-between align-items-center gap-2 py-2 small mb-3">
        <div>
            <i class="fas fa-robot me-1"></i>
            <strong>AWS Machine Learning Otomatis:</strong> <?= (int)$ewsSummary['synced_bk'] ?> murid baru masuk <strong>Kategori Khusus</strong> dan otomatis dicatat ke <strong>Dashboard BK</strong> untuk tindak lanjut.
        </div>
        <a href="ppg_bk.php" class="btn btn-sm btn-danger fw-semibold">Lihat di Dashboard BK</a>
    </div>
<?php endif; ?>

<!-- Baris Ringkasan Singkat -->
<div class="row g-2 g-md-3 mb-4">
    <div class="col-6 col-xl-3">
        <div class="card stat-card p-3">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <div class="text-muted small">Total Murid PPG</div>
                    <div class="fs-3 fw-bold"><?= (int)$stats['total_peserta_aktif'] ?></div>
                    <small class="text-muted">Peserta aktif</small>
                </div>
                <div class="stat-icon bg-primary bg-opacity-10 text-primary"><i class="fas fa-children"></i></div>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card stat-card p-3">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <div class="text-muted small">Kelas Aktif</div>
                    <div class="fs-3 fw-bold"><?= count($rekapKelas) ?></div>
                    <small class="text-muted">PAUD s.d. Pra Nikah</small>
                </div>
                <div class="stat-icon bg-success bg-opacity-10 text-success"><i class="fas fa-school"></i></div>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card stat-card p-3">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <div class="text-muted small">Kehadiran Bulan Ini</div>
                    <div class="fs-3 fw-bold"><?= $stats['persen_hadir_bulan_ini'] ?>%</div>
                    <small class="text-muted"><?= (int)$stats['total_absensi_bulan_ini'] ?> catatan</small>
                </div>
                <div class="stat-icon bg-info bg-opacity-10 text-info"><i class="fas fa-clipboard-check"></i></div>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card stat-card p-3">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <div class="text-muted small">AWS Kategori Khusus</div>
                    <div class="fs-3 fw-bold text-danger"><?= (int)$ewsSummary['khusus'] ?></div>
                    <small class="text-muted">Otomatis masuk BK</small>
                </div>
                <div class="stat-icon bg-danger bg-opacity-10 text-danger"><i class="fas fa-triangle-exclamation"></i></div>
            </div>
        </div>
    </div>
</div>

<!-- CARD 1 & CARD 2 -->
<div class="row g-3 mb-4">
    <!-- CARD 1: Rekapitulasi Kehadiran per Kelas -->
    <div class="col-lg-7">
        <div class="card card-clean p-3 p-md-4 h-100">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <div>
                    <h6 class="fw-bold mb-0"><i class="fas fa-clipboard-check text-success me-2"></i>1. Rekapitulasi Kehadiran per Kelas</h6>
                    <small class="text-muted">Ringkasan Hadir, Izin, Sakit, Alfa tiap kelas PPG</small>
                </div>
                <form method="get" data-spa-filter class="d-flex align-items-center gap-1">
                    <input type="hidden" name="page" value="dashboard">
                    <select name="days" class="form-select form-select-sm" style="width: auto;" onchange="this.form.requestSubmit ? this.form.requestSubmit() : this.form.dispatchEvent(new Event('submit',{cancelable:true,bubbles:true}))">
                        <option value="30" <?= $periodeDays === 30 ? 'selected' : '' ?>>30 Hari Terakhir</option>
                        <option value="60" <?= $periodeDays === 60 ? 'selected' : '' ?>>60 Hari Terakhir</option>
                        <option value="0" <?= $periodeDays === 0 ? 'selected' : '' ?>>Semua Waktu</option>
                    </select>
                </form>
            </div>

            <?php if (empty($rekapKelas)): ?>
                <div class="text-center text-muted py-4 small">
                    Belum ada kelas aktif. Buat kelas di <a data-spa-link href="ppg_admin.php?page=setting_ppg&step=2">Setting PPG → Setting Kelas</a>.
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-sm table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Kelas &amp; Pengajar</th>
                                <th class="text-center">H</th>
                                <th class="text-center">I</th>
                                <th class="text-center">S</th>
                                <th class="text-center">A</th>
                                <th style="min-width: 115px;">Kehadiran</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($rekapKelas as $rk):
                                $pct = (float)$rk['persen_hadir'];
                                $barColor = $rk['total_catatan'] == 0 ? 'bg-secondary' : ($pct >= 85 ? 'bg-success' : ($pct >= 65 ? 'bg-warning' : 'bg-danger'));
                            ?>
                                <tr>
                                    <td class="small">
                                        <div class="fw-semibold lh-sm"><?= $ppg->escape($rk['nama_kelas']) ?></div>
                                        <div class="text-muted" style="font-size: 11px;">
                                            <span class="badge <?= PpgController::jenjangBadgeClass($rk['jenjang']) ?>" style="font-size: 10px;"><?= PpgController::jenjangLabel($rk['jenjang']) ?></span>
                                            · <?= $ppg->escape($rk['nama_pengajar'] ?: 'Belum ada pengajar') ?>
                                        </div>
                                    </td>
                                    <td class="text-center fw-semibold text-success small"><?= (int)$rk['hadir'] ?></td>
                                    <td class="text-center text-info small"><?= (int)$rk['izin'] ?></td>
                                    <td class="text-center text-warning small"><?= (int)$rk['sakit'] ?></td>
                                    <td class="text-center fw-semibold text-danger small"><?= (int)$rk['alfa'] ?></td>
                                    <td>
                                        <?php if ((int)$rk['total_catatan'] === 0): ?>
                                            <span class="text-muted small">Belum ada absensi</span>
                                        <?php else: ?>
                                            <div class="d-flex justify-content-between small mb-1">
                                                <span class="fw-bold"><?= $pct ?>%</span>
                                                <span class="text-muted" style="font-size: 10px;"><?= (int)$rk['total_catatan'] ?> data</span>
                                            </div>
                                            <div class="progress" style="height: 6px;">
                                                <div class="progress-bar <?= $barColor ?>" style="width: <?= min(100, $pct) ?>%"></div>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- CARD 2: Jumlah Murid PPG dengan Bar Grafik per Kelas -->
    <div class="col-lg-5">
        <div class="card card-clean p-3 p-md-4 h-100 d-flex flex-column">
            <div class="d-flex flex-wrap justify-content-between align-items-start mb-2 gap-2">
                <div>
                    <h6 class="fw-bold mb-0"><i class="fas fa-chart-column text-primary me-2"></i>2. Jumlah Murid PPG per Kelas</h6>
                    <small class="text-muted">Stacked bar Laki-laki &amp; Perempuan per kelas</small>
                </div>
                <div class="d-flex flex-wrap gap-1">
                    <span class="badge" style="background: #0f4c3a; color: #fff;">L: <?= $totalMappedL ?></span>
                    <span class="badge" style="background: #d4a017; color: #1f2937;">P: <?= $totalMappedP ?></span>
                </div>
            </div>

            <?php if (empty($rekapKelas)): ?>
                <div class="text-center text-muted py-5 small my-auto">
                    Belum ada data kelas untuk ditampilkan pada grafik.
                </div>
            <?php else: ?>
                <div class="position-relative flex-grow-1" style="min-height: 260px;">
                    <canvas id="berandaMuridBarChart"></canvas>
                    <script type="application/json" id="berandaMuridChartData"><?= json_encode($chartPayload, JSON_UNESCAPED_UNICODE) ?></script>
                </div>
                <div class="mt-2 pt-2 border-top d-flex justify-content-between align-items-center small">
                    <span class="text-muted">Atur anggota murid per kelas:</span>
                    <a data-spa-link href="ppg_admin.php?page=setting_ppg&step=3" class="text-decoration-none fw-semibold text-success">
                        Mapping Anggota <i class="fas fa-arrow-right ms-1"></i>
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- CARD ANALISIS KEHADIRAN PER BULAN (GRAFIK TREN) -->
<?php
$abItems = $analisisBulanan['items'] ?? [];
$abSum = $analisisBulanan['summary'] ?? [];
$abTrendDir = $abSum['trend_direction'] ?? 'flat';
$abTrendBadge = $abTrendDir === 'up'
    ? 'bg-success bg-opacity-10 text-success border-success-subtle'
    : ($abTrendDir === 'down' ? 'bg-danger bg-opacity-10 text-danger border-danger-subtle' : 'bg-secondary bg-opacity-10 text-secondary border-secondary-subtle');
$abTrendIcon = $abTrendDir === 'up' ? 'fa-arrow-trend-up' : ($abTrendDir === 'down' ? 'fa-arrow-trend-down' : 'fa-minus');
?>
<div class="card card-clean p-3 p-md-4 mb-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h6 class="fw-bold mb-0"><i class="fas fa-chart-line text-success me-2"></i>Analisis Kehadiran per Bulan (Grafik Tren)</h6>
            <small class="text-muted">Kombinasi grafik batang (Hadir, Izin, Sakit, Alfa) &amp; garis tren % Kehadiran (Harian + Rekap Mingguan)</small>
        </div>
        <form method="get" data-spa-filter class="d-flex align-items-center gap-1 d-print-none">
            <input type="hidden" name="page" value="dashboard">
            <input type="hidden" name="days" value="<?= (int)$periodeDays ?>">
            <select name="months" class="form-select form-select-sm" style="width: auto;" onchange="this.form.requestSubmit ? this.form.requestSubmit() : this.form.dispatchEvent(new Event('submit',{cancelable:true,bubbles:true}))">
                <option value="6" <?= $trendMonths === 6 ? 'selected' : '' ?>>6 Bulan Terakhir</option>
                <option value="12" <?= $trendMonths === 12 ? 'selected' : '' ?>>12 Bulan Terakhir</option>
            </select>
        </form>
    </div>

    <!-- Ringkasan Hasil Analisis Otomatis -->
    <div class="row g-2 mb-3">
        <div class="col-md-4">
            <div class="p-2 px-3 rounded-3 border bg-light h-100">
                <div class="text-muted" style="font-size: 11px;">Rata-rata Kehadiran (<?= $trendMonths ?> Bulan)</div>
                <div class="d-flex align-items-baseline gap-2">
                    <span class="fs-5 fw-bold text-success"><?= (float)($abSum['avg_persen_hadir'] ?? 0) ?>%</span>
                    <span class="small text-muted"><?= number_format((int)($abSum['total_catatan'] ?? 0)) ?> catatan</span>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="p-2 px-3 rounded-3 border bg-light h-100">
                <div class="text-muted" style="font-size: 11px;">Tren Bulan Terakhir</div>
                <div class="mt-1">
                    <span class="badge border <?= $abTrendBadge ?> px-2 py-1">
                        <i class="fas <?= $abTrendIcon ?> me-1"></i><?= $ppg->escape($abSum['trend_text'] ?? 'Belum cukup data') ?>
                    </span>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="p-2 px-3 rounded-3 border bg-light h-100">
                <div class="text-muted" style="font-size: 11px;">Perbandingan Bulan</div>
                <div class="small mt-1 lh-sm">
                    <?php if (!empty($abSum['best_month'])): ?>
                        <span class="text-success fw-semibold"><i class="fas fa-arrow-up me-1"></i>Tertinggi:</span> <?= $ppg->escape($abSum['best_month']['label']) ?> (<?= $abSum['best_month']['persen_hadir'] ?>%)<br>
                        <span class="text-danger fw-semibold"><i class="fas fa-arrow-down me-1"></i>Terendah:</span> <?= $ppg->escape($abSum['worst_month']['label']) ?> (<?= $abSum['worst_month']['persen_hadir'] ?>%)
                    <?php else: ?>
                        <span class="text-muted">Belum ada catatan absensi pada periode ini</span>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Grafik Chart.js Combo (Stacked Bar + Line % Kehadiran) -->
    <div class="position-relative" style="height: 290px;">
        <canvas id="berandaKehadiranBulananChart"></canvas>
        <script type="application/json" id="berandaKehadiranBulananData"><?= json_encode($abItems, JSON_UNESCAPED_UNICODE) ?></script>
    </div>
</div>

<!-- CARD 3: AWS Prediksi Absensi Berbasis ML (Auto-Learning) -->
<div class="card card-clean p-3 p-md-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h6 class="fw-bold mb-1 d-flex flex-wrap align-items-center gap-2">
                <span><i class="fas fa-brain text-danger me-2"></i>3. AWS (Alert Warning System) — Prediksi Absensi Berbasis Machine Learning</span>
                <a href="ppg_aws_ml_docs.html" target="_blank" class="btn btn-sm btn-outline-success py-0 px-2 rounded-pill fw-semibold d-print-none" style="font-size: 11px;">
                    <i class="fas fa-book-open me-1"></i>Deskripsi Lengkap
                </a>
            </h6>
            <p class="text-muted small mb-0">
                Model Logistic Regression otomatis belajar dari riwayat absensi &amp; feedback BK.
                Murid yang masuk <strong>Kategori Khusus (Risiko ≥ 65% / ≥ 2x Alfa Beruntun / ≥ 3x Alfa)</strong> otomatis masuk ke <strong>Dashboard BK</strong>.
            </p>
        </div>
        <div class="d-flex flex-wrap gap-2 align-items-center">
            <span class="badge bg-danger px-2 py-1"><i class="fas fa-circle-exclamation me-1"></i>Khusus (BK): <?= (int)$ewsSummary['khusus'] ?></span>
            <span class="badge bg-warning text-dark px-2 py-1"><i class="fas fa-eye me-1"></i>Waspada: <?= (int)$ewsSummary['waspada'] ?></span>
            <span class="badge bg-success bg-opacity-10 text-success border border-success-subtle px-2 py-1"><i class="fas fa-shield-check me-1"></i>Aman: <?= (int)$ewsSummary['aman'] ?></span>
            <a href="ppg_bk.php" class="btn btn-sm btn-outline-danger">
                <i class="fas fa-hand-holding-heart me-1"></i> Buka Dashboard BK
            </a>
        </div>
    </div>

    <!-- Status Auto-Learning Model ML -->
    <?php $isAutoLearned = ($ewsModel['mode'] ?? '') === 'auto_learned'; ?>
    <div class="p-2 px-3 mb-3 rounded-3 border d-flex flex-wrap justify-content-between align-items-center gap-2 small" style="background: #f8faf9;">
        <div class="d-flex flex-wrap align-items-center gap-2">
            <?php if ($isAutoLearned): ?>
                <span class="badge bg-success"><i class="fas fa-robot me-1"></i>Auto-Learned Aktif</span>
            <?php else: ?>
                <span class="badge bg-warning text-dark"><i class="fas fa-seedling me-1"></i>Cold-Start (Menunggu ≥12 sampel)</span>
            <?php endif; ?>
            <span class="text-muted">
                Sampel latih: <strong class="text-dark"><?= (int)($ewsModel['sample_count'] ?? 0) ?></strong>
                (<?= (int)($ewsModel['positive_count'] ?? 0) ?> risiko) ·
                Akurasi: <strong class="text-success"><?= (float)($ewsModel['accuracy'] ?? 0) ?>%</strong>
                <?php if (!empty($ewsModel['last_trained_at'])): ?>
                    · Terakhir belajar: <strong class="text-dark"><?= $ppg->escape(date('d M H:i', strtotime($ewsModel['last_trained_at']))) ?></strong>
                <?php endif; ?>
                · <i class="far fa-clock text-success"></i> Auto-latih: <strong class="text-dark">Minggu 21:00 WIB</strong>
                <?php if (!empty($ewsModel['next_scheduled_at'])): ?>
                    (berikutnya: <?= $ppg->escape($ewsModel['next_scheduled_at']) ?>)
                <?php endif; ?>
            </span>
        </div>
        <form method="post" data-spa-form class="d-inline">
            <input type="hidden" name="csrf_token" value="<?= $ppg->escape($csrfToken) ?>">
            <button type="submit" name="retrain_ews_ml" class="btn btn-sm btn-outline-success py-0 px-2" style="font-size: 11px;">
                <i class="fas fa-rotate me-1"></i>Latih Ulang Model Machine Learning
            </button>
        </form>
    </div>

    <!-- Deskripsi Metode AWS ML (Selalu Tampil) -->
    <div class="mb-3" id="ewsMethodAdmin">
        <div class="p-3 rounded-3 border small" style="background: #f6f8f6; border-color: rgba(15, 76, 58, 0.2) !important;">
            <div class="fw-bold text-success mb-2"><i class="fas fa-microchip me-1"></i>Deskripsi Metode AWS (Alert Warning System) Machine Learning</div>
            <div class="row g-3">
                <div class="col-md-6">
                    <div class="fw-semibold mb-1">1. Algoritma &amp; Proses Belajar Otomatis</div>
                    <ul class="mb-2 ps-3 text-muted">
                        <li><strong>Model:</strong> <em>Logistic Regression (Sigmoid)</em> yang dilatih otomatis dengan <em>Batch Gradient Descent</em> (250 epoch) + <em>L2 Regularization</em> agar stabil pada dataset kecil–menengah.</li>
                        <li><strong>Auto-Labeling Data Latih:</strong> Menggunakan <em>Temporal Sliding Window</em> dari riwayat <code>ppg_absensi</code> (sesi sebelumnya memprediksi risiko alfa sesi berikutnya) ditambah <em>feedback</em> kasus kehadiran nyata dari <code>ppg_bk_catatan</code> (bobot 2×).</li>
                        <li><strong>Auto-Retrain Mingguan:</strong> Model otomatis melatih ulang setiap <strong>hari Minggu malam pukul 21:00 WIB</strong> (berjalan otomatis saat sistem diakses maupun melalui Cron Job <code>ppg_cron_ml.php</code> dengan jadwal <code>0 21 * * 0</code>).</li>
                    </ul>
                </div>
                <div class="col-md-6">
                    <div class="fw-semibold mb-1">2. Fitur, Bobot Terlatih &amp; Aturan Eskalasi BK</div>
                    <div class="d-flex flex-wrap gap-1 mb-2">
                        <span class="badge bg-white text-dark border fw-normal">Rasio Alfa: <strong><?= number_format((float)($ewsModel['w_alfa_rate'] ?? 3.8), 2) ?></strong></span>
                        <span class="badge bg-white text-dark border fw-normal">Rasio Absen: <strong><?= number_format((float)($ewsModel['w_absent_rate'] ?? 2.0), 2) ?></strong></span>
                        <span class="badge bg-white text-dark border fw-normal">Alfa Beruntun: <strong><?= number_format((float)($ewsModel['w_alfa_streak'] ?? 3.4), 2) ?></strong></span>
                        <span class="badge bg-white text-dark border fw-normal">Absen Beruntun: <strong><?= number_format((float)($ewsModel['w_absent_streak'] ?? 1.4), 2) ?></strong></span>
                        <span class="badge bg-white text-dark border fw-normal">Penurunan Tren: <strong><?= number_format((float)($ewsModel['w_trend_drop'] ?? 1.6), 2) ?></strong></span>
                        <span class="badge bg-white text-dark border fw-normal">Bias: <strong><?= number_format((float)($ewsModel['bias'] ?? -2.2), 2) ?></strong></span>
                    </div>
                    <ul class="mb-0 ps-3 text-muted">
                        <li><strong class="text-danger">Kategori Khusus (Otomatis ke Dashboard BK):</strong> Skor risiko Machine Learning ≥ 65%, atau ≥ 2× alfa berturut-turut, atau ≥ 3× alfa (60 hari terakhir).</li>
                        <li><strong class="text-warning-emphasis">Waspada:</strong> Skor risiko 40%–64%, atau ≥ 2× alfa, atau tren kehadiran turun ≥ 30%.</li>
                        <li><strong class="text-success">Aman:</strong> Skor risiko &lt; 40%.</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>

    <?php if (empty($ewsItems)): ?>
        <div class="alert alert-success border-0 bg-success bg-opacity-10 text-success small mb-0 py-3 text-center">
            <i class="fas fa-check-circle fa-lg mb-1 d-block"></i>
            <strong>Semua murid dalam kondisi kehadiran aman.</strong> Belum ada peserta yang terdeteksi berisiko oleh model AWS Machine Learning.
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Murid &amp; Kelas</th>
                        <th class="text-center">Sesi (H/I/S/A)</th>
                        <th style="min-width: 120px;">Prediksi Risiko Machine Learning</th>
                        <th>Analisis Pola Absensi</th>
                        <th style="min-width: 210px;">Prediksi Solusi / Rekomendasi</th>
                        <th>Kategori AWS</th>
                        <th class="text-end">Status Dashboard BK</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($ewsItems as $ew):
                        $isKhusus = ($ew['kategori_ews'] === 'khusus');
                        $risk = (int)$ew['risk_score'];
                        $riskBar = $isKhusus ? 'bg-danger' : 'bg-warning';
                    ?>
                        <tr>
                            <td class="small">
                                <div class="fw-semibold"><?= $ppg->escape($ew['nama_lengkap']) ?></div>
                                <div class="text-muted" style="font-size: 11px;">
                                    <?= $ppg->escape($ew['nama_kelas']) ?> · <?= PpgController::jenjangLabel($ew['jenjang']) ?>
                                </div>
                            </td>
                            <td class="text-center small text-nowrap">
                                <span class="text-success fw-semibold"><?= (int)$ew['hadir'] ?></span> /
                                <span class="text-info"><?= (int)$ew['izin'] ?></span> /
                                <span class="text-warning"><?= (int)$ew['sakit'] ?></span> /
                                <span class="text-danger fw-bold"><?= (int)$ew['alfa'] ?></span>
                                <div class="text-muted" style="font-size: 10px;"><?= $ew['persen_hadir'] ?>% hadir</div>
                            </td>
                            <td>
                                <div class="d-flex justify-content-between small mb-1">
                                    <span class="fw-bold <?= $isKhusus ? 'text-danger' : 'text-warning-emphasis' ?>"><?= $risk ?>%</span>
                                    <span class="text-muted" style="font-size: 10px;">skor risiko</span>
                                </div>
                                <div class="progress" style="height: 6px;">
                                    <div class="progress-bar <?= $riskBar ?>" style="width: <?= min(100, $risk) ?>%"></div>
                                </div>
                            </td>
                            <td class="small text-muted"><?= $ppg->escape($ew['alasan']) ?></td>
                            <td class="small">
                                <div class="p-2 rounded-3 border-start border-3 border-success" style="background: #f3faf6; font-size: 12px;">
                                    <i class="fas fa-lightbulb text-warning me-1"></i><?= $ppg->escape($ew['rekomendasi_solusi'] ?? '-') ?>
                                </div>
                            </td>
                            <td>
                                <?php if ($isKhusus): ?>
                                    <span class="badge bg-danger"><i class="fas fa-bell me-1"></i>Kategori Khusus</span>
                                <?php else: ?>
                                    <span class="badge bg-warning text-dark"><i class="fas fa-eye me-1"></i>Waspada</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end text-nowrap">
                                <?php if (!empty($ew['in_bk'])): ?>
                                    <a href="ppg_bk.php" class="badge bg-danger bg-opacity-10 text-danger border border-danger-subtle text-decoration-none px-2 py-1">
                                        <i class="fas fa-check-circle me-1"></i>Masuk Dashboard BK
                                    </a>
                                <?php else: ?>
                                    <form method="post" data-spa-form class="d-inline">
                                        <input type="hidden" name="csrf_token" value="<?= $ppg->escape($csrfToken) ?>">
                                        <input type="hidden" name="peserta_id" value="<?= (int)$ew['peserta_id'] ?>">
                                        <input type="hidden" name="risk_score" value="<?= (int)$ew['risk_score'] ?>">
                                        <input type="hidden" name="alasan" value="<?= $ppg->escape($ew['alasan']) ?>">
                                        <input type="hidden" name="rekomendasi_solusi" value="<?= $ppg->escape($ew['rekomendasi_solusi'] ?? '') ?>">
                                        <button type="submit" name="escalate_ews_bk" class="btn btn-sm btn-outline-danger py-0 px-2" style="font-size: 11px;">
                                            <i class="fas fa-paper-plane me-1"></i>Kirim ke BK
                                        </button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<!-- Area Tanda Tangan Cetak F4 (Hanya tampil saat print) -->
<div class="d-none d-print-block mt-4 pt-3">
    <div class="row">
        <div class="col-7"></div>
        <div class="col-5 text-center small">
            <div>Jawa Barat, <?= $ppg->escape(date('d M Y')) ?></div>
            <div class="fw-semibold mb-5">Mengetahui, Pengurus / Admin PPG</div>
            <div class="border-top border-dark pt-1 fw-bold"><?= $ppg->escape($currentUser['nama_lengkap'] ?? 'Admin PPG') ?></div>
        </div>
    </div>
</div>
