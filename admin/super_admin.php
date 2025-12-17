<?php
session_start();
require_once '../includes/auth.php';
require_once '../includes/database/db_config.php';

$auth = new Auth($conn);

// Only super admin can access this page
if(!$auth->isLoggedIn() || !$auth->isSuperAdmin()) {
    header('Location: ../pages/login.php');
    exit();
}

$message = '';
$error = '';

// Handle admin management actions
if($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if($action === 'add_admin') {
        $username = trim($_POST['username']);
        $email = trim($_POST['email']);
        $password = $_POST['password'];
        
        if(empty($username) || empty($email) || empty($password)) {
            $error = 'All fields are required';
        } elseif(strlen($password) < 6) {
            $error = 'Password must be at least 6 characters';
        } else {
            // Check if user exists
            $check_sql = "SELECT id FROM users WHERE email = ? OR username = ?";
            $check_stmt = $conn->prepare($check_sql);
            $check_stmt->bind_param("ss", $email, $username);
            $check_stmt->execute();
            $check_stmt->store_result();
            
            if($check_stmt->num_rows > 0) {
                $error = 'Username or email already exists';
            } else {
                // Hash password and add as admin
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                $created_at = date('Y-m-d H:i:s');
                
                $sql = "INSERT INTO users (username, email, password, role, created_at) 
                        VALUES (?, ?, ?, 'admin', ?)";
                
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("ssss", $username, $email, $hashed_password, $created_at);
                
                if($stmt->execute()) {
                    $message = "Admin '$username' added successfully";
                } else {
                    $error = 'Failed to add admin: ' . $stmt->error;
                }
                $stmt->close();
            }
            $check_stmt->close();
        }
    } elseif($action === 'remove_admin') {
        $user_id = intval($_POST['user_id']);
        
        // Prevent removing yourself
        if($user_id == $_SESSION['user_id']) {
            $error = 'You cannot remove yourself as admin';
        } else {
            $sql = "UPDATE users SET role = 'user' WHERE id = ? AND role = 'admin'";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("i", $user_id);
            
            if($stmt->execute() && $stmt->affected_rows > 0) {
                $message = 'Admin privileges removed successfully';
            } else {
                $error = 'Failed to remove admin privileges';
            }
            $stmt->close();
        }
    } elseif($action === 'delete_user') {
        $user_id = intval($_POST['user_id']);
        
        // Prevent deleting yourself
        if($user_id == $_SESSION['user_id']) {
            $error = 'You cannot delete yourself';
        } else {
            $sql = "DELETE FROM users WHERE id = ? AND role != 'super_admin'";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("i", $user_id);
            
            if($stmt->execute() && $stmt->affected_rows > 0) {
                $message = 'User deleted successfully';
            } else {
                $error = 'Failed to delete user';
            }
            $stmt->close();
        }
    }
}

// Get all users
$users_sql = "SELECT id, username, email, phone, role, created_at FROM users ORDER BY role DESC, created_at DESC";
$users = $conn->query($users_sql);

// Get statistics
$stats_sql = "SELECT 
    COUNT(CASE WHEN role = 'super_admin' THEN 1 END) as super_admins,
    COUNT(CASE WHEN role = 'admin' THEN 1 END) as admins,
    COUNT(CASE WHEN role = 'user' THEN 1 END) as regular_users,
    COUNT(*) as total_users
    FROM users";
