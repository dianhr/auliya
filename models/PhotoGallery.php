<?php
require_once 'BaseModel.php';

class PhotoGallery extends BaseModel {
    protected $table = 'photo_gallery';

    public function __construct($db) {
        parent::__construct($db);
    }

    public function save($data) {
        $stmt = $this->conn->prepare("INSERT INTO photo_gallery (caption, image_url) VALUES (?, ?)");
        $stmt->bind_param("ss", $data['caption'], $data['image_url']);
        return $stmt->execute();
    }

    public function getAll() {
        $stmt = $this->conn->prepare("SELECT * FROM photo_gallery ORDER BY created_at DESC, id DESC");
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
