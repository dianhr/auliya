<?php
$filterJenjang = $_GET['jenjang'] ?? '';
$filterStatus = $_GET['status'] ?? '';
$search = trim($_GET['q'] ?? '');
$pesertaList = $ppg->getPeserta($filterJenjang, $filterStatus, $search);
$kelompokList = $ppg->getKelompokList();
?>
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
    <div>
        <h4 class="fw-bold mb-1">Data Peserta / Murid PPG</h4>
        <p class="text-muted small mb-0">Terpisah dari data santri pondok. Dikelompokkan dari Usia Dini hingga Pra Nikah.</p>
    </div>
    <?php if ($ppg->hasPermission('peserta')): ?>
        <div class="d-flex flex-wrap gap-2">
            <button type="button" class="btn btn-outline-success btn-sm" onclick="downloadTemplatePesertaExcel()">
                <i class="fas fa-file-excel me-1"></i> Template Excel
            </button>
            <button type="button" class="btn btn-outline-primary btn-sm" data-bs-toggle="modal" data-bs-target="#importPesertaModal" onclick="resetImportPesertaModal()">
                <i class="fas fa-file-import me-1"></i> Import Excel
            </button>
            <button class="btn btn-ppg btn-sm" data-bs-toggle="modal" data-bs-target="#pesertaModal" onclick="resetPesertaForm()">
                <i class="fas fa-plus me-1"></i> Tambah Peserta PPG
            </button>
        </div>
    <?php endif; ?>
</div>

<!-- Filter Bar -->
<div class="card card-clean p-3 mb-3">
    <form method="get" data-spa-filter class="row g-2 align-items-end">
        <input type="hidden" name="page" value="peserta">
        <div class="col-md-3">
            <label class="form-label small mb-1">Jenjang</label>
            <select name="jenjang" class="form-select form-select-sm">
                <?= PpgController::renderJenjangOptionsHtml($filterJenjang, false, 'Semua Jenjang') ?>
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small mb-1">Status</label>
            <select name="status" class="form-select form-select-sm">
                <option value="">Semua Status</option>
                <option value="aktif" <?= $filterStatus === 'aktif' ? 'selected' : '' ?>>Aktif</option>
                <option value="nonaktif" <?= $filterStatus === 'nonaktif' ? 'selected' : '' ?>>Nonaktif</option>
                <option value="lulus" <?= $filterStatus === 'lulus' ? 'selected' : '' ?>>Lulus</option>
            </select>
        </div>
        <div class="col-md-5">
            <label class="form-label small mb-1">Cari Nama / Kelompok / Orang Tua</label>
            <input type="text" name="q" class="form-control form-control-sm" value="<?= $ppg->escape($search) ?>" placeholder="Ketik kata kunci...">
        </div>
        <div class="col-md-2 d-flex gap-1">
            <button type="submit" class="btn btn-ppg btn-sm w-100"><i class="fas fa-search"></i> Filter</button>
            <a data-spa-link href="ppg_admin.php?page=peserta" class="btn btn-outline-secondary btn-sm">Reset</a>
        </div>
    </form>
</div>

