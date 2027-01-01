<?php
require_once __DIR__ . '/controllers/AdminController.php';

$controller = new AdminController();

// Handle Logout
if (isset($_GET['logout'])) {
    $controller->logout();
}

// Generate CSRF token
$csrf_token = $controller->generateCSRFToken();

// Handle Login
$login_error = "";
if (isset($_POST['login']) && !$controller->isLoggedIn()) {
    $result = $controller->login($_POST['username'], $_POST['password']);
    if (!$result['success']) {
        $login_error = $result['message'];
    }
}

// Handle Install Tracking Santri
$install_msg = "";
if (isset($_POST['install']) && !$controller->isLoggedIn()) {
    // Cek CSRF token
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $login_error = "CSRF token tidak valid";
    } else {
        try {
            // Dapatkan koneksi database
            $conn = $controller->getConnection();
            
            // Query untuk membuat tabel tracking_santri
            $sql = "CREATE TABLE IF NOT EXISTS `tracking_santri` (
                `id` INT AUTO_INCREMENT PRIMARY KEY,
                `santri_id` INT NOT NULL,
                `tanggal_masuk` DATE NULL,
                `tanggal_saringan` DATE NULL,
                `tanggal_lulus_pondok` DATE NULL,
                `tanggal_uji_kediri` DATE NULL,
                `tanggal_lulus_kediri` DATE NULL,
                `tanggal_uji_kertosono` DATE NULL,
                `tanggal_lulus_kertosono` DATE NULL,
                `lokasi_tugas1` VARCHAR(200) NULL,
                `lokasi_tugas2` VARCHAR(200) NULL,
                `tanggal_hadist_besar` DATE NULL,
                `pondok_hadist` VARCHAR(200) NULL,
                `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                FOREIGN KEY (`santri_id`) REFERENCES `pendaftaran_santri`(`id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";
            
            if ($conn->query($sql)) {
                $install_msg = "Instalasi berhasil! Tabel tracking_santri telah dibuat. Silakan login untuk menggunakan fitur tracking.";
            } else {
                $login_error = "Gagal membuat tabel: " . $conn->error;
            }
        } catch (Exception $e) {
            $login_error = "Terjadi kesalahan: " . $e->getMessage();
        }
    }
}

// Handle form submissions
$success_msg = "";
$error_msg = "";

// Simpan Slider
if (isset($_POST['simpan_slider']) && $controller->isLoggedIn()) {
    $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
    // Inisialisasi dengan aman, cek apakah $_POST['gambar_url'] ada
    $gambar_url = isset($_POST['gambar_url']) ? $_POST['gambar_url'] : '';
    
    // Handle file upload jika ada
    if (isset($_FILES['gambar_file']) && $_FILES['gambar_file']['error'] == 0) {
        $upload_result = $controller->uploadFile($_FILES['gambar_file'], "uploads/slider/");
        if ($upload_result['success']) {
            $gambar_url = $upload_result['url'];
        } else {
            $error_msg = $upload_result['message'];
        }
    }
    // Jika dalam mode edit, tidak ada upload file baru, dan gambar_url masih kosong, gunakan gambar yang sudah ada
    elseif ($id > 0 && empty($gambar_url)) {
        $slider_list = $controller->getSliders();
        foreach ($slider_list as $s) {
            if ($s['id'] == $id) {
                $gambar_url = $s['gambar_url'];
                break;
            }
        }
    }
    
    $data = [
        'judul' => isset($_POST['judul']) ? $_POST['judul'] : '',
        'deskripsi' => isset($_POST['deskripsi']) ? $_POST['deskripsi'] : '',
        'gambar_url' => $gambar_url,
        'urutan' => intval($_POST['urutan']),
        'aktif' => isset($_POST['aktif']) ? 1 : 0
    ];
    $result = $controller->saveSlider($data, $id);
    if ($result['success']) {
        $success_msg = $result['message'];
        header("Location: admin2021.php?page=slider&msg=success");
        exit;
    } else {
        $error_msg = isset($result['errors']) ? implode(", ", $result['errors']) : $result['message'];
    }
}

// Hapus Slider
if (isset($_GET['delete_slider']) && $controller->isLoggedIn()) {
    $id = intval($_GET['delete_slider']);
    if ($controller->deleteSlider($id)) {
        header("Location: admin2021.php?page=slider&msg=deleted");
        exit;
    }
}

// Simpan Guru
if (isset($_POST['simpan_guru']) && $controller->isLoggedIn()) {
    $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
    // Inisialisasi dengan aman, cek apakah $_POST['foto_url'] ada
    $foto_url = isset($_POST['foto_url']) ? $_POST['foto_url'] : '';
    
    // Handle file upload jika ada
    if (isset($_FILES['foto_file']) && $_FILES['foto_file']['error'] == 0) {
        $upload_result = $controller->uploadFile($_FILES['foto_file'], "uploads/guru/");
        if ($upload_result['success']) {
            $foto_url = $upload_result['url'];
        } else {
            $error_msg = $upload_result['message'];
        }
    }
    // Jika dalam mode edit, tidak ada upload file baru, dan foto_url masih kosong, gunakan foto yang sudah ada
    elseif ($id > 0 && empty($foto_url)) {
        // Ambil data guru lama untuk mendapatkan foto_url yang lama
        $guru_list = $controller->getGurus();
        foreach ($guru_list as $g) {
            if ($g['id'] == $id) {
                $foto_url = $g['foto_url'];
                break;
            }
        }
    }
    
    $data = [
        'nama' => $_POST['nama'],
        'gelar' => $_POST['gelar'],
        'jabatan_bidang' => $_POST['jabatan_bidang'],
        'pendidikan' => $_POST['pendidikan'],
        'foto_url' => $foto_url
    ];
    $result = $controller->saveGuru($data, $id);
    if ($result['success']) {
        header("Location: admin2021.php?page=guru&msg=success");
        exit;
    } else {
        $error_msg = isset($result['errors']) ? implode(", ", $result['errors']) : $result['message'];
    }
}

// Hapus Guru
if (isset($_GET['delete_guru']) && $controller->isLoggedIn()) {
    $id = intval($_GET['delete_guru']);
    if ($controller->deleteGuru($id)) {
        header("Location: admin2021.php?page=guru&msg=deleted");
        exit;
    }
}

// Simpan Pengurus
if (isset($_POST['simpan_pengurus']) && $controller->isLoggedIn()) {
    $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
    // Inisialisasi dengan aman, cek apakah $_POST['foto_url'] ada
    $foto_url = isset($_POST['foto_url']) ? $_POST['foto_url'] : '';
    
    // Handle file upload jika ada
    if (isset($_FILES['foto_file']) && $_FILES['foto_file']['error'] == 0) {
        $upload_result = $controller->uploadFile($_FILES['foto_file'], "uploads/pengurus/");
        if ($upload_result['success']) {
            $foto_url = $upload_result['url'];
        } else {
            $error_msg = $upload_result['message'];
        }
    }
    // Jika dalam mode edit, tidak ada upload file baru, dan foto_url masih kosong, gunakan foto yang sudah ada
    elseif ($id > 0 && empty($foto_url)) {
        $pengurus_list = $controller->getPenguruses();
        foreach ($pengurus_list as $p) {
            if ($p['id'] == $id) {
                $foto_url = $p['foto_url'];
                break;
            }
        }
    }
    
    $data = [
        'nama' => $_POST['nama'],
        'jabatan' => $_POST['jabatan'],
        'kontak' => $_POST['kontak'],
        'foto_url' => $foto_url,
        'kategori' => 'Harian' // Nilai default karena kolom kategori masih diperlukan di database
    ];
    $result = $controller->savePengurus($data, $id);
    if ($result['success']) {
        header("Location: admin2021.php?page=pengurus&msg=success");
        exit;
    } else {
        $error_msg = isset($result['errors']) ? implode(", ", $result['errors']) : $result['message'];
    }
}

// Hapus Pengurus
if (isset($_GET['delete_pengurus']) && $controller->isLoggedIn()) {
    $id = intval($_GET['delete_pengurus']);
    if ($controller->deletePengurus($id)) {
        header("Location: admin2021.php?page=pengurus&msg=deleted");
        exit;
    }
}

// Approve Alumni
if (isset($_GET['approve_alumni']) && $controller->isLoggedIn()) {
    $id = intval($_GET['approve_alumni']);
    $conn = $controller->getConnection();
    $stmt = $conn->prepare("UPDATE alumni SET status_approval = 1 WHERE id = ?");
    $stmt->bind_param("i", $id);
    if ($stmt->execute()) {
        header("Location: admin2021.php?page=alumni&msg=approved");
        exit;
    }
}

// Reject Alumni
if (isset($_GET['reject_alumni']) && $controller->isLoggedIn()) {
    $id = intval($_GET['reject_alumni']);
    $conn = $controller->getConnection();
    $stmt = $conn->prepare("UPDATE alumni SET status_approval = 2 WHERE id = ?");
    $stmt->bind_param("i", $id);
    if ($stmt->execute()) {
        header("Location: admin2021.php?page=alumni&msg=rejected");
        exit;
    }
}

