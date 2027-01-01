<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

// Tambahkan Content Security Policy (CSP) untuk melindungi seluruh halaman termasuk form input
header("Content-Security-Policy: default-src 'self'; script-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net https://cdnjs.cloudflare.com; style-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net https://cdnjs.cloudflare.com https://fonts.googleapis.com; font-src 'self' https://fonts.gstatic.com https://cdnjs.cloudflare.com; img-src 'self' data: blob:; connect-src 'self'; frame-src 'none'; object-src 'none'; base-uri 'self'; form-action 'self';");
header("X-Content-Type-Options: nosniff");
header("X-Frame-Options: SAMEORIGIN");
header("X-XSS-Protection: 1; mode=block");

// Fungsi untuk mendapatkan base URL (sama dengan di AdminController)
function getBaseUrl() {
    $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http";
    $host = $_SERVER['HTTP_HOST'];
    $scriptDir = dirname($_SERVER['SCRIPT_NAME']);
    return $protocol . "://" . $host . rtrim($scriptDir, '/') . '/';
}

// Fungsi untuk memproses URL gambar agar kompatibel dengan semua lingkungan
function processImageUrl($url) {
    if (empty($url)) return '';

    $imagePath = parse_url($url, PHP_URL_PATH);
    if (is_string($imagePath)) {
        $normalizedImagePath = '/' . ltrim($imagePath, '/');
        $uploadsPosition = strpos($normalizedImagePath, '/uploads/');
        if ($uploadsPosition !== false) {
            $query = parse_url($url, PHP_URL_QUERY);
            $fragment = parse_url($url, PHP_URL_FRAGMENT);
            $localUrl = substr($normalizedImagePath, $uploadsPosition + 1);
            if (is_string($query) && $query !== '') {
                $localUrl .= '?' . $query;
            }
            if (is_string($fragment) && $fragment !== '') {
                $localUrl .= '#' . $fragment;
            }

            return $localUrl;
        }
    }
    
    // Jika URL sudah merupakan URL eksternal (http/https), kembalikan apa adanya
    if (preg_match('~^https?://~i', $url)) {
        return $url;
    }
    
    // Jika URL relatif, gabungkan dengan base URL
    return getBaseUrl() . ltrim($url, '/');
}

/**
 * Website Pondok Pesantren - PHP Native + Bootstrap 5 + MySQL
 * 
 * PETUNJUK SETUP DATABASE:
 * 1. Buat database di MySQL/MariaDB dengan nama `db_pesantren`.
 * 2. Eksekusi file SQL yang disertakan di bagian bawah komentar ini, 
 *    atau biarkan skrip membuat sampel data otomatis jika DB terhubung.
 * 
 * SKEMA DATABASE SQL (Simpan/Jalankan di phpMyAdmin / MySQL CLI):
 * -------------------------------------------------------------
 * CREATE DATABASE IF NOT EXISTS `db_pesantren` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
 * USE `db_pesantren`;
 * 
 * CREATE TABLE IF NOT EXISTS `hero_slider` (
 *   `id` INT AUTO_INCREMENT PRIMARY KEY,
 *   `judul` VARCHAR(255) NOT NULL,
 *   `deskripsi` TEXT NOT NULL,
 *   `gambar_url` VARCHAR(255) NOT NULL,
 *   `urutan` INT DEFAULT 0
 * ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
 * 
 * INSERT INTO `hero_slider` (`judul`, `deskripsi`, `gambar_url`, `urutan`) VALUES
 * ('Selamat Datang di Pondok Pesantren Auliya', 'Mencetak Generasi Rabbani yang Unggul dalam Ilmu Agama dan Teknologi.', 'https://images.unsplash.com/photo-1542810634-71277d95dcbb?auto=format&fit=crop&w=1200&q=80', 1),
 * ('Pendidikan Berbasis Al-Qur\'an & Modern', 'Kurikulum terpadu menggabungkan Salafiyah dan Formal dengan fasilitas modern.', 'https://images.unsplash.com/photo-1584551246679-0daf3d275d0f?auto=format&fit=crop&w=1200&q=80', 2),
 * ('Penerimaan Santri Baru (PSB)', 'Pendaftaran tahun ajaran baru telah dibuka. Dapatkan beasiswa bagi santri berprestasi.', 'https://images.unsplash.com/photo-1577896851231-70ef18881754?auto=format&fit=crop&w=1200&q=80', 3);
 * 
 * CREATE TABLE IF NOT EXISTS `guru` (
 *   `id` INT AUTO_INCREMENT PRIMARY KEY,
 *   `nama` VARCHAR(150) NOT NULL,
 *   `gelar` VARCHAR(50),
 *   `jabatan_bidang` VARCHAR(100) NOT NULL,
 *   `pendidikan` VARCHAR(150),
 *   `foto_url` VARCHAR(255) NOT NULL
 * ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
 * 
 * INSERT INTO `guru` (`nama`, `gelar`, `jabatan_bidang`, `pendidikan`, `foto_url`) VALUES
 * ('KH. Ahmad Dahlan', 'Lc., M.A.', 'Pengajar Tafsir & Hadits', 'Universitas Al-Azhar, Kairo', 'https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?auto=format&fit=crop&w=500&q=80'),
 * ('Ustadz Muhammad Ridwan', 'S.Pd.I.', 'Pengajar Fiqih & Nahwu', 'UIN Syarif Hidayatullah', 'https://images.unsplash.com/photo-1500648767791-00dcc994a43e?auto=format&fit=crop&w=500&q=80'),
 * ('Ustadzah Fatimah Azzahra', 'M.Pd.', 'Pengajar Tahfizh Al-Qur\'an', 'LIPIA Jakarta', 'https://images.unsplash.com/photo-1573496359142-b8d87734a5a2?auto=format&fit=crop&w=500&q=80'),
 * ('Ustadz Abdullah Hasibuan', 'S.H.I.', 'Pengajar Aqidah Akhlak', 'STDI Imam Syafi\'i', 'https://images.unsplash.com/photo-1472099645785-5658abf4ff4e?auto=format&fit=crop&w=500&q=80');
 * 
 * CREATE TABLE IF NOT EXISTS `pengurus` (
 *   `id` INT AUTO_INCREMENT PRIMARY KEY,
 *   `nama` VARCHAR(150) NOT NULL,
 *   `jabatan` VARCHAR(100) NOT NULL,
 *   `kontak` VARCHAR(50),
 *   `foto_url` VARCHAR(255) NOT NULL,
 *   `kategori` ENUM('Pimpinan', 'Harian', 'Divisi') DEFAULT 'Harian'
 * ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
 * 
 * INSERT INTO `pengurus` (`nama`, `jabatan`, `kontak`, `foto_url`, `kategori`) VALUES
 * ('KH. Abdullah Syukri', 'Pimpinan Pondok Pesantren', '0812-3456-7890', 'https://images.unsplash.com/photo-1534528741775-53994a69daeb?auto=format&fit=crop&w=500&q=80', 'Pimpinan'),
 * ('Ustadz Yusuf Mansur', 'Ketua Yayasan', '0812-3456-7891', 'https://images.unsplash.com/photo-1506794778202-cad84cf45f1d?auto=format&fit=crop&w=500&q=80', 'Pimpinan'),
 * ('Ust. Arif Rahman', 'Sekretaris General', '0812-3456-7892', 'https://images.unsplash.com/photo-1519085360753-af0119f7cbe7?auto=format&fit=crop&w=500&q=80', 'Harian'),
 * ('Hj. Siti Aminah', 'Bendahara Utama', '0812-3456-7893', 'https://images.unsplash.com/photo-1580489944761-15a19d654956?auto=format&fit=crop&w=500&q=80', 'Harian'),
 * ('Ust. Hamzah Haz', 'Kepala Pengasuhan Santri', '0812-3456-7894', 'https://images.unsplash.com/photo-1522075469751-3a6694fb2f61?auto=format&fit=crop&w=500&q=80', 'Divisi'),
 * ('Ust. Zulkifli Hasan', 'Kabid Sarana & Prasarana', '0812-3456-7895', 'https://images.unsplash.com/photo-1501196354995-cbb51c65aaea?auto=format&fit=crop&w=500&q=80', 'Divisi');
 * 
 * CREATE TABLE IF NOT EXISTS `admin_users` (
 *   `id` INT AUTO_INCREMENT PRIMARY KEY,
 *   `username` VARCHAR(50) NOT NULL UNIQUE,
 *   `password` VARCHAR(255) NOT NULL,
 *   `nama_lengkap` VARCHAR(150) NOT NULL,
 *   `email` VARCHAR(100) NOT NULL,
 *   `last_login` DATETIME NULL
 * ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
 * 
 * INSERT INTO `admin_users` (`username`, `password`, `nama_lengkap`, `email`) VALUES
 * ('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Administrator', 'admin@auliya.ac.id');
 * Password default: password
 * -------------------------------------------------------------
 */

