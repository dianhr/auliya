<?php
// Modul Admin: Rekap Usulan & Laporan Bahan Forum Musyawaroh PPG
$fStatus = trim($_GET['status'] ?? '');
$fKategori = trim($_GET['kategori'] ?? '');
$fSearch = trim($_GET['q'] ?? '');

$summary = $ppg->getMusyawarohSummary();
$usulanList = $ppg->getMusyawarohUsulan($fStatus, $fKategori, $fSearch, false);
$kategoriList = PpgController::musyawarohKategoriList();
$exportRows = [];
foreach ($usulanList as $i => $u) {
    $exportRows[] = [
        'no' => $i + 1,
        'tanggal' => $u['tanggal_usulan'],
        'periode' => $u['periode_musyawaroh'] ?: '-',
        'pengusul' => $u['pengusul_nama'],
        'kelas' => $u['nama_kelas'] ?: 'Umum',
        'kategori' => PpgController::musyawarohKategoriLabel($u['kategori']),
        'prioritas' => ucfirst($u['prioritas']),
        'judul' => $u['judul_usulan'],
        'uraian' => $u['uraian_usulan'],
        'solusi' => $u['solusi_saran'] ?: '-',
        'status' => PpgController::musyawarohStatusLabel($u['status']),
        'keputusan' => $u['keputusan_musyawaroh'] ?: '-',
    ];
}
?>
<!-- Kop Cetak Resmi (Hanya Tampil Saat Cetak Format F4) -->
<div class="d-none d-print-block text-center mb-3 pb-2 border-bottom border-2 border-dark">
    <div class="fw-bold" style="font-size: 14px;">PONDOK PESANTREN PENDIDIKAN REMAJA AULIYA</div>
    <div class="fw-bold" style="font-size: 13px;">REKAP USULAN &amp; BAHAN MATERI FORUM MUSYAWAROH PPG</div>
    <div style="font-size: 10.5px;">Dicetak pada <?= date('d/m/Y H:i') ?> WIB · Total <?= count($usulanList) ?> Usulan</div>
</div>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
    <div>
        <h4 class="fw-bold mb-1"><i class="fas fa-handshake text-success me-2"></i>Rekap Usulan Musyawaroh PPG</h4>
        <p class="text-muted small mb-0">Daftar usulan bahan materi dari para pengajar untuk diagendakan, dibahas, dan dilaporkan di forum musyawaroh.</p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <button type="button" class="btn btn-sm btn-outline-success"
                onclick='exportMusyawarohExcel(<?= json_encode($exportRows, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>)'>
            <i class="fas fa-file-excel me-1"></i> Export Excel
        </button>
        <button type="button" class="btn btn-sm btn-ppg" onclick="window.print()">
            <i class="fas fa-print me-1"></i> Cetak Laporan Forum (F4)
        </button>
    </div>
</div>

<!-- Ringkasan Status -->
<div class="row g-3 mb-3">
    <div class="col-6 col-md-3">
        <div class="stat-card">
            <div class="small text-muted">Total Usulan</div>
            <div class="fs-4 fw-bold text-dark"><?= (int)$summary['total'] ?></div>
            <small class="text-muted" style="font-size: 11px;">Semua periode</small>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="stat-card" style="border-top-color: #d97706;">
            <div class="small text-muted">Usulan Baru</div>
            <div class="fs-4 fw-bold text-warning"><?= (int)$summary['baru'] ?></div>
            <small class="text-muted" style="font-size: 11px;">Menunggu diagendakan</small>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="stat-card" style="border-top-color: #2563eb;">
            <div class="small text-muted">Siap Forum</div>
            <div class="fs-4 fw-bold text-primary"><?= (int)$summary['diagendakan'] + (int)$summary['dibahas'] ?></div>
            <small class="text-muted" style="font-size: 11px;">Diagendakan / dibahas</small>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="stat-card" style="border-top-color: #16a34a;">
            <div class="small text-muted">Diputuskan / Selesai</div>
            <div class="fs-4 fw-bold text-success"><?= (int)$summary['selesai'] ?></div>
            <small class="text-muted" style="font-size: 11px;">Ada notulensi keputusan</small>
        </div>
    </div>
</div>

