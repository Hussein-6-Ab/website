<?php
require_once 'database/db_config.php';

class Products {
    private $conn;
    
    public function __construct($connection) {
        $this->conn = $connection;
    }
    
    public function getAllProducts($category = null, $brand = null, $search = null, $min_price = null, $max_price = null) {
        $sql = "SELECT * FROM products WHERE 1=1";
        $params = [];
        $types = "";
        
        if($category) {
            $sql .= " AND category = ?";
            $params[] = $category;
            $types .= "s";
        }
        
        if($brand) {
            $sql .= " AND brand = ?";
            $params[] = $brand;
            $types .= "s";
        }
        
        if($search) {
            $sql .= " AND (name LIKE ? OR description LIKE ?)";
            $search_term = "%$search%";
            $params[] = $search_term;
            $params[] = $search_term;
            $types .= "ss";
        }
        
        if($min_price !== null) {
            $sql .= " AND price >= ?";
            $params[] = $min_price;
            $types .= "d";
        }
        
        if($max_price !== null) {
            $sql .= " AND price <= ?";
            $params[] = $max_price;
            $types .= "d";
        }
        
        $sql .= " ORDER BY created_at DESC";
        
        $stmt = $this->conn->prepare($sql);
        
        if(!empty($params)) {
            $stmt->bind_param($types, ...$params);
        }
        
        $stmt->execute();
        $result = $stmt->get_result();
        
        $products = [];
        while($row = $result->fetch_assoc()) {
            $products[] = $row;
        }
        
        return $products;
    }
    
    public function getProductById($id) {
        $sql = "SELECT * FROM products WHERE id = ?";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        return $result->fetch_assoc();
    }
    
    public function getCategories() {
        $sql = "SELECT DISTINCT category FROM products WHERE category IS NOT NULL";
        $result = $this->conn->query($sql);
        
        $categories = [];
        while($row = $result->fetch_assoc()) {
            $categories[] = $row['category'];
        }
        
        return $categories;
    }
    
    public function getBrands() {
        $sql = "SELECT DISTINCT brand FROM products WHERE brand IS NOT NULL";
        $result = $this->conn->query($sql);
        
        $brands = [];
        while($row = $result->fetch_assoc()) {
            $brands[] = $row['brand'];
        }
        
        return $brands;
    }
    
    public function addProduct($name, $description, $price, $category, $brand, $image_url, $stock) {
        $sql = "INSERT INTO products (name, description, price, category, brand, image_url, stock, created_at) 
                VALUES (?, ?, ?, ?, ?, ?, ?, NOW())";
        
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("ssdsssi", $name, $description, $price, $category, $brand, $image_url, $stock);
        
        return $stmt->execute();
    }
    
    public function updateProduct($id, $name, $description, $price, $category, $brand, $image_url, $stock) {
        $sql = "UPDATE products SET name = ?, description = ?, price = ?, category = ?, 
                brand = ?, image_url = ?, stock = ?, updated_at = NOW() WHERE id = ?";
        
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("ssdsssii", $name, $description, $price, $category, $brand, $image_url, $stock, $id);
        
        return $stmt->execute();
    }
    
    public function deleteProduct($id) {
        $sql = "DELETE FROM products WHERE id = ?";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("i", $id);
        
        return $stmt->execute();
    }
    
    public function updateStock($id, $quantity) {
        $sql = "UPDATE products SET stock = stock - ? WHERE id = ? AND stock >= ?";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("iii", $quantity, $id, $quantity);
        
        return $stmt->execute();
    }
}
?>