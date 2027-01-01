<?php
session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/Slider.php';
require_once __DIR__ . '/../models/Guru.php';
require_once __DIR__ . '/../models/Pengurus.php';
require_once __DIR__ . '/../models/PendaftaranSantri.php';
require_once __DIR__ . '/../models/Admin.php';
require_once __DIR__ . '/../models/PhotoGallery.php';
require_once __DIR__ . '/../models/News.php';

class AdminController {
    private $db;
    private $adminModel;
    private $sliderModel;
    private $guruModel;
    private $pengurusModel;
    private $pendaftaranSantriModel;
    private $photoGalleryModel;
    private $newsModel;
    
    public function __construct() {
        try {
            $database = new Database();
            $this->db = $database->getConnection();
            $this->adminModel = new Admin($this->db);
            $this->sliderModel = new Slider($this->db);
            $this->guruModel = new Guru($this->db);
            $this->pengurusModel = new Pengurus($this->db);
            $this->pendaftaranSantriModel = new PendaftaranSantri($this->db);
            $this->photoGalleryModel = new PhotoGallery($this->db);
            $this->newsModel = new News($this->db);
        } catch (Exception $e) {
            die("Error: " . $e->getMessage());
        }
    }
    
    public function isLoggedIn() {
        return isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true;
    }

    public function getConnection() {
        return $this->db;
    }
    
    public function login($username, $password) {
        // Validasi CSRF
        if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
            return ['success' => false, 'message' => 'Token keamanan invalid!'];
        }
        
