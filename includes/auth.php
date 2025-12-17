<?php
// includes/auth.php
// DO NOT call session_start() here - it will be called when needed

require_once 'database/db_config.php';

class Auth {
    private $conn;
    
    public function __construct($connection) {
        $this->conn = $connection;
    }
    
    public function register($username, $email, $password, $phone = null, $address = null) {
        // Validate inputs
        if(empty($username) || empty($email) || empty($password)) {
            return ['success' => false, 'message' => 'All fields are required'];
        }
        
        if(!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ['success' => false, 'message' => 'Invalid email format'];
        }
        
        if(strlen($password) < 6) {
            return ['success' => false, 'message' => 'Password must be at least 6 characters'];
        }
        
        // Check if user exists
        $check_sql = "SELECT id FROM users WHERE email = ? OR username = ?";
        $check_stmt = $this->conn->prepare($check_sql);
        if (!$check_stmt) {
            return ['success' => false, 'message' => 'Database error: ' . $this->conn->error];
        }
        $check_stmt->bind_param("ss", $email, $username);
        $check_stmt->execute();
        $check_stmt->store_result();
        
        if($check_stmt->num_rows > 0) {
            $check_stmt->close();
            return ['success' => false, 'message' => 'Username or email already exists'];
        }
        $check_stmt->close();
        
        // Hash password
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        $created_at = date('Y-m-d H:i:s');
        
        // Insert user
        $sql = "INSERT INTO users (username, email, password, phone, address, created_at) 
                VALUES (?, ?, ?, ?, ?, ?)";
        
        $stmt = $this->conn->prepare($sql);
        if (!$stmt) {
            return ['success' => false, 'message' => 'Database error: ' . $this->conn->error];
        }
        $stmt->bind_param("ssssss", $username, $email, $hashed_password, $phone, $address, $created_at);
        
        if($stmt->execute()) {
            // Start session if not already started
            $this->ensureSessionStarted();
            
            $_SESSION['user_id'] = $stmt->insert_id;
            $_SESSION['username'] = $username;
            $_SESSION['email'] = $email;
            $_SESSION['role'] = 'user'; // Default role
            $stmt->close();
            return ['success' => true, 'message' => 'Registration successful'];
        } else {
            $error = $stmt->error;
            $stmt->close();
            return ['success' => false, 'message' => 'Registration failed: ' . $error];
        }
    }
    
    public function login($email, $password) {
        if(empty($email) || empty($password)) {
            return ['success' => false, 'message' => 'Email and password are required'];
        }
        
        $sql = "SELECT id, username, email, password, role FROM users WHERE email = ?";
        $stmt = $this->conn->prepare($sql);
        if (!$stmt) {
            return ['success' => false, 'message' => 'Database error: ' . $this->conn->error];
        }
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if($result->num_rows === 1) {
            $user = $result->fetch_assoc();
            
            // DEBUG: Remove in production
            error_log("Login attempt: Email=$email, Found user ID=" . $user['id'] . ", Role=" . $user['role']);
            
            // Emergency bypass for testing - REMOVE IN PRODUCTION
            // If password is admin123 and email is admin@phonestore.com, allow login
            if ($email == 'admin@phonestore.com' && $password == 'admin123') {
                // Update password if not already hashed
                if (!password_verify($password, $user['password'])) {
                    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                    $update_sql = "UPDATE users SET password = ? WHERE id = ?";
                    $update_stmt = $this->conn->prepare($update_sql);
                    $update_stmt->bind_param("si", $hashed_password, $user['id']);
                    $update_stmt->execute();
                    $update_stmt->close();
                    $user['password'] = $hashed_password;
                }
            }
            
            if(password_verify($password, $user['password'])) {
                // Start session if not already started
                $this->ensureSessionStarted();
                
                // Set ALL session variables
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['email'] = $user['email'];
                $_SESSION['role'] = $user['role']; // THIS IS CRITICAL - set role from database
                
                // DEBUG: Remove in production
                error_log("Login successful: User ID=" . $user['id'] . ", Role set to=" . $user['role']);
                
                $stmt->close();
                return ['success' => true, 'message' => 'Login successful'];
            } else {
                error_log("Password verification failed for email: $email");
            }
        } else {
            error_log("No user found with email: $email");
        }
        
        $stmt->close();
        return ['success' => false, 'message' => 'Invalid email or password'];
    }
    
