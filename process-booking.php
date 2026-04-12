<?php
// process-booking.php
session_start();

// Check if user is logged in
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header('Location: index.php');
    exit();
}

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
    die("Database connection failed: " . $e->getMessage());
}

// Get user data
try {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$user) {
        session_destroy();
        header('Location: index.php');
        exit();
    }
} catch(PDOException $e) {
    die("Error fetching user data: " . $e->getMessage());
}

// Try multiple possible paths for PHPMailer
$phpmailer_loaded = false;

// Check for PHPMailer in config folder (since you have email_config.php there)
if (file_exists(__DIR__ . '/config/PHPMailer/src/PHPMailer.php')) {
    require_once __DIR__ . '/config/PHPMailer/src/PHPMailer.php';
    require_once __DIR__ . '/config/PHPMailer/src/SMTP.php';
    require_once __DIR__ . '/config/PHPMailer/src/Exception.php';
    $phpmailer_loaded = true;
}
// Check for PHPMailer in root PHPMailer folder
elseif (file_exists(__DIR__ . '/PHPMailer/src/PHPMailer.php')) {
    require_once __DIR__ . '/PHPMailer/src/PHPMailer.php';
    require_once __DIR__ . '/PHPMailer/src/SMTP.php';
    require_once __DIR__ . '/PHPMailer/src/Exception.php';
    $phpmailer_loaded = true;
}
// Check for PHPMailer in vendor folder (Composer)
elseif (file_exists(__DIR__ . '/vendor/autoload.php')) {
    require_once __DIR__ . '/vendor/autoload.php';
    $phpmailer_loaded = true;
}
// Check for PHPMailer in root with different structure
elseif (file_exists(__DIR__ . '/PHPMailer/PHPMailer.php')) {
    require_once __DIR__ . '/PHPMailer/PHPMailer.php';
    require_once __DIR__ . '/PHPMailer/SMTP.php';
    require_once __DIR__ . '/PHPMailer/Exception.php';
    $phpmailer_loaded = true;
}
// Check for PHPMailer in includes folder
elseif (file_exists(__DIR__ . '/includes/PHPMailer/src/PHPMailer.php')) {
    require_once __DIR__ . '/includes/PHPMailer/src/PHPMailer.php';
    require_once __DIR__ . '/includes/PHPMailer/src/SMTP.php';
    require_once __DIR__ . '/includes/PHPMailer/src/Exception.php';
    $phpmailer_loaded = true;
}

// Include email configuration if it exists
if (file_exists(__DIR__ . '/config/email_config.php')) {
    require_once __DIR__ . '/config/email_config.php';
}

