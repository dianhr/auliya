            <?php
            $isSettingMateriMode = !empty($settingMateriOnly);
            $allowedKurTabs = [];
            if ($ppg->hasPermission('kurikulum_materi')) $allowedKurTabs[] = 'materi';
            if (!$isSettingMateriMode && $ppg->hasPermission('kurikulum_capaian')) $allowedKurTabs[] = 'capaian';
            if (!$isSettingMateriMode && $ppg->hasPermission('kurikulum_rekap')) $allowedKurTabs[] = 'rekap';
            $kurTab = $isSettingMateriMode ? 'materi' : ($_GET['tab'] ?? ($allowedKurTabs[0] ?? 'capaian'));
            if (!in_array($kurTab, $allowedKurTabs, true)) {
                $kurTab = $allowedKurTabs[0] ?? 'capaian';
            }
            $kurJenjang = $_GET['jenjang'] ?? '';
            $kurKategori = $_GET['kategori'] ?? '';
            $materiKategoriList = $ppg->getMateriKategoriList();
            $materiAll = $ppg->hasPermission('kurikulum_materi') ? $ppg->getKurikulumMateri($kurTab === 'materi' ? $kurJenjang : '', $kurTab === 'materi' ? $kurKategori : '', false) : [];
            $materiAktifList = $ppg->getKurikulumMateri('', '', true);
            ?>
            <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
                <div>
                    <h4 class="fw-bold mb-1"><?= $isSettingMateriMode ? 'CRUD Materi Kurikulum &amp; Target Halaman' : (count($allowedKurTabs) > 1 ? 'Kurikulum &amp; Ketercapaian Materi PPG' : 'Ceklis Capaian Materi Santri') ?></h4>
                    <p class="text-muted small mb-0">
                        <?= $isSettingMateriMode ? 'Langkah 1: Tambahkan daftar materi hadits/kitab beserta target jumlah halaman sebelum menautkannya ke kelas.' : (count($allowedKurTabs) > 1 ? 'Kelola materi hadits beserta target jumlah halaman dan pantau progres ketercapaian tiap santri.' : 'Pilih materi/kitab lalu perbarui halaman yang dicapai atau tandai khatam untuk tiap santri.') ?>
                    </p>
                </div>
                <?php if ($kurTab === 'materi' && $ppg->hasPermission('kurikulum_materi')): ?>
                    <button class="btn btn-ppg" data-bs-toggle="modal" data-bs-target="#materiModal" onclick="resetMateriForm()">
                        <i class="fas fa-plus me-1"></i> Tambah Materi / Hadits
                    </button>
                <?php endif; ?>
            </div>

            <?php if (count($allowedKurTabs) > 1): ?>
                <ul class="nav nav-pills mb-3">
                    <?php if ($ppg->hasPermission('kurikulum_materi')): ?>
                        <li class="nav-item">
                            <a class="nav-link <?= $kurTab === 'materi' ? 'active bg-success' : 'text-dark' ?>" href="ppg_admin.php?page=kurikulum&tab=materi">
                                <i class="fas fa-book me-1"></i> Manajemen Materi
                            </a>
                        </li>
                    <?php endif; ?>
                    <?php if ($ppg->hasPermission('kurikulum_capaian')): ?>
                        <li class="nav-item">
                            <a class="nav-link <?= $kurTab === 'capaian' ? 'active bg-success' : 'text-dark' ?>" href="ppg_admin.php?page=kurikulum&tab=capaian">
                                <i class="fas fa-tasks me-1"></i> Input Capaian Santri
                            </a>
                        </li>
                    <?php endif; ?>
                    <?php if ($ppg->hasPermission('kurikulum_rekap')): ?>
                        <li class="nav-item">
                            <a class="nav-link <?= $kurTab === 'rekap' ? 'active bg-success' : 'text-dark' ?>" href="ppg_admin.php?page=kurikulum&tab=rekap">
                                <i class="fas fa-chart-simple me-1"></i> Rekap Ketercapaian
                            </a>
                        </li>
                    <?php endif; ?>
                </ul>
            <?php endif; ?>

            <?php if ($kurTab === 'materi'): ?>
                <!-- Filter Materi -->
                <div class="card card-clean p-3 mb-3">
                    <form method="get" data-spa-filter class="row g-2 align-items-end">
                        <input type="hidden" name="page" value="<?= $isSettingMateriMode ? 'setting_ppg' : 'kurikulum' ?>">
                        <?php if ($isSettingMateriMode): ?>
                            <input type="hidden" name="step" value="1">
                        <?php else: ?>
                            <input type="hidden" name="tab" value="materi">
                        <?php endif; ?>
                        <div class="col-md-4">
                            <label class="form-label small mb-1">Kategori</label>
                            <select name="kategori" class="form-select form-select-sm">
                                <option value="">Semua Kategori</option>
                                <?php foreach ($materiKategoriList as $kKode => $kLabel): ?>
                                    <option value="<?= $ppg->escape($kKode) ?>" <?= $kurKategori === $kKode ? 'selected' : '' ?>><?= $ppg->escape($kLabel) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-5">
                            <label class="form-label small mb-1">Jenjang Target</label>
                            <select name="jenjang" class="form-select form-select-sm">
                                <?= PpgController::renderJenjangOptionsHtml($kurJenjang, true, 'Semua Jenjang') ?>
                            </select>
                        </div>
                        <div class="col-md-3 d-flex gap-1">
                            <button type="submit" class="btn btn-ppg btn-sm w-100"><i class="fas fa-filter me-1"></i> Filter</button>
                            <a data-spa-link href="ppg_admin.php?page=kurikulum&tab=materi" class="btn btn-outline-secondary btn-sm">Reset</a>
                        </div>
                    </form>
                </div>

                <!-- Daftar Materi -->
                <div class="card card-clean p-3">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>#</th>
                                    <th>Kategori</th>
                                    <th>Nama Materi / Kitab Hadits</th>
                                    <th>Jenjang</th>
                                    <th class="text-center">Target Halaman</th>
                                    <th>Status</th>
                                    <th class="text-end">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($materiAll)): ?>
                                    <tr><td colspan="7" class="text-center text-muted py-4">Belum ada materi kurikulum. Klik <strong>Tambah Materi / Hadits</strong> untuk menambahkan.</td></tr>
                                <?php else: ?>
                                    <?php foreach ($materiAll as $idx => $m): ?>
                                        <tr>
                                            <td class="small text-muted"><?= $idx + 1 ?></td>
                                            <td><span class="badge bg-light text-dark border"><?= $ppg->escape(PpgController::kategoriMateriLabel($m['kategori'])) ?></span></td>
                                            <td>
                                                <div class="fw-semibold"><?= $ppg->escape($m['nama_materi']) ?></div>
                                                <?php if (!empty($m['keterangan'])): ?>
                                                    <small class="text-muted"><?= $ppg->escape($m['keterangan']) ?></small>
                                                <?php endif; ?>
                                            </td>
                                            <td><span class="badge <?= PpgController::jenjangBadgeClass($m['jenjang']) ?>"><?= PpgController::jenjangLabel($m['jenjang']) ?></span></td>
                                            <td class="text-center fw-bold"><?= (int)$m['jumlah_halaman'] ?> <small class="text-muted fw-normal">hal</small></td>
                                            <td>
                                                <span class="badge <?= $m['aktif'] ? 'bg-success' : 'bg-secondary' ?>">
                                                    <?= $m['aktif'] ? 'Aktif' : 'Nonaktif' ?>
                                                </span>
                                            </td>
                                            <td class="text-end text-nowrap">
                                                <a data-spa-link href="ppg_admin.php?page=kurikulum&tab=capaian&materi_id=<?= (int)$m['id'] ?>" class="btn btn-sm btn-outline-success" title="Input Capaian Santri">
                                                    <i class="fas fa-tasks"></i>
                                                </a>
                                                <?php if ($ppg->hasPermission('kurikulum_materi')): ?>
                                                    <button class="btn btn-sm btn-outline-primary" onclick='editMateri(<?= json_encode($m, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>)' title="Edit Materi">
                                                        <i class="fas fa-edit"></i>
                                                    </button>
                                                    <a href="ppg_admin.php?page=kurikulum&delete_materi=<?= (int)$m['id'] ?>&token=<?= urlencode($csrfToken) ?><?= $isSettingMateriMode ? '&from_setting=1' : '' ?>"
                                                       class="btn btn-sm btn-outline-danger"
                                                       data-spa-delete data-spa-confirm="Hapus materi ini beserta data capaian santrinya?" title="Hapus">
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

                <!-- Modal Materi -->
                <div class="modal fade" id="materiModal" tabindex="-1">
                    <div class="modal-dialog">
                        <form method="post" data-spa-form class="modal-content">
                            <input type="hidden" name="csrf_token" id="m_csrf_token" value="<?= $ppg->escape($csrfToken) ?>">
                            <input type="hidden" name="id" id="materi_id" value="0">
                            <?php if ($isSettingMateriMode): ?>
                                <input type="hidden" name="from_setting" value="1">
                            <?php endif; ?>
                            <div class="modal-header">
                                <h5 class="modal-title" id="materiModalTitle">Tambah Materi / Kitab Hadits</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                            </div>
                            <div class="modal-body">
                                <div class="mb-3">
                                    <label class="form-label small fw-semibold">Kategori Materi *</label>
                                    <div class="input-group">
                                        <select name="kategori" id="m_kategori" class="form-select">
                                            <?php foreach ($materiKategoriList as $kKode => $kLabel): ?>
                                                <option value="<?= $ppg->escape($kKode) ?>"><?= $ppg->escape($kLabel) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                        <button type="button" class="btn btn-outline-success" onclick="toggleInlineMateriKategori()" title="Tambah Kategori Materi Baru">
                                            <i class="fas fa-plus"></i>
                                        </button>
                                    </div>
                                    <div id="inlineMateriKatWrap" class="mt-2 p-2 border rounded bg-light d-none">
                                        <div class="input-group input-group-sm">
                                            <input type="text" id="inlineMateriKatInput" class="form-control" placeholder="Kategori baru (cth: Fiqih / Tajwid / Akhlak)" onkeydown="if(event.key==='Enter'){event.preventDefault();saveInlineMateriKategori();}">
                                            <button type="button" class="btn btn-success" id="inlineMateriKatSaveBtn" onclick="saveInlineMateriKategori()">
                                                <i class="fas fa-check me-1"></i>Tambah
                                            </button>
                                            <button type="button" class="btn btn-outline-secondary" onclick="toggleInlineMateriKategori(false)">
                                                <i class="fas fa-times"></i>
                                            </button>
                                        </div>
                                        <small id="inlineMateriKatMsg" class="d-block mt-1 text-muted" style="font-size: 11px;">Ketik nama kategori baru lalu tekan Enter atau klik Tambah.</small>
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label small fw-semibold">Nama Materi / Kitab Hadits *</label>
                                    <input type="text" name="nama_materi" id="m_nama_materi" class="form-control" required placeholder="cth: Kitab Sholat / Hadits Shohih Bukhori">
                                </div>
                                <div class="row g-3 mb-3">
                                    <div class="col-md-6">
                                        <label class="form-label small fw-semibold">Jenjang Target *</label>
                                        <select name="jenjang" id="m_jenjang" class="form-select">
                                            <?= PpgController::renderJenjangOptionsHtml('', true) ?>
                                        </select>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label small fw-semibold">Target Jumlah Halaman *</label>
                                        <input type="number" name="jumlah_halaman" id="m_jumlah_halaman" class="form-control" min="1" value="100" required>
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label small fw-semibold">Keterangan</label>
                                    <textarea name="keterangan" id="m_keterangan" class="form-control" rows="2" placeholder="Catatan kurikulum / edisi kitab..."></textarea>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="aktif" id="m_aktif" value="1" checked>
                                    <label class="form-check-label small" for="m_aktif">Materi Aktif (dihitung dalam ketercapaian santri)</label>
                                </div>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                                <button type="submit" name="save_materi" class="btn btn-ppg">Simpan Materi</button>
                            </div>
                        </form>
                    </div>
                </div>

            <?php elseif ($kurTab === 'capaian'): ?>
                <?php
                $kelasListCap = $ppg->getJadwalForCurrentUser();
                $selectedKelasCap = isset($_GET['jadwal_id']) ? (int)$_GET['jadwal_id'] : 0;

                if ($isScopedRole) {
                    $validKelasIds = array_map(function($k) { return (int)$k['id']; }, $kelasListCap);
                    if (!in_array($selectedKelasCap, $validKelasIds, true)) {
                        $selectedKelasCap = !empty($validKelasIds) ? $validKelasIds[0] : 0;
                    }
                    $materiOptionsCap = $selectedKelasCap > 0 ? $ppg->getMateriByJadwal($selectedKelasCap) : [];
                    $kurJenjang = '';
                } else {
                    $materiOptionsCap = $selectedKelasCap > 0
                        ? ($ppg->getMateriByJadwal($selectedKelasCap) ?: $materiAktifList)
                        : $materiAktifList;
                }

                $selectedMateriId = isset($_GET['materi_id']) ? (int)$_GET['materi_id'] : 0;
                $validMateriIds = array_map(function($m) { return (int)$m['id']; }, $materiOptionsCap);
                if (!in_array($selectedMateriId, $validMateriIds, true)) {
                    $selectedMateriId = !empty($validMateriIds) ? $validMateriIds[0] : 0;
                }

                $capaianData = ($selectedMateriId > 0 && (!$isScopedRole || $selectedKelasCap > 0))
                    ? $ppg->getCapaianByMateri($selectedMateriId, $kurJenjang, $selectedKelasCap)
                    : ['materi' => null, 'rows' => []];
                $selectedMateri = $capaianData['materi'];
                $capaianRows = $capaianData['rows'];
                ?>
                <div class="card card-clean p-3 mb-3">
                    <form method="get" data-spa-filter class="row g-2 align-items-end">
                        <input type="hidden" name="page" value="kurikulum">
                        <input type="hidden" name="tab" value="capaian">
                        <div class="<?= !$isScopedRole ? 'col-md-3' : 'col-md-5' ?>">
                            <label class="form-label small mb-1"><?= !$isScopedRole ? 'Filter Kelas (Mapping)' : 'Kelas Saya' ?></label>
                            <select name="jadwal_id" class="form-select form-select-sm" onchange="this.form.requestSubmit ? this.form.requestSubmit() : this.form.dispatchEvent(new Event('submit',{cancelable:true,bubbles:true}))">
                                <?php if (!$isScopedRole): ?>
                                    <option value="0">Semua Kelas</option>
                                <?php elseif (empty($kelasListCap)): ?>
                                    <option value="0">-- Belum ada kelas di-mapping --</option>
                                <?php endif; ?>
                                <?php foreach ($kelasListCap as $kl): ?>
                                    <option value="<?= (int)$kl['id'] ?>" <?= (int)$kl['id'] === $selectedKelasCap ? 'selected' : '' ?>>
                                        <?= $ppg->escape($kl['nama_kelas']) ?> (<?= (int)($kl['jumlah_anggota'] ?? 0) ?> santri)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="<?= !$isScopedRole ? 'col-md-4' : 'col-md-5' ?>">
                            <label class="form-label small mb-1">Pilih Materi / Kitab Hadits</label>
                            <select name="materi_id" class="form-select form-select-sm" <?= empty($materiOptionsCap) ? 'disabled' : '' ?>>
                                <?php if (empty($materiOptionsCap)): ?>
                                    <option value="">-- Belum ada materi di-mapping --</option>
                                <?php else: ?>
                                    <?php foreach ($materiOptionsCap as $ma): ?>
                                        <option value="<?= (int)$ma['id'] ?>" <?= (int)$ma['id'] === $selectedMateriId ? 'selected' : '' ?>>
                                            [<?= PpgController::kategoriMateriLabel($ma['kategori']) ?>] <?= $ppg->escape($ma['nama_materi']) ?> (<?= (int)$ma['jumlah_halaman'] ?> hal)
                                        </option>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </select>
                        </div>
                        <?php if (!$isScopedRole): ?>
                            <div class="col-md-3">
                                <label class="form-label small mb-1">Filter Jenjang Santri</label>
                                <select name="jenjang" class="form-select form-select-sm">
                                    <?= PpgController::renderJenjangOptionsHtml($kurJenjang, false, 'Sesuai Target Materi') ?>
                                </select>
                            </div>
                        <?php endif; ?>
                        <div class="col-md-2">
                            <button type="submit" class="btn btn-ppg btn-sm w-100"><i class="fas fa-search me-1"></i> Muat</button>
                        </div>
                    </form>
                </div>

                <div class="card card-clean p-3">
                    <?php if ($isScopedRole && empty($kelasListCap)): ?>
                        <div class="text-center text-muted py-4">
                            Belum ada kelas yang di-mapping untuk akun pengajar Anda.<br>
                            <small>Hubungi Admin PPG untuk menautkan akun Anda di menu <strong>Akun &amp; Role PPG</strong> dan mengatur <strong>Mapping Kelas</strong>.</small>
                        </div>
                    <?php elseif (!$selectedMateri): ?>
                        <div class="text-center text-muted py-4">
                            <?= !$isScopedRole
                                ? 'Tambahkan materi terlebih dahulu pada tab <strong>Manajemen Materi</strong> untuk mulai mencatat ketercapaian santri.'
                                : 'Belum ada materi kurikulum yang di-mapping untuk kelas ini. Hubungi Admin PPG untuk menambahkan materi di menu <strong>Mapping Kelas</strong>.' ?>
                        </div>
                    <?php elseif (empty($capaianRows)): ?>
                        <div class="text-center text-muted py-4">
                            Belum ada santri/peserta PPG aktif yang sesuai dengan jenjang materi ini.
                        </div>
                    <?php else: ?>
                        <?php $targetHal = max(1, (int)$selectedMateri['jumlah_halaman']); ?>
                        <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 pb-2 border-bottom gap-2">
                            <div>
                                <h6 class="fw-bold mb-0"><?= $ppg->escape($selectedMateri['nama_materi']) ?></h6>
                                <small class="text-muted">
                                    Kategori: <strong><?= $ppg->escape(PpgController::kategoriMateriLabel($selectedMateri['kategori'])) ?></strong> ·
                                    Target: <strong><?= $targetHal ?> halaman</strong> ·
                                    Jenjang: <strong><?= $ppg->escape(PpgController::jenjangLabel($selectedMateri['jenjang'])) ?></strong>
                                </small>
                            </div>
                            <div class="d-flex flex-wrap align-items-center gap-1">
                                <span class="small text-muted me-1">Tandai semua santri:</span>
                                <input type="number" id="batch_range_from" class="form-control form-control-sm" style="width: 78px;" min="1" max="<?= $targetHal ?>" placeholder="Dari">
                                <span class="small text-muted">–</span>
                                <input type="number" id="batch_range_to" class="form-control form-control-sm" style="width: 78px;" min="1" max="<?= $targetHal ?>" placeholder="Sampai">
                                <button type="button" class="btn btn-sm btn-outline-success" onclick="applyBatchRangeAll(<?= $targetHal ?>, true)">
                                    <i class="fas fa-check me-1"></i>Centang
                                </button>
                            </div>
                        </div>

                        <form method="post" data-spa-form>
                            <input type="hidden" name="csrf_token" value="<?= $ppg->escape($csrfToken) ?>">
                            <input type="hidden" name="materi_id" value="<?= (int)$selectedMateri['id'] ?>">
                            <input type="hidden" name="filter_jenjang" value="<?= $ppg->escape($kurJenjang) ?>">
                            <input type="hidden" name="filter_jadwal_id" value="<?= (int)$selectedKelasCap ?>">

                            <div class="table-responsive">
                                <table class="table table-sm table-hover align-middle">
                                    <thead class="table-light">
                                        <tr>
                                            <th>#</th>
                                            <th>Nama Santri PPG</th>
                                            <th>Jenjang</th>
                                            <th style="width: 225px;">Halaman Dicapai</th>
                                            <th style="min-width: 190px;">Ketercapaian &amp; Halaman Bolong</th>
                                            <th>Catatan</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($capaianRows as $i => $cr):
                                            $pid = (int)$cr['peserta_id'];
                                            $halInfo = PpgController::buildCapaianHalamanInfo($cr['halaman_selesai'] ?? '', $cr['halaman_dicapai'] ?? 0, $targetHal);
                                            $hal = $halInfo['done_count'];
                                            $pct = round(($hal / $targetHal) * 100, 1);
                                            $barColor = $pct >= 100 ? 'bg-success' : ($pct >= 50 ? 'bg-info' : 'bg-warning');
                                        ?>
                                            <tr>
                                                <td class="small text-muted"><?= $i + 1 ?></td>
                                                <td class="fw-semibold small">
                                                    <input type="hidden" name="halaman_selesai[<?= $pid ?>]" id="hal_selesai_<?= $pid ?>" value="<?= $ppg->escape($halInfo['done_ranges']) ?>">
                                                    <input type="hidden" name="halaman_mode_grid[<?= $pid ?>]" id="hal_mode_grid_<?= $pid ?>" value="<?= !empty($cr['halaman_selesai']) ? '1' : '0' ?>">
                                                    <?= $ppg->escape($cr['nama_lengkap']) ?>
                                                    <?php if (!empty($cr['kelompok'])): ?>
                                                        <br><span class="text-muted fw-normal"><?= $ppg->escape($cr['kelompok']) ?></span>
                                                    <?php endif; ?>
                                                </td>
                                                <td><span class="badge <?= PpgController::jenjangBadgeClass($cr['jenjang']) ?>"><?= PpgController::jenjangLabel($cr['jenjang']) ?></span></td>
                                                <td>
                                                    <div class="input-group input-group-sm">
                                                        <input type="number"
                                                               name="halaman_dicapai[<?= $pid ?>]"
                                                               id="hal_input_<?= $pid ?>"
                                                               class="form-control"
                                                               min="0"
                                                               max="<?= $targetHal ?>"
                                                               value="<?= $hal ?>"
                                                               oninput="updateProgressRow(<?= $pid ?>, <?= $targetHal ?>)">
                                                        <span class="input-group-text">/ <?= $targetHal ?></span>
                                                        <button type="button" class="btn btn-outline-primary" title="Ceklis Per Halaman (Kelola Halaman Bolong)" onclick='openCapaianGrid(<?= $pid ?>, <?= json_encode($cr["nama_lengkap"]) ?>, <?= json_encode($selectedMateri["nama_materi"]) ?>, <?= $targetHal ?>)'>
                                                            <i class="fas fa-table-cells"></i>
                                                        </button>
                                                        <button type="button" class="btn btn-outline-success" title="Tandai Khatam" onclick="setKhatamRow(<?= $pid ?>, <?= $targetHal ?>)">
                                                            <i class="fas fa-check"></i>
                                                        </button>
                                                    </div>
                                                </td>
                                                <td>
                                                    <div class="d-flex justify-content-between small mb-1">
                                                        <span id="pct_text_<?= $pid ?>" class="fw-semibold"><?= $pct ?>%</span>
                                                        <span id="status_text_<?= $pid ?>" class="<?= $pct >= 100 ? 'text-success fw-semibold' : 'text-muted' ?>">
                                                            <?= $pct >= 100 ? 'Khatam' : ($hal . ' hal') ?>
                                                        </span>
                                                    </div>
                                                    <div class="progress" style="height: 8px;">
                                                        <div id="bar_<?= $pid ?>" class="progress-bar <?= $barColor ?>" style="width: <?= $pct ?>%"></div>
                                                    </div>
                                                    <div id="bolong_wrap_<?= $pid ?>" class="mt-1 <?= $halInfo['bolong_count'] > 0 ? '' : 'd-none' ?>">
                                                        <?php if ($halInfo['bolong_count'] > 0): ?>
                                                            <span class="badge bg-danger bg-opacity-10 text-danger border border-danger-subtle fw-normal" style="font-size: 10px;">
                                                                <i class="fas fa-circle-exclamation me-1"></i>Bolong: Hal. <?= $ppg->escape($halInfo['bolong_text']) ?>
                                                            </span>
                                                        <?php endif; ?>
                                                    </div>
                                                </td>
                                                <td>
                                                    <input type="text" name="catatan_capaian[<?= $pid ?>]" class="form-control form-control-sm" value="<?= $ppg->escape($cr['catatan']) ?>" placeholder="Catatan...">
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>

                            <div class="text-end mt-3">
                                <button type="submit" name="save_capaian" class="btn btn-ppg btn-mobile-full">
                                    <i class="fas fa-save me-1"></i> Simpan Ketercapaian Materi
                                </button>
                            </div>
                        </form>
                    <?php endif; ?>
                </div>

            <?php else: ?>
                <?php $rekapKur = $ppg->getRekapKetercapaianPeserta($kurJenjang); ?>
                <div class="card card-clean p-3 mb-3">
                    <form method="get" data-spa-filter class="row g-2 align-items-end">
                        <input type="hidden" name="page" value="kurikulum">
                        <input type="hidden" name="tab" value="rekap">
                        <div class="col-md-5">
                            <label class="form-label small mb-1">Filter Jenjang Santri</label>
                            <select name="jenjang" class="form-select form-select-sm">
                                <?= PpgController::renderJenjangOptionsHtml($kurJenjang, false, 'Semua Jenjang') ?>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <button type="submit" class="btn btn-ppg btn-sm w-100"><i class="fas fa-filter me-1"></i> Tampilkan Rekap</button>
                        </div>
                    </form>
                </div>

                <div class="card card-clean p-3">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>#</th>
                                    <th>Nama Santri PPG</th>
                                    <th>Jenjang</th>
                                    <th class="text-center">Materi Khatam</th>
                                    <th class="text-center">Halaman Dicapai</th>
                                    <th style="min-width: 200px;">Persentase Ketercapaian</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($rekapKur)): ?>
                                    <tr><td colspan="6" class="text-center text-muted py-4">Belum ada data santri aktif.</td></tr>
                                <?php else: ?>
                                    <?php foreach ($rekapKur as $i => $rk):
                                        $totTarget = (int)$rk['total_target_halaman'];
                                        $totCapai = (int)$rk['total_halaman_dicapai'];
                                        $pctAll = $totTarget > 0 ? round(($totCapai / $totTarget) * 100, 1) : 0;
                                        $barCls = $pctAll >= 100 ? 'bg-success' : ($pctAll >= 50 ? 'bg-info' : 'bg-warning');
                                    ?>
                                        <tr>
                                            <td class="small text-muted"><?= $i + 1 ?></td>
                                            <td class="fw-semibold small">
                                                <?= $ppg->escape($rk['nama_lengkap']) ?>
                                                <?php if (!empty($rk['kelompok'])): ?>
                                                    <br><span class="text-muted fw-normal"><?= $ppg->escape($rk['kelompok']) ?></span>
                                                <?php endif; ?>
                                            </td>
                                            <td><span class="badge <?= PpgController::jenjangBadgeClass($rk['jenjang']) ?>"><?= PpgController::jenjangLabel($rk['jenjang']) ?></span></td>
                                            <td class="text-center small fw-semibold">
                                                <?= (int)$rk['materi_khatam'] ?> / <?= (int)$rk['total_materi'] ?>
                                            </td>
                                            <td class="text-center small">
                                                <strong><?= $totCapai ?></strong> / <?= $totTarget ?> hal
                                            </td>
                                            <td>
                                                <div class="d-flex justify-content-between small mb-1">
                                                    <span class="fw-bold"><?= $pctAll ?>%</span>
                                                    <span class="text-muted"><?= $totTarget > 0 ? ($pctAll >= 100 ? 'Tuntas' : 'Berjalan') : 'Belum ada materi' ?></span>
                                                </div>
                                                <div class="progress" style="height: 9px;">
                                                    <div class="progress-bar <?= $barCls ?>" style="width: <?= $pctAll ?>%"></div>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            <?php endif; ?>
