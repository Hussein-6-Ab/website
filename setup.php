<?php
// setup.php - Run this file once to set up the database
require_once 'includes/database/db_config.php';

echo "<h2>PhoneStore Setup</h2>";

// Create tables manually
$queries = [
    // Users table
    "CREATE TABLE IF NOT EXISTS users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        username VARCHAR(50) UNIQUE NOT NULL,
        email VARCHAR(100) UNIQUE NOT NULL,
        password VARCHAR(255) NOT NULL,
        phone VARCHAR(20),
        address TEXT,
        role ENUM('user', 'admin') DEFAULT 'user',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;",
    
    // Products table
    "CREATE TABLE IF NOT EXISTS products (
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
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;",
    
    // Orders table
    "CREATE TABLE IF NOT EXISTS orders (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        total_amount DECIMAL(10,2) NOT NULL,
        status ENUM('pending', 'processing', 'shipped', 'delivered', 'cancelled') DEFAULT 'pending',
        shipping_address TEXT NOT NULL,
        payment_method VARCHAR(50),
        payment_status ENUM('pending', 'completed', 'failed') DEFAULT 'pending',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;",
    
    // Order items table
    "CREATE TABLE IF NOT EXISTS order_items (
        id INT AUTO_INCREMENT PRIMARY KEY,
        order_id INT NOT NULL,
        product_id INT NOT NULL,
        quantity INT NOT NULL,
        price DECIMAL(10,2) NOT NULL,
        FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
        FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;",
    
    // Cart table
    "CREATE TABLE IF NOT EXISTS cart (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        product_id INT NOT NULL,
        quantity INT NOT NULL DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY unique_cart_item (user_id, product_id),
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;",
    
    // Contact messages table
    "CREATE TABLE IF NOT EXISTS contact_messages (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(100) NOT NULL,
        email VARCHAR(100) NOT NULL,
        subject VARCHAR(200) NOT NULL,
        message TEXT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        status ENUM('unread', 'read', 'replied') DEFAULT 'unread'
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;"
];

foreach ($queries as $query) {
    if ($conn->query($query) === TRUE) {
        echo "<p style='color: green;'>✓ Table created successfully</p>";
    } else {
        echo "<p style='color: red;'>Error creating table: " . $conn->error . "</p>";
    }
}

// Insert admin user
$admin_email = 'admin@phonestore.com';
$admin_password = password_hash('admin123', PASSWORD_DEFAULT);

$check_admin = "SELECT id FROM users WHERE email = '$admin_email'";
$result = $conn->query($check_admin);

if ($result->num_rows == 0) {
    $insert_admin = "INSERT INTO users (username, email, password, role) VALUES 
                    ('admin', '$admin_email', '$admin_password', 'admin')";
    
    if ($conn->query($insert_admin) === TRUE) {
        echo "<p style='color: green;'>✓ Admin user created successfully</p>";
        echo "<p>Email: admin@phonestore.com</p>";
        echo "<p>Password: admin123</p>";
    } else {
        echo "<p style='color: red;'>Error creating admin user: " . $conn->error . "</p>";
    }
} else {
    echo "<p style='color: blue;'>Admin user already exists</p>";
}

// Insert sample products
$sample_products = [
    "INSERT INTO products (name, description, price, category, brand, image_url, stock) VALUES 
    ('iPhone 15 Pro', 'Latest Apple iPhone with A17 Pro chip, Dynamic Island, and advanced camera system', 999.99, 'Smartphone', 'Apple', 'https://images.unsplash.com/photo-1695048133142-1a20484d2569?w=400', 50)",
    
    "INSERT INTO products (name, description, price, category, brand, image_url, stock) VALUES 
    ('Samsung Galaxy S23 Ultra', 'Premium Android smartphone with S Pen, Snapdragon 8 Gen 2, and 200MP camera', 1199.99, 'Smartphone', 'Samsung', 'https://images.unsplash.com/photo-1610945265064-0e34e5519bbf?w=400', 40)",
    
    "INSERT INTO products (name, description, price, category, brand, image_url, stock) VALUES 
    ('Google Pixel 8 Pro', 'Google flagship with Tensor G3 processor, Magic Editor, and Super Actua display', 899.99, 'Smartphone', 'Google', 'https://images.unsplash.com/photo-1598327105666-5b89351aff97?w=400', 30)",
    
    "INSERT INTO products (name, description, price, category, brand, image_url, stock) VALUES 
    ('OnePlus 11', 'Flagship killer with Hasselblad camera, Snapdragon 8 Gen 2, and 100W charging', 699.99, 'Smartphone', 'OnePlus', 'https://images.unsplash.com/photo-1592899677977-9c10ca588bbd?w=400', 35)",
    
    "INSERT INTO products (name, description, price, category, brand, image_url, stock) VALUES 
    ('Xiaomi 13 Pro', 'Premium camera phone with Leica optics and Snapdragon 8 Gen 2', 799.99, 'Smartphone', 'Xiaomi', 'https://images.unsplash.com/photo-1592899677977-9c10ca588bbd?w=400', 25)"
];

$product_check = "SELECT id FROM products LIMIT 1";
$result = $conn->query($product_check);

if($result->num_rows == 0) {
    foreach($sample_products as $sql) {
        if ($conn->query($sql) === TRUE) {
            echo "<p style='color: green;'>✓ Sample product added</p>";
        } else {
            echo "<p style='color: red;'>Error adding product: " . $conn->error . "</p>";
        }
    }
} else {
    echo "<p style='color: blue;'>Products already exist</p>";
}

echo "<h3>Setup Complete!</h3>";
echo "<p><a href='index.php'>Go to Homepage</a></p>";
echo "<p><a href='pages/login.php'>Go to Login</a></p>";

$conn->close();
?>