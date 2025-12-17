<?php
class Security {
    private $conn;
    
    public function __construct($connection) {
        $this->conn = $connection;
    }
    
    // Check if user can manage admins
    public function canManageAdmins($user_id) {
        $sql = "SELECT role FROM users WHERE id = ?";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $user = $result->fetch_assoc();
        $stmt->close();
        
        return $user && $user['role'] === 'super_admin';
    }
    
    // Log admin management actions
    public function logAdminAction($user_id, $action, $target_user_id, $details = '') {
        $sql = "INSERT INTO admin_logs (user_id, action, target_user_id, details, ip_address, user_agent) 
                VALUES (?, ?, ?, ?, ?, ?)";
        
        $stmt = $this->conn->prepare($sql);
        $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        $agent = $_SERVER['HTTP_USER_AGENT'] ?? 'unknown';
        
        $stmt->bind_param("isssss", $user_id, $action, $target_user_id, $details, $ip, $agent);
        $stmt->execute();
        $stmt->close();
    }
    
    // Create admin logs table
    public function createLogsTable() {
        $sql = "CREATE TABLE IF NOT EXISTS admin_logs (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            action VARCHAR(50) NOT NULL,
            target_user_id INT NOT NULL,
            details TEXT,
            ip_address VARCHAR(45),
            user_agent TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        )";
        
        $this->conn->query($sql);
    }
}
?>