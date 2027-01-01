<?php
// Modul Admin Setting PPG Langkah 3: Mapping / Enroll Anggota Kelas
// Tampil langsung daftar semua kelas, dengan tombol "Enroll Siswa" (Modal) pada setiap kelas.
$mappingOverview = $ppg->getMappingOverview();
$semuaPesertaAktif = $ppg->getPeserta('', 'aktif', '');
?>
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
    <div>
        <h4 class="fw-bold mb-1">Mapping &amp; Enroll Anggota Kelas</h4>
        <p class="text-muted small mb-0">Langkah 3: Daftar seluruh kelas PPG. Klik tombol <strong>Enroll Siswa</strong> pada setiap kelas untuk memilih murid yang masuk ke kelas tersebut.</p>
    </div>
    <a data-spa-link href="ppg_admin.php?page=peserta" class="btn btn-outline-success btn-sm">
        <i class="fas fa-user-plus me-1"></i> Kelola Data Murid PPG
    </a>
</div>

<?php if (empty($mappingOverview)): ?>
    <div class="card card-clean p-4 text-center text-muted">
        Belum ada Nama Kelas. Tambahkan kelas (PAUD s.d. Pra Nikah) terlebih dahulu di <a data-spa-link href="ppg_admin.php?page=setting_ppg&step=2">Langkah 2: Setting Kelas</a>.
    </div>