// Function to send email using PHPMailer
function sendBookingConfirmationEmail($to_email, $to_name, $booking_details) {
    global $phpmailer_loaded;
    
    if (!$phpmailer_loaded) {
        error_log("PHPMailer not found. Email not sent.");
        return false;
    }
    
    try {
        // Create PHPMailer instance
        $mail = new PHPMailer\PHPMailer\PHPMailer(true);
        
        // Server settings - Use constants if defined, otherwise use default
        $mail->isSMTP();
        $mail->Host       = defined('SMTP_HOST') ? SMTP_HOST : 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = defined('SMTP_USER') ? SMTP_USER : 'tuburan360@gmail.com';
        $mail->Password   = defined('SMTP_PASS') ? SMTP_PASS : 'your_app_password';
        $mail->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = defined('SMTP_PORT') ? SMTP_PORT : 587;
        
        // Recipients
        $from_email = defined('SMTP_FROM_EMAIL') ? SMTP_FROM_EMAIL : 'tuburan360@gmail.com';
        $from_name = defined('SMTP_FROM_NAME') ? SMTP_FROM_NAME : 'Tuburan 360';
        $mail->setFrom($from_email, $from_name);
        $mail->addAddress($to_email, $to_name);
        
        // Email content
        $mail->isHTML(true);
        $mail->Subject = 'Booking Confirmation - Tuburan 360';
        
        // Calculate nights
        $check_in = new DateTime($booking_details['check_in']);
        $check_out = new DateTime($booking_details['check_out']);
        $nights = $check_in->diff($check_out)->days;
        
        // Build email body
        $body = '
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title>Booking Confirmation</title>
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
                .booking-details {
                    background: #f9f3ea;
                    padding: 20px;
                    border-radius: 12px;
                    margin: 20px 0;
                    border-left: 4px solid #C4A27A;
                }
                .booking-details h3 {
                    color: #8B6B4D;
                    margin-top: 0;
                    margin-bottom: 15px;
                    font-size: 16px;
                }
                .detail-row {
                    display: flex;
                    justify-content: space-between;
                    padding: 8px 0;
                    border-bottom: 1px solid #e2d9cb;
                }
                .detail-label {
                    font-weight: 600;
                    color: #5D4A36;
                }
                .detail-value {
                    color: #8B6B4D;
                }
                .button {
                    display: inline-block;
                    padding: 12px 24px;
                    background: linear-gradient(135deg, #8B6B4D, #C4A27A);
                    color: #ffffff;
                    text-decoration: none;
                    border-radius: 50px;
                    margin: 20px 0;
                    font-weight: 600;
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
                @media (max-width: 600px) {
                    .email-body {
                        padding: 20px;
                    }
                    .detail-row {
                        flex-direction: column;
                        gap: 5px;
                    }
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
                        Dear <strong>' . htmlspecialchars($to_name) . '</strong>,
                    </div>
                    
                    <p>Thank you for choosing Tuburan 360! Your booking has been confirmed. We look forward to welcoming you.</p>
                    
                    <div class="booking-details">
                        <h3>📅 Booking Details</h3>
                        <div class="detail-row">
                            <span class="detail-label">Booking Number:</span>
                            <span class="detail-value">' . htmlspecialchars($booking_details['booking_number']) . '</span>
                        </div>
                        <div class="detail-row">
                            <span class="detail-label">Room:</span>
                            <span class="detail-value">' . htmlspecialchars($booking_details['room_name']) . '</span>
                        </div>
                        <div class="detail-row">
                            <span class="detail-label">Room Number:</span>
                            <span class="detail-value">' . htmlspecialchars($booking_details['room_number']) . '</span>
                        </div>
                        <div class="detail-row">
                            <span class="detail-label">Check-in Date:</span>
                            <span class="detail-value">' . date('F d, Y', strtotime($booking_details['check_in'])) . '</span>
                        </div>
                        <div class="detail-row">
                            <span class="detail-label">Check-out Date:</span>
                            <span class="detail-value">' . date('F d, Y', strtotime($booking_details['check_out'])) . '</span>
                        </div>
                        <div class="detail-row">
                            <span class="detail-label">Number of Nights:</span>
                            <span class="detail-value">' . $nights . ' night(s)</span>
                        </div>
                        <div class="detail-row">
                            <span class="detail-label">Guests:</span>
                            <span class="detail-value">' . htmlspecialchars($booking_details['guests']) . ' guest(s)</span>
                        </div>
                        <div class="detail-row">
                            <span class="detail-label">Total Amount:</span>
                            <span class="detail-value">₱' . number_format($booking_details['total_amount'], 2) . '</span>
                        </div>
                        <div class="detail-row">
                            <span class="detail-label">Payment Method:</span>
                            <span class="detail-value">' . ucfirst(str_replace('_', ' ', $booking_details['payment_method'])) . '</span>
                        </div>
                    </div>
                    
                    <div style="text-align: center;">
                        <a href="https://tuburan360.com/my-reservations.php" class="button">View My Bookings</a>
                    </div>
                    
                    <div style="font-size: 12px; color: #b7a483; margin-top: 20px; padding-top: 20px; border-top: 1px solid #f2e8dd;">
                        <p><strong>Important Information:</strong></p>
                        <p>• Check-in time: 2:00 PM | Check-out time: 12:00 PM</p>
                        <p>• Please present this confirmation upon arrival</p>
                        <p>• For cancellations or modifications, please contact us at least 7 days before check-in</p>
                    </div>
                </div>
                <div class="footer">
                    <p>&copy; ' . date('Y') . ' Tuburan 360. All rights reserved.</p>
                    <p>Brgy. Kabangkalan, Tuburan, Cebu</p>
                    <p>📞 +63 (19) 317-7254 | 📧 tuburan360@gmail.com</p>
                </div>
            </div>
        </body>
        </html>';
        
        $mail->Body = $body;
        $mail->AltBody = strip_tags(str_replace(['<br>', '</p>'], "\n", $body));
        
        $mail->send();
        return true;
        
    } catch(Exception $e) {
        error_log("Email sending failed: " . $e->getMessage());
        return false;
    }
}

// Check if form is submitted
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $pdo->beginTransaction();
        
        // Get form data
        $room_id = $_POST['room_id'] ?? null;
        $check_in = $_POST['check_in'] ?? null;
        $check_out = $_POST['check_out'] ?? null;
        $guests = $_POST['guests'] ?? $_POST['final_guests'] ?? null;
        $contact_number = $_POST['contact_number'] ?? null;
        $special_requests = $_POST['special_requests'] ?? null;
        $payment_method = $_POST['payment_method'] ?? 'cash';
        $gcash_number = $_POST['gcash_number'] ?? null;
        $gcash_name = $_POST['gcash_name'] ?? null;
        $gcash_reference = $_POST['gcash_reference'] ?? null;
        
        // Validate required fields
        if (!$room_id || !$check_in || !$check_out || !$guests) {
            throw new Exception("Missing required booking information");
        }
        
        // Get room details
        $room_stmt = $pdo->prepare("SELECT * FROM rooms WHERE id = ?");
        $room_stmt->execute([$room_id]);
        $room = $room_stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$room) {
            throw new Exception("Room not found");
        }
        
        // Check if room is available
        if ($room['is_available'] != 1) {
            throw new Exception("This room is no longer available for booking");
        }
        
        // Calculate total nights and amount
        $check_in_date = new DateTime($check_in);
        $check_out_date = new DateTime($check_out);
        $nights = $check_in_date->diff($check_out_date)->days;
        $total_amount = $room['price_per_night'] * $nights;
        
        // Generate reservation number
        $reservation_number = 'TUB' . strtoupper(uniqid()) . date('Ymd');
        
        // Insert reservation with status 'confirmed'
        $insert_stmt = $pdo->prepare("
            INSERT INTO reservations (
                reservation_number, user_id, room_id, check_in_date, check_out_date, 
                guests, total_nights, total_amount, payment_method, special_requests, 
                contact_phone, gcash_number, gcash_name, gcash_reference, status, created_at
            ) VALUES (
                ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'confirmed', NOW()
            )
        ");
        
        $insert_stmt->execute([
            $reservation_number,
            $_SESSION['user_id'],
            $room_id,
            $check_in,
            $check_out,
            $guests,
            $nights,
            $total_amount,
            $payment_method,
            $special_requests,
            $contact_number,
            $gcash_number,
            $gcash_name,
            $gcash_reference
        ]);
        
        $booking_id = $pdo->lastInsertId();
        
        // Update room availability to unavailable
        $update_room_stmt = $pdo->prepare("UPDATE rooms SET is_available = 0 WHERE id = ?");
        $update_room_stmt->execute([$room_id]);
        
        // Add notification for user in database
        $notif_stmt = $pdo->prepare("
            INSERT INTO notifications (user_id, booking_id, type, subject, message, sent_at) 
            VALUES (?, ?, 'booking_confirmed', 'Booking Confirmed', ?, NOW())
        ");
        $notif_message = "Your booking for " . $room['room_name'] . " has been confirmed! Booking #" . $reservation_number;
        $notif_stmt->execute([$_SESSION['user_id'], $booking_id, $notif_message]);
        
        // Send email confirmation
        $booking_details = [
            'booking_number' => $reservation_number,
            'room_name' => $room['room_name'],
            'room_number' => $room['room_number'],
            'check_in' => $check_in,
            'check_out' => $check_out,
            'guests' => $guests,
            'total_amount' => $total_amount,
            'payment_method' => $payment_method,
            'nights' => $nights
        ];
        
        $email_sent = sendBookingConfirmationEmail($user['email'], $user['full_name'], $booking_details);
        
        $pdo->commit();
        
        // Set success message based on email status
        if ($email_sent) {
            $_SESSION['booking_success'] = "Your booking has been confirmed! A confirmation email has been sent to " . $user['email'] . ". Booking #: " . $reservation_number;
        } else {
            $_SESSION['booking_success'] = "Your booking has been confirmed! Booking #: " . $reservation_number;
        }
        
        header('Location: my-reservations.php');
        exit();
        
    } catch(Exception $e) {
        if (isset($pdo)) {
            $pdo->rollBack();
        }
        $_SESSION['booking_error'] = "Booking failed: " . $e->getMessage();
        header('Location: rooms.php');
        exit();
    }
} else {
    header('Location: rooms.php');
    exit();
}
?>