<?php
// Modul Pengajar: Laporan Kegiatan Ekstrakurikuler (Dropdown + Inline Tambah Nama Eskul)
$eskulList = $ppg->getEskulList();
$myKelasEskul = $ppg->getJadwalForCurrentUser();
$laporanEskul = $ppg->getEskulLaporanSaya();
?>
<!-- Header Hero -->
<div class="pg-hero-card mb-3">
    <div class="d-flex justify-content-between align-items-center gap-2">
        <div>
            <div class="small opacity-75">Pengembangan Minat &amp; Bakat</div>
            <h5 class="fw-bold mb-0"><i class="fas fa-trophy me-2"></i>Laporan Ekstrakurikuler</h5>
        </div>
        <span class="badge bg-white text-dark rounded-pill px-3 py-2 fw-semibold" style="font-size: 11px;">
            <?= count($laporanEskul) ?> Laporan
        </span>
    </div>
</div>

<!-- Form Input Laporan Kegiatan Eskul -->
<div class="pg-card p-3 p-md-4 mb-3">
    <h6 class="fw-bold mb-3"><i class="fas fa-pen-to-square text-success me-2"></i>Input Kegiatan Ekstrakurikuler</h6>
    <form method="post" data-spa-form>
        <input type="hidden" name="csrf_token" id="eskul_csrf_token" value="<?= $ppg->escape($csrfToken) ?>">

        <!-- Nama Eskul: Dropdown List + Inline Tambah -->
        <div class="mb-3">
            <label class="form-label small fw-semibold text-muted">Nama Ekstrakurikuler *</label>
            <div class="input-group">
                <select name="eskul_nama" id="eskul_select" class="form-select rounded-start-3" required>
                    <option value="">-- Pilih Ekstrakurikuler --</option>
                    <?php foreach ($eskulList as $es): ?>
                        <option value="<?= $ppg->escape($es) ?>"><?= $ppg->escape($es) ?></option>
                    <?php endforeach; ?>
                </select>
                <button type="button" class="btn btn-outline-success rounded-end-3" onclick="toggleInlineEskul()" title="Tambah Nama Eskul Baru">
                    <i class="fas fa-plus"></i>
                </button>
            </div>
            <!-- Inline Add Nama Eskul -->
            <div id="inlineEskulWrap" class="mt-2 p-2 border rounded-3 bg-light d-none">
                <div class="input-group input-group-sm">
                    <input type="text" id="inlineEskulInput" class="form-control" placeholder="Nama eskul baru (cth: Panahan / Jurnalistik / Desain)" onkeydown="if(event.key==='Enter'){event.preventDefault();saveInlineEskul();}">
                    <button type="button" class="btn btn-success" id="inlineEskulSaveBtn" onclick="saveInlineEskul()">
                        <i class="fas fa-check me-1"></i>Tambah
                    </button>
                    <button type="button" class="btn btn-outline-secondary" onclick="toggleInlineEskul(false)">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
                <small id="inlineEskulMsg" class="d-block mt-1 text-muted" style="font-size: 11px;">Ketik nama eskul baru lalu tekan Enter atau klik Tambah.</small>
            </div>
        </div>

        <div class="row g-2 mb-3">
            <div class="col-6">
                <label class="form-label small fw-semibold text-muted">Tanggal Kegiatan *</label>
                <input type="date" name="tanggal" class="form-control rounded-3" required value="<?= date('Y-m-d') ?>">
            </div>
            <div class="col-6">
                <label class="form-label small fw-semibold text-muted">Jumlah Peserta Hadir</label>
                <input type="number" name="jumlah_peserta" class="form-control rounded-3" min="0" value="0" placeholder="cth: 15">
            </div>
        </div>

        <div class="row g-2 mb-3">
            <div class="col-6">
                <label class="form-label small fw-semibold text-muted">Kelas / Kelompok (opsional)</label>
                <select name="jadwal_id" class="form-select rounded-3">
                    <option value="0">Gabungan / Semua Kelas</option>
                    <?php $activeEskulJid = $ppg->getActiveJadwalId(); ?>
                    <?php foreach ($myKelasEskul as $mk): ?>
                        <option value="<?= (int)$mk['id'] ?>" <?= (int)$mk['id'] === $activeEskulJid ? 'selected' : '' ?>><?= $ppg->escape($mk['nama_kelas']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-6">
                <label class="form-label small fw-semibold text-muted">Tempat / Lokasi</label>
                <input type="text" name="tempat" class="form-control rounded-3" placeholder="cth: Halaman Masjid / Aula">
            </div>
        </div>

        <div class="mb-3">
            <label class="form-label small fw-semibold text-muted">Uraian Kegiatan *</label>
            <textarea name="deskripsi" class="form-control rounded-3" rows="3" required placeholder="Ceritakan materi latihan/kegiatan ekstrakurikuler yang dilaksanakan..."></textarea>
        </div>

        <div class="mb-3">
            <label class="form-label small fw-semibold text-muted">Hasil / Catatan / Evaluasi (opsional)</label>
            <input type="text" name="hasil_catatan" class="form-control rounded-3" placeholder="cth: Santri antusias, persiapan tampil pekan depan">
        </div>

        <button type="submit" name="save_eskul_laporan" class="pg-save-btn">
            <i class="fas fa-save me-2"></i>Simpan Laporan Ekstrakurikuler
        </button>
    </form>
</div>

<!-- Riwayat Laporan Ekstrakurikuler -->
<div class="d-flex justify-content-between align-items-center mb-2 px-1">
    <span class="small fw-bold text-muted">Riwayat Laporan Kegiatan Ekstrakurikuler</span>
</div>

<?php if (empty($laporanEskul)): ?>
    <div class="pg-card p-4 text-center text-muted small">Belum ada laporan kegiatan ekstrakurikuler yang dicatat.</div>
<?php else: ?>
    <?php foreach ($laporanEskul as $le): ?>
        <div class="pg-student-card">
            <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                <div>
                    <span class="badge bg-success mb-1"><i class="fas fa-trophy me-1"></i><?= $ppg->escape($le['eskul_nama']) ?></span>
                    <?php if (!empty($le['nama_kelas'])): ?>
                        <span class="badge bg-light text-dark border mb-1"><?= $ppg->escape($le['nama_kelas']) ?></span>
                    <?php endif; ?>
                    <div class="text-muted" style="font-size: 11px;">
                        <i class="far fa-calendar me-1"></i><?= $ppg->escape(date('d M Y', strtotime($le['tanggal']))) ?>
                        · <i class="fas fa-users me-1"></i><?= (int)$le['jumlah_peserta'] ?> peserta
                        <?= !empty($le['tempat']) ? ' · ' . $ppg->escape($le['tempat']) : '' ?>
                    </div>
                </div>
                <a href="ppg_pengajar.php?delete_eskul=<?= (int)$le['id'] ?>&token=<?= urlencode($csrfToken) ?>"
                   data-spa-delete data-spa-confirm="Hapus laporan kegiatan ekstrakurikuler ini?"
                   class="btn btn-sm btn-outline-danger py-0 px-2" title="Hapus Laporan">
                    <i class="fas fa-trash"></i>
                </a>
            </div>
            <div class="small text-dark mb-1"><?= nl2br($ppg->escape($le['deskripsi'])) ?></div>
            <?php if (!empty($le['hasil_catatan'])): ?>
                <div class="mt-2 p-2 rounded-3 small" style="background: #f3faf6; border-left: 3px solid #0f4c3a; color: #0f4c3a;">
                    <strong>Hasil / Catatan:</strong> <?= $ppg->escape($le['hasil_catatan']) ?>
                </div>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>
<?php endif; ?>
