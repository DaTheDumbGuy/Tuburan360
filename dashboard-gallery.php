<?php
// dashboard-gallery.php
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
        header('Location: dashboard-gallery.php');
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
        header('Location: dashboard-gallery.php');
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

// Get user's member badge
$member_badge = $user['member_badge'] ?? 'Mountain Explorer';

// Include Room class from config folder
require_once __DIR__ . '/config/Room.php';

// Create room object with error handling
try {
    $roomObj = new Room();
    $available_rooms = $roomObj->getAvailableRooms();
    $room_types = $roomObj->getRoomTypes();
} catch(Exception $e) {
    $available_rooms = [];
    $room_types = [];
    error_log("Room class error: " . $e->getMessage());
}

// Gallery Categories - All images using local paths
$gallery_categories = [
    'rooms' => [
        'name' => 'Rooms',
        'icon' => 'fa-bed',
        'description' => 'Our comfortable and cozy accommodations',
        'images' => [
            'img/room-1.jpg',
            'img/room-2.jpg',
            'img/room-3.jpg',
            'img/room-4.jpg',
            'img/room-5.jpg',
        ]
    ],
    'activities' => [
        'name' => 'Activities',
        'icon' => 'fa-hiking',
        'description' => 'Adventures and experiences at Tuburan 360',
        'images' => [
            'img/atv-1.jpg',
            'img/hiking-1.jpg',
            'img/bonfire-1.jpg',
            'img/camping-1.jpg',
            'img/bamboo-2.jpg',
        ]
    ],
    'view' => [
        'name' => '360° View',
        'icon' => 'fa-mountain',
        'description' => 'Breathtaking panoramic mountain views',
        'images' => [
            'img/viewdeck-1.jpg',
            'img/viewdeck-2.jpg',
            'img/viewdeck-3.jpg',
            'img/sunset-1.jpg',
            'img/sunset-2.jpg',
        ]
    ]
];

// F&B Menu Photos - Separate section with single card carousel
$fb_menu_photos = [
    'img/menu-1.jpg',
    'img/menu-2.jpg',
    'img/menu-3.jpg',
    'img/menu-4.jpg',
    'img/menu-5.jpg',
    'img/menu-6.jpg',
    'img/menu-7.jpg',
];

