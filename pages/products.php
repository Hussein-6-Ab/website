<?php
session_start();
require_once '../includes/database/db_config.php';
require_once '../includes/products.php';

$products = new Products($conn);

// Get filter parameters
$category = $_GET['category'] ?? null;
$brand = $_GET['brand'] ?? null;
$search = $_GET['search'] ?? null;
$min_price = $_GET['min_price'] ?? null;
$max_price = $_GET['max_price'] ?? null;

// Get all products with filters
$all_products = $products->getAllProducts($category, $brand, $search, $min_price, $max_price);

// Get categories and brands for filters
$categories = $products->getCategories();
$brands = $products->getBrands();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Products - PhoneStore</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .products-container {
            padding: 80px 0 50px;
            background: #f8f9fa;
            min-height: 100vh;
        }
        
        .filter-card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
            padding: 25px;
            margin-bottom: 30px;
            position: sticky;
            top: 100px;
        }
        
        .product-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 25px;
        }
        
        .product-item {
            background: white;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
            transition: all 0.3s ease;
        }
        
        .product-item:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(0,0,0,0.15);
        }
        
        .product-img-container {
            height: 220px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #f8f9fa;
            padding: 20px;
        }
        
        .product-img {
            max-height: 100%;
            max-width: 100%;
            object-fit: contain;
        }
        
        .product-info {
            padding: 20px;
        }
        
        .product-title {
            font-size: 1.1rem;
            font-weight: 600;
            margin-bottom: 10px;
            color: #333;
        }
        
        .product-description {
            color: #666;
            font-size: 0.9rem;
            margin-bottom: 15px;
            height: 40px;
            overflow: hidden;
        }
        
        .product-price {
            font-size: 1.25rem;
            font-weight: bold;
            color: #4361ee;
            margin-bottom: 15px;
        }
        
        .badge-stock {
            position: absolute;
            top: 15px;
            right: 15px;
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 0.75rem;
        }
        
        .price-slider {
            width: 100%;
        }
        
        .price-values {
            display: flex;
            justify-content: space-between;
            margin-top: 10px;
        }
        
        .sort-dropdown {
            cursor: pointer;
        }
        
        .pagination .page-link {
            color: #4361ee;
        }
        
        .pagination .page-item.active .page-link {
            background-color: #4361ee;
            border-color: #4361ee;
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-light bg-white fixed-top shadow-sm">
        <div class="container">
            <a class="navbar-brand fw-bold text-primary" href="../index.php">
                <i class="fas fa-mobile-alt me-2"></i>PhoneStore
            </a>
            <div class="d-flex align-items-center">
                <form class="d-flex me-3" method="GET" action="">
                    <input class="form-control me-2" type="search" name="search" placeholder="Search products..." 
                           value="<?php echo htmlspecialchars($search ?? ''); ?>">
                    <button class="btn btn-outline-primary" type="submit">
                        <i class="fas fa-search"></i>
                    </button>
                </form>
                <?php if(isset($_SESSION['user_id'])): ?>
                    <a href="cart.php" class="btn btn-outline-primary me-2">
                        <i class="fas fa-shopping-cart"></i>
                    </a>
                    <a href="profile.php" class="btn btn-outline-primary">
                        <i class="fas fa-user"></i>
                    </a>
                <?php else: ?>
                    <a href="login.php" class="btn btn-outline-primary me-2">Login</a>
                    <a href="register.php" class="btn btn-primary">Register</a>
                <?php endif; ?>
            </div>
        </div>
    </nav>

    <div class="products-container">
        <div class="container">
            <div class="row">
                <!-- Filters Sidebar -->
                <div class="col-lg-3">
                    <div class="filter-card">
                        <h5 class="mb-4">Filters</h5>
                        
                        <!-- Price Range -->
                        <div class="mb-4">
                            <h6 class="mb-3">Price Range</h6>
                            <input type="range" class="price-slider" min="0" max="2000" value="2000" id="priceRange">
                            <div class="price-values">
                                <span>$0</span>
                                <span>$2000</span>
                            </div>
                        </div>
                        
                        <!-- Categories -->
                        <div class="mb-4">
                            <h6 class="mb-3">Categories</h6>
                            <div class="form-check mb-2">
                                <input class="form-check-input" type="radio" name="category" id="allCategories" 
                                       value="" <?php echo empty($category) ? 'checked' : ''; ?> 
                                       onchange="this.form.submit()">
                                <label class="form-check-label" for="allCategories">
                                    All Categories
                                </label>
                            </div>
                            <?php foreach($categories as $cat): ?>
                            <div class="form-check mb-2">
                                <input class="form-check-input" type="radio" name="category" 
                                       id="cat_<?php echo $cat; ?>" value="<?php echo $cat; ?>"
                                       <?php echo $category == $cat ? 'checked' : ''; ?>
                                       onchange="this.form.submit()">
                                <label class="form-check-label" for="cat_<?php echo $cat; ?>">
                                    <?php echo $cat; ?>
                                </label>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        
                        <!-- Brands -->
                        <div class="mb-4">
                            <h6 class="mb-3">Brands</h6>
                            <div class="form-check mb-2">
                                <input class="form-check-input" type="radio" name="brand" id="allBrands" 
                                       value="" <?php echo empty($brand) ? 'checked' : ''; ?>
                                       onchange="this.form.submit()">
                                <label class="form-check-label" for="allBrands">
                                    All Brands
                                </label>
                            </div>
                            <?php foreach($brands as $br): ?>
                            <div class="form-check mb-2">
                                <input class="form-check-input" type="radio" name="brand" 
                                       id="brand_<?php echo $br; ?>" value="<?php echo $br; ?>"
                                       <?php echo $brand == $br ? 'checked' : ''; ?>
                                       onchange="this.form.submit()">
                                <label class="form-check-label" for="brand_<?php echo $br; ?>">
                                    <?php echo $br; ?>
                                </label>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        
                        <!-- Clear Filters -->
                        <a href="products.php" class="btn btn-outline-secondary w-100">
                            <i class="fas fa-times me-2"></i>Clear Filters
                        </a>
                    </div>
                </div>
                
                <!-- Products Grid -->
                <div class="col-lg-9">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h4>Mobile Phones</h4>
                        <div class="dropdown">
                            <button class="btn btn-outline-secondary dropdown-toggle" type="button" 
                                    data-bs-toggle="dropdown">
                                Sort by: Price
                            </button>
                            <ul class="dropdown-menu">
                                <li><a class="dropdown-item" href="#">Price: Low to High</a></li>
                                <li><a class="dropdown-item" href="#">Price: High to Low</a></li>
                                <li><a class="dropdown-item" href="#">Newest First</a></li>
                            </ul>
                        </div>
                    </div>
                    
                    <?php if(empty($all_products)): ?>
                        <div class="text-center py-5">
                            <i class="fas fa-search fa-3x text-muted mb-3"></i>
                            <h4>No products found</h4>
                            <p class="text-muted">Try adjusting your search or filter criteria</p>
                            <a href="products.php" class="btn btn-primary">Clear Filters</a>
                        </div>
                    <?php else: ?>
                        <div class="product-grid">
                            <?php foreach($all_products as $product): ?>
                            <div class="product-item">
                                <div class="product-img-container">
                                    <img src="<?php echo htmlspecialchars($product['image_url']); ?>" 
                                         alt="<?php echo htmlspecialchars($product['name']); ?>" 
                                         class="product-img">
                                    <span class="badge-stock 
                                        <?php echo $product['stock'] > 0 ? 'bg-success' : 'bg-danger'; ?>">
                                        <?php echo $product['stock'] > 0 ? 'In Stock' : 'Out of Stock'; ?>
                                    </span>
                                </div>
                                <div class="product-info">
                                    <h5 class="product-title"><?php echo htmlspecialchars($product['name']); ?></h5>
                                    <p class="product-description">
                                        <?php echo substr(htmlspecialchars($product['description']), 0, 100); ?>...
                                    </p>
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div class="product-price">
                                            $<?php echo number_format($product['price'], 2); ?>
                                        </div>
                                        <div>
                                            <a href="#" class="btn btn-sm btn-outline-primary me-2">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                            <?php if($product['stock'] > 0): ?>
                                            <a href="cart.php?add=<?php echo $product['id']; ?>" 
                                               class="btn btn-sm btn-primary">
                                                <i class="fas fa-cart-plus"></i>
                                            </a>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        
                        <!-- Pagination -->
                        <nav aria-label="Page navigation" class="mt-5">
                            <ul class="pagination justify-content-center">
                                <li class="page-item disabled">
                                    <a class="page-link" href="#" tabindex="-1">Previous</a>
                                </li>
                                <li class="page-item active"><a class="page-link" href="#">1</a></li>
                                <li class="page-item"><a class="page-link" href="#">2</a></li>
                                <li class="page-item"><a class="page-link" href="#">3</a></li>
                                <li class="page-item">
                                    <a class="page-link" href="#">Next</a>
                                </li>
                            </ul>
                        </nav>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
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
                        <li><a href="products.php" class="text-white">Products</a></li>
                        <li><a href="contact.php" class="text-white">Contact Us</a></li>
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
        // Price range filter
        const priceRange = document.getElementById('priceRange');
        const priceValues = document.querySelector('.price-values');
        
        priceRange.addEventListener('input', function() {
            priceValues.children[1].textContent = '$' + this.value;
        });
        
        // Form submission for filters
        document.querySelectorAll('input[name="category"], input[name="brand"]').forEach(input => {
            input.addEventListener('change', function() {
                this.closest('form').submit();
            });
        });
    </script>
</body>
</html>