<?php
// Modul Pengajar: Data Murid PPG (Tambah, Edit, Foto Kamera HP + AI Cahaya & Enroll Siswa ke Kelas)
$myKelasList = $ppg->getJadwalForCurrentUser();
$validKelasIds = array_map(function($k) { return (int)$k['id']; }, $myKelasList);
$selectedKelasId = isset($_GET['jadwal_id']) ? (int)$_GET['jadwal_id'] : $ppg->getActiveJadwalId();
if (!in_array($selectedKelasId, $validKelasIds, true)) {
    $selectedKelasId = !empty($validKelasIds) ? $validKelasIds[0] : 0;
}
$selectedKelasRow = null;
foreach ($myKelasList as $klRow) {
    if ((int)$klRow['id'] === $selectedKelasId) {
        $selectedKelasRow = $klRow;
        break;
    }
}
$searchQ = trim($_GET['q'] ?? '');
$allMuridKelas = $selectedKelasId > 0 ? $ppg->getPesertaByJadwal($selectedKelasId) : [];
$anggotaKelasIds = array_map(function($m) { return (int)$m['id']; }, $allMuridKelas);
$muridList = $allMuridKelas;
if ($searchQ !== '' && !empty($muridList)) {
    $qLow = strtolower($searchQ);
    $muridList = array_values(array_filter($muridList, function($m) use ($qLow) {
        return strpos(strtolower(($m['nama_lengkap'] ?? '') . ' ' . ($m['nama_panggilan'] ?? '') . ' ' . ($m['kelompok'] ?? '')), $qLow) !== false;
    }));
}
$semuaPesertaAktif = $selectedKelasId > 0 ? $ppg->getPeserta('', 'aktif', '') : [];
$kelompokList = $ppg->getKelompokList();
$enrollPayload = $selectedKelasRow ? [
    'id' => (int)$selectedKelasRow['id'],
    'nama_kelas' => $selectedKelasRow['nama_kelas'],
    'jenjang' => $selectedKelasRow['jenjang'],
    'jenjang_label' => PpgController::jenjangLabel($selectedKelasRow['jenjang']),
    'nama_pengajar' => $selectedKelasRow['nama_pengajar'] ?: ($currentUser['nama_lengkap'] ?? 'Pengajar'),
    'jadwal' => trim(($selectedKelasRow['hari'] ?: '-') . ', ' . substr($selectedKelasRow['jam_mulai'] ?? '00:00', 0, 5) . '–' . substr($selectedKelasRow['jam_selesai'] ?? '00:00', 0, 5)),
    'anggota_ids' => $anggotaKelasIds,
] : null;
?>
<!-- Header Hero -->
<div class="pg-hero-card mb-3">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
            <div class="small opacity-75">Kelola &amp; Enroll Anggota Kelas</div>
            <h5 class="fw-bold mb-0"><i class="fas fa-children me-2"></i>Data Murid PPG</h5>
        </div>
        <?php if ($selectedKelasId > 0 && $enrollPayload): ?>
            <div class="d-flex flex-wrap gap-2">
                <button type="button" class="btn btn-sm btn-light text-success fw-bold rounded-pill px-3"
                        onclick='openEnrollModal(<?= json_encode($enrollPayload, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>)'>
                    <i class="fas fa-user-check me-1"></i>Enroll Siswa
                </button>
                <button type="button" class="btn btn-sm btn-warning fw-bold rounded-pill px-3" data-bs-toggle="modal" data-bs-target="#pesertaModal" onclick="resetPesertaForm()">
                    <i class="fas fa-user-plus me-1"></i>Tambah
                </button>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Filter Kelas & Cari Murid -->
