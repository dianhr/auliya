<?php
require_once 'BaseModel.php';

class News extends BaseModel {
    protected $table = 'news';

    public function __construct($db) {
        parent::__construct($db);
    }

    public function save($data, $id = 0) {
        if ($id > 0) {
            $stmt = $this->conn->prepare(
                "UPDATE news SET title = ?, summary = ?, body = ?, image_url = ?, is_published = ? WHERE id = ?"
            );
            $stmt->bind_param(
                "ssssii",
                $data['title'],
                $data['summary'],
                $data['body'],
                $data['image_url'],
                $data['is_published'],
                $id
            );
        } else {
            $stmt = $this->conn->prepare(
                "INSERT INTO news (title, summary, body, image_url, is_published) VALUES (?, ?, ?, ?, ?)"
            );
            $stmt->bind_param(
                "ssssi",
                $data['title'],
                $data['summary'],
                $data['body'],
                $data['image_url'],
                $data['is_published']
            );
        }

        return $stmt->execute();
    }

    public function getAll() {
        $stmt = $this->conn->prepare("SELECT * FROM news ORDER BY created_at DESC, id DESC");
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    public function getPublished() {
        $stmt = $this->conn->prepare(
            "SELECT * FROM news WHERE is_published = 1 ORDER BY created_at DESC, id DESC"
        );
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    public function getById($id) {
        $stmt = $this->conn->prepare("SELECT * FROM news WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc() ?: null;
    }

    public function delete($id) {
        $stmt = $this->conn->prepare("DELETE FROM news WHERE id = ?");
        $stmt->bind_param("i", $id);
        return $stmt->execute() && $stmt->affected_rows === 1;
    }
}