// Hapus Alumni
if (isset($_GET['delete_alumni']) && $controller->isLoggedIn()) {
    $id = intval($_GET['delete_alumni']);
    $conn = $controller->getConnection();
    
    // Dapatkan foto_url sebelum menghapus
    $stmt = $conn->prepare("SELECT foto_url FROM alumni WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $alumni = $result->fetch_assoc();
    
    // Hapus file foto jika ada
    if ($alumni && !empty($alumni['foto_url'])) {
        $photo_path = __DIR__ . '/' . $alumni['foto_url'];
        if (file_exists($photo_path)) {
            unlink($photo_path);
        }
    }
    
    // Hapus data dari database
    $stmt = $conn->prepare("DELETE FROM alumni WHERE id = ?");
    $stmt->bind_param("i", $id);
    if ($stmt->execute()) {
        header("Location: admin2021.php?page=alumni&msg=deleted");
        exit;
    }
}

if (isset($_POST['simpan_foto_galeri']) && $controller->isLoggedIn()) {
    $csrfToken = $_POST['csrf_token'] ?? null;
    if (!is_string($csrfToken) || !hash_equals($_SESSION['csrf_token'], $csrfToken)) {
        $error_msg = 'Token keamanan tidak valid. Muat ulang halaman lalu coba lagi.';
    } elseif (!isset($_FILES['foto_galeri']) || $_FILES['foto_galeri']['error'] !== UPLOAD_ERR_OK) {
        $error_msg = 'Pilih foto galeri yang akan diunggah.';
    } else {
        $caption = trim((string)($_POST['caption'] ?? ''));
        if ($caption === '') {
            $error_msg = 'Judul atau keterangan foto wajib diisi.';
        } elseif (strlen($caption) > 255) {
            $error_msg = 'Judul atau keterangan foto maksimal 255 karakter.';
        } else {
            $upload_result = $controller->uploadFile($_FILES['foto_galeri'], 'uploads/galeri/', 'galeri');
            if (!$upload_result['success']) {
                $error_msg = $upload_result['message'];
            } else {
                // Simpan hanya path relatif ke database, bukan URL lengkap
                $result = $controller->saveGalleryPhoto([
                    'caption' => $caption,
                    'image_url' => $upload_result['url']
                ]);
                if ($result['success']) {
                    header('Location: admin2021.php?page=galeri&msg=success');
                    exit;
                }
                $error_msg = isset($result['errors'])
                    ? implode(', ', $result['errors'])
                    : $result['message'];
            }
        }
    }
}

if (isset($_POST['hapus_foto_galeri']) && $controller->isLoggedIn()) {
    $csrfToken = $_POST['csrf_token'] ?? null;
    $id = filter_input(INPUT_POST, 'id_foto_galeri', FILTER_VALIDATE_INT);
    if (!is_string($csrfToken) || !hash_equals($_SESSION['csrf_token'], $csrfToken)) {
        $error_msg = 'Token keamanan tidak valid. Muat ulang halaman lalu coba lagi.';
    } elseif (!$id || !$controller->deleteGalleryPhoto($id)) {
        $error_msg = 'Gagal menghapus foto galeri.';
    } else {
        header('Location: admin2021.php?page=galeri&msg=deleted');
        exit;
    }
}

if (isset($_POST['simpan_berita']) && $controller->isLoggedIn()) {
    $csrfToken = $_POST['csrf_token'] ?? null;
    $id = filter_var($_POST['id_berita'] ?? 0, FILTER_VALIDATE_INT);
    if (!is_string($csrfToken) || !hash_equals($_SESSION['csrf_token'], $csrfToken)) {
        $error_msg = 'Token keamanan tidak valid. Muat ulang halaman lalu coba lagi.';
    } elseif ($id === false || $id < 0) {
        $error_msg = 'ID berita tidak valid.';
    } else {
        $existingNews = $id > 0 ? $controller->getNewsById($id) : null;
        if ($id > 0 && !$existingNews) {
            $error_msg = 'Berita yang akan diubah tidak ditemukan.';
        } else {
            $imageUrl = $existingNews['image_url'] ?? '';
            $uploadedImageUrl = null;
            $imageError = $_FILES['foto_berita']['error'] ?? UPLOAD_ERR_NO_FILE;

            if ($imageError !== UPLOAD_ERR_NO_FILE && $imageError !== UPLOAD_ERR_OK) {
                $error_msg = 'Foto berita gagal diunggah.';
            } elseif ($imageError === UPLOAD_ERR_OK) {
                $uploadResult = $controller->uploadFile($_FILES['foto_berita'], 'uploads/berita/', 'berita');
                if (!$uploadResult['success']) {
                    $error_msg = $uploadResult['message'];
                } else {
                    $uploadedImageUrl = $uploadResult['url'];
                    $uploadedPath = parse_url($uploadedImageUrl, PHP_URL_PATH);
                    $filename = is_string($uploadedPath) ? basename($uploadedPath) : '';
                    if (!preg_match('/^[a-zA-Z0-9_-]+\.(jpe?g|png|gif)$/i', $filename)) {
                        $controller->deleteNewsImageFile($uploadedImageUrl);
                        $uploadedImageUrl = null;
                        $error_msg = 'Lokasi foto berita tidak valid.';
                    } else {
                        $imageUrl = 'uploads/berita/' . $filename;
                    }
                }
            }

            if ($error_msg === '') {
                $result = $controller->saveNews([
                    'title' => trim((string)($_POST['judul_berita'] ?? '')),
                    'summary' => trim((string)($_POST['ringkasan_berita'] ?? '')),
                    'body' => trim((string)($_POST['isi_berita'] ?? '')),
                    'image_url' => $imageUrl,
                    'is_published' => isset($_POST['terbitkan_berita']) ? 1 : 0
                ], $id);

                if ($result['success']) {
                    if ($uploadedImageUrl && !empty($existingNews['image_url'])) {
                        $controller->deleteNewsImageFile($existingNews['image_url']);
                    }
                    header('Location: admin2021.php?page=berita&msg=' . ($id > 0 ? 'updated' : 'created'));
                    exit;
                }

                if ($uploadedImageUrl) {
                    $controller->deleteNewsImageFile($uploadedImageUrl);
                }
                $error_msg = isset($result['errors'])
                    ? implode(' ', $result['errors'])
                    : $result['message'];
            }
        }
    }
}

if (isset($_POST['hapus_berita']) && $controller->isLoggedIn()) {
    $csrfToken = $_POST['csrf_token'] ?? null;
    $id = filter_var($_POST['id_berita'] ?? null, FILTER_VALIDATE_INT);
    if (!is_string($csrfToken) || !hash_equals($_SESSION['csrf_token'], $csrfToken)) {
        $error_msg = 'Token keamanan tidak valid. Muat ulang halaman lalu coba lagi.';
    } elseif (!$id || $id < 1) {
        $error_msg = 'ID berita tidak valid.';
    } else {
        $news = $controller->getNewsById($id);
        if (!$news || !$controller->deleteNews($id)) {
            $error_msg = 'Gagal menghapus berita.';
        } else {
            $controller->deleteNewsImageFile($news['image_url'] ?? '');
            header('Location: admin2021.php?page=berita&msg=deleted');
            exit;
        }
    }
}

// Update Status Pendaftaran Santri
if (isset($_POST['tambah_pendaftaran']) && $controller->isLoggedIn()) {
    $csrfToken = $_POST['csrf_token'] ?? null;
    if (!is_string($csrfToken) || !hash_equals($_SESSION['csrf_token'], $csrfToken)) {
        $result = ['success' => false, 'message' => 'Token keamanan tidak valid. Muat ulang halaman lalu coba lagi.'];
    } else {
        $data = [];
        $fields = [
            'nama_lengkap', 'tempat_lahir', 'tanggal_lahir', 'jenis_kelamin', 'agama',
            'asal_sekolah', 'alamat_lengkap', 'no_hp', 'email', 'nama_ayah',
            'pekerjaan_ayah', 'nama_ibu', 'pekerjaan_ibu', 'no_hp_orangtua',
            'alamat_orangtua'
        ];
        foreach ($fields as $field) {
            $data[$field] = trim((string)($_POST[$field] ?? ''));
        }

        if (!in_array($data['jenis_kelamin'], ['L', 'P'], true)) {
            $result = ['success' => false, 'message' => 'Jenis kelamin harus dipilih.'];
        } elseif ($data['email'] !== '' && !filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            $result = ['success' => false, 'message' => 'Format email tidak valid.'];
        } else {
            $upload_error = null;
            foreach (['foto_santri' => 'foto_santri', 'foto_keluarga' => 'foto_keluarga'] as $field => $prefix) {
                if (!isset($_FILES[$field]) || $_FILES[$field]['error'] === UPLOAD_ERR_NO_FILE) {
                    $data[$field] = null;
                    continue;
                }
                if ($_FILES[$field]['error'] !== UPLOAD_ERR_OK) {
                    $upload_error = 'Upload ' . str_replace('_', ' ', $field) . ' gagal.';
                    break;
                }

                $upload_result = $controller->uploadFile(
                    $_FILES[$field],
                    'uploads/pendaftaran/',
                    $prefix
                );
                if (!$upload_result['success']) {
                    $upload_error = $upload_result['message'];
                    break;
                }
                $data[$field] = $upload_result['url'];
            }

            if (!$upload_error) {
                foreach (['berkas_raport' => 'raport', 'berkas_akta' => 'akta', 'berkas_kk' => 'kartu_keluarga'] as $field => $prefix) {
                    if (!isset($_FILES[$field]) || $_FILES[$field]['error'] === UPLOAD_ERR_NO_FILE) {
                        $data[$field] = null;
                        continue;
                    }
                    if ($_FILES[$field]['error'] !== UPLOAD_ERR_OK) {
                        $upload_error = 'Upload ' . str_replace('_', ' ', $field) . ' gagal.';
                        break;
                    }

                    $upload_result = $controller->uploadDocument(
                        $_FILES[$field],
                        'uploads/pendaftaran/',
                        $prefix
                    );
                    if (!$upload_result['success']) {
                        $upload_error = $upload_result['message'];
                        break;
                    }
                    $data[$field] = $upload_result['url'];
                }
            }

            $result = $upload_error
                ? ['success' => false, 'message' => $upload_error]
                : $controller->savePendaftaranSantri($data);
        }
    }

    $_SESSION['pendaftaran_notice'] = $result;
    header('Location: admin2021.php?page=pendaftaran');
    exit;
}

if (isset($_POST['update_data_pendaftaran']) && $controller->isLoggedIn()) {
    $csrfToken = $_POST['csrf_token'] ?? null;
    $id = filter_input(INPUT_POST, 'id_pendaftaran', FILTER_VALIDATE_INT);
    if (!is_string($csrfToken) || !hash_equals($_SESSION['csrf_token'], $csrfToken)) {
        $result = ['success' => false, 'message' => 'Token keamanan tidak valid. Muat ulang halaman lalu coba lagi.'];
    } elseif (!$id || !($existing = $controller->getPendaftaranSantriById($id))) {
        $result = ['success' => false, 'message' => 'Data pendaftaran tidak ditemukan.'];
    } else {
        $fields = [
            'nama_lengkap', 'tempat_lahir', 'tanggal_lahir', 'jenis_kelamin', 'agama',
            'asal_sekolah', 'alamat_lengkap', 'no_hp', 'email', 'nama_ayah',
            'pekerjaan_ayah', 'nama_ibu', 'pekerjaan_ibu', 'no_hp_orangtua',
            'alamat_orangtua'
        ];
        $data = $existing;
        foreach ($fields as $field) {
            $data[$field] = trim((string)($_POST[$field] ?? ''));
        }

        if (!in_array($data['jenis_kelamin'], ['L', 'P'], true)) {
            $result = ['success' => false, 'message' => 'Jenis kelamin harus dipilih.'];
        } elseif ($data['email'] !== '' && !filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            $result = ['success' => false, 'message' => 'Format email tidak valid.'];
        } else {
            $upload_error = null;
            $data['status_santri'] = $_POST['status_santri'] ?? $existing['status_santri'] ?? 'aktif';
            foreach (['foto_santri' => 'foto_santri', 'foto_keluarga' => 'foto_keluarga'] as $field => $prefix) {
                if (!isset($_FILES[$field]) || $_FILES[$field]['error'] === UPLOAD_ERR_NO_FILE) {
                    continue;
                }
                if ($_FILES[$field]['error'] !== UPLOAD_ERR_OK) {
                    $upload_error = 'Upload ' . str_replace('_', ' ', $field) . ' gagal.';
                    break;
                }
                $upload_result = $controller->uploadFile($_FILES[$field], 'uploads/pendaftaran/', $prefix);
                if (!$upload_result['success']) {
                    $upload_error = $upload_result['message'];
                    break;
                }
                $data[$field] = $upload_result['url'];
            }

            if (!$upload_error) {
                foreach (['berkas_raport' => 'raport', 'berkas_akta' => 'akta', 'berkas_kk' => 'kartu_keluarga'] as $field => $prefix) {
                    if (!isset($_FILES[$field]) || $_FILES[$field]['error'] === UPLOAD_ERR_NO_FILE) {
                        continue;
                    }
                    if ($_FILES[$field]['error'] !== UPLOAD_ERR_OK) {
                        $upload_error = 'Upload ' . str_replace('_', ' ', $field) . ' gagal.';
                        break;
                    }
                    $upload_result = $controller->uploadDocument($_FILES[$field], 'uploads/pendaftaran/', $prefix);
                    if (!$upload_result['success']) {
                        $upload_error = $upload_result['message'];
                        break;
                    }
                    $data[$field] = $upload_result['url'];
                }
            }

            if ($upload_error) {
                $result = ['success' => false, 'message' => $upload_error];
            } else {
                $result = $controller->savePendaftaranSantri($data, $id);
            }
        }
    }

    $_SESSION['pendaftaran_notice'] = $result;
    header('Location: admin2021.php?page=pendaftaran');
    exit;
}

if (isset($_POST['update_status']) && $controller->isLoggedIn()) {
    $id = filter_input(INPUT_POST, 'id_pendaftaran', FILTER_VALIDATE_INT);
    $status = $_POST['status_pendaftaran'] ?? '';
    $valid_statuses = ['baru', 'diproses', 'diterima', 'ditolak'];

    if (
        !isset($_POST['csrf_token']) ||
        !is_string($_POST['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
    ) {
        $result = ['success' => false, 'message' => 'Token keamanan tidak valid. Muat ulang halaman lalu coba lagi.'];
    } elseif (!$id || !in_array($status, $valid_statuses, true)) {
        $result = ['success' => false, 'message' => 'Data status pendaftaran tidak valid.'];
    } else {
        $catatan = trim($_POST['catatan_admin'] ?? '');
        $result = $controller->updateStatusPendaftaran($id, $status, $catatan);
    }

    $_SESSION['pendaftaran_notice'] = $result;
    $redirect = 'admin2021.php?page=pendaftaran';
    if (!empty($id)) {
        $redirect .= '&edit_pendaftaran=' . (int)$id;
    }
    header('Location: ' . $redirect);
    exit;
}

// Hapus Pendaftaran Santri
if (isset($_GET['delete_pendaftaran']) && $controller->isLoggedIn()) {
    $id = intval($_GET['delete_pendaftaran']);
    $result = $controller->deletePendaftaranSantri($id);
    $_SESSION['pendaftaran_notice'] = $result;
    header('Location: admin2021.php?page=pendaftaran');
    exit;
}

if (isset($_GET['delete_user']) && $controller->isLoggedIn()) {
    $delete_result = $controller->deleteUser(intval($_GET['delete_user']));
    $_SESSION['admin_users_notice'] = [
        'success' => $delete_result['success'],
        'message' => $delete_result['message']
    ];
    header('Location: admin2021.php?page=users');
    exit;
}

if (isset($_POST['tambah_user']) && $controller->isLoggedIn() && ($_GET['page'] ?? '') === 'users') {
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        die('CSRF token tidak valid');
    }

    $username = trim($_POST['username'] ?? '');
    $namaLengkap = trim($_POST['nama_lengkap'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    $add_result = $controller->addUser($username, $password, $namaLengkap, $email);
    $_SESSION['admin_users_notice'] = [
        'success' => $add_result['success'],
        'message' => $add_result['message']
    ];
    header('Location: admin2021.php?page=users');
    exit;
}

// Ambil data untuk tampilan
$guru_list = $controller->getGurus();
$pengurus_list = $controller->getPenguruses();
$slider_list = $controller->getSliders();
$gallery_photo_list = $controller->getGalleryPhotos();
$page = isset($_GET['page']) ? $_GET['page'] : 'dashboard';
$news_list = $page === 'berita' ? $controller->getNews() : [];
$edit_news = null;
if ($page === 'berita' && isset($_GET['edit_berita'])) {
    $editNewsId = filter_var($_GET['edit_berita'], FILTER_VALIDATE_INT);
    if ($editNewsId && $editNewsId > 0) {
        $edit_news = $controller->getNewsById($editNewsId);
        if (!$edit_news) {
            $error_msg = 'Berita yang akan diubah tidak ditemukan.';
        }
    }
}
$pendaftaran_per_page = 10;
$pendaftaran_total = $page === 'pendaftaran' ? $controller->getPendaftaranSantriCount() : 0;
$pendaftaran_total_pages = max(1, (int)ceil($pendaftaran_total / $pendaftaran_per_page));
$requested_pendaftaran_page = isset($_GET['halaman']) && ctype_digit((string)$_GET['halaman'])
    ? (int)$_GET['halaman']
    : 1;
$pendaftaran_page = min(max(1, $requested_pendaftaran_page), $pendaftaran_total_pages);
$pendaftaran_offset = ($pendaftaran_page - 1) * $pendaftaran_per_page;
$pendaftaran_list = $page === 'pendaftaran'
    ? $controller->getPendaftaranSantriPage($pendaftaran_per_page, $pendaftaran_offset)
    : [];

// Edit mode check
$edit_guru = null;
$edit_pengurus = null;
$edit_slider = null;

if (isset($_GET['edit_guru'])) {
    $id = intval($_GET['edit_guru']);
    foreach ($guru_list as $g) {
        if ($g['id'] == $id) $edit_guru = $g;
    }
}
if (isset($_GET['edit_pengurus'])) {
    $id = intval($_GET['edit_pengurus']);
    foreach ($pengurus_list as $p) {
        if ($p['id'] == $id) $edit_pengurus = $p;
    }
}
if (isset($_GET['edit_slider'])) {
    $id = intval($_GET['edit_slider']);
    foreach ($slider_list as $s) {
        if ($s['id'] == $id) $edit_slider = $s;
    }
}
// Token Generator Tracking Form
$new_tracking_token = null;
$token_list = [];
if ($controller->isLoggedIn() && $page === 'tracking_token') {
    require_once __DIR__ . '/models/TrackingToken.php';
    $tokenModel = new TrackingToken($controller->getConnection());
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['csrf_token'])
        && is_string($_POST['csrf_token']) && hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token'])) {
        if (isset($_POST['generate_token'])) {
            $new_tracking_token = $tokenModel->generate((int)($_POST['durasi_jam'] ?? 3));
            if (!$new_tracking_token) {
                $error_msg = 'Gagal membuat token.';
            }
        } elseif (isset($_POST['revoke_token'])) {
            $tokenModel->revoke((int)$_POST['token_id']);
            $success_msg = 'Token berhasil dinonaktifkan.';
        }
    }
    $token_list = $tokenModel->getRecent();
}
// Load header
require_once __DIR__ . '/views/admin_header.php';

// Tampilkan halaman yang sesuai
if (!$controller->isLoggedIn()):
    // Login Page
?>
    <div class="container mt-5">
        <div class="row justify-content-center">
            <div class="col-md-4">
                <div class="card p-4">
                    <h3 class="text-center mb-4"><i class="fas fa-mosque text-success me-2"></i>Admin Login</h3>
                    <?php if ($login_error): ?>
                        <div class="alert alert-danger"><?= $controller->escape($login_error) ?></div>
                    <?php endif; ?>
                    <?php if (!empty($install_msg)): ?>
                        <div class="alert alert-success mt-3"><?= $controller->escape($install_msg) ?></div>
                    <?php endif; ?>
                    <form method="POST" enctype="multipart/form-data">
                        <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                        <div class="mb-3">
                            <label>Username</label>
                            <input type="text" name="username" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label>Password</label>
                            <input type="password" name="password" class="form-control" required>
                        </div>
                        <button type="submit" name="login" class="btn btn-success w-100 mb-2">Login</button>
                        <button type="submit" name="install" class="btn btn-primary w-100">Install Tracking Santri</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
<?php
else:
    // Dashboard
    if ($page == 'dashboard'):
        // Hitung jumlah santri aktif berdasarkan jenis kelamin
        $conn = $controller->getConnection();
        $santri_laki = 0;
        $santri_perempuan = 0;
        $santri_status = [
            'total' => 0,
            'aktif' => 0,
            'tidak_aktif' => 0,
            'lulus' => 0
        ];

        $statusResult = $conn->query("
            SELECT COUNT(*) AS total,
                SUM(CASE WHEN status_santri = 'aktif' THEN 1 ELSE 0 END) AS aktif,
                SUM(CASE WHEN status_santri = 'tidak_aktif' THEN 1 ELSE 0 END) AS tidak_aktif,
                SUM(CASE WHEN status_santri = 'lulus' THEN 1 ELSE 0 END) AS lulus
            FROM pendaftaran_santri
        ");
        if (!$statusResult) {
            throw new Exception('Gagal menghitung status santri: ' . $conn->error);
        }
        $statusRow = $statusResult->fetch_assoc();
        foreach ($santri_status as $status => $count) {
            $santri_status[$status] = (int)($statusRow[$status] ?? 0);
        }
        
        $stmt = $conn->prepare("SELECT jenis_kelamin, COUNT(*) as count FROM pendaftaran_santri WHERE status_santri = 'aktif' GROUP BY jenis_kelamin");
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_assoc()) {
            if ($row['jenis_kelamin'] == 'L') {
                $santri_laki = (int)$row['count'];
            } elseif ($row['jenis_kelamin'] == 'P') {
                $santri_perempuan = (int)$row['count'];
            }
        }
?>
        <h2>Dashboard</h2>
        <div class="row mt-4">
            <div class="col-md-3 mb-4">
                <div class="card stat-card p-4 bg-primary text-white h-100">
                    <h6 class="mb-2">Total Santri</h6>
                    <div class="d-flex justify-content-between align-items-center gap-3">
                        <div>
                            <h3 class="mb-2"><?= $santri_status['total'] ?></h3>
                        </div>
                        <div class="small">
                            <div class="d-grid" style="grid-template-columns: 82px 8px auto; column-gap: 3px;">
                                <span>Aktif</span><span>:</span>
                                <span><?= $santri_status['aktif'] ?>, <i class="fas fa-mars"></i> <?= $santri_laki ?> L <i class="fas fa-venus ms-1"></i> <?= $santri_perempuan ?> P</span>
                                <span>Tidak Aktif</span><span>:</span><span><?= $santri_status['tidak_aktif'] ?></span>
                                <span>Lulus</span><span>:</span><span><?= $santri_status['lulus'] ?></span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3 mb-4">
                <div class="card stat-card p-4 h-100">
                    <h6 class="mb-2">Total Slider</h6>
                    <h3 class="mb-0"><?= count($slider_list) ?></h3>
                </div>
            </div>
            <div class="col-md-3 mb-4">
                <div class="card stat-card p-4 h-100">
                    <h6 class="mb-2">Total Guru</h6>
                    <h3 class="mb-0"><?= count($guru_list) ?></h3>
                </div>
            </div>
            <div class="col-md-3 mb-4">
                <div class="card stat-card p-4 h-100">
                    <h6 class="mb-2">Total Pengurus</h6>
                    <h3 class="mb-0"><?= count($pengurus_list) ?></h3>
                </div>
            </div>
        </div>
<?php
    // Kelola Pendaftaran Santri
    elseif ($page == 'pendaftaran'):
        $pendaftaran_notice = $_SESSION['pendaftaran_notice'] ?? null;
        unset($_SESSION['pendaftaran_notice']);
        if (isset($_GET['msg'])) {
            $success_msg = [
                'updated' => 'Status pendaftaran berhasil diperbarui.',
                'deleted' => 'Data pendaftaran berhasil dihapus.'
            ][$_GET['msg']] ?? '';
        }
        // Inisialisasi edit_pendaftaran jika ada parameter edit
        $edit_pendaftaran = null;
        if (isset($_GET['edit_pendaftaran']) && is_numeric($_GET['edit_pendaftaran'])) {
            $id = (int)$_GET['edit_pendaftaran'];
            $edit_pendaftaran = $controller->getPendaftaranSantriById($id);
        }
?>
        <!-- Header Pendaftaran Responsif untuk HP -->
        <div class="d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center mb-4 gap-3">
            <h2 class="mb-0 fs-3">Kelola Pendaftaran Santri Baru</h2>
            <div class="d-flex flex-column flex-sm-row align-items-start align-items-sm-center gap-2 w-100 w-sm-auto">
                <button type="button" class="btn btn-success w-100 w-sm-auto" style="min-height: 48px; display: flex; align-items: center; justify-content: center;" data-bs-toggle="modal" data-bs-target="#pendaftaranModal"
                    onclick="if (window.location.href.includes('edit_pendaftaran')) { window.location.href='admin2021.php?page=pendaftaran'; return false; }">
                    <i class="fas fa-plus me-2"></i>Tambah Data Santri
                </button>
                <span class="badge bg-primary ms-sm-2 mt-2 mt-sm-0">Total: <?= $pendaftaran_total ?></span>
            </div>
        </div>
        
        <?php if ($success_msg): ?><div class="alert alert-success"><?= $controller->escape($success_msg) ?></div><?php endif; ?>
        <?php if ($error_msg): ?><div class="alert alert-danger"><?= $controller->escape($error_msg) ?></div><?php endif; ?>
        <?php if ($pendaftaran_notice): ?>
            <div class="alert alert-<?= $pendaftaran_notice['success'] ? 'success' : 'danger' ?>">
                <?= $controller->escape($pendaftaran_notice['message']) ?>
            </div>
        <?php endif; ?>
        
        <!-- Tampilan Pendaftaran Santri Responsif untuk HP & Desktop -->
        <div class="row g-4 mt-2">
            <?php foreach ($pendaftaran_list as $index => $pendaftaran): ?>
            <div class="col-12 col-md-6 col-lg-4">
                <div class="card h-100 shadow-sm">
                    <!-- Data Santri -->
                    <div class="card-body pt-4">
                        <h5 class="card-title fw-bold mb-2"><?= $controller->escape($pendaftaran['nama_lengkap']) ?></h5>
                        <p class="card-text text-muted small mb-1"><i class="fas fa-map-marker-alt me-2"></i><?= $controller->escape($pendaftaran['tempat_lahir']) ?>, <?= $controller->escape(date('d/m/Y', strtotime($pendaftaran['tanggal_lahir']))) ?></p>
                        <p class="card-text text-muted small mb-1"><i class="fas fa-venus-mars me-2"></i><?= $pendaftaran['jenis_kelamin'] === 'L' ? 'Laki-laki' : 'Perempuan' ?></p>
                        <p class="card-text text-muted small mb-1"><i class="fas fa-phone me-2"></i><?= $controller->escape($pendaftaran['no_hp']) ?></p>
                        <p class="card-text text-muted small mb-2"><i class="fas fa-envelope me-2"></i><?= $controller->escape($pendaftaran['email'] ?: '-') ?></p>
                        <?php
                            $status_class = [
                                'baru' => 'bg-secondary',
                                'diproses' => 'bg-warning',
                                'diterima' => 'bg-success',
                                'ditolak' => 'bg-danger'
                            ][$pendaftaran['status_pendaftaran']] ?? 'bg-secondary';
                        ?>
                        <span class="badge <?= $status_class ?> mb-3"><?= $controller->escape(ucfirst($pendaftaran['status_pendaftaran'])) ?></span>
                        <?php
                            $santri_status_labels = [
                                'aktif' => 'Aktif',
                                'tidak_aktif' => 'Tidak Aktif',
                                'lulus' => 'Lulus'
                            ];
                            $santri_status_classes = [
                                'aktif' => 'bg-success',
                                'tidak_aktif' => 'bg-secondary',
                                'lulus' => 'bg-info'
                            ];
                            $santri_status_value = $pendaftaran['status_santri'] ?? 'aktif';
                        ?>
                        <span class="badge <?= $santri_status_classes[$santri_status_value] ?? 'bg-secondary' ?> mb-3">
                            <?= $controller->escape($santri_status_labels[$santri_status_value] ?? 'Tidak diketahui') ?>
                        </span>
                        <p class="card-text text-primary small mb-3"><i class="fas fa-calendar-alt me-2"></i><?= $controller->escape(date('d/m/Y H:i', strtotime($pendaftaran['created_at']))) ?></p>
                        <!-- Tombol Aksi - Touch Friendly -->
                        <div class="d-flex gap-2 justify-content-start">
                            <a href="admin2021.php?page=pendaftaran&edit_pendaftaran=<?= $pendaftaran['id'] ?>&mode=edit" class="btn btn-warning" style="min-width: 44px; min-height: 44px; display: flex; align-items: center; justify-content: center;">
                                <i class="fas fa-edit"></i>
                            </a>
                            <a href="admin2021.php?page=pendaftaran&edit_pendaftaran=<?= $pendaftaran['id'] ?>" class="btn btn-primary" style="min-width: 44px; min-height: 44px; display: flex; align-items: center; justify-content: center;">
                                <i class="fas fa-eye"></i>
                            </a>
                            <a href="admin2021.php?page=pendaftaran&delete_pendaftaran=<?= $pendaftaran['id'] ?>" class="btn btn-danger delete-btn" style="min-width: 44px; min-height: 44px; display: flex; align-items: center; justify-content: center;">
                                <i class="fas fa-trash"></i>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
            <?php if (empty($pendaftaran_list)): ?>
            <div class="col-12">
                <div class="alert alert-info mb-0">Belum ada data pendaftaran. Tambahkan data santri menggunakan tombol di atas.</div>
            </div>
            <?php endif; ?>
                                </td>
        </div>
        <!-- Tutup div row untuk tampilan responsif -->
        
            <?php if ($pendaftaran_total_pages > 1): ?>
                <?php
                    $pagination_start = max(1, min($pendaftaran_page - 1, $pendaftaran_total_pages - 2));
                    $pagination_end = min($pendaftaran_total_pages, $pagination_start + 2);
                ?>
                <nav class="mt-3" aria-label="Navigasi halaman pendaftaran">
                    <ul class="pagination justify-content-center">
                        <li class="page-item<?= $pendaftaran_page === 1 ? ' disabled' : '' ?>">
                            <a class="page-link" href="admin2021.php?page=pendaftaran&amp;halaman=1" aria-label="Halaman awal" style="min-width: 44px; min-height: 44px; display: flex; align-items: center; justify-content: center;">Awal</a>
                        </li>
                        <?php for ($pagination_page = $pagination_start; $pagination_page <= $pagination_end; $pagination_page++): ?>
                            <li class="page-item<?= $pagination_page === $pendaftaran_page ? ' active' : '' ?>">
                                <a class="page-link" href="admin2021.php?page=pendaftaran&amp;halaman=<?= $pagination_page ?>"<?= $pagination_page === $pendaftaran_page ? ' aria-current="page"' : '' ?> style="min-width: 44px; min-height: 44px; display: flex; align-items: center; justify-content: center;">
                                    <?= $pagination_page ?>
                                </a>
                            </li>
                        <?php endfor; ?>
                        <li class="page-item<?= $pendaftaran_page === $pendaftaran_total_pages ? ' disabled' : '' ?>">
                            <a class="page-link" href="admin2021.php?page=pendaftaran&amp;halaman=<?= $pendaftaran_total_pages ?>" aria-label="Halaman akhir" style="min-width: 44px; min-height: 44px; display: flex; align-items: center; justify-content: center;">Akhir</a>
                        </li>
                    </ul>
                </nav>
            <?php endif; ?>

        </div>
        <!-- Tutup div utama untuk tampilan responsif -->
            
            <style>
                #pendaftaranModal.pendaftaran-create-modal .modal-dialog {
                    width: calc(100vw - 2rem);
                    max-width: 800px;
                    margin: 1rem auto;
                }
                .pendaftaran-create-modal .modal-content {
                    overflow: hidden;
                    border-radius: 20px;
                }
                .pendaftaran-create-modal form {
                    display: flex;
                    flex: 1 1 auto;
                    flex-direction: column;
                    min-height: 0;
                }
                .pendaftaran-create-modal .modal-header,
                .pendaftaran-create-modal .modal-footer {
                    flex: 0 0 auto;
                }
                .pendaftaran-create-modal .modal-title {
                    color: #173b2c;
                    font-weight: 700;
                }
                .pendaftaran-create-modal .modal-body {
                    flex: 1 1 0%;
                    min-height: 0;
                    overflow-x: hidden;
                    overflow-y: auto;
                    overscroll-behavior-y: contain;
                    -webkit-overflow-scrolling: touch;
                }
                .pendaftaran-form-section {
                    margin-bottom: 16px;
                    padding: 16px;
                    border: 1px solid #e8eee9;
                    border-radius: 16px;
                    background: #fbfcfb;
                }
                .pendaftaran-form-section h6 {
                    display: flex;
                    align-items: center;
                    gap: 9px;
                    margin: 0 0 15px;
                    color: #14532d;
                    font-size: .95rem;
                    font-weight: 700;
                }
                .pendaftaran-form-section h6 i {
                    width: 20px;
                    text-align: center;
                }
                .pendaftaran-create-modal .form-label {
                    margin-bottom: 7px;
                    color: #47554c;
                    font-size: .84rem;
                    font-weight: 600;
                }
                .pendaftaran-create-modal .form-control,
                .pendaftaran-create-modal .form-select {
                    min-height: 48px;
                    border-color: #dce5de;
                    border-radius: 12px;
                    font-size: 16px;
                }
                .pendaftaran-create-modal textarea.form-control {
                    min-height: 76px;
                }
                .pendaftaran-create-modal input[type="file"].form-control {
                    height: auto;
                    min-height: 48px;
                    padding: 9px;
                    font-size: .82rem;
                }
                .pendaftaran-create-modal .modal-footer {
                    gap: 9px;
                    padding: 14px 20px;
                    border-top: 1px solid #edf1ed;
                    background: #fff;
                }
                .pendaftaran-create-modal .modal-footer .btn {
                    min-height: 48px;
                }
                @media (max-width: 767.98px) {
                    #pendaftaranModal.pendaftaran-create-modal .modal-dialog {
                        display: flex;
                        align-items: stretch;
                        width: 100%;
                        max-width: none;
                        min-height: 100%;
                        height: 100%;
                        height: 100dvh !important;
                        margin: 0 !important;
                    }
                    .pendaftaran-create-modal .modal-content {
                        display: flex;
                        flex: 1 1 auto;
                        flex-direction: column;
                        min-height: 0;
                        height: 100%;
                        max-height: 100%;
                        border-radius: 0;
                    }
                    .pendaftaran-create-modal form {
                        height: 100%;
                    }
                    .pendaftaran-create-modal .modal-header {
                        padding: calc(16px + env(safe-area-inset-top)) 18px 16px;
                    }
                    .pendaftaran-create-modal .modal-body {
                        padding: 16px;
                        touch-action: pan-y;
                    }
                    .pendaftaran-form-section {
                        margin-bottom: 12px;
                        padding: 14px;
                        border-radius: 15px;
                    }
                    .pendaftaran-form-section .row {
                        --bs-gutter-x: 0;
                    }
                    .pendaftaran-form-section .row > [class*="col-"] {
                        width: 100%;
                    }
                    .pendaftaran-create-modal .modal-footer {
                        padding: 12px 16px calc(12px + env(safe-area-inset-bottom));
                    }
                    .pendaftaran-create-modal .modal-footer .btn {
                        flex: 1;
                        border-radius: 13px;
                        font-weight: 700;
                    }
                }
            </style>
            <!-- Modal Pendaftaran Santri Responsif untuk HP -->
            <div class="modal fade <?= $edit_pendaftaran ? '' : 'pendaftaran-create-modal' ?>" id="pendaftaranModal" tabindex="-1" aria-labelledby="pendaftaranModalTitle" aria-hidden="true">
                <div class="modal-dialog modal-dialog-scrollable">
                    <div class="modal-content">
                        <form method="POST" enctype="multipart/form-data">
                            <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                            <?php if ($edit_pendaftaran): ?>
                            <input type="hidden" name="id_pendaftaran" value="<?= $edit_pendaftaran['id'] ?>">
                            <?php endif; ?>
                            <div class="modal-header">
                                <div>
                                    <h5 class="modal-title" id="pendaftaranModalTitle"><?= $edit_pendaftaran ? (($_GET['mode'] ?? '') === 'edit' ? 'Edit Data Santri #' : 'Detail Pendaftaran Santri #') . $edit_pendaftaran['id'] : 'Tambah Data Santri' ?></h5>
                                    <?php if (!$edit_pendaftaran): ?><small class="text-muted">Lengkapi data santri dan orang tua.</small><?php endif; ?>
                                </div>
                                <?php if ($edit_pendaftaran): ?>
                                <a href="admin2021.php?page=pendaftaran" class="btn-close"></a>
                                <?php else: ?>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                <?php endif; ?>
                            </div>
                            <?php if ($edit_pendaftaran): ?>
                            <div class="modal-body">
                                <?php if (($_GET['mode'] ?? '') === 'edit'): ?>
                                <h6>Data Diri Santri</h6>
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Nama Lengkap *</label>
                                        <input type="text" name="nama_lengkap" class="form-control" maxlength="150" required value="<?= $controller->escape($edit_pendaftaran['nama_lengkap']) ?>" style="min-height: 48px;">
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Tempat Lahir *</label>
                                        <input type="text" name="tempat_lahir" class="form-control" maxlength="100" required value="<?= $controller->escape($edit_pendaftaran['tempat_lahir']) ?>" style="min-height: 48px;">
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Tanggal Lahir *</label>
                                        <input type="date" name="tanggal_lahir" class="form-control" required value="<?= $controller->escape($edit_pendaftaran['tanggal_lahir']) ?>" style="min-height: 48px;">
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <label class="form-label">Jenis Kelamin *</label>
                                        <select name="jenis_kelamin" class="form-select" required style="min-height: 48px;">
                                            <option value="L" <?= $edit_pendaftaran['jenis_kelamin'] === 'L' ? 'selected' : '' ?>>Laki-laki</option>
                                            <option value="P" <?= $edit_pendaftaran['jenis_kelamin'] === 'P' ? 'selected' : '' ?>>Perempuan</option>
                                        </select>
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <label class="form-label">Agama</label>
                                        <input type="text" name="agama" class="form-control" maxlength="50" value="<?= $controller->escape($edit_pendaftaran['agama']) ?>" style="min-height: 48px;">
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Status Santri *</label>
                                        <select name="status_santri" class="form-select" required style="min-height: 48px;">
                                            <option value="aktif" <?= ($edit_pendaftaran['status_santri'] ?? 'aktif') === 'aktif' ? 'selected' : '' ?>>Aktif</option>
                                            <option value="tidak_aktif" <?= ($edit_pendaftaran['status_santri'] ?? '') === 'tidak_aktif' ? 'selected' : '' ?>>Tidak Aktif</option>
                                            <option value="lulus" <?= ($edit_pendaftaran['status_santri'] ?? '') === 'lulus' ? 'selected' : '' ?>>Lulus</option>
                                        </select>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Asal Sekolah</label>
                                        <input type="text" name="asal_sekolah" class="form-control" maxlength="200" value="<?= $controller->escape($edit_pendaftaran['asal_sekolah']) ?>" style="min-height: 48px;">
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">No. HP Santri *</label>
                                        <input type="tel" name="no_hp" class="form-control" maxlength="20" required value="<?= $controller->escape($edit_pendaftaran['no_hp']) ?>" style="min-height: 48px;">
                                    </div>
                                    <div class="col-12 mb-3">
                                        <label class="form-label">Alamat Lengkap *</label>
                                        <textarea name="alamat_lengkap" class="form-control" rows="2" required style="min-height: 60px;"><?= $controller->escape($edit_pendaftaran['alamat_lengkap']) ?></textarea>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Email</label>
                                        <input type="email" name="email" class="form-control" maxlength="100" value="<?= $controller->escape($edit_pendaftaran['email']) ?>" style="min-height: 48px;">
                                    </div>
                                </div>
                                <h6>Data Orang Tua</h6>
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Nama Ayah *</label>
                                        <input type="text" name="nama_ayah" class="form-control" maxlength="150" required value="<?= $controller->escape($edit_pendaftaran['nama_ayah']) ?>" style="min-height: 48px;">
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Pekerjaan Ayah</label>
                                        <input type="text" name="pekerjaan_ayah" class="form-control" maxlength="150" value="<?= $controller->escape($edit_pendaftaran['pekerjaan_ayah']) ?>" style="min-height: 48px;">
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Nama Ibu *</label>
                                        <input type="text" name="nama_ibu" class="form-control" maxlength="150" required value="<?= $controller->escape($edit_pendaftaran['nama_ibu']) ?>" style="min-height: 48px;">
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Pekerjaan Ibu</label>
                                        <input type="text" name="pekerjaan_ibu" class="form-control" maxlength="150" value="<?= $controller->escape($edit_pendaftaran['pekerjaan_ibu']) ?>" style="min-height: 48px;">
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">No. HP Orang Tua *</label>
                                        <input type="tel" name="no_hp_orangtua" class="form-control" maxlength="20" required value="<?= $controller->escape($edit_pendaftaran['no_hp_orangtua']) ?>">
                                    </div>
                                    <div class="col-12 mb-3">
                                        <label class="form-label">Alamat Orang Tua</label>
                                        <textarea name="alamat_orangtua" class="form-control" rows="2"><?= $controller->escape($edit_pendaftaran['alamat_orangtua']) ?></textarea>
                                    </div>
                                </div>
                                <h6>Ganti Foto atau Berkas (opsional)</h6>
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Foto Santri</label>
                                        <div class="camera-capture" data-camera-capture>
                                            <input type="file" name="foto_santri" accept="image/jpeg,image/png,image/gif" class="d-none" data-camera-input>
                                            <video class="w-100 rounded d-none mb-2" data-camera-video autoplay playsinline style="max-height: 320px; object-fit: contain; background: #212529;"></video>
                                            <img class="img-thumbnail d-none mb-2" alt="Pratinjau foto santri" data-camera-preview style="max-height: 220px;">
                                            <div class="d-flex flex-wrap gap-2">
                                                <button type="button" class="btn btn-outline-primary btn-sm" data-camera-open>
                                                    <i class="fas fa-camera me-1"></i>Buka Kamera
                                                </button>
                                                <button type="button" class="btn btn-success btn-sm" data-camera-take disabled>
                                                    <i class="fas fa-camera-retro me-1"></i>Ambil Foto
                                                </button>
                                            </div>
                                            <small class="form-text text-muted d-block">Foto diambil langsung dari kamera HP atau webcam. Maksimal 5 MB.</small>
                                            <div class="small mt-1" role="status" data-camera-status></div>
                                        </div>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Foto Bersama Keluarga</label>
                                        <div class="camera-capture" data-camera-capture>
                                            <input type="file" name="foto_keluarga" accept="image/jpeg,image/png,image/gif" class="d-none" data-camera-input>
                                            <video class="w-100 rounded d-none mb-2" data-camera-video autoplay playsinline style="max-height: 320px; object-fit: contain; background: #212529;"></video>
                                            <img class="img-thumbnail d-none mb-2" alt="Pratinjau foto keluarga" data-camera-preview style="max-height: 220px;">
                                            <div class="d-flex flex-wrap gap-2">
                                                <button type="button" class="btn btn-outline-primary btn-sm" data-camera-open>
                                                    <i class="fas fa-camera me-1"></i>Buka Kamera
                                                </button>
                                                <button type="button" class="btn btn-success btn-sm" data-camera-take disabled>
                                                    <i class="fas fa-camera-retro me-1"></i>Ambil Foto
                                                </button>
                                            </div>
                                            <small class="form-text text-muted d-block">Foto diambil langsung dari kamera HP atau webcam. Maksimal 5 MB.</small>
                                            <div class="small mt-1" role="status" data-camera-status></div>
                                        </div>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Berkas Raport</label>
                                        <input type="file" name="berkas_raport" class="form-control" accept=".pdf,.jpg,.jpeg,.png">
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Akta Kelahiran</label>
                                        <input type="file" name="berkas_akta" class="form-control" accept=".pdf,.jpg,.jpeg,.png">
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Kartu Keluarga</label>
                                        <input type="file" name="berkas_kk" class="form-control" accept=".pdf,.jpg,.jpeg,.png">
                                    </div>
                                </div>
                                <div class="alert alert-info mb-0">Berkas dan foto yang sudah tersimpan tetap digunakan jika tidak memilih file pengganti.</div>
                                <?php else: ?>
                                <div class="row">
                                    <div class="col-md-6">
                                        <h6>Data Diri Santri</h6>
                                        <table class="table table-sm">
                                            <tr><th>Nama Lengkap</th><td><?= $controller->escape($edit_pendaftaran['nama_lengkap']) ?></td></tr>
                                            <tr><th>TTL</th><td><?= $controller->escape($edit_pendaftaran['tempat_lahir']) ?>, <?= date('d/m/Y', strtotime($edit_pendaftaran['tanggal_lahir'])) ?></td></tr>
                                            <tr><th>Jenis Kelamin</th><td><?= $edit_pendaftaran['jenis_kelamin'] == 'L' ? 'Laki-laki' : 'Perempuan' ?></td></tr>
                                            <tr><th>Agama</th><td><?= $controller->escape($edit_pendaftaran['agama'] ?: '-') ?></td></tr>
                                            <tr><th>Asal Sekolah</th><td><?= $controller->escape($edit_pendaftaran['asal_sekolah']) ?></td></tr>
                                            <tr><th>Alamat</th><td><?= $controller->escape($edit_pendaftaran['alamat_lengkap']) ?></td></tr>
                                            <tr><th>No HP</th><td><?= $controller->escape($edit_pendaftaran['no_hp']) ?></td></tr>
                                            <tr><th>Email</th><td><?= $controller->escape($edit_pendaftaran['email']) ?></td></tr>
                                            <tr><th>Tanggal Daftar</th><td><?= $controller->escape(date('d/m/Y H:i', strtotime($edit_pendaftaran['created_at']))) ?></td></tr>
                                            <tr><th>Terakhir Diperbarui</th><td><?= !empty($edit_pendaftaran['updated_at']) ? $controller->escape(date('d/m/Y H:i', strtotime($edit_pendaftaran['updated_at']))) : '-' ?></td></tr>
                                        </table>
                                    </div>
                                    <div class="col-md-6">
                                        <h6>Data Orang Tua</h6>
                                        <table class="table table-sm">
                                            <tr><th>Nama Ayah</th><td><?= $controller->escape($edit_pendaftaran['nama_ayah']) ?></td></tr>
                                            <tr><th>Pekerjaan Ayah</th><td><?= $controller->escape($edit_pendaftaran['pekerjaan_ayah']) ?></td></tr>
                                            <tr><th>Nama Ibu</th><td><?= $controller->escape($edit_pendaftaran['nama_ibu']) ?></td></tr>
                                            <tr><th>Pekerjaan Ibu</th><td><?= $controller->escape($edit_pendaftaran['pekerjaan_ibu']) ?></td></tr>
                                            <tr><th>No HP Orang Tua</th><td><?= $controller->escape($edit_pendaftaran['no_hp_orangtua']) ?></td></tr>
                                            <tr><th>Alamat Orang Tua</th><td><?= $controller->escape($edit_pendaftaran['alamat_orangtua']) ?></td></tr>
                                        </table>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <h6>Foto Santri</h6>
                                        <?php if (!empty($edit_pendaftaran['foto_santri'])): ?>
                                        <a href="<?= $controller->escape($edit_pendaftaran['foto_santri']) ?>" target="_blank" rel="noopener">
                                            <img src="<?= $controller->escape($edit_pendaftaran['foto_santri']) ?>" class="img-thumbnail" style="max-width: 220px; max-height: 220px;" alt="Foto santri">
                                        </a>
                                        <?php else: ?><span class="text-muted">Belum ada foto.</span><?php endif; ?>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <h6>Foto Bersama Keluarga</h6>
                                        <?php if (!empty($edit_pendaftaran['foto_keluarga'])): ?>
                                        <a href="<?= $controller->escape($edit_pendaftaran['foto_keluarga']) ?>" target="_blank" rel="noopener">
                                            <img src="<?= $controller->escape($edit_pendaftaran['foto_keluarga']) ?>" class="img-thumbnail" style="max-width: 220px; max-height: 220px;" alt="Foto bersama keluarga">
                                        </a>
                                        <?php else: ?><span class="text-muted">Belum ada foto.</span><?php endif; ?>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-12">
                                        <h6>Berkas Persyaratan</h6>
                                        <table class="table table-sm">
                                            <tr><th>Raport</th><td><?= $edit_pendaftaran['berkas_raport'] ? '<a href="'.$controller->escape($edit_pendaftaran['berkas_raport']).'" target="_blank" rel="noopener">Download</a>' : '-' ?></td></tr>
                                            <tr><th>Akta Kelahiran</th><td><?= $edit_pendaftaran['berkas_akta'] ? '<a href="'.$controller->escape($edit_pendaftaran['berkas_akta']).'" target="_blank" rel="noopener">Download</a>' : '-' ?></td></tr>
                                            <tr><th>Kartu Keluarga</th><td><?= $edit_pendaftaran['berkas_kk'] ? '<a href="'.$controller->escape($edit_pendaftaran['berkas_kk']).'" target="_blank" rel="noopener">Download</a>' : '-' ?></td></tr>
                                        </table>
                                    </div>
                                </div>
                                <hr>
                                <div class="row">
                                    <div class="col-md-6">
                                        <label>Update Status</label>
                                        <select name="status_pendaftaran" class="form-control">
                                            <option value="baru" <?= $edit_pendaftaran['status_pendaftaran'] == 'baru' ? 'selected' : '' ?>>Baru</option>
                                            <option value="diproses" <?= $edit_pendaftaran['status_pendaftaran'] == 'diproses' ? 'selected' : '' ?>>Diproses</option>
                                            <option value="diterima" <?= $edit_pendaftaran['status_pendaftaran'] == 'diterima' ? 'selected' : '' ?>>Diterima</option>
                                            <option value="ditolak" <?= $edit_pendaftaran['status_pendaftaran'] == 'ditolak' ? 'selected' : '' ?>>Ditolak</option>
                                        </select>
                                    </div>
                                    <div class="col-md-6">
                                        <label>Catatan Admin</label>
                                        <textarea name="catatan_admin" class="form-control" rows="2"><?= $controller->escape($edit_pendaftaran['catatan_admin']) ?></textarea>
                                    </div>
                                </div>
                                <?php endif; ?>
                            </div>
                            <div class="modal-footer">
                                <a href="admin2021.php?page=pendaftaran" class="btn btn-secondary"><?= (($_GET['mode'] ?? '') === 'edit') ? 'Batal' : 'Tutup' ?></a>
                                <?php if (($_GET['mode'] ?? '') === 'edit'): ?>
                                <button type="submit" name="update_data_pendaftaran" class="btn btn-primary">Simpan Perubahan</button>
                                <?php else: ?>
                                <button type="submit" name="update_status" class="btn btn-primary">Update Status</button>
                                <?php endif; ?>
                            </div>
                            <?php else: ?>
                            <div class="modal-body">
                                <section class="pendaftaran-form-section">
                                <h6><i class="fas fa-user-graduate" aria-hidden="true"></i>Data Diri Santri</h6>
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Nama Lengkap *</label>
                                        <input type="text" name="nama_lengkap" class="form-control" maxlength="150" required>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Tempat Lahir *</label>
                                        <input type="text" name="tempat_lahir" class="form-control" maxlength="100" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Tanggal Lahir *</label>
                                        <input type="date" name="tanggal_lahir" class="form-control" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Jenis Kelamin *</label>
                                        <select name="jenis_kelamin" class="form-select" required>
                                            <option value="">Pilih...</option>
                                            <option value="L">Laki-laki</option>
                                            <option value="P">Perempuan</option>
                                        </select>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Agama</label>
                                        <input type="text" name="agama" class="form-control" maxlength="50" value="Islam">
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Asal Sekolah</label>
                                        <input type="text" name="asal_sekolah" class="form-control" maxlength="200">
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">No. HP Santri *</label>
                                        <input type="tel" name="no_hp" class="form-control" maxlength="20" required>
                                    </div>
                                    <div class="col-12 mb-3">
                                        <label class="form-label">Alamat Lengkap *</label>
                                        <textarea name="alamat_lengkap" class="form-control" rows="2" required></textarea>
                                    </div>
                                    <div class="col-12 mb-3">
                                        <label class="form-label">Email</label>
                                        <input type="email" name="email" class="form-control" maxlength="100">
                                    </div>
                                </div>

                                </section>
                                <section class="pendaftaran-form-section">
                                <h6><i class="fas fa-camera" aria-hidden="true"></i>Foto Santri dan Keluarga</h6>
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Upload Foto Santri</label>
                                        <input type="file" name="foto_santri" class="form-control" accept="image/jpeg,image/png,image/gif">
                                        <small class="form-text text-muted">JPG, JPEG, PNG, atau GIF; maksimal 5 MB.</small>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Upload Foto Bersama Keluarga</label>
                                        <input type="file" name="foto_keluarga" class="form-control" accept="image/jpeg,image/png,image/gif">
                                        <small class="form-text text-muted">JPG, JPEG, PNG, atau GIF; maksimal 5 MB.</small>
                                    </div>
                                </div>

                                </section>
                                <section class="pendaftaran-form-section">
                                <h6><i class="fas fa-users" aria-hidden="true"></i>Data Orang Tua</h6>
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Nama Ayah *</label>
                                        <input type="text" name="nama_ayah" class="form-control" maxlength="150" required>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Pekerjaan Ayah</label>
                                        <input type="text" name="pekerjaan_ayah" class="form-control" maxlength="150">
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Nama Ibu *</label>
                                        <input type="text" name="nama_ibu" class="form-control" maxlength="150" required>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Pekerjaan Ibu</label>
                                        <input type="text" name="pekerjaan_ibu" class="form-control" maxlength="150">
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">No. HP Orang Tua *</label>
                                        <input type="tel" name="no_hp_orangtua" class="form-control" maxlength="20" required>
                                    </div>
                                    <div class="col-12 mb-3">
                                        <label class="form-label">Alamat Orang Tua</label>
                                        <textarea name="alamat_orangtua" class="form-control" rows="2"></textarea>
                                    </div>
                                </div>

                                </section>
                                <section class="pendaftaran-form-section mb-0">
                                <h6><i class="fas fa-folder-open" aria-hidden="true"></i>Berkas Persyaratan <span class="text-muted fw-normal">(opsional)</span></h6>
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Upload Berkas Raport</label>
                                        <input type="file" name="berkas_raport" class="form-control" accept=".pdf,.jpg,.jpeg,.png">
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Upload Akta Kelahiran</label>
                                        <input type="file" name="berkas_akta" class="form-control" accept=".pdf,.jpg,.jpeg,.png">
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Upload Kartu Keluarga</label>
                                        <input type="file" name="berkas_kk" class="form-control" accept=".pdf,.jpg,.jpeg,.png">
                                    </div>
                                    <div class="col-12"><small class="form-text text-muted">Format PDF, JPG, JPEG, atau PNG; maksimal 5 MB per file.</small></div>
                                </div>
                                </section>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                                <button type="submit" name="tambah_pendaftaran" class="btn btn-success"><i class="fas fa-check me-2" aria-hidden="true"></i>Simpan Data Santri</button>
                            </div>
                            <?php endif; ?>
                        </form>
                    </div>
                </div>
            </div>
            <?php if ($edit_pendaftaran): ?>
            <script>
            document.addEventListener('DOMContentLoaded', function() {
                bootstrap.Modal.getOrCreateInstance(document.getElementById('pendaftaranModal')).show();
            });
            </script>
            <script>
            (function () {
                const modal = document.getElementById('pendaftaranModal');
                const cameraWidgets = Array.from(modal.querySelectorAll('[data-camera-capture]'));

                function stopCamera(widget) {
                    const video = widget.querySelector('[data-camera-video]');
                    if (video.srcObject) {
                        video.srcObject.getTracks().forEach(track => track.stop());
                        video.srcObject = null;
                    }
                    video.classList.add('d-none');
                    widget.querySelector('[data-camera-take]').disabled = true;
                }

                cameraWidgets.forEach(widget => {
                    const video = widget.querySelector('[data-camera-video]');
                    const preview = widget.querySelector('[data-camera-preview]');
                    const input = widget.querySelector('[data-camera-input]');
                    const status = widget.querySelector('[data-camera-status]');

                    widget.querySelector('[data-camera-open]').addEventListener('click', async function () {
                        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
                            status.textContent = 'Kamera membutuhkan HTTPS atau akses melalui localhost, dan browser yang mendukung kamera.';
                            status.className = 'small mt-1 text-danger';
                            return;
                        }

                        stopCamera(widget);
                        try {
                            video.srcObject = await navigator.mediaDevices.getUserMedia({
                                video: { facingMode: { ideal: 'environment' } },
                                audio: false
                            });
                            await video.play();
                            video.classList.remove('d-none');
                            preview.classList.add('d-none');
                            widget.querySelector('[data-camera-take]').disabled = false;
                            status.textContent = 'Kamera siap. Arahkan kamera lalu ambil foto.';
                            status.className = 'small mt-1 text-success';
                        } catch (error) {
                            status.textContent = error.name === 'NotAllowedError'
                                ? 'Akses kamera ditolak. Izinkan kamera di browser lalu coba lagi.'
                                : 'Kamera tidak dapat dibuka. Periksa kamera dan izin browser.';
                            status.className = 'small mt-1 text-danger';
                        }
                    });

                    widget.querySelector('[data-camera-take]').addEventListener('click', function () {
                        if (!video.videoWidth || !video.videoHeight) {
                            status.textContent = 'Kamera belum siap. Tunggu sebentar lalu coba lagi.';
                            status.className = 'small mt-1 text-danger';
                            return;
                        }

                        const canvas = document.createElement('canvas');
                        canvas.width = video.videoWidth;
                        canvas.height = video.videoHeight;
                        canvas.getContext('2d').drawImage(video, 0, 0, canvas.width, canvas.height);
                        canvas.toBlob(function (blob) {
                            if (!blob) {
                                status.textContent = 'Foto gagal diproses. Silakan ambil ulang.';
                                status.className = 'small mt-1 text-danger';
                                return;
                            }
                            if (blob.size > 5000000) {
                                status.textContent = 'Ukuran foto melebihi 5 MB. Ambil foto dengan resolusi lebih rendah.';
                                status.className = 'small mt-1 text-danger';
                                return;
                            }

                            const filename = input.name + '.jpg';
                            const capturedFile = new File([blob], filename, { type: 'image/jpeg' });
                            const transfer = new DataTransfer();
                            transfer.items.add(capturedFile);
                            input.files = transfer.files;
                            preview.src = URL.createObjectURL(blob);
                            preview.classList.remove('d-none');
                            stopCamera(widget);
                            status.textContent = 'Foto siap disimpan. Ambil foto lagi untuk menggantinya.';
                            status.className = 'small mt-1 text-success';
                        }, 'image/jpeg', 0.88);
                    });
                });

                modal.addEventListener('hidden.bs.modal', function () {
                    cameraWidgets.forEach(stopCamera);
                });
            })();
            </script>
            <?php endif; ?>
