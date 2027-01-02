<?php
// Modul Admin: Pusat Laporan PPG (4 Laporan Utama + Export Excel + Cetak F4)
// 1. Laporan Kehadiran per Kelas
// 2. Laporan Ketercapaian Materi
// 3. Laporan Permasalahan (BK)
// 4. Laporan Kondisi Jumlah Siswa per Kelas (L + P)

$lapTab = $_GET['tab'] ?? 'kehadiran';
$validTabs = ['kehadiran', 'materi', 'masalah', 'jumlah_siswa', 'eskul', 'musyawaroh_ceklis', 'cetak_lengkap'];
if (!in_array($lapTab, $validTabs, true)) {
    $lapTab = 'kehadiran';
}

$tabTitles = [
    'kehadiran' => 'Laporan Kehadiran per Kelas',
    'materi' => 'Laporan Ketercapaian Materi',
    'masalah' => 'Laporan Permasalahan Santri',
    'jumlah_siswa' => 'Laporan Kondisi Jumlah Siswa per Kelas (L + P)',
    'eskul' => 'Laporan Kegiatan Ekstrakurikuler',
    'musyawaroh_ceklis' => 'Ceklis Tindak Lanjut Hasil Musyawaroh',
    'cetak_lengkap' => 'Laporan Lengkap PPG (Grafik, Ekstrakurikuler & AWS Machine Learning)',
];
$activeTitle = $tabTitles[$lapTab];
$exportPayload = ['tab' => $lapTab, 'title' => $activeTitle, 'headers' => [], 'rows' => []];
?>
<!-- Kop Cetak Resmi (Hanya Tampil Saat Cetak F4) -->
<div class="d-none d-print-block text-center mb-3 pb-2 border-bottom border-2 border-dark">
    <div class="fw-bold" style="font-size: 14px;">PONDOK PESANTREN PENDIDIKAN REMAJA AULIYA</div>
    <div class="fw-bold text-uppercase" style="font-size: 13px;"><?= $ppg->escape($activeTitle) ?></div>
    <div style="font-size: 10.5px;">Dicetak pada <?= date('d/m/Y H:i') ?> WIB · Gapura Panca Waluya Jawa Barat</div>
</div>

<!-- Header & Navigasi 4 Laporan -->
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
    <div>
        <h4 class="fw-bold mb-1"><i class="fas fa-file-lines text-success me-2"></i>Laporan PPG</h4>
        <p class="text-muted small mb-0">Rekapitulasi resmi kehadiran, ketercapaian materi, permasalahan santri, dan kondisi jumlah siswa per kelas.</p>
    </div>
    <div class="d-flex flex-wrap gap-2 d-print-none">
        <button type="button" class="btn btn-sm btn-outline-success" id="btnExportLaporanExcel" onclick="exportLaporanPpgExcel()">
            <i class="fas fa-file-excel me-1"></i> Export Excel
        </button>
        <button type="button" class="btn btn-sm btn-ppg" onclick="window.print()">
            <i class="fas fa-print me-1"></i> Cetak Laporan (F4)
        </button>
    </div>
</div>

<!-- Tab 4 Jenis Laporan -->
<ul class="nav nav-pills flex-wrap gap-1 mb-3 d-print-none">
    <li class="nav-item">
        <a data-spa-link href="ppg_admin.php?page=laporan&tab=kehadiran"
           class="nav-link btn-sm <?= $lapTab === 'kehadiran' ? 'active bg-success' : 'bg-white text-dark border' ?>">
            <i class="fas fa-clipboard-check me-1"></i> 1. Kehadiran per Kelas
        </a>
    </li>
    <li class="nav-item">
        <a data-spa-link href="ppg_admin.php?page=laporan&tab=materi"
           class="nav-link btn-sm <?= $lapTab === 'materi' ? 'active bg-success' : 'bg-white text-dark border' ?>">
            <i class="fas fa-book-open me-1"></i> 2. Ketercapaian Materi
        </a>
    </li>
    <li class="nav-item">
        <a data-spa-link href="ppg_admin.php?page=laporan&tab=masalah"
           class="nav-link btn-sm <?= $lapTab === 'masalah' ? 'active bg-success' : 'bg-white text-dark border' ?>">
            <i class="fas fa-triangle-exclamation me-1"></i> 3. Permasalahan
        </a>
    </li>
    <li class="nav-item">
        <a data-spa-link href="ppg_admin.php?page=laporan&tab=jumlah_siswa"
           class="nav-link btn-sm <?= $lapTab === 'jumlah_siswa' ? 'active bg-success' : 'bg-white text-dark border' ?>">
            <i class="fas fa-users me-1"></i> 4. Jumlah Siswa (L + P)
        </a>
    </li>
    <li class="nav-item">
        <a data-spa-link href="ppg_admin.php?page=laporan&tab=eskul"
           class="nav-link btn-sm <?= $lapTab === 'eskul' ? 'active bg-success' : 'bg-white text-dark border' ?>">
            <i class="fas fa-trophy me-1"></i> 5. Ekstrakurikuler
        </a>
    </li>
    <li class="nav-item">
        <a data-spa-link href="ppg_admin.php?page=laporan&tab=musyawaroh_ceklis"
           class="nav-link btn-sm <?= $lapTab === 'musyawaroh_ceklis' ? 'active bg-success' : 'bg-white text-dark border' ?>">
            <i class="fas fa-list-check me-1"></i> 6. Ceklis Musyawaroh
        </a>
    </li>
    <li class="nav-item">
        <a data-spa-link href="ppg_admin.php?page=laporan&tab=cetak_lengkap"
           class="nav-link btn-sm <?= $lapTab === 'cetak_lengkap' ? 'active bg-warning text-dark fw-bold' : 'bg-white text-dark border border-warning' ?>">
            <i class="fas fa-print me-1"></i> 7. Cetak Laporan Lengkap
        </a>
    </li>
</ul>

