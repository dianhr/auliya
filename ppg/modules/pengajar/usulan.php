<?php
// Modul Pengajar: Input Usulan Bahan Materi Musyawaroh
$myKelasUsulan = $ppg->getJadwalForCurrentUser();
$activeUsulanJid = $ppg->getActiveJadwalId();
$usulanSaya = $ppg->getMusyawarohUsulan('', '', '', true);
$kategoriList = PpgController::musyawarohKategoriList();

$bulanIndo = [
    1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
    5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
    9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
];
$defaultPeriode = 'Musyawaroh ' . ($bulanIndo[(int)date('n')] ?? date('F')) . ' ' . date('Y');
?>
<!-- Header Hero -->
<div class="pg-hero-card mb-3">
    <div class="d-flex justify-content-between align-items-center gap-2">
        <div>
            <div class="small opacity-75">Bahan Forum Musyawaroh PPG</div>
            <h5 class="fw-bold mb-0"><i class="fas fa-lightbulb me-2 text-warning"></i>Usulan Musyawaroh</h5>
        </div>
        <span class="badge bg-white text-dark rounded-pill px-3 py-2 fw-semibold" style="font-size: 11px;">
            <?= count($usulanSaya) ?> Usulan
        </span>
    </div>
</div>

<!-- Form Input Usulan Baru -->
<div class="pg-card p-3 p-md-4 mb-3">
    <h6 class="fw-bold mb-1"><i class="fas fa-pen-to-square text-success me-2"></i>Kirim Usulan Materi Musyawaroh</h6>
    <p class="text-muted small mb-3">Usulan yang dikirim akan otomatis masuk ke rekap <strong>Admin PPG</strong> untuk dibahas dan dilaporkan di forum musyawaroh.</p>

    <form method="post" data-spa-form>
        <input type="hidden" name="csrf_token" value="<?= $ppg->escape($csrfToken) ?>">

        <div class="mb-3">
            <label class="form-label small fw-semibold text-muted">Judul / Pokok Bahasan Usulan *</label>
            <input type="text" name="judul_usulan" class="form-control rounded-3" required maxlength="180"
                   placeholder="cth: Penambahan jam tahsin & evaluasi hafalan juz 30">
        </div>

        <div class="row g-2 mb-3">
            <div class="col-7">
                <label class="form-label small fw-semibold text-muted">Kategori Bahasan</label>
                <select name="kategori" class="form-select rounded-3">
                    <?php foreach ($kategoriList as $kKode => $kLabel): ?>
                        <option value="<?= $ppg->escape($kKode) ?>"><?= $ppg->escape($kLabel) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-5">
                <label class="form-label small fw-semibold text-muted">Prioritas</label>
                <select name="prioritas" class="form-select rounded-3">
                    <option value="sedang" selected>Sedang</option>
                    <option value="tinggi">Tinggi (Mendesak)</option>
                    <option value="rendah">Rendah</option>
                </select>
            </div>
        </div>

        <div class="row g-2 mb-3">
            <div class="col-6">
                <label class="form-label small fw-semibold text-muted">Kelas Terkait (opsional)</label>
                <select name="jadwal_id" class="form-select rounded-3">
                    <option value="0">Umum / Semua Kelas</option>
                    <?php foreach ($myKelasUsulan as $mk): ?>
                        <option value="<?= (int)$mk['id'] ?>" <?= (int)$mk['id'] === $activeUsulanJid ? 'selected' : '' ?>>
                            <?= $ppg->escape($mk['nama_kelas']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-6">
                <label class="form-label small fw-semibold text-muted">Target Forum / Periode</label>
                <input type="text" name="periode_musyawaroh" class="form-control rounded-3"
                       value="<?= $ppg->escape($defaultPeriode) ?>" placeholder="cth: Musyawaroh Bulanan">
            </div>
        </div>

        <div class="mb-3">
            <label class="form-label small fw-semibold text-muted">Uraian Usulan / Latar Belakang *</label>
            <textarea name="uraian_usulan" class="form-control rounded-3" rows="3" required
                      placeholder="Jelaskan kondisi di kelas/lapangan dan poin penting yang perlu dibahas di musyawaroh..."></textarea>
        </div>

        <div class="mb-3">
            <label class="form-label small fw-semibold text-muted">Usulan Solusi / Saran (opsional)</label>
            <textarea name="solusi_saran" class="form-control rounded-3" rows="2"
                      placeholder="Sampaikan saran atau alternatif solusi yang diusulkan..."></textarea>
        </div>

        <button type="submit" name="save_musyawaroh_usulan" class="pg-save-btn">
            <i class="fas fa-paper-plane me-2"></i>Kirim Usulan ke Admin PPG
        </button>
    </form>
</div>

<!-- Riwayat Usulan Saya -->
<div class="d-flex justify-content-between align-items-center mb-2 px-1">
    <span class="small fw-bold text-muted">Riwayat Usulan Musyawaroh Saya</span>
    <span class="small text-muted" style="font-size: 11px;">Status &amp; hasil forum tampil otomatis</span>
</div>

<?php if (empty($usulanSaya)): ?>
    <div class="pg-card p-4 text-center text-muted small">
        <i class="fas fa-lightbulb fa-2x mb-2 opacity-50"></i>
        <div>Belum ada usulan musyawaroh yang dikirim.</div>
    </div>
<?php else: ?>
    <?php foreach ($usulanSaya as $u): ?>
        <div class="pg-student-card">
            <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                <div>
                    <div class="fw-bold" style="font-size: 14.5px;"><?= $ppg->escape($u['judul_usulan']) ?></div>
                    <div class="d-flex flex-wrap align-items-center gap-1 mt-1">
                        <span class="badge rounded-pill <?= PpgController::musyawarohStatusBadge($u['status']) ?>" style="font-size: 10px;">
                            <?= PpgController::musyawarohStatusLabel($u['status']) ?>
                        </span>
                        <span class="badge <?= PpgController::musyawarohPrioritasBadge($u['prioritas']) ?>" style="font-size: 10px;">
                            Prioritas <?= ucfirst($ppg->escape($u['prioritas'])) ?>
                        </span>
                        <span class="badge bg-light text-dark border fw-normal" style="font-size: 10px;">
                            <?= $ppg->escape(PpgController::musyawarohKategoriLabel($u['kategori'])) ?>
                        </span>
                        <?php if (!empty($u['nama_kelas'])): ?>
                            <span class="badge bg-success bg-opacity-10 text-success border border-success-subtle fw-normal" style="font-size: 10px;">
                                <?= $ppg->escape($u['nama_kelas']) ?>
                            </span>
                        <?php endif; ?>
                    </div>
                </div>
                <?php if ($u['status'] === 'baru'): ?>
                    <a href="ppg_pengajar.php?delete_musyawaroh=<?= (int)$u['id'] ?>&token=<?= urlencode($csrfToken) ?>"
                       data-spa-delete="Hapus usulan musyawaroh ini?"
                       class="btn btn-sm btn-outline-danger rounded-3 py-1 px-2 flex-shrink-0" title="Hapus Usulan">
                        <i class="fas fa-trash" style="font-size: 11px;"></i>
                    </a>
                <?php endif; ?>
            </div>

            <div class="small text-muted mb-1" style="font-size: 11px;">
                <i class="fas fa-calendar me-1"></i><?= $ppg->escape(date('d M Y', strtotime($u['tanggal_usulan']))) ?>
                <?= !empty($u['periode_musyawaroh']) ? ' · ' . $ppg->escape($u['periode_musyawaroh']) : '' ?>
            </div>

            <div class="small text-dark mb-1" style="line-height: 1.5;"><?= nl2br($ppg->escape($u['uraian_usulan'])) ?></div>

            <?php if (!empty($u['solusi_saran'])): ?>
                <div class="small text-muted p-2 rounded-3 bg-light border mt-1">
                    <strong>Saran/Solusi:</strong> <?= nl2br($ppg->escape($u['solusi_saran'])) ?>
                </div>
            <?php endif; ?>

            <?php if (!empty($u['keputusan_musyawaroh'])): ?>
                <div class="small p-2 rounded-3 mt-2" style="background: #ecfdf5; border-left: 3px solid #16a34a; color: #065f46;">
                    <div class="fw-bold mb-1" style="font-size: 11px;">
                        <i class="fas fa-gavel me-1"></i>Keputusan Musyawaroh<?= !empty($u['dibahas_oleh']) ? ' · ' . $ppg->escape($u['dibahas_oleh']) : '' ?>
                    </div>
                    <div><?= nl2br($ppg->escape($u['keputusan_musyawaroh'])) ?></div>
                </div>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>
<?php endif; ?>
