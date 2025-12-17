<?php
session_start();
require_once '../includes/database/db_config.php';

$message_sent = false;
$error = '';

if($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $subject = trim($_POST['subject']);
    $message = trim($_POST['message']);
    
    if(empty($name) || empty($email) || empty($subject) || empty($message)) {
        $error = 'All fields are required';
    } elseif(!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Invalid email format';
    } else {
        // In a real application, you would save to database or send email
        // For now, we'll just simulate success
        $message_sent = true;
        
        // Optional: Save to database
        $sql = "INSERT INTO contact_messages (name, email, subject, message) VALUES (?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ssss", $name, $email, $subject, $message);
        $stmt->execute();
    }
}

// Create contact_messages table if it doesn't exist
$table_sql = "CREATE TABLE IF NOT EXISTS contact_messages (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL,
    subject VARCHAR(200) NOT NULL,
    message TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    status ENUM('unread', 'read', 'replied') DEFAULT 'unread'
)";
$conn->query($table_sql);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contact Us - PhoneStore</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .contact-container {
            padding: 80px 0 50px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
        }
        
        .contact-card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            padding: 40px;
            margin: 20px 0;
        }
        
        .contact-header {
            text-align: center;
            margin-bottom: 40px;
        }
        
        .contact-icon {
            font-size: 3rem;
            color: #4361ee;
            margin-bottom: 20px;
        }
        
        .contact-info {
            background: #f8f9ff;
            border-radius: 10px;
            padding: 25px;
            height: 100%;
        }
        
        .info-item {
            display: flex;
            align-items: flex-start;
            margin-bottom: 25px;
        }
        
        .info-icon {
            width: 50px;
            height: 50px;
            background: #4361ee;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.25rem;
            margin-right: 15px;
            flex-shrink: 0;
        }
        
        .info-content h5 {
            margin-bottom: 5px;
            color: #333;
        }
        
        .info-content p {
            color: #666;
            margin-bottom: 0;
        }
        
        .form-control:focus {
            border-color: #4361ee;
            box-shadow: 0 0 0 0.25rem rgba(67, 97, 238, 0.25);
        }
        
        .btn-primary {
            background: #4361ee;
            border: none;
            padding: 12px 30px;
            font-weight: 500;
        }
        
        .btn-primary:hover {
            background: #3a0ca3;
        }
        
        .success-message {
            text-align: center;
            padding: 50px 20px;
        }
        
        .success-icon {
            font-size: 4rem;
            color: #28a745;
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
            <div class="d-flex">
                <a href="../index.php" class="btn btn-outline-primary me-2">
                    <i class="fas fa-home"></i> Home
                </a>
                <a href="products.php" class="btn btn-outline-primary">
                    <i class="fas fa-store"></i> Products
                </a>
            </div>
        </div>
    </nav>

    <div class="contact-container">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-10">
                    <div class="contact-card">
                        <?php if($message_sent): ?>
                            <div class="success-message">
                                <div class="success-icon">
                                    <i class="fas fa-check-circle"></i>
                                </div>
                                <h3>Message Sent Successfully!</h3>
                                <p class="text-muted mb-4">Thank you for contacting us. We'll get back to you soon.</p>
                                <div class="d-flex justify-content-center gap-3">
                                    <a href="../index.php" class="btn btn-primary">Back to Home</a>
                                    <a href="products.php" class="btn btn-outline-primary">Browse Products</a>
                                </div>
                            </div>
                        <?php else: ?>
                            <div class="contact-header">
                                <div class="contact-icon">
                                    <i class="fas fa-headset"></i>
                                </div>
                                <h2>Contact Us</h2>
                                <p class="text-muted">We're here to help. Send us a message and we'll respond as soon as possible.</p>
                            </div>
                            
                            <div class="row">
                                <!-- Contact Information -->
                                <div class="col-lg-5 mb-4 mb-lg-0">
                                    <div class="contact-info">
                                        <h4 class="mb-4">Get in Touch</h4>
                                        
                                        <div class="info-item">
                                            <div class="info-icon">
                                                <i class="fas fa-map-marker-alt"></i>
                                            </div>
                                            <div class="info-content">
                                                <h5>Our Location</h5>
                                                <p>Rhino Camp Road<br>Arua (Westnile) Uganda</p>
                                            </div>
                                        </div>
                                        
                                        <div class="info-item">
                                            <div class="info-icon">
                                                <i class="fas fa-phone"></i>
                                            </div>
                                            <div class="info-content">
                                                <h5>Phone Number</h5>
                                                <p>+256 788571971<br>Mon-Fri, 9am-6pm PST</p>
                                            </div>
                                        </div>
                                        
                                        <div class="info-item">
                                            <div class="info-icon">
                                                <i class="fas fa-envelope"></i>
                                            </div>
                                            <div class="info-content">
                                                <h5>Email Address</h5>
                                                <p>support@phonestore.com<br>sales@phonestore.com</p>
                                            </div>
                                        </div>
                                        
                                        <div class="info-item">
                                            <div class="info-icon">
                                                <i class="fas fa-clock"></i>
                                            </div>
                                            <div class="info-content">
                                                <h5>Working Hours</h5>
                                                <p>Monday - Friday: 9:00 - 18:00<br>Saturday: 10:00 - 16:00</p>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                
                                <!-- Contact Form -->
                                <div class="col-lg-7">
                                    <?php if($error): ?>
                                        <div class="alert alert-danger"><?php echo $error; ?></div>
                                    <?php endif; ?>
                                    
                                    <form method="POST" action="">
                                        <div class="row">
                                            <div class="col-md-6 mb-3">
                                                <label for="name" class="form-label">Full Name *</label>
                                                <input type="text" class="form-control" id="name" name="name" 
                                                       value="<?php echo isset($_SESSION['username']) ? htmlspecialchars($_SESSION['username']) : ''; ?>" 
                                                       required>
                                            </div>
                                            <div class="col-md-6 mb-3">
                                                <label for="email" class="form-label">Email Address *</label>
                                                <input type="email" class="form-control" id="email" name="email" 
                                                       value="<?php echo isset($_SESSION['email']) ? htmlspecialchars($_SESSION['email']) : ''; ?>" 
                                                       required>
                                            </div>
                                        </div>
                                        
                                        <div class="mb-3">
                                            <label for="subject" class="form-label">Subject *</label>
                                            <input type="text" class="form-control" id="subject" name="subject" 
                                                   placeholder="How can we help you?" required>
                                        </div>
                                        
                                        <div class="mb-4">
                                            <label for="message" class="form-label">Message *</label>
                                            <textarea class="form-control" id="message" name="message" 
                                                      rows="5" placeholder="Please provide details about your inquiry..." 
                                                      required></textarea>
                                        </div>
                                        
                                        <div class="d-grid">
                                            <button type="submit" class="btn btn-primary btn-lg">
                                                <i class="fas fa-paper-plane me-2"></i>Send Message
                                            </button>
                                        </div>
                                        
                                        <div class="text-center mt-3">
                                            <small class="text-muted">
                                                We typically respond within 24 hours during business days
                                            </small>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <footer class="bg-dark text-white py-4">
        <div class="container">
            <div class="row">
                <div class="col-md-6">
                    <h5>PhoneStore</h5>
                    <p class="mb-0">Your trusted destination for premium mobile phones and accessories.</p>
                </div>
                <div class="col-md-6 text-end">
                    <p class="mb-0">&copy; 2025 PhoneStore. All rights reserved.</p>
                </div>
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>