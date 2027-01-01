<?php
// Modul Pengajar: Lapor Masalah Santri & Balasan dari BK (Modern Mobile-First Feed UI)
$pesertaLaporList = $ppg->getPesertaForBkLapor();
$laporanSaya = $ppg->getBkLaporanSaya();
$balasanBkList = $ppg->getBkBalasanUntukPengajar();
?>
<!-- Header Hero -->
<div class="pg-hero-card mb-3" style="background: linear-gradient(135deg, #b45309 0%, #d97706 100%);">
    <div class="d-flex justify-content-between align-items-center">
        <div>
            <div class="small opacity-75">Bimbingan Konseling</div>
            <h5 class="fw-bold mb-0"><i class="fas fa-comments me-2"></i>Lapor &amp; Balasan BK</h5>
        </div>
        <div class="d-flex gap-1">
            <?php if (!empty($balasanBkList)): ?>
                <span class="badge bg-danger rounded-pill px-2 py-2 fw-semibold">
                    <?= count($balasanBkList) ?> Balasan BK
                </span>
            <?php endif; ?>
            <span class="badge bg-white text-dark rounded-pill px-2 py-2 fw-semibold">
                <?= count($laporanSaya) ?> Laporan
            </span>
        </div>
    </div>
</div>

<!-- Balasan & Arahan dari BK untuk Kelas Pengajar Ini -->
<?php if (!empty($balasanBkList)): ?>
    <div class="pg-card p-3 p-md-4 mb-3" style="border-left: 4px solid #0f766e;">
        <div class="d-flex justify-content-between align-items-center mb-2">
            <h6 class="fw-bold mb-0 text-success"><i class="fas fa-reply-all me-2"></i>Balasan &amp; Arahan dari BK untuk Kelas Anda</h6>
            <span class="badge bg-success bg-opacity-10 text-success border border-success-subtle"><?= count($balasanBkList) ?></span>
        </div>
        <div class="d-flex flex-column gap-2">
            <?php foreach ($balasanBkList as $bb): ?>
                <div class="p-3 rounded-3 border bg-light">
                    <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                        <div>
                            <div class="fw-bold small"><?= $ppg->escape($bb['nama_lengkap']) ?></div>
                            <div class="text-muted" style="font-size: 11px;">
                                <?= !empty($bb['nama_kelas_santri']) ? $ppg->escape($bb['nama_kelas_santri']) . ' · ' : '' ?>
                                <?= $ppg->escape(PpgController::bkKategoriLabel($bb['kategori'])) ?>
                            </div>
                        </div>
                        <span class="badge rounded-pill <?= PpgController::bkStatusBadge($bb['status']) ?>"><?= ucfirst($ppg->escape($bb['status'])) ?></span>
                    </div>
                    <div class="small fw-semibold text-dark mb-1"><?= $ppg->escape($bb['judul_masalah']) ?></div>
                    <div class="p-2 rounded-3 small" style="background: #eff6ff; border-left: 3px solid #2563eb; color: #1e3a8a;">
                        <div class="fw-semibold mb-1" style="font-size: 11px;">
                            <i class="fas fa-user-doctor me-1"></i>Balasan BK<?= !empty($bb['balasan_oleh']) ? ' (' . $ppg->escape($bb['balasan_oleh']) . ')' : '' ?>
                            <?= !empty($bb['balasan_at']) ? ' · ' . $ppg->escape(date('d M Y H:i', strtotime($bb['balasan_at']))) : '' ?>
                        </div>
                        <div><?= nl2br($ppg->escape($bb['balasan_pengajar'])) ?></div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
<?php endif; ?>

