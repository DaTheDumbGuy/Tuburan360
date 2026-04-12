<?php
// admin-booking-details.php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true || $_SESSION['user_role'] !== 'admin') {
    header('Location: login.php');
    exit();
}

$booking_id = $_GET['id'] ?? 0;

if (!$booking_id) {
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
    
    // Get booking details
    $stmt = $pdo->prepare("
        SELECT r.*, 
               u.full_name, u.email, u.phone as user_phone, u.created_at as user_since,
               rm.room_name, rm.room_number, rm.room_type, rm.description as room_description, 
               rm.amenities, rm.price_per_night, rm.capacity, rm.size_sqm, rm.special_rates,
               (SELECT GROUP_CONCAT(image_url) FROM room_images WHERE room_id = rm.id) as room_images,
               DATEDIFF(r.check_out_date, r.check_in_date) as total_nights
        FROM reservations r
        JOIN users u ON r.user_id = u.id
        JOIN rooms rm ON r.room_id = rm.id
        WHERE r.id = ?
    ");
    $stmt->execute([$booking_id]);
    $booking = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$booking) {
        $_SESSION['message'] = "Booking not found!";
        $_SESSION['message_type'] = "error";
        header('Location: admin-dashboard.php');
        exit();
    }
    
    // Get notification history
    $notif_stmt = $pdo->prepare("
        SELECT * FROM notifications 
        WHERE booking_id = ? 
        ORDER BY sent_at DESC
    ");
    $notif_stmt->execute([$booking_id]);
    $notifications = $notif_stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Decode special rates if exists
    $special_rates = [];
    if (!empty($booking['special_rates'])) {
        $special_rates = json_decode($booking['special_rates'], true);
    }
    
    // Process room images
    $room_images = [];
    if (!empty($booking['room_images'])) {
        $room_images = explode(',', $booking['room_images']);
    }
    
} catch(PDOException $e) {
    die("Database error: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin · Booking Details</title>
    <link rel="icon" type="image/png" href="img/logo.png">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Inter', sans-serif;
        }

        :root {
            --brown-50: #fdf8f3;
            --brown-100: #f9f3ea;
            --brown-200: #f2e8dd;
            --brown-300: #e2d9cb;
            --brown-400: #d9c3a6;
            --brown-500: #b7a483;
            --brown-600: #b48b5a;
            --brown-700: #8B6B4D;
            --brown-800: #5D4A36;
            --brown-900: #3A2E20;
            --green-50: #f0f9f0;
            --green-100: #e1f0da;
            --green-200: #c3e1b5;
            --green-300: #a6c89b;
            --green-400: #8fb583;
            --green-500: #7ea573;
            --green-600: #6d8f60;
            --green-700: #5f8b4d;
            --green-800: #4b6b3f;
            --gray-50: #f9fafb;
            --gray-100: #f3f4f6;
            --gray-200: #e5e7eb;
            --gray-300: #d1d5db;
            --gray-400: #9ca3af;
            --gray-500: #6b7280;
            --danger: #ef4444;
            --danger-dark: #dc2626;
            --success: #10b981;
            --warning: #f59e0b;
            --info: #3b82f6;
            --sidebar-width: 280px;
        }

        body {
            background: var(--gray-50);
            min-height: 100vh;
            display: flex;
        }

        /* Sidebar Styles - White with Brown Text */
        .sidebar {
            width: var(--sidebar-width);
            background: white;
            position: fixed;
            left: 0;
            top: 0;
            bottom: 0;
            overflow-y: auto;
            transition: all 0.3s ease;
            z-index: 1000;
            box-shadow: 2px 0 20px rgba(139, 107, 77, 0.08);
            border-right: 1px solid var(--brown-200);
        }

        .sidebar-header {
            padding: 2rem 1.5rem;
            border-bottom: 1px solid var(--brown-200);
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .sidebar-logo {
            width: 45px;
            height: 45px;
            border-radius: 12px;
            overflow: hidden;
        }

        .sidebar-logo img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .sidebar-header h2 {
            font-size: 1.3rem;
            font-weight: 700;
            color: var(--brown-800);
            line-height: 1.2;
        }

        .sidebar-header span {
            font-size: 0.7rem;
            color: var(--brown-500);
            display: block;
            font-weight: 400;
        }

        .admin-profile {
            display: flex;
            align-items: center;
            gap: 1rem;
            padding: 1.5rem;
            border-bottom: 1px solid var(--brown-200);
        }

        .admin-avatar {
            width: 48px;
            height: 48px;
            background: linear-gradient(135deg, var(--brown-400), var(--brown-600));
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.2rem;
            font-weight: 600;
            color: white;
        }

        .admin-info h4 {
            font-size: 0.95rem;
            color: var(--brown-800);
            margin-bottom: 0.2rem;
            font-weight: 600;
        }

        .admin-info span {
            font-size: 0.8rem;
            color: var(--brown-500);
        }

        .nav-menu {
            padding: 1.5rem 0;
        }

        .nav-item {
            list-style: none;
        }

        .nav-link {
            display: flex;
            align-items: center;
            gap: 1rem;
            padding: 0.8rem 1.5rem;
            color: var(--brown-600);
            text-decoration: none;
            transition: all 0.3s;
            margin: 0.2rem 0.8rem;
            border-radius: 10px;
            font-weight: 500;
        }

        .nav-link:hover {
            background: var(--brown-100);
            color: var(--brown-800);
        }

        .nav-link.active {
            background: var(--brown-100);
            color: var(--brown-800);
            border-left: 3px solid var(--brown-600);
        }

        .nav-link i {
            width: 24px;
            font-size: 1.2rem;
            color: var(--brown-500);
        }

        .nav-link:hover i,
        .nav-link.active i {
            color: var(--brown-700);
        }

        .nav-link span {
            flex: 1;
        }

        .nav-link .badge {
            background: var(--brown-200);
            color: var(--brown-700);
            padding: 0.2rem 0.6rem;
            border-radius: 20px;
            font-size: 0.7rem;
            font-weight: 600;
        }

        .nav-divider {
            height: 1px;
            background: var(--brown-200);
            margin: 1rem 1.5rem;
        }

        /* Main Content */
        .main-content {
            flex: 1;
            margin-left: var(--sidebar-width);
            padding: 2rem;
            transition: all 0.3s ease;
        }

        /* Top Bar */
        .top-bar {
            background: white;
            border-radius: 16px;
            padding: 1rem 2rem;
            margin-bottom: 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 2px 10px rgba(139, 107, 77, 0.05);
            border: 1px solid var(--brown-200);
        }

        .page-title h1 {
            color: var(--brown-800);
            font-size: 1.3rem;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .page-title h1 i {
            color: var(--brown-500);
        }

        .top-bar-actions {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .date-display {
            background: var(--brown-50);
            padding: 0.5rem 1.5rem;
            border-radius: 40px;
            color: var(--brown-700);
            font-size: 0.9rem;
            display: flex;
            align-items: center;
            gap: 8px;
            border: 1px solid var(--brown-200);
        }

        .date-display i {
            color: var(--brown-500);
        }

        .btn {
            padding: 0.6rem 1.2rem;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 500;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            border: none;
            cursor: pointer;
            font-size: 0.9rem;
        }

        .btn-primary {
            background: var(--brown-600);
            color: white;
        }

        .btn-primary:hover {
            background: var(--brown-700);
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(180, 139, 90, 0.3);
        }

        .btn-secondary {
            background: var(--brown-100);
            color: var(--brown-800);
            border: 1px solid var(--brown-200);
        }

        .btn-secondary:hover {
            background: var(--brown-200);
            transform: translateY(-2px);
        }

        .btn-danger {
            background: white;
            color: var(--danger);
            border: 1px solid var(--brown-200);
        }

        .btn-danger:hover {
            background: #fee2e2;
            border-color: var(--danger);
            transform: translateY(-2px);
        }

        .btn-success {
            background: var(--success);
            color: white;
        }

        .btn-success:hover {
            background: #0d9488;
            transform: translateY(-2px);
        }

        .btn-warning {
            background: var(--warning);
            color: white;
        }

        .btn-warning:hover {
            background: #e07c1f;
            transform: translateY(-2px);
        }

        .back-link {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            color: var(--brown-600);
            text-decoration: none;
            font-weight: 500;
            transition: color 0.3s;
            margin-bottom: 1.5rem;
        }

        .back-link:hover {
            color: var(--brown-800);
        }

        /* Booking Header */
        .booking-header {
            background: white;
            border-radius: 16px;
            padding: 2rem;
            margin-bottom: 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 1rem;
            border: 1px solid var(--brown-200);
        }

        .booking-header h1 {
            font-size: 1.5rem;
            color: var(--brown-800);
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .booking-header p {
            color: var(--brown-500);
            margin-top: 0.3rem;
            font-size: 0.9rem;
        }

        .status-badge {
            padding: 0.5rem 1.5rem;
            border-radius: 40px;
            font-weight: 600;
            font-size: 1rem;
        }

        .status-pending { background: #fff3cd; color: #856404; }
        .status-confirmed { background: #d4edda; color: #155724; }
        .status-completed { background: #cce5ff; color: #004085; }
        .status-cancelled { background: #f8d7da; color: #721c24; }
        .status-cancellation_requested { background: #fff3e0; color: #ff9800; }

        /* Detail Grid */
        .detail-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 2rem;
            margin-bottom: 2rem;
        }

        .detail-card {
            background: white;
            border-radius: 16px;
            padding: 2rem;
            border: 1px solid var(--brown-200);
        }

        .detail-card h2 {
            color: var(--brown-800);
            font-size: 1.2rem;
            margin-bottom: 1.5rem;
            padding-bottom: 0.5rem;
            border-bottom: 1px solid var(--brown-200);
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .detail-card h2 i {
            color: var(--brown-500);
        }

        .detail-row {
            display: flex;
            margin-bottom: 1rem;
            padding: 0.5rem 0;
            border-bottom: 1px dashed var(--brown-200);
        }

        .detail-label {
            width: 140px;
            font-weight: 600;
            color: var(--brown-600);
            font-size: 0.9rem;
        }

        .detail-value {
            flex: 1;
            color: var(--brown-800);
            font-size: 0.95rem;
        }

        .detail-value strong {
            color: var(--brown-800);
            font-weight: 600;
        }

        .price-highlight {
            font-size: 1.4rem;
            font-weight: 700;
            color: var(--brown-800);
        }

        .price-highlight small {
            font-size: 0.85rem;
            font-weight: 400;
            color: var(--brown-500);
        }

        /* Payment Method Badge */
        .payment-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.4rem 1rem;
            background: var(--brown-100);
            border-radius: 40px;
            font-size: 0.9rem;
            color: var(--brown-800);
            border: 1px solid var(--brown-200);
        }

        .payment-badge i {
            color: var(--brown-600);
        }

        /* Special Rates */
        .special-rates {
            display: flex;
            flex-wrap: wrap;
            gap: 0.5rem;
            margin-top: 0.5rem;
        }

        .rate-tag {
            background: var(--brown-100);
            color: var(--brown-800);
            padding: 0.2rem 0.8rem;
            border-radius: 40px;
            font-size: 0.8rem;
            display: inline-flex;
            align-items: center;
            gap: 0.3rem;
            border: 1px solid var(--brown-200);
        }

        .rate-tag i {
            color: #FFD700;
        }

        /* Room Images */
        .room-images {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(150px, 1fr));
            gap: 1rem;
            margin-top: 1rem;
        }

        .room-image-item {
            border-radius: 8px;
            overflow: hidden;
            aspect-ratio: 1;
            cursor: pointer;
            transition: all 0.3s;
            border: 2px solid transparent;
        }

        .room-image-item:hover {
            transform: scale(1.02);
            border-color: var(--brown-600);
        }

        .room-image-item img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        /* Amenities */
        .amenities-list {
            display: flex;
            flex-wrap: wrap;
            gap: 0.5rem;
            margin-top: 0.5rem;
        }

        .amenity-tag {
            background: var(--brown-100);
            color: var(--brown-800);
            padding: 0.3rem 1rem;
            border-radius: 40px;
            font-size: 0.85rem;
            display: inline-flex;
            align-items: center;
            gap: 0.3rem;
            border: 1px solid var(--brown-200);
        }

        .amenity-tag i {
            color: var(--brown-600);
        }

        /* Notifications */
        .notifications-section {
            background: white;
            border-radius: 16px;
            padding: 2rem;
            margin-top: 2rem;
            border: 1px solid var(--brown-200);
        }

        .notifications-section h2 {
            color: var(--brown-800);
            font-size: 1.2rem;
            margin-bottom: 1.5rem;
            padding-bottom: 0.5rem;
            border-bottom: 1px solid var(--brown-200);
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .notifications-section h2 i {
            color: var(--brown-500);
        }

        .notification-item {
            padding: 1rem;
            border-bottom: 1px solid var(--brown-200);
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            flex-wrap: wrap;
            gap: 1rem;
        }

        .notification-item:last-child {
            border-bottom: none;
        }

        .notification-content {
            flex: 1;
        }

        .notification-subject {
            font-weight: 600;
            color: var(--brown-800);
            margin-bottom: 0.3rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            flex-wrap: wrap;
        }

        .notification-message {
            color: var(--brown-600);
            font-size: 0.9rem;
            margin-bottom: 0.3rem;
            line-height: 1.5;
        }

        .notification-meta {
            display: flex;
            gap: 1rem;
            font-size: 0.8rem;
            color: var(--brown-500);
            flex-wrap: wrap;
        }

        .notification-meta i {
            margin-right: 0.2rem;
        }

        .notification-badge {
            padding: 0.2rem 0.8rem;
            border-radius: 40px;
            font-size: 0.7rem;
            font-weight: 600;
            background: var(--brown-100);
            color: var(--brown-700);
            border: 1px solid var(--brown-200);
        }

        .no-notifications {
            text-align: center;
            padding: 3rem;
            color: var(--brown-500);
        }

        .no-notifications i {
            font-size: 3rem;
            color: var(--brown-400);
            margin-bottom: 1rem;
        }

        /* Action Buttons */
        .action-buttons {
            display: flex;
            gap: 1rem;
            margin-top: 2rem;
            flex-wrap: wrap;
            justify-content: center;
        }

        /* Image Modal */
        .image-modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.9);
            z-index: 2000;
            justify-content: center;
            align-items: center;
        }

        .image-modal.active {
            display: flex;
        }

        .image-modal img {
            max-width: 90%;
            max-height: 90%;
            border-radius: 8px;
        }

        .image-modal-close {
            position: absolute;
            top: 20px;
            right: 30px;
            color: white;
            font-size: 2rem;
            cursor: pointer;
            width: 40px;
            height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            background: rgba(255,255,255,0.2);
        }

        .image-modal-close:hover {
            background: rgba(255,255,255,0.3);
        }

        /* Notification Modal */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            z-index: 1000;
            justify-content: center;
            align-items: center;
            padding: 2rem;
        }

        .modal-content {
            background: white;
            max-width: 600px;
            margin: 2rem auto;
            padding: 2rem;
            border-radius: 24px;
            position: relative;
            border: 1px solid var(--brown-200);
            animation: slideUp 0.3s ease;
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

        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid var(--brown-200);
        }

        .modal-header h2 {
            color: var(--brown-800);
            font-size: 1.3rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .close-modal {
            font-size: 1.5rem;
            cursor: pointer;
            color: var(--brown-400);
            transition: all 0.3s;
            width: 36px;
            height: 36px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
        }

        .close-modal:hover {
            background: var(--brown-100);
            color: var(--brown-600);
        }

        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            color: var(--brown-800);
            font-weight: 500;
            font-size: 0.9rem;
        }

        .form-group label i {
            color: var(--brown-500);
            margin-right: 0.5rem;
        }

        .form-control {
            width: 100%;
            padding: 0.8rem;
            border: 1px solid var(--brown-200);
            border-radius: 8px;
            font-size: 0.95rem;
            transition: all 0.3s;
            color: var(--brown-800);
        }

        .form-control:focus {
            outline: none;
            border-color: var(--brown-400);
            box-shadow: 0 0 0 3px rgba(180, 139, 90, 0.1);
        }

        textarea.form-control {
            resize: vertical;
            min-height: 100px;
        }

        .checkbox-group {
            display: flex;
            gap: 1.5rem;
            margin-top: 0.5rem;
        }

        .checkbox-group label {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-weight: 400;
            cursor: pointer;
        }

        .checkbox-group input[type="checkbox"] {
            width: 18px;
            height: 18px;
            accent-color: var(--brown-600);
        }

        /* Mobile Menu Toggle */
        .menu-toggle {
            display: none;
            position: fixed;
            top: 1rem;
            left: 1rem;
            z-index: 1001;
            background: white;
            border: 1px solid var(--brown-200);
            padding: 0.5rem 1rem;
            border-radius: 8px;
            color: var(--brown-700);
            cursor: pointer;
            font-size: 1.2rem;
        }

        /* Responsive */
        @media (max-width: 1024px) {
            .sidebar {
                transform: translateX(-100%);
            }
            
            .sidebar.show {
                transform: translateX(0);
            }
            
            .main-content {
                margin-left: 0;
            }
            
            .menu-toggle {
                display: block;
            }
        }

        @media (max-width: 768px) {
            .main-content {
                padding: 1rem;
                padding-top: 4rem;
            }
            
            .top-bar {
                flex-direction: column;
                gap: 1rem;
                text-align: center;
            }

            .detail-grid {
                grid-template-columns: 1fr;
            }

            .booking-header {
                flex-direction: column;
                text-align: center;
            }

            .detail-row {
                flex-direction: column;
                gap: 0.3rem;
            }

            .detail-label {
                width: 100%;
            }

            .action-buttons {
                flex-direction: column;
            }

            .action-buttons .btn {
                width: 100%;
                justify-content: center;
            }

            .modal-content {
                padding: 1.5rem;
                margin: 1rem;
            }
        }
    </style>
</head>
<body>
    <!-- Mobile Menu Toggle -->
    <button class="menu-toggle" id="menuToggle" onclick="toggleSidebar()">
        <i class="fas fa-bars"></i>
    </button>

    <!-- Sidebar - White with Brown Text -->
    <div class="sidebar" id="sidebar">
        <div class="sidebar-header">
            <div class="sidebar-logo">
                <img src="img/logo.png" alt="Tuburan 360 Logo" onerror="this.style.display='none'; this.parentElement.innerHTML='<i class=\'fas fa-mountain\' style=\'font-size: 2rem; color: var(--brown-600);\'></i>';">
            </div>
            <h2>TUBURAN 360 <span>Admin Panel</span></h2>
        </div>

        <ul class="nav-menu">
            <li class="nav-item">
                <a href="admin-dashboard.php" class="nav-link">
                    <i class="fas fa-home"></i>
                    <span>Dashboard</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="admin-bookings.php" class="nav-link">
                    <i class="fas fa-calendar-check"></i>
                    <span>Bookings</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="admin-rooms.php" class="nav-link">
                    <i class="fas fa-bed"></i>
                    <span>Rooms</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="admin-room-gallery.php" class="nav-link">
                    <i class="fas fa-images"></i>
                    <span>Room Gallery</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="admin-users.php" class="nav-link">
                    <i class="fas fa-users"></i>
                    <span>Users</span>
                </a>
            </li>
            
            <div class="nav-divider"></div>
           
            <li class="nav-item">
                <a href="logout.php" class="nav-link" style="color: var(--danger);">
                    <i class="fas fa-sign-out-alt" style="color: var(--danger);"></i>
                    <span>Logout</span>
                </a>
            </li>
        </ul>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <!-- Top Bar -->
        <div class="top-bar">
            <div class="page-title">
                <h1><i class="fas fa-calendar-check"></i> Booking Details</h1>
            </div>
            <div class="top-bar-actions">
                <div class="date-display">
                    <i class="fas fa-calendar-alt"></i>
                    <?php echo date('l, F j, Y'); ?>
                </div>
                <a href="admin-dashboard.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Dashboard
                </a>
            </div>
        </div>

        <!-- Booking Header -->
        <div class="booking-header">
            <div>
                <h1><i class="fas fa-hashtag"></i> <?php echo htmlspecialchars($booking['reservation_number']); ?></h1>
                <p>
                    <i class="fas fa-calendar"></i> Booked on <?php echo date('F j, Y \a\t g:i A', strtotime($booking['created_at'])); ?>
                </p>
            </div>
            <div>
                <span class="status-badge status-<?php echo $booking['status']; ?>">
                    <?php 
                        $status = $booking['status'];
                        if ($status == 'cancellation_requested') {
                            echo 'Cancel Request';
                        } elseif ($status == 'complete') {
                            echo 'Completed';
                        } else {
                            echo ucfirst($status);
                        }
                    ?>
                </span>
            </div>
        </div>

        <!-- Detail Grid -->
        <div class="detail-grid">
            <!-- Customer Information -->
            <div class="detail-card">
                <h2><i class="fas fa-user"></i> Customer Information</h2>
                
                <div class="detail-row">
                    <div class="detail-label">Full Name:</div>
                    <div class="detail-value"><strong><?php echo htmlspecialchars($booking['full_name']); ?></strong></div>
                </div>
                
                <div class="detail-row">
                    <div class="detail-label">Email:</div>
                    <div class="detail-value"><?php echo htmlspecialchars($booking['email']); ?></div>
                </div>
                
                <div class="detail-row">
                    <div class="detail-label">Phone:</div>
                    <div class="detail-value"><?php echo htmlspecialchars($booking['contact_phone'] ?: $booking['user_phone'] ?: 'N/A'); ?></div>
                </div>
                
                <div class="detail-row">
                    <div class="detail-label">Member Since:</div>
                    <div class="detail-value"><?php echo date('F j, Y', strtotime($booking['user_since'])); ?></div>
                </div>
                
                <div class="detail-row">
                    <div class="detail-label">Guest Names:</div>
                    <div class="detail-value"><?php echo htmlspecialchars($booking['guest_names'] ?: $booking['full_name']); ?></div>
                </div>
            </div>

            <!-- Booking Information -->
            <div class="detail-card">
                <h2><i class="fas fa-info-circle"></i> Booking Information</h2>
                
                <div class="detail-row">
                    <div class="detail-label">Check-In:</div>
                    <div class="detail-value"><strong><?php echo date('F j, Y', strtotime($booking['check_in_date'])); ?></strong></div>
                </div>
                
                <div class="detail-row">
                    <div class="detail-label">Check-Out:</div>
                    <div class="detail-value"><strong><?php echo date('F j, Y', strtotime($booking['check_out_date'])); ?></strong></div>
                </div>
                
                <div class="detail-row">
                    <div class="detail-label">Nights:</div>
                    <div class="detail-value"><?php echo $booking['total_nights']; ?> nights</div>
                </div>
                
                <div class="detail-row">
                    <div class="detail-label">Guests:</div>
                    <div class="detail-value"><?php echo $booking['guests']; ?> guest(s)</div>
                </div>
                
                <div class="detail-row">
                    <div class="detail-label">Payment Method:</div>
                    <div class="detail-value">
                        <span class="payment-badge">
                            <i class="fas <?php 
                                echo $booking['payment_method'] == 'gcash' ? 'fa-mobile-alt' : 
                                    ($booking['payment_method'] == 'bank_transfer' ? 'fa-university' : 
                                    ($booking['payment_method'] == 'credit_card' ? 'fa-credit-card' : 'fa-money-bill-wave')); ?>">
                            </i>
                            <?php echo ucfirst(str_replace('_', ' ', $booking['payment_method'] ?? 'cash')); ?>
                        </span>
                    </div>
                </div>
                
                <div class="detail-row">
                    <div class="detail-label">Total Amount:</div>
                    <div class="detail-value">
                        <span class="price-highlight">₱<?php echo number_format($booking['total_amount'], 2); ?></span>
                        <small>for <?php echo $booking['total_nights']; ?> nights</small>
                    </div>
                </div>
                
                <?php if (!empty($booking['special_requests'])): ?>
                <div class="detail-row">
                    <div class="detail-label">Special Requests:</div>
                    <div class="detail-value"><?php echo nl2br(htmlspecialchars($booking['special_requests'])); ?></div>
                </div>
                <?php endif; ?>
                
                <?php if (!empty($booking['admin_notes'])): ?>
                <div class="detail-row">
                    <div class="detail-label">Admin Notes:</div>
                    <div class="detail-value"><?php echo nl2br(htmlspecialchars($booking['admin_notes'])); ?></div>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Room Details -->
        <div class="detail-card" style="margin-bottom: 2rem;">
            <h2><i class="fas fa-bed"></i> Room Information</h2>
            
            <div style="display: grid; grid-template-columns: 1fr 2fr; gap: 2rem;">
                <div>
                    <div class="detail-row">
                        <div class="detail-label">Room:</div>
                        <div class="detail-value"><strong><?php echo htmlspecialchars($booking['room_name']); ?></strong></div>
                    </div>
                    
                    <div class="detail-row">
                        <div class="detail-label">Room Number:</div>
                        <div class="detail-value"><?php echo $booking['room_number']; ?></div>
                    </div>
                    
                    <div class="detail-row">
                        <div class="detail-label">Room Type:</div>
                        <div class="detail-value"><?php echo ucfirst($booking['room_type']); ?></div>
                    </div>
                    
                    <div class="detail-row">
                        <div class="detail-label">Capacity:</div>
                        <div class="detail-value"><?php echo $booking['capacity']; ?> guests</div>
                    </div>
                    
                    <div class="detail-row">
                        <div class="detail-label">Size:</div>
                        <div class="detail-value"><?php echo $booking['size_sqm']; ?> m²</div>
                    </div>
                    
                    <div class="detail-row">
                        <div class="detail-label">Price/Night:</div>
                        <div class="detail-value">₱<?php echo number_format($booking['price_per_night'], 0); ?></div>
                    </div>
                    
                    <?php if (!empty($special_rates)): ?>
                    <div class="detail-row">
                        <div class="detail-label">Special Rates:</div>
                        <div class="detail-value">
                            <div class="special-rates">
                                <?php foreach ($special_rates as $rate): ?>
                                    <?php if (isset($rate['enabled']) && $rate['enabled']): ?>
                                    <span class="rate-tag">
                                        <i class="fas fa-tag"></i> <?php echo htmlspecialchars($rate['label']); ?>
                                    </span>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
                
                <div>
                    <div class="detail-row">
                        <div class="detail-label">Description:</div>
                        <div class="detail-value"><?php echo nl2br(htmlspecialchars($booking['room_description'])); ?></div>
                    </div>
                    
                    <div class="detail-row">
                        <div class="detail-label">Amenities:</div>
                        <div class="detail-value">
                            <div class="amenities-list">
                                <?php 
                                if (!empty($booking['amenities'])) {
                                    $amenities = explode(',', $booking['amenities']);
                                    foreach ($amenities as $amenity) {
                                        echo '<span class="amenity-tag"><i class="fas fa-check-circle"></i> ' . htmlspecialchars(trim($amenity)) . '</span>';
                                    }
                                } else {
                                    echo 'No amenities listed';
                                }
                                ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <?php if (!empty($room_images)): ?>
            <div style="margin-top: 2rem;">
                <h3 style="color: var(--brown-800); margin-bottom: 1rem; font-size: 1.1rem;">Room Images</h3>
                <div class="room-images">
                    <?php foreach ($room_images as $image): ?>
                    <div class="room-image-item" onclick="openImageModal('<?php echo $image; ?>')">
                        <img src="<?php echo $image; ?>" alt="Room Image">
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>
        </div>

        <!-- Notifications History -->
        <div class="notifications-section">
            <h2><i class="fas fa-bell"></i> Notification History</h2>
            
            <?php if (empty($notifications)): ?>
                <div class="no-notifications">
                    <i class="fas fa-bell-slash"></i>
                    <p>No notifications have been sent for this booking.</p>
                </div>
            <?php else: ?>
                <?php foreach ($notifications as $notif): ?>
                <div class="notification-item">
                    <div class="notification-content">
                        <div class="notification-subject">
                            <?php echo htmlspecialchars($notif['subject']); ?>
                            <span class="notification-badge"><?php echo ucfirst(str_replace('_', ' ', $notif['type'])); ?></span>
                        </div>
                        <div class="notification-message">
                            <?php echo nl2br(htmlspecialchars($notif['message'])); ?>
                        </div>
                        <div class="notification-meta">
                            <span><i class="fas fa-clock"></i> <?php echo date('F j, Y g:i A', strtotime($notif['sent_at'])); ?></span>
                            <span><i class="fas fa-paper-plane"></i> Via: <?php echo ucfirst($notif['sent_via']); ?></span>
                            <?php if ($notif['is_read']): ?>
                                <span><i class="fas fa-check-circle" style="color: var(--success);"></i> Read</span>
                            <?php else: ?>
                                <span><i class="fas fa-clock" style="color: var(--warning);"></i> Unread</span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <!-- Action Buttons -->
        <div class="action-buttons">
            <?php if ($booking['status'] == 'pending'): ?>
                <form method="POST" action="admin-bookings.php" style="display: inline;">
                    <input type="hidden" name="action" value="update_status">
                    <input type="hidden" name="booking_id" value="<?php echo $booking['id']; ?>">
                    <input type="hidden" name="status" value="confirmed">
                    <button type="submit" class="btn btn-success" onclick="return confirm('Confirm this booking?')">
                        <i class="fas fa-check"></i> Confirm Booking
                    </button>
                </form>
                <form method="POST" action="admin-bookings.php" style="display: inline;">
                    <input type="hidden" name="action" value="update_status">
                    <input type="hidden" name="booking_id" value="<?php echo $booking['id']; ?>">
                    <input type="hidden" name="status" value="cancelled">
                    <button type="submit" class="btn btn-danger" onclick="return confirm('Cancel this booking?')">
                        <i class="fas fa-times"></i> Cancel Booking
                    </button>
                </form>
            <?php elseif ($booking['status'] == 'confirmed'): ?>
                <form method="POST" action="admin-bookings.php" style="display: inline;">
                    <input type="hidden" name="action" value="update_status">
                    <input type="hidden" name="booking_id" value="<?php echo $booking['id']; ?>">
                    <input type="hidden" name="status" value="complete">
                    <button type="submit" class="btn btn-primary" onclick="return confirm('Mark this booking as completed?')">
                        <i class="fas fa-check-double"></i> Mark Completed
                    </button>
                </form>
                <form method="POST" action="admin-bookings.php" style="display: inline;">
                    <input type="hidden" name="action" value="update_status">
                    <input type="hidden" name="booking_id" value="<?php echo $booking['id']; ?>">
                    <input type="hidden" name="status" value="cancelled">
                    <button type="submit" class="btn btn-danger" onclick="return confirm('Cancel this booking?')">
                        <i class="fas fa-times"></i> Cancel Booking
                    </button>
                </form>
            <?php endif; ?>
            
            <button class="btn btn-warning" onclick="openNotificationModal(<?php echo $booking['id']; ?>)">
                <i class="fas fa-bell"></i> Send Notification
            </button>
            
            <a href="admin-bookings.php" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i> Back to Bookings
            </a>
        </div>
    </div>

    <!-- Image Modal -->
    <div class="image-modal" id="imageModal" onclick="this.classList.remove('active')">
        <span class="image-modal-close" onclick="event.stopPropagation(); document.getElementById('imageModal').classList.remove('active')">&times;</span>
        <img id="modalImage" src="" alt="Room Image" onclick="event.stopPropagation()">
    </div>

    <!-- Notification Modal -->
    <div class="modal" id="notificationModal">
        <div class="modal-content">
            <div class="modal-header">
                <h2><i class="fas fa-bell"></i> Send Notification</h2>
                <span class="close-modal" onclick="closeNotificationModal()">&times;</span>
            </div>
            
            <form method="POST" action="admin-bookings.php">
                <input type="hidden" name="action" value="send_notification">
                <input type="hidden" name="booking_id" id="notify_booking_id" value="<?php echo $booking['id']; ?>">
                
                <div class="form-group">
                    <label><i class="fas fa-tag"></i> Notification Type</label>
                    <select name="notification_type" class="form-control" required>
                        <option value="booking_confirmation">Booking Confirmation</option>
                        <option value="booking_reminder">Booking Reminder</option>
                        <option value="booking_update">Booking Update</option>
                        <option value="booking_cancellation">Booking Cancellation</option>
                        <option value="admin_message">General Message</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label><i class="fas fa-heading"></i> Subject</label>
                    <input type="text" name="subject" class="form-control" id="notify_subject" required>
                </div>
                
                <div class="form-group">
                    <label><i class="fas fa-comment"></i> Message</label>
                    <textarea name="notification_message" class="form-control" rows="5" id="notify_message" required></textarea>
                </div>
                
                <div class="form-group">
                    <label><i class="fas fa-paper-plane"></i> Send via</label>
                    <div class="checkbox-group">
                        <label>
                            <input type="checkbox" name="send_email" value="1" checked> Email
                        </label>
                        <label>
                            <input type="checkbox" name="send_sms" value="1"> SMS
                        </label>
                    </div>
                </div>
                
                <button type="submit" class="btn btn-primary" style="width: 100%; padding: 1rem;">
                    <i class="fas fa-paper-plane"></i> Send Notification
                </button>
            </form>
        </div>
    </div>

    <script>
        // Sidebar Toggle for Mobile
        function toggleSidebar() {
            document.getElementById('sidebar').classList.toggle('show');
        }

        // Image modal function
        function openImageModal(imageUrl) {
            document.getElementById('modalImage').src = imageUrl;
            document.getElementById('imageModal').classList.add('active');
            document.body.style.overflow = 'hidden';
        }

        // Notification modal functions
        function openNotificationModal(bookingId) {
            document.getElementById('notify_booking_id').value = bookingId;
            
            // Set default subject and message
            document.getElementById('notify_subject').value = 'Booking Update - Tuburan 360';
            document.getElementById('notify_message').value = 
                'Dear Valued Guest,\n\n' +
                'Thank you for choosing Tuburan 360. This is a notification regarding your booking.\n\n' +
                'If you have any questions, please don\'t hesitate to contact us.\n\n' +
                'Best regards,\n' +
                'Tuburan 360 Management';
            
            document.getElementById('notificationModal').style.display = 'flex';
            document.body.style.overflow = 'hidden';
        }

        function closeNotificationModal() {
            document.getElementById('notificationModal').style.display = 'none';
            document.body.style.overflow = 'auto';
        }

        // Close modal when clicking outside
        window.onclick = function(event) {
            const modal = document.getElementById('notificationModal');
            if (event.target == modal) {
                closeNotificationModal();
            }
        }

        // Close image modal with Escape key
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                document.getElementById('imageModal').classList.remove('active');
                closeNotificationModal();
                document.body.style.overflow = 'auto';
            }
        });

        // Close sidebar when clicking outside on mobile
        document.addEventListener('click', function(event) {
            const sidebar = document.getElementById('sidebar');
            const menuToggle = document.getElementById('menuToggle');
            
            if (window.innerWidth <= 1024) {
                if (!sidebar.contains(event.target) && !menuToggle.contains(event.target)) {
                    sidebar.classList.remove('show');
                }
            }
        });
    </script>
</body>
</html>