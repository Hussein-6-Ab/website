<?php
// Remove duplicate session_start() from here
// Let it be called only when needed
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
require_once 'includes/database/db_config.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PhoneStore - Premium Mobile Phones</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="../styles/main.css">
    <style>
        :root {
            --primary: #4361ee;
            --secondary: #3a0ca3;
            --accent: #f72585;
            --light: #f8f9fa;
            --dark: #212529;
        }
        
        <link rel="stylesheet" href="assets/css/style.css">
        .hero-section {
            background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
            color: white;
            padding: 100px 0;
        }
        
        .product-card {
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            border: none;
            border-radius: 15px;
            overflow: hidden;
        }
        
        .product-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }
        
        .product-img {
            height: 200px;
            object-fit: contain;
            padding: 20px;
            background: #f8f9fa;
        }
        
        .price-tag {
            color: var(--accent);
            font-weight: bold;
            font-size: 1.2rem;
        }
        
        .btn-primary {
            background-color: var(--primary);
            border: none;
            padding: 10px 25px;
            border-radius: 8px;
        }
        
        .btn-primary:hover {
            background-color: var(--secondary);
        }
        
        .navbar {
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            background: white !important;
        }
        
        .brand-name {
            color: var(--primary);
            font-weight: bold;
            font-size: 1.5rem;
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-light fixed-top">
        <div class="container">
            <a class="navbar-brand brand-name" href="index.php">
                <i class="fas fa-mobile-alt me-2"></i>PhoneStore
            </a>
            
            <div class="d-flex align-items-center">
                <?php if(isset($_SESSION['user_id'])): ?>
                    <a href="pages/cart.php" class="btn btn-outline-primary me-2">
                        <i class="fas fa-shopping-cart"></i>
                        <span class="badge bg-danger">0</span>
                    </a>
                    <div class="dropdown">
                        <button class="btn btn-outline-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown">
                            <i class="fas fa-user"></i> Profile
                        </button>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item" href="pages/profile.php">My Profile</a></li>
                            <li><a class="dropdown-item" href="pages/logout.php">Logout</a></li>
                        </ul>
                    </div>
                <?php else: ?>
                    <a href="pages/login.php" class="btn btn-outline-primary me-2">Login</a>
                    <a href="pages/register.php" class="btn btn-primary">Register</a>
                <?php endif; ?>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <section class="hero-section text-center mt-5">
        <div class="container">
            <h1 class="display-4 fw-bold mb-4">Your Trusted Online Phone Store</h1>
            <p class="lead mb-4">Buying a phone has never been easier. Just choose your phone, place your order, and we handle the rest</p>
            <a href="pages/products.php" class="btn btn-light btn-lg">Shop Now</a>
        </div>
    </section>

    <!-- Featured Products -->
    <section class="py-5">
        <div class="container">
            <h2 class="text-center mb-5">Featured Products</h2>
            <div class="row">
                <?php
                $sql = "SELECT * FROM products ORDER BY created_at DESC LIMIT 4";
                $result = $conn->query($sql);
                
                if($result->num_rows > 0):
                    while($row = $result->fetch_assoc()):
                ?>
                <div class="col-md-3 mb-4">
                    <div class="card product-card h-100">
                        <img src="<?php echo htmlspecialchars($row['image_url']); ?>" class="card-img-top product-img" alt="<?php echo htmlspecialchars($row['name']); ?>">
                        <div class="card-body d-flex flex-column">
                            <h5 class="card-title"><?php echo htmlspecialchars($row['name']); ?></h5>
                            <p class="card-text text-muted"><?php echo substr(htmlspecialchars($row['description']), 0, 50); ?>...</p>
                            <div class="price-tag mt-auto">$<?php echo number_format($row['price'], 2); ?></div>
                            <div class="mt-3">
                                <a href="pages/products.php?product=<?php echo $row['id']; ?>" class="btn btn-primary w-100">View Details</a>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endwhile; endif; ?>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="bg-dark text-white py-4 mt-5">
        <div class="container">
            <div class="row">
                <div class="col-md-4">
                    <h5>PhoneStore</h5>
                    <p>Your trusted destination for premium mobile phones and accessories.</p>
                </div>
                <div class="col-md-4">
                    <h5>Quick Links</h5>
                    <ul class="list-unstyled">
                        <li><a href="pages/products.php" class="text-white">Products</a></li>
                        <li><a href="pages/contact.php" class="text-white">Contact Us</a></li>
                    </ul>
                </div>
                <div class="col-md-4">
                    <h5>Contact</h5>
                    <p><i class="fas fa-envelope me-2"></i> support@phonestore.com</p>
                    <p><i class="fas fa-phone me-2"></i> +256 788571971</p>
                </div>
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Update cart badge
        fetch('includes/get_cart_count.php')
            .then(response => response.json())
            .then(data => {
                if(data.count > 0) {
                    document.querySelector('.badge').textContent = data.count;
                }
            });
    </script>
</body>
</html>