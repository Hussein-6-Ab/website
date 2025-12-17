<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

$host = 'localhost';
$user = 'root';
$pass = '';
$dbname = 'phone_store';

$conn = new mysqli($host, $user, $pass, $dbname);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

echo "<h2>Make Me Super Admin</h2>";

// List all users
$sql = "SELECT id, username, email, role FROM users ORDER BY id";
$result = $conn->query($sql);

echo "<form method='POST' action=''>";
echo "<table class='table'>";
echo "<tr><th>Select</th><th>ID</th><th>Username</th><th>Email</th><th>Current Role</th></tr>";

while($user = $result->fetch_assoc()) {
    echo "<tr>";
    echo "<td><input type='radio' name='user_id' value='{$user['id']}'></td>";
    echo "<td>{$user['id']}</td>";
    echo "<td>{$user['username']}</td>";
    echo "<td>{$user['email']}</td>";
    echo "<td>{$user['role']}</td>";
    echo "</tr>";
}

echo "</table>";
echo "<button type='submit' name='make_super_admin' class='btn btn-danger'>Make Selected User Super Admin</button>";
echo "</form>";

if(isset($_POST['make_super_admin']) && isset($_POST['user_id'])) {
    $user_id = intval($_POST['user_id']);
    
    // Update role to super_admin
    $update_sql = "UPDATE users SET role = 'super_admin' WHERE id = ?";
    $stmt = $conn->prepare($update_sql);
    $stmt->bind_param("i", $user_id);
    
    if($stmt->execute()) {
        echo "<p style='color: green; font-size: 18px;'>✓ User is now Super Admin!</p>";
        
        // Get user details
        $user_sql = "SELECT username, email FROM users WHERE id = ?";
        $user_stmt = $conn->prepare($user_sql);
        $user_stmt->bind_param("i", $user_id);
        $user_stmt->execute();
        $user_result = $user_stmt->get_result();
        $user = $user_result->fetch_assoc();
        
        echo "<div style='background: gold; padding: 20px; border-radius: 10px; margin: 20px 0;'>";
        echo "<h3>👑 Super Admin Created! 👑</h3>";
        echo "<p><strong>Username:</strong> {$user['username']}</p>";
        echo "<p><strong>Email:</strong> {$user['email']}</p>";
        echo "<p><strong>Access Super Admin Panel:</strong> <a href='admin/super_admin.php'>super_admin.php</a></p>";
        echo "</div>";
    } else {
        echo "<p style='color: red;'>✗ Error: " . $stmt->error . "</p>";
    }
    
    $stmt->close();
}

$conn->close();
?>