<?php if ($lapTab === 'kehadiran'): ?>
    <?php
    $days = isset($_GET['days']) ? (int)$_GET['days'] : 30;
    if (!in_array($days, [7, 30, 60, 90, 0], true)) $days = 30;
    $rekapHadir = $ppg->getRekapKehadiranPerKelas($days);

    $sumMurid = 0; $sumH = 0; $sumI = 0; $sumS = 0; $sumA = 0; $sumCat = 0;
    foreach ($rekapHadir as $rk) {
        $sumMurid += (int)($rk['jumlah_anggota'] ?? 0);
        $sumH += (int)$rk['hadir'];
        $sumI += (int)$rk['izin'];
        $sumS += (int)$rk['sakit'];
        $sumA += (int)$rk['alfa'];
        $sumCat += (int)$rk['total_catatan'];
    }
    $avgPersen = $sumCat > 0 ? round(($sumH / $sumCat) * 100, 1) : 0;

    $exportPayload['headers'] = ['No', 'Nama Kelas', 'Jenjang', 'Pengajar', 'Jml Murid', 'Hadir', 'Izin', 'Sakit', 'Alfa', 'Total Catatan', 'Kehadiran (%)'];
    foreach ($rekapHadir as $idx => $rk) {
        $exportPayload['rows'][] = [
            $idx + 1,
            $rk['nama_kelas'],
            PpgController::jenjangLabel($rk['jenjang']),
            $rk['nama_pengajar'] ?: 'Belum diatur',
            (int)($rk['jumlah_anggota'] ?? 0),
            (int)$rk['hadir'],
            (int)$rk['izin'],
            (int)$rk['sakit'],
            (int)$rk['alfa'],
            (int)$rk['total_catatan'],
            (float)$rk['persen_hadir'],
        ];
    }
    ?>
    <!-- Filter Periode -->
    <div class="card card-clean p-3 mb-3 d-print-none">
        <form method="get" data-spa-filter class="row g-2 align-items-end">
            <input type="hidden" name="page" value="laporan">
            <input type="hidden" name="tab" value="kehadiran">
            <div class="col-md-4">
                <label class="form-label small fw-semibold mb-1">Periode Kehadiran</label>
                <select name="days" class="form-select form-select-sm" onchange="this.form.requestSubmit ? this.form.requestSubmit() : this.form.dispatchEvent(new Event('submit',{cancelable:true,bubbles:true}))">
                    <option value="7" <?= $days === 7 ? 'selected' : '' ?>>7 Hari Terakhir</option>
                    <option value="30" <?= $days === 30 ? 'selected' : '' ?>>30 Hari Terakhir</option>
                    <option value="60" <?= $days === 60 ? 'selected' : '' ?>>60 Hari Terakhir</option>
                    <option value="90" <?= $days === 90 ? 'selected' : '' ?>>90 Hari Terakhir</option>
                    <option value="0" <?= $days === 0 ? 'selected' : '' ?>>Semua Waktu</option>
                </select>
            </div>
            <div class="col-md-8 small text-muted">
                <i class="fas fa-circle-info me-1 text-success"></i>Menggabungkan data <strong>Presensi Harian</strong> dan <strong>Rekap Mingguan</strong> dari Portal Pengajar.
            </div>
        </form>
    </div>

    <!-- Ringkasan -->
    <div class="row g-3 mb-3">
        <div class="col-6 col-md-3">
            <div class="stat-card">
                <div class="small text-muted">Rata-rata Kehadiran</div>
                <div class="fs-4 fw-bold text-success"><?= $avgPersen ?>%</div>
                <small class="text-muted" style="font-size: 11px;"><?= count($rekapHadir) ?> kelas aktif</small>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="stat-card" style="border-top-color: #16a34a;">
                <div class="small text-muted">Total Hadir</div>
                <div class="fs-4 fw-bold text-success"><?= $sumH ?></div>
                <small class="text-muted" style="font-size: 11px;">Dari <?= $sumCat ?> catatan</small>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="stat-card" style="border-top-color: #d97706;">
                <div class="small text-muted">Total Izin / Sakit</div>
                <div class="fs-4 fw-bold text-warning"><?= $sumI + $sumS ?></div>
                <small class="text-muted" style="font-size: 11px;">Izin: <?= $sumI ?> · Sakit: <?= $sumS ?></small>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="stat-card" style="border-top-color: #dc2626;">
                <div class="small text-muted">Total Alfa</div>
                <div class="fs-4 fw-bold text-danger"><?= $sumA ?></div>
                <small class="text-muted" style="font-size: 11px;">Tanpa keterangan</small>
            </div>
        </div>
    </div>

    <!-- Tabel Kehadiran per Kelas -->
    <div class="card card-clean p-3">
        <h6 class="fw-bold mb-3"><i class="fas fa-clipboard-check text-success me-2"></i>1. Laporan Kehadiran per Kelas (<?= $days === 0 ? 'Semua Waktu' : $days . ' Hari Terakhir' ?>)</h6>
        <?php if (empty($rekapHadir)): ?>
            <div class="text-center text-muted py-4 small">Belum ada data kelas PPG.</div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>No</th>
                            <th>Nama Kelas &amp; Jenjang</th>
                            <th>Pengajar</th>
                            <th class="text-center">Murid</th>
                            <th class="text-center text-success">Hadir</th>
                            <th class="text-center text-warning">Izin</th>
                            <th class="text-center text-info">Sakit</th>
                            <th class="text-center text-danger">Alfa</th>
                            <th style="width: 150px;">% Kehadiran</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($rekapHadir as $idx => $rk):
                            $pct = (float)$rk['persen_hadir'];
                            $barCls = $pct >= 80 ? 'bg-success' : ($pct >= 60 ? 'bg-warning' : 'bg-danger');
                        ?>
                            <tr>
                                <td class="small text-muted"><?= $idx + 1 ?></td>
                                <td class="small">
                                    <div class="fw-bold"><?= $ppg->escape($rk['nama_kelas']) ?></div>
                                    <span class="badge <?= PpgController::jenjangBadgeClass($rk['jenjang']) ?>" style="font-size: 10px;"><?= PpgController::jenjangLabel($rk['jenjang']) ?></span>
                                </td>
                                <td class="small"><?= $ppg->escape($rk['nama_pengajar'] ?: 'Belum diatur') ?></td>
                                <td class="text-center small fw-semibold"><?= (int)($rk['jumlah_anggota'] ?? 0) ?></td>
                                <td class="text-center small fw-bold text-success"><?= (int)$rk['hadir'] ?></td>
                                <td class="text-center small"><?= (int)$rk['izin'] ?></td>
                                <td class="text-center small"><?= (int)$rk['sakit'] ?></td>
                                <td class="text-center small fw-bold <?= (int)$rk['alfa'] > 0 ? 'text-danger' : 'text-muted' ?>"><?= (int)$rk['alfa'] ?></td>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="progress flex-grow-1" style="height: 8px;">
                                            <div class="progress-bar <?= $barCls ?>" style="width: <?= min(100, $pct) ?>%"></div>
                                        </div>
                                        <span class="small fw-bold" style="min-width: 42px;"><?= $pct ?>%</span>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot class="table-light fw-bold">
                        <tr>
                            <td colspan="3" class="small">TOTAL KESELURUHAN</td>
                            <td class="text-center small"><?= $sumMurid ?></td>
                            <td class="text-center small text-success"><?= $sumH ?></td>
                            <td class="text-center small"><?= $sumI ?></td>
                            <td class="text-center small"><?= $sumS ?></td>
                            <td class="text-center small text-danger"><?= $sumA ?></td>
                            <td class="small"><?= $avgPersen ?>%</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        <?php endif; ?>
    </div>

<?php elseif ($lapTab === 'materi'): ?>
    <?php
    $fJenjang = trim($_GET['jenjang'] ?? '');
    $rekapMateri = $ppg->getRekapKetercapaianPeserta($fJenjang);

    $totSantri = count($rekapMateri);
    $totKhatam = 0; $totHalCapai = 0; $totHalTarget = 0;
    foreach ($rekapMateri as $rm) {
        $totKhatam += (int)$rm['materi_khatam'];
        $totHalCapai += (int)$rm['total_halaman_dicapai'];
        $totHalTarget += (int)$rm['total_target_halaman'];
    }
    $avgCapaian = $totHalTarget > 0 ? round(($totHalCapai / $totHalTarget) * 100, 1) : 0;

    $exportPayload['headers'] = ['No', 'Nama Santri', 'Jenjang', 'Kelompok', 'Jml Materi', 'Materi Khatam', 'Halaman Dicapai', 'Target Halaman', 'Ketercapaian (%)'];
    foreach ($rekapMateri as $idx => $rm) {
        $tgt = (int)$rm['total_target_halaman'];
        $cap = (int)$rm['total_halaman_dicapai'];
        $pct = $tgt > 0 ? round(($cap / $tgt) * 100, 1) : 0;
        $exportPayload['rows'][] = [
            $idx + 1,
            $rm['nama_lengkap'],
            PpgController::jenjangLabel($rm['jenjang']),
            $rm['kelompok'] ?: '-',
            (int)$rm['total_materi'],
            (int)$rm['materi_khatam'],
            $cap,
            $tgt,
            $pct,
        ];
    }
    ?>
    <!-- Filter Jenjang -->
    <div class="card card-clean p-3 mb-3 d-print-none">
        <form method="get" data-spa-filter class="row g-2 align-items-end">
            <input type="hidden" name="page" value="laporan">
            <input type="hidden" name="tab" value="materi">
            <div class="col-md-4">
                <label class="form-label small fw-semibold mb-1">Filter Jenjang</label>
                <select name="jenjang" class="form-select form-select-sm" onchange="this.form.requestSubmit ? this.form.requestSubmit() : this.form.dispatchEvent(new Event('submit',{cancelable:true,bubbles:true}))">
                    <?= PpgController::renderJenjangOptionsHtml($fJenjang, false, 'Semua Jenjang') ?>
                </select>
            </div>
        </form>
    </div>

    <!-- Ringkasan -->
    <div class="row g-3 mb-3">
        <div class="col-6 col-md-3">
            <div class="stat-card">
                <div class="small text-muted">Total Santri Aktif</div>
                <div class="fs-4 fw-bold text-dark"><?= $totSantri ?></div>
                <small class="text-muted" style="font-size: 11px;">Sesuai filter jenjang</small>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="stat-card" style="border-top-color: #16a34a;">
                <div class="small text-muted">Rata-rata Ketercapaian</div>
                <div class="fs-4 fw-bold text-success"><?= $avgCapaian ?>%</div>
                <small class="text-muted" style="font-size: 11px;">Akumulasi halaman</small>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="stat-card" style="border-top-color: #d4a017;">
                <div class="small text-muted">Total Materi Khatam</div>
                <div class="fs-4 fw-bold text-warning"><?= $totKhatam ?></div>
                <small class="text-muted" style="font-size: 11px;">Kitab selesai 100%</small>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="stat-card" style="border-top-color: #0369a1;">
                <div class="small text-muted">Halaman Dicapai</div>
                <div class="fs-4 fw-bold text-primary"><?= number_format($totHalCapai) ?></div>
                <small class="text-muted" style="font-size: 11px;">Target: <?= number_format($totHalTarget) ?> hal</small>
            </div>
        </div>
    </div>

    <!-- Tabel Ketercapaian Materi -->
    <div class="card card-clean p-3">
        <h6 class="fw-bold mb-3"><i class="fas fa-book-open text-success me-2"></i>2. Laporan Ketercapaian Materi Santri</h6>
        <?php if (empty($rekapMateri)): ?>
            <div class="text-center text-muted py-4 small">Belum ada data ketercapaian materi.</div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>No</th>
                            <th>Nama Santri</th>
                            <th>Jenjang &amp; Kelompok</th>
                            <th class="text-center">Materi</th>
                            <th class="text-center">Khatam</th>
                            <th class="text-center">Halaman</th>
                            <th style="width: 165px;">% Ketercapaian</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($rekapMateri as $idx => $rm):
                            $tgt = (int)$rm['total_target_halaman'];
                            $cap = (int)$rm['total_halaman_dicapai'];
                            $pct = $tgt > 0 ? round(($cap / $tgt) * 100, 1) : 0;
                            $barCls = $pct >= 80 ? 'bg-success' : ($pct >= 50 ? 'bg-info' : 'bg-warning');
                        ?>
                            <tr>
                                <td class="small text-muted"><?= $idx + 1 ?></td>
                                <td class="small fw-bold"><?= $ppg->escape($rm['nama_lengkap']) ?></td>
                                <td class="small">
                                    <span class="badge <?= PpgController::jenjangBadgeClass($rm['jenjang']) ?>" style="font-size: 10px;"><?= PpgController::jenjangLabel($rm['jenjang']) ?></span>
                                    <?php if (!empty($rm['kelompok'])): ?>
                                        <span class="text-muted ms-1" style="font-size: 11px;"><?= $ppg->escape($rm['kelompok']) ?></span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center small"><?= (int)$rm['total_materi'] ?></td>
                                <td class="text-center small fw-bold text-success"><?= (int)$rm['materi_khatam'] ?></td>
                                <td class="text-center small"><?= $cap ?> / <?= $tgt ?></td>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="progress flex-grow-1" style="height: 8px;">
                                            <div class="progress-bar <?= $barCls ?>" style="width: <?= min(100, $pct) ?>%"></div>
                                        </div>
                                        <span class="small fw-bold" style="min-width: 42px;"><?= $pct ?>%</span>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

