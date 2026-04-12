<?php
// send-test-email.php
header('Content-Type: application/json');

// Include PHPMailer configuration
require_once __DIR__ . '/config/email_config.php';

$email = isset($_POST['email']) ? trim($_POST['email']) : '';

if (empty($email)) {
    echo json_encode(['success' => false, 'message' => 'Email address is required']);
    exit();
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['success' => false, 'message' => 'Invalid email format']);
    exit();
}

$subject = "Test Email from Tuburan 360";
$test_name = "Valued Guest";

$email_body = '
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Test Email - Tuburan 360</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            line-height: 1.6;
            color: #5D4A36;
            background-color: #f9f3ea;
            margin: 0;
            padding: 0;
        }
        .container {
            max-width: 600px;
            margin: 20px auto;
            background: white;
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 4px 15px rgba(139, 107, 77, 0.1);
            border: 1px solid #f2e8dd;
        }
        .header {
            background: linear-gradient(135deg, #8B6B4D, #C4A27A);
            padding: 30px;
            text-align: center;
            color: white;
        }
        .header h1 {
            margin: 0;
            font-size: 28px;
            font-family: "Playfair Display", serif;
        }
        .header p {
            margin: 10px 0 0;
            opacity: 0.9;
        }
        .content {
            padding: 30px;
        }
        .success-box {
            background: #d4edda;
            color: #155724;
            padding: 20px;
            border-radius: 12px;
            text-align: center;
            border-left: 4px solid #28a745;
            margin-bottom: 20px;
        }
        .success-box i {
            font-size: 2rem;
            margin-bottom: 10px;
        }
        .info-box {
            background: #f9f3ea;
            padding: 15px;
            border-radius: 12px;
            margin: 20px 0;
        }
        .footer {
            background: #f9f3ea;
            padding: 20px;
            text-align: center;
            font-size: 12px;
            color: #b7a483;
            border-top: 1px solid #f2e8dd;
        }
        .button {
            display: inline-block;
            padding: 10px 20px;
            background: linear-gradient(135deg, #8B6B4D, #C4A27A);
            color: white;
            text-decoration: none;
            border-radius: 50px;
            margin-top: 15px;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>TUBURAN 360</h1>
            <p>Restaurant & Sunset Viewdeck</p>
        </div>
        <div class="content">
            <div class="success-box">
                <i class="fas fa-check-circle"></i>
                <h2 style="margin: 10px 0;">✓ Email System Working!</h2>
                <p>Your PHPMailer configuration is set up correctly.</p>
            </div>
            
            <p>This is a test email to verify that the email system is working properly for Tuburan 360.</p>
            
            <div class="info-box">
                <h3><i class="fas fa-info-circle"></i> Test Details</h3>
                <p><strong>Sent to:</strong> ' . htmlspecialchars($email) . '</p>
                <p><strong>Sent at:</strong> ' . date('F j, Y, g:i a') . '</p>
                <p><strong>SMTP Server:</strong> smtp.gmail.com:587</p>
            </div>
            
            <p>If you received this email, your email system is working perfectly!</p>
            
            <div style="text-align: center;">
                <a href="http://localhost/360%20Booking%20System/dashboard.php" class="button">Visit Website</a>
            </div>
        </div>
        <div class="footer">
            <p>&copy; ' . date('Y') . ' Tuburan 360. All rights reserved.</p>
            <p>This is a test email. No action is required.</p>
        </div>
    </div>
</body>
</html>';

// Send email using your PHPMailer function
$result = sendEmailSMTP($email, $test_name, $subject, $email_body, true);

if ($result) {
    echo json_encode(['success' => true, 'message' => 'Test email sent successfully to ' . $email . '! Check your inbox (and spam folder).']);
} else {
    echo json_encode(['success' => false, 'message' => 'Failed to send email. Please check PHP error logs for details.']);
}
?>