<?php
    // Kelola Slider
    elseif ($page == 'slider'):
        if (isset($_GET['msg'])) $success_msg = "Berhasil memproses data!";
?>
        <!-- Header Responsif untuk HP -->
        <div class="d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center mb-4 gap-3">
            <h2 class="mb-0 fs-3">Kelola Hero Slider</h2>
            <button type="button" class="btn btn-success w-100 w-sm-auto" style="min-height: 48px; display: flex; align-items: center; justify-content: center;" data-bs-toggle="modal" data-bs-target="#sliderModal" 
                onclick="if (window.location.href.includes('edit_slider')) { window.location.href='admin2021.php?page=slider'; return false; }">
                <i class="fas fa-plus me-2"></i>Tambah Slider
            </button>
        </div>
        
        <?php if ($success_msg): ?><div class="alert alert-success"><?= $controller->escape($success_msg) ?></div><?php endif; ?>
        <?php if ($error_msg): ?><div class="alert alert-danger"><?= $controller->escape($error_msg) ?></div><?php endif; ?>
        
        <!-- Tampilan Slider Responsif untuk HP & Desktop -->
        <div class="row g-4 mt-2">
            <?php foreach ($slider_list as $index => $slider): ?>
            <div class="col-12 col-md-6 col-lg-4">
                <div class="card h-100 shadow-sm">
                    <!-- Gambar Slider -->
                    <div class="position-relative">
                        <img src="<?= $controller->optimizeImage($slider['gambar_url'], 400, 225) ?>" class="card-img-top rounded-top" alt="Slider" style="height: 180px; object-fit: cover;">
                        <!-- Badge Status -->
                        <span class="position-absolute top-2 end-2 badge <?= $slider['aktif'] ? 'bg-success' : 'bg-secondary' ?>">
                            <?= $slider['aktif'] ? 'Aktif' : 'Nonaktif' ?>
                        </span>
                    </div>
                    <!-- Isi Card -->
                    <div class="card-body">
                        <h5 class="card-title fw-bold mb-2"><?= $controller->escape($slider['judul']) ?></h5>
                        <p class="card-text text-muted small mb-3">
                            <i class="fas fa-sort me-1"></i> Urutan: <?= $slider['urutan'] ?>
                        </p>
                        <!-- Tombol Aksi - Touch Friendly -->
                        <div class="d-flex gap-2">
                            <a href="admin2021.php?page=slider&edit_slider=<?= $slider['id'] ?>" class="btn btn-primary flex-grow-1" style="min-height: 44px; display: flex; align-items: center; justify-content: center;">
                                <i class="fas fa-edit me-1"></i> Edit
                            </a>
                            <a href="admin2021.php?delete_slider=<?= $slider['id'] ?>" class="btn btn-danger delete-btn" style="min-width: 44px; min-height: 44px; display: flex; align-items: center; justify-content: center;">
                                <i class="fas fa-trash"></i>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        
        <!-- Modal Slider Responsif untuk HP -->
        <div class="modal fade" id="sliderModal" tabindex="-1">
            <div class="modal-dialog modal-dialog-centered" style="width: calc(100vw - 2rem); max-width: 500px; margin: 1.75rem auto;">
                <div class="modal-content">
                    <form method="POST" enctype="multipart/form-data">
                        <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                        <input type="hidden" name="id" value="<?= $edit_slider ? $edit_slider['id'] : 0 ?>">
                        <div class="modal-header">
                            <h5 class="modal-title"><?= $edit_slider ? 'Edit' : 'Tambah' ?> Slider</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <!-- Debug: <?= var_export($edit_slider, true) ?> - GET: <?= var_export($_GET, true) ?> -->
                        <div class="modal-body">
                            <div class="mb-3">
                                <label>Upload Gambar</label>
                                <input type="file" name="gambar_file" class="form-control" accept="image/*">
                                <small class="text-muted">Atau masukkan URL gambar di bawah:</small>
                            </div>
                            <div class="mb-3">
                                <label>URL Gambar</label>
                                <input type="url" name="gambar_url" class="form-control" value="<?= $edit_slider ? $controller->escape($edit_slider['gambar_url']) : '' ?>">
                                <?php if ($edit_slider && !empty($edit_slider['gambar_url'])): ?>
                                    <small class="text-muted">Gambar saat ini: <img src="<?= $controller->escape($edit_slider['gambar_url']) ?>" width="100" class="mt-2"></small>
                                <?php endif; ?>
                            </div>
                            <div class="mb-3">
                                <label>Urutan</label>
                                <input type="number" name="urutan" class="form-control" value="<?= $edit_slider ? $edit_slider['urutan'] : 0 ?>">
                            </div>
                            <div class="mb-3">
                                <label><input type="checkbox" name="aktif" <?= $edit_slider && $edit_slider['aktif'] ? 'checked' : '' ?>> Aktif</label>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                            <button type="submit" name="simpan_slider" class="btn btn-success">Simpan</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