<?php elseif ($lapTab === 'masalah'): ?>
    <?php
    $fStatus = trim($_GET['status'] ?? '');
    $fPrio = trim($_GET['prioritas'] ?? '');
    $fKat = trim($_GET['kategori'] ?? '');
    $bkList = $ppg->getBkCatatan($fStatus, $fPrio, $fKat, '');

    $cntTotal = count($bkList);
    $cntBaru = 0; $cntProses = 0; $cntSelesai = 0;
    foreach ($bkList as $b) {
        $stB = $b['status'] ?? '';
        if ($stB === 'baru') $cntBaru++;
        elseif ($stB === 'dipantau' || $stB === 'diproses') $cntProses++;
        elseif ($stB === 'selesai') $cntSelesai++;
    }

    $exportPayload['headers'] = ['No', 'Tanggal', 'Nama Santri', 'Jenjang', 'Kategori', 'Prioritas', 'Judul Masalah', 'Deskripsi', 'Tindak Lanjut / Balasan BK', 'Status', 'Dicatat Oleh'];
    foreach ($bkList as $idx => $b) {
        $prioVal = $b['tingkat_prioritas'] ?? 'sedang';
        $descVal = $b['deskripsi_masalah'] ?? '';
        $pelaporVal = $b['dicatat_oleh'] ?? '';
        $tl = trim(($b['tindak_lanjut'] ?? '') . (!empty($b['balasan_pengajar']) ? ' | Balasan Pengajar: ' . $b['balasan_pengajar'] : ''));
        $exportPayload['rows'][] = [
            $idx + 1,
            $b['tanggal'] ?? '-',
            $b['nama_lengkap'] ?? '-',
            PpgController::jenjangLabel($b['jenjang'] ?? ''),
            PpgController::bkKategoriLabel($b['kategori'] ?? ''),
            ucfirst($prioVal),
            $b['judul_masalah'] ?? '-',
            $descVal !== '' ? $descVal : '-',
            $tl !== '' ? $tl : '-',
            ucfirst($b['status'] ?? 'baru'),
            $pelaporVal !== '' ? $pelaporVal : '-',
        ];
    }
    ?>
    <!-- Filter Permasalahan -->
    <div class="card card-clean p-3 mb-3 d-print-none">
        <form method="get" data-spa-filter class="row g-2 align-items-end">
            <input type="hidden" name="page" value="laporan">
            <input type="hidden" name="tab" value="masalah">
            <div class="col-md-3">
                <label class="form-label small fw-semibold mb-1">Status</label>
                <select name="status" class="form-select form-select-sm" onchange="this.form.requestSubmit ? this.form.requestSubmit() : this.form.dispatchEvent(new Event('submit',{cancelable:true,bubbles:true}))">
                    <option value="">Semua Status</option>
                    <option value="baru" <?= $fStatus === 'baru' ? 'selected' : '' ?>>Baru</option>
                    <option value="dipantau" <?= $fStatus === 'dipantau' ? 'selected' : '' ?>>Dipantau</option>
                    <option value="selesai" <?= $fStatus === 'selesai' ? 'selected' : '' ?>>Selesai</option>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold mb-1">Prioritas</label>
                <select name="prioritas" class="form-select form-select-sm" onchange="this.form.requestSubmit ? this.form.requestSubmit() : this.form.dispatchEvent(new Event('submit',{cancelable:true,bubbles:true}))">
                    <option value="">Semua Prioritas</option>
                    <option value="tinggi" <?= $fPrio === 'tinggi' ? 'selected' : '' ?>>Tinggi</option>
                    <option value="sedang" <?= $fPrio === 'sedang' ? 'selected' : '' ?>>Sedang</option>
                    <option value="rendah" <?= $fPrio === 'rendah' ? 'selected' : '' ?>>Rendah</option>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-semibold mb-1">Kategori Masalah</label>
                <select name="kategori" class="form-select form-select-sm" onchange="this.form.requestSubmit ? this.form.requestSubmit() : this.form.dispatchEvent(new Event('submit',{cancelable:true,bubbles:true}))">
                    <option value="">Semua Kategori</option>
                    <option value="kehadiran" <?= $fKat === 'kehadiran' ? 'selected' : '' ?>>Kehadiran / Alfa</option>
                    <option value="sikap_akhlak" <?= $fKat === 'sikap_akhlak' ? 'selected' : '' ?>>Sikap &amp; Akhlak</option>
                    <option value="belajar_materi" <?= $fKat === 'belajar_materi' ? 'selected' : '' ?>>Belajar &amp; Materi</option>
                    <option value="keluarga" <?= $fKat === 'keluarga' ? 'selected' : '' ?>>Keluarga / Lingkungan</option>
                    <option value="sosial" <?= $fKat === 'sosial' ? 'selected' : '' ?>>Pergaulan / Sosial</option>
                    <option value="lainnya" <?= $fKat === 'lainnya' ? 'selected' : '' ?>>Lainnya</option>
                </select>
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn btn-sm btn-ppg w-100"><i class="fas fa-filter me-1"></i> Filter</button>
            </div>
        </form>
    </div>

    <!-- Ringkasan -->
    <div class="row g-3 mb-3">
        <div class="col-6 col-md-3">
            <div class="stat-card">
                <div class="small text-muted">Total Permasalahan</div>
                <div class="fs-4 fw-bold text-dark"><?= $cntTotal ?></div>
                <small class="text-muted" style="font-size: 11px;">Sesuai filter</small>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="stat-card" style="border-top-color: #dc2626;">
                <div class="small text-muted">Kasus Baru</div>
                <div class="fs-4 fw-bold text-danger"><?= $cntBaru ?></div>
                <small class="text-muted" style="font-size: 11px;">Belum ditangani</small>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="stat-card" style="border-top-color: #d97706;">
                <div class="small text-muted">Dipantau</div>
                <div class="fs-4 fw-bold text-warning"><?= $cntProses ?></div>
                <small class="text-muted" style="font-size: 11px;">Dalam pendampingan BK</small>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="stat-card" style="border-top-color: #16a34a;">
                <div class="small text-muted">Selesai</div>
                <div class="fs-4 fw-bold text-success"><?= $cntSelesai ?></div>
                <small class="text-muted" style="font-size: 11px;">Sudah tertangani</small>
            </div>
        </div>
    </div>

    <!-- Tabel Permasalahan -->
    <div class="card card-clean p-3">
        <h6 class="fw-bold mb-3"><i class="fas fa-triangle-exclamation text-danger me-2"></i>3. Laporan Permasalahan Santri (BK)</h6>
        <?php if (empty($bkList)): ?>
            <div class="text-center text-muted py-4 small">Tidak ada catatan permasalahan santri sesuai filter ini.</div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover align-top mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>No</th>
                            <th style="width: 110px;">Tanggal</th>
                            <th style="width: 170px;">Santri &amp; Jenjang</th>
                            <th>Permasalahan &amp; Uraian</th>
                            <th style="width: 220px;">Tindak Lanjut / Balasan BK</th>
                            <th style="width: 100px;">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($bkList as $idx => $b): ?>
                            <tr>
                                <td class="small text-muted"><?= $idx + 1 ?></td>
                                <td class="small"><?= $ppg->escape(date('d M Y', strtotime($b['tanggal']))) ?></td>
                                <td class="small">
                                    <div class="fw-bold"><?= $ppg->escape($b['nama_lengkap']) ?></div>
                                    <span class="badge <?= PpgController::jenjangBadgeClass($b['jenjang']) ?> mt-1" style="font-size: 10px;"><?= PpgController::jenjangLabel($b['jenjang']) ?></span>
                                </td>
                                <td class="small">
                                    <?php $prioRow = $b['tingkat_prioritas'] ?? 'sedang'; $descRow = $b['deskripsi_masalah'] ?? ''; ?>
                                    <div class="d-flex flex-wrap gap-1 mb-1">
                                        <span class="badge <?= PpgController::bkPrioritasBadge($prioRow) ?>" style="font-size: 10px;"><?= strtoupper($ppg->escape($prioRow)) ?></span>
                                        <span class="badge bg-light text-dark border fw-normal" style="font-size: 10px;"><?= $ppg->escape(PpgController::bkKategoriLabel($b['kategori'] ?? '')) ?></span>
                                    </div>
                                    <div class="fw-bold text-dark"><?= $ppg->escape($b['judul_masalah'] ?? '-') ?></div>
                                    <?php if ($descRow !== ''): ?>
                                        <div class="text-muted mt-1"><?= nl2br($ppg->escape($descRow)) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td class="small">
                                    <?php if (!empty($b['tindak_lanjut'])): ?>
                                        <div><?= nl2br($ppg->escape($b['tindak_lanjut'])) ?></div>
                                    <?php endif; ?>
                                    <?php if (!empty($b['balasan_pengajar'])): ?>
                                        <div class="mt-1 p-1 px-2 rounded bg-light border-start border-3 border-primary" style="font-size: 11px;">
                                            <strong>Balasan ke Pengajar:</strong> <?= nl2br($ppg->escape($b['balasan_pengajar'])) ?>
                                        </div>
                                    <?php endif; ?>
                                    <?php if (empty($b['tindak_lanjut']) && empty($b['balasan_pengajar'])): ?>
                                        <span class="text-muted fst-italic">Belum ada tindak lanjut</span>
                                    <?php endif; ?>
                                </td>
                                <td class="small">
                                    <span class="badge rounded-pill <?= PpgController::bkStatusBadge($b['status']) ?>"><?= ucfirst($ppg->escape($b['status'])) ?></span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

