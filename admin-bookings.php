<?php
// admin-bookings.php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Check if user is logged in and is admin
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true || $_SESSION['user_role'] !== 'admin') {
    header('Location: login.php');
    exit();
}

// Database configuration
$host = '127.0.0.1';
$port = '3307';
$dbname = 'booking_system';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;port=$port;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}

// Handle print request via AJAX
if (isset($_GET['get_receipt']) && is_numeric($_GET['get_receipt'])) {
    $booking_id = $_GET['get_receipt'];
    
    try {
        $stmt = $pdo->prepare("
            SELECT r.*, 
                   u.full_name, u.email, u.phone as user_phone,
                   rm.room_name, rm.room_number, rm.price_per_night, rm.size_sqm,
                   (SELECT image_url FROM room_images WHERE room_id = rm.id AND is_primary = 1 LIMIT 1) as room_image
            FROM reservations r
            JOIN users u ON r.user_id = u.id
            JOIN rooms rm ON r.room_id = rm.id
            WHERE r.id = ?
        ");
        $stmt->execute([$booking_id]);
        $booking = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$booking) {
            echo json_encode(['error' => 'Booking not found']);
            exit();
        }
        
        $check_in = new DateTime($booking['check_in_date']);
        $check_out = new DateTime($booking['check_out_date']);
        $nights = $check_in->diff($check_out)->days;
        
        // Return receipt HTML as JSON with minimalist design and logo
        ob_start();
        ?>
        <div class="print-receipt">
            <div class="print-header">
                <div class="print-logo">
                    <img src="img/logo.png" alt="Tuburan 360 Logo" onerror="this.style.display='none'; this.parentElement.innerHTML='<i class=\'fas fa-mountain\' style=\'font-size: 1.8rem; color: white;\'></i>';">
                </div>
                <h2>TUBURAN 360</h2>
                <p>Restaurant & Sunset Viewdeck</p>
                <p>Brgy. Kabangkalan, Tuburan, Cebu</p>
            </div>
            
            <div class="print-divider"></div>
            
            <div class="print-section">
                <div class="print-section-title">BOOKING INFORMATION</div>
                <div class="print-grid">
                    <div class="print-grid-item">
                        <span class="print-label">Booking Number</span>
                        <span class="print-value"><?php echo $booking['reservation_number']; ?></span>
                    </div>
                    <div class="print-grid-item">
                        <span class="print-label">Booking Date</span>
                        <span class="print-value"><?php echo date('F d, Y', strtotime($booking['created_at'])); ?></span>
                    </div>
                    <div class="print-grid-item">
                        <span class="print-label">Status</span>
                        <span class="print-value print-status"><?php echo ucfirst($booking['status'] == 'complete' ? 'Completed' : $booking['status']); ?></span>
                    </div>
                </div>
            </div>
            
            <div class="print-section">
                <div class="print-section-title">GUEST INFORMATION</div>
                <div class="print-grid">
                    <div class="print-grid-item">
                        <span class="print-label">Guest Name</span>
                        <span class="print-value"><?php echo htmlspecialchars($booking['full_name']); ?></span>
                    </div>
                    <div class="print-grid-item">
                        <span class="print-label">Email</span>
                        <span class="print-value"><?php echo $booking['email']; ?></span>
                    </div>
                    <div class="print-grid-item">
                        <span class="print-label">Phone</span>
                        <span class="print-value"><?php echo $booking['contact_phone'] ?: $booking['user_phone'] ?: 'N/A'; ?></span>
                    </div>
                </div>
            </div>
            
            <div class="print-section">
                <div class="print-section-title">ROOM DETAILS</div>
                <div class="print-grid">
                    <div class="print-grid-item">
                        <span class="print-label">Room</span>
                        <span class="print-value"><?php echo htmlspecialchars($booking['room_name']); ?> (Room <?php echo $booking['room_number']; ?>)</span>
                    </div>
                    <div class="print-grid-item">
                        <span class="print-label">Guests</span>
                        <span class="print-value"><?php echo $booking['guests']; ?> guest(s)</span>
                    </div>
                </div>
            </div>
            
            <div class="print-section">
                <div class="print-section-title">STAY DETAILS</div>
                <div class="print-grid">
                    <div class="print-grid-item">
                        <span class="print-label">Check-in</span>
                        <span class="print-value"><?php echo date('F d, Y', strtotime($booking['check_in_date'])); ?> <span class="print-time">(2:00 PM)</span></span>
                    </div>
                    <div class="print-grid-item">
                        <span class="print-label">Check-out</span>
                        <span class="print-value"><?php echo date('F d, Y', strtotime($booking['check_out_date'])); ?> <span class="print-time">(12:00 PM)</span></span>
                    </div>
                    <div class="print-grid-item">
                        <span class="print-label">Total Nights</span>
                        <span class="print-value"><?php echo $nights; ?> night(s)</span>
                    </div>
                </div>
            </div>
            
            <div class="print-divider"></div>
            
            <div class="print-section">
                <div class="print-section-title">PAYMENT SUMMARY</div>
                <div class="print-price-table">
                    <div class="print-price-row">
                        <span>Room Rate</span>
                        <span>₱<?php echo number_format($booking['price_per_night']); ?> × <?php echo $nights; ?> nights</span>
                    </div>
                    <div class="print-price-row print-price-total">
                        <span>Total Amount</span>
                        <span>₱<?php echo number_format($booking['total_amount'], 2); ?></span>
                    </div>
                </div>
            </div>
            
            <div class="print-divider"></div>
            
            <div class="print-footer">
                <p>Thank you for choosing Tuburan 360!</p>
                <p>For inquiries, please contact us at +63 (19) 317-7254 or tuburan360@gmail.com</p>
            </div>
        </div>
        <?php
        $receipt_html = ob_get_clean();
        
        echo json_encode(['success' => true, 'html' => $receipt_html, 'booking_number' => $booking['reservation_number']]);
        exit();
        
    } catch(PDOException $e) {
        echo json_encode(['error' => 'Error fetching booking: ' . $e->getMessage()]);
        exit();
    }
}

// Include PHPMailer configuration
require_once __DIR__ . '/config/email_config.php';

