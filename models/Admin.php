<?php
require_once 'BaseModel.php';

class Admin extends BaseModel {
    protected $table = 'admin_users';
    
    public function __construct($db) {
        parent::__construct($db);
    }
    
    public function login($username, $password) {
        // Validasi input
        if (empty($username) || empty($password)) {
            return false;
        }
        
        // Cegah SQL injection dengan prepared statement
        $stmt = $this->conn->prepare("SELECT * FROM admin_users WHERE username = ? LIMIT 1");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 1) {
            $user = $result->fetch_assoc();
            if (password_verify($password, $user['password'])) {
                // Update last login
                $update = $this->conn->prepare("UPDATE admin_users SET last_login = UTC_TIMESTAMP() WHERE id = ?");
                $update->bind_param("i", $user['id']);
                $update->execute();
                
                // Return user data tanpa password
                unset($user['password']);
                return $user;
            }
        }
        return false;
    }
    
    public function changePassword($id, $new_password) {
        $hash = password_hash($new_password, PASSWORD_DEFAULT);
        $stmt = $this->conn->prepare("UPDATE admin_users SET password = ? WHERE id = ?");
        $stmt->bind_param("si", $hash, $id);
        return $stmt->execute();
    }
}
?>