<?php elseif ($lapTab === 'eskul'): ?>
    <?php
    $fEskul = trim($_GET['eskul_nama'] ?? '');
    $fBulan = trim($_GET['bulan'] ?? '');
    if ($fBulan !== '' && !preg_match('/^\d{4}-\d{2}$/', $fBulan)) $fBulan = '';

    $eskulOptions = $ppg->getEskulList();
    $eskulRows = $ppg->getEskulLaporanAdmin($fEskul, $fBulan);

    $totKegiatan = count($eskulRows);
    $totPesertaEskul = 0;
    $jenisSet = [];
    foreach ($eskulRows as $er) {
        $totPesertaEskul += (int)($er['jumlah_peserta'] ?? 0);
        if (!empty($er['eskul_nama'])) $jenisSet[$er['eskul_nama']] = true;
    }
    $avgPesertaEskul = $totKegiatan > 0 ? round($totPesertaEskul / $totKegiatan, 1) : 0;

    $exportPayload['headers'] = ['No', 'Tanggal', 'Nama Ekstrakurikuler', 'Kelas / Kelompok', 'Tempat', 'Jumlah Peserta', 'Uraian Kegiatan', 'Hasil / Evaluasi', 'Pelapor / Pengajar'];
    foreach ($eskulRows as $idx => $er) {
        $exportPayload['rows'][] = [
            $idx + 1,
            $er['tanggal'] ?? '-',
            $er['eskul_nama'] ?? '-',
            $er['nama_kelas'] ?: 'Gabungan / Semua Kelas',
            $er['tempat'] ?: '-',
            (int)($er['jumlah_peserta'] ?? 0),
            $er['deskripsi'] ?? '-',
            $er['hasil_catatan'] ?: '-',
            $er['nama_pelapor'] ?: ($er['dicatat_oleh'] ?: '-'),
        ];
    }
    ?>
    <!-- Filter Eskul & Bulan -->
    <div class="card card-clean p-3 mb-3 d-print-none">
        <form method="get" data-spa-filter class="row g-2 align-items-end">
            <input type="hidden" name="page" value="laporan">
            <input type="hidden" name="tab" value="eskul">
            <div class="col-md-4">
                <label class="form-label small fw-semibold mb-1">Nama Ekstrakurikuler</label>
                <select name="eskul_nama" class="form-select form-select-sm" onchange="this.form.requestSubmit ? this.form.requestSubmit() : this.form.dispatchEvent(new Event('submit',{cancelable:true,bubbles:true}))">
                    <option value="">Semua Ekstrakurikuler</option>
                    <?php foreach ($eskulOptions as $eo): ?>
                        <option value="<?= $ppg->escape($eo) ?>" <?= $fEskul === $eo ? 'selected' : '' ?>><?= $ppg->escape($eo) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold mb-1">Bulan Kegiatan</label>
                <input type="month" name="bulan" class="form-control form-control-sm" value="<?= $ppg->escape($fBulan) ?>"
                       onchange="this.form.requestSubmit ? this.form.requestSubmit() : this.form.dispatchEvent(new Event('submit',{cancelable:true,bubbles:true}))">
            </div>
            <div class="col-md-5 d-flex gap-2">
                <button type="submit" class="btn btn-sm btn-ppg"><i class="fas fa-filter me-1"></i> Filter</button>
                <?php if ($fEskul !== '' || $fBulan !== ''): ?>
                    <a data-spa-link href="ppg_admin.php?page=laporan&tab=eskul" class="btn btn-sm btn-outline-secondary">Reset</a>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <!-- Ringkasan Ekstrakurikuler -->
    <div class="row g-3 mb-3">
        <div class="col-6 col-md-3">
            <div class="stat-card">
                <div class="small text-muted">Total Kegiatan</div>
                <div class="fs-4 fw-bold text-dark"><?= $totKegiatan ?></div>
                <small class="text-muted" style="font-size: 11px;">Laporan tercatat</small>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="stat-card" style="border-top-color: #d4a017;">
                <div class="small text-muted">Jenis Eskul Aktif</div>
                <div class="fs-4 fw-bold text-warning"><?= count($jenisSet) ?></div>
                <small class="text-muted" style="font-size: 11px;">Bidang minat &amp; bakat</small>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="stat-card" style="border-top-color: #16a34a;">
                <div class="small text-muted">Total Partisipasi</div>
                <div class="fs-4 fw-bold text-success"><?= number_format($totPesertaEskul) ?></div>
                <small class="text-muted" style="font-size: 11px;">Akumulasi peserta hadir</small>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="stat-card" style="border-top-color: #0369a1;">
                <div class="small text-muted">Rata-rata Peserta</div>
                <div class="fs-4 fw-bold text-primary"><?= $avgPesertaEskul ?></div>
                <small class="text-muted" style="font-size: 11px;">Peserta per pertemuan</small>
            </div>
        </div>
    </div>

    <!-- Tabel Laporan Kegiatan Ekstrakurikuler -->
    <div class="card card-clean p-3">
        <h6 class="fw-bold mb-3"><i class="fas fa-trophy text-warning me-2"></i>5. Laporan Kegiatan Ekstrakurikuler</h6>
        <?php if (empty($eskulRows)): ?>
            <div class="text-center text-muted py-4 small">Belum ada laporan kegiatan ekstrakurikuler sesuai filter ini.</div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover align-top mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>No</th>
                            <th style="width: 110px;">Tanggal</th>
                            <th style="width: 170px;">Ekstrakurikuler &amp; Kelas</th>
                            <th class="text-center" style="width: 85px;">Peserta</th>
                            <th>Uraian Kegiatan &amp; Evaluasi</th>
                            <th style="width: 145px;">Pelapor / Tempat</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($eskulRows as $idx => $er): ?>
                            <tr>
                                <td class="small text-muted"><?= $idx + 1 ?></td>
                                <td class="small"><?= $ppg->escape(date('d M Y', strtotime($er['tanggal']))) ?></td>
                                <td class="small">
                                    <div class="fw-bold text-dark"><?= $ppg->escape($er['eskul_nama']) ?></div>
                                    <span class="badge bg-success bg-opacity-10 text-success border border-success-subtle mt-1" style="font-size: 10px;">
                                        <?= $ppg->escape($er['nama_kelas'] ?: 'Gabungan / Semua Kelas') ?>
                                    </span>
                                </td>
                                <td class="text-center small fw-bold text-success"><?= (int)($er['jumlah_peserta'] ?? 0) ?></td>
                                <td class="small">
                                    <div class="text-dark" style="line-height: 1.45;"><?= nl2br($ppg->escape($er['deskripsi'] ?? '')) ?></div>
                                    <?php if (!empty($er['hasil_catatan'])): ?>
                                        <div class="text-muted mt-1 p-1 px-2 rounded bg-light border" style="font-size: 11.5px;">
                                            <strong>Catatan/Evaluasi:</strong> <?= nl2br($ppg->escape($er['hasil_catatan'])) ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td class="small">
                                    <div class="fw-semibold"><?= $ppg->escape($er['nama_pelapor'] ?: ($er['dicatat_oleh'] ?: '-')) ?></div>
                                    <?php if (!empty($er['tempat'])): ?>
                                        <div class="text-muted" style="font-size: 11px;"><i class="fas fa-location-dot me-1"></i><?= $ppg->escape($er['tempat']) ?></div>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot class="table-light fw-bold">
                        <tr>
                            <td colspan="3" class="small">TOTAL (<?= $totKegiatan ?> KEGIATAN)</td>
                            <td class="text-center small text-success"><?= number_format($totPesertaEskul) ?></td>
                            <td colspan="2" class="small text-muted">Rata-rata <?= $avgPesertaEskul ?> peserta / kegiatan</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        <?php endif; ?>
    </div>

