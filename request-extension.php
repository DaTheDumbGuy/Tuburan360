<?php
// request-extension.php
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
    $requested_check_out = $_POST['requested_check_out'] ?? null;
    $reason = $_POST['reason'] ?? '';
    
    if (!$booking_id || !$requested_check_out) {
        $_SESSION['booking_error'] = "Missing required information.";
        header('Location: my-reservations.php');
        exit();
    }
    
    try {
        // Get booking details
        $booking_stmt = $pdo->prepare("
            SELECT r.*, rm.room_name, rm.room_number, rm.price_per_night, u.email, u.full_name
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
            throw new Exception("Only confirmed bookings can be extended");
        }
        
        // Calculate additional nights and cost
        $current_check_out = new DateTime($booking['check_out_date']);
        $new_check_out = new DateTime($requested_check_out);
        
        if ($new_check_out <= $current_check_out) {
            throw new Exception("New check-out date must be after current check-out date");
        }
        
        $additional_nights = $current_check_out->diff($new_check_out)->days;
        $additional_cost = $booking['price_per_night'] * $additional_nights;
        $new_total = $booking['total_amount'] + $additional_cost;
        
        // Check if extension request already exists
        $check_stmt = $pdo->prepare("SELECT id FROM extension_requests WHERE reservation_id = ? AND status = 'pending'");
        $check_stmt->execute([$booking_id]);
        
        if ($check_stmt->rowCount() > 0) {
            throw new Exception("You already have a pending extension request for this booking");
        }
        
        // Insert extension request
        $insert_stmt = $pdo->prepare("
            INSERT INTO extension_requests (
                reservation_id, user_id, requested_check_out, additional_nights, 
                additional_cost, new_total, reason, status, requested_at
            ) VALUES (?, ?, ?, ?, ?, ?, ?, 'pending', NOW())
        ");
        
        $insert_stmt->execute([
            $booking_id,
            $_SESSION['user_id'],
            $requested_check_out,
            $additional_nights,
            $additional_cost,
            $new_total,
            $reason
        ]);
        
        $_SESSION['booking_success'] = "Your extension request has been submitted! Our team will review it and get back to you soon.";
        
    } catch(Exception $e) {
        $_SESSION['booking_error'] = "Extension request failed: " . $e->getMessage();
    }
    
    header('Location: my-reservations.php');
    exit();
} else {
    header('Location: my-reservations.php');
    exit();
}
?>