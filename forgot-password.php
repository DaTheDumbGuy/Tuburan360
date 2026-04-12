<?php
// forgot-password.php
session_start();
header('Content-Type: application/json');

// Database configuration
$host = '127.0.0.1';
$port = '3307';
$dbname = 'booking_system';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;port=$port;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Database connection failed']);
    exit();
}

// Include PHPMailer configuration (reuse existing email function)
require_once __DIR__ . '/config/email_config.php';

// Get email from POST request
$email = isset($_POST['email']) ? trim($_POST['email']) : '';

if (empty($email)) {
    echo json_encode(['success' => false, 'message' => 'Please enter your email address']);
    exit();
}

// Validate email format
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['success' => false, 'message' => 'Please enter a valid email address']);
    exit();
}

// Check if email exists in database
try {
    $stmt = $pdo->prepare("SELECT id, full_name, email FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$user) {
        // For security, don't reveal that email doesn't exist
        // Always return success to prevent email enumeration
        echo json_encode(['success' => true, 'message' => 'If your email is registered, you will receive a password reset link']);
        exit();
    }
    
    // Generate unique token
    $token = bin2hex(random_bytes(32));
    $expiry = date('Y-m-d H:i:s', strtotime('+1 hour'));
    
    // Check if password_resets table exists, create if not
    try {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS password_resets (
                id INT AUTO_INCREMENT PRIMARY KEY,
                user_id INT NOT NULL,
                email VARCHAR(100) NOT NULL,
                token VARCHAR(255) NOT NULL,
                expires_at DATETIME NOT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
                INDEX idx_token (token),
                INDEX idx_expires (expires_at),
                INDEX idx_email (email)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");
    } catch(PDOException $e) {
        // Table might already exist, continue
    }
    
    // Delete any existing tokens for this user
    $stmt = $pdo->prepare("DELETE FROM password_resets WHERE user_id = ? OR email = ?");
    $stmt->execute([$user['id'], $email]);
    
    // Store token in database
    $stmt = $pdo->prepare("
        INSERT INTO password_resets (user_id, email, token, expires_at, created_at) 
        VALUES (?, ?, ?, ?, NOW())
    ");
    $stmt->execute([$user['id'], $email, $token, $expiry]);
    
    // Create reset link
    $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https://' : 'http://';
    $host = $_SERVER['HTTP_HOST'];
    $reset_link = $protocol . $host . dirname($_SERVER['SCRIPT_NAME']) . "/reset-password.php?token=" . $token;
    
    // Email subject
    $subject = "Password Reset Request - Tuburan 360";
    
    // Build email body with HTML template
    $email_body = '
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Password Reset Request</title>
        <style>
            body {
                font-family: Arial, sans-serif;
                line-height: 1.6;
                color: #5D4A36;
                background-color: #f9f3ea;
                margin: 0;
                padding: 0;
            }
            .email-container {
                max-width: 600px;
                margin: 20px auto;
                background: #ffffff;
                border-radius: 16px;
                overflow: hidden;
                box-shadow: 0 4px 15px rgba(139, 107, 77, 0.1);
                border: 1px solid #f2e8dd;
            }
            .email-header {
                background: linear-gradient(135deg, #8B6B4D, #C4A27A);
                padding: 30px 20px;
                text-align: center;
            }
            .email-header h1 {
                margin: 0;
                color: #ffffff;
                font-size: 28px;
                font-family: "Playfair Display", serif;
            }
            .email-header p {
                margin: 10px 0 0;
                color: rgba(255,255,255,0.9);
                font-size: 14px;
            }
            .email-body {
                padding: 30px;
            }
            .greeting {
                font-size: 18px;
                margin-bottom: 20px;
                color: #5D4A36;
            }
            .message-content {
                background: #f9f3ea;
                padding: 20px;
                border-radius: 12px;
                margin: 20px 0;
                border-left: 4px solid #C4A27A;
            }
            .reset-button {
                display: inline-block;
                padding: 12px 24px;
                background: linear-gradient(135deg, #8B6B4D, #C4A27A);
                color: #ffffff;
                text-decoration: none;
                border-radius: 50px;
                margin: 20px 0;
                font-weight: 600;
                font-size: 16px;
                text-align: center;
            }
            .reset-button:hover {
                background: linear-gradient(135deg, #6B4F37, #8B6B4D);
                transform: translateY(-2px);
            }
            .warning-text {
                font-size: 12px;
                color: #b7a483;
                margin-top: 15px;
                padding-top: 15px;
                border-top: 1px solid #f2e8dd;
            }
            .footer {
                background: #f9f3ea;
                padding: 20px;
                text-align: center;
                font-size: 12px;
                color: #b7a483;
                border-top: 1px solid #f2e8dd;
            }
            .footer a {
                color: #8B6B4D;
                text-decoration: none;
            }
        </style>
    </head>
    <body>
        <div class="email-container">
            <div class="email-header">
                <h1>TUBURAN 360</h1>
                <p>Restaurant & Sunset Viewdeck</p>
            </div>
            <div class="email-body">
                <div class="greeting">
                    Dear <strong>' . htmlspecialchars($user['full_name']) . '</strong>,
                </div>
                
                <div class="message-content">
                    <p>We received a request to reset your password for your Tuburan 360 account.</p>
                    <p>Click the button below to create a new password:</p>
                    <div style="text-align: center;">
                        <a href="' . $reset_link . '" class="reset-button" style="color: #ffffff;">Reset Password</a>
                    </div>
                    <p style="margin-top: 15px;">If the button doesn\'t work, copy and paste this link into your browser:</p>
                    <p style="word-break: break-all; font-size: 12px; color: #8B6B4D;">' . $reset_link . '</p>
                    <p><strong>This link will expire in 1 hour.</strong></p>
                </div>
                
                <div class="warning-text">
                    <p><i class="fas fa-shield-alt"></i> For security, never share this link with anyone.</p>
                    <p>If you didn\'t request this, please ignore this email and your password will remain unchanged.</p>
                </div>
                
                <div style="font-size: 12px; color: #b7a483; margin-top: 20px;">
                    <p>If you have any questions, please contact us:</p>
                    <p>📞 +63 (19) 317-7254 | 📧 tuburan360@gmail.com</p>
                </div>
            </div>
            <div class="footer">
                <p>&copy; ' . date('Y') . ' Tuburan 360. All rights reserved.</p>
                <p>Brgy. Kabangkalan, Tuburan, Cebu</p>
            </div>
        </div>
    </body>
    </html>';
    
    // Send email using your existing PHPMailer function
    $mail_sent = sendEmailSMTP($user['email'], $user['full_name'], $subject, $email_body, true);
    
    if ($mail_sent) {
        // Log successful password reset request
        error_log("Password reset email sent to: " . $email);
        echo json_encode(['success' => true, 'message' => 'Password reset link has been sent to your email']);
    } else {
        // Log error
        error_log("Failed to send password reset email to: " . $email);
        // For security, still return success (don't reveal email exists)
        echo json_encode(['success' => true, 'message' => 'If your email is registered, you will receive a password reset link']);
    }
    
} catch(PDOException $e) {
    error_log("Password reset error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'An error occurred. Please try again later.']);
}
?>