<?php elseif ($lapTab === 'musyawaroh_ceklis'): ?>
    <?php
    $fPeriode = trim($_GET['periode'] ?? '');
    $fBulanMusy = trim($_GET['bulan'] ?? '');
    if ($fBulanMusy !== '' && !preg_match('/^\d{4}-\d{2}$/', $fBulanMusy)) $fBulanMusy = '';
    $fDone = trim($_GET['done'] ?? '');
    if (!in_array($fDone, ['', 'sudah', 'belum'], true)) $fDone = '';

    $bulanLaluYm = date('Y-m', strtotime('first day of last month'));
    $periodeList = $ppg->getMusyawarohPeriodeList();
    $ceklisRows = $ppg->getMusyawarohCeklisList($fPeriode, $fBulanMusy, $fDone);

    $totMusy = count($ceklisRows);
    $totSudah = 0;
    $totBelum = 0;
    foreach ($ceklisRows as $cr) {
        if ((int)($cr['is_dikerjakan'] ?? 0) === 1) $totSudah++;
        else $totBelum++;
    }
    $pctSudah = $totMusy > 0 ? round(($totSudah / $totMusy) * 100, 1) : 0;

    $exportPayload['headers'] = ['No', 'Status Pelaksanaan', 'Tanggal', 'Periode Musyawaroh', 'Pengusul', 'Judul & Keputusan Musyawaroh', 'Catatan Pelaksanaan', 'Dicentang Oleh', 'Waktu Selesai'];
    foreach ($ceklisRows as $idx => $cr) {
        $isDoneRow = (int)($cr['is_dikerjakan'] ?? 0) === 1;
        $exportPayload['rows'][] = [
            $idx + 1,
            $isDoneRow ? 'SUDAH DIKERJAKAN' : 'BELUM DIKERJAKAN',
            $cr['tanggal_usulan'] ?? '-',
            $cr['periode_musyawaroh'] ?: '-',
            $cr['pengusul_nama'] ?? '-',
            ($cr['judul_usulan'] ?? '-') . (!empty($cr['keputusan_musyawaroh']) ? ' | Keputusan: ' . $cr['keputusan_musyawaroh'] : ''),
            $cr['catatan_pelaksanaan'] ?: '-',
            $cr['dikerjakan_oleh'] ?: '-',
            !empty($cr['dikerjakan_at']) ? date('d/m/Y H:i', strtotime($cr['dikerjakan_at'])) : '-',
        ];
    }
    ?>
    <input type="hidden" id="ceklis_musy_csrf" value="<?= $ppg->escape($csrfToken) ?>">

    <!-- Filter Periode / Bulan Lalu / Status -->
    <div class="card card-clean p-3 mb-3 d-print-none">
        <form method="get" data-spa-filter class="row g-2 align-items-end">
            <input type="hidden" name="page" value="laporan">
            <input type="hidden" name="tab" value="musyawaroh_ceklis">
            <div class="col-md-3">
                <label class="form-label small fw-semibold mb-1">Periode Forum</label>
                <select name="periode" class="form-select form-select-sm" onchange="this.form.requestSubmit ? this.form.requestSubmit() : this.form.dispatchEvent(new Event('submit',{cancelable:true,bubbles:true}))">
                    <option value="">Semua Periode</option>
                    <?php foreach ($periodeList as $pl): ?>
                        <option value="<?= $ppg->escape($pl) ?>" <?= $fPeriode === $pl ? 'selected' : '' ?>><?= $ppg->escape($pl) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold mb-1">Bulan Usulan</label>
                <input type="month" name="bulan" class="form-control form-control-sm" value="<?= $ppg->escape($fBulanMusy) ?>"
                       onchange="this.form.requestSubmit ? this.form.requestSubmit() : this.form.dispatchEvent(new Event('submit',{cancelable:true,bubbles:true}))">
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold mb-1">Status Pelaksanaan</label>
                <select name="done" class="form-select form-select-sm" onchange="this.form.requestSubmit ? this.form.requestSubmit() : this.form.dispatchEvent(new Event('submit',{cancelable:true,bubbles:true}))">
                    <option value="">Semua</option>
                    <option value="belum" <?= $fDone === 'belum' ? 'selected' : '' ?>>Belum Dikerjakan</option>
                    <option value="sudah" <?= $fDone === 'sudah' ? 'selected' : '' ?>>Sudah Dikerjakan</option>
                </select>
            </div>
            <div class="col-md-3 d-flex flex-wrap gap-1">
                <a data-spa-link href="ppg_admin.php?page=laporan&tab=musyawaroh_ceklis&bulan=<?= urlencode($bulanLaluYm) ?>"
                   class="btn btn-sm <?= $fBulanMusy === $bulanLaluYm ? 'btn-success' : 'btn-outline-success' ?>">
                    <i class="fas fa-calendar-minus me-1"></i>Bulan Lalu
                </a>
                <?php if ($fPeriode !== '' || $fBulanMusy !== '' || $fDone !== ''): ?>
                    <a data-spa-link href="ppg_admin.php?page=laporan&tab=musyawaroh_ceklis" class="btn btn-sm btn-outline-secondary">Semua</a>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <!-- Ringkasan Progres Pelaksanaan -->
    <div class="row g-3 mb-3">
        <div class="col-6 col-md-3">
            <div class="stat-card">
                <div class="small text-muted">Total Poin Musyawaroh</div>
                <div class="fs-4 fw-bold text-dark" id="mc_tot_all"><?= $totMusy ?></div>
                <small class="text-muted" style="font-size: 11px;">Sesuai filter aktif</small>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="stat-card" style="border-top-color: #16a34a;">
                <div class="small text-muted">Sudah Dikerjakan</div>
                <div class="fs-4 fw-bold text-success" id="mc_tot_sudah"><?= $totSudah ?></div>
                <small class="text-muted" style="font-size: 11px;">Tercentang selesai</small>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="stat-card" style="border-top-color: #dc2626;">
                <div class="small text-muted">Belum Dikerjakan</div>
                <div class="fs-4 fw-bold text-danger" id="mc_tot_belum"><?= $totBelum ?></div>
                <small class="text-muted" style="font-size: 11px;">Perlu tindak lanjut</small>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="stat-card" style="border-top-color: #d4a017;">
                <div class="small text-muted">Progres Pelaksanaan</div>
                <div class="fs-4 fw-bold text-primary" id="mc_pct_label"><?= $pctSudah ?>%</div>
                <div class="progress mt-1" style="height: 6px;">
                    <div class="progress-bar bg-success" id="mc_pct_bar" style="width: <?= $pctSudah ?>%"></div>
                </div>
            </div>
        </div>
    </div>

    <!-- Tabel Ceklis Hasil Musyawaroh -->
    <div class="card card-clean p-3">
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
            <div>
                <h6 class="fw-bold mb-0"><i class="fas fa-list-check text-success me-2"></i>6. Ceklis Pelaksanaan Hasil Musyawaroh</h6>
                <small class="text-muted">Buat resume hasil musyawaroh bulan ini, lalu ceklis pelaksanaannya pada musyawaroh bulan berikutnya.</small>
            </div>
            <div class="d-flex flex-wrap gap-2 d-print-none">
                <button type="button" class="btn btn-sm btn-ppg" data-bs-toggle="modal" data-bs-target="#addResumeMusyawarohModal">
                    <i class="fas fa-plus me-1"></i> Tambah Resume Hasil Musyawaroh
                </button>
                <a data-spa-link href="ppg_admin.php?page=musyawaroh" class="btn btn-sm btn-outline-success">
                    <i class="fas fa-handshake me-1"></i> Usulan Pengajar
                </a>
            </div>
        </div>

        <?php if (empty($ceklisRows)): ?>
            <div class="text-center text-muted py-4 small">Belum ada poin musyawaroh sesuai filter ini.</div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover align-top mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="text-center" style="width: 64px;">Ceklis</th>
                            <th style="width: 155px;">Periode &amp; Pengusul</th>
                            <th>Pokok Bahasan &amp; Keputusan Musyawaroh</th>
                            <th style="width: 240px;">Catatan Pelaksanaan</th>
                            <th style="width: 145px;">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($ceklisRows as $cr):
                            $cid = (int)$cr['id'];
                            $isDoneRow = (int)($cr['is_dikerjakan'] ?? 0) === 1;
                        ?>
                            <tr id="mc_row_<?= $cid ?>" class="<?= $isDoneRow ? 'table-success bg-opacity-10' : '' ?>">
                                <td class="text-center pt-2">
                                    <input type="checkbox" class="form-check-input mc-checkbox d-print-none"
                                           id="mc_cb_<?= $cid ?>"
                                           data-id="<?= $cid ?>"
                                           style="width: 22px; height: 22px; cursor: pointer;"
                                           <?= $isDoneRow ? 'checked' : '' ?>
                                           onchange="toggleMusyawarohCeklis(<?= $cid ?>)">
                                    <span class="d-none d-print-inline fw-bold"><?= $isDoneRow ? '[✓]' : '[ ]' ?></span>
                                </td>
                                <td class="small">
                                    <div class="fw-bold text-dark"><?= $ppg->escape($cr['periode_musyawaroh'] ?: date('M Y', strtotime($cr['tanggal_usulan']))) ?></div>
                                    <div class="text-muted" style="font-size: 11px;"><?= $ppg->escape(date('d M Y', strtotime($cr['tanggal_usulan']))) ?></div>
                                    <div class="text-muted mt-1" style="font-size: 11px;">
                                        <i class="fas fa-user me-1"></i><?= $ppg->escape($cr['pengusul_nama'] ?? '-') ?>
                                    </div>
                                </td>
                                <td class="small">
                                    <div class="fw-bold <?= $isDoneRow ? 'text-decoration-line-through text-muted' : 'text-dark' ?>" id="mc_title_<?= $cid ?>">
                                        <?= $ppg->escape($cr['judul_usulan']) ?>
                                    </div>
                                    <?php if (!empty($cr['keputusan_musyawaroh'])): ?>
                                        <div class="mt-1 p-2 rounded bg-light border-start border-3 border-success" style="font-size: 11.5px;">
                                            <strong>Keputusan Forum:</strong> <?= nl2br($ppg->escape($cr['keputusan_musyawaroh'])) ?>
                                        </div>
                                    <?php else: ?>
                                        <div class="text-muted mt-1" style="font-size: 11.5px;"><?= nl2br($ppg->escape($cr['uraian_usulan'])) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td class="small">
                                    <div class="input-group input-group-sm d-print-none">
                                        <input type="text" class="form-control" id="mc_note_<?= $cid ?>"
                                               value="<?= $ppg->escape($cr['catatan_pelaksanaan'] ?? '') ?>"
                                               placeholder="Catatan progres / bukti pelaksanaan..."
                                               onkeydown="if(event.key==='Enter'){event.preventDefault();toggleMusyawarohCeklis(<?= $cid ?>);}">
                                        <button type="button" class="btn btn-outline-success" onclick="toggleMusyawarohCeklis(<?= $cid ?>)" title="Simpan catatan">
                                            <i class="fas fa-save"></i>
                                        </button>
                                    </div>
                                    <div class="d-none d-print-block"><?= $ppg->escape($cr['catatan_pelaksanaan'] ?: '-') ?></div>
                                </td>
                                <td class="small" id="mc_status_cell_<?= $cid ?>">
                                    <?php if ($isDoneRow): ?>
                                        <span class="badge bg-success rounded-pill"><i class="fas fa-check me-1"></i>Sudah Dikerjakan</span>
                                        <div class="text-muted mt-1" style="font-size: 10.5px;">
                                            <?= $ppg->escape($cr['dikerjakan_oleh'] ?: 'Admin') ?>
                                            <?= !empty($cr['dikerjakan_at']) ? '<br>' . $ppg->escape(date('d M Y H:i', strtotime($cr['dikerjakan_at']))) : '' ?>
                                        </div>
                                    <?php else: ?>
                                        <span class="badge bg-danger bg-opacity-10 text-danger border border-danger-subtle rounded-pill">Belum Dikerjakan</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

    <!-- Modal Tambah Resume / Poin Hasil Musyawaroh -->
    <?php
    $bulanIndoMap = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
    ];
    $defPeriodeResume = 'Musyawaroh ' . ($bulanIndoMap[(int)date('n')] ?? date('F')) . ' ' . date('Y');
    $katResumeList = PpgController::musyawarohKategoriList();
    ?>
    <div class="modal fade" id="addResumeMusyawarohModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <form method="post" data-spa-form class="modal-content">
                <input type="hidden" name="csrf_token" value="<?= $ppg->escape($csrfToken) ?>">
                <input type="hidden" name="return_bulan" value="<?= $ppg->escape($fBulanMusy) ?>">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-file-signature me-2"></i>Tambah Resume / Poin Hasil Musyawaroh</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-5">
                            <label class="form-label small fw-semibold">Tanggal Musyawaroh *</label>
                            <input type="date" name="tanggal_usulan" class="form-control" value="<?= date('Y-m-d') ?>" required>
                        </div>
                        <div class="col-md-7">
                            <label class="form-label small fw-semibold">Periode / Nama Forum *</label>
                            <input type="text" name="periode_musyawaroh" class="form-control" value="<?= $ppg->escape($defPeriodeResume) ?>" required placeholder="cth: Musyawaroh Januari 2027">
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold">Poin / Judul Hasil Musyawaroh *</label>
                            <input type="text" name="judul_usulan" class="form-control" required maxlength="180" placeholder="cth: Pengadaan buku Iqro & jadwal evaluasi hafalan santri">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Kategori</label>
                            <select name="kategori" class="form-select">
                                <?php foreach ($katResumeList as $kKode => $kLabel): ?>
                                    <option value="<?= $ppg->escape($kKode) ?>"><?= $ppg->escape($kLabel) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Prioritas</label>
                            <select name="prioritas" class="form-select">
                                <option value="sedang" selected>Sedang</option>
                                <option value="tinggi">Tinggi (Mendesak)</option>
                                <option value="rendah">Rendah</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Penanggung Jawab (PIC)</label>
                            <input type="text" name="penanggung_jawab" class="form-control" value="<?= $ppg->escape($currentUser['nama_lengkap'] ?? '') ?>" placeholder="Nama penanggung jawab">
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold">Resume / Keputusan yang Harus Dikerjakan *</label>
                            <textarea name="keputusan_musyawaroh" class="form-control" rows="3" required placeholder="Tuliskan detail kesepakatan forum yang akan dicek pelaksanaannya di bulan berikutnya..."></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" name="save_musyawaroh_resume" class="btn btn-ppg btn-sm px-3">
                        <i class="fas fa-save me-1"></i> Simpan ke Ceklis Musyawaroh
                    </button>
                </div>
            </form>
        </div>
    </div>