<div class="pg-card p-3 mb-3">
    <form method="get" data-spa-filter class="row g-2 align-items-end">
        <input type="hidden" name="page" value="peserta">
        <div class="col-6">
            <label class="form-label small fw-semibold mb-1 text-muted">Kelas Saya</label>
            <select name="jadwal_id" class="form-select form-select-sm rounded-3" onchange="this.form.requestSubmit ? this.form.requestSubmit() : this.form.dispatchEvent(new Event('submit',{cancelable:true,bubbles:true}))">
                <?php if (empty($myKelasList)): ?>
                    <option value="0">-- Belum ada kelas --</option>
                <?php else: ?>
                    <?php foreach ($myKelasList as $kl): ?>
                        <option value="<?= (int)$kl['id'] ?>" <?= (int)$kl['id'] === $selectedKelasId ? 'selected' : '' ?>>
                            <?= $ppg->escape($kl['nama_kelas']) ?> (<?= (int)($kl['jumlah_anggota'] ?? 0) ?>)
                        </option>
                    <?php endforeach; ?>
                <?php endif; ?>
            </select>
        </div>
        <div class="col-6">
            <label class="form-label small fw-semibold mb-1 text-muted">Cari Murid</label>
            <div class="input-group input-group-sm">
                <input type="text" name="q" class="form-control rounded-start-3" value="<?= $ppg->escape($searchQ) ?>" placeholder="Nama murid...">
                <button type="submit" class="btn btn-success rounded-end-3"><i class="fas fa-search"></i></button>
            </div>
        </div>
    </form>
</div>

<?php if (empty($myKelasList)): ?>
    <div class="pg-card p-4 text-center text-muted">
        <i class="fas fa-chalkboard fa-2x mb-2 opacity-50"></i>
        <div class="fw-semibold mb-1">Belum Ada Kelas yang Di-mapping</div>
        <small>Hubungi Admin PPG untuk mengatur kelas Anda di <strong>Setting PPG</strong>.</small>
    </div>
<?php elseif (empty($muridList)): ?>
    <div class="pg-card p-4 text-center text-muted">
        <i class="fas fa-children fa-2x mb-2 opacity-50"></i>
        <div class="fw-semibold mb-1">Belum Ada Murid di Kelas Ini</div>
        <small class="d-block mb-3">Pilih murid yang sudah terdaftar melalui <strong>Enroll Siswa</strong>, atau klik <strong>Tambah</strong> untuk mendaftarkan murid baru.</small>
        <div class="d-flex flex-wrap justify-content-center gap-2">
            <?php if ($enrollPayload): ?>
                <button type="button" class="btn btn-sm btn-outline-success rounded-pill px-3"
                        onclick='openEnrollModal(<?= json_encode($enrollPayload, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>)'>
                    <i class="fas fa-user-check me-1"></i> Enroll Siswa
                </button>
            <?php endif; ?>
            <button type="button" class="btn btn-sm btn-success rounded-pill px-3" data-bs-toggle="modal" data-bs-target="#pesertaModal" onclick="resetPesertaForm()">
                <i class="fas fa-user-plus me-1"></i> Tambah Murid Baru
            </button>
        </div>
    </div>
