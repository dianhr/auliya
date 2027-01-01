<?php
// Modul Admin: Naik Kelas & Kelulusan (Pergantian Tahun Ajaran PPG)
$kelasListNk = $ppg->getJadwal();
$dariJadwalId = isset($_GET['dari_jadwal_id']) ? (int)$_GET['dari_jadwal_id'] : 0;
if ($dariJadwalId === 0 && !empty($kelasListNk)) {
    // Pilih kelas pertama yang punya anggota jika ada
    foreach ($kelasListNk as $k0) {
        if ((int)($k0['jumlah_anggota'] ?? 0) > 0) {
            $dariJadwalId = (int)$k0['id'];
            break;
        }
    }
    if ($dariJadwalId === 0) {
        $dariJadwalId = (int)$kelasListNk[0]['id'];
    }
}

$kelasAsal = $dariJadwalId > 0 ? $ppg->getJadwalById($dariJadwalId) : null;
$muridAsal = $dariJadwalId > 0 ? $ppg->getPesertaByJadwal($dariJadwalId) : [];

// Rekomendasi otomatis kelas tujuan berdasarkan jenjang berikutnya
$nextJenjang = $kelasAsal ? PpgController::nextJenjangKode($kelasAsal['jenjang']) : '';
$suggestedTargetId = 0;
if ($nextJenjang !== '' && $nextJenjang !== 'lulus') {
    foreach ($kelasListNk as $kt) {
        if ((int)$kt['id'] !== $dariJadwalId && $kt['jenjang'] === $nextJenjang) {
            $suggestedTargetId = (int)$kt['id'];
            break;
        }
    }
}
$defaultTahunAjaran = date('Y') . '/' . (date('Y') + 1);
$riwayatNk = $ppg->getRiwayatNaikKelas(15);
?>
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
    <div>
        <h4 class="fw-bold mb-1"><i class="fas fa-graduation-cap text-success me-2"></i>Naik Kelas — Pergantian Tahun Ajaran</h4>
        <p class="text-muted small mb-0">Pindahkan murid secara massal ke kelas/jenjang berikutnya atau luluskan santri saat pergantian tahun ajaran. Riwayat absensi &amp; capaian tetap tersimpan aman.</p>
    </div>
    <a data-spa-link href="ppg_admin.php?page=setting_ppg&step=2" class="btn btn-outline-success btn-sm">
        <i class="fas fa-school me-1"></i> Setting Kelas
    </a>
</div>

<?php if (empty($kelasListNk)): ?>
    <div class="card card-clean p-4 text-center text-muted">
        Belum ada kelas PPG. Buat kelas terlebih dahulu di <a data-spa-link href="ppg_admin.php?page=setting_ppg&step=2">Setting PPG → Setting Kelas</a>.
    </div>
