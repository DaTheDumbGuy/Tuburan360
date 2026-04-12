<?php
// request-cancellation.php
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

// Check if form is submitted
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $booking_id = $_POST['booking_id'] ?? null;
    
    if (!$booking_id) {
        $_SESSION['booking_error'] = "Missing booking information.";
        header('Location: my-reservations.php');
        exit();
    }
    
    try {
        // Get booking details
        $booking_stmt = $pdo->prepare("
            SELECT r.*, rm.room_name, rm.room_number, rm.price_per_night, u.email, u.full_name,
                   DATEDIFF(NOW(), r.check_in_date) as days_since_check_in
            FROM reservations r
            JOIN rooms rm ON r.room_id = rm.id
            JOIN users u ON r.user_id = u.id
            WHERE r.id = ? AND r.user_id = ?
        ");
        $booking_stmt->execute([$booking_id, $_SESSION['user_id']]);
        $booking = $booking_stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$booking) {
            throw new Exception("Booking not found");
        }
        
        // Check if booking is confirmed
        if ($booking['status'] != 'confirmed') {
            throw new Exception("Only confirmed bookings can be cancelled");
        }
        
        // Check if check-in date has passed
        $check_in_date = new DateTime($booking['check_in_date']);
        $today = new DateTime();
        
        if ($today >= $check_in_date) {
            throw new Exception("Cannot cancel booking after check-in date has passed");
        }
        
        // Calculate cancellation fee based on days before check-in
        $days_before_check_in = $today->diff($check_in_date)->days;
        $original_amount = $booking['total_amount'];
        $cancellation_fee = 0;
        $refund_amount = $original_amount;
        
        if ($days_before_check_in <= 1) {
            $cancellation_fee = $original_amount * 0.5; // 50% fee
            $refund_amount = $original_amount - $cancellation_fee;
        } elseif ($days_before_check_in <= 3) {
            $cancellation_fee = $original_amount * 0.25; // 25% fee
            $refund_amount = $original_amount - $cancellation_fee;
        } elseif ($days_before_check_in <= 7) {
            $cancellation_fee = $original_amount * 0.1; // 10% fee
            $refund_amount = $original_amount - $cancellation_fee;
        }
        
        // Check if cancellation request already exists
        $check_stmt = $pdo->prepare("SELECT id FROM cancellation_requests WHERE reservation_id = ? AND status = 'pending'");
        $check_stmt->execute([$booking_id]);
        
        if ($check_stmt->rowCount() > 0) {
            throw new Exception("You already have a pending cancellation request for this booking");
        }
        
        // Insert cancellation request
        $insert_stmt = $pdo->prepare("
            INSERT INTO cancellation_requests (
                reservation_id, user_id, original_amount, cancellation_fee, 
                refund_amount, reason, status, requested_at
            ) VALUES (?, ?, ?, ?, ?, ?, 'pending', NOW())
        ");
        
        $reason = "User requested cancellation";
        
        $insert_stmt->execute([
            $booking_id,
            $_SESSION['user_id'],
            $original_amount,
            $cancellation_fee,
            $refund_amount,
            $reason
        ]);
        
        // Update reservation status to cancellation_requested
        $update_stmt = $pdo->prepare("UPDATE reservations SET status = 'cancellation_requested' WHERE id = ?");
        $update_stmt->execute([$booking_id]);
        
        $_SESSION['booking_success'] = "Your cancellation request has been submitted! Our team will review it and get back to you soon.";
        
    } catch(Exception $e) {
        $_SESSION['booking_error'] = "Cancellation request failed: " . $e->getMessage();
    }
    
    header('Location: my-reservations.php');
    exit();
} else {
    header('Location: my-reservations.php');
    exit();
}
?>