<?php else: ?>
    <!-- Daftar Semua Kelas + Tombol Enroll Siswa di Tiap Kelas -->
    <div class="card card-clean p-3">
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
            <h6 class="fw-bold mb-0"><i class="fas fa-school me-2 text-success"></i>Daftar Kelas PPG (<?= count($mappingOverview) ?> Kelas)</h6>
            <span class="badge bg-success bg-opacity-10 text-success border border-success-subtle">
                Total Murid Aktif: <?= count($semuaPesertaAktif) ?>
            </span>
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th style="width: 40px;">#</th>
                        <th>Nama Kelas &amp; Jenjang</th>
                        <th>Pengajar &amp; Jadwal</th>
                        <th>Murid Ter-enroll</th>
                        <th class="text-end" style="width: 155px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($mappingOverview as $idx => $mo):
                        $anggotaIds = array_map(function($ag) { return (int)$ag['peserta_id']; }, $mo['anggota']);
                        $enrollPayload = [
                            'id' => (int)$mo['id'],
                            'nama_kelas' => $mo['nama_kelas'],
                            'jenjang' => $mo['jenjang'],
                            'jenjang_label' => PpgController::jenjangLabel($mo['jenjang']),
                            'nama_pengajar' => $mo['nama_pengajar'] ?: 'Belum diatur',
                            'jadwal' => trim(($mo['hari'] ?: '-') . ', ' . substr($mo['jam_mulai'] ?? '00:00', 0, 5) . '–' . substr($mo['jam_selesai'] ?? '00:00', 0, 5)),
                            'anggota_ids' => $anggotaIds,
                        ];
                    ?>
                        <tr>
                            <td class="small text-muted"><?= $idx + 1 ?></td>
                            <td class="small">
                                <div class="fw-bold"><?= $ppg->escape($mo['nama_kelas']) ?></div>
                                <span class="badge <?= PpgController::jenjangBadgeClass($mo['jenjang']) ?> mt-1"><?= PpgController::jenjangLabel($mo['jenjang']) ?></span>
                            </td>
                            <td class="small">
                                <div class="fw-semibold"><?= $mo['nama_pengajar'] ? $ppg->escape($mo['nama_pengajar']) : '<span class="text-danger fw-normal">Belum diatur</span>' ?></div>
                                <span class="text-muted"><?= $ppg->escape($mo['hari'] ?: '-') ?>, <?= substr($mo['jam_mulai'] ?? '00:00', 0, 5) ?>–<?= substr($mo['jam_selesai'] ?? '00:00', 0, 5) ?></span>
                            </td>
                            <td class="small">
                                <?php if (empty($mo['anggota'])): ?>
                                    <span class="text-muted">Belum ada murid ter-enroll</span>
                                <?php else: ?>
                                    <div class="mb-1 fw-semibold text-success">
                                        <i class="fas fa-users me-1"></i><?= count($mo['anggota']) ?> murid terdaftar
                                    </div>
                                    <div class="d-flex flex-wrap gap-1">
                                        <?php foreach (array_slice($mo['anggota'], 0, 8) as $ag): ?>
                                            <span class="badge bg-light text-dark border fw-normal"><?= $ppg->escape($ag['nama_lengkap']) ?></span>
                                        <?php endforeach; ?>
                                        <?php if (count($mo['anggota']) > 8): ?>
                                            <span class="badge bg-success bg-opacity-10 text-success border border-success-subtle">+<?= count($mo['anggota']) - 8 ?> lainnya</span>
                                        <?php endif; ?>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td class="text-end text-nowrap">
                                <button type="button" class="btn btn-sm btn-ppg"
                                        onclick='openEnrollModal(<?= json_encode($enrollPayload, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>)'>
                                    <i class="fas fa-user-plus me-1"></i> Enroll Siswa
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Modal Enroll Siswa ke Kelas -->
    <div class="modal fade" id="enrollKelasModal" tabindex="-1">
        <div class="modal-dialog modal-lg modal-dialog-scrollable">
            <form method="post" data-spa-form class="modal-content">
                <input type="hidden" name="csrf_token" value="<?= $ppg->escape($csrfToken) ?>">
                <input type="hidden" name="jadwal_id" id="enr_jadwal_id" value="0">
                <div class="modal-header">
                    <div>
                        <h5 class="modal-title mb-0"><i class="fas fa-users-gear me-2"></i>Enroll Siswa ke Kelas</h5>
                        <small id="enr_modal_sub" class="opacity-75">-</small>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3 p-2 px-3 rounded-3 border bg-light">
                        <div class="small">
                            <div class="fw-bold" id="enr_kelas_nama">-</div>
                            <div class="text-muted" id="enr_kelas_meta" style="font-size: 11px;">-</div>
                        </div>
                        <span class="badge bg-success px-3 py-2" id="mappingCountBadge">0 murid terpilih</span>
                    </div>

                    <?php if (empty($semuaPesertaAktif)): ?>
                        <div class="text-center text-muted py-4 small">
                            Belum ada murid/peserta PPG aktif. Tambahkan murid terlebih dahulu di menu <a data-spa-link href="ppg_admin.php?page=peserta" data-bs-dismiss="modal">Data Murid PPG</a>.
                        </div>
                    <?php else: ?>
                        <!-- Pencarian & Filter Jenjang -->
                        <div class="row g-2 mb-2 align-items-end">
                            <div class="col-md-5">
                                <label class="form-label small fw-semibold mb-1">Cari Nama / Kelompok</label>
                                <input type="text" id="mappingSearchInput" class="form-control form-control-sm" placeholder="Ketik nama murid..." oninput="filterMappingList()">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold mb-1">Filter Jenjang</label>
                                <select id="mappingJenjangFilter" class="form-select form-select-sm" onchange="filterMappingList()">
                                    <?= PpgController::renderJenjangOptionsHtml('', false, 'Semua Jenjang') ?>
                                </select>
                            </div>
                            <div class="col-md-3 text-md-end">
                                <button type="button" class="btn btn-sm btn-outline-primary w-100" id="enr_btn_match_jenjang" onclick="selectEnrollByClassJenjang()">
                                    <i class="fas fa-wand-magic-sparkles me-1"></i>Sesuai Jenjang
                                </button>
                            </div>
                        </div>

                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                            <small class="text-muted">Centang murid yang akan dimasukkan ke kelas ini:</small>
                            <div class="d-flex gap-1">
                                <button type="button" class="btn btn-sm btn-outline-success py-0 px-2" style="font-size: 11px;" onclick="toggleAllMapping(true)">Pilih Semua (Tampil)</button>
                                <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2" style="font-size: 11px;" onclick="toggleAllMapping(false)">Kosongkan (Tampil)</button>
                            </div>
                        </div>

                        <div class="border rounded-3 p-2" style="max-height: 360px; overflow-y: auto; background: #fafcfd;">
                            <div class="row g-2" id="mappingPesertaGrid">
                                <?php foreach ($semuaPesertaAktif as $ps): ?>
                                    <div class="col-md-6 mapping-item"
                                         data-name="<?= strtolower($ppg->escape($ps['nama_lengkap'] . ' ' . ($ps['kelompok'] ?? ''))) ?>"
                                         data-jenjang="<?= $ppg->escape($ps['jenjang']) ?>">
                                        <label class="d-flex align-items-start gap-2 p-2 border rounded-3 bg-white h-100" style="cursor: pointer;">
                                            <input type="checkbox" name="peserta_ids[]" value="<?= (int)$ps['id'] ?>" class="form-check-input mt-1 mapping-checkbox" onchange="updateMappingCount()">
                                            <div class="small">
                                                <div class="fw-semibold lh-sm"><?= $ppg->escape($ps['nama_lengkap']) ?></div>
                                                <span class="badge <?= PpgController::jenjangBadgeClass($ps['jenjang']) ?> mt-1" style="font-size: 10px;">
                                                    <?= PpgController::jenjangLabel($ps['jenjang']) ?>
                                                </span>
                                                <?php if (!empty($ps['kelompok'])): ?>
                                                    <span class="text-muted ms-1" style="font-size: 11px;"><?= $ppg->escape($ps['kelompok']) ?></span>
                                                <?php endif; ?>
                                            </div>
                                        </label>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" name="save_mapping_anggota" class="btn btn-ppg btn-sm px-3">
                        <i class="fas fa-save me-1"></i> Simpan Enroll Siswa
                    </button>
                </div>
            </form>
        </div>
    </div>
<?php endif; ?>
