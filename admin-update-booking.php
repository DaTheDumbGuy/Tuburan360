<?php
// admin-update-booking.php
session_start();

if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true || $_SESSION['user_role'] !== 'admin') {
    header('Location: login.php');
    exit();
}

$booking_id = $_GET['id'] ?? 0;
$new_status = $_GET['status'] ?? '';

if (!$booking_id || !$new_status) {
    header('Location: admin-dashboard.php');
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
    
    // Update booking status
    $stmt = $pdo->prepare("UPDATE reservations SET status = ? WHERE id = ?");
    $stmt->execute([$new_status, $booking_id]);
    
    $_SESSION['message'] = "Booking status updated to " . ucfirst($new_status);
    $_SESSION['message_type'] = "success";
    
} catch(PDOException $e) {
    $_SESSION['message'] = "Error updating booking: " . $e->getMessage();
    $_SESSION['message_type'] = "error";
}

header('Location: admin-dashboard.php');
exit();
?>