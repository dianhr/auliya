<?php
// Modul Admin Setting PPG Langkah 2: Setting Kelas (Nama Kelas, Jenjang, Pengajar dari CRUD User, Hari/Jam & Materi)
$jadwalList = $ppg->getJadwal();
$pengajarUsers = $ppg->getPengajarRoleUsers();
$semuaMateriAktif = $ppg->getKurikulumMateri('', '', true);

// Preload materi_ids & materi_list per kelas agar modal edit & tabel langsung lengkap
foreach ($jadwalList as &$jlItem) {
    $jlItem['materi_ids'] = $ppg->getKelasMateriIds((int)$jlItem['id']);
    $jlItem['materi_list'] = $ppg->getMateriByJadwal((int)$jlItem['id']);
}
unset($jlItem);
?>
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
    <div>
        <h4 class="fw-bold mb-1">Setting Kelas, Pengajar &amp; Waktu Pengajian</h4>
        <p class="text-muted small mb-0">Langkah 2: Atur nama kelas (PAUD s.d. Pra Nikah), pilih pengajar langsung dari <strong>CRUD User (role Pengajar)</strong>, tentukan hari/jam, dan pilih materi kelasnya.</p>
    </div>
    <?php if ($ppg->hasPermission('jadwal')): ?>
        <button class="btn btn-ppg" data-bs-toggle="modal" data-bs-target="#jadwalModal" onclick="resetJadwalForm()">
            <i class="fas fa-plus me-1"></i> Tambah Kelas
        </button>
    <?php endif; ?>
</div>

<?php if (empty($pengajarUsers)): ?>
    <div class="alert alert-warning d-flex flex-wrap justify-content-between align-items-center gap-2 py-2 small">
        <div>
            <i class="fas fa-triangle-exclamation me-1"></i>
            Belum ada akun user dengan role <strong>Pengajar</strong>. Tambahkan dulu di menu <strong>CRUD User</strong> agar bisa dipilih sebagai pengajar kelas.
        </div>
        <a data-spa-link href="ppg_admin.php?page=users" class="btn btn-sm btn-warning fw-semibold">
            <i class="fas fa-user-plus me-1"></i> Tambah User Pengajar
        </a>
    </div>
<?php endif; ?>

<div class="card card-clean p-3">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>#</th>
                    <th>Nama Kelas &amp; Jenjang</th>
                    <th>Pengajar Pengampu</th>
                    <th>Hari, Jam &amp; Tempat</th>
                    <th>Materi Kurikulum</th>
                    <th class="text-center">Anggota</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($jadwalList)): ?>
                    <tr><td colspan="7" class="text-center text-muted py-4">Belum ada data kelas PPG. Klik <strong>Tambah Kelas</strong> untuk memulai.</td></tr>
                <?php else: ?>
                    <?php foreach ($jadwalList as $idx => $j): ?>
                        <tr>
                            <td class="small text-muted"><?= $idx + 1 ?></td>
                            <td class="small">
                                <div class="fw-semibold"><?= $ppg->escape($j['nama_kelas']) ?></div>
                                <div class="d-flex flex-wrap align-items-center gap-1 mt-1">
                                    <span class="badge <?= PpgController::jenjangBadgeClass($j['jenjang']) ?>"><?= PpgController::jenjangLabel($j['jenjang']) ?></span>
                                    <?php if (empty($j['aktif'])): ?>
                                        <span class="badge bg-secondary">Nonaktif</span>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td class="small">
                                <?php if (!empty($j['nama_pengajar'])): ?>
                                    <div class="fw-semibold"><?= $ppg->escape($j['nama_pengajar']) ?></div>
                                    <?php if (!empty($j['pengajar_username'])): ?>
                                        <small class="text-muted">@<?= $ppg->escape($j['pengajar_username']) ?></small>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <span class="text-danger">Belum dipilih</span>
                                <?php endif; ?>
                            </td>
                            <td class="small">
                                <?php if (!empty($j['hari'])): ?>
                                    <div class="fw-semibold"><?= $ppg->escape($j['hari']) ?></div>
                                    <span class="text-muted">
                                        <?= substr($j['jam_mulai'], 0, 5) ?>–<?= substr($j['jam_selesai'], 0, 5) ?>
                                        <?= !empty($j['tempat']) ? ' · ' . $ppg->escape($j['tempat']) : '' ?>
                                    </span>
                                <?php else: ?>
                                    <span class="text-muted">Belum diatur</span>
                                <?php endif; ?>
                            </td>
                            <td class="small">
                                <?php if (empty($j['materi_list'])): ?>
                                    <span class="text-muted">-</span>
                                <?php else: ?>
                                    <div class="d-flex flex-wrap gap-1">
                                        <?php foreach ($j['materi_list'] as $ml): ?>
                                            <span class="badge bg-info bg-opacity-10 text-dark border border-info-subtle fw-normal"><?= $ppg->escape($ml['nama_materi']) ?> (<?= (int)$ml['jumlah_halaman'] ?> hal)</span>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td class="text-center">
                                <a data-spa-link href="ppg_admin.php?page=setting_ppg&step=3&jadwal_id=<?= (int)$j['id'] ?>" class="btn btn-sm btn-outline-success" title="Atur Anggota Murid">
                                    <i class="fas fa-users me-1"></i><?= (int)($j['jumlah_anggota'] ?? 0) ?>
                                </a>
                            </td>
                            <td class="text-end text-nowrap">
                                <?php if ($ppg->hasPermission('jadwal')): ?>
                                    <button class="btn btn-sm btn-outline-primary" onclick='editJadwal(<?= json_encode($j, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>)' title="Edit Setting Kelas">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <a href="ppg_admin.php?page=jadwal&delete_jadwal=<?= (int)$j['id'] ?>&token=<?= urlencode($csrfToken) ?>"
                                       class="btn btn-sm btn-outline-danger"
                                       data-spa-delete data-spa-confirm="Hapus kelas PPG ini?" title="Hapus Kelas">
                                        <i class="fas fa-trash"></i>
                                    </a>
                                <?php else: ?>
                                    <span class="text-muted small">Lihat saja</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Setting Kelas Lengkap (Kelas + Pengajar User + Hari/Jam + Materi) -->
