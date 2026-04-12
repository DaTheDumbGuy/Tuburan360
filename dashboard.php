<?php
// dashboard.php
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

// Create notifications table if it doesn't exist
try {
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS notifications (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            booking_id INT NULL,
            type VARCHAR(50) NOT NULL,
            subject VARCHAR(255) NOT NULL,
            message TEXT NOT NULL,
            sent_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            is_read BOOLEAN DEFAULT FALSE,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
            FOREIGN KEY (booking_id) REFERENCES reservations(id) ON DELETE SET NULL,
            INDEX idx_user_read (user_id, is_read)
        )
    ");
} catch(PDOException $e) {
    error_log("Error creating notifications table: " . $e->getMessage());
}

// Handle mark as read
if (isset($_GET['mark_read']) && is_numeric($_GET['mark_read'])) {
    try {
        $stmt = $pdo->prepare("UPDATE notifications SET is_read = TRUE WHERE id = ? AND user_id = ?");
        $stmt->execute([$_GET['mark_read'], $_SESSION['user_id']]);
        header('Location: dashboard.php');
        exit();
    } catch(PDOException $e) {
        error_log("Error marking notification as read: " . $e->getMessage());
    }
}

// Handle mark all as read
if (isset($_GET['mark_all_read'])) {
    try {
        $stmt = $pdo->prepare("UPDATE notifications SET is_read = TRUE WHERE user_id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        header('Location: dashboard.php');
        exit();
    } catch(PDOException $e) {
        error_log("Error marking all notifications as read: " . $e->getMessage());
    }
}

// Get unread notifications count
try {
    $notif_count_stmt = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = FALSE");
    $notif_count_stmt->execute([$_SESSION['user_id']]);
    $unread_notifications = $notif_count_stmt->fetchColumn();
} catch(PDOException $e) {
    $unread_notifications = 0;
    error_log("Error fetching notification count: " . $e->getMessage());
}

// Get recent notifications
try {
    $notifications_stmt = $pdo->prepare("
        SELECT n.*, 
               r.reservation_number,
               rm.room_name
        FROM notifications n
        LEFT JOIN reservations r ON n.booking_id = r.id
        LEFT JOIN rooms rm ON r.room_id = rm.id
        WHERE n.user_id = ? 
        ORDER BY n.sent_at DESC 
        LIMIT 5
    ");
    $notifications_stmt->execute([$_SESSION['user_id']]);
    $recent_notifications = $notifications_stmt->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    $recent_notifications = [];
    error_log("Error fetching notifications: " . $e->getMessage());
}

// Get total notifications count
try {
    $total_notif_stmt = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ?");
    $total_notif_stmt->execute([$_SESSION['user_id']]);
    $total_notifications = $total_notif_stmt->fetchColumn();
} catch(PDOException $e) {
    $total_notifications = 0;
}

// Include Room class from config folder
require_once __DIR__ . '/config/Room.php';

// Create room object with error handling
try {
    $roomObj = new Room();
    // Get only available rooms (is_available = 1)
    $available_rooms = $roomObj->getAvailableRooms();
    $room_types = $roomObj->getRoomTypes();
} catch(Exception $e) {
    $available_rooms = [];
    $room_types = [];
    error_log("Room class error: " . $e->getMessage());
}

// Get booking stats from reservations table
try {
    $tableCheck = $pdo->query("SHOW TABLES LIKE 'reservations'");
    if ($tableCheck->rowCount() > 0) {
        $stmt = $pdo->prepare("SELECT 
            COUNT(*) as total_bookings,
            SUM(CASE WHEN status = 'confirmed' THEN 1 ELSE 0 END) as confirmed,
            SUM(CASE WHEN status = 'complete' THEN 1 ELSE 0 END) as completed,
            SUM(CASE WHEN status = 'cancelled' THEN 1 ELSE 0 END) as cancelled
            FROM reservations WHERE user_id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $stats = $stmt->fetch(PDO::FETCH_ASSOC);
        
        $total_bookings = $stats['total_bookings'] ?? 0;
        $confirmed = $stats['confirmed'] ?? 0;
        $completed = $stats['completed'] ?? 0;
        $cancelled = $stats['cancelled'] ?? 0;
        
        // Upcoming is confirmed bookings
        $upcoming = $confirmed;
    } else {
        $total_bookings = 0;
        $confirmed = 0;
        $upcoming = 0;
        $completed = 0;
        $cancelled = 0;
    }
} catch(PDOException $e) {
    $total_bookings = 0;
    $confirmed = 0;
    $upcoming = 0;
    $completed = 0;
    $cancelled = 0;
    error_log("Error fetching booking stats: " . $e->getMessage());
}

// Include Reservation class from config folder
require_once __DIR__ . '/config/Reservation.php';

// Create reservation object with error handling
try {
    $reservation = new Reservation();
    $upcoming_reservations = $reservation->getUpcomingReservations($_SESSION['user_id']);
} catch(Exception $e) {
    $upcoming_reservations = [];
    error_log("Reservation class error: " . $e->getMessage());
}

// Events data
$events = [
    ['date' => '25', 'month' => 'DEC', 'title' => 'Christmas Sunset Dinner', 'location' => 'Main Restaurant', 'time' => '6:00 PM', 'price' => '₱1,200'],
    ['date' => '31', 'month' => 'DEC', 'title' => "New Year's Eve Countdown", 'location' => '360° Viewdeck', 'time' => '10:00 PM', 'price' => '₱1,500'],
    ['date' => '15', 'month' => 'JAN', 'title' => 'Coffee Tasting Experience', 'location' => 'Coffee Farm', 'time' => '3:00 PM', 'price' => '₱350']
];

// Activities data
$activities = [
    ['icon' => 'fa-utensils', 'name' => 'Restaurant', 'description' => 'Filipino cuisine with mountain views'],
    ['icon' => 'fa-bed', 'name' => 'Mountain Rooms', 'description' => 'Cozy accommodations with panoramic views'],
    ['icon' => 'fa-coffee', 'name' => 'Cafe', 'description' => 'Homegrown Tuburan coffee'],
    ['icon' => 'fa-fish', 'name' => 'FishPond', 'description' => 'Relaxing catch-and-release fishing'],
    ['icon' => 'fa-tree', 'name' => 'Bamboo Kingdom', 'description' => 'Beautiful bamboo groves'],
    ['icon' => 'fa-seedling', 'name' => 'Coffee Farm', 'description' => 'Tour our coffee plantation'],
    ['icon' => 'fa-gift', 'name' => 'Souvenir Shop', 'description' => 'Local crafts and memorabilia'],
    ['icon' => 'fa-fire', 'name' => 'Bonfire', 'description' => 'Evening bonfire sessions'],
    ['icon' => 'fa-motorcycle', 'name' => 'ATV Rides', 'description' => 'Adventure mountain trails'],
    ['icon' => 'fa-hiking', 'name' => 'Hiking', 'description' => 'Guided mountain hikes'],
    ['icon' => 'fa-campground', 'name' => 'Camping', 'description' => 'Overnight under the stars'],
    ['icon' => 'fa-mountain', 'name' => '360° Viewdeck', 'description' => 'Breathtaking panoramic views']
];

// Check for session messages to show as toast
$toast_message = null;
$toast_type = null;

if (isset($_SESSION['booking_success'])) {
    $toast_message = $_SESSION['booking_success'];
    $toast_type = 'success';
    unset($_SESSION['booking_success']);
} elseif (isset($_SESSION['booking_error'])) {
    $toast_message = $_SESSION['booking_error'];
    $toast_type = 'error';
    unset($_SESSION['booking_error']);
} elseif (isset($_SESSION['message'])) {
    $toast_message = $_SESSION['message'];
    $toast_type = 'info';
    unset($_SESSION['message']);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tuburan 360</title>
    <link rel="icon" type="image/png" href="img/logo.png">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;500;600;700&family=Montserrat:wght@300;400;500;600&display=swap" rel="stylesheet">
    <style>
        /* All your existing CSS styles remain the same */
        /* ===== RESET & VARIABLES ===== */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        :root {
            --brown-dark: #5D4A36;
            --brown: #8B6B4D;
            --brown-light: #C4A27A;
            --brown-soft: #F8F3EE;
            --white: #FFFFFF;
            --white-off: #FFFCF2;
            --white-dark: #F5F0E8;
            --text-dark: #5D4A36;
            --text-light: #7F8C8D;
            --shadow-sm: 0 5px 20px rgba(139, 107, 77, 0.1);
            --shadow-md: 0 10px 30px rgba(139, 107, 77, 0.15);
            --shadow-lg: 0 20px 40px rgba(139, 107, 77, 0.2);
            --shadow-hover: 0 15px 35px rgba(139, 107, 77, 0.25);
            --border-light: 1px solid rgba(196, 162, 122, 0.2);
            --gradient: linear-gradient(135deg, var(--brown), var(--brown-light));
            --gradient-dark: linear-gradient(135deg, var(--brown-dark), var(--brown));
            --success: #4CAF50;
            --error: #f44336;
            --warning: #ff9800;
            --info: #2196F3;
            --toast-success: #4CAF50;
            --toast-error: #f44336;
            --toast-warning: #ff9800;
            --toast-info: #2196F3;
        }

        body {
            font-family: 'Montserrat', sans-serif;
            background: var(--white-off);
            min-height: 100vh;
            color: var(--text-dark);
            line-height: 1.6;
        }

        /* ===== UNAVAILABLE ROOM STYLES ===== */
        .modal-room-card.unavailable-room {
            opacity: 0.7;
            position: relative;
            cursor: not-allowed;
        }

        .modal-room-card.unavailable-room::after {
            content: 'UNAVAILABLE';
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            background: rgba(0,0,0,0.8);
            color: white;
            padding: 0.5rem 1rem;
            border-radius: 30px;
            font-size: 0.8rem;
            font-weight: 600;
            z-index: 10;
            white-space: nowrap;
        }

        .modal-room-card.unavailable-room .select-room-btn {
            opacity: 0.5;
            cursor: not-allowed;
            pointer-events: none;
        }

        .unavailable-badge {
            position: absolute;
            top: 0.5rem;
            left: 0.5rem;
            background: #dc3545;
            color: white;
            padding: 0.2rem 0.8rem;
            border-radius: 30px;
            font-size: 0.7rem;
            font-weight: 600;
            z-index: 5;
        }

        .select-room-btn:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }

        /* Toast Notifications */
        .toast-container {
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 9999;
            display: flex;
            flex-direction: column;
            gap: 10px;
            max-width: 350px;
            width: 100%;
            pointer-events: none;
        }

        .toast {
            background: white;
            border-radius: 12px;
            padding: 1rem 1.2rem;
            box-shadow: 0 10px 30px rgba(0,0,0,0.15);
            display: flex;
            align-items: center;
            gap: 12px;
            animation: toastSlideIn 0.3s ease forwards;
            position: relative;
            overflow: hidden;
            border-left: 4px solid;
            pointer-events: auto;
            width: 100%;
            transition: transform 0.3s, opacity 0.3s;
        }

        .toast.hiding {
            animation: toastSlideOut 0.3s ease forwards;
        }

        .toast-success { border-left-color: var(--toast-success); }
        .toast-error { border-left-color: var(--toast-error); }
        .toast-warning { border-left-color: var(--toast-warning); }
        .toast-info { border-left-color: var(--toast-info); }

        .toast-icon {
            width: 40px;
            height: 40px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.2rem;
            flex-shrink: 0;
        }

        .toast-content { flex: 1; }
        .toast-title { font-weight: 600; color: var(--brown-dark); margin-bottom: 0.2rem; font-size: 0.95rem; }
        .toast-message { color: var(--text-light); font-size: 0.85rem; line-height: 1.4; }
        .toast-close { background: none; border: none; color: var(--text-light); cursor: pointer; font-size: 1.1rem; padding: 0.3rem; transition: color 0.3s; opacity: 0.6; flex-shrink: 0; }
        .toast-close:hover { opacity: 1; color: var(--brown-dark); }
        .toast-progress { position: absolute; bottom: 0; left: 0; height: 3px; background: var(--gradient); animation: toastProgress 5s linear forwards; }

        @keyframes toastSlideIn {
            from { transform: translateX(100%); opacity: 0; }
            to { transform: translateX(0); opacity: 1; }
        }
        @keyframes toastSlideOut {
            from { transform: translateX(0); opacity: 1; }
            to { transform: translateX(100%); opacity: 0; }
        }
        @keyframes toastProgress {
            from { width: 100%; }
            to { width: 0%; }
        }

        /* Confirm Dialog */
        .confirm-dialog-overlay {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(93, 74, 54, 0.5);
            backdrop-filter: blur(8px);
            z-index: 10000;
            display: none;
            justify-content: center;
            align-items: center;
            animation: fadeIn 0.3s ease;
        }

        .confirm-dialog {
            background: white;
            border-radius: 24px;
            padding: 2rem;
            max-width: 400px;
            width: 90%;
            box-shadow: var(--shadow-lg);
            animation: slideUp 0.4s ease;
            border: var(--border-light);
        }

        .confirm-dialog-icon {
            width: 70px;
            height: 70px;
            background: var(--brown-soft);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1.5rem;
            font-size: 2.5rem;
            color: var(--brown);
        }

        .confirm-dialog h3 {
            color: var(--brown-dark);
            font-size: 1.4rem;
            margin-bottom: 0.8rem;
            text-align: center;
            font-family: 'Playfair Display', serif;
        }

        .confirm-dialog p {
            color: var(--text-light);
            margin-bottom: 1.5rem;
            text-align: center;
            font-size: 0.95rem;
            line-height: 1.6;
        }

        .confirm-dialog-actions {
            display: flex;
            gap: 1rem;
            justify-content: center;
        }

        .confirm-btn {
            padding: 0.8rem 2rem;
            border: none;
            border-radius: 40px;
            font-weight: 600;
            font-size: 0.95rem;
            cursor: pointer;
            transition: all 0.3s;
            min-width: 120px;
        }

        .confirm-btn.confirm {
            background: var(--gradient);
            color: white;
        }
        .confirm-btn.confirm:hover { transform: translateY(-2px); box-shadow: var(--shadow-md); }
        .confirm-btn.cancel {
            background: var(--brown-soft);
            color: var(--brown-dark);
            border: 1px solid var(--brown-light);
        }
        .confirm-btn.cancel:hover {
            background: var(--brown-light);
            color: white;
            transform: translateY(-2px);
        }

        @keyframes fadeIn { from { opacity: 0; } to { opacity: 1; } }
        @keyframes slideUp {
            from { transform: translateY(30px); opacity: 0; }
            to { transform: translateY(0); opacity: 1; }
        }

        /* Header */
        .hotel-header {
            background: var(--white);
            backdrop-filter: blur(10px);
            padding: 0.8rem 2rem;
            box-shadow: var(--shadow-sm);
            position: sticky;
            top: 0;
            z-index: 100;
            border-bottom: 1px solid rgba(196, 162, 122, 0.15);
        }

        .hotel-nav {
            max-width: 1400px;
            margin: 0 auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .logo-area { display: flex; align-items: center; gap: 1rem; }
        .logo-image {
            width: 55px;
            height: 55px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid var(--brown-light);
            box-shadow: var(--shadow-sm);
            transition: all 0.3s ease;
        }
        .logo-image:hover {
            transform: scale(1.05);
            border-color: var(--brown);
            box-shadow: var(--shadow-md);
        }
        .logo-text { display: flex; flex-direction: column; }
        .hotel-logo {
            font-family: 'Playfair Display', serif;
            font-size: 1.6rem;
            font-weight: 700;
            color: var(--brown-dark);
            letter-spacing: 1px;
            line-height: 1.2;
        }
        .hotel-logo span {
            color: var(--brown);
            font-size: 0.75rem;
            display: block;
            font-family: 'Montserrat', sans-serif;
            letter-spacing: 2px;
            font-weight: 500;
            text-transform: uppercase;
        }

        .nav-links {
            display: flex;
            gap: 2rem;
            align-items: center;
            position: relative;
        }
        .nav-links a {
            text-decoration: none;
            color: var(--text-light);
            font-weight: 500;
            font-size: 0.9rem;
            letter-spacing: 0.5px;
            transition: all 0.3s;
            position: relative;
        }
        .nav-links a::after {
            content: '';
            position: absolute;
            bottom: -5px;
            left: 0;
            width: 0;
            height: 2px;
            background: var(--brown-light);
            transition: width 0.3s;
        }
        .nav-links a:hover { color: var(--brown); }
        .nav-links a:hover::after { width: 100%; }
        .nav-links a.active { color: var(--brown-dark); font-weight: 600; }
        .nav-links a.active::after { width: 100%; }

        .notification-container { position: relative; display: inline-block; }
        .notification-bell {
            background: none;
            border: none;
            font-size: 1.3rem;
            color: var(--text-light);
            cursor: pointer;
            position: relative;
            padding: 0.5rem;
            transition: all 0.3s;
        }
        .notification-bell:hover { color: var(--brown); transform: scale(1.1); }
        .notification-badge {
            position: absolute;
            top: 0;
            right: 0;
            background: var(--error);
            color: var(--white);
            font-size: 0.7rem;
            font-weight: 600;
            min-width: 18px;
            height: 18px;
            border-radius: 9px;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 0 4px;
            border: 2px solid var(--white);
        }
        .notification-dropdown {
            position: absolute;
            top: 100%;
            right: -20px;
            width: 350px;
            background: var(--white);
            border-radius: 20px;
            box-shadow: var(--shadow-lg);
            margin-top: 1rem;
            display: none;
            z-index: 1000;
            overflow: hidden;
            border: var(--border-light);
        }
        .notification-dropdown.active { display: block; animation: slideDown 0.3s ease; }
        @keyframes slideDown {
            from { opacity: 0; transform: translateY(-10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .notification-header {
            padding: 1rem 1.5rem;
            background: var(--brown-soft);
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px solid rgba(196, 162, 122, 0.15);
        }
        .notification-header h3 { color: var(--brown-dark); font-size: 1rem; }
        .notification-header a { color: var(--brown); text-decoration: none; font-size: 0.85rem; font-weight: 600; }
        .notification-header a:hover { text-decoration: underline; }
        .notification-list { max-height: 350px; overflow-y: auto; }
        .notification-item {
            padding: 1rem 1.5rem;
            border-bottom: 1px solid rgba(196, 162, 122, 0.15);
            transition: background 0.3s;
            cursor: pointer;
        }
        .notification-item:hover { background: var(--brown-soft); }
        .notification-item.unread {
            background: rgba(196, 162, 122, 0.1);
            border-left: 3px solid var(--brown);
        }
        .notification-item .notification-title {
            font-weight: 600;
            color: var(--brown-dark);
            margin-bottom: 0.3rem;
            font-size: 0.95rem;
        }
        .notification-item .notification-title i { color: var(--brown); margin-right: 0.3rem; }
        .notification-item .notification-message {
            color: var(--text-light);
            font-size: 0.85rem;
            margin-bottom: 0.5rem;
            line-height: 1.4;
        }
        .notification-item .notification-time {
            color: var(--brown-light);
            font-size: 0.7rem;
            display: flex;
            align-items: center;
            gap: 0.3rem;
        }
        .notification-item .notification-booking {
            font-size: 0.75rem;
            color: var(--brown);
            margin-top: 0.3rem;
        }
        .notification-footer {
            padding: 1rem 1.5rem;
            background: var(--brown-soft);
            text-align: center;
            border-top: 1px solid rgba(196, 162, 122, 0.15);
        }
        .notification-footer a { color: var(--brown); text-decoration: none; font-weight: 600; font-size: 0.9rem; }
        .empty-notifications { padding: 2rem; text-align: center; color: var(--text-light); }
        .empty-notifications i { font-size: 2.5rem; color: var(--brown-light); margin-bottom: 0.5rem; }

        .logout-btn {
            background: var(--brown);
            color: var(--white) !important;
            padding: 0.6rem 1.8rem !important;
            border-radius: 50px !important;
            font-weight: 600 !important;
            transition: all 0.3s !important;
        }
        .logout-btn:hover {
            transform: translateY(-2px);
            background: var(--brown-dark);
        }
        .logout-btn::after { display: none !important; }

        /* Hero Section */
        .hero-section {
            background: linear-gradient(rgba(93, 74, 54, 0.8), rgba(139, 107, 77, 0.8)), url('img/bg-1.jpg') no-repeat center center/cover;
            background-attachment: fixed;
            height: 300px;
            display: flex;
            align-items: center;
            justify-content: center;
            text-align: center;
            margin: 2rem 2rem 2rem 2rem;
            border-radius: 30px;
            box-shadow: var(--shadow-lg);
            position: relative;
            overflow: hidden;
        }

        .hero-section::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(135deg, rgba(139, 107, 77, 0.3), rgba(196, 162, 122, 0.3));
            pointer-events: none;
        }

        .hero-content {
            color: var(--white);
            position: relative;
            z-index: 2;
            animation: fadeInUp 1s ease;
        }

        .hero-content h1 {
            font-family: 'Playfair Display', serif;
            font-size: 3.5rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
            text-shadow: 2px 2px 4px rgba(93, 74, 54, 0.3);
        }

        .hero-content p {
            font-size: 1.2rem;
            letter-spacing: 2px;
            font-weight: 300;
            background: rgba(255, 255, 255, 0.2);
            padding: 0.5rem 2rem;
            display: inline-block;
            border-radius: 50px;
            backdrop-filter: blur(5px);
            margin-bottom: 1rem;
        }

        .hero-content .location-badge {
            font-size: 0.9rem;
            background: rgba(93, 74, 54, 0.6);
            display: inline-block;
            padding: 0.4rem 1.5rem;
            border-radius: 50px;
            border: 1px solid rgba(255, 255, 255, 0.2);
            backdrop-filter: blur(5px);
        }

        /* Main Container */
        .dashboard-container {
            max-width: 1400px;
            margin: 0 auto 3rem;
            padding: 0 2rem;
        }

        /* Welcome Card */
        .welcome-card {
            background: var(--white);
            border-radius: 30px;
            padding: 2rem 2.5rem;
            margin-bottom: 3rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: var(--shadow-sm);
            border: var(--border-light);
            transition: all 0.3s;
            position: relative;
            overflow: hidden;
        }

        .welcome-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 5px;
            height: 100%;
            background: var(--gradient);
        }

        .welcome-card:hover {
            box-shadow: var(--shadow-md);
            transform: translateY(-2px);
        }

        .welcome-text h3 {
            font-family: 'Playfair Display', serif;
            font-size: 2rem;
            color: var(--brown-dark);
            margin-bottom: 0.8rem;
        }

        .user-detail {
            display: flex;
            gap: 2rem;
            flex-wrap: wrap;
        }

        .user-detail span {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            color: var(--text-light);
            font-size: 0.95rem;
            background: var(--brown-soft);
            padding: 0.5rem 1.2rem;
            border-radius: 40px;
            transition: all 0.3s;
        }

        .user-detail span:hover {
            background: var(--brown);
            color: var(--white);
        }

        .user-detail span:hover i { color: var(--white); }
        .user-detail i {
            color: var(--brown);
            width: 18px;
            transition: color 0.3s;
        }
        .member-badge {
            background: var(--gradient);
            color: var(--white);
            padding: 0.8rem 1.8rem;
            border-radius: 50px;
            font-weight: 600;
            box-shadow: var(--shadow-sm);
        }

        /* Action Cards */
        .action-cards {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 2rem;
            margin-bottom: 4rem;
            max-width: 900px;
            margin-left: auto;
            margin-right: auto;
        }

        .action-card {
            background: var(--white);
            border-radius: 30px;
            padding: 2.5rem 2rem;
            text-align: center;
            box-shadow: var(--shadow-sm);
            border: var(--border-light);
            transition: all 0.4s;
            text-decoration: none;
            color: inherit;
            position: relative;
            overflow: hidden;
            cursor: pointer;
        }

        .action-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 5px;
            background: var(--gradient);
            transform: scaleX(0);
            transition: transform 0.4s;
        }

        .action-card:hover {
            transform: translateY(-10px);
            box-shadow: var(--shadow-hover);
            border-color: var(--brown);
        }

        .action-card:hover::before { transform: scaleX(1); }
        .action-icon {
            width: 100px;
            height: 100px;
            background: var(--brown-soft);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1.5rem;
            border: 3px solid transparent;
            transition: all 0.4s;
        }
        .action-card:hover .action-icon {
            border-color: var(--brown-light);
            background: var(--white);
        }
        .action-icon i {
            font-size: 3rem;
            color: var(--brown);
            transition: all 0.4s;
        }
        .action-card:hover .action-icon i {
            transform: scale(1.1);
            color: var(--brown-dark);
        }
        .action-card h3 {
            font-family: 'Playfair Display', serif;
            font-size: 1.8rem;
            color: var(--brown-dark);
            margin-bottom: 0.8rem;
        }
        .action-card p {
            color: var(--text-light);
            font-size: 1rem;
            margin-bottom: 1.5rem;
        }
        .price-tag {
            display: inline-block;
            background: var(--gradient);
            color: var(--white);
            padding: 0.5rem 2rem;
            border-radius: 50px;
            font-weight: 700;
            font-size: 1.1rem;
            box-shadow: var(--shadow-sm);
        }

        /* Section Headers */
        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
        }

        .section-header h2 {
            font-family: 'Playfair Display', serif;
            font-size: 2.2rem;
            color: var(--brown-dark);
            position: relative;
            padding-bottom: 0.8rem;
        }

        .section-header h2::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            width: 70px;
            height: 4px;
            background: var(--gradient);
            border-radius: 2px;
        }

        .section-badge {
            background: var(--gradient);
            color: var(--white);
            padding: 0.5rem 1.5rem;
            border-radius: 50px;
            font-weight: 500;
            font-size: 0.9rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            box-shadow: var(--shadow-sm);
        }

        .view-link {
            color: var(--brown-dark);
            text-decoration: none;
            font-weight: 600;
            font-size: 0.95rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            transition: all 0.3s;
            padding: 0.5rem 1.2rem;
            border-radius: 40px;
            background: var(--brown-soft);
        }

        .view-link:hover {
            background: var(--gradient);
            color: var(--white);
            gap: 1rem;
        }
        .view-link:hover i { color: var(--white); }

        /* Activities Grid */
        .activities-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 1.5rem;
            margin-bottom: 4rem;
        }

        .activity-item {
            background: var(--white);
            padding: 2rem 1.5rem;
            border-radius: 25px;
            text-align: center;
            box-shadow: var(--shadow-sm);
            border: var(--border-light);
            transition: all 0.4s;
            position: relative;
            overflow: hidden;
        }

        .activity-item::before {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            height: 3px;
            background: var(--gradient);
            transform: scaleX(0);
            transition: transform 0.4s;
        }

        .activity-item:hover {
            transform: translateY(-8px);
            box-shadow: var(--shadow-hover);
            border-color: var(--brown);
        }

        .activity-item:hover::before { transform: scaleX(1); }
        .activity-icon-wrapper {
            width: 80px;
            height: 80px;
            background: var(--brown-soft);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1.5rem;
            transition: all 0.4s;
        }
        .activity-item:hover .activity-icon-wrapper {
            background: var(--gradient);
            transform: rotate(360deg) scale(1.1);
        }
        .activity-icon-wrapper i {
            font-size: 2.2rem;
            color: var(--brown);
            transition: all 0.4s;
        }
        .activity-item:hover .activity-icon-wrapper i { color: var(--white); }
        .activity-item h3 {
            font-family: 'Playfair Display', serif;
            color: var(--brown-dark);
            margin-bottom: 0.5rem;
            font-size: 1.2rem;
        }
        .activity-item p {
            color: var(--text-light);
            font-size: 0.9rem;
            line-height: 1.6;
        }

        /* Stats Grid */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 1.5rem;
            margin-bottom: 4rem;
        }

        .stat-card {
            background: var(--white);
            padding: 2rem;
            border-radius: 25px;
            text-align: center;
            box-shadow: var(--shadow-sm);
            border: var(--border-light);
            transition: all 0.4s;
            position: relative;
            overflow: hidden;
        }

        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 100%;
            background: var(--gradient);
            opacity: 0;
            transition: opacity 0.4s;
            z-index: 1;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-hover);
        }

        .stat-card:hover::before { opacity: 0.05; }
        .stat-icon {
            width: 70px;
            height: 70px;
            background: var(--brown-soft);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1.2rem;
            position: relative;
            z-index: 2;
        }
        .stat-icon i {
            font-size: 2rem;
            color: var(--brown);
        }
        .stat-card h4 {
            color: var(--text-light);
            font-size: 0.95rem;
            margin-bottom: 0.5rem;
            text-transform: uppercase;
            letter-spacing: 1px;
            position: relative;
            z-index: 2;
        }
        .stat-number {
            font-size: 2.8rem;
            font-weight: 700;
            color: var(--brown-dark);
            font-family: 'Playfair Display', serif;
            line-height: 1.2;
            position: relative;
            z-index: 2;
        }

        /* GCash Form Fields */
        .gcash-form-fields {
            background: var(--brown-soft);
            padding: 1rem;
            border-radius: 12px;
            margin: 1rem 0;
            display: none;
        }
        .gcash-form-fields.active { display: block; animation: fadeInUp 0.3s ease; }
        .gcash-form-fields h4 { color: var(--brown-dark); margin-bottom: 1rem; font-size: 0.95rem; }
        .gcash-info {
            background: rgba(139, 107, 77, 0.1);
            padding: 0.8rem;
            border-radius: 8px;
            margin-bottom: 1rem;
            font-size: 0.85rem;
            color: var(--brown-dark);
        }

        /* Quick Actions */
        .quick-actions {
            display: flex;
            gap: 1rem;
            justify-content: flex-end;
            flex-wrap: wrap;
            margin-top: 2rem;
        }

        .quick-action-btn {
            background: var(--white);
            border: 1px solid rgba(196, 162, 122, 0.3);
            padding: 0.8rem 2rem;
            border-radius: 50px;
            color: var(--brown-dark);
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            transition: all 0.3s;
            text-decoration: none;
            box-shadow: var(--shadow-sm);
            cursor: pointer;
        }

        .quick-action-btn:hover {
            background: var(--gradient);
            color: var(--white);
            border-color: transparent;
            transform: translateY(-3px);
            box-shadow: var(--shadow-lg);
        }
        .quick-action-btn:hover i { color: var(--white); }
        .quick-action-btn i {
            color: var(--brown);
            transition: color 0.3s;
        }

        /* Modal Styles */
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(93, 74, 54, 0.5);
            backdrop-filter: blur(8px);
            animation: fadeIn 0.3s ease;
        }

        .modal.show { display: flex; align-items: center; justify-content: center; }
        .modal-content {
            background: var(--white);
            margin: 3% auto;
            width: 90%;
            max-width: 1100px;
            border-radius: 24px;
            box-shadow: var(--shadow-lg);
            animation: slideUp 0.4s ease;
            max-height: 85vh;
            overflow-y: auto;
            position: relative;
        }
        .modal-header {
            background: var(--white);
            padding: 1.2rem 2rem;
            border-bottom: 1px solid rgba(196, 162, 122, 0.15);
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: sticky;
            top: 0;
            z-index: 10;
            border-radius: 24px 24px 0 0;
        }
        .modal-header h2 {
            font-family: 'Playfair Display', serif;
            color: var(--brown-dark);
            font-size: 1.5rem;
            margin: 0;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        .modal-header h2 i { color: var(--brown); font-size: 1.3rem; }
        .close-modal {
            color: var(--text-light);
            font-size: 1.8rem;
            font-weight: 300;
            cursor: pointer;
            transition: all 0.3s;
            line-height: 1;
            width: 36px;
            height: 36px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
        }
        .close-modal:hover {
            background: var(--brown-soft);
            color: var(--brown-dark);
            transform: rotate(90deg);
        }
        .modal-body { padding: 2rem; }
        .modal-filters {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));
            gap: 1rem;
            margin-bottom: 2rem;
            padding: 1.5rem;
            background: var(--brown-soft);
            border-radius: 20px;
        }
        .filter-group { display: flex; flex-direction: column; }
        .filter-group label {
            font-size: 0.75rem;
            color: var(--brown-dark);
            margin-bottom: 0.2rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .filter-input {
            padding: 0.7rem;
            border: 1px solid rgba(196, 162, 122, 0.2);
            border-radius: 12px;
            font-size: 0.9rem;
            transition: all 0.3s;
            background: var(--white);
        }
        .filter-input:focus {
            outline: none;
            border-color: var(--brown);
            box-shadow: 0 0 0 3px rgba(139, 107, 77, 0.1);
        }
        .filter-btn {
            background: var(--brown);
            color: var(--white);
            border: none;
            border-radius: 40px;
            padding: 0.7rem 1.5rem;
            font-weight: 500;
            font-size: 0.9rem;
            cursor: pointer;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            height: 42px;
            margin-top: 20px;
        }
        .filter-btn:hover {
            background: var(--brown-dark);
            transform: translateY(-2px);
            box-shadow: var(--shadow-md);
        }
        .modal-rooms-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(260px, 1fr));
            gap: 1.5rem;
            margin-top: 1rem;
        }
        .modal-room-card {
            background: var(--white);
            border-radius: 20px;
            overflow: hidden;
            box-shadow: var(--shadow-sm);
            border: 1px solid rgba(196, 162, 122, 0.15);
            transition: all 0.3s;
            cursor: pointer;
        }
        .modal-room-card:hover {
            transform: translateY(-6px);
            box-shadow: var(--shadow-hover);
            border-color: var(--brown);
        }
        .modal-room-image {
            height: 160px;
            background-size: cover;
            background-position: center;
            position: relative;
        }
        .room-badge {
            position: absolute;
            top: 0.8rem;
            right: 0.8rem;
            background: var(--gradient);
            color: var(--white);
            padding: 0.2rem 1rem;
            border-radius: 30px;
            font-size: 0.7rem;
            font-weight: 600;
            box-shadow: var(--shadow-sm);
        }
        .modal-room-info { padding: 1.2rem; }
        .modal-room-type {
            display: inline-block;
            background: var(--brown-soft);
            padding: 0.2rem 1rem;
            border-radius: 30px;
            font-size: 0.7rem;
            color: var(--brown-dark);
            font-weight: 600;
            margin-bottom: 0.5rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .modal-room-name {
            font-family: 'Playfair Display', serif;
            color: var(--brown-dark);
            font-size: 1.1rem;
            margin-bottom: 0.3rem;
        }
        .modal-room-capacity {
            color: var(--text-light);
            font-size: 0.8rem;
            margin-bottom: 0.3rem;
        }
        .modal-room-capacity i {
            color: var(--brown);
            width: 16px;
        }
        .modal-room-price {
            font-weight: 700;
            color: var(--brown-dark);
            font-size: 1.2rem;
            margin: 0.5rem 0;
        }
        .modal-room-price small {
            font-size: 0.7rem;
            font-weight: 400;
            color: var(--text-light);
        }
        .select-room-btn {
            width: 100%;
            padding: 0.7rem;
            background: var(--white);
            color: var(--brown-dark);
            border: 1px solid var(--brown);
            border-radius: 40px;
            font-weight: 500;
            font-size: 0.85rem;
            cursor: pointer;
            transition: all 0.3s;
            margin-top: 0.5rem;
        }
        .select-room-btn:hover {
            background: var(--gradient);
            color: var(--white);
            transform: translateY(-2px);
            border-color: transparent;
        }
        .select-room-btn:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }
        .no-results {
            text-align: center;
            padding: 3rem;
            background: var(--brown-soft);
            border-radius: 20px;
            grid-column: 1 / -1;
        }
        .no-results i {
            font-size: 3rem;
            color: var(--brown);
            margin-bottom: 1rem;
        }
        .no-results h3 { color: var(--brown-dark); margin-bottom: 0.5rem; }
        .no-results p { color: var(--text-light); }

        .booking-form-container {
            background: var(--brown-soft);
            border-radius: 20px;
            padding: 1.5rem;
            margin-top: 1rem;
        }
        .form-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
        }
        .form-header h3 {
            color: var(--brown-dark);
            font-family: 'Playfair Display', serif;
            font-size: 1.3rem;
        }
        .back-to-rooms {
            background: none;
            border: 1px solid var(--brown);
            color: var(--brown-dark);
            padding: 0.4rem 1.2rem;
            border-radius: 30px;
            cursor: pointer;
            font-weight: 500;
            font-size: 0.85rem;
            transition: all 0.3s;
        }
        .back-to-rooms:hover {
            background: var(--gradient);
            color: var(--white);
            border-color: transparent;
        }
        .booking-summary {
            background: var(--white);
            padding: 1.2rem;
            border-radius: 15px;
            margin-bottom: 1.5rem;
            display: flex;
            gap: 1.5rem;
            flex-wrap: wrap;
        }
        .selected-room-info {
            display: flex;
            gap: 1rem;
            flex: 2;
            min-width: 250px;
        }
        .selected-room-info img {
            width: 80px;
            height: 80px;
            border-radius: 12px;
            object-fit: cover;
        }
        .selected-room-info h4 {
            color: var(--brown-dark);
            margin-bottom: 0.2rem;
            font-size: 1rem;
        }
        .selected-room-price {
            color: var(--brown);
            font-weight: 700;
            font-size: 1rem;
            margin-top: 0.3rem;
        }
        .booking-dates {
            flex: 1;
            background: var(--brown-soft);
            padding: 0.8rem;
            border-radius: 12px;
            font-size: 0.85rem;
        }
        .booking-dates div {
            margin-bottom: 0.3rem;
            color: var(--brown-dark);
        }
        .booking-dates i {
            color: var(--brown);
            width: 18px;
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
            margin-bottom: 1rem;
        }
        .form-group { margin-bottom: 1rem; }
        .form-group label {
            display: block;
            margin-bottom: 0.2rem;
            color: var(--brown-dark);
            font-weight: 500;
            font-size: 0.85rem;
        }
        .form-group label i {
            color: var(--brown);
            margin-right: 0.3rem;
        }
        .form-control {
            width: 100%;
            padding: 0.7rem;
            border: 1px solid rgba(196, 162, 122, 0.2);
            border-radius: 12px;
            font-size: 0.9rem;
            transition: all 0.3s;
            background: var(--white);
        }
        .form-control:focus {
            outline: none;
            border-color: var(--brown);
        }
        .form-control[readonly] {
            background: var(--brown-soft);
            cursor: not-allowed;
        }

        .payment-methods {
            display: flex;
            gap: 1rem;
            margin: 1rem 0;
            flex-wrap: wrap;
        }
        .payment-option {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.8rem 1.2rem;
            border: 1px solid rgba(196, 162, 122, 0.2);
            border-radius: 12px;
            cursor: pointer;
            transition: all 0.3s;
            flex: 1;
            min-width: 140px;
        }
        .payment-option:hover {
            border-color: var(--brown);
            background: var(--brown-soft);
        }
        .payment-option input[type="radio"] {
            width: 16px;
            height: 16px;
            accent-color: var(--brown);
        }
        .payment-option i {
            color: var(--brown);
            font-size: 1.1rem;
            width: 22px;
        }

        .price-breakdown {
            background: var(--white);
            padding: 1.2rem;
            border-radius: 15px;
            margin: 1.5rem 0;
        }
        .price-breakdown h4 {
            color: var(--brown-dark);
            margin-bottom: 0.8rem;
            padding-bottom: 0.5rem;
            border-bottom: 1px solid rgba(196, 162, 122, 0.15);
            font-size: 1rem;
        }
        .price-item {
            display: flex;
            justify-content: space-between;
            margin-bottom: 0.3rem;
            color: var(--text-light);
            font-size: 0.9rem;
        }
        .price-total {
            display: flex;
            justify-content: space-between;
            margin-top: 0.8rem;
            padding-top: 0.8rem;
            border-top: 2px dashed rgba(139, 107, 77, 0.3);
            font-weight: 700;
            color: var(--brown-dark);
            font-size: 1.1rem;
        }

        .submit-booking-btn {
            width: 100%;
            padding: 1rem;
            background: var(--gradient);
            color: var(--white);
            border: none;
            border-radius: 40px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
        }
        .submit-booking-btn:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-md);
        }

        /* Footer */
        .footer {
            background: var(--brown-dark);
            color: var(--white);
            padding: 2.5rem 2rem;
            margin-top: 3rem;
            border-radius: 30px 30px 0 0;
        }

        .footer-content {
            max-width: 1400px;
            margin: 0 auto;
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 2rem;
        }

        .footer-section h3 {
            font-family: 'Playfair Display', serif;
            font-size: 1.2rem;
            margin-bottom: 1rem;
            color: var(--white);
        }

        .footer-section p {
            line-height: 1.6;
            opacity: 0.8;
            font-size: 0.9rem;
        }

        .footer-section .social-links {
            display: flex;
            gap: 1rem;
            margin-top: 1rem;
        }

        .footer-section .social-links a {
            color: var(--white);
            width: 36px;
            height: 36px;
            background: rgba(255,255,255,0.1);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.3s;
            text-decoration: none;
        }

        .footer-section .social-links a:hover {
            background: var(--brown-light);
            transform: translateY(-2px);
        }

        .footer-section ul { list-style: none; }
        .footer-section ul li {
            margin-bottom: 0.6rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-size: 0.9rem;
        }
        .footer-section ul li i { color: var(--brown-light); width: 18px; }
        .footer-section ul li a {
            color: var(--white);
            text-decoration: none;
            opacity: 0.8;
            transition: opacity 0.3s;
        }
        .footer-section ul li a:hover { opacity: 1; color: var(--brown-light); }
        .copyright {
            text-align: center;
            padding-top: 1.5rem;
            margin-top: 1.5rem;
            border-top: 1px solid rgba(255,255,255,0.1);
            opacity: 0.6;
            font-size: 0.85rem;
        }

        @keyframes fadeInUp {
            from { opacity: 0; transform: translateY(30px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .fade-in-up { animation: fadeInUp 0.6s ease; }

        /* Responsive */
        @media (max-width: 1200px) {
            .activities-grid { grid-template-columns: repeat(3, 1fr); }
            .footer-content { grid-template-columns: repeat(2, 1fr); }
        }
        @media (max-width: 992px) {
            .activities-grid { grid-template-columns: repeat(2, 1fr); }
            .stats-grid { grid-template-columns: repeat(2, 1fr); }
            .events-grid { grid-template-columns: repeat(2, 1fr); }
            .action-cards { grid-template-columns: 1fr; max-width: 500px; }
            .payment-methods { flex-direction: column; }
            .payment-option { width: 100%; }
        }
        @media (max-width: 768px) {
            .hero-content h1 { font-size: 2.2rem; }
            .welcome-card { flex-direction: column; text-align: center; gap: 1.5rem; padding: 2rem; }
            .user-detail { justify-content: center; }
            .location-section { flex-direction: column; text-align: center; }
            .location-info { justify-content: center; }
            .contact-info { flex-direction: column; width: 100%; }
            .contact-item { justify-content: center; }
            .hotel-nav { flex-direction: column; gap: 1rem; }
            .nav-links { flex-wrap: wrap; justify-content: center; gap: 1rem; }
            .logo-area { justify-content: center; }
            .activities-grid { grid-template-columns: 1fr; }
            .stats-grid { grid-template-columns: 1fr; }
            .events-grid { grid-template-columns: 1fr; }
            .quick-actions { justify-content: center; }
            .modal-content { width: 95%; margin: 2% auto; }
            .modal-filters { grid-template-columns: 1fr; }
            .filter-btn { margin-top: 0; }
            .form-row { grid-template-columns: 1fr; }
            .footer-content { grid-template-columns: 1fr; text-align: center; }
            .footer-section ul li { justify-content: center; }
            .footer-section .social-links { justify-content: center; }
            .notification-dropdown { width: 300px; right: -70px; }
            .toast-container { max-width: 300px; right: 10px; top: 10px; }
            .booking-summary { flex-direction: column; }
            .selected-room-info { flex-direction: column; align-items: center; text-align: center; }
            .booking-dates { text-align: center; }
        }
    </style>
</head>
<body>
    <!-- Toast Notification Container -->
    <div id="toastContainer" class="toast-container"></div>

    <!-- Custom Confirm Dialog -->
    <div id="confirmDialog" class="confirm-dialog-overlay">
        <div class="confirm-dialog">
            <div class="confirm-dialog-icon">
                <i class="fas fa-question-circle"></i>
            </div>
            <h3 id="confirmTitle">Confirm Action</h3>
            <p id="confirmMessage">Are you sure you want to proceed?</p>
            <div class="confirm-dialog-actions">
                <button class="confirm-btn cancel" id="confirmCancel">Cancel</button>
                <button class="confirm-btn confirm" id="confirmOk">Confirm</button>
            </div>
        </div>
    </div>

    <!-- Display Session Messages as Toast -->
    <?php if ($toast_message && $toast_type): ?>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            showToast('<?php echo addslashes($toast_message); ?>', '<?php echo $toast_type; ?>');
        });
    </script>
    <?php endif; ?>

    <!-- Header -->
    <header class="hotel-header">
        <div class="hotel-nav">
            <div class="logo-area">
                <img src="img/logo.png" alt="Tuburan 360 Logo" class="logo-image" onerror="this.style.display='none'">
                <div class="logo-text">
                    <div class="hotel-logo">
                        TUBURAN 360
                        <span>RESTAURANT & SUNSET VIEWDECK</span>
                    </div>
                </div>
            </div>
            <div class="nav-links">
                <a href="dashboard.php" class="active">HOME</a>
                <a href="rooms.php">ROOMS</a>
                <a href="dashboard-gallery.php">GALLERY</a>
                <a href="dashboard-contact.php">CONTACT</a>
                
                <!-- Notification Bell -->
                <div class="notification-container">
                    <button class="notification-bell" onclick="toggleNotifications()">
                        <i class="fas fa-bell"></i>
                        <?php if ($unread_notifications > 0): ?>
                            <span class="notification-badge"><?php echo $unread_notifications; ?></span>
                        <?php endif; ?>
                    </button>
                    
                    <!-- Notification Dropdown -->
                    <div class="notification-dropdown" id="notificationDropdown">
                        <div class="notification-header">
                            <h3><i class="fas fa-bell"></i> Notifications</h3>
                            <?php if ($unread_notifications > 0): ?>
                                <a href="?mark_all_read=1"><i class="fas fa-check-double"></i> Mark all read</a>
                            <?php endif; ?>
                        </div>
                        
                        <div class="notification-list">
                            <?php if (empty($recent_notifications)): ?>
                                <div class="empty-notifications">
                                    <i class="fas fa-bell-slash"></i>
                                    <p>No notifications yet</p>
                                </div>
                            <?php else: ?>
                                <?php foreach ($recent_notifications as $notif): ?>
                                    <div class="notification-item <?php echo $notif['is_read'] ? '' : 'unread'; ?>" onclick="window.location.href='?mark_read=<?php echo $notif['id']; ?>'">
                                        <div class="notification-title">
                                            <i class="fas <?php 
                                                echo $notif['type'] == 'status_update' ? 'fa-info-circle' : 
                                                    ($notif['type'] == 'extension_approved' ? 'fa-clock' : 
                                                    ($notif['type'] == 'extension_rejected' ? 'fa-clock' : 
                                                    ($notif['type'] == 'cancellation_approved' ? 'fa-check-circle' : 
                                                    ($notif['type'] == 'cancellation_rejected' ? 'fa-times-circle' : 
                                                    ($notif['type'] == 'admin_message' ? 'fa-envelope' : 'fa-bell'))))); 
                                            ?>"></i>
                                            <?php echo htmlspecialchars($notif['subject']); ?>
                                        </div>
                                        <div class="notification-message">
                                            <?php echo htmlspecialchars(substr($notif['message'], 0, 100)) . (strlen($notif['message']) > 100 ? '...' : ''); ?>
                                        </div>
                                        <?php if (!empty($notif['room_name'])): ?>
                                            <div class="notification-booking">
                                                <i class="fas fa-bed"></i> <?php echo htmlspecialchars($notif['room_name']); ?>
                                                <?php if (!empty($notif['reservation_number'])): ?>
                                                    · #<?php echo $notif['reservation_number']; ?>
                                                <?php endif; ?>
                                            </div>
                                        <?php endif; ?>
                                        <div class="notification-time">
                                            <i class="far fa-clock"></i>
                                            <?php 
                                                $time = strtotime($notif['sent_at']);
                                                $now = time();
                                                $diff = $now - $time;
                                                
                                                if ($diff < 60) {
                                                    echo 'Just now';
                                                } elseif ($diff < 3600) {
                                                    echo floor($diff / 60) . ' min ago';
                                                } elseif ($diff < 86400) {
                                                    echo floor($diff / 3600) . ' hours ago';
                                                } else {
                                                    echo date('M d, Y', $time);
                                                }
                                            ?>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                        
                        <?php if ($total_notifications > 0): ?>
                            <div class="notification-footer">
                                <a href="notifications.php">View All (<?php echo $total_notifications; ?>)</a>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <a href="#" class="logout-btn" id="logoutBtn"><i class="fas fa-sign-out-alt"></i> LOGOUT</a>
            </div>
        </div>
    </header>

    <!-- Hero Section -->
    <div class="hero-section">
        <div class="hero-content">
            <h1>WELCOME</h1>
            <p><?php echo htmlspecialchars($user['full_name']); ?></p>
            <div class="location-badge">
                <i class="fas fa-map-marker-alt"></i> Brgy. Kabangkalan, Tuburan, Cebu
            </div>
        </div>
    </div>

    <!-- Main Dashboard -->
    <div class="dashboard-container">
        <!-- Welcome Card -->
        <div class="welcome-card fade-in-up">
            <div class="welcome-text">
                <h3>Maayong adlaw, <?php echo htmlspecialchars(explode(' ', $user['full_name'])[0]); ?>!</h3>
                <div class="user-detail">
                    <span><i class="fas fa-envelope"></i> <?php echo htmlspecialchars($user['email']); ?></span>
                    <?php if (!empty($user['phone'])): ?>
                        <span><i class="fas fa-phone"></i> <?php echo htmlspecialchars($user['phone']); ?></span>
                    <?php endif; ?>
                    <span><i class="fas fa-calendar-alt"></i> Member since <?php echo date('M Y', strtotime($user['created_at'])); ?></span>
                </div>
            </div>
            <div class="member-badge">
                <i class="fas fa-mountain"></i> Mountain Explorer
            </div>
        </div>

        <!-- Action Cards -->
<div class="action-cards">
    <a href="#" class="action-card" onclick="openBookingModal(); return false;">
        <div class="action-icon">
            <i class="fas fa-bed"></i>
        </div>
        <h3>Book a Room</h3>
        <p>Experience breathtaking views from our cozy mountain-view rooms</p>
        <span class="price-tag">Book Now!</span>
    </a>
    <a href="my-reservations.php" class="action-card">
        <div class="action-icon">
            <i class="fas fa-calendar-check"></i>
        </div>
        <h3>My Reservations</h3>
        <p>View and manage all your bookings</p>
        <span class="price-tag"><?php echo $total_bookings; ?> Total Reservations</span>
    </a>
</div>

        <!-- Activities Section -->
        <div class="section-header">
            <h2>Explore Tuburan 360</h2>
            <span class="section-badge"><i class="fas fa-mountain"></i> <?php echo count($activities); ?> Experiences</span>
        </div>

        <div class="activities-grid">
            <?php foreach ($activities as $activity): ?>
            <div class="activity-item">
                <div class="activity-icon-wrapper">
                    <i class="fas <?php echo $activity['icon']; ?>"></i>
                </div>
                <h3><?php echo $activity['name']; ?></h3>
                <p><?php echo $activity['description']; ?></p>
            </div>
            <?php endforeach; ?>
        </div>

        <!-- Stats Section (No Pending) -->
        <div class="section-header">
            <h2>Your Journey</h2>
            <a href="my-reservations.php" class="view-link">View History <i class="fas fa-arrow-right"></i></a>
        </div>

        <div class="stats-grid">
    <div class="stat-card">
        <div class="stat-icon">
            <i class="fas fa-calendar-check"></i>
        </div>
        <h4>Total Visits</h4>
        <div class="stat-number"><?php echo $total_bookings; ?></div>
    </div>
    <div class="stat-card">
        <div class="stat-icon">
            <i class="fas fa-clock"></i>
        </div>
        <h4>Upcoming</h4>
        <div class="stat-number"><?php echo $upcoming; ?></div>
    </div>
    <div class="stat-card">
        <div class="stat-icon">
            <i class="fas fa-check-circle"></i>
        </div>
        <h4>Completed</h4>
        <div class="stat-number"><?php echo $completed; ?></div>
    </div>
    <div class="stat-card">
        <div class="stat-icon">
            <i class="fas fa-star"></i>
        </div>
        <h4>Rating</h4>
        <div class="stat-number">4.8 ★</div>
    </div>
</div>

        <!-- Quick Actions -->
        <div class="quick-actions">
            <a href="#" class="quick-action-btn" onclick="openBookingModal(); return false;">
                <i class="fas fa-bed"></i> Book a Room
            </a>
            <a href="my-reservations.php" class="quick-action-btn">
                <i class="fas fa-calendar-check"></i> My Reservations
            </a>
            <a href="dashboard-gallery.php" class="quick-action-btn">
                <i class="fas fa-camera"></i> Gallery
            </a>
        </div>
    </div>

    <!-- Footer -->
    <footer class="footer">
        <div class="footer-content">
            <div class="footer-section">
                <h3>TUBURAN 360</h3>
                <p>Where mountains meet the sky. Experience breathtaking 360-degree views, homegrown coffee, and unforgettable mountain adventures.</p>
                <div class="social-links">
                    <a href="https://www.facebook.com/tuburan360"><i class="fab fa-facebook-f"></i></a>
                    <a href="https://www.instagram.com/tuburan360cebu?utm_source=ig_web_button_share_sheet&igsh=ZDNlZDc0MzIxNw=="><i class="fab fa-instagram"></i></a>
                    <a href="https://www.tiktok.com/@tuburan.360?_r=1&_t=ZS-94jLegx37TO"><i class="fab fa-tiktok"></i></a>
                </div>
            </div>
            <div class="footer-section">
                <h3>Quick Links</h3>
                <ul>
                    <li><a href="dashboard.php">Home</a></li>
                    <li><a href="rooms.php">Rooms</a></li>
                    <li><a href="dashboard-gallery.php">Gallery</a></li>
                    <li><a href="dashboard-contact.php">Contact</a></li>
                </ul>
            </div>
            <div class="footer-section">
                <h3>Contact Info</h3>
                <ul>
                    <li><i class="fas fa-map-marker-alt"></i> Brgy. Kabangkalan, Tuburan, Cebu</li>
                    <li><i class="fas fa-phone-alt"></i> +63 (19) 317-7254</li>
                    <li><i class="fas fa-envelope"></i> tuburan360@gmail.com</li>
                    <li><i class="fas fa-clock"></i> Daily: 9AM - 8PM</li>
                </ul>
            </div>
        </div>
        <div class="copyright">
            &copy; 2026 Tuburan 360. All rights reserved. | Restaurant & Sunset Viewdeck
        </div>
    </footer>

    <!-- Booking Modal -->
    <div id="bookingModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2><i class="fas fa-bed"></i> Book a Room</h2>
                <span class="close-modal" onclick="closeBookingModal()">&times;</span>
            </div>
            
            <div class="modal-body">
                <!-- Search/Filter Section -->
                <div class="modal-filters">
                    <div class="filter-group">
                        <label>CHECK-IN</label>
                        <input type="date" id="modal_check_in" class="filter-input" min="<?php echo date('Y-m-d'); ?>" value="<?php echo date('Y-m-d'); ?>">
                    </div>
                    <div class="filter-group">
                        <label>CHECK-OUT</label>
                        <input type="date" id="modal_check_out" class="filter-input" min="<?php echo date('Y-m-d', strtotime('+1 day')); ?>" value="<?php echo date('Y-m-d', strtotime('+1 day')); ?>">
                    </div>
                    <div class="filter-group">
                        <label>GUESTS</label>
                        <select id="modal_guests" class="filter-input">
                            <option value="1">1 Guest</option>
                            <option value="2" selected>2 Guests</option>
                            <option value="3">3 Guests</option>
                            <option value="4">4 Guests</option>
                            <option value="5">5 Guests</option>
                            <option value="6">6 Guests</option>
                        </select>
                    </div>
                    <div class="filter-group">
                        <label>ROOM TYPE</label>
                        <select id="modal_room_type" class="filter-input">
                            <option value="all">All Types</option>
                            <?php foreach ($room_types as $type): ?>
                            <option value="<?php echo $type['room_type']; ?>"><?php echo ucfirst($type['room_type']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <button class="filter-btn" onclick="filterRooms()">
                        <i class="fas fa-search"></i> Search
                    </button>
                </div>

                <!-- Rooms Grid -->
                <div id="roomsGrid" class="modal-rooms-grid">
                    <!-- Rooms will be loaded here dynamically -->
                </div>

                <!-- Booking Form (Hidden by default) -->
                <div id="bookingFormContainer" class="booking-form-container" style="display: none;">
                    <div class="form-header">
                        <h3><i class="fas fa-file-signature"></i> Complete Your Booking</h3>
                        <button class="back-to-rooms" onclick="showRoomsGrid()">
                            <i class="fas fa-arrow-left"></i> Back
                        </button>
                    </div>
                    
                    <form id="roomBookingForm" method="POST" action="process-booking.php" onsubmit="return handleBookingSubmit(event)">
                        <input type="hidden" name="room_id" id="selected_room_id">
                        <input type="hidden" name="check_in" id="selected_check_in">
                        <input type="hidden" name="check_out" id="selected_check_out">
                        <input type="hidden" name="guests" id="selected_guests">
                        <input type="hidden" name="payment_method" id="selected_payment_method" value="cash">
                        <input type="hidden" name="gcash_number" id="gcash_number_input" value="">
                        <input type="hidden" name="gcash_name" id="gcash_name_input" value="">
                        <input type="hidden" name="gcash_reference" id="gcash_reference_input" value="">
                        
                        <div class="booking-summary">
                            <div class="selected-room-info">
                                <img id="selected_room_image" src="" alt="Room Image">
                                <div>
                                    <h4 id="selected_room_name"></h4>
                                    <p id="selected_room_details" style="font-size:0.8rem; color:#7F8C8D;"></p>
                                    <p class="selected-room-price" id="selected_room_price"></p>
                                </div>
                            </div>
                            
                            <div class="booking-dates">
                                <div><i class="fas fa-calendar"></i> <span id="display_check_in"></span> - <span id="display_check_out"></span></div>
                                <div><i class="fas fa-moon"></i> <span id="total_nights"></span> night(s)</div>
                                <div><i class="fas fa-users"></i> <span id="display_guests"></span> guest(s)</div>
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label><i class="fas fa-user"></i> Full Name</label>
                                <input type="text" name="guest_name" value="<?php echo $user['full_name']; ?>" readonly class="form-control">
                            </div>
                            <div class="form-group">
                                <label><i class="fas fa-envelope"></i> Email</label>
                                <input type="email" name="email" value="<?php echo $user['email']; ?>" readonly class="form-control">
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label><i class="fas fa-phone"></i> Contact Number</label>
                                <input type="tel" name="contact_number" placeholder="e.g., 09123456789" required class="form-control">
                            </div>
                            <div class="form-group">
                                <label><i class="fas fa-users"></i> Number of Guests</label>
                                <input type="number" name="final_guests" id="final_guests" min="1" max="10" required class="form-control">
                            </div>
                        </div>

                        <div class="form-group">
                            <label><i class="fas fa-comment"></i> Special Requests (Optional)</label>
                            <textarea name="special_requests" rows="2" class="form-control" placeholder="Any special requests? (dietary, allergies, occasion, etc.)"></textarea>
                        </div>

                        <!-- Payment Method Section - Only Cash and GCash -->
                        <div class="form-group">
                            <label><i class="fas fa-credit-card"></i> Mode of Payment</label>
                            <div class="payment-methods">
                                <label class="payment-option">
                                    <input type="radio" name="payment_method_radio" value="cash" checked onchange="selectPaymentMethod('cash')">
                                    <i class="fas fa-money-bill-wave"></i>
                                    <div>
                                        <strong>Cash</strong>
                                        <br><small style="color: #7F8C8D;">Pay upon arrival</small>
                                    </div>
                                </label>
                                
                                <label class="payment-option">
                                    <input type="radio" name="payment_method_radio" value="gcash" onchange="selectPaymentMethod('gcash')">
                                    <i class="fas fa-mobile-alt"></i>
                                    <div>
                                        <strong>GCash</strong>
                                        <br><small style="color: #7F8C8D;">Pay via GCash</small>
                                    </div>
                                </label>
                            </div>
                        </div>

                        <!-- GCash Form Fields -->
                        <div id="gcashFormFields" class="gcash-form-fields">
                            <h4><i class="fas fa-mobile-alt"></i> GCash Payment Details</h4>
                            <div class="gcash-info">
                                <p><strong>Pay to:</strong> Tuburan 360</p>
                                <p><strong>GCash Number:</strong> 0912 345 6789</p>
                                <p><strong>Account Name:</strong> Tuburan 360</p>
                            </div>
                            <div class="form-group">
                                <label><i class="fas fa-mobile-alt"></i> Your GCash Number *</label>
                                <input type="tel" id="gcashNumberField" placeholder="0912 345 6789" class="form-control">
                            </div>
                            <div class="form-group">
                                <label><i class="fas fa-user"></i> GCash Account Name *</label>
                                <input type="text" id="gcashNameField" placeholder="Enter your GCash account name" class="form-control">
                            </div>
                            <div class="form-group">
                                <label><i class="fas fa-receipt"></i> Reference Number (Optional)</label>
                                <input type="text" id="gcashReferenceField" placeholder="Enter GCash reference number if available" class="form-control">
                            </div>
                        </div>

                        <div class="price-breakdown">
                            <h4>Price Breakdown</h4>
                            <div class="price-item">
                                <span>Room Rate:</span>
                                <span>₱<span id="price_per_night">0</span>/night</span>
                            </div>
                            <div class="price-item">
                                <span>Total Nights:</span>
                                <span><span id="total_nights_price">0</span></span>
                            </div>
                            <div class="price-item">
                                <span>Service Fee:</span>
                                <span>₱0</span>
                            </div>
                            <div class="price-total">
                                <span>Total Amount:</span>
                                <span>₱<span id="total_amount">0</span></span>
                            </div>
                        </div>

                        <button type="submit" class="submit-booking-btn" id="submitBookingBtn">
                            <i class="fas fa-check-circle"></i> Confirm Booking
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script>
    // Room data from PHP
    const rooms = <?php echo json_encode($available_rooms); ?>;
    let selectedPaymentMethod = 'cash';

    // Toast notification system
    function showToast(message, type = 'info', duration = 5000) {
        const container = document.getElementById('toastContainer');
        
        const icons = {
            success: 'fa-check-circle',
            error: 'fa-exclamation-circle',
            warning: 'fa-exclamation-triangle',
            info: 'fa-info-circle'
        };
        
        const titles = {
            success: 'Success',
            error: 'Error',
            warning: 'Warning',
            info: 'Information'
        };
        
        const toast = document.createElement('div');
        toast.className = `toast toast-${type}`;
        toast.innerHTML = `
            <div class="toast-icon">
                <i class="fas ${icons[type] || 'fa-info-circle'}"></i>
            </div>
            <div class="toast-content">
                <div class="toast-title">${titles[type] || 'Notification'}</div>
                <div class="toast-message">${message}</div>
            </div>
            <button class="toast-close" onclick="this.parentElement.remove()">
                <i class="fas fa-times"></i>
            </button>
            <div class="toast-progress"></div>
        `;
        
        container.appendChild(toast);
        
        setTimeout(() => {
            if (toast.parentNode) {
                toast.classList.add('hiding');
                setTimeout(() => {
                    if (toast.parentNode) {
                        toast.remove();
                    }
                }, 300);
            }
        }, duration);
    }

    // Custom confirm dialog
    function showConfirm(options = {}) {
        return new Promise((resolve) => {
            const dialog = document.getElementById('confirmDialog');
            const titleEl = document.getElementById('confirmTitle');
            const messageEl = document.getElementById('confirmMessage');
            const cancelBtn = document.getElementById('confirmCancel');
            const okBtn = document.getElementById('confirmOk');
            
            titleEl.textContent = options.title || 'Confirm Action';
            messageEl.textContent = options.message || 'Are you sure you want to proceed?';
            
            const handleCancel = () => {
                dialog.style.display = 'none';
                cleanup();
                resolve(false);
            };
            
            const handleOk = () => {
                dialog.style.display = 'none';
                cleanup();
                resolve(true);
            };
            
            const handleOutsideClick = (e) => {
                if (e.target === dialog) {
                    dialog.style.display = 'none';
                    cleanup();
                    resolve(false);
                }
            };
            
            const cleanup = () => {
                cancelBtn.removeEventListener('click', handleCancel);
                okBtn.removeEventListener('click', handleOk);
                dialog.removeEventListener('click', handleOutsideClick);
            };
            
            cancelBtn.addEventListener('click', handleCancel);
            okBtn.addEventListener('click', handleOk);
            dialog.addEventListener('click', handleOutsideClick);
            
            dialog.style.display = 'flex';
        });
    }

    function selectPaymentMethod(method) {
        selectedPaymentMethod = method;
        document.getElementById('selected_payment_method').value = method;
        
        // Hide all payment details sections
        document.getElementById('gcashFormFields').classList.remove('active');
        
        // Show selected payment method fields
        if (method === 'gcash') {
            document.getElementById('gcashFormFields').classList.add('active');
        }
    }

    // Modal functionality
    const modal = document.getElementById('bookingModal');

    function openBookingModal() {
        modal.classList.add('show');
        document.body.style.overflow = 'hidden';
        // Load only available rooms (is_available = 1)
        const availableRoomsOnly = rooms.filter(room => room.is_available === 1 || room.is_available === true);
        loadRooms(availableRoomsOnly);
    }

    function closeBookingModal() {
        modal.classList.remove('show');
        document.body.style.overflow = 'auto';
        // Reset to rooms grid view
        showRoomsGrid();
    }

    window.addEventListener('click', function(event) {
        if (event.target === modal) {
            closeBookingModal();
        }
    });

    function loadRooms(roomsToShow) {
        const grid = document.getElementById('roomsGrid');
        
        if (!roomsToShow || roomsToShow.length === 0) {
            grid.innerHTML = `
                <div class="no-results">
                    <i class="fas fa-bed"></i>
                    <h3>No Rooms Available</h3>
                    <p>No rooms match your search criteria. Try adjusting your filters.</p>
                </div>
            `;
            return;
        }
        
        let html = '';
        roomsToShow.forEach(room => {
            // Check if room is available
            const isAvailable = room.is_available === 1 || room.is_available === true;
            const unavailableClass = !isAvailable ? 'unavailable-room' : '';
            
            html += `
                <div class="modal-room-card ${unavailableClass}" ${isAvailable ? `onclick="selectRoom(${room.id})"` : ''}>
                    <div class="modal-room-image" style="background-image: url('${room.primary_image || 'https://images.unsplash.com/photo-1566665797739-1674de7a421a'}');">
                        ${room.room_type === 'vip' ? '<span class="room-badge">VIP</span>' : ''}
                        ${!isAvailable ? '<span class="unavailable-badge">Not Available</span>' : ''}
                    </div>
                    <div class="modal-room-info">
                        <span class="modal-room-type">${room.room_type.charAt(0).toUpperCase() + room.room_type.slice(1)}</span>
                        <h3 class="modal-room-name">${room.room_name}</h3>
                        <div class="modal-room-capacity">
                            <i class="fas fa-users"></i> Max ${room.capacity} guests
                        </div>
                        <div class="modal-room-price">
                            ₱${parseInt(room.price_per_night).toLocaleString()} <small>/night</small>
                        </div>
                        <button class="select-room-btn" ${!isAvailable ? 'disabled' : ''} onclick="${isAvailable ? `event.stopPropagation(); selectRoom(${room.id})` : 'event.stopPropagation(); return false;'}">
                            ${isAvailable ? 'Select Room' : 'Unavailable'}
                        </button>
                    </div>
                </div>
            `;
        });
        
        grid.innerHTML = html;
    }

    function filterRooms() {
        const checkIn = document.getElementById('modal_check_in').value;
        const checkOut = document.getElementById('modal_check_out').value;
        const guests = parseInt(document.getElementById('modal_guests').value);
        const roomType = document.getElementById('modal_room_type').value;
        
        if (checkIn && checkOut && new Date(checkOut) <= new Date(checkIn)) {
            showToast('Check-out date must be after check-in date', 'error');
            return;
        }
        
        // Filter only available rooms
        let filtered = rooms.filter(room => room.is_available === 1 || room.is_available === true);
        
        if (guests) {
            filtered = filtered.filter(room => room.capacity >= guests);
        }
        
        if (roomType && roomType !== 'all') {
            filtered = filtered.filter(room => room.room_type === roomType);
        }
        
        loadRooms(filtered);
    }

    function selectRoom(roomId) {
        const room = rooms.find(r => r.id == roomId);
        if (!room) return;
        
        // Double-check if room is available
        if (room.is_available !== 1 && room.is_available !== true) {
            showToast('This room is no longer available for booking', 'error');
            // Reload rooms to refresh the list
            const availableRoomsOnly = rooms.filter(r => r.is_available === 1 || r.is_available === true);
            loadRooms(availableRoomsOnly);
            return;
        }
        
        const checkIn = document.getElementById('modal_check_in').value;
        const checkOut = document.getElementById('modal_check_out').value;
        const guests = document.getElementById('modal_guests').value;
        
        if (!checkIn || !checkOut) {
            showToast('Please select check-in and check-out dates first', 'warning');
            return;
        }
        
        if (new Date(checkOut) <= new Date(checkIn)) {
            showToast('Check-out date must be after check-in date', 'error');
            return;
        }
        
        const nights = Math.ceil((new Date(checkOut) - new Date(checkIn)) / (1000 * 60 * 60 * 24));
        const total = room.price_per_night * nights;
        
        document.getElementById('selected_room_id').value = room.id;
        document.getElementById('selected_check_in').value = checkIn;
        document.getElementById('selected_check_out').value = checkOut;
        document.getElementById('selected_guests').value = guests;
        
        document.getElementById('selected_room_image').src = room.primary_image || 'https://images.unsplash.com/photo-1566665797739-1674de7a421a';
        document.getElementById('selected_room_name').textContent = room.room_name;
        document.getElementById('selected_room_details').textContent = `${room.room_type.charAt(0).toUpperCase() + room.room_type.slice(1)} · Max ${room.capacity} guests`;
        document.getElementById('selected_room_price').textContent = `₱${parseInt(room.price_per_night).toLocaleString()}/night`;
        
        document.getElementById('display_check_in').textContent = new Date(checkIn).toLocaleDateString('en-US', { month: 'short', day: 'numeric' });
        document.getElementById('display_check_out').textContent = new Date(checkOut).toLocaleDateString('en-US', { month: 'short', day: 'numeric' });
        document.getElementById('display_guests').textContent = guests;
        
        document.getElementById('total_nights').textContent = nights;
        document.getElementById('total_nights_price').textContent = nights;
        document.getElementById('price_per_night').textContent = parseInt(room.price_per_night).toLocaleString();
        document.getElementById('total_amount').textContent = total.toLocaleString();
        
        document.getElementById('final_guests').value = guests;
        document.getElementById('final_guests').max = room.capacity;
        
        document.getElementById('roomsGrid').style.display = 'none';
        document.getElementById('bookingFormContainer').style.display = 'block';
        
        // Reset payment method selection to default
        selectPaymentMethod('cash');
        document.querySelector('input[name="payment_method_radio"][value="cash"]').checked = true;
    }

    function showRoomsGrid() {
        document.getElementById('roomsGrid').style.display = 'grid';
        document.getElementById('bookingFormContainer').style.display = 'none';
    }

    // Initialize with only available rooms
    const availableRoomsOnly = rooms.filter(room => room.is_available === 1 || room.is_available === true);
    loadRooms(availableRoomsOnly);

    // Set minimum dates for date inputs
    document.addEventListener('DOMContentLoaded', function() {
        const today = new Date().toISOString().split('T')[0];
        const tomorrow = new Date(Date.now() + 86400000).toISOString().split('T')[0];
        
        const checkInInput = document.getElementById('modal_check_in');
        const checkOutInput = document.getElementById('modal_check_out');
        
        if (checkInInput) {
            checkInInput.min = today;
            checkInInput.value = today;
        }
        if (checkOutInput) {
            checkOutInput.min = tomorrow;
            checkOutInput.value = tomorrow;
        }
        
        // Set default payment method
        selectPaymentMethod('cash');
    });

    // Logout with confirmation
    document.getElementById('logoutBtn').addEventListener('click', async function(e) {
        e.preventDefault();
        
        const confirmed = await showConfirm({
            title: 'Logout',
            message: 'Are you sure you want to logout?'
        });
        
        if (confirmed) {
            showToast('Logging out...', 'info', 2000);
            setTimeout(() => {
                window.location.href = 'logout.php';
            }, 2000);
        }
    });

    // Booking form submission handler
    async function handleBookingSubmit(e) {
        e.preventDefault();
        
        // Validate GCash fields if GCash is selected
        if (selectedPaymentMethod === 'gcash') {
            const gcashNumber = document.getElementById('gcashNumberField').value.trim();
            const gcashName = document.getElementById('gcashNameField').value.trim();
            
            if (!gcashNumber) {
                showToast('Please enter your GCash number', 'warning');
                return false;
            }
            
            if (!gcashName) {
                showToast('Please enter your GCash account name', 'warning');
                return false;
            }
            
            // Set hidden inputs
            document.getElementById('gcash_number_input').value = gcashNumber;
            document.getElementById('gcash_name_input').value = gcashName;
            document.getElementById('gcash_reference_input').value = document.getElementById('gcashReferenceField').value.trim();
        }
        
        const confirmed = await showConfirm({
            title: 'Confirm Booking',
            message: 'Please review your booking details before confirming.'
        });
        
        if (confirmed) {
            showToast('Processing your booking...', 'info', 2000);
            
            // Submit the form
            setTimeout(() => {
                document.getElementById('roomBookingForm').submit();
            }, 2000);
        }
        
        return false;
    }

    // Notification functions
    function toggleNotifications() {
        const dropdown = document.getElementById('notificationDropdown');
        dropdown.classList.toggle('active');
        
        setTimeout(() => {
            document.addEventListener('click', function closeDropdown(e) {
                if (!dropdown.contains(e.target) && !e.target.closest('.notification-bell')) {
                    dropdown.classList.remove('active');
                    document.removeEventListener('click', closeDropdown);
                }
            });
        }, 100);
    }

    document.addEventListener('click', function(e) {
        const dropdown = document.getElementById('notificationDropdown');
        const bell = document.querySelector('.notification-bell');
        
        if (dropdown && bell && dropdown.classList.contains('active') && 
            !dropdown.contains(e.target) && !bell.contains(e.target)) {
            dropdown.classList.remove('active');
        }
    });

    // Fallback for logo image error
    const logoImage = document.querySelector('.logo-image');
    if (logoImage) {
        logoImage.addEventListener('error', function() {
            this.style.display = 'none';
        });
    }
    </script>
</body>
</html>