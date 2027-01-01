<?php
class TrackingToken {
    private $conn;

    public function __construct($conn) {
        $this->conn = $conn;
        $this->conn->query("CREATE TABLE IF NOT EXISTS `tracking_tokens` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `token_hash` CHAR(64) NOT NULL UNIQUE,
            `expires_at` DATETIME NOT NULL,
            `revoked` TINYINT(1) NOT NULL DEFAULT 0,
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    }

    // Generate token baru; mengembalikan token asli (hanya ditampilkan sekali)
    public function generate($hours) {
        $hours = max(1, min(168, (int)$hours));
        // Hapus token lama yang sudah tidak berlaku agar kode bisa dipakai ulang
        $this->conn->query("DELETE FROM tracking_tokens WHERE revoked = 1 OR expires_at <= NOW()");

        for ($i = 0; $i < 10; $i++) {
            $token = (string)random_int(100000, 999999);
            $hash = hash('sha256', $token);
            $stmt = $this->conn->prepare("INSERT INTO tracking_tokens (token_hash, expires_at) VALUES (?, DATE_ADD(NOW(), INTERVAL ? HOUR))");
            $stmt->bind_param("si", $hash, $hours);
            if ($stmt->execute()) {
                return $token;
            }
        }
        return null;
    }

    public function isValid($token) {
        if (!is_string($token) || !preg_match('/^\d{6}$/', $token)) {
            return false;
        }
        $hash = hash('sha256', $token);
        $stmt = $this->conn->prepare("SELECT id FROM tracking_tokens WHERE token_hash = ? AND revoked = 0 AND expires_at > NOW()");
        $stmt->bind_param("s", $hash);
        $stmt->execute();
        return $stmt->get_result()->num_rows > 0;
    }

    public function revoke($id) {
        $stmt = $this->conn->prepare("UPDATE tracking_tokens SET revoked = 1 WHERE id = ?");
        $stmt->bind_param("i", $id);
        return $stmt->execute();
    }

    public function getRecent($limit = 20) {
        $this->conn->query("DELETE FROM tracking_tokens WHERE expires_at < DATE_SUB(NOW(), INTERVAL 7 DAY)");
        $limit = (int)$limit;
        $result = $this->conn->query("SELECT id, expires_at, revoked, created_at, (expires_at > NOW() AND revoked = 0) AS active FROM tracking_tokens ORDER BY id DESC LIMIT $limit");
        return $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
    }
}
