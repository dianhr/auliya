<?php
require_once 'BaseModel.php';

class Pengurus extends BaseModel {
    protected $table = 'pengurus';
    
    public function __construct($db) {
        parent::__construct($db);
    }
    
    public function save($data, $id = 0) {
        if ($id > 0) {
            $stmt = $this->conn->prepare("UPDATE pengurus SET nama=?, jabatan=?, kontak=?, foto_url=?, kategori=? WHERE id=?");
            $stmt->bind_param("sssssi", $data['nama'], $data['jabatan'], $data['kontak'], $data['foto_url'], $data['kategori'], $id);
        } else {
            $stmt = $this->conn->prepare("INSERT INTO pengurus (nama, jabatan, kontak, foto_url, kategori) VALUES (?, ?, ?, ?, ?)");
            $stmt->bind_param("sssss", $data['nama'], $data['jabatan'], $data['kontak'], $data['foto_url'], $data['kategori']);
        }
        return $stmt->execute();
    }
    
    public function getByKategori($kategori) {
        $stmt = $this->conn->prepare("SELECT * FROM pengurus WHERE kategori = ? ORDER BY id ASC");
        $stmt->bind_param("s", $kategori);
        $stmt->execute();
        $result = $stmt->get_result();
        $data = [];
        while ($row = $result->fetch_assoc()) {
            $data[] = $row;
        }
        return $data;
    }
}
?>