    public function logout() {
        $this->ensureSessionStarted();
        session_destroy();
        
        // Clear all session variables
        $_SESSION = array();
        
        // Delete the session cookie
        if (ini_get("session.use_cookies")) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000,
                $params["path"], $params["domain"],
                $params["secure"], $params["httponly"]
            );
        }
        
        header('Location: ../index.php');
        exit();
    }
    
    public function isLoggedIn() {
        $this->ensureSessionStarted();
        return isset($_SESSION['user_id']);
    }
    
    public function isAdmin() {
        $this->ensureSessionStarted();
        return isset($_SESSION['role']) && ($_SESSION['role'] === 'admin' || $_SESSION['role'] === 'super_admin');
    }
    
    public function isSuperAdmin() {
        $this->ensureSessionStarted();
        return isset($_SESSION['role']) && $_SESSION['role'] === 'super_admin';
    }
    
    public function getUser($id) {
        $sql = "SELECT * FROM users WHERE id = ?";
        $stmt = $this->conn->prepare($sql);
        if (!$stmt) {
            return null;
        }
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();
        $user = $result->fetch_assoc();
        $stmt->close();
        return $user;
    }
    
    public function updateProfile($id, $username, $email, $phone, $address) {
        $sql = "UPDATE users SET username = ?, email = ?, phone = ?, address = ? WHERE id = ?";
        $stmt = $this->conn->prepare($sql);
        if (!$stmt) {
            return ['success' => false, 'message' => 'Database error: ' . $this->conn->error];
        }
        $stmt->bind_param("ssssi", $username, $email, $phone, $address, $id);
        
        if($stmt->execute()) {
            $this->ensureSessionStarted();
            $_SESSION['username'] = $username;
            $_SESSION['email'] = $email;
            $stmt->close();
            return ['success' => true, 'message' => 'Profile updated successfully'];
        } else {
            $error = $stmt->error;
            $stmt->close();
            return ['success' => false, 'message' => 'Update failed: ' . $error];
        }
    }
    
    public function getEmailSender() {
    if ($this->emailSender === null) {
        // Try to initialize if not already done
        try {
            require_once 'email.php';
            $this->emailSender = new EmailSender($this->conn);
        } catch (Exception $e) {
            error_log("Failed to initialize EmailSender in getEmailSender(): " . $e->getMessage());
            return null;
        }
    }
    return $this->emailSender;
}

    public function updateUserRole($user_id, $role) {
        // Only super admin can update roles
        if (!$this->isSuperAdmin()) {
            return ['success' => false, 'message' => 'Only super admin can update roles'];
        }
        
        // Cannot change own role
        if ($user_id == $_SESSION['user_id']) {
            return ['success' => false, 'message' => 'You cannot change your own role'];
        }
        
        $sql = "UPDATE users SET role = ? WHERE id = ?";
        $stmt = $this->conn->prepare($sql);
        if (!$stmt) {
            return ['success' => false, 'message' => 'Database error: ' . $this->conn->error];
        }
        $stmt->bind_param("si", $role, $user_id);
        
        if($stmt->execute()) {
            $stmt->close();
            return ['success' => true, 'message' => 'User role updated successfully'];
        } else {
            $error = $stmt->error;
            $stmt->close();
            return ['success' => false, 'message' => 'Update failed: ' . $error];
        }
    }
    
    public function deleteUser($user_id) {
        // Only super admin can delete users
        if (!$this->isSuperAdmin()) {
            return ['success' => false, 'message' => 'Only super admin can delete users'];
        }
        
        // Cannot delete yourself
        if ($user_id == $_SESSION['user_id']) {
            return ['success' => false, 'message' => 'You cannot delete yourself'];
        }
        
        $sql = "DELETE FROM users WHERE id = ?";
        $stmt = $this->conn->prepare($sql);
        if (!$stmt) {
            return ['success' => false, 'message' => 'Database error: ' . $this->conn->error];
        }
        $stmt->bind_param("i", $user_id);
        
        if($stmt->execute()) {
            $stmt->close();
            return ['success' => true, 'message' => 'User deleted successfully'];
        } else {
            $error = $stmt->error;
            $stmt->close();
            return ['success' => false, 'message' => 'Delete failed: ' . $error];
        }
    }
    
    public function getAllUsers() {
        $sql = "SELECT id, username, email, phone, role, created_at FROM users ORDER BY created_at DESC";
        $result = $this->conn->query($sql);
        
        $users = [];
        while($row = $result->fetch_assoc()) {
            $users[] = $row;
        }
        
        return $users;
    }
    
    public function getUserStats() {
        $sql = "SELECT 
            COUNT(CASE WHEN role = 'super_admin' THEN 1 END) as super_admins,
            COUNT(CASE WHEN role = 'admin' THEN 1 END) as admins,
            COUNT(CASE WHEN role = 'user' THEN 1 END) as regular_users,
            COUNT(*) as total_users
            FROM users";
        
        $result = $this->conn->query($sql);
        return $result->fetch_assoc();
    }
    
    // Helper method to ensure session is started
    private function ensureSessionStarted() {
        if (session_status() == PHP_SESSION_NONE) {
            session_start();
        }
    }
    
    // Get current user from session
    public function getCurrentUser() {
        $this->ensureSessionStarted();
        
        if (!isset($_SESSION['user_id'])) {
            return null;
        }
        
        return [
            'id' => $_SESSION['user_id'],
            'username' => $_SESSION['username'] ?? '',
            'email' => $_SESSION['email'] ?? '',
            'role' => $_SESSION['role'] ?? 'user'
        ];
    }
    
    // Check if user can manage admins (only super admin)
    public function canManageAdmins() {
        return $this->isSuperAdmin();
    }
    
    // Refresh user session from database
    public function refreshSession() {
        $this->ensureSessionStarted();
        
        if (!isset($_SESSION['user_id'])) {
            return false;
        }
        
        $sql = "SELECT username, email, role FROM users WHERE id = ?";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("i", $_SESSION['user_id']);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 1) {
            $user = $result->fetch_assoc();
            $_SESSION['username'] = $user['username'];
            $_SESSION['email'] = $user['email'];
            $_SESSION['role'] = $user['role'];
            $stmt->close();
            return true;
        }
        
        $stmt->close();
        return false;
    }
}
?>