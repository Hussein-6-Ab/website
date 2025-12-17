-- Products Table
CREATE TABLE products (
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
);

-- Insert Sample Products
INSERT INTO products (name, description, price, category, brand, image_url, stock) VALUES 
('iPhone 15 Pro', 'Latest Apple iPhone with A17 Pro chip, Dynamic Island, and advanced camera system', 999.99, 'Smartphone', 'Apple', 'https://images.unsplash.com/photo-1695048133142-1a20484d2569?w=400', 50),
('Samsung Galaxy S23 Ultra', 'Premium Android smartphone with S Pen, Snapdragon 8 Gen 2, and 200MP camera', 1199.99, 'Smartphone', 'Samsung', 'https://images.unsplash.com/photo-1610945265064-0e34e5519bbf?w=400', 40),
('Google Pixel 8 Pro', 'Google flagship with Tensor G3 processor, Magic Editor, and Super Actua display', 899.99, 'Smartphone', 'Google', 'https://images.unsplash.com/photo-1598327105666-5b89351aff97?w=400', 30),
('OnePlus 11', 'Flagship killer with Hasselblad camera, Snapdragon 8 Gen 2, and 100W charging', 699.99, 'Smartphone', 'OnePlus', 'https://images.unsplash.com/photo-1592899677977-9c10ca588bbd?w=400', 35),
('Xiaomi 13 Pro', 'Premium camera phone with Leica optics and Snapdragon 8 Gen 2', 799.99, 'Smartphone', 'Xiaomi', 'https://images.unsplash.com/photo-1592899677977-9c10ca588bbd?w=400', 25);