<?php
    // Galeri Foto
    elseif ($page == 'galeri'):
        if (isset($_GET['msg'])) {
            $success_msg = $_GET['msg'] === 'deleted'
                ? 'Foto galeri berhasil dihapus.'
                : 'Foto galeri berhasil ditambahkan.';
        }
?>
        <!-- Header Galeri Responsif -->
        <div class="mb-4">
            <h2 class="fs-3">Galeri Foto</h2>
            <p class="text-muted mb-0">Unggah foto untuk ditampilkan pada galeri di halaman utama.</p>
        </div>

        <?php if ($success_msg): ?><div class="alert alert-success"><?= $controller->escape($success_msg) ?></div><?php endif; ?>
        <?php if ($error_msg): ?><div class="alert alert-danger"><?= $controller->escape($error_msg) ?></div><?php endif; ?>

        <!-- Form Tambah Foto Galeri Responsif untuk HP -->
        <div class="card mb-4 shadow-sm">
            <div class="card-header bg-white"><h5 class="mb-0">Tambah Foto Galeri</h5></div>
            <div class="card-body">
                <form method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="csrf_token" value="<?= $controller->escape($csrf_token) ?>">
                    <div class="row g-4">
                        <div class="col-12">
                            <label for="captionGaleri" class="form-label">Judul atau keterangan foto *</label>
                            <input type="text" id="captionGaleri" name="caption" class="form-control" maxlength="255" required style="min-height: 48px;">
                        </div>
                        <div class="col-12">
                            <label for="fotoGaleri" class="form-label">Pilih foto *</label>
                            <input type="file" id="fotoGaleri" name="foto_galeri" class="form-control" accept=".jpg,.jpeg,.png,.gif" required style="min-height: 48px;">
                            <div class="form-text">JPG, JPEG, PNG, atau GIF; maksimal 5 MB.</div>
                            <div id="previewGaleriWrapper" class="mt-3 d-none">
                                <div class="small text-muted mb-2">Pratinjau foto</div>
                                <img id="previewGaleri" src="" alt="Pratinjau foto galeri" class="img-thumbnail" style="max-height: 220px; width: 100%; object-fit: cover;">
                            </div>
                        </div>
                        <div class="col-12">
                            <button type="submit" name="simpan_foto_galeri" value="1" class="btn btn-success w-100" style="min-height: 48px; display: flex; align-items: center; justify-content: center;">
                                <i class="fas fa-upload me-2"></i>Unggah Foto
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <div class="row g-4">
            <?php foreach ($gallery_photo_list as $galleryPhoto): ?>
            <?php $galleryPhotoUrl = $controller->getGalleryPhotoUrl($galleryPhoto['image_url']); ?>
            <div class="col-6 col-md-4 col-lg-3">
                <div class="card h-100 shadow-sm">
                    <?php if ($galleryPhotoUrl !== ''): ?>
                    <a
                        href="<?= $controller->escape($galleryPhotoUrl) ?>"
                        target="_blank"
                        rel="noopener noreferrer"
                        aria-label="Buka foto <?= $controller->escape($galleryPhoto['caption']) ?>"
                    >
                    <img
                        src="<?= $controller->escape($galleryPhotoUrl) ?>"
                        class="card-img-top d-block w-100 rounded-top"
                        alt="<?= $controller->escape($galleryPhoto['caption']) ?>"
                        loading="eager"
                        style="width: 100%; height: 160px; display: block; object-fit: cover; background: #f8f9fa;"
                    >
                    </a>
                    <?php else: ?>
                    <div class="d-flex align-items-center justify-content-center bg-light text-muted rounded-top" style="height: 160px;">
                        <span><i class="fas fa-image me-2"></i>Foto tidak ditemukan</span>
                    </div>
                    <?php endif; ?>
                    <div class="card-body d-flex flex-column p-3">
                        <h6 class="card-title small mb-2 text-truncate"><?= $controller->escape($galleryPhoto['caption']) ?></h6>
                        <form method="POST" class="mt-auto" onsubmit="return confirm('Hapus foto ini dari galeri?');">
                            <input type="hidden" name="csrf_token" value="<?= $controller->escape($csrf_token) ?>">
                            <input type="hidden" name="id_foto_galeri" value="<?= (int)$galleryPhoto['id'] ?>">
                            <button type="submit" name="hapus_foto_galeri" value="1" class="btn btn-sm btn-outline-danger w-100" style="min-height: 40px;">
                                <i class="fas fa-trash me-1"></i>Hapus
                            </button>
                        </form>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
            <?php if (empty($gallery_photo_list)): ?>
            <div class="col-12">
                <div class="alert alert-info mb-0">Belum ada foto di galeri. Unggah foto menggunakan formulir di atas.</div>
            </div>
            <?php endif; ?>
        </div>
        <script>
        (function () {
            const input = document.getElementById('fotoGaleri');
            const wrapper = document.getElementById('previewGaleriWrapper');
            const preview = document.getElementById('previewGaleri');
            let previewUrl = null;

            input.addEventListener('change', function () {
                if (previewUrl) {
                    URL.revokeObjectURL(previewUrl);
                    previewUrl = null;
                }

                const file = this.files && this.files[0];
                if (!file) {
                    preview.removeAttribute('src');
                    wrapper.classList.add('d-none');
                    return;
                }
                if (!file.type.startsWith('image/')) {
                    this.value = '';
                    preview.removeAttribute('src');
                    wrapper.classList.add('d-none');
                    return;
                }

                previewUrl = URL.createObjectURL(file);
                preview.src = previewUrl;
                wrapper.classList.remove('d-none');
            });
        })();
        </script>
