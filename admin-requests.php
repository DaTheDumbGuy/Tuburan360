<?php
// admin-requests.php
session_start();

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

// Handle approval/rejection
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        if ($_POST['action'] === 'process_extension') {
            try {
                $pdo->beginTransaction();
                
                $request_id = $_POST['request_id'];
                $status = $_POST['status'];
                $admin_notes = $_POST['admin_notes'] ?? '';
                
                // Get extension request details
                $get_stmt = $pdo->prepare("SELECT * FROM extension_requests WHERE id = ?");
                $get_stmt->execute([$request_id]);
                $request = $get_stmt->fetch();
                
                if ($status === 'approved') {
                    // Update the reservation
                    $update_stmt = $pdo->prepare("
                        UPDATE reservations 
                        SET check_out_date = ?,
                            total_nights = total_nights + ?,
                            total_amount = ?
                        WHERE id = ?
                    ");
                    $update_stmt->execute([
                        $request['requested_check_out'],
                        $request['additional_nights'],
                        $request['new_total'],
                        $request['reservation_id']
                    ]);
                }
                
                // Update request status
                $process_stmt = $pdo->prepare("
                    UPDATE extension_requests 
                    SET status = ?, admin_notes = ?, processed_at = NOW() 
                    WHERE id = ?
                ");
                $process_stmt->execute([$status, $admin_notes, $request_id]);
                
                $pdo->commit();
                $_SESSION['message'] = "Extension request " . $status . " successfully!";
                $_SESSION['message_type'] = "success";
                
            } catch(Exception $e) {
                $pdo->rollBack();
                $_SESSION['message'] = "Error: " . $e->getMessage();
                $_SESSION['message_type'] = "error";
            }
        }
        
        if ($_POST['action'] === 'process_cancellation') {
            try {
                $pdo->beginTransaction();
                
                $request_id = $_POST['request_id'];
                $status = $_POST['status'];
                $admin_notes = $_POST['admin_notes'] ?? '';
                
                // Get cancellation request details
                $get_stmt = $pdo->prepare("SELECT * FROM cancellation_requests WHERE id = ?");
                $get_stmt->execute([$request_id]);
                $request = $get_stmt->fetch();
                
                if ($status === 'approved') {
                    // Update reservation status to cancelled
                    $update_stmt = $pdo->prepare("UPDATE reservations SET status = 'cancelled' WHERE id = ?");
                    $update_stmt->execute([$request['reservation_id']]);
                    
                    // Here you would process refund based on cancellation_fee
                } else {
                    // If rejected, revert reservation status back to confirmed/pending
                    $update_stmt = $pdo->prepare("UPDATE reservations SET status = 'confirmed' WHERE id = ?");
                    $update_stmt->execute([$request['reservation_id']]);
                }
                
                // Update request status
                $process_stmt = $pdo->prepare("
                    UPDATE cancellation_requests 
                    SET status = ?, admin_notes = ?, processed_at = NOW() 
                    WHERE id = ?
                ");
                $process_stmt->execute([$status, $admin_notes, $request_id]);
                
                $pdo->commit();
                $_SESSION['message'] = "Cancellation request " . $status . " successfully!";
                $_SESSION['message_type'] = "success";
                
            } catch(Exception $e) {
                $pdo->rollBack();
                $_SESSION['message'] = "Error: " . $e->getMessage();
                $_SESSION['message_type'] = "error";
            }
        }
        
        header('Location: admin-requests.php');
        exit();
    }
}

// Get pending extension requests
$extensions = $pdo->query("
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
")->fetchAll();

// Get pending cancellation requests
$cancellations = $pdo->query("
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
")->fetchAll();
?>
<!DOCTYPE html>
<html>
<head>
    <title>Manage Requests - Admin</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* Add your admin styles here */
    </style>
</head>
<body>
    <!-- Admin interface for managing requests -->
    <h1>Pending Requests</h1>
    <!-- Display extension and cancellation requests for admin approval -->
</body>
</html>