// ========== EMAIL FUNCTIONS ==========
function buildEmailTemplate($name, $subject, $message, $booking_details = []) {
    $html = '
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>' . htmlspecialchars($subject) . '</title>
        <style>
            body { font-family: Arial, sans-serif; line-height: 1.6; color: #5D4A36; background-color: #f9f3ea; margin: 0; padding: 0; }
            .email-container { max-width: 600px; margin: 20px auto; background: #ffffff; border-radius: 16px; overflow: hidden; box-shadow: 0 4px 15px rgba(139, 107, 77, 0.1); border: 1px solid #f2e8dd; }
            .email-header { background: linear-gradient(135deg, #8B6B4D, #C4A27A); padding: 30px 20px; text-align: center; }
            .email-header h1 { margin: 0; color: #ffffff; font-size: 28px; font-family: "Playfair Display", serif; }
            .email-header p { margin: 10px 0 0; color: rgba(255,255,255,0.9); font-size: 14px; }
            .email-body { padding: 30px; }
            .greeting { font-size: 18px; margin-bottom: 20px; color: #5D4A36; }
            .message-content { background: #f9f3ea; padding: 20px; border-radius: 12px; margin: 20px 0; border-left: 4px solid #C4A27A; }
            .booking-details { background: #f9f3ea; padding: 15px; border-radius: 12px; margin: 20px 0; }
            .booking-details h3 { color: #8B6B4D; margin-top: 0; margin-bottom: 15px; font-size: 16px; }
            .detail-row { display: flex; justify-content: space-between; padding: 8px 0; border-bottom: 1px solid #e2d9cb; }
            .detail-label { font-weight: 600; color: #5D4A36; }
            .detail-value { color: #8B6B4D; }
            .button { display: inline-block; padding: 12px 24px; background: linear-gradient(135deg, #8B6B4D, #C4A27A); color: #ffffff; text-decoration: none; border-radius: 50px; margin: 20px 0; font-weight: 600; }
            .footer { background: #f9f3ea; padding: 20px; text-align: center; font-size: 12px; color: #b7a483; border-top: 1px solid #f2e8dd; }
        </style>
    </head>
    <body>
        <div class="email-container">
            <div class="email-header"><h1>TUBURAN 360</h1><p>Restaurant & Sunset Viewdeck</p></div>
            <div class="email-body">
                <div class="greeting">Dear <strong>' . htmlspecialchars($name) . '</strong>,</div>
                <div class="message-content">' . nl2br(htmlspecialchars($message)) . '</div>';
    
    if (!empty($booking_details)) {
        $html .= '<div class="booking-details"><h3>Booking Details</h3>';
        if (isset($booking_details['booking_number'])) {
            $html .= '<div class="detail-row"><span class="detail-label">Booking Number:</span><span class="detail-value">' . htmlspecialchars($booking_details['booking_number']) . '</span></div>';
        }
        if (isset($booking_details['room_name'])) {
            $html .= '<div class="detail-row"><span class="detail-label">Room:</span><span class="detail-value">' . htmlspecialchars($booking_details['room_name']) . '</span></div>';
        }
        if (isset($booking_details['check_in'])) {
            $html .= '<div class="detail-row"><span class="detail-label">Check-in:</span><span class="detail-value">' . date('F d, Y', strtotime($booking_details['check_in'])) . '</span></div>';
        }
        if (isset($booking_details['check_out'])) {
            $html .= '<div class="detail-row"><span class="detail-label">Check-out:</span><span class="detail-value">' . date('F d, Y', strtotime($booking_details['check_out'])) . '</span></div>';
        }
        if (isset($booking_details['total_amount'])) {
            $html .= '<div class="detail-row"><span class="detail-label">Total Amount:</span><span class="detail-value">₱' . number_format($booking_details['total_amount'], 2) . '</span></div>';
        }
        $html .= '</div>';
    }
    
    $html .= '
                <div style="text-align: center;"><a href="https://tuburan360.com/dashboard.php" class="button">View My Bookings</a></div>
                <div style="font-size: 12px; color: #b7a483; margin-top: 20px; padding-top: 20px; border-top: 1px solid #f2e8dd;">
                    <p>If you have any questions, please contact us: 📞 +63 (19) 317-7254 | 📧 tuburan360@gmail.com</p>
                </div>
            </div>
            <div class="footer"><p>&copy; ' . date('Y') . ' Tuburan 360. All rights reserved.</p><p>Brgy. Kabangkalan, Tuburan, Cebu</p></div>
        </div>
    </body>
    </html>';
    
    return $html;
}

function sendEmailNotification($to_email, $to_name, $subject, $message, $booking_details = []) {
    $email_body = buildEmailTemplate($to_name, $subject, $message, $booking_details);
    return sendEmailSMTP($to_email, $to_name, $subject, $email_body, true);
}
// ========== END EMAIL FUNCTIONS ==========

// Handle all POST requests
$message = '';
$message_type = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    
    // Handle regular booking status updates
    if ($_POST['action'] === 'update_status') {
        $transactionActive = false;
        try {
            $pdo->beginTransaction();
            $transactionActive = true;
            
            $new_status = $_POST['status'];
            if ($new_status == 'completed') {
                $new_status = 'complete';
            }
            
            $stmt = $pdo->prepare("
                UPDATE reservations 
                SET status = :status, 
                    admin_notes = :admin_notes,
                    updated_at = NOW() 
                WHERE id = :id
            ");
            $stmt->execute([
                ':status' => $new_status,
                ':admin_notes' => $_POST['admin_notes'] ?? '',
                ':id' => $_POST['booking_id']
            ]);
            
            $user_stmt = $pdo->prepare("SELECT user_id FROM reservations WHERE id = ?");
            $user_stmt->execute([$_POST['booking_id']]);
            $booking_info = $user_stmt->fetch(PDO::FETCH_ASSOC);
            $user_id = $booking_info['user_id'];

            $user_name_stmt = $pdo->prepare("SELECT full_name, email FROM users WHERE id = ?");
            $user_name_stmt->execute([$user_id]);
            $user_data = $user_name_stmt->fetch(PDO::FETCH_ASSOC);
            
            $room_stmt = $pdo->prepare("
                SELECT rm.room_name, rm.room_number, r.check_in_date, r.check_out_date, r.total_amount, r.guests, r.reservation_number
                FROM reservations r
                JOIN rooms rm ON r.room_id = rm.id
                WHERE r.id = ?
            ");
            $room_stmt->execute([$_POST['booking_id']]);
            $room_details = $room_stmt->fetch(PDO::FETCH_ASSOC);
            
            $notif_stmt = $pdo->prepare("
                INSERT INTO notifications (user_id, booking_id, type, subject, message, sent_at) 
                VALUES (?, ?, 'status_update', 'Booking Status Updated', ?, NOW())
            ");
            
            $status_map = ['confirmed' => 'confirmed', 'complete' => 'complete', 'cancelled' => 'cancelled'];
            $display_status = $status_map[$new_status] ?? $new_status;
            $notif_message = "Your booking status has been updated to: " . ucfirst($display_status);
            
            if ($user_id) {
                $notif_stmt->execute([$user_id, $_POST['booking_id'], $notif_message]);
            }
            
            if (isset($_POST['send_notification']) && $_POST['send_notification'] == '1') {
                $booking_details = [
                    'booking_number' => $room_details['reservation_number'],
                    'room_name' => $room_details['room_name'],
                    'room_number' => $room_details['room_number'],
                    'check_in' => $room_details['check_in_date'],
                    'check_out' => $room_details['check_out_date'],
                    'total_amount' => $room_details['total_amount'],
                    'guests' => $room_details['guests']
                ];
                
                $email_subject = "Booking Status Update - " . ucfirst($display_status);
                $email_message = "Your booking (Booking #" . $room_details['reservation_number'] . ") has been " . ucfirst($display_status) . ".\n\n";
                if (!empty($_POST['admin_notes'])) {
                    $email_message .= "Admin Notes: " . $_POST['admin_notes'] . "\n\n";
                }
                $email_message .= "Thank you for choosing Tuburan 360!";
                
                sendEmailNotification(
                    $user_data['email'],
                    $user_data['full_name'],
                    $email_subject,
                    $email_message,
                    $booking_details
                );
            }
            
            $pdo->commit();
            $transactionActive = false;
            
            $_SESSION['message'] = "Booking status updated to " . ucfirst($display_status) . " successfully!";
            $_SESSION['message_type'] = "success";
            
        } catch(Exception $e) {
            if ($transactionActive) {
                $pdo->rollBack();
            }
            $_SESSION['message'] = "Error updating booking: " . $e->getMessage();
            $_SESSION['message_type'] = "error";
        }
        
        header('Location: admin-bookings.php');
        exit();
    }
    
    // Handle delete booking
    if ($_POST['action'] === 'delete_booking') {
        $transactionActive = false;
        try {
            $pdo->beginTransaction();
            $transactionActive = true;
            
            $booking_id = $_POST['booking_id'];
            
            $get_stmt = $pdo->prepare("
                SELECT r.*, u.full_name, u.email, rm.room_name, rm.room_number 
                FROM reservations r
                JOIN users u ON r.user_id = u.id
                JOIN rooms rm ON r.room_id = rm.id
                WHERE r.id = ?
            ");
            $get_stmt->execute([$booking_id]);
            $booking = $get_stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$booking) {
                throw new Exception("Booking not found");
            }
            
            if (!in_array($booking['status'], ['complete', 'cancelled'])) {
                throw new Exception("Only completed or cancelled bookings can be deleted");
            }
            
            $pdo->prepare("DELETE FROM notifications WHERE booking_id = ?")->execute([$booking_id]);
            $stmt = $pdo->prepare("DELETE FROM reservations WHERE id = ?");
            $stmt->execute([$booking_id]);
            
            $pdo->commit();
            $transactionActive = false;
            
            $_SESSION['message'] = "Booking #" . $booking['reservation_number'] . " has been deleted successfully!";
            $_SESSION['message_type'] = "success";
            
        } catch(Exception $e) {
            if ($transactionActive) {
                $pdo->rollBack();
            }
            $_SESSION['message'] = "Error deleting booking: " . $e->getMessage();
            $_SESSION['message_type'] = "error";
        }
        
        header('Location: admin-bookings.php');
        exit();
    }
    
    // Handle extension request approval/rejection
    if ($_POST['action'] === 'process_extension') {
        $transactionActive = false;
        try {
            $pdo->beginTransaction();
            $transactionActive = true;
            
            $request_id = $_POST['request_id'];
            $status = $_POST['status'];
            $admin_notes = $_POST['admin_notes'] ?? '';
            
            $get_stmt = $pdo->prepare("
                SELECT er.*, u.full_name, u.email, r.reservation_number, rm.room_name, rm.room_number, r.check_in_date, r.check_out_date as original_check_out
                FROM extension_requests er
                JOIN users u ON er.user_id = u.id
                JOIN reservations r ON er.reservation_id = r.id
                JOIN rooms rm ON r.room_id = rm.id
                WHERE er.id = ?
            ");
            $get_stmt->execute([$request_id]);
            $request = $get_stmt->fetch();
            
            if (!$request) {
                throw new Exception("Extension request not found");
            }
            
            if ($status === 'approved') {
                $update_stmt = $pdo->prepare("
                    UPDATE reservations 
                    SET check_out_date = ?,
                        total_nights = total_nights + ?,
                        total_amount = ?,
                        updated_at = NOW()
                    WHERE id = ?
                ");
                $update_stmt->execute([
                    $request['requested_check_out'],
                    $request['additional_nights'],
                    $request['new_total'],
                    $request['reservation_id']
                ]);
                
                $notif_stmt = $pdo->prepare("
                    INSERT INTO notifications (user_id, booking_id, type, subject, message, sent_at) 
                    VALUES (?, ?, 'extension_approved', 'Extension Request Approved', ?, NOW())
                ");
                $notif_message = "Your request to extend your stay has been approved. New check-out date: " . date('M d, Y', strtotime($request['requested_check_out'])) . ". Additional cost: ₱" . number_format($request['additional_cost'], 2);
                $notif_stmt->execute([$request['user_id'], $request['reservation_id'], $notif_message]);
                
                $booking_details = [
                    'booking_number' => $request['reservation_number'],
                    'room_name' => $request['room_name'],
                    'room_number' => $request['room_number'],
                    'check_in' => $request['check_in_date'],
                    'check_out' => $request['requested_check_out'],
                    'total_amount' => $request['new_total']
                ];
                
                $email_subject = "Extension Request Approved - Tuburan 360";
                $email_message = "Your request to extend your stay has been approved!\n\nNew check-out date: " . date('F d, Y', strtotime($request['requested_check_out'])) . "\nAdditional cost: ₱" . number_format($request['additional_cost'], 2) . "\n\nThank you for choosing Tuburan 360!";
                
                sendEmailNotification($request['email'], $request['full_name'], $email_subject, $email_message, $booking_details);
                
            } else {
                $notif_stmt = $pdo->prepare("
                    INSERT INTO notifications (user_id, booking_id, type, subject, message, sent_at) 
                    VALUES (?, ?, 'extension_rejected', 'Extension Request Rejected', ?, NOW())
                ");
                $notif_message = "Your request to extend your stay has been rejected. " . ($admin_notes ? "Reason: " . $admin_notes : "");
                $notif_stmt->execute([$request['user_id'], $request['reservation_id'], $notif_message]);
                
                $email_subject = "Extension Request Update - Tuburan 360";
                $email_message = "Your request to extend your stay has been reviewed.\n\nStatus: Rejected\n" . ($admin_notes ? "Reason: " . $admin_notes . "\n\n" : "") . "Please contact us if you have any questions.";
                
                sendEmailNotification($request['email'], $request['full_name'], $email_subject, $email_message, []);
            }
            
            $process_stmt = $pdo->prepare("UPDATE extension_requests SET status = ?, admin_notes = ?, processed_at = NOW() WHERE id = ?");
            $process_stmt->execute([$status, $admin_notes, $request_id]);
            
            $pdo->commit();
            $transactionActive = false;
            
            $_SESSION['message'] = "Extension request " . $status . " successfully!";
            $_SESSION['message_type'] = "success";
            
        } catch(Exception $e) {
            if ($transactionActive) {
                $pdo->rollBack();
            }
            $_SESSION['message'] = "Error: " . $e->getMessage();
            $_SESSION['message_type'] = "error";
        }
        
        header('Location: admin-bookings.php');
        exit();
    }
    
    // Handle cancellation request approval/rejection
    if ($_POST['action'] === 'process_cancellation') {
        $transactionActive = false;
        try {
            $pdo->beginTransaction();
            $transactionActive = true;
            
            $request_id = $_POST['request_id'];
            $status = $_POST['status'];
            $admin_notes = $_POST['admin_notes'] ?? '';
            
            $get_stmt = $pdo->prepare("
                SELECT cr.*, u.full_name, u.email, r.reservation_number, rm.room_name, rm.room_number, r.check_in_date, r.check_out_date
                FROM cancellation_requests cr
                JOIN users u ON cr.user_id = u.id
                JOIN reservations r ON cr.reservation_id = r.id
                JOIN rooms rm ON r.room_id = rm.id
                WHERE cr.id = ?
            ");
            $get_stmt->execute([$request_id]);
            $request = $get_stmt->fetch();
            
            if (!$request) {
                throw new Exception("Cancellation request not found");
            }
            
            if ($status === 'approved') {
                $update_stmt = $pdo->prepare("UPDATE reservations SET status = 'cancelled', updated_at = NOW() WHERE id = ?");
                $update_stmt->execute([$request['reservation_id']]);
                
                $notif_stmt = $pdo->prepare("
                    INSERT INTO notifications (user_id, booking_id, type, subject, message, sent_at) 
                    VALUES (?, ?, 'cancellation_approved', 'Cancellation Request Approved', ?, NOW())
                ");
                
                if ($request['cancellation_fee'] > 0) {
                    $notif_message = "Your cancellation request has been approved. A cancellation fee of ₱" . number_format($request['cancellation_fee'], 2) . " applies. Refund amount: ₱" . number_format($request['refund_amount'], 2);
                } else {
                    $notif_message = "Your cancellation request has been approved. Full refund of ₱" . number_format($request['original_amount'], 2) . " will be processed.";
                }
                
                $notif_stmt->execute([$request['user_id'], $request['reservation_id'], $notif_message]);
                
                $booking_details = [
                    'booking_number' => $request['reservation_number'],
                    'room_name' => $request['room_name'],
                    'room_number' => $request['room_number'],
                    'check_in' => $request['check_in_date'],
                    'check_out' => $request['check_out_date'],
                    'total_amount' => $request['original_amount']
                ];
                
                $email_subject = "Cancellation Request Approved - Tuburan 360";
                $email_message = "Your cancellation request has been approved.\n\n";
                if ($request['cancellation_fee'] > 0) {
                    $email_message .= "Cancellation Fee: ₱" . number_format($request['cancellation_fee'], 2) . "\nRefund Amount: ₱" . number_format($request['refund_amount'], 2) . "\n\n";
                } else {
                    $email_message .= "Full Refund: ₱" . number_format($request['original_amount'], 2) . " will be processed.\n\n";
                }
                $email_message .= "Thank you for choosing Tuburan 360!";
                
                sendEmailNotification($request['email'], $request['full_name'], $email_subject, $email_message, $booking_details);
                
            } else {
                $update_stmt = $pdo->prepare("UPDATE reservations SET status = 'confirmed' WHERE id = ?");
                $update_stmt->execute([$request['reservation_id']]);
                
                $notif_stmt = $pdo->prepare("
                    INSERT INTO notifications (user_id, booking_id, type, subject, message, sent_at) 
                    VALUES (?, ?, 'cancellation_rejected', 'Cancellation Request Rejected', ?, NOW())
                ");
                $notif_message = "Your cancellation request has been rejected. " . ($admin_notes ? "Reason: " . $admin_notes : "Please contact support for more information.");
                $notif_stmt->execute([$request['user_id'], $request['reservation_id'], $notif_message]);
                
                $email_subject = "Cancellation Request Update - Tuburan 360";
                $email_message = "Your cancellation request has been reviewed.\n\nStatus: Rejected\n" . ($admin_notes ? "Reason: " . $admin_notes . "\n\n" : "") . "Please contact us if you have any questions.";
                
                sendEmailNotification($request['email'], $request['full_name'], $email_subject, $email_message, []);
            }
            
            $process_stmt = $pdo->prepare("UPDATE cancellation_requests SET status = ?, admin_notes = ?, processed_at = NOW() WHERE id = ?");
            $process_stmt->execute([$status, $admin_notes, $request_id]);
            
            $pdo->commit();
            $transactionActive = false;
            
            $_SESSION['message'] = "Cancellation request " . $status . " successfully!";
            $_SESSION['message_type'] = "success";
            
        } catch(Exception $e) {
            if ($transactionActive) {
                $pdo->rollBack();
            }
            $_SESSION['message'] = "Error: " . $e->getMessage();
            $_SESSION['message_type'] = "error";
        }
        
        header('Location: admin-bookings.php');
        exit();
    }
    
    // Handle sending notifications
    if ($_POST['action'] === 'send_notification') {
        try {
            $pdo->exec("CREATE TABLE IF NOT EXISTS notifications (
                id INT AUTO_INCREMENT PRIMARY KEY,
                user_id INT NOT NULL,
                booking_id INT NULL,
                type VARCHAR(50) NOT NULL,
                subject VARCHAR(255) NOT NULL,
                message TEXT NOT NULL,
                sent_via VARCHAR(50) DEFAULT 'email',
                sent_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                is_read BOOLEAN DEFAULT FALSE,
                FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
                FOREIGN KEY (booking_id) REFERENCES reservations(id) ON DELETE SET NULL
            )");
            
            $stmt = $pdo->prepare("
                SELECT r.*, u.full_name, u.email, u.phone, rm.room_name, rm.room_number, r.reservation_number, r.check_in_date, r.check_out_date, r.total_amount, r.guests
                FROM reservations r
                JOIN users u ON r.user_id = u.id
                JOIN rooms rm ON r.room_id = rm.id
                WHERE r.id = ?
            ");
            $stmt->execute([$_POST['booking_id']]);
            $booking = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$booking) {
                throw new Exception("Booking not found");
            }
            
            $subject = $_POST['subject'] ?? "Booking " . ucfirst($_POST['notification_type']) . " - " . $booking['reservation_number'];
            $message_content = $_POST['notification_message'] ?? '';
            $sent_via = isset($_POST['send_email']) && isset($_POST['send_sms']) ? 'both' : 
                       (isset($_POST['send_email']) ? 'email' : 
                       (isset($_POST['send_sms']) ? 'sms' : 'email'));
            
            $notif_stmt = $pdo->prepare("
                INSERT INTO notifications (user_id, booking_id, type, subject, message, sent_via, sent_at) 
                VALUES (?, ?, ?, ?, ?, ?, NOW())
            ");
            $notif_stmt->execute([
                $booking['user_id'],
                $_POST['booking_id'],
                $_POST['notification_type'],
                $subject,
                $message_content,
                $sent_via
            ]);
            
            $email_sent = false;
            if (isset($_POST['send_email']) && $_POST['send_email'] == '1') {
                $booking_details = [
                    'booking_number' => $booking['reservation_number'],
                    'room_name' => $booking['room_name'],
                    'room_number' => $booking['room_number'],
                    'check_in' => $booking['check_in_date'],
                    'check_out' => $booking['check_out_date'],
                    'total_amount' => $booking['total_amount'],
                    'guests' => $booking['guests']
                ];
                
                $email_sent = sendEmailNotification(
                    $booking['email'],
                    $booking['full_name'],
                    $subject,
                    $message_content,
                    $booking_details
                );
            }
            
            if ($email_sent) {
                $_SESSION['message'] = "Notification sent successfully via Email!";
                $_SESSION['message_type'] = "success";
            } else {
                $_SESSION['message'] = "Notification saved to database successfully!";
                $_SESSION['message_type'] = "success";
            }
            
        } catch(Exception $e) {
            $_SESSION['message'] = "Error sending notification: " . $e->getMessage();
            $_SESSION['message_type'] = "error";
        }
        
        header('Location: admin-bookings.php');
        exit();
    }
}

// Get session messages if they exist
if (isset($_SESSION['message'])) {
    $message = $_SESSION['message'];
    $message_type = $_SESSION['message_type'];
    unset($_SESSION['message']);
    unset($_SESSION['message_type']);
}

// Get all bookings
try {
    $bookings = $pdo->query("
        SELECT r.*, 
               u.full_name, u.email, u.phone as user_phone,
               rm.room_name, rm.room_number, rm.price_per_night,
               (SELECT image_url FROM room_images WHERE room_id = rm.id AND is_primary = 1 LIMIT 1) as room_image,
               DATEDIFF(r.check_out_date, r.check_in_date) as nights,
               (SELECT COUNT(*) FROM notifications WHERE booking_id = r.id) as notification_count
        FROM reservations r
        JOIN users u ON r.user_id = u.id
        JOIN rooms rm ON r.room_id = rm.id
        ORDER BY 
            CASE r.status
                WHEN 'cancellation_requested' THEN 0
                WHEN 'pending' THEN 1
                WHEN 'confirmed' THEN 2
                WHEN 'complete' THEN 3
                WHEN 'cancelled' THEN 4
                ELSE 5
            END,
            r.created_at DESC
    ")->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    $bookings = [];
    error_log("Error fetching bookings: " . $e->getMessage());
}

// Get pending extension requests
try {
    $extension_requests = $pdo->query("
        SELECT er.*, 
               u.full_name, u.email,
               r.reservation_number, r.check_in_date, r.check_out_date as original_check_out,
               rm.room_name, rm.room_number
        FROM extension_requests er
        JOIN users u ON er.user_id = u.id
        JOIN reservations r ON er.reservation_id = r.id
        JOIN rooms rm ON r.room_id = rm.id
        WHERE er.status = 'pending'
        ORDER BY er.requested_at DESC
    ")->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    $extension_requests = [];
    error_log("Error fetching extension requests: " . $e->getMessage());
}

// Get pending cancellation requests
try {
    $cancellation_requests = $pdo->query("
        SELECT cr.*, 
               u.full_name, u.email,
               r.reservation_number, r.check_in_date, r.check_out_date,
               rm.room_name, rm.room_number
        FROM cancellation_requests cr
        JOIN users u ON cr.user_id = u.id
        JOIN reservations r ON cr.reservation_id = r.id
        JOIN rooms rm ON r.room_id = rm.id
        WHERE cr.status = 'pending'
        ORDER BY cr.requested_at DESC
    ")->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    $cancellation_requests = [];
    error_log("Error fetching cancellation requests: " . $e->getMessage());
}

// Get statistics
$stats = [
    'total' => count($bookings),
    'pending' => count(array_filter($bookings, function($b) { return $b['status'] == 'pending'; })),
    'confirmed' => count(array_filter($bookings, function($b) { return $b['status'] == 'confirmed'; })),
    'complete' => count(array_filter($bookings, function($b) { return $b['status'] == 'complete'; })),
    'cancelled' => count(array_filter($bookings, function($b) { return $b['status'] == 'cancelled'; })),
    'cancellation_requested' => count(array_filter($bookings, function($b) { return $b['status'] == 'cancellation_requested'; })),
    'extension_requests' => count($extension_requests),
    'cancellation_requests' => count($cancellation_requests)
];

// Get actual user count
try {
    $user_count_stmt = $pdo->query("SELECT COUNT(*) FROM users WHERE role != 'admin' OR role IS NULL");
    $total_users = $user_count_stmt->fetchColumn();
} catch(PDOException $e) {
    $total_users = 0;
}

// Get pending users
$pending_users = 0;
try {
    $columns = $pdo->query("SHOW COLUMNS FROM users LIKE 'status'");
    if ($columns->rowCount() > 0) {
        $pending_users_stmt = $pdo->query("SELECT COUNT(*) FROM users WHERE status = 'pending'");
        $pending_users = $pending_users_stmt->fetchColumn();
    }
} catch(PDOException $e) {}

try {
    $columns = $pdo->query("SHOW COLUMNS FROM users LIKE 'email_verified'");
    if ($columns->rowCount() > 0) {
        $unverified_stmt = $pdo->query("SELECT COUNT(*) FROM users WHERE email_verified = 0");
        $unverified_users = $unverified_stmt->fetchColumn();
        $pending_users = max($pending_users, $unverified_users);
    }
} catch(PDOException $e) {}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin · Manage Bookings</title>
    <link rel="icon" type="image/png" href="img/logo.png">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Inter', sans-serif; }
        :root {
            --brown-50: #fdf8f3; --brown-100: #f9f3ea; --brown-200: #f2e8dd;
            --brown-300: #e2d9cb; --brown-400: #d9c3a6; --brown-500: #b7a483;
            --brown-600: #b48b5a; --brown-700: #8B6B4D; --brown-800: #5D4A36;
            --gray-50: #f9fafb; --gray-100: #f3f4f6; --gray-200: #e5e7eb;
            --danger: #ef4444; --danger-dark: #dc2626; --success: #10b981;
            --warning: #f59e0b; --info: #3b82f6; --orange: #f97316;
            --sidebar-width: 280px;
        }
        body { background: var(--gray-50); min-height: 100vh; display: flex; }
        .sidebar { width: var(--sidebar-width); background: white; position: fixed; left: 0; top: 0; bottom: 0; overflow-y: auto; transition: all 0.3s ease; z-index: 1000; box-shadow: 2px 0 20px rgba(139, 107, 77, 0.08); border-right: 1px solid var(--brown-200); }
        .sidebar-header { padding: 2rem 1.5rem; border-bottom: 1px solid var(--brown-200); display: flex; align-items: center; gap: 12px; }
        .sidebar-logo { width: 45px; height: 45px; border-radius: 12px; overflow: hidden; }
        .sidebar-logo img { width: 100%; height: 100%; object-fit: cover; }
        .sidebar-header h2 { font-size: 1.3rem; font-weight: 700; color: var(--brown-800); line-height: 1.2; }
        .sidebar-header span { font-size: 0.7rem; color: var(--brown-500); display: block; font-weight: 400; }
        .nav-menu { padding: 1.5rem 0; }
        .nav-item { list-style: none; }
        .nav-link { display: flex; align-items: center; gap: 1rem; padding: 0.8rem 1.5rem; color: var(--brown-600); text-decoration: none; transition: all 0.3s; margin: 0.2rem 0.8rem; border-radius: 10px; font-weight: 500; }
        .nav-link:hover { background: var(--brown-100); color: var(--brown-800); }
        .nav-link.active { background: var(--brown-100); color: var(--brown-800); border-left: 3px solid var(--brown-600); }
        .nav-link i { width: 24px; font-size: 1.2rem; color: var(--brown-500); }
        .nav-link .badge { background: var(--brown-200); color: var(--brown-700); padding: 0.2rem 0.6rem; border-radius: 20px; font-size: 0.7rem; font-weight: 600; }
        .nav-divider { height: 1px; background: var(--brown-200); margin: 1rem 1.5rem; }
        .main-content { flex: 1; margin-left: var(--sidebar-width); padding: 2rem; transition: all 0.3s ease; }
        .top-bar { background: white; border-radius: 16px; padding: 1rem 2rem; margin-bottom: 2rem; display: flex; justify-content: space-between; align-items: center; box-shadow: 0 2px 10px rgba(139, 107, 77, 0.05); border: 1px solid var(--brown-200); }
        .page-title h1 { color: var(--brown-800); font-size: 1.3rem; font-weight: 600; display: flex; align-items: center; gap: 10px; }
        .page-title .subtitle { font-size: 0.85rem; color: var(--brown-500); margin-top: 0.2rem; }
        .top-bar-actions { display: flex; align-items: center; gap: 1rem; }
        .date-display { background: var(--brown-50); padding: 0.5rem 1.5rem; border-radius: 40px; color: var(--brown-700); font-size: 0.9rem; display: flex; align-items: center; gap: 8px; border: 1px solid var(--brown-200); }
        .btn { padding: 0.6rem 1.2rem; border-radius: 8px; text-decoration: none; font-weight: 500; transition: all 0.3s; display: inline-flex; align-items: center; gap: 0.5rem; border: none; cursor: pointer; font-size: 0.9rem; }
        .btn-primary { background: var(--brown-600); color: white; }
        .btn-primary:hover { background: var(--brown-700); transform: translateY(-2px); }
        .btn-secondary { background: var(--brown-100); color: var(--brown-800); border: 1px solid var(--brown-200); }
        .btn-secondary:hover { background: var(--brown-200); transform: translateY(-2px); }
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(160px, 1fr)); gap: 1rem; margin-bottom: 2rem; }
        .stat-card { background: white; padding: 1.5rem; border-radius: 16px; text-align: center; box-shadow: 0 2px 10px rgba(139, 107, 77, 0.05); border: 1px solid var(--brown-200); border-left: 4px solid transparent; cursor: pointer; transition: all 0.3s; }
        .stat-card:hover { transform: translateY(-3px); box-shadow: 0 8px 20px rgba(139, 107, 77, 0.1); }
        .stat-card.active { background: var(--brown-50); border-left-width: 6px; }
        .stat-card h3 { color: var(--brown-600); font-size: 0.85rem; margin-bottom: 0.5rem; text-transform: uppercase; letter-spacing: 0.5px; }
        .stat-card .number { font-size: 1.8rem; font-weight: 700; color: var(--brown-800); }
        .stat-card.total { border-left-color: var(--brown-500); }
        .stat-card.confirmed { border-left-color: var(--success); }
        .stat-card.complete { border-left-color: var(--info); }
        .stat-card.cancelled { border-left-color: var(--danger); }
        .search-bar { background: white; padding: 1rem 1.5rem; border-radius: 50px; margin-bottom: 2rem; display: flex; align-items: center; gap: 1rem; flex-wrap: wrap; border: 1px solid var(--brown-200); }
        .search-icon { color: var(--brown-400); font-size: 1.2rem; }
        .search-input { flex: 1; border: none; padding: 0.5rem; font-size: 1rem; min-width: 250px; color: var(--brown-800); }
        .search-input:focus { outline: none; }
        .search-clear { color: var(--brown-400); cursor: pointer; padding: 0.5rem; }
        .search-clear:hover { color: var(--danger); }
        .active-filters { display: flex; gap: 0.5rem; flex-wrap: wrap; margin-bottom: 1rem; }
        .filter-badge { background: var(--brown-100); color: var(--brown-800); padding: 0.4rem 1rem; border-radius: 30px; font-size: 0.85rem; display: flex; align-items: center; gap: 0.5rem; border: 1px solid var(--brown-200); }
        .filter-badge i { cursor: pointer; }
        .filter-badge i:hover { color: var(--danger); }
        .results-info { display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem; color: var(--brown-600); }
        .results-count { background: white; padding: 0.5rem 1.5rem; border-radius: 30px; font-size: 0.9rem; border: 1px solid var(--brown-200); }
        .results-count strong { color: var(--brown-800); font-size: 1.1rem; }
        .bookings-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(400px, 1fr)); gap: 1.5rem; }
        .booking-card { background: white; border-radius: 16px; overflow: hidden; border: 1px solid var(--brown-200); border-left: 4px solid transparent; transition: all 0.3s; }
        .booking-card:hover { transform: translateY(-5px); box-shadow: 0 8px 20px rgba(139, 107, 77, 0.1); }
        .booking-card.pending { border-left-color: var(--warning); }
        .booking-card.confirmed { border-left-color: var(--success); }
        .booking-card.complete { border-left-color: var(--info); }
        .booking-card.cancelled { border-left-color: var(--danger); }
        .booking-card.cancellation_requested { border-left-color: var(--orange); }
        .booking-header { padding: 1.5rem; background: var(--brown-50); display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.5rem; border-bottom: 1px solid var(--brown-200); }
        .booking-number { font-weight: 600; color: var(--brown-800); font-size: 1rem; }
        .booking-status { padding: 0.3rem 1rem; border-radius: 40px; font-size: 0.8rem; font-weight: 500; }
        .status-pending { background: #fff3cd; color: #856404; }
        .status-confirmed { background: #d4edda; color: #155724; }
        .status-complete { background: #cce5ff; color: #004085; }
        .status-cancelled { background: #f8d7da; color: #721c24; }
        .status-cancellation_requested { background: #fff3e0; color: #ff9800; }
        .booking-body { padding: 1.5rem; }
        .room-info { display: flex; gap: 1rem; margin-bottom: 1rem; }
        .room-image { width: 80px; height: 80px; border-radius: 10px; background-size: cover; background-position: center; flex-shrink: 0; border: 1px solid var(--brown-200); }
        .room-details h3 { color: var(--brown-800); margin-bottom: 0.3rem; font-size: 1.1rem; }
        .customer-info { background: var(--brown-50); padding: 1rem; border-radius: 12px; margin: 1rem 0; }
        .customer-info p { margin: 0.3rem 0; color: var(--brown-700); font-size: 0.9rem; }
        .customer-info i { color: var(--brown-500); width: 20px; }
        .booking-dates { display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; margin: 1rem 0; }
        .date-box { background: var(--brown-50); padding: 0.8rem; border-radius: 10px; text-align: center; }
        .date-box .label { font-size: 0.8rem; color: var(--brown-500); margin-bottom: 0.2rem; }
        .date-box .value { font-weight: 600; color: var(--brown-800); }
        .payment-method { display: inline-flex; align-items: center; gap: 0.3rem; padding: 0.3rem 0.8rem; background: var(--brown-100); border-radius: 30px; font-size: 0.8rem; color: var(--brown-800); margin: 0.5rem 0; border: 1px solid var(--brown-200); }
        .booking-price { display: flex; justify-content: space-between; align-items: center; margin: 1rem 0; padding: 1rem 0; border-top: 1px solid var(--brown-200); }
        .price-amount { font-size: 1.3rem; font-weight: 700; color: var(--brown-800); }
        .price-amount small { font-size: 0.8rem; font-weight: 400; color: var(--brown-500); }
        
        /* Consistent Button Styles */
        .booking-actions { display: flex; gap: 0.5rem; margin-top: 1rem; flex-wrap: wrap; }
        .booking-actions button, .booking-actions a { 
            flex: 1; 
            min-width: 90px; 
            padding: 0.6rem; 
            border: none; 
            border-radius: 8px; 
            cursor: pointer; 
            font-weight: 500; 
            transition: all 0.3s; 
            text-align: center; 
            text-decoration: none; 
            font-size: 0.85rem; 
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
        }
        .btn-confirm { background: var(--success); color: white; }
        .btn-confirm:hover { background: #0d9488; transform: translateY(-2px); }
        .btn-complete { background: var(--info); color: white; }
        .btn-complete:hover { background: #2563eb; transform: translateY(-2px); }
        .btn-cancel { background: var(--danger); color: white; }
        .btn-cancel:hover { background: var(--danger-dark); transform: translateY(-2px); }
        .btn-delete { background: white; color: var(--danger); border: 1px solid var(--brown-200); }
        .btn-delete:hover { background: #fee2e2; border-color: var(--danger); transform: translateY(-2px); }
        .btn-print { background: var(--info); color: white; }
        .btn-print:hover { background: #2563eb; transform: translateY(-2px); }
        .btn-notify { background: var(--brown-400); color: white; }
        .btn-notify:hover { background: var(--brown-500); transform: translateY(-2px); }
        .btn-view { background: var(--brown-100); color: var(--brown-800); border: 1px solid var(--brown-200); }
        .btn-view:hover { background: var(--brown-200); transform: translateY(-2px); }
        .btn-disabled { opacity: 0.7; cursor: default; }
        .btn-disabled:hover { transform: none; }
        
        .notification-count { margin-top: 0.5rem; text-align: right; font-size: 0.8rem; color: var(--brown-500); }
        .no-results { grid-column: 1 / -1; text-align: center; padding: 3rem; background: white; border-radius: 16px; border: 1px solid var(--brown-200); }
        .no-results i { font-size: 3rem; color: var(--brown-400); margin-bottom: 1rem; }
        .modal { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1000; overflow-y: auto; padding: 2rem; }
        .modal-content { background: white; max-width: 700px; margin: 2rem auto; padding: 2rem; border-radius: 24px; position: relative; animation: modalSlideIn 0.3s ease; border: 1px solid var(--brown-200); max-height: 90vh; overflow-y: auto; }
        @keyframes modalSlideIn { from { transform: translateY(-50px); opacity: 0; } to { transform: translateY(0); opacity: 1; } }
        .modal-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem; padding-bottom: 1rem; border-bottom: 1px solid var(--brown-200); }
        .modal-header h2 { color: var(--brown-800); font-size: 1.3rem; display: flex; align-items: center; gap: 0.5rem; }
        .close-modal { font-size: 1.5rem; cursor: pointer; color: var(--brown-400); transition: all 0.3s; width: 36px; height: 36px; display: flex; align-items: center; justify-content: center; border-radius: 50%; }
        .close-modal:hover { background: var(--brown-100); color: var(--brown-600); }
        
        /* Request Cards Styles */
        .requests-section { margin-bottom: 2rem; }
        .requests-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem; }
        .requests-header h2 { color: var(--brown-800); font-size: 1.3rem; display: flex; align-items: center; gap: 0.5rem; }
        .badge-count { background: var(--orange); color: white; padding: 0.2rem 0.6rem; border-radius: 20px; font-size: 0.8rem; font-weight: 600; }
        .requests-grid { display: grid; gap: 1rem; grid-template-columns: repeat(auto-fill, minmax(400px, 1fr)); }
        .request-card { background: white; border-radius: 16px; overflow: hidden; border: 1px solid var(--brown-200); border-left: 4px solid transparent; transition: all 0.3s; }
        .request-card:hover { transform: translateY(-3px); box-shadow: 0 8px 20px rgba(139, 107, 77, 0.1); }
        .request-card.extension { border-left-color: var(--orange); }
        .request-card.cancellation { border-left-color: var(--danger); }
        .request-header { padding: 1rem 1.5rem; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.5rem; border-bottom: 1px solid var(--brown-200); }
        .request-header.extension-bg { background: #fff7ed; }
        .request-header.cancellation-bg { background: #fef2f2; }
        .request-number { font-weight: 600; color: var(--brown-800); }
        .request-status { padding: 0.3rem 1rem; border-radius: 40px; font-size: 0.75rem; font-weight: 500; background: #fff3e0; color: #ff9800; }
        .request-body { padding: 1.5rem; }
        .request-details { background: var(--brown-50); padding: 1rem; border-radius: 12px; margin: 1rem 0; }
        .request-details p { margin: 0.5rem 0; color: var(--brown-700); font-size: 0.9rem; }
        .request-details strong { color: var(--brown-800); }
        
        /* Minimalist Print Receipt Styles */
        .print-receipt {
            font-family: 'Inter', sans-serif;
            color: #2c3e2f;
            line-height: 1.5;
        }
        .print-header {
            text-align: center;
            margin-bottom: 2rem;
        }
        .print-logo {
            width: 60px;
            height: 60px;
            margin: 0 auto 1rem;
            border-radius: 12px;
            overflow: hidden;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .print-logo img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        .print-header h2 {
            font-size: 1.5rem;
            font-weight: 600;
            color: #5D4A36;
            letter-spacing: 1px;
            margin-bottom: 0.25rem;
        }
        .print-header p {
            font-size: 0.8rem;
            color: #b7a483;
        }
        .print-divider {
            height: 1px;
            background: linear-gradient(90deg, transparent, #f2e8dd, transparent);
            margin: 1.5rem 0;
        }
        .print-section {
            margin-bottom: 1.5rem;
        }
        .print-section-title {
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: #b7a483;
            margin-bottom: 1rem;
            padding-bottom: 0.5rem;
            border-bottom: 1px solid #f2e8dd;
        }
        .print-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 1rem;
        }
        .print-grid-item {
            display: flex;
            flex-direction: column;
            gap: 0.25rem;
        }
        .print-label {
            font-size: 0.7rem;
            font-weight: 500;
            color: #b7a483;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .print-value {
            font-size: 0.9rem;
            font-weight: 500;
            color: #5D4A36;
        }
        .print-time {
            font-size: 0.75rem;
            font-weight: 400;
            color: #b7a483;
        }
        .print-status {
            display: inline-block;
            padding: 0.2rem 0.6rem;
            background: #e8f5e9;
            color: #2e7d32;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 500;
        }
        .print-price-table {
            background: #f9f3ea;
            border-radius: 12px;
            padding: 1rem;
        }
        .print-price-row {
            display: flex;
            justify-content: space-between;
            padding: 0.5rem 0;
            font-size: 0.85rem;
            color: #5D4A36;
        }
        .print-price-total {
            border-top: 1px solid #e2d9cb;
            margin-top: 0.5rem;
            padding-top: 0.75rem;
            font-weight: 700;
            font-size: 1rem;
            color: #8B6B4D;
        }
        .print-footer {
            text-align: center;
            margin-top: 2rem;
            padding-top: 1rem;
            border-top: 1px solid #f2e8dd;
            font-size: 0.7rem;
            color: #b7a483;
        }
        .print-footer p {
            margin: 0.25rem 0;
        }
        .print-modal-btn {
            background: var(--info);
            color: white;
            border: none;
            padding: 0.8rem;
            border-radius: 10px;
            cursor: pointer;
            font-weight: 500;
            transition: all 0.3s;
            margin-top: 1.5rem;
            width: 100%;
            font-size: 0.9rem;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
        }
        .print-modal-btn:hover {
            background: #2563eb;
            transform: translateY(-2px);
        }
        
        .form-group { margin-bottom: 1.5rem; }
        .form-group label { display: block; margin-bottom: 0.5rem; color: var(--brown-800); font-weight: 500; font-size: 0.9rem; }
        .form-control { width: 100%; padding: 0.8rem; border: 1px solid var(--brown-200); border-radius: 8px; font-size: 0.95rem; transition: all 0.3s; color: var(--brown-800); }
        .form-control:focus { outline: none; border-color: var(--brown-400); box-shadow: 0 0 0 3px rgba(180, 139, 90, 0.1); }
        textarea.form-control { resize: vertical; min-height: 100px; }
        .checkbox-group { display: flex; gap: 1.5rem; margin: 0.5rem 0; flex-wrap: wrap; }
        .checkbox-group label { display: flex; align-items: center; gap: 0.5rem; cursor: pointer; color: var(--brown-700); font-weight: 400; }
        .alert { padding: 1rem; border-radius: 8px; margin-bottom: 1rem; display: flex; align-items: center; gap: 0.5rem; border-left: 4px solid; animation: slideIn 0.3s ease; }
        .alert-success { background: #d4edda; color: #155724; border-left-color: var(--success); }
        .alert-error { background: #fee; color: #c62828; border-left-color: var(--danger); }
        @keyframes slideIn { from { transform: translateY(-20px); opacity: 0; } to { transform: translateY(0); opacity: 1; } }
        .menu-toggle { display: none; position: fixed; top: 1rem; left: 1rem; z-index: 1001; background: white; border: 1px solid var(--brown-200); padding: 0.5rem 1rem; border-radius: 8px; color: var(--brown-700); cursor: pointer; font-size: 1.2rem; }
        @media (max-width: 1024px) { .sidebar { transform: translateX(-100%); } .sidebar.show { transform: translateX(0); } .main-content { margin-left: 0; } .menu-toggle { display: block; } }
        @media (max-width: 768px) { .main-content { padding: 1rem; padding-top: 4rem; } .top-bar { flex-direction: column; gap: 1rem; text-align: center; } .stats-grid { grid-template-columns: repeat(2, 1fr); } .bookings-grid { grid-template-columns: 1fr; } .requests-grid { grid-template-columns: 1fr; } .booking-actions { flex-direction: column; } .booking-actions button, .booking-actions a { width: 100%; } .modal-content { padding: 1.5rem; margin: 1rem; } .print-grid { grid-template-columns: 1fr; } }
    </style>
</head>
<body>
    <button class="menu-toggle" id="menuToggle" onclick="toggleSidebar()"><i class="fas fa-bars"></i></button>

    <div class="sidebar" id="sidebar">
        <div class="sidebar-header">
            <div class="sidebar-logo"><img src="img/logo.png" alt="Tuburan 360 Logo" onerror="this.style.display='none'; this.parentElement.innerHTML='<i class=\'fas fa-mountain\' style=\'font-size: 2rem; color: var(--brown-600);\'></i>';"></div>
            <h2>TUBURAN 360 <span>Admin Panel</span></h2>
        </div>
        <ul class="nav-menu">
            <li class="nav-item"><a href="admin-dashboard.php" class="nav-link"><i class="fas fa-home"></i><span>Dashboard</span></a></li>
            <li class="nav-item"><a href="admin-bookings.php" class="nav-link active"><i class="fas fa-calendar-check"></i><span>Bookings</span><span class="badge"><?php echo $stats['pending']; ?></span></a></li>
            <li class="nav-item"><a href="admin-rooms.php" class="nav-link"><i class="fas fa-bed"></i><span>Rooms</span></a></li>
            <li class="nav-item"><a href="admin-room-gallery.php" class="nav-link"><i class="fas fa-images"></i><span>Room Gallery</span></a></li>
            <li class="nav-item"><a href="admin-users.php" class="nav-link"><i class="fas fa-users"></i><span>Users</span><?php if ($pending_users > 0): ?><span class="badge" style="background: var(--orange);"><?php echo $total_users; ?> (<?php echo $pending_users; ?> pending)</span><?php else: ?><span class="badge"><?php echo $total_users; ?></span><?php endif; ?></a></li>
            <div class="nav-divider"></div>
            <li class="nav-item"><a href="logout.php" class="nav-link" style="color: var(--danger);"><i class="fas fa-sign-out-alt" style="color: var(--danger);"></i><span>Logout</span></a></li>
        </ul>
    </div>

    <div class="main-content">
        <div class="top-bar">
            <div class="page-title">
                <h1><i class="fas fa-calendar-check"></i> Manage Bookings</h1>
                <div class="subtitle">View and manage all customer reservations</div>
            </div>
            <div class="top-bar-actions">
                <div class="date-display"><i class="fas fa-calendar-alt"></i><?php echo date('l, F j, Y'); ?></div>
                <a href="admin-dashboard.php" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Dashboard</a>
            </div>
        </div>

        <?php if ($message): ?>
            <div class="alert alert-<?php echo $message_type; ?>">
                <i class="fas <?php echo $message_type == 'success' ? 'fa-check-circle' : 'fa-exclamation-circle'; ?>"></i>
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <!-- Statistics Cards - PENDING REMOVED -->
        <div class="stats-grid">
            <div class="stat-card total" onclick="filterByStatus('all')" id="stat-all"><h3>Total Bookings</h3><div class="number"><?php echo $stats['total']; ?></div></div>
            <div class="stat-card confirmed" onclick="filterByStatus('confirmed')" id="stat-confirmed"><h3>Confirmed</h3><div class="number"><?php echo $stats['confirmed']; ?></div></div>
            <div class="stat-card complete" onclick="filterByStatus('complete')" id="stat-complete"><h3>Completed</h3><div class="number"><?php echo $stats['complete']; ?></div></div>
            <div class="stat-card cancelled" onclick="filterByStatus('cancelled')" id="stat-cancelled"><h3>Cancelled</h3><div class="number"><?php echo $stats['cancelled']; ?></div></div>
            <?php if ($stats['extension_requests'] > 0): ?>
            <div class="stat-card" style="border-left-color: var(--orange);" onclick="scrollToExtensions()"><h3>Extension Requests</h3><div class="number" style="color: var(--orange);"><?php echo $stats['extension_requests']; ?></div></div>
            <?php endif; ?>
            <?php if ($stats['cancellation_requests'] > 0): ?>
            <div class="stat-card" style="border-left-color: var(--danger);" onclick="scrollToCancellations()"><h3>Cancellation Requests</h3><div class="number" style="color: var(--danger);"><?php echo $stats['cancellation_requests']; ?></div></div>
            <?php endif; ?>
        </div>

        <!-- Pending Extension Requests Section -->
        <?php if (!empty($extension_requests)): ?>
        <div class="requests-section" id="extensionRequestsSection">
            <div class="requests-header">
                <h2><i class="fas fa-calendar-plus"></i> Pending Extension Requests <span class="badge-count"><?php echo count($extension_requests); ?></span></h2>
            </div>
            <div class="requests-grid">
                <?php foreach ($extension_requests as $request): ?>
                <div class="request-card extension">
                    <div class="request-header extension-bg">
                        <span class="request-number"><i class="fas fa-calendar-plus"></i> Request #<?php echo $request['id']; ?></span>
                        <span class="request-status">Pending Review</span>
                    </div>
                    <div class="request-body">
                        <div class="customer-info">
                            <p><i class="fas fa-user"></i> <strong><?php echo htmlspecialchars($request['full_name']); ?></strong></p>
                            <p><i class="fas fa-envelope"></i> <?php echo htmlspecialchars($request['email']); ?></p>
                            <p><i class="fas fa-hashtag"></i> Booking: <?php echo $request['reservation_number']; ?></p>
                            <p><i class="fas fa-bed"></i> Room: <?php echo htmlspecialchars($request['room_name']); ?> (<?php echo $request['room_number']; ?>)</p>
                        </div>
                        <div class="booking-dates">
                            <div class="date-box">
                                <div class="label">Original Check-out</div>
                                <div class="value"><?php echo date('M d, Y', strtotime($request['original_check_out'])); ?></div>
                            </div>
                            <div class="date-box" style="background: #fff3e0;">
                                <div class="label">Requested Check-out</div>
                                <div class="value" style="color: var(--orange);"><?php echo date('M d, Y', strtotime($request['requested_check_out'])); ?></div>
                            </div>
                        </div>
                        <div class="request-details">
                            <p><strong><i class="fas fa-moon"></i> Additional Nights:</strong> <?php echo $request['additional_nights']; ?> nights</p>
                            <p><strong><i class="fas fa-tag"></i> Additional Cost:</strong> ₱<?php echo number_format($request['additional_cost'], 2); ?></p>
                            <p><strong><i class="fas fa-calculator"></i> New Total:</strong> ₱<?php echo number_format($request['new_total'], 2); ?></p>
                            <?php if (!empty($request['reason'])): ?>
                                <p><strong><i class="fas fa-comment"></i> Reason:</strong> <?php echo htmlspecialchars($request['reason']); ?></p>
                            <?php endif; ?>
                        </div>
                        <div class="booking-actions">
                            <button class="btn-confirm" onclick="processExtensionRequest(<?php echo $request['id']; ?>, 'approved')">
                                <i class="fas fa-check"></i> Approve Extension
                            </button>
                            <button class="btn-cancel" onclick="processExtensionRequest(<?php echo $request['id']; ?>, 'rejected')">
                                <i class="fas fa-times"></i> Reject
                            </button>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- Pending Cancellation Requests Section -->
        <?php if (!empty($cancellation_requests)): ?>
        <div class="requests-section" id="cancellationRequestsSection">
            <div class="requests-header">
                <h2><i class="fas fa-calendar-times"></i> Pending Cancellation Requests <span class="badge-count" style="background: var(--danger);"><?php echo count($cancellation_requests); ?></span></h2>
            </div>
            <div class="requests-grid">
                <?php foreach ($cancellation_requests as $request): ?>
                <div class="request-card cancellation">
                    <div class="request-header cancellation-bg">
                        <span class="request-number"><i class="fas fa-calendar-times"></i> Request #<?php echo $request['id']; ?></span>
                        <span class="request-status">Pending Review</span>
                    </div>
                    <div class="request-body">
                        <div class="customer-info">
                            <p><i class="fas fa-user"></i> <strong><?php echo htmlspecialchars($request['full_name']); ?></strong></p>
                            <p><i class="fas fa-envelope"></i> <?php echo htmlspecialchars($request['email']); ?></p>
                            <p><i class="fas fa-hashtag"></i> Booking: <?php echo $request['reservation_number']; ?></p>
                            <p><i class="fas fa-bed"></i> Room: <?php echo htmlspecialchars($request['room_name']); ?> (<?php echo $request['room_number']; ?>)</p>
                        </div>
                        <div class="booking-dates">
                            <div class="date-box">
                                <div class="label">Check-in</div>
                                <div class="value"><?php echo date('M d, Y', strtotime($request['check_in_date'])); ?></div>
                            </div>
                            <div class="date-box">
                                <div class="label">Check-out</div>
                                <div class="value"><?php echo date('M d, Y', strtotime($request['check_out_date'])); ?></div>
                            </div>
                        </div>
                        <div class="request-details">
                            <p><strong><i class="fas fa-money-bill"></i> Original Amount:</strong> ₱<?php echo number_format($request['original_amount'], 2); ?></p>
                            <p><strong><i class="fas fa-percent"></i> Cancellation Fee:</strong> ₱<?php echo number_format($request['cancellation_fee'], 2); ?></p>
                            <p><strong><i class="fas fa-undo-alt"></i> Refund Amount:</strong> ₱<?php echo number_format($request['refund_amount'], 2); ?></p>
                            <?php if (!empty($request['reason'])): ?>
                                <p><strong><i class="fas fa-comment"></i> Cancellation Reason:</strong> <?php echo htmlspecialchars($request['reason']); ?></p>
                            <?php endif; ?>
                        </div>
                        <div class="booking-actions">
                            <button class="btn-confirm" onclick="processCancellationRequest(<?php echo $request['id']; ?>, 'approved')">
                                <i class="fas fa-check"></i> Approve Cancellation
                            </button>
                            <button class="btn-cancel" onclick="processCancellationRequest(<?php echo $request['id']; ?>, 'rejected')">
                                <i class="fas fa-times"></i> Reject
                            </button>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- Search Bar -->
        <div class="search-bar">
            <i class="fas fa-search search-icon"></i>
            <input type="text" class="search-input" id="searchInput" placeholder="Search by guest name, email, or booking number..." value="<?php echo isset($_GET['search']) ? htmlspecialchars($_GET['search']) : ''; ?>">
            <?php if (isset($_GET['search']) && $_GET['search'] != ''): ?><i class="fas fa-times-circle search-clear" onclick="clearSearch()"></i><?php endif; ?>
        </div>

        <div class="active-filters" id="activeFilters" style="display: <?php echo (isset($_GET['status']) && $_GET['status'] != 'all') || (isset($_GET['search']) && $_GET['search'] != '') ? 'flex' : 'none'; ?>;">
            <?php if (isset($_GET['status']) && $_GET['status'] != 'all'): ?>
                <div class="filter-badge"><i class="fas fa-filter"></i> Status: <?php echo ucfirst(str_replace('_', ' ', $_GET['status'])); ?><i class="fas fa-times" onclick="removeFilter('status')"></i></div>
            <?php endif; ?>
            <?php if (isset($_GET['search']) && $_GET['search'] != ''): ?>
                <div class="filter-badge"><i class="fas fa-search"></i> Search: "<?php echo htmlspecialchars($_GET['search']); ?>"<i class="fas fa-times" onclick="removeFilter('search')"></i></div>
            <?php endif; ?>
            <?php if ((isset($_GET['status']) && $_GET['status'] != 'all') || (isset($_GET['search']) && $_GET['search'] != '')): ?>
                <div class="filter-badge" onclick="clearAllFilters()" style="cursor: pointer; background: var(--brown-200);"><i class="fas fa-times-circle"></i> Clear All</div>
            <?php endif; ?>
        </div>

        <div class="results-info"><div class="results-count">Showing <strong id="visibleCount"><?php echo count($bookings); ?></strong> of <strong><?php echo $stats['total']; ?></strong> bookings</div></div>

        <div id="bookings-section">
            <?php if (empty($bookings)): ?>
                <div class="no-results"><i class="fas fa-calendar-times"></i><h3>No Bookings Found</h3><p>There are no bookings to display at this time.</p></div>
            <?php else: ?>
            <div class="bookings-grid" id="bookingsGrid">
                <?php foreach ($bookings as $booking): ?>
                <div class="booking-card <?php echo $booking['status']; ?>" data-status="<?php echo $booking['status']; ?>" data-search="<?php echo strtolower($booking['full_name'] . ' ' . $booking['email'] . ' ' . $booking['reservation_number']); ?>">
                    <div class="booking-header">
                        <span class="booking-number"><i class="fas fa-hashtag" style="font-size: 0.8rem;"></i> <?php echo htmlspecialchars($booking['reservation_number']); ?></span>
                        <span class="booking-status status-<?php echo $booking['status']; ?>"><?php $status_display = $booking['status']; if ($status_display == 'cancellation_requested') { $status_display = 'Cancel Request'; } elseif ($status_display == 'complete') { $status_display = 'Completed'; } else { $status_display = ucfirst($status_display); } echo $status_display; ?></span>
                    </div>
                    <div class="booking-body">
                        <div class="room-info">
                            <div class="room-image" style="background-image: url('<?php echo $booking['room_image'] ?: 'https://via.placeholder.com/80x80?text=Room'; ?>');"></div>
                            <div class="room-details"><h3><?php echo htmlspecialchars($booking['room_name']); ?></h3><p><i class="fas fa-door-open"></i> Room <?php echo $booking['room_number']; ?></p></div>
                        </div>
                        <div class="customer-info">
                            <p><i class="fas fa-user"></i> <?php echo htmlspecialchars($booking['full_name']); ?></p>
                            <p><i class="fas fa-envelope"></i> <?php echo htmlspecialchars($booking['email']); ?></p>
                            <p><i class="fas fa-phone"></i> <?php echo htmlspecialchars($booking['contact_phone'] ?: $booking['user_phone'] ?: 'N/A'); ?></p>
                        </div>
                        <div class="booking-dates">
                            <div class="date-box"><div class="label">CHECK-IN</div><div class="value"><?php echo date('M d, Y', strtotime($booking['check_in_date'])); ?></div></div>
                            <div class="date-box"><div class="label">CHECK-OUT</div><div class="value"><?php echo date('M d, Y', strtotime($booking['check_out_date'])); ?></div></div>
                        </div>
                        <div style="margin: 1rem 0;">
                            <div style="display: flex; gap: 1rem; flex-wrap: wrap; color: var(--brown-600);">
                                <span><i class="fas fa-users"></i> <?php echo $booking['guests']; ?> guests</span>
                                <span><i class="fas fa-moon"></i> <?php echo $booking['nights'] ?? $booking['total_nights']; ?> nights</span>
                                <span class="payment-method"><i class="fas <?php echo $booking['payment_method'] == 'gcash' ? 'fa-mobile-alt' : ($booking['payment_method'] == 'bank_transfer' ? 'fa-university' : ($booking['payment_method'] == 'credit_card' ? 'fa-credit-card' : 'fa-money-bill-wave')); ?>"></i><?php echo ucfirst(str_replace('_', ' ', $booking['payment_method'] ?? 'cash')); ?></span>
                            </div>
                            <?php if (!empty($booking['special_requests'])): ?><p style="margin-top: 0.5rem; font-size: 0.9rem; color: var(--brown-500);"><i class="fas fa-comment"></i> <?php echo htmlspecialchars($booking['special_requests']); ?></p><?php endif; ?>
                            <?php if (!empty($booking['admin_notes'])): ?><p style="margin-top: 0.5rem; font-size: 0.9rem; color: var(--brown-600); background: var(--brown-50); padding: 0.5rem; border-radius: 8px;"><i class="fas fa-sticky-note"></i> <strong>Admin Note:</strong> <?php echo htmlspecialchars($booking['admin_notes']); ?></p><?php endif; ?>
                        </div>
                        <div class="booking-price"><span>Total Amount</span><span class="price-amount">₱<?php echo number_format($booking['total_amount'], 2); ?> <small>for <?php echo $booking['nights'] ?? $booking['total_nights']; ?> nights</small></span></div>
                        <div class="booking-actions">
                            <?php if ($booking['status'] == 'pending'): ?>
                                <button class="btn-confirm" onclick="openStatusModal(<?php echo $booking['id']; ?>, 'confirmed', '<?php echo $booking['reservation_number']; ?>')"><i class="fas fa-check"></i> Confirm</button>
                                <button class="btn-cancel" onclick="openStatusModal(<?php echo $booking['id']; ?>, 'cancelled', '<?php echo $booking['reservation_number']; ?>')"><i class="fas fa-times"></i> Cancel</button>
                            <?php elseif ($booking['status'] == 'confirmed'): ?>
                                <button class="btn-complete" onclick="openStatusModal(<?php echo $booking['id']; ?>, 'complete', '<?php echo $booking['reservation_number']; ?>')"><i class="fas fa-check-double"></i> Complete</button>
                                <button class="btn-cancel" onclick="openStatusModal(<?php echo $booking['id']; ?>, 'cancelled', '<?php echo $booking['reservation_number']; ?>')"><i class="fas fa-times"></i> Cancel</button>
                                <button class="btn-print" onclick="openPrintModal(<?php echo $booking['id']; ?>, '<?php echo $booking['reservation_number']; ?>')"><i class="fas fa-print"></i> Print</button>
                            <?php elseif ($booking['status'] == 'complete'): ?>
                                <span class="btn-success btn-disabled" style="opacity:0.7; cursor:default;"><i class="fas fa-check-circle"></i> Completed</span>
                                <button class="btn-print" onclick="openPrintModal(<?php echo $booking['id']; ?>, '<?php echo $booking['reservation_number']; ?>')"><i class="fas fa-print"></i> Print</button>
                                <button class="btn-delete" onclick="deleteBooking(<?php echo $booking['id']; ?>, '<?php echo $booking['reservation_number']; ?>')"><i class="fas fa-trash"></i> Delete</button>
                            <?php elseif ($booking['status'] == 'cancelled'): ?>
                                <span class="btn-danger btn-disabled" style="opacity:0.7; cursor:default;"><i class="fas fa-times-circle"></i> Cancelled</span>
                                <button class="btn-print" onclick="openPrintModal(<?php echo $booking['id']; ?>, '<?php echo $booking['reservation_number']; ?>')"><i class="fas fa-print"></i> Print</button>
                                <button class="btn-delete" onclick="deleteBooking(<?php echo $booking['id']; ?>, '<?php echo $booking['reservation_number']; ?>')"><i class="fas fa-trash"></i> Delete</button>
                            <?php elseif ($booking['status'] == 'cancellation_requested'): ?>
                                <span class="btn-warning btn-disabled" style="opacity:0.7; cursor:default;"><i class="fas fa-hourglass-half"></i> Awaiting Decision</span>
                            <?php endif; ?>
                            <button class="btn-notify" onclick="openNotificationModal(<?php echo $booking['id']; ?>, '<?php echo $booking['reservation_number']; ?>')"><i class="fas fa-bell"></i> Notify</button>
                            <a href="admin-booking-details.php?id=<?php echo $booking['id']; ?>" class="btn-view"><i class="fas fa-eye"></i> Details</a>
                        </div>
                        <?php if (($booking['notification_count'] ?? 0) > 0): ?><div class="notification-count"><i class="fas fa-bell"></i> <?php echo $booking['notification_count']; ?> notification(s) sent</div><?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Status Update Modal -->
    <div id="statusModal" class="modal">
        <div class="modal-content">
            <div class="modal-header"><h2><i class="fas fa-edit"></i> Update Booking Status</h2><span class="close-modal" onclick="closeModal('statusModal')">&times;</span></div>
            <form method="POST" id="statusForm">
                <input type="hidden" name="action" value="update_status">
                <input type="hidden" name="booking_id" id="status_booking_id">
                <input type="hidden" name="status" id="status_value">
                <div class="form-group"><label><i class="fas fa-sticky-note"></i> Admin Notes (Optional)</label><textarea name="admin_notes" class="form-control" rows="3" placeholder="Add any notes about this booking..."></textarea></div>
                <div class="form-group"><label><i class="fas fa-bell"></i> Send notification to user?</label><div class="checkbox-group"><label><input type="checkbox" name="send_notification" value="1" checked><i class="fas fa-envelope"></i> Yes, notify user about this status change</label></div></div>
                <button type="submit" class="btn btn-primary" style="width: 100%; padding: 1rem;"><i class="fas fa-save"></i> Update Status</button>
            </form>
        </div>
    </div>

    <!-- Notification Modal -->
    <div id="notificationModal" class="modal">
        <div class="modal-content">
            <div class="modal-header"><h2><i class="fas fa-bell"></i> Send Notification</h2><span class="close-modal" onclick="closeModal('notificationModal')">&times;</span></div>
            <form method="POST" id="notificationForm">
                <input type="hidden" name="action" value="send_notification">
                <input type="hidden" name="booking_id" id="notify_booking_id">
                <div class="form-group"><label><i class="fas fa-tag"></i> Notification Type</label><select name="notification_type" class="form-control" required><option value="booking_confirmation">Booking Confirmation</option><option value="booking_reminder">Booking Reminder</option><option value="booking_update">Booking Update</option><option value="booking_cancellation">Booking Cancellation</option><option value="admin_message">General Message</option></select></div>
                <div class="form-group"><label><i class="fas fa-heading"></i> Subject</label><input type="text" name="subject" class="form-control" id="notify_subject" required></div>
                <div class="form-group"><label><i class="fas fa-comment"></i> Message</label><textarea name="notification_message" class="form-control" rows="5" id="notify_message" required></textarea></div>
                <div class="form-group"><label><i class="fas fa-paper-plane"></i> Send via</label><div class="checkbox-group"><label><input type="checkbox" name="send_email" value="1" checked><i class="fas fa-envelope"></i> Email</label><label><input type="checkbox" name="send_sms" value="1"><i class="fas fa-phone"></i> SMS</label></div></div>
                <button type="submit" class="btn btn-primary" style="width: 100%; padding: 1rem;"><i class="fas fa-paper-plane"></i> Send Notification</button>
            </form>
        </div>
    </div>

    <!-- Print Receipt Modal -->
    <div id="printModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2><i class="fas fa-receipt"></i> Booking Receipt</h2>
                <span class="close-modal" onclick="closeModal('printModal')">&times;</span>
            </div>
            <div id="printReceiptContent">
                <div style="text-align: center; padding: 2rem;">
                    <i class="fas fa-spinner fa-spin" style="font-size: 2rem; color: var(--brown-600);"></i>
                    <p style="margin-top: 1rem; color: var(--brown-600);">Loading receipt...</p>
                </div>
            </div>
            <button class="print-modal-btn" onclick="printReceipt()"><i class="fas fa-print"></i> Print Receipt</button>
        </div>
    </div>

    <!-- Delete Booking Form -->
    <form id="deleteBookingForm" method="POST" style="display: none;">
        <input type="hidden" name="action" value="delete_booking">
        <input type="hidden" name="booking_id" id="delete_booking_id">
    </form>

    <script>
        function toggleSidebar() {
            document.getElementById('sidebar').classList.toggle('show');
        }

        function openModal(modalId) {
            const modal = document.getElementById(modalId);
            if (modal) {
                modal.style.display = 'block';
                document.body.style.overflow = 'hidden';
            }
        }

        function closeModal(modalId) {
            const modal = document.getElementById(modalId);
            if (modal) {
                modal.style.display = 'none';
                document.body.style.overflow = 'auto';
            }
        }

        function openStatusModal(bookingId, status, bookingNumber) {
            const statusText = status === 'confirmed' ? 'Confirm' : (status === 'complete' ? 'Complete' : 'Cancel');
            if (confirm(`Are you sure you want to ${statusText} booking #${bookingNumber}?`)) {
                document.getElementById('status_booking_id').value = bookingId;
                document.getElementById('status_value').value = status;
                openModal('statusModal');
            }
        }

        function deleteBooking(bookingId, bookingNumber) {
            if (confirm(`⚠️ Are you sure you want to permanently delete booking #${bookingNumber}?\n\nThis action cannot be undone!`)) {
                document.getElementById('delete_booking_id').value = bookingId;
                document.getElementById('deleteBookingForm').submit();
            }
        }

        function openNotificationModal(bookingId, bookingNumber) {
            document.getElementById('notify_booking_id').value = bookingId;
            document.getElementById('notify_subject').value = `Booking Update - Tuburan 360 (Booking #${bookingNumber})`;
            document.getElementById('notify_message').value = `Dear Valued Guest,\n\nThis is a notification regarding your booking #${bookingNumber}.\n\nIf you have any questions, please don't hesitate to contact us.\n\nBest regards,\nTuburan 360 Management`;
            openModal('notificationModal');
        }

        function openPrintModal(bookingId, bookingNumber) {
            document.getElementById('printReceiptContent').innerHTML = `
                <div style="text-align: center; padding: 2rem;">
                    <i class="fas fa-spinner fa-spin" style="font-size: 2rem; color: var(--brown-600);"></i>
                    <p style="margin-top: 1rem; color: var(--brown-600);">Loading receipt...</p>
                </div>
            `;
            openModal('printModal');
            
            fetch(`?get_receipt=${bookingId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        document.getElementById('printReceiptContent').innerHTML = data.html;
                        window.currentReceiptBooking = bookingNumber;
                    } else {
                        document.getElementById('printReceiptContent').innerHTML = `
                            <div style="text-align: center; padding: 2rem;">
                                <i class="fas fa-exclamation-circle" style="font-size: 2rem; color: var(--danger);"></i>
                                <p style="margin-top: 1rem; color: var(--danger);">${data.error}</p>
                            </div>
                        `;
                    }
                })
                .catch(error => {
                    document.getElementById('printReceiptContent').innerHTML = `
                        <div style="text-align: center; padding: 2rem;">
                            <i class="fas fa-exclamation-circle" style="font-size: 2rem; color: var(--danger);"></i>
                            <p style="margin-top: 1rem; color: var(--danger);">Failed to load receipt. Please try again.</p>
                        </div>
                    `;
                });
        }

        function printReceipt() {
            const printContent = document.getElementById('printReceiptContent').innerHTML;
            const bookingNumber = window.currentReceiptBooking || 'Receipt';
            
            const iframe = document.createElement('iframe');
            iframe.style.position = 'absolute';
            iframe.style.width = '0';
            iframe.style.height = '0';
            iframe.style.border = 'none';
            document.body.appendChild(iframe);
            
            const iframeDoc = iframe.contentWindow.document;
            iframeDoc.open();
            iframeDoc.write(`
                <!DOCTYPE html>
                <html>
                <head>
                    <title>Tuburan 360 - Receipt ${bookingNumber}</title>
                    <meta charset="UTF-8">
                    <style>
                        * { margin: 0; padding: 0; box-sizing: border-box; }
                        body { 
                            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
                            padding: 20px;
                        }
                        .print-wrapper {
                            max-width: 700px;
                            margin: 0 auto;
                        }
                        .print-receipt {
                            font-family: 'Inter', sans-serif;
                            color: #2c3e2f;
                            line-height: 1.5;
                        }
                        .print-header {
                            text-align: center;
                            margin-bottom: 2rem;
                        }
                        .print-logo {
                            width: 60px;
                            height: 60px;
                            margin: 0 auto 1rem;
                            border-radius: 12px;
                            overflow: hidden;
                            background: linear-gradient(135deg, #8B6B4D, #C4A27A);
                            display: flex;
                            align-items: center;
                            justify-content: center;
                        }
                        .print-logo img {
                            width: 100%;
                            height: 100%;
                            object-fit: cover;
                        }
                        .print-header h2 {
                            font-size: 1.5rem;
                            font-weight: 600;
                            color: #5D4A36;
                            letter-spacing: 1px;
                            margin-bottom: 0.25rem;
                        }
                        .print-header p {
                            font-size: 0.8rem;
                            color: #b7a483;
                        }
                        .print-divider {
                            height: 1px;
                            background: linear-gradient(90deg, transparent, #f2e8dd, transparent);
                            margin: 1.5rem 0;
                        }
                        .print-section {
                            margin-bottom: 1.5rem;
                        }
                        .print-section-title {
                            font-size: 0.75rem;
                            font-weight: 600;
                            text-transform: uppercase;
                            letter-spacing: 1px;
                            color: #b7a483;
                            margin-bottom: 1rem;
                            padding-bottom: 0.5rem;
                            border-bottom: 1px solid #f2e8dd;
                        }
                        .print-grid {
                            display: grid;
                            grid-template-columns: repeat(2, 1fr);
                            gap: 1rem;
                        }
                        .print-grid-item {
                            display: flex;
                            flex-direction: column;
                            gap: 0.25rem;
                        }
                        .print-label {
                            font-size: 0.7rem;
                            font-weight: 500;
                            color: #b7a483;
                            text-transform: uppercase;
                            letter-spacing: 0.5px;
                        }
                        .print-value {
                            font-size: 0.9rem;
                            font-weight: 500;
                            color: #5D4A36;
                        }
                        .print-time {
                            font-size: 0.75rem;
                            font-weight: 400;
                            color: #b7a483;
                        }
                        .print-status {
                            display: inline-block;
                            padding: 0.2rem 0.6rem;
                            background: #e8f5e9;
                            color: #2e7d32;
                            border-radius: 20px;
                            font-size: 0.75rem;
                            font-weight: 500;
                        }
                        .print-price-table {
                            background: #f9f3ea;
                            border-radius: 12px;
                            padding: 1rem;
                        }
                        .print-price-row {
                            display: flex;
                            justify-content: space-between;
                            padding: 0.5rem 0;
                            font-size: 0.85rem;
                            color: #5D4A36;
                        }
                        .print-price-total {
                            border-top: 1px solid #e2d9cb;
                            margin-top: 0.5rem;
                            padding-top: 0.75rem;
                            font-weight: 700;
                            font-size: 1rem;
                            color: #8B6B4D;
                        }
                        .print-footer {
                            text-align: center;
                            margin-top: 2rem;
                            padding-top: 1rem;
                            border-top: 1px solid #f2e8dd;
                            font-size: 0.7rem;
                            color: #b7a483;
                        }
                        .print-footer p {
                            margin: 0.25rem 0;
                        }
                        @media print {
                            body {
                                padding: 0;
                            }
                        }
                        @media (max-width: 600px) {
                            .print-grid {
                                grid-template-columns: 1fr;
                            }
                        }
                    </style>
                </head>
                <body>
                    <div class="print-wrapper">
                        ${printContent}
                    </div>
                </body>
                </html>
            `);
            iframeDoc.close();
            
            setTimeout(() => {
                iframe.contentWindow.focus();
                iframe.contentWindow.print();
                
                setTimeout(() => {
                    document.body.removeChild(iframe);
                }, 5000);
            }, 500);
        }

        // Process Extension Request
        function processExtensionRequest(requestId, status) {
            const action = status === 'approved' ? 'approve' : 'reject';
            let adminNotes = '';
            if (status === 'rejected') {
                adminNotes = prompt('Please provide a reason for rejection:');
                if (adminNotes === null) return;
            }
            
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = '';
            
            const actionInput = document.createElement('input');
            actionInput.type = 'hidden';
            actionInput.name = 'action';
            actionInput.value = 'process_extension';
            
            const requestIdInput = document.createElement('input');
            requestIdInput.type = 'hidden';
            requestIdInput.name = 'request_id';
            requestIdInput.value = requestId;
            
            const statusInput = document.createElement('input');
            statusInput.type = 'hidden';
            statusInput.name = 'status';
            statusInput.value = status;
            
            const notesInput = document.createElement('input');
            notesInput.type = 'hidden';
            notesInput.name = 'admin_notes';
            notesInput.value = adminNotes;
            
            form.appendChild(actionInput);
            form.appendChild(requestIdInput);
            form.appendChild(statusInput);
            form.appendChild(notesInput);
            
            document.body.appendChild(form);
            form.submit();
        }

        // Process Cancellation Request
        function processCancellationRequest(requestId, status) {
            const action = status === 'approved' ? 'approve' : 'reject';
            let adminNotes = '';
            if (status === 'rejected') {
                adminNotes = prompt('Please provide a reason for rejection:');
                if (adminNotes === null) return;
            }
            
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = '';
            
            const actionInput = document.createElement('input');
            actionInput.type = 'hidden';
            actionInput.name = 'action';
            actionInput.value = 'process_cancellation';
            
            const requestIdInput = document.createElement('input');
            requestIdInput.type = 'hidden';
            requestIdInput.name = 'request_id';
            requestIdInput.value = requestId;
            
            const statusInput = document.createElement('input');
            statusInput.type = 'hidden';
            statusInput.name = 'status';
            statusInput.value = status;
            
            const notesInput = document.createElement('input');
            notesInput.type = 'hidden';
            notesInput.name = 'admin_notes';
            notesInput.value = adminNotes;
            
            form.appendChild(actionInput);
            form.appendChild(requestIdInput);
            form.appendChild(statusInput);
            form.appendChild(notesInput);
            
            document.body.appendChild(form);
            form.submit();
        }

        // Scroll to sections
        function scrollToExtensions() {
            const section = document.getElementById('extensionRequestsSection');
            if (section) {
                section.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
        }

        function scrollToCancellations() {
            const section = document.getElementById('cancellationRequestsSection');
            if (section) {
                section.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
        }

        // Filter functions
        let currentStatus = '<?php echo isset($_GET['status']) ? $_GET['status'] : 'all'; ?>';
        let currentSearch = '<?php echo isset($_GET['search']) ? addslashes($_GET['search']) : ''; ?>';

        function filterByStatus(status) {
            currentStatus = status;
            const url = new URL(window.location.href);
            if (status === 'all') url.searchParams.delete('status');
            else url.searchParams.set('status', status);
            if (currentSearch) url.searchParams.set('search', currentSearch);
            window.location.href = url.toString();
        }

        function applyFilters() {
            const searchTerm = document.getElementById('searchInput').value.toLowerCase();
            const bookings = document.querySelectorAll('.booking-card');
            let visibleCount = 0;
            bookings.forEach(booking => {
                const bookingStatus = booking.dataset.status;
                const searchText = booking.dataset.search;
                let statusMatch = currentStatus === 'all' || bookingStatus === currentStatus;
                let searchMatch = searchTerm === '' || (searchText && searchText.includes(searchTerm));
                if (statusMatch && searchMatch) {
                    booking.style.display = 'block';
                    visibleCount++;
                } else {
                    booking.style.display = 'none';
                }
            });
            const countElement = document.getElementById('visibleCount');
            if (countElement) countElement.textContent = visibleCount;
            document.querySelectorAll('.stat-card').forEach(card => card.classList.remove('active'));
            document.getElementById(`stat-${currentStatus}`)?.classList.add('active');
        }

        let searchTimeout;
        const searchInput = document.getElementById('searchInput');
        if (searchInput) {
            searchInput.addEventListener('input', function() {
                clearTimeout(searchTimeout);
                searchTimeout = setTimeout(() => {
                    currentSearch = this.value;
                    applyFilters();
                    const url = new URL(window.location.href);
                    if (currentSearch) url.searchParams.set('search', currentSearch);
                    else url.searchParams.delete('search');
                    history.pushState({}, '', url);
                    updateActiveFilters();
                }, 300);
            });
        }

        function clearSearch() {
            const searchInput = document.getElementById('searchInput');
            if (searchInput) {
                searchInput.value = '';
                currentSearch = '';
                applyFilters();
                const url = new URL(window.location.href);
                url.searchParams.delete('search');
                history.pushState({}, '', url);
                updateActiveFilters();
            }
        }

        function removeFilter(type) {
            if (type === 'status') filterByStatus('all');
            else if (type === 'search') clearSearch();
        }

        function clearAllFilters() {
            const searchInput = document.getElementById('searchInput');
            if (searchInput) searchInput.value = '';
            currentSearch = '';
            filterByStatus('all');
        }

        function updateActiveFilters() {
            const activeFilters = document.getElementById('activeFilters');
            const url = new URL(window.location.href);
            const status = url.searchParams.get('status');
            const search = url.searchParams.get('search');
            let html = '';
            if (status && status !== 'all') html += `<div class="filter-badge"><i class="fas fa-filter"></i> Status: ${status.replace('_', ' ')}<i class="fas fa-times" onclick="removeFilter('status')"></i></div>`;
            if (search) html += `<div class="filter-badge"><i class="fas fa-search"></i> Search: "${search}"<i class="fas fa-times" onclick="removeFilter('search')"></i></div>`;
            if ((status && status !== 'all') || search) html += `<div class="filter-badge" onclick="clearAllFilters()" style="cursor: pointer; background: var(--brown-200);"><i class="fas fa-times-circle"></i> Clear All</div>`;
            if (activeFilters) {
                activeFilters.innerHTML = html;
                activeFilters.style.display = (status || search) ? 'flex' : 'none';
            }
        }

        // Auto-dismiss alerts
        const alerts = document.querySelectorAll('.alert');
        alerts.forEach(alert => {
            setTimeout(() => {
                alert.style.animation = 'slideIn 0.3s reverse';
                setTimeout(() => alert.remove(), 300);
            }, 5000);
        });

        // Close modals with Escape key
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                document.querySelectorAll('.modal').forEach(modal => modal.style.display = 'none');
                document.body.style.overflow = 'auto';
            }
        });

        // Close modal when clicking outside
        window.onclick = function(event) {
            if (event.target.classList.contains('modal')) {
                event.target.style.display = 'none';
                document.body.style.overflow = 'auto';
            }
        };

        // Close sidebar when clicking outside on mobile
        document.addEventListener('click', function(event) {
            const sidebar = document.getElementById('sidebar');
            const menuToggle = document.getElementById('menuToggle');
            if (window.innerWidth <= 1024 && sidebar && menuToggle) {
                if (!sidebar.contains(event.target) && !menuToggle.contains(event.target)) {
                    sidebar.classList.remove('show');
                }
            }
        });

        // Initialize on load
        document.addEventListener('DOMContentLoaded', function() {
            applyFilters();
            updateActiveFilters();
            const activeStat = document.getElementById(`stat-${currentStatus}`);
            if (activeStat) activeStat.classList.add('active');
        });
    </script>
</body>
</html>