<?php
    // Manajemen Berita
    elseif ($page == 'berita'):
        if (isset($_GET['msg'])) {
            $success_msg = [
                'created' => 'Berita berhasil ditambahkan.',
                'updated' => 'Berita berhasil diperbarui.',
                'deleted' => 'Berita berhasil dihapus.'
            ][$_GET['msg']] ?? '';
        }
?>
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-2">
            <div>
                <h2 class="fs-3 mb-1">Manajemen Berita</h2>
                <p class="text-muted mb-0">Kelola cerita dan berita kegiatan yang ditampilkan di halaman utama.</p>
            </div>
            <?php if ($edit_news): ?>
                <a href="admin2021.php?page=berita" class="btn btn-outline-secondary">Batal mengedit</a>
            <?php endif; ?>
        </div>

        <?php if ($success_msg): ?><div class="alert alert-success"><?= $controller->escape($success_msg) ?></div><?php endif; ?>
        <?php if ($error_msg): ?><div class="alert alert-danger"><?= $controller->escape($error_msg) ?></div><?php endif; ?>

        <div class="card shadow-sm mb-4">
            <div class="card-header bg-white">
                <h5 class="mb-0"><?= $edit_news ? 'Edit Berita' : 'Tambah Berita' ?></h5>
            </div>
            <div class="card-body">
                <form method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="csrf_token" value="<?= $controller->escape($csrf_token) ?>">
                    <input type="hidden" name="id_berita" value="<?= (int)($edit_news['id'] ?? 0) ?>">
                    <div class="mb-3">
                        <label for="judulBerita" class="form-label">Judul *</label>
                        <input type="text" id="judulBerita" name="judul_berita" class="form-control" maxlength="255" required
                               value="<?= $controller->escape($edit_news['title'] ?? '') ?>">
                    </div>
                    <div class="mb-3">
                        <label for="ringkasanBerita" class="form-label">Ringkasan</label>
                        <textarea id="ringkasanBerita" name="ringkasan_berita" class="form-control" maxlength="500" rows="2"><?= $controller->escape($edit_news['summary'] ?? '') ?></textarea>
                        <div class="form-text">Opsional, maksimal 500 karakter.</div>
                    </div>
                    <div class="mb-3">
                        <label for="isiBerita" class="form-label">Cerita / isi berita *</label>
                        <textarea id="isiBerita" name="isi_berita" class="form-control" rows="8" maxlength="100000" required><?= $controller->escape($edit_news['body'] ?? '') ?></textarea>
                    </div>
                    <div class="mb-3">
                        <label for="fotoBerita" class="form-label">Foto berita</label>
                        <input type="file" id="fotoBerita" name="foto_berita" class="form-control" accept=".jpg,.jpeg,.png,.gif">
                        <div class="form-text">JPG, JPEG, PNG, atau GIF; maksimal 5 MB. Kosongkan untuk mempertahankan foto saat ini.</div>
                        <?php if ($edit_news && !empty($edit_news['image_url'])): ?>
                            <img src="<?= $controller->escape($controller->optimizeImage($edit_news['image_url'], 400, 240)) ?>"
                                 class="img-thumbnail mt-3" style="max-height: 180px;" alt="Foto berita saat ini">
                        <?php endif; ?>
                    </div>
                    <div class="form-check mb-3">
                        <input type="checkbox" id="terbitkanBerita" name="terbitkan_berita" class="form-check-input" value="1"
                               <?= !empty($edit_news['is_published']) || !$edit_news ? 'checked' : '' ?>>
                        <label for="terbitkanBerita" class="form-check-label">Terbitkan di halaman utama</label>
                    </div>
                    <button type="submit" name="simpan_berita" value="1" class="btn btn-success">
                        <i class="fas fa-save me-1"></i><?= $edit_news ? 'Simpan Perubahan' : 'Simpan Berita' ?>
                    </button>
                </form>
            </div>
        </div>

        <h3 class="h5 mb-3">Daftar Berita</h3>
        <div class="row g-4">
            <?php foreach ($news_list as $news): ?>
            <div class="col-12 col-lg-6">
                <article class="card shadow-sm h-100">
                    <div class="row g-0 h-100">
                        <?php if (!empty($news['image_url'])): ?>
                        <div class="col-sm-4">
                            <img src="<?= $controller->escape($controller->optimizeImage($news['image_url'], 320, 240)) ?>"
                                 class="w-100 h-100" style="min-height: 180px; object-fit: cover;"
                                 alt="<?= $controller->escape($news['title']) ?>" loading="lazy">
                        </div>
                        <?php endif; ?>
                        <div class="<?= !empty($news['image_url']) ? 'col-sm-8' : 'col-12' ?>">
                            <div class="card-body d-flex flex-column h-100">
                                <div class="mb-2">
                                    <span class="badge <?= $news['is_published'] ? 'bg-success' : 'bg-secondary' ?>">
                                        <?= $news['is_published'] ? 'Terbit' : 'Draft' ?>
                                    </span>
                                    <small class="text-muted ms-2">
                                        <?= $controller->escape(date('d/m/Y H:i', strtotime($news['created_at']))) ?>
                                    </small>
                                </div>
                                <h4 class="h5 card-title"><?= $controller->escape($news['title']) ?></h4>
                                <?php $newsExcerpt = $news['summary'] ?: substr($news['body'], 0, 140); ?>
                                <p class="card-text text-muted"><?= $controller->escape($newsExcerpt) ?><?= strlen($news['body']) > 140 && !$news['summary'] ? '...' : '' ?></p>
                                <div class="d-flex gap-2 mt-auto">
                                    <a href="admin2021.php?page=berita&amp;edit_berita=<?= (int)$news['id'] ?>" class="btn btn-sm btn-outline-primary">Edit</a>
                                    <form method="POST" onsubmit="return confirm('Hapus berita ini?');">
                                        <input type="hidden" name="csrf_token" value="<?= $controller->escape($csrf_token) ?>">
                                        <input type="hidden" name="id_berita" value="<?= (int)$news['id'] ?>">
                                        <button type="submit" name="hapus_berita" value="1" class="btn btn-sm btn-outline-danger">Hapus</button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                </article>
            </div>
            <?php endforeach; ?>
            <?php if (empty($news_list)): ?>
            <div class="col-12"><div class="alert alert-info">Belum ada berita. Tambahkan berita menggunakan formulir di atas.</div></div>
            <?php endif; ?>
        </div>