// Additional amenities (keeping for reference but not used in gallery)
$amenities = [
    ['icon' => 'fa-wifi', 'name' => 'Free WiFi'],
    ['icon' => 'fa-tv', 'name' => 'Smart TV'],
    ['icon' => 'fa-snowflake', 'name' => 'Air Conditioning'],
    ['icon' => 'fa-shower', 'name' => 'Hot & Cold Shower'],
    ['icon' => 'fa-coffee', 'name' => 'Coffee Maker'],
    ['icon' => 'fa-utensils', 'name' => 'Room Service'],
    ['icon' => 'fa-mountain', 'name' => 'Mountain View'],
    ['icon' => 'fa-wind', 'name' => 'Balcony'],
    ['icon' => 'fa-lock', 'name' => 'Safe Deposit Box'],
    ['icon' => 'fa-bath', 'name' => 'Bathrobes']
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
    <title>Tuburan 360 · Gallery</title>
    <link rel="icon" type="image/png" href="img/logo.png">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;500;600;700&family=Montserrat:wght@300;400;500;600&display=swap" rel="stylesheet">
    <style>
        /* ===== RESET & VARIABLES ===== */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        :root {
            /* BROWN - Primary Color */
            --brown-dark: #5D4A36;
            --brown: #8B6B4D;
            --brown-light: #C4A27A;
            --brown-soft: #F8F3EE;
            
            /* WHITE - Secondary Color */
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
            
            /* Toast Colors */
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

        /* ===== TOAST NOTIFICATIONS ===== */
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

        .toast-success {
            border-left-color: var(--toast-success);
        }

        .toast-success .toast-icon {
            background: rgba(76, 175, 80, 0.1);
            color: var(--toast-success);
        }

        .toast-error {
            border-left-color: var(--toast-error);
        }

        .toast-error .toast-icon {
            background: rgba(244, 67, 54, 0.1);
            color: var(--toast-error);
        }

        .toast-warning {
            border-left-color: var(--toast-warning);
        }

        .toast-warning .toast-icon {
            background: rgba(255, 152, 0, 0.1);
            color: var(--toast-warning);
        }

        .toast-info {
            border-left-color: var(--toast-info);
        }

        .toast-info .toast-icon {
            background: rgba(33, 150, 243, 0.1);
            color: var(--toast-info);
        }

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

        .toast-content {
            flex: 1;
        }

        .toast-title {
            font-weight: 600;
            color: var(--brown-dark);
            margin-bottom: 0.2rem;
            font-size: 0.95rem;
        }

        .toast-message {
            color: var(--text-light);
            font-size: 0.85rem;
            line-height: 1.4;
        }

        .toast-close {
            background: none;
            border: none;
            color: var(--text-light);
            cursor: pointer;
            font-size: 1.1rem;
            padding: 0.3rem;
            transition: color 0.3s;
            opacity: 0.6;
            flex-shrink: 0;
        }

        .toast-close:hover {
            opacity: 1;
            color: var(--brown-dark);
        }

        .toast-progress {
            position: absolute;
            bottom: 0;
            left: 0;
            height: 3px;
            background: var(--gradient);
            animation: toastProgress 5s linear forwards;
        }

        @keyframes toastSlideIn {
            from {
                transform: translateX(100%);
                opacity: 0;
            }
            to {
                transform: translateX(0);
                opacity: 1;
            }
        }

        @keyframes toastSlideOut {
            from {
                transform: translateX(0);
                opacity: 1;
            }
            to {
                transform: translateX(100%);
                opacity: 0;
            }
        }

        @keyframes toastProgress {
            from {
                width: 100%;
            }
            to {
                width: 0%;
            }
        }

        /* ===== CONFIRM DIALOG ===== */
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

        .confirm-btn.confirm:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-md);
        }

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

        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }

        @keyframes slideUp {
            from {
                transform: translateY(30px);
                opacity: 0;
            }
            to {
                transform: translateY(0);
                opacity: 1;
            }
        }

        /* ===== HEADER ===== */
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

        .logo-area {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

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

        .logo-text {
            display: flex;
            flex-direction: column;
        }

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

        .nav-links a:hover {
            color: var(--brown);
        }

        .nav-links a:hover::after {
            width: 100%;
        }

        .nav-links a.active {
            color: var(--brown-dark);
            font-weight: 600;
        }

        .nav-links a.active::after {
            width: 100%;
        }

        /* ===== NOTIFICATION BELL ===== */
        .notification-container {
            position: relative;
            display: inline-block;
        }
        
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
        
        .notification-bell:hover {
            color: var(--brown);
            transform: scale(1.1);
        }
        
        .notification-badge {
            position: absolute;
            top: 0;
            right: 0;
            background: #f44336;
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
        
        .notification-dropdown.active {
            display: block;
            animation: slideDown 0.3s ease;
        }
        
        .notification-header {
            padding: 1rem 1.5rem;
            background: var(--brown-soft);
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px solid rgba(196, 162, 122, 0.15);
        }
        
        .notification-header h3 {
            color: var(--brown-dark);
            font-size: 1rem;
        }
        
        .notification-header a {
            color: var(--brown);
            text-decoration: none;
            font-size: 0.85rem;
            font-weight: 600;
        }
        
        .notification-header a:hover {
            text-decoration: underline;
        }
        
        .notification-list {
            max-height: 350px;
            overflow-y: auto;
        }
        
        .notification-item {
            padding: 1rem 1.5rem;
            border-bottom: 1px solid rgba(196, 162, 122, 0.15);
            transition: background 0.3s;
            cursor: pointer;
        }
        
        .notification-item:hover {
            background: var(--brown-soft);
        }
        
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
        
        .notification-item .notification-title i {
            color: var(--brown);
            margin-right: 0.3rem;
        }
        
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
        
        .notification-footer a {
            color: var(--brown);
            text-decoration: none;
            font-weight: 600;
            font-size: 0.9rem;
        }
        
        .notification-footer a:hover {
            text-decoration: underline;
        }
        
        .empty-notifications {
            padding: 2rem;
            text-align: center;
            color: var(--text-light);
        }
        
        .empty-notifications i {
            font-size: 2.5rem;
            color: var(--brown-light);
            margin-bottom: 0.5rem;
        }

        .logout-btn {
            background: var(--brown);
            color: var(--white) !important;
            padding: 0.6rem 1.8rem !important;
            border-radius: 50px !important;
            font-weight: 600 !important;
            transition: all 0.3s !important;
            cursor: pointer;
        }

        .logout-btn:hover {
            transform: translateY(-2px);
            background: var(--brown);
        }

        .logout-btn::after {
            display: none !important;
        }

        .dashboard-btn {
            background: var(--gradient);
            color: var(--white) !important;
            padding: 0.6rem 1.8rem !important;
            border-radius: 50px !important;
            font-weight: 600 !important;
            box-shadow: var(--shadow-sm);
            transition: all 0.3s !important;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .dashboard-btn:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-lg);
            background: var(--brown-dark);
        }

        .dashboard-btn::after {
            display: none !important;
        }

        /* ===== PAGE HEADER WITH BACKGROUND IMAGE ===== */
        .page-header {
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

        .page-header::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(135deg, rgba(139, 107, 77, 0.3), rgba(196, 162, 122, 0.3));
            pointer-events: none;
        }

        .page-header-content {
            color: var(--white);
            position: relative;
            z-index: 2;
            animation: fadeInUp 1s ease;
        }

        .page-header-content h1 {
            font-family: 'Playfair Display', serif;
            font-size: 3.5rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
            text-shadow: 2px 2px 4px rgba(93, 74, 54, 0.3);
        }

        .page-header-content .breadcrumb {
            font-size: 1rem;
            letter-spacing: 2px;
            font-weight: 300;
            background: rgba(255, 255, 255, 0.2);
            padding: 0.5rem 2rem;
            display: inline-block;
            border-radius: 50px;
            backdrop-filter: blur(5px);
        }

        /* ===== MAIN CONTAINER ===== */
        .gallery-container {
            max-width: 1200px;
            margin: 0 auto 2.5rem;
            padding: 0 1.5rem;
        }

        /* ===== INTRO SECTION ===== */
        .intro-section {
            text-align: center;
            max-width: 700px;
            margin: 0 auto 3rem;
        }

        .intro-section h2 {
            font-family: 'Playfair Display', serif;
            font-size: 2.2rem;
            color: var(--brown-dark);
            margin-bottom: 0.8rem;
            position: relative;
            padding-bottom: 0.8rem;
        }

        .intro-section h2::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 50%;
            transform: translateX(-50%);
            width: 70px;
            height: 3px;
            background: var(--gradient);
            border-radius: 2px;
        }

        .intro-section p {
            color: var(--text-light);
            font-size: 1rem;
            line-height: 1.7;
        }

        /* ===== CATEGORY FILTER ===== */
        .category-filter {
            display: flex;
            justify-content: center;
            gap: 0.8rem;
            margin-bottom: 2.5rem;
            flex-wrap: wrap;
        }

        .filter-chip {
            background: var(--white);
            border: var(--border-light);
            padding: 0.6rem 1.5rem;
            border-radius: 40px;
            font-weight: 500;
            font-size: 0.9rem;
            color: var(--text-dark);
            cursor: pointer;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            gap: 0.6rem;
            box-shadow: var(--shadow-sm);
        }

        .filter-chip i {
            color: var(--brown);
            font-size: 1rem;
        }

        .filter-chip:hover {
            background: var(--brown-soft);
            transform: translateY(-2px);
        }

        .filter-chip.active {
            background: var(--gradient);
            color: var(--white);
            border-color: transparent;
        }

        .filter-chip.active i {
            color: var(--white);
        }

        /* ===== GALLERY SECTIONS ===== */
        .gallery-section {
            margin-bottom: 3rem;
            display: none;
        }

        .gallery-section.active {
            display: block;
        }

        .section-header {
            display: flex;
            align-items: center;
            gap: 0.8rem;
            margin-bottom: 1.5rem;
        }

        .section-header i {
            font-size: 1.5rem;
            color: var(--brown);
            background: var(--brown-soft);
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .section-header h2 {
            font-family: 'Playfair Display', serif;
            font-size: 1.6rem;
            color: var(--brown-dark);
        }

        .section-description {
            color: var(--text-light);
            margin-bottom: 1.5rem;
            font-size: 0.9rem;
        }

        /* ===== SIMPLE IMAGE GRID ===== */
        .image-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 1rem;
        }

        .gallery-image {
            position: relative;
            aspect-ratio: 1 / 1;
            border-radius: 12px;
            overflow: hidden;
            cursor: pointer;
            box-shadow: var(--shadow-sm);
            transition: all 0.3s;
            width: 100%;
            height: 100%;
        }

        .gallery-image:hover {
            transform: translateY(-3px);
            box-shadow: var(--shadow-hover);
        }

        .gallery-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.4s;
        }

        .gallery-image:hover img {
            transform: scale(1.08);
        }

        /* Simple overlay with just view icon */
        .image-overlay {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.2);
            display: flex;
            align-items: center;
            justify-content: center;
            opacity: 0;
            transition: opacity 0.3s;
        }

        .gallery-image:hover .image-overlay {
            opacity: 1;
        }

        .image-overlay i {
            color: white;
            font-size: 1.5rem;
            background: rgba(139, 107, 77, 0.8);
            width: 45px;
            height: 45px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            transform: scale(0.8);
            transition: transform 0.3s;
        }

        .gallery-image:hover .image-overlay i {
            transform: scale(1);
        }

        /* ===== F&B MENU SECTION - SMALLER CARD CAROUSEL ===== */
        .menu-section {
            margin: 3rem 0;
            background: var(--white);
            border-radius: 25px;
            padding: 2rem;
            box-shadow: var(--shadow-md);
            border: var(--border-light);
        }

        .menu-section .section-header {
            margin-bottom: 1.5rem;
        }

        .menu-section .section-header i {
            background: var(--gradient);
            color: var(--white);
        }

        .menu-carousel {
            max-width: 450px;
            margin: 0 auto;
            position: relative;
        }

        .menu-card {
            background: var(--white);
            border-radius: 16px;
            overflow: hidden;
            box-shadow: var(--shadow-lg);
            border: var(--border-light);
            transition: all 0.3s;
            cursor: pointer;
        }

        .menu-card:hover {
            transform: translateY(-3px);
            box-shadow: var(--shadow-hover);
        }

        .menu-card-image {
            aspect-ratio: 1 / 1;
            width: 100%;
            overflow: hidden;
        }

        .menu-card-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.4s;
        }

        .menu-card:hover .menu-card-image img {
            transform: scale(1.05);
        }

        .menu-card-content {
            padding: 1rem;
            text-align: center;
            border-top: 1px solid var(--brown-soft);
        }

        .menu-card-content h3 {
            font-family: 'Playfair Display', serif;
            color: var(--brown-dark);
            font-size: 1.1rem;
            margin-bottom: 0.2rem;
        }

        .menu-card-content p {
            color: var(--text-light);
            font-size: 0.8rem;
        }

        .menu-counter {
            text-align: center;
            margin-top: 0.8rem;
            color: var(--text-light);
            font-size: 0.85rem;
        }

        .menu-counter span {
            font-weight: 600;
            color: var(--brown);
        }

        .menu-nav {
            display: flex;
            justify-content: center;
            gap: 1rem;
            margin-top: 1.2rem;
        }

        .menu-nav-btn {
            background: var(--white);
            border: var(--border-light);
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.3s;
            color: var(--brown);
            font-size: 1rem;
            box-shadow: var(--shadow-sm);
        }

        .menu-nav-btn:hover {
            background: var(--gradient);
            color: var(--white);
            transform: scale(1.05);
        }

        .menu-dots {
            display: flex;
            justify-content: center;
            gap: 0.4rem;
            margin-top: 0.8rem;
        }

        .menu-dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: var(--brown-soft);
            cursor: pointer;
            transition: all 0.3s;
        }

        .menu-dot.active {
            background: var(--brown);
            transform: scale(1.2);
        }

        .menu-dot:hover {
            background: var(--brown-light);
        }

        /* ===== LIGHTBOX MODAL ===== */
        .lightbox-modal {
            display: none;
            position: fixed;
            z-index: 3000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.95);
            backdrop-filter: blur(10px);
            justify-content: center;
            align-items: center;
        }

        .lightbox-modal.show {
            display: flex;
        }

        .lightbox-content {
            position: relative;
            max-width: 85%;
            max-height: 85vh;
            animation: zoomIn 0.3s ease;
        }

        @keyframes zoomIn {
            from {
                transform: scale(0.5);
                opacity: 0;
            }
            to {
                transform: scale(1);
                opacity: 1;
            }
        }

        .lightbox-content img {
            max-width: 100%;
            max-height: 75vh;
            border-radius: 8px;
            box-shadow: 0 15px 30px rgba(0,0,0,0.4);
        }

        .lightbox-close {
            position: absolute;
            top: -30px;
            right: -30px;
            background: var(--white);
            border: none;
            width: 35px;
            height: 35px;
            border-radius: 50%;
            font-size: 1.3rem;
            cursor: pointer;
            color: var(--brown-dark);
            transition: all 0.3s;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .lightbox-close:hover {
            background: var(--brown);
            color: var(--white);
            transform: rotate(90deg);
        }

        .lightbox-nav {
            position: absolute;
            top: 50%;
            transform: translateY(-50%);
            background: rgba(255,255,255,0.2);
            border: none;
            width: 40px;
            height: 40px;
            border-radius: 50%;
            font-size: 1.3rem;
            cursor: pointer;
            color: white;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            justify-content: center;
            backdrop-filter: blur(5px);
        }

        .lightbox-nav:hover {
            background: var(--brown);
            color: white;
        }

        .lightbox-nav.prev {
            left: -40px;
        }

        .lightbox-nav.next {
            right: -40px;
        }

        .lightbox-caption {
            position: absolute;
            bottom: -30px;
            left: 0;
            right: 0;
            text-align: center;
            color: white;
            font-size: 0.9rem;
        }

        .lightbox-caption span {
            background: rgba(0,0,0,0.5);
            padding: 0.3rem 1.2rem;
            border-radius: 30px;
            display: inline-block;
        }

        /* Error fallback for missing images */
        .gallery-image img[src=""] {
            display: none;
        }

        /* ===== CTA SECTION ===== */
        .cta-section {
            background: var(--gradient-dark);
            border-radius: 20px;
            padding: 2.5rem;
            text-align: center;
            color: var(--white);
            margin-top: 3rem;
        }

        .cta-section h2 {
            font-family: 'Playfair Display', serif;
            font-size: 1.8rem;
            margin-bottom: 0.8rem;
        }

        .cta-section p {
            font-size: 0.95rem;
            margin-bottom: 1.5rem;
            opacity: 0.9;
        }

        .cta-buttons {
            display: flex;
            gap: 1rem;
            justify-content: center;
        }

        .cta-primary {
            background: var(--white);
            color: var(--brown-dark);
            border: none;
            padding: 0.7rem 1.8rem;
            border-radius: 40px;
            font-weight: 600;
            font-size: 0.85rem;
            cursor: pointer;
            transition: all 0.3s;
            text-decoration: none;
            display: inline-block;
        }

        .cta-primary:hover {
            background: var(--brown-dark);
            color: var(--white);
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(0,0,0,0.2);
        }

        .cta-secondary {
            background: transparent;
            color: var(--white);
            border: 2px solid var(--white);
            padding: 0.7rem 1.8rem;
            border-radius: 40px;
            font-weight: 600;
            font-size: 0.85rem;
            cursor: pointer;
            transition: all 0.3s;
            text-decoration: none;
            display: inline-block;
        }

        .cta-secondary:hover {
            background: var(--white);
            color: var(--brown-dark);
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(0,0,0,0.2);
        }

        /* ===== FOOTER ===== */
        .footer {
            background: var(--brown-dark);
            color: var(--white);
            padding: 2rem 1.5rem;
            margin-top: 2.5rem;
            border-radius: 25px 25px 0 0;
        }

        .footer-content {
            max-width: 1200px;
            margin: 0 auto;
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 1.5rem;
        }

        .footer-section h3 {
            font-family: 'Playfair Display', serif;
            font-size: 1.1rem;
            margin-bottom: 0.8rem;
            color: var(--white);
        }

        .footer-section p {
            line-height: 1.5;
            opacity: 0.8;
            font-size: 0.85rem;
        }

        .footer-section .social-links {
            display: flex;
            gap: 0.8rem;
            margin-top: 0.8rem;
        }

        .footer-section .social-links a {
            color: var(--white);
            width: 32px;
            height: 32px;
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

        .footer-section ul {
            list-style: none;
        }

        .footer-section ul li {
            margin-bottom: 0.5rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-size: 0.85rem;
        }

        .footer-section ul li i {
            color: var(--brown-light);
            width: 16px;
        }

        .footer-section ul li a {
            color: var(--white);
            text-decoration: none;
            opacity: 0.8;
            transition: opacity 0.3s;
        }

        .footer-section ul li a:hover {
            opacity: 1;
            color: var(--brown-light);
        }

        .copyright {
            text-align: center;
            padding-top: 1.2rem;
            margin-top: 1.2rem;
            border-top: 1px solid rgba(255,255,255,0.1);
            opacity: 0.6;
            font-size: 0.8rem;
        }

        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* ===== RESPONSIVE ===== */
        @media (max-width: 1200px) {
            .gallery-container {
                max-width: 1000px;
            }
            
            .image-grid {
                grid-template-columns: repeat(3, 1fr);
            }
        }
        
        @media (max-width: 992px) {
            .cta-buttons {
                flex-direction: column;
            }
            
            .image-grid {
                grid-template-columns: repeat(2, 1fr);
                gap: 1rem;
            }
        }
        
        @media (max-width: 768px) {
            .page-header {
                height: 220px;
                margin: 1rem;
            }
            
            .page-header-content h1 {
                font-size: 2.2rem;
            }
            
            .image-grid {
                grid-template-columns: 1fr;
            }
            
            .category-filter {
                flex-direction: column;
                padding: 0 1rem;
            }
            
            .filter-chip {
                width: 100%;
                justify-content: center;
            }
            
            .lightbox-nav.prev {
                left: 10px;
            }

            .lightbox-nav.next {
                right: 10px;
            }

            .lightbox-close {
                top: 10px;
                right: 10px;
            }
            
            .hotel-nav {
                flex-direction: column;
                gap: 1rem;
            }
            
            .nav-links {
                flex-wrap: wrap;
                justify-content: center;
                gap: 1rem;
            }
            
            .logo-area {
                justify-content: center;
            }
            
            .footer-content {
                grid-template-columns: 1fr;
                text-align: center;
                gap: 1.5rem;
            }
            
            .footer-section ul li {
                justify-content: center;
            }
            
            .footer-section .social-links {
                justify-content: center;
            }

            .menu-carousel {
                max-width: 100%;
            }
            
            .toast-container {
                max-width: 300px;
                right: 10px;
                top: 10px;
            }
            
            .notification-dropdown {
                width: 300px;
                right: -70px;
            }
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
                <a href="dashboard.php">HOME</a>
                <a href="rooms.php">ROOMS</a>
                <a href="dashboard-gallery.php" class="active">GALLERY</a>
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

    <!-- Page Header with Background Image -->
    <div class="page-header">
        <div class="page-header-content">
            <h1>OUR GALLERY</h1>
            <div class="breadcrumb">
                <span>HOME</span> <i class="fas fa-chevron-right" style="font-size: 0.8rem; margin: 0 0.5rem;"></i> 
                <span>GALLERY</span>
            </div>
        </div>
    </div>

    <!-- Main Container -->
    <div class="gallery-container">
        <!-- Category Filter (without F&B Menu) -->
        <div class="category-filter">
            <button class="filter-chip active" onclick="switchCategory('all')">
                <i class="fas fa-th-large"></i> All
            </button>
            <?php foreach ($gallery_categories as $key => $category): ?>
            <button class="filter-chip" onclick="switchCategory('<?php echo $key; ?>')">
                <i class="fas <?php echo $category['icon']; ?>"></i> <?php echo $category['name']; ?>
            </button>
            <?php endforeach; ?>
        </div>

        <!-- All Categories Section (visible by default) -->
        <div id="all-section" class="gallery-section active">
            <?php foreach ($gallery_categories as $key => $category): ?>
            <div class="section-header">
                <i class="fas <?php echo $category['icon']; ?>"></i>
                <h2><?php echo $category['name']; ?></h2>
            </div>
            <div class="image-grid">
                <?php foreach (array_slice($category['images'], 0, 6) as $index => $image): ?>
                <div class="gallery-image" onclick="openLightbox('<?php echo $key; ?>', <?php echo $index; ?>)">
                    <img src="<?php echo $image; ?>" alt="<?php echo $category['name']; ?>" 
                         onerror="this.parentElement.style.display='none'">
                    <div class="image-overlay">
                        <i class="fas fa-search-plus"></i>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endforeach; ?>
        </div>

        <!-- Individual Category Sections (hidden by default) -->
        <?php foreach ($gallery_categories as $key => $category): ?>
        <div id="<?php echo $key; ?>-section" class="gallery-section">
            <div class="section-header">
                <i class="fas <?php echo $category['icon']; ?>"></i>
                <h2><?php echo $category['name']; ?></h2>
            </div>
            <div class="image-grid">
                <?php foreach ($category['images'] as $index => $image): ?>
                <div class="gallery-image" onclick="openLightbox('<?php echo $key; ?>', <?php echo $index; ?>)">
                    <img src="<?php echo $image; ?>" alt="<?php echo $category['name']; ?>"
                         onerror="this.parentElement.style.display='none'">
                    <div class="image-overlay">
                        <i class="fas fa-search-plus"></i>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endforeach; ?>

        <!-- F&B Menu Section - Smaller Card Carousel -->
        <div class="menu-section">
            <div class="section-header">
                <i class="fas fa-utensils"></i>
                <h2>Food & Beverage Menu</h2>
            </div>
            
            <div class="menu-carousel">
                <div class="menu-card" id="menuCard">
                    <div class="menu-card-image">
                        <img src="<?php echo $fb_menu_photos[0]; ?>" alt="Menu Item 1" id="menuImage" onerror="this.src='img/placeholder.jpg'">
                    </div>
                    <div class="menu-card-content">
                        <h3>Menu Item <span id="menuNumber">1</span></h3>
                        <p>Click to view full size</p>
                    </div>
                </div>

                <div class="menu-counter">
                    <span id="currentMenu">1</span> / <span id="totalMenu"><?php echo count($fb_menu_photos); ?></span>
                </div>

                <div class="menu-nav">
                    <button class="menu-nav-btn" onclick="changeMenu(-1)"><i class="fas fa-chevron-left"></i></button>
                    <button class="menu-nav-btn" onclick="changeMenu(1)"><i class="fas fa-chevron-right"></i></button>
                </div>

                <div class="menu-dots" id="menuDots">
                    <?php for ($i = 0; $i < count($fb_menu_photos); $i++): ?>
                    <div class="menu-dot <?php echo $i === 0 ? 'active' : ''; ?>" onclick="goToMenu(<?php echo $i; ?>)"></div>
                    <?php endfor; ?>
                </div>
            </div>
        </div>

        <!-- CTA Section -->
        <div class="cta-section">
            <h2>Ready to Experience Paradise?</h2>
            <p>Book your stay now and enjoy the best mountain views in Tuburan</p>
            <div class="cta-buttons">
                <a href="rooms.php" class="cta-primary"><i class="fas fa-calendar-check"></i> Book Now</a>
                <a href="dashboard-contact.php" class="cta-secondary"><i class="fas fa-phone-alt"></i> Contact Us</a>
            </div>
        </div>
    </div>

    <!-- Lightbox Modal for Gallery Images -->
    <div id="lightboxModal" class="lightbox-modal">
        <span class="lightbox-close" onclick="closeLightbox()">&times;</span>
        <button class="lightbox-nav prev" onclick="changeLightboxImage(-1)">❮</button>
        <button class="lightbox-nav next" onclick="changeLightboxImage(1)">❯</button>
        <div class="lightbox-content">
            <img src="" alt="" id="lightboxImg">
        </div>
        <div class="lightbox-caption">
            <span id="lightboxCaption"></span>
        </div>
    </div>

    <!-- Simple Lightbox for Menu Photos -->
    <div id="menuLightboxModal" class="lightbox-modal">
        <span class="lightbox-close" onclick="closeMenuLightbox()">&times;</span>
        <button class="lightbox-nav prev" onclick="changeMenuImage(-1)">❮</button>
        <button class="lightbox-nav next" onclick="changeMenuImage(1)">❯</button>
        <div class="lightbox-content">
            <img src="" alt="" id="menuLightboxImg">
        </div>
        <div class="lightbox-caption">
            <span>F&B Menu</span>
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

    <script>
        // Gallery data from PHP
        const galleryCategories = <?php echo json_encode($gallery_categories); ?>;
        const fbMenuPhotos = <?php echo json_encode($fb_menu_photos); ?>;
        
        // Lightbox state
        let currentCategory = '';
        let currentImageIndex = 0;
        let currentImages = [];
        
        // Menu carousel state
        let currentMenuIndex = 0;
        const totalMenuPhotos = fbMenuPhotos.length;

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
            
            // Auto remove after duration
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

        // Switch between categories
        function switchCategory(category) {
            // Update active chip
            document.querySelectorAll('.filter-chip').forEach(chip => {
                chip.classList.remove('active');
            });
            event.target.classList.add('active');
            
            // Hide all gallery sections
            document.getElementById('all-section').classList.remove('active');
            <?php foreach ($gallery_categories as $key => $category): ?>
            document.getElementById('<?php echo $key; ?>-section').classList.remove('active');
            <?php endforeach; ?>
            
            // Show selected section
            if (category === 'all') {
                document.getElementById('all-section').classList.add('active');
            } else {
                document.getElementById(category + '-section').classList.add('active');
            }
        }

        // Open gallery lightbox
        function openLightbox(category, index) {
            currentCategory = category;
            currentImageIndex = index;
            
            if (category === 'all') {
                // For "All" view, gather all images from all categories
                currentImages = [];
                for (const [cat, data] of Object.entries(galleryCategories)) {
                    data.images.forEach(img => {
                        currentImages.push({
                            url: img,
                            category: data.name
                        });
                    });
                }
            } else {
                currentImages = galleryCategories[category].images.map(img => ({
                    url: img,
                    category: galleryCategories[category].name
                }));
            }
            
            updateLightbox();
            document.getElementById('lightboxModal').classList.add('show');
            document.body.style.overflow = 'hidden';
        }

        // Close gallery lightbox
        function closeLightbox() {
            document.getElementById('lightboxModal').classList.remove('show');
            document.body.style.overflow = 'auto';
        }

        // Change gallery lightbox image
        function changeLightboxImage(direction) {
            currentImageIndex = (currentImageIndex + direction + currentImages.length) % currentImages.length;
            updateLightbox();
        }

        // Update gallery lightbox image and caption
        function updateLightbox() {
            const img = document.getElementById('lightboxImg');
            const caption = document.getElementById('lightboxCaption');
            
            img.src = currentImages[currentImageIndex].url;
            caption.textContent = currentImages[currentImageIndex].category;
        }

        // Menu carousel functions
        function updateMenuDisplay() {
            const menuImage = document.getElementById('menuImage');
            const menuNumber = document.getElementById('menuNumber');
            const currentSpan = document.getElementById('currentMenu');
            
            menuImage.src = fbMenuPhotos[currentMenuIndex];
            menuNumber.textContent = currentMenuIndex + 1;
            currentSpan.textContent = currentMenuIndex + 1;
            
            // Update dots
            document.querySelectorAll('.menu-dot').forEach((dot, index) => {
                if (index === currentMenuIndex) {
                    dot.classList.add('active');
                } else {
                    dot.classList.remove('active');
                }
            });
        }

        function changeMenu(direction) {
            currentMenuIndex = (currentMenuIndex + direction + totalMenuPhotos) % totalMenuPhotos;
            updateMenuDisplay();
        }

        function goToMenu(index) {
            currentMenuIndex = index;
            updateMenuDisplay();
        }

        // Click on menu card to open lightbox
        document.getElementById('menuCard').addEventListener('click', function() {
            openMenuLightbox(currentMenuIndex);
        });

        // Open menu lightbox
        function openMenuLightbox(index) {
            currentMenuIndex = index;
            updateMenuLightbox();
            document.getElementById('menuLightboxModal').classList.add('show');
            document.body.style.overflow = 'hidden';
        }

        // Close menu lightbox
        function closeMenuLightbox() {
            document.getElementById('menuLightboxModal').classList.remove('show');
            document.body.style.overflow = 'auto';
        }

        // Change menu image in lightbox
        function changeMenuImage(direction) {
            currentMenuIndex = (currentMenuIndex + direction + totalMenuPhotos) % totalMenuPhotos;
            updateMenuLightbox();
            updateMenuDisplay(); // Keep carousel in sync
        }

        // Update menu lightbox image
        function updateMenuLightbox() {
            const img = document.getElementById('menuLightboxImg');
            img.src = fbMenuPhotos[currentMenuIndex];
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

        // Keyboard navigation for lightboxes
        document.addEventListener('keydown', function(e) {
            if (document.getElementById('lightboxModal').classList.contains('show')) {
                if (e.key === 'ArrowLeft') {
                    changeLightboxImage(-1);
                } else if (e.key === 'ArrowRight') {
                    changeLightboxImage(1);
                } else if (e.key === 'Escape') {
                    closeLightbox();
                }
            }
            
            if (document.getElementById('menuLightboxModal').classList.contains('show')) {
                if (e.key === 'ArrowLeft') {
                    changeMenuImage(-1);
                } else if (e.key === 'ArrowRight') {
                    changeMenuImage(1);
                } else if (e.key === 'Escape') {
                    closeMenuLightbox();
                }
            }
        });

        // Close lightbox when clicking outside
        window.addEventListener('click', function(event) {
            const modal = document.getElementById('lightboxModal');
            const menuModal = document.getElementById('menuLightboxModal');
            
            if (event.target === modal) {
                closeLightbox();
            }
            
            if (event.target === menuModal) {
                closeMenuLightbox();
            }
            
            // Close notification dropdown when clicking outside
            const dropdown = document.getElementById('notificationDropdown');
            const bell = document.querySelector('.notification-bell');
            if (dropdown && dropdown.classList.contains('active') && 
                !dropdown.contains(event.target) && !bell.contains(event.target)) {
                dropdown.classList.remove('active');
            }
        });

        // Logo error fallback
        const logoImage = document.querySelector('.logo-image');
        if (logoImage) {
            logoImage.addEventListener('error', function() {
                this.style.display = 'none';
            });
        }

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
    </script>
</body>
</html>