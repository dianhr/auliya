<?php
class PpgModel {
    const SCHEMA_VERSION = '2027-01-01-v3';
    private $conn;

    public function __construct($db) {
        $this->conn = $db;
    }

    public function ensurePpgTables($force = false) {
        $cacheFile = rtrim(sys_get_temp_dir(), '/\\') . DIRECTORY_SEPARATOR . 'ppg_schema_' . md5(__FILE__) . '.ver';
        if (!$force) {
            if (isset($_SESSION['ppg_schema_ver']) && $_SESSION['ppg_schema_ver'] === self::SCHEMA_VERSION) {
                return true;
            }
            if (@is_file($cacheFile) && trim((string)@file_get_contents($cacheFile)) === self::SCHEMA_VERSION) {
                if (session_status() === PHP_SESSION_ACTIVE) {
                    $_SESSION['ppg_schema_ver'] = self::SCHEMA_VERSION;
                }
                return true;
            }
        }
        $sqlRoles = "CREATE TABLE IF NOT EXISTS `ppg_roles` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `kode_role` VARCHAR(50) NOT NULL UNIQUE,
            `nama_role` VARCHAR(100) NOT NULL,
            `deskripsi` VARCHAR(255) NULL,
            `permissions` TEXT NOT NULL,
            `scope_kelas_saja` TINYINT(1) NOT NULL DEFAULT 0,
            `is_system` TINYINT(1) NOT NULL DEFAULT 0,
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
        if (!$this->conn->query($sqlRoles)) {
            throw new Exception("Gagal membuat tabel ppg_roles: " . $this->conn->error);
        }

        $allPerms = json_encode([
            'dashboard', 'peserta', 'pengajar', 'jadwal', 'mapping',
            'kurikulum_materi', 'kurikulum_capaian', 'kurikulum_rekap',
            'absensi_input', 'absensi_rekap', 'bk_dashboard', 'bk_lapor', 'users'
        ]);

        // Pastikan role bawaan admin_ppg selalu ada dan memiliki semua permission terbaru
        $checkAdminRole = $this->conn->query("SELECT id FROM ppg_roles WHERE kode_role = 'admin_ppg' LIMIT 1");
        if ($checkAdminRole && $checkAdminRole->num_rows === 0) {
            $stmtAdm = $this->conn->prepare(
                "INSERT INTO ppg_roles (kode_role, nama_role, deskripsi, permissions, scope_kelas_saja, is_system) VALUES ('admin_ppg', 'Admin PPG', 'Akses penuh ke seluruh fitur dan pengaturan PPG.', ?, 0, 1)"
            );
            if ($stmtAdm) {
                $stmtAdm->bind_param("s", $allPerms);
                $stmtAdm->execute();
            }
        } elseif ($checkAdminRole && $checkAdminRole->num_rows === 1) {
            $admRow = $checkAdminRole->fetch_assoc();
            $admId = (int)$admRow['id'];
            $updAdm = $this->conn->prepare("UPDATE ppg_roles SET permissions = ?, scope_kelas_saja = 0, is_system = 1 WHERE id = ?");
            if ($updAdm) {
                $updAdm->bind_param("si", $allPerms, $admId);
                $updAdm->execute();
            }
        }

        // Pastikan role bawaan pengajar selalu ada
        $checkPengajarRole = $this->conn->query("SELECT id FROM ppg_roles WHERE kode_role = 'pengajar' LIMIT 1");
        if ($checkPengajarRole && $checkPengajarRole->num_rows === 0) {
            $pengajarPerms = json_encode(['absensi_input', 'kurikulum_capaian', 'bk_lapor']);
            $stmtPg = $this->conn->prepare(
                "INSERT INTO ppg_roles (kode_role, nama_role, deskripsi, permissions, scope_kelas_saja, is_system) VALUES ('pengajar', 'Pengajar', 'Tampilan sederhana khusus absensi, ceklis capaian materi, dan lapor masalah santri ke BK.', ?, 1, 1)"
            );
            if ($stmtPg) {
                $stmtPg->bind_param("s", $pengajarPerms);
                $stmtPg->execute();
            }
        }

        // Pastikan role bawaan BK selalu ada
        $checkBkRole = $this->conn->query("SELECT id FROM ppg_roles WHERE kode_role = 'bk' LIMIT 1");
        if ($checkBkRole && $checkBkRole->num_rows === 0) {
            $bkPerms = json_encode(['bk_dashboard']);
            $stmtBk = $this->conn->prepare(
                "INSERT INTO ppg_roles (kode_role, nama_role, deskripsi, permissions, scope_kelas_saja, is_system) VALUES ('bk', 'BK (Bimbingan Konseling)', 'Dashboard khusus BK untuk mencatat masalah santri dan memantau kehadiran yang perlu diperhatikan.', ?, 0, 1)"
            );
            if ($stmtBk) {
                $stmtBk->bind_param("s", $bkPerms);
                $stmtBk->execute();
            }
        }

        $sqlUsers = "CREATE TABLE IF NOT EXISTS `ppg_users` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `username` VARCHAR(50) NOT NULL UNIQUE,
            `password` VARCHAR(255) NOT NULL,
            `nama_lengkap` VARCHAR(150) NOT NULL,
            `role` VARCHAR(50) NOT NULL DEFAULT 'admin_ppg',
            `pengajar_id` INT NULL,
            `jabatan` VARCHAR(100) NULL DEFAULT 'Pengurus PPG',
            `last_login` DATETIME NULL,
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
        if (!$this->conn->query($sqlUsers)) {
            throw new Exception("Gagal membuat tabel ppg_users: " . $this->conn->error);
        }

        $roleColumn = $this->conn->query("SHOW COLUMNS FROM ppg_users LIKE 'role'");
        if ($roleColumn) {
            if ($roleColumn->num_rows === 0) {
                $this->conn->query("ALTER TABLE ppg_users ADD COLUMN `role` VARCHAR(50) NOT NULL DEFAULT 'admin_ppg' AFTER `nama_lengkap`");
            } else {
                $roleColInfo = $roleColumn->fetch_assoc();
                if (stripos($roleColInfo['Type'] ?? '', 'enum') !== false) {
                    $this->conn->query("ALTER TABLE ppg_users MODIFY COLUMN `role` VARCHAR(50) NOT NULL DEFAULT 'pengajar'");
                }
            }
        }

        $pengajarIdCol = $this->conn->query("SHOW COLUMNS FROM ppg_users LIKE 'pengajar_id'");
        if ($pengajarIdCol && $pengajarIdCol->num_rows === 0) {
            $this->conn->query("ALTER TABLE ppg_users ADD COLUMN `pengajar_id` INT NULL AFTER `role`");
        }

        $checkPpgUser = $this->conn->query("SELECT id FROM ppg_users LIMIT 1");
        if ($checkPpgUser && $checkPpgUser->num_rows === 0) {
            $defaultPass = password_hash('ppg12345', PASSWORD_DEFAULT);
            $stmt = $this->conn->prepare("INSERT INTO ppg_users (username, password, nama_lengkap, role, jabatan) VALUES (?, ?, ?, ?, ?)");
            if ($stmt) {
                $u = 'ppg_admin';
                $n = 'Pengurus PPG Utama';
                $r = 'admin_ppg';
                $j = 'Koordinator PPG';
                $stmt->bind_param("sssss", $u, $defaultPass, $n, $r, $j);
                $stmt->execute();
            }
        }

        $tables = [
            "CREATE TABLE IF NOT EXISTS `ppg_pengajar` (
                `id` INT AUTO_INCREMENT PRIMARY KEY,
                `nama_lengkap` VARCHAR(150) NOT NULL,
                `gelar` VARCHAR(100) NULL,
                `jenis_kelamin` ENUM('L','P') NOT NULL DEFAULT 'L',
                `jenjang_binaan` ENUM('usia_dini','pra_remaja','remaja','semua') NOT NULL DEFAULT 'semua',
                `bidang_materi` VARCHAR(150) NULL,
                `no_hp` VARCHAR(30) NULL,
                `alamat` TEXT NULL,
                `status` ENUM('aktif','nonaktif') NOT NULL DEFAULT 'aktif',
                `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
            "CREATE TABLE IF NOT EXISTS `ppg_peserta` (
                `id` INT AUTO_INCREMENT PRIMARY KEY,
                `nama_lengkap` VARCHAR(150) NOT NULL,
                `nama_panggilan` VARCHAR(80) NULL,
                `jenis_kelamin` ENUM('L','P') NOT NULL DEFAULT 'L',
                `tanggal_lahir` DATE NULL,
                `jenjang` ENUM('usia_dini','pra_remaja','remaja') NOT NULL DEFAULT 'usia_dini',
                `kelompok` VARCHAR(100) NULL,
                `nama_orangtua` VARCHAR(150) NULL,
                `no_hp_orangtua` VARCHAR(30) NULL,
                `alamat` TEXT NULL,
                `status` ENUM('aktif','nonaktif','lulus') NOT NULL DEFAULT 'aktif',
                `catatan` TEXT NULL,
                `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
            "CREATE TABLE IF NOT EXISTS `ppg_jadwal` (
                `id` INT AUTO_INCREMENT PRIMARY KEY,
                `nama_kelas` VARCHAR(150) NOT NULL,
                `jenjang` ENUM('usia_dini','pra_remaja','remaja','semua') NOT NULL DEFAULT 'usia_dini',
                `hari` ENUM('Senin','Selasa','Rabu','Kamis','Jumat','Sabtu','Ahad') NOT NULL DEFAULT 'Ahad',
                `jam_mulai` TIME NOT NULL,
                `jam_selesai` TIME NOT NULL,
                `tempat` VARCHAR(150) NULL,
                `pengajar_id` INT NULL,
                `materi` VARCHAR(255) NULL,
                `aktif` TINYINT(1) NOT NULL DEFAULT 1,
                `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX `idx_ppg_jadwal_pengajar` (`pengajar_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
            "CREATE TABLE IF NOT EXISTS `ppg_absensi` (
                `id` INT AUTO_INCREMENT PRIMARY KEY,
                `tanggal` DATE NOT NULL,
                `jadwal_id` INT NULL,
                `peserta_id` INT NOT NULL,
                `jenjang` ENUM('usia_dini','pra_remaja','remaja') NOT NULL,
                `status_kehadiran` ENUM('hadir','izin','sakit','alfa') NOT NULL DEFAULT 'hadir',
                `catatan` VARCHAR(255) NULL,
                `dicatat_oleh` VARCHAR(50) NULL,
                `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                UNIQUE KEY `uniq_ppg_absensi_tgl_peserta` (`tanggal`, `peserta_id`),
                INDEX `idx_ppg_absensi_tanggal` (`tanggal`),
                INDEX `idx_ppg_absensi_peserta` (`peserta_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
            "CREATE TABLE IF NOT EXISTS `ppg_kurikulum_materi` (
                `id` INT AUTO_INCREMENT PRIMARY KEY,
                `kategori` ENUM('hadist','alquran','materi_kelas','lainnya') NOT NULL DEFAULT 'hadist',
                `nama_materi` VARCHAR(200) NOT NULL,
                `jenjang` ENUM('usia_dini','pra_remaja','remaja','semua') NOT NULL DEFAULT 'semua',
                `jumlah_halaman` INT NOT NULL DEFAULT 1,
                `keterangan` TEXT NULL,
                `aktif` TINYINT(1) NOT NULL DEFAULT 1,
                `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
            "CREATE TABLE IF NOT EXISTS `ppg_capaian_materi` (
                `id` INT AUTO_INCREMENT PRIMARY KEY,
                `peserta_id` INT NOT NULL,
                `materi_id` INT NOT NULL,
                `halaman_dicapai` INT NOT NULL DEFAULT 0,
                `catatan` VARCHAR(255) NULL,
                `updated_by` VARCHAR(50) NULL,
                `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                UNIQUE KEY `uniq_ppg_capaian_peserta_materi` (`peserta_id`, `materi_id`),
                INDEX `idx_ppg_capaian_peserta` (`peserta_id`),
                INDEX `idx_ppg_capaian_materi` (`materi_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
            "CREATE TABLE IF NOT EXISTS `ppg_kelas_anggota` (
                `id` INT AUTO_INCREMENT PRIMARY KEY,
                `jadwal_id` INT NOT NULL,
                `peserta_id` INT NOT NULL,
                `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                UNIQUE KEY `uniq_ppg_kelas_anggota` (`jadwal_id`, `peserta_id`),
                INDEX `idx_ppg_ka_jadwal` (`jadwal_id`),
                INDEX `idx_ppg_ka_peserta` (`peserta_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
            "CREATE TABLE IF NOT EXISTS `ppg_kelas_materi` (
                `id` INT AUTO_INCREMENT PRIMARY KEY,
                `jadwal_id` INT NOT NULL,
                `materi_id` INT NOT NULL,
                `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                UNIQUE KEY `uniq_ppg_kelas_materi` (`jadwal_id`, `materi_id`),
                INDEX `idx_ppg_km_jadwal` (`jadwal_id`),
                INDEX `idx_ppg_km_materi` (`materi_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
            "CREATE TABLE IF NOT EXISTS `ppg_bk_catatan` (
                `id` INT AUTO_INCREMENT PRIMARY KEY,
                `peserta_id` INT NOT NULL,
                `tanggal` DATE NOT NULL,
                `kategori` ENUM('kehadiran','sikap_akhlak','belajar_materi','keluarga','sosial','lainnya') NOT NULL DEFAULT 'kehadiran',
                `tingkat_prioritas` ENUM('rendah','sedang','tinggi') NOT NULL DEFAULT 'sedang',
                `judul_masalah` VARCHAR(200) NOT NULL,
                `deskripsi_masalah` TEXT NOT NULL,
                `tindak_lanjut` TEXT NULL,
                `status` ENUM('baru','dipantau','selesai') NOT NULL DEFAULT 'baru',
                `dicatat_oleh` VARCHAR(50) NULL,
                `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX `idx_ppg_bk_peserta` (`peserta_id`),
                INDEX `idx_ppg_bk_status` (`status`),
                INDEX `idx_ppg_bk_tanggal` (`tanggal`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
            "CREATE TABLE IF NOT EXISTS `ppg_kelompok` (
                `id` INT AUTO_INCREMENT PRIMARY KEY,
                `nama_kelompok` VARCHAR(100) NOT NULL UNIQUE,
                `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
            "CREATE TABLE IF NOT EXISTS `ppg_ews_model_weights` (
                `id` INT AUTO_INCREMENT PRIMARY KEY,
                `model_name` VARCHAR(50) NOT NULL UNIQUE,
                `bias` DOUBLE NOT NULL DEFAULT -2.2,
                `w_alfa_rate` DOUBLE NOT NULL DEFAULT 3.8,
                `w_absent_rate` DOUBLE NOT NULL DEFAULT 2.0,
                `w_alfa_streak` DOUBLE NOT NULL DEFAULT 3.4,
                `w_absent_streak` DOUBLE NOT NULL DEFAULT 1.4,
                `w_trend_drop` DOUBLE NOT NULL DEFAULT 1.6,
                `sample_count` INT NOT NULL DEFAULT 0,
                `positive_count` INT NOT NULL DEFAULT 0,
                `accuracy` DOUBLE NOT NULL DEFAULT 0,
                `mode` VARCHAR(30) NOT NULL DEFAULT 'cold_start',
                `last_trained_at` DATETIME NULL,
                `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
            "CREATE TABLE IF NOT EXISTS `ppg_settings` (
                `setting_key` VARCHAR(80) PRIMARY KEY,
                `setting_value` TEXT NULL,
                `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
            "CREATE TABLE IF NOT EXISTS `ppg_absensi_mingguan` (
                `id` INT AUTO_INCREMENT PRIMARY KEY,
                `minggu_mulai` DATE NOT NULL,
                `minggu_selesai` DATE NOT NULL,
                `jadwal_id` INT NOT NULL,
                `peserta_id` INT NOT NULL,
                `jenjang` VARCHAR(30) NOT NULL DEFAULT '',
                `jumlah_hari` INT NOT NULL DEFAULT 1,
                `jumlah_hadir` INT NOT NULL DEFAULT 0,
                `jumlah_izin` INT NOT NULL DEFAULT 0,
                `jumlah_sakit` INT NOT NULL DEFAULT 0,
                `jumlah_alfa` INT NOT NULL DEFAULT 0,
                `catatan` VARCHAR(255) NULL,
                `dicatat_oleh` VARCHAR(50) NULL,
                `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                UNIQUE KEY `uniq_ppg_absm_week_kelas_peserta` (`minggu_mulai`, `jadwal_id`, `peserta_id`),
                INDEX `idx_ppg_absm_minggu` (`minggu_mulai`),
                INDEX `idx_ppg_absm_jadwal` (`jadwal_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
            "CREATE TABLE IF NOT EXISTS `ppg_riwayat_naik_kelas` (
                `id` INT AUTO_INCREMENT PRIMARY KEY,
                `tahun_ajaran` VARCHAR(30) NOT NULL,
                `dari_kelas` VARCHAR(150) NOT NULL,
                `ke_kelas` VARCHAR(150) NOT NULL,
                `aksi` VARCHAR(30) NOT NULL DEFAULT 'naik_kelas',
                `jumlah_peserta` INT NOT NULL DEFAULT 0,
                `catatan` VARCHAR(255) NULL,
                `diproses_oleh` VARCHAR(60) NULL,
                `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
            "CREATE TABLE IF NOT EXISTS `ppg_eskul_master` (
                `id` INT AUTO_INCREMENT PRIMARY KEY,
                `nama_eskul` VARCHAR(120) NOT NULL UNIQUE,
                `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
            "CREATE TABLE IF NOT EXISTS `ppg_eskul_laporan` (
                `id` INT AUTO_INCREMENT PRIMARY KEY,
                `tanggal` DATE NOT NULL,
                `eskul_nama` VARCHAR(120) NOT NULL,
                `jadwal_id` INT NULL,
                `jumlah_peserta` INT NOT NULL DEFAULT 0,
                `tempat` VARCHAR(150) NULL,
                `deskripsi` TEXT NOT NULL,
                `hasil_catatan` TEXT NULL,
                `dicatat_oleh` VARCHAR(60) NULL,
                `nama_pelapor` VARCHAR(120) NULL,
                `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                INDEX `idx_ppg_eskul_tgl` (`tanggal`),
                INDEX `idx_ppg_eskul_user` (`dicatat_oleh`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
            "CREATE TABLE IF NOT EXISTS `ppg_musyawaroh_usulan` (
                `id` INT AUTO_INCREMENT PRIMARY KEY,
                `tanggal_usulan` DATE NOT NULL,
                `periode_musyawaroh` VARCHAR(100) NULL,
                `kategori` VARCHAR(50) NOT NULL DEFAULT 'kurikulum',
                `prioritas` ENUM('rendah','sedang','tinggi') NOT NULL DEFAULT 'sedang',
                `jadwal_id` INT NULL,
                `judul_usulan` VARCHAR(180) NOT NULL,
                `uraian_usulan` TEXT NOT NULL,
                `solusi_saran` TEXT NULL,
                `status` ENUM('baru','diagendakan','dibahas','selesai','ditunda') NOT NULL DEFAULT 'baru',
                `keputusan_musyawaroh` TEXT NULL,
                `pengusul_username` VARCHAR(60) NOT NULL,
                `pengusul_nama` VARCHAR(120) NOT NULL,
                `dibahas_oleh` VARCHAR(120) NULL,
                `dibahas_at` DATETIME NULL,
                `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX `idx_ppg_musy_status` (`status`),
                INDEX `idx_ppg_musy_tgl` (`tanggal_usulan`),
                INDEX `idx_ppg_musy_user` (`pengusul_username`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
            "CREATE TABLE IF NOT EXISTS `ppg_materi_kategori` (
                `id` INT AUTO_INCREMENT PRIMARY KEY,
                `nama_kategori` VARCHAR(80) NOT NULL UNIQUE,
                `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
        ];

        foreach ($tables as $sql) {
            if (!$this->conn->query($sql)) {
                throw new Exception("Gagal inisialisasi tabel PPG: " . $this->conn->error);
            }
        }

        // Migrasi kolom jenjang / jenjang_binaan dari ENUM lama ke VARCHAR(30)
        $jenjangCols = [
            ['ppg_peserta', 'jenjang', "'paud'"],
            ['ppg_pengajar', 'jenjang_binaan', "'semua'"],
            ['ppg_jadwal', 'jenjang', "'paud'"],
            ['ppg_absensi', 'jenjang', "'paud'"],
            ['ppg_kurikulum_materi', 'jenjang', "'semua'"],
        ];
        foreach ($jenjangCols as $jc) {
            $tbl = $jc[0];
            $col = $jc[1];
            $def = $jc[2];
            $cRes = $this->conn->query("SHOW COLUMNS FROM `{$tbl}` LIKE '{$col}'");
            if ($cRes && $cRes->num_rows === 1) {
                $cInfo = $cRes->fetch_assoc();
                if (stripos($cInfo['Type'] ?? '', 'enum') !== false) {
                    $this->conn->query("ALTER TABLE `{$tbl}` MODIFY COLUMN `{$col}` VARCHAR(30) NOT NULL DEFAULT {$def}");
                }
            }
        }

        // Migrasi kolom hari di ppg_jadwal agar mendukung banyak hari (checklist Senin-Minggu)
        $hariCol = $this->conn->query("SHOW COLUMNS FROM `ppg_jadwal` LIKE 'hari'");
        if ($hariCol && $hariCol->num_rows === 1) {
            $hInfo = $hariCol->fetch_assoc();
            if (stripos($hInfo['Type'] ?? '', 'enum') !== false) {
                $this->conn->query("ALTER TABLE `ppg_jadwal` MODIFY COLUMN `hari` VARCHAR(100) NOT NULL DEFAULT 'Minggu'");
            }
        }

        // Migrasi kolom kategori di ppg_kurikulum_materi agar mendukung kategori kustom (inline tambah)
        $katCol = $this->conn->query("SHOW COLUMNS FROM `ppg_kurikulum_materi` LIKE 'kategori'");
        if ($katCol && $katCol->num_rows === 1) {
            $kInfo = $katCol->fetch_assoc();
            if (stripos($kInfo['Type'] ?? '', 'enum') !== false) {
                $this->conn->query("ALTER TABLE `ppg_kurikulum_materi` MODIFY COLUMN `kategori` VARCHAR(80) NOT NULL DEFAULT 'hadist'");
            }
        }

        // Migrasi kolom foto pada ppg_peserta
        $fotoCol = $this->conn->query("SHOW COLUMNS FROM `ppg_peserta` LIKE 'foto'");
        if ($fotoCol && $fotoCol->num_rows === 0) {
            $this->conn->query("ALTER TABLE `ppg_peserta` ADD COLUMN `foto` VARCHAR(255) NULL AFTER `nama_panggilan`");
        }

        // Migrasi kolom balasan BK ke pengajar pada ppg_bk_catatan
        $bkReplyCol = $this->conn->query("SHOW COLUMNS FROM `ppg_bk_catatan` LIKE 'balasan_pengajar'");
        if ($bkReplyCol && $bkReplyCol->num_rows === 0) {
            $this->conn->query("ALTER TABLE `ppg_bk_catatan` ADD COLUMN `balasan_pengajar` TEXT NULL AFTER `tindak_lanjut`");
            $this->conn->query("ALTER TABLE `ppg_bk_catatan` ADD COLUMN `balasan_oleh` VARCHAR(80) NULL AFTER `balasan_pengajar`");
            $this->conn->query("ALTER TABLE `ppg_bk_catatan` ADD COLUMN `balasan_at` DATETIME NULL AFTER `balasan_oleh`");
        }

        // Migrasi kolom halaman_selesai (daftar/rentang halaman tercentang) pada ppg_capaian_materi
        $halSelCol = $this->conn->query("SHOW COLUMNS FROM `ppg_capaian_materi` LIKE 'halaman_selesai'");
        if ($halSelCol && $halSelCol->num_rows === 0) {
            $this->conn->query("ALTER TABLE `ppg_capaian_materi` ADD COLUMN `halaman_selesai` TEXT NULL AFTER `halaman_dicapai`");
        }

        // Migrasi kolom ceklis pelaksanaan hasil musyawaroh pada ppg_musyawaroh_usulan
        $musyDoneCol = $this->conn->query("SHOW COLUMNS FROM `ppg_musyawaroh_usulan` LIKE 'is_dikerjakan'");
        if ($musyDoneCol && $musyDoneCol->num_rows === 0) {
            $this->conn->query("ALTER TABLE `ppg_musyawaroh_usulan` ADD COLUMN `is_dikerjakan` TINYINT(1) NOT NULL DEFAULT 0 AFTER `keputusan_musyawaroh`");
            $this->conn->query("ALTER TABLE `ppg_musyawaroh_usulan` ADD COLUMN `dikerjakan_oleh` VARCHAR(120) NULL AFTER `is_dikerjakan`");
            $this->conn->query("ALTER TABLE `ppg_musyawaroh_usulan` ADD COLUMN `dikerjakan_at` DATETIME NULL AFTER `dikerjakan_oleh`");
            $this->conn->query("ALTER TABLE `ppg_musyawaroh_usulan` ADD COLUMN `catatan_pelaksanaan` TEXT NULL AFTER `dikerjakan_at`");
        }

        // Indeks performa tambahan untuk query rekap, beranda & laporan (aman dijalankan sekali)
        $extraIndexes = [
            ['ppg_peserta', 'idx_ppg_peserta_status_jenjang', '(`status`, `jenjang`)'],
            ['ppg_kelas_anggota', 'idx_ppg_ka_peserta', '(`peserta_id`)'],
            ['ppg_absensi', 'idx_ppg_abs_tgl_status', '(`tanggal`, `status_kehadiran`)'],
        ];
        foreach ($extraIndexes as $ix) {
            $chkIdx = $this->conn->query("SHOW INDEX FROM `{$ix[0]}` WHERE Key_name = '{$ix[1]}'");
            if ($chkIdx && $chkIdx->num_rows === 0) {
                @$this->conn->query("ALTER TABLE `{$ix[0]}` ADD INDEX `{$ix[1]}` {$ix[2]}");
            }
        }

        // Simpan penanda versi skema agar request berikutnya tidak menjalankan ulang 40+ DDL
        @file_put_contents($cacheFile, self::SCHEMA_VERSION);
        if (session_status() === PHP_SESSION_ACTIVE) {
            $_SESSION['ppg_schema_ver'] = self::SCHEMA_VERSION;
        }
        return true;
    }

    public static function validJenjangList($includeSemua = false) {
        $list = [
            'paud',
            'sd_1', 'sd_2', 'sd_3', 'sd_4', 'sd_5', 'sd_6',
            'smp_7', 'smp_8', 'smp_9',
            'sma_10', 'sma_11', 'sma_12',
            'remaja', 'pra_nikah',
            'usia_dini', 'pra_remaja',
        ];
        if ($includeSemua) {
            $list[] = 'semua';
        }
        return $list;
    }

    public static function jenjangOrderSql($col = 'jenjang') {
        return "FIELD({$col}, 'paud','usia_dini','sd_1','sd_2','sd_3','sd_4','sd_5','sd_6','smp_7','smp_8','smp_9','pra_remaja','sma_10','sma_11','sma_12','remaja','pra_nikah','semua')";
    }

    // ==================== AUTH & USERS ====================

    public function login($username, $password) {
        if ($username === '' || $password === '') {
            return false;
        }
        $stmt = $this->conn->prepare("SELECT * FROM ppg_users WHERE username = ? LIMIT 1");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result && $result->num_rows === 1) {
            $user = $result->fetch_assoc();
            if (password_verify($password, $user['password'])) {
                $upd = $this->conn->prepare("UPDATE ppg_users SET last_login = NOW() WHERE id = ?");
                $upd->bind_param("i", $user['id']);
                $upd->execute();
                unset($user['password']);
                return $user;
            }
        }
        return false;
    }

    public function getUserById($id) {
        $stmt = $this->conn->prepare("SELECT id, username, nama_lengkap, role, pengajar_id, jabatan FROM ppg_users WHERE id = ? LIMIT 1");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }

    public function findPengajarIdByName($nama) {
        $stmt = $this->conn->prepare("SELECT id FROM ppg_pengajar WHERE LOWER(TRIM(nama_lengkap)) = LOWER(TRIM(?)) LIMIT 1");
        $stmt->bind_param("s", $nama);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        return $row ? (int)$row['id'] : 0;
    }

    public function getUsers() {
        $res = $this->conn->query(
            "SELECT u.id, u.username, u.nama_lengkap, u.role, u.pengajar_id, u.jabatan, u.last_login, u.created_at,
                    p.nama_lengkap AS nama_pengajar_terkait,
                    r.nama_role AS nama_role_label,
                    COALESCE(r.scope_kelas_saja, 0) AS role_scope_kelas
             FROM ppg_users u
             LEFT JOIN ppg_pengajar p ON p.id = u.pengajar_id
             LEFT JOIN ppg_roles r ON r.kode_role = u.role
             ORDER BY (u.role = 'admin_ppg') DESC, u.id ASC"
        );
        $rows = [];
        if ($res) {
            while ($row = $res->fetch_assoc()) {
                $rows[] = $row;
            }
        }
        return $rows;
    }

    // ==================== ROLES DINAMIS ====================

    public function getRoles() {
        $res = $this->conn->query(
            "SELECT r.*, COALESCE(uc.jml_user, 0) AS jumlah_user
             FROM ppg_roles r
             LEFT JOIN (
                 SELECT role, COUNT(*) AS jml_user FROM ppg_users GROUP BY role
             ) uc ON uc.role = r.kode_role
             ORDER BY r.is_system DESC, r.id ASC"
        );
        $rows = [];
        if ($res) {
            while ($row = $res->fetch_assoc()) {
                $decoded = json_decode($row['permissions'] ?? '[]', true);
                $row['permissions_list'] = is_array($decoded) ? $decoded : [];
                $rows[] = $row;
            }
        }
        return $rows;
    }

    public function getRoleByKode($kode) {
        $stmt = $this->conn->prepare("SELECT * FROM ppg_roles WHERE kode_role = ? LIMIT 1");
        $stmt->bind_param("s", $kode);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        if ($row) {
            $decoded = json_decode($row['permissions'] ?? '[]', true);
            $row['permissions_list'] = is_array($decoded) ? $decoded : [];
        }
        return $row;
    }

    public function getRoleById($id) {
        $stmt = $this->conn->prepare("SELECT * FROM ppg_roles WHERE id = ? LIMIT 1");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        if ($row) {
            $decoded = json_decode($row['permissions'] ?? '[]', true);
            $row['permissions_list'] = is_array($decoded) ? $decoded : [];
        }
        return $row;
    }

    public function roleKodeExists($kode, $excludeId = 0) {
        $stmt = $this->conn->prepare("SELECT id FROM ppg_roles WHERE kode_role = ? AND id != ? LIMIT 1");
        $stmt->bind_param("si", $kode, $excludeId);
        $stmt->execute();
        $res = $stmt->get_result();
        return $res && $res->num_rows > 0;
    }

    public function countUsersByRole($kode) {
        $stmt = $this->conn->prepare("SELECT COUNT(*) AS jml FROM ppg_users WHERE role = ?");
        $stmt->bind_param("s", $kode);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        return (int)($row['jml'] ?? 0);
    }

    public function saveRole($data, $id = 0) {
        $permsJson = json_encode(array_values(array_unique($data['permissions'])));
        $scope = !empty($data['scope_kelas_saja']) ? 1 : 0;

        if ($id > 0) {
            $stmt = $this->conn->prepare(
                "UPDATE ppg_roles SET nama_role = ?, deskripsi = ?, permissions = ?, scope_kelas_saja = ? WHERE id = ?"
            );
            $stmt->bind_param("sssii", $data['nama_role'], $data['deskripsi'], $permsJson, $scope, $id);
            return $stmt->execute();
        }

        $stmt = $this->conn->prepare(
            "INSERT INTO ppg_roles (kode_role, nama_role, deskripsi, permissions, scope_kelas_saja, is_system) VALUES (?, ?, ?, ?, ?, 0)"
        );
        $stmt->bind_param("ssssi", $data['kode_role'], $data['nama_role'], $data['deskripsi'], $permsJson, $scope);
        return $stmt->execute();
    }

    public function deleteRole($id) {
        $stmt = $this->conn->prepare("DELETE FROM ppg_roles WHERE id = ? AND is_system = 0");
        $stmt->bind_param("i", $id);
        return $stmt->execute();
    }

    public function countAdmins($excludeId = 0) {
        $stmt = $this->conn->prepare("SELECT COUNT(*) AS jml FROM ppg_users WHERE role = 'admin_ppg' AND id != ?");
        $stmt->bind_param("i", $excludeId);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        return (int)($row['jml'] ?? 0);
    }

    public function usernameExists($username, $excludeId = 0) {
        $stmt = $this->conn->prepare("SELECT id FROM ppg_users WHERE username = ? AND id != ? LIMIT 1");
        $stmt->bind_param("si", $username, $excludeId);
        $stmt->execute();
        $res = $stmt->get_result();
        return $res && $res->num_rows > 0;
    }

    public function saveUser($data, $id = 0) {
        $role = !empty($data['role']) ? $data['role'] : 'pengajar';
        $pengajarId = !empty($data['pengajar_id']) ? (int)$data['pengajar_id'] : null;
        if ($id > 0) {
            if (!empty($data['password'])) {
                $hash = password_hash($data['password'], PASSWORD_DEFAULT);
                $stmt = $this->conn->prepare("UPDATE ppg_users SET username = ?, password = ?, nama_lengkap = ?, role = ?, pengajar_id = ?, jabatan = ? WHERE id = ?");
                $stmt->bind_param("ssssisi", $data['username'], $hash, $data['nama_lengkap'], $role, $pengajarId, $data['jabatan'], $id);
            } else {
                $stmt = $this->conn->prepare("UPDATE ppg_users SET username = ?, nama_lengkap = ?, role = ?, pengajar_id = ?, jabatan = ? WHERE id = ?");
                $stmt->bind_param("sssisi", $data['username'], $data['nama_lengkap'], $role, $pengajarId, $data['jabatan'], $id);
            }
            if (!$stmt->execute()) {
                return false;
            }
            $savedUserId = $id;
        } else {
            $hash = password_hash($data['password'], PASSWORD_DEFAULT);
            $stmt = $this->conn->prepare("INSERT INTO ppg_users (username, password, nama_lengkap, role, pengajar_id, jabatan) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("ssssis", $data['username'], $hash, $data['nama_lengkap'], $role, $pengajarId, $data['jabatan']);
            if (!$stmt->execute()) {
                return false;
            }
            $savedUserId = (int)$this->conn->insert_id;
        }

        if (!empty($data['auto_sync_pengajar']) && $savedUserId > 0) {
            $this->ensurePengajarForUser($savedUserId);
        }
        return true;
    }

    public function ensurePengajarForUser($userId) {
        $userId = (int)$userId;
        if ($userId <= 0) {
            return null;
        }
        $user = $this->getUserById($userId);
        if (!$user) {
            return null;
        }

        $nama = trim($user['nama_lengkap'] ?? $user['username'] ?? '');
        $existingPid = !empty($user['pengajar_id']) ? (int)$user['pengajar_id'] : 0;

        if ($existingPid > 0) {
            $chk = $this->conn->prepare("SELECT id FROM ppg_pengajar WHERE id = ? LIMIT 1");
            $chk->bind_param("i", $existingPid);
            $chk->execute();
            $found = $chk->get_result()->fetch_assoc();
            if ($found) {
                $upd = $this->conn->prepare("UPDATE ppg_pengajar SET nama_lengkap = ?, status = 'aktif' WHERE id = ?");
                $upd->bind_param("si", $nama, $existingPid);
                $upd->execute();
                return $existingPid;
            }
        }

        $ins = $this->conn->prepare(
            "INSERT INTO ppg_pengajar (nama_lengkap, gelar, jenis_kelamin, jenjang_binaan, bidang_materi, no_hp, alamat, status) VALUES (?, '', 'L', 'semua', '', '', '', 'aktif')"
        );
        $ins->bind_param("s", $nama);
        if (!$ins->execute()) {
            return null;
        }
        $newPid = (int)$this->conn->insert_id;
        $link = $this->conn->prepare("UPDATE ppg_users SET pengajar_id = ? WHERE id = ?");
        $link->bind_param("ii", $newPid, $userId);
        $link->execute();
        return $newPid;
    }

    public function deleteUser($id) {
        $stmt = $this->conn->prepare("DELETE FROM ppg_users WHERE id = ?");
        $stmt->bind_param("i", $id);
        return $stmt->execute();
    }

    // ==================== KELOMPOK & PESERTA PPG ====================

    public function getKelompokList() {
        $list = [];
        $res1 = $this->conn->query("SELECT nama_kelompok FROM ppg_kelompok ORDER BY nama_kelompok ASC");
        if ($res1) {
            while ($r = $res1->fetch_assoc()) {
                $v = trim($r['nama_kelompok'] ?? '');
                if ($v !== '') $list[$v] = $v;
            }
        }
        $res2 = $this->conn->query("SELECT DISTINCT kelompok FROM ppg_peserta WHERE kelompok IS NOT NULL AND TRIM(kelompok) != '' ORDER BY kelompok ASC");
        if ($res2) {
            while ($r = $res2->fetch_assoc()) {
                $v = trim($r['kelompok'] ?? '');
                if ($v !== '') $list[$v] = $v;
            }
        }
        ksort($list, SORT_NATURAL | SORT_FLAG_CASE);
        return array_values($list);
    }

    public function addKelompok($nama) {
        $nama = trim((string)$nama);
        if ($nama === '') {
            return false;
        }
        $stmt = $this->conn->prepare("INSERT IGNORE INTO ppg_kelompok (nama_kelompok) VALUES (?)");
        $stmt->bind_param("s", $nama);
        return $stmt->execute();
    }

    public function deleteKelompok($nama) {
        $nama = trim((string)$nama);
        if ($nama === '') {
            return false;
        }
        $stmt1 = $this->conn->prepare("DELETE FROM ppg_kelompok WHERE nama_kelompok = ?");
        if ($stmt1) {
            $stmt1->bind_param("s", $nama);
            $stmt1->execute();
        }
        $stmt2 = $this->conn->prepare("UPDATE ppg_peserta SET kelompok = '' WHERE kelompok = ?");
        if ($stmt2) {
            $stmt2->bind_param("s", $nama);
            $stmt2->execute();
        }
        return true;
    }

    public function getPesertaById($id) {
        $stmt = $this->conn->prepare("SELECT * FROM ppg_peserta WHERE id = ? LIMIT 1");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }

    public function getPeserta($jenjang = '', $status = '', $search = '') {
        $sql = "SELECT * FROM ppg_peserta WHERE 1=1";
        $params = [];
        $types = '';

        if ($jenjang !== '' && in_array($jenjang, self::validJenjangList(false), true)) {
            $sql .= " AND jenjang = ?";
            $params[] = $jenjang;
            $types .= 's';
        }
        if ($status !== '' && in_array($status, ['aktif', 'nonaktif', 'lulus'], true)) {
            $sql .= " AND status = ?";
            $params[] = $status;
            $types .= 's';
        }
        if ($search !== '') {
            $sql .= " AND (nama_lengkap LIKE ? OR nama_panggilan LIKE ? OR kelompok LIKE ? OR nama_orangtua LIKE ?)";
            $like = '%' . $search . '%';
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
            $types .= 'ssss';
        }

        $sql .= " ORDER BY " . self::jenjangOrderSql('jenjang') . ", nama_lengkap ASC";

        $stmt = $this->conn->prepare($sql);
        if (!empty($params)) {
            $stmt->bind_param($types, ...$params);
        }
        $stmt->execute();
        $res = $stmt->get_result();
        $rows = [];
        while ($row = $res->fetch_assoc()) {
            $rows[] = $row;
        }
        return $rows;
    }

    public function savePeserta($data, $id = 0) {
        $tglLahir = !empty($data['tanggal_lahir']) ? $data['tanggal_lahir'] : null;
        $foto = isset($data['foto']) && $data['foto'] !== '' ? $data['foto'] : null;
        if (!empty($data['kelompok'])) {
            $this->addKelompok($data['kelompok']);
        }
        if ($id > 0) {
            $stmt = $this->conn->prepare(
                "UPDATE ppg_peserta SET nama_lengkap=?, nama_panggilan=?, foto=?, jenis_kelamin=?, tanggal_lahir=?, jenjang=?, kelompok=?, nama_orangtua=?, no_hp_orangtua=?, alamat=?, status=?, catatan=? WHERE id=?"
            );
            $stmt->bind_param(
                "ssssssssssssi",
                $data['nama_lengkap'],
                $data['nama_panggilan'],
                $foto,
                $data['jenis_kelamin'],
                $tglLahir,
                $data['jenjang'],
                $data['kelompok'],
                $data['nama_orangtua'],
                $data['no_hp_orangtua'],
                $data['alamat'],
                $data['status'],
                $data['catatan'],
                $id
            );
            return $stmt->execute();
        }

        $stmt = $this->conn->prepare(
            "INSERT INTO ppg_peserta (nama_lengkap, nama_panggilan, foto, jenis_kelamin, tanggal_lahir, jenjang, kelompok, nama_orangtua, no_hp_orangtua, alamat, status, catatan) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
        );
        $stmt->bind_param(
            "ssssssssssss",
            $data['nama_lengkap'],
            $data['nama_panggilan'],
            $foto,
            $data['jenis_kelamin'],
            $tglLahir,
            $data['jenjang'],
            $data['kelompok'],
            $data['nama_orangtua'],
            $data['no_hp_orangtua'],
            $data['alamat'],
            $data['status'],
            $data['catatan']
        );
        if ($stmt->execute()) {
            return (int)$this->conn->insert_id ?: true;
        }
        return false;
    }

    public function pesertaExistsByName($nama) {
        $stmt = $this->conn->prepare("SELECT id FROM ppg_peserta WHERE LOWER(TRIM(nama_lengkap)) = LOWER(TRIM(?)) LIMIT 1");
        $stmt->bind_param("s", $nama);
        $stmt->execute();
        $res = $stmt->get_result();
        return $res && $res->num_rows > 0;
    }

    public function deletePeserta($id) {
        $delAbs = $this->conn->prepare("DELETE FROM ppg_absensi WHERE peserta_id = ?");
        $delAbs->bind_param("i", $id);
        $delAbs->execute();

        $delCap = $this->conn->prepare("DELETE FROM ppg_capaian_materi WHERE peserta_id = ?");
        $delCap->bind_param("i", $id);
        $delCap->execute();

        $delKa = $this->conn->prepare("DELETE FROM ppg_kelas_anggota WHERE peserta_id = ?");
        $delKa->bind_param("i", $id);
        $delKa->execute();

        $delBk = $this->conn->prepare("DELETE FROM ppg_bk_catatan WHERE peserta_id = ?");
        $delBk->bind_param("i", $id);
        $delBk->execute();

        $stmt = $this->conn->prepare("DELETE FROM ppg_peserta WHERE id = ?");
        $stmt->bind_param("i", $id);
        return $stmt->execute();
    }

    // ==================== PENGAJAR PPG ====================

    public function getPengajarRoleUsers() {
        $res = $this->conn->query(
            "SELECT u.id, u.username, u.nama_lengkap, u.pengajar_id, u.role
             FROM ppg_users u
             LEFT JOIN ppg_roles r ON r.kode_role = u.role
             WHERE u.role = 'pengajar' OR COALESCE(r.scope_kelas_saja, 0) = 1
             ORDER BY u.nama_lengkap ASC"
        );
        $rows = [];
        if ($res) {
            while ($row = $res->fetch_assoc()) {
                $rows[] = $row;
            }
        }
        return $rows;
    }

    public function getPengajar($jenjang = '', $status = '') {
        $sql = "SELECT p.*, u.id AS linked_user_id, u.username AS linked_username
                FROM ppg_pengajar p
                LEFT JOIN ppg_users u ON u.pengajar_id = p.id
                WHERE 1=1";
        $params = [];
        $types = '';

        if ($jenjang !== '' && in_array($jenjang, self::validJenjangList(true), true)) {
            $sql .= " AND p.jenjang_binaan = ?";
            $params[] = $jenjang;
            $types .= 's';
        }
        if ($status !== '' && in_array($status, ['aktif', 'nonaktif'], true)) {
            $sql .= " AND p.status = ?";
            $params[] = $status;
            $types .= 's';
        }

        $sql .= " ORDER BY p.status ASC, p.nama_lengkap ASC";

        $stmt = $this->conn->prepare($sql);
        if (!empty($params)) {
            $stmt->bind_param($types, ...$params);
        }
        $stmt->execute();
        $res = $stmt->get_result();
        $rows = [];
        while ($row = $res->fetch_assoc()) {
            $rows[] = $row;
        }
        return $rows;
    }

    public function savePengajar($data, $id = 0) {
        $linkedUserId = !empty($data['user_id']) ? (int)$data['user_id'] : 0;

        if ($id > 0) {
            $stmt = $this->conn->prepare(
                "UPDATE ppg_pengajar SET nama_lengkap=?, gelar=?, jenis_kelamin=?, jenjang_binaan=?, bidang_materi=?, no_hp=?, alamat=?, status=? WHERE id=?"
            );
            $stmt->bind_param(
                "ssssssssi",
                $data['nama_lengkap'],
                $data['gelar'],
                $data['jenis_kelamin'],
                $data['jenjang_binaan'],
                $data['bidang_materi'],
                $data['no_hp'],
                $data['alamat'],
                $data['status'],
                $id
            );
            if (!$stmt->execute()) {
                return false;
            }
            $savedId = $id;
        } else {
            $stmt = $this->conn->prepare(
                "INSERT INTO ppg_pengajar (nama_lengkap, gelar, jenis_kelamin, jenjang_binaan, bidang_materi, no_hp, alamat, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
            );
            $stmt->bind_param(
                "ssssssss",
                $data['nama_lengkap'],
                $data['gelar'],
                $data['jenis_kelamin'],
                $data['jenjang_binaan'],
                $data['bidang_materi'],
                $data['no_hp'],
                $data['alamat'],
                $data['status']
            );
            if (!$stmt->execute()) {
                return false;
            }
            $savedId = (int)$this->conn->insert_id;
        }

        // Otomatis tautkan akun ppg_users ke data pengajar ini jika dipilih
        if ($savedId > 0 && array_key_exists('user_id', $data)) {
            $clearOld = $this->conn->prepare("UPDATE ppg_users SET pengajar_id = NULL WHERE pengajar_id = ?");
            $clearOld->bind_param("i", $savedId);
            $clearOld->execute();

            if ($linkedUserId > 0) {
                $linkUser = $this->conn->prepare("UPDATE ppg_users SET pengajar_id = ? WHERE id = ?");
                $linkUser->bind_param("ii", $savedId, $linkedUserId);
                $linkUser->execute();
            }
        }
        return true;
    }

    public function deletePengajar($id) {
        $upd = $this->conn->prepare("UPDATE ppg_jadwal SET pengajar_id = NULL WHERE pengajar_id = ?");
        $upd->bind_param("i", $id);
        $upd->execute();

        $updUser = $this->conn->prepare("UPDATE ppg_users SET pengajar_id = NULL WHERE pengajar_id = ?");
        $updUser->bind_param("i", $id);
        $updUser->execute();

        $stmt = $this->conn->prepare("DELETE FROM ppg_pengajar WHERE id = ?");
        $stmt->bind_param("i", $id);
        return $stmt->execute();
    }

    // ==================== JADWAL & KELAS PPG ====================

    public function getJadwal($jenjang = '', $pengajarId = 0) {
        $sql = "SELECT j.*, p.nama_lengkap AS nama_pengajar,
                    (SELECT u.id FROM ppg_users u WHERE u.pengajar_id = j.pengajar_id ORDER BY u.id ASC LIMIT 1) AS pengajar_user_id,
                    (SELECT u.username FROM ppg_users u WHERE u.pengajar_id = j.pengajar_id ORDER BY u.id ASC LIMIT 1) AS pengajar_username,
                    COALESCE(ka.jumlah_anggota, 0) AS jumlah_anggota,
                    COALESCE(km.jumlah_materi, 0) AS jumlah_materi
                FROM ppg_jadwal j
                LEFT JOIN ppg_pengajar p ON j.pengajar_id = p.id
                LEFT JOIN (
                    SELECT jadwal_id, COUNT(*) AS jumlah_anggota
                    FROM ppg_kelas_anggota
                    GROUP BY jadwal_id
                ) ka ON ka.jadwal_id = j.id
                LEFT JOIN (
                    SELECT jadwal_id, COUNT(*) AS jumlah_materi
                    FROM ppg_kelas_materi
                    GROUP BY jadwal_id
                ) km ON km.jadwal_id = j.id
                WHERE 1=1";
        $params = [];
        $types = '';

        if ($jenjang !== '' && in_array($jenjang, self::validJenjangList(true), true)) {
            $sql .= " AND j.jenjang = ?";
            $params[] = $jenjang;
            $types .= 's';
        }
        if ($pengajarId > 0) {
            $sql .= " AND j.pengajar_id = ?";
            $params[] = (int)$pengajarId;
            $types .= 'i';
        }

        $sql .= " ORDER BY FIELD(SUBSTRING_INDEX(j.hari, ',', 1), 'Senin','Selasa','Rabu','Kamis','Jumat','Sabtu','Minggu','Ahad'), j.jam_mulai ASC";

        $stmt = $this->conn->prepare($sql);
        if (!empty($params)) {
            $stmt->bind_param($types, ...$params);
        }
        $stmt->execute();
        $res = $stmt->get_result();
        $rows = [];
        while ($row = $res->fetch_assoc()) {
            $rows[] = $row;
        }
        return $rows;
    }

    public function saveJadwal($data, $id = 0) {
        $pengajarId = !empty($data['pengajar_id']) ? (int)$data['pengajar_id'] : null;
        $aktif = !empty($data['aktif']) ? 1 : 0;

        if ($id > 0 && !empty($data['kelas_only'])) {
            $stmt = $this->conn->prepare(
                "UPDATE ppg_jadwal SET nama_kelas=?, jenjang=?, tempat=?, aktif=? WHERE id=?"
            );
            $stmt->bind_param("sssii", $data['nama_kelas'], $data['jenjang'], $data['tempat'], $aktif, $id);
            return $stmt->execute();
        }

        if ($id > 0) {
            $stmt = $this->conn->prepare(
                "UPDATE ppg_jadwal SET nama_kelas=?, jenjang=?, hari=?, jam_mulai=?, jam_selesai=?, tempat=?, pengajar_id=?, materi=?, aktif=? WHERE id=?"
            );
            $stmt->bind_param(
                "ssssssisii",
                $data['nama_kelas'],
                $data['jenjang'],
                $data['hari'],
                $data['jam_mulai'],
                $data['jam_selesai'],
                $data['tempat'],
                $pengajarId,
                $data['materi'],
                $aktif,
                $id
            );
            if (!$stmt->execute()) {
                return false;
            }
            $savedId = $id;
        } else {
            $stmt = $this->conn->prepare(
                "INSERT INTO ppg_jadwal (nama_kelas, jenjang, hari, jam_mulai, jam_selesai, tempat, pengajar_id, materi, aktif) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)"
            );
            $stmt->bind_param(
                "ssssssisi",
                $data['nama_kelas'],
                $data['jenjang'],
                $data['hari'],
                $data['jam_mulai'],
                $data['jam_selesai'],
                $data['tempat'],
                $pengajarId,
                $data['materi'],
                $aktif
            );
            if (!$stmt->execute()) {
                return false;
            }
            $savedId = (int)$this->conn->insert_id;
        }

        if ($savedId > 0 && isset($data['materi_ids']) && is_array($data['materi_ids'])) {
            $this->saveKelasMateri($savedId, $data['materi_ids']);
        }
        return true;
    }

    public function saveKelasMateri($jadwalId, $materiIds) {
        $jadwalId = (int)$jadwalId;
        if ($jadwalId <= 0) return false;
        $del = $this->conn->prepare("DELETE FROM ppg_kelas_materi WHERE jadwal_id = ?");
        $del->bind_param("i", $jadwalId);
        $del->execute();

        if (!empty($materiIds)) {
            $ins = $this->conn->prepare("INSERT IGNORE INTO ppg_kelas_materi (jadwal_id, materi_id) VALUES (?, ?)");
            foreach ($materiIds as $mid) {
                $midInt = (int)$mid;
                if ($midInt > 0) {
                    $ins->bind_param("ii", $jadwalId, $midInt);
                    $ins->execute();
                }
            }
        }
        return true;
    }

    public function deleteJadwal($id) {
        $delKa = $this->conn->prepare("DELETE FROM ppg_kelas_anggota WHERE jadwal_id = ?");
        $delKa->bind_param("i", $id);
        $delKa->execute();

        $delKm = $this->conn->prepare("DELETE FROM ppg_kelas_materi WHERE jadwal_id = ?");
        $delKm->bind_param("i", $id);
        $delKm->execute();

        $stmt = $this->conn->prepare("DELETE FROM ppg_jadwal WHERE id = ?");
        $stmt->bind_param("i", $id);
        return $stmt->execute();
    }

    // ==================== MAPPING KELAS & ANGGOTA ====================

    public function getJadwalById($id) {
        $stmt = $this->conn->prepare(
            "SELECT j.*, p.nama_lengkap AS nama_pengajar,
                    (SELECT u.id FROM ppg_users u WHERE u.pengajar_id = j.pengajar_id ORDER BY u.id ASC LIMIT 1) AS pengajar_user_id,
                    (SELECT u.username FROM ppg_users u WHERE u.pengajar_id = j.pengajar_id ORDER BY u.id ASC LIMIT 1) AS pengajar_username
             FROM ppg_jadwal j
             LEFT JOIN ppg_pengajar p ON j.pengajar_id = p.id
             WHERE j.id = ? LIMIT 1"
        );
        $stmt->bind_param("i", $id);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }

    public function getKelasAnggotaIds($jadwalId) {
        $stmt = $this->conn->prepare("SELECT peserta_id FROM ppg_kelas_anggota WHERE jadwal_id = ?");
        $stmt->bind_param("i", $jadwalId);
        $stmt->execute();
        $res = $stmt->get_result();
        $ids = [];
        while ($row = $res->fetch_assoc()) {
            $ids[] = (int)$row['peserta_id'];
        }
        return $ids;
    }

    public function getKelasMateriIds($jadwalId) {
        $stmt = $this->conn->prepare("SELECT materi_id FROM ppg_kelas_materi WHERE jadwal_id = ?");
        $stmt->bind_param("i", $jadwalId);
        $stmt->execute();
        $res = $stmt->get_result();
        $ids = [];
        while ($row = $res->fetch_assoc()) {
            $ids[] = (int)$row['materi_id'];
        }
        return $ids;
    }

    public function getMateriByJadwal($jadwalId) {
        $stmt = $this->conn->prepare(
            "SELECT m.*
             FROM ppg_kelas_materi km
             INNER JOIN ppg_kurikulum_materi m ON m.id = km.materi_id
             WHERE km.jadwal_id = ? AND m.aktif = 1
             ORDER BY FIELD(m.kategori, 'hadist','alquran','materi_kelas','lainnya'), m.nama_materi ASC"
        );
        $stmt->bind_param("i", $jadwalId);
        $stmt->execute();
        $res = $stmt->get_result();
        $rows = [];
        while ($row = $res->fetch_assoc()) {
            $rows[] = $row;
        }
        return $rows;
    }

    public function getPesertaByJadwal($jadwalId, $jenjangFilter = '') {
        $sql = "SELECT p.*
                FROM ppg_kelas_anggota ka
                INNER JOIN ppg_peserta p ON p.id = ka.peserta_id
                WHERE ka.jadwal_id = ? AND p.status = 'aktif'";
        $params = [(int)$jadwalId];
        $types = 'i';

        if ($jenjangFilter !== '' && in_array($jenjangFilter, self::validJenjangList(false), true)) {
            $sql .= " AND p.jenjang = ?";
            $params[] = $jenjangFilter;
            $types .= 's';
        }

        $sql .= " ORDER BY " . self::jenjangOrderSql('p.jenjang') . ", p.nama_lengkap ASC";

        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $res = $stmt->get_result();
        $rows = [];
        while ($row = $res->fetch_assoc()) {
            $rows[] = $row;
        }
        return $rows;
    }

    public function saveMappingPengajar($jadwalId, $pengajarId, $hari, $jamMulai, $jamSelesai, $tempat, $materiCatatan, $materiIds = []) {
        $pengajarVal = $pengajarId > 0 ? (int)$pengajarId : null;
        $upd = $this->conn->prepare(
            "UPDATE ppg_jadwal SET pengajar_id = ?, hari = ?, jam_mulai = ?, jam_selesai = ?, tempat = ?, materi = ? WHERE id = ?"
        );
        $upd->bind_param("isssssi", $pengajarVal, $hari, $jamMulai, $jamSelesai, $tempat, $materiCatatan, $jadwalId);
        if (!$upd->execute()) {
            return false;
        }

        $delM = $this->conn->prepare("DELETE FROM ppg_kelas_materi WHERE jadwal_id = ?");
        $delM->bind_param("i", $jadwalId);
        $delM->execute();

        if (!empty($materiIds)) {
            $insM = $this->conn->prepare("INSERT IGNORE INTO ppg_kelas_materi (jadwal_id, materi_id) VALUES (?, ?)");
            foreach ($materiIds as $mid) {
                $midInt = (int)$mid;
                if ($midInt > 0) {
                    $insM->bind_param("ii", $jadwalId, $midInt);
                    $insM->execute();
                }
            }
        }
        return true;
    }

    public function saveMappingAnggota($jadwalId, $pesertaIds) {
        $del = $this->conn->prepare("DELETE FROM ppg_kelas_anggota WHERE jadwal_id = ?");
        $del->bind_param("i", $jadwalId);
        $del->execute();

        // Ambil jenjang kelas agar otomatis diterapkan ke siswa yang di-enroll
        $kelasRow = $this->getJadwalById($jadwalId);
        $kelasJenjang = ($kelasRow && !empty($kelasRow['jenjang']) && $kelasRow['jenjang'] !== 'semua')
            ? $kelasRow['jenjang']
            : '';

        if (!empty($pesertaIds)) {
            $ins = $this->conn->prepare("INSERT IGNORE INTO ppg_kelas_anggota (jadwal_id, peserta_id) VALUES (?, ?)");
            $updJen = $kelasJenjang !== ''
                ? $this->conn->prepare("UPDATE ppg_peserta SET jenjang = ? WHERE id = ?")
                : null;
            foreach ($pesertaIds as $pid) {
                $pidInt = (int)$pid;
                if ($pidInt > 0) {
                    $ins->bind_param("ii", $jadwalId, $pidInt);
                    $ins->execute();
                    if ($updJen) {
                        $updJen->bind_param("si", $kelasJenjang, $pidInt);
                        $updJen->execute();
                    }
                }
            }
        }
        return true;
    }

    public function saveKelasMapping($jadwalId, $pengajarId, $pesertaIds, $materiIds = []) {
        $pengajarVal = $pengajarId > 0 ? (int)$pengajarId : null;
        $upd = $this->conn->prepare("UPDATE ppg_jadwal SET pengajar_id = ? WHERE id = ?");
        $upd->bind_param("ii", $pengajarVal, $jadwalId);
        if (!$upd->execute()) {
            return false;
        }

        $del = $this->conn->prepare("DELETE FROM ppg_kelas_anggota WHERE jadwal_id = ?");
        $del->bind_param("i", $jadwalId);
        $del->execute();

        if (!empty($pesertaIds)) {
            $ins = $this->conn->prepare("INSERT IGNORE INTO ppg_kelas_anggota (jadwal_id, peserta_id) VALUES (?, ?)");
            foreach ($pesertaIds as $pid) {
                $pidInt = (int)$pid;
                if ($pidInt > 0) {
                    $ins->bind_param("ii", $jadwalId, $pidInt);
                    $ins->execute();
                }
            }
        }

        $delM = $this->conn->prepare("DELETE FROM ppg_kelas_materi WHERE jadwal_id = ?");
        $delM->bind_param("i", $jadwalId);
        $delM->execute();

        if (!empty($materiIds)) {
            $insM = $this->conn->prepare("INSERT IGNORE INTO ppg_kelas_materi (jadwal_id, materi_id) VALUES (?, ?)");
            foreach ($materiIds as $mid) {
                $midInt = (int)$mid;
                if ($midInt > 0) {
                    $insM->bind_param("ii", $jadwalId, $midInt);
                    $insM->execute();
                }
            }
        }
        return true;
    }

    public function getMappingOverview() {
        $jadwalList = $this->getJadwal();
        $res = $this->conn->query(
            "SELECT ka.jadwal_id, p.id AS peserta_id, p.nama_lengkap, p.jenjang
             FROM ppg_kelas_anggota ka
             INNER JOIN ppg_peserta p ON p.id = ka.peserta_id
             WHERE p.status = 'aktif'
             ORDER BY p.nama_lengkap ASC"
        );
        $anggotaMap = [];
        if ($res) {
            while ($row = $res->fetch_assoc()) {
                $anggotaMap[(int)$row['jadwal_id']][] = $row;
            }
        }

        $resM = $this->conn->query(
            "SELECT km.jadwal_id, m.id AS materi_id, m.nama_materi, m.jumlah_halaman, m.kategori
             FROM ppg_kelas_materi km
             INNER JOIN ppg_kurikulum_materi m ON m.id = km.materi_id
             WHERE m.aktif = 1
             ORDER BY m.nama_materi ASC"
        );
        $materiMap = [];
        if ($resM) {
            while ($row = $resM->fetch_assoc()) {
                $materiMap[(int)$row['jadwal_id']][] = $row;
            }
        }

        foreach ($jadwalList as &$j) {
            $j['anggota'] = $anggotaMap[(int)$j['id']] ?? [];
            $j['materi_list'] = $materiMap[(int)$j['id']] ?? [];
        }
        return $jadwalList;
    }

    // ==================== EKSTRAKURIKULER (ESKUL) ====================

    public function getEskulList() {
        $list = [];
        $res1 = $this->conn->query("SELECT nama_eskul FROM ppg_eskul_master ORDER BY nama_eskul ASC");
        if ($res1) {
            while ($r = $res1->fetch_assoc()) {
                $v = trim((string)($r['nama_eskul'] ?? ''));
                if ($v !== '') $list[$v] = $v;
            }
        }
        // Seed default eskul pesantren jika master masih kosong
        if (empty($list)) {
            $defaults = ['Pencak Silat', 'Hadroh / Rebana', 'Tahfidz Al-Qur\'an', 'Kaligrafi', 'Public Speaking / Da\'i Remaja', 'Futsal / Olahraga'];
            foreach ($defaults as $d) {
                $this->addEskulMaster($d);
                $list[$d] = $d;
            }
        }
        $res2 = $this->conn->query("SELECT DISTINCT eskul_nama FROM ppg_eskul_laporan WHERE eskul_nama IS NOT NULL AND TRIM(eskul_nama) != ''");
        if ($res2) {
            while ($r = $res2->fetch_assoc()) {
                $v = trim((string)($r['eskul_nama'] ?? ''));
                if ($v !== '') $list[$v] = $v;
            }
        }
        ksort($list, SORT_NATURAL | SORT_FLAG_CASE);
        return array_values($list);
    }

    public function addEskulMaster($nama) {
        $nama = trim((string)$nama);
        if ($nama === '') return false;
        $stmt = $this->conn->prepare("INSERT IGNORE INTO ppg_eskul_master (nama_eskul) VALUES (?)");
        $stmt->bind_param("s", $nama);
        return $stmt->execute();
    }

    public function getMateriKategoriList() {
        $list = [
            'hadist' => 'Hadits',
            'alquran' => "Al-Qur'an",
            'materi_kelas' => 'Materi Kelas',
            'lainnya' => 'Lainnya',
        ];
        $res = $this->conn->query("SELECT nama_kategori FROM ppg_materi_kategori ORDER BY nama_kategori ASC");
        if ($res) {
            while ($r = $res->fetch_assoc()) {
                $v = trim((string)($r['nama_kategori'] ?? ''));
                if ($v !== '' && !isset($list[$v])) {
                    $list[$v] = $v;
                }
            }
        }
        $res2 = $this->conn->query("SELECT DISTINCT kategori FROM ppg_kurikulum_materi WHERE kategori IS NOT NULL AND TRIM(kategori) != ''");
        if ($res2) {
            while ($r = $res2->fetch_assoc()) {
                $v = trim((string)($r['kategori'] ?? ''));
                if ($v !== '' && !isset($list[$v])) {
                    $list[$v] = $v;
                }
            }
        }
        return $list;
    }

    public function addMateriKategori($nama) {
        $nama = trim((string)$nama);
        if ($nama === '') return false;
        $stmt = $this->conn->prepare("INSERT IGNORE INTO ppg_materi_kategori (nama_kategori) VALUES (?)");
        $stmt->bind_param("s", $nama);
        return $stmt->execute();
    }

    public function getEskulLaporan($username = '', $limit = 30) {
        $limit = max(1, (int)$limit);
        $sql = "SELECT e.*, j.nama_kelas
                FROM ppg_eskul_laporan e
                LEFT JOIN ppg_jadwal j ON j.id = e.jadwal_id
                WHERE 1=1";
        $params = [];
        $types = '';
        if ($username !== '') {
            $sql .= " AND e.dicatat_oleh = ?";
            $params[] = $username;
            $types .= 's';
        }
        $sql .= " ORDER BY e.tanggal DESC, e.id DESC LIMIT {$limit}";
        $stmt = $this->conn->prepare($sql);
        if (!empty($params)) {
            $stmt->bind_param($types, ...$params);
        }
        $stmt->execute();
        $res = $stmt->get_result();
        $rows = [];
        while ($row = $res->fetch_assoc()) {
            $rows[] = $row;
        }
        return $rows;
    }

    public function getEskulLaporanAdmin($eskulNama = '', $bulan = '', $limit = 300) {
        $limit = max(1, (int)$limit);
        $sql = "SELECT e.*, j.nama_kelas
                FROM ppg_eskul_laporan e
                LEFT JOIN ppg_jadwal j ON j.id = e.jadwal_id
                WHERE 1=1";
        $params = [];
        $types = '';
        if ($eskulNama !== '') {
            $sql .= " AND e.eskul_nama = ?";
            $params[] = $eskulNama;
            $types .= 's';
        }
        if ($bulan !== '' && preg_match('/^\d{4}-\d{2}$/', $bulan)) {
            $sql .= " AND DATE_FORMAT(e.tanggal, '%Y-%m') = ?";
            $params[] = $bulan;
            $types .= 's';
        }
        $sql .= " ORDER BY e.tanggal DESC, e.id DESC LIMIT {$limit}";
        $stmt = $this->conn->prepare($sql);
        if (!empty($params)) {
            $stmt->bind_param($types, ...$params);
        }
        $stmt->execute();
        $res = $stmt->get_result();
        $rows = [];
        while ($row = $res->fetch_assoc()) {
            $rows[] = $row;
        }
        return $rows;
    }

    public function saveEskulLaporan($data) {
        $this->addEskulMaster($data['eskul_nama']);
        $jadwalVal = !empty($data['jadwal_id']) ? (int)$data['jadwal_id'] : null;
        $jmlPeserta = max(0, (int)($data['jumlah_peserta'] ?? 0));
        $stmt = $this->conn->prepare(
            "INSERT INTO ppg_eskul_laporan (tanggal, eskul_nama, jadwal_id, jumlah_peserta, tempat, deskripsi, hasil_catatan, dicatat_oleh, nama_pelapor)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)"
        );
        $stmt->bind_param(
            "ssiisssss",
            $data['tanggal'],
            $data['eskul_nama'],
            $jadwalVal,
            $jmlPeserta,
            $data['tempat'],
            $data['deskripsi'],
            $data['hasil_catatan'],
            $data['dicatat_oleh'],
            $data['nama_pelapor']
        );
        return $stmt->execute();
    }

    public function deleteEskulLaporan($id, $username = '') {
        $id = (int)$id;
        if ($id <= 0) return false;
        if ($username !== '') {
            $stmt = $this->conn->prepare("DELETE FROM ppg_eskul_laporan WHERE id = ? AND dicatat_oleh = ?");
            $stmt->bind_param("is", $id, $username);
        } else {
            $stmt = $this->conn->prepare("DELETE FROM ppg_eskul_laporan WHERE id = ?");
            $stmt->bind_param("i", $id);
        }
        return $stmt->execute();
    }

    // ==================== USULAN MATERI MUSYAWAROH ====================

    public function getMusyawarohUsulan($status = '', $kategori = '', $search = '', $username = '', $limit = 200) {
        $limit = max(1, (int)$limit);
        $sql = "SELECT m.*, j.nama_kelas
                FROM ppg_musyawaroh_usulan m
                LEFT JOIN ppg_jadwal j ON j.id = m.jadwal_id
                WHERE 1=1";
        $params = [];
        $types = '';
        if ($status !== '') {
            $sql .= " AND m.status = ?";
            $params[] = $status;
            $types .= 's';
        }
        if ($kategori !== '') {
            $sql .= " AND m.kategori = ?";
            $params[] = $kategori;
            $types .= 's';
        }
        if ($username !== '') {
            $sql .= " AND m.pengusul_username = ?";
            $params[] = $username;
            $types .= 's';
        }
        if ($search !== '') {
            $like = '%' . $search . '%';
            $sql .= " AND (m.judul_usulan LIKE ? OR m.uraian_usulan LIKE ? OR m.pengusul_nama LIKE ? OR m.periode_musyawaroh LIKE ?)";
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
            $types .= 'ssss';
        }
        $sql .= " ORDER BY FIELD(m.status, 'baru', 'diagendakan', 'dibahas', 'ditunda', 'selesai'), FIELD(m.prioritas, 'tinggi', 'sedang', 'rendah'), m.tanggal_usulan DESC, m.id DESC LIMIT {$limit}";
        $stmt = $this->conn->prepare($sql);
        if (!empty($params)) {
            $stmt->bind_param($types, ...$params);
        }
        $stmt->execute();
        $res = $stmt->get_result();
        $rows = [];
        while ($r = $res->fetch_assoc()) {
            $rows[] = $r;
        }
        return $rows;
    }

    public function getMusyawarohSummary() {
        $sum = ['total' => 0, 'baru' => 0, 'diagendakan' => 0, 'dibahas' => 0, 'selesai' => 0, 'ditunda' => 0];
        $res = $this->conn->query("SELECT status, COUNT(*) AS jml FROM ppg_musyawaroh_usulan GROUP BY status");
        if ($res) {
            while ($r = $res->fetch_assoc()) {
                $st = $r['status'];
                $cnt = (int)$r['jml'];
                $sum['total'] += $cnt;
                if (isset($sum[$st])) $sum[$st] = $cnt;
            }
        }
        return $sum;
    }

    public function saveMusyawarohUsulan($data) {
        $jadwalVal = !empty($data['jadwal_id']) ? (int)$data['jadwal_id'] : null;
        $stmt = $this->conn->prepare(
            "INSERT INTO ppg_musyawaroh_usulan
                (tanggal_usulan, periode_musyawaroh, kategori, prioritas, jadwal_id, judul_usulan, uraian_usulan, solusi_saran, status, pengusul_username, pengusul_nama)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'baru', ?, ?)"
        );
        $stmt->bind_param(
            "ssssisssss",
            $data['tanggal_usulan'],
            $data['periode_musyawaroh'],
            $data['kategori'],
            $data['prioritas'],
            $jadwalVal,
            $data['judul_usulan'],
            $data['uraian_usulan'],
            $data['solusi_saran'],
            $data['pengusul_username'],
            $data['pengusul_nama']
        );
        return $stmt->execute();
    }

    public function updateMusyawarohKeputusan($id, $status, $periode, $keputusan, $dibahasOleh) {
        $id = (int)$id;
        if ($id <= 0) return false;
        $stmt = $this->conn->prepare(
            "UPDATE ppg_musyawaroh_usulan
             SET status = ?, periode_musyawaroh = ?, keputusan_musyawaroh = ?, dibahas_oleh = ?, dibahas_at = NOW()
             WHERE id = ?"
        );
        $stmt->bind_param("ssssi", $status, $periode, $keputusan, $dibahasOleh, $id);
        return $stmt->execute();
    }

    public function deleteMusyawarohUsulan($id, $username = '') {
        $id = (int)$id;
        if ($id <= 0) return false;
        if ($username !== '') {
            $stmt = $this->conn->prepare("DELETE FROM ppg_musyawaroh_usulan WHERE id = ? AND pengusul_username = ? AND status = 'baru'");
            $stmt->bind_param("is", $id, $username);
        } else {
            $stmt = $this->conn->prepare("DELETE FROM ppg_musyawaroh_usulan WHERE id = ?");
            $stmt->bind_param("i", $id);
        }
        return $stmt->execute() && $stmt->affected_rows > 0;
    }

    public function getMusyawarohPeriodeList() {
        $list = [];
        $res = $this->conn->query("SELECT DISTINCT periode_musyawaroh FROM ppg_musyawaroh_usulan WHERE periode_musyawaroh IS NOT NULL AND TRIM(periode_musyawaroh) != '' ORDER BY id DESC");
        if ($res) {
            while ($r = $res->fetch_assoc()) {
                $p = trim((string)($r['periode_musyawaroh'] ?? ''));
                if ($p !== '') $list[] = $p;
            }
        }
        return $list;
    }

    public function getMusyawarohCeklisList($periode = '', $bulan = '', $doneFilter = '') {
        $sql = "SELECT m.*, j.nama_kelas
                FROM ppg_musyawaroh_usulan m
                LEFT JOIN ppg_jadwal j ON j.id = m.jadwal_id
                WHERE 1=1";
        $params = [];
        $types = '';
        if ($periode !== '') {
            $sql .= " AND m.periode_musyawaroh = ?";
            $params[] = $periode;
            $types .= 's';
        }
        if ($bulan !== '' && preg_match('/^\d{4}-\d{2}$/', $bulan)) {
            $sql .= " AND DATE_FORMAT(m.tanggal_usulan, '%Y-%m') = ?";
            $params[] = $bulan;
            $types .= 's';
        }
        if ($doneFilter === 'sudah') {
            $sql .= " AND m.is_dikerjakan = 1";
        } elseif ($doneFilter === 'belum') {
            $sql .= " AND m.is_dikerjakan = 0";
        }
        $sql .= " ORDER BY m.is_dikerjakan ASC, FIELD(m.prioritas, 'tinggi', 'sedang', 'rendah'), m.tanggal_usulan DESC, m.id DESC LIMIT 300";
        $stmt = $this->conn->prepare($sql);
        if (!empty($params)) {
            $stmt->bind_param($types, ...$params);
        }
        $stmt->execute();
        $res = $stmt->get_result();
        $rows = [];
        while ($r = $res->fetch_assoc()) {
            $rows[] = $r;
        }
        return $rows;
    }

    public function saveMusyawarohResumeAdmin($data) {
        $stmt = $this->conn->prepare(
            "INSERT INTO ppg_musyawaroh_usulan
                (tanggal_usulan, periode_musyawaroh, kategori, prioritas, jadwal_id, judul_usulan, uraian_usulan, solusi_saran, status, keputusan_musyawaroh, is_dikerjakan, pengusul_username, pengusul_nama, dibahas_oleh, dibahas_at)
             VALUES (?, ?, ?, ?, NULL, ?, ?, '', 'selesai', ?, 0, ?, ?, ?, NOW())"
        );
        $stmt->bind_param(
            "ssssssssss",
            $data['tanggal_usulan'],
            $data['periode_musyawaroh'],
            $data['kategori'],
            $data['prioritas'],
            $data['judul_usulan'],
            $data['uraian_usulan'],
            $data['keputusan_musyawaroh'],
            $data['pengusul_username'],
            $data['pengusul_nama'],
            $data['dibahas_oleh']
        );
        return $stmt->execute();
    }

    public function toggleMusyawarohDikerjakan($id, $isDikerjakan, $catatanPelaksanaan, $oleh) {
        $id = (int)$id;
        if ($id <= 0) return false;
        $done = $isDikerjakan ? 1 : 0;
        if ($done === 1) {
            $stmt = $this->conn->prepare(
                "UPDATE ppg_musyawaroh_usulan
                 SET is_dikerjakan = 1, dikerjakan_oleh = ?, dikerjakan_at = NOW(), catatan_pelaksanaan = ?
                 WHERE id = ?"
            );
            $stmt->bind_param("ssi", $oleh, $catatanPelaksanaan, $id);
        } else {
            $stmt = $this->conn->prepare(
                "UPDATE ppg_musyawaroh_usulan
                 SET is_dikerjakan = 0, dikerjakan_oleh = NULL, dikerjakan_at = NULL, catatan_pelaksanaan = ?
                 WHERE id = ?"
            );
            $stmt->bind_param("si", $catatanPelaksanaan, $id);
        }
        return $stmt->execute();
    }

    // ==================== NAIK KELAS / TAHUN AJARAN ====================

    public function getRiwayatNaikKelas($limit = 20) {
        $limit = max(1, (int)$limit);
        $res = $this->conn->query("SELECT * FROM ppg_riwayat_naik_kelas ORDER BY id DESC LIMIT {$limit}");
        $rows = [];
        if ($res) {
            while ($r = $res->fetch_assoc()) {
                $rows[] = $r;
            }
        }
        return $rows;
    }

    public function prosesNaikKelas($dariJadwalId, $keJadwalId, $pesertaIds, $aksi, $hapusDariAsal, $tahunAjaran, $catatan, $oleh) {
        $dariJadwalId = (int)$dariJadwalId;
        $keJadwalId = (int)$keJadwalId;
        if (empty($pesertaIds)) return 0;

        $dariKelas = $dariJadwalId > 0 ? $this->getJadwalById($dariJadwalId) : null;
        $keKelas = $keJadwalId > 0 ? $this->getJadwalById($keJadwalId) : null;
        $dariNama = $dariKelas ? $dariKelas['nama_kelas'] : 'Tanpa Kelas';
        $keNama = ($aksi === 'lulus') ? 'LULUS PPG' : ($keKelas ? $keKelas['nama_kelas'] : '-');
        $targetJenjang = ($keKelas && !empty($keKelas['jenjang']) && $keKelas['jenjang'] !== 'semua')
            ? $keKelas['jenjang']
            : '';

        $delAsal = ($hapusDariAsal && $dariJadwalId > 0)
            ? $this->conn->prepare("DELETE FROM ppg_kelas_anggota WHERE jadwal_id = ? AND peserta_id = ?")
            : null;
        $insTujuan = ($aksi !== 'lulus' && $keJadwalId > 0)
            ? $this->conn->prepare("INSERT IGNORE INTO ppg_kelas_anggota (jadwal_id, peserta_id) VALUES (?, ?)")
            : null;
        $updJenjang = ($aksi !== 'lulus' && $targetJenjang !== '')
            ? $this->conn->prepare("UPDATE ppg_peserta SET jenjang = ?, status = 'aktif' WHERE id = ?")
            : null;
        $updLulus = ($aksi === 'lulus')
            ? $this->conn->prepare("UPDATE ppg_peserta SET status = 'lulus' WHERE id = ?")
            : null;

        $count = 0;
        foreach ($pesertaIds as $pid) {
            $pidInt = (int)$pid;
            if ($pidInt <= 0) continue;
            if ($delAsal) {
                $delAsal->bind_param("ii", $dariJadwalId, $pidInt);
                $delAsal->execute();
            }
            if ($aksi === 'lulus') {
                if ($updLulus) {
                    $updLulus->bind_param("i", $pidInt);
                    $updLulus->execute();
                }
            } else {
                if ($insTujuan) {
                    $insTujuan->bind_param("ii", $keJadwalId, $pidInt);
                    $insTujuan->execute();
                }
                if ($updJenjang) {
                    $updJenjang->bind_param("si", $targetJenjang, $pidInt);
                    $updJenjang->execute();
                }
            }
            $count++;
        }

        if ($count > 0) {
            $log = $this->conn->prepare(
                "INSERT INTO ppg_riwayat_naik_kelas (tahun_ajaran, dari_kelas, ke_kelas, aksi, jumlah_peserta, catatan, diproses_oleh)
                 VALUES (?, ?, ?, ?, ?, ?, ?)"
            );
            $log->bind_param("ssssiss", $tahunAjaran, $dariNama, $keNama, $aksi, $count, $catatan, $oleh);
            $log->execute();
        }
        return $count;
    }

    // ==================== ABSENSI PPG ====================

    public function getAbsensiByDate($tanggal, $jenjang = '') {
        $sql = "SELECT * FROM ppg_absensi WHERE tanggal = ?";
        $params = [$tanggal];
        $types = 's';

        if ($jenjang !== '' && in_array($jenjang, self::validJenjangList(false), true)) {
            $sql .= " AND jenjang = ?";
            $params[] = $jenjang;
            $types .= 's';
        }

        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $res = $stmt->get_result();
        $map = [];
        while ($row = $res->fetch_assoc()) {
            $map[(int)$row['peserta_id']] = $row;
        }
        return $map;
    }

    public function saveAbsensiBatch($tanggal, $jadwalId, $records, $dicatatOleh) {
        $jadwalVal = $jadwalId > 0 ? (int)$jadwalId : null;
        $stmt = $this->conn->prepare(
            "INSERT INTO ppg_absensi (tanggal, jadwal_id, peserta_id, jenjang, status_kehadiran, catatan, dicatat_oleh)
             VALUES (?, ?, ?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE
                jadwal_id = VALUES(jadwal_id),
                jenjang = VALUES(jenjang),
                status_kehadiran = VALUES(status_kehadiran),
                catatan = VALUES(catatan),
                dicatat_oleh = VALUES(dicatat_oleh)"
        );
        if (!$stmt) {
            return false;
        }

        $saved = 0;
        foreach ($records as $rec) {
            $pesertaId = (int)$rec['peserta_id'];
            $jenjang = $rec['jenjang'];
            $status = $rec['status_kehadiran'];
            $catatan = $rec['catatan'];
            $stmt->bind_param("siissss", $tanggal, $jadwalVal, $pesertaId, $jenjang, $status, $catatan, $dicatatOleh);
            if ($stmt->execute()) {
                $saved++;
            }
        }
        return $saved;
    }

    public function getRekapAbsensiHarian($bulan = '', $jenjang = '') {
        $sql = "SELECT tanggal, jenjang,
                    COUNT(*) AS total,
                    SUM(status_kehadiran = 'hadir') AS hadir,
                    SUM(status_kehadiran = 'izin') AS izin,
                    SUM(status_kehadiran = 'sakit') AS sakit,
                    SUM(status_kehadiran = 'alfa') AS alfa
                FROM ppg_absensi
                WHERE 1=1";
        $params = [];
        $types = '';

        if ($bulan !== '' && preg_match('/^\d{4}-\d{2}$/', $bulan)) {
            $sql .= " AND DATE_FORMAT(tanggal, '%Y-%m') = ?";
            $params[] = $bulan;
            $types .= 's';
        }
        if ($jenjang !== '' && in_array($jenjang, self::validJenjangList(false), true)) {
            $sql .= " AND jenjang = ?";
            $params[] = $jenjang;
            $types .= 's';
        }

        $sql .= " GROUP BY tanggal, jenjang ORDER BY tanggal DESC, " . self::jenjangOrderSql('jenjang') . " LIMIT 60";

        $stmt = $this->conn->prepare($sql);
        if (!empty($params)) {
            $stmt->bind_param($types, ...$params);
        }
        $stmt->execute();
        $res = $stmt->get_result();
        $rows = [];
        while ($row = $res->fetch_assoc()) {
            $rows[] = $row;
        }
        return $rows;
    }

    public function getRekapAbsensiPerPeserta($bulan = '', $jenjang = '') {
        $sql = "SELECT p.id, p.nama_lengkap, p.jenjang, p.kelompok,
                    COUNT(a.id) AS total_pertemuan,
                    SUM(a.status_kehadiran = 'hadir') AS hadir,
                    SUM(a.status_kehadiran = 'izin') AS izin,
                    SUM(a.status_kehadiran = 'sakit') AS sakit,
                    SUM(a.status_kehadiran = 'alfa') AS alfa
                FROM ppg_peserta p
                LEFT JOIN ppg_absensi a ON a.peserta_id = p.id";

        $params = [];
        $types = '';
        if ($bulan !== '' && preg_match('/^\d{4}-\d{2}$/', $bulan)) {
            $sql .= " AND DATE_FORMAT(a.tanggal, '%Y-%m') = ?";
            $params[] = $bulan;
            $types .= 's';
        }

        $sql .= " WHERE p.status = 'aktif'";
        if ($jenjang !== '' && in_array($jenjang, self::validJenjangList(false), true)) {
            $sql .= " AND p.jenjang = ?";
            $params[] = $jenjang;
            $types .= 's';
        }

        $sql .= " GROUP BY p.id ORDER BY " . self::jenjangOrderSql('p.jenjang') . ", p.nama_lengkap ASC";

        $stmt = $this->conn->prepare($sql);
        if (!empty($params)) {
            $stmt->bind_param($types, ...$params);
        }
        $stmt->execute();
        $res = $stmt->get_result();
        $rows = [];
        while ($row = $res->fetch_assoc()) {
            $rows[] = $row;
        }
        return $rows;
    }

    // ==================== KURIKULUM & KETERCAPAIAN MATERI ====================

    public function getKurikulumMateri($jenjang = '', $kategori = '', $onlyActive = false) {
        $sql = "SELECT * FROM ppg_kurikulum_materi WHERE 1=1";
        $params = [];
        $types = '';

        if ($onlyActive) {
            $sql .= " AND aktif = 1";
        }
        if ($jenjang !== '' && in_array($jenjang, self::validJenjangList(true), true)) {
            $sql .= " AND jenjang = ?";
            $params[] = $jenjang;
            $types .= 's';
        }
        if ($kategori !== '' && in_array($kategori, ['hadist', 'alquran', 'materi_kelas', 'lainnya'], true)) {
            $sql .= " AND kategori = ?";
            $params[] = $kategori;
            $types .= 's';
        }

        $sql .= " ORDER BY aktif DESC, FIELD(kategori, 'hadist','alquran','materi_kelas','lainnya'), nama_materi ASC";

        $stmt = $this->conn->prepare($sql);
        if (!empty($params)) {
            $stmt->bind_param($types, ...$params);
        }
        $stmt->execute();
        $res = $stmt->get_result();
        $rows = [];
        while ($row = $res->fetch_assoc()) {
            $rows[] = $row;
        }
        return $rows;
    }

    public function getKurikulumMateriById($id) {
        $stmt = $this->conn->prepare("SELECT * FROM ppg_kurikulum_materi WHERE id = ? LIMIT 1");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }

    public function saveKurikulumMateri($data, $id = 0) {
        $jumlahHalaman = max(1, (int)$data['jumlah_halaman']);
        $aktif = !empty($data['aktif']) ? 1 : 0;

        if ($id > 0) {
            $stmt = $this->conn->prepare(
                "UPDATE ppg_kurikulum_materi SET kategori=?, nama_materi=?, jenjang=?, jumlah_halaman=?, keterangan=?, aktif=? WHERE id=?"
            );
            $stmt->bind_param(
                "sssisii",
                $data['kategori'],
                $data['nama_materi'],
                $data['jenjang'],
                $jumlahHalaman,
                $data['keterangan'],
                $aktif,
                $id
            );
            return $stmt->execute();
        }

        $stmt = $this->conn->prepare(
            "INSERT INTO ppg_kurikulum_materi (kategori, nama_materi, jenjang, jumlah_halaman, keterangan, aktif) VALUES (?, ?, ?, ?, ?, ?)"
        );
        $stmt->bind_param(
            "sssisi",
            $data['kategori'],
            $data['nama_materi'],
            $data['jenjang'],
            $jumlahHalaman,
            $data['keterangan'],
            $aktif
        );
        return $stmt->execute();
    }

    public function deleteKurikulumMateri($id) {
        $delCap = $this->conn->prepare("DELETE FROM ppg_capaian_materi WHERE materi_id = ?");
        $delCap->bind_param("i", $id);
        $delCap->execute();

        $delKm = $this->conn->prepare("DELETE FROM ppg_kelas_materi WHERE materi_id = ?");
        $delKm->bind_param("i", $id);
        $delKm->execute();

        $stmt = $this->conn->prepare("DELETE FROM ppg_kurikulum_materi WHERE id = ?");
        $stmt->bind_param("i", $id);
        return $stmt->execute();
    }

    public function getCapaianByMateri($materiId, $jenjangFilter = '', $jadwalId = 0) {
        $materi = $this->getKurikulumMateriById($materiId);
        if (!$materi) {
            return ['materi' => null, 'rows' => []];
        }

        $sql = "SELECT p.id AS peserta_id, p.nama_lengkap, p.jenjang, p.kelompok,
                    COALESCE(c.halaman_dicapai, 0) AS halaman_dicapai,
                    COALESCE(c.halaman_selesai, '') AS halaman_selesai,
                    COALESCE(c.catatan, '') AS catatan,
                    c.updated_at
                FROM ppg_peserta p";
        $params = [];
        $types = '';

        if ($jadwalId > 0) {
            $sql .= " INNER JOIN ppg_kelas_anggota ka ON ka.peserta_id = p.id AND ka.jadwal_id = ?";
            $params[] = (int)$jadwalId;
            $types .= 'i';
        }

        $sql .= " LEFT JOIN ppg_capaian_materi c ON c.peserta_id = p.id AND c.materi_id = ?
                  WHERE p.status = 'aktif'";
        $params[] = (int)$materiId;
        $types .= 'i';

        if ($jenjangFilter !== '' && in_array($jenjangFilter, self::validJenjangList(false), true)) {
            $sql .= " AND p.jenjang = ?";
            $params[] = $jenjangFilter;
            $types .= 's';
        } elseif ($jadwalId === 0 && $materi['jenjang'] !== 'semua') {
            $sql .= " AND p.jenjang = ?";
            $params[] = $materi['jenjang'];
            $types .= 's';
        }

        $sql .= " ORDER BY " . self::jenjangOrderSql('p.jenjang') . ", p.nama_lengkap ASC";

        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $res = $stmt->get_result();
        $rows = [];
        while ($row = $res->fetch_assoc()) {
            $rows[] = $row;
        }
        return ['materi' => $materi, 'rows' => $rows];
    }

    public function saveCapaianBatch($materiId, $records, $updatedBy) {
        $stmt = $this->conn->prepare(
            "INSERT INTO ppg_capaian_materi (peserta_id, materi_id, halaman_dicapai, halaman_selesai, catatan, updated_by)
             VALUES (?, ?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE
                halaman_dicapai = VALUES(halaman_dicapai),
                halaman_selesai = VALUES(halaman_selesai),
                catatan = VALUES(catatan),
                updated_by = VALUES(updated_by)"
        );
        if (!$stmt) {
            return false;
        }

        $saved = 0;
        foreach ($records as $rec) {
            $pesertaId = (int)$rec['peserta_id'];
            $halaman = (int)$rec['halaman_dicapai'];
            $halSelesai = isset($rec['halaman_selesai']) ? (string)$rec['halaman_selesai'] : '';
            $catatan = $rec['catatan'];
            $stmt->bind_param("iiisss", $pesertaId, $materiId, $halaman, $halSelesai, $catatan, $updatedBy);
            if ($stmt->execute()) {
                $saved++;
            }
        }
        return $saved;
    }

    public function getRekapKetercapaianPeserta($jenjang = '') {
        $sql = "SELECT p.id, p.nama_lengkap, p.jenjang, p.kelompok,
                    COUNT(m.id) AS total_materi,
                    COALESCE(SUM(m.jumlah_halaman), 0) AS total_target_halaman,
                    COALESCE(SUM(LEAST(COALESCE(c.halaman_dicapai, 0), m.jumlah_halaman)), 0) AS total_halaman_dicapai,
                    COALESCE(SUM(CASE WHEN COALESCE(c.halaman_dicapai, 0) >= m.jumlah_halaman THEN 1 ELSE 0 END), 0) AS materi_khatam
                FROM ppg_peserta p
                LEFT JOIN ppg_kurikulum_materi m ON m.aktif = 1 AND (m.jenjang = 'semua' OR m.jenjang = p.jenjang)
                LEFT JOIN ppg_capaian_materi c ON c.peserta_id = p.id AND c.materi_id = m.id
                WHERE p.status = 'aktif'";
        $params = [];
        $types = '';

        if ($jenjang !== '' && in_array($jenjang, self::validJenjangList(false), true)) {
            $sql .= " AND p.jenjang = ?";
            $params[] = $jenjang;
            $types .= 's';
        }

        $sql .= " GROUP BY p.id ORDER BY " . self::jenjangOrderSql('p.jenjang') . ", p.nama_lengkap ASC";

        $stmt = $this->conn->prepare($sql);
        if (!empty($params)) {
            $stmt->bind_param($types, ...$params);
        }
        $stmt->execute();
        $res = $stmt->get_result();
        $rows = [];
        while ($row = $res->fetch_assoc()) {
            $rows[] = $row;
        }
        return $rows;
    }

    public function getAbsensiTidakHadirByDate($tanggal = '', $statusFilter = '') {
        if ($tanggal === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal)) {
            $tanggal = date('Y-m-d');
        }
        $sql = "SELECT a.id AS absensi_id, a.tanggal, a.status_kehadiran, a.catatan,
                       p.id AS peserta_id, p.nama_lengkap, p.jenjang, p.nama_orangtua, p.no_hp_orangtua,
                       COALESCE(j.nama_kelas, p.kelompok, '-') AS nama_kelas
                FROM ppg_absensi a
                INNER JOIN ppg_peserta p ON p.id = a.peserta_id
                LEFT JOIN ppg_jadwal j ON j.id = a.jadwal_id
                WHERE a.tanggal = ? AND a.status_kehadiran IN ('izin', 'sakit', 'alfa')";
        $params = [$tanggal];
        $types = 's';
        if (in_array($statusFilter, ['izin', 'sakit', 'alfa'], true)) {
            $sql .= " AND a.status_kehadiran = ?";
            $params[] = $statusFilter;
            $types .= 's';
        }
        $sql .= " ORDER BY FIELD(a.status_kehadiran, 'alfa', 'izin', 'sakit'), p.nama_lengkap ASC";

        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $res = $stmt->get_result();
        $rows = [];
        while ($row = $res->fetch_assoc()) {
            $rows[] = $row;
        }
        return $rows;
    }

    public function getAbsensiMingguan($mingguMulai, $jadwalId) {
        $stmt = $this->conn->prepare(
            "SELECT * FROM ppg_absensi_mingguan WHERE minggu_mulai = ? AND jadwal_id = ?"
        );
        $stmt->bind_param("si", $mingguMulai, $jadwalId);
        $stmt->execute();
        $res = $stmt->get_result();
        $map = [];
        while ($row = $res->fetch_assoc()) {
            $map[(int)$row['peserta_id']] = $row;
        }
        return $map;
    }

    public function saveAbsensiMingguanBatch($mingguMulai, $mingguSelesai, $jadwalId, $records, $dicatatOleh) {
        $stmt = $this->conn->prepare(
            "INSERT INTO ppg_absensi_mingguan
                (minggu_mulai, minggu_selesai, jadwal_id, peserta_id, jenjang, jumlah_hari, jumlah_hadir, jumlah_izin, jumlah_sakit, jumlah_alfa, catatan, dicatat_oleh)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE
                minggu_selesai = VALUES(minggu_selesai),
                jenjang = VALUES(jenjang),
                jumlah_hari = VALUES(jumlah_hari),
                jumlah_hadir = VALUES(jumlah_hadir),
                jumlah_izin = VALUES(jumlah_izin),
                jumlah_sakit = VALUES(jumlah_sakit),
                jumlah_alfa = VALUES(jumlah_alfa),
                catatan = VALUES(catatan),
                dicatat_oleh = VALUES(dicatat_oleh)"
        );
        if (!$stmt) return false;

        $saved = 0;
        foreach ($records as $r) {
            $pid = (int)$r['peserta_id'];
            $jen = (string)$r['jenjang'];
            $jHari = (int)$r['jumlah_hari'];
            $jHadir = (int)$r['jumlah_hadir'];
            $jIzin = (int)$r['jumlah_izin'];
            $jSakit = (int)$r['jumlah_sakit'];
            $jAlfa = (int)$r['jumlah_alfa'];
            $cat = (string)$r['catatan'];
            $stmt->bind_param(
                "ssiisiiiiiss",
                $mingguMulai, $mingguSelesai, $jadwalId, $pid, $jen,
                $jHari, $jHadir, $jIzin, $jSakit, $jAlfa, $cat, $dicatatOleh
            );
            if ($stmt->execute()) {
                $saved++;
            }
        }
        return $saved;
    }

    // ==================== BERANDA: REKAP PER KELAS & EWS ML ====================

    public function getJumlahSiswaPerJenjang() {
        $sql = "SELECT COALESCE(NULLIF(TRIM(jenjang), ''), 'belum_diatur') AS jenjang,
                       SUM(CASE WHEN jenis_kelamin = 'L' THEN 1 ELSE 0 END) AS laki,
                       SUM(CASE WHEN jenis_kelamin = 'P' THEN 1 ELSE 0 END) AS perempuan,
                       COUNT(*) AS total
                FROM ppg_peserta
                WHERE status = 'aktif'
                GROUP BY COALESCE(NULLIF(TRIM(jenjang), ''), 'belum_diatur')
                ORDER BY " . self::jenjangOrderSql("COALESCE(NULLIF(TRIM(jenjang), ''), 'belum_diatur')") . ", jenjang ASC";
        $res = $this->conn->query($sql);
        $rows = [];
        if ($res) {
            while ($r = $res->fetch_assoc()) {
                $rows[] = [
                    'jenjang' => $r['jenjang'],
                    'laki' => (int)$r['laki'],
                    'perempuan' => (int)$r['perempuan'],
                    'total' => (int)$r['total'],
                ];
            }
        }
        return $rows;
    }

    public function getAnalisisKehadiranBulanan($months = 6) {
        $months = in_array((int)$months, [6, 12], true) ? (int)$months : 6;
        $bulanIndo = [
            1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
            5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
            9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
        ];

        $buckets = [];
        $base = new DateTime(date('Y-m-01'));
        $base->modify('-' . ($months - 1) . ' months');
        $startDate = $base->format('Y-m-01');
        for ($i = 0; $i < $months; $i++) {
            $dt = clone $base;
            if ($i > 0) $dt->modify("+{$i} months");
            $ym = $dt->format('Y-m');
            $lbl = ($bulanIndo[(int)$dt->format('n')] ?? $dt->format('M')) . ' ' . $dt->format('y');
            $buckets[$ym] = [
                'ym' => $ym,
                'label' => $lbl,
                'hadir' => 0,
                'izin' => 0,
                'sakit' => 0,
                'alfa' => 0,
                'total' => 0,
                'persen_hadir' => 0.0,
                'persen_alfa' => 0.0,
            ];
        }

        // 1. Presensi Harian (ppg_absensi)
        $stmt1 = $this->conn->prepare(
            "SELECT DATE_FORMAT(tanggal, '%Y-%m') AS ym,
                    SUM(CASE WHEN status_kehadiran = 'hadir' THEN 1 ELSE 0 END) AS hadir,
                    SUM(CASE WHEN status_kehadiran = 'izin' THEN 1 ELSE 0 END) AS izin,
                    SUM(CASE WHEN status_kehadiran = 'sakit' THEN 1 ELSE 0 END) AS sakit,
                    SUM(CASE WHEN status_kehadiran = 'alfa' THEN 1 ELSE 0 END) AS alfa
             FROM ppg_absensi
             WHERE tanggal >= ?
             GROUP BY DATE_FORMAT(tanggal, '%Y-%m')"
        );
        if ($stmt1) {
            $stmt1->bind_param("s", $startDate);
            $stmt1->execute();
            $res1 = $stmt1->get_result();
            while ($r = $res1->fetch_assoc()) {
                $ym = $r['ym'] ?? '';
                if (isset($buckets[$ym])) {
                    $buckets[$ym]['hadir'] += (int)$r['hadir'];
                    $buckets[$ym]['izin'] += (int)$r['izin'];
                    $buckets[$ym]['sakit'] += (int)$r['sakit'];
                    $buckets[$ym]['alfa'] += (int)$r['alfa'];
                }
            }
        }

        // 2. Rekap Mingguan (ppg_absensi_mingguan)
        $stmt2 = $this->conn->prepare(
            "SELECT DATE_FORMAT(minggu_mulai, '%Y-%m') AS ym,
                    COALESCE(SUM(jumlah_hadir), 0) AS hadir,
                    COALESCE(SUM(jumlah_izin), 0) AS izin,
                    COALESCE(SUM(jumlah_sakit), 0) AS sakit,
                    COALESCE(SUM(jumlah_alfa), 0) AS alfa
             FROM ppg_absensi_mingguan
             WHERE minggu_mulai >= ?
             GROUP BY DATE_FORMAT(minggu_mulai, '%Y-%m')"
        );
        if ($stmt2) {
            $stmt2->bind_param("s", $startDate);
            $stmt2->execute();
            $res2 = $stmt2->get_result();
            while ($r = $res2->fetch_assoc()) {
                $ym = $r['ym'] ?? '';
                if (isset($buckets[$ym])) {
                    $buckets[$ym]['hadir'] += (int)$r['hadir'];
                    $buckets[$ym]['izin'] += (int)$r['izin'];
                    $buckets[$ym]['sakit'] += (int)$r['sakit'];
                    $buckets[$ym]['alfa'] += (int)$r['alfa'];
                }
            }
        }

        $items = [];
        $sumH = 0; $sumTot = 0;
        $activeMonths = [];
        foreach ($buckets as $b) {
            $tot = $b['hadir'] + $b['izin'] + $b['sakit'] + $b['alfa'];
            $b['total'] = $tot;
            $b['persen_hadir'] = $tot > 0 ? round(($b['hadir'] / $tot) * 100, 1) : 0.0;
            $b['persen_alfa'] = $tot > 0 ? round(($b['alfa'] / $tot) * 100, 1) : 0.0;
            $sumH += $b['hadir'];
            $sumTot += $tot;
            if ($tot > 0) $activeMonths[] = $b;
            $items[] = $b;
        }

        $best = null;
        $worst = null;
        foreach ($activeMonths as $am) {
            if ($best === null || $am['persen_hadir'] > $best['persen_hadir']) $best = $am;
            if ($worst === null || $am['persen_hadir'] < $worst['persen_hadir']) $worst = $am;
        }

        $trendDir = 'flat';
        $trendText = 'Belum cukup data pembanding';
        if (count($activeMonths) >= 2) {
            $last = $activeMonths[count($activeMonths) - 1];
            $prev = $activeMonths[count($activeMonths) - 2];
            $diff = round($last['persen_hadir'] - $prev['persen_hadir'], 1);
            if ($diff > 0.5) {
                $trendDir = 'up';
                $trendText = "Naik +{$diff}% ({$prev['label']} → {$last['label']})";
            } elseif ($diff < -0.5) {
                $trendDir = 'down';
                $trendText = "Turun {$diff}% ({$prev['label']} → {$last['label']})";
            } else {
                $trendDir = 'flat';
                $trendText = "Stabil ({$diff}% vs {$prev['label']})";
            }
        } elseif (count($activeMonths) === 1) {
            $only = $activeMonths[0];
            $trendText = "Baru tersedia data {$only['label']} ({$only['persen_hadir']}%)";
        }

        return [
            'items' => $items,
            'summary' => [
                'avg_persen_hadir' => $sumTot > 0 ? round(($sumH / $sumTot) * 100, 1) : 0.0,
                'total_catatan' => $sumTot,
                'trend_direction' => $trendDir,
                'trend_text' => $trendText,
                'best_month' => $best,
                'worst_month' => $worst,
            ],
        ];
    }

    public function getRekapKehadiranPerKelas($days = 30) {
        $days = (int)$days;
        $dateCond = $days > 0 ? " AND a.tanggal >= DATE_SUB(CURDATE(), INTERVAL {$days} DAY)" : "";
        $weekCond = $days > 0 ? " AND m.minggu_selesai >= DATE_SUB(CURDATE(), INTERVAL {$days} DAY)" : "";
        $sql = "SELECT j.id, j.nama_kelas, j.jenjang, j.hari, j.jam_mulai, j.jam_selesai,
                       p.nama_lengkap AS nama_pengajar,
                       COALESCE(ka.jumlah_anggota, 0) AS jumlah_anggota,
                       COALESCE(ka.jumlah_laki, 0) AS jumlah_laki,
                       COALESCE(ka.jumlah_perempuan, 0) AS jumlah_perempuan,
                       COALESCE(da.total_catatan, 0) + COALESCE(wm.w_total, 0) AS total_catatan,
                       COALESCE(da.hadir, 0) + COALESCE(wm.w_hadir, 0) AS hadir,
                       COALESCE(da.izin, 0) + COALESCE(wm.w_izin, 0) AS izin,
                       COALESCE(da.sakit, 0) + COALESCE(wm.w_sakit, 0) AS sakit,
                       COALESCE(da.alfa, 0) + COALESCE(wm.w_alfa, 0) AS alfa
                FROM ppg_jadwal j
                LEFT JOIN ppg_pengajar p ON p.id = j.pengajar_id
                LEFT JOIN (
                    SELECT ka2.jadwal_id,
                           COUNT(*) AS jumlah_anggota,
                           SUM(CASE WHEN ps.jenis_kelamin = 'L' THEN 1 ELSE 0 END) AS jumlah_laki,
                           SUM(CASE WHEN ps.jenis_kelamin = 'P' THEN 1 ELSE 0 END) AS jumlah_perempuan
                    FROM ppg_kelas_anggota ka2
                    INNER JOIN ppg_peserta ps ON ps.id = ka2.peserta_id
                    WHERE ps.status = 'aktif'
                    GROUP BY ka2.jadwal_id
                ) ka ON ka.jadwal_id = j.id
                LEFT JOIN (
                    SELECT a.jadwal_id,
                           COUNT(a.id) AS total_catatan,
                           SUM(CASE WHEN a.status_kehadiran = 'hadir' THEN 1 ELSE 0 END) AS hadir,
                           SUM(CASE WHEN a.status_kehadiran = 'izin' THEN 1 ELSE 0 END) AS izin,
                           SUM(CASE WHEN a.status_kehadiran = 'sakit' THEN 1 ELSE 0 END) AS sakit,
                           SUM(CASE WHEN a.status_kehadiran = 'alfa' THEN 1 ELSE 0 END) AS alfa
                    FROM ppg_absensi a
                    WHERE 1=1 {$dateCond}
                    GROUP BY a.jadwal_id
                ) da ON da.jadwal_id = j.id
                LEFT JOIN (
                    SELECT m.jadwal_id,
                           SUM(m.jumlah_hadir + m.jumlah_izin + m.jumlah_sakit + m.jumlah_alfa) AS w_total,
                           SUM(m.jumlah_hadir) AS w_hadir,
                           SUM(m.jumlah_izin) AS w_izin,
                           SUM(m.jumlah_sakit) AS w_sakit,
                           SUM(m.jumlah_alfa) AS w_alfa
                    FROM ppg_absensi_mingguan m
                    WHERE 1=1 {$weekCond}
                    GROUP BY m.jadwal_id
                ) wm ON wm.jadwal_id = j.id
                WHERE j.aktif = 1
                ORDER BY " . self::jenjangOrderSql('j.jenjang') . ", j.nama_kelas ASC";

        $res = $this->conn->query($sql);
        $rows = [];
        if ($res) {
            while ($row = $res->fetch_assoc()) {
                $tot = (int)$row['total_catatan'];
                $row['hadir'] = (int)$row['hadir'];
                $row['izin'] = (int)$row['izin'];
                $row['sakit'] = (int)$row['sakit'];
                $row['alfa'] = (int)$row['alfa'];
                $row['jumlah_anggota'] = (int)$row['jumlah_anggota'];
                $row['jumlah_laki'] = (int)$row['jumlah_laki'];
                $row['jumlah_perempuan'] = (int)$row['jumlah_perempuan'];
                $row['persen_hadir'] = $tot > 0 ? round(($row['hadir'] / $tot) * 100, 1) : 0;
                $rows[] = $row;
            }
        }
        return $rows;
    }

    private function extractEwsFeatures($records) {
        $n = count($records);
        if ($n === 0) {
            return null;
        }
        $hadir = 0; $izin = 0; $sakit = 0; $alfa = 0;
        foreach ($records as $rec) {
            $st = $rec['status_kehadiran'];
            if ($st === 'hadir') $hadir++;
            elseif ($st === 'izin') $izin++;
            elseif ($st === 'sakit') $sakit++;
            elseif ($st === 'alfa') $alfa++;
        }
        $alfaStreak = 0;
        $absentStreak = 0;
        for ($i = $n - 1; $i >= 0; $i--) {
            $st = $records[$i]['status_kehadiran'];
            if ($st === 'hadir') break;
            $absentStreak++;
            if ($st === 'alfa') $alfaStreak++;
        }
        $trendDrop = 0.0;
        if ($n >= 4) {
            $half = (int)floor($n / 2);
            $earlyHadir = 0;
            for ($i = 0; $i < $half; $i++) {
                if ($records[$i]['status_kehadiran'] === 'hadir') $earlyHadir++;
            }
            $recentHadir = 0;
            $recentCount = $n - $half;
            for ($i = $half; $i < $n; $i++) {
                if ($records[$i]['status_kehadiran'] === 'hadir') $recentHadir++;
            }
            $earlyRate = $earlyHadir / max(1, $half);
            $recentRate = $recentHadir / max(1, $recentCount);
            $trendDrop = max(0.0, $earlyRate - $recentRate);
        }
        return [
            'n' => $n,
            'hadir' => $hadir,
            'izin' => $izin,
            'sakit' => $sakit,
            'alfa' => $alfa,
            'alfa_streak' => $alfaStreak,
            'absent_streak' => $absentStreak,
            'trend_drop' => $trendDrop,
            'persen_hadir' => round(($hadir / $n) * 100, 1),
            'x' => [
                $alfa / $n,
                ($alfa + 0.35 * ($izin + $sakit)) / $n,
                min($alfaStreak, 4) / 4.0,
                min($absentStreak, 4) / 4.0,
                $trendDrop,
            ],
        ];
    }

    public function getEwsModelState() {
        $res = $this->conn->query("SELECT * FROM ppg_ews_model_weights WHERE model_name = 'ews_absensi_lr' LIMIT 1");
        if ($res && $row = $res->fetch_assoc()) {
            return $row;
        }
        return [
            'model_name' => 'ews_absensi_lr',
            'bias' => -2.2,
            'w_alfa_rate' => 3.8,
            'w_absent_rate' => 2.0,
            'w_alfa_streak' => 3.4,
            'w_absent_streak' => 1.4,
            'w_trend_drop' => 1.6,
            'sample_count' => 0,
            'positive_count' => 0,
            'accuracy' => 0.0,
            'mode' => 'cold_start',
            'last_trained_at' => null,
        ];
    }

    private function appendWeeklyAttendanceHistory(&$history, $days = 0, $allowedPesertaMap = null) {
        $sql = "SELECT peserta_id, minggu_mulai, minggu_selesai, jumlah_hadir, jumlah_izin, jumlah_sakit, jumlah_alfa
                FROM ppg_absensi_mingguan";
        if ((int)$days > 0) {
            $d = (int)$days;
            $sql .= " WHERE minggu_selesai >= DATE_SUB(CURDATE(), INTERVAL {$d} DAY)";
        }
        $sql .= " ORDER BY peserta_id ASC, minggu_mulai ASC";
        $resW = $this->conn->query($sql);
        if (!$resW) return;

        $touched = [];
        while ($w = $resW->fetch_assoc()) {
            $pid = (int)$w['peserta_id'];
            if ($allowedPesertaMap !== null && !isset($allowedPesertaMap[$pid])) continue;
            $baseDate = $w['minggu_mulai'];
            $seq = [];
            for ($k = 0; $k < (int)$w['jumlah_hadir']; $k++) $seq[] = 'hadir';
            for ($k = 0; $k < (int)$w['jumlah_izin']; $k++)  $seq[] = 'izin';
            for ($k = 0; $k < (int)$w['jumlah_sakit']; $k++) $seq[] = 'sakit';
            for ($k = 0; $k < (int)$w['jumlah_alfa']; $k++)  $seq[] = 'alfa';
            foreach ($seq as $idx => $st) {
                $offset = min(6, $idx);
                $tgl = date('Y-m-d', strtotime($baseDate . " +{$offset} days"));
                $history[$pid][] = ['peserta_id' => $pid, 'tanggal' => $tgl, 'status_kehadiran' => $st];
            }
            $touched[$pid] = true;
        }
        foreach (array_keys($touched) as $pid) {
            if (!empty($history[$pid])) {
                usort($history[$pid], function($a, $b) {
                    return strcmp($a['tanggal'], $b['tanggal']);
                });
            }
        }
    }

    public function trainEwsMlModel() {
        // 1. Kumpulkan seluruh riwayat absensi harian + mingguan kronologis untuk dataset latih temporal
        $allHistory = [];
        $resA = $this->conn->query(
            "SELECT peserta_id, tanggal, status_kehadiran
             FROM ppg_absensi
             ORDER BY peserta_id ASC, tanggal ASC"
        );
        if ($resA) {
            while ($a = $resA->fetch_assoc()) {
                $allHistory[(int)$a['peserta_id']][] = $a;
            }
        }
        $this->appendWeeklyAttendanceHistory($allHistory, 0, null);

        // 2. Kumpulkan peserta yang pernah dikonfirmasi bermasalah kehadiran oleh BK / pengajar
        $bkConfirmed = [];
        $resBk = $this->conn->query(
            "SELECT DISTINCT peserta_id FROM ppg_bk_catatan
             WHERE kategori = 'kehadiran' AND (dicatat_oleh != 'ews_ml' OR status IN ('dipantau', 'selesai'))"
        );
        if ($resBk) {
            while ($b = $resBk->fetch_assoc()) {
                $bkConfirmed[(int)$b['peserta_id']] = true;
            }
        }

        $samples = [];
        $positiveCount = 0;

        foreach ($allHistory as $pid => $recs) {
            $total = count($recs);
            // Sliding window: fitur dari sesi 0..t-1 memprediksi apakah sesi t adalah alfa / tidak hadir berisiko
            if ($total >= 4) {
                for ($t = 3; $t < $total; $t++) {
                    $window = array_slice($recs, max(0, $t - 10), min($t, 10));
                    $feat = $this->extractEwsFeatures($window);
                    if (!$feat) continue;
                    $y = ($recs[$t]['status_kehadiran'] === 'alfa') ? 1 : 0;
                    $samples[] = ['x' => $feat['x'], 'y' => $y];
                    if ($y === 1) $positiveCount++;
                }
            }
            // Feedback nyata dari catatan BK (bobot 2x agar model belajar cepat dari kasus BK riil)
            if (isset($bkConfirmed[$pid]) && $total >= 2) {
                $featBk = $this->extractEwsFeatures(array_slice($recs, -12));
                if ($featBk) {
                    $samples[] = ['x' => $featBk['x'], 'y' => 1];
                    $samples[] = ['x' => $featBk['x'], 'y' => 1];
                    $positiveCount += 2;
                }
            }
        }

        // Prior weights (digunakan saat cold-start & sebagai titik regularisasi L2)
        $priorB = -2.2;
        $priorW = [3.8, 2.0, 3.4, 1.4, 1.6];

        $b = $priorB;
        $w = $priorW;
        $m = count($samples);
        $mode = 'cold_start';
        $accuracy = 0.0;

        if ($m >= 12 && $positiveCount > 0 && $positiveCount < $m) {
            // Batch Gradient Descent dengan L2 Regularization ke prior agar stabil di dataset kecil-menengah
            $lr = 0.25;
            $lambda = 0.03;
            $epochs = 250;
            for ($ep = 0; $ep < $epochs; $ep++) {
                $gradB = 0.0;
                $gradW = [0.0, 0.0, 0.0, 0.0, 0.0];
                foreach ($samples as $s) {
                    $z = $b;
                    for ($j = 0; $j < 5; $j++) {
                        $z += $w[$j] * $s['x'][$j];
                    }
                    $pred = 1.0 / (1.0 + exp(-max(-20.0, min(20.0, $z))));
                    $err = $pred - $s['y'];
                    $gradB += $err;
                    for ($j = 0; $j < 5; $j++) {
                        $gradW[$j] += $err * $s['x'][$j];
                    }
                }
                $b -= $lr * (($gradB / $m) + $lambda * ($b - $priorB));
                for ($j = 0; $j < 5; $j++) {
                    $w[$j] -= $lr * (($gradW[$j] / $m) + $lambda * ($w[$j] - $priorW[$j]));
                    // Jaga bobot risiko tetap positif & realistis
                    $w[$j] = max(0.15, min(8.0, $w[$j]));
                }
                $b = max(-5.0, min(0.5, $b));
            }
            $mode = 'auto_learned';
        }

        // Hitung akurasi pada dataset latih
        if ($m > 0) {
            $correct = 0;
            foreach ($samples as $s) {
                $z = $b;
                for ($j = 0; $j < 5; $j++) {
                    $z += $w[$j] * $s['x'][$j];
                }
                $prob = 1.0 / (1.0 + exp(-max(-20.0, min(20.0, $z))));
                $predLabel = $prob >= 0.5 ? 1 : 0;
                if ($predLabel === $s['y']) $correct++;
            }
            $accuracy = round(($correct / $m) * 100, 1);
        }

        $now = date('Y-m-d H:i:s');
        $stmt = $this->conn->prepare(
            "INSERT INTO ppg_ews_model_weights
                (model_name, bias, w_alfa_rate, w_absent_rate, w_alfa_streak, w_absent_streak, w_trend_drop, sample_count, positive_count, accuracy, mode, last_trained_at)
             VALUES ('ews_absensi_lr', ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE
                bias = VALUES(bias),
                w_alfa_rate = VALUES(w_alfa_rate),
                w_absent_rate = VALUES(w_absent_rate),
                w_alfa_streak = VALUES(w_alfa_streak),
                w_absent_streak = VALUES(w_absent_streak),
                w_trend_drop = VALUES(w_trend_drop),
                sample_count = VALUES(sample_count),
                positive_count = VALUES(positive_count),
                accuracy = VALUES(accuracy),
                mode = VALUES(mode),
                last_trained_at = VALUES(last_trained_at)"
        );
        $stmt->bind_param(
            "ddddddiidss",
            $b, $w[0], $w[1], $w[2], $w[3], $w[4],
            $m, $positiveCount, $accuracy, $mode, $now
        );
        $stmt->execute();

        return $this->getEwsModelState();
    }

    public static function getLastSundayNightTimestamp() {
        $tz = new DateTimeZone('Asia/Jakarta');
        $now = new DateTime('now', $tz);
        $dow = (int)$now->format('w'); // 0 = Minggu
        $target = clone $now;
        if ($dow === 0 && (int)$now->format('H') >= 21) {
            $target->setTime(21, 0, 0);
        } else {
            $daysBack = ($dow === 0) ? 7 : $dow;
            $target->modify("-{$daysBack} days");
            $target->setTime(21, 0, 0);
        }
        return $target->getTimestamp();
    }

    public static function getNextSundayNightFormatted() {
        $tz = new DateTimeZone('Asia/Jakarta');
        $now = new DateTime('now', $tz);
        $dow = (int)$now->format('w'); // 0 = Minggu
        $next = clone $now;
        if ($dow === 0 && (int)$now->format('H') < 21) {
            $next->setTime(21, 0, 0);
        } else {
            $daysAhead = ($dow === 0) ? 7 : (7 - $dow);
            $next->modify("+{$daysAhead} days");
            $next->setTime(21, 0, 0);
        }
        return $next->format('d M Y, H:i') . ' WIB';
    }

    private function buildAwsSolusiRekomendasi($feat, $jenjang, $isKhusus) {
        $isAnak = ($jenjang === 'paud' || strpos((string)$jenjang, 'sd_') === 0);
        $alfaStreak = (int)($feat['alfa_streak'] ?? 0);
        $alfa = (int)($feat['alfa'] ?? 0);
        $sakitIzin = (int)($feat['sakit'] ?? 0) + (int)($feat['izin'] ?? 0);
        $trendDrop = (float)($feat['trend_drop'] ?? 0);
        $persenHadir = (float)($feat['persen_hadir'] ?? 100);

        $solusi = [];
        if ($alfaStreak >= 2 || $alfa >= 3) {
            if ($isAnak) {
                $solusi[] = 'Hubungi orang tua/wali via WhatsApp untuk cek kendala antar-jemput atau kesehatan anak.';
            } else {
                $solusi[] = 'Jadwalkan konseling personal (pendekatan Silih Asih) untuk menggali kendala kehadiran & motivasi santri.';
            }
        }
        if ($trendDrop >= 0.25) {
            $solusi[] = 'Koordinasi dengan pengajar kelas untuk evaluasi metode belajar/kesesuaian jadwal serta beri pendampingan ringan.';
        }
        if ($sakitIzin >= 2 && $sakitIzin >= $alfa) {
            $solusi[] = 'Konfirmasi kondisi kesehatan/kesibukan santri dan berikan ringkasan materi yang tertinggal.';
        }
        if ($persenHadir < 65 && empty($solusi)) {
            $solusi[] = $isAnak
                ? 'Lakukan komunikasi hangat dengan orang tua dan berikan apresiasi kehadiran agar anak kembali semangat mengaji.'
                : 'Lakukan pembinaan bertahap bersama pengajar kelas dan pantau kehadiran pada 2 sesi berikutnya.';
        }
        if (empty($solusi)) {
            $solusi[] = $isKhusus
                ? 'Segera tindak lanjuti di Dashboard BK dan hubungi wali santri untuk konfirmasi.'
                : 'Pantau kehadiran pada 1–2 pertemuan berikutnya dan beri sapaan perhatian dari pengajar.';
        }
        return implode(' ', array_slice($solusi, 0, 2));
    }

    public function getEwsAbsensiMlData($days = 60) {
        $days = max(14, (int)$days);

        // Auto-belajar terjadwal setiap hari Minggu malam (21:00 WIB)
        $modelState = $this->getEwsModelState();
        $lastSundayNight = self::getLastSundayNightTimestamp();
        $lastTrainedTs = !empty($modelState['last_trained_at']) ? strtotime($modelState['last_trained_at']) : 0;
        if ($lastTrainedTs === 0 || $lastTrainedTs < $lastSundayNight) {
            $modelState = $this->trainEwsMlModel();
        }
        $modelState['next_scheduled_at'] = self::getNextSundayNightFormatted();

        // Ambil semua peserta aktif beserta kelas utama mereka
        $pesertaMap = [];
        $resP = $this->conn->query(
            "SELECT p.id, p.nama_lengkap, p.jenjang, p.kelompok, p.nama_orangtua, p.no_hp_orangtua,
                    (SELECT j.nama_kelas FROM ppg_kelas_anggota ka INNER JOIN ppg_jadwal j ON j.id = ka.jadwal_id WHERE ka.peserta_id = p.id LIMIT 1) AS nama_kelas
             FROM ppg_peserta p
             WHERE p.status = 'aktif'
             ORDER BY p.nama_lengkap ASC"
        );
        if ($resP) {
            while ($r = $resP->fetch_assoc()) {
                $pesertaMap[(int)$r['id']] = $r;
            }
        }
        if (empty($pesertaMap)) {
            return ['items' => [], 'summary' => ['khusus' => 0, 'waspada' => 0, 'aman' => 0, 'synced_bk' => 0], 'model' => $modelState];
        }

        // Ambil riwayat absensi harian + mingguan kronologis per peserta dalam rentang hari
        $history = [];
        $resA = $this->conn->query(
            "SELECT peserta_id, tanggal, status_kehadiran
             FROM ppg_absensi
             WHERE tanggal >= DATE_SUB(CURDATE(), INTERVAL {$days} DAY)
             ORDER BY peserta_id ASC, tanggal ASC"
        );
        if ($resA) {
            while ($a = $resA->fetch_assoc()) {
                $pid = (int)$a['peserta_id'];
                if (isset($pesertaMap[$pid])) {
                    $history[$pid][] = $a;
                }
            }
        }
        $this->appendWeeklyAttendanceHistory($history, $days, $pesertaMap);

        // Cek peserta yang sudah punya catatan BK terbuka (baru/dipantau) kategori kehadiran
        $openBkMap = [];
        $resBk = $this->conn->query(
            "SELECT id, peserta_id, status FROM ppg_bk_catatan
             WHERE kategori = 'kehadiran' AND status IN ('baru', 'dipantau')"
        );
        if ($resBk) {
            while ($bk = $resBk->fetch_assoc()) {
                $openBkMap[(int)$bk['peserta_id']] = $bk;
            }
        }

        $items = [];
        $summary = ['khusus' => 0, 'waspada' => 0, 'aman' => 0, 'synced_bk' => 0];
        $b = (float)$modelState['bias'];
        $w = [
            (float)$modelState['w_alfa_rate'],
            (float)$modelState['w_absent_rate'],
            (float)$modelState['w_alfa_streak'],
            (float)$modelState['w_absent_streak'],
            (float)$modelState['w_trend_drop'],
        ];

        foreach ($pesertaMap as $pid => $p) {
            $records = $history[$pid] ?? [];
            $feat = $this->extractEwsFeatures($records);
            if (!$feat) {
                $summary['aman']++;
                continue;
            }

            $n = $feat['n'];
            $hadir = $feat['hadir'];
            $izin = $feat['izin'];
            $sakit = $feat['sakit'];
            $alfa = $feat['alfa'];
            $alfaStreak = $feat['alfa_streak'];
            $absentStreak = $feat['absent_streak'];
            $trendDrop = $feat['trend_drop'];
            $persenHadir = $feat['persen_hadir'];

            // Prediksi Skor Risiko ML menggunakan bobot terlatih (Auto-Learned Logistic Regression)
            $z = $b;
            for ($j = 0; $j < 5; $j++) {
                $z += $w[$j] * $feat['x'][$j];
            }
            $riskScore = (int)round((1.0 / (1.0 + exp(-max(-20.0, min(20.0, $z))))) * 100);

            // Klasifikasi Kategori EWS
            $isKhusus = ($riskScore >= 65) || ($alfa >= 3) || ($alfaStreak >= 2);
            $isWaspada = !$isKhusus && (($riskScore >= 40) || ($alfa >= 2) || ($trendDrop >= 0.30));

            if (!$isKhusus && !$isWaspada) {
                $summary['aman']++;
                continue;
            }

            $alasan = [];
            if ($alfaStreak >= 2) $alasan[] = "{$alfaStreak}x alfa berturut-turut";
            elseif ($alfa >= 2) $alasan[] = "{$alfa}x alfa dalam {$n} sesi";
            elseif ($alfa === 1) $alasan[] = "1x alfa";
            if ($absentStreak >= 2 && $alfaStreak < 2) $alasan[] = "{$absentStreak}x tidak hadir beruntun";
            if ($trendDrop >= 0.25) $alasan[] = 'tren kehadiran turun ' . round($trendDrop * 100) . '%';
            if ($persenHadir < 65) $alasan[] = "kehadiran rendah ({$persenHadir}%)";
            if (empty($alasan)) $alasan[] = "pola ketidakhadiran meningkat";

            $kategoriEws = $isKhusus ? 'khusus' : 'waspada';
            if ($isKhusus) $summary['khusus']++;
            else $summary['waspada']++;

            $rekomendasiSolusi = $this->buildAwsSolusiRekomendasi($feat, $p['jenjang'], $isKhusus);
            $inBk = isset($openBkMap[$pid]);

            // Otomatis kirim ke Dashboard BK jika masuk Kategori Khusus & belum ada tiket BK terbuka
            if ($isKhusus && !$inBk) {
                $judulBk = "[AWS Machine Learning] Risiko Kehadiran Tinggi ({$riskScore}%)";
                $deskBk = "Deteksi otomatis AWS (Alert Warning System) Machine Learning: " . implode(', ', $alasan) .
                          ". Total {$n} sesi terakhir: Hadir {$hadir}, Izin {$izin}, Sakit {$sakit}, Alfa {$alfa} (Kehadiran {$persenHadir}%).";
                $tindakBk = "Rekomendasi AWS Machine Learning: " . $rekomendasiSolusi;
                $savedBk = $this->saveBkCatatan([
                    'peserta_id' => $pid,
                    'tanggal' => date('Y-m-d'),
                    'kategori' => 'kehadiran',
                    'tingkat_prioritas' => 'tinggi',
                    'judul_masalah' => $judulBk,
                    'deskripsi_masalah' => $deskBk,
                    'tindak_lanjut' => $tindakBk,
                    'status' => 'baru',
                    'dicatat_oleh' => 'ews_ml',
                ], 0);
                if ($savedBk) {
                    $inBk = true;
                    $openBkMap[$pid] = ['status' => 'baru'];
                    $summary['synced_bk']++;
                }
            }

            $items[] = [
                'peserta_id' => $pid,
                'nama_lengkap' => $p['nama_lengkap'],
                'jenjang' => $p['jenjang'],
                'nama_kelas' => $p['nama_kelas'] ?: ($p['kelompok'] ?: 'Belum masuk kelas'),
                'nama_orangtua' => $p['nama_orangtua'] ?? '',
                'no_hp_orangtua' => $p['no_hp_orangtua'] ?? '',
                'total_sesi' => $n,
                'hadir' => $hadir,
                'izin' => $izin,
                'sakit' => $sakit,
                'alfa' => $alfa,
                'persen_hadir' => $persenHadir,
                'risk_score' => $riskScore,
                'kategori_ews' => $kategoriEws,
                'alasan' => implode(' · ', $alasan),
                'rekomendasi_solusi' => $rekomendasiSolusi,
                'in_bk' => $inBk,
            ];
        }

        usort($items, function($a, $b) {
            if ($a['risk_score'] === $b['risk_score']) {
                return $b['alfa'] <=> $a['alfa'];
            }
            return $b['risk_score'] <=> $a['risk_score'];
        });

        return ['items' => $items, 'summary' => $summary, 'model' => $modelState];
    }

    // ==================== SETTINGS / TEMPLATE WA ====================

    public function getSetting($key, $default = '') {
        $stmt = $this->conn->prepare("SELECT setting_value FROM ppg_settings WHERE setting_key = ? LIMIT 1");
        $stmt->bind_param("s", $key);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        if ($row && $row['setting_value'] !== null && trim((string)$row['setting_value']) !== '') {
            return (string)$row['setting_value'];
        }
        return $default;
    }

    public function saveSetting($key, $value) {
        $stmt = $this->conn->prepare(
            "INSERT INTO ppg_settings (setting_key, setting_value) VALUES (?, ?)
             ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)"
        );
        $stmt->bind_param("ss", $key, $value);
        return $stmt->execute();
    }

    // ==================== BK (BIMBINGAN KONSELING) ====================

    public function getBkCatatan($status = '', $prioritas = '', $kategori = '', $jenjang = '') {
        $sql = "SELECT b.*, p.nama_lengkap, p.jenjang, p.kelompok, p.nama_orangtua, p.no_hp_orangtua,
                       (SELECT GROUP_CONCAT(DISTINCT j.nama_kelas SEPARATOR ', ')
                        FROM ppg_kelas_anggota ka
                        INNER JOIN ppg_jadwal j ON j.id = ka.jadwal_id
                        WHERE ka.peserta_id = p.id) AS nama_kelas_santri,
                       (SELECT GROUP_CONCAT(DISTINCT pg.nama_lengkap SEPARATOR ', ')
                        FROM ppg_kelas_anggota ka
                        INNER JOIN ppg_jadwal j ON j.id = ka.jadwal_id
                        INNER JOIN ppg_pengajar pg ON pg.id = j.pengajar_id
                        WHERE ka.peserta_id = p.id) AS nama_pengajar_kelas
                FROM ppg_bk_catatan b
                INNER JOIN ppg_peserta p ON p.id = b.peserta_id
                WHERE 1=1";
        $params = [];
        $types = '';

        if ($status !== '' && in_array($status, ['baru', 'dipantau', 'selesai'], true)) {
            $sql .= " AND b.status = ?";
            $params[] = $status;
            $types .= 's';
        }
        if ($prioritas !== '' && in_array($prioritas, ['rendah', 'sedang', 'tinggi'], true)) {
            $sql .= " AND b.tingkat_prioritas = ?";
            $params[] = $prioritas;
            $types .= 's';
        }
        if ($kategori !== '' && in_array($kategori, ['kehadiran', 'sikap_akhlak', 'belajar_materi', 'keluarga', 'sosial', 'lainnya'], true)) {
            $sql .= " AND b.kategori = ?";
            $params[] = $kategori;
            $types .= 's';
        }
        if ($jenjang !== '' && in_array($jenjang, self::validJenjangList(false), true)) {
            $sql .= " AND p.jenjang = ?";
            $params[] = $jenjang;
            $types .= 's';
        }

        $sql .= " ORDER BY FIELD(b.status, 'baru', 'dipantau', 'selesai'), FIELD(b.tingkat_prioritas, 'tinggi', 'sedang', 'rendah'), b.tanggal DESC, b.id DESC";

        $stmt = $this->conn->prepare($sql);
        if (!empty($params)) {
            $stmt->bind_param($types, ...$params);
        }
        $stmt->execute();
        $res = $stmt->get_result();
        $rows = [];
        while ($row = $res->fetch_assoc()) {
            $rows[] = $row;
        }
        return $rows;
    }

    public function saveBkCatatan($data, $id = 0) {
        if ($id > 0) {
            $stmt = $this->conn->prepare(
                "UPDATE ppg_bk_catatan
                 SET peserta_id=?, tanggal=?, kategori=?, tingkat_prioritas=?, judul_masalah=?, deskripsi_masalah=?, tindak_lanjut=?, status=?
                 WHERE id=?"
            );
            $stmt->bind_param(
                "isssssssi",
                $data['peserta_id'],
                $data['tanggal'],
                $data['kategori'],
                $data['tingkat_prioritas'],
                $data['judul_masalah'],
                $data['deskripsi_masalah'],
                $data['tindak_lanjut'],
                $data['status'],
                $id
            );
            return $stmt->execute();
        }

        $stmt = $this->conn->prepare(
            "INSERT INTO ppg_bk_catatan (peserta_id, tanggal, kategori, tingkat_prioritas, judul_masalah, deskripsi_masalah, tindak_lanjut, status, dicatat_oleh)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)"
        );
        $stmt->bind_param(
            "issssssss",
            $data['peserta_id'],
            $data['tanggal'],
            $data['kategori'],
            $data['tingkat_prioritas'],
            $data['judul_masalah'],
            $data['deskripsi_masalah'],
            $data['tindak_lanjut'],
            $data['status'],
            $data['dicatat_oleh']
        );
        return $stmt->execute();
    }

    public function saveBkReplyToPengajar($id, $balasan, $oleh, $status = '') {
        $id = (int)$id;
        if ($id <= 0) return false;
        if ($status !== '' && in_array($status, ['baru', 'dipantau', 'selesai'], true)) {
            $stmt = $this->conn->prepare(
                "UPDATE ppg_bk_catatan SET balasan_pengajar = ?, balasan_oleh = ?, balasan_at = NOW(), status = ? WHERE id = ?"
            );
            $stmt->bind_param("sssi", $balasan, $oleh, $status, $id);
        } else {
            $stmt = $this->conn->prepare(
                "UPDATE ppg_bk_catatan SET balasan_pengajar = ?, balasan_oleh = ?, balasan_at = NOW() WHERE id = ?"
            );
            $stmt->bind_param("ssi", $balasan, $oleh, $id);
        }
        return $stmt->execute();
    }

    public function getBkBalasanUntukPengajar($pengajarId = 0, $username = '') {
        $pengajarId = (int)$pengajarId;
        $username = trim((string)$username);
        $sql = "SELECT DISTINCT b.*, p.nama_lengkap, p.jenjang,
                       (SELECT GROUP_CONCAT(DISTINCT j2.nama_kelas SEPARATOR ', ')
                        FROM ppg_kelas_anggota ka2
                        INNER JOIN ppg_jadwal j2 ON j2.id = ka2.jadwal_id
                        WHERE ka2.peserta_id = p.id) AS nama_kelas_santri
                FROM ppg_bk_catatan b
                INNER JOIN ppg_peserta p ON p.id = b.peserta_id
                LEFT JOIN ppg_kelas_anggota ka ON ka.peserta_id = p.id
                LEFT JOIN ppg_jadwal j ON j.id = ka.jadwal_id
                WHERE b.balasan_pengajar IS NOT NULL AND TRIM(b.balasan_pengajar) != ''";
        $params = [];
        $types = '';
        if ($pengajarId > 0 && $username !== '') {
            $sql .= " AND (j.pengajar_id = ? OR b.dicatat_oleh = ?)";
            $params[] = $pengajarId;
            $params[] = $username;
            $types .= 'is';
        } elseif ($pengajarId > 0) {
            $sql .= " AND j.pengajar_id = ?";
            $params[] = $pengajarId;
            $types .= 'i';
        } elseif ($username !== '') {
            $sql .= " AND b.dicatat_oleh = ?";
            $params[] = $username;
            $types .= 's';
        }
        $sql .= " ORDER BY b.balasan_at DESC, b.id DESC LIMIT 30";

        $stmt = $this->conn->prepare($sql);
        if (!empty($params)) {
            $stmt->bind_param($types, ...$params);
        }
        $stmt->execute();
        $res = $stmt->get_result();
        $rows = [];
        while ($row = $res->fetch_assoc()) {
            $rows[] = $row;
        }
        return $rows;
    }

    public function deleteBkCatatan($id) {
        $stmt = $this->conn->prepare("DELETE FROM ppg_bk_catatan WHERE id = ?");
        $stmt->bind_param("i", $id);
        return $stmt->execute();
    }

    public function getBkKehadiranPerhatian($bulan = '', $jenjang = '', $minAlfa = 1, $maxPersenHadir = 75) {
        $bulanVal = preg_match('/^\d{4}-\d{2}$/', $bulan) ? $bulan : date('Y-m');
        $sql = "SELECT p.id AS peserta_id, p.nama_lengkap, p.jenjang, p.kelompok, p.nama_orangtua, p.no_hp_orangtua,
                    COUNT(a.id) AS total_pertemuan,
                    SUM(a.status_kehadiran = 'hadir') AS hadir,
                    SUM(a.status_kehadiran = 'izin') AS izin,
                    SUM(a.status_kehadiran = 'sakit') AS sakit,
                    SUM(a.status_kehadiran = 'alfa') AS alfa,
                    MAX(CASE WHEN a.status_kehadiran = 'alfa' THEN a.tanggal ELSE NULL END) AS alfa_terakhir
                FROM ppg_peserta p
                INNER JOIN ppg_absensi a ON a.peserta_id = p.id AND DATE_FORMAT(a.tanggal, '%Y-%m') = ?
                WHERE p.status = 'aktif'";
        $params = [$bulanVal];
        $types = 's';

        if ($jenjang !== '' && in_array($jenjang, self::validJenjangList(false), true)) {
            $sql .= " AND p.jenjang = ?";
            $params[] = $jenjang;
            $types .= 's';
        }

        $sql .= " GROUP BY p.id
                  HAVING SUM(a.status_kehadiran = 'alfa') >= ?
                      OR (COUNT(a.id) > 0 AND (SUM(a.status_kehadiran = 'hadir') / COUNT(a.id) * 100) < ?)
                  ORDER BY alfa DESC, (SUM(a.status_kehadiran = 'hadir') / COUNT(a.id)) ASC, p.nama_lengkap ASC";
        $params[] = (int)$minAlfa;
        $params[] = (int)$maxPersenHadir;
        $types .= 'ii';

        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $res = $stmt->get_result();
        $rows = [];
        while ($row = $res->fetch_assoc()) {
            $rows[] = $row;
        }
        return $rows;
    }

    public function getBkStats($bulan = '') {
        $stats = [
            'baru' => 0,
            'dipantau' => 0,
            'selesai' => 0,
            'perhatian_kehadiran' => 0,
        ];
        $res = $this->conn->query("SELECT status, COUNT(*) AS jml FROM ppg_bk_catatan GROUP BY status");
        if ($res) {
            while ($row = $res->fetch_assoc()) {
                $stats[$row['status']] = (int)$row['jml'];
            }
        }
        $perhatian = $this->getBkKehadiranPerhatian($bulan ?: date('Y-m'), '', 1, 75);
        $stats['perhatian_kehadiran'] = count($perhatian);
        return $stats;
    }

    public function getPesertaByPengajar($pengajarId) {
        $stmt = $this->conn->prepare(
            "SELECT DISTINCT p.id, p.nama_lengkap, p.jenjang, p.kelompok
             FROM ppg_jadwal j
             INNER JOIN ppg_kelas_anggota ka ON ka.jadwal_id = j.id
             INNER JOIN ppg_peserta p ON p.id = ka.peserta_id
             WHERE j.pengajar_id = ? AND p.status = 'aktif'
             ORDER BY " . self::jenjangOrderSql('p.jenjang') . ", p.nama_lengkap ASC"
        );
        $stmt->bind_param("i", $pengajarId);
        $stmt->execute();
        $res = $stmt->get_result();
        $rows = [];
        while ($row = $res->fetch_assoc()) {
            $rows[] = $row;
        }
        return $rows;
    }

    public function getBkCatatanByPelapor($username) {
        $stmt = $this->conn->prepare(
            "SELECT b.*, p.nama_lengkap, p.jenjang, p.kelompok
             FROM ppg_bk_catatan b
             INNER JOIN ppg_peserta p ON p.id = b.peserta_id
             WHERE b.dicatat_oleh = ?
             ORDER BY b.tanggal DESC, b.id DESC
             LIMIT 100"
        );
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $res = $stmt->get_result();
        $rows = [];
        while ($row = $res->fetch_assoc()) {
            $rows[] = $row;
        }
        return $rows;
    }

    // ==================== DASHBOARD STATS ====================

    public function getDashboardStats() {
        $stats = [
            'total_peserta_aktif' => 0,
            'by_jenjang' => [
                'paud' => 0,
                'sd_1' => 0, 'sd_2' => 0, 'sd_3' => 0, 'sd_4' => 0, 'sd_5' => 0, 'sd_6' => 0,
                'smp_7' => 0, 'smp_8' => 0, 'smp_9' => 0,
                'sma_10' => 0, 'sma_11' => 0, 'sma_12' => 0,
                'remaja' => 0,
                'pra_nikah' => 0,
            ],
            'total_pengajar_aktif' => 0,
            'total_jadwal_aktif' => 0,
            'persen_hadir_bulan_ini' => 0,
            'total_absensi_bulan_ini' => 0,
        ];

        $res = $this->conn->query("SELECT jenjang, COUNT(*) AS jml FROM ppg_peserta WHERE status = 'aktif' GROUP BY jenjang");
        if ($res) {
            while ($row = $res->fetch_assoc()) {
                $k = $row['jenjang'];
                if ($k === 'usia_dini') $k = 'paud';
                if ($k === 'pra_remaja') $k = 'smp_7';
                $jml = (int)$row['jml'];
                if (isset($stats['by_jenjang'][$k])) {
                    $stats['by_jenjang'][$k] += $jml;
                }
                $stats['total_peserta_aktif'] += $jml;
            }
        }

        $resPengajar = $this->conn->query("SELECT COUNT(*) AS jml FROM ppg_pengajar WHERE status = 'aktif'");
        if ($resPengajar) {
            $stats['total_pengajar_aktif'] = (int)$resPengajar->fetch_assoc()['jml'];
        }

        $resJadwal = $this->conn->query("SELECT COUNT(*) AS jml FROM ppg_jadwal WHERE aktif = 1");
        if ($resJadwal) {
            $stats['total_jadwal_aktif'] = (int)$resJadwal->fetch_assoc()['jml'];
        }

        $bulanIni = date('Y-m');
        $stmtAbs = $this->conn->prepare(
            "SELECT COUNT(*) AS total, SUM(status_kehadiran = 'hadir') AS hadir
             FROM ppg_absensi WHERE DATE_FORMAT(tanggal, '%Y-%m') = ?"
        );
        $stmtAbs->bind_param("s", $bulanIni);
        $stmtAbs->execute();
        $absRow = $stmtAbs->get_result()->fetch_assoc();
        $totalAbs = (int)($absRow['total'] ?? 0);
        $hadirAbs = (int)($absRow['hadir'] ?? 0);

        // Gabungkan juga dari rekap absensi mingguan bulan ini
        $stmtWk = $this->conn->prepare(
            "SELECT COALESCE(SUM(jumlah_hadir + jumlah_izin + jumlah_sakit + jumlah_alfa), 0) AS total,
                    COALESCE(SUM(jumlah_hadir), 0) AS hadir
             FROM ppg_absensi_mingguan
             WHERE DATE_FORMAT(minggu_selesai, '%Y-%m') = ? OR DATE_FORMAT(minggu_mulai, '%Y-%m') = ?"
        );
        $stmtWk->bind_param("ss", $bulanIni, $bulanIni);
        $stmtWk->execute();
        $wkRow = $stmtWk->get_result()->fetch_assoc();
        $totalAbs += (int)($wkRow['total'] ?? 0);
        $hadirAbs += (int)($wkRow['hadir'] ?? 0);

        $stats['total_absensi_bulan_ini'] = $totalAbs;
        $stats['persen_hadir_bulan_ini'] = $totalAbs > 0 ? round(($hadirAbs / $totalAbs) * 100, 1) : 0;

        return $stats;
    }
}
?>