<?php elseif ($lapTab === 'cetak_lengkap'): ?>
    <?php
    $cetakMonths = isset($_GET['months']) ? (int)$_GET['months'] : 6;
    if (!in_array($cetakMonths, [6, 12], true)) $cetakMonths = 6;
    $cetakBulanEskul = trim($_GET['bulan_eskul'] ?? '');
    if ($cetakBulanEskul !== '' && !preg_match('/^\d{4}-\d{2}$/', $cetakBulanEskul)) $cetakBulanEskul = '';

    // 1. Data Jumlah Siswa per Jenjang
    $siswaJenjang = $ppg->getJumlahSiswaPerJenjang();
    $totJenL = 0; $totJenP = 0; $totJenAll = 0;
    foreach ($siswaJenjang as $sj) {
        $totJenL += (int)$sj['laki'];
        $totJenP += (int)$sj['perempuan'];
        $totJenAll += (int)$sj['total'];
    }

    // 2. Analisis Kehadiran per Bulan (Grafik Tren)
    $abLap = $ppg->getAnalisisKehadiranBulanan($cetakMonths);
    $abLapItems = $abLap['items'] ?? [];
    $abLapSum = $abLap['summary'] ?? [];

    // 3. Kegiatan Ekstrakurikuler
    $eskulCetak = $ppg->getEskulLaporanAdmin('', $cetakBulanEskul);
    $totEskulPeserta = 0;
    foreach ($eskulCetak as $ec) $totEskulPeserta += (int)($ec['jumlah_peserta'] ?? 0);

    // 4. AWS (Alert Warning System) — Prediksi Absensi Berbasis Machine Learning
    $awsLap = $ppg->getEwsAbsensiMlData(60);
    $awsLapItems = $awsLap['items'] ?? [];
    $awsLapSum = $awsLap['summary'] ?? ['khusus' => 0, 'waspada' => 0, 'aman' => 0];
    $awsLapModel = $awsLap['model'] ?? ['mode' => 'cold_start', 'sample_count' => 0, 'accuracy' => 0];

    // Siapkan export Excel (ringkasan utama)
    $exportPayload['headers'] = ['Bagian', 'Item / Nama', 'Detail 1', 'Detail 2', 'Detail 3', 'Keterangan / Rekomendasi'];
    foreach ($siswaJenjang as $sj) {
        $exportPayload['rows'][] = ['1. Siswa per Jenjang', $sj['label'], 'L: ' . $sj['laki'], 'P: ' . $sj['perempuan'], 'Total: ' . $sj['total'], '-'];
    }
    foreach ($abLapItems as $it) {
        $exportPayload['rows'][] = ['2. Kehadiran Bulanan', $it['label'], 'Hadir: ' . $it['hadir'], 'I/S/A: ' . $it['izin'] . '/' . $it['sakit'] . '/' . $it['alfa'], 'Kehadiran: ' . $it['persen_hadir'] . '%', 'Total: ' . $it['total']];
    }
    foreach ($eskulCetak as $ec) {
        $exportPayload['rows'][] = ['3. Ekstrakurikuler', $ec['eskul_nama'], $ec['tanggal'], 'Peserta: ' . (int)$ec['jumlah_peserta'], $ec['nama_kelas'] ?: 'Gabungan', $ec['deskripsi']];
    }
    foreach ($awsLapItems as $aw) {
        $exportPayload['rows'][] = ['4. AWS Machine Learning', $aw['nama_lengkap'] . ' (' . $aw['nama_kelas'] . ')', 'Risiko: ' . $aw['risk_score'] . '%', 'Kategori: ' . strtoupper($aw['kategori']), 'Kehadiran: ' . $aw['persen_hadir'] . '%', $aw['solusi'] ?? '-'];
    }
    ?>

    <!-- Filter & Tombol Cetak Cepat -->
    <div class="card card-clean p-3 mb-3 d-print-none">
        <form method="get" data-spa-filter class="row g-2 align-items-end">
            <input type="hidden" name="page" value="laporan">
            <input type="hidden" name="tab" value="cetak_lengkap">
            <div class="col-md-3">
                <label class="form-label small fw-semibold mb-1">Rentang Grafik Kehadiran</label>
                <select name="months" class="form-select form-select-sm" onchange="this.form.requestSubmit ? this.form.requestSubmit() : this.form.dispatchEvent(new Event('submit',{cancelable:true,bubbles:true}))">
                    <option value="6" <?= $cetakMonths === 6 ? 'selected' : '' ?>>6 Bulan Terakhir</option>
                    <option value="12" <?= $cetakMonths === 12 ? 'selected' : '' ?>>12 Bulan Terakhir</option>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold mb-1">Filter Bulan Ekstrakurikuler</label>
                <input type="month" name="bulan_eskul" class="form-control form-control-sm" value="<?= $ppg->escape($cetakBulanEskul) ?>"
                       onchange="this.form.requestSubmit ? this.form.requestSubmit() : this.form.dispatchEvent(new Event('submit',{cancelable:true,bubbles:true}))">
            </div>
            <div class="col-md-6 d-flex flex-wrap justify-content-md-end gap-2">
                <?php if ($cetakBulanEskul !== ''): ?>
                    <a data-spa-link href="ppg_admin.php?page=laporan&tab=cetak_lengkap&months=<?= $cetakMonths ?>" class="btn btn-sm btn-outline-secondary">Reset Bulan</a>
                <?php endif; ?>
                <button type="button" class="btn btn-sm btn-ppg fw-bold px-3" onclick="window.print()">
                    <i class="fas fa-print me-1"></i> Cetak Laporan Lengkap (F4)
                </button>
            </div>
        </form>
    </div>

    <!-- BAGIAN 1: GRAFIK JUMLAH SISWA PER JENJANG -->
    <div class="card card-clean p-3 p-md-4 mb-3">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <div>
                <h6 class="fw-bold mb-0"><i class="fas fa-chart-column text-success me-2"></i>1. Grafik Jumlah Siswa per Jenjang (Laki-laki &amp; Perempuan)</h6>
                <small class="text-muted">Distribusi santri aktif PPG berdasarkan jenjang pendidikan</small>
            </div>
            <div class="d-flex flex-wrap gap-1">
                <span class="badge" style="background: #0f4c3a; color: #fff;">Laki-laki: <?= $totJenL ?></span>
                <span class="badge" style="background: #d4a017; color: #1f2937;">Perempuan: <?= $totJenP ?></span>
                <span class="badge bg-dark">Total Aktif: <?= $totJenAll ?></span>
            </div>
        </div>

        <?php if (empty($siswaJenjang)): ?>
            <div class="text-center text-muted py-4 small">Belum ada data santri aktif.</div>
        <?php else: ?>
            <div class="position-relative mb-3" style="height: 250px;">
                <canvas id="lapCetakJenjangChart"></canvas>
                <script type="application/json" id="lapCetakJenjangData"><?= json_encode($siswaJenjang, JSON_UNESCAPED_UNICODE) ?></script>
            </div>
            <div class="table-responsive">
                <table class="table table-sm table-bordered align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Jenjang</th>
                            <th class="text-center">Laki-laki (L)</th>
                            <th class="text-center">Perempuan (P)</th>
                            <th class="text-center">Jumlah (L + P)</th>
                            <th class="text-center">Proporsi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($siswaJenjang as $sj):
                            $pPct = $totJenAll > 0 ? round(($sj['total'] / $totJenAll) * 100, 1) : 0;
                        ?>
                            <tr>
                                <td class="small fw-semibold"><?= $ppg->escape($sj['label']) ?></td>
                                <td class="text-center small"><?= (int)$sj['laki'] ?></td>
                                <td class="text-center small"><?= (int)$sj['perempuan'] ?></td>
                                <td class="text-center small fw-bold"><?= (int)$sj['total'] ?></td>
                                <td class="text-center small text-muted"><?= $pPct ?>%</td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot class="table-light fw-bold">
                        <tr>
                            <td class="small">TOTAL KESELURUHAN</td>
                            <td class="text-center small"><?= $totJenL ?></td>
                            <td class="text-center small"><?= $totJenP ?></td>
                            <td class="text-center small"><?= $totJenAll ?></td>
                            <td class="text-center small">100%</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        <?php endif; ?>
    </div>

    <!-- BAGIAN 2: ANALISIS KEHADIRAN PER BULAN (GRAFIK TREN) -->
    <div class="card card-clean p-3 p-md-4 mb-3">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <div>
                <h6 class="fw-bold mb-0"><i class="fas fa-chart-line text-success me-2"></i>2. Analisis Kehadiran per Bulan (Grafik Tren <?= $cetakMonths ?> Bulan)</h6>
                <small class="text-muted">Gabungan Presensi Harian &amp; Rekap Mingguan · Rata-rata: <strong><?= (float)($abLapSum['avg_persen_hadir'] ?? 0) ?>%</strong> · <?= $ppg->escape($abLapSum['trend_text'] ?? '-') ?></small>
            </div>
        </div>
        <div class="position-relative mb-3" style="height: 260px;">
            <canvas id="lapCetakBulananChart"></canvas>
            <script type="application/json" id="lapCetakBulananData"><?= json_encode($abLapItems, JSON_UNESCAPED_UNICODE) ?></script>
        </div>
        <div class="table-responsive">
            <table class="table table-sm table-bordered align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Bulan</th>
                        <th class="text-center text-success">Hadir</th>
                        <th class="text-center text-warning">Izin</th>
                        <th class="text-center text-info">Sakit</th>
                        <th class="text-center text-danger">Alfa</th>
                        <th class="text-center">Total Catatan</th>
                        <th class="text-center">% Kehadiran</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($abLapItems as $it): ?>
                        <tr>
                            <td class="small fw-semibold"><?= $ppg->escape($it['label']) ?></td>
                            <td class="text-center small"><?= (int)$it['hadir'] ?></td>
                            <td class="text-center small"><?= (int)$it['izin'] ?></td>
                            <td class="text-center small"><?= (int)$it['sakit'] ?></td>
                            <td class="text-center small <?= (int)$it['alfa'] > 0 ? 'text-danger fw-bold' : '' ?>"><?= (int)$it['alfa'] ?></td>
                            <td class="text-center small"><?= (int)$it['total'] ?></td>
                            <td class="text-center small fw-bold"><?= (float)$it['persen_hadir'] ?>%</td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- BAGIAN 3: KEGIATAN EKSTRAKURIKULER -->
    <div class="card card-clean p-3 p-md-4 mb-3">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <div>
                <h6 class="fw-bold mb-0"><i class="fas fa-trophy text-warning me-2"></i>3. Laporan Kegiatan Ekstrakurikuler</h6>
                <small class="text-muted">Total <?= count($eskulCetak) ?> kegiatan tercatat · Total partisipasi <?= number_format($totEskulPeserta) ?> peserta<?= $cetakBulanEskul !== '' ? ' · Bulan ' . $ppg->escape($cetakBulanEskul) : '' ?></small>
            </div>
        </div>
        <?php if (empty($eskulCetak)): ?>
            <div class="text-center text-muted py-3 small">Belum ada laporan kegiatan ekstrakurikuler pada periode ini.</div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-sm table-bordered align-top mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>No</th>
                            <th>Tanggal</th>
                            <th>Nama Ekstrakurikuler</th>
                            <th>Kelas / Tempat</th>
                            <th class="text-center">Peserta</th>
                            <th>Uraian &amp; Catatan</th>
                            <th>Pelapor</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($eskulCetak as $idx => $ec): ?>
                            <tr>
                                <td class="small"><?= $idx + 1 ?></td>
                                <td class="small text-nowrap"><?= $ppg->escape(date('d/m/Y', strtotime($ec['tanggal']))) ?></td>
                                <td class="small fw-bold"><?= $ppg->escape($ec['eskul_nama']) ?></td>
                                <td class="small"><?= $ppg->escape($ec['nama_kelas'] ?: 'Gabungan') ?><?= !empty($ec['tempat']) ? ' · ' . $ppg->escape($ec['tempat']) : '' ?></td>
                                <td class="text-center small fw-bold"><?= (int)($ec['jumlah_peserta'] ?? 0) ?></td>
                                <td class="small"><?= nl2br($ppg->escape($ec['deskripsi'] ?? '')) ?><?= !empty($ec['hasil_catatan']) ? '<br><em>Catatan: ' . $ppg->escape($ec['hasil_catatan']) . '</em>' : '' ?></td>
                                <td class="small"><?= $ppg->escape($ec['nama_pelapor'] ?: ($ec['dicatat_oleh'] ?: '-')) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

    <!-- BAGIAN 4: PREDIKSI ABSENSI BERBASIS MACHINE LEARNING (AWS) -->
    <div class="card card-clean p-3 p-md-4 mb-3">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <div>
                <h6 class="fw-bold mb-0"><i class="fas fa-brain text-danger me-2"></i>4. AWS (Alert Warning System) — Prediksi Absensi Berbasis Machine Learning</h6>
                <small class="text-muted">
                    Mode: <strong><?= ($awsLapModel['mode'] ?? '') === 'auto_learned' ? 'Auto-Learned Aktif' : 'Cold-Start' ?></strong>
                    · Akurasi: <strong><?= (float)($awsLapModel['accuracy'] ?? 0) ?>%</strong>
                    · Sampel: <strong><?= (int)($awsLapModel['sample_count'] ?? 0) ?></strong>
                </small>
            </div>
            <div class="d-flex flex-wrap gap-1">
                <span class="badge bg-danger">Khusus (BK): <?= (int)$awsLapSum['khusus'] ?></span>
                <span class="badge bg-warning text-dark">Waspada: <?= (int)$awsLapSum['waspada'] ?></span>
                <span class="badge bg-success">Aman: <?= (int)$awsLapSum['aman'] ?></span>
            </div>
        </div>
        <?php if (empty($awsLapItems)): ?>
            <div class="text-center text-muted py-3 small">Belum ada santri yang masuk pantauan AWS (Alert Warning System) Machine Learning.</div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-sm table-bordered align-top mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>No</th>
                            <th>Santri &amp; Kelas</th>
                            <th class="text-center">Sesi (H/I/S/A)</th>
                            <th class="text-center">Risiko</th>
                            <th class="text-center">Kategori</th>
                            <th>Analisis Pola &amp; Prediksi Solusi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($awsLapItems as $idx => $aw):
                            $katAw = $aw['kategori'] ?? 'aman';
                            $katBadge = $katAw === 'khusus' ? 'bg-danger' : ($katAw === 'waspada' ? 'bg-warning text-dark' : 'bg-success');
                        ?>
                            <tr>
                                <td class="small"><?= $idx + 1 ?></td>
                                <td class="small">
                                    <div class="fw-bold"><?= $ppg->escape($aw['nama_lengkap']) ?></div>
                                    <span class="text-muted" style="font-size: 11px;"><?= $ppg->escape($aw['nama_kelas']) ?> · <?= PpgController::jenjangLabel($aw['jenjang']) ?></span>
                                </td>
                                <td class="text-center small text-nowrap">
                                    <?= (int)$aw['hadir'] ?>/<?= (int)$aw['izin'] ?>/<?= (int)$aw['sakit'] ?>/<strong class="text-danger"><?= (int)$aw['alfa'] ?></strong>
                                    <div class="text-muted" style="font-size: 10px;"><?= (float)$aw['persen_hadir'] ?>% hadir</div>
                                </td>
                                <td class="text-center small fw-bold"><?= (float)$aw['risk_score'] ?>%</td>
                                <td class="text-center small">
                                    <span class="badge <?= $katBadge ?>"><?= strtoupper($ppg->escape($katAw)) ?></span>
                                </td>
                                <td class="small">
                                    <div><strong>Pola:</strong> <?= $ppg->escape($aw['alasan'] ?? '-') ?></div>
                                    <?php if (!empty($aw['solusi'])): ?>
                                        <div class="text-success mt-1"><strong>Solusi:</strong> <?= $ppg->escape($aw['solusi']) ?></div>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

