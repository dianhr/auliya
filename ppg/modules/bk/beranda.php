<?php
// Modul BK: Beranda Bimbingan Konseling PPG
$bkBulan = date('Y-m');
$waTanggal = $_GET['wa_tanggal'] ?? date('Y-m-d');
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $waTanggal)) $waTanggal = date('Y-m-d');
$waStatus = $_GET['wa_status'] ?? '';
if (!in_array($waStatus, ['', 'alfa', 'izin', 'sakit'], true)) $waStatus = '';
$waQueueList = $ppg->getAbsensiTidakHadirByDate($waTanggal, $waStatus);

$bkStats = $ppg->getBkStats($bkBulan);
$ewsData = $ppg->getEwsAbsensiMlData(60);
$ewsItems = $ewsData['items'] ?? [];
$ewsSummary = $ewsData['summary'] ?? ['khusus' => 0, 'waspada' => 0, 'aman' => 0, 'synced_bk' => 0];
$ewsModel = $ewsData['model'] ?? ['mode' => 'cold_start', 'sample_count' => 0, 'positive_count' => 0, 'accuracy' => 0, 'last_trained_at' => null];
$ewsKhususList = array_values(array_filter($ewsItems, function($it) {
    return ($it['kategori_ews'] ?? '') === 'khusus';
}));

$semuaCatatan = $ppg->getBkCatatan('', '', '', '');
$catatanAktif = array_values(array_filter($semuaCatatan, function($c) {
    return in_array($c['status'] ?? '', ['baru', 'dipantau'], true);
}));
$catatanTerbaru = array_slice($catatanAktif, 0, 6);
$pesertaBkList = $ppg->getPeserta('', 'aktif', '');

// Hitung sebaran per kategori masalah
$kategoriCounts = [
    'kehadiran' => 0,
    'sikap_akhlak' => 0,
    'belajar_materi' => 0,
    'keluarga' => 0,
    'sosial' => 0,
    'lainnya' => 0,
];
foreach ($semuaCatatan as $ct) {
    $kat = $ct['kategori'] ?? 'lainnya';
    if (isset($kategoriCounts[$kat])) {
        $kategoriCounts[$kat]++;
    } else {
        $kategoriCounts['lainnya']++;
    }
}
$totalCatatanAll = max(1, count($semuaCatatan));
$returnPage = 'beranda';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
    <div>
        <h4 class="fw-bold mb-1"><i class="fas fa-house-medical text-danger me-2"></i>Beranda Portal BK PPG</h4>
        <p class="text-muted small mb-0">Ringkasan pembinaan santri, Alert Warning System (AWS) Machine Learning kehadiran, dan laporan terbaru dari pengajar.</p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <button type="button" class="btn btn-outline-success btn-sm" data-bs-toggle="modal" data-bs-target="#waTemplateModal">
            <i class="fab fa-whatsapp me-1"></i> Edit Template WA
        </button>
        <button class="btn btn-ppg btn-sm" data-bs-toggle="modal" data-bs-target="#bkModal" onclick="resetBkForm()">
            <i class="fas fa-plus me-1"></i> Input Masalah BK
        </button>
        <a data-spa-link href="ppg_bk.php?page=kehadiran" class="btn btn-outline-danger btn-sm">
            <i class="fas fa-user-clock me-1"></i> Cek Kehadiran
        </a>
    </div>
</div>

<?php if ((int)$ewsSummary['synced_bk'] > 0): ?>
    <div class="alert alert-danger d-flex flex-wrap justify-content-between align-items-center gap-2 py-2 small mb-3">
        <div>
            <i class="fas fa-robot me-1"></i>
            <strong>Sinkronisasi AWS Machine Learning:</strong> <?= (int)$ewsSummary['synced_bk'] ?> santri baru terdeteksi masuk <strong>Kategori Khusus</strong> dan otomatis ditambahkan ke daftar catatan BK.
        </div>
        <a data-spa-link href="ppg_bk.php?page=masalah&status=baru" class="btn btn-sm btn-danger fw-semibold">Tindak Lanjuti</a>
    </div>
