            <?php
            $userTab = $_GET['tab'] ?? 'akun';
            if (!in_array($userTab, ['akun', 'roles'], true)) {
                $userTab = 'akun';
            }
            $usersList = $ppg->getUsers();
            $rolesList = $ppg->getRoles();
            $allPermLabels = PpgController::availablePermissions();
            ?>
            <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
                <div>
                    <h4 class="fw-bold mb-1"><i class="fas fa-user-shield text-success me-2"></i>CRUD User &amp; Role PPG</h4>
                    <p class="text-muted small mb-0">Kelola akun login pengguna (Admin, Pengajar, BK, dll.). User dengan role <strong>Pengajar</strong> otomatis muncul di pilihan pengajar saat <strong>Setting Kelas</strong>.</p>
                </div>
                <?php if ($userTab === 'akun'): ?>
                    <button class="btn btn-ppg" data-bs-toggle="modal" data-bs-target="#userModal" onclick="resetUserForm()">
                        <i class="fas fa-user-plus me-1"></i> Tambah User PPG
                    </button>
                <?php else: ?>
                    <button class="btn btn-ppg" data-bs-toggle="modal" data-bs-target="#roleModal" onclick="resetRoleForm()">
                        <i class="fas fa-shield-halved me-1"></i> Tambah Role Baru
                    </button>
                <?php endif; ?>
            </div>

            <ul class="nav nav-pills mb-3">
                <li class="nav-item">
                    <a data-spa-link class="nav-link <?= $userTab === 'akun' ? 'active bg-success' : 'text-dark' ?>" href="ppg_admin.php?page=users&tab=akun">
                        <i class="fas fa-users me-1"></i> Daftar User (<?= count($usersList) ?>)
                    </a>
                </li>
                <li class="nav-item">
                    <a data-spa-link class="nav-link <?= $userTab === 'roles' ? 'active bg-success' : 'text-dark' ?>" href="ppg_admin.php?page=users&tab=roles">
                        <i class="fas fa-user-tag me-1"></i> Manajemen Role (<?= count($rolesList) ?>)
                    </a>
                </li>
            </ul>

            <?php if ($userTab === 'akun'): ?>
                <div class="card card-clean p-3">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Username</th>
                                    <th>Nama Lengkap</th>
                                    <th>Role</th>
                                    <th>Jabatan</th>
                                    <th>Login Terakhir</th>
                                    <th class="text-end">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($usersList as $u): ?>
                                    <tr>
                                        <td><code><?= $ppg->escape($u['username']) ?></code></td>
                                        <td class="fw-semibold"><?= $ppg->escape($u['nama_lengkap']) ?></td>
                                        <td>
                                            <span class="badge <?= PpgController::roleBadgeClass($u['role'] ?? 'admin_ppg') ?>">
                                                <?= $ppg->escape($u['nama_role_label'] ?: PpgController::roleLabel($u['role'] ?? 'admin_ppg')) ?>
                                            </span>
                                            <?php if (!empty($u['role_scope_kelas']) || ($u['role'] ?? '') === 'pengajar'): ?>
                                                <div class="small text-success mt-1"><i class="fas fa-check-circle me-1"></i>Siap dipilih di Setting Kelas</div>
                                            <?php endif; ?>
                                        </td>
                                        <td class="small"><?= $ppg->escape($u['jabatan'] ?: '-') ?></td>
                                        <td class="small text-muted"><?= $u['last_login'] ? $ppg->escape($u['last_login']) : 'Belum pernah' ?></td>
                                        <td class="text-end text-nowrap">
                                            <button class="btn btn-sm btn-outline-primary" onclick='editUser(<?= json_encode($u, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>)'>
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <?php if ((int)$u['id'] !== (int)($currentUser['id'] ?? 0)): ?>
                                                <a href="ppg_admin.php?page=users&delete_user=<?= (int)$u['id'] ?>&token=<?= urlencode($csrfToken) ?>"
                                                   class="btn btn-sm btn-outline-danger"
                                                   data-spa-delete data-spa-confirm="Hapus akun pengguna PPG ini?">
                                                    <i class="fas fa-trash"></i>
                                                </a>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Modal User PPG -->
                <div class="modal fade" id="userModal" tabindex="-1">
                    <div class="modal-dialog">
                        <form method="post" data-spa-form class="modal-content">
                            <input type="hidden" name="csrf_token" value="<?= $ppg->escape($csrfToken) ?>">
                            <input type="hidden" name="id" id="user_id" value="0">
                            <div class="modal-header">
                                <h5 class="modal-title" id="userModalTitle">Tambah Akun PPG</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                            </div>
                            <div class="modal-body">
                                <div class="mb-3">
                                    <label class="form-label small fw-semibold">Username *</label>
                                    <input type="text" name="username" id="u_username" class="form-control" required>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label small fw-semibold">Nama Lengkap *</label>
                                    <input type="text" name="nama_lengkap" id="u_nama_lengkap" class="form-control" required>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label small fw-semibold">Role Akses *</label>
                                    <select name="role" id="u_role" class="form-select" required onchange="togglePengajarLinkField()">
                                        <?php foreach ($rolesList as $rl): ?>
                                            <option value="<?= $ppg->escape($rl['kode_role']) ?>" data-scope="<?= (int)$rl['scope_kelas_saja'] ?>">
                                                <?= $ppg->escape($rl['nama_role']) ?> (<?= $ppg->escape($rl['kode_role']) ?>)
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <small class="text-muted d-block mt-1" id="u_pengajar_wrap">
                                        <i class="fas fa-info-circle text-success me-1"></i>User dengan role <strong>Pengajar</strong> otomatis langsung tersedia di dropdown pengajar pada <strong>Setting PPG → Setting Kelas</strong>.
                                    </small>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label small fw-semibold">Jabatan</label>
                                    <input type="text" name="jabatan" id="u_jabatan" class="form-control" value="Pengajar PPG">
                                </div>
                                <div class="mb-2">
                                    <label class="form-label small fw-semibold" id="u_password_label">Password * (min. 6 karakter)</label>
                                    <input type="password" name="password" id="u_password" class="form-control">
                                    <small class="text-muted" id="u_password_hint">Kosongkan saat edit jika tidak ingin mengubah password.</small>
                                </div>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                                <button type="submit" name="save_user" class="btn btn-ppg">Simpan Akun</button>
                            </div>
                        </form>
                    </div>
                </div>

            <?php else: ?>
                <!-- Tab Manajemen Role Dinamis -->
                <div class="card card-clean p-3">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Nama Role</th>
                                    <th>Hak Akses Menu</th>
                                    <th>Batasan Kelas</th>
                                    <th class="text-center">Akun</th>
                                    <th class="text-end">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($rolesList as $r): ?>
                                    <tr>
                                        <td class="small">
                                            <div class="fw-bold">
                                                <span class="badge <?= PpgController::roleBadgeClass($r['kode_role']) ?> me-1"><?= $ppg->escape($r['nama_role']) ?></span>
                                                <?php if (!empty($r['is_system'])): ?>
                                                    <span class="badge bg-light text-muted border fw-normal">Bawaan</span>
                                                <?php endif; ?>
                                            </div>
                                            <div class="text-muted mt-1">Kode: <code><?= $ppg->escape($r['kode_role']) ?></code></div>
                                            <?php if (!empty($r['deskripsi'])): ?>
                                                <div class="text-muted"><?= $ppg->escape($r['deskripsi']) ?></div>
                                            <?php endif; ?>
                                        </td>
                                        <td class="small">
                                            <div class="d-flex flex-wrap gap-1">
                                                <?php foreach ($r['permissions_list'] as $pk): ?>
                                                    <span class="badge bg-light text-dark border fw-normal"><?= $ppg->escape($allPermLabels[$pk] ?? $pk) ?></span>
                                                <?php endforeach; ?>
                                            </div>
                                        </td>
                                        <td class="small">
                                            <?php if (!empty($r['scope_kelas_saja'])): ?>
                                                <span class="badge bg-warning text-dark">Hanya Kelas Diampu</span>
                                            <?php else: ?>
                                                <span class="badge bg-light text-dark border">Semua Data PPG</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-center fw-semibold small"><?= (int)$r['jumlah_user'] ?></td>
                                        <td class="text-end text-nowrap">
                                            <button class="btn btn-sm btn-outline-primary" onclick='editRole(<?= json_encode($r, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>)'>
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <?php if (empty($r['is_system'])): ?>
                                                <a href="ppg_admin.php?page=users&delete_role=<?= (int)$r['id'] ?>&token=<?= urlencode($csrfToken) ?>"
                                                   class="btn btn-sm btn-outline-danger"
                                                   data-spa-delete data-spa-confirm="Hapus role ini?">
                                                    <i class="fas fa-trash"></i>
                                                </a>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Modal Role Dinamis -->
                <div class="modal fade" id="roleModal" tabindex="-1">
                    <div class="modal-dialog modal-lg">
                        <form method="post" data-spa-form class="modal-content">
                            <input type="hidden" name="csrf_token" value="<?= $ppg->escape($csrfToken) ?>">
                            <input type="hidden" name="id" id="role_id" value="0">
                            <div class="modal-header">
                                <h5 class="modal-title" id="roleModalTitle">Tambah Role Baru</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                            </div>
                            <div class="modal-body">
                                <div class="row g-3 mb-3">
                                    <div class="col-md-7">
                                        <label class="form-label small fw-semibold">Nama Role *</label>
                                        <input type="text" name="nama_role" id="r_nama_role" class="form-control" required placeholder="cth: Koordinator Jenjang / Sekretaris PPG">
                                    </div>
                                    <div class="col-md-5">
                                        <label class="form-label small fw-semibold">Kode Role (opsional)</label>
                                        <input type="text" name="kode_role" id="r_kode_role" class="form-control" placeholder="otomatis dari nama">
                                        <small class="text-muted" id="r_kode_hint">Huruf kecil &amp; underscore, otomatis dibuat jika kosong.</small>
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label small fw-semibold">Deskripsi</label>
                                        <input type="text" name="deskripsi" id="r_deskripsi" class="form-control" placeholder="Penjelasan singkat tugas role ini...">
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <label class="form-label small fw-semibold mb-0">Hak Akses Menu &amp; Fitur *</label>
                                        <div class="d-flex gap-1">
                                            <button type="button" class="btn btn-sm btn-outline-success py-0" onclick="toggleRolePerms(true)">Pilih Semua</button>
                                            <button type="button" class="btn btn-sm btn-outline-secondary py-0" onclick="toggleRolePerms(false)">Kosongkan</button>
                                        </div>
                                    </div>
                                    <div class="row g-2 border rounded p-2 bg-light">
                                        <?php foreach ($allPermLabels as $pKey => $pLabel): ?>
                                            <div class="col-md-6">
                                                <label class="d-flex align-items-center gap-2 p-2 border rounded bg-white small" style="cursor: pointer;">
                                                    <input type="checkbox" name="permissions[]" value="<?= $ppg->escape($pKey) ?>" class="form-check-input mt-0 role-perm-checkbox">
                                                    <span><?= $ppg->escape($pLabel) ?></span>
                                                </label>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                </div>

                                <div class="form-check p-3 border rounded bg-light">
                                    <input class="form-check-input ms-0 me-2" type="checkbox" name="scope_kelas_saja" id="r_scope_kelas_saja" value="1">
                                    <label class="form-check-label small fw-semibold" for="r_scope_kelas_saja">
                                        Batasi hanya pada kelas, materi &amp; anggota kelas yang di-mapping ke pengajar ini
                                    </label>
                                    <div class="text-muted small ms-4">Aktifkan untuk role pengajar / wali kelas agar tidak bisa melihat kelas pengajar lain.</div>
                                </div>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                                <button type="submit" name="save_role" class="btn btn-ppg">Simpan Role</button>
                            </div>
                        </form>
                    </div>
                </div>
            <?php endif; ?>