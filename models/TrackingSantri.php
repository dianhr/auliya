<?php
require_once __DIR__ . '/BaseModel.php';

class TrackingSantri extends BaseModel {
    public function __construct($conn) {
        parent::__construct($conn);
    }
    
    public function getAllWithSantriData() {
        $table_exists = $this->conn->query("SHOW TABLES LIKE 'tracking_santri'");
        if ($table_exists->num_rows == 0) {
            return [];
        }
        
        $result = $this->conn->query("SELECT t.*, p.nama_lengkap, p.jenis_kelamin 
                                    FROM tracking_santri t 
                                    LEFT JOIN pendaftaran_santri p ON t.santri_id = p.id 
                                    ORDER BY t.created_at DESC");
        return $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
    }

    public function getPage($limit, $offset) {
        $table_exists = $this->conn->query("SHOW TABLES LIKE 'tracking_santri'");
        if ($table_exists->num_rows == 0) {
            return [];
        }
        
        $stmt = $this->conn->prepare("SELECT t.*, p.nama_lengkap, p.jenis_kelamin 
                                    FROM tracking_santri t 
                                    LEFT JOIN pendaftaran_santri p ON t.santri_id = p.id 
                                    ORDER BY t.created_at DESC, t.id DESC LIMIT ? OFFSET ?");
        $stmt->bind_param("ii", $limit, $offset);
        $stmt->execute();
        $result = $stmt->get_result();
        return $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
    }

    public function countAll() {
        $table_exists = $this->conn->query("SHOW TABLES LIKE 'tracking_santri'");
        if ($table_exists->num_rows == 0) {
            return 0;
        }
        
        $result = $this->conn->query("SELECT COUNT(*) AS total FROM tracking_santri");
        return $result ? (int)$result->fetch_assoc()['total'] : 0;
    }
    
    public function getById($id) {
        $stmt = $this->conn->prepare("SELECT t.*, p.nama_lengkap, p.jenis_kelamin 
                                    FROM tracking_santri t 
                                    LEFT JOIN pendaftaran_santri p ON t.santri_id = p.id 
                                    WHERE t.id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }
    
    public function getAvailableSantri() {
        // Cek apakah tabel tracking_santri sudah ada
        $table_exists = $this->conn->query("SHOW TABLES LIKE 'tracking_santri'");
        if ($table_exists->num_rows == 0) {
            // Jika tabel belum ada, tampilkan semua santri
            $result = $this->conn->query("SELECT id, nama_lengkap, jenis_kelamin FROM pendaftaran_santri ORDER BY nama_lengkap ASC");
            return $result->fetch_all(MYSQLI_ASSOC);
        }
        
        // Ambil santri yang belum memiliki tracking
        $result = $this->conn->query("SELECT p.id, p.nama_lengkap, p.jenis_kelamin 
                                    FROM pendaftaran_santri p 
                                    LEFT JOIN tracking_santri t ON p.id = t.santri_id 
                                    WHERE t.id IS NULL 
                                    ORDER BY p.nama_lengkap ASC");
        return $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
    }
    
    // Semua santri beserta id tracking (jika sudah ada)
    public function getAllSantriWithTrackingId() {
        $result = $this->conn->query("SELECT p.id, p.nama_lengkap, p.jenis_kelamin, MIN(t.id) AS tracking_id
                                    FROM pendaftaran_santri p
                                    LEFT JOIN tracking_santri t ON p.id = t.santri_id
                                    GROUP BY p.id, p.nama_lengkap, p.jenis_kelamin
                                    ORDER BY p.nama_lengkap ASC");
        return $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
    }

    public function save($data, $id = 0) {
        if ($id > 0) {
            $stmt = $this->conn->prepare("UPDATE tracking_santri SET 
                santri_id=?, tanggal_masuk=?, tanggal_saringan=?, tanggal_lulus_pondok=?, 
                tanggal_uji_kediri=?, tanggal_lulus_kediri=?, tanggal_uji_kertosono=?, 
                tanggal_lulus_kertosono=?, lokasi_tugas1=?, lokasi_tugas2=?, 
                tanggal_hadist_besar=?, pondok_hadist=?, updated_at=NOW() 
                WHERE id=?");
            $stmt->bind_param("isssssssssssi",
                $data['santri_id'], $data['tanggal_masuk'], $data['tanggal_saringan'],
                $data['tanggal_lulus_pondok'], $data['tanggal_uji_kediri'], $data['tanggal_lulus_kediri'],
                $data['tanggal_uji_kertosono'], $data['tanggal_lulus_kertosono'], $data['lokasi_tugas1'],
                $data['lokasi_tugas2'], $data['tanggal_hadist_besar'], $data['pondok_hadist'], $id
            );
        } else {
            $stmt = $this->conn->prepare("INSERT INTO tracking_santri (
                santri_id, tanggal_masuk, tanggal_saringan, tanggal_lulus_pondok, 
                tanggal_uji_kediri, tanggal_lulus_kediri, tanggal_uji_kertosono, 
                tanggal_lulus_kertosono, lokasi_tugas1, lokasi_tugas2, 
                tanggal_hadist_besar, pondok_hadist, created_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())");
            $stmt->bind_param("isssssssssss",
                $data['santri_id'], $data['tanggal_masuk'], $data['tanggal_saringan'],
                $data['tanggal_lulus_pondok'], $data['tanggal_uji_kediri'], $data['tanggal_lulus_kediri'],
                $data['tanggal_uji_kertosono'], $data['tanggal_lulus_kertosono'], $data['lokasi_tugas1'],
                $data['lokasi_tugas2'], $data['tanggal_hadist_besar'], $data['pondok_hadist']
            );
        }
        
        $result = $stmt->execute();
        if (!$result) {
            error_log("TrackingSantri save error: " . $this->conn->error);
        }
        return $result;
    }
    
    public function delete($id) {
        $stmt = $this->conn->prepare("DELETE FROM tracking_santri WHERE id=?");
        $stmt->bind_param("i", $id);
        return $stmt->execute();
    }
}
?>