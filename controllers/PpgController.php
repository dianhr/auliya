<?php
date_default_timezone_set('Asia/Jakarta');
if (session_status() === PHP_SESSION_NONE) {
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || ((int)($_SERVER['SERVER_PORT'] ?? 0) === 443)
        || (strtolower($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    if (PHP_VERSION_ID >= 70300) {
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'secure' => $isHttps,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    } else {
        session_set_cookie_params(0, '/; samesite=Lax', '', $isHttps, true);
    }
    session_start();
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/PpgModel.php';

class PpgController {
    private $db;
    private $model;
    private $currentRoleData = null;

    public static function availablePermissions() {
        return [
            'dashboard' => 'Ringkasan & Statistik',
            'peserta' => 'Kelola Peserta / Murid PPG',
            'pengajar' => 'Kelola Pengajar PPG',
            'jadwal' => 'Kelola Jadwal & Kelompok',
            'mapping' => 'Mapping Kelas (Pengajar, Materi & Anggota)',
            'kurikulum_materi' => 'Manajemen Materi Kurikulum',
            'kurikulum_capaian' => 'Ceklis / Input Capaian Materi',
            'kurikulum_rekap' => 'Rekap Ketercapaian Materi',
            'absensi_input' => 'Input Absensi Harian Santri',
            'absensi_rekap' => 'Rekap Kehadiran Bulanan',
            'bk_dashboard' => 'Dashboard BK (Masalah & Kehadiran)',
            'bk_lapor' => 'Lapor Masalah Santri ke BK',
            'users' => 'Manajemen Akun & Role PPG',
        ];
    }

    public function __construct() {
        try {
            $database = new Database();
            $this->db = $database->getConnection();
            $this->model = new PpgModel($this->db);
            $this->model->ensurePpgTables(false);
            if ($this->isLoggedIn() && !empty($_SESSION['ppg_user']['id'])) {
                $now = time();
                $lastSync = (int)($_SESSION['ppg_user_synced_at'] ?? 0);
                if ($lastSync === 0 || ($now - $lastSync) >= 60 || empty($_SESSION['ppg_role_cache'])) {
                    $freshUser = $this->model->getUserById((int)$_SESSION['ppg_user']['id']);
                    if ($freshUser) {
                        $_SESSION['ppg_user']['role'] = $freshUser['role'];
                        $_SESSION['ppg_user']['pengajar_id'] = $freshUser['pengajar_id'];
                        $_SESSION['ppg_user']['nama_lengkap'] = $freshUser['nama_lengkap'];
                        $_SESSION['ppg_user']['jabatan'] = $freshUser['jabatan'];
                        $this->currentRoleData = $this->model->getRoleByKode($freshUser['role']);
                        $_SESSION['ppg_role_cache'] = $this->currentRoleData;
                        $_SESSION['ppg_user_synced_at'] = $now;
                    }
                } else {
                    $this->currentRoleData = $_SESSION['ppg_role_cache'];
                }
            }
        } catch (Throwable $e) {
            die("Error koneksi database PPG: " . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8'));
        }
    }

    public function generateCSRFToken() {
        if (empty($_SESSION['ppg_csrf_token'])) {
            $_SESSION['ppg_csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['ppg_csrf_token'];
    }

    public function verifyCSRFToken($token) {
        return isset($_SESSION['ppg_csrf_token']) && is_string($token) && hash_equals($_SESSION['ppg_csrf_token'], $token);
    }

    public function isLoggedIn() {
        return isset($_SESSION['ppg_logged_in']) && $_SESSION['ppg_logged_in'] === true;
    }

    public function currentUser() {
        return $_SESSION['ppg_user'] ?? null;
    }

    public function currentRole() {
        $user = $this->currentUser();
        return ($user && isset($user['role'])) ? $user['role'] : 'pengajar';
    }

    public function isAdminPpg() {
        return $this->isLoggedIn() && $this->currentRole() === 'admin_ppg';
    }

    public function hasPermission($permission) {
        if (!$this->isLoggedIn()) {
            return false;
        }
        if ($this->isAdminPpg()) {
            return true;
        }
        if (!$this->currentRoleData) {
            $this->currentRoleData = $this->model->getRoleByKode($this->currentRole());
        }
        $perms = $this->currentRoleData['permissions_list'] ?? [];
        return in_array($permission, $perms, true);
    }

    public function isScopedToOwnClasses() {
        if (!$this->isLoggedIn() || $this->isAdminPpg()) {
            return false;
        }
        if (!$this->currentRoleData) {
            $this->currentRoleData = $this->model->getRoleByKode($this->currentRole());
        }
        return !empty($this->currentRoleData['scope_kelas_saja']);
    }

    public function currentRoleName() {
        if (!$this->currentRoleData) {
            $this->currentRoleData = $this->model->getRoleByKode($this->currentRole());
        }
        return $this->currentRoleData['nama_role'] ?? self::roleLabel($this->currentRole());
    }

    public function defaultPortalUrl() {
        if ($this->isAdminPpg()) {
            return 'ppg_admin.php';
        }
        $hasAdminMenu = $this->hasPermission('dashboard')
            || $this->hasPermission('peserta')
            || $this->hasPermission('pengajar')
            || $this->hasPermission('jadwal')
            || $this->hasPermission('mapping')
            || $this->hasPermission('kurikulum_materi')
            || $this->hasPermission('kurikulum_rekap')
            || $this->hasPermission('absensi_rekap')
            || $this->hasPermission('users');
        if ($hasAdminMenu) {
            return 'ppg_admin.php';
        }
        if ($this->hasPermission('bk_dashboard')) {
            return 'ppg_bk.php';
        }
        if ($this->hasPermission('absensi_input') || $this->hasPermission('kurikulum_capaian') || $this->hasPermission('bk_lapor')) {
            return 'ppg_pengajar.php';
        }
        return 'ppg.php?logout=1';
    }

    public function defaultPageForCurrentUser() {
        if ($this->hasPermission('dashboard')) return 'ppg_admin.php?page=dashboard';
        if ($this->hasPermission('bk_dashboard')) return 'ppg_bk.php?page=masalah';
        if ($this->hasPermission('absensi_input')) return 'ppg_pengajar.php?page=absensi';
        if ($this->hasPermission('kurikulum_capaian')) return 'ppg_pengajar.php?page=capaian';
        if ($this->hasPermission('bk_lapor')) return 'ppg_pengajar.php?page=lapor_bk';
        if ($this->hasPermission('peserta')) return 'ppg_admin.php?page=peserta';
        if ($this->hasPermission('pengajar')) return 'ppg_admin.php?page=pengajar';
        if ($this->hasPermission('jadwal')) return 'ppg_admin.php?page=jadwal';
        if ($this->hasPermission('mapping')) return 'ppg_admin.php?page=mapping';
        if ($this->hasPermission('kurikulum_materi')) return 'ppg_admin.php?page=kurikulum&tab=materi';
        if ($this->hasPermission('kurikulum_rekap')) return 'ppg_admin.php?page=kurikulum&tab=rekap';
        if ($this->hasPermission('absensi_rekap')) return 'ppg_admin.php?page=absensi&tab=rekap';
        if ($this->hasPermission('users')) return 'ppg_admin.php?page=users';
        return 'ppg.php?logout=1';
    }

    public function currentPengajarId() {
        $user = $this->currentUser();
        if (!$user) {
            return 0;
        }
        if (!empty($user['pengajar_id'])) {
            return (int)$user['pengajar_id'];
        }
        if ($this->isScopedToOwnClasses() && !empty($user['nama_lengkap'])) {
            return $this->model->findPengajarIdByName($user['nama_lengkap']);
        }
        return 0;
    }

    public function getActiveJadwalId() {
        return isset($_SESSION['ppg_active_jadwal_id']) ? (int)$_SESSION['ppg_active_jadwal_id'] : 0;
    }

    public function setActiveJadwalId($jadwalId) {
        $jid = (int)$jadwalId;
        if ($jid <= 0) {
            unset($_SESSION['ppg_active_jadwal_id']);
            return 0;
        }
        $row = $this->model->getJadwalById($jid);
        if ($row && (int)($row['aktif'] ?? 1) === 1) {
            $_SESSION['ppg_active_jadwal_id'] = $jid;
            return $jid;
        }
        return 0;
    }

    public function switchActiveJadwal($post) {
        if (!$this->isLoggedIn()) {
            return ['success' => false, 'message' => 'Sesi login berakhir.'];
        }
        if (!$this->verifyCSRFToken($post['csrf_token'] ?? '')) {
            return ['success' => false, 'message' => 'Token keamanan tidak valid.'];
        }
        $jid = isset($post['jadwal_id']) ? (int)$post['jadwal_id'] : 0;
        if ($jid <= 0) {
            unset($_SESSION['ppg_active_jadwal_id']);
            return ['success' => true, 'jadwal_id' => 0, 'message' => 'Kelas aktif dikembalikan ke default kelas ampu.'];
        }
        $saved = $this->setActiveJadwalId($jid);
        if ($saved > 0) {
            $row = $this->model->getJadwalById($saved);
            $nama = $row ? $row['nama_kelas'] : ('Kelas #' . $saved);
            return ['success' => true, 'jadwal_id' => $saved, 'message' => "Kelas mengajar aktif diganti ke {$nama}."];
        }
        return ['success' => false, 'message' => 'Kelas yang dipilih tidak ditemukan atau tidak aktif.'];
    }

    public function getJadwalForCurrentUser() {
        if (!$this->isScopedToOwnClasses()) {
            return $this->model->getJadwal();
        }
        $pid = $this->currentPengajarId();
        $list = $pid > 0 ? $this->model->getJadwal('', $pid) : [];
        $activeJid = $this->getActiveJadwalId();
        if ($activeJid > 0) {
            $exists = false;
            foreach ($list as $item) {
                if ((int)$item['id'] === $activeJid) {
                    $exists = true;
                    break;
                }
            }
            if (!$exists) {
                $allActive = $this->model->getJadwal('', 0, true);
                foreach ($allActive as $a) {
                    if ((int)$a['id'] === $activeJid) {
                        array_unshift($list, $a);
                        break;
                    }
                }
            }
        }
        return $list;
    }

    public function getAllActiveJadwalPublic() {
        return $this->model->getJadwal('', 0, true);
    }

    public static function roleLabel($role) {
        if ($role === 'admin_ppg') return 'Admin PPG';
        if ($role === 'pengajar') return 'Pengajar';
        if ($role === 'bk') return 'BK (Bimbingan Konseling)';
        return ucwords(str_replace('_', ' ', (string)$role));
    }

    public static function roleBadgeClass($role) {
        if ($role === 'admin_ppg') return 'bg-success';
        if ($role === 'pengajar') return 'bg-info text-dark';
        if ($role === 'bk') return 'bg-danger';
        return 'bg-warning text-dark';
    }

    public static function bkKategoriLabel($kategori) {
        $map = [
            'kehadiran' => 'Kehadiran / Alfa',
            'sikap_akhlak' => 'Sikap & Akhlak',
            'belajar_materi' => 'Belajar & Materi',
            'keluarga' => 'Keluarga / Lingkungan',
            'sosial' => 'Pergaulan / Sosial',
            'lainnya' => 'Lainnya',
        ];
        return $map[$kategori] ?? $kategori;
    }

    public static function bkPrioritasBadge($prioritas) {
        $map = [
            'tinggi' => 'bg-danger',
            'sedang' => 'bg-warning text-dark',
            'rendah' => 'bg-secondary',
        ];
        return $map[$prioritas] ?? 'bg-secondary';
    }

    public static function bkStatusBadge($status) {
        $map = [
            'baru' => 'bg-danger',
            'dipantau' => 'bg-warning text-dark',
            'selesai' => 'bg-success',
        ];
        return $map[$status] ?? 'bg-secondary';
    }

    public function login($username, $password, $csrfToken, $jadwalId = 0) {
        if (!$this->verifyCSRFToken($csrfToken)) {
            return ['success' => false, 'message' => 'Token keamanan tidak valid. Silakan muat ulang halaman.'];
        }

        // Rate-limit login sederhana (maks 5 gagal dalam 5 menit)
        $lockUntil = (int)($_SESSION['ppg_login_lock_until'] ?? 0);
        if ($lockUntil > time()) {
            $sisa = ceil(($lockUntil - time()) / 60);
            return ['success' => false, 'message' => "Terlalu banyak percobaan login gagal. Coba lagi dalam {$sisa} menit."];
        }

        $user = $this->model->login(trim($username), $password);
        if ($user) {
            unset($_SESSION['ppg_login_fails'], $_SESSION['ppg_login_lock_until']);
            if (session_status() === PHP_SESSION_ACTIVE) {
                @session_regenerate_id(true);
            }
            $_SESSION['ppg_logged_in'] = true;
            $_SESSION['ppg_user'] = $user;
            unset($_SESSION['ppg_user_synced_at'], $_SESSION['ppg_role_cache']);
            $this->setActiveJadwalId((int)$jadwalId);
            return ['success' => true, 'message' => 'Login berhasil!'];
        }

        $fails = (int)($_SESSION['ppg_login_fails'] ?? 0) + 1;
        $_SESSION['ppg_login_fails'] = $fails;
        if ($fails >= 5) {
            $_SESSION['ppg_login_lock_until'] = time() + 300;
            $_SESSION['ppg_login_fails'] = 0;
            return ['success' => false, 'message' => 'Terlalu banyak percobaan login gagal. Akun dikunci sementara selama 5 menit.'];
        }
        return ['success' => false, 'message' => 'Username atau password pengurus PPG salah!'];
    }

    public function logout() {
        unset($_SESSION['ppg_logged_in'], $_SESSION['ppg_user'], $_SESSION['ppg_csrf_token'], $_SESSION['ppg_active_jadwal_id'], $_SESSION['ppg_user_synced_at'], $_SESSION['ppg_role_cache']);
        header("Location: ppg.php");
        exit;
    }

    public function escape($str) {
        return htmlspecialchars((string)$str, ENT_QUOTES, 'UTF-8');
    }

    public static function jenjangOptions($includeSemua = false) {
        $opts = [];
        if ($includeSemua) {
            $opts['semua'] = 'Semua Jenjang';
        }
        $opts['paud'] = 'Cabe Rawit / PAUD';
        $opts['sd_1'] = 'SD Kelas 1';
        $opts['sd_2'] = 'SD Kelas 2';
        $opts['sd_3'] = 'SD Kelas 3';
        $opts['sd_4'] = 'SD Kelas 4';
        $opts['sd_5'] = 'SD Kelas 5';
        $opts['sd_6'] = 'SD Kelas 6';
        $opts['smp_7'] = 'SMP Kelas 7';
        $opts['smp_8'] = 'SMP Kelas 8';
        $opts['smp_9'] = 'SMP Kelas 9';
        $opts['sma_10'] = 'SMA Kelas 10';
        $opts['sma_11'] = 'SMA Kelas 11';
        $opts['sma_12'] = 'SMA Kelas 12';
        $opts['remaja'] = 'Remaja (Lulus SMA - 24 Thn)';
        $opts['pra_nikah'] = 'Pra Nikah (24 Thn - Nikah)';
        return $opts;
    }

    public static function jenjangGroups() {
        return [
            [
                'title' => 'Cabe Rawit / PAUD',
                'desc' => 'Usia Dini / PAUD / TK',
                'color' => 'bg-warning',
                'keys' => ['paud'],
            ],
            [
                'title' => 'SD (Kelas 1 – 6)',
                'desc' => 'Sekolah Dasar',
                'color' => 'bg-success',
                'keys' => ['sd_1', 'sd_2', 'sd_3', 'sd_4', 'sd_5', 'sd_6'],
            ],
            [
                'title' => 'SMP (Kelas 7 – 9)',
                'desc' => 'Sekolah Menengah Pertama',
                'color' => 'bg-info',
                'keys' => ['smp_7', 'smp_8', 'smp_9'],
            ],
            [
                'title' => 'SMA (Kelas 10 – 12)',
                'desc' => 'Sekolah Menengah Atas',
                'color' => 'bg-primary',
                'keys' => ['sma_10', 'sma_11', 'sma_12'],
            ],
            [
                'title' => 'Remaja',
                'desc' => 'Lulus SMA s.d. 24 Tahun',
                'color' => 'bg-secondary',
                'keys' => ['remaja'],
            ],
            [
                'title' => 'Pra Nikah',
                'desc' => 'Usia 24 Tahun s.d. Nikah',
                'color' => 'bg-dark',
                'keys' => ['pra_nikah'],
            ],
        ];
    }

    public static function renderJenjangOptionsHtml($selected = '', $includeSemua = false, $emptyLabel = '') {
        $html = '';
        if ($emptyLabel !== '') {
            $sel = $selected === '' ? ' selected' : '';
            $html .= '<option value=""' . $sel . '>' . htmlspecialchars($emptyLabel, ENT_QUOTES, 'UTF-8') . '</option>';
        }
        foreach (self::jenjangOptions($includeSemua) as $val => $label) {
            $sel = ((string)$selected === (string)$val) ? ' selected' : '';
            $html .= '<option value="' . htmlspecialchars($val, ENT_QUOTES, 'UTF-8') . '"' . $sel . '>' . htmlspecialchars($label, ENT_QUOTES, 'UTF-8') . '</option>';
        }
        return $html;
    }

    public static function jenjangLabel($jenjang) {
        if ($jenjang === '' || $jenjang === null) {
            return 'Belum di kelas';
        }
        $map = self::jenjangOptions(true);
        $map['usia_dini'] = 'Cabe Rawit / PAUD';
        $map['pra_remaja'] = 'SMP / Pra-Remaja';
        return $map[$jenjang] ?? $jenjang;
    }

    public static function jenjangBadgeClass($jenjang) {
        if ($jenjang === '' || $jenjang === null) return 'bg-light text-muted border';
        if ($jenjang === 'paud' || $jenjang === 'usia_dini') return 'bg-warning text-dark';
        if (strpos((string)$jenjang, 'sd_') === 0) return 'bg-success';
        if (strpos((string)$jenjang, 'smp_') === 0 || $jenjang === 'pra_remaja') return 'bg-info text-dark';
        if (strpos((string)$jenjang, 'sma_') === 0) return 'bg-primary';
        if ($jenjang === 'remaja') return 'bg-secondary';
        if ($jenjang === 'pra_nikah') return 'bg-dark';
        return 'bg-secondary';
    }

    public static function kategoriMateriLabel($kategori) {
        $map = [
            'hadist' => 'Hadits',
            'alquran' => "Al-Qur'an",
            'materi_kelas' => 'Materi Kelas',
            'lainnya' => 'Lainnya',
        ];
        return $map[$kategori] ?? $kategori;
    }

    // ==================== DASHBOARD ====================

    public function getDashboardStats() {
        return $this->model->getDashboardStats();
    }

    // ==================== PESERTA & KELOMPOK ====================

    public function getKelompokList() {
        return $this->model->getKelompokList();
    }

    public function addKelompok($post) {
        if (!$this->hasPermission('peserta') && !$this->hasPermission('absensi_input') && !$this->hasPermission('kurikulum_capaian')) {
            return ['success' => false, 'message' => 'Akses ditolak.'];
        }
        if (!$this->verifyCSRFToken($post['csrf_token'] ?? '')) {
            return ['success' => false, 'message' => 'Token keamanan tidak valid.'];
        }
        $nama = trim($post['nama_kelompok'] ?? '');
        if ($nama === '') {
            return ['success' => false, 'message' => 'Nama kelompok tidak boleh kosong.'];
        }
        if (strlen($nama) > 100) {
            $nama = substr($nama, 0, 100);
        }
        if ($this->model->addKelompok($nama)) {
            return [
                'success' => true,
                'nama_kelompok' => $nama,
                'list' => $this->model->getKelompokList(),
                'message' => "Kelompok '{$nama}' berhasil ditambahkan.",
            ];
        }
        return ['success' => false, 'message' => 'Gagal menambahkan kelompok.'];
    }

    public function deleteKelompok($post) {
        if (!$this->hasPermission('peserta') && !$this->hasPermission('absensi_input') && !$this->hasPermission('kurikulum_capaian')) {
            return ['success' => false, 'message' => 'Akses ditolak.'];
        }
        if (!$this->verifyCSRFToken($post['csrf_token'] ?? '')) {
            return ['success' => false, 'message' => 'Token keamanan tidak valid.'];
        }
        $nama = trim((string)($post['nama_kelompok'] ?? ''));
        if ($nama === '') {
            return ['success' => false, 'message' => 'Pilih kelompok yang akan dihapus terlebih dahulu.'];
        }
        if ($this->model->deleteKelompok($nama)) {
            return [
                'success' => true,
                'deleted' => $nama,
                'list' => $this->model->getKelompokList(),
                'message' => "Kelompok '{$nama}' berhasil dihapus dari daftar.",
            ];
        }
        return ['success' => false, 'message' => 'Gagal menghapus kelompok.'];
    }

    public function getPeserta($jenjang = '', $status = '', $search = '') {
        return $this->model->getPeserta($jenjang, $status, $search);
    }

    private static function buildThumbFromFile($srcFullPath, $thumbFullPath, $size = 96) {
        if (!function_exists('imagecreatefromstring') || !is_file($srcFullPath)) {
            return false;
        }
        $bin = @file_get_contents($srcFullPath);
        if ($bin === false) return false;
        $srcImg = @imagecreatefromstring($bin);
        if (!$srcImg) return false;

        $sw = imagesx($srcImg);
        $sh = imagesy($srcImg);
        if ($sw <= 0 || $sh <= 0) {
            imagedestroy($srcImg);
            return false;
        }

        $side = min($sw, $sh);
        $sx = (int)floor(($sw - $side) / 2);
        $sy = (int)floor(($sh - $side) * 0.35);

        $dstImg = imagecreatetruecolor($size, $size);
        $white = imagecolorallocate($dstImg, 255, 255, 255);
        imagefill($dstImg, 0, 0, $white);
        imagecopyresampled($dstImg, $srcImg, 0, 0, $sx, $sy, $size, $size, $side, $side);

        $thumbDir = dirname($thumbFullPath);
        if (!is_dir($thumbDir)) {
            @mkdir($thumbDir, 0755, true);
        }
        $ext = strtolower(pathinfo($thumbFullPath, PATHINFO_EXTENSION));
        $ok = false;
        if ($ext === 'webp' && function_exists('imagewebp')) {
            $ok = @imagewebp($dstImg, $thumbFullPath, 78);
        } elseif ($ext === 'png' && function_exists('imagepng')) {
            $ok = @imagepng($dstImg, $thumbFullPath, 7);
        } elseif (function_exists('imagejpeg')) {
            $ok = @imagejpeg($dstImg, $thumbFullPath, 78);
        }

        imagedestroy($srcImg);
        imagedestroy($dstImg);
        return (bool)$ok;
    }

    public static function pesertaThumbUrl($relPath) {
        if (empty($relPath) || strpos($relPath, 'uploads/ppg_peserta/') !== 0) {
            return (string)$relPath;
        }
        $filename = basename($relPath);
        $thumbRel = 'uploads/ppg_peserta/thumbs/' . $filename;
        $rootDir = dirname(__DIR__);
        $thumbFull = $rootDir . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'ppg_peserta' . DIRECTORY_SEPARATOR . 'thumbs' . DIRECTORY_SEPARATOR . $filename;
        if (is_file($thumbFull)) {
            return $thumbRel;
        }
        $srcFull = $rootDir . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relPath);
        if (is_file($srcFull) && self::buildThumbFromFile($srcFull, $thumbFull, 96)) {
            return $thumbRel;
        }
        return (string)$relPath;
    }

    private function removePesertaFotoFile($relPath) {
        if (empty($relPath) || strpos($relPath, 'uploads/ppg_peserta/') !== 0) {
            return;
        }
        $rootDir = dirname(__DIR__);
        $fullPath = $rootDir . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relPath);
        if (is_file($fullPath)) {
            @unlink($fullPath);
        }
        $thumbFull = $rootDir . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'ppg_peserta' . DIRECTORY_SEPARATOR . 'thumbs' . DIRECTORY_SEPARATOR . basename($relPath);
        if (is_file($thumbFull)) {
            @unlink($thumbFull);
        }
    }

    private function savePesertaFoto($post, $files, $oldFoto = null) {
        $uploadDir = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'ppg_peserta';
        $thumbDir = $uploadDir . DIRECTORY_SEPARATOR . 'thumbs';
        $hapusFoto = !empty($post['hapus_foto']);

        // Prioritas 1: Foto hasil resize client-side (base64 data URL)
        $fotoResized = trim($post['foto_resized'] ?? '');
        if ($fotoResized !== '' && preg_match('/^data:image\/(jpeg|jpg|png|webp);base64,(.+)$/i', $fotoResized, $m)) {
            $bin = base64_decode($m[2], true);
            if ($bin === false || strlen($bin) > 3 * 1024 * 1024) {
                return ['error' => 'Ukuran foto terlalu besar (maksimal 3 MB) atau format tidak valid.'];
            }
            $imgInfo = @getimagesizefromstring($bin);
            $allowedMimes = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
            if (!$imgInfo || !isset($allowedMimes[$imgInfo['mime']])) {
                return ['error' => 'File foto tidak valid. Harus berupa gambar JPG, PNG, atau WebP asli.'];
            }
            $ext = $allowedMimes[$imgInfo['mime']];
            if (!is_dir($uploadDir)) {
                @mkdir($uploadDir, 0755, true);
            }
            $filename = 'peserta_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
            $target = $uploadDir . DIRECTORY_SEPARATOR . $filename;
            if (@file_put_contents($target, $bin) === false) {
                return ['error' => 'Gagal menyimpan file foto ke server.'];
            }
            self::buildThumbFromFile($target, $thumbDir . DIRECTORY_SEPARATOR . $filename, 96);
            if (!empty($oldFoto)) {
                $this->removePesertaFotoFile($oldFoto);
            }
            return ['path' => 'uploads/ppg_peserta/' . $filename];
        }

        // Prioritas 2: Fallback upload file langsung jika JS resize tidak berjalan
        if (!empty($files['foto']['tmp_name']) && (int)($files['foto']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
            if ((int)$files['foto']['size'] > 3 * 1024 * 1024) {
                return ['error' => 'Ukuran file foto maksimal 3 MB.'];
            }
            $info = @getimagesize($files['foto']['tmp_name']);
            $allowedMimes = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
            if (!$info || !isset($allowedMimes[$info['mime']])) {
                return ['error' => 'File foto harus berupa JPG, PNG, atau WebP.'];
            }
            if (!is_dir($uploadDir)) {
                @mkdir($uploadDir, 0755, true);
            }
            $filename = 'peserta_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $allowedMimes[$info['mime']];
            $target = $uploadDir . DIRECTORY_SEPARATOR . $filename;
            if (!@move_uploaded_file($files['foto']['tmp_name'], $target)) {
                return ['error' => 'Gagal mengunggah file foto.'];
            }
            self::buildThumbFromFile($target, $thumbDir . DIRECTORY_SEPARATOR . $filename, 96);
            if (!empty($oldFoto)) {
                $this->removePesertaFotoFile($oldFoto);
            }
            return ['path' => 'uploads/ppg_peserta/' . $filename];
        }

        if ($hapusFoto) {
            if (!empty($oldFoto)) {
                $this->removePesertaFotoFile($oldFoto);
            }
            return ['path' => null];
        }

        return ['path' => $oldFoto];
    }

    public function savePeserta($post, $files = []) {
        $canManagePeserta = $this->hasPermission('peserta')
            || $this->hasPermission('absensi_input')
            || $this->hasPermission('kurikulum_capaian');
        if (!$canManagePeserta) {
            return ['success' => false, 'message' => 'Akses ditolak. Role Anda tidak memiliki izin mengelola peserta.'];
        }
        if (!$this->verifyCSRFToken($post['csrf_token'] ?? '')) {
            return ['success' => false, 'message' => 'Token keamanan tidak valid.'];
        }
        $id = isset($post['id']) ? (int)$post['id'] : 0;
        $nama = trim($post['nama_lengkap'] ?? '');
        if ($nama === '') {
            return ['success' => false, 'message' => 'Nama lengkap peserta wajib diisi.'];
        }

        // Jika role pengajar (scoped), validasi akses edit hanya untuk murid di kelasnya
        $autoEnrollJadwalId = isset($post['auto_enroll_jadwal_id']) ? (int)$post['auto_enroll_jadwal_id'] : 0;
        if ($this->isScopedToOwnClasses()) {
            $myKelas = $this->getJadwalForCurrentUser();
            $myKelasIds = array_map(function($k) { return (int)$k['id']; }, $myKelas);
            if ($id > 0) {
                $allowedPids = [];
                foreach ($myKelasIds as $kid) {
                    $allowedPids = array_merge($allowedPids, $this->model->getKelasAnggotaIds($kid));
                }
                if (!in_array($id, $allowedPids, true)) {
                    return ['success' => false, 'message' => 'Akses ditolak. Anda hanya dapat mengedit murid di kelas yang Anda ampu.'];
                }
            }
            if ($autoEnrollJadwalId > 0 && !in_array($autoEnrollJadwalId, $myKelasIds, true)) {
                $autoEnrollJadwalId = !empty($myKelasIds) ? $myKelasIds[0] : 0;
            }
        }

        $existing = $id > 0 ? $this->model->getPesertaById($id) : null;
        $oldFoto = $existing['foto'] ?? null;
        $fotoResult = $this->savePesertaFoto($post, $files, $oldFoto);
        if (isset($fotoResult['error'])) {
            return ['success' => false, 'message' => $fotoResult['error']];
        }

        // Jenjang otomatis diisi saat siswa di-enroll ke kelas (atau mengikuti kelas pengajar saat tambah baru)
        $enrollKelasRow = ($id === 0 && $autoEnrollJadwalId > 0) ? $this->model->getJadwalById($autoEnrollJadwalId) : null;
        if (!empty($post['jenjang']) && in_array($post['jenjang'], PpgModel::validJenjangList(false), true)) {
            $jenjang = $post['jenjang'];
        } elseif ($existing && isset($existing['jenjang'])) {
            $jenjang = (string)$existing['jenjang'];
        } elseif ($enrollKelasRow && !empty($enrollKelasRow['jenjang']) && $enrollKelasRow['jenjang'] !== 'semua') {
            $jenjang = (string)$enrollKelasRow['jenjang'];
        } else {
            $jenjang = '';
        }
        $jk = in_array($post['jenis_kelamin'] ?? '', ['L', 'P'], true) ? $post['jenis_kelamin'] : 'L';
        $status = in_array($post['status'] ?? '', ['aktif', 'nonaktif', 'lulus'], true) ? $post['status'] : 'aktif';

        $data = [
            'user_id' => isset($post['user_id']) ? (int)$post['user_id'] : 0,
            'nama_lengkap' => $nama,
            'nama_panggilan' => trim($post['nama_panggilan'] ?? ''),
            'foto' => $fotoResult['path'],
            'jenis_kelamin' => $jk,
            'tanggal_lahir' => trim($post['tanggal_lahir'] ?? ''),
            'jenjang' => $jenjang,
            'kelompok' => trim($post['kelompok'] ?? ''),
            'nama_orangtua' => trim($post['nama_orangtua'] ?? ''),
            'no_hp_orangtua' => trim($post['no_hp_orangtua'] ?? ''),
            'alamat' => trim($post['alamat'] ?? ''),
            'status' => $status,
            'catatan' => trim($post['catatan'] ?? ''),
        ];

        $savedId = $this->model->savePeserta($data, $id);
        if ($savedId) {
            // Jika tambah murid baru dari Portal Pengajar, otomatis enroll ke kelas yang dipilih
            if ($id === 0 && $autoEnrollJadwalId > 0 && is_int($savedId) && $savedId > 0) {
                $curIds = $this->model->getKelasAnggotaIds($autoEnrollJadwalId);
                $curIds[] = $savedId;
                $this->model->saveMappingAnggota($autoEnrollJadwalId, array_values(array_unique($curIds)));
            }
            return ['success' => true, 'message' => $id > 0 ? 'Data peserta PPG berhasil diperbarui.' : 'Peserta PPG baru berhasil ditambahkan.'];
        }
        return ['success' => false, 'message' => 'Gagal menyimpan data peserta PPG.'];
    }

    public static function normalizeJenjangInput($raw) {
        $val = strtolower(trim((string)$raw));
        if ($val === '') return 'paud';
        $valid = PpgModel::validJenjangList(false);
        if (in_array($val, $valid, true)) {
            return $val;
        }
        // Pisahkan huruf & angka (mis. "kelas3" -> "kelas 3", "sd4" -> "sd 4", "sma10" -> "sma 10")
        $spaced = preg_replace('/([a-z])([0-9])/i', '$1 $2', $val);
        $spaced = preg_replace('/([0-9])([a-z])/i', '$1 $2', $spaced);
        $clean = trim(preg_replace('/[^a-z0-9]+/', ' ', $spaced));

        if (strpos($clean, 'paud') !== false || strpos($clean, 'cabe') !== false || strpos($clean, 'usia dini') !== false || preg_match('/\btk\b/', $clean)) return 'paud';
        if (strpos($clean, 'pra nikah') !== false || strpos($clean, 'pranikah') !== false || strpos($clean, 'nikah') !== false) return 'pra_nikah';
        if (strpos($clean, 'remaja') !== false && strpos($clean, 'pra remaja') === false) return 'remaja';

        // Angka kelas (10-12 = SMA, 7-9 = SMP, 1-6 = SD)
        if (preg_match('/\b(10|11|12)\b/', $clean, $m)) return 'sma_' . $m[1];
        if (preg_match('/\b(7|8|9)\b/', $clean, $m)) return 'smp_' . $m[1];
        if (preg_match('/\b([1-6])\b/', $clean, $m)) return 'sd_' . $m[1];

        // Angka romawi (mis. "kelas iii", "smp vii", "sma xii")
        $romanMap = [
            'xii' => 'sma_12', 'xi' => 'sma_11', 'x' => 'sma_10',
            'ix' => 'smp_9', 'viii' => 'smp_8', 'vii' => 'smp_7',
            'vi' => 'sd_6', 'v' => 'sd_5', 'iv' => 'sd_4',
            'iii' => 'sd_3', 'ii' => 'sd_2', 'i' => 'sd_1',
        ];
        foreach ($romanMap as $rom => $kode) {
            if (preg_match('/\b(kelas|kls|sd|mi|smp|mts|sma|ma|smk)\s+' . $rom . '\b/', $clean) || $clean === $rom) {
                return $kode;
            }
        }

        if (strpos($clean, 'sma') !== false || preg_match('/\b(ma|smk)\b/', $clean)) return 'sma_10';
        if (strpos($clean, 'smp') !== false || strpos($clean, 'mts') !== false || strpos($clean, 'pra remaja') !== false) return 'smp_7';
        if (strpos($clean, 'sd') !== false || preg_match('/\bmi\b/', $clean)) return 'sd_1';
        return 'paud';
    }

    public function importPesertaBatch($post) {
        if (!$this->hasPermission('peserta')) {
            return ['success' => false, 'message' => 'Akses ditolak. Role Anda tidak memiliki izin mengelola peserta.'];
        }
        if (!$this->verifyCSRFToken($post['csrf_token'] ?? '')) {
            return ['success' => false, 'message' => 'Token keamanan tidak valid.'];
        }
        $rawJson = $post['rows_json'] ?? '';
        $rows = json_decode($rawJson, true);
        if (!is_array($rows) || empty($rows)) {
            return ['success' => false, 'message' => 'Tidak ada data peserta yang valid untuk diimpor.'];
        }
        $skipDuplicate = !empty($post['skip_duplicate']);
        $inserted = 0;
        $skipped = 0;
        $failed = 0;

        foreach ($rows as $r) {
            if (!is_array($r)) continue;
            $nama = trim((string)($r['nama_lengkap'] ?? ''));
            if ($nama === '') {
                $skipped++;
                continue;
            }
            if ($skipDuplicate && $this->model->pesertaExistsByName($nama)) {
                $skipped++;
                continue;
            }

            $jkRaw = strtoupper(trim((string)($r['jenis_kelamin'] ?? 'L')));
            $jk = (strpos($jkRaw, 'P') === 0 || strpos($jkRaw, 'W') === 0) ? 'P' : 'L';

            $tglRaw = trim((string)($r['tanggal_lahir'] ?? ''));
            $tglLahir = preg_match('/^\d{4}-\d{2}-\d{2}$/', $tglRaw) ? $tglRaw : '';

            // Jenjang dikosongkan saat import (akan terisi otomatis saat enroll ke kelas)
            $jenjang = '';

            $stRaw = strtolower(trim((string)($r['status'] ?? 'aktif')));
            $status = in_array($stRaw, ['aktif', 'nonaktif', 'lulus'], true) ? $stRaw : 'aktif';

            $data = [
                'nama_lengkap' => $nama,
                'nama_panggilan' => trim((string)($r['nama_panggilan'] ?? '')),
                'foto' => null,
                'jenis_kelamin' => $jk,
                'tanggal_lahir' => $tglLahir,
                'jenjang' => $jenjang,
                'kelompok' => trim((string)($r['kelompok'] ?? '')),
                'nama_orangtua' => trim((string)($r['nama_orangtua'] ?? '')),
                'no_hp_orangtua' => trim((string)($r['no_hp_orangtua'] ?? '')),
                'alamat' => trim((string)($r['alamat'] ?? '')),
                'status' => $status,
                'catatan' => trim((string)($r['catatan'] ?? '')),
            ];

            if ($this->model->savePeserta($data, 0)) {
                $inserted++;
            } else {
                $failed++;
            }
        }

        $msg = "Import selesai: {$inserted} peserta berhasil ditambahkan";
        if ($skipped > 0) $msg .= ", {$skipped} dilewati (duplikat/kosong)";
        if ($failed > 0) $msg .= ", {$failed} gagal";
        $msg .= '.';

        return [
            'success' => $inserted > 0 || $failed === 0,
            'inserted' => $inserted,
            'skipped' => $skipped,
            'failed' => $failed,
            'message' => $msg,
        ];
    }

    public function deletePeserta($id) {
        if (!$this->hasPermission('peserta')) {
            return false;
        }
        $existing = $this->model->getPesertaById((int)$id);
        if ($existing && !empty($existing['foto'])) {
            $this->removePesertaFotoFile($existing['foto']);
        }
        return $this->model->deletePeserta((int)$id);
    }

    // ==================== PENGAJAR ====================

    public function getPengajarRoleUsers() {
        return $this->model->getPengajarRoleUsers();
    }

    public function getPengajar($jenjang = '', $status = '') {
        return $this->model->getPengajar($jenjang, $status);
    }

    public function savePengajar($post) {
        if (!$this->hasPermission('pengajar')) {
            return ['success' => false, 'message' => 'Akses ditolak. Role Anda tidak memiliki izin mengelola pengajar.'];
        }
        if (!$this->verifyCSRFToken($post['csrf_token'] ?? '')) {
            return ['success' => false, 'message' => 'Token keamanan tidak valid.'];
        }
        $id = isset($post['id']) ? (int)$post['id'] : 0;
        $nama = trim($post['nama_lengkap'] ?? '');
        if ($nama === '') {
            return ['success' => false, 'message' => 'Nama pengajar PPG wajib diisi.'];
        }

        $jenjang = in_array($post['jenjang_binaan'] ?? '', PpgModel::validJenjangList(true), true)
            ? $post['jenjang_binaan']
            : 'semua';
        $jk = in_array($post['jenis_kelamin'] ?? '', ['L', 'P'], true) ? $post['jenis_kelamin'] : 'L';
        $status = in_array($post['status'] ?? '', ['aktif', 'nonaktif'], true) ? $post['status'] : 'aktif';

        $data = [
            'user_id' => isset($post['user_id']) ? (int)$post['user_id'] : 0,
            'nama_lengkap' => $nama,
            'gelar' => trim($post['gelar'] ?? ''),
            'jenis_kelamin' => $jk,
            'jenjang_binaan' => $jenjang,
            'bidang_materi' => trim($post['bidang_materi'] ?? ''),
            'no_hp' => trim($post['no_hp'] ?? ''),
            'alamat' => trim($post['alamat'] ?? ''),
            'status' => $status,
        ];

        if ($this->model->savePengajar($data, $id)) {
            return ['success' => true, 'message' => $id > 0 ? 'Data pengajar PPG berhasil diperbarui.' : 'Pengajar PPG baru berhasil ditambahkan.'];
        }
        return ['success' => false, 'message' => 'Gagal menyimpan data pengajar PPG.'];
    }

    public function deletePengajar($id) {
        if (!$this->hasPermission('pengajar')) {
            return false;
        }
        return $this->model->deletePengajar((int)$id);
    }

    // ==================== JADWAL ====================

    public function getJadwal($jenjang = '') {
        return $this->model->getJadwal($jenjang);
    }

    public function saveJadwal($post) {
        if (!$this->hasPermission('jadwal')) {
            return ['success' => false, 'message' => 'Akses ditolak. Role Anda tidak memiliki izin mengelola jadwal.'];
        }
        if (!$this->verifyCSRFToken($post['csrf_token'] ?? '')) {
            return ['success' => false, 'message' => 'Token keamanan tidak valid.'];
        }
        $id = isset($post['id']) ? (int)$post['id'] : 0;
        $kelasOnly = !empty($post['kelas_only']);
        $namaKelas = trim($post['nama_kelas'] ?? '');
        $jamMulai = trim($post['jam_mulai'] ?? '16:00');
        $jamSelesai = trim($post['jam_selesai'] ?? '17:30');

        if ($namaKelas === '') {
            return ['success' => false, 'message' => 'Nama kelas / kelompok wajib diisi.'];
        }
        if (!$kelasOnly && ($jamMulai === '' || $jamSelesai === '')) {
            return ['success' => false, 'message' => 'Jam mulai dan jam selesai wajib diisi.'];
        }

        $jenjang = in_array($post['jenjang'] ?? '', PpgModel::validJenjangList(true), true)
            ? $post['jenjang']
            : 'paud';
        $hariValid = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];
        $hari = '';
        if (!$kelasOnly) {
            $rawHari = $post['hari'] ?? [];
            if (is_string($rawHari)) {
                $rawHari = array_map('trim', explode(',', $rawHari));
            }
            $selectedHari = [];
            if (is_array($rawHari)) {
                foreach ($hariValid as $hv) {
                    if (in_array($hv, $rawHari, true) || ($hv === 'Minggu' && in_array('Ahad', $rawHari, true))) {
                        $selectedHari[] = $hv;
                    }
                }
            }
            if (empty($selectedHari)) {
                return ['success' => false, 'message' => 'Pilih minimal 1 hari pengajian untuk kelas ini.'];
            }
            $hari = implode(', ', $selectedHari);
        }

        // Pengajar langsung diambil dari CRUD User Pengajar (otomatis sinkron ke ppg_pengajar)
        $pengajarId = !empty($post['pengajar_id']) ? (int)$post['pengajar_id'] : null;
        if (isset($post['pengajar_user_id'])) {
            $pengajarUserId = (int)$post['pengajar_user_id'];
            $pengajarId = $pengajarUserId > 0 ? $this->model->ensurePengajarForUser($pengajarUserId) : null;
        }

        $data = [
            'kelas_only' => $kelasOnly,
            'nama_kelas' => $namaKelas,
            'jenjang' => $jenjang,
            'hari' => $hari,
            'jam_mulai' => $jamMulai,
            'jam_selesai' => $jamSelesai,
            'tempat' => trim($post['tempat'] ?? ''),
            'pengajar_id' => $pengajarId,
            'materi' => trim($post['materi'] ?? ''),
            'aktif' => isset($post['aktif']) ? 1 : 0,
        ];
        if (!$kelasOnly && isset($post['sync_materi'])) {
            $rawMateriIds = isset($post['materi_ids']) && is_array($post['materi_ids']) ? $post['materi_ids'] : [];
            $data['materi_ids'] = array_values(array_unique(array_filter(array_map('intval', $rawMateriIds), function($v) { return $v > 0; })));
        }

        if ($this->model->saveJadwal($data, $id)) {
            return ['success' => true, 'message' => $id > 0 ? 'Setting kelas PPG berhasil diperbarui.' : 'Kelas PPG baru berhasil ditambahkan.'];
        }
        return ['success' => false, 'message' => 'Gagal menyimpan data kelas PPG.'];
    }

    public function deleteJadwal($id) {
        if (!$this->hasPermission('jadwal')) {
            return false;
        }
        return $this->model->deleteJadwal((int)$id);
    }

    // ==================== EKSTRAKURIKULER (ESKUL) ====================

    public function getEskulList() {
        return $this->model->getEskulList();
    }

    public function addEskulMaster($post) {
        if (!$this->isLoggedIn()) {
            return ['success' => false, 'message' => 'Akses ditolak.'];
        }
        if (!$this->verifyCSRFToken($post['csrf_token'] ?? '')) {
            return ['success' => false, 'message' => 'Token keamanan tidak valid.'];
        }
        $nama = trim((string)($post['nama_eskul'] ?? ''));
        if ($nama === '') {
            return ['success' => false, 'message' => 'Nama ekstrakurikuler tidak boleh kosong.'];
        }
        if (strlen($nama) > 120) {
            $nama = substr($nama, 0, 120);
        }
        if ($this->model->addEskulMaster($nama)) {
            return [
                'success' => true,
                'nama_eskul' => $nama,
                'list' => $this->model->getEskulList(),
                'message' => "Ekstrakurikuler '{$nama}' berhasil ditambahkan.",
            ];
        }
        return ['success' => false, 'message' => 'Gagal menambahkan nama ekstrakurikuler.'];
    }

    public function getEskulLaporanSaya() {
        $user = $this->currentUser();
        $uname = $this->isScopedToOwnClasses() ? ($user['username'] ?? '') : '';
        return $this->model->getEskulLaporan($uname, 30);
    }

    public function getEskulLaporanAdmin($eskulNama = '', $bulan = '') {
        return $this->model->getEskulLaporanAdmin(trim((string)$eskulNama), trim((string)$bulan), 300);
    }

    public function saveEskulLaporan($post) {
        if (!$this->isLoggedIn()) {
            return ['success' => false, 'message' => 'Akses ditolak.'];
        }
        if (!$this->verifyCSRFToken($post['csrf_token'] ?? '')) {
            return ['success' => false, 'message' => 'Token keamanan tidak valid.'];
        }
        $tanggal = trim((string)($post['tanggal'] ?? date('Y-m-d')));
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal)) $tanggal = date('Y-m-d');
        $eskulNama = trim((string)($post['eskul_nama'] ?? ''));
        $deskripsi = trim((string)($post['deskripsi'] ?? ''));
        if ($eskulNama === '' || $deskripsi === '') {
            return ['success' => false, 'message' => 'Nama ekstrakurikuler dan uraian kegiatan wajib diisi.'];
        }

        $user = $this->currentUser();
        $data = [
            'tanggal' => $tanggal,
            'eskul_nama' => $eskulNama,
            'jadwal_id' => isset($post['jadwal_id']) ? (int)$post['jadwal_id'] : 0,
            'jumlah_peserta' => isset($post['jumlah_peserta']) ? max(0, (int)$post['jumlah_peserta']) : 0,
            'tempat' => trim((string)($post['tempat'] ?? '')),
            'deskripsi' => $deskripsi,
            'hasil_catatan' => trim((string)($post['hasil_catatan'] ?? '')),
            'dicatat_oleh' => $user['username'] ?? 'pengajar',
            'nama_pelapor' => $user['nama_lengkap'] ?? ($user['username'] ?? 'Pengajar'),
        ];

        if ($this->model->saveEskulLaporan($data)) {
            return ['success' => true, 'message' => "Laporan kegiatan ekstrakurikuler '{$eskulNama}' berhasil disimpan."];
        }
        return ['success' => false, 'message' => 'Gagal menyimpan laporan ekstrakurikuler.'];
    }

    public function deleteEskulLaporan($id) {
        if (!$this->isLoggedIn()) return false;
        $user = $this->currentUser();
        $uname = $this->isScopedToOwnClasses() ? ($user['username'] ?? '') : '';
        return $this->model->deleteEskulLaporan((int)$id, $uname);
    }

    // ==================== USULAN MATERI MUSYAWAROH ====================

    public static function musyawarohKategoriList() {
        return [
            'kurikulum' => 'Kurikulum & Materi',
            'santri' => 'Pembinaan Santri',
            'kegiatan' => 'Kegiatan & Ekstrakurikuler',
            'sarpras' => 'Sarana & Prasarana',
            'pengajar' => 'Pengajar & Jadwal',
            'lainnya' => 'Lainnya',
        ];
    }

    public static function musyawarohKategoriLabel($kode) {
        $map = self::musyawarohKategoriList();
        return $map[$kode] ?? ucfirst((string)$kode);
    }

    public static function musyawarohStatusLabel($status) {
        $map = [
            'baru' => 'Usulan Baru',
            'diagendakan' => 'Diagendakan Forum',
            'dibahas' => 'Sedang Dibahas',
            'selesai' => 'Diputuskan / Selesai',
            'ditunda' => 'Ditunda',
        ];
        return $map[$status] ?? ucfirst((string)$status);
    }

    public static function musyawarohStatusBadge($status) {
        $map = [
            'baru' => 'bg-warning text-dark',
            'diagendakan' => 'bg-primary',
            'dibahas' => 'bg-info text-dark',
            'selesai' => 'bg-success',
            'ditunda' => 'bg-secondary',
        ];
        return $map[$status] ?? 'bg-secondary';
    }

    public static function musyawarohPrioritasBadge($prio) {
        if ($prio === 'tinggi') return 'bg-danger';
        if ($prio === 'rendah') return 'bg-light text-dark border';
        return 'bg-warning bg-opacity-25 text-dark border border-warning-subtle';
    }

    public function getMusyawarohUsulan($status = '', $kategori = '', $search = '', $onlyMine = false) {
        $uname = '';
        if ($onlyMine) {
            $user = $this->currentUser();
            $uname = $user['username'] ?? '';
        }
        return $this->model->getMusyawarohUsulan($status, $kategori, $search, $uname);
    }

    public function getMusyawarohSummary() {
        return $this->model->getMusyawarohSummary();
    }

    public function saveMusyawarohUsulan($post) {
        if (!$this->isLoggedIn()) {
            return ['success' => false, 'message' => 'Akses ditolak.'];
        }
        if (!$this->verifyCSRFToken($post['csrf_token'] ?? '')) {
            return ['success' => false, 'message' => 'Token keamanan tidak valid.'];
        }
        $judul = trim((string)($post['judul_usulan'] ?? ''));
        $uraian = trim((string)($post['uraian_usulan'] ?? ''));
        if ($judul === '' || $uraian === '') {
            return ['success' => false, 'message' => 'Judul usulan dan uraian materi musyawaroh wajib diisi.'];
        }
        $validKat = array_keys(self::musyawarohKategoriList());
        $kat = in_array($post['kategori'] ?? '', $validKat, true) ? $post['kategori'] : 'kurikulum';
        $prio = in_array($post['prioritas'] ?? '', ['rendah', 'sedang', 'tinggi'], true) ? $post['prioritas'] : 'sedang';
        $tgl = trim((string)($post['tanggal_usulan'] ?? date('Y-m-d')));
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tgl)) $tgl = date('Y-m-d');

        $user = $this->currentUser();
        $data = [
            'tanggal_usulan' => $tgl,
            'periode_musyawaroh' => trim((string)($post['periode_musyawaroh'] ?? '')),
            'kategori' => $kat,
            'prioritas' => $prio,
            'jadwal_id' => isset($post['jadwal_id']) ? (int)$post['jadwal_id'] : 0,
            'judul_usulan' => $judul,
            'uraian_usulan' => $uraian,
            'solusi_saran' => trim((string)($post['solusi_saran'] ?? '')),
            'pengusul_username' => $user['username'] ?? 'pengajar',
            'pengusul_nama' => $user['nama_lengkap'] ?? ($user['username'] ?? 'Pengajar'),
        ];
        if ($this->model->saveMusyawarohUsulan($data)) {
            return ['success' => true, 'message' => 'Usulan materi musyawaroh berhasil dikirim ke Admin PPG.'];
        }
        return ['success' => false, 'message' => 'Gagal menyimpan usulan musyawaroh.'];
    }

    public function updateMusyawarohKeputusan($post) {
        if (!$this->isAdminPpg() && !$this->hasPermission('dashboard')) {
            return ['success' => false, 'message' => 'Akses ditolak. Hanya Admin PPG yang dapat memproses keputusan musyawaroh.'];
        }
        if (!$this->verifyCSRFToken($post['csrf_token'] ?? '')) {
            return ['success' => false, 'message' => 'Token keamanan tidak valid.'];
        }
        $id = isset($post['id']) ? (int)$post['id'] : 0;
        if ($id <= 0) {
            return ['success' => false, 'message' => 'Data usulan tidak valid.'];
        }
        $validStatus = ['baru', 'diagendakan', 'dibahas', 'selesai', 'ditunda'];
        $status = in_array($post['status'] ?? '', $validStatus, true) ? $post['status'] : 'diagendakan';
        $periode = trim((string)($post['periode_musyawaroh'] ?? ''));
        $keputusan = trim((string)($post['keputusan_musyawaroh'] ?? ''));
        $user = $this->currentUser();
        $oleh = $user['nama_lengkap'] ?? ($user['username'] ?? 'Admin PPG');

        if ($this->model->updateMusyawarohKeputusan($id, $status, $periode, $keputusan, $oleh)) {
            return ['success' => true, 'message' => 'Status & keputusan musyawaroh berhasil disimpan.'];
        }
        return ['success' => false, 'message' => 'Gagal memperbarui usulan musyawaroh.'];
    }

    public function deleteMusyawarohUsulan($id) {
        if (!$this->isLoggedIn()) return false;
        if ($this->isAdminPpg() || $this->hasPermission('dashboard')) {
            return $this->model->deleteMusyawarohUsulan((int)$id, '');
        }
        $user = $this->currentUser();
        return $this->model->deleteMusyawarohUsulan((int)$id, $user['username'] ?? '');
    }

    public function getMusyawarohPeriodeList() {
        return $this->model->getMusyawarohPeriodeList();
    }

    public function getMusyawarohCeklisList($periode = '', $bulan = '', $doneFilter = '') {
        return $this->model->getMusyawarohCeklisList(trim((string)$periode), trim((string)$bulan), trim((string)$doneFilter));
    }

    public function saveMusyawarohResumeAdmin($post) {
        if (!$this->isAdminPpg() && !$this->hasPermission('dashboard')) {
            return ['success' => false, 'message' => 'Akses ditolak. Hanya Admin PPG yang dapat menambahkan resume hasil musyawaroh.'];
        }
        if (!$this->verifyCSRFToken($post['csrf_token'] ?? '')) {
            return ['success' => false, 'message' => 'Token keamanan tidak valid.'];
        }
        $judul = trim((string)($post['judul_usulan'] ?? ''));
        $keputusan = trim((string)($post['keputusan_musyawaroh'] ?? ''));
        if ($judul === '' || $keputusan === '') {
            return ['success' => false, 'message' => 'Poin hasil musyawaroh dan uraian keputusan wajib diisi.'];
        }
        $tgl = trim((string)($post['tanggal_usulan'] ?? date('Y-m-d')));
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tgl)) $tgl = date('Y-m-d');
        $validKat = array_keys(self::musyawarohKategoriList());
        $kat = in_array($post['kategori'] ?? '', $validKat, true) ? $post['kategori'] : 'lainnya';
        $prio = in_array($post['prioritas'] ?? '', ['rendah', 'sedang', 'tinggi'], true) ? $post['prioritas'] : 'sedang';
        $user = $this->currentUser();
        $pic = trim((string)($post['penanggung_jawab'] ?? ''));
        if ($pic === '') $pic = $user['nama_lengkap'] ?? ($user['username'] ?? 'Admin PPG');

        $data = [
            'tanggal_usulan' => $tgl,
            'periode_musyawaroh' => trim((string)($post['periode_musyawaroh'] ?? '')),
            'kategori' => $kat,
            'prioritas' => $prio,
            'judul_usulan' => $judul,
            'uraian_usulan' => $keputusan,
            'keputusan_musyawaroh' => $keputusan,
            'pengusul_username' => $user['username'] ?? 'admin_ppg',
            'pengusul_nama' => $pic,
            'dibahas_oleh' => $user['nama_lengkap'] ?? ($user['username'] ?? 'Admin PPG'),
        ];
        if ($this->model->saveMusyawarohResumeAdmin($data)) {
            return ['success' => true, 'message' => 'Poin resume hasil musyawaroh berhasil ditambahkan ke daftar ceklis.'];
        }
        return ['success' => false, 'message' => 'Gagal menyimpan resume hasil musyawaroh.'];
    }

    public function toggleMusyawarohDikerjakan($post) {
        if (!$this->isAdminPpg() && !$this->hasPermission('dashboard')) {
            return ['success' => false, 'message' => 'Akses ditolak. Hanya Admin PPG yang dapat mengubah ceklis musyawaroh.'];
        }
        if (!$this->verifyCSRFToken($post['csrf_token'] ?? '')) {
            return ['success' => false, 'message' => 'Token keamanan tidak valid.'];
        }
        $id = isset($post['id']) ? (int)$post['id'] : 0;
        if ($id <= 0) {
            return ['success' => false, 'message' => 'ID musyawaroh tidak valid.'];
        }
        $isDone = !empty($post['is_dikerjakan']) && (string)$post['is_dikerjakan'] !== '0';
        $catatan = trim((string)($post['catatan_pelaksanaan'] ?? ''));
        $user = $this->currentUser();
        $oleh = $user['nama_lengkap'] ?? ($user['username'] ?? 'Admin PPG');

        if ($this->model->toggleMusyawarohDikerjakan($id, $isDone, $catatan, $oleh)) {
            return [
                'success' => true,
                'id' => $id,
                'is_dikerjakan' => $isDone ? 1 : 0,
                'dikerjakan_oleh' => $isDone ? $oleh : '',
                'dikerjakan_at' => $isDone ? date('d M Y H:i') : '',
                'message' => $isDone ? 'Ditandai sudah dikerjakan.' : 'Ditandai belum dikerjakan.',
            ];
        }
        return ['success' => false, 'message' => 'Gagal memperbarui ceklis musyawaroh.'];
    }

    // ==================== NAIK KELAS / TAHUN AJARAN ====================

    public static function nextJenjangKode($jenjang) {
        $order = ['paud','sd_1','sd_2','sd_3','sd_4','sd_5','sd_6','smp_7','smp_8','smp_9','sma_10','sma_11','sma_12','remaja','pra_nikah'];
        $idx = array_search((string)$jenjang, $order, true);
        if ($idx === false) return '';
        return isset($order[$idx + 1]) ? $order[$idx + 1] : 'lulus';
    }

    public function getRiwayatNaikKelas($limit = 20) {
        return $this->model->getRiwayatNaikKelas($limit);
    }

    public function prosesNaikKelas($post) {
        $canPromote = $this->isAdminPpg()
            || $this->hasPermission('mapping')
            || $this->hasPermission('absensi_input')
            || $this->hasPermission('kurikulum_capaian');
        if (!$canPromote) {
            return ['success' => false, 'message' => 'Akses ditolak. Anda tidak memiliki izin memproses kenaikan kelas.'];
        }
        if (!$this->verifyCSRFToken($post['csrf_token'] ?? '')) {
            return ['success' => false, 'message' => 'Token keamanan tidak valid.'];
        }
        $dariId = isset($post['dari_jadwal_id']) ? (int)$post['dari_jadwal_id'] : 0;
        $keId = isset($post['ke_jadwal_id']) ? (int)$post['ke_jadwal_id'] : 0;
        $aksi = ($post['aksi_naik'] ?? 'naik_kelas') === 'lulus' ? 'lulus' : 'naik_kelas';
        $hapusAsal = !empty($post['hapus_dari_asal']);
        $tahunAjaran = trim((string)($post['tahun_ajaran'] ?? (date('Y') . '/' . (date('Y') + 1))));
        $catatan = trim((string)($post['catatan'] ?? ''));
        $rawIds = isset($post['peserta_ids']) && is_array($post['peserta_ids']) ? $post['peserta_ids'] : [];
        $pesertaIds = array_values(array_unique(array_filter(array_map('intval', $rawIds), function($v) { return $v > 0; })));

        if ($dariId <= 0) {
            return ['success' => false, 'message' => 'Pilih Kelas Asal terlebih dahulu.'];
        }

        // Jika role pengajar (scoped), pastikan hanya boleh menaikkan murid dari kelas yang diampunya sendiri
        if ($this->isScopedToOwnClasses()) {
            $myKelas = $this->getJadwalForCurrentUser();
            $myKelasIds = array_map(function($k) { return (int)$k['id']; }, $myKelas);
            if (!in_array($dariId, $myKelasIds, true)) {
                return ['success' => false, 'message' => 'Akses ditolak. Anda hanya dapat menaikkan murid dari kelas yang Anda ampu.'];
            }
            $allowedAnggota = $this->model->getKelasAnggotaIds($dariId);
            $pesertaIds = array_values(array_intersect($pesertaIds, $allowedAnggota));
        }

        if (empty($pesertaIds)) {
            return ['success' => false, 'message' => 'Pilih minimal 1 siswa yang akan dinaikkan kelas / diluluskan.'];
        }
        if ($aksi === 'naik_kelas') {
            if ($keId <= 0) {
                return ['success' => false, 'message' => 'Pilih Kelas Tujuan terlebih dahulu.'];
            }
            if ($keId === $dariId) {
                return ['success' => false, 'message' => 'Kelas Tujuan tidak boleh sama dengan Kelas Asal.'];
            }
        }

        $user = $this->currentUser();
        $oleh = $user['nama_lengkap'] ?? ($user['username'] ?? 'pengajar');
        $cnt = $this->model->prosesNaikKelas($dariId, $keId, $pesertaIds, $aksi, $hapusAsal, $tahunAjaran, $catatan, $oleh);
        if ($cnt > 0) {
            $lbl = $aksi === 'lulus' ? 'diluluskan' : 'berhasil dinaikkan kelas';
            return ['success' => true, 'message' => "{$cnt} murid {$lbl} untuk Tahun Ajaran {$tahunAjaran}."];
        }
        return ['success' => false, 'message' => 'Gagal memproses kenaikan kelas.'];
    }

    // ==================== MAPPING KELAS & ANGGOTA ====================

    public function getJadwalById($id) {
        return $this->model->getJadwalById((int)$id);
    }

    public function getKelasAnggotaIds($jadwalId) {
        return $this->model->getKelasAnggotaIds((int)$jadwalId);
    }

    public function getKelasMateriIds($jadwalId) {
        return $this->model->getKelasMateriIds((int)$jadwalId);
    }

    public function getMateriByJadwal($jadwalId) {
        return $this->model->getMateriByJadwal((int)$jadwalId);
    }

    public function getPesertaByJadwal($jadwalId, $jenjangFilter = '') {
        return $this->model->getPesertaByJadwal((int)$jadwalId, $jenjangFilter);
    }

    public function getMappingOverview() {
        return $this->model->getMappingOverview();
    }

    public function saveMappingPengajar($post) {
        if (!$this->hasPermission('mapping')) {
            return ['success' => false, 'message' => 'Akses ditolak. Role Anda tidak memiliki izin mapping pengajar.'];
        }
        if (!$this->verifyCSRFToken($post['csrf_token'] ?? '')) {
            return ['success' => false, 'message' => 'Token keamanan tidak valid.'];
        }
        $jadwalId = isset($post['jadwal_id']) ? (int)$post['jadwal_id'] : 0;
        if ($jadwalId <= 0) {
            return ['success' => false, 'message' => 'Pilih kelas terlebih dahulu.'];
        }
        $pengajarId = isset($post['pengajar_id']) ? (int)$post['pengajar_id'] : 0;
        $hariValid = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];
        $rawHari = $post['hari'] ?? [];
        if (is_string($rawHari)) {
            $rawHari = array_map('trim', explode(',', $rawHari));
        }
        $selectedHari = [];
        if (is_array($rawHari)) {
            foreach ($hariValid as $hv) {
                if (in_array($hv, $rawHari, true)) {
                    $selectedHari[] = $hv;
                }
            }
        }
        if (empty($selectedHari)) {
            return ['success' => false, 'message' => 'Pilih minimal 1 hari pengajian.'];
        }
        $hari = implode(', ', $selectedHari);
        $jamMulai = trim($post['jam_mulai'] ?? '16:00');
        $jamSelesai = trim($post['jam_selesai'] ?? '17:30');
        $tempat = trim($post['tempat'] ?? '');
        $materiCatatan = trim($post['materi'] ?? '');
        $materiIds = isset($post['materi_ids']) && is_array($post['materi_ids']) ? $post['materi_ids'] : [];

        if ($this->model->saveMappingPengajar($jadwalId, $pengajarId, $hari, $jamMulai, $jamSelesai, $tempat, $materiCatatan, $materiIds)) {
            $jmlMateri = count($materiIds);
            return ['success' => true, 'message' => "Mapping pengajar, jadwal & materi kelas berhasil disimpan ({$jmlMateri} materi)."];
        }
        return ['success' => false, 'message' => 'Gagal menyimpan mapping pengajar & jadwal.'];
    }

    public function saveMappingAnggota($post) {
        $canEnroll = $this->hasPermission('mapping')
            || $this->hasPermission('absensi_input')
            || $this->hasPermission('kurikulum_capaian');
        if (!$canEnroll) {
            return ['success' => false, 'message' => 'Akses ditolak. Role Anda tidak memiliki izin mapping anggota kelas.'];
        }
        if (!$this->verifyCSRFToken($post['csrf_token'] ?? '')) {
            return ['success' => false, 'message' => 'Token keamanan tidak valid.'];
        }
        $jadwalId = isset($post['jadwal_id']) ? (int)$post['jadwal_id'] : 0;
        if ($jadwalId <= 0) {
            return ['success' => false, 'message' => 'Pilih kelas terlebih dahulu.'];
        }
        if ($this->isScopedToOwnClasses()) {
            $myKelas = $this->getJadwalForCurrentUser();
            $myKelasIds = array_map(function($k) { return (int)$k['id']; }, $myKelas);
            if (!in_array($jadwalId, $myKelasIds, true)) {
                return ['success' => false, 'message' => 'Akses ditolak. Anda hanya dapat melakukan enroll siswa di kelas yang Anda ampu.'];
            }
        }
        $pesertaIds = isset($post['peserta_ids']) && is_array($post['peserta_ids']) ? $post['peserta_ids'] : [];
        if ($this->model->saveMappingAnggota($jadwalId, $pesertaIds)) {
            $jml = count($pesertaIds);
            return ['success' => true, 'message' => "Enroll anggota kelas berhasil disimpan ({$jml} murid)."];
        }
        return ['success' => false, 'message' => 'Gagal menyimpan mapping anggota kelas.'];
    }

    public function saveKelasMapping($post) {
        if (!$this->hasPermission('mapping')) {
            return ['success' => false, 'message' => 'Akses ditolak. Role Anda tidak memiliki izin mengatur mapping kelas.'];
        }
        if (!$this->verifyCSRFToken($post['csrf_token'] ?? '')) {
            return ['success' => false, 'message' => 'Token keamanan tidak valid.'];
        }
        $jadwalId = isset($post['jadwal_id']) ? (int)$post['jadwal_id'] : 0;
        if ($jadwalId <= 0) {
            return ['success' => false, 'message' => 'Pilih kelas terlebih dahulu.'];
        }
        $pengajarId = isset($post['pengajar_id']) ? (int)$post['pengajar_id'] : 0;
        $pesertaIds = isset($post['peserta_ids']) && is_array($post['peserta_ids']) ? $post['peserta_ids'] : [];
        $materiIds = isset($post['materi_ids']) && is_array($post['materi_ids']) ? $post['materi_ids'] : [];

        if ($this->model->saveKelasMapping($jadwalId, $pengajarId, $pesertaIds, $materiIds)) {
            $jmlAnggota = count($pesertaIds);
            $jmlMateri = count($materiIds);
            return ['success' => true, 'message' => "Mapping kelas berhasil disimpan ({$jmlAnggota} anggota, {$jmlMateri} materi)."];
        }
        return ['success' => false, 'message' => 'Gagal menyimpan mapping kelas.'];
    }

    // ==================== ABSENSI ====================

    public function getAbsensiByDate($tanggal, $jenjang = '') {
        return $this->model->getAbsensiByDate($tanggal, $jenjang);
    }

    public function saveAbsensi($post) {
        if (!$this->verifyCSRFToken($post['csrf_token'] ?? '')) {
            return ['success' => false, 'message' => 'Token keamanan tidak valid.'];
        }
        $tanggal = trim($post['tanggal'] ?? date('Y-m-d'));
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal)) {
            return ['success' => false, 'message' => 'Format tanggal tidak valid.'];
        }

        $jadwalId = isset($post['jadwal_id']) ? (int)$post['jadwal_id'] : 0;
        $statusMap = $post['status_kehadiran'] ?? [];
        $jenjangMap = $post['peserta_jenjang'] ?? [];
        $catatanMap = $post['catatan_absensi'] ?? [];

        $allowedPesertaIds = null;
        if (!$this->hasPermission('absensi_input')) {
            return ['success' => false, 'message' => 'Akses ditolak. Role Anda tidak memiliki izin input absensi.'];
        }
        if ($this->isScopedToOwnClasses()) {
            $myKelas = $this->getJadwalForCurrentUser();
            $myKelasIds = array_map(function($k) { return (int)$k['id']; }, $myKelas);
            if ($jadwalId <= 0 || !in_array($jadwalId, $myKelasIds, true)) {
                return ['success' => false, 'message' => 'Akses ditolak. Kelas ini tidak di-mapping untuk akun pengajar Anda.'];
            }
            $allowedPesertaIds = $this->model->getKelasAnggotaIds($jadwalId);
        }

        if (empty($statusMap) || !is_array($statusMap)) {
            return ['success' => false, 'message' => 'Tidak ada data peserta untuk diabsen.'];
        }

        $records = [];
        foreach ($statusMap as $pesertaId => $status) {
            $pidInt = (int)$pesertaId;
            if ($allowedPesertaIds !== null && !in_array($pidInt, $allowedPesertaIds, true)) {
                continue;
            }
            if (!in_array($status, ['hadir', 'izin', 'sakit', 'alfa'], true)) {
                $status = 'hadir';
            }
            $jenjang = $jenjangMap[$pesertaId] ?? 'usia_dini';
            if (!in_array($jenjang, PpgModel::validJenjangList(false), true)) {
                $jenjang = 'paud';
            }
            $records[] = [
                'peserta_id' => $pidInt,
                'jenjang' => $jenjang,
                'status_kehadiran' => $status,
                'catatan' => trim($catatanMap[$pesertaId] ?? ''),
            ];
        }

        $user = $this->currentUser();
        $dicatatOleh = $user['username'] ?? 'ppg_admin';
        $saved = $this->model->saveAbsensiBatch($tanggal, $jadwalId, $records, $dicatatOleh);
        if ($saved !== false) {
            return ['success' => true, 'message' => "Absensi tanggal {$tanggal} berhasil disimpan ({$saved} peserta)."];
        }
        return ['success' => false, 'message' => 'Gagal menyimpan absensi PPG.'];
    }

    public function getRekapAbsensiHarian($bulan = '', $jenjang = '') {
        return $this->model->getRekapAbsensiHarian($bulan, $jenjang);
    }

    public function getRekapAbsensiPerPeserta($bulan = '', $jenjang = '') {
        return $this->model->getRekapAbsensiPerPeserta($bulan, $jenjang);
    }

    // ==================== KURIKULUM & KETERCAPAIAN MATERI ====================

    public function getKurikulumMateri($jenjang = '', $kategori = '', $onlyActive = false) {
        return $this->model->getKurikulumMateri($jenjang, $kategori, $onlyActive);
    }

    public function getMateriKategoriList() {
        return $this->model->getMateriKategoriList();
    }

    public function addMateriKategori($post) {
        if (!$this->hasPermission('kurikulum_materi')) {
            return ['success' => false, 'message' => 'Akses ditolak. Role Anda tidak memiliki izin mengelola materi kurikulum.'];
        }
        if (!$this->verifyCSRFToken($post['csrf_token'] ?? '')) {
            return ['success' => false, 'message' => 'Token keamanan tidak valid.'];
        }
        $nama = trim((string)($post['nama_kategori'] ?? ''));
        if ($nama === '') {
            return ['success' => false, 'message' => 'Nama kategori materi tidak boleh kosong.'];
        }
        if (strlen($nama) > 80) {
            $nama = substr($nama, 0, 80);
        }
        if ($this->model->addMateriKategori($nama)) {
            return [
                'success' => true,
                'nama_kategori' => $nama,
                'list' => $this->model->getMateriKategoriList(),
                'message' => "Kategori '{$nama}' berhasil ditambahkan.",
            ];
        }
        return ['success' => false, 'message' => 'Gagal menambahkan kategori materi.'];
    }

    public function saveKurikulumMateri($post) {
        if (!$this->hasPermission('kurikulum_materi')) {
            return ['success' => false, 'message' => 'Akses ditolak. Role Anda tidak memiliki izin mengelola materi kurikulum.'];
        }
        if (!$this->verifyCSRFToken($post['csrf_token'] ?? '')) {
            return ['success' => false, 'message' => 'Token keamanan tidak valid.'];
        }
        $id = isset($post['id']) ? (int)$post['id'] : 0;
        $nama = trim($post['nama_materi'] ?? '');
        $jumlahHalaman = isset($post['jumlah_halaman']) ? (int)$post['jumlah_halaman'] : 0;

        if ($nama === '') {
            return ['success' => false, 'message' => 'Nama materi / kitab hadits wajib diisi.'];
        }
        if ($jumlahHalaman < 1) {
            return ['success' => false, 'message' => 'Jumlah halaman minimal 1.'];
        }

        $kategori = trim((string)($post['kategori'] ?? 'hadist'));
        if ($kategori === '') $kategori = 'hadist';
        if (strlen($kategori) > 80) $kategori = substr($kategori, 0, 80);
        if (!in_array($kategori, ['hadist', 'alquran', 'materi_kelas', 'lainnya'], true)) {
            $this->model->addMateriKategori($kategori);
        }
        $jenjang = in_array($post['jenjang'] ?? '', PpgModel::validJenjangList(true), true)
            ? $post['jenjang']
            : 'semua';

        $data = [
            'kategori' => $kategori,
            'nama_materi' => $nama,
            'jenjang' => $jenjang,
            'jumlah_halaman' => $jumlahHalaman,
            'keterangan' => trim($post['keterangan'] ?? ''),
            'aktif' => isset($post['aktif']) ? 1 : 0,
        ];

        if ($this->model->saveKurikulumMateri($data, $id)) {
            return ['success' => true, 'message' => $id > 0 ? 'Materi kurikulum berhasil diperbarui.' : 'Materi kurikulum baru berhasil ditambahkan.'];
        }
        return ['success' => false, 'message' => 'Gagal menyimpan materi kurikulum.'];
    }

    public function deleteKurikulumMateri($id) {
        if (!$this->hasPermission('kurikulum_materi')) {
            return false;
        }
        return $this->model->deleteKurikulumMateri((int)$id);
    }

    public static function parseHalamanRanges($raw, $maxHal) {
        $maxHal = max(1, (int)$maxHal);
        $raw = trim((string)$raw);
        if ($raw === '') return [];
        $set = [];
        $parts = explode(',', $raw);
        foreach ($parts as $part) {
            $part = trim($part);
            if ($part === '') continue;
            if (strpos($part, '-') !== false) {
                $bounds = explode('-', $part, 2);
                $a = max(1, min($maxHal, (int)trim($bounds[0])));
                $b = max(1, min($maxHal, (int)trim($bounds[1])));
                if ($a > $b) { $tmp = $a; $a = $b; $b = $tmp; }
                for ($p = $a; $p <= $b; $p++) {
                    $set[$p] = true;
                }
            } else {
                $p = (int)$part;
                if ($p >= 1 && $p <= $maxHal) {
                    $set[$p] = true;
                }
            }
        }
        $pages = array_keys($set);
        sort($pages, SORT_NUMERIC);
        return $pages;
    }

    public static function compressHalamanRanges($pages) {
        if (empty($pages)) return '';
        $pages = array_values(array_unique(array_map('intval', $pages)));
        sort($pages, SORT_NUMERIC);
        $ranges = [];
        $start = $pages[0];
        $prev = $pages[0];
        for ($i = 1; $i < count($pages); $i++) {
            if ($pages[$i] === $prev + 1) {
                $prev = $pages[$i];
            } else {
                $ranges[] = ($start === $prev) ? (string)$start : ($start . '-' . $prev);
                $start = $pages[$i];
                $prev = $pages[$i];
            }
        }
        $ranges[] = ($start === $prev) ? (string)$start : ($start . '-' . $prev);
        return implode(',', $ranges);
    }

    public static function buildCapaianHalamanInfo($rawSelesai, $halamanDicapai, $maxHal) {
        $maxHal = max(1, (int)$maxHal);
        $rawSelesai = trim((string)$rawSelesai);
        if ($rawSelesai !== '') {
            $done = self::parseHalamanRanges($rawSelesai, $maxHal);
        } elseif ((int)$halamanDicapai > 0) {
            $lim = min($maxHal, max(0, (int)$halamanDicapai));
            $done = range(1, $lim);
        } else {
            $done = [];
        }
        $doneMap = array_fill_keys($done, true);
        $bolong = [];
        // Hitung halaman bolong yang tertinggal di bawah halaman tertinggi atau seluruh kitab jika ada yang terisi
        if (!empty($done) && count($done) < $maxHal) {
            $maxDone = max($done);
            for ($p = 1; $p <= $maxDone; $p++) {
                if (!isset($doneMap[$p])) {
                    $bolong[] = $p;
                }
            }
        }
        $missingAll = [];
        if (count($done) < $maxHal) {
            for ($p = 1; $p <= $maxHal; $p++) {
                if (!isset($doneMap[$p])) {
                    $missingAll[] = $p;
                }
            }
        }
        return [
            'done_count' => count($done),
            'done_ranges' => self::compressHalamanRanges($done),
            'bolong_count' => count($bolong),
            'bolong_text' => self::compressHalamanRanges($bolong),
            'missing_all_text' => self::compressHalamanRanges($missingAll),
        ];
    }

    public function getCapaianByMateri($materiId, $jenjangFilter = '', $jadwalId = 0) {
        return $this->model->getCapaianByMateri((int)$materiId, $jenjangFilter, (int)$jadwalId);
    }

    public function saveCapaianBatch($post) {
        if (!$this->verifyCSRFToken($post['csrf_token'] ?? '')) {
            return ['success' => false, 'message' => 'Token keamanan tidak valid.'];
        }
        $materiId = isset($post['materi_id']) ? (int)$post['materi_id'] : 0;
        $jadwalId = isset($post['filter_jadwal_id']) ? (int)$post['filter_jadwal_id'] : 0;
        $materi = $this->model->getKurikulumMateriById($materiId);
        if (!$materi) {
            return ['success' => false, 'message' => 'Materi kurikulum tidak ditemukan.'];
        }

        $allowedPesertaIds = null;
        if (!$this->hasPermission('kurikulum_capaian')) {
            return ['success' => false, 'message' => 'Akses ditolak. Role Anda tidak memiliki izin input capaian materi.'];
        }
        if ($this->isScopedToOwnClasses()) {
            $myKelas = $this->getJadwalForCurrentUser();
            $myKelasIds = array_map(function($k) { return (int)$k['id']; }, $myKelas);
            if ($jadwalId <= 0 || !in_array($jadwalId, $myKelasIds, true)) {
                return ['success' => false, 'message' => 'Akses ditolak. Kelas ini tidak di-mapping untuk akun pengajar Anda.'];
            }
            $mappedMateriIds = $this->model->getKelasMateriIds($jadwalId);
            if (!in_array($materiId, $mappedMateriIds, true)) {
                return ['success' => false, 'message' => 'Akses ditolak. Materi ini tidak di-mapping untuk kelas Anda.'];
            }
            $allowedPesertaIds = $this->model->getKelasAnggotaIds($jadwalId);
        }

        $maxHal = max(1, (int)$materi['jumlah_halaman']);
        $halamanMap = $post['halaman_dicapai'] ?? [];
        $halamanSelesaiMap = $post['halaman_selesai'] ?? [];
        $modeGridMap = $post['halaman_mode_grid'] ?? [];
        $catatanMap = $post['catatan_capaian'] ?? [];

        if (empty($halamanMap) || !is_array($halamanMap)) {
            return ['success' => false, 'message' => 'Tidak ada data capaian santri untuk disimpan.'];
        }

        $records = [];
        foreach ($halamanMap as $pesertaId => $hal) {
            $pidInt = (int)$pesertaId;
            if ($allowedPesertaIds !== null && !in_array($pidInt, $allowedPesertaIds, true)) {
                continue;
            }
            $isGrid = !empty($modeGridMap[$pesertaId]);
            $rawSelesai = trim((string)($halamanSelesaiMap[$pesertaId] ?? ''));
            if ($isGrid || $rawSelesai !== '') {
                $pages = self::parseHalamanRanges($rawSelesai, $maxHal);
                $halInt = count($pages);
                $compressed = self::compressHalamanRanges($pages);
            } else {
                $halInt = max(0, min($maxHal, (int)$hal));
                $compressed = $halInt > 0 ? ('1' . ($halInt > 1 ? '-' . $halInt : '')) : '';
            }
            $records[] = [
                'peserta_id' => $pidInt,
                'halaman_dicapai' => $halInt,
                'halaman_selesai' => $compressed,
                'catatan' => trim($catatanMap[$pesertaId] ?? ''),
            ];
        }

        $user = $this->currentUser();
        $updatedBy = $user['username'] ?? 'ppg_admin';
        $saved = $this->model->saveCapaianBatch($materiId, $records, $updatedBy);
        if ($saved !== false) {
            return ['success' => true, 'message' => "Ketercapaian materi '{$materi['nama_materi']}' berhasil disimpan ({$saved} santri)."];
        }
        return ['success' => false, 'message' => 'Gagal menyimpan ketercapaian materi.'];
    }

    public function getRekapKetercapaianPeserta($jenjang = '') {
        return $this->model->getRekapKetercapaianPeserta($jenjang);
    }

    public function getAbsensiMingguan($mingguMulai, $jadwalId) {
        return $this->model->getAbsensiMingguan($mingguMulai, (int)$jadwalId);
    }

    public function saveAbsensiMingguan($post) {
        if (!$this->hasPermission('absensi_input')) {
            return ['success' => false, 'message' => 'Akses ditolak. Role Anda tidak memiliki izin input absensi.'];
        }
        if (!$this->verifyCSRFToken($post['csrf_token'] ?? '')) {
            return ['success' => false, 'message' => 'Token keamanan tidak valid.'];
        }

        $jadwalId = isset($post['jadwal_id']) ? (int)$post['jadwal_id'] : 0;
        if ($jadwalId <= 0) {
            return ['success' => false, 'message' => 'Pilih kelas terlebih dahulu.'];
        }

        $allowedPesertaIds = null;
        if ($this->isScopedToOwnClasses()) {
            $myKelas = $this->getJadwalForCurrentUser();
            $myKelasIds = array_map(function($k) { return (int)$k['id']; }, $myKelas);
            if (!in_array($jadwalId, $myKelasIds, true)) {
                return ['success' => false, 'message' => 'Akses ditolak. Kelas ini tidak di-mapping untuk Anda.'];
            }
            $allowedPesertaIds = $this->model->getKelasAnggotaIds($jadwalId);
        }

        $rawDate = trim((string)($post['minggu_mulai'] ?? date('Y-m-d')));
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $rawDate)) {
            $rawDate = date('Y-m-d');
        }
        // Normalisasi ke Senin–Minggu
        $dt = new DateTime($rawDate);
        $dow = (int)$dt->format('N'); // 1=Senin .. 7=Minggu
        if ($dow > 1) {
            $dt->modify('-' . ($dow - 1) . ' days');
        }
        $mingguMulai = $dt->format('Y-m-d');
        $dtEnd = clone $dt;
        $dtEnd->modify('+6 days');
        $mingguSelesai = $dtEnd->format('Y-m-d');

        $jumlahHari = isset($post['jumlah_hari']) ? max(1, min(7, (int)$post['jumlah_hari'])) : 1;
        $hadirMap = $post['jml_hadir'] ?? [];
        $izinMap = $post['jml_izin'] ?? [];
        $sakitMap = $post['jml_sakit'] ?? [];
        $jenjangMap = $post['peserta_jenjang'] ?? [];
        $catatanMap = $post['catatan_mingguan'] ?? [];

        if (empty($hadirMap) || !is_array($hadirMap)) {
            return ['success' => false, 'message' => 'Tidak ada data santri untuk disimpan.'];
        }

        $records = [];
        foreach ($hadirMap as $pid => $hVal) {
            $pidInt = (int)$pid;
            if ($allowedPesertaIds !== null && !in_array($pidInt, $allowedPesertaIds, true)) {
                continue;
            }
            $h = max(0, min($jumlahHari, (int)$hVal));
            $iz = max(0, min($jumlahHari - $h, (int)($izinMap[$pid] ?? 0)));
            $sk = max(0, min($jumlahHari - $h - $iz, (int)($sakitMap[$pid] ?? 0)));
            $al = max(0, $jumlahHari - $h - $iz - $sk);
            $records[] = [
                'peserta_id' => $pidInt,
                'jenjang' => (string)($jenjangMap[$pid] ?? ''),
                'jumlah_hari' => $jumlahHari,
                'jumlah_hadir' => $h,
                'jumlah_izin' => $iz,
                'jumlah_sakit' => $sk,
                'jumlah_alfa' => $al,
                'catatan' => trim((string)($catatanMap[$pid] ?? '')),
            ];
        }

        $user = $this->currentUser();
        $dicatatOleh = $user['username'] ?? 'pengajar';
        $saved = $this->model->saveAbsensiMingguanBatch($mingguMulai, $mingguSelesai, $jadwalId, $records, $dicatatOleh);
        if ($saved !== false) {
            return [
                'success' => true,
                'message' => "Rekap absensi mingguan ({$mingguMulai} s.d. {$mingguSelesai}, {$jumlahHari} hari) berhasil disimpan untuk {$saved} santri.",
            ];
        }
        return ['success' => false, 'message' => 'Gagal menyimpan rekap absensi mingguan.'];
    }

    public function getAbsensiTidakHadirByDate($tanggal = '', $statusFilter = '') {
        return $this->model->getAbsensiTidakHadirByDate($tanggal, $statusFilter);
    }

    public function getRekapKehadiranPerKelas($days = 30) {
        return $this->model->getRekapKehadiranPerKelas($days);
    }

    public function getJumlahSiswaPerJenjang() {
        $rows = $this->model->getJumlahSiswaPerJenjang();
        foreach ($rows as &$r) {
            $r['label'] = $r['jenjang'] === 'belum_diatur' ? 'Belum Diatur' : self::jenjangLabel($r['jenjang']);
        }
        unset($r);
        return $rows;
    }

    public function getAnalisisKehadiranBulanan($months = 6) {
        $m = in_array((int)$months, [6, 12], true) ? (int)$months : 6;
        return $this->model->getAnalisisKehadiranBulanan($m);
    }

    public function getEwsAbsensiMlData($days = 60) {
        return $this->model->getEwsAbsensiMlData($days);
    }

    public function retrainEwsMlModel($post) {
        if (!$this->hasPermission('dashboard') && !$this->hasPermission('bk_dashboard')) {
            return ['success' => false, 'message' => 'Akses ditolak.'];
        }
        if (!$this->verifyCSRFToken($post['csrf_token'] ?? '')) {
            return ['success' => false, 'message' => 'Token keamanan tidak valid.'];
        }
        $state = $this->model->trainEwsMlModel();
        $modeLbl = ($state['mode'] ?? '') === 'auto_learned' ? 'Auto-Learned' : 'Cold-Start (butuh ≥12 sampel)';
        return [
            'success' => true,
            'message' => "Model AWS Machine Learning selesai dilatih ulang ({$modeLbl} · {$state['sample_count']} sampel · Akurasi {$state['accuracy']}%).",
        ];
    }

    public function escalateEwsToBk($post) {
        if (!$this->hasPermission('dashboard') && !$this->hasPermission('bk_dashboard')) {
            return ['success' => false, 'message' => 'Akses ditolak.'];
        }
        if (!$this->verifyCSRFToken($post['csrf_token'] ?? '')) {
            return ['success' => false, 'message' => 'Token keamanan tidak valid.'];
        }
        $pesertaId = isset($post['peserta_id']) ? (int)$post['peserta_id'] : 0;
        $riskScore = isset($post['risk_score']) ? (int)$post['risk_score'] : 50;
        $alasan = trim((string)($post['alasan'] ?? 'Pola ketidakhadiran perlu perhatian khusus'));
        $solusi = trim((string)($post['rekomendasi_solusi'] ?? 'Konfirmasi kehadiran dengan santri / orang tua.'));
        if ($pesertaId <= 0) {
            return ['success' => false, 'message' => 'Data peserta tidak valid.'];
        }
        $user = $this->currentUser();
        $ok = $this->model->saveBkCatatan([
            'peserta_id' => $pesertaId,
            'tanggal' => date('Y-m-d'),
            'kategori' => 'kehadiran',
            'tingkat_prioritas' => $riskScore >= 65 ? 'tinggi' : 'sedang',
            'judul_masalah' => "[AWS Machine Learning] Tindak Lanjut Kehadiran (Risiko {$riskScore}%)",
            'deskripsi_masalah' => "Dikirim dari AWS (Alert Warning System) Machine Learning: {$alasan}.",
            'tindak_lanjut' => "Rekomendasi AWS Machine Learning: {$solusi}",
            'status' => 'baru',
            'dicatat_oleh' => $user['username'] ?? 'ews_ml',
        ], 0);
        return [
            'success' => (bool)$ok,
            'message' => $ok ? 'Peserta berhasil dikirim ke Dashboard BK.' : 'Gagal mengirim ke Dashboard BK.',
        ];
    }

    // ==================== SYSTEM UPDATE (GITHUB AUTO-UPDATE) ====================

    public function getLocalVersionInfo() {
        $verFile = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'ppg_version.json';
        $default = [
            'version' => '2.5.0',
            'release_name' => 'PPG Auliya',
            'release_date' => date('Y-m-d'),
            'changelog' => [],
        ];
        if (is_file($verFile)) {
            $parsed = json_decode((string)@file_get_contents($verFile), true);
            if (is_array($parsed)) {
                return array_merge($default, $parsed);
            }
        }
        return $default;
    }

    public function getUpdateConfig() {
        return [
            'repo' => $this->model->getSetting('update_github_repo', 'dianhr/auliya'),
            'branch' => $this->model->getSetting('update_github_branch', 'main'),
            'token' => $this->model->getSetting('update_github_token', ''),
            'last_commit' => $this->model->getSetting('update_last_commit', ''),
            'last_updated_at' => $this->model->getSetting('update_last_at', ''),
            'last_check_json' => $this->model->getSetting('update_last_check', ''),
        ];
    }

    public function saveUpdateConfig($post) {
        if (!$this->isAdminPpg()) {
            return ['success' => false, 'message' => 'Hanya Admin PPG yang dapat mengatur update sistem.'];
        }
        if (!$this->verifyCSRFToken($post['csrf_token'] ?? '')) {
            return ['success' => false, 'message' => 'Token keamanan tidak valid.'];
        }
        $repo = trim((string)($post['github_repo'] ?? ''));
        $repo = preg_replace('#^https?://github\.com/#i', '', $repo);
        $repo = preg_replace('#\.git$#i', '', trim($repo, '/'));
        $branch = trim((string)($post['github_branch'] ?? 'main'));
        if ($branch === '') $branch = 'main';
        if ($repo !== '' && !preg_match('/^[a-zA-Z0-9._-]+\/[a-zA-Z0-9._-]+$/', $repo)) {
            return ['success' => false, 'message' => 'Format repository tidak valid. Gunakan format: username/nama-repo'];
        }
        $this->model->saveSetting('update_github_repo', $repo);
        $this->model->saveSetting('update_github_branch', $branch);
        if (isset($post['github_token'])) {
            $tok = trim((string)$post['github_token']);
            if ($tok !== '********') {
                $this->model->saveSetting('update_github_token', $tok);
            }
        }
        return ['success' => true, 'message' => 'Pengaturan repository update berhasil disimpan.'];
    }

    private function githubApiRequest($url, $token = '', $binary = false) {
        if (!function_exists('curl_init')) {
            return ['ok' => false, 'error' => 'Ekstensi cURL PHP tidak aktif di server ini.'];
        }
        $ch = curl_init($url);
        $headers = [
            'User-Agent: PPG-Auliya-Updater/2.5',
            $binary ? 'Accept: application/vnd.github+json' : 'Accept: application/vnd.github+json',
        ];
        if ($token !== '') {
            $headers[] = 'Authorization: Bearer ' . $token;
        }
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS => 5,
            CURLOPT_TIMEOUT => $binary ? 90 : 20,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_SSL_VERIFYPEER => true,
        ]);
        $body = curl_exec($ch);
        $err = curl_error($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($body === false) {
            return ['ok' => false, 'error' => 'Gagal terhubung ke GitHub: ' . $err];
        }
        if ($code < 200 || $code >= 300) {
            $msg = "HTTP {$code}";
            $j = json_decode($body, true);
            if (is_array($j) && !empty($j['message'])) {
                $msg .= ' — ' . $j['message'];
            }
            return ['ok' => false, 'error' => 'GitHub menolak permintaan (' . $msg . '). Periksa nama repo, branch, atau token.'];
        }
        return ['ok' => true, 'body' => $body];
    }

    public function checkSystemUpdate($post) {
        if (!$this->isAdminPpg()) {
            return ['success' => false, 'message' => 'Hanya Admin PPG yang dapat mengecek update.'];
        }
        if (!$this->verifyCSRFToken($post['csrf_token'] ?? '')) {
            return ['success' => false, 'message' => 'Token keamanan tidak valid.'];
        }
        $cfg = $this->getUpdateConfig();
        if (empty($cfg['repo'])) {
            return ['success' => false, 'message' => 'Atur Repository GitHub terlebih dahulu (format: owner/repo).'];
        }
        $url = 'https://api.github.com/repos/' . $cfg['repo'] . '/commits/' . rawurlencode($cfg['branch']);
        $res = $this->githubApiRequest($url, $cfg['token'], false);
        if (!$res['ok']) {
            return ['success' => false, 'message' => $res['error']];
        }
        $commit = json_decode($res['body'], true);
        if (!is_array($commit) || empty($commit['sha'])) {
            return ['success' => false, 'message' => 'Respon GitHub tidak valid.'];
        }

        // Coba baca ppg_version.json remote (opsional)
        $remoteVer = '';
        $verUrl = 'https://raw.githubusercontent.com/' . $cfg['repo'] . '/' . rawurlencode($cfg['branch']) . '/ppg_version.json';
        $verRes = $this->githubApiRequest($verUrl, $cfg['token'], false);
        if ($verRes['ok']) {
            $vj = json_decode($verRes['body'], true);
            if (is_array($vj) && !empty($vj['version'])) {
                $remoteVer = (string)$vj['version'];
            }
        }

        $info = [
            'checked_at' => date('Y-m-d H:i:s'),
            'sha' => (string)$commit['sha'],
            'short_sha' => substr((string)$commit['sha'], 0, 7),
            'message' => trim((string)($commit['commit']['message'] ?? '-')),
            'author' => trim((string)($commit['commit']['author']['name'] ?? '-')),
            'date' => (string)($commit['commit']['author']['date'] ?? ''),
            'remote_version' => $remoteVer,
        ];
        $this->model->saveSetting('update_last_check', json_encode($info, JSON_UNESCAPED_UNICODE));

        $isNew = ($cfg['last_commit'] === '' || $cfg['last_commit'] !== $info['sha']);
        return [
            'success' => true,
            'message' => $isNew
                ? "Tersedia update baru ({$info['short_sha']})" . ($remoteVer !== '' ? " · v{$remoteVer}" : '') . '.'
                : "Aplikasi sudah menggunakan commit terbaru ({$info['short_sha']}).",
        ];
    }

    public function applySystemUpdate($post) {
        if (!$this->isAdminPpg()) {
            return ['success' => false, 'message' => 'Hanya Admin PPG yang dapat menarik update.'];
        }
        if (!$this->verifyCSRFToken($post['csrf_token'] ?? '')) {
            return ['success' => false, 'message' => 'Token keamanan tidak valid.'];
        }
        if (!class_exists('ZipArchive')) {
            return ['success' => false, 'message' => 'Ekstensi ZipArchive PHP belum aktif di server ini.'];
        }
        $cfg = $this->getUpdateConfig();
        if (empty($cfg['repo'])) {
            return ['success' => false, 'message' => 'Atur Repository GitHub terlebih dahulu.'];
        }

        // Ambil SHA commit terbaru dulu
        $chk = $this->checkSystemUpdate($post);
        if (!$chk['success']) {
            return $chk;
        }
        $lastCheck = json_decode($this->model->getSetting('update_last_check', '{}'), true) ?: [];
        $latestSha = $lastCheck['sha'] ?? '';

        // Unduh arsip ZIP branch dari GitHub
        $zipUrl = 'https://api.github.com/repos/' . $cfg['repo'] . '/zipball/' . rawurlencode($cfg['branch']);
        $dl = $this->githubApiRequest($zipUrl, $cfg['token'], true);
        if (!$dl['ok']) {
            return ['success' => false, 'message' => $dl['error']];
        }

        $tmpZip = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'ppg_update_' . bin2hex(random_bytes(5)) . '.zip';
        if (@file_put_contents($tmpZip, $dl['body']) === false) {
            return ['success' => false, 'message' => 'Gagal menulis file arsip sementara di server.'];
        }

        $zip = new ZipArchive();
        if ($zip->open($tmpZip) !== true) {
            @unlink($tmpZip);
            return ['success' => false, 'message' => 'File arsip update dari GitHub korup atau gagal dibuka.'];
        }

        $rootDir = realpath(dirname(__DIR__));
        // File & folder yang DILINDUNGI (tidak pernah ditimpa saat auto-update)
        $protectedPrefixes = ['uploads/', '.git/', '.env'];
        $protectedExact = ['config/database.php', '.htaccess', 'config/.htaccess', 'uploads/.htaccess'];

        $updatedFiles = 0;
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $entryName = $zip->getNameIndex($i);
            if ($entryName === false) continue;
            // Strip top-level GitHub folder prefix (owner-repo-sha/)
            $slashPos = strpos($entryName, '/');
            if ($slashPos === false) continue;
            $relPath = substr($entryName, $slashPos + 1);
            $relPath = ltrim(str_replace('\\', '/', $relPath), '/');
            if ($relPath === '' || substr($relPath, -1) === '/') continue;
            // Anti zip-slip
            if (strpos($relPath, '..') !== false) continue;

            // Cek daftar dilindungi
            $isProtected = in_array(strtolower($relPath), $protectedExact, true);
            foreach ($protectedPrefixes as $pref) {
                if (stripos($relPath, $pref) === 0) {
                    $isProtected = true;
                    break;
                }
            }
            if ($isProtected) continue;

            $destPath = $rootDir . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relPath);
            $destDir = dirname($destPath);
            if (!is_dir($destDir)) {
                @mkdir($destDir, 0755, true);
            }
            $content = $zip->getFromIndex($i);
            if ($content !== false && @file_put_contents($destPath, $content) !== false) {
                $updatedFiles++;
            }
        }
        $zip->close();
        @unlink($tmpZip);

        // Jalankan migrasi tabel PPG otomatis setelah file diperbarui
        $this->model->ensurePpgTables(true);
        if ($latestSha !== '') {
            $this->model->saveSetting('update_last_commit', $latestSha);
        }
        $this->model->saveSetting('update_last_at', date('Y-m-d H:i:s'));

        return [
            'success' => true,
            'message' => "Update berhasil diterapkan! {$updatedFiles} file diperbarui & struktur database disinkronkan (config/database.php & uploads/ tetap aman).",
        ];
    }

    public function syncSystemDatabase($post) {
        if (!$this->isAdminPpg()) {
            return ['success' => false, 'message' => 'Hanya Admin PPG yang dapat menjalankan sinkronisasi database.'];
        }
        if (!$this->verifyCSRFToken($post['csrf_token'] ?? '')) {
            return ['success' => false, 'message' => 'Token keamanan tidak valid.'];
        }
        $this->model->ensurePpgTables(true);
        return ['success' => true, 'message' => 'Sinkronisasi & migrasi seluruh tabel PPG berhasil dijalankan.'];
    }

    // ==================== TEMPLATE PESAN WHATSAPP BK ====================

    public static function defaultWaTemplates() {
        return [
            'wa_tpl_harian' => "Assalamu'alaikum warahmatullahi wabarakatuh.\n\nBapak/Ibu {nama_ortu}, wali dari ananda *{nama_santri}* (Kelas {kelas}).\nMenginformasikan bahwa pada *{tanggal}*, ananda tercatat berstatus *{status}* pada kegiatan Pengajian PPG Pondok Pesantren Pendidikan Remaja Auliya.{catatan}\n\n{saran}\n\nAlhamdulillah Jazakallahu khoiro atas perhatian dan kerja samanya.\nWassalamu'alaikum warahmatullahi wabarakatuh.\nTim BP/BK — Pengajian PPG Pondok Pesantren Auliya",
            'wa_tpl_berulang' => "Assalamu'alaikum warahmatullahi wabarakatuh.\n\nBapak/Ibu {nama_ortu}, wali dari ananda *{nama_santri}* (Kelas {kelas}), semoga Bapak/Ibu beserta keluarga senantiasa dalam keadaan sehat wal afiat dan dalam lindungan Allah SWT.\n\nKami dari Tim BP/BK Pengajian PPG Pondok Pesantren Pendidikan Remaja Auliya bermaksud menyapa sekaligus mengonfirmasi bahwa dalam beberapa pertemuan terakhir (total {alfa}x alfa, kehadiran {persen_hadir}%), ananda belum dapat mengikuti kegiatan pengajian di kelas.\n\nMohon kiranya Bapak/Ibu berkenan menginformasikan apakah ada kendala kesehatan, jadwal sekolah/aktivitas, atau hal lain yang sedang dialami ananda, agar kami bersama pengajar kelas dapat membantu pendampingan serta menyusulkan materi yang tertinggal.\n\nAlhamdulillah Jazakallahu khoiro atas perhatian, doa, dan kerja sama Bapak/Ibu.\nWassalamu'alaikum warahmatullahi wabarakatuh.\nTim BP/BK — Pengajian PPG Pondok Pesantren Auliya",
            'wa_tpl_masalah' => "Assalamu'alaikum warahmatullahi wabarakatuh.\n\nBapak/Ibu {nama_ortu}, wali dari ananda *{nama_santri}*, kami dari Tim BP/BK Pengajian PPG Pondok Pesantren Pendidikan Remaja Auliya ingin berkoordinasi terkait: *{judul_masalah}*.\n\nAlhamdulillah Jazakallahu khoiro atas perhatian, doa, dan kerja sama Bapak/Ibu.\nWassalamu'alaikum warahmatullahi wabarakatuh.\nTim BP/BK — Pengajian PPG Pondok Pesantren Auliya",
        ];
    }

    public function getWaTemplates() {
        $defaults = self::defaultWaTemplates();
        $out = [];
        foreach ($defaults as $k => $defVal) {
            $out[$k] = $this->model->getSetting($k, $defVal);
        }
        return $out;
    }

    public function renderWaTemplate($tplKey, $vars = []) {
        $tpls = $this->getWaTemplates();
        $text = $tpls[$tplKey] ?? '';
        foreach ($vars as $k => $v) {
            $text = str_replace('{' . $k . '}', (string)$v, $text);
        }
        return $text;
    }

    public function saveWaTemplates($post) {
        if (!$this->hasPermission('bk_dashboard')) {
            return ['success' => false, 'message' => 'Akses ditolak.'];
        }
        if (!$this->verifyCSRFToken($post['csrf_token'] ?? '')) {
            return ['success' => false, 'message' => 'Token keamanan tidak valid.'];
        }
        $defaults = self::defaultWaTemplates();
        $isReset = !empty($post['reset_wa_templates']);
        foreach ($defaults as $k => $defVal) {
            $val = $isReset ? $defVal : trim((string)($post[$k] ?? ''));
            if ($val === '') $val = $defVal;
            $this->model->saveSetting($k, $val);
        }
        return [
            'success' => true,
            'message' => $isReset ? 'Template pesan WhatsApp dikembalikan ke default.' : 'Template pesan WhatsApp BK berhasil disimpan.',
        ];
    }

    // ==================== BK (BIMBINGAN KONSELING) ====================

    public function getBkStats($bulan = '') {
        return $this->model->getBkStats($bulan);
    }

    public function getBkCatatan($status = '', $prioritas = '', $kategori = '', $jenjang = '') {
        return $this->model->getBkCatatan($status, $prioritas, $kategori, $jenjang);
    }

    public function getBkKehadiranPerhatian($bulan = '', $jenjang = '', $minAlfa = 1, $maxPersenHadir = 75) {
        return $this->model->getBkKehadiranPerhatian($bulan, $jenjang, $minAlfa, $maxPersenHadir);
    }

    public function saveBkCatatan($post) {
        if (!$this->hasPermission('bk_dashboard')) {
            return ['success' => false, 'message' => 'Akses ditolak. Role Anda tidak memiliki izin Dashboard BK.'];
        }
        if (!$this->verifyCSRFToken($post['csrf_token'] ?? '')) {
            return ['success' => false, 'message' => 'Token keamanan tidak valid.'];
        }

        $id = isset($post['id']) ? (int)$post['id'] : 0;
        $pesertaId = isset($post['peserta_id']) ? (int)$post['peserta_id'] : 0;
        $tanggal = trim($post['tanggal'] ?? date('Y-m-d'));
        $judul = trim($post['judul_masalah'] ?? '');
        $deskripsi = trim($post['deskripsi_masalah'] ?? '');

        if ($pesertaId <= 0 || $judul === '' || $deskripsi === '') {
            return ['success' => false, 'message' => 'Santri, judul masalah, dan uraian masalah wajib diisi.'];
        }
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal)) {
            $tanggal = date('Y-m-d');
        }

        $kategori = in_array($post['kategori'] ?? '', ['kehadiran', 'sikap_akhlak', 'belajar_materi', 'keluarga', 'sosial', 'lainnya'], true)
            ? $post['kategori']
            : 'kehadiran';
        $prioritas = in_array($post['tingkat_prioritas'] ?? '', ['rendah', 'sedang', 'tinggi'], true)
            ? $post['tingkat_prioritas']
            : 'sedang';
        $status = in_array($post['status'] ?? '', ['baru', 'dipantau', 'selesai'], true)
            ? $post['status']
            : 'baru';

        $user = $this->currentUser();
        $data = [
            'peserta_id' => $pesertaId,
            'tanggal' => $tanggal,
            'kategori' => $kategori,
            'tingkat_prioritas' => $prioritas,
            'judul_masalah' => $judul,
            'deskripsi_masalah' => $deskripsi,
            'tindak_lanjut' => trim($post['tindak_lanjut'] ?? ''),
            'status' => $status,
            'dicatat_oleh' => $user['username'] ?? 'bk',
        ];

        if ($this->model->saveBkCatatan($data, $id)) {
            return ['success' => true, 'message' => $id > 0 ? 'Catatan BK berhasil diperbarui.' : 'Catatan masalah BK berhasil ditambahkan.'];
        }
        return ['success' => false, 'message' => 'Gagal menyimpan catatan BK.'];
    }

    public function replyBkToPengajar($post) {
        if (!$this->hasPermission('bk_dashboard')) {
            return ['success' => false, 'message' => 'Akses ditolak.'];
        }
        if (!$this->verifyCSRFToken($post['csrf_token'] ?? '')) {
            return ['success' => false, 'message' => 'Token keamanan tidak valid.'];
        }
        $id = isset($post['id']) ? (int)$post['id'] : 0;
        $balasan = trim((string)($post['balasan_pengajar'] ?? ''));
        $status = trim((string)($post['status'] ?? ''));
        if ($id <= 0 || $balasan === '') {
            return ['success' => false, 'message' => 'Isi balasan untuk pengajar tidak boleh kosong.'];
        }
        $user = $this->currentUser();
        $oleh = $user['nama_lengkap'] ?? ($user['username'] ?? 'BK');
        if ($this->model->saveBkReplyToPengajar($id, $balasan, $oleh, $status)) {
            return ['success' => true, 'message' => 'Balasan BK berhasil dikirim ke dashboard pengajar kelas siswa tersebut.'];
        }
        return ['success' => false, 'message' => 'Gagal mengirim balasan ke pengajar.'];
    }

    public function getBkBalasanUntukPengajar() {
        $user = $this->currentUser();
        $uname = $user['username'] ?? '';
        if ($this->isScopedToOwnClasses()) {
            $pid = $this->currentPengajarId();
            if ($pid <= 0 && $uname === '') {
                return [];
            }
            return $this->model->getBkBalasanUntukPengajar($pid, $uname);
        }
        return $this->model->getBkBalasanUntukPengajar(0, '');
    }

    public function deleteBkCatatan($id) {
        if (!$this->hasPermission('bk_dashboard')) {
            return false;
        }
        return $this->model->deleteBkCatatan((int)$id);
    }

    public function getPesertaForBkLapor() {
        if ($this->isScopedToOwnClasses()) {
            $pid = $this->currentPengajarId();
            if ($pid <= 0) {
                return [];
            }
            return $this->model->getPesertaByPengajar($pid);
        }
        return $this->model->getPeserta('', 'aktif', '');
    }

    public function getBkLaporanSaya() {
        $user = $this->currentUser();
        $uname = $user['username'] ?? '';
        if ($uname === '') {
            return [];
        }
        return $this->model->getBkCatatanByPelapor($uname);
    }

    public function saveBkLaporanPengajar($post) {
        if (!$this->hasPermission('bk_lapor') && !$this->hasPermission('bk_dashboard')) {
            return ['success' => false, 'message' => 'Akses ditolak. Role Anda tidak memiliki izin melapor masalah ke BK.'];
        }
        if (!$this->verifyCSRFToken($post['csrf_token'] ?? '')) {
            return ['success' => false, 'message' => 'Token keamanan tidak valid.'];
        }

        $pesertaId = isset($post['peserta_id']) ? (int)$post['peserta_id'] : 0;
        $tanggal = trim($post['tanggal'] ?? date('Y-m-d'));
        $judul = trim($post['judul_masalah'] ?? '');
        $deskripsi = trim($post['deskripsi_masalah'] ?? '');

        if ($pesertaId <= 0 || $judul === '' || $deskripsi === '') {
            return ['success' => false, 'message' => 'Santri, judul masalah, dan uraian masalah wajib diisi.'];
        }
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal)) {
            $tanggal = date('Y-m-d');
        }

        if ($this->isScopedToOwnClasses()) {
            $allowedPeserta = $this->getPesertaForBkLapor();
            $allowedIds = array_map(function($p) { return (int)$p['id']; }, $allowedPeserta);
            if (!in_array($pesertaId, $allowedIds, true)) {
                return ['success' => false, 'message' => 'Akses ditolak. Santri tersebut bukan anggota kelas yang di-mapping untuk Anda.'];
            }
        }

        $kategori = in_array($post['kategori'] ?? '', ['kehadiran', 'sikap_akhlak', 'belajar_materi', 'keluarga', 'sosial', 'lainnya'], true)
            ? $post['kategori']
            : 'sikap_akhlak';
        $prioritas = in_array($post['tingkat_prioritas'] ?? '', ['rendah', 'sedang', 'tinggi'], true)
            ? $post['tingkat_prioritas']
            : 'sedang';

        $user = $this->currentUser();
        $data = [
            'peserta_id' => $pesertaId,
            'tanggal' => $tanggal,
            'kategori' => $kategori,
            'tingkat_prioritas' => $prioritas,
            'judul_masalah' => $judul,
            'deskripsi_masalah' => $deskripsi,
            'tindak_lanjut' => '',
            'status' => 'baru',
            'dicatat_oleh' => $user['username'] ?? 'pengajar',
        ];

        if ($this->model->saveBkCatatan($data, 0)) {
            return ['success' => true, 'message' => 'Laporan masalah santri berhasil dikirim ke Dashboard BK.'];
        }
        return ['success' => false, 'message' => 'Gagal mengirim laporan masalah.'];
    }

    // ==================== ROLES DINAMIS ====================

    public function getRoles() {
        return $this->model->getRoles();
    }

    public function saveRole($post) {
        if (!$this->hasPermission('users')) {
            return ['success' => false, 'message' => 'Akses ditolak. Role Anda tidak memiliki izin mengelola role.'];
        }
        if (!$this->verifyCSRFToken($post['csrf_token'] ?? '')) {
            return ['success' => false, 'message' => 'Token keamanan tidak valid.'];
        }

        $id = isset($post['id']) ? (int)$post['id'] : 0;
        $namaRole = trim($post['nama_role'] ?? '');
        $deskripsi = trim($post['deskripsi'] ?? '');
        $scopeKelas = isset($post['scope_kelas_saja']) ? 1 : 0;
        $rawPerms = isset($post['permissions']) && is_array($post['permissions']) ? $post['permissions'] : [];
        $validKeys = array_keys(self::availablePermissions());
        $perms = array_values(array_intersect($rawPerms, $validKeys));

        if ($namaRole === '') {
            return ['success' => false, 'message' => 'Nama role wajib diisi.'];
        }

        if ($id > 0) {
            $existing = $this->model->getRoleById($id);
            if (!$existing) {
                return ['success' => false, 'message' => 'Role tidak ditemukan.'];
            }
            if ($existing['kode_role'] === 'admin_ppg') {
                $perms = $validKeys;
                $scopeKelas = 0;
            } elseif (empty($perms)) {
                return ['success' => false, 'message' => 'Pilih minimal 1 hak akses untuk role ini.'];
            }
            $data = [
                'nama_role' => $namaRole,
                'deskripsi' => $deskripsi,
                'permissions' => $perms,
                'scope_kelas_saja' => $scopeKelas,
            ];
            if ($this->model->saveRole($data, $id)) {
                return ['success' => true, 'message' => "Role '{$namaRole}' berhasil diperbarui."];
            }
            return ['success' => false, 'message' => 'Gagal memperbarui role.'];
        }

        if (empty($perms)) {
            return ['success' => false, 'message' => 'Pilih minimal 1 hak akses untuk role ini.'];
        }

        $kodeRaw = trim($post['kode_role'] ?? '');
        if ($kodeRaw === '') {
            $kodeRaw = $namaRole;
        }
        $kodeRole = strtolower(preg_replace('/[^a-zA-Z0-9]+/', '_', $kodeRaw));
        $kodeRole = trim($kodeRole, '_');
        if ($kodeRole === '' || strlen($kodeRole) < 2) {
            return ['success' => false, 'message' => 'Kode role tidak valid (minimal 2 karakter huruf/angka).'];
        }
        if ($this->model->roleKodeExists($kodeRole, 0)) {
            return ['success' => false, 'message' => "Kode role '{$kodeRole}' sudah digunakan. Gunakan nama/kode lain."];
        }

        $data = [
            'kode_role' => $kodeRole,
            'nama_role' => $namaRole,
            'deskripsi' => $deskripsi,
            'permissions' => $perms,
            'scope_kelas_saja' => $scopeKelas,
        ];
        if ($this->model->saveRole($data, 0)) {
            return ['success' => true, 'message' => "Role baru '{$namaRole}' berhasil ditambahkan."];
        }
        return ['success' => false, 'message' => 'Gagal menambahkan role baru.'];
    }

    public function deleteRole($id) {
        if (!$this->hasPermission('users')) {
            return ['success' => false, 'message' => 'Akses ditolak.'];
        }
        $role = $this->model->getRoleById((int)$id);
        if (!$role) {
            return ['success' => false, 'message' => 'Role tidak ditemukan.'];
        }
        if (!empty($role['is_system'])) {
            return ['success' => false, 'message' => 'Role bawaan sistem tidak dapat dihapus.'];
        }
        if ($this->model->countUsersByRole($role['kode_role']) > 0) {
            return ['success' => false, 'message' => "Role '{$role['nama_role']}' masih digunakan oleh akun pengguna. Ubah role akun tersebut terlebih dahulu."];
        }
        if ($this->model->deleteRole((int)$id)) {
            return ['success' => true, 'message' => "Role '{$role['nama_role']}' berhasil dihapus."];
        }
        return ['success' => false, 'message' => 'Gagal menghapus role.'];
    }

    // ==================== USERS PPG ====================

    public function getUsers() {
        return $this->model->getUsers();
    }

    public function saveUser($post) {
        if (!$this->hasPermission('users')) {
            return ['success' => false, 'message' => 'Akses ditolak. Role Anda tidak memiliki izin mengelola akun & role.'];
        }
        if (!$this->verifyCSRFToken($post['csrf_token'] ?? '')) {
            return ['success' => false, 'message' => 'Token keamanan tidak valid.'];
        }
        $id = isset($post['id']) ? (int)$post['id'] : 0;
        $username = trim($post['username'] ?? '');
        $nama = trim($post['nama_lengkap'] ?? '');
        $roleKode = trim($post['role'] ?? 'pengajar');
        $roleRow = $this->model->getRoleByKode($roleKode);
        if (!$roleRow) {
            return ['success' => false, 'message' => 'Role yang dipilih tidak valid.'];
        }
        $isPengajarRole = ($roleKode === 'pengajar') || !empty($roleRow['scope_kelas_saja']);
        $existingUser = $id > 0 ? $this->model->getUserById($id) : null;
        $pengajarId = null;
        if ($isPengajarRole) {
            if (!empty($post['pengajar_id'])) {
                $pengajarId = (int)$post['pengajar_id'];
            } elseif ($existingUser && !empty($existingUser['pengajar_id'])) {
                $pengajarId = (int)$existingUser['pengajar_id'];
            }
        }
        $jabatan = trim($post['jabatan'] ?? $roleRow['nama_role']);
        $password = $post['password'] ?? '';

        if ($username === '' || $nama === '') {
            return ['success' => false, 'message' => 'Username dan nama lengkap wajib diisi.'];
        }
        if ($id === 0 && strlen($password) < 6) {
            return ['success' => false, 'message' => 'Password untuk akun baru minimal 6 karakter.'];
        }
        if ($id > 0 && $password !== '' && strlen($password) < 6) {
            return ['success' => false, 'message' => 'Password baru minimal 6 karakter.'];
        }
        if ($this->model->usernameExists($username, $id)) {
            return ['success' => false, 'message' => 'Username sudah digunakan oleh pengguna PPG lain.'];
        }
        if ($id > 0 && $roleKode !== 'admin_ppg' && $this->model->countAdmins($id) === 0) {
            return ['success' => false, 'message' => 'Minimal harus ada 1 akun dengan role Admin PPG.'];
        }

        $data = [
            'username' => $username,
            'nama_lengkap' => $nama,
            'role' => $roleKode,
            'pengajar_id' => $pengajarId,
            'auto_sync_pengajar' => $isPengajarRole,
            'jabatan' => $jabatan,
            'password' => $password,
        ];

        if ($this->model->saveUser($data, $id)) {
            $current = $this->currentUser();
            if ($current && (int)$current['id'] === $id) {
                $_SESSION['ppg_user']['username'] = $username;
                $_SESSION['ppg_user']['nama_lengkap'] = $nama;
                $_SESSION['ppg_user']['role'] = $roleKode;
                $_SESSION['ppg_user']['pengajar_id'] = $pengajarId;
                $_SESSION['ppg_user']['jabatan'] = $jabatan;
            }
            return ['success' => true, 'message' => $id > 0 ? 'Akun & role PPG berhasil diperbarui.' : 'Akun pengguna PPG baru berhasil ditambahkan.'];
        }
        return ['success' => false, 'message' => 'Gagal menyimpan akun pengguna PPG.'];
    }

    public function deleteUser($id) {
        if (!$this->hasPermission('users')) {
            return ['success' => false, 'message' => 'Akses ditolak.'];
        }
        $current = $this->currentUser();
        if ($current && (int)$current['id'] === (int)$id) {
            return ['success' => false, 'message' => 'Tidak dapat menghapus akun yang sedang digunakan untuk login.'];
        }
        if ($this->model->countAdmins((int)$id) === 0) {
            return ['success' => false, 'message' => 'Tidak dapat menghapus satu-satunya akun Admin PPG.'];
        }
        if ($this->model->deleteUser((int)$id)) {
            return ['success' => true, 'message' => 'Akun pengguna PPG berhasil dihapus.'];
        }
        return ['success' => false, 'message' => 'Gagal menghapus akun pengguna PPG.'];
    }
}
?>
