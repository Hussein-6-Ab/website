<?php
session_start();
require_once '../includes/auth.php';
require_once '../includes/database/db_config.php';

$auth = new Auth($conn);

if(!$auth->isLoggedIn() || !$auth->isAdmin()) {
    header('Location: ../pages/login.php');
    exit();
}

$message = '';
$error = '';

// Handle order actions
if($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $order_id = intval($_POST['order_id']);
    
    if($action === 'update_status') {
        $status = $_POST['status'];
        
        $sql = "UPDATE orders SET status = ? WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("si", $status, $order_id);
        
        if($stmt->execute()) {
            $message = 'Order status updated successfully';
        } else {
            $error = 'Failed to update order status';
        }
    } elseif($action === 'delete') {
        $sql = "DELETE FROM orders WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $order_id);
        
        if($stmt->execute()) {
            $message = 'Order deleted successfully';
        } else {
            $error = 'Failed to delete order';
        }
    }
}

// Get all orders with user details
$orders_sql = "SELECT o.*, u.username, u.email 
               FROM orders o 
               JOIN users u ON o.user_id = u.id 
               ORDER BY o.created_at DESC";
$orders = $conn->query($orders_sql);

// Get specific order details if requested
$order_details = null;
if(isset($_GET['view'])) {
    $order_id = intval($_GET['view']);
    
    $order_sql = "SELECT o.*, u.username, u.email, u.phone, u.address 
                  FROM orders o 
                  JOIN users u ON o.user_id = u.id 
                  WHERE o.id = ?";
    $order_stmt = $conn->prepare($order_sql);
    $order_stmt->bind_param("i", $order_id);
    $order_stmt->execute();
    $order_result = $order_stmt->get_result();
    $order_details = $order_result->fetch_assoc();
    
    if($order_details) {
        $items_sql = "SELECT oi.*, p.name, p.image_url 
                     FROM order_items oi 
                     JOIN products p ON oi.product_id = p.id 
                     WHERE oi.order_id = ?";
        $items_stmt = $conn->prepare($items_sql);
        $items_stmt->bind_param("i", $order_id);
        $items_stmt->execute();
        $order_items = $items_stmt->get_result();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Orders - PhoneStore Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://cdn.datatables.net/1.11.5/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <style>
        .admin-container {
            min-height: 100vh;
            background: #f8f9fa;
        }
        
        .sidebar {
            background: #2c3e50;
            color: white;
            min-height: 100vh;
            padding-top: 20px;
            position: fixed;
            width: 250px;
        }
        
        .main-content {
            margin-left: 250px;
            padding: 20px;
        }
        
        .brand-logo {
            padding: 20px;
            text-align: center;
            border-bottom: 1px solid #34495e;
            margin-bottom: 20px;
        }
        
        .nav-link {
            color: #bdc3c7;
            padding: 12px 20px;
            border-left: 3px solid transparent;
            transition: all 0.3s;
        }
        
        .nav-link:hover, .nav-link.active {
            color: white;
            background: rgba(255,255,255,0.1);
            border-left-color: #4361ee;
        }
        
        .nav-link i {
            width: 20px;
            margin-right: 10px;
        }
        
        .navbar-admin {
            background: white;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 20px;
            border-radius: 10px;
        }
        
        .card {
            border: none;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            border-radius: 10px;
        }
        
        .status-badge {
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 0.8rem;
        }
        
        .badge-pending { background: #ffc107; color: #000; }
        .badge-processing { background: #17a2b8; color: white; }
        .badge-shipped { background: #007bff; color: white; }
        .badge-delivered { background: #28a745; color: white; }
        .badge-cancelled { background: #dc3545; color: white; }
        
        .btn-primary {
            background: #4361ee;
            border: none;
        }
        
        .btn-primary:hover {
            background: #3a0ca3;
        }
        
        .order-details-card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
            padding: 30px;
            margin-bottom: 30px;
        }
        
        .order-item-img {
            width: 50px;
            height: 50px;
            object-fit: contain;
            background: #f8f9fa;
            border-radius: 8px;
            padding: 5px;
        }
        
        .back-btn {
            color: #4361ee;
            text-decoration: none;
        }
        
        .back-btn:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <div class="admin-container">
        <!-- Sidebar -->
        <div class="sidebar">
            <div class="brand-logo">
                <h4><i class="fas fa-mobile-alt"></i> PhoneStore</h4>
                <small class="text-muted">Admin Panel</small>
            </div>
            
            <ul class="nav flex-column">
                <li class="nav-item">
                    <a class="nav-link" href="dashboard.php">
                        <i class="fas fa-tachometer-alt"></i> Dashboard
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="products.php">
                        <i class="fas fa-box"></i> Products
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link active" href="orders.php">
                        <i class="fas fa-shopping-bag"></i> Orders
                    </a>
                <li class="nav-item">
                    <a class="nav-link" href="../pages/login.php">
                        <i class="fas fa-crown"></i> Super Admin
                    </a>
                </li>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="../pages/logout.php">
                        <i class="fas fa-sign-out-alt"></i> Logout
                    </a>
                </li>
            </ul>
        </div>
        
        <!-- Main Content -->
        <div class="main-content">
            <!-- Top Bar -->
            <nav class="navbar navbar-admin">
                <div class="container-fluid">
                    <h4 class="mb-0">Order Management</h4>
                </div>
            </nav>
            
            <?php if($message): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <?php echo $message; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
            
            <?php if($error): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <?php echo $error; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
            
            <?php if($order_details): ?>
                <!-- Order Details View -->
                <div>
                    <a href="orders.php" class="back-btn mb-3 d-inline-block">
                        <i class="fas fa-arrow-left me-2"></i>Back to Orders
                    </a>
                    
                    <div class="order-details-card">
                        <div class="d-flex justify-content-between align-items-start mb-4">
                            <div>
                                <h3>Order #<?php echo str_pad($order_details['id'], 6, '0', STR_PAD_LEFT); ?></h3>
                                <p class="text-muted mb-0">
                                    Placed on <?php echo date('F d, Y \a\t h:i A', strtotime($order_details['created_at'])); ?>
                                </p>
                            </div>
                            <div class="text-end">
                                <form method="POST" action="" class="d-inline-block">
                                    <input type="hidden" name="action" value="update_status">
                                    <input type="hidden" name="order_id" value="<?php echo $order_details['id']; ?>">
                                    <div class="input-group">
                                        <select name="status" class="form-select" onchange="this.form.submit()">
                                            <option value="pending" <?php echo $order_details['status'] == 'pending' ? 'selected' : ''; ?>>Pending</option>
                                            <option value="processing" <?php echo $order_details['status'] == 'processing' ? 'selected' : ''; ?>>Processing</option>
                                            <option value="shipped" <?php echo $order_details['status'] == 'shipped' ? 'selected' : ''; ?>>Shipped</option>
                                            <option value="delivered" <?php echo $order_details['status'] == 'delivered' ? 'selected' : ''; ?>>Delivered</option>
                                            <option value="cancelled" <?php echo $order_details['status'] == 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                                        </select>
                                    </div>
                                </form>
                            </div>
                        </div>
                        
                        <div class="row mb-5">
                            <div class="col-md-6">
                                <h5 class="mb-3">Customer Information</h5>
                                <div class="mb-2">
                                    <strong>Name:</strong> <?php echo htmlspecialchars($order_details['username']); ?>
                                </div>
                                <div class="mb-2">
                                    <strong>Email:</strong> <?php echo htmlspecialchars($order_details['email']); ?>
                                </div>
                                <div class="mb-2">
                                    <strong>Phone:</strong> <?php echo htmlspecialchars($order_details['phone'] ?? 'N/A'); ?>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <h5 class="mb-3">Shipping Address</h5>
                                <p><?php echo nl2br(htmlspecialchars($order_details['shipping_address'])); ?></p>
                            </div>
                        </div>
                        
                        <h5 class="mb-4">Order Items</h5>
                        <div class="table-responsive">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>Product</th>
                                        <th>Price</th>
                                        <th>Quantity</th>
                                        <th>Total</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while($item = $order_items->fetch_assoc()): ?>
                                    <tr>
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <img src="<?php echo htmlspecialchars($item['image_url']); ?>" 
                                                     class="order-item-img me-3">
                                                <div>
                                                    <div class="fw-bold"><?php echo htmlspecialchars($item['name']); ?></div>
                                                </div>
                                            </div>
                                        </td>
                                        <td>$<?php echo number_format($item['price'], 2); ?></td>
                                        <td><?php echo $item['quantity']; ?></td>
                                        <td class="fw-bold">$<?php echo number_format($item['price'] * $item['quantity'], 2); ?></td>
                                    </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                        
                        <div class="row justify-content-end mt-4">
                            <div class="col-md-6">
                                <div class="d-flex justify-content-between mb-2">
                                    <span>Subtotal</span>
                                    <span>$<?php echo number_format($order_details['total_amount'] * 0.92, 2); ?></span>
                                </div>
                                <div class="d-flex justify-content-between mb-2">
                                    <span>Shipping</span>
                                    <span>$9.99</span>
                                </div>
                                <div class="d-flex justify-content-between mb-2">
                                    <span>Tax (4%)</span>
                                    <span>$<?php echo number_format($order_details['total_amount'] * 0.08, 2); ?></span>
                                </div>
                                <div class="d-flex justify-content-between border-top pt-2">
                                    <strong>Total</strong>
                                    <strong class="text-primary">$<?php echo number_format($order_details['total_amount'], 2); ?></strong>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            <?php else: ?>
                <!-- Orders List -->
                <div class="card">
                    <div class="card-body">
                        <div class="table-responsive">
                            <table id="ordersTable" class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Order ID</th>
                                        <th>Customer</th>
                                        <th>Date</th>
                                        <th>Amount</th>
                                        <th>Status</th>
                                        <th>Payment</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while($order = $orders->fetch_assoc()): ?>
                                    <tr>
                                        <td>#<?php echo str_pad($order['id'], 6, '0', STR_PAD_LEFT); ?></td>
                                        <td>
                                            <div><?php echo htmlspecialchars($order['username']); ?></div>
                                            <small class="text-muted"><?php echo htmlspecialchars($order['email']); ?></small>
                                        </td>
                                        <td><?php echo date('M d, Y', strtotime($order['created_at'])); ?></td>
                                        <td>$<?php echo number_format($order['total_amount'], 2); ?></td>
                                        <td>
                                            <span class="status-badge badge-<?php echo $order['status']; ?>">
                                                <?php echo ucfirst($order['status']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <span class="badge bg-<?php echo $order['payment_status'] == 'completed' ? 'success' : 'warning'; ?>">
                                                <?php echo ucfirst($order['payment_status']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <div class="d-flex gap-2">
                                                <a href="orders.php?view=<?php echo $order['id']; ?>" 
                                                   class="btn btn-sm btn-outline-primary">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                                <form method="POST" action="" onsubmit="return confirm('Are you sure?')">
                                                    <input type="hidden" name="action" value="delete">
                                                    <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                                                    <button type="submit" class="btn btn-sm btn-outline-danger">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.datatables.net/1.11.5/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.11.5/js/dataTables.bootstrap5.min.js"></script>
    <script>
        $(document).ready(function() {
            $('#ordersTable').DataTable({
                "pageLength": 10,
                "order": [[0, 'desc']]
            });
        });
    </script>
</body>
</html>