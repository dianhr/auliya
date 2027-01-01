<?php
require_once 'BaseModel.php';

class Slider extends BaseModel {
    protected $table = 'hero_slider';
    
    public function __construct($db) {
        parent::__construct($db);
    }
    
    public function save($data, $id = 0) {
        // Set judul dan deskripsi default jika tidak diisi (untuk slider bersih tanpa tulisan)
        $judul = $data['judul'] ?? '';
        $deskripsi = $data['deskripsi'] ?? '';
        
        if ($id > 0) {
            $stmt = $this->conn->prepare("UPDATE hero_slider SET judul=?, deskripsi=?, gambar_url=?, urutan=?, aktif=? WHERE id=?");
            $stmt->bind_param("sssiii", $judul, $deskripsi, $data['gambar_url'], $data['urutan'], $data['aktif'], $id);
        } else {
            $stmt = $this->conn->prepare("INSERT INTO hero_slider (judul, deskripsi, gambar_url, urutan, aktif) VALUES (?, ?, ?, ?, ?)");
            $stmt->bind_param("sssii", $judul, $deskripsi, $data['gambar_url'], $data['urutan'], $data['aktif']);
        }
        return $stmt->execute();
    }
    
    public function getActiveSliders() {
        $stmt = $this->conn->prepare("SELECT * FROM hero_slider WHERE aktif = 1 ORDER BY urutan ASC");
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