// Inisialisasi Variable Data
$sliders = [];
$guru_list = [];
$pengurus_list = [];
$alumni_list = [];
$managed_gallery_photos = [];
$news_list = [];
$db_connected = false;
$conn = null;

if (empty($_SESSION['alumni_csrf_token'])) {
    $_SESSION['alumni_csrf_token'] = bin2hex(random_bytes(32));
}

// Mencoba koneksi ke database MySQL
try {
    require_once __DIR__ . '/config/database.php';
    $database = new Database();
    $conn = $database->getConnection();
    $db_connected = true;
    
    // Fetch Hero Slider
    $res_slider = $conn->query("SELECT * FROM hero_slider ORDER BY urutan ASC");
    if ($res_slider && $res_slider->num_rows > 0) {
        while ($row = $res_slider->fetch_assoc()) {
            $sliders[] = $row;
        }
    }
    
    // Fetch Data Guru
    $res_guru = $conn->query("SELECT * FROM guru ORDER BY id ASC");
    if ($res_guru && $res_guru->num_rows > 0) {
        while ($row = $res_guru->fetch_assoc()) {
            $guru_list[] = $row;
        }
    }
    
    // Fetch Data Pengurus
    $res_pengurus = $conn->query("SELECT * FROM pengurus ORDER BY id ASC");
    if ($res_pengurus && $res_pengurus->num_rows > 0) {
        while ($row = $res_pengurus->fetch_assoc()) {
            $pengurus_list[] = $row;
        }
    }

    $res_alumni = $conn->query("SELECT nama_lengkap, lokasi_tugas, kesan_saat_mondok, foto_url, foto_tampil_publik FROM alumni WHERE tampil_publik = 1 AND status_approval = 1 ORDER BY created_at DESC LIMIT 12");
    if ($res_alumni) {
        while ($row = $res_alumni->fetch_assoc()) {
            $alumni_list[] = $row;
        }
    }

    $res_gallery = $conn->query("SELECT caption, image_url FROM photo_gallery ORDER BY created_at DESC, id DESC");
    if ($res_gallery) {
        while ($row = $res_gallery->fetch_assoc()) {
            $managed_gallery_photos[] = $row;
        }
    }

    $res_news = $conn->query(
        "SELECT id, title, summary, body, image_url, created_at FROM news WHERE is_published = 1 ORDER BY created_at DESC, id DESC"
    );
    if ($res_news) {
        while ($row = $res_news->fetch_assoc()) {
            $news_list[] = $row;
        }
    }
} catch (Exception $e) {
    $db_connected = false;
}

$gallery_photos = [];
// Tidak perlu lagi mengelompokkan berdasarkan kategori
$pengurus_simple = [];
foreach ($pengurus_list as $pengurus) {
    $pengurus_simple[] = $pengurus;
}

foreach ($alumni_list as $alumni) {
    if (!empty($alumni['foto_tampil_publik']) && !empty($alumni['foto_url'])) {
        $gallery_photos[] = [
            'foto_url' => $alumni['foto_url'],
            'nama_lengkap' => $alumni['nama_lengkap']
        ];
    }
}
foreach ($managed_gallery_photos as $galleryPhoto) {
    $gallery_photos[] = [
        'foto_url' => $galleryPhoto['image_url'],
        'nama_lengkap' => $galleryPhoto['caption']
    ];
}
if (count($gallery_photos) > 24) {
    $gallery_photos = array_slice($gallery_photos, 0, 24);
}

