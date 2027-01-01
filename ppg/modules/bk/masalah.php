<?php
// Modul BK: Catatan Masalah & Pembinaan
$bkBulan = $_GET['bulan'] ?? date('Y-m');
if (!preg_match('/^\d{4}-\d{2}$/', $bkBulan)) $bkBulan = date('Y-m');
$bkJenjang = $_GET['jenjang'] ?? '';
$bkStatus = $_GET['status'] ?? '';
$bkPrioritas = $_GET['prioritas'] ?? '';
$bkKategori = $_GET['kategori'] ?? '';
$bkStats = $ppg->getBkStats($bkBulan);
$bkCatatanList = $ppg->getBkCatatan($bkStatus, $bkPrioritas, $bkKategori, $bkJenjang);
$pesertaBkList = $ppg->getPeserta('', 'aktif', '');
?>
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
    <div>
        <h4 class="fw-bold mb-1">Catatan Masalah &amp; Pembinaan BK</h4>
        <p class="text-muted small mb-0">Kelola laporan masalah santri dan catat tindak lanjut pembinaan.</p>
    </div>
    <button class="btn btn-ppg" data-bs-toggle="modal" data-bs-target="#bkModal" onclick="resetBkForm()">
        <i class="fas fa-plus me-1"></i> Input Masalah BK
    </button>
</div>

<div class="row g-2 g-md-3 mb-4">
    <div class="col-6 col-xl-3">
        <div class="card stat-card p-3">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <div class="text-muted small">Kehadiran Perhatian</div>
                    <div class="fs-3 fw-bold text-danger"><?= (int)$bkStats['perhatian_kehadiran'] ?></div>
                    <small class="text-muted">Bulan <?= $ppg->escape($bkBulan) ?></small>
                </div>
                <div class="stat-icon bg-danger bg-opacity-10 text-danger"><i class="fas fa-user-clock"></i></div>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card stat-card p-3">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <div class="text-muted small">Masalah Baru</div>
                    <div class="fs-3 fw-bold"><?= (int)$bkStats['baru'] ?></div>
                    <small class="text-muted">Perlu ditindaklanjuti</small>
                </div>
                <div class="stat-icon bg-warning bg-opacity-10 text-warning"><i class="fas fa-circle-exclamation"></i></div>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card stat-card p-3">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <div class="text-muted small">Sedang Dipantau</div>
                    <div class="fs-3 fw-bold"><?= (int)$bkStats['dipantau'] ?></div>
                    <small class="text-muted">Proses pembinaan</small>
                </div>
                <div class="stat-icon bg-info bg-opacity-10 text-info"><i class="fas fa-eye"></i></div>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card stat-card p-3">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <div class="text-muted small">Selesai</div>
                    <div class="fs-3 fw-bold text-success"><?= (int)$bkStats['selesai'] ?></div>
                    <small class="text-muted">Tuntas dibina</small>
                </div>
                <div class="stat-icon bg-success bg-opacity-10 text-success"><i class="fas fa-check-circle"></i></div>
            </div>
        </div>
    </div>
</div>

