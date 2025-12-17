<?php
session_start();
require_once '../includes/database/db_config.php';
require_once '../includes/products.php';

if(!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$products = new Products($conn);

// Add item to cart
if(isset($_GET['add'])) {
    $product_id = intval($_GET['add']);
    
    // Check if item already in cart
    $check_sql = "SELECT id, quantity FROM cart WHERE user_id = ? AND product_id = ?";
    $check_stmt = $conn->prepare($check_sql);
    $check_stmt->bind_param("ii", $user_id, $product_id);
    $check_stmt->execute();
    $check_result = $check_stmt->get_result();
    
    if($check_result->num_rows > 0) {
        // Update quantity
        $cart_item = $check_result->fetch_assoc();
        $new_quantity = $cart_item['quantity'] + 1;
        $update_sql = "UPDATE cart SET quantity = ? WHERE id = ?";
        $update_stmt = $conn->prepare($update_sql);
        $update_stmt->bind_param("ii", $new_quantity, $cart_item['id']);
        $update_stmt->execute();
    } else {
        // Add new item
        $insert_sql = "INSERT INTO cart (user_id, product_id, quantity) VALUES (?, ?, 1)";
        $insert_stmt = $conn->prepare($insert_sql);
        $insert_stmt->bind_param("ii", $user_id, $product_id);
        $insert_stmt->execute();
    }
    
    header('Location: cart.php');
    exit();
}

// Update cart item
if(isset($_POST['update_cart'])) {
    foreach($_POST['quantities'] as $cart_id => $quantity) {
        if($quantity > 0) {
            $update_sql = "UPDATE cart SET quantity = ? WHERE id = ? AND user_id = ?";
            $update_stmt = $conn->prepare($update_sql);
            $update_stmt->bind_param("iii", $quantity, $cart_id, $user_id);
            $update_stmt->execute();
        } else {
            // Remove item if quantity is 0
            $delete_sql = "DELETE FROM cart WHERE id = ? AND user_id = ?";
            $delete_stmt = $conn->prepare($delete_sql);
            $delete_stmt->bind_param("ii", $cart_id, $user_id);
            $delete_stmt->execute();
        }
    }
    
    header('Location: cart.php');
    exit();
}

// Remove item from cart
if(isset($_GET['remove'])) {
    $cart_id = intval($_GET['remove']);
    $delete_sql = "DELETE FROM cart WHERE id = ? AND user_id = ?";
    $delete_stmt = $conn->prepare($delete_sql);
    $delete_stmt->bind_param("ii", $cart_id, $user_id);
    $delete_stmt->execute();
    
    header('Location: cart.php');
    exit();
}

// Get cart items with product details
$cart_sql = "SELECT c.*, p.name, p.price, p.image_url, p.stock 
             FROM cart c 
             JOIN products p ON c.product_id = p.id 
             WHERE c.user_id = ?";
$cart_stmt = $conn->prepare($cart_sql);
$cart_stmt->bind_param("i", $user_id);
$cart_stmt->execute();
$cart_items = $cart_stmt->get_result();

// Calculate totals
$subtotal = 0;
$tax_rate = 0.08; // 8% tax
$shipping = 9.99;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Shopping Cart - PhoneStore</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .cart-container {
            padding: 80px 0 50px;
            background: #f8f9fa;
            min-height: 100vh;
        }
        
        .cart-header {
            background: white;
            border-radius: 15px;
            padding: 30px;
            margin-bottom: 30px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
        }
        
        .cart-item {
            background: white;
            border-radius: 15px;
            padding: 25px;
            margin-bottom: 20px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
        }
        
        .cart-summary {
            background: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
            position: sticky;
            top: 100px;
        }
        
        .cart-item-img {
            width: 100px;
            height: 100px;
            object-fit: contain;
            background: #f8f9fa;
            border-radius: 10px;
            padding: 10px;
        }
        
        .quantity-control {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .quantity-btn {
            width: 35px;
            height: 35px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            border: 1px solid #dee2e6;
            background: white;
        }
        
        .quantity-input {
            width: 60px;
            text-align: center;
            border: 1px solid #dee2e6;
            border-radius: 5px;
            padding: 5px;
        }
        
        .remove-btn {
            color: #dc3545;
            cursor: pointer;
            transition: color 0.3s;
        }
        
        .remove-btn:hover {
            color: #bb2d3b;
        }
        
        .summary-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 10px;
            padding-bottom: 10px;
            border-bottom: 1px solid #eee;
        }
        
        .summary-total {
            font-size: 1.25rem;
            font-weight: bold;
            color: #4361ee;
            border-bottom: none;
            margin-top: 10px;
        }
        
        .empty-cart {
            text-align: center;
            padding: 80px 20px;
        }
        
        .empty-cart-icon {
            font-size: 4rem;
            color: #dee2e6;
            margin-bottom: 20px;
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
                <a href="products.php" class="btn btn-outline-primary me-2">
                    <i class="fas fa-store"></i> Continue Shopping
                </a>
                <a href="profile.php" class="btn btn-outline-primary">
                    <i class="fas fa-user"></i>
                </a>
            </div>
        </div>
    </nav>

    <div class="cart-container">
        <div class="container">
            <div class="row">
                <div class="col-lg-8">
                    <div class="cart-header">
                        <h2 class="mb-0">Shopping Cart</h2>
                        <p class="text-muted mb-0">Review your items before checkout</p>
                    </div>
                    
                    <?php if($cart_items->num_rows == 0): ?>
                        <div class="empty-cart">
                            <div class="empty-cart-icon">
                                <i class="fas fa-shopping-cart"></i>
                            </div>
                            <h3>Your cart is empty</h3>
                            <p class="text-muted mb-4">Add some products to your cart</p>
                            <a href="products.php" class="btn btn-primary btn-lg">
                                <i class="fas fa-store me-2"></i>Browse Products
                            </a>
                        </div>
                    <?php else: ?>
                        <form method="POST" action="">
                            <?php 
                            $cart_total = 0;
                            while($item = $cart_items->fetch_assoc()): 
                                $item_total = $item['price'] * $item['quantity'];
                                $cart_total += $item_total;
                            ?>
                            <div class="cart-item">
                                <div class="row align-items-center">
                                    <div class="col-md-2">
                                        <img src="<?php echo htmlspecialchars($item['image_url']); ?>" 
                                             alt="<?php echo htmlspecialchars($item['name']); ?>" 
                                             class="cart-item-img">
                                    </div>
                                    <div class="col-md-4">
                                        <h5 class="mb-2"><?php echo htmlspecialchars($item['name']); ?></h5>
                                        <p class="text-muted mb-0">Stock: <?php echo $item['stock']; ?> available</p>
                                    </div>
                                    <div class="col-md-3">
                                        <div class="quantity-control">
                                            <button type="button" class="quantity-btn minus-btn" 
                                                    data-cart-id="<?php echo $item['id']; ?>">
                                                <i class="fas fa-minus"></i>
                                            </button>
                                            <input type="number" name="quantities[<?php echo $item['id']; ?>]" 
                                                   class="quantity-input" value="<?php echo $item['quantity']; ?>" 
                                                   min="1" max="<?php echo $item['stock']; ?>">
                                            <button type="button" class="quantity-btn plus-btn" 
                                                    data-cart-id="<?php echo $item['id']; ?>">
                                                <i class="fas fa-plus"></i>
                                            </button>
                                        </div>
                                    </div>
                                    <div class="col-md-2 text-end">
                                        <h5 class="mb-0">$<?php echo number_format($item_total, 2); ?></h5>
                                        <small class="text-muted">$<?php echo number_format($item['price'], 2); ?> each</small>
                                    </div>
                                    <div class="col-md-1 text-end">
                                        <a href="cart.php?remove=<?php echo $item['id']; ?>" 
                                           class="remove-btn" title="Remove item">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                    </div>
                                </div>
                            </div>
                            <?php endwhile; ?>
                            
                            <div class="d-flex justify-content-between mt-4">
                                <a href="products.php" class="btn btn-outline-primary">
                                    <i class="fas fa-arrow-left me-2"></i>Continue Shopping
                                </a>
                                <div>
                                    <button type="submit" name="update_cart" class="btn btn-outline-secondary me-2">
                                        <i class="fas fa-sync-alt me-2"></i>Update Cart
                                    </button>
                                    <a href="checkout.php" class="btn btn-primary">
                                        Proceed to Checkout <i class="fas fa-arrow-right ms-2"></i>
                                    </a>
                                </div>
                            </div>
                        </form>
                    <?php endif; ?>
                </div>
                
                <?php if($cart_items->num_rows > 0): ?>
                <div class="col-lg-4">
                    <div class="cart-summary">
                        <h4 class="mb-4">Order Summary</h4>
                        
                        <div class="summary-row">
                            <span>Subtotal</span>
                            <span>$<?php echo number_format($cart_total, 2); ?></span>
                        </div>
                        
                        <div class="summary-row">
                            <span>Shipping</span>
                            <span>$<?php echo number_format($shipping, 2); ?></span>
                        </div>
                        
                        <div class="summary-row">
                            <span>Tax (4%)</span>
                            <span>$<?php echo number_format($cart_total * $tax_rate, 2); ?></span>
                        </div>
                        
                        <div class="summary-row summary-total">
                            <span>Total</span>
                            <span>$<?php echo number_format($cart_total + $shipping + ($cart_total * $tax_rate), 2); ?></span>
                        </div>
                        
                        <div class="mt-4">
                            <div class="form-check mb-3">
                                <input class="form-check-input" type="checkbox" id="termsCheck" checked>
                                <label class="form-check-label" for="termsCheck">
                                    I agree to the terms and conditions
                                </label>
                            </div>
                            
                            <a href="checkout.php" class="btn btn-primary w-100 btn-lg">
                                <i class="fas fa-lock me-2"></i>Secure Checkout
                            </a>
                            
                            <div class="text-center mt-3">
                                <img src="https://img.icons8.com/color/48/000000/visa.png" alt="Visa" class="me-2">
                                <img src="https://img.icons8.com/color/48/000000/mastercard.png" alt="Mastercard" class="me-2">
                                <img src="https://img.icons8.com/color/48/000000/paypal.png" alt="PayPal">
                            </div>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Quantity control buttons
        document.querySelectorAll('.minus-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                const cartId = this.dataset.cartId;
                const input = document.querySelector(`input[name="quantities[${cartId}]"]`);
                if(input.value > 1) {
                    input.value = parseInt(input.value) - 1;
                }
            });
        });
        
        document.querySelectorAll('.plus-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                const cartId = this.dataset.cartId;
                const input = document.querySelector(`input[name="quantities[${cartId}]"]`);
                const max = parseInt(input.max);
                if(input.value < max) {
                    input.value = parseInt(input.value) + 1;
                }
            });
        });
        
        // Validate quantity inputs
        document.querySelectorAll('.quantity-input').forEach(input => {
            input.addEventListener('change', function() {
                const max = parseInt(this.max);
                const min = parseInt(this.min);
                let value = parseInt(this.value);
                
                if(isNaN(value) || value < min) {
                    this.value = min;
                } else if(value > max) {
                    this.value = max;
                }
            });
        });
    </script>
</body>
</html>