if (isset($_POST['alumni_submit'])) {
    $notice = ['success' => false, 'message' => ''];
    $csrfToken = $_POST['alumni_csrf_token'] ?? null;

    if (!is_string($csrfToken) || !hash_equals($_SESSION['alumni_csrf_token'], $csrfToken)) {
        $notice['message'] = 'Sesi formulir tidak valid. Muat ulang halaman lalu coba kembali.';
    } elseif (!$db_connected || !$conn) {
        $notice['message'] = 'Penyimpanan alumni sedang tidak tersedia. Silakan coba beberapa saat lagi.';
    } else {
        $fields = [
            'nama_lengkap',
            'lokasi_saat_ini',
            'kesan_pesan',
            'lokasi_tugas',
            'kesan_saat_mondok',
            'kesan_saat_tugas',
            'no_hp'
        ];
        $alumni = [];
        foreach ($fields as $field) {
            $input = trim((string)($_POST[$field] ?? ''));
            // Sanitasi semua input untuk mencegah XSS dan karakter berbahaya
            $alumni[$field] = htmlspecialchars($input, ENT_QUOTES, 'UTF-8');
            
            // Validasi tambahan untuk nomor HP
            if ($field === 'no_hp' && !preg_match('/^08[0-9]{8,15}$/', $alumni[$field])) {
                $notice['message'] = 'Nomor HP tidak valid. Harus dimulai dengan 08 dan memiliki 10-17 digit.';
                $missingField = true;
                break;
            }
            // Validasi tambahan untuk text yang tidak boleh mengandung tag HTML
            if (in_array($field, ['kesan_pesan', 'kesan_saat_mondok', 'kesan_saat_tugas']) && strlen($alumni[$field]) > 1000) {
                $notice['message'] = 'Teks kesan maksimal 1000 karakter.';
                $missingField = true;
                break;
            }
        }

        $missingField = false;
        foreach ($fields as $field) {
            if ($alumni[$field] === '') {
                $missingField = true;
                break;
            }
        }

        if ($missingField) {
            $notice['message'] = 'Semua kolom bertanda wajib harus diisi.';
        } elseif (($_POST['persetujuan_privasi'] ?? '') !== '1') {
            $notice['message'] = 'Mohon setujui penggunaan data alumni sebelum mengirim formulir.';
        } elseif (strlen($alumni['nama_lengkap']) > 150 || strlen($alumni['no_hp']) > 30) {
            $notice['message'] = 'Nama maksimal 150 karakter dan nomor HP maksimal 30 karakter.';
        } else {
            $publicConsent = isset($_POST['persetujuan_publikasi']) && $_POST['persetujuan_publikasi'] === '1' ? 1 : 0;
            $publicPhotoConsent = isset($_POST['persetujuan_foto_publikasi']) && $_POST['persetujuan_foto_publikasi'] === '1' ? 1 : 0;
            $photoUrl = null;
            $photoPath = null;
            // Cek apakah ada file base64 dari frontend (sudah di-compress)
            $compressedPhotoBase64 = $_POST['foto_alumni_compressed'] ?? null;
            $originalPhoto = $_FILES['foto_alumni'] ?? null;

            // Prioritaskan file yang sudah di-compress dari frontend
            if (!empty($compressedPhotoBase64)) {
                // Proses file base64 yang sudah di-resize di browser
                if (preg_match('/^data:image\/(\w+);base64,/', $compressedPhotoBase64, $type)) {
                    $mimeType = 'image/' . $type[1];
                    $mimeTypes = [
                        'image/jpeg' => 'jpg',
                        'image/png' => 'png',
                        'image/webp' => 'webp'
                    ];
                    
                    if (isset($mimeTypes[$mimeType])) {
                        // Hapus prefix data URI
                        $imageData = substr($compressedPhotoBase64, strpos($compressedPhotoBase64, ',') + 1);
                        $imageData = base64_decode($imageData);
                        
                        if ($imageData !== false) {
                            $uploadDirectory = __DIR__ . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'alumni' . DIRECTORY_SEPARATOR;
                            // Cek dan buat folder jika belum ada
                            if (!is_dir($uploadDirectory)) {
                                if (!mkdir($uploadDirectory, 0755, true)) {
                                    $notice['message'] = 'Folder penyimpanan foto tidak dapat dibuat. Periksa izin direktori di server cloud.';
                                }
                            }
                            // Cek apakah folder bisa ditulisi
                            if (is_writable($uploadDirectory)) {
                                $filename = bin2hex(random_bytes(16)) . '.' . $mimeTypes[$mimeType];
                                $photoPath = $uploadDirectory . $filename;
                                $photoUrl = 'uploads/alumni/' . $filename;
                                
                                // Simpan file gambar
                                if (file_put_contents($photoPath, $imageData) === false) {
                                    $notice['message'] = 'Foto gagal disimpan. Silakan coba kembali.';
                                    $photoPath = null;
                                    $photoUrl = null;
                                }
                            }
                        }
                    }
                }
            } 
            // Fallback jika tidak ada base64, gunakan upload file biasa
            elseif ($originalPhoto && $originalPhoto['error'] !== UPLOAD_ERR_NO_FILE) {
                if ($originalPhoto['error'] !== UPLOAD_ERR_OK) {
                    $notice['message'] = 'Upload foto gagal. Pastikan ukuran file tidak melebihi 5 MB.';
                } elseif ($originalPhoto['size'] > 5000000) {
                    $notice['message'] = 'Ukuran foto maksimal 5 MB. Foto akan di-resize otomatis jika melebihi 3 MB.';
                } else {
                    $mimeTypes = [
                        'image/jpeg' => 'jpg',
                        'image/png' => 'png',
                        'image/webp' => 'webp'
                    ];
                    $fileInfo = new finfo(FILEINFO_MIME_TYPE);
                    $mimeType = $fileInfo->file($originalPhoto['tmp_name']);

                    if (!isset($mimeTypes[$mimeType])) {
                        $notice['message'] = 'Foto harus berformat JPG, PNG, atau WEBP.';
                    } else {
                        $uploadDirectory = __DIR__ . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'alumni' . DIRECTORY_SEPARATOR;
                        if (!is_dir($uploadDirectory)) {
                            if (!mkdir($uploadDirectory, 0755, true)) {
                                $notice['message'] = 'Folder penyimpanan foto tidak dapat dibuat. Periksa izin direktori di server cloud.';
                            }
                        }
                        if (is_writable($uploadDirectory)) {
                            $filename = bin2hex(random_bytes(16)) . '.' . $mimeTypes[$mimeType];
                            $photoPath = $uploadDirectory . $filename;
                            $photoUrl = 'uploads/alumni/' . $filename;
                            
                            // Langsung pindahkan file karena sudah di-resize di browser
                            if (!move_uploaded_file($originalPhoto['tmp_name'], $photoPath)) {
                                $notice['message'] = 'Foto gagal disimpan. Silakan coba kembali.';
                                $photoPath = null;
                                $photoUrl = null;
                            }
                        }
                    }
                }
            }

            // Jika hanya ada error terkait foto (foto opsional), tetap izinkan insert data tanpa foto
            $photoRelatedErrors = [
                'Folder penyimpanan foto tidak dapat dibuat',
                'Folder uploads/alumni tidak dapat ditulisi',
                'Ekstensi GD tidak aktif',
                'Foto gagal disimpan',
                'Upload foto gagal',
                'Ukuran foto maksimal 5 MB',
                'Foto harus berformat'
            ];
            
            $isOnlyPhotoError = false;
            if (!empty($notice['message'])) {
                $isOnlyPhotoError = true;
                foreach ($photoRelatedErrors as $photoErr) {
                    if (strpos($notice['message'], $photoErr) === false) {
                        $isOnlyPhotoError = false;
                        break;
                    }
                }
                // Hapus foto jika ada error agar tidak tersisa file temporary
                if ($photoPath && is_file($photoPath)) {
                    unlink($photoPath);
                }
                $photoUrl = null; // Reset foto URL jika ada error foto
            }
            
            // Jalankan proses insert jika tidak ada error, atau hanya ada error terkait foto (foto opsional)
            if (empty($notice['message']) || $isOnlyPhotoError) {
                try {
                    // Tambahkan pengecekan koneksi database
                    if (!$conn) {
                        throw new Exception("Koneksi database tidak tersedia");
                    }
                    
                    $stmt = $conn->prepare("INSERT INTO alumni (
                        nama_lengkap, lokasi_saat_ini, kesan_pesan, lokasi_tugas,
                        kesan_saat_mondok, kesan_saat_tugas, foto_url, no_hp, tampil_publik,
                        foto_tampil_publik, status_approval
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                    
                    if (!$stmt) {
                        throw new Exception("Prepare statement gagal: " . $conn->error);
                    }
                    
                    $status_approval = 0; // Status 0 = pending, perlu di-approve admin
                    $stmt->bind_param(
                        'ssssssssiii',
                        $alumni['nama_lengkap'],
                        $alumni['lokasi_saat_ini'],
                        $alumni['kesan_pesan'],
                        $alumni['lokasi_tugas'],
                        $alumni['kesan_saat_mondok'],
                        $alumni['kesan_saat_tugas'],
                        $photoUrl,
                        $alumni['no_hp'],
                        $publicConsent,
                        $publicPhotoConsent,
                        $status_approval
                    );
                    
                    if (!$stmt->execute()) {
                        throw new Exception("Execute gagal: " . $stmt->error);
                    }
                    
                    // Jika hanya error foto, tetap tampilkan pesan sukses tapi tambahkan catatan
                    if ($isOnlyPhotoError) {
                        $notice['success'] = true;
                        $notice['message'] = 'Terima kasih, data alumni berhasil disimpan (tanpa foto) dan menunggu admin untuk menyetujui sebelum ditampilkan. Catatan: ' . $notice['message'];
                    } else {
                        $notice['success'] = true;
                        $notice['message'] = 'Terima kasih, data alumni berhasil disimpan dan menunggu admin untuk menyetujui sebelum ditampilkan.';
                    }
                    $_SESSION['alumni_csrf_token'] = bin2hex(random_bytes(32));
                } catch (Throwable $e) {
                    error_log('Alumni submission failed: ' . $e->getMessage());
                    $notice['success'] = false;
                    $notice['message'] = 'Data alumni belum berhasil disimpan. Silakan coba kembali. Error: ' . $e->getMessage();
                    if ($photoPath && is_file($photoPath)) {
                        unlink($photoPath);
                    }
                }
            } else {
                // Jika ada pesan error yang sudah ada, pastikan success tetap false
                $notice['success'] = false;
            }
        }
    }

    $_SESSION['alumni_notice'] = $notice;
    header('Location: index.php#alumni');
    exit;
}

$alumniNotice = $_SESSION['alumni_notice'] ?? null;
unset($_SESSION['alumni_notice']);

// Data Fallback jika Database belum terhubung / kosong
if (empty($sliders)) {
    $sliders = [
        [
            'judul' => 'Selamat Datang di Pondok Pesantren Auliya',
            'deskripsi' => 'Mencetak Generasi Rabbani yang Unggul dalam Ilmu Agama, Moral, dan Teknologi.',
            'gambar_url' => 'https://images.unsplash.com/photo-1542810634-71277d95dcbb?auto=format&fit=crop&w=1200&q=80'
        ],
        [
            'judul' => 'Pendidikan Berbasis Al-Qur\'an & Al-Hadist',
            'deskripsi' => 'Mengkaji khazanah keislaman klasik (salaf) dipadukan dengan kurikulum nasional modern.',
            'gambar_url' => 'https://images.unsplash.com/photo-1584551246679-0daf3d275d0f?auto=format&fit=crop&w=1200&q=80'
        ],
        [
            'judul' => 'Penerimaan Santri Baru (PSB) Online',
            'deskripsi' => 'Pendaftaran santri baru tahun ajaran 2026/2027 telah dibuka. Bergabunglah bersama kami.',
            'gambar_url' => 'https://images.unsplash.com/photo-1577896851231-70ef18881754?auto=format&fit=crop&w=1200&q=80'
        ]
    ];
}

if (empty($guru_list)) {
    $guru_list = [
        ['nama' => 'KH. Ahmad Dahlan', 'gelar' => 'Lc., M.A.', 'jabatan_bidang' => 'Pengajar Tafsir & Hadits', 'pendidikan' => 'S2 Universitas Al-Azhar, Kairo', 'foto_url' => 'https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?auto=format&fit=crop&w=500&q=80'],
        ['nama' => 'Ustadz Muhammad Ridwan', 'gelar' => 'S.Pd.I.', 'jabatan_bidang' => 'Pengajar Fiqih & Nahwu', 'pendidikan' => 'S1 UIN Syarif Hidayatullah', 'foto_url' => 'https://images.unsplash.com/photo-1500648767791-00dcc994a43e?auto=format&fit=crop&w=500&q=80'],
        ['nama' => 'Ustadzah Fatimah Azzahra', 'gelar' => 'M.Pd.', 'jabatan_bidang' => 'Pengajar Tahfizh Al-Qur\'an', 'pendidikan' => 'S2 LIPIA Jakarta', 'foto_url' => 'https://images.unsplash.com/photo-1573496359142-b8d87734a5a2?auto=format&fit=crop&w=500&q=80'],
        ['nama' => 'Ustadz Abdullah Hasibuan', 'gelar' => 'S.H.I.', 'jabatan_bidang' => 'Pengajar Aqidah Akhlak', 'pendidikan' => 'S1 STDI Imam Syafi\'i', 'foto_url' => 'https://images.unsplash.com/photo-1472099645785-5658abf4ff4e?auto=format&fit=crop&w=500&q=80'],
    ];
}

if (empty($pengurus_list)) {
    $pengurus_list = [
        ['nama' => 'KH. Abdullah Syukri', 'jabatan' => 'Pimpinan Utama Pesantren', 'kontak' => '0812-3456-7890', 'foto_url' => 'https://images.unsplash.com/photo-1534528741775-53994a69daeb?auto=format&fit=crop&w=500&q=80', 'kategori' => 'Pimpinan'],
        ['nama' => 'Ustadz Yusuf Mansur', 'jabatan' => 'Ketua Yayasan', 'kontak' => '0812-3456-7891', 'foto_url' => 'https://images.unsplash.com/photo-1506794778202-cad84cf45f1d?auto=format&fit=crop&w=500&q=80', 'kategori' => 'Pimpinan'],
        ['nama' => 'Ust. Arif Rahman', 'jabatan' => 'Sekretaris General', 'kontak' => '0812-3456-7892', 'foto_url' => 'https://images.unsplash.com/photo-1519085360753-af0119f7cbe7?auto=format&fit=crop&w=500&q=80', 'kategori' => 'Harian'],
        ['nama' => 'Hj. Siti Aminah', 'jabatan' => 'Bendahara Utama', 'kontak' => '0812-3456-7893', 'foto_url' => 'https://images.unsplash.com/photo-1580489944761-15a19d654956?auto=format&fit=crop&w=500&q=80', 'kategori' => 'Harian'],
        ['nama' => 'Ust. Hamzah Haz', 'jabatan' => 'Kepala Pengasuhan Santri', 'kontak' => '0812-3456-7894', 'foto_url' => 'https://images.unsplash.com/photo-1522075469751-3a6694fb2f61?auto=format&fit=crop&w=500&q=80', 'kategori' => 'Divisi'],
        ['nama' => 'Ust. Zulkifli Hasan', 'jabatan' => 'Kabid Sarana & Prasarana', 'kontak' => '0812-3456-7895', 'foto_url' => 'https://images.unsplash.com/photo-1501196354995-cbb51c65aaea?auto=format&fit=crop&w=500&q=80', 'kategori' => 'Divisi']
    ];
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pondok Pesantren Auliya</title>
    <!-- Bootstrap 5 CSS CDN -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- FontAwesome CDN -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Amiri:ital,wght@0,400;0,700;1,400&family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <style>
        :root {
            --primary-color: #0f5132;
            --secondary-color: #198754;
            --accent-color: #ffc107;
            --dark-color: #1a252f;
            --light-bg: #f8f9fa;
        }

        body {
            font-family: 'Poppins', sans-serif;
            color: #333;
            background-color: #fff;
        }

        .arabic-text {
            font-family: 'Amiri', serif;
        }

        /* Navbar Custom */
        .navbar {
            box-shadow: 0 2px 15px rgba(0,0,0,0.1);
            background-color: #ffffff;
        }
        .navbar-brand {
            font-weight: 700;
            color: var(--primary-color) !important;
        }
        .nav-link {
            font-weight: 500;
            color: var(--dark-color);
            margin: 0 8px;
            transition: all 0.3s;
        }
        .nav-link:hover, .nav-link.active {
            color: var(--secondary-color) !important;
        }

        /* Hero Carousel */
        .carousel-item {
            height: 85vh;
            min-height: 480px;
            background-size: cover;
            background-position: center;
            position: relative;
        }
        .carousel-item::before {
            content: "";
            position: absolute;
            top: 0; left: 0; right: 0; bottom: 0;
            background: linear-gradient(to bottom, rgba(15, 81, 50, 0.6), rgba(0, 0, 0, 0.75));
        }
        .carousel-caption {
            bottom: 25%;
            z-index: 2;
        }
        .carousel-caption h1 {
            font-size: 2.8rem;
            font-weight: 700;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.5);
        }
        .hero-tagline {
            position: absolute;
            right: 12%;
            bottom: 1.5rem;
            left: 12%;
            z-index: 2;
            margin: 0;
            padding: 0.75rem 1rem;
            border-radius: 0.5rem;
            background: rgba(0, 0, 0, 0.28);
            color: #fff;
            font-size: clamp(0.95rem, 2vw, 1.15rem);
            font-weight: 600;
            letter-spacing: 0.01em;
            text-align: center;
            text-shadow: 0 1px 3px rgba(0, 0, 0, 0.7);
        }
        @media (max-width: 576px) {
            .hero-tagline {
                right: 10%;
                bottom: 1rem;
                left: 10%;
                padding: 0.5rem 0.6rem;
                font-size: 0.9rem;
            }
        }

        /* Card Section Styling */
        .section-title {
            position: relative;
            margin-bottom: 3rem;
            font-weight: 700;
            color: var(--primary-color);
        }
        .section-title::after {
            content: '';
            display: block;
            width: 70px;
            height: 4px;
            background: var(--accent-color);
            margin: 10px auto 0;
            border-radius: 2px;
        }

        .card-custom {
            border: none;
            border-radius: 12px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.06);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            overflow: hidden;
            height: 100%;
        }
        .card-custom:hover {
            transform: translateY(-8px);
            box-shadow: 0 12px 30px rgba(0,0,0,0.12);
        }
        .card-img-wrapper {
            height: 260px;
            overflow: hidden;
            position: relative;
        }
        .card-img-wrapper img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.5s ease;
        }
        .card-custom:hover .card-img-wrapper img {
            transform: scale(1.08);
        }

        .badge-kategori {
            position: absolute;
            top: 15px;
            right: 15px;
            background-color: var(--primary-color);
            color: #fff;
            padding: 6px 14px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 500;
        }

        /* Footer */
        footer {
            background-color: var(--dark-color);
            color: #bbb;
        }
        footer h5 {
            color: #fff;
            font-weight: 600;
        }
        footer a {
            color: #bbb;
            text-decoration: none;
            transition: 0.3s;
        }
        footer a:hover {
            color: var(--accent-color);
        }

        /* DB status in footer */
        .db-status {
            font-size: 0.85rem;
        }
        .alumni-gallery {
            overflow: hidden;
            padding: 0.5rem 0.25rem 1rem;
        }
        .alumni-gallery-track {
            display: flex;
            width: max-content;
        }
        .alumni-gallery-track.is-moving {
            animation: horizontal-track-scroll 35s linear infinite;
        }
        .alumni-gallery:hover .alumni-gallery-track,
        .alumni-gallery:focus-within .alumni-gallery-track {
            animation-play-state: paused;
        }
        .alumni-stories {
            overflow: hidden;
            padding: 0.5rem 0.25rem 1rem;
        }
        .alumni-stories-track {
            display: flex;
            width: max-content;
        }
        .alumni-stories-track.is-moving {
            animation: horizontal-track-scroll 60s linear infinite;
        }
        .alumni-stories:hover .alumni-stories-track,
        .alumni-stories:focus-within .alumni-stories-track {
            animation-play-state: paused;
        }
        .alumni-stories-set {
            display: flex;
            flex: 0 0 auto;
            gap: 1.5rem;
            padding-right: 1.5rem;
        }
        .people-carousel {
            overflow: hidden;
            padding: 0.5rem 0.25rem 1rem;
        }
        .people-carousel-track {
            display: flex;
            width: max-content;
        }
        .people-carousel-track.is-moving {
            animation: horizontal-track-scroll 50s linear infinite;
        }
        .people-carousel:hover .people-carousel-track,
        .people-carousel:focus-within .people-carousel-track {
            animation-play-state: paused;
        }
        .people-carousel-set {
            display: flex;
            flex: 0 0 auto;
            align-items: stretch;
            gap: 1.5rem;
            padding-right: 1.5rem;
        }
        .people-carousel-card {
            flex: 0 0 300px;
            max-width: calc(100vw - 3rem);
        }
        .alumni-story-card {
            flex: 0 0 320px;
            max-width: calc(100vw - 3rem);
        }
        .alumni-gallery-set {
            display: flex;
            flex: 0 0 auto;
            gap: 1rem;
            padding-right: 1rem;
        }
        @keyframes horizontal-track-scroll {
            to {
                transform: translateX(-50%);
            }
        }
        .alumni-gallery-item {
            flex: 0 0 auto;
            width: 140px;
            color: inherit;
            text-decoration: none;
        }
        .alumni-gallery-item img {
            width: 140px;
            height: 170px;
            object-fit: cover;
            transition: transform 0.2s ease;
        }
        .alumni-gallery-item:hover img,
        .alumni-gallery-item:focus-visible img {
            transform: scale(1.04);
        }
        @media (prefers-reduced-motion: reduce) {
            .alumni-gallery-track.is-moving,
            .alumni-stories-track.is-moving,
            .people-carousel-track.is-moving {
                animation: none;
            }
        }
    </style>