<?php else: ?>
    <!-- Step 1: Pilih Kelas Asal -->
    <div class="card card-clean p-3 mb-3">
        <form method="get" data-spa-filter class="row g-2 align-items-end">
            <input type="hidden" name="page" value="naik_kelas">
            <div class="col-md-9">
                <label class="form-label small fw-semibold mb-1">1. Pilih Kelas Asal (Murid yang Akan Dinaikkan)</label>
                <select name="dari_jadwal_id" class="form-select form-select-sm" onchange="this.form.requestSubmit ? this.form.requestSubmit() : this.form.dispatchEvent(new Event('submit',{cancelable:true,bubbles:true}))">
                    <?php foreach ($kelasListNk as $ka): ?>
                        <option value="<?= (int)$ka['id'] ?>" <?= (int)$ka['id'] === $dariJadwalId ? 'selected' : '' ?>>
                            <?= $ppg->escape($ka['nama_kelas']) ?> — <?= PpgController::jenjangLabel($ka['jenjang']) ?> (<?= (int)($ka['jumlah_anggota'] ?? 0) ?> murid)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <button type="submit" class="btn btn-ppg btn-sm w-100"><i class="fas fa-users me-1"></i> Muat Murid</button>
            </div>
        </form>
    </div>

    <?php if ($kelasAsal): ?>
        <div class="card card-clean p-3 p-md-4 mb-4">
            <div class="d-flex flex-wrap justify-content-between align-items-center pb-2 mb-3 border-bottom gap-2">
                <div>
                    <h6 class="fw-bold mb-0">
                        Kelas Asal: <?= $ppg->escape($kelasAsal['nama_kelas']) ?>
                        <span class="badge <?= PpgController::jenjangBadgeClass($kelasAsal['jenjang']) ?> ms-1"><?= PpgController::jenjangLabel($kelasAsal['jenjang']) ?></span>
                    </h6>
                    <small class="text-muted">
                        <?php if ($nextJenjang === 'lulus'): ?>
                            Jenjang tertinggi (Pra Nikah) — disarankan aksi <strong>Luluskan Santri</strong>.
                        <?php elseif ($nextJenjang !== ''): ?>
                            Saran jenjang berikutnya: <strong><?= PpgController::jenjangLabel($nextJenjang) ?></strong>
                        <?php endif; ?>
                    </small>
                </div>
                <span class="badge bg-success px-3 py-2" id="nkCountBadge"><?= count($muridAsal) ?> murid dipilih</span>
            </div>

            <?php if (empty($muridAsal)): ?>
                <div class="text-center text-muted py-4 small">
                    Tidak ada murid aktif di kelas <strong><?= $ppg->escape($kelasAsal['nama_kelas']) ?></strong>.
                    Enroll murid di <a data-spa-link href="ppg_admin.php?page=setting_ppg&step=3">Setting PPG → Langkah 3</a>.
                </div>
            <?php else: ?>
                <form method="post" data-spa-form onsubmit="return confirm('Proses kenaikan kelas / kelulusan untuk murid yang dicentang?')">
                    <input type="hidden" name="csrf_token" value="<?= $ppg->escape($csrfToken) ?>">
                    <input type="hidden" name="dari_jadwal_id" value="<?= (int)$kelasAsal['id'] ?>">

                    <div class="row g-3 mb-3">
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">2. Jenis Aksi *</label>
                            <select name="aksi_naik" id="nk_aksi" class="form-select form-select-sm" onchange="toggleNaikKelasAksi()">
                                <option value="naik_kelas" <?= $nextJenjang !== 'lulus' ? 'selected' : '' ?>>Naik ke Kelas Tujuan</option>
                                <option value="lulus" <?= $nextJenjang === 'lulus' ? 'selected' : '' ?>>Luluskan Santri (Status Lulus)</option>
                            </select>
                        </div>
                        <div class="col-md-5" id="nk_target_wrap" style="<?= $nextJenjang === 'lulus' ? 'display:none;' : '' ?>">
                            <label class="form-label small fw-semibold">3. Pilih Kelas Tujuan *</label>
                            <select name="ke_jadwal_id" id="nk_ke_jadwal_id" class="form-select form-select-sm">
                                <option value="0">-- Pilih Kelas Tujuan --</option>
                                <?php foreach ($kelasListNk as $kt):
                                    if ((int)$kt['id'] === $dariJadwalId) continue;
                                ?>
                                    <option value="<?= (int)$kt['id'] ?>" <?= (int)$kt['id'] === $suggestedTargetId ? 'selected' : '' ?>>
                                        <?= $ppg->escape($kt['nama_kelas']) ?> — <?= PpgController::jenjangLabel($kt['jenjang']) ?> (<?= (int)($kt['jumlah_anggota'] ?? 0) ?> murid)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-semibold">Tahun Ajaran *</label>
                            <input type="text" name="tahun_ajaran" class="form-control form-control-sm" required value="<?= $ppg->escape($defaultTahunAjaran) ?>" placeholder="cth: 2027/2028">
                        </div>
                        <div class="col-md-7">
                            <label class="form-label small fw-semibold">Catatan Kenaikan (opsional)</label>
                            <input type="text" name="catatan" class="form-control form-control-sm" placeholder="cth: Kenaikan kelas rutin awal tahun ajaran baru">
                        </div>
                        <div class="col-md-5 d-flex align-items-end">
                            <div class="form-check mb-1">
                                <input class="form-check-input" type="checkbox" name="hapus_dari_asal" id="nk_hapus_asal" value="1" checked>
                                <label class="form-check-label small fw-semibold" for="nk_hapus_asal">
                                    Keluarkan dari kelas asal setelah dipindah
                                </label>
                            </div>
                        </div>
                    </div>

                    <!-- Checklist Murid yang Dinaikkan -->
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                        <span class="small fw-semibold">4. Pilih Murid (lepas centang jika ada yang tinggal kelas):</span>
                        <div class="d-flex gap-1">
                            <button type="button" class="btn btn-sm btn-outline-success py-0 px-2" style="font-size: 11px;" onclick="toggleAllNk(true)">Pilih Semua</button>
                            <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2" style="font-size: 11px;" onclick="toggleAllNk(false)">Kosongkan</button>
                        </div>
                    </div>

                    <div class="border rounded-3 p-2 mb-3" style="max-height: 320px; overflow-y: auto; background: #fafcfd;">
                        <div class="row g-2">
                            <?php foreach ($muridAsal as $ma): ?>
                                <div class="col-md-6 col-lg-4">
                                    <label class="d-flex align-items-start gap-2 p-2 border rounded-3 bg-white h-100" style="cursor: pointer;">
                                        <input type="checkbox" name="peserta_ids[]" value="<?= (int)$ma['id'] ?>" class="form-check-input mt-1 nk-checkbox" checked onchange="updateNkCount()">
                                        <div class="small">
                                            <div class="fw-semibold lh-sm"><?= $ppg->escape($ma['nama_lengkap']) ?></div>
                                            <span class="badge <?= PpgController::jenjangBadgeClass($ma['jenjang']) ?> mt-1" style="font-size: 10px;">
                                                <?= PpgController::jenjangLabel($ma['jenjang']) ?>
                                            </span>
                                            <?php if (!empty($ma['kelompok'])): ?>
                                                <span class="text-muted ms-1" style="font-size: 11px;"><?= $ppg->escape($ma['kelompok']) ?></span>
                                            <?php endif; ?>
                                        </div>
                                    </label>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div class="alert alert-light border small py-2 mb-3">
                        <i class="fas fa-shield-check text-success me-1"></i>
                        <strong>Tips Urutan Aman:</strong> Saat pergantian tahun ajaran seluruh kelas, proses kenaikan mulai dari <strong>jenjang tertinggi ke terendah</strong> (mis. Pra Nikah → SMA 12 → ... → SD 1 → PAUD) agar murid tidak tercampur dengan angkatan di atasnya.
                    </div>

                    <div class="text-end">
                        <button type="submit" name="proses_naik_kelas" class="btn btn-ppg btn-mobile-full px-4">
                            <i class="fas fa-graduation-cap me-1"></i> Proses Naik Kelas Sekarang
                        </button>
                    </div>
                </form>
            <?php endif; ?>
        </div>
    <?php endif; ?>
