            <?php
            $allowedAbsTabs = [];
            if ($ppg->hasPermission('absensi_input')) $allowedAbsTabs[] = 'input';
            if ($ppg->hasPermission('absensi_rekap')) $allowedAbsTabs[] = 'rekap';
            $tab = $_GET['tab'] ?? ($allowedAbsTabs[0] ?? 'input');
            if (!in_array($tab, $allowedAbsTabs, true)) {
                $tab = $allowedAbsTabs[0] ?? 'input';
            }
            $tanggal = $_GET['tanggal'] ?? date('Y-m-d');
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal)) {
                $tanggal = date('Y-m-d');
            }
            $jenjangAbs = $_GET['jenjang'] ?? '';
            $bulanRekap = $_GET['bulan'] ?? date('Y-m');
            if (!preg_match('/^\d{4}-\d{2}$/', $bulanRekap)) {
                $bulanRekap = date('Y-m');
            }
            $jadwalAll = $ppg->getJadwal();
            ?>
            <div class="mb-3">
                <h4 class="fw-bold mb-1"><?= count($allowedAbsTabs) > 1 ? 'Absensi &amp; Rekap Kehadiran PPG' : 'Absensi Santri PPG' ?></h4>
                <p class="text-muted small mb-0">
                    <?= count($allowedAbsTabs) > 1 ? 'Catat kehadiran pengajian per tanggal dan pantau rekap bulanan per jenjang maupun per peserta.' : 'Pilih tanggal dan kelas, lalu ceklis status kehadiran tiap santri.' ?>
                </p>
            </div>

            <?php if (count($allowedAbsTabs) > 1): ?>
                <ul class="nav nav-pills mb-3">
                    <li class="nav-item">
                        <a class="nav-link <?= $tab === 'input' ? 'active bg-success' : 'text-dark' ?>" href="ppg_admin.php?page=absensi&tab=input&tanggal=<?= urlencode($tanggal) ?>&jenjang=<?= urlencode($jenjangAbs) ?>">
                            <i class="fas fa-pen-to-square me-1"></i> Input Absensi Harian
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= $tab === 'rekap' ? 'active bg-success' : 'text-dark' ?>" href="ppg_admin.php?page=absensi&tab=rekap&bulan=<?= urlencode($bulanRekap) ?>&jenjang=<?= urlencode($jenjangAbs) ?>">
                            <i class="fas fa-chart-bar me-1"></i> Rekap Kehadiran
                        </a>
                    </li>
                </ul>
            <?php endif; ?>

            <?php if ($tab === 'input'): ?>
                <?php
                $kelasListAbs = $ppg->getJadwalForCurrentUser();
                $selectedKelasAbs = isset($_GET['jadwal_id']) ? (int)$_GET['jadwal_id'] : 0;
                if ($isScopedRole) {
                    $validAbsKelasIds = array_map(function($k) { return (int)$k['id']; }, $kelasListAbs);
                    if (!in_array($selectedKelasAbs, $validAbsKelasIds, true)) {
                        $selectedKelasAbs = !empty($validAbsKelasIds) ? $validAbsKelasIds[0] : 0;
                    }
                    $jenjangAbs = '';
                    $pesertaAktif = $selectedKelasAbs > 0 ? $ppg->getPesertaByJadwal($selectedKelasAbs) : [];
                } else {
                    $pesertaAktif = $selectedKelasAbs > 0
                        ? $ppg->getPesertaByJadwal($selectedKelasAbs, $jenjangAbs)
                        : $ppg->getPeserta($jenjangAbs, 'aktif', '');
                }
                $existingAbsensi = $ppg->getAbsensiByDate($tanggal, $jenjangAbs);
                ?>
                <div class="card card-clean p-3 mb-3">
                    <form method="get" data-spa-filter class="row g-2 align-items-end">
                        <input type="hidden" name="page" value="absensi">
                        <input type="hidden" name="tab" value="input">
                        <div class="<?= !$isScopedRole ? 'col-md-3' : 'col-md-4' ?>">
                            <label class="form-label small mb-1">Tanggal Pengajian</label>
                            <input type="date" name="tanggal" class="form-control form-control-sm" value="<?= $ppg->escape($tanggal) ?>">
                        </div>
                        <div class="<?= !$isScopedRole ? 'col-md-4' : 'col-md-6' ?>">
                            <label class="form-label small mb-1"><?= !$isScopedRole ? 'Filter Kelas (Mapping)' : 'Kelas Saya' ?></label>
                            <select name="jadwal_id" class="form-select form-select-sm">
                                <?php if (!$isScopedRole): ?>
                                    <option value="0">Semua Kelas</option>
                                <?php elseif (empty($kelasListAbs)): ?>
                                    <option value="0">-- Belum ada kelas di-mapping --</option>
                                <?php endif; ?>
                                <?php foreach ($kelasListAbs as $jw): ?>
                                    <option value="<?= (int)$jw['id'] ?>" <?= (int)$jw['id'] === $selectedKelasAbs ? 'selected' : '' ?>>
                                        <?= $ppg->escape($jw['nama_kelas']) ?> (<?= (int)($jw['jumlah_anggota'] ?? 0) ?> anggota)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <?php if (!$isScopedRole): ?>
                            <div class="col-md-3">
                                <label class="form-label small mb-1">Filter Jenjang</label>
                                <select name="jenjang" class="form-select form-select-sm">
                                    <?= PpgController::renderJenjangOptionsHtml($jenjangAbs, false, 'Semua Jenjang') ?>
                                </select>
                            </div>
                        <?php endif; ?>
                        <div class="col-md-2">
                            <button type="submit" class="btn btn-ppg btn-sm w-100"><i class="fas fa-filter me-1"></i> Tampilkan</button>
                        </div>
                    </form>
                </div>

                <div class="card card-clean p-3">
                    <?php if ($isScopedRole && empty($kelasListAbs)): ?>
                        <div class="text-center text-muted py-4">
                            Belum ada kelas yang di-mapping untuk akun pengajar Anda.<br>
                            <small>Hubungi Admin PPG untuk menautkan akun Anda di menu <strong>Akun &amp; Role PPG</strong> dan mengatur <strong>Mapping Kelas</strong>.</small>
                        </div>
                    <?php elseif (empty($pesertaAktif)): ?>
                        <div class="text-center text-muted py-4">
                            Belum ada anggota santri aktif untuk kelas ini.
                        </div>
                    <?php else: ?>
                        <form method="post" data-spa-form>
                            <input type="hidden" name="csrf_token" value="<?= $ppg->escape($csrfToken) ?>">
                            <input type="hidden" name="tanggal" value="<?= $ppg->escape($tanggal) ?>">
                            <input type="hidden" name="filter_jenjang" value="<?= $ppg->escape($jenjangAbs) ?>">
                            <input type="hidden" name="filter_jadwal_id" value="<?= (int)$selectedKelasAbs ?>">

                            <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
                                <div class="d-flex align-items-center gap-2">
                                    <?php if (!$isScopedRole): ?>
                                        <label class="small fw-semibold mb-0">Kelas / Jadwal:</label>
                                        <select name="jadwal_id" class="form-select form-select-sm" style="width: auto;">
                                            <option value="0">-- Umum --</option>
                                            <?php foreach ($kelasListAbs as $jw): ?>
                                                <option value="<?= (int)$jw['id'] ?>" <?= (int)$jw['id'] === $selectedKelasAbs ? 'selected' : '' ?>><?= $ppg->escape($jw['nama_kelas'] . ' (' . $jw['hari'] . ')') ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    <?php else: ?>
                                        <input type="hidden" name="jadwal_id" value="<?= (int)$selectedKelasAbs ?>">
                                        <span class="small text-muted">Menampilkan <strong><?= count($pesertaAktif) ?> anggota kelas</strong> Anda.</span>
                                    <?php endif; ?>
                                </div>
                                <button type="button" class="btn btn-sm btn-outline-success" onclick="setAllHadir()">
                                    <i class="fas fa-check-double me-1"></i> Set Semua Hadir
                                </button>
                            </div>

                            <div class="table-responsive">
                                <table class="table table-sm table-hover align-middle">
                                    <thead class="table-light">
                                        <tr>
                                            <th>#</th>
                                            <th>Nama Peserta</th>
                                            <th>Jenjang</th>
                                            <th style="min-width: 180px;">Status Kehadiran</th>
                                            <th>Catatan</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($pesertaAktif as $i => $pa):
                                            $pid = (int)$pa['id'];
                                            $savedRow = $existingAbsensi[$pid] ?? null;
                                            $stVal = $savedRow['status_kehadiran'] ?? 'hadir';
                                            $catVal = $savedRow['catatan'] ?? '';
                                        ?>
                                            <tr>
                                                <td class="small text-muted"><?= $i + 1 ?></td>
                                                <td class="fw-semibold small">
                                                    <?= $ppg->escape($pa['nama_lengkap']) ?>
                                                    <input type="hidden" name="peserta_jenjang[<?= $pid ?>]" value="<?= $ppg->escape($pa['jenjang']) ?>">
                                                </td>
                                                <td><span class="badge <?= PpgController::jenjangBadgeClass($pa['jenjang']) ?>"><?= PpgController::jenjangLabel($pa['jenjang']) ?></span></td>
                                                <td>
                                                    <select name="status_kehadiran[<?= $pid ?>]" class="form-select form-select-sm absensi-status-select">
                                                        <option value="hadir" <?= $stVal === 'hadir' ? 'selected' : '' ?>>Hadir</option>
                                                        <option value="izin" <?= $stVal === 'izin' ? 'selected' : '' ?>>Izin</option>
                                                        <option value="sakit" <?= $stVal === 'sakit' ? 'selected' : '' ?>>Sakit</option>
                                                        <option value="alfa" <?= $stVal === 'alfa' ? 'selected' : '' ?>>Alfa</option>
                                                    </select>
                                                </td>
                                                <td>
                                                    <input type="text" name="catatan_absensi[<?= $pid ?>]" class="form-control form-control-sm" value="<?= $ppg->escape($catVal) ?>" placeholder="Keterangan...">
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>

                            <div class="text-end mt-3">
                                <button type="submit" name="save_absensi" class="btn btn-ppg btn-mobile-full">
                                    <i class="fas fa-save me-1"></i> Simpan Absensi (<?= $ppg->escape($tanggal) ?>)
                                </button>
                            </div>
                        </form>
                    <?php endif; ?>
                </div>

            <?php else: ?>
                <?php
                $rekapHarian = $ppg->getRekapAbsensiHarian($bulanRekap, $jenjangAbs);
                $rekapPeserta = $ppg->getRekapAbsensiPerPeserta($bulanRekap, $jenjangAbs);
                ?>
                <div class="card card-clean p-3 mb-3">
                    <form method="get" data-spa-filter class="row g-2 align-items-end">
                        <input type="hidden" name="page" value="absensi">
                        <input type="hidden" name="tab" value="rekap">
                        <div class="col-md-4">
                            <label class="form-label small mb-1">Bulan</label>
                            <input type="month" name="bulan" class="form-control form-control-sm" value="<?= $ppg->escape($bulanRekap) ?>">
                        </div>
                        <div class="col-md-5">
                            <label class="form-label small mb-1">Jenjang</label>
                            <select name="jenjang" class="form-select form-select-sm">
                                <?= PpgController::renderJenjangOptionsHtml($jenjangAbs, false, 'Semua Jenjang') ?>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <button type="submit" class="btn btn-ppg btn-sm w-100"><i class="fas fa-filter me-1"></i> Tampilkan Rekap</button>
                        </div>
                    </form>
                </div>

                <div class="row g-3">
                    <div class="col-lg-5">
                        <div class="card card-clean p-3 h-100">
                            <h6 class="fw-bold mb-3">Rekap Per Pertemuan (<?= $ppg->escape($bulanRekap) ?>)</h6>
                            <div class="table-responsive">
                                <table class="table table-sm align-middle mb-0">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Tanggal</th>
                                            <th>Jenjang</th>
                                            <th class="text-center">H</th>
                                            <th class="text-center">I</th>
                                            <th class="text-center">S</th>
                                            <th class="text-center">A</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (empty($rekapHarian)): ?>
                                            <tr><td colspan="6" class="text-center text-muted py-3">Belum ada data absensi di bulan ini.</td></tr>
                                        <?php else: ?>
                                            <?php foreach ($rekapHarian as $rh): ?>
                                                <tr>
                                                    <td class="small"><?= $ppg->escape(date('d/m/Y', strtotime($rh['tanggal']))) ?></td>
                                                    <td><span class="badge <?= PpgController::jenjangBadgeClass($rh['jenjang']) ?>"><?= PpgController::jenjangLabel($rh['jenjang']) ?></span></td>
                                                    <td class="text-center text-success fw-semibold"><?= (int)$rh['hadir'] ?></td>
                                                    <td class="text-center text-info"><?= (int)$rh['izin'] ?></td>
                                                    <td class="text-center text-warning"><?= (int)$rh['sakit'] ?></td>
                                                    <td class="text-center text-danger"><?= (int)$rh['alfa'] ?></td>
                                                </tr>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-7">
                        <div class="card card-clean p-3 h-100">
                            <h6 class="fw-bold mb-3">Rekap Per Peserta (<?= $ppg->escape($bulanRekap) ?>)</h6>
                            <div class="table-responsive">
                                <table class="table table-sm table-hover align-middle mb-0">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Nama Peserta</th>
                                            <th>Jenjang</th>
                                            <th class="text-center">H</th>
                                            <th class="text-center">I</th>
                                            <th class="text-center">S</th>
                                            <th class="text-center">A</th>
                                            <th class="text-center">% Hadir</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (empty($rekapPeserta)): ?>
                                            <tr><td colspan="7" class="text-center text-muted py-3">Belum ada data peserta.</td></tr>
                                        <?php else: ?>
                                            <?php foreach ($rekapPeserta as $rp):
                                                $tot = (int)$rp['total_pertemuan'];
                                                $h = (int)$rp['hadir'];
                                                $pct = $tot > 0 ? round(($h / $tot) * 100) : 0;
                                            ?>
                                                <tr>
                                                    <td class="small fw-semibold"><?= $ppg->escape($rp['nama_lengkap']) ?></td>
                                                    <td><span class="badge <?= PpgController::jenjangBadgeClass($rp['jenjang']) ?>"><?= PpgController::jenjangLabel($rp['jenjang']) ?></span></td>
                                                    <td class="text-center text-success fw-semibold"><?= $h ?></td>
                                                    <td class="text-center text-info"><?= (int)$rp['izin'] ?></td>
                                                    <td class="text-center text-warning"><?= (int)$rp['sakit'] ?></td>
                                                    <td class="text-center text-danger"><?= (int)$rp['alfa'] ?></td>
                                                    <td class="text-center fw-bold small"><?= $tot > 0 ? $pct . '%' : '-' ?></td>
                                                </tr>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