<?php else: ?>
    <div class="d-flex justify-content-between align-items-center mb-2 px-1">
        <span class="small fw-semibold text-muted"><?= count($muridList) ?> murid di kelas ini</span>
        <span class="small text-muted" style="font-size: 11px;">Ketuk foto untuk memperbesar</span>
    </div>

    <?php foreach ($muridList as $p):
        $init = strtoupper(substr(trim($p['nama_lengkap'] ?? 'M'), 0, 1));
    ?>
        <div class="pg-student-card">
            <div class="d-flex align-items-center gap-3">
                <?php if (!empty($p['foto'])): ?>
                    <img src="<?= $ppg->escape(PpgController::pesertaThumbUrl($p['foto'])) ?>" alt="Foto" width="52" height="52"
                         loading="lazy" decoding="async"
                         class="rounded-3 border border-2 border-warning flex-shrink-0"
                         style="object-fit: cover; cursor: zoom-in;"
                         onclick='previewPesertaFoto(<?= json_encode($p["foto"]) ?>, <?= json_encode($p["nama_lengkap"]) ?>)'>
                <?php else: ?>
                    <div class="pg-avatar flex-shrink-0" style="width: 52px; height: 52px; font-size: 18px;">
                        <?= $ppg->escape($init) ?>
                    </div>
                <?php endif; ?>

                <div class="flex-grow-1 min-w-0">
                    <div class="fw-bold text-truncate" style="font-size: 15px;"><?= $ppg->escape($p['nama_lengkap']) ?></div>
                    <div class="d-flex flex-wrap align-items-center gap-1 mt-1">
                        <span class="badge <?= PpgController::jenjangBadgeClass($p['jenjang']) ?>" style="font-size: 10px;"><?= PpgController::jenjangLabel($p['jenjang']) ?></span>
                        <span class="badge bg-light text-dark border fw-normal" style="font-size: 10px;"><?= ($p['jenis_kelamin'] ?? 'L') === 'P' ? 'P' : 'L' ?></span>
                        <?php if (!empty($p['kelompok'])): ?>
                            <span class="badge bg-light text-muted border fw-normal" style="font-size: 10px;"><?= $ppg->escape($p['kelompok']) ?></span>
                        <?php endif; ?>
                    </div>
                    <?php if (!empty($p['nama_orangtua']) || !empty($p['no_hp_orangtua'])): ?>
                        <div class="text-muted mt-1 text-truncate" style="font-size: 11px;">
                            <i class="fas fa-user-group me-1"></i><?= $ppg->escape($p['nama_orangtua'] ?: '-') ?>
                            <?= !empty($p['no_hp_orangtua']) ? ' · ' . $ppg->escape($p['no_hp_orangtua']) : '' ?>
                        </div>
                    <?php endif; ?>
                </div>

                <button type="button" class="btn btn-sm btn-outline-success rounded-3 px-2 py-2 flex-shrink-0"
                        onclick='editPeserta(<?= json_encode($p, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>)'
                        title="Edit & Foto Murid">
                    <i class="fas fa-camera me-1"></i><span class="d-none d-sm-inline">Edit / Foto</span>
                </button>
            </div>
        </div>
    <?php endforeach; ?>
<?php endif; ?>

