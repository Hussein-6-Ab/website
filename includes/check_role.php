<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

echo "<h2>Role Checker</h2>";

if (isset($_SESSION['user_id'])) {
    echo "<pre>";
    echo "SESSION DATA:\n";
    print_r($_SESSION);
    echo "</pre>";
    
    echo "<h3>Your Status:</h3>";
    
    if (isset($_SESSION['role'])) {
        switch($_SESSION['role']) {
            case 'super_admin':
                echo "<div style='background: gold; padding: 20px; border-radius: 10px;'>";
                echo "<h1>👑 SUPER ADMIN 👑</h1>";
                echo "<p>You have full system control</p>";
                echo "<a href='admin/super_admin.php' class='btn btn-warning'>Go to Super Admin Panel</a>";
                echo "</div>";
                break;
            case 'admin':
                echo "<div style='background: blue; color: white; padding: 20px; border-radius: 10px;'>";
                echo "<h1>⚡ ADMIN ⚡</h1>";
                echo "<p>You can manage products and orders</p>";
                echo "<a href='admin/dashboard.php' class='btn btn-light'>Go to Admin Dashboard</a>";
                echo "</div>";
                break;
            case 'user':
                echo "<div style='background: green; color: white; padding: 20px; border-radius: 10px;'>";
                echo "<h1>👤 REGULAR USER 👤</h1>";
                echo "<p>You can shop and view your orders</p>";
                echo "<a href='index.php' class='btn btn-light'>Continue Shopping</a>";
                echo "</div>";
                break;
            default:
                echo "<p style='color: red;'>Unknown role: " . $_SESSION['role'] . "</p>";
        }
    } else {
        echo "<p style='color: red;'>No role set in session!</p>";
    }
} else {
    echo "<p>Not logged in. <a href='pages/login.php'>Login here</a></p>";
}

// Connect to DB to check actual role
$host = 'localhost';
$user = 'root';
$pass = '';
$dbname = 'phone_store';

$conn = new mysqli($host, $user, $pass, $dbname);

if (!$conn->connect_error && isset($_SESSION['user_id'])) {
    $sql = "SELECT role FROM users WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $_SESSION['user_id']);
    $stmt->execute();
    $result = $stmt->get_result();
    $db_user = $result->fetch_assoc();
    
    echo "<h3>Database Check:</h3>";
    echo "Role in database: " . ($db_user['role'] ?? 'Not found') . "<br>";
    echo "Role in session: " . ($_SESSION['role'] ?? 'Not set') . "<br>";
    
    if (($db_user['role'] ?? '') != ($_SESSION['role'] ?? '')) {
        echo "<p style='color: red;'>⚠️ MISMATCH! Session role doesn't match database!</p>";
        echo "<form method='POST' action=''>";
        echo "<button type='submit' name='fix_role' class='btn btn-danger'>Fix Role from Database</button>";
        echo "</form>";
        
        if (isset($_POST['fix_role'])) {
            $_SESSION['role'] = $db_user['role'];
            header("Refresh:0");
            exit();
        }
    }
    
    $stmt->close();
}

$conn->close();
?>