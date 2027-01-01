<?php
require_once __DIR__ . '/BaseModel.php';

class PendaftaranSantri extends BaseModel {
    public function __construct($conn) {
        parent::__construct($conn);
    }
    
    public function getAll() {
        $result = $this->conn->query("SELECT * FROM pendaftaran_santri ORDER BY created_at DESC");
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    public function getPage($limit, $offset) {
        $stmt = $this->conn->prepare("SELECT * FROM pendaftaran_santri ORDER BY created_at DESC, id DESC LIMIT ? OFFSET ?");
        $stmt->bind_param("ii", $limit, $offset);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    public function countAll() {
        $result = $this->conn->query("SELECT COUNT(*) AS total FROM pendaftaran_santri");
        return (int)$result->fetch_assoc()['total'];
    }
    
    public function getById($id) {
        $stmt = $this->conn->prepare("SELECT * FROM pendaftaran_santri WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }
    
    public function save($data, $id = 0) {
        if ($id > 0) {
            $stmt = $this->conn->prepare("UPDATE pendaftaran_santri SET 
                nama_lengkap=?, tempat_lahir=?, tanggal_lahir=?, jenis_kelamin=?, agama=?, 
                asal_sekolah=?, alamat_lengkap=?, no_hp=?, email=?, nama_ayah=?, pekerjaan_ayah=?, 
                nama_ibu=?, pekerjaan_ibu=?, no_hp_orangtua=?, alamat_orangtua=?, berkas_raport=?, 
                berkas_akta=?, berkas_kk=?, foto_santri=?, foto_keluarga=?, status_santri=?, status_pendaftaran=?, 
                catatan_admin=?, updated_at=NOW() 
                WHERE id=?");
            $stmt->bind_param(str_repeat('s', 23) . 'i',
                $data['nama_lengkap'], $data['tempat_lahir'], $data['tanggal_lahir'], $data['jenis_kelamin'], $data['agama'],
                $data['asal_sekolah'], $data['alamat_lengkap'], $data['no_hp'], $data['email'], $data['nama_ayah'],
                $data['pekerjaan_ayah'], $data['nama_ibu'], $data['pekerjaan_ibu'], $data['no_hp_orangtua'],
                $data['alamat_orangtua'], $data['berkas_raport'], $data['berkas_akta'], $data['berkas_kk'],
                $data['foto_santri'], $data['foto_keluarga'], $data['status_santri'], $data['status_pendaftaran'],
                $data['catatan_admin'], $id
            );
        } else {
            $fotoSantri = $data['foto_santri'] ?? null;
            $fotoKeluarga = $data['foto_keluarga'] ?? null;
            $stmt = $this->conn->prepare("INSERT INTO pendaftaran_santri (
                nama_lengkap, tempat_lahir, tanggal_lahir, jenis_kelamin, agama, 
                asal_sekolah, alamat_lengkap, no_hp, email, nama_ayah, pekerjaan_ayah, 
                nama_ibu, pekerjaan_ibu, no_hp_orangtua, alamat_orangtua, berkas_raport, 
                berkas_akta, berkas_kk, foto_santri, foto_keluarga)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("ssssssssssssssssssss", 
                $data['nama_lengkap'], $data['tempat_lahir'], $data['tanggal_lahir'], $data['jenis_kelamin'], $data['agama'],
                $data['asal_sekolah'], $data['alamat_lengkap'], $data['no_hp'], $data['email'], $data['nama_ayah'],
                $data['pekerjaan_ayah'], $data['nama_ibu'], $data['pekerjaan_ibu'], $data['no_hp_orangtua'],
                $data['alamat_orangtua'], $data['berkas_raport'], $data['berkas_akta'], $data['berkas_kk'],
                $fotoSantri, $fotoKeluarga
            );
        }
        return $stmt->execute();
    }
    
    public function updateStatus($id, $status, $catatan = null) {
        $stmt = $this->conn->prepare("UPDATE pendaftaran_santri SET status_pendaftaran=?, catatan_admin=?, updated_at=NOW() WHERE id=?");
        $stmt->bind_param("ssi", $status, $catatan, $id);
        return $stmt->execute();
    }
    
    public function delete($id) {
        $stmt = $this->conn->prepare("DELETE FROM pendaftaran_santri WHERE id=?");
        $stmt->bind_param("i", $id);
        return $stmt->execute();
    }
}
?>