<!-- Table Peserta -->
<div class="card card-clean p-3">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>#</th>
                    <th style="width: 64px;">Foto</th>
                    <th>Peserta</th>
                    <th>JK / Usia</th>
                    <th>Jenjang &amp; Kelompok</th>
                    <th>Orang Tua / Kontak</th>
                    <th>Status</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($pesertaList)): ?>
                    <tr><td colspan="8" class="text-center text-muted py-4">Belum ada data peserta PPG.</td></tr>
                <?php else: ?>
                    <?php foreach ($pesertaList as $idx => $p): ?>
                        <?php
                        $usiaText = '-';
                        if (!empty($p['tanggal_lahir'])) {
                            try {
                                $dob = new DateTime($p['tanggal_lahir']);
                                $usiaText = $dob->diff(new DateTime())->y . ' thn';
                            } catch (Exception $e) {}
                        }
                        $inisial = strtoupper(substr(trim($p['nama_lengkap'] ?? 'P'), 0, 1));
                        $detailPayload = array_merge($p, [
                            'usia_text' => $usiaText,
                            'jenjang_label' => PpgController::jenjangLabel($p['jenjang']),
                            'jenjang_badge' => PpgController::jenjangBadgeClass($p['jenjang']),
                        ]);
                        ?>
                        <tr>
                            <td class="small text-muted"><?= $idx + 1 ?></td>
                            <td>
                                <?php if (!empty($p['foto'])): ?>
                                    <img src="<?= $ppg->escape(PpgController::pesertaThumbUrl($p['foto'])) ?>" alt="Foto <?= $ppg->escape($p['nama_lengkap']) ?>"
                                         width="44" height="44" loading="lazy" decoding="async"
                                         class="rounded-3 border border-2 border-success-subtle shadow-sm"
                                         style="object-fit: cover; cursor: zoom-in;"
                                         title="Klik untuk memperbesar foto"
                                         onclick='previewPesertaFoto(<?= json_encode($p["foto"]) ?>, <?= json_encode($p["nama_lengkap"]) ?>)'>
                                <?php else: ?>
                                    <div class="rounded-3 bg-success bg-opacity-10 text-success fw-bold d-flex align-items-center justify-content-center border"
                                         style="width: 44px; height: 44px; font-size: 15px;" title="Belum ada foto">
                                        <?= $ppg->escape($inisial) ?>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="fw-semibold lh-sm"><?= $ppg->escape($p['nama_lengkap']) ?></div>
                                <?php if (!empty($p['nama_panggilan'])): ?>
                                    <small class="text-muted">Panggilan: <?= $ppg->escape($p['nama_panggilan']) ?></small>
                                <?php endif; ?>
                            </td>
                            <td class="small">
                                <?= $p['jenis_kelamin'] === 'L' ? 'Laki-laki' : 'Perempuan' ?>
                                <br><span class="text-muted"><?= $usiaText ?></span>
                            </td>
                            <td>
                                <span class="badge <?= PpgController::jenjangBadgeClass($p['jenjang']) ?>"><?= PpgController::jenjangLabel($p['jenjang']) ?></span>
                                <?php if (!empty($p['kelompok'])): ?>
                                    <div class="small text-muted mt-1"><?= $ppg->escape($p['kelompok']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td class="small">
                                <?= $ppg->escape($p['nama_orangtua'] ?: '-') ?>
                                <?php if (!empty($p['no_hp_orangtua'])): ?>
                                    <br><span class="text-muted"><?= $ppg->escape($p['no_hp_orangtua']) ?></span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php
                                $stBadge = $p['status'] === 'aktif' ? 'bg-success' : ($p['status'] === 'lulus' ? 'bg-info text-dark' : 'bg-secondary');
                                ?>
                                <span class="badge <?= $stBadge ?>"><?= ucfirst($ppg->escape($p['status'])) ?></span>
                            </td>
                            <td class="text-end text-nowrap">
                                <button type="button" class="btn btn-sm btn-outline-success" title="Lihat Detail Siswa"
                                        onclick='viewPesertaDetail(<?= json_encode($detailPayload, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>)'>
                                    <i class="fas fa-id-card"></i>
                                </button>
                                <?php if ($ppg->hasPermission('peserta')): ?>
                                    <button class="btn btn-sm btn-outline-primary" title="Edit Peserta" onclick='editPeserta(<?= json_encode($p, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>)'>
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <a href="ppg_admin.php?page=peserta&delete_peserta=<?= (int)$p['id'] ?>&token=<?= urlencode($csrfToken) ?>"
                                       class="btn btn-sm btn-outline-danger" title="Hapus Peserta"
                                       data-spa-delete data-spa-confirm="Hapus peserta PPG ini beserta riwayat absensinya?">
                                        <i class="fas fa-trash"></i>
                                    </a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Peserta -->
<div class="modal fade" id="pesertaModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <form method="post" enctype="multipart/form-data" data-spa-form class="modal-content">
            <input type="hidden" name="csrf_token" id="p_csrf_token" value="<?= $ppg->escape($csrfToken) ?>">
            <input type="hidden" name="id" id="peserta_id" value="0">
            <input type="hidden" name="foto_resized" id="p_foto_resized" value="">
            <input type="hidden" name="hapus_foto" id="p_hapus_foto" value="0">
            <div class="modal-header">
                <h5 class="modal-title" id="pesertaModalTitle">Tambah Peserta PPG</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <!-- Upload, Kamera HP & Optimasi AI/ML Foto Peserta -->
                    <div class="col-12">
                        <div class="p-3 border rounded bg-light">
                            <div class="d-flex flex-wrap align-items-center gap-3">
                                <div class="position-relative flex-shrink-0">
                                    <img id="p_foto_preview" src="" alt="Preview Foto" class="rounded-3 border bg-white d-none" style="width: 92px; height: 92px; object-fit: cover;">
                                    <div id="p_foto_placeholder" class="rounded-3 border bg-white text-muted d-flex flex-column align-items-center justify-content-center" style="width: 92px; height: 92px;">
                                        <i class="fas fa-camera fa-lg mb-1"></i>
                                        <span style="font-size: 10px;">Foto</span>
                                    </div>
                                    <span id="p_ai_badge" class="badge bg-success position-absolute top-0 start-0 m-1 d-none" style="font-size: 9px;">
                                        <i class="fas fa-wand-magic-sparkles"></i> AI
                                    </span>
                                </div>
                                <div class="flex-grow-1" style="min-width: 220px;">
                                    <label class="form-label small fw-semibold mb-1">
                                        Foto Peserta <span class="badge bg-success bg-opacity-10 text-success border border-success-subtle fw-normal ms-1"><i class="fas fa-wand-magic-sparkles me-1"></i>Kamera HP + AI Cahaya + Resize</span>
                                    </label>
                                    <!-- Hidden file inputs: 1) native camera capture fallback, 2) gallery picker -->
                                    <input type="file" id="p_foto_camera_input" accept="image/*" capture="environment" class="d-none" onchange="onPesertaFotoSelected(this, true)">
                                    <input type="file" name="foto" id="p_foto_file" accept="image/*" class="d-none" onchange="onPesertaFotoSelected(this, false)">

                                    <div class="d-flex flex-wrap gap-2 align-items-center mt-1">
                                        <button type="button" class="btn btn-sm btn-ppg" onclick="openPesertaCamera()">
                                            <i class="fas fa-camera me-1"></i> Ambil Foto (Kamera)
                                        </button>
                                        <button type="button" class="btn btn-sm btn-outline-secondary" onclick="document.getElementById('p_foto_file').click()">
                                            <i class="fas fa-images me-1"></i> Galeri
                                        </button>
                                        <button type="button" id="p_btn_hapus_foto" class="btn btn-sm btn-outline-danger d-none" onclick="clearPesertaFoto()">
                                            <i class="fas fa-trash me-1"></i> Hapus
                                        </button>
                                    </div>
                                    <div class="small text-muted mt-1" id="p_foto_info">Ambil langsung dari kamera HP atau galeri. Otomatis dioptimalkan cahaya &amp; di-resize.</div>
                                    <div class="small text-success fw-semibold mt-1 d-none" id="p_ai_status"></div>
                                </div>
                            </div>

                            <!-- Live Camera Viewfinder (untuk HP & Laptop) -->
                            <div id="p_camera_panel" class="mt-3 p-2 border rounded bg-dark text-white d-none">
                                <div class="d-flex justify-content-between align-items-center mb-2 px-1">
                                    <span class="small fw-semibold"><i class="fas fa-video me-1 text-success"></i>Kamera Langsung</span>
                                    <span id="p_cam_light_meter" class="badge bg-secondary" style="font-size: 11px;">Mendeteksi cahaya...</span>
                                </div>
                                <div class="position-relative mx-auto overflow-hidden rounded" style="max-width: 340px; aspect-ratio: 1 / 1; background: #000;">
                                    <video id="p_cam_video" autoplay playsinline muted class="w-100 h-100" style="object-fit: cover;"></video>
                                    <!-- Panduan bingkai wajah pas foto -->
                                    <div class="position-absolute top-50 start-50 translate-middle border border-2 border-white border-opacity-75 rounded-circle pointer-events-none"
                                         style="width: 66%; height: 78%; box-shadow: 0 0 0 9999px rgba(0,0,0,0.32); pointer-events: none;"></div>
                                </div>
                                <div class="d-flex flex-wrap justify-content-center gap-2 mt-2">
                                    <button type="button" class="btn btn-sm btn-outline-light" onclick="switchPesertaCamera()">
                                        <i class="fas fa-camera-rotate me-1"></i> Balik Kamera
                                    </button>
                                    <button type="button" class="btn btn-sm btn-success fw-semibold px-3" onclick="snapPesertaCamera()">
                                        <i class="fas fa-circle-dot me-1"></i> Jepret &amp; Optimalkan AI
                                    </button>
                                    <button type="button" class="btn btn-sm btn-outline-danger" onclick="closePesertaCamera()">
                                        <i class="fas fa-times me-1"></i> Tutup
                                    </button>
                                </div>
                            </div>

                            <!-- Kontrol AI/ML Optimasi Cahaya & Resize Foto (muncul setelah foto dipilih/dijepret) -->
                            <div id="p_resize_controls" class="row g-2 mt-2 pt-2 border-top d-none">
                                <div class="col-12 d-flex flex-wrap justify-content-between align-items-center gap-2 pb-1">
                                    <div class="form-check form-switch mb-0">
                                        <input class="form-check-input" type="checkbox" id="p_ai_enhance" checked onchange="applyPesertaFotoResize()">
                                        <label class="form-check-label small fw-semibold" for="p_ai_enhance">
                                            <i class="fas fa-wand-magic-sparkles text-success me-1"></i>Optimasi Cahaya &amp; Foto AI/ML
                                        </label>
                                    </div>
                                    <select id="p_ai_level" class="form-select form-select-sm" style="width: auto; font-size: 12px;" onchange="applyPesertaFotoResize()">
                                        <option value="auto" selected>Mode AI: Otomatis</option>
                                        <option value="soft">Halus (Ringan)</option>
                                        <option value="strong">Cerah Maksimal (Ruang Gelap)</option>
                                    </select>
                                </div>
                                <div class="col-6 col-md-4">
                                    <label class="form-label mb-1" style="font-size: 11px;"><strong>Ukuran Resize</strong></label>
                                    <select id="p_resize_max" class="form-select form-select-sm" onchange="applyPesertaFotoResize()">
                                        <option value="300">300 px (Ringan / HP)</option>
                                        <option value="480" selected>480 px (Standar)</option>
                                        <option value="800">800 px (Besar / HD)</option>
                                        <option value="0">Ukuran Asli</option>
                                    </select>
                                </div>
                                <div class="col-6 col-md-4">
                                    <label class="form-label mb-1" style="font-size: 11px;"><strong>Bentuk / Crop</strong></label>
                                    <select id="p_resize_mode" class="form-select form-select-sm" onchange="applyPesertaFotoResize()">
                                        <option value="square" selected>Kotak 1:1 (Pas Foto)</option>
                                        <option value="fit">Proporsional (Asli)</option>
                                    </select>
                                </div>
                                <div class="col-12 col-md-4">
                                    <label class="form-label mb-1 d-flex justify-content-between" style="font-size: 11px;">
                                        <strong>Kualitas</strong>
                                        <span id="p_resize_quality_lbl" class="text-success fw-bold">82%</span>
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
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Jenis Kelamin</label>
                        <select name="jenis_kelamin" id="p_jenis_kelamin" class="form-select">
                            <option value="L">Laki-laki</option>
                            <option value="P">Perempuan</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Tanggal Lahir</label>
                        <input type="date" name="tanggal_lahir" id="p_tanggal_lahir" class="form-control">
                    </div>
                    <div class="col-12">
                        <div class="alert alert-light border small text-muted mb-0 py-2">
                            <i class="fas fa-info-circle text-success me-1"></i><strong>Jenjang PPG</strong> siswa akan terisi otomatis sesuai jenjang kelas saat Anda melakukan <strong>Enroll Siswa</strong> di <strong>Setting PPG → Langkah 3: Mapping &amp; Enroll Anggota Kelas</strong>.
                        </div>
                    </div>

                    <!-- Kelompok: Dropdown + Inline Tambah -->
                    <div class="col-md-5">
                        <label class="form-label small fw-semibold">Kelompok</label>
                        <div class="input-group">
                            <select name="kelompok" id="p_kelompok" class="form-select">
                                <option value="">-- Pilih Kelompok --</option>
                                <?php foreach ($kelompokList as $kl): ?>
                                    <option value="<?= $ppg->escape($kl) ?>"><?= $ppg->escape($kl) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <button type="button" class="btn btn-outline-success" onclick="toggleInlineKelompok()" title="Tambah Kelompok Baru">
                                <i class="fas fa-plus"></i>
                            </button>
                            <button type="button" class="btn btn-outline-danger" id="btnDeleteKelompok" onclick="deleteSelectedKelompok()" title="Hapus Kelompok Terpilih">
                                <i class="fas fa-trash"></i>
                            </button>
                        </div>
                        <div id="inlineKelompokWrap" class="mt-2 p-2 border rounded bg-light d-none">
                            <div class="input-group input-group-sm">
                                <input type="text" id="inlineKelompokInput" class="form-control" placeholder="Nama kelompok baru (cth: Kelompok A / Iqro 2)" onkeydown="if(event.key==='Enter'){event.preventDefault();saveInlineKelompok();}">
                                <button type="button" class="btn btn-success" id="inlineKelompokSaveBtn" onclick="saveInlineKelompok()">
                                    <i class="fas fa-check"></i> Tambah
                                </button>
                                <button type="button" class="btn btn-outline-secondary" onclick="toggleInlineKelompok(false)">
                                    <i class="fas fa-times"></i>
                                </button>
                            </div>
                            <small id="inlineKelompokMsg" class="d-block mt-1 text-muted" style="font-size: 11px;">Tekan Enter atau klik Tambah untuk menyimpan ke daftar.</small>
                        </div>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Nama Orang Tua / Wali</label>
                        <input type="text" name="nama_orangtua" id="p_nama_orangtua" class="form-control">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">No. HP Orang Tua</label>
                        <input type="text" name="no_hp_orangtua" id="p_no_hp_orangtua" class="form-control" placeholder="08xxxxxxxxxx">
                    </div>
                    <div class="col-md-8">
                        <label class="form-label small fw-semibold">Alamat</label>
                        <input type="text" name="alamat" id="p_alamat" class="form-control">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Status</label>
                        <select name="status" id="p_status" class="form-select">
                            <option value="aktif">Aktif</option>
                            <option value="nonaktif">Nonaktif</option>
                            <option value="lulus">Lulus</option>
                        </select>
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Catatan</label>
                        <textarea name="catatan" id="p_catatan" class="form-control" rows="2"></textarea>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                <button type="submit" name="save_peserta" class="btn btn-ppg"><i class="fas fa-save me-1"></i> Simpan Peserta</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Import Excel Peserta PPG (SheetJS CDN) -->
