<?php
// Modul Admin Terpadu: Setting PPG (3 Langkah Fokus Berurutan)
// 1. Setting Materi
// 2. Setting Kelas (Kelas, Pengajar dari CRUD User Pengajar, Hari/Jam & Materi)
// 3. Mapping Anggota Kelas (Murid/Santri)
$step = isset($_GET['step']) ? (int)$_GET['step'] : 1;
if ($step < 1 || $step > 3) {
    $step = 1;
}

$allMateriSet = $ppg->getKurikulumMateri('', '', true);
$allKelasSet = $ppg->getJadwal();
$totalMateri = count($allMateriSet);
$totalKelas = count($allKelasSet);
$kelasSudahPengajar = 0;
$totalAnggotaMapped = 0;
foreach ($allKelasSet as $kItem) {
    if (!empty($kItem['pengajar_id'])) {
        $kelasSudahPengajar++;
    }
    $totalAnggotaMapped += (int)($kItem['jumlah_anggota'] ?? 0);
}

$stepsMeta = [
    1 => [
        'title' => 'Setting Materi',
        'subtitle' => 'Materi hadits/kitab & target halaman',
        'icon' => 'fa-book-open',
        'stat' => $totalMateri . ' materi',
        'done' => $totalMateri > 0,
    ],
    2 => [
        'title' => 'Setting Kelas',
        'subtitle' => 'Kelas, pengajar (user) & jadwal',
        'icon' => 'fa-school',
        'stat' => $totalKelas . ' kelas (' . $kelasSudahPengajar . ' berpengajar)',
        'done' => $totalKelas > 0 && $kelasSudahPengajar > 0,
    ],
    3 => [
        'title' => 'Mapping Anggota Kelas',
        'subtitle' => 'Atur murid di setiap kelas',
        'icon' => 'fa-users-gear',
        'stat' => $totalAnggotaMapped . ' murid terpetakan',
        'done' => $totalAnggotaMapped > 0,
    ],
];
?>
<div class="mb-3">
    <h4 class="fw-bold mb-1"><i class="fas fa-sliders text-success me-2"></i>Setting PPG</h4>
    <p class="text-muted small mb-0">Atur seluruh operasional PPG dalam 3 langkah berurutan: <strong>Materi</strong>, <strong>Kelas (Pengajar &amp; Waktu)</strong>, dan <strong>Mapping Anggota Kelas</strong>.</p>
</div>

<!-- 3 Kartu Langkah Berurutan -->
<div class="row row-cols-1 row-cols-md-3 g-3 mb-4">
    <?php foreach ($stepsMeta as $sNum => $sm):
        $isActive = ($step === $sNum);
        $cardBorder = $isActive ? 'border-2 border-success shadow' : 'border';
        $numBg = $isActive ? 'bg-success text-white' : ($sm['done'] ? 'bg-success bg-opacity-10 text-success' : 'bg-light text-muted');
    ?>
        <div class="col">
            <a data-spa-link href="ppg_admin.php?page=setting_ppg&step=<?= $sNum ?>" class="text-decoration-none text-dark d-block h-100">
                <div class="card card-clean p-3 h-100 <?= $cardBorder ?>" style="<?= $isActive ? 'background: #f0fdf9;' : '' ?>">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="badge rounded-pill <?= $numBg ?> px-2 py-1" style="font-size: 11px;">
                            Langkah <?= $sNum ?>
                        </span>
                        <?php if ($sm['done']): ?>
                            <i class="fas fa-check-circle text-success"></i>
                        <?php else: ?>
                            <i class="fas <?= $sm['icon'] ?> text-muted"></i>
                        <?php endif; ?>
                    </div>
                    <div class="fw-bold lh-sm mb-1"><?= $sm['title'] ?></div>
                    <div class="text-muted small"><?= $sm['subtitle'] ?></div>
                    <div class="mt-2 pt-2 border-top d-flex justify-content-between align-items-center">
                        <span class="small fw-semibold <?= $isActive ? 'text-success' : 'text-secondary' ?>"><?= $sm['stat'] ?></span>
                        <i class="fas fa-arrow-right small <?= $isActive ? 'text-success' : 'text-muted' ?>"></i>
                    </div>
                </div>
            </a>
        </div>
    <?php endforeach; ?>
</div>

<!-- Konten Langkah Aktif -->
<?php
$inSettingPpg = true;
if ($step === 1) {
    $settingMateriOnly = true;
    include __DIR__ . '/kurikulum.php';
} elseif ($step === 2) {
    include __DIR__ . '/jadwal.php';
} else {
    include __DIR__ . '/mapping.php';
}
?>

<!-- Navigasi Langkah Sebelumnya / Selanjutnya -->
<div class="card card-clean p-3 mt-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
        <?php if ($step > 1): ?>
            <a data-spa-link href="ppg_admin.php?page=setting_ppg&step=<?= $step - 1 ?>" class="btn btn-outline-secondary btn-sm">
                <i class="fas fa-arrow-left me-1"></i> Langkah <?= $step - 1 ?>: <?= $stepsMeta[$step - 1]['title'] ?>
            </a>
        <?php else: ?>
            <span class="small text-muted">Langkah 1 dari 3</span>
        <?php endif; ?>

        <?php if ($step < 3): ?>
            <a data-spa-link href="ppg_admin.php?page=setting_ppg&step=<?= $step + 1 ?>" class="btn btn-ppg btn-sm">
                Lanjut Langkah <?= $step + 1 ?>: <?= $stepsMeta[$step + 1]['title'] ?> <i class="fas fa-arrow-right ms-1"></i>
            </a>
        <?php else: ?>
            <a data-spa-link href="ppg_admin.php?page=users" class="btn btn-success btn-sm">
                <i class="fas fa-check me-1"></i> Selesai Setting PPG
            </a>
        <?php endif; ?>
    </div>
</div>