<!-- Filter Rekap -->
<div class="card card-clean p-3 mb-3">
    <form method="get" data-spa-filter class="row g-2 align-items-end">
        <input type="hidden" name="page" value="musyawaroh">
        <div class="col-md-3">
            <label class="form-label small fw-semibold mb-1">Status Forum</label>
            <select name="status" class="form-select form-select-sm" onchange="this.form.requestSubmit ? this.form.requestSubmit() : this.form.dispatchEvent(new Event('submit',{cancelable:true,bubbles:true}))">
                <option value="">Semua Status</option>
                <option value="baru" <?= $fStatus === 'baru' ? 'selected' : '' ?>>Usulan Baru</option>
                <option value="diagendakan" <?= $fStatus === 'diagendakan' ? 'selected' : '' ?>>Diagendakan Forum</option>
                <option value="dibahas" <?= $fStatus === 'dibahas' ? 'selected' : '' ?>>Sedang Dibahas</option>
                <option value="selesai" <?= $fStatus === 'selesai' ? 'selected' : '' ?>>Diputuskan / Selesai</option>
                <option value="ditunda" <?= $fStatus === 'ditunda' ? 'selected' : '' ?>>Ditunda</option>
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label small fw-semibold mb-1">Kategori</label>
            <select name="kategori" class="form-select form-select-sm" onchange="this.form.requestSubmit ? this.form.requestSubmit() : this.form.dispatchEvent(new Event('submit',{cancelable:true,bubbles:true}))">
                <option value="">Semua Kategori</option>
                <?php foreach ($kategoriList as $kKode => $kLabel): ?>
                    <option value="<?= $ppg->escape($kKode) ?>" <?= $fKategori === $kKode ? 'selected' : '' ?>><?= $ppg->escape($kLabel) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-4">
            <label class="form-label small fw-semibold mb-1">Cari Judul / Pengusul / Periode</label>
            <input type="text" name="q" class="form-control form-control-sm" value="<?= $ppg->escape($fSearch) ?>" placeholder="Ketik kata kunci...">
        </div>
        <div class="col-md-2">
            <button type="submit" class="btn btn-sm btn-ppg w-100"><i class="fas fa-filter me-1"></i> Filter</button>
        </div>
    </form>
</div>