<!-- Form Input Permasalahan -->
<div class="pg-card p-3 p-md-4 mb-3">
    <h6 class="fw-bold mb-3"><i class="fas fa-pen-to-square text-warning me-2"></i>Buat Laporan Baru</h6>
    <?php if (empty($pesertaLaporList)): ?>
        <div class="text-muted small py-2">Belum ada anggota santri di kelas yang di-mapping untuk Anda.</div>
    <?php else: ?>
        <form method="post" data-spa-form>
            <input type="hidden" name="csrf_token" value="<?= $ppg->escape($csrfToken) ?>">
            <div class="mb-3">
                <label class="form-label small fw-semibold text-muted">Pilih Santri *</label>
                <select name="peserta_id" class="form-select rounded-3" required>
                    <option value="">-- Pilih Santri Kelas Saya --</option>
                    <?php foreach ($pesertaLaporList as $pl): ?>
                        <option value="<?= (int)$pl['id'] ?>"><?= $ppg->escape($pl['nama_lengkap']) ?> (<?= PpgController::jenjangLabel($pl['jenjang']) ?>)</option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="row g-2 mb-3">
                <div class="col-6">
                    <label class="form-label small fw-semibold text-muted">Tanggal *</label>
                    <input type="date" name="tanggal" class="form-control rounded-3" required value="<?= date('Y-m-d') ?>">
                </div>
                <div class="col-6">
                    <label class="form-label small fw-semibold text-muted">Kategori</label>
                    <select name="kategori" class="form-select rounded-3">
                        <option value="kehadiran">Kehadiran / Alfa</option>
                        <option value="sikap_akhlak" selected>Sikap &amp; Akhlak</option>
                        <option value="belajar_materi">Belajar &amp; Materi</option>
                        <option value="keluarga">Keluarga</option>
                        <option value="sosial">Pergaulan / Sosial</option>
                        <option value="lainnya">Lainnya</option>
                    </select>
                </div>
            </div>
            <div class="mb-3">
                <label class="form-label small fw-semibold text-muted">Tingkat Prioritas</label>
                <div class="row g-2">
                    <?php foreach (['rendah' => ['Rendah', 'outline-secondary'], 'sedang' => ['Sedang', 'outline-warning'], 'tinggi' => ['Tinggi', 'outline-danger']] as $pv => $pInfo): ?>
                        <div class="col-4">
                            <input type="radio" class="btn-check" name="tingkat_prioritas" id="prio_<?= $pv ?>" value="<?= $pv ?>" <?= $pv === 'sedang' ? 'checked' : '' ?>>
                            <label class="btn btn-<?= $pInfo[1] ?> btn-sm w-100 rounded-3 fw-semibold" for="prio_<?= $pv ?>"><?= $pInfo[0] ?></label>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <div class="mb-3">
                <label class="form-label small fw-semibold text-muted">Judul Masalah *</label>
                <input type="text" name="judul_masalah" class="form-control rounded-3" required placeholder="cth: Kurang fokus / sering alfa">
            </div>
            <div class="mb-3">
                <label class="form-label small fw-semibold text-muted">Uraian Masalah *</label>
                <textarea name="deskripsi_masalah" class="form-control rounded-3" rows="3" required placeholder="Ceritakan detail permasalahan yang ditemui di kelas..."></textarea>
            </div>
            <button type="submit" name="save_lapor_bk" class="pg-save-btn">
                <i class="fas fa-paper-plane me-2"></i>Kirim Laporan ke BK
            </button>
        </form>
    <?php endif; ?>
</div>

<!-- Feed Riwayat Laporan Saya -->
<div class="d-flex justify-content-between align-items-center mb-2 px-1">
    <span class="small fw-bold text-muted">Riwayat Laporan &amp; Respon BK</span>
</div>

<?php if (empty($laporanSaya)): ?>
    <div class="pg-card p-4 text-center text-muted small">Belum ada laporan masalah yang Anda kirim.</div>
<?php else: ?>
    <?php foreach ($laporanSaya as $ls): ?>
        <div class="pg-student-card">
            <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                <div>
                    <div class="fw-bold" style="font-size: 15px;"><?= $ppg->escape($ls['nama_lengkap']) ?></div>
                    <div class="text-muted" style="font-size: 11px;">
                        <?= $ppg->escape(date('d M Y', strtotime($ls['tanggal']))) ?> · <?= $ppg->escape(PpgController::bkKategoriLabel($ls['kategori'])) ?>
                    </div>
                </div>
                <div class="text-end text-nowrap">
                    <span class="badge rounded-pill <?= PpgController::bkStatusBadge($ls['status']) ?>"><?= ucfirst($ppg->escape($ls['status'])) ?></span>
                    <span class="badge rounded-pill <?= PpgController::bkPrioritasBadge($ls['tingkat_prioritas']) ?>"><?= ucfirst($ppg->escape($ls['tingkat_prioritas'])) ?></span>
                </div>
            </div>
            <div class="fw-semibold small mb-1"><?= $ppg->escape($ls['judul_masalah']) ?></div>
            <div class="small text-muted"><?= nl2br($ppg->escape($ls['deskripsi_masalah'])) ?></div>
            <?php if (!empty($ls['balasan_pengajar'])): ?>
                <div class="mt-2 p-2 rounded-3 small" style="background: #eff6ff; border-left: 3px solid #2563eb; color: #1e3a8a;">
                    <strong><i class="fas fa-reply me-1"></i>Balasan BK<?= !empty($ls['balasan_oleh']) ? ' (' . $ppg->escape($ls['balasan_oleh']) . ')' : '' ?>:</strong>
                    <?= nl2br($ppg->escape($ls['balasan_pengajar'])) ?>
                </div>
            <?php endif; ?>
            <?php if (!empty($ls['tindak_lanjut'])): ?>
                <div class="mt-2 p-2 rounded-3 small" style="background: #ecfdf5; border-left: 3px solid #10b981; color: #065f46;">
                    <strong><i class="fas fa-check-circle me-1"></i>Tindak Lanjut BK:</strong> <?= nl2br($ppg->escape($ls['tindak_lanjut'])) ?>
                </div>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>
<?php endif; ?>