<!-- Modal Tambah / Edit & Foto Murid (Kamera HP + AI Cahaya + Resize) -->
<div class="modal fade" id="pesertaModal" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <form method="post" enctype="multipart/form-data" data-spa-form class="modal-content">
            <input type="hidden" name="csrf_token" id="p_csrf_token" value="<?= $ppg->escape($csrfToken) ?>">
            <input type="hidden" name="id" id="peserta_id" value="0">
            <input type="hidden" name="auto_enroll_jadwal_id" value="<?= (int)$selectedKelasId ?>">
            <input type="hidden" name="foto_resized" id="p_foto_resized" value="">
            <input type="hidden" name="hapus_foto" id="p_hapus_foto" value="0">
            <div class="modal-header" style="background: linear-gradient(135deg, #0f4c3a, #166534); color: #fff; border-bottom: 2px solid #d4a017;">
                <h5 class="modal-title" id="pesertaModalTitle">Tambah Murid PPG</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <!-- Kamera HP + Optimasi AI + Resize Foto -->
                    <div class="col-12">
                        <div class="p-3 border rounded-3 bg-light">
                            <div class="d-flex flex-wrap align-items-center gap-3">
                                <div class="position-relative flex-shrink-0">
                                    <img id="p_foto_preview" src="" alt="Preview Foto" class="rounded-3 border bg-white d-none" style="width: 86px; height: 86px; object-fit: cover;">
                                    <div id="p_foto_placeholder" class="rounded-3 border bg-white text-muted d-flex flex-column align-items-center justify-content-center" style="width: 86px; height: 86px;">
                                        <i class="fas fa-camera fa-lg mb-1"></i>
                                        <span style="font-size: 10px;">Foto</span>
                                    </div>
                                    <span id="p_ai_badge" class="badge bg-success position-absolute top-0 start-0 m-1 d-none" style="font-size: 9px;">AI</span>
                                </div>
                                <div class="flex-grow-1" style="min-width: 200px;">
                                    <label class="form-label small fw-semibold mb-1">Foto Murid (Kamera HP + AI Cahaya)</label>
                                    <input type="file" id="p_foto_camera_input" accept="image/*" capture="environment" class="d-none" onchange="onPesertaFotoSelected(this, true)">
                                    <input type="file" name="foto" id="p_foto_file" accept="image/*" class="d-none" onchange="onPesertaFotoSelected(this, false)">
                                    <div class="d-flex flex-wrap gap-2 mt-1">
                                        <button type="button" class="btn btn-sm btn-success" onclick="openPesertaCamera()">
                                            <i class="fas fa-camera me-1"></i> Ambil Foto
                                        </button>
                                        <button type="button" class="btn btn-sm btn-outline-secondary" onclick="document.getElementById('p_foto_file').click()">
                                            <i class="fas fa-images me-1"></i> Galeri
                                        </button>
                                        <button type="button" id="p_btn_hapus_foto" class="btn btn-sm btn-outline-danger d-none" onclick="clearPesertaFoto()">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </div>
                                    <div class="small text-muted mt-1" id="p_foto_info">Ambil langsung dari kamera HP atau galeri.</div>
                                    <div class="small text-success fw-semibold mt-1 d-none" id="p_ai_status"></div>
                                </div>
                            </div>

                            <!-- Live Camera Viewfinder -->
                            <div id="p_camera_panel" class="mt-3 p-2 border rounded bg-dark text-white d-none">
                                <div class="d-flex justify-content-between align-items-center mb-2 px-1">
                                    <span class="small fw-semibold"><i class="fas fa-video me-1 text-success"></i>Kamera Langsung</span>
                                    <span id="p_cam_light_meter" class="badge bg-secondary" style="font-size: 11px;">Mendeteksi cahaya...</span>
                                </div>
                                <div class="position-relative mx-auto overflow-hidden rounded" style="max-width: 300px; aspect-ratio: 1 / 1; background: #000;">
                                    <video id="p_cam_video" autoplay playsinline muted class="w-100 h-100" style="object-fit: cover;"></video>
                                    <div class="position-absolute top-50 start-50 translate-middle border border-2 border-white border-opacity-75 rounded-circle"
                                         style="width: 66%; height: 78%; box-shadow: 0 0 0 9999px rgba(0,0,0,0.32); pointer-events: none;"></div>
                                </div>
                                <div class="d-flex flex-wrap justify-content-center gap-2 mt-2">
                                    <button type="button" class="btn btn-sm btn-outline-light" onclick="switchPesertaCamera()"><i class="fas fa-camera-rotate me-1"></i>Balik</button>
                                    <button type="button" class="btn btn-sm btn-success fw-semibold px-3" onclick="snapPesertaCamera()"><i class="fas fa-circle-dot me-1"></i>Jepret AI</button>
                                    <button type="button" class="btn btn-sm btn-outline-danger" onclick="closePesertaCamera()"><i class="fas fa-times"></i></button>
                                </div>
                            </div>

                            <!-- Kontrol AI & Resize -->
                            <div id="p_resize_controls" class="row g-2 mt-2 pt-2 border-top d-none">
                                <div class="col-12 d-flex flex-wrap justify-content-between align-items-center gap-2">
                                    <div class="form-check form-switch mb-0">
                                        <input class="form-check-input" type="checkbox" id="p_ai_enhance" checked onchange="applyPesertaFotoResize()">
                                        <label class="form-check-label small fw-semibold" for="p_ai_enhance">Optimasi Cahaya AI</label>
                                    </div>
                                    <select id="p_ai_level" class="form-select form-select-sm" style="width: auto; font-size: 12px;" onchange="applyPesertaFotoResize()">
                                        <option value="auto" selected>AI: Otomatis</option>
                                        <option value="soft">Halus</option>
                                        <option value="strong">Cerah Maksimal</option>
                                    </select>
                                </div>
                                <div class="col-6 col-md-4">
                                    <label class="form-label mb-1" style="font-size: 11px;"><strong>Resize</strong></label>
                                    <select id="p_resize_max" class="form-select form-select-sm" onchange="applyPesertaFotoResize()">
                                        <option value="300">300 px</option>
                                        <option value="480" selected>480 px (Standar)</option>
                                        <option value="800">800 px</option>
                                        <option value="0">Asli</option>
                                    </select>
                                </div>
                                <div class="col-6 col-md-4">
                                    <label class="form-label mb-1" style="font-size: 11px;"><strong>Crop</strong></label>
                                    <select id="p_resize_mode" class="form-select form-select-sm" onchange="applyPesertaFotoResize()">
                                        <option value="square" selected>Kotak 1:1</option>
                                        <option value="fit">Proporsional</option>
                                    </select>
                                </div>
                                <div class="col-12 col-md-4">
                                    <label class="form-label mb-1 d-flex justify-content-between" style="font-size: 11px;">
                                        <strong>Kualitas</strong><span id="p_resize_quality_lbl" class="text-success fw-bold">82%</span>
                                    </label>
                                    <input type="range" id="p_resize_quality" class="form-range" min="45" max="95" step="5" value="82" oninput="applyPesertaFotoResize()">
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-7">
                        <label class="form-label small fw-semibold">Nama Lengkap *</label>
                        <input type="text" name="nama_lengkap" id="p_nama_lengkap" class="form-control" required>
                    </div>
                    <div class="col-md-5">
                        <label class="form-label small fw-semibold">Nama Panggilan</label>
                        <input type="text" name="nama_panggilan" id="p_nama_panggilan" class="form-control">
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Jenis Kelamin</label>
                        <select name="jenis_kelamin" id="p_jenis_kelamin" class="form-select">
                            <option value="L">Laki-laki</option>
                            <option value="P">Perempuan</option>
                        </select>
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Tanggal Lahir</label>
                        <input type="date" name="tanggal_lahir" id="p_tanggal_lahir" class="form-control">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Kelompok</label>
                        <div class="input-group">
                            <select name="kelompok" id="p_kelompok" class="form-select">
                                <option value="">-- Pilih Kelompok --</option>
                                <?php foreach ($kelompokList as $kl): ?>
                                    <option value="<?= $ppg->escape($kl) ?>"><?= $ppg->escape($kl) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <button type="button" class="btn btn-outline-success" onclick="toggleInlineKelompok()" title="Tambah Kelompok Baru"><i class="fas fa-plus"></i></button>
                            <button type="button" class="btn btn-outline-danger" id="btnDeleteKelompok" onclick="deleteSelectedKelompok()" title="Hapus Kelompok Terpilih"><i class="fas fa-trash"></i></button>
                        </div>
                        <div id="inlineKelompokWrap" class="mt-2 p-2 border rounded bg-light d-none">
                            <div class="input-group input-group-sm">
                                <input type="text" id="inlineKelompokInput" class="form-control" placeholder="Kelompok baru..." onkeydown="if(event.key==='Enter'){event.preventDefault();saveInlineKelompok();}">
                                <button type="button" class="btn btn-success" id="inlineKelompokSaveBtn" onclick="saveInlineKelompok()"><i class="fas fa-check"></i></button>
                                <button type="button" class="btn btn-outline-secondary" onclick="toggleInlineKelompok(false)"><i class="fas fa-times"></i></button>
                            </div>
                            <small id="inlineKelompokMsg" class="d-block mt-1 text-muted" style="font-size: 11px;"></small>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Status</label>
                        <select name="status" id="p_status" class="form-select">
                            <option value="aktif">Aktif</option>
                            <option value="nonaktif">Nonaktif</option>
                            <option value="lulus">Lulus</option>
                        </select>
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Nama Orang Tua</label>
                        <input type="text" name="nama_orangtua" id="p_nama_orangtua" class="form-control">
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-semibold">No. HP Orang Tua</label>
                        <input type="text" name="no_hp_orangtua" id="p_no_hp_orangtua" class="form-control" placeholder="08xxxxxxxxxx">
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Alamat</label>
                        <input type="text" name="alamat" id="p_alamat" class="form-control">
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Catatan</label>
                        <textarea name="catatan" id="p_catatan" class="form-control" rows="2"></textarea>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                <button type="submit" name="save_peserta" class="btn btn-success btn-sm px-3"><i class="fas fa-save me-1"></i> Simpan Murid</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Preview Foto Besar -->
