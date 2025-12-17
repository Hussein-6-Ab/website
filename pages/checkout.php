<?php
session_start();
require_once '../includes/database/db_config.php';
require_once '../includes/auth.php';

if(!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$auth = new Auth($conn);
$user = $auth->getUser($_SESSION['user_id']);

// Get cart items
$user_id = $_SESSION['user_id'];
$cart_sql = "SELECT c.*, p.name, p.price, p.stock 
             FROM cart c 
             JOIN products p ON c.product_id = p.id 
             WHERE c.user_id = ?";
$cart_stmt = $conn->prepare($cart_sql);
$cart_stmt->bind_param("i", $user_id);
$cart_stmt->execute();
$cart_items = $cart_stmt->get_result();

if($cart_items->num_rows == 0) {
    header('Location: cart.php');
    exit();
}

// Calculate totals
$subtotal = 0;
$tax_rate = 0.04;
$shipping = 9.99;

while($item = $cart_items->fetch_assoc()) {
    $subtotal += $item['price'] * $item['quantity'];
}
$tax = $subtotal * $tax_rate;
$total = $subtotal + $shipping + $tax;

// Reset pointer for later use
$cart_items->data_seek(0);

$error = '';
$success = '';

// Process checkout
if($_SERVER['REQUEST_METHOD'] === 'POST') {
    $shipping_address = trim($_POST['shipping_address']);
    $payment_method = $_POST['payment_method'];
    $card_number = trim($_POST['card_number'] ?? '');
    $card_expiry = trim($_POST['card_expiry'] ?? '');
    $card_cvv = trim($_POST['card_cvv'] ?? '');
    
    if(empty($shipping_address)) {
        $error = 'Shipping address is required';
    } else {
        // Start transaction
        $conn->begin_transaction();
        
        try {
            // Create order
            $order_sql = "INSERT INTO orders (user_id, total_amount, shipping_address, payment_method, payment_status) 
                         VALUES (?, ?, ?, ?, 'completed')";
            $order_stmt = $conn->prepare($order_sql);
            $order_stmt->bind_param("idss", $user_id, $total, $shipping_address, $payment_method);
            $order_stmt->execute();
            $order_id = $conn->insert_id;
            
            // Add order items and update stock
            while($item = $cart_items->fetch_assoc()) {
                // Add to order items
                $item_sql = "INSERT INTO order_items (order_id, product_id, quantity, price) 
                            VALUES (?, ?, ?, ?)";
                $item_stmt = $conn->prepare($item_sql);
                $item_stmt->bind_param("iiid", $order_id, $item['product_id'], $item['quantity'], $item['price']);
                $item_stmt->execute();
                
                // Update product stock
                $update_sql = "UPDATE products SET stock = stock - ? WHERE id = ? AND stock >= ?";
                $update_stmt = $conn->prepare($update_sql);
                $update_stmt->bind_param("iii", $item['quantity'], $item['product_id'], $item['quantity']);
                $update_stmt->execute();
            }
            
            // Clear cart
            $clear_cart_sql = "DELETE FROM cart WHERE user_id = ?";
            $clear_stmt = $conn->prepare($clear_cart_sql);
            $clear_stmt->bind_param("i", $user_id);
            $clear_stmt->execute();
            
            $conn->commit();
            $success = 'Order placed successfully! Order ID: #' . str_pad($order_id, 6, '0', STR_PAD_LEFT);
            
        } catch(Exception $e) {
            $conn->rollback();
            $error = 'Checkout failed: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout - PhoneStore</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .checkout-container {
            padding: 80px 0 50px;
            background: #f8f9fa;
            min-height: 100vh;
        }
        
        .checkout-card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
            padding: 30px;
            margin-bottom: 30px;
        }
        
        .order-summary {
            background: white;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
            padding: 25px;
            position: sticky;
            top: 100px;
        }
        
        .section-title {
            font-size: 1.25rem;
            font-weight: 600;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid #f0f0f0;
        }
        
        .payment-method {
            border: 2px solid #dee2e6;
            border-radius: 10px;
            padding: 15px;
            margin-bottom: 15px;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .payment-method:hover {
            border-color: #4361ee;
            background: #f8f9ff;
        }
        
        .payment-method.selected {
            border-color: #4361ee;
            background: #f8f9ff;
        }
        
        .payment-icon {
            font-size: 1.5rem;
            margin-right: 10px;
        }
        
        .order-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px 0;
            border-bottom: 1px solid #eee;
        }
        
        .order-item:last-child {
            border-bottom: none;
        }
        
        .item-details {
            flex: 1;
        }
        
        .item-name {
            font-weight: 500;
            margin-bottom: 5px;
        }
        
        .item-price {
            color: #4361ee;
            font-weight: 600;
        }
        
        .item-quantity {
            color: #666;
        }
        
        .total-row {
            display: flex;
            justify-content: space-between;
            font-size: 1.1rem;
            font-weight: 600;
            margin-top: 10px;
            padding-top: 10px;
            border-top: 2px solid #eee;
        }
        
        .secure-badge {
            background: #20c997;
            color: white;
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 0.875rem;
            display: inline-flex;
            align-items: center;
            gap: 5px;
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
            <span class="secure-badge">
                <i class="fas fa-lock"></i> Secure Checkout
            </span>
        </div>
    </nav>

    <div class="checkout-container">
        <div class="container">
            <?php if($success): ?>
                <div class="alert alert-success text-center">
                    <h4><i class="fas fa-check-circle me-2"></i>Order Successful!</h4>
                    <p class="mb-3"><?php echo $success; ?></p>
                    <div class="d-flex justify-content-center gap-3">
                        <a href="profile.php" class="btn btn-primary">View Orders</a>
                        <a href="products.php" class="btn btn-outline-primary">Continue Shopping</a>
                    </div>
                </div>
            <?php else: ?>
                <form method="POST" action="">
                    <div class="row">
                        <!-- Left Column: Forms -->
                        <div class="col-lg-8">
                            <?php if($error): ?>
                                <div class="alert alert-danger"><?php echo $error; ?></div>
                            <?php endif; ?>
                            
                            <!-- Shipping Information -->
                            <div class="checkout-card">
                                <h4 class="section-title">Shipping Information</h4>
                                
                                <div class="mb-3">
                                    <label class="form-label">Full Name</label>
                                    <input type="text" class="form-control" 
                                           value="<?php echo htmlspecialchars($user['username']); ?>" disabled>
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label">Email Address</label>
                                    <input type="email" class="form-control" 
                                           value="<?php echo htmlspecialchars($user['email']); ?>" disabled>
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label">Phone Number</label>
                                    <input type="tel" class="form-control" 
                                           value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>" disabled>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="shipping_address" class="form-label">Shipping Address *</label>
                                    <textarea class="form-control" id="shipping_address" name="shipping_address" 
                                              rows="3" required placeholder="Enter complete shipping address"><?php 
                                        echo htmlspecialchars($user['address'] ?? '');
                                    ?></textarea>
                                </div>
                            </div>
                            
                            <!-- Payment Method -->
                            <div class="checkout-card">
                                <h4 class="section-title">Payment Method</h4>
                                
                                <div class="mb-4">
                                    <div class="payment-method" onclick="selectPayment('credit_card')" id="credit_card_payment">
                                        <div class="form-check">
                                            <input class="form-check-input" type="radio" name="payment_method" 
                                                   id="credit_card" value="credit_card" checked>
                                            <label class="form-check-label d-flex align-items-center" for="credit_card">
                                                <i class="fas fa-credit-card payment-icon text-primary"></i>
                                                <div>
                                                    <div class="fw-bold">Credit/Debit Card</div>
                                                    <small class="text-muted">Pay with your credit or debit card</small>
                                                </div>
                                            </label>
                                        </div>
                                        
                                        <div id="credit_card_details" class="mt-3">
                                            <div class="row">
                                                <div class="col-md-6 mb-3">
                                                    <label for="card_number" class="form-label">Card Number</label>
                                                    <input type="text" class="form-control" id="card_number" 
                                                           name="card_number" placeholder="1234 5678 9012 3456">
                                                </div>
                                                <div class="col-md-3 mb-3">
                                                    <label for="card_expiry" class="form-label">Expiry</label>
                                                    <input type="text" class="form-control" id="card_expiry" 
                                                           name="card_expiry" placeholder="MM/YY">
                                                </div>
                                                <div class="col-md-3 mb-3">
                                                    <label for="card_cvv" class="form-label">CVV</label>
                                                    <input type="text" class="form-control" id="card_cvv" 
                                                           name="card_cvv" placeholder="123">
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="payment-method" onclick="selectPayment('paypal')" id="paypal_payment">
                                        <div class="form-check">
                                            <input class="form-check-input" type="radio" name="payment_method" 
                                                   id="paypal" value="paypal">
                                            <label class="form-check-label d-flex align-items-center" for="paypal">
                                                <i class="fab fa-paypal payment-icon text-primary"></i>
                                                <div>
                                                    <div class="fw-bold">PayPal</div>
                                                    <small class="text-muted">Pay securely with your PayPal account</small>
                                                </div>
                                            </label>
                                        </div>
                                    </div>
                                    
                                    <div class="payment-method" onclick="selectPayment('cod')" id="cod_payment">
                                        <div class="form-check">
                                            <input class="form-check-input" type="radio" name="payment_method" 
                                                   id="cod" value="cod">
                                            <label class="form-check-label d-flex align-items-center" for="cod">
                                                <i class="fas fa-money-bill-wave payment-icon text-success"></i>
                                                <div>
                                                    <div class="fw-bold">Cash on Delivery</div>
                                                    <small class="text-muted">Pay when you receive your order</small>
                                                </div>
                                            </label>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Right Column: Order Summary -->
                        <div class="col-lg-4">
                            <div class="order-summary">
                                <h4 class="section-title">Order Summary</h4>
                                
                                <?php while($item = $cart_items->fetch_assoc()): ?>
                                <div class="order-item">
                                    <div class="item-details">
                                        <div class="item-name"><?php echo htmlspecialchars($item['name']); ?></div>
                                        <div class="item-quantity">Quantity: <?php echo $item['quantity']; ?></div>
                                    </div>
                                    <div class="item-price">
                                        $<?php echo number_format($item['price'] * $item['quantity'], 2); ?>
                                    </div>
                                </div>
                                <?php endwhile; ?>
                                
                                <div class="mt-4">
                                    <div class="d-flex justify-content-between mb-2">
                                        <span>Subtotal</span>
                                        <span>$<?php echo number_format($subtotal, 2); ?></span>
                                    </div>
                                    <div class="d-flex justify-content-between mb-2">
                                        <span>Shipping</span>
                                        <span>$<?php echo number_format($shipping, 2); ?></span>
                                    </div>
                                    <div class="d-flex justify-content-between mb-2">
                                        <span>Tax (4%)</span>
                                        <span>$<?php echo number_format($tax, 2); ?></span>
                                    </div>
                                    <div class="total-row">
                                        <span>Total</span>
                                        <span class="text-primary">$<?php echo number_format($total, 2); ?></span>
                                    </div>
                                </div>
                                
                                <div class="mt-4">
                                    <div class="form-check mb-4">
                                        <input class="form-check-input" type="checkbox" id="agreeTerms" required checked>
                                        <label class="form-check-label" for="agreeTerms">
                                            I agree to the <a href="#" class="text-primary">terms and conditions</a>
                                        </label>
                                    </div>
                                    
                                    <button type="submit" class="btn btn-primary w-100 btn-lg">
                                        <i class="fas fa-shopping-bag me-2"></i>Place Order
                                    </button>
                                    
                                    <div class="text-center mt-3">
                                        <small class="text-muted">
                                            <i class="fas fa-lock me-1"></i>Your payment is secure and encrypted
                                        </small>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="checkout-card mt-4">
                                <h6>Need Help?</h6>
                                <p class="text-muted mb-2">
                                    <i class="fas fa-phone me-2"></i>+1 (555) 123-4567
                                </p>
                                <p class="text-muted mb-0">
                                    <i class="fas fa-envelope me-2"></i>support@phonestore.com
                                </p>
                            </div>
                        </div>
                    </div>
                </form>
            <?php endif; ?>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Payment method selection
        function selectPayment(method) {
            document.querySelectorAll('.payment-method').forEach(el => {
                el.classList.remove('selected');
            });
            document.getElementById(method + '_payment').classList.add('selected');
            document.getElementById(method).checked = true;
            
            // Show/hide credit card details
            const cardDetails = document.getElementById('credit_card_details');
            if(method === 'credit_card') {
                cardDetails.style.display = 'block';
            } else {
                cardDetails.style.display = 'none';
            }
        }
        
        // Initialize
        document.addEventListener('DOMContentLoaded', function() {
            selectPayment('credit_card');
            
            // Format card inputs
            document.getElementById('card_number').addEventListener('input', function(e) {
                let value = e.target.value.replace(/\D/g, '');
                value = value.replace(/(\d{4})(?=\d)/g, '$1 ');
                e.target.value = value.substring(0, 19);
            });
            
            document.getElementById('card_expiry').addEventListener('input', function(e) {
                let value = e.target.value.replace(/\D/g, '');
                if(value.length >= 2) {
                    value = value.substring(0, 2) + '/' + value.substring(2, 4);
                }
                e.target.value = value.substring(0, 5);
            });
            
            document.getElementById('card_cvv').addEventListener('input', function(e) {
                e.target.value = e.target.value.replace(/\D/g, '').substring(0, 4);
            });
        });
    </script>
</body>
</html>