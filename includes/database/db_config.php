<?php
// includes/database/db_config.php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'phone_store');

// Create connection
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Set charset to UTF-8
$conn->set_charset("utf8mb4");

// Create tables if they don't exist
function createTables($conn) {
    // Users table with super_admin role
    $users_sql = "CREATE TABLE IF NOT EXISTS users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        username VARCHAR(50) UNIQUE NOT NULL,
        email VARCHAR(100) UNIQUE NOT NULL,
        password VARCHAR(255) NOT NULL,
        phone VARCHAR(20),
        address TEXT,
        role ENUM('user', 'admin', 'super_admin') DEFAULT 'user',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    
    // Products table
    $products_sql = "CREATE TABLE IF NOT EXISTS products (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(200) NOT NULL,
        description TEXT,
        price DECIMAL(10,2) NOT NULL,
        category VARCHAR(50),
        brand VARCHAR(50),
        image_url VARCHAR(500),
        stock INT DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    
    // Execute table creation
    $conn->query($users_sql);
    $conn->query($products_sql);
    
    // Check for admin user
    $admin_check = $conn->query("SELECT id FROM users WHERE email = 'admin@phonestore.com'");
    if($admin_check->num_rows == 0) {
        $hashed_password = password_hash('admin123', PASSWORD_DEFAULT);
        $conn->query("INSERT INTO users (username, email, password, role) VALUES 
                     ('admin', 'admin@phonestore.com', '$hashed_password', 'super_admin')");
        
        // Also add a regular user for testing
        $conn->query("INSERT INTO users (username, email, password) VALUES 
                     ('testuser', 'user@test.com', '$hashed_password')");
    } else {
        // Make sure admin is super_admin
        $conn->query("UPDATE users SET role = 'super_admin' WHERE email = 'admin@phonestore.com'");
    }
    
    // Insert sample products if none exist
    $product_check = $conn->query("SELECT id FROM products LIMIT 1");
    if($product_check->num_rows == 0) {
        $sample_products = [
            "INSERT INTO products (name, description, price, category, brand, image_url, stock) VALUES 
            ('iPhone 15 Pro', 'Latest Apple iPhone with A17 Pro chip', 999.99, 'Smartphone', 'Apple', 'https://images.unsplash.com/photo-1695048133142-1a20484d2569?w=400', 50)",
            "INSERT INTO products (name, description, price, category, brand, image_url, stock) VALUES 
            ('Samsung Galaxy S23', 'Premium Android smartphone with Snapdragon 8 Gen 2', 849.99, 'Smartphone', 'Samsung', 'https://images.unsplash.com/photo-1610945265064-0e34e5519bbf?w-400', 40)"
        ];
        
        foreach($sample_products as $sql) {
            $conn->query($sql);
        }
    }
}

// Call function to create tables
createTables($conn);
?>