$stats_result = $conn->query($stats_sql);
$stats = $stats_result->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Super Admin Panel - PhoneStore</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://cdn.datatables.net/1.11.5/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <style>
        .super-admin-container {
            min-height: 100vh;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            padding: 20px;
        }
        
        .main-content {
            background: white;
            border-radius: 15px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            padding: 30px;
            margin-top: 20px;
        }
        
        .stats-card {
            background: white;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            text-align: center;
        }
        
        .stat-number {
            font-size: 2.5rem;
            font-weight: bold;
            margin-bottom: 10px;
        }
        
        .role-badge {
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 0.8rem;
        }
        
        .badge-super-admin {
            background: linear-gradient(135deg, #ff6b6b 0%, #ee5a24 100%);
            color: white;
        }
        
        .badge-admin {
            background: linear-gradient(135deg, #4361ee 0%, #3a0ca3 100%);
            color: white;
        }
        
        .badge-user {
            background: linear-gradient(135deg, #6c757d 0%, #495057 100%);
            color: white;
        }
        
        .user-card {
            background: white;
            border-radius: 10px;
            padding: 15px;
            margin-bottom: 15px;
            box-shadow: 0 3px 10px rgba(0,0,0,0.1);
            transition: transform 0.3s;
        }
        
        .user-card:hover {
            transform: translateY(-3px);
        }
        
        .action-buttons {
            display: flex;
            gap: 5px;
            margin-top: 10px;
        }
        
        .super-admin-header {
            background: white;
            border-radius: 15px;
            padding: 30px;
            margin-bottom: 30px;
            text-align: center;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }
        
        .crown-icon {
            color: gold;
            font-size: 2rem;
            margin-bottom: 15px;
        }
        
        .danger-zone {
            background: #fff5f5;
            border: 2px solid #feb2b2;
            border-radius: 10px;
            padding: 20px;
            margin-top: 30px;
        }
        
        .danger-zone h5 {
            color: #c53030;
        }
        
        .table th {
            background: #f8f9fa;
            font-weight: 600;
            color: #495057;
        }
    </style>
</head>
<body>
    <div class="super-admin-container">
        <div class="container">
            <!-- Super Admin Header -->
            <div class="super-admin-header">
                <div class="crown-icon">
                    <i class="fas fa-crown"></i>
                </div>
                <h2 class="mb-3">Super Admin Panel</h2>
                <p class="text-muted mb-0">You have exclusive control over user permissions</p>
                <p class="mb-0"><strong>Logged in as:</strong> <?php echo $_SESSION['username']; ?> (Super Admin)</p>
                <div class="mt-3">
                    <a href="dashboard.php" class="btn btn-outline-primary me-2">
                        <i class="fas fa-tachometer-alt"></i> Dashboard
                    </a>
                    <a href="../pages/logout.php" class="btn btn-outline-danger">
                        <i class="fas fa-sign-out-alt"></i> Logout
                    </a>
                </div>
            </div>
            
            <?php if($message): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="fas fa-check-circle me-2"></i><?php echo $message; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
            
            <?php if($error): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="fas fa-exclamation-circle me-2"></i><?php echo $error; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
            
            <!-- Stats Cards -->
            <div class="row mb-4">
                <div class="col-md-3">
                    <div class="stats-card">
                        <div class="stat-number text-danger"><?php echo $stats['super_admins']; ?></div>
                        <div class="text-muted">Super Admins</div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stats-card">
                        <div class="stat-number text-primary"><?php echo $stats['admins']; ?></div>
                        <div class="text-muted">Admins</div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stats-card">
                        <div class="stat-number text-secondary"><?php echo $stats['regular_users']; ?></div>
                        <div class="text-muted">Regular Users</div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stats-card">
                        <div class="stat-number text-success"><?php echo $stats['total_users']; ?></div>
                        <div class="text-muted">Total Users</div>
                    </div>
                </div>
            </div>
            
            <!-- Main Content -->
            <div class="main-content">
                <div class="row">
                    <!-- Add Admin Form -->
                    <div class="col-lg-4 mb-4">
                        <div class="card">
                            <div class="card-header bg-primary text-white">
                                <h5 class="mb-0"><i class="fas fa-user-plus me-2"></i>Add New Admin</h5>
                            </div>
                            <div class="card-body">
                                <form method="POST" action="">
                                    <input type="hidden" name="action" value="add_admin">
                                    
                                    <div class="mb-3">
                                        <label for="username" class="form-label">Username *</label>
                                        <input type="text" class="form-control" id="username" name="username" required>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="email" class="form-label">Email *</label>
                                        <input type="email" class="form-control" id="email" name="email" required>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="password" class="form-label">Password *</label>
                                        <input type="password" class="form-control" id="password" name="password" required minlength="6">
                                        <small class="text-muted">Minimum 6 characters</small>
                                    </div>
                                    
                                    <button type="submit" class="btn btn-primary w-100">
                                        <i class="fas fa-plus-circle me-2"></i>Add Admin
                                    </button>
                                </form>
                            </div>
                        </div>
                        
                        <!-- Current User Info -->
                        <div class="card mt-4">
                            <div class="card-header bg-info text-white">
                                <h5 class="mb-0"><i class="fas fa-user-shield me-2"></i>Your Account</h5>
                            </div>
                            <div class="card-body">
                                <div class="d-flex align-items-center">
                                    <div class="bg-primary text-white rounded-circle p-3 me-3">
                                        <i class="fas fa-crown fa-lg"></i>
                                    </div>
                                    <div>
                                        <h6 class="mb-1"><?php echo $_SESSION['username']; ?></h6>
                                        <p class="text-muted mb-1"><?php echo $_SESSION['email']; ?></p>
                                        <span class="badge badge-super-admin">Super Admin</span>
                                    </div>
                                </div>
                                <div class="mt-3">
                                    <small class="text-muted">
                                        <i class="fas fa-info-circle me-1"></i>
                                        You have full system permissions
                                    </small>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Users List -->
                    <div class="col-lg-8">
                        <div class="card">
                            <div class="card-header bg-dark text-white">
                                <h5 class="mb-0"><i class="fas fa-users me-2"></i>All Users</h5>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table id="usersTable" class="table table-hover">
                                        <thead>
                                            <tr>
                                                <th>User</th>
                                                <th>Email</th>
                                                <th>Role</th>
                                                <th>Joined</th>
                                                <th>Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php while($user = $users->fetch_assoc()): ?>
                                            <tr>
                                                <td>
                                                    <div class="d-flex align-items-center">
                                                        <div class="bg-light rounded-circle p-2 me-3">
                                                            <i class="fas fa-user"></i>
                                                        </div>
                                                        <div>
                                                            <div class="fw-bold"><?php echo htmlspecialchars($user['username']); ?></div>
                                                            <small class="text-muted">ID: <?php echo $user['id']; ?></small>
                                                        </div>
                                                    </div>
                                                </td>
                                                <td><?php echo htmlspecialchars($user['email']); ?></td>
                                                <td>
                                                    <?php 
                                                    $badge_class = '';
                                                    switch($user['role']) {
                                                        case 'super_admin': $badge_class = 'badge-super-admin'; break;
                                                        case 'admin': $badge_class = 'badge-admin'; break;
                                                        case 'user': $badge_class = 'badge-user'; break;
                                                    }
                                                    ?>
                                                    <span class="role-badge <?php echo $badge_class; ?>">
                                                        <?php echo str_replace('_', ' ', ucfirst($user['role'])); ?>
                                                    </span>
                                                </td>
                                                <td><?php echo date('M d, Y', strtotime($user['created_at'])); ?></td>
                                                <td>
                                                    <?php if($user['role'] == 'admin' && $user['id'] != $_SESSION['user_id']): ?>
                                                        <form method="POST" action="" class="d-inline">
                                                            <input type="hidden" name="action" value="remove_admin">
                                                            <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                                            <button type="submit" class="btn btn-sm btn-warning" 
                                                                    onclick="return confirm('Remove admin privileges from <?php echo $user['username']; ?>?')">
                                                                <i class="fas fa-user-minus"></i> Demote
                                                            </button>
                                                        </form>
                                                    <?php elseif($user['role'] == 'user'): ?>
                                                        <form method="POST" action="" class="d-inline">
                                                            <input type="hidden" name="action" value="add_admin">
                                                            <input type="hidden" name="username" value="<?php echo $user['username']; ?>">
                                                            <input type="hidden" name="email" value="<?php echo $user['email']; ?>">
                                                            <input type="hidden" name="password" value="changeme123">
                                                            <button type="submit" class="btn btn-sm btn-success"
                                                                    onclick="return confirm('Make <?php echo $user['username']; ?> an admin?')">
                                                                <i class="fas fa-user-plus"></i> Promote
                                                            </button>
                                                        </form>
                                                    <?php endif; ?>
                                                    
                                                    <?php if($user['id'] != $_SESSION['user_id'] && $user['role'] != 'super_admin'): ?>
                                                        <form method="POST" action="" class="d-inline">
                                                            <input type="hidden" name="action" value="delete_user">
                                                            <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                                            <button type="submit" class="btn btn-sm btn-danger" 
                                                                    onclick="return confirm('Permanently delete <?php echo $user['username']; ?>?')">
                                                                <i class="fas fa-trash"></i>
                                                            </button>
                                                        </form>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                            <?php endwhile; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Danger Zone -->
                        <div class="danger-zone mt-4">
                            <h5><i class="fas fa-exclamation-triangle me-2"></i>Danger Zone</h5>
                            <p class="text-muted">These actions are irreversible. Use with extreme caution.</p>
                            
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="card border-danger">
                                        <div class="card-body">
                                            <h6 class="text-danger">Reset All Passwords</h6>
                                            <p class="small text-muted">Reset all user passwords to "password123"</p>
                                            <form method="POST" action="">
                                                <input type="hidden" name="action" value="reset_passwords">
                                                <button type="submit" class="btn btn-outline-danger btn-sm"
                                                        onclick="return confirm('WARNING: This will reset ALL user passwords! Continue?')">
                                                    <i class="fas fa-key"></i> Reset Passwords
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="card border-danger">
                                        <div class="card-body">
                                            <h6 class="text-danger">Remove All Admins</h6>
                                            <p class="small text-muted">Demote all admins to regular users</p>
                                            <form method="POST" action="">
                                                <input type="hidden" name="action" value="demote_all_admins">
                                                <button type="submit" class="btn btn-outline-danger btn-sm"
                                                        onclick="return confirm('WARNING: This will remove ALL admin privileges! Continue?')">
                                                    <i class="fas fa-user-slash"></i> Demote All Admins
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Footer -->
            <div class="text-center text-white mt-4">
                <small>
                    <i class="fas fa-shield-alt me-1"></i>
                    Super Admin Panel • Only you can manage user permissions
                </small>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.datatables.net/1.11.5/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.11.5/js/dataTables.bootstrap5.min.js"></script>
    <script>
        $(document).ready(function() {
            $('#usersTable').DataTable({
                "pageLength": 10,
                "order": [[0, 'asc']],
                "language": {
                    "search": "Search users:",
                    "lengthMenu": "Show _MENU_ users per page",
                    "info": "Showing _START_ to _END_ of _TOTAL_ users"
                }
            });
            
            // Role filtering
            $('.filter-role').on('click', function() {
                const role = $(this).data('role');
                const table = $('#usersTable').DataTable();
                
                if (role === 'all') {
                    table.search('').draw();
                } else {
                    table.search(role).draw();
                }
            });
        });
    </script>
</body>
</html>