<div class="card card-clean p-3 mb-3">
    <form method="get" data-spa-filter class="row g-2 align-items-end">
        <input type="hidden" name="page" value="masalah">
        <div class="col-6 col-md-2">
            <label class="form-label small mb-1">Status</label>
            <select name="status" class="form-select form-select-sm">
                <option value="">Semua</option>
                <option value="baru" <?= $bkStatus === 'baru' ? 'selected' : '' ?>>Baru</option>
                <option value="dipantau" <?= $bkStatus === 'dipantau' ? 'selected' : '' ?>>Dipantau</option>
                <option value="selesai" <?= $bkStatus === 'selesai' ? 'selected' : '' ?>>Selesai</option>
            </select>
        </div>
        <div class="col-6 col-md-2">
            <label class="form-label small mb-1">Prioritas</label>
            <select name="prioritas" class="form-select form-select-sm">
                <option value="">Semua</option>
                <option value="tinggi" <?= $bkPrioritas === 'tinggi' ? 'selected' : '' ?>>Tinggi</option>
                <option value="sedang" <?= $bkPrioritas === 'sedang' ? 'selected' : '' ?>>Sedang</option>
                <option value="rendah" <?= $bkPrioritas === 'rendah' ? 'selected' : '' ?>>Rendah</option>
            </select>
        </div>
        <div class="col-6 col-md-3">
            <label class="form-label small mb-1">Kategori</label>
            <select name="kategori" class="form-select form-select-sm">
                <option value="">Semua Kategori</option>
                <option value="kehadiran" <?= $bkKategori === 'kehadiran' ? 'selected' : '' ?>>Kehadiran / Alfa</option>
                <option value="sikap_akhlak" <?= $bkKategori === 'sikap_akhlak' ? 'selected' : '' ?>>Sikap &amp; Akhlak</option>
                <option value="belajar_materi" <?= $bkKategori === 'belajar_materi' ? 'selected' : '' ?>>Belajar &amp; Materi</option>
                <option value="keluarga" <?= $bkKategori === 'keluarga' ? 'selected' : '' ?>>Keluarga</option>
                <option value="sosial" <?= $bkKategori === 'sosial' ? 'selected' : '' ?>>Pergaulan / Sosial</option>
                <option value="lainnya" <?= $bkKategori === 'lainnya' ? 'selected' : '' ?>>Lainnya</option>
            </select>
        </div>
        <div class="col-6 col-md-3">
            <label class="form-label small mb-1">Jenjang</label>
            <select name="jenjang" class="form-select form-select-sm">
                <?= PpgController::renderJenjangOptionsHtml($bkJenjang, false, 'Semua Jenjang') ?>
            </select>
        </div>
        <div class="col-12 col-md-2 d-flex gap-1">
            <button type="submit" class="btn btn-ppg btn-sm w-100">Filter</button>
            <a href="ppg_bk.php?page=masalah" data-spa-link class="btn btn-outline-secondary btn-sm">Reset</a>
        </div>
    </form>
</div>