<?php
    // Kelola Guru
    elseif ($page == 'guru'):
        if (isset($_GET['msg'])) $success_msg = "Berhasil memproses data!";
?>
        <!-- Header Guru Responsif untuk HP -->
        <div class="d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center mb-4 gap-3">
            <h2 class="mb-0 fs-3">Kelola Data Guru</h2>
            <button class="btn btn-success w-100 w-sm-auto" style="min-height: 48px; display: flex; align-items: center; justify-content: center;" data-bs-toggle="modal" data-bs-target="#guruModal">
                <i class="fas fa-plus me-2"></i>Tambah Guru
            </button>
        </div>
        
        <?php if ($success_msg): ?><div class="alert alert-success"><?= $controller->escape($success_msg) ?></div><?php endif; ?>
        <?php if ($error_msg): ?><div class="alert alert-danger"><?= $controller->escape($error_msg) ?></div><?php endif; ?>
        
        <!-- Tampilan Guru Responsif untuk HP & Desktop -->
        <div class="row g-4 mt-2">
            <?php foreach ($guru_list as $index => $guru): ?>
            <div class="col-12 col-md-6 col-lg-4">
                <div class="card h-100 shadow-sm">
                    <!-- Foto Guru -->
                    <div class="card-body text-center pt-4">
                        <img src="<?= $controller->optimizeImage($guru['foto_url'], 150, 150) ?>" width="120" height="120" class="rounded-circle mb-3 object-fit-cover" alt="Foto Guru">
                        <!-- Data Guru -->
                        <h5 class="card-title fw-bold mb-1"><?= $controller->escape($guru['nama']) ?></h5>
                        <p class="card-text text-muted small mb-1"><?= $controller->escape($guru['gelar']) ?></p>
                        <p class="card-text text-primary small mb-3"><?= $controller->escape($guru['jabatan_bidang']) ?></p>
                        <!-- Tombol Aksi - Touch Friendly -->
                        <div class="d-flex gap-2 justify-content-center">
                            <a href="admin2021.php?page=guru&edit_guru=<?= $guru['id'] ?>" class="btn btn-primary flex-grow-1" style="min-height: 44px; display: flex; align-items: center; justify-content: center;">
                                <i class="fas fa-edit me-1"></i> Edit
                            </a>
                            <a href="admin2021.php?delete_guru=<?= $guru['id'] ?>" class="btn btn-danger delete-btn" style="min-width: 44px; min-height: 44px; display: flex; align-items: center; justify-content: center;">
                                <i class="fas fa-trash"></i>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
            <?php if (empty($guru_list)): ?>
            <div class="col-12">
                <div class="alert alert-info mb-0">Belum ada data guru. Tambahkan guru menggunakan tombol di atas.</div>
            </div>
            <?php endif; ?>
        </div>
        
        <!-- Modal Guru Responsif untuk HP -->
        <div class="modal fade" id="guruModal" tabindex="-1">
            <div class="modal-dialog modal-dialog-centered" style="width: calc(100vw - 2rem); max-width: 550px; margin: 1.75rem auto;">
                <div class="modal-content">
                    <form method="POST" enctype="multipart/form-data">
                        <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                        <input type="hidden" name="id" value="<?= $edit_guru ? $edit_guru['id'] : 0 ?>">
                        <div class="modal-header">
                            <h5 class="modal-title"><?= $edit_guru ? 'Edit' : 'Tambah' ?> Guru</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body">
                            <div class="mb-3">
                            <label>Nama *</label>
                            <input type="text" name="nama" class="form-control" required value="<?= $edit_guru ? $controller->escape($edit_guru['nama']) : '' ?>" style="min-height: 48px;">
                        </div>
                        <div class="mb-3">
                            <label>Gelar</label>
                            <input type="text" name="gelar" class="form-control" value="<?= $edit_guru ? $controller->escape($edit_guru['gelar']) : '' ?>" style="min-height: 48px;">
                        </div>
                        <div class="mb-3">
                            <label>Jabatan Bidang</label>
                            <input type="text" name="jabatan_bidang" class="form-control" value="<?= $edit_guru ? $controller->escape($edit_guru['jabatan_bidang']) : '' ?>" style="min-height: 48px;">
                        </div>
                        <div class="mb-3">
                            <label>Pendidikan</label>
                            <input type="text" name="pendidikan" class="form-control" value="<?= $edit_guru ? $controller->escape($edit_guru['pendidikan']) : '' ?>" style="min-height: 48px;">
                        </div>
                        <div class="mb-3">
                            <label>Upload Foto</label>
                            <input type="file" name="foto_file" class="form-control" accept="image/*" style="min-height: 48px;">
                            <small class="text-muted">Atau masukkan URL foto di bawah:</small>
                        </div>
                        <div class="mb-3">
                            <label>URL Foto</label>
                            <input type="url" name="foto_url" class="form-control" value="" placeholder="Opsional" style="min-height: 48px;">
                            <small class="text-muted"><?= $edit_guru ? 'Kosongkan untuk tetap menggunakan foto saat ini.' : 'Boleh dikosongkan jika tidak menggunakan URL foto.' ?></small>
                                <?php if ($edit_guru && !empty($edit_guru['foto_url'])): ?>
                                    <small class="text-muted">Foto saat ini: <img src="<?= $controller->escape($edit_guru['foto_url']) ?>" width="60" class="rounded-circle mt-2"></small>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                            <button type="submit" name="simpan_guru" class="btn btn-success">Simpan</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        <?php if ($edit_guru): ?>
        <script>
        document.addEventListener('DOMContentLoaded', function() {
            const modalElement = document.getElementById('guruModal');
            if (modalElement) {
                bootstrap.Modal.getOrCreateInstance(modalElement).show();
            }
        });
        </script>
        <?php endif; ?>
