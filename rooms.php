<?php
// rooms.php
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

// FETCH ROOMS FROM DATABASE (DYNAMIC)
$room_gallery = [];
$room_categories = [];

try {
    // Get all available rooms with their images
    $rooms_query = $pdo->query("
        SELECT r.*, 
               (SELECT image_url FROM room_images WHERE room_id = r.id AND is_primary = 1 LIMIT 1) as primary_image,
               (SELECT GROUP_CONCAT(image_url) FROM room_images WHERE room_id = r.id) as all_images
        FROM rooms r
        WHERE r.is_available = 1 OR r.is_available = 0
        ORDER BY r.created_at DESC
    ");
    
    $db_rooms = $rooms_query->fetchAll(PDO::FETCH_ASSOC);
    
    // Build room_gallery array from database
    foreach ($db_rooms as $room) {
        // Decode amenities_list from JSON (this is the main amenities list)
        $amenities_list = !empty($room['amenities_list']) ? json_decode($room['amenities_list'], true) : ['Free WiFi', 'Air Conditioning', 'Private Bath'];
        
        // Get features (if exists, otherwise use empty array)
        $features = !empty($room['features']) ? json_decode($room['features'], true) : [];
        
        // Get images
        $images = [];
        if (!empty($room['all_images'])) {
            $images = explode(',', $room['all_images']);
        } elseif (!empty($room['primary_image'])) {
            $images = [$room['primary_image']];
        } else {
            // Fallback images based on room type
            $fallback_images = [
                'standard' => 'https://images.unsplash.com/photo-1566665797739-1674de7a421a',
                'deluxe' => 'https://images.unsplash.com/photo-1590490360182-c33d57733495',
                'suite' => 'https://images.unsplash.com/photo-1631049307264-da0ec9d70304',
                'family' => 'https://images.unsplash.com/photo-1566665797739-1674de7a421a',
                'barkada' => 'https://images.unsplash.com/photo-1582719478250-c89cae4dc85b',
                'camping' => 'https://images.unsplash.com/photo-1504280390367-361c6d9f38f4'
            ];
            $images = [$fallback_images[$room['room_type']] ?? 'https://images.unsplash.com/photo-1566665797739-1674de7a421a'];
        }
        
        // Create a unique key for the room
        $room_key = $room['room_type'] . '_' . $room['id'];
        
        // Add to room_gallery
        $room_gallery[$room_key] = [
            'id' => $room['id'],
            'name' => $room['room_name'],
            'description' => $room['description'],
            'price' => $room['price_per_night'],
            'price_formatted' => '₱' . number_format($room['price_per_night']),
            'capacity' => $room['capacity'],
            'size' => $room['size_sqm'] . ' m²',
            'features' => $features,
            'amenities_list' => $amenities_list,
            'images' => $images,
            'type' => $room['room_type'],
            'room_number' => $room['room_number'],
            'is_available' => $room['is_available']
        ];
        
        // Track unique categories for filter
        if (!in_array($room['room_type'], $room_categories)) {
            $room_categories[] = $room['room_type'];
        }
    }
    
    // If no rooms in database, use fallback data for testing
    if (empty($room_gallery)) {
        // Fallback data with amenities_list
        $room_gallery = [
            'standard' => [
                'id' => 1,
                'name' => 'Standard Room',
                'description' => 'Cozy and comfortable, perfect for solo travelers or couples',
                'price' => 1500,
                'price_formatted' => '₱1,500',
                'capacity' => 2,
                'size' => '22 m²',
                'features' => ['Free WiFi', 'Smart TV'],
                'amenities_list' => ['Free WiFi', 'Air Conditioning', 'Hot & Cold Shower', 'Smart TV', 'Private Bath'],
                'images' => [
                    'https://images.unsplash.com/photo-1566665797739-1674de7a421a',
                    'https://images.unsplash.com/photo-1631049307264-da0ec9d70304',
                    'https://images.unsplash.com/photo-1582719478250-c89cae4dc85b'
                ],
                'type' => 'standard',
                'is_available' => true
            ],
            'deluxe' => [
                'id' => 2,
                'name' => 'Deluxe Room',
                'description' => 'Spacious room with enhanced amenities and mountain views',
                'price' => 2500,
                'price_formatted' => '₱2,500',
                'capacity' => 3,
                'size' => '32 m²',
                'features' => ['Free WiFi', 'Smart TV', 'Coffee Maker'],
                'amenities_list' => ['Free WiFi', 'Smart TV', 'Air Conditioning', 'Hot & Cold Shower', 'Coffee Maker', 'Balcony', 'Mini Bar', 'Bathrobes'],
                'images' => [
                    'https://images.unsplash.com/photo-1590490360182-c33d57733495',
                    'https://images.unsplash.com/photo-1578683010236-d716f9a3f461',
                    'https://images.unsplash.com/photo-1618773928121-c32242e63f39'
                ],
                'type' => 'deluxe',
                'is_available' => true
            ],
            'suite' => [
                'id' => 3,
                'name' => 'Mountain Suite',
                'description' => 'Luxurious suite with separate living area and panoramic views',
                'price' => 3800,
                'price_formatted' => '₱3,800',
                'capacity' => 4,
                'size' => '45 m²',
                'features' => ['Free WiFi', 'Smart TV', 'Coffee Maker', 'Mini Bar'],
                'amenities_list' => ['Free WiFi', 'Smart TV', 'Air Conditioning', 'Hot & Cold Shower', 'Coffee Maker', 'Balcony', 'Mini Bar', 'Bathrobes', 'Slippers', 'Work Desk'],
                'images' => [
                    'https://images.unsplash.com/photo-1631049307264-da0ec9d70304',
                    'https://images.unsplash.com/photo-1582719478250-c89cae4dc85b',
                    'https://images.unsplash.com/photo-1618773928121-c32242e63f39'
                ],
                'type' => 'suite',
                'is_available' => true
            ],
            'family' => [
                'id' => 4,
                'name' => 'Family Room',
                'description' => 'Spacious room perfect for families with children',
                'price' => 3200,
                'price_formatted' => '₱3,200',
                'capacity' => 5,
                'size' => '48 m²',
                'features' => ['Free WiFi', 'Smart TV', '2 Queen Beds'],
                'amenities_list' => ['Free WiFi', 'Smart TV', 'Air Conditioning', 'Hot & Cold Shower', 'Coffee Maker', 'Balcony', '2 Queen Beds', 'Kids Corner', 'Family Games'],
                'images' => [
                    'https://images.unsplash.com/photo-1566665797739-1674de7a421a',
                    'https://images.unsplash.com/photo-1590490360182-c33d57733495',
                    'https://images.unsplash.com/photo-1631049307264-da0ec9d70304'
                ],
                'type' => 'family',
                'is_available' => true
            ],
            'barkada' => [
                'id' => 5,
                'name' => 'Barkada Room',
                'description' => 'Perfect for groups of friends with multiple beds and social space',
                'price' => 3500,
                'price_formatted' => '₱3,500',
                'capacity' => 6,
                'size' => '55 m²',
                'features' => ['Free WiFi', 'Smart TV', '3 Double Beds'],
                'amenities_list' => ['Free WiFi', 'Smart TV', 'Air Conditioning', 'Hot & Cold Shower', 'Coffee Maker', 'Balcony', '3 Double Beds', 'Sitting Area', 'Board Games', 'Mini Fridge'],
                'images' => [
                    'https://images.unsplash.com/photo-1582719478250-c89cae4dc85b',
                    'https://images.unsplash.com/photo-1631049307264-da0ec9d70304',
                    'https://images.unsplash.com/photo-1566665797739-1674de7a421a'
                ],
                'type' => 'barkada',
                'is_available' => true
            ],
            'camping' => [
                'id' => 6,
                'name' => 'Camping Van',
                'description' => 'Unique glamping experience in a fully-equipped camping van',
                'price' => 2800,
                'price_formatted' => '₱2,800',
                'capacity' => 2,
                'size' => '15 m²',
                'features' => ['Free WiFi', 'Small Kitchen', 'Heater'],
                'amenities_list' => ['Free WiFi', 'Small Kitchen', 'Heater', 'Outdoor Seating', 'Camp Fire', 'Star Gazing Window', 'Portable Stove', 'Sleeping Bags'],
                'images' => [
                    'https://images.unsplash.com/photo-1504280390367-361c6d9f38f4',
                    'https://images.unsplash.com/photo-1523987357523-2491d5b86b5f',
                    'https://images.unsplash.com/photo-1533873984035-25970ab07461'
                ],
                'type' => 'camping',
                'is_available' => true
            ]
        ];
        $room_categories = ['standard', 'deluxe', 'suite', 'family', 'barkada', 'camping'];
    }
    
} catch(PDOException $e) {
    error_log("Error fetching rooms: " . $e->getMessage());
    $room_gallery = [];
    $room_categories = [];
}

// Additional amenities (static - for display purposes)
$amenities = [
    ['icon' => 'fa-wifi', 'name' => 'Free WiFi'],
    ['icon' => 'fa-tv', 'name' => 'Smart TV'],
    ['icon' => 'fa-snowflake', 'name' => 'Air Conditioning'],
    ['icon' => 'fa-shower', 'name' => 'Private Toilet & Shower'],
    ['icon' => 'fa-coffee', 'name' => 'Coffee/Tea Station'],
    ['icon' => 'fa-utensils', 'name' => 'Room Service'],
    ['icon' => 'fa-mountain', 'name' => 'Mountain View'],
    ['icon' => 'fa-wind', 'name' => 'Balcony'],
    ['icon' => 'fa-wine-bottle', 'name' => 'Mini Bar'],
    ['icon' => 'fa-bath', 'name' => 'Towels']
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
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tuburan 360 · Rooms</title>
    <link rel="icon" type="image/png" href="img/logo.png">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;500;600;700&family=Montserrat:wght@300;400;500;600&display=swap" rel="stylesheet">
    <style>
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
            --unavailable: #dc3545;
            --available: #28a745;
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
            background: var(--brown-dark);
        }
        .logout-btn::after { display: none !important; }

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

        .gallery-container {
            max-width: 1400px;
            margin: 0 auto 3rem;
            padding: 0 2rem;
        }

        .intro-section {
            text-align: center;
            max-width: 800px;
            margin: 0 auto 4rem;
        }
        .intro-section h2 {
            font-family: 'Playfair Display', serif;
            font-size: 2.5rem;
            color: var(--brown-dark);
            margin-bottom: 1rem;
            position: relative;
            padding-bottom: 1rem;
        }
        .intro-section h2::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 50%;
            transform: translateX(-50%);
            width: 80px;
            height: 4px;
            background: var(--gradient);
            border-radius: 2px;
        }
        .intro-section p {
            color: var(--text-light);
            font-size: 1.1rem;
            line-height: 1.8;
        }

        .category-filter {
            display: flex;
            justify-content: center;
            gap: 0.8rem;
            margin-bottom: 3rem;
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
            gap: 0.5rem;
            box-shadow: var(--shadow-sm);
        }
        .filter-chip i { color: var(--brown); font-size: 0.9rem; }
        .filter-chip:hover { background: var(--brown-soft); transform: translateY(-2px); }
        .filter-chip.active {
            background: var(--gradient);
            color: var(--white);
            border-color: transparent;
        }
        .filter-chip.active i { color: var(--white); }

        .room-gallery-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
            gap: 1.8rem;
            margin-bottom: 4rem;
        }
        .room-card {
            background: var(--white);
            border-radius: 20px;
            overflow: hidden;
            box-shadow: var(--shadow-sm);
            border: var(--border-light);
            transition: all 0.3s;
            cursor: pointer;
            display: flex;
            flex-direction: column;
            position: relative;
        }
        .room-card.unavailable { opacity: 0.8; }
        .room-card.unavailable::after {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(255,255,255,0.5);
            pointer-events: none;
        }
        .room-card.hidden { display: none; }
        .room-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-hover);
            border-color: var(--brown);
        }
        .room-image {
            height: 200px;
            background-size: cover;
            background-position: center;
            position: relative;
        }
        .room-badge {
            position: absolute;
            top: 1rem;
            left: 1rem;
            background: var(--gradient);
            color: var(--white);
            padding: 0.3rem 1rem;
            border-radius: 30px;
            font-size: 0.75rem;
            font-weight: 600;
            letter-spacing: 0.5px;
            box-shadow: var(--shadow-sm);
            z-index: 2;
        }
        .availability-badge {
            position: absolute;
            top: 1rem;
            right: 1rem;
            padding: 0.3rem 1rem;
            border-radius: 30px;
            font-size: 0.75rem;
            font-weight: 600;
            z-index: 2;
        }
        .badge-available { background: var(--available); color: white; }
        .badge-unavailable { background: var(--unavailable); color: white; }
        .room-content { padding: 1.2rem; flex: 1; display: flex; flex-direction: column; }
        .room-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.5rem; }
        .room-name { font-family: 'Playfair Display', serif; font-size: 1.2rem; color: var(--brown-dark); }
        .room-price { font-weight: 600; color: var(--brown); font-size: 1.1rem; }
        .room-price small { font-size: 0.7rem; font-weight: 400; color: var(--text-light); }
        .room-description {
            color: var(--text-light);
            font-size: 0.85rem;
            line-height: 1.5;
            margin-bottom: 0.8rem;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }
        .room-details {
            display: flex;
            gap: 1rem;
            margin-bottom: 0.8rem;
            padding-bottom: 0.8rem;
            border-bottom: 1px solid var(--brown-soft);
        }
        .room-detail { display: flex; align-items: center; gap: 0.3rem; color: var(--text-light); font-size: 0.8rem; }
        .room-detail i { color: var(--brown); font-size: 0.8rem; }
        .room-features { display: flex; flex-wrap: wrap; gap: 0.5rem; margin-bottom: 0.8rem; }
        .feature-tag {
            background: var(--brown-soft);
            padding: 0.2rem 0.8rem;
            border-radius: 30px;
            font-size: 0.7rem;
            color: var(--brown-dark);
            display: flex;
            align-items: center;
            gap: 0.2rem;
        }
        .feature-tag i { color: var(--brown); font-size: 0.6rem; }
        .click-hint {
            text-align: center;
            color: var(--text-light);
            font-size: 0.75rem;
            margin-top: auto;
            padding-top: 0.8rem;
            border-top: 1px dashed var(--brown-soft);
            opacity: 0.7;
        }
        .click-hint i { color: var(--brown); margin-right: 0.2rem; font-size: 0.7rem; }

        .details-modal {
            display: none;
            position: fixed;
            z-index: 2000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.8);
            backdrop-filter: blur(8px);
            animation: fadeIn 0.3s ease;
        }
        .details-modal.show { display: flex; align-items: center; justify-content: center; }
        .details-modal-content {
            background: var(--white);
            border-radius: 20px;
            width: 90%;
            max-width: 900px;
            max-height: 85vh;
            overflow-y: auto;
            box-shadow: 0 20px 40px rgba(0,0,0,0.2);
            animation: slideUp 0.3s ease;
            position: relative;
        }
        .details-modal-header {
            background: var(--white);
            padding: 0.8rem 1.5rem;
            border-bottom: 1px solid var(--brown-soft);
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: sticky;
            top: 0;
            z-index: 10;
        }
        .details-modal-header h2 {
            font-family: 'Playfair Display', serif;
            color: var(--brown-dark);
            font-size: 1.2rem;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            margin: 0;
        }
        .details-modal-header h2 i { color: var(--brown); font-size: 1rem; opacity: 0.7; }
        .close-details-modal {
            color: var(--text-light);
            font-size: 1.5rem;
            font-weight: 300;
            cursor: pointer;
            transition: all 0.2s;
            line-height: 1;
            width: 32px;
            height: 32px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
        }
        .close-details-modal:hover {
            background: var(--brown-soft);
            color: var(--brown-dark);
            transform: rotate(90deg);
        }
        .details-modal-body { padding: 1.5rem; }
        .modal-image-slider {
            position: relative;
            height: 280px;
            border-radius: 12px;
            overflow: hidden;
            margin-bottom: 1.5rem;
        }
        .modal-slider-images {
            display: flex;
            transition: transform 0.4s ease;
            height: 100%;
        }
        .modal-slider-images img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            flex-shrink: 0;
        }
        .modal-slider-nav {
            position: absolute;
            bottom: 0.8rem;
            left: 50%;
            transform: translateX(-50%);
            display: flex;
            gap: 0.5rem;
            z-index: 5;
        }
        .modal-slider-dot {
            width: 6px;
            height: 6px;
            border-radius: 50%;
            background: rgba(255,255,255,0.6);
            cursor: pointer;
            transition: all 0.2s;
        }
        .modal-slider-dot.active { background: var(--white); transform: scale(1.3); }
        .modal-slider-arrow {
            position: absolute;
            top: 50%;
            transform: translateY(-50%);
            width: 32px;
            height: 32px;
            background: rgba(255,255,255,0.9);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.2s;
            z-index: 5;
            color: var(--brown-dark);
            font-size: 1rem;
            opacity: 0.8;
        }
        .modal-slider-arrow:hover {
            background: var(--white);
            opacity: 1;
            transform: translateY(-50%) scale(1.1);
        }
        .modal-slider-arrow.left { left: 0.8rem; }
        .modal-slider-arrow.right { right: 0.8rem; }
        .modal-room-info {
            display: grid;
            grid-template-columns: 1.5fr 1fr;
            gap: 1.5rem;
        }
        .modal-room-details h3 {
            font-family: 'Playfair Display', serif;
            color: var(--brown-dark);
            font-size: 1rem;
            font-weight: 600;
            margin-bottom: 0.8rem;
            letter-spacing: 0.3px;
        }
        .modal-room-details p {
            color: var(--text-light);
            font-size: 0.9rem;
            line-height: 1.6;
            margin-bottom: 1.2rem;
        }
        .modal-specs {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 0.8rem;
            margin-bottom: 1.2rem;
        }
        .modal-spec {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            color: var(--text-dark);
            font-size: 0.85rem;
        }
        .modal-spec i {
            width: 26px;
            height: 26px;
            background: var(--brown-soft);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--brown);
            font-size: 0.8rem;
        }
        .modal-amenities {
            display: flex;
            flex-wrap: wrap;
            gap: 0.5rem;
            margin-top: 0.8rem;
        }
        .modal-amenity {
            background: var(--brown-soft);
            padding: 0.3rem 1rem;
            border-radius: 30px;
            font-size: 0.8rem;
            color: var(--brown-dark);
            display: flex;
            align-items: center;
            gap: 0.3rem;
        }
        .modal-amenity i { color: var(--brown); font-size: 0.7rem; }
        .modal-price-section {
            background: var(--brown-soft);
            border-radius: 16px;
            padding: 1.2rem;
            text-align: center;
        }
        .modal-price {
            font-size: 2rem;
            font-weight: 700;
            color: var(--brown-dark);
            line-height: 1.2;
            margin-bottom: 0.3rem;
        }
        .modal-price small { font-size: 0.9rem; font-weight: 400; color: var(--text-light); }
        .modal-price-section p { color: var(--text-light); font-size: 0.8rem; margin-bottom: 1.2rem; }
        .modal-book-btn {
            background: var(--gradient);
            color: var(--white);
            border: none;
            width: 100%;
            padding: 0.8rem;
            border-radius: 40px;
            font-size: 0.9rem;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.2s;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            letter-spacing: 0.3px;
        }
        .modal-book-btn:hover {
            background: var(--brown-dark);
            transform: translateY(-2px);
            box-shadow: var(--shadow-sm);
        }
        .modal-book-btn.disabled {
            background: var(--text-light);
            cursor: not-allowed;
            opacity: 0.5;
        }
        .modal-book-btn.disabled:hover { transform: none; box-shadow: none; }

        .booking-modal {
            display: none;
            position: fixed;
            z-index: 3000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(93, 74, 54, 0.5);
            backdrop-filter: blur(8px);
            animation: fadeIn 0.3s ease;
        }
        .booking-modal.show { display: flex; align-items: center; justify-content: center; }
        .booking-modal-content {
            background: var(--white);
            margin: 2% auto;
            width: 90%;
            max-width: 1100px;
            border-radius: 24px;
            box-shadow: 0 20px 40px rgba(93, 74, 54, 0.2);
            animation: slideUp 0.4s ease;
            max-height: 90vh;
            overflow-y: auto;
            position: relative;
        }
        .booking-modal-header {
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
        .booking-modal-header h2 {
            font-family: 'Playfair Display', serif;
            color: var(--brown-dark);
            font-size: 1.5rem;
            margin: 0;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        .booking-modal-header h2 i { color: var(--brown); font-size: 1.3rem; }
        .close-booking-modal {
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
        .close-booking-modal:hover {
            background: var(--brown-soft);
            color: var(--brown-dark);
            transform: rotate(90deg);
        }
        .booking-modal-body { padding: 2rem; }
        .booking-modal-filters {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));
            gap: 1rem;
            margin-bottom: 2rem;
            padding: 1.5rem;
            background: var(--brown-soft);
            border-radius: 20px;
        }
        .booking-filter-group { display: flex; flex-direction: column; }
        .booking-filter-group label {
            font-size: 0.75rem;
            color: var(--brown-dark);
            margin-bottom: 0.2rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .booking-filter-input {
            padding: 0.7rem;
            border: 1px solid rgba(196, 162, 122, 0.2);
            border-radius: 12px;
            font-size: 0.9rem;
            transition: all 0.3s;
            background: var(--white);
        }
        .booking-filter-input:focus {
            outline: none;
            border-color: var(--brown);
            box-shadow: 0 0 0 3px rgba(139, 107, 77, 0.1);
        }
        .booking-filter-btn {
            background: var(--gradient);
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
        .booking-filter-btn:hover {
            background: var(--brown-dark);
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(93, 74, 54, 0.2);
        }
        .booking-rooms-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(260px, 1fr));
            gap: 1.5rem;
            margin-top: 1rem;
        }
        .booking-room-card {
            background: var(--white);
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 3px 10px rgba(93, 74, 54, 0.05);
            border: 1px solid rgba(196, 162, 122, 0.15);
            transition: all 0.3s;
            cursor: pointer;
        }
        .booking-room-card:hover {
            transform: translateY(-6px);
            box-shadow: 0 10px 25px rgba(93, 74, 54, 0.15);
            border-color: var(--brown);
        }
        .booking-room-image {
            height: 160px;
            background-size: cover;
            background-position: center;
            position: relative;
        }
        .booking-room-badge {
            position: absolute;
            top: 0.8rem;
            right: 0.8rem;
            background: var(--gradient);
            color: var(--white);
            padding: 0.2rem 1rem;
            border-radius: 30px;
            font-size: 0.7rem;
            font-weight: 600;
            box-shadow: 0 2px 5px rgba(93, 74, 54, 0.1);
        }
        .booking-room-info { padding: 1.2rem; }
        .booking-room-type {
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
        .booking-room-name {
            font-family: 'Playfair Display', serif;
            color: var(--brown-dark);
            font-size: 1.1rem;
            margin-bottom: 0.3rem;
        }
        .booking-room-capacity { color: var(--text-light); font-size: 0.8rem; margin-bottom: 0.3rem; }
        .booking-room-capacity i { color: var(--brown); width: 16px; }
        .booking-room-price {
            font-weight: 700;
            color: var(--brown-dark);
            font-size: 1.2rem;
            margin: 0.5rem 0;
        }
        .booking-room-price small { font-size: 0.7rem; font-weight: 400; color: var(--text-light); }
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
        .booking-no-results {
            text-align: center;
            padding: 3rem;
            background: var(--brown-soft);
            border-radius: 20px;
            grid-column: 1 / -1;
        }
        .booking-no-results i { font-size: 3rem; color: var(--brown); margin-bottom: 1rem; }
        .booking-no-results h3 { color: var(--brown-dark); margin-bottom: 0.5rem; }
        .booking-no-results p { color: var(--text-light); }

        .booking-form-container {
            background: var(--brown-soft);
            border-radius: 20px;
            padding: 1.5rem;
            margin-top: 1rem;
        }
        .booking-form-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
        }
        .booking-form-header h3 {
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
        .selected-room-info h4 { color: var(--brown-dark); margin-bottom: 0.2rem; font-size: 1rem; }
        .selected-room-price { color: var(--brown); font-weight: 700; font-size: 1rem; margin-top: 0.3rem; }
        .booking-dates {
            flex: 1;
            background: var(--brown-soft);
            padding: 0.8rem;
            border-radius: 12px;
            font-size: 0.85rem;
        }
        .booking-dates div { margin-bottom: 0.3rem; color: var(--brown-dark); }
        .booking-dates i { color: var(--brown); width: 18px; }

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
        .form-group label i { color: var(--brown); margin-right: 0.3rem; }
        .form-control {
            width: 100%;
            padding: 0.7rem;
            border: 1px solid rgba(196, 162, 122, 0.2);
            border-radius: 12px;
            font-size: 0.9rem;
            transition: all 0.3s;
            background: var(--white);
        }
        .form-control:focus { outline: none; border-color: var(--brown); }
        .form-control[readonly] { background: var(--brown-soft); cursor: not-allowed; }

        .payment-methods {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 1rem;
            margin: 1rem 0;
        }
        .payment-option {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.8rem;
            border: 1px solid rgba(196, 162, 122, 0.2);
            border-radius: 12px;
            cursor: pointer;
            transition: all 0.3s;
        }
        .payment-option:hover { border-color: var(--brown); background: var(--brown-soft); }
        .payment-option input[type="radio"] { width: 16px; height: 16px; accent-color: var(--brown); }
        .payment-option i { color: var(--brown); font-size: 1.1rem; width: 22px; }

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
            box-shadow: 0 10px 20px rgba(93, 74, 54, 0.2);
        }

        .amenities-section {
            background: var(--white);
            border-radius: 24px;
            padding: 2rem;
            margin-bottom: 3rem;
            box-shadow: var(--shadow-md);
            border: var(--border-light);
        }
        .amenities-section h2 {
            font-family: 'Playfair Display', serif;
            font-size: 1.8rem;
            color: var(--brown-dark);
            text-align: center;
            margin-bottom: 2rem;
            position: relative;
            padding-bottom: 0.8rem;
        }
        .amenities-section h2::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 50%;
            transform: translateX(-50%);
            width: 60px;
            height: 3px;
            background: var(--gradient);
            border-radius: 2px;
        }
        .amenities-grid {
            display: grid;
            grid-template-columns: repeat(5, 1fr);
            gap: 1.5rem;
        }
        .amenity-item { text-align: center; transition: all 0.3s; }
        .amenity-item:hover { transform: translateY(-3px); }
        .amenity-icon {
            width: 60px;
            height: 60px;
            background: var(--brown-soft);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 0.8rem;
            transition: all 0.3s;
        }
        .amenity-item:hover .amenity-icon { background: var(--gradient); }
        .amenity-icon i { font-size: 1.5rem; color: var(--brown); transition: all 0.3s; }
        .amenity-item:hover .amenity-icon i { color: var(--white); }
        .amenity-item h4 { color: var(--brown-dark); font-size: 0.85rem; font-weight: 600; }

        .cta-section {
            background: var(--gradient-dark);
            border-radius: 24px;
            padding: 3rem;
            text-align: center;
            color: var(--white);
            margin-bottom: 3rem;
        }
        .cta-section h2 {
            font-family: 'Playfair Display', serif;
            font-size: 2rem;
            margin-bottom: 0.8rem;
        }
        .cta-section p {
            font-size: 1rem;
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
            padding: 0.8rem 2rem;
            border-radius: 40px;
            font-weight: 600;
            font-size: 0.9rem;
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
            padding: 0.8rem 2rem;
            border-radius: 40px;
            font-weight: 600;
            font-size: 0.9rem;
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

        @media (max-width: 1200px) {
            .amenities-grid { grid-template-columns: repeat(4, 1fr); }
            .room-gallery-grid { grid-template-columns: repeat(2, 1fr); }
            .modal-room-info { grid-template-columns: 1fr; }
        }
        @media (max-width: 992px) {
            .cta-buttons { flex-direction: column; }
            .amenities-grid { grid-template-columns: repeat(3, 1fr); }
        }
        @media (max-width: 768px) {
            .page-header-content h1 { font-size: 2.2rem; }
            .room-gallery-grid { grid-template-columns: 1fr; }
            .amenities-grid { grid-template-columns: repeat(2, 1fr); }
            .category-filter { flex-direction: column; padding: 0 1rem; }
            .filter-chip { width: 100%; justify-content: center; }
            .modal-image-slider { height: 200px; }
            .modal-slider-arrow { width: 28px; height: 28px; font-size: 0.9rem; }
            .hotel-nav { flex-direction: column; gap: 1rem; }
            .nav-links { flex-wrap: wrap; justify-content: center; gap: 1rem; }
            .logo-area { justify-content: center; }
            .footer-content { grid-template-columns: 1fr; text-align: center; }
            .footer-section ul li { justify-content: center; }
            .footer-section .social-links { justify-content: center; }
            .toast-container { max-width: 300px; right: 10px; top: 10px; }
            .payment-methods { grid-template-columns: 1fr; }
            .notification-dropdown { width: 300px; right: -70px; }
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
                <a href="rooms.php" class="active">ROOMS</a>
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

    <!-- Page Header with Background Image -->
    <div class="page-header">
        <div class="page-header-content">
            <h1>OUR ROOMS</h1>
            <div class="breadcrumb">
                <span>HOME</span> <i class="fas fa-chevron-right" style="font-size: 0.8rem; margin: 0 0.5rem;"></i> 
                <span>ROOMS</span>
            </div>
        </div>
    </div>

    <!-- Main Container -->
    <div class="gallery-container">
        <!-- Intro Section -->
        <div class="intro-section">
            <h2>Stay in Comfort, Wake Up to Paradise</h2>
            <p>Experience the perfect blend of luxury and nature in our thoughtfully designed rooms. Each room offers breathtaking mountain views, modern amenities, and the cozy comfort you deserve.</p>
        </div>

        <!-- Category Filter -->
        <div class="category-filter">
            <button class="filter-chip active" onclick="filterRooms('all', this)">
                <i class="fas fa-th-large"></i> All Rooms
            </button>
            <?php 
            $unique_types = [];
            foreach ($room_gallery as $room) {
                if (!in_array($room['type'], $unique_types)) {
                    $unique_types[] = $room['type'];
                }
            }
            sort($unique_types);
            foreach ($unique_types as $type): 
            ?>
            <button class="filter-chip" onclick="filterRooms('<?php echo $type; ?>', this)">
                <i class="fas fa-<?php 
                    echo $type == 'standard' ? 'bed' : 
                        ($type == 'deluxe' ? 'star' : 
                        ($type == 'suite' ? 'crown' : 
                        ($type == 'family' ? 'users' : 
                        ($type == 'barkada' ? 'user-friends' : 
                        ($type == 'camping' ? 'campground' : 'bed'))))); 
                ?>"></i>
                <?php echo ucfirst($type); ?>
            </button>
            <?php endforeach; ?>
        </div>

        <!-- Room Gallery Grid -->
        <div class="room-gallery-grid" id="roomGallery">
            <?php if (empty($room_gallery)): ?>
                <div class="no-results" style="grid-column: 1/-1; text-align: center; padding: 3rem;">
                    <i class="fas fa-bed" style="font-size: 3rem; color: var(--brown); margin-bottom: 1rem;"></i>
                    <h3>No Rooms Available</h3>
                    <p>Check back soon for our amazing rooms!</p>
                </div>
            <?php else: ?>
                <?php foreach ($room_gallery as $key => $room): ?>
                <div class="room-card <?php echo !$room['is_available'] ? 'unavailable' : ''; ?>" 
                     data-category="<?php echo $room['type']; ?>" 
                     onclick="openRoomDetails('<?php echo $key; ?>')">
                    <div class="room-image" style="background-image: url('<?php echo $room['images'][0]; ?>')">
                        <div class="room-badge"><?php echo ucfirst($room['type']); ?></div>
                        <div class="availability-badge <?php echo $room['is_available'] ? 'badge-available' : 'badge-unavailable'; ?>">
                            <?php echo $room['is_available'] ? 'Available' : 'Unavailable'; ?>
                        </div>
                    </div>
                    <div class="room-content">
                        <div class="room-header">
                            <h3 class="room-name"><?php echo $room['name']; ?></h3>
                            <div class="room-price"><?php echo $room['price_formatted']; ?><small>/night</small></div>
                        </div>
                        <p class="room-description"><?php echo $room['description']; ?></p>
                        <div class="room-details">
                            <span class="room-detail"><i class="fas fa-users"></i> <?php echo $room['capacity']; ?> Guests</span>
                            <span class="room-detail"><i class="fas fa-arrows-alt"></i> <?php echo $room['size']; ?></span>
                        </div>
                        <div class="room-features">
                            <?php foreach (array_slice($room['amenities_list'], 0, 3) as $amenity): ?>
                            <span class="feature-tag"><i class="fas fa-check"></i> <?php echo $amenity; ?></span>
                            <?php endforeach; ?>
                            <?php if (count($room['amenities_list']) > 3): ?>
                            <span class="feature-tag">+<?php echo count($room['amenities_list']) - 3; ?> more</span>
                            <?php endif; ?>
                        </div>
                        <div class="click-hint">
                            <i class="fas fa-mouse-pointer"></i> Click to view details
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <!-- Amenities Section -->
        <div class="amenities-section">
            <h2>All Room Amenities</h2>
            <div class="amenities-grid">
                <?php foreach ($amenities as $amenity): ?>
                <div class="amenity-item">
                    <div class="amenity-icon">
                        <i class="fas <?php echo $amenity['icon']; ?>"></i>
                    </div>
                    <h4><?php echo $amenity['name']; ?></h4>
                </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- CTA Section -->
        <div class="cta-section">
            <h2>Ready to Experience Paradise?</h2>
            <p>Book your stay now and enjoy the best mountain views in Tuburan</p>
            <div class="cta-buttons">
                <a href="dashboard-gallery.php" class="cta-secondary"><i class="fas fa-camera"></i> Gallery</a>
                <a href="dashboard-contact.php" class="cta-secondary"><i class="fas fa-phone-alt"></i> Contact Us</a>
            </div>
        </div>
    </div>

    <!-- Room Details Modal -->
    <div id="roomDetailsModal" class="details-modal">
        <div class="details-modal-content">
            <div class="details-modal-header">
                <h2 id="modalRoomTitle"><i class="fas fa-bed"></i> <span></span></h2>
                <span class="close-details-modal" onclick="closeRoomDetails()">&times;</span>
            </div>
            <div class="details-modal-body">
                <div class="modal-image-slider" id="modalImageSlider">
                    <div class="modal-slider-images" id="modalSliderImages"></div>
                    <div class="modal-slider-arrow left" onclick="changeModalSlide(-1)">❮</div>
                    <div class="modal-slider-arrow right" onclick="changeModalSlide(1)">❯</div>
                    <div class="modal-slider-nav" id="modalSliderNav"></div>
                </div>
                <div class="modal-room-info" id="modalRoomInfo"></div>
            </div>
        </div>
    </div>

    <!-- Booking Modal -->
    <div id="bookingModal" class="booking-modal">
        <div class="booking-modal-content">
            <div class="booking-modal-header">
                <h2><i class="fas fa-bed"></i> Book Your Stay</h2>
                <span class="close-booking-modal" onclick="closeBookingModal()">&times;</span>
            </div>
            
            <div class="booking-modal-body">
                <div class="booking-modal-filters">
                    <div class="booking-filter-group">
                        <label>CHECK-IN</label>
                        <input type="date" id="modal_check_in" class="booking-filter-input" min="<?php echo date('Y-m-d'); ?>" value="<?php echo date('Y-m-d'); ?>">
                    </div>
                    <div class="booking-filter-group">
                        <label>CHECK-OUT</label>
                        <input type="date" id="modal_check_out" class="booking-filter-input" min="<?php echo date('Y-m-d', strtotime('+1 day')); ?>" value="<?php echo date('Y-m-d', strtotime('+1 day')); ?>">
                    </div>
                    <div class="booking-filter-group">
                        <label>GUESTS</label>
                        <select id="modal_guests" class="booking-filter-input">
                            <option value="1">1 Guest</option>
                            <option value="2" selected>2 Guests</option>
                            <option value="3">3 Guests</option>
                            <option value="4">4 Guests</option>
                            <option value="5">5 Guests</option>
                            <option value="6">6 Guests</option>
                        </select>
                    </div>
                    <div class="booking-filter-group">
                        <label>ROOM TYPE</label>
                        <select id="modal_room_type" class="booking-filter-input">
                            <option value="all">All Types</option>
                            <?php foreach ($unique_types as $type): ?>
                            <option value="<?php echo $type; ?>"><?php echo ucfirst($type); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <button class="booking-filter-btn" onclick="filterBookingRooms()">
                        <i class="fas fa-search"></i> Search
                    </button>
                </div>

                <div id="bookingRoomsGrid" class="booking-rooms-grid"></div>

                <div id="bookingFormContainer" class="booking-form-container" style="display: none;">
                    <div class="booking-form-header">
                        <h3><i class="fas fa-file-signature"></i> Complete Your Booking</h3>
                        <button class="back-to-rooms" onclick="showBookingRoomsGrid()">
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
                                <div><i class="fas fa-moon"></i> <span id="total_nights">0</span> night(s)</div>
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

                        <button type="submit" class="submit-booking-btn">
                            <i class="fas fa-check-circle"></i> Confirm Booking
                        </button>
                    </form>
                </div>
            </div>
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
        // Room data from PHP
        const roomGallery = <?php echo json_encode($room_gallery); ?>;
        
        // Create room objects for booking modal from gallery data
        const bookingRooms = [];
        let roomId = 1;
        for (const [key, room] of Object.entries(roomGallery)) {
            bookingRooms.push({
                id: room.id ? room.id : roomId++,
                room_type: room.type,
                room_name: room.name,
                capacity: room.capacity,
                price_per_night: parseInt(room.price),
                description: room.description,
                primary_image: room.images[0],
                images: room.images,
                is_available: room.is_available
            });
        }

        let selectedPaymentMethod = 'cash';
        let currentSelectedRoomId = null;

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

        // Payment method selector
        function selectPaymentMethod(method) {
            selectedPaymentMethod = method;
            document.getElementById('selected_payment_method').value = method;
            document.getElementById('gcashFormFields').classList.remove('active');
            if (method === 'gcash') {
                document.getElementById('gcashFormFields').classList.add('active');
            }
        }

        // Calculate nights between two dates
        function calculateNights(checkIn, checkOut) {
            if (!checkIn || !checkOut) return 0;
            const start = new Date(checkIn);
            const end = new Date(checkOut);
            if (end <= start) return 0;
            return Math.ceil((end - start) / (1000 * 60 * 60 * 24));
        }

        // Update booking summary when dates change
        function updateBookingNights() {
            const checkIn = document.getElementById('modal_check_in').value;
            const checkOut = document.getElementById('modal_check_out').value;
            const guests = document.getElementById('modal_guests').value;
            const bookingFormContainer = document.getElementById('bookingFormContainer');
            
            if (bookingFormContainer && bookingFormContainer.style.display === 'block' && currentSelectedRoomId) {
                const room = bookingRooms.find(r => r.id == currentSelectedRoomId);
                if (room && checkIn && checkOut) {
                    const nights = calculateNights(checkIn, checkOut);
                    if (nights > 0) {
                        const total = room.price_per_night * nights;
                        document.getElementById('total_nights').textContent = nights;
                        document.getElementById('total_nights_price').textContent = nights;
                        document.getElementById('total_amount').textContent = total.toLocaleString();
                        document.getElementById('display_check_in').textContent = new Date(checkIn).toLocaleDateString('en-US', { month: 'short', day: 'numeric' });
                        document.getElementById('display_check_out').textContent = new Date(checkOut).toLocaleDateString('en-US', { month: 'short', day: 'numeric' });
                        document.getElementById('display_guests').textContent = guests;
                        document.getElementById('selected_check_in').value = checkIn;
                        document.getElementById('selected_check_out').value = checkOut;
                        document.getElementById('selected_guests').value = guests;
                        document.getElementById('final_guests').value = guests;
                        document.getElementById('final_guests').max = room.capacity;
                        showToast(`Stay updated: ${nights} night(s) - Total: ₱${total.toLocaleString()}`, 'info', 2000);
                    }
                }
            }
        }

        // Setup date input listeners for dynamic updates
        function setupDateListeners() {
            const checkInInput = document.getElementById('modal_check_in');
            const checkOutInput = document.getElementById('modal_check_out');
            const guestsSelect = document.getElementById('modal_guests');
            
            if (checkInInput) {
                const newCheckIn = checkInInput.cloneNode(true);
                checkInInput.parentNode.replaceChild(newCheckIn, checkInInput);
                newCheckIn.addEventListener('change', function() {
                    const minCheckOut = new Date(this.value);
                    minCheckOut.setDate(minCheckOut.getDate() + 1);
                    const minCheckOutStr = minCheckOut.toISOString().split('T')[0];
                    const checkOut = document.getElementById('modal_check_out');
                    if (checkOut) {
                        checkOut.min = minCheckOutStr;
                        if (new Date(checkOut.value) <= new Date(this.value)) {
                            checkOut.value = minCheckOutStr;
                        }
                    }
                    updateBookingNights();
                });
            }
            
            if (checkOutInput) {
                const newCheckOut = checkOutInput.cloneNode(true);
                checkOutInput.parentNode.replaceChild(newCheckOut, checkOutInput);
                newCheckOut.addEventListener('change', function() {
                    updateBookingNights();
                });
            }
            
            if (guestsSelect) {
                const newGuests = guestsSelect.cloneNode(true);
                guestsSelect.parentNode.replaceChild(newGuests, guestsSelect);
                newGuests.addEventListener('change', function() {
                    updateBookingNights();
                });
            }
        }

        // Modal state
        let modalCurrentSlide = 0;
        let modalTotalSlides = 0;
        let currentRoomKey = '';

        // Filter rooms by category
        function filterRooms(category, element) {
            const rooms = document.querySelectorAll('.room-card');
            const chips = document.querySelectorAll('.filter-chip');
            chips.forEach(chip => chip.classList.remove('active'));
            element.classList.add('active');
            rooms.forEach(room => {
                if (category === 'all' || room.dataset.category === category) {
                    room.classList.remove('hidden');
                } else {
                    room.classList.add('hidden');
                }
            });
        }

        // Open room details modal
        function openRoomDetails(roomKey) {
            currentRoomKey = roomKey;
            const room = roomGallery[roomKey];
            document.querySelector('#modalRoomTitle span').textContent = room.name;
            const sliderImages = document.getElementById('modalSliderImages');
            const sliderNav = document.getElementById('modalSliderNav');
            sliderImages.innerHTML = '';
            sliderNav.innerHTML = '';
            room.images.forEach((image, index) => {
                sliderImages.innerHTML += `<img src="${image}" alt="${room.name} - Image ${index + 1}">`;
                sliderNav.innerHTML += `<div class="modal-slider-dot ${index === 0 ? 'active' : ''}" onclick="goToModalSlide(${index})"></div>`;
            });
            modalCurrentSlide = 0;
            modalTotalSlides = room.images.length;
            updateModalSlider();
            const modalRoomInfo = document.getElementById('modalRoomInfo');
            let amenitiesHtml = '';
            room.amenities_list.forEach(amenity => {
                amenitiesHtml += `<span class="modal-amenity"><i class="fas fa-check-circle"></i> ${amenity}</span>`;
            });
            const isAvailable = room.is_available !== undefined ? room.is_available : true;
            modalRoomInfo.innerHTML = `
                <div class="modal-room-details">
                    <h3>About this Room</h3>
                    <p>${room.description}</p>
                    <div class="modal-specs">
                        <div class="modal-spec"><i class="fas fa-users"></i><span>${room.capacity} Guests</span></div>
                        <div class="modal-spec"><i class="fas fa-arrows-alt"></i><span>${room.size}</span></div>
                    </div>
                    <h3>Amenities</h3>
                    <div class="modal-amenities">${amenitiesHtml}</div>
                </div>
                <div class="modal-price-section">
                    <div class="modal-price">${room.price_formatted}<small>/night</small></div>
                    <p>Inclusive of all taxes and fees</p>
                    ${isAvailable ? `<button class="modal-book-btn" onclick="openBookingModalWithRoom('${roomKey}')"><i class="fas fa-calendar-check"></i> Book Now</button>` : `<button class="modal-book-btn disabled" disabled><i class="fas fa-times-circle"></i> Not Available</button>`}
                </div>
            `;
            document.getElementById('roomDetailsModal').classList.add('show');
            document.body.style.overflow = 'hidden';
        }

        function closeRoomDetails() {
            document.getElementById('roomDetailsModal').classList.remove('show');
            document.body.style.overflow = 'auto';
        }

        function changeModalSlide(direction) {
            modalCurrentSlide = (modalCurrentSlide + direction + modalTotalSlides) % modalTotalSlides;
            updateModalSlider();
        }

        function goToModalSlide(index) {
            modalCurrentSlide = index;
            updateModalSlider();
        }

        function updateModalSlider() {
            const slider = document.getElementById('modalSliderImages');
            const dots = document.querySelectorAll('.modal-slider-dot');
            if (slider) slider.style.transform = `translateX(-${modalCurrentSlide * 100}%)`;
            dots.forEach((dot, index) => {
                if (index === modalCurrentSlide) dot.classList.add('active');
                else dot.classList.remove('active');
            });
        }

        // Booking Modal Functions
        const bookingModal = document.getElementById('bookingModal');

        function openBookingModal() {
            bookingModal.style.display = 'flex';
            document.body.style.overflow = 'hidden';
            loadBookingRooms();
            setupDateListeners();
        }

        function openBookingModalWithRoom(roomKey) {
            closeRoomDetails();
            bookingModal.style.display = 'flex';
            document.body.style.overflow = 'hidden';
            loadBookingRooms();
            setTimeout(() => {
                const room = bookingRooms.find(r => r.room_type === roomGallery[roomKey].type);
                if (room && room.is_available) selectBookingRoom(room.id);
                else showBookingRoomsGrid();
            }, 500);
            setupDateListeners();
        }

        function closeBookingModal() {
            bookingModal.style.display = 'none';
            document.body.style.overflow = 'auto';
            currentSelectedRoomId = null;
        }

        document.querySelector('.close-booking-modal').addEventListener('click', closeBookingModal);
        window.addEventListener('click', function(event) {
            if (event.target === bookingModal) closeBookingModal();
        });

        // Load rooms into booking modal grid
        function loadBookingRooms() {
            const grid = document.getElementById('bookingRoomsGrid');
            if (!bookingRooms || bookingRooms.length === 0) {
                grid.innerHTML = `<div class="booking-no-results"><i class="fas fa-bed"></i><h3>No Rooms Available</h3><p>No rooms available at the moment.</p></div>`;
                return;
            }
            const availableRooms = bookingRooms.filter(room => room.is_available);
            if (availableRooms.length === 0) {
                grid.innerHTML = `<div class="booking-no-results"><i class="fas fa-bed"></i><h3>No Available Rooms</h3><p>All rooms are currently booked.</p></div>`;
                return;
            }
            let html = '';
            availableRooms.forEach(room => {
                html += `
                    <div class="booking-room-card" onclick="selectBookingRoom(${room.id})">
                        <div class="booking-room-image" style="background-image: url('${room.primary_image}');">
                            ${room.room_type === 'suite' ? '<span class="booking-room-badge">VIP</span>' : ''}
                        </div>
                        <div class="booking-room-info">
                            <span class="booking-room-type">${room.room_type.charAt(0).toUpperCase() + room.room_type.slice(1)}</span>
                            <h3 class="booking-room-name">${room.room_name}</h3>
                            <div class="booking-room-capacity"><i class="fas fa-users"></i> Max ${room.capacity} guests</div>
                            <div class="booking-room-price">₱${room.price_per_night.toLocaleString()} <small>/night</small></div>
                            <button class="select-room-btn" onclick="event.stopPropagation(); selectBookingRoom(${room.id})">Select Room</button>
                        </div>
                    </div>
                `;
            });
            grid.innerHTML = html;
        }

        // Filter booking rooms
        function filterBookingRooms() {
            const checkIn = document.getElementById('modal_check_in').value;
            const checkOut = document.getElementById('modal_check_out').value;
            const guests = parseInt(document.getElementById('modal_guests').value);
            const roomType = document.getElementById('modal_room_type').value;
            if (checkIn && checkOut && new Date(checkOut) <= new Date(checkIn)) {
                showToast('Check-out date must be after check-in date', 'error');
                return;
            }
            let filtered = bookingRooms.filter(room => room.is_available);
            if (guests) filtered = filtered.filter(room => room.capacity >= guests);
            if (roomType && roomType !== 'all') filtered = filtered.filter(room => room.room_type === roomType);
            const grid = document.getElementById('bookingRoomsGrid');
            if (!filtered || filtered.length === 0) {
                grid.innerHTML = `<div class="booking-no-results"><i class="fas fa-bed"></i><h3>No Rooms Available</h3><p>No rooms match your search criteria.</p></div>`;
                return;
            }
            let html = '';
            filtered.forEach(room => {
                html += `
                    <div class="booking-room-card" onclick="selectBookingRoom(${room.id})">
                        <div class="booking-room-image" style="background-image: url('${room.primary_image}');">
                            ${room.room_type === 'suite' ? '<span class="booking-room-badge">VIP</span>' : ''}
                        </div>
                        <div class="booking-room-info">
                            <span class="booking-room-type">${room.room_type.charAt(0).toUpperCase() + room.room_type.slice(1)}</span>
                            <h3 class="booking-room-name">${room.room_name}</h3>
                            <div class="booking-room-capacity"><i class="fas fa-users"></i> Max ${room.capacity} guests</div>
                            <div class="booking-room-price">₱${room.price_per_night.toLocaleString()} <small>/night</small></div>
                            <button class="select-room-btn" onclick="event.stopPropagation(); selectBookingRoom(${room.id})">Select Room</button>
                        </div>
                    </div>
                `;
            });
            grid.innerHTML = html;
        }

        // Select a room in booking modal
        function selectBookingRoom(roomId) {
            const room = bookingRooms.find(r => r.id == roomId);
            if (!room || !room.is_available) {
                showToast('This room is not available for booking', 'error');
                return;
            }
            const checkIn = document.getElementById('modal_check_in').value;
            const checkOut = document.getElementById('modal_check_out').value;
            const guests = document.getElementById('modal_guests').value;
            if (!checkIn || !checkOut) {
                showToast('Please select check-in and check-out dates first', 'warning');
                return;
            }
            const nights = calculateNights(checkIn, checkOut);
            if (nights <= 0) {
                showToast('Check-out date must be after check-in date', 'error');
                return;
            }
            const total = room.price_per_night * nights;
            currentSelectedRoomId = room.id;
            document.getElementById('selected_room_id').value = room.id;
            document.getElementById('selected_check_in').value = checkIn;
            document.getElementById('selected_check_out').value = checkOut;
            document.getElementById('selected_guests').value = guests;
            document.getElementById('selected_room_image').src = room.primary_image;
            document.getElementById('selected_room_name').textContent = room.room_name;
            document.getElementById('selected_room_details').textContent = `${room.room_type.charAt(0).toUpperCase() + room.room_type.slice(1)} · Max ${room.capacity} guests`;
            document.getElementById('selected_room_price').textContent = `₱${room.price_per_night.toLocaleString()}/night`;
            document.getElementById('display_check_in').textContent = new Date(checkIn).toLocaleDateString('en-US', { month: 'short', day: 'numeric' });
            document.getElementById('display_check_out').textContent = new Date(checkOut).toLocaleDateString('en-US', { month: 'short', day: 'numeric' });
            document.getElementById('display_guests').textContent = guests;
            document.getElementById('total_nights').textContent = nights;
            document.getElementById('total_nights_price').textContent = nights;
            document.getElementById('price_per_night').textContent = room.price_per_night.toLocaleString();
            document.getElementById('total_amount').textContent = total.toLocaleString();
            document.getElementById('final_guests').value = guests;
            document.getElementById('final_guests').max = room.capacity;
            document.getElementById('bookingRoomsGrid').style.display = 'none';
            document.getElementById('bookingFormContainer').style.display = 'block';
            selectPaymentMethod('cash');
            document.querySelector('input[name="payment_method_radio"][value="cash"]').checked = true;
            setupDateListeners();
        }

        function showBookingRoomsGrid() {
            document.getElementById('bookingRoomsGrid').style.display = 'grid';
            document.getElementById('bookingFormContainer').style.display = 'none';
            currentSelectedRoomId = null;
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
            if (dropdown && bell && dropdown.classList.contains('active') && !dropdown.contains(e.target) && !bell.contains(e.target)) {
                dropdown.classList.remove('active');
            }
        });

        // Initialize
        document.addEventListener('DOMContentLoaded', function() {
            loadBookingRooms();
            const today = new Date().toISOString().split('T')[0];
            const tomorrow = new Date(Date.now() + 86400000).toISOString().split('T')[0];
            const checkInInput = document.getElementById('modal_check_in');
            const checkOutInput = document.getElementById('modal_check_out');
            if (checkInInput) { checkInInput.min = today; checkInInput.value = today; }
            if (checkOutInput) { checkOutInput.min = tomorrow; checkOutInput.value = tomorrow; }
            selectPaymentMethod('cash');
        });

        window.addEventListener('click', function(event) {
            const modal = document.getElementById('roomDetailsModal');
            if (event.target === modal) closeRoomDetails();
        });

        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                if (document.getElementById('roomDetailsModal').classList.contains('show')) closeRoomDetails();
                if (bookingModal.style.display === 'flex') closeBookingModal();
            }
        });

        const logoImage = document.querySelector('.logo-image');
        if (logoImage) {
            logoImage.addEventListener('error', function() { this.style.display = 'none'; });
        }

        document.getElementById('logoutBtn').addEventListener('click', async function(e) {
            e.preventDefault();
            const confirmed = await showConfirm({ title: 'Logout', message: 'Are you sure you want to logout?' });
            if (confirmed) {
                showToast('Logging out...', 'info', 2000);
                setTimeout(() => { window.location.href = 'logout.php'; }, 2000);
            }
        });

        async function handleBookingSubmit(e) {
            e.preventDefault();
            if (selectedPaymentMethod === 'gcash') {
                const gcashNumber = document.getElementById('gcashNumberField').value.trim();
                const gcashName = document.getElementById('gcashNameField').value.trim();
                if (!gcashNumber) { showToast('Please enter your GCash number', 'warning'); return false; }
                if (!gcashName) { showToast('Please enter your GCash account name', 'warning'); return false; }
                document.getElementById('gcash_number_input').value = gcashNumber;
                document.getElementById('gcash_name_input').value = gcashName;
                document.getElementById('gcash_reference_input').value = document.getElementById('gcashReferenceField').value.trim();
            }
            const confirmed = await showConfirm({ title: 'Confirm Booking', message: 'Please review your booking details before confirming.' });
            if (confirmed) {
                showToast('Processing your booking...', 'info', 2000);
                setTimeout(() => { document.getElementById('roomBookingForm').submit(); }, 2000);
            }
            return false;
        }
    </script>
</body>
</html>