<div class="card card-clean p-3">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Tanggal</th>
                    <th>Santri &amp; Orang Tua</th>
                    <th>Masalah &amp; Tindak Lanjut</th>
                    <th>Prioritas / Status</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($bkCatatanList)): ?>
                    <tr><td colspan="5" class="text-center text-muted py-4">Belum ada catatan masalah BK.</td></tr>
                <?php else: ?>
                    <?php foreach ($bkCatatanList as $b): ?>
                        <tr>
                            <td class="small text-nowrap"><?= $ppg->escape(date('d M Y', strtotime($b['tanggal']))) ?></td>
                            <td class="small">
                                <div class="fw-semibold"><?= $ppg->escape($b['nama_lengkap']) ?></div>
                                <span class="badge <?= PpgController::jenjangBadgeClass($b['jenjang']) ?>"><?= PpgController::jenjangLabel($b['jenjang']) ?></span>
                                <?php if (!empty($b['nama_kelas_santri']) || !empty($b['nama_pengajar_kelas'])): ?>
                                    <div class="text-muted mt-1" style="font-size: 11px;">
                                        <i class="fas fa-chalkboard-user text-success me-1"></i>
                                        <?= $ppg->escape($b['nama_kelas_santri'] ?: '-') ?>
                                        <?= !empty($b['nama_pengajar_kelas']) ? ' · ' . $ppg->escape($b['nama_pengajar_kelas']) : '' ?>
                                    </div>
                                <?php endif; ?>
                                <?php if (!empty($b['nama_orangtua']) || !empty($b['no_hp_orangtua'])): ?>
                                    <div class="text-muted mt-1" style="font-size: 11px;">
                                        Ortu: <?= $ppg->escape($b['nama_orangtua'] ?: '-') ?>
                                        <?= !empty($b['no_hp_orangtua']) ? ' (' . $ppg->escape($b['no_hp_orangtua']) . ')' : '' ?>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td class="small">
                                <span class="badge bg-light text-dark border mb-1"><?= $ppg->escape(PpgController::bkKategoriLabel($b['kategori'])) ?></span>
                                <?php if (!empty($b['dicatat_oleh'])): ?>
                                    <span class="badge bg-info bg-opacity-10 text-dark border border-info-subtle mb-1">Pelapor: <?= $ppg->escape($b['dicatat_oleh']) ?></span>
                                <?php endif; ?>
                                <div class="fw-semibold"><?= $ppg->escape($b['judul_masalah']) ?></div>
                                <div class="text-muted"><?= nl2br($ppg->escape($b['deskripsi_masalah'])) ?></div>
                                <?php if (!empty($b['tindak_lanjut'])): ?>
                                    <div class="mt-1 p-2 rounded bg-light border-start border-3 border-success">
                                        <strong>Tindak Lanjut:</strong> <?= nl2br($ppg->escape($b['tindak_lanjut'])) ?>
                                    </div>
                                <?php endif; ?>
                                <?php if (!empty($b['balasan_pengajar'])): ?>
                                    <div class="mt-1 p-2 rounded border-start border-3 border-primary" style="background: #eff6ff;">
                                        <div class="fw-semibold text-primary" style="font-size: 11px;">
                                            <i class="fas fa-reply me-1"></i>Balasan ke Pengajar<?= !empty($b['balasan_oleh']) ? ' (' . $ppg->escape($b['balasan_oleh']) . ')' : '' ?>
                                            <?= !empty($b['balasan_at']) ? ' · ' . $ppg->escape(date('d M Y H:i', strtotime($b['balasan_at']))) : '' ?>
                                        </div>
                                        <div><?= nl2br($ppg->escape($b['balasan_pengajar'])) ?></div>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td class="small text-nowrap">
                                <div><span class="badge <?= PpgController::bkPrioritasBadge($b['tingkat_prioritas']) ?>"><?= ucfirst($ppg->escape($b['tingkat_prioritas'])) ?></span></div>
                                <div class="mt-1"><span class="badge <?= PpgController::bkStatusBadge($b['status']) ?>"><?= ucfirst($ppg->escape($b['status'])) ?></span></div>
                            </td>
                            <td class="text-end text-nowrap">
                                <?php
                                $mWaNum = preg_replace('/[^0-9]/', '', (string)($b['no_hp_orangtua'] ?? ''));
                                if (strpos($mWaNum, '0') === 0) $mWaNum = '62' . substr($mWaNum, 1);
                                ?>
                                <?php if ($mWaNum !== ''):
                                    $mOrtu = !empty($b['nama_orangtua']) ? $b['nama_orangtua'] : 'Wali Santri';
                                    $mWaText = $ppg->renderWaTemplate('wa_tpl_masalah', [
                                        'nama_ortu' => $mOrtu,
                                        'nama_santri' => $b['nama_lengkap'],
                                        'judul_masalah' => $b['judul_masalah'],
                                    ]);
                                ?>
                                    <a href="https://wa.me/<?= $ppg->escape($mWaNum) ?>?text=<?= urlencode($mWaText) ?>"
                                       target="_blank" rel="noopener" class="btn btn-sm btn-success" title="Hubungi Orang Tua via WhatsApp">
                                        <i class="fab fa-whatsapp"></i><span class="d-none d-xl-inline ms-1">WA Ortu</span>
                                    </a>
                                <?php endif; ?>
                                <button class="btn btn-sm btn-outline-success" onclick='openReplyPengajar(<?= json_encode($b, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>)' title="Balas ke Dashboard Pengajar">
                                    <i class="fas fa-reply"></i><span class="d-none d-xl-inline ms-1">Balas</span>
                                </button>
                                <button class="btn btn-sm btn-outline-primary" onclick='editBk(<?= json_encode($b, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>)' title="Edit / Tindak Lanjut">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <a href="ppg_bk.php?delete_bk=<?= (int)$b['id'] ?>&token=<?= urlencode($csrfToken) ?>" data-spa-delete data-spa-confirm="Hapus catatan BK ini?" class="btn btn-sm btn-outline-danger" title="Hapus">
                                    <i class="fas fa-trash"></i>
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php include __DIR__ . '/_modal.php'; ?>
