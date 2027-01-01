<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/models/PendaftaranSantri.php';

$database = new Database();
$db = $database->getConnection();
$pendaftaranModel = new PendaftaranSantri($db);

$success_msg = "";
$error_msg = "";

// Handle form submission
if (isset($_POST['daftar'])) {
    // Handle upload berkas
    $berkas_raport = null;
    $berkas_akta = null;
    $berkas_kk = null;
    
    // Buat direktori uploads jika belum ada
    $upload_dir = "uploads/pendaftaran/";
    if (!file_exists($upload_dir)) {
        mkdir($upload_dir, 0777, true);
    }
    
    // Upload raport
    if (isset($_FILES['berkas_raport']) && $_FILES['berkas_raport']['error'] == 0) {
        $target_file = $upload_dir . time() . '_raport_' . basename($_FILES["berkas_raport"]["name"]);
        if (move_uploaded_file($_FILES["berkas_raport"]["tmp_name"], $target_file)) {
            $berkas_raport = $target_file;
        }
    }
    
    // Upload akta
    if (isset($_FILES['berkas_akta']) && $_FILES['berkas_akta']['error'] == 0) {
        $target_file = $upload_dir . time() . '_akta_' . basename($_FILES["berkas_akta"]["name"]);
        if (move_uploaded_file($_FILES["berkas_akta"]["tmp_name"], $target_file)) {
            $berkas_akta = $target_file;
        }
    }
    
    // Upload KK
    if (isset($_FILES['berkas_kk']) && $_FILES['berkas_kk']['error'] == 0) {
        $target_file = $upload_dir . time() . '_kk_' . basename($_FILES["berkas_kk"]["name"]);
        if (move_uploaded_file($_FILES["berkas_kk"]["tmp_name"], $target_file)) {
            $berkas_kk = $target_file;
        }
    }
    
    $data = [
        'nama_lengkap' => $_POST['nama_lengkap'],
        'tempat_lahir' => $_POST['tempat_lahir'],
        'tanggal_lahir' => $_POST['tanggal_lahir'],
        'jenis_kelamin' => $_POST['jenis_kelamin'],
        'agama' => $_POST['agama'],
        'asal_sekolah' => $_POST['asal_sekolah'],
        'alamat_lengkap' => $_POST['alamat_lengkap'],
        'no_hp' => $_POST['no_hp'],
        'email' => $_POST['email'],
        'nama_ayah' => $_POST['nama_ayah'],
        'pekerjaan_ayah' => $_POST['pekerjaan_ayah'],
        'nama_ibu' => $_POST['nama_ibu'],
        'pekerjaan_ibu' => $_POST['pekerjaan_ibu'],
        'no_hp_orangtua' => $_POST['no_hp_orangtua'],
        'alamat_orangtua' => $_POST['alamat_orangtua'],
        'berkas_raport' => $berkas_raport,
        'berkas_akta' => $berkas_akta,
        'berkas_kk' => $berkas_kk
    ];
    
    if ($pendaftaranModel->save($data)) {
        $success_msg = "Pendaftaran Anda berhasil dikirim! Kami akan segera menghubungi Anda.";
    } else {
        $error_msg = "Terjadi kesalahan saat mengirim pendaftaran. Silakan coba lagi.";
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pendaftaran Santri Baru - Pontren</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-md-10">
                <div class="card">
                    <div class="card-header bg-primary text-white">
                        <h3 class="mb-0">Formulir Pendaftaran Santri Baru</h3>
                    </div>
                    <div class="card-body">
                        <?php if ($success_msg): ?>
                            <div class="alert alert-success"><?= $success_msg ?></div>
                        <?php endif; ?>
                        <?php if ($error_msg): ?>
                            <div class="alert alert-danger"><?= $error_msg ?></div>
                        <?php endif; ?>
                        
                        <form method="POST" enctype="multipart/form-data">
                            <h5>Data Diri Santri</h5>
                            <hr>
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label>Nama Lengkap *</label>
                                    <input type="text" name="nama_lengkap" class="form-control" required>
                                </div>
                                <div class="col-md-3">
                                    <label>Tempat Lahir *</label>
                                    <input type="text" name="tempat_lahir" class="form-control" required>
                                </div>
                                <div class="col-md-3">
                                    <label>Tanggal Lahir *</label>
                                    <input type="date" name="tanggal_lahir" class="form-control" required>
                                </div>
                            </div>
                            <div class="row mb-3">
                                <div class="col-md-3">
                                    <label>Jenis Kelamin *</label>
                                    <select name="jenis_kelamin" class="form-control" required>
                                        <option value="">Pilih...</option>
                                        <option value="L">Laki-laki</option>
                                        <option value="P">Perempuan</option>
                                    </select>
                                </div>
                                <div class="col-md-3">
                                    <label>Agama</label>
                                    <input type="text" name="agama" class="form-control" value="Islam">
                                </div>
                                <div class="col-md-6">
                                    <label>Asal Sekolah</label>
                                    <input type="text" name="asal_sekolah" class="form-control">
                                </div>
                            </div>
                            <div class="row mb-3">
                                <div class="col-md-8">
                                    <label>Alamat Lengkap *</label>
                                    <textarea name="alamat_lengkap" class="form-control" rows="2" required></textarea>
                                </div>
                                <div class="col-md-4">
                                    <label>No HP *</label>
                                    <input type="text" name="no_hp" class="form-control" required>
                                </div>
                            </div>
                            <div class="row mb-3">
                                <div class="col-md-4">
                                    <label>Email</label>
                                    <input type="email" name="email" class="form-control">
                                </div>
                            </div>
                            
                            <h5 class="mt-4">Data Orang Tua</h5>
                            <hr>
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label>Nama Ayah *</label>
                                    <input type="text" name="nama_ayah" class="form-control" required>
                                </div>
                                <div class="col-md-6">
                                    <label>Pekerjaan Ayah</label>
                                    <input type="text" name="pekerjaan_ayah" class="form-control">
                                </div>
                            </div>
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label>Nama Ibu *</label>
                                    <input type="text" name="nama_ibu" class="form-control" required>
                                </div>
                                <div class="col-md-6">
                                    <label>Pekerjaan Ibu</label>
                                    <input type="text" name="pekerjaan_ibu" class="form-control">
                                </div>
                            </div>
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label>No HP Orang Tua *</label>
                                    <input type="text" name="no_hp_orangtua" class="form-control" required>
                                </div>
                                <div class="col-md-6">
                                    <label>Alamat Orang Tua</label>
                                    <textarea name="alamat_orangtua" class="form-control" rows="2"></textarea>
                                </div>
                            </div>
                            
                            <h5 class="mt-4">Berkas Persyaratan (PDF/JPG)</h5>
                            <hr>
                            <div class="row mb-3">
                                <div class="col-md-4">
                                    <label>Upload Raport</label>
                                    <input type="file" name="berkas_raport" class="form-control" accept=".pdf,.jpg,.jpeg,.png">
                                </div>
                                <div class="col-md-4">
                                    <label>Upload Akta Kelahiran</label>
                                    <input type="file" name="berkas_akta" class="form-control" accept=".pdf,.jpg,.jpeg,.png">
                                </div>
                                <div class="col-md-4">
                                    <label>Upload Kartu Keluarga</label>
                                    <input type="file" name="berkas_kk" class="form-control" accept=".pdf,.jpg,.jpeg,.png">
                                </div>
                            </div>
                            
                            <div class="mt-4">
                                <button type="submit" name="daftar" class="btn btn-primary">Kirim Pendaftaran</button>
                                <a href="index.php" class="btn btn-secondary">Kembali</a>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>