<div class="modal fade" id="fotoPreviewModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content overflow-hidden">
            <div class="modal-header py-2" style="background: #0f4c3a; color: #fff;">
                <h6 class="modal-title mb-0" id="fp_title">Foto Murid PPG</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body text-center bg-dark p-3">
                <img id="fp_img" src="" alt="Preview Foto" class="img-fluid rounded-3" style="max-height: 70vh; object-fit: contain;">
            </div>
        </div>
    </div>
</div>

<!-- Modal Enroll Siswa ke Kelas Saya -->
<?php if ($selectedKelasId > 0): ?>
<div class="modal fade" id="enrollKelasModal" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <form method="post" data-spa-form class="modal-content">
            <input type="hidden" name="csrf_token" value="<?= $ppg->escape($csrfToken) ?>">
            <input type="hidden" name="jadwal_id" id="enr_jadwal_id" value="<?= (int)$selectedKelasId ?>">
            <div class="modal-header" style="background: linear-gradient(135deg, #0f4c3a, #166534); color: #fff; border-bottom: 2px solid #d4a017;">
                <div>
                    <h5 class="modal-title mb-0"><i class="fas fa-user-check me-2"></i>Enroll Siswa ke Kelas</h5>
                    <small id="enr_modal_sub" class="opacity-75">-</small>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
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
                        Belum ada data murid PPG aktif. Gunakan tombol <strong>Tambah</strong> untuk mendaftarkan murid baru.
                    </div>
                <?php else: ?>
                    <div class="row g-2 mb-2 align-items-end">
                        <div class="col-12 col-md-5">
                            <label class="form-label small fw-semibold mb-1">Cari Nama / Kelompok</label>
                            <input type="text" id="mappingSearchInput" class="form-control form-control-sm" placeholder="Ketik nama murid..." oninput="filterMappingList()">
                        </div>
                        <div class="col-7 col-md-4">
                            <label class="form-label small fw-semibold mb-1">Filter Jenjang</label>
                            <select id="mappingJenjangFilter" class="form-select form-select-sm" onchange="filterMappingList()">
                                <?= PpgController::renderJenjangOptionsHtml('', false, 'Semua Jenjang') ?>
                            </select>
                        </div>
                        <div class="col-5 col-md-3">
                            <button type="button" class="btn btn-sm btn-outline-primary w-100" id="enr_btn_match_jenjang" onclick="selectEnrollByClassJenjang()">
                                <i class="fas fa-wand-magic-sparkles me-1"></i>Sesuai Jenjang
                            </button>
                        </div>
                    </div>

                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                        <small class="text-muted">Centang murid yang masuk ke kelas ini (jenjang murid otomatis menyesuaikan kelas):</small>
                        <div class="d-flex gap-1">
                            <button type="button" class="btn btn-sm btn-outline-success py-0 px-2" style="font-size: 11px;" onclick="toggleAllMapping(true)">Pilih Semua</button>
                            <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2" style="font-size: 11px;" onclick="toggleAllMapping(false)">Kosongkan</button>
                        </div>
                    </div>

                    <div class="border rounded-3 p-2" style="max-height: 360px; overflow-y: auto; background: #fafcfd;">
                        <div class="row g-2" id="mappingPesertaGrid">
                            <?php foreach ($semuaPesertaAktif as $ps): ?>
                                <div class="col-12 col-md-6 mapping-item"
                                     data-name="<?= strtolower($ppg->escape($ps['nama_lengkap'] . ' ' . ($ps['nama_panggilan'] ?? '') . ' ' . ($ps['kelompok'] ?? ''))) ?>"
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
                <button type="submit" name="save_mapping_anggota" class="btn btn-success btn-sm px-3">
                    <i class="fas fa-save me-1"></i> Simpan Enroll Siswa
                </button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>