</head>
<body>

    <!-- Header / Navbar -->
    <nav class="navbar navbar-expand-lg sticky-top navbar-light">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center" href="#">
                <img src="config/auliya.jpeg" alt="Logo Pondok Pesantren Auliya" width="40" height="40" class="me-2" style="object-fit: contain;">
                <span>Auliya</span>
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto align-items-center">
                    <li class="nav-item"><a class="nav-link active" href="#hero">Beranda</a></li>
                    <li class="nav-item"><a class="nav-link" href="#profil">Profil</a></li>
                    <li class="nav-item"><a class="nav-link" href="#guru">Susunan Guru</a></li>
                    <li class="nav-item"><a class="nav-link" href="#pengurus">Pengurus</a></li>
                    <li class="nav-item"><a class="nav-link" href="#alumni">Alumni</a></li>
                    <li class="nav-item"><a class="nav-link" href="tracking_form.php" data-bs-toggle="modal" data-bs-target="#trackingTokenModal">Tracking Santri</a></li>
                    <li class="nav-item"><a class="nav-link" href="#kontak">Kontak</a></li>
                    <li class="nav-item ms-lg-2 mt-2 mt-lg-0">
                        <a class="btn btn-sm btn-success rounded-pill px-3 fw-semibold" href="ppg.php" title="Dashboard Khusus Pengajian PPG (Usia Dini - Remaja)">
                            <i class="fas fa-book-open-reader me-1"></i>Pengajian PPG
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- FITUR 1: Landing Page dengan Hero Slider -->
    <section id="hero">
        <div id="heroCarousel" class="carousel slide carousel-fade" data-bs-ride="carousel">
            <div class="carousel-indicators">
                <?php foreach ($sliders as $index => $slider): ?>
                    <button type="button" data-bs-target="#heroCarousel" data-bs-slide-to="<?= $index ?>" class="<?= $index === 0 ? 'active' : '' ?>"></button>
                <?php endforeach; ?>
            </div>
            <div class="carousel-inner">
                <?php foreach ($sliders as $index => $slider): ?>
                    <div class="carousel-item <?= $index === 0 ? 'active' : '' ?>" style="background-image: url('<?= htmlspecialchars(processImageUrl($slider['gambar_url'])) ?>');">
                        <p class="hero-tagline">Berperan aktif jadi Penjaga Alim Faqih berAhlaqul Karimah dan Mandiri</p>
                    </div>
                <?php endforeach; ?>
            </div>
            <button class="carousel-control-prev" type="button" data-bs-target="#heroCarousel" data-bs-slide="prev">
                <span class="carousel-control-prev-icon"></span>
            </button>
            <button class="carousel-control-next" type="button" data-bs-target="#heroCarousel" data-bs-slide="next">
                <span class="carousel-control-next-icon"></span>
            </button>
        </div>
    </section>

    <!-- Berita & Cerita Kegiatan -->
    <section id="berita" class="py-5">
        <div class="container py-4">
            <div class="text-center">
                <h2 class="section-title">Berita &amp; Cerita Kegiatan</h2>
                <p class="text-muted mb-5">Cerita lebih lengkap tentang kegiatan dan perkembangan Pondok Pesantren Auliya.</p>
            </div>
            <?php if (empty($news_list)): ?>
                <div class="alert alert-info text-center">Belum ada berita untuk ditampilkan.</div>
            <?php else: ?>
                <div class="row g-4">
                    <?php foreach ($news_list as $news): ?>
                    <div class="col-12">
                        <?php
                        $newsBody = (string)$news['body'];
                        preg_match('/^.{0,150}/us', $newsBody, $newsPreviewMatches);
                        $newsPreview = $newsPreviewMatches[0] ?? substr($newsBody, 0, 320);
                        $hasMoreNews = strlen($newsPreview) < strlen($newsBody);
                        $newsModalId = 'newsDetailModal' . (int)$news['id'];
                        ?>
                        <article class="card card-custom border-0">
                            <div class="row g-0 align-items-stretch">
                                <?php if (!empty($news['image_url'])): ?>
                                <div class="col-lg-5">
                                    <img
                                        src="<?= htmlspecialchars(processImageUrl($news['image_url']), ENT_QUOTES, 'UTF-8') ?>"
                                        class="w-100"
                                        style="height: 280px; object-fit: cover;"
                                        alt="<?= htmlspecialchars($news['title'], ENT_QUOTES, 'UTF-8') ?>"
                                        loading="lazy">
                                </div>
                                <?php endif; ?>
                                <div class="<?= !empty($news['image_url']) ? 'col-lg-7' : 'col-12' ?>">
                                    <div class="card-body p-4 p-lg-5">
                                        <span class="badge bg-success mb-3">Cerita Kegiatan</span>
                                        <h3 class="card-title text-success"><?= htmlspecialchars($news['title'], ENT_QUOTES, 'UTF-8') ?></h3>
                                        <?php if (!empty($news['summary'])): ?>
                                            <p class="text-muted"><?= nl2br(htmlspecialchars($news['summary'], ENT_QUOTES, 'UTF-8')) ?></p>
                                        <?php endif; ?>
                                        <p class="card-text mb-2">
                                            <?= nl2br(htmlspecialchars($newsPreview, ENT_QUOTES, 'UTF-8')) ?><?= $hasMoreNews ? '...' : '' ?>
                                        </p>
                                        <?php if ($hasMoreNews): ?>
                                            <button type="button" class="btn btn-outline-success btn-sm mt-2"
                                                    data-bs-toggle="modal" data-bs-target="#<?= $newsModalId ?>">
                                                Lanjutkan baca
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </article>
                        <?php if ($hasMoreNews): ?>
                        <div class="modal fade" id="<?= $newsModalId ?>" tabindex="-1"
                             aria-labelledby="<?= $newsModalId ?>Label" aria-hidden="true">
                            <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg">
                                <div class="modal-content">
                                    <div class="modal-header">
                                        <h2 class="modal-title fs-5" id="<?= $newsModalId ?>Label">
                                            <?= htmlspecialchars($news['title'], ENT_QUOTES, 'UTF-8') ?>
                                        </h2>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                                    </div>
                                    <div class="modal-body">
                                        <?php if (!empty($news['image_url'])): ?>
                                            <img src="<?= htmlspecialchars(processImageUrl($news['image_url']), ENT_QUOTES, 'UTF-8') ?>"
                                                 class="w-100 rounded mb-3" style="height: 280px; object-fit: cover;"
                                                 alt="<?= htmlspecialchars($news['title'], ENT_QUOTES, 'UTF-8') ?>"
                                                 loading="lazy">
                                        <?php endif; ?>
                                        <?php if (!empty($news['summary'])): ?>
                                            <p class="text-muted"><?= nl2br(htmlspecialchars($news['summary'], ENT_QUOTES, 'UTF-8')) ?></p>
                                        <?php endif; ?>
                                        <div><?= nl2br(htmlspecialchars($newsBody, ENT_QUOTES, 'UTF-8')) ?></div>
                                    </div>
                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <!-- Sekilas Profil & Keunggulan -->
    <section id="profil" class="py-5 bg-light">
        <div class="container py-4">
            <div class="text-center">
                <h2 class="section-title">Mengapa Memilih Auliya?</h2>
                <p class="text-muted mb-5">Komitmen kami dalam membentuk generasi yang unggul, Alim Faqih berAkhlaqul karimah, dan Mandiri.</p>
            </div>
            <div class="row g-4">
                <div class="col-md-4">
                    <div class="card card-custom p-4 text-center">
                        <div class="mb-3 text-success">
                            <i class="fa-solid fa-book-quran fa-3x"></i>
                        </div>
                        <h4>Tafsir Al-Qur'an</h4>
                        <p class="text-muted">Program intensif Tafsir Al-Quran berdasarkan dengan sanad dan bimbingan ustaz berpengalaman.</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card card-custom p-4 text-center">
                        <div class="mb-3 text-success">
                            <i class="fa-solid fa-graduation-cap fa-3x"></i>
                        </div>
                        <h4>Kurikulum Terpadu</h4>
                        <p class="text-muted">Mengkombinasikan pendidikan Salafiyah dan kemandirian.</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card card-custom p-4 text-center">
                        <div class="mb-3 text-success">
                            <i class="fa-solid fa-earth-americas fa-3x"></i>
                        </div>
                        <h4>Ilmu Manajemen</h4>
                        <p class="text-muted">Program Manajemen yang mendukung dalam proses Pengajian .</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Daftar Guru -->
    <section id="guru" class="py-5">
        <div class="container py-4">
            <div class="text-center">
                <h2 class="section-title">Daftar Guru & Pengajar</h2>
                <p class="text-muted mb-5">Para pengajar yang akan membimbing santri dalam menuntut ilmu.</p>
            </div>
            <?php if (!empty($guru_list)): ?>
            <div class="people-carousel" aria-label="Daftar guru dan pengajar">
                <div class="people-carousel-track <?= count($guru_list) > 1 ? 'is-moving' : '' ?>">
                    <?php for ($copy = 0; $copy < (count($guru_list) > 1 ? 2 : 1); $copy++): ?>
                    <div class="people-carousel-set" <?= $copy > 0 ? 'aria-hidden="true"' : '' ?>>
                        <?php foreach ($guru_list as $guru): ?>
                        <article class="card card-custom people-carousel-card">
                            <div class="card-img-wrapper">
                                <img src="<?= htmlspecialchars(processImageUrl($guru['foto_url'])) ?>" class="card-img-top" alt="<?= htmlspecialchars($guru['nama']) ?>" loading="lazy">
                            </div>
                            <div class="card-body text-center">
                                <h5 class="card-title mb-1"><?= htmlspecialchars($guru['nama']) ?></h5>
                                <p class="card-text text-muted small mb-1"><?= htmlspecialchars($guru['gelar']) ?></p>
                                <p class="card-text text-success small fw-bold"><?= htmlspecialchars($guru['jabatan_bidang']) ?></p>
                                <p class="card-text text-muted small"><i class="fa-solid fa-graduation-cap me-1"></i> <?= htmlspecialchars($guru['pendidikan']) ?></p>
                            </div>
                        </article>
                        <?php endforeach; ?>
                    </div>
                    <?php endfor; ?>
                </div>
            </div>
            <?php else: ?>
            <div class="text-center text-muted">Data guru dan pengajar belum tersedia.</div>
            <?php endif; ?>
        </div>
    </section>

    <!-- Susunan Pengurus -->
    <section id="pengurus" class="py-5 bg-light">
        <div class="container py-4">
            <div class="text-center">
                <h2 class="section-title">Struktur Pengurus</h2>
                <p class="text-muted mb-5">Susunan pengurus yang mengelola operasional pondok pesantren.</p>
            </div>
            
            <h3 class="text-center mb-4 text-primary">Daftar Seluruh Pengurus</h3>
            <?php if (!empty($pengurus_simple)): ?>
            <div class="people-carousel mb-5" aria-label="Daftar seluruh pengurus pondok pesantren">
                <div class="people-carousel-track <?= count($pengurus_simple) > 1 ? 'is-moving' : '' ?>">
                    <?php for ($copy = 0; $copy < (count($pengurus_simple) > 1 ? 2 : 1); $copy++): ?>
                    <div class="people-carousel-set" <?= $copy > 0 ? 'aria-hidden="true"' : '' ?>>
                        <?php foreach ($pengurus_simple as $pengurus): ?>
                        <article class="card card-custom people-carousel-card">
                            <div class="card-img-wrapper">
                                <img src="<?= htmlspecialchars(processImageUrl($pengurus['foto_url'])) ?>" class="card-img-top" alt="<?= htmlspecialchars($pengurus['nama']) ?>" loading="lazy">
                            </div>
                            <div class="card-body text-center">
                                <h5 class="card-title mb-1"><?= htmlspecialchars($pengurus['nama']) ?></h5>
                                <p class="card-text text-success small fw-bold"><?= htmlspecialchars($pengurus['jabatan']) ?></p>
                                <p class="card-text text-muted small"><i class="fa-solid fa-phone me-1"></i> <?= htmlspecialchars($pengurus['kontak']) ?></p>
                            </div>
                        </article>
                        <?php endforeach; ?>
                    </div>
                    <?php endfor; ?>
                </div>
            </div>
            <?php else: ?>
            <div class="text-center text-muted mb-5">Data pengurus belum tersedia.</div>
            <?php endif; ?>
        </div>
    </section>

    <section id="alumni" class="py-5">
        <div class="container py-4">
            <div class="text-center">
                <h2 class="section-title">Pendataan Alumni</h2>
                <p class="text-muted mb-5">Bagikan kabar dan pengalaman Anda setelah mondok di Auliya.</p>
            </div>
            <div class="mb-5">
                <h3 class="text-center mb-4 text-success">Cerita Alumni</h3>
                <?php if (!empty($alumni_list)): ?>
                <div class="alumni-stories" aria-label="Cerita alumni">
                    <div class="alumni-stories-track <?= count($alumni_list) > 1 ? 'is-moving' : '' ?>">
                        <?php for ($copy = 0; $copy < (count($alumni_list) > 1 ? 2 : 1); $copy++): ?>
                        <div class="alumni-stories-set" <?= $copy > 0 ? 'aria-hidden="true"' : '' ?>>
                            <?php foreach ($alumni_list as $alumniCard): ?>
                            <article class="card card-custom alumni-story-card p-4">
                                <h5 class="card-title"><?= htmlspecialchars($alumniCard['nama_lengkap'], ENT_QUOTES, 'UTF-8') ?></h5>
                                <?php if (!empty($alumniCard['foto_tampil_publik']) && !empty($alumniCard['foto_url'])): ?>
                                <button
                                    type="button"
                                    class="border-0 bg-transparent p-0 mx-auto mb-3"
                                    data-bs-toggle="modal"
                                    data-bs-target="#alumniPhotoModal"
                                    data-bs-image="<?= htmlspecialchars(processImageUrl($alumniCard['foto_url']), ENT_QUOTES, 'UTF-8') ?>"
                                    data-bs-name="<?= htmlspecialchars($alumniCard['nama_lengkap'], ENT_QUOTES, 'UTF-8') ?>"
                                    aria-label="Perbesar foto <?= htmlspecialchars($alumniCard['nama_lengkap'], ENT_QUOTES, 'UTF-8') ?>"
                                    <?= $copy > 0 ? 'tabindex="-1"' : '' ?>
                                >
                                    <img
                                        src="<?= htmlspecialchars(processImageUrl($alumniCard['foto_url']), ENT_QUOTES, 'UTF-8') ?>"
                                        class="rounded-circle"
                                        alt="Foto <?= htmlspecialchars($alumniCard['nama_lengkap'], ENT_QUOTES, 'UTF-8') ?>"
                                        loading="lazy"
                                        style="width: 140px; height: 170px; object-fit: cover;"
                                    >
                                </button>
                                <?php endif; ?>
                                <p class="small text-success mb-2">
                                    <i class="fa-solid fa-location-dot me-1"></i>
                                    <?= htmlspecialchars($alumniCard['lokasi_tugas'], ENT_QUOTES, 'UTF-8') ?>
                                </p>
                                <p class="text-muted mb-0"><?= nl2br(htmlspecialchars($alumniCard['kesan_saat_mondok'], ENT_QUOTES, 'UTF-8')) ?></p>
                            </article>
                            <?php endforeach; ?>
                        </div>
                        <?php endfor; ?>
                    </div>
                </div>
                <?php else: ?>
                <div class="text-center text-muted">Belum ada cerita alumni yang dibagikan.</div>
                <?php endif; ?>
            </div>
            <?php if (!empty($gallery_photos)): ?>
            <div class="mb-5">
                <h3 class="text-center mb-3 text-success">Galeri Foto</h3>
                <div class="alumni-gallery" aria-label="Galeri foto">
                    <div class="alumni-gallery-track <?= count($gallery_photos) > 1 ? 'is-moving' : '' ?>">
                        <?php for ($copy = 0; $copy < (count($gallery_photos) > 1 ? 2 : 1); $copy++): ?>
                        <div class="alumni-gallery-set" <?= $copy > 0 ? 'aria-hidden="true"' : '' ?>>
                            <?php foreach ($gallery_photos as $alumniPhoto): ?>
                            <button
                                type="button"
                                class="alumni-gallery-item border-0 bg-transparent p-0 text-center"
                                data-bs-toggle="modal"
                                data-bs-target="#alumniPhotoModal"
                                data-bs-image="<?= htmlspecialchars(processImageUrl($alumniPhoto['foto_url']), ENT_QUOTES, 'UTF-8') ?>"
                                data-bs-name="<?= htmlspecialchars($alumniPhoto['nama_lengkap'], ENT_QUOTES, 'UTF-8') ?>"
                                aria-label="Perbesar foto <?= htmlspecialchars($alumniPhoto['nama_lengkap'], ENT_QUOTES, 'UTF-8') ?>"
                                <?= $copy > 0 ? 'tabindex="-1"' : '' ?>
                            >
                                <img
                                    src="<?= htmlspecialchars(processImageUrl($alumniPhoto['foto_url']), ENT_QUOTES, 'UTF-8') ?>"
                                    class="rounded"
                                    alt="Foto <?= htmlspecialchars($alumniPhoto['nama_lengkap'], ENT_QUOTES, 'UTF-8') ?>"
                                    loading="lazy"
                                >
                                <span class="d-block small mt-2 text-truncate"><?= htmlspecialchars($alumniPhoto['nama_lengkap'], ENT_QUOTES, 'UTF-8') ?></span>
                            </button>
                            <?php endforeach; ?>
                        </div>
                        <?php endfor; ?>
                    </div>
                </div>
            </div>
            <?php endif; ?>
            <div class="row justify-content-center">
                <div class="col-lg-10">
                    <div class="card card-custom p-4">
                        <?php if ($alumniNotice): ?>
                        <div class="alert alert-<?= $alumniNotice['success'] ? 'success' : 'danger' ?>" role="alert">
                            <?= htmlspecialchars($alumniNotice['message'], ENT_QUOTES, 'UTF-8') ?>
                        </div>
                        <?php endif; ?>

                        <form method="POST" action="index.php#alumni" enctype="multipart/form-data">
                            <input type="hidden" name="alumni_csrf_token" value="<?= htmlspecialchars($_SESSION['alumni_csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label for="alumniNama" class="form-label">Nama Lengkap *</label>
                                    <input type="text" id="alumniNama" name="nama_lengkap" class="form-control" maxlength="150" required pattern="^[a-zA-Z0-9\s.,'-]+$" title="Nama hanya boleh berisi huruf, angka, spasi, dan karakter . , ' -">
                                </div>
                                <div class="col-md-6">
                                    <label for="alumniHp" class="form-label">No. HP/WhatsApp *</label>
                                    <input type="tel" id="alumniHp" name="no_hp" class="form-control" maxlength="30" required pattern="^08[0-9]{8,15}$" title="Nomor HP harus dimulai dengan 08 dan memiliki 10-17 digit">
                                </div>
                                <div class="col-md-6">
                                    <label for="lokasiSaatIni" class="form-label">Lokasi Saat Ini *</label>
                                    <input type="text" id="lokasiSaatIni" name="lokasi_saat_ini" class="form-control" maxlength="255" placeholder="Kota/kabupaten dan provinsi" required pattern="^[a-zA-Z0-9\s.,'-]+$" title="Lokasi hanya boleh berisi huruf, angka, spasi, dan karakter . , ' -">
                                </div>
                                <div class="col-md-6">
                                    <label for="lokasiTugas" class="form-label">Lokasi Tugas *</label>
                                    <input type="text" id="lokasiTugas" name="lokasi_tugas" class="form-control" maxlength="255" placeholder="Tempat bekerja atau mengabdi" required pattern="^[a-zA-Z0-9\s.,'-]+$" title="Lokasi tugas hanya boleh berisi huruf, angka, spasi, dan karakter . , ' -">
                                </div>
                                <div class="col-md-6">
                                    <label for="kesanPesan" class="form-label">Kesan dan Pesan *</label>
                                    <textarea id="kesanPesan" name="kesan_pesan" class="form-control" rows="3" maxlength="1000" required pattern="^[^<>{}]*$" title="Kesan dan pesan tidak boleh mengandung tag HTML atau karakter berbahaya"></textarea>
                                </div>
                                <div class="col-md-6">
                                    <label for="kesanMondok" class="form-label">Kesan Saat Mondok *</label>
                                    <textarea id="kesanMondok" name="kesan_saat_mondok" class="form-control" rows="3" maxlength="1000" required pattern="^[^<>{}]*$" title="Kesan saat mondok tidak boleh mengandung tag HTML atau karakter berbahaya"></textarea>
                                </div>
                                <div class="col-12">
                                    <label for="kesanTugas" class="form-label">Kesan Saat Bertugas *</label>
                                    <textarea id="kesanTugas" name="kesan_saat_tugas" class="form-control" rows="3" maxlength="1000" required pattern="^[^<>{}]*$" title="Kesan saat bertugas tidak boleh mengandung tag HTML atau karakter berbahaya"></textarea>
                                </div>
                                <div class="col-md-6">
                                    <label for="fotoAlumni" class="form-label">Upload Foto</label>
                                    <div class="d-flex flex-column align-items-start">
                                        <label for="fotoAlumni" class="camera-label btn btn-outline-success rounded-circle p-3 mb-2" style="width: 80px; height: 80px; display: flex; align-items: center; justify-content: center; cursor: pointer;">
                                            <i class="fa-solid fa-camera fa-2x"></i>
                                        </label>
                                        <input type="file" id="fotoAlumni" name="foto_alumni" class="d-none" accept="image/*" capture="environment">
                                        <small class="form-text text-muted">Ambil foto langsung dengan kamera HP. Format yang didukung: JPG, PNG, atau WEBP. Foto akan di-resize otomatis jika ukuran melebihi 3 MB.</small>
                                        <div id="fotoPreview" class="mt-2 d-none">
                                            <img id="previewImage" src="" alt="Preview foto" class="img-fluid rounded" style="max-width: 200px; max-height: 200px; object-fit: cover;">
                                        </div>
                                    </div>
                                    <!-- Tambahkan library image compression via CDN -->
                                    <script src="https://cdnjs.cloudflare.com/ajax/libs/browser-image-compression/2.11.0/browser-image-compression.min.js"></script>
                                    <script>
                                        // Handle file input untuk resize otomatis sebelum upload
                                        document.addEventListener('DOMContentLoaded', function() {
                                            const fotoInput = document.getElementById('fotoAlumni');
                                            const compressedFileInput = document.createElement('input');
                                            compressedFileInput.type = 'hidden';
                                            compressedFileInput.name = 'foto_alumni_compressed';
                                            fotoInput.parentNode.appendChild(compressedFileInput);

                                            const options = {
                                                maxSizeMB: 3, // Maksimal 3MB setelah kompresi
                                                maxWidthOrHeight: 1920, // Resize jika lebar/tinggi lebih dari 1920px
                                                useWebp: false, // Pertahankan format asli
                                                fileType: 'auto',
                                                initialQuality: 0.85 // Kualitas 85%
                                            };

                                            if (fotoInput) {
                                                fotoInput.addEventListener('change', async function(e) {
                                                    const file = e.target.files[0];
                                                    if (!file) return;

                                                    // Cek ukuran file asli
                                                    if (file.size > 5 * 1024 * 1024) { // 5MB
                                                        alert('Ukuran file terlalu besar! Maksimal 5MB.');
                                                        fotoInput.value = '';
                                                        return;
                                                    }

                                                    // Validasi format file
                                                    const validTypes = ['image/jpeg', 'image/png', 'image/webp'];
                                                    if (!validTypes.includes(file.type)) {
                                                        alert('Format file tidak didukung! Hanya JPG, PNG, atau WEBP.');
                                                        fotoInput.value = '';
                                                        return;
                                                    }

                                                    try {
                                                        console.log('Memproses gambar...', file.size / 1024 / 1024 + 'MB');
                                                        
                                                        // Kompresi gambar jika >3MB
                                                         if (file.size > 3 * 1024 * 1024) {
                                                             const compressedFile = await browserImageCompression(file, options);
                                                             console.log('Gambar berhasil dikompresi:', compressedFile.size / 1024 / 1024 + 'MB');
                                                             
                                                             // Tambahkan preview foto setelah dipilih
                                                             const previewReader = new FileReader();
                                                             previewReader.onload = function(event) {
                                                                 const preview = document.getElementById('fotoPreview');
                                                                 const previewImage = document.getElementById('previewImage');
                                                                 preview.classList.remove('d-none');
                                                                 previewImage.src = event.target.result;
                                                             };
                                                             previewReader.readAsDataURL(compressedFile);
                                                             
                                                             // Konversi ke base64 untuk dikirim sebagai hidden input
                                                             const reader = new FileReader();
                                                             reader.onload = function(event) {
                                                                 compressedFileInput.value = event.target.result;
                                                             };
                                                             reader.readAsDataURL(compressedFile);
                                                         } else {
                                                             // Tambahkan preview foto setelah dipilih
                                                             const previewReader = new FileReader();
                                                             previewReader.onload = function(event) {
                                                                 const preview = document.getElementById('fotoPreview');
                                                                 const previewImage = document.getElementById('previewImage');
                                                                 preview.classList.remove('d-none');
                                                                 previewImage.src = event.target.result;
                                                             };
                                                             previewReader.readAsDataURL(file);
                                                             
                                                             // Jika <=3MB, kirim file asli
                                                             const reader = new FileReader();
                                                             reader.onload = function(event) {
                                                                 compressedFileInput.value = event.target.result;
                                                             };
                                                             reader.readAsDataURL(file);
                                                         }
                                                    } catch (error) {
                                                        console.error('Gagal memproses gambar:', error);
                                                        alert('Gagal memproses gambar. Silakan coba upload file dengan ukuran yang lebih kecil.');
                                                        fotoInput.value = '';
                                                        compressedFileInput.value = '';
                                                    }
                                                });
                                            }
                                        });
                                    </script>
                                </div>
                                <div class="col-12">
                                    <div class="form-check">
                                        <input type="checkbox" id="persetujuanPrivasi" name="persetujuan_privasi" value="1" class="form-check-input" required>
                                        <label for="persetujuanPrivasi" class="form-check-label">
                                            Saya setuju data ini disimpan untuk pendataan alumni dan keperluan komunikasi pesantren. Nomor HP dan lokasi saat ini tidak ditampilkan ke publik.
                                        </label>
                                    </div>
                                </div>
                                <div class="col-12">
                                    <div class="form-check">
                                        <input type="checkbox" id="persetujuanPublikasi" name="persetujuan_publikasi" value="1" class="form-check-input">
                                        <label for="persetujuanPublikasi" class="form-check-label">
                                            Saya setuju nama, kota lokasi tugas, dan kesan saat mondok ditampilkan pada kartu alumni di website.
                                        </label>
                                    </div>
                                </div>
                                <div class="col-12">
                                    <div class="form-check">
                                        <input type="checkbox" id="persetujuanFotoPublikasi" name="persetujuan_foto_publikasi" value="1" class="form-check-input">
                                        <label for="persetujuanFotoPublikasi" class="form-check-label">
                                            Saya setuju foto alumni ditampilkan pada kartu alumni. Persetujuan foto ini opsional.
                                        </label>
                                    </div>
                                </div>
                                <div class="col-12 text-center mt-4">
                                    <button type="submit" name="alumni_submit" value="1" class="btn btn-success btn-lg px-5 rounded-pill">
                                        <i class="fa-solid fa-paper-plane me-2"></i>Kirim Data Alumni
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <div class="modal fade" id="alumniPhotoModal" tabindex="-1" aria-labelledby="alumniPhotoModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-xl">
            <div class="modal-content bg-dark">
                <div class="modal-header border-0">
                    <h5 class="modal-title text-white" id="alumniPhotoModalLabel">Foto Alumni</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body text-center pt-0">
                    <img id="alumniPhotoPreview" src="" alt="" class="img-fluid rounded" style="max-height: 80vh;">
                </div>
            </div>
        </div>
    </div>

    <!-- Kontak & Footer -->
    <footer id="kontak" class="py-5">
        <div class="container">
            <div class="row g-4">
                <div class="col-lg-4">
                    <h5>Tentang Auliya</h5>
                    <p class="mt-3">Pondok Pesantren Auliya adalah lembaga pendidikan Islam yang berkomitmen mencetak generasi rabbani yang unggul dalam ilmu agama dan kemandirian.</p>
                   
                </div>
                <div class="col-lg-4">
                    <h5>Alamat</h5>
                    <p class="mt-3"><i class="fa-solid fa-location-dot me-2"></i> Jl. Irigasi RT04, RW06. Sukaseuri Purwakarta JawaBarat</p>
                   
                </div>
                <div class="col-lg-4">
                    <h5>Link Cepat</h5>
                    <ul class="list-unstyled mt-3">
                        <li class="mb-2"><a href="#hero">Beranda</a></li>
                        <li class="mb-2"><a href="#profil">Profil</a></li>
                        <li class="mb-2"><a href="#guru">Daftar Guru</a></li>
                        <li class="mb-2"><a href="#pengurus">Pengurus</a></li>
                        <li class="mb-2"><a href="#alumni">Pendataan Alumni</a></li>
                        <li class="mb-2"><a href="admin2021.php">Panel Admin</a></li>
                    </ul>
                </div>
            </div>
            <hr class="mt-4 border-secondary">
            <div class="row align-items-center g-2">
                <div class="col-md-8 text-center">
                    <p class="mb-0">&copy; 2026 Pondok Pesantren Auliya. All rights reserved.</p>
                </div>
                <div class="col-md-4 text-center text-md-end db-status">
                    <small>
                        Database:
                        <?php if ($db_connected): ?>
                            <span class="d-inline-flex align-items-center gap-1 text-success">
                                <span class="d-inline-block rounded-circle bg-success" style="width: 8px; height: 8px;" aria-hidden="true"></span>
                                Terhubung
                            </span>
                        <?php else: ?>
                            <span class="d-inline-flex align-items-center gap-1 text-danger">
                                <span class="d-inline-block rounded-circle bg-danger" style="width: 8px; height: 8px;" aria-hidden="true"></span>
                                Tidak terhubung
                            </span>
                        <?php endif; ?>
                    </small>
                </div>
            </div>
        </div>
    </footer>

    <!-- Bootstrap 5 JS CDN -->
    <div class="modal fade" id="trackingTokenModal" tabindex="-1" aria-labelledby="trackingTokenModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-sm">
            <form class="modal-content" method="GET" action="tracking_form.php">
                <div class="modal-header">
                    <h5 class="modal-title" id="trackingTokenModalLabel">Masukkan Token</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body text-center">
                    <input type="text" name="token" class="form-control form-control-lg text-center" inputmode="numeric" pattern="\d{6}" maxlength="6" placeholder="6 angka" autocomplete="off" required style="letter-spacing:.4rem">
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-success w-100">Masuk</button>
                </div>
            </form>
        </div>
    </div>
    <script>
        document.getElementById('trackingTokenModal').addEventListener('shown.bs.modal', function () {
            this.querySelector('input[name="token"]').focus();
        });
    </script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        (function() {
            function hideUnavailableImage(image) {
                image.style.display = 'none';

                const galleryItem = image.closest('.alumni-gallery-item');
                const alumniPhotoButton = image.closest('.alumni-story-card button');
                if (galleryItem || alumniPhotoButton) {
                    (galleryItem || alumniPhotoButton).style.display = 'none';
                }

                const newsImageColumn = image.closest('.col-lg-5');
                if (newsImageColumn) {
                    newsImageColumn.style.display = 'none';
                    const newsTextColumn = newsImageColumn.parentElement.querySelector('.col-lg-7');
                    if (newsTextColumn) {
                        newsTextColumn.classList.remove('col-lg-7');
                        newsTextColumn.classList.add('col-12');
                    }
                }

                const imageWrapper = image.closest('.card-img-wrapper');
                if (imageWrapper) {
                    imageWrapper.style.display = 'none';
                }
            }

            document.addEventListener('error', function(event) {
                if (event.target instanceof HTMLImageElement) {
                    hideUnavailableImage(event.target);
                }
            }, true);

            document.querySelectorAll('img').forEach(function(image) {
                if (image.complete && image.naturalWidth === 0 && image.currentSrc) {
                    hideUnavailableImage(image);
                }
            });
        })();

        document.getElementById('alumniPhotoModal').addEventListener('show.bs.modal', function (event) {
            const trigger = event.relatedTarget;
            const preview = document.getElementById('alumniPhotoPreview');
            const name = trigger.getAttribute('data-bs-name');

            preview.src = trigger.getAttribute('data-bs-image');
            preview.style.display = '';
            preview.alt = 'Foto ' + name;
            document.getElementById('alumniPhotoModalLabel').textContent = 'Foto ' + name;
        });
    </script>
</body>
</html>