<div class="modal fade" id="importPesertaModal" tabindex="-1">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <form method="post" data-spa-form class="modal-content" id="importPesertaForm">
            <input type="hidden" name="csrf_token" value="<?= $ppg->escape($csrfToken) ?>">
            <input type="hidden" name="rows_json" id="imp_rows_json" value="[]">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-file-excel text-success me-2"></i>Import Data Peserta / Murid PPG dari Excel</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-light border d-flex flex-wrap justify-content-between align-items-center gap-2 py-2 small mb-3">
                    <div>
                        <strong>Langkah Import:</strong> 1) Download template Excel → 2) Isi data peserta (<strong>tanpa kolom jenjang</strong> — jenjang otomatis diisi saat Enroll Kelas) → 3) Upload file <code>.xlsx / .xls / .csv</code> di bawah ini.
                    </div>
                    <button type="button" class="btn btn-sm btn-success" onclick="downloadTemplatePesertaExcel()">
                        <i class="fas fa-download me-1"></i> Download Template (.xlsx)
                    </button>
                </div>

                <div class="row g-3 align-items-end mb-3">
                    <div class="col-md-7">
                        <label class="form-label small fw-semibold">Pilih File Excel (.xlsx, .xls, .csv) *</label>
                        <input type="file" id="imp_excel_file" accept=".xlsx,.xls,.csv" class="form-control" onchange="onExcelPesertaFileSelected(this)">
                    </div>
                    <div class="col-md-5">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="skip_duplicate" id="imp_skip_dup" value="1" checked>
                            <label class="form-check-label small fw-semibold" for="imp_skip_dup">
                                Lewati jika Nama Lengkap sudah terdaftar
                            </label>
                        </div>
                    </div>
                </div>

                <div id="imp_status_bar" class="small text-muted mb-2">Belum ada file yang dipilih.</div>

                <!-- Preview Tabel Hasil Parsing Excel -->
                <div id="imp_preview_wrap" class="d-none">
                    <div class="table-responsive border rounded" style="max-height: 320px; overflow-y: auto;">
                        <table class="table table-sm table-hover align-middle mb-0 small">
                            <thead class="table-light sticky-top">
                                <tr>
                                    <th>#</th>
                                    <th>Nama Lengkap</th>
                                    <th>Panggilan</th>
                                    <th>JK</th>
                                    <th>Tgl Lahir</th>
                                    <th>Kelompok</th>
                                    <th>Orang Tua &amp; HP</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody id="imp_preview_tbody"></tbody>
                        </table>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                <button type="submit" name="import_peserta" id="imp_submit_btn" class="btn btn-ppg" disabled>
                    <i class="fas fa-upload me-1"></i> Mulai Import Data
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Preview Foto Besar -->
<div class="modal fade" id="fotoPreviewModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content overflow-hidden">
            <div class="modal-header py-2">
                <h6 class="modal-title mb-0" id="fp_title">Foto Peserta PPG</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body text-center bg-dark p-3">
                <img id="fp_img" src="" alt="Preview Foto" class="img-fluid rounded-3 shadow" style="max-height: 70vh; object-fit: contain;">
            </div>
        </div>
    </div>
