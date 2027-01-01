<?php
require_once 'BaseModel.php';

class Guru extends BaseModel {
    protected $table = 'guru';
    
    public function __construct($db) {
        parent::__construct($db);
    }
    
    public function save($data, $id = 0) {
        if ($id > 0) {
            $stmt = $this->conn->prepare("UPDATE guru SET nama=?, gelar=?, jabatan_bidang=?, pendidikan=?, foto_url=? WHERE id=?");
            $stmt->bind_param("sssssi", $data['nama'], $data['gelar'], $data['jabatan_bidang'], $data['pendidikan'], $data['foto_url'], $id);
        } else {
            $stmt = $this->conn->prepare("INSERT INTO guru (nama, gelar, jabatan_bidang, pendidikan, foto_url) VALUES (?, ?, ?, ?, ?)");
            $stmt->bind_param("sssss", $data['nama'], $data['gelar'], $data['jabatan_bidang'], $data['pendidikan'], $data['foto_url']);
        }
        return $stmt->execute();
    }
}
?>