<?php else: ?>
    <?php
    // Tab 4: Laporan Kondisi Jumlah Siswa per Kelas (L + P)
    $statsDash = $ppg->getDashboardStats();
    $kelasSiswa = $ppg->getRekapKehadiranPerKelas(0);
    $totL = 0; $totP = 0; $totAll = 0;
    foreach ($kelasSiswa as $ks) {
        $l = (int)($ks['jumlah_laki'] ?? 0);
        $p = (int)($ks['jumlah_perempuan'] ?? 0);
        $totL += $l;
        $totP += $p;
        $totAll += ($l + $p);
    }
    $pctL = $totAll > 0 ? round(($totL / $totAll) * 100, 1) : 0;
    $pctP = $totAll > 0 ? round(($totP / $totAll) * 100, 1) : 0;
    $totalAktifDb = (int)($statsDash['total_peserta_aktif'] ?? 0);

    $exportPayload['headers'] = ['No', 'Nama Kelas', 'Jenjang', 'Pengajar', 'Jadwal', 'Laki-laki (L)', 'Perempuan (P)', 'Jumlah (L + P)', '% Laki-laki', '% Perempuan'];
    foreach ($kelasSiswa as $idx => $ks) {
        $l = (int)($ks['jumlah_laki'] ?? 0);
        $p = (int)($ks['jumlah_perempuan'] ?? 0);
        $tot = $l + $p;
        $pl = $tot > 0 ? round(($l / $tot) * 100, 1) : 0;
        $pp = $tot > 0 ? round(($p / $tot) * 100, 1) : 0;
        $exportPayload['rows'][] = [
            $idx + 1,
            $ks['nama_kelas'],
            PpgController::jenjangLabel($ks['jenjang']),
            $ks['nama_pengajar'] ?: 'Belum diatur',
            trim(($ks['hari'] ?: '-') . ' ' . substr($ks['jam_mulai'] ?? '00:00', 0, 5) . '-' . substr($ks['jam_selesai'] ?? '00:00', 0, 5)),
            $l,
            $p,
            $tot,
            $pl,
            $pp,
        ];
    }
    ?>
    <!-- Ringkasan Jumlah Siswa L + P -->
    <div class="row g-3 mb-3">
        <div class="col-6 col-md-3">
            <div class="stat-card">
                <div class="small text-muted">Total Ter-enroll (L + P)</div>
                <div class="fs-4 fw-bold text-dark"><?= $totAll ?></div>
                <small class="text-muted" style="font-size: 11px;">Total aktif DB: <?= $totalAktifDb ?> murid</small>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="stat-card" style="border-top-color: #0f4c3a;">
                <div class="small text-muted">Laki-laki (L)</div>
                <div class="fs-4 fw-bold" style="color: #0f4c3a;"><?= $totL ?></div>
                <small class="text-muted" style="font-size: 11px;"><?= $pctL ?>% dari total kelas</small>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="stat-card" style="border-top-color: #d4a017;">
                <div class="small text-muted">Perempuan (P)</div>
                <div class="fs-4 fw-bold" style="color: #b45309;"><?= $totP ?></div>
                <small class="text-muted" style="font-size: 11px;"><?= $pctP ?>% dari total kelas</small>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="stat-card" style="border-top-color: #0369a1;">
                <div class="small text-muted">Jumlah Kelas Aktif</div>
                <div class="fs-4 fw-bold text-primary"><?= count($kelasSiswa) ?></div>
                <small class="text-muted" style="font-size: 11px;">PAUD s.d. Pra Nikah</small>
            </div>
        </div>
    </div>

    <!-- Tabel Kondisi Jumlah Siswa per Kelas (L + P) -->
    <div class="card card-clean p-3">
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
            <h6 class="fw-bold mb-0"><i class="fas fa-users text-success me-2"></i>4. Laporan Kondisi Jumlah Siswa per Kelas (L + P)</h6>
            <div class="d-flex gap-2 small">
                <span><span class="d-inline-block rounded-1 me-1" style="width:10px;height:10px;background:#0f4c3a;"></span>Laki-laki (L)</span>
                <span><span class="d-inline-block rounded-1 me-1" style="width:10px;height:10px;background:#d4a017;"></span>Perempuan (P)</span>
            </div>
        </div>
        <?php if (empty($kelasSiswa)): ?>
            <div class="text-center text-muted py-4 small">Belum ada kelas PPG yang diatur.</div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>No</th>
                            <th>Nama Kelas &amp; Jenjang</th>
                            <th>Pengajar &amp; Jadwal</th>
                            <th class="text-center">Laki-laki (L)</th>
                            <th class="text-center">Perempuan (P)</th>
                            <th class="text-center">Jumlah (L + P)</th>
                            <th style="width: 170px;">Proporsi L / P</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($kelasSiswa as $idx => $ks):
                            $l = (int)($ks['jumlah_laki'] ?? 0);
                            $p = (int)($ks['jumlah_perempuan'] ?? 0);
                            $tot = $l + $p;
                            $pl = $tot > 0 ? round(($l / $tot) * 100, 1) : 0;
                            $pp = $tot > 0 ? round(($p / $tot) * 100, 1) : 0;
                        ?>
                            <tr>
                                <td class="small text-muted"><?= $idx + 1 ?></td>
                                <td class="small">
                                    <div class="fw-bold"><?= $ppg->escape($ks['nama_kelas']) ?></div>
                                    <span class="badge <?= PpgController::jenjangBadgeClass($ks['jenjang']) ?>" style="font-size: 10px;"><?= PpgController::jenjangLabel($ks['jenjang']) ?></span>
                                </td>
                                <td class="small">
                                    <div class="fw-semibold"><?= $ppg->escape($ks['nama_pengajar'] ?: 'Belum diatur') ?></div>
                                    <span class="text-muted" style="font-size: 11px;"><?= $ppg->escape($ks['hari'] ?: '-') ?>, <?= substr($ks['jam_mulai'] ?? '00:00', 0, 5) ?>–<?= substr($ks['jam_selesai'] ?? '00:00', 0, 5) ?></span>
                                </td>
                                <td class="text-center small fw-bold" style="color: #0f4c3a;"><?= $l ?></td>
                                <td class="text-center small fw-bold" style="color: #b45309;"><?= $p ?></td>
                                <td class="text-center small fw-bold text-dark"><?= $tot ?></td>
                                <td>
                                    <?php if ($tot > 0): ?>
                                        <div class="progress" style="height: 10px;">
                                            <div class="progress-bar" style="width: <?= $pl ?>%; background: #0f4c3a;" title="Laki-laki: <?= $pl ?>%"></div>
                                            <div class="progress-bar" style="width: <?= $pp ?>%; background: #d4a017;" title="Perempuan: <?= $pp ?>%"></div>
                                        </div>
                                        <div class="d-flex justify-content-between text-muted mt-1" style="font-size: 10px;">
                                            <span>L: <?= $pl ?>%</span>
                                            <span>P: <?= $pp ?>%</span>
                                        </div>
                                    <?php else: ?>
                                        <span class="text-muted small">0 murid</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot class="table-light fw-bold">
                        <tr>
                            <td colspan="3" class="small">TOTAL KESELURUHAN</td>
                            <td class="text-center small" style="color: #0f4c3a;"><?= $totL ?></td>
                            <td class="text-center small" style="color: #b45309;"><?= $totP ?></td>
                            <td class="text-center small"><?= $totAll ?></td>
                            <td class="small">L: <?= $pctL ?>% · P: <?= $pctP ?>%</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        <?php endif; ?>
    </div>
<?php endif; ?>

<!-- Blok Tanda Tangan Cetak Resmi F4 -->
<div class="d-none d-print-flex justify-content-between mt-4 pt-3" style="font-size: 11px;">
    <div class="text-center" style="width: 38%;">
        <div>Mengetahui,</div>
        <div class="fw-bold mb-5">Ketua PPG Pondok Pesantren Auliya</div>
        <div class="border-top border-dark pt-1">( ........................................... )</div>
    </div>
    <div class="text-center" style="width: 38%;">
        <div>Admin PPG,</div>
        <div class="fw-bold mb-5"><?= $ppg->escape($currentUser['nama_lengkap'] ?? 'Admin PPG') ?></div>
        <div class="border-top border-dark pt-1">( ........................................... )</div>
    </div>
</div>

<!-- Data JSON untuk Export Excel -->
<script type="application/json" id="laporanExportData"><?= json_encode($exportPayload, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