<?php
    // Manajemen User Admin
    elseif ($page == 'users'):
        $users_notice = $_SESSION['admin_users_notice'] ?? null;
        unset($_SESSION['admin_users_notice']);
?>
<div class="container-fluid">
    <div class="row mb-4">
        <div class="col">
            <h2>Manajemen User Admin</h2>
            <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#userModal">
                <i class="fas fa-plus me-2"></i>Tambah User Baru
            </button>
        </div>
    </div>

    <?php if ($users_notice): ?>
    <div class="alert alert-<?= $users_notice['success'] ? 'success' : 'danger' ?>">
        <?= $controller->escape($users_notice['message']) ?>
    </div>
    <?php endif; ?>

    <div class="card">
        <div class="card-body">
            <table class="table table-striped">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Username</th>
                        <th>Created At</th>
                        <th>Last Login</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($controller->getUsers() as $user): ?>
                    <tr>
                        <td><?= $user['id'] ?></td>
                        <td><?= $controller->escape($user['username']) ?></td>
                        <td><?= date('d/m/Y H:i', strtotime($user['created_at'])) ?></td>
                        <td><?= $controller->escape(!empty($user['last_login']) ? $controller->formatUtcDateTime($user['last_login']) : 'Belum pernah') ?></td>
                        <td>
                            <a href="admin2021.php?page=users&amp;delete_user=<?= $user['id'] ?>" class="btn btn-sm btn-danger delete-btn" onclick="return confirm('Yakin ingin menghapus user ini?')">
                                <i class="fas fa-trash"></i>
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    
    <!-- Modal Tambah User Baru -->
    <div class="modal fade" id="userModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="POST">
                    <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                    <div class="modal-header">
                        <h5 class="modal-title">Tambah User Admin Baru</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Username</label>
                            <input type="text" name="username" class="form-control" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Nama Lengkap</label>
                            <input type="text" name="nama_lengkap" class="form-control" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Email</label>
                            <input type="email" name="email" class="form-control" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Password</label>
                            <input type="password" name="password" class="form-control" required>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" name="tambah_user" class="btn btn-primary">Simpan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
<?php
    // Kelola Pengurus
    elseif ($page == 'pengurus'):
        if (isset($_GET['msg'])) $success_msg = "Berhasil memproses data!";
?>
        <!-- Header Pengurus Responsif untuk HP -->
        <div class="d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center mb-4 gap-3">
            <h2 class="mb-0 fs-3">Kelola Pengurus</h2>
            <button type="button" class="btn btn-success w-100 w-sm-auto" style="min-height: 48px; display: flex; align-items: center; justify-content: center;" data-bs-toggle="modal" data-bs-target="#pengurusModal"
                onclick="if (window.location.href.includes('edit_pengurus')) { window.location.href='admin2021.php?page=pengurus'; return false; }">
                <i class="fas fa-plus me-2"></i>Tambah Pengurus
            </button>
        </div>
        
        <?php if ($success_msg): ?><div class="alert alert-success"><?= $controller->escape($success_msg) ?></div><?php endif; ?>
        <?php if ($error_msg): ?><div class="alert alert-danger"><?= $controller->escape($error_msg) ?></div><?php endif; ?>
        
        <!-- Tampilan Pengurus Responsif untuk HP & Desktop -->
        <div class="row g-4 mt-2">
            <?php foreach ($pengurus_list as $index => $pengurus): ?>
            <div class="col-12 col-md-6 col-lg-4">
                <div class="card h-100 shadow-sm">
                    <!-- Foto dan Data Pengurus -->
                    <div class="card-body text-center pt-4">
                        <img src="<?= $controller->optimizeImage($pengurus['foto_url'], 150, 150) ?>" width="120" height="120" class="rounded-circle mb-3 object-fit-cover border border-3 border-light shadow-sm" alt="Foto Pengurus">
                        <h5 class="card-title fw-bold mb-1"><?= $controller->escape($pengurus['nama']) ?></h5>
                        <p class="card-text text-primary small mb-2"><?= $controller->escape($pengurus['jabatan']) ?></p>
                        <p class="card-text text-muted small mb-3"><?= $controller->escape($pengurus['kontak']) ?></p>
                        <!-- Tombol Aksi - Touch Friendly -->
                        <div class="d-flex gap-2 justify-content-center">
                            <a href="admin2021.php?page=pengurus&edit_pengurus=<?= $pengurus['id'] ?>" class="btn btn-primary flex-grow-1" style="min-height: 44px; display: flex; align-items: center; justify-content: center;">
                                <i class="fas fa-edit me-1"></i> Edit
                            </a>
                            <a href="admin2021.php?delete_pengurus=<?= $pengurus['id'] ?>" class="btn btn-danger delete-btn" style="min-width: 44px; min-height: 44px; display: flex; align-items: center; justify-content: center;">
                                <i class="fas fa-trash"></i>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
            <?php if (empty($pengurus_list)): ?>
            <div class="col-12">
                <div class="alert alert-info mb-0">Belum ada data pengurus. Tambahkan pengurus menggunakan tombol di atas.</div>
            </div>
            <?php endif; ?>
        </div>
        
        <!-- Modal Pengurus Responsif untuk HP -->
        <div class="modal fade" id="pengurusModal" tabindex="-1">
            <div class="modal-dialog modal-dialog-centered" style="width: calc(100vw - 2rem); max-width: 550px; margin: 1.75rem auto;">
                <div class="modal-content">
                    <form method="POST" enctype="multipart/form-data">
                        <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                        <input type="hidden" name="id" value="<?= $edit_pengurus ? $edit_pengurus['id'] : 0 ?>">
                        <div class="modal-header">
                            <h5 class="modal-title"><?= $edit_pengurus ? 'Edit' : 'Tambah' ?> Pengurus</h5>
                            <?php if ($edit_pengurus): ?>
                            <a href="admin2021.php?page=pengurus" class="btn-close"></a>
                            <?php else: ?>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                            <?php endif; ?>
                        </div>
                        <div class="modal-body">
                            <?php if ($edit_pengurus): ?>
                            <div class="mb-3">
                                <label>Nama *</label>
                                <input type="text" name="nama" class="form-control" required value="<?= $controller->escape($edit_pengurus['nama']) ?>" style="min-height: 48px;">
                            </div>
                            <div class="mb-3">
                                <label>Jabatan *</label>
                                <input type="text" name="jabatan" class="form-control" required value="<?= $controller->escape($edit_pengurus['jabatan']) ?>" style="min-height: 48px;">
                            </div>
                            <div class="mb-3">
                                <label>Kontak</label>
                                <input type="text" name="kontak" class="form-control" value="<?= $controller->escape($edit_pengurus['kontak']) ?>" style="min-height: 48px;">
                            </div>
                            <div class="mb-3">
                                <label>Upload Foto</label>
                                <input type="file" name="foto_file" class="form-control" accept="image/*" style="min-height: 48px;">
                                <small class="text-muted">Atau masukkan URL foto di bawah:</small>
                            </div>
                            <div class="mb-3">
                                <label>URL Foto</label>
                                <input type="url" name="foto_url" class="form-control" value="<?= $controller->escape($edit_pengurus['foto_url']) ?>" style="min-height: 48px;">
                                <?php if (!empty($edit_pengurus['foto_url'])): ?>
                                    <small class="text-muted">Foto saat ini: <img src="<?= $controller->escape($edit_pengurus['foto_url']) ?>" width="60" class="rounded-circle mt-2"></small>
                                <?php endif; ?>
                            </div>
                            <?php else: ?>
                            <div class="mb-3">
                                <label>Nama *</label>
                                <input type="text" name="nama" class="form-control" required style="min-height: 48px;">
                            </div>
                            <div class="mb-3">
                                <label>Jabatan *</label>
                                <input type="text" name="jabatan" class="form-control" required style="min-height: 48px;">
                            </div>
                            <div class="mb-3">
                                <label>Kontak</label>
                                <input type="text" name="kontak" class="form-control" style="min-height: 48px;">
                            </div>
                            <div class="mb-3">
                                <label>Upload Foto</label>
                                <input type="file" name="foto_file" class="form-control" accept="image/*" style="min-height: 48px;">
                                <small class="text-muted">Atau masukkan URL foto di bawah:</small>
                            </div>
                            <div class="mb-3">
                                <label>URL Foto</label>
                                <input type="url" name="foto_url" class="form-control" style="min-height: 48px;">
                            </div>
                            <?php endif; ?>
                        </div>
                        <div class="modal-footer">
                            <?php if ($edit_pengurus): ?>
                            <a href="admin2021.php?page=pengurus" class="btn btn-secondary">Batal</a>
                            <?php else: ?>
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                            <?php endif; ?>
                            <button type="submit" name="simpan_pengurus" class="btn btn-success">Simpan</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        <script>
        // Auto open edit modal if edit_pengurus parameter exists
        <?php if ($edit_pengurus): ?>
        document.addEventListener('DOMContentLoaded', function() {
            const modal = new bootstrap.Modal(document.getElementById('pengurusModal'));
            modal.show();
        });
        <?php endif; ?>
        </script>

