<?php
// Modul BK: Kehadiran Perlu Diperhatikan
$bkBulan = $_GET['bulan'] ?? date('Y-m');
if (!preg_match('/^\d{4}-\d{2}$/', $bkBulan)) $bkBulan = date('Y-m');
$bkJenjang = $_GET['jenjang'] ?? '';
$bkMinAlfa = isset($_GET['min_alfa']) ? max(1, (int)$_GET['min_alfa']) : 1;
$bkMaxHadir = isset($_GET['max_hadir']) ? min(100, max(10, (int)$_GET['max_hadir'])) : 75;
$kehadiranPerhatian = $ppg->getBkKehadiranPerhatian($bkBulan, $bkJenjang, $bkMinAlfa, $bkMaxHadir);
$pesertaBkList = $ppg->getPeserta('', 'aktif', '');
?>
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
    <div>
        <h4 class="fw-bold mb-1">Kehadiran Perlu Diperhatikan</h4>
        <p class="text-muted small mb-0">Deteksi otomatis santri dengan alfa tinggi atau persentase kehadiran rendah.</p>
    </div>
    <button class="btn btn-ppg" data-bs-toggle="modal" data-bs-target="#bkModal" onclick="resetBkForm()">
        <i class="fas fa-plus me-1"></i> Input Masalah BK
    </button>
</div>

<div class="card card-clean p-3 mb-3">
    <form method="get" data-spa-filter class="row g-2 align-items-end">
        <input type="hidden" name="page" value="kehadiran">
        <div class="col-6 col-md-3">
            <label class="form-label small mb-1">Bulan</label>
            <input type="month" name="bulan" class="form-control form-control-sm" value="<?= $ppg->escape($bkBulan) ?>">
        </div>
        <div class="col-6 col-md-3">
            <label class="form-label small mb-1">Jenjang</label>
            <select name="jenjang" class="form-select form-select-sm">
                <?= PpgController::renderJenjangOptionsHtml($bkJenjang, false, 'Semua Jenjang') ?>
            </select>
        </div>
        <div class="col-6 col-md-2">
            <label class="form-label small mb-1">Min. Alfa</label>
            <input type="number" name="min_alfa" class="form-control form-control-sm" min="1" value="<?= (int)$bkMinAlfa ?>">
        </div>
        <div class="col-6 col-md-2">
            <label class="form-label small mb-1">Hadir &lt; (%)</label>
            <input type="number" name="max_hadir" class="form-control form-control-sm" min="10" max="100" value="<?= (int)$bkMaxHadir ?>">
        </div>
        <div class="col-12 col-md-2">
            <button type="submit" class="btn btn-ppg btn-sm w-100"><i class="fas fa-filter me-1"></i> Cek</button>
        </div>
    </form>
</div>

<div class="card card-clean p-3">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Nama Santri</th>
                    <th>Jenjang</th>
                    <th class="text-center">Alfa</th>
                    <th class="text-center">Izin / Sakit</th>
                    <th class="text-center">% Hadir</th>
                    <th>Kontak Orang Tua</th>
                    <th class="text-end">Tindakan BK</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($kehadiranPerhatian)): ?>
                    <tr><td colspan="7" class="text-center text-muted py-4">Tidak ada santri dengan kehadiran bermasalah pada filter ini.</td></tr>
                <?php else: ?>
                    <?php foreach ($kehadiranPerhatian as $kp):
                        $totP = max(1, (int)$kp['total_pertemuan']);
                        $pctH = round(((int)$kp['hadir'] / $totP) * 100);
                        $alfaCount = (int)$kp['alfa'];
                    ?>
                        <tr>
                            <td class="small fw-semibold">
                                <?= $ppg->escape($kp['nama_lengkap']) ?>
                                <?php if (!empty($kp['alfa_terakhir'])): ?>
                                    <div class="text-danger fw-normal" style="font-size: 11px;">Alfa terakhir: <?= $ppg->escape(date('d M Y', strtotime($kp['alfa_terakhir']))) ?></div>
                                <?php endif; ?>
                            </td>
                            <td><span class="badge <?= PpgController::jenjangBadgeClass($kp['jenjang']) ?>"><?= PpgController::jenjangLabel($kp['jenjang']) ?></span></td>
                            <td class="text-center"><span class="badge bg-danger fs-6"><?= $alfaCount ?></span></td>
                            <td class="text-center small text-muted"><?= (int)$kp['izin'] ?> / <?= (int)$kp['sakit'] ?></td>
                            <td class="text-center fw-bold small <?= $pctH < 75 ? 'text-danger' : 'text-warning' ?>"><?= $pctH ?>%</td>
                            <td class="small">
                                <?= $ppg->escape($kp['nama_orangtua'] ?: '-') ?>
                                <?php if (!empty($kp['no_hp_orangtua'])): ?>
                                    <br><span class="text-muted"><?= $ppg->escape($kp['no_hp_orangtua']) ?></span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end text-nowrap">
                                <?php
                                $kWaNum = preg_replace('/[^0-9]/', '', (string)($kp['no_hp_orangtua'] ?? ''));
                                if (strpos($kWaNum, '0') === 0) $kWaNum = '62' . substr($kWaNum, 1);
                                ?>
                                <?php if ($kWaNum !== ''):
                                    $kOrtu = !empty($kp['nama_orangtua']) ? $kp['nama_orangtua'] : 'Wali Santri';
                                    $kWaText = $ppg->renderWaTemplate('wa_tpl_berulang', [
                                        'nama_ortu' => $kOrtu,
                                        'nama_santri' => $kp['nama_lengkap'],
                                        'kelas' => $kp['kelompok'] ?: PpgController::jenjangLabel($kp['jenjang']),
                                        'alfa' => $alfaCount,
                                        'persen_hadir' => $pctH,
                                    ]);
                                ?>
                                    <a href="https://wa.me/<?= $ppg->escape($kWaNum) ?>?text=<?= urlencode($kWaText) ?>"
                                       target="_blank" rel="noopener" class="btn btn-sm btn-success me-1" title="Hubungi Orang Tua via WhatsApp">
                                        <i class="fab fa-whatsapp me-1"></i>WA Ortu
                                    </a>
                                <?php endif; ?>
                                <button type="button" class="btn btn-sm btn-outline-danger"
                                        onclick='catatKehadiranBk(<?= (int)$kp["peserta_id"] ?>, <?= json_encode($kp["nama_lengkap"]) ?>, <?= $alfaCount ?>, <?= $pctH ?>, <?= json_encode($bkBulan) ?>)'>
                                    <i class="fas fa-file-circle-plus me-1"></i> Catat Masalah
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php include __DIR__ . '/_modal.php'; ?>