</div>

<!-- Modal Detail Siswa Modern (Kartu Santri PPG) -->
<div class="modal fade" id="pesertaDetailModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content overflow-hidden border-0 shadow-lg" style="border-radius: 20px;">
            <!-- Header Kartu Santri Bernuansa Pesantren Remaja -->
            <div class="p-4 text-white position-relative" style="background: linear-gradient(145deg, #07291e 0%, #0f4c3a 55%, #166534 100%); border-bottom: 3px solid #d4a017;">
                <button type="button" class="btn-close btn-close-white position-absolute top-0 end-0 m-3" data-bs-dismiss="modal"></button>
                <div class="d-flex flex-wrap align-items-center gap-3">
                    <div class="position-relative flex-shrink-0">
                        <img id="dt_foto" src="" alt="Foto Santri" class="rounded-4 border border-3 border-warning shadow d-none" style="width: 96px; height: 96px; object-fit: cover; cursor: zoom-in;" onclick="previewPesertaFoto(this.src, document.getElementById('dt_nama').textContent)">
                        <div id="dt_avatar" class="rounded-4 border border-3 border-warning bg-white bg-opacity-10 text-warning fw-bold d-flex align-items-center justify-content-center shadow" style="width: 96px; height: 96px; font-size: 36px;">S</div>
                    </div>
                    <div class="flex-grow-1 min-w-0">
                        <div class="small fw-semibold mb-1" style="color: #fef08a; font-size: 11px;">
                            <i class="fas fa-mosque me-1"></i>KARTU DETAIL SANTRI PPG · PONDOK PESANTREN AULIYA
                        </div>
                        <h4 class="fw-bold mb-1 lh-sm" id="dt_nama">-</h4>
                        <div class="small opacity-75 mb-2" id="dt_panggilan"></div>
                        <div class="d-flex flex-wrap gap-1">
                            <span id="dt_jenjang_badge" class="badge bg-warning text-dark">-</span>
                            <span id="dt_kelompok_badge" class="badge bg-white bg-opacity-25 text-white d-none">-</span>
                            <span id="dt_status_badge" class="badge bg-success">-</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Isi Detail Kartu -->
            <div class="modal-body p-4" style="background: #fdfcf8;">
                <div class="row g-3 small">
                    <div class="col-md-6">
                        <div class="p-3 rounded-3 bg-white border h-100">
                            <div class="text-muted text-uppercase fw-semibold mb-2" style="font-size: 10.5px; letter-spacing: 0.6px;">
                                <i class="fas fa-user text-success me-1"></i>Identitas Santri
                            </div>
                            <div class="d-flex justify-content-between py-1 border-bottom">
                                <span class="text-muted">Jenis Kelamin</span>
                                <strong id="dt_jk">-</strong>
                            </div>
                            <div class="d-flex justify-content-between py-1 border-bottom">
                                <span class="text-muted">Tanggal Lahir</span>
                                <strong id="dt_tgl_lahir">-</strong>
                            </div>
                            <div class="d-flex justify-content-between py-1">
                                <span class="text-muted">Usia</span>
                                <strong id="dt_usia">-</strong>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="p-3 rounded-3 bg-white border h-100">
                            <div class="text-muted text-uppercase fw-semibold mb-2" style="font-size: 10.5px; letter-spacing: 0.6px;">
                                <i class="fas fa-people-roof text-success me-1"></i>Orang Tua / Wali
                            </div>
                            <div class="d-flex justify-content-between py-1 border-bottom">
                                <span class="text-muted">Nama Orang Tua</span>
                                <strong id="dt_ortu">-</strong>
                            </div>
                            <div class="d-flex justify-content-between align-items-center py-1">
                                <span class="text-muted">No. HP / WA</span>
                                <div class="d-flex align-items-center gap-2">
                                    <strong id="dt_hp">-</strong>
                                    <a id="dt_wa_btn" href="#" target="_blank" rel="noopener" class="btn btn-sm btn-success py-0 px-2 d-none" style="font-size: 11px;">
                                        <i class="fab fa-whatsapp me-1"></i>WA
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-12">
                        <div class="p-3 rounded-3 bg-white border">
                            <div class="text-muted text-uppercase fw-semibold mb-1" style="font-size: 10.5px; letter-spacing: 0.6px;">
                                <i class="fas fa-location-dot text-success me-1"></i>Alamat &amp; Catatan
                            </div>
                            <div class="mb-2"><strong>Alamat:</strong> <span id="dt_alamat" class="text-muted">-</span></div>
                            <div><strong>Catatan:</strong> <span id="dt_catatan" class="text-muted">-</span></div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="modal-footer bg-white d-flex justify-content-between">
                <button type="button" class="btn btn-outline-primary btn-sm" id="dt_btn_edit">
                    <i class="fas fa-edit me-1"></i> Edit Data Siswa
                </button>
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>