<?php
// Halaman Token Tracking Form
elseif ($page == 'tracking_token' && $controller->isLoggedIn()):
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $base_url = $scheme . '://' . $_SERVER['HTTP_HOST'] . rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\');
?>
    <div class="container-fluid px-4 py-5">
        <h2 class="mb-4 fs-3">Token Form Tracking Santri</h2>
        <?php if (!empty($success_msg)): ?><div class="alert alert-success"><?= $controller->escape($success_msg) ?></div><?php endif; ?>
        <?php if (!empty($error_msg)): ?><div class="alert alert-danger"><?= $controller->escape($error_msg) ?></div><?php endif; ?>

        <?php if ($new_tracking_token): ?>
            <div class="alert alert-success">
                <strong>Token berhasil dibuat.</strong> Simpan sekarang, token tidak akan ditampilkan lagi.
                <div class="text-center my-3">
                    <div id="tokenCode" style="font-size:3rem;font-weight:700;letter-spacing:.5rem;font-family:monospace;"><?= $controller->escape($new_tracking_token) ?></div>
                    <button class="btn btn-success btn-sm mt-2" type="button" onclick="navigator.clipboard.writeText(document.getElementById('tokenCode').textContent);this.textContent='Tersalin'">Salin Token</button>
                </div>
            </div>
        <?php endif; ?>

        <div class="card p-4 mb-4">
            <form method="POST" class="row g-3 align-items-end">
                <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                <div class="col-md-4">
                    <label class="form-label">Masa aktif</label>
                    <select name="durasi_jam" class="form-select">
                        <option value="1">1 jam</option>
                        <option value="3" selected>3 jam</option>
                        <option value="6">6 jam</option>
                        <option value="12">12 jam</option>
                        <option value="24">24 jam</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <button type="submit" name="generate_token" class="btn btn-success"><i class="fas fa-key me-2"></i>Generate Token</button>
                </div>
            </form>
        </div>

        <div class="card p-4">
            <h5>Riwayat Token</h5>
            <div class="table-responsive">
                <table class="table align-middle">
                    <thead><tr><th>Dibuat</th><th>Kedaluwarsa</th><th>Status</th><th></th></tr></thead>
                    <tbody>
                    <?php foreach ($token_list as $t): ?>
                        <tr>
                            <td><?= $controller->escape($t['created_at']) ?></td>
                            <td><?= $controller->escape($t['expires_at']) ?></td>
                            <td>
                                <?php if ($t['revoked']): ?><span class="badge bg-secondary">Dinonaktifkan</span>
                                <?php elseif ($t['active']): ?><span class="badge bg-success">Aktif</span>
                                <?php else: ?><span class="badge bg-danger">Kedaluwarsa</span><?php endif; ?>
                            </td>
                            <td>
                                <?php if ($t['active'] && !$t['revoked']): ?>
                                <form method="POST" class="d-inline">
                                    <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                                    <input type="hidden" name="token_id" value="<?= (int)$t['id'] ?>">
                                    <button type="submit" name="revoke_token" class="btn btn-sm btn-outline-danger">Nonaktifkan</button>
                                </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$token_list): ?><tr><td colspan="4" class="text-muted text-center">Belum ada token.</td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

<?php
// Halaman Kelola Alumni
elseif ($page == 'alumni' && $controller->isLoggedIn()):
    // Ambil semua data alumni untuk dikelola
    $conn = $controller->getConnection();
    $res_alumni = $conn->query("SELECT * FROM alumni ORDER BY created_at DESC");
    $alumni_management = [];
    if ($res_alumni) {
        while ($row = $res_alumni->fetch_assoc()) {
            $alumni_management[] = $row;
        }
    }
?>
    <!-- Kelola Alumni -->
    <div class="container-fluid px-4 py-5">
        <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3">
            <h2 class="mb-0 fs-3">Kelola Cerita Alumni</h2>
        </div>
        
        <!-- Pesan notifikasi -->
        <?php if (isset($_GET['msg'])): ?>
            <div class="alert alert-success">
                <?php if ($_GET['msg'] == 'approved') echo "Cerita alumni berhasil disetujui."; ?>
                <?php if ($_GET['msg'] == 'rejected') echo "Cerita alumni berhasil ditolak."; ?>
                <?php if ($_GET['msg'] == 'deleted') echo "Cerita alumni berhasil dihapus."; ?>
            </div>
        <?php endif; ?>

        <!-- Tampilan Daftar Alumni -->
        <div class="row g-4">
            <?php if (empty($alumni_management)): ?>
                <div class="col-12">
                    <div class="alert alert-info">Belum ada cerita alumni yang masuk.</div>
                </div>
            <?php else: ?>
                <?php foreach ($alumni_management as $alumni): ?>
                <div class="col-md-6 col-lg-4">
                    <div class="card shadow-sm h-100">
                        <div class="card-body">
                            <div class="d-flex align-items-center mb-3">
                                <?php if (!empty($alumni['foto_url'])): ?>
                                <img src="<?= $controller->optimizeImage($alumni['foto_url'], 80, 80) ?>" 
                                     class="rounded-circle me-3 object-fit-cover" width="60" height="60" alt="Foto Alumni">
                                <?php endif; ?>
                                <div>
                                    <h5 class="card-title mb-1"><?= $controller->escape($alumni['nama_lengkap']) ?></h5>
                                    <span class="badge <?= $alumni['status_approval'] == 0 ? 'bg-warning' : ($alumni['status_approval'] == 1 ? 'bg-success' : 'bg-danger') ?>">
                                        <?= $alumni['status_approval'] == 0 ? 'Pending' : ($alumni['status_approval'] == 1 ? 'Disetujui' : 'Ditolak') ?>
                                    </span>
                                </div>
                            </div>
                            <p class="card-text small text-muted mb-2">
                                <strong>Lokasi:</strong> <?= $controller->escape($alumni['lokasi_saat_ini']) ?>
                            </p>
                            <p class="card-text small mb-3">
                                <?= $controller->escape(substr($alumni['kesan_pesan'], 0, 150)) ?>...
                            </p>
                            <div class="d-flex gap-2">
                                <button type="button" class="btn btn-outline-primary flex-grow-1"
                                        data-bs-toggle="modal" data-bs-target="#alumniDetailModal<?= (int)$alumni['id'] ?>"
                                        style="min-height: 44px;">Detail</button>
                                <?php if ($alumni['status_approval'] == 0): ?>
                                <a href="admin2021.php?page=alumni&approve_alumni=<?= $alumni['id'] ?>" 
                                   class="btn btn-success flex-grow-1" style="min-height: 44px;">Setujui</a>
                                <a href="admin2021.php?page=alumni&reject_alumni=<?= $alumni['id'] ?>" 
                                   class="btn btn-warning flex-grow-1" style="min-height: 44px;">Tolak</a>
                                <?php endif; ?>
                                <a href="admin2021.php?page=alumni&delete_alumni=<?= $alumni['id'] ?>" 
                                   class="btn btn-danger" 
                                   onclick="return confirm('Yakin ingin menghapus cerita alumni ini?')"
                                   style="min-height: 44px;">Hapus</a>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal fade" id="alumniDetailModal<?= (int)$alumni['id'] ?>" tabindex="-1"
                     aria-labelledby="alumniDetailModalLabel<?= (int)$alumni['id'] ?>" aria-hidden="true">
                    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title" id="alumniDetailModalLabel<?= (int)$alumni['id'] ?>">
                                    Detail Alumni: <?= $controller->escape($alumni['nama_lengkap'] ?? '') ?>
                                </h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                            </div>
                            <div class="modal-body">
                                <?php if (!empty($alumni['foto_url'])): ?>
                                    <div class="text-center mb-4">
                                        <img src="<?= $controller->optimizeImage($alumni['foto_url'], 400, 400) ?>"
                                             class="img-fluid rounded" style="max-height: 280px; object-fit: cover;"
                                             alt="Foto <?= $controller->escape($alumni['nama_lengkap'] ?? 'Alumni') ?>">
                                    </div>
                                <?php endif; ?>
                                <dl class="row mb-0">
                                    <dt class="col-sm-4">Nama lengkap</dt>
                                    <dd class="col-sm-8"><?= $controller->escape($alumni['nama_lengkap'] ?? '') ?></dd>

                                    <dt class="col-sm-4">Nomor HP</dt>
                                    <dd class="col-sm-8"><?= $controller->escape($alumni['no_hp'] ?? '') ?></dd>

                                    <dt class="col-sm-4">Lokasi saat ini</dt>
                                    <dd class="col-sm-8"><?= nl2br($controller->escape($alumni['lokasi_saat_ini'] ?? '')) ?></dd>

                                    <dt class="col-sm-4">Lokasi tugas</dt>
                                    <dd class="col-sm-8"><?= nl2br($controller->escape($alumni['lokasi_tugas'] ?? '')) ?></dd>

                                    <dt class="col-sm-4">Kesan/pesan</dt>
                                    <dd class="col-sm-8"><?= nl2br($controller->escape($alumni['kesan_pesan'] ?? '')) ?></dd>

                                    <dt class="col-sm-4">Kesan saat mondok</dt>
                                    <dd class="col-sm-8"><?= nl2br($controller->escape($alumni['kesan_saat_mondok'] ?? '')) ?></dd>

                                    <dt class="col-sm-4">Kesan saat bertugas</dt>
                                    <dd class="col-sm-8"><?= nl2br($controller->escape($alumni['kesan_saat_tugas'] ?? '')) ?></dd>

                                    <dt class="col-sm-4">Izin publikasi cerita</dt>
                                    <dd class="col-sm-8"><?= !empty($alumni['tampil_publik']) ? 'Ya' : 'Tidak' ?></dd>

                                    <dt class="col-sm-4">Izin publikasi foto</dt>
                                    <dd class="col-sm-8"><?= !empty($alumni['foto_tampil_publik']) ? 'Ya' : 'Tidak' ?></dd>

                                    <dt class="col-sm-4">Status</dt>
                                    <dd class="col-sm-8">
                                        <?= (int)$alumni['status_approval'] === 0 ? 'Pending' : ((int)$alumni['status_approval'] === 1 ? 'Disetujui' : 'Ditolak') ?>
                                    </dd>

                                    <dt class="col-sm-4">Tanggal kirim</dt>
                                    <dd class="col-sm-8">
                                        <?= !empty($alumni['created_at']) ? $controller->escape(date('d/m/Y H:i', strtotime($alumni['created_at']))) : '-' ?>
                                    </dd>
                                </dl>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
                                <?php if ((int)$alumni['status_approval'] === 0): ?>
                                    <a href="admin2021.php?page=alumni&amp;approve_alumni=<?= (int)$alumni['id'] ?>"
                                       class="btn btn-success">Setujui</a>
                                    <a href="admin2021.php?page=alumni&amp;reject_alumni=<?= (int)$alumni['id'] ?>"
                                       class="btn btn-warning">Tolak</a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
<?php
    endif;
endif;

// Load footer
require_once __DIR__ . '/views/admin_footer.php';
?>

<script>
// Reset form slider modal ketika ditutup
const sliderModal = document.getElementById('sliderModal');
if (sliderModal) {
    sliderModal.addEventListener('hidden.bs.modal', function () {
        const form = this.querySelector('form');
        form.reset();
        this.querySelector('input[name="id"]').value = 0;
        this.querySelector('.modal-title').textContent = 'Tambah Slider';
        const preview = this.querySelector('small.text-muted img');
        if (preview) preview.parentElement.remove();
    });
}

// Isi form ketika modal dibuka untuk edit
document.querySelectorAll('a[href*="edit_slider="]').forEach(link => {
    link.addEventListener('click', function(e) {
        e.preventDefault();
        const url = new URL(this.href);
        const editId = url.searchParams.get('edit_slider');
        // Jika kita ingin membuka modal dengan data edit, kita bisa mengambil data dari baris tabel
        // Tapi karena data sudah di-render di server, mungkin lebih mudah langsung redirect saja
        window.location.href = this.href;
    });
});
</script>