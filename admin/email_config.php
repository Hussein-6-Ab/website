<?php
session_start();
require_once '../includes/auth.php';
require_once '../includes/database/db_config.php';

$auth = new Auth($conn);

// Only admin can access this page
if(!$auth->isLoggedIn() || !$auth->isAdmin()) {
    header('Location: ../pages/login.php');
    exit();
}

$message = '';
$error = '';

// Get EmailSender instance
$emailSender = $auth->getEmailSender();

if($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if($action === 'test_email') {
        $test_email = trim($_POST['test_email']);
        
        if(empty($test_email) || !filter_var($test_email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Please enter a valid email address';
        } elseif (!$emailSender) {
            $error = 'Email system is not properly initialized';
        } else {
            $result = $emailSender->testEmail($test_email);
            
            if($result['success']) {
                $message = $result['message'];
            } else {
                $error = $result['message'];
            }
        }
    } elseif($action === 'configure_gmail') {
        $gmail_email = trim($_POST['gmail_email']);
        $app_password = $_POST['app_password'];
        
        if(empty($gmail_email) || empty($app_password)) {
            $error = 'Both Gmail email and App Password are required';
        } elseif(!filter_var($gmail_email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Please enter a valid Gmail address';
        } elseif (!$emailSender) {
            $error = 'Email system is not properly initialized';
        } else {
            // Check if configureGmail method exists
            if (method_exists($emailSender, 'configureGmail')) {
                $result = $emailSender->configureGmail($gmail_email, $app_password);
            } else {
                // Fallback: Update config file directly
                $result = $this->updateGmailConfig($gmail_email, $app_password);
            }
            
            if(isset($result['success']) && $result['success']) {
                $message = $result['message'];
                
                // Save configuration to file or database
                $config_data = [
                    'gmail_email' => $gmail_email,
                    'configured_at' => date('Y-m-d H:i:s'),
                    'configured_by' => $_SESSION['username']
                ];
                
                // Ensure config directory exists
                if (!is_dir('../config')) {
                    mkdir('../config', 0755, true);
                }
                
                file_put_contents('../config/email_config.json', json_encode($config_data, JSON_PRETTY_PRINT));
            } else {
                $error = isset($result['message']) ? $result['message'] : 'Failed to configure Gmail';
            }
        }
    }
}

// Helper function to update config file directly
function updateGmailConfig($email, $password) {
    $config_path = '../config/email_config.php';
    
    // Check if config directory exists
    if (!is_dir('../config')) {
        mkdir('../config', 0755, true);
    }
    
    $config_content = "<?php
// config/email_config.php
return [
    'gmail' => [
        'email' => '$email',
        'password' => '$password',
        'from_name' => 'PhoneStore',
        'reply_to' => 'support@phonestore.com',
        'smtp_host' => 'smtp.gmail.com',
        'smtp_port' => 587,
        'smtp_secure' => 'tls'
    ]
];
?>";
    
    if (file_put_contents($config_path, $config_content)) {
        return ['success' => true, 'message' => 'Gmail configuration saved to file'];
    } else {
        return ['success' => false, 'message' => 'Failed to write configuration file'];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Email Configuration - PhoneStore Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .config-container { min-height: 100vh; background: #f8f9fa; padding: 20px; }
        .config-card { background: white; border-radius: 10px; padding: 25px; margin-bottom: 20px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        .step-card { background: #f8f9ff; border-radius: 10px; padding: 20px; margin-bottom: 20px; border-left: 4px solid #4361ee; }
        .warning-box { background: #fff3cd; border: 1px solid #ffc107; border-radius: 5px; padding: 15px; margin: 15px 0; }
        .success-box { background: #d4edda; border: 1px solid #c3e6cb; border-radius: 5px; padding: 15px; margin: 15px 0; }
        .error-box { background: #f8d7da; border: 1px solid #f5c6cb; border-radius: 5px; padding: 15px; margin: 15px 0; }
    </style>
</head>
<body>
    <div class="config-container">
        <div class="container">
            <!-- Header -->
            <nav class="navbar navbar-light bg-white rounded shadow-sm mb-4">
                <div class="container-fluid">
                    <a class="navbar-brand" href="dashboard.php">
                        <i class="fas fa-arrow-left me-2"></i>Back to Dashboard
                    </a>
                    <h4 class="mb-0">Email Configuration</h4>
                </div>
            </nav>
            
            <?php if(!$emailSender): ?>
                <div class="error-box">
                    <h5><i class="fas fa-exclamation-triangle me-2"></i>Email System Not Initialized</h5>
                    <p>The EmailSender class could not be initialized. Check the following:</p>
                    <ol>
                        <li>Make sure <code>includes/email.php</code> exists</li>
                        <li>Check if PHPMailer is installed (composer install)</li>
                        <li>Check server error logs for details</li>
                    </ol>
                    <p><a href="test_email_simple.php" class="btn btn-sm btn-outline-danger">Test Simple Email</a></p>
                </div>
            <?php endif; ?>
            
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
            
            <div class="row">
                <!-- Gmail Setup Guide -->
                <div class="col-lg-6 mb-4">
                    <div class="config-card">
                        <h4 class="mb-4"><i class="fas fa-cogs me-2"></i>Gmail SMTP Setup Guide</h4>
                        
                        <div class="warning-box">
                            <h5><i class="fas fa-exclamation-triangle me-2"></i>Important!</h5>
                            <p>You cannot use your regular Gmail password. You must generate an <strong>App Password</strong>.</p>
                        </div>
                        
                        <div class="step-card">
                            <h6>Step 1: Enable 2-Step Verification</h6>
                            <p>Go to <a href="https://myaccount.google.com/security" target="_blank">Google Account Security</a></p>
                            <p>Turn on <strong>2-Step Verification</strong></p>
                        </div>
                        
                        <div class="step-card">
                            <h6>Step 2: Generate App Password</h6>
                            <p>Visit: <a href="https://myaccount.google.com/apppasswords" target="_blank">App Passwords Page</a></p>
                            <p>Select "Mail" as the app and "Other" as the device</p>
                            <p>Name it "PhoneStore System" and generate</p>
                        </div>
                        
                        <div class="step-card">
                            <h6>Step 3: Copy the 16-character password</h6>
                            <p>You'll get a password like: <code>abcd efgh ijkl mnop</code></p>
                            <p>Remove spaces: <code>abcdefghijklmnop</code></p>
                            <p><strong>Save this password securely!</strong></p>
                        </div>
                        
                        <div class="step-card">
                            <h6>Step 4: Configure Below</h6>
                            <p>Enter your Gmail and the App Password in the form</p>
                            <p>Click "Configure Gmail" to test the connection</p>
                        </div>
                    </div>
                </div>
                
                <!-- Configuration Form -->
                <div class="col-lg-6">
                    <!-- Gmail Configuration -->
                    <div class="config-card">
                        <h5 class="mb-4"><i class="fas fa-envelope me-2"></i>Configure Gmail SMTP</h5>
                        
                        <form method="POST" action="">
                            <input type="hidden" name="action" value="configure_gmail">
                            
                            <div class="mb-3">
                                <label for="gmail_email" class="form-label">Gmail Address *</label>
                                <input type="email" class="form-control" id="gmail_email" name="gmail_email" 
                                       value="hussein.a.ug@gmail.com" required>
                                <small class="text-muted">This will be the "from" address for all emails</small>
                            </div>
                            
                            <div class="mb-3">
                                <label for="app_password" class="form-label">App Password *</label>
                                <div class="input-group">
                                    <input type="password" class="form-control" id="app_password" name="app_password" 
                                           value="lsaxnpslvbgfofzc" required>
                                    <button class="btn btn-outline-secondary" type="button" id="toggleAppPassword">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                </div>
                                <small class="text-muted">Generated from Google App Passwords (not your regular password)</small>
                            </div>
                            
                            <button type="submit" class="btn btn-primary w-100" <?php echo !$emailSender ? 'disabled' : ''; ?>>
                                <i class="fas fa-save me-2"></i>Configure Gmail
                            </button>
                        </form>
                    </div>
                    
                    <!-- Test Email -->
                    <div class="config-card mt-4">
                        <h5 class="mb-4"><i class="fas fa-paper-plane me-2"></i>Test Email Sending</h5>
                        
                        <form method="POST" action="">
                            <input type="hidden" name="action" value="test_email">
                            
                            <div class="mb-3">
                                <label for="test_email" class="form-label">Test Email Address</label>
                                <input type="email" class="form-control" id="test_email" name="test_email" 
                                       value="hussein.a.ug@gmail.com" required>
                                <small class="text-muted">Send a test email to verify configuration</small>
                            </div>
                            
                            <button type="submit" class="btn btn-success w-100" <?php echo !$emailSender ? 'disabled' : ''; ?>>
                                <i class="fas fa-paper-plane me-2"></i>Send Test Email
                            </button>
                        </form>
                    </div>
                </div>
            </div>
            
            <!-- Debug Information -->
            <div class="config-card mt-4">
                <h5 class="mb-4"><i class="fas fa-bug me-2"></i>Debug Information</h5>
                
                <div class="row">
                    <div class="col-md-6">
                        <h6>System Status</h6>
                        <ul class="list-group">
                            <li class="list-group-item d-flex justify-content-between">
                                <span>EmailSender Class:</span>
                                <span class="badge <?php echo $emailSender ? 'bg-success' : 'bg-danger'; ?>">
                                    <?php echo $emailSender ? 'Loaded' : 'Not Loaded'; ?>
                                </span>
                            </li>
                            <li class="list-group-item d-flex justify-content-between">
                                <span>PHPMailer:</span>
                                <span class="badge <?php echo class_exists('PHPMailer\PHPMailer\PHPMailer') ? 'bg-success' : 'bg-danger'; ?>">
                                    <?php echo class_exists('PHPMailer\PHPMailer\PHPMailer') ? 'Available' : 'Missing'; ?>
                                </span>
                            </li>
                            <li class="list-group-item d-flex justify-content-between">
                                <span>Config Directory:</span>
                                <span class="badge <?php echo is_dir('../config') ? 'bg-success' : 'bg-warning'; ?>">
                                    <?php echo is_dir('../config') ? 'Exists' : 'Missing'; ?>
                                </span>
                            </li>
                        </ul>
                    </div>
                    
                    <div class="col-md-6">
                        <h6>Quick Fixes</h6>
                        <div class="d-grid gap-2">
                            <a href="install_phpmailer.php" class="btn btn-sm btn-outline-primary">
                                <i class="fas fa-download me-1"></i>Install PHPMailer
                            </a>
                            <button class="btn btn-sm btn-outline-secondary" onclick="createConfigDirectory()">
                                <i class="fas fa-folder-plus me-1"></i>Create Config Directory
                            </button>
                            <a href="test_simple_email.php" class="btn btn-sm btn-outline-info">
                                <i class="fas fa-envelope me-1"></i>Test Simple Email
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Toggle password visibility
        document.getElementById('toggleAppPassword').addEventListener('click', function() {
            const passwordInput = document.getElementById('app_password');
            const icon = this.querySelector('i');
            
            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
            } else {
                passwordInput.type = 'password';
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
            }
        });
        
        // Create config directory via AJAX
        function createConfigDirectory() {
            fetch('create_config_dir.php')
                .then(response => response.text())
                .then(data => {
                    alert(data);
                    location.reload();
                })
                .catch(error => {
                    alert('Error: ' + error);
                });
        }
        
        // Check if EmailSender is loaded
        document.addEventListener('DOMContentLoaded', function() {
            const emailSenderStatus = document.querySelector('.list-group-item .badge');
            if (emailSenderStatus && emailSenderStatus.classList.contains('bg-danger')) {
                alert('⚠️ Email system is not initialized!\n\nPlease install PHPMailer and check server logs.');
            }
        });
    </script>
</body>
</html>