<!-- Tabel Rekap Usulan -->
<div class="card card-clean p-3">
    <?php if (empty($usulanList)): ?>
        <div class="text-center text-muted py-4 small">
            <i class="fas fa-handshake fa-2x mb-2 opacity-50"></i>
            <div>Belum ada usulan materi musyawaroh sesuai filter ini.</div>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover align-top mb-0">
                <thead class="table-light">
                    <tr>
                        <th style="width: 36px;">No</th>
                        <th style="width: 170px;">Pengusul &amp; Periode</th>
                        <th>Pokok Bahasan &amp; Uraian Usulan</th>
                        <th style="width: 140px;">Status</th>
                        <th style="width: 220px;">Keputusan Musyawaroh</th>
                        <th class="text-end d-print-none" style="width: 130px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($usulanList as $idx => $u): ?>
                        <tr>
                            <td class="small text-muted"><?= $idx + 1 ?></td>
                            <td class="small">
                                <div class="fw-bold"><?= $ppg->escape($u['pengusul_nama']) ?></div>
                                <div class="text-muted" style="font-size: 11px;">
                                    <?= $ppg->escape(date('d M Y', strtotime($u['tanggal_usulan']))) ?>
                                </div>
                                <?php if (!empty($u['nama_kelas'])): ?>
                                    <span class="badge bg-success bg-opacity-10 text-success border border-success-subtle mt-1" style="font-size: 10px;">
                                        <?= $ppg->escape($u['nama_kelas']) ?>
                                    </span>
                                <?php endif; ?>
                                <?php if (!empty($u['periode_musyawaroh'])): ?>
                                    <div class="text-muted mt-1" style="font-size: 11px;">
                                        <i class="fas fa-calendar-check me-1"></i><?= $ppg->escape($u['periode_musyawaroh']) ?>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td class="small">
                                <div class="d-flex flex-wrap align-items-center gap-1 mb-1">
                                    <span class="badge <?= PpgController::musyawarohPrioritasBadge($u['prioritas']) ?>" style="font-size: 10px;">
                                        <?= strtoupper($ppg->escape($u['prioritas'])) ?>
                                    </span>
                                    <span class="badge bg-light text-dark border fw-normal" style="font-size: 10px;">
                                        <?= $ppg->escape(PpgController::musyawarohKategoriLabel($u['kategori'])) ?>
                                    </span>
                                </div>
                                <div class="fw-bold text-dark mb-1"><?= $ppg->escape($u['judul_usulan']) ?></div>
                                <div class="text-dark" style="line-height: 1.45;"><?= nl2br($ppg->escape($u['uraian_usulan'])) ?></div>
                                <?php if (!empty($u['solusi_saran'])): ?>
                                    <div class="text-muted mt-1 p-2 rounded bg-light border" style="font-size: 11.5px;">
                                        <strong>Saran Pengajar:</strong> <?= nl2br($ppg->escape($u['solusi_saran'])) ?>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td class="small">
                                <span class="badge rounded-pill <?= PpgController::musyawarohStatusBadge($u['status']) ?>">
                                    <?= PpgController::musyawarohStatusLabel($u['status']) ?>
                                </span>
                            </td>
                            <td class="small">
                                <?php if (!empty($u['keputusan_musyawaroh'])): ?>
                                    <div class="text-success fw-semibold mb-1" style="font-size: 11px;">
                                        <i class="fas fa-gavel me-1"></i><?= $ppg->escape($u['dibahas_oleh'] ?: 'Admin PPG') ?>
                                    </div>
                                    <div><?= nl2br($ppg->escape($u['keputusan_musyawaroh'])) ?></div>
                                <?php else: ?>
                                    <span class="text-muted fst-italic">Belum ada keputusan</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end text-nowrap d-print-none">
                                <button type="button" class="btn btn-sm btn-outline-success"
                                        onclick='openMusyawarohModal(<?= json_encode($u, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>)'
                                        title="Agendakan / Catat Keputusan">
                                    <i class="fas fa-gavel me-1"></i>Proses
                                </button>
                                <a href="ppg_admin.php?delete_musyawaroh=<?= (int)$u['id'] ?>&token=<?= urlencode($csrfToken) ?>"
                                   data-spa-delete="Hapus usulan musyawaroh ini?"
                                   class="btn btn-sm btn-outline-danger" title="Hapus">
                                    <i class="fas fa-trash"></i>
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>

    <!-- Blok Tanda Tangan Cetak Forum (Hanya Muncul Saat Print F4) -->
    <div class="d-none d-print-flex justify-content-between mt-4 pt-3" style="font-size: 11px;">
        <div class="text-center" style="width: 38%;">
            <div>Mengetahui,</div>
            <div class="fw-bold mb-5">Ketua PPG Pondok Pesantren Auliya</div>
            <div class="border-top border-dark pt-1">( ........................................... )</div>
        </div>
        <div class="text-center" style="width: 38%;">
            <div>Notulis / Admin PPG,</div>
            <div class="fw-bold mb-5"><?= $ppg->escape($currentUser['nama_lengkap'] ?? 'Admin PPG') ?></div>
            <div class="border-top border-dark pt-1">( ........................................... )</div>
        </div>
    </div>
</div>

<!-- Modal Proses & Keputusan Forum Musyawaroh -->
<div class="modal fade" id="musyawarohModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <form method="post" data-spa-form class="modal-content">
            <input type="hidden" name="csrf_token" value="<?= $ppg->escape($csrfToken) ?>">
            <input type="hidden" name="id" id="ms_id" value="0">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-gavel me-2"></i>Proses &amp; Keputusan Forum Musyawaroh</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="p-3 rounded-3 bg-light border mb-3 small">
                    <div class="fw-bold text-dark mb-1" id="ms_judul">-</div>
                    <div class="text-muted mb-2" id="ms_meta">-</div>
                    <div id="ms_uraian" class="text-dark"></div>
                </div>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Status Pembahasan *</label>
                        <select name="status" id="ms_status" class="form-select">
                            <option value="baru">Usulan Baru</option>
                            <option value="diagendakan">Diagendakan Forum</option>
                            <option value="dibahas">Sedang Dibahas</option>
                            <option value="selesai">Diputuskan / Selesai</option>
                            <option value="ditunda">Ditunda</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Periode / Nama Forum</label>
                        <input type="text" name="periode_musyawaroh" id="ms_periode" class="form-control" placeholder="cth: Musyawaroh Bulanan Jan 2027">
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Notulensi / Keputusan Musyawaroh</label>
                        <textarea name="keputusan_musyawaroh" id="ms_keputusan" class="form-control" rows="4"
                                  placeholder="Tuliskan hasil kesepakatan/keputusan forum musyawaroh (akan tampil juga di dashboard pengajar pengusul)..."></textarea>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                <button type="submit" name="update_musyawaroh_keputusan" class="btn btn-ppg btn-sm px-3">
                    <i class="fas fa-save me-1"></i> Simpan Keputusan
                </button>
            </div>
        </form>
    </div>
</div>