<div class="modal fade" id="jadwalModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <form method="post" data-spa-form class="modal-content">
            <input type="hidden" name="csrf_token" value="<?= $ppg->escape($csrfToken) ?>">
            <input type="hidden" name="id" id="jadwal_id" value="0">
            <input type="hidden" name="sync_materi" value="1">
            <div class="modal-header">
                <h5 class="modal-title" id="jadwalModalTitle">Tambah Kelas PPG</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-md-7">
                        <label class="form-label small fw-semibold">Nama Kelas / Kelompok *</label>
                        <input type="text" name="nama_kelas" id="j_nama_kelas" class="form-control" required placeholder="cth: Kelas Cabe Rawit A / SD Kelas 1">
                    </div>
                    <div class="col-md-5">
                        <label class="form-label small fw-semibold">Jenjang *</label>
                        <select name="jenjang" id="j_jenjang" class="form-select" required>
                            <?= PpgController::renderJenjangOptionsHtml('paud', true) ?>
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Pengajar Pengampu (dari User Pengajar) *</label>
                        <select name="pengajar_user_id" id="j_pengajar_user_id" class="form-select">
                            <option value="0">-- Pilih User Pengajar --</option>
                            <?php foreach ($pengajarUsers as $pu): ?>
                                <option value="<?= (int)$pu['id'] ?>">
                                    <?= $ppg->escape($pu['nama_lengkap']) ?> (@<?= $ppg->escape($pu['username']) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <?php if (empty($pengajarUsers)): ?>
                            <small class="text-danger">Belum ada user role Pengajar. Tambah di <a data-spa-link href="ppg_admin.php?page=users" data-bs-dismiss="modal">CRUD User</a>.</small>
                        <?php else: ?>
                            <small class="text-muted">Langsung diambil dari daftar User dengan role Pengajar.</small>
                        <?php endif; ?>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Tempat / Ruang</label>
                        <input type="text" name="tempat" id="j_tempat" class="form-control" placeholder="cth: Masjid Utama / Ruang TPQ 1">
                    </div>

                    <div class="col-12">
                        <label class="form-label small fw-semibold mb-1">Hari Pengajian * <span class="text-muted fw-normal">(bisa pilih lebih dari 1 hari)</span></label>
                        <div class="d-flex flex-wrap gap-2">
                            <?php foreach (['Senin','Selasa','Rabu','Kamis','Jumat','Sabtu','Minggu'] as $h): ?>
                                <label class="d-inline-flex align-items-center gap-2 px-3 py-2 border rounded bg-white small" style="cursor: pointer;">
                                    <input type="checkbox" name="hari[]" value="<?= $h ?>" class="form-check-input mt-0 j-hari-cb">
                                    <span class="fw-semibold"><?= $h ?></span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Jam Mulai *</label>
                        <input type="time" name="jam_mulai" id="j_jam_mulai" class="form-control" required value="16:00">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Jam Selesai *</label>
                        <input type="time" name="jam_selesai" id="j_jam_selesai" class="form-control" required value="17:30">
                    </div>

                    <div class="col-12">
                        <label class="form-label small fw-semibold mb-1">Materi Kurikulum untuk Kelas Ini</label>
                        <?php if (empty($semuaMateriAktif)): ?>
                            <div class="text-muted small">Belum ada materi. Tambahkan di <a data-spa-link href="ppg_admin.php?page=setting_ppg&step=1" data-bs-dismiss="modal">Langkah 1: Setting Materi</a>.</div>
                        <?php else: ?>
                            <div class="border rounded p-2" style="max-height: 170px; overflow-y: auto; background: #fafcfd;">
                                <div class="row g-2">
                                    <?php foreach ($semuaMateriAktif as $sm): ?>
                                        <div class="col-md-6">
                                            <label class="d-flex align-items-start gap-2 p-2 border rounded bg-white h-100" style="cursor: pointer;">
                                                <input type="checkbox" name="materi_ids[]" value="<?= (int)$sm['id'] ?>" class="form-check-input mt-1 j-materi-cb">
                                                <div class="small">
                                                    <div class="fw-semibold lh-sm"><?= $ppg->escape($sm['nama_materi']) ?></div>
                                                    <span class="text-muted" style="font-size: 11px;">
                                                        <?= PpgController::kategoriMateriLabel($sm['kategori']) ?> · <?= (int)$sm['jumlah_halaman'] ?> hal · <?= PpgController::jenjangLabel($sm['jenjang']) ?>
                                                    </span>
                                                </div>
                                            </label>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="col-12">
                        <label class="form-label small fw-semibold">Catatan Materi / Kegiatan Kelas (opsional)</label>
                        <input type="text" name="materi" id="j_materi" class="form-control" placeholder="cth: Bacaan Al-Qur'an, Hadits Pilihan, Akhlak">
                    </div>

                    <div class="col-12">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="aktif" id="j_aktif" value="1" checked>
                            <label class="form-check-label small fw-semibold" for="j_aktif">Kelas Aktif</label>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                <button type="submit" name="save_jadwal" class="btn btn-ppg"><i class="fas fa-save me-1"></i> Simpan Kelas</button>
            </div>
        </form>
    </div>
</div>