<?php endif; ?>

<!-- 4 Stat Cards Utama BK -->
<div class="row g-2 g-md-3 mb-4">
    <div class="col-6 col-xl-3">
        <div class="card stat-card p-3">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <div class="text-muted small">Masalah Baru</div>
                    <div class="fs-3 fw-bold text-danger"><?= (int)$bkStats['baru'] ?></div>
                    <small class="text-muted">Segera ditangani</small>
                </div>
                <div class="stat-icon bg-danger bg-opacity-10 text-danger"><i class="fas fa-circle-exclamation"></i></div>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card stat-card p-3">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <div class="text-muted small">Sedang Dipantau</div>
                    <div class="fs-3 fw-bold text-warning"><?= (int)$bkStats['dipantau'] ?></div>
                    <small class="text-muted">Dalam pembinaan</small>
                </div>
                <div class="stat-icon bg-warning bg-opacity-10 text-warning"><i class="fas fa-eye"></i></div>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card stat-card p-3">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <div class="text-muted small">AWS Machine Learning</div>
                    <div class="fs-3 fw-bold text-danger"><?= (int)$ewsSummary['khusus'] ?></div>
                    <small class="text-muted">Waspada: <?= (int)$ewsSummary['waspada'] ?> santri</small>
                </div>
                <div class="stat-icon bg-danger bg-opacity-10 text-danger"><i class="fas fa-brain"></i></div>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card stat-card p-3">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <div class="text-muted small">Selesai Dibina</div>
                    <div class="fs-3 fw-bold text-success"><?= (int)$bkStats['selesai'] ?></div>
                    <small class="text-muted">Total kasus: <?= count($semuaCatatan) ?></small>
                </div>
                <div class="stat-icon bg-success bg-opacity-10 text-success"><i class="fas fa-check-circle"></i></div>
            </div>
        </div>
    </div>
</div>

