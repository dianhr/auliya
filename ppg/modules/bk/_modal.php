<!-- Modal Input / Edit Masalah BK -->
<div class="modal fade" id="bkModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <form method="post" data-spa-form class="modal-content">
            <input type="hidden" name="csrf_token" value="<?= $ppg->escape($csrfToken) ?>">
            <input type="hidden" name="id" id="bk_id" value="0">
            <input type="hidden" name="return_page" value="<?= $ppg->escape($page ?? 'masalah') ?>">
            <div class="modal-header">
                <h5 class="modal-title" id="bkModalTitle">Input Masalah / Catatan BK</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-md-7">
                        <label class="form-label small fw-semibold">Santri PPG *</label>
                        <select name="peserta_id" id="bk_peserta_id" class="form-select" required>
                            <option value="">-- Pilih Santri --</option>
                            <?php foreach ($pesertaBkList as $pb): ?>
                                <option value="<?= (int)$pb['id'] ?>"><?= $ppg->escape($pb['nama_lengkap']) ?> (<?= PpgController::jenjangLabel($pb['jenjang']) ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-5">
                        <label class="form-label small fw-semibold">Tanggal *</label>
                        <input type="date" name="tanggal" id="bk_tanggal" class="form-control" required value="<?= date('Y-m-d') ?>">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Kategori Masalah</label>
                        <select name="kategori" id="bk_kategori" class="form-select">
                            <option value="kehadiran">Kehadiran / Alfa</option>
                            <option value="sikap_akhlak">Sikap &amp; Akhlak</option>
                            <option value="belajar_materi">Belajar &amp; Materi</option>
                            <option value="keluarga">Keluarga / Lingkungan</option>
                            <option value="sosial">Pergaulan / Sosial</option>
                            <option value="lainnya">Lainnya</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Tingkat Prioritas</label>
                        <select name="tingkat_prioritas" id="bk_prioritas" class="form-select">
                            <option value="rendah">Rendah</option>
                            <option value="sedang" selected>Sedang</option>
                            <option value="tinggi">Tinggi</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Status Penanganan</label>
                        <select name="status" id="bk_status" class="form-select">
                            <option value="baru">Baru</option>
                            <option value="dipantau">Dipantau</option>
                            <option value="selesai">Selesai</option>
                        </select>
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Judul Masalah *</label>
                        <input type="text" name="judul_masalah" id="bk_judul" class="form-control" required>
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Uraian Masalah *</label>
                        <textarea name="deskripsi_masalah" id="bk_deskripsi" class="form-control" rows="3" required></textarea>
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Rencana / Hasil Tindak Lanjut BK</label>
                        <textarea name="tindak_lanjut" id="bk_tindak_lanjut" class="form-control" rows="2"></textarea>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                <button type="submit" name="save_bk" class="btn btn-ppg">Simpan Catatan BK</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Balas BK ke Dashboard Guru / Pengajar Kelas -->
<div class="modal fade" id="bkReplyModal" tabindex="-1">
    <div class="modal-dialog">
        <form method="post" data-spa-form class="modal-content">
            <input type="hidden" name="csrf_token" value="<?= $ppg->escape($csrfToken) ?>">
            <input type="hidden" name="id" id="bkr_id" value="0">
            <input type="hidden" name="return_page" value="<?= $ppg->escape($page ?? 'masalah') ?>">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-reply text-success me-2"></i>Balas ke Pengajar Kelas</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="p-2 rounded bg-light border mb-3 small">
                    <div class="fw-bold" id="bkr_santri">-</div>
                    <div class="text-muted" id="bkr_kelas_pengajar">-</div>
                    <div class="mt-1 pt-1 border-top text-dark" id="bkr_judul">-</div>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Pesan / Arahan Balasan ke Dashboard Pengajar *</label>
                    <textarea name="balasan_pengajar" id="bkr_balasan" class="form-control" rows="4" required placeholder="Tuliskan balasan, hasil konseling, atau arahan pendampingan untuk pengajar kelas siswa ini..."></textarea>
                    <small class="text-muted">Pesan ini akan langsung tampil di <strong>Portal Pengajar → Lapor &amp; Pesan BK</strong> untuk pengajar kelas santri tersebut.</small>
                </div>
                <div class="mb-1">
                    <label class="form-label small fw-semibold">Sekaligus Perbarui Status Penanganan</label>
                    <select name="status" id="bkr_status" class="form-select form-select-sm">
                        <option value="dipantau">Dipantau (Dalam Pembinaan)</option>
                        <option value="selesai">Selesai (Tuntas)</option>
                        <option value="baru">Tetap Baru</option>
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                <button type="submit" name="reply_bk_pengajar" class="btn btn-success"><i class="fas fa-paper-plane me-1"></i> Kirim ke Pengajar</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Edit Template Pesan WhatsApp BK -->
<?php $waTplsModal = $ppg->getWaTemplates(); ?>
<div class="modal fade" id="waTemplateModal" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <form method="post" data-spa-form class="modal-content">
            <input type="hidden" name="csrf_token" value="<?= $ppg->escape($csrfToken) ?>">
            <input type="hidden" name="return_page" value="<?= $ppg->escape($page ?? 'beranda') ?>">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fab fa-whatsapp me-2"></i>Edit Template Pesan WhatsApp BP/BK</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-light border small py-2 mb-3">
                    <strong>Variabel Otomatis yang Tersedia:</strong>
                    <div class="d-flex flex-wrap gap-1 mt-1">
                        <?php foreach (['{nama_ortu}', '{nama_santri}', '{kelas}', '{tanggal}', '{status}', '{alfa}', '{persen_hadir}', '{judul_masalah}', '{catatan}', '{saran}'] as $varTag): ?>
                            <code class="px-1 bg-white border rounded"><?= $varTag ?></code>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label small fw-semibold">1. Template Tidak Hadir Harian (Izin / Sakit / Alfa)</label>
                    <textarea name="wa_tpl_harian" class="form-control form-control-sm" rows="6" required><?= $ppg->escape($waTplsModal['wa_tpl_harian']) ?></textarea>
                </div>

                <div class="mb-3">
                    <label class="form-label small fw-semibold">2. Template Tidak Hadir Beberapa Hari (AWS Machine Learning / Kehadiran Bermasalah)</label>
                    <textarea name="wa_tpl_berulang" class="form-control form-control-sm" rows="7" required><?= $ppg->escape($waTplsModal['wa_tpl_berulang']) ?></textarea>
                </div>

                <div class="mb-1">
                    <label class="form-label small fw-semibold">3. Template Koordinasi Catatan Masalah BK</label>
                    <textarea name="wa_tpl_masalah" class="form-control form-control-sm" rows="5" required><?= $ppg->escape($waTplsModal['wa_tpl_masalah']) ?></textarea>
                </div>
            </div>
            <div class="modal-footer d-flex justify-content-between">
                <button type="submit" name="save_wa_templates" value="1" onclick="this.form.insertAdjacentHTML('beforeend','<input type=hidden name=reset_wa_templates value=1>')" class="btn btn-outline-secondary btn-sm">
                    <i class="fas fa-rotate-left me-1"></i> Reset Default
                </button>
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" name="save_wa_templates" value="1" class="btn btn-ppg btn-sm">
                        <i class="fas fa-save me-1"></i> Simpan Template WA
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>