<?php endif; ?>

<!-- Riwayat Kenaikan Kelas -->
<div class="card card-clean p-3">
    <h6 class="fw-bold mb-3"><i class="fas fa-clock-rotate-left text-success me-2"></i>Riwayat Kenaikan Kelas &amp; Kelulusan</h6>
    <?php if (empty($riwayatNk)): ?>
        <div class="text-muted small text-center py-3">Belum ada riwayat kenaikan kelas yang tercatat.</div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-sm table-hover align-middle mb-0 small">
                <thead class="table-light">
                    <tr>
                        <th>Tanggal</th>
                        <th>Tahun Ajaran</th>
                        <th>Perpindahan Kelas</th>
                        <th class="text-center">Jumlah</th>
                        <th>Catatan &amp; Petugas</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($riwayatNk as $rw): ?>
                        <tr>
                            <td class="text-nowrap text-muted"><?= $ppg->escape(date('d M Y H:i', strtotime($rw['created_at']))) ?></td>
                            <td><span class="badge bg-success bg-opacity-10 text-success border border-success-subtle"><?= $ppg->escape($rw['tahun_ajaran']) ?></span></td>
                            <td>
                                <strong><?= $ppg->escape($rw['dari_kelas']) ?></strong>
                                <i class="fas fa-arrow-right mx-1 text-success"></i>
                                <?php if (($rw['aksi'] ?? '') === 'lulus'): ?>
                                    <span class="badge bg-info text-dark">LULUS PPG</span>
                                <?php else: ?>
                                    <strong class="text-success"><?= $ppg->escape($rw['ke_kelas']) ?></strong>
                                <?php endif; ?>
                            </td>
                            <td class="text-center fw-bold"><?= (int)$rw['jumlah_peserta'] ?> murid</td>
                            <td class="text-muted">
                                <?= $ppg->escape($rw['catatan'] ?: '-') ?>
                                <div style="font-size: 10.5px;">Oleh: <?= $ppg->escape($rw['diproses_oleh'] ?: '-') ?></div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