<!-- CARD 0: Antrean Notifikasi WA Orang Tua (Otomatis dari Absensi Izin / Sakit / Alfa) -->
<div class="card card-clean p-3 p-md-4 mb-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h6 class="fw-bold mb-0">
                <i class="fab fa-whatsapp text-success me-2"></i>Notifikasi WA Orang Tua — Santri Tidak Hadir (Izin / Sakit / Alfa)
            </h6>
            <small class="text-muted">Otomatis masuk dari presensi pengajar. Klik <strong>Kirim WA</strong> untuk langsung menghubungi orang tua dengan pesan siap kirim.</small>
        </div>
        <form method="get" data-spa-filter class="d-flex flex-wrap align-items-center gap-2">
            <input type="hidden" name="page" value="beranda">
            <input type="date" name="wa_tanggal" class="form-control form-control-sm" style="width: auto;" value="<?= $ppg->escape($waTanggal) ?>" onchange="this.form.requestSubmit ? this.form.requestSubmit() : this.form.dispatchEvent(new Event('submit',{cancelable:true,bubbles:true}))">
            <select name="wa_status" class="form-select form-select-sm" style="width: auto;" onchange="this.form.requestSubmit ? this.form.requestSubmit() : this.form.dispatchEvent(new Event('submit',{cancelable:true,bubbles:true}))">
                <option value="" <?= $waStatus === '' ? 'selected' : '' ?>>Semua (<?= count($waQueueList) ?>)</option>
                <option value="alfa" <?= $waStatus === 'alfa' ? 'selected' : '' ?>>Alfa saja</option>
                <option value="izin" <?= $waStatus === 'izin' ? 'selected' : '' ?>>Izin saja</option>
                <option value="sakit" <?= $waStatus === 'sakit' ? 'selected' : '' ?>>Sakit saja</option>
            </select>
        </form>
    </div>

    <?php if (empty($waQueueList)): ?>
        <div class="alert alert-light border small text-muted text-center mb-0 py-3">
            <i class="fas fa-check-circle text-success me-1"></i>
            Tidak ada santri berstatus <strong>Izin / Sakit / Alfa</strong> pada tanggal <strong><?= $ppg->escape(date('d M Y', strtotime($waTanggal))) ?></strong>.
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-sm table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Santri &amp; Kelas</th>
                        <th class="text-center">Status</th>
                        <th>Orang Tua &amp; No. WA</th>
                        <th>Catatan Pengajar</th>
                        <th class="text-end">Kirim Notifikasi WA</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($waQueueList as $wq):
                        $st = $wq['status_kehadiran'];
                        $stLabel = strtoupper($st);
                        $stBadge = $st === 'alfa' ? 'bg-danger' : ($st === 'sakit' ? 'bg-warning text-dark' : 'bg-info text-dark');
                        $rawHp = preg_replace('/[^0-9]/', '', (string)($wq['no_hp_orangtua'] ?? ''));
                        if (strpos($rawHp, '0') === 0) $rawHp = '62' . substr($rawHp, 1);
                        $tglIndo = date('d M Y', strtotime($wq['tanggal']));
                        $ortuNama = !empty($wq['nama_orangtua']) ? $wq['nama_orangtua'] : 'Wali Santri';
                        $catNote = !empty($wq['catatan']) ? "\nCatatan pengajar: " . $wq['catatan'] : '';
                        $saran = $st === 'sakit'
                            ? "Semoga Allah SWT segera mengangkat penyakitnya dan memberikan kesembuhan agar ananda dapat kembali mengaji bersama teman-temannya."
                            : ($st === 'izin'
                                ? "Alhamdulillah Jazakallahu khoiro atas konfirmasinya. Semoga segala urusan keluarga senantiasa dimudahkan Allah SWT."
                                : "Mohon kiranya Bapak/Ibu berkenan mengonfirmasi kendala kehadiran ananda agar kami dapat membantu pendampingan serta menyusulkan materi yang tertinggal.");
                        $waText = $ppg->renderWaTemplate('wa_tpl_harian', [
                            'nama_ortu' => $ortuNama,
                            'nama_santri' => $wq['nama_lengkap'],
                            'kelas' => $wq['nama_kelas'],
                            'tanggal' => $tglIndo,
                            'status' => $stLabel,
                            'catatan' => $catNote,
                            'saran' => $saran,
                        ]);
                        $waKey = $wq['tanggal'] . '_' . (int)$wq['peserta_id'];
                    ?>
                        <tr>
                            <td class="small">
                                <div class="fw-semibold"><?= $ppg->escape($wq['nama_lengkap']) ?></div>
                                <div class="text-muted" style="font-size: 11px;">
                                    <?= $ppg->escape($wq['nama_kelas']) ?> · <?= PpgController::jenjangLabel($wq['jenjang']) ?>
                                </div>
                            </td>
                            <td class="text-center">
                                <span class="badge <?= $stBadge ?>"><?= ucfirst($ppg->escape($st)) ?></span>
                            </td>
                            <td class="small">
                                <div><?= $ppg->escape($wq['nama_orangtua'] ?: '-') ?></div>
                                <div class="text-muted" style="font-size: 11px;"><?= $ppg->escape($wq['no_hp_orangtua'] ?: 'Belum diisi') ?></div>
                            </td>
                            <td class="small text-muted"><?= $ppg->escape($wq['catatan'] ?: '-') ?></td>
                            <td class="text-end text-nowrap">
                                <?php if ($rawHp !== ''): ?>
                                    <a href="https://wa.me/<?= $ppg->escape($rawHp) ?>?text=<?= urlencode($waText) ?>"
                                       target="_blank" rel="noopener"
                                       class="btn btn-sm btn-success py-1 px-2 bk-wa-send-btn"
                                       data-wa-key="<?= $ppg->escape($waKey) ?>"
                                       onclick="markBkWaSent('<?= $ppg->escape($waKey) ?>', this)">
                                        <i class="fab fa-whatsapp me-1"></i><span>Kirim WA</span>
                                    </a>
                                <?php else: ?>
                                    <span class="badge bg-light text-muted border fw-normal" style="font-size: 11px;">No. HP belum diisi</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<!-- CARD 1: AWS ML — Santri Kategori Khusus Kehadiran -->