        $user = $this->adminModel->login($username, $password);
        if ($user) {
            $_SESSION['admin_logged_in'] = true;
            $_SESSION['admin_user'] = $user;
            return ['success' => true, 'message' => 'Login berhasil!'];
        }
        return ['success' => false, 'message' => 'Username atau password salah!'];
    }
    
    public function logout() {
        session_destroy();
        header("Location: admin2021.php");
        exit;
    }
    
    // Validasi input
    public function validateInput($data, $rules) {
        $errors = [];
        foreach ($rules as $field => $validations) {
            if (isset($validations['required']) && $validations['required'] && empty($data[$field])) {
                $errors[$field] = ucfirst($field) . " wajib diisi!";
            }
            if (isset($validations['maxlength']) && strlen($data[$field]) > $validations['maxlength']) {
                $errors[$field] = ucfirst($field) . " terlalu panjang!";
            }
            if (isset($validations['email']) && !filter_var($data[$field], FILTER_VALIDATE_EMAIL)) {
                $errors[$field] = "Format email tidak valid!";
            }
        }
        return $errors;
    }
    
    // Escape output untuk mencegah XSS
    public function escape($str) {
        return htmlspecialchars($str, ENT_QUOTES, 'UTF-8');
    }
    
    // CRUD Slider
    public function saveSlider($data, $id = 0) {
        $rules = [
            'judul' => ['required' => false, 'maxlength' => 255],
            'gambar_url' => ['maxlength' => 500]
        ];
        $errors = $this->validateInput($data, $rules);
        
        // Cek apakah ada gambar_url yang diisi
        if (empty($data['gambar_url']) && !isset($_FILES['gambar_file'])) {
            $errors['gambar_url'] = "Harus upload gambar atau masukkan URL gambar!";
        }
        
        if (!empty($errors)) {
            return ['success' => false, 'errors' => $errors];
        }
        
        if ($this->sliderModel->save($data, $id)) {
            return ['success' => true, 'message' => 'Slider berhasil disimpan!'];
        }
        return ['success' => false, 'message' => 'Gagal menyimpan slider!'];
    }
    
    public function deleteSlider($id) {
        return $this->sliderModel->delete($id);
    }
    
    public function getSliders() {
        return $this->sliderModel->getAll();
    }
    
    // CRUD Guru
    public function saveGuru($data, $id = 0) {
        $rules = [
            'nama' => ['required' => true, 'maxlength' => 150]
        ];
        $errors = $this->validateInput($data, $rules);
        
        // Cek apakah ada foto_url yang diisi atau file yang diupload
        if (empty($data['foto_url']) && !isset($_FILES['foto_file'])) {
            // Foto tidak wajib, bisa saja tidak diisi
            // Jika tidak ada, biarkan saja kosong
        }
        
        if (!empty($errors)) {
            return ['success' => false, 'errors' => $errors];
        }
        
        if ($this->guruModel->save($data, $id)) {
            return ['success' => true, 'message' => 'Data guru berhasil disimpan!'];
        }
        return ['success' => false, 'message' => 'Gagal menyimpan data guru!'];
    }
    
    public function deleteGuru($id) {
        return $this->guruModel->delete($id);
    }
    
    public function getGurus() {
        return $this->guruModel->getAll();
    }
    
    // CRUD Pengurus
    public function savePengurus($data, $id = 0) {
        $rules = [
            'nama' => ['required' => true, 'maxlength' => 150],
            'jabatan' => ['required' => true, 'maxlength' => 150]
        ];
        $errors = $this->validateInput($data, $rules);
        if (!empty($errors)) {
            return ['success' => false, 'errors' => $errors];
        }
        
        if ($this->pengurusModel->save($data, $id)) {
            return ['success' => true, 'message' => 'Data pengurus berhasil disimpan!'];
        }
        return ['success' => false, 'message' => 'Gagal menyimpan data pengurus!'];
    }
    
    public function deletePengurus($id) {
        return $this->pengurusModel->delete($id);
    }
    
    public function getPenguruses() {
        return $this->pengurusModel->getAll();
    }

    public function saveGalleryPhoto($data) {
        $errors = $this->validateInput($data, [
            'caption' => ['required' => true, 'maxlength' => 255],
            'image_url' => ['required' => true, 'maxlength' => 500]
        ]);
        if (!empty($errors)) {
            return ['success' => false, 'errors' => $errors];
        }

        if ($this->photoGalleryModel->save($data)) {
            return ['success' => true, 'message' => 'Foto galeri berhasil ditambahkan.'];
        }
        return ['success' => false, 'message' => 'Gagal menyimpan foto galeri.'];
    }

    public function deleteGalleryPhoto($id) {
        return $this->photoGalleryModel->delete($id);
    }

    public function getGalleryPhotos() {
        return $this->photoGalleryModel->getAll();
    }

    public function getGalleryPhotoUrl($url) {
        $imagePath = parse_url($url, PHP_URL_PATH);
        if (is_string($imagePath)) {
            $normalizedImagePath = '/' . ltrim($imagePath, '/');
            $uploadsPosition = strpos($normalizedImagePath, '/uploads/');
            if ($uploadsPosition !== false) {
                $localUrl = substr($normalizedImagePath, $uploadsPosition + 1);
                $query = parse_url($url, PHP_URL_QUERY);
                $fragment = parse_url($url, PHP_URL_FRAGMENT);
                if (is_string($query) && $query !== '') {
                    $localUrl .= '?' . $query;
                }
                if (is_string($fragment) && $fragment !== '') {
                    $localUrl .= '#' . $fragment;
                }

                return $localUrl;
            }
        }

        if (filter_var($url, FILTER_VALIDATE_URL)) {
            return $url;
        }
        return $this->getBaseUrl() . ltrim($url, '/');
    }

    public function saveNews($data, $id = 0) {
        $errors = [];
        if (trim($data['title']) === '') {
            $errors['title'] = 'Judul berita wajib diisi.';
        } elseif (strlen($data['title']) > 255) {
            $errors['title'] = 'Judul berita maksimal 255 karakter.';
        }
        if (strlen($data['summary']) > 500) {
            $errors['summary'] = 'Ringkasan berita maksimal 500 karakter.';
        }
        if (trim($data['body']) === '') {
            $errors['body'] = 'Isi berita wajib diisi.';
        } elseif (strlen($data['body']) > 100000) {
            $errors['body'] = 'Isi berita maksimal 100.000 karakter.';
        }
        if (strlen($data['image_url']) > 500) {
            $errors['image_url'] = 'Lokasi foto berita tidak valid.';
        }
        if (!empty($errors)) {
            return ['success' => false, 'errors' => $errors];
        }

        if ($this->newsModel->save($data, $id)) {
            return ['success' => true, 'message' => 'Berita berhasil disimpan.'];
        }
        return ['success' => false, 'message' => 'Gagal menyimpan berita.'];
    }

    public function getNews() {
        return $this->newsModel->getAll();
    }

    public function getPublishedNews() {
        return $this->newsModel->getPublished();
    }

    public function getNewsById($id) {
        return $this->newsModel->getById($id);
    }

    public function deleteNews($id) {
        return $this->newsModel->delete($id);
    }

    public function deleteNewsImageFile($imageUrl) {
        $path = parse_url($imageUrl, PHP_URL_PATH);
        if (!is_string($path) || !preg_match('~(?:^|/)uploads/berita/([a-zA-Z0-9_-]+\.(?:jpe?g|png|gif))$~i', $path, $matches)) {
            return;
        }

        $imagePath = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'uploads'
            . DIRECTORY_SEPARATOR . 'berita' . DIRECTORY_SEPARATOR . $matches[1];
        if (is_file($imagePath)) {
            if (!unlink($imagePath)) {
                error_log('Gagal menghapus foto berita: ' . $imagePath);
            }
        }
    }

    public function formatUtcDateTime($value) {
        if (empty($value)) {
            return '-';
        }

        return (new DateTimeImmutable($value, new DateTimeZone('UTC')))
            ->setTimezone(new DateTimeZone('Asia/Jakarta'))
            ->format('d/m/Y H:i');
    }
    
    // Fungsi optimasi gambar
    public function optimizeImage($url, $width = 800, $height = 600) {
        // Jika URL kosong, kembalikan string kosong
        if (empty($url)) return '';

        $isLocalUpload = false;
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
                $url = $localUrl;
                $isLocalUpload = true;
            }
        }
        
        // Jika URL bukan absolut (tidak mengandung http/https), buat menjadi absolut
        if (!$isLocalUpload && !preg_match('~^https?://~i', $url)) {
            $url = $this->getBaseUrl() . ltrim($url, '/');
        }
        
        // Jika menggunakan Unsplash, tambahkan parameter optimization
        if (strpos($url, 'unsplash.com') !== false) {
            $url .= "&w={$width}&h={$height}&fit=crop&auto=format,compress";
        }
        return $url;
    }
    
    // Fungsi untuk mendapatkan base URL website
    private function getBaseUrl() {
        // Deteksi protocol (http/https)
        $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http";
        // Deteksi host (domain)
        $host = $_SERVER['HTTP_HOST'];
        // Dapatkan direktori script (jika website di subfolder)
        $scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME']));
        $baseUrl = $protocol . "://" . $host . rtrim($scriptDir, '/') . '/';
        return $baseUrl;
    }
    
    // Fungsi upload file
    public function uploadFile($file, $target_dir = "uploads/", $prefix = '') {
        // Simpan file di folder proyek yang juga dipetakan oleh URL upload.
        $relative_target_dir = trim(
            str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $target_dir),
            DIRECTORY_SEPARATOR
        );
        $absolute_target_dir = dirname(__DIR__) . DIRECTORY_SEPARATOR . $relative_target_dir . DIRECTORY_SEPARATOR;
        
        // Buat direktori jika belum ada
        if (!file_exists($absolute_target_dir)) {
            mkdir($absolute_target_dir, 0755, true);
        }
        
        // Cek ukuran file (maks 5MB)
        if ($file["size"] > 5000000) {
            return ['success' => false, 'message' => 'File terlalu besar (maks 5MB).'];
        }
        
        // Hanya izinkan format tertentu
        $imageFileType = strtolower(pathinfo($file["name"], PATHINFO_EXTENSION));
        if($imageFileType != "jpg" && $imageFileType != "png" && $imageFileType != "jpeg" && $imageFileType != "gif" ) {
            return ['success' => false, 'message' => 'Hanya file JPG, JPEG, PNG & GIF yang diizinkan.'];
        }

        // Cek apakah file benar-benar gambar
        if (getimagesize($file["tmp_name"]) === false) {
            return ['success' => false, 'message' => 'File bukan gambar.'];
        }

        $safePrefix = preg_replace('/[^a-zA-Z0-9_-]/', '', $prefix);
        $filename = time() . '_' . ($safePrefix ? $safePrefix . '_' : '') . bin2hex(random_bytes(6)) . '.' . $imageFileType;
        $absolute_target_file = $absolute_target_dir . $filename;
        $web_target_file = $this->getBaseUrl() . ltrim($target_dir, '/') . $filename;
        
        // Upload file
        if (move_uploaded_file($file["tmp_name"], $absolute_target_file)) {
            return ['success' => true, 'url' => $web_target_file];
        } else {
            return ['success' => false, 'message' => 'Terjadi kesalahan saat mengupload file.'];
        }
    }

    public function uploadDocument($file, $target_dir = "uploads/", $prefix = '') {
        if ($file['size'] > 5000000) {
            return ['success' => false, 'message' => 'Berkas terlalu besar (maksimal 5 MB).'];
        }

        $allowed_types = [
            'pdf' => 'application/pdf',
            'jpg' => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'png' => 'image/png'
        ];
        $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (!isset($allowed_types[$extension])) {
            return ['success' => false, 'message' => 'Berkas harus berformat PDF, JPG, JPEG, atau PNG.'];
        }

        $file_info = new finfo(FILEINFO_MIME_TYPE);
        $mime_type = $file_info->file($file['tmp_name']);
        if ($mime_type !== $allowed_types[$extension]) {
            return ['success' => false, 'message' => 'Tipe berkas tidak sesuai dengan ekstensi file.'];
        }

        $relative_target_dir = trim(
            str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $target_dir),
            DIRECTORY_SEPARATOR
        );
        $absolute_target_dir = dirname(__DIR__) . DIRECTORY_SEPARATOR . $relative_target_dir . DIRECTORY_SEPARATOR;
        if (!is_dir($absolute_target_dir) && !mkdir($absolute_target_dir, 0755, true) && !is_dir($absolute_target_dir)) {
            return ['success' => false, 'message' => 'Folder upload berkas tidak dapat dibuat.'];
        }

        $safe_prefix = preg_replace('/[^a-zA-Z0-9_-]/', '', $prefix);
        $filename = time() . '_' . ($safe_prefix ? $safe_prefix . '_' : '') . bin2hex(random_bytes(6)) . '.' . $extension;
        $absolute_target_file = $absolute_target_dir . $filename;
        if (!move_uploaded_file($file['tmp_name'], $absolute_target_file)) {
            return ['success' => false, 'message' => 'Terjadi kesalahan saat mengupload berkas.'];
        }

        return [
            'success' => true,
            'url' => ltrim($target_dir, '/') . $filename // Hanya kembalikan path relatif
        ];
    }
    
    // Fungsi untuk Pendaftaran Santri
    public function getPendaftaranSantris() {
        return $this->pendaftaranSantriModel->getAll();
    }

    public function getPendaftaranSantriPage($limit, $offset) {
        return $this->pendaftaranSantriModel->getPage($limit, $offset);
    }

    public function getPendaftaranSantriCount() {
        return $this->pendaftaranSantriModel->countAll();
    }
    
    public function getPendaftaranSantriById($id) {
        return $this->pendaftaranSantriModel->getById($id);
    }
    
    public function savePendaftaranSantri($data, $id = 0) {
        // Validasi data
        if (empty($data['nama_lengkap']) || empty($data['tempat_lahir']) || empty($data['tanggal_lahir']) || 
            empty($data['jenis_kelamin']) || empty($data['alamat_lengkap']) || empty($data['no_hp']) || 
            empty($data['nama_ayah']) || empty($data['nama_ibu']) || empty($data['no_hp_orangtua'])) {
            return ['success' => false, 'message' => 'Field wajib harus diisi!'];
        }

        $data['status_santri'] = $data['status_santri'] ?? 'aktif';
        if (!in_array($data['status_santri'], ['aktif', 'tidak_aktif', 'lulus'], true)) {
            return ['success' => false, 'message' => 'Status santri tidak valid.'];
        }
        
        if ($this->pendaftaranSantriModel->save($data, $id)) {
            return ['success' => true, 'message' => $id > 0 ? 'Data pendaftaran berhasil diupdate!' : 'Data santri berhasil ditambahkan!'];
        }
        return ['success' => false, 'message' => 'Terjadi kesalahan saat menyimpan data.'];
    }
    
    public function updateStatusPendaftaran($id, $status, $catatan = null) {
        if ($this->pendaftaranSantriModel->updateStatus($id, $status, $catatan)) {
            return ['success' => true, 'message' => 'Status pendaftaran berhasil diupdate!'];
        }
        return ['success' => false, 'message' => 'Terjadi kesalahan saat update status.'];
    }
    
    public function deletePendaftaranSantri($id) {
        if ($this->pendaftaranSantriModel->delete($id)) {
            return ['success' => true, 'message' => 'Data pendaftaran berhasil dihapus!'];
        }
        return ['success' => false, 'message' => 'Terjadi kesalahan saat menghapus data.'];
    }
    
    // Generate CSRF token
    public function generateCSRFToken() {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }
    
    // Fungsi untuk mendapatkan semua user admin
       public function getUsers() {
           // Cek apakah koneksi database aktif
           if (!$this->db) {
               error_log("Database connection is not active");
               return [];
           }
           
           // Cek kolom yang ada di tabel admin_users, mungkin email tidak ada
            $stmt = $this->db->prepare("SELECT id, username, created_at, last_login FROM admin_users ORDER BY created_at DESC");
           
           // Cek apakah prepare berhasil
           if (!$stmt) {
               error_log("MySQL prepare error: " . $this->db->error);
               return [];
           }
           
           $stmt->execute();
           $result = $stmt->get_result();
           $users = [];
           if ($result) {
               while ($row = $result->fetch_assoc()) {
                   $users[] = $row;
               }
           }
           return $users;
       }
      
      // Fungsi untuk menambah user baru
       public function addUser($username, $password, $namaLengkap, $email) {
           // Pastikan koneksi database aktif
           if (!$this->db) {
               return ['success' => false, 'message' => 'Koneksi database gagal'];
           }

           $username = trim($username);
           $namaLengkap = trim($namaLengkap);
           $email = trim($email);
           if ($username === '' || $namaLengkap === '' || $password === '') {
               return ['success' => false, 'message' => 'Username, nama lengkap, dan password wajib diisi'];
           }
           if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
               return ['success' => false, 'message' => 'Format email tidak valid'];
           }
           
           // Cek apakah username sudah ada
           $stmt = $this->db->prepare("SELECT id FROM admin_users WHERE username = ? LIMIT 1");
           if (!$stmt) {
               return ['success' => false, 'message' => 'Error prepare statement: ' . $this->db->error];
           }
           $stmt->bind_param("s", $username);
           $stmt->execute();
           $stmt->store_result();
           if ($stmt->num_rows > 0) {
               return ['success' => false, 'message' => 'Username sudah terdaftar'];
           }
           
           // Hash password
           $hash = password_hash($password, PASSWORD_DEFAULT);
           
           $stmt = $this->db->prepare("INSERT INTO admin_users (username, password, nama_lengkap, email, created_at) VALUES (?, ?, ?, ?, NOW())");
           if (!$stmt) {
               return ['success' => false, 'message' => 'Error prepare statement: ' . $this->db->error];
           }
           $stmt->bind_param("ssss", $username, $hash, $namaLengkap, $email);
           
           if ($stmt->execute()) {
               return ['success' => true, 'message' => 'User berhasil ditambahkan'];
           } else {
               return ['success' => false, 'message' => 'Gagal menambahkan user: ' . $this->db->error];
           }
       }
      
      // Fungsi untuk menghapus user
      public function deleteUser($id) {
          // Jangan hapus user sendiri yang sedang login
          if ($_SESSION['user_id'] == $id) {
              return ['success' => false, 'message' => 'Tidak bisa menghapus akun sendiri'];
          }
          
          $stmt = $this->db->prepare("DELETE FROM admin_users WHERE id = ?");
          $stmt->bind_param("i", $id);
          
          if ($stmt->execute()) {
              return ['success' => true, 'message' => 'User berhasil dihapus'];
          } else {
              return ['success' => false, 'message' => 'Gagal menghapus user: ' . $this->db->error];
          }
      }
}
?>