<div class="card card-clean p-3 p-md-4 mb-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h6 class="fw-bold mb-0 d-flex flex-wrap align-items-center gap-2">
                <span><i class="fas fa-brain text-danger me-2"></i>AWS (Alert Warning System) Machine Learning — Kategori Khusus Kehadiran</span>
                <a href="ppg_aws_ml_docs.html" target="_blank" class="btn btn-sm btn-outline-success py-0 px-2 rounded-pill fw-semibold" style="font-size: 11px;">
                    <i class="fas fa-book-open me-1"></i>Deskripsi Lengkap
                </a>
            </h6>
            <small class="text-muted">Santri dengan prediksi risiko absensi tinggi (otomatis terhubung dari analisis Machine Learning absensi 60 hari terakhir)</small>
        </div>
        <a data-spa-link href="ppg_bk.php?page=kehadiran" class="btn btn-sm btn-outline-danger">
            Lihat Semua Kehadiran <i class="fas fa-arrow-right ms-1"></i>
        </a>
    </div>

    <!-- Status & Deskripsi Metode EWS ML di Beranda BK -->
    <?php $isAutoLearnedBk = ($ewsModel['mode'] ?? '') === 'auto_learned'; ?>
    <div class="p-2 px-3 mb-3 rounded-3 border d-flex flex-wrap justify-content-between align-items-center gap-2 small" style="background: #f8faf9;">
        <div class="d-flex flex-wrap align-items-center gap-2">
            <?php if ($isAutoLearnedBk): ?>
                <span class="badge bg-success"><i class="fas fa-robot me-1"></i>Auto-Learned Aktif</span>
            <?php else: ?>
                <span class="badge bg-warning text-dark"><i class="fas fa-seedling me-1"></i>Cold-Start (Menunggu ≥12 sampel)</span>
            <?php endif; ?>
            <span class="text-muted">
                Sampel latih: <strong class="text-dark"><?= (int)($ewsModel['sample_count'] ?? 0) ?></strong> ·
                Akurasi model: <strong class="text-success"><?= (float)($ewsModel['accuracy'] ?? 0) ?>%</strong>
                <?php if (!empty($ewsModel['last_trained_at'])): ?>
                    · Update: <strong class="text-dark"><?= $ppg->escape(date('d M H:i', strtotime($ewsModel['last_trained_at']))) ?></strong>
                <?php endif; ?>
            </span>
        </div>
        <span class="text-muted" style="font-size: 11px;"><i class="far fa-clock text-success me-1"></i>Auto-latih: <strong>Minggu 21:00 WIB</strong><?= !empty($ewsModel['next_scheduled_at']) ? ' (' . $ppg->escape($ewsModel['next_scheduled_at']) . ')' : '' ?></span>
    </div>

    <div class="mb-3" id="ewsMethodBk">
        <div class="p-3 rounded-3 border small" style="background: #f6f8f6; border-color: rgba(15, 76, 58, 0.2) !important;">
            <div class="fw-bold text-success mb-2"><i class="fas fa-microchip me-1"></i>Deskripsi Metode AWS (Alert Warning System) Machine Learning</div>
            <div class="row g-3">
                <div class="col-md-6">
                    <div class="fw-semibold mb-1">1. Algoritma &amp; Pembelajaran Mandiri</div>
                    <ul class="mb-2 ps-3 text-muted">
                        <li><strong>Model:</strong> <em>Logistic Regression (Sigmoid)</em> dengan <em>Batch Gradient Descent</em> (250 epoch) + <em>L2 Regularization</em>.</li>
                        <li><strong>Sumber Belajar:</strong> Riwayat absensi kronologis (<em>Temporal Sliding Window</em>) serta umpan balik kasus kehadiran nyata yang ditangani di Portal BK (bobot 2×).</li>
                        <li><strong>Auto-Update Mingguan:</strong> Bobot model diperbarui otomatis setiap <strong>hari Minggu malam pukul 21:00 WIB</strong> (otomatis &amp; mendukung Cron Job <code>ppg_cron_ml.php</code>), beralih dari <em>Cold-Start</em> ke <em>Auto-Learned</em> saat sampel ≥ 12.</li>
                    </ul>
                </div>
                <div class="col-md-6">
                    <div class="fw-semibold mb-1">2. Fitur, Bobot Aktif &amp; Kriteria Masuk BK</div>
                    <div class="d-flex flex-wrap gap-1 mb-2">
                        <span class="badge bg-white text-dark border fw-normal">Rasio Alfa: <strong><?= number_format((float)($ewsModel['w_alfa_rate'] ?? 3.8), 2) ?></strong></span>
                        <span class="badge bg-white text-dark border fw-normal">Rasio Absen: <strong><?= number_format((float)($ewsModel['w_absent_rate'] ?? 2.0), 2) ?></strong></span>
                        <span class="badge bg-white text-dark border fw-normal">Alfa Beruntun: <strong><?= number_format((float)($ewsModel['w_alfa_streak'] ?? 3.4), 2) ?></strong></span>
                        <span class="badge bg-white text-dark border fw-normal">Absen Beruntun: <strong><?= number_format((float)($ewsModel['w_absent_streak'] ?? 1.4), 2) ?></strong></span>
                        <span class="badge bg-white text-dark border fw-normal">Penurunan Tren: <strong><?= number_format((float)($ewsModel['w_trend_drop'] ?? 1.6), 2) ?></strong></span>
                        <span class="badge bg-white text-dark border fw-normal">Bias: <strong><?= number_format((float)($ewsModel['bias'] ?? -2.2), 2) ?></strong></span>
                    </div>
                    <ul class="mb-0 ps-3 text-muted">
                        <li><strong class="text-danger">Kategori Khusus (Otomatis Masuk BK):</strong> Skor risiko Machine Learning ≥ 65%, atau ≥ 2× alfa berturut-turut, atau ≥ 3× alfa dalam 60 hari.</li>
                        <li><strong class="text-warning-emphasis">Waspada:</strong> Skor risiko 40%–64% (dipantau di Beranda Admin).</li>
                        <li><strong class="text-success">Aman:</strong> Skor risiko &lt; 40%.</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>

    <?php if (empty($ewsKhususList)): ?>
        <div class="alert alert-success border-0 bg-success bg-opacity-10 text-success small mb-0 py-3 text-center">
            <i class="fas fa-shield-check fa-lg mb-1 d-block"></i>
            Tidak ada santri yang masuk <strong>Kategori Khusus</strong> pada analisis AWS Machine Learning saat ini.
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-sm table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Santri &amp; Kelas</th>
                        <th class="text-center">H / I / S / A</th>
                        <th style="min-width: 110px;">Skor Risiko Machine Learning</th>
                        <th>Analisis Pola</th>
                        <th style="min-width: 210px;">Prediksi Solusi / Rekomendasi</th>
                        <th class="text-end">Aksi Cepat</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach (array_slice($ewsKhususList, 0, 8) as $ew):
                        $waNum = preg_replace('/[^0-9]/', '', (string)($ew['no_hp_orangtua'] ?? ''));
                        if (strpos($waNum, '0') === 0) $waNum = '62' . substr($waNum, 1);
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
                            </td>
                            <td>
                                <div class="d-flex justify-content-between small mb-1">
                                    <span class="fw-bold text-danger"><?= (int)$ew['risk_score'] ?>%</span>
                                    <span class="text-muted" style="font-size: 10px;"><?= $ew['persen_hadir'] ?>% hadir</span>
                                </div>
                                <div class="progress" style="height: 6px;">
                                    <div class="progress-bar bg-danger" style="width: <?= min(100, (int)$ew['risk_score']) ?>%"></div>
                                </div>
                            </td>
                            <td class="small text-muted"><?= $ppg->escape($ew['alasan']) ?></td>
                            <td class="small">
                                <div class="p-2 rounded-3 border-start border-3 border-success" style="background: #f3faf6; font-size: 12px;">
                                    <i class="fas fa-lightbulb text-warning me-1"></i><?= $ppg->escape($ew['rekomendasi_solusi'] ?? '-') ?>
                                </div>
                            </td>
                            <td class="text-end text-nowrap">
                                <?php if ($waNum !== ''):
                                    $ewOrtu = !empty($ew['nama_orangtua']) ? $ew['nama_orangtua'] : 'Wali Santri';
                                    $ewWaText = $ppg->renderWaTemplate('wa_tpl_berulang', [
                                        'nama_ortu' => $ewOrtu,
                                        'nama_santri' => $ew['nama_lengkap'],
                                        'kelas' => $ew['nama_kelas'],
                                        'alfa' => (int)$ew['alfa'],
                                        'persen_hadir' => $ew['persen_hadir'],
                                    ]);
                                ?>
                                    <a href="https://wa.me/<?= $ppg->escape($waNum) ?>?text=<?= urlencode($ewWaText) ?>"
                                       target="_blank" rel="noopener" class="btn btn-sm btn-success py-0 px-2" style="font-size: 11px;" title="Hubungi Orang Tua via WhatsApp">
                                        <i class="fab fa-whatsapp me-1"></i>WA Ortu
                                    </a>
                                <?php else: ?>
                                    <span class="badge bg-light text-muted border fw-normal" style="font-size: 10px;" title="Isi No. HP Orang Tua di Data Murid PPG">No. HP kosong</span>
                                <?php endif; ?>
                                <button type="button" class="btn btn-sm btn-outline-danger py-0 px-2" style="font-size: 11px;"
                                        onclick='catatKehadiranBk(<?= (int)$ew["peserta_id"] ?>, <?= json_encode($ew["nama_lengkap"]) ?>, <?= (int)$ew["alfa"] ?>, <?= (float)$ew["persen_hadir"] ?>, <?= json_encode($bkBulan) ?>)'>
                                    <i class="fas fa-pen-to-square me-1"></i>Catat
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<!-- CARD 2 & CARD 3 -->
<div class="row g-3">
    <!-- CARD 2: Kasus Aktif & Laporan Terbaru -->
    <div class="col-lg-8">
        <div class="card card-clean p-3 p-md-4 h-100">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <div>
                    <h6 class="fw-bold mb-0"><i class="fas fa-file-pen text-danger me-2"></i>Kasus Aktif &amp; Laporan Terbaru</h6>
                    <small class="text-muted">Catatan berstatus Baru &amp; Dipantau yang perlu tindak lanjut</small>
                </div>
                <a data-spa-link href="ppg_bk.php?page=masalah" class="small text-decoration-none fw-semibold text-danger">
                    Semua Catatan <i class="fas fa-arrow-right ms-1"></i>
                </a>
            </div>

            <?php if (empty($catatanTerbaru)): ?>
                <div class="text-center text-muted py-4 small">
                    Belum ada kasus aktif saat ini. Semua catatan BK sudah tuntas atau belum ada laporan masuk.
                </div>
            <?php else: ?>
                <div class="d-flex flex-column gap-2">
                    <?php foreach ($catatanTerbaru as $c):
                        $cWaNum = preg_replace('/[^0-9]/', '', (string)($c['no_hp_orangtua'] ?? ''));
                        if (strpos($cWaNum, '0') === 0) $cWaNum = '62' . substr($cWaNum, 1);
                    ?>
                        <div class="p-3 border rounded-3 bg-white">
                            <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-1">
                                <div>
                                    <span class="fw-bold small"><?= $ppg->escape($c['nama_lengkap']) ?></span>
                                    <span class="badge <?= PpgController::jenjangBadgeClass($c['jenjang']) ?> ms-1" style="font-size: 10px;">
                                        <?= PpgController::jenjangLabel($c['jenjang']) ?>
                                    </span>
                                    <?php if (($c['dicatat_oleh'] ?? '') === 'ews_ml'): ?>
                                        <span class="badge bg-danger bg-opacity-10 text-danger border border-danger-subtle ms-1" style="font-size: 10px;">
                                            <i class="fas fa-robot me-1"></i>AWS Machine Learning
                                        </span>
                                    <?php endif; ?>
                                </div>
                                <div class="d-flex align-items-center gap-1">
                                    <span class="badge <?= PpgController::bkPrioritasBadge($c['tingkat_prioritas']) ?>" style="font-size: 10px;">
                                        <?= ucfirst($ppg->escape($c['tingkat_prioritas'])) ?>
                                    </span>
                                    <span class="badge <?= PpgController::bkStatusBadge($c['status']) ?>" style="font-size: 10px;">
                                        <?= ucfirst($ppg->escape($c['status'])) ?>
                                    </span>
                                </div>
                            </div>
                            <div class="small fw-semibold text-dark"><?= $ppg->escape($c['judul_masalah']) ?></div>
                            <div class="small text-muted mb-2"><?= $ppg->escape($c['deskripsi_masalah']) ?></div>
                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pt-2 border-top">
                                <small class="text-muted" style="font-size: 11px;">
                                    <i class="far fa-calendar me-1"></i><?= $ppg->escape(date('d M Y', strtotime($c['tanggal']))) ?> ·
                                    <?= PpgController::bkKategoriLabel($c['kategori']) ?> ·
                                    Pelapor: <strong><?= $ppg->escape($c['dicatat_oleh'] ?: '-') ?></strong>
                                </small>
                                <div class="d-flex align-items-center gap-1">
                                    <?php if ($cWaNum !== ''):
                                        $cOrtu = !empty($c['nama_orangtua']) ? $c['nama_orangtua'] : 'Wali Santri';
                                        $cWaText = $ppg->renderWaTemplate('wa_tpl_masalah', [
                                            'nama_ortu' => $cOrtu,
                                            'nama_santri' => $c['nama_lengkap'],
                                            'judul_masalah' => $c['judul_masalah'],
                                        ]);
                                    ?>
                                        <a href="https://wa.me/<?= $ppg->escape($cWaNum) ?>?text=<?= urlencode($cWaText) ?>"
                                           target="_blank" rel="noopener" class="btn btn-sm btn-success py-0 px-2" style="font-size: 11px;" title="Hubungi Orang Tua via WhatsApp">
                                            <i class="fab fa-whatsapp me-1"></i>WA Ortu
                                        </a>
                                    <?php endif; ?>
                                    <button type="button" class="btn btn-sm btn-outline-primary py-0 px-2" style="font-size: 11px;"
                                            onclick='editBk(<?= json_encode($c, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>)'>
                                        <i class="fas fa-edit me-1"></i>Tindak Lanjut
                                    </button>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- CARD 3: Sebaran Kategori Masalah -->
    <div class="col-lg-4">
        <div class="card card-clean p-3 p-md-4 h-100 d-flex flex-column">
            <h6 class="fw-bold mb-1"><i class="fas fa-chart-pie text-danger me-2"></i>Sebaran Kategori Masalah</h6>
            <small class="text-muted mb-3">Distribusi seluruh catatan konseling BK</small>

            <?php foreach ($kategoriCounts as $kKey => $kCnt):
                $kPct = count($semuaCatatan) > 0 ? round(($kCnt / $totalCatatanAll) * 100) : 0;
            ?>
                <div class="mb-3">
                    <div class="d-flex justify-content-between small mb-1">
                        <span class="fw-semibold"><?= PpgController::bkKategoriLabel($kKey) ?></span>
                        <span class="text-muted"><?= $kCnt ?> (<?= $kPct ?>%)</span>
                    </div>
                    <div class="progress" style="height: 7px;">
                        <div class="progress-bar <?= $kKey === 'kehadiran' ? 'bg-danger' : 'bg-secondary' ?>" style="width: <?= $kPct ?>%"></div>
                    </div>
                </div>
            <?php endforeach; ?>

            <div class="mt-auto pt-2 border-top d-grid gap-2">
                <a data-spa-link href="ppg_bk.php?page=masalah" class="btn btn-sm btn-outline-secondary">
                    <i class="fas fa-list me-1"></i> Kelola Semua Catatan BK
                </a>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/_modal.php'; ?>
