<?php
// dashboard-contact.php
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

// Create contact_messages table if it doesn't exist
try {
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS contact_messages (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            first_name VARCHAR(100) NOT NULL,
            last_name VARCHAR(100),
            email VARCHAR(255) NOT NULL,
            phone VARCHAR(50),
            subject VARCHAR(100) NOT NULL,
            preferred_date DATE,
            guests VARCHAR(50),
            message TEXT NOT NULL,
            subscribe TINYINT(1) DEFAULT 0,
            status ENUM('unread', 'read', 'replied', 'archived') DEFAULT 'unread',
            admin_notes TEXT,
            replied_at DATETIME,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
            INDEX idx_user_id (user_id),
            INDEX idx_status (status),
            INDEX idx_created_at (created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
} catch(PDOException $e) {
    error_log("Error creating contact_messages table: " . $e->getMessage());
}

// Handle contact form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_contact'])) {
    try {
        // Sanitize and validate inputs
        $first_name = trim($_POST['first_name'] ?? '');
        $last_name = trim($_POST['last_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $subject = $_POST['subject'] ?? '';
        $preferred_date = !empty($_POST['preferred_date']) ? $_POST['preferred_date'] : null;
        $guests = $_POST['guests'] ?? null;
        $message = trim($_POST['message'] ?? '');
        $subscribe = isset($_POST['subscribe']) ? 1 : 0;
        
        // Validation
        $errors = [];
        if (empty($first_name)) $errors[] = 'First name is required';
        if (empty($email)) $errors[] = 'Email is required';
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Invalid email format';
        if (empty($subject)) $errors[] = 'Subject is required';
        if (empty($message)) $errors[] = 'Message is required';
        
        if (empty($errors)) {
            // Insert message into database
            $stmt = $pdo->prepare("
                INSERT INTO contact_messages (user_id, first_name, last_name, email, phone, subject, preferred_date, guests, message, subscribe, status)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'unread')
            ");
            $stmt->execute([
                $_SESSION['user_id'],
                $first_name,
                $last_name ?: null,
                $email,
                $phone ?: null,
                $subject,
                $preferred_date,
                $guests ?: null,
                $message,
                $subscribe
            ]);
            
            $message_id = $pdo->lastInsertId();
            
            // Log the submission
            error_log("New contact message received from user ID: {$_SESSION['user_id']}, Message ID: $message_id");
            
            // Set success message
            $_SESSION['contact_success'] = 'Your message has been sent successfully! We\'ll get back to you soon.';
            
            header('Location: dashboard-contact.php');
            exit();
        } else {
            $_SESSION['contact_error'] = implode(', ', $errors);
            header('Location: dashboard-contact.php');
            exit();
        }
    } catch(PDOException $e) {
        error_log("Error saving contact message: " . $e->getMessage());
        $_SESSION['contact_error'] = 'Failed to send message. Please try again later.';
        header('Location: dashboard-contact.php');
        exit();
    }
}

// Handle mark as read
if (isset($_GET['mark_read']) && is_numeric($_GET['mark_read'])) {
    try {
        $stmt = $pdo->prepare("UPDATE notifications SET is_read = TRUE WHERE id = ? AND user_id = ?");
        $stmt->execute([$_GET['mark_read'], $_SESSION['user_id']]);
        header('Location: dashboard-contact.php');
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
        header('Location: dashboard-contact.php');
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

// Get user's message count for display
try {
    $message_count_stmt = $pdo->prepare("SELECT COUNT(*) FROM contact_messages WHERE user_id = ?");
    $message_count_stmt->execute([$_SESSION['user_id']]);
    $user_message_count = $message_count_stmt->fetchColumn();
} catch(PDOException $e) {
    $user_message_count = 0;
}

// Get user's member badge
$member_badge = $user['member_badge'] ?? 'Mountain Explorer';

// FAQs
$faqs = [
    [
        'question' => 'What is the best time to visit?',
        'answer' => 'Early morning (9-11 AM) for clear mountain views, or late afternoon (3-6 PM) for stunning sunsets. Weekdays are generally less crowded.'
    ],
    [
        'question' => 'Do you offer vegetarian options?',
        'answer' => 'Yes! Our restaurant offers a variety of vegetarian and vegan-friendly dishes. Please inform our staff of any dietary restrictions.'
    ],
    [
        'question' => 'Do you have parking available?',
        'answer' => 'Yes, we offer free parking for all guests. The parking area is secure and well-lit.'
    ],
    [
        'question' => 'Can I bring my pet?',
        'answer' => 'Yes, we are pet-friendly! We charge a minimal fee of ₱500 per stay for pet cleaning.'
    ],
    [
        'question' => 'Is there WiFi in the rooms?',
        'answer' => 'Yes, we offer high-speed WiFi throughout the property, including all rooms, free of charge.'
    ],
    [
        'question' => 'What are your payment options?',
        'answer' => 'We accept cash, GCash, Maya, and major credit/debit cards. We also offer online payment for reservations through our booking system.'
    ],
    [
        'question' => 'What activities are available?',
        'answer' => 'We offer ATV rides, hiking, bonfire nights, fishing at our fishpond, coffee farm tours, and camping.'
    ],
    [
        'question' => 'Is there a restaurant on site?',
        'answer' => 'Yes, our restaurant serves delicious Filipino cuisine with breathtaking mountain views. We also have a cafe serving homegrown Tuburan coffee.'
    ]
];

// Check for session messages to show as toast
$toast_message = null;
$toast_type = null;

if (isset($_SESSION['contact_success'])) {
    $toast_message = $_SESSION['contact_success'];
    $toast_type = 'success';
    unset($_SESSION['contact_success']);
} elseif (isset($_SESSION['contact_error'])) {
    $toast_message = $_SESSION['contact_error'];
    $toast_type = 'error';
    unset($_SESSION['contact_error']);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tuburan 360 · Contact Us</title>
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
        .contact-container {
            max-width: 1400px;
            margin: 0 auto 3rem;
            padding: 0 2rem;
        }

        /* ===== INTRO SECTION ===== */
        .intro-section {
            text-align: center;
            max-width: 800px;
            margin: 0 auto 3rem;
        }

        .intro-section h2 {
            font-family: 'Playfair Display', serif;
            font-size: 2.2rem;
            color: var(--brown-dark);
            margin-bottom: 0.8rem;
        }

        .intro-section p {
            color: var(--text-light);
            font-size: 1rem;
            line-height: 1.7;
        }

        /* ===== CONTACT GRID ===== */
        .contact-grid {
            display: grid;
            grid-template-columns: 1fr 1.5fr;
            gap: 2rem;
            margin-bottom: 3rem;
        }

        /* ===== CONTACT INFO CARDS ===== */
        .contact-info-section {
            background: var(--white);
            border-radius: 25px;
            padding: 2rem;
            box-shadow: var(--shadow-md);
            border: var(--border-light);
        }

        .contact-info-section h2 {
            font-family: 'Playfair Display', serif;
            font-size: 1.8rem;
            color: var(--brown-dark);
            margin-bottom: 1.5rem;
            position: relative;
            padding-bottom: 0.8rem;
        }

        .contact-info-section h2::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            width: 60px;
            height: 3px;
            background: var(--gradient);
            border-radius: 2px;
        }

        .info-cards {
            display: flex;
            flex-direction: column;
            gap: 1.2rem;
            margin-bottom: 2rem;
        }

        .info-card {
            display: flex;
            gap: 1rem;
            align-items: flex-start;
            padding: 1.2rem;
            background: var(--brown-soft);
            border-radius: 16px;
            transition: all 0.3s;
            border: 1px solid transparent;
        }

        .info-card:hover {
            transform: translateY(-3px);
            border-color: var(--brown-light);
            box-shadow: var(--shadow-hover);
        }

        .info-icon {
            width: 45px;
            height: 45px;
            background: var(--white);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--brown);
            font-size: 1.2rem;
            border: 1px solid var(--brown-light);
            flex-shrink: 0;
        }

        .info-details h3 {
            font-family: 'Playfair Display', serif;
            color: var(--brown-dark);
            margin-bottom: 0.3rem;
            font-size: 1.1rem;
        }

        .info-details p {
            color: var(--text-light);
            line-height: 1.5;
            margin-bottom: 0.2rem;
            font-size: 0.9rem;
        }

        .info-details .small-text {
            font-size: 0.8rem;
            opacity: 0.7;
        }

        .social-contact {
            margin-top: 2rem;
        }

        .social-contact h3 {
            font-family: 'Playfair Display', serif;
            color: var(--brown-dark);
            margin-bottom: 1rem;
            font-size: 1.2rem;
        }

        .social-icons {
            display: flex;
            gap: 0.8rem;
        }

        .social-icon {
            width: 45px;
            height: 45px;
            background: var(--brown-soft);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--brown);
            font-size: 1.2rem;
            transition: all 0.3s;
            text-decoration: none;
            border: 1px solid var(--border-light);
        }

        .social-icon:hover {
            background: var(--gradient);
            color: var(--white);
            transform: translateY(-3px);
        }

        /* ===== CONTACT FORM ===== */
        .contact-form-section {
            background: var(--white);
            border-radius: 25px;
            padding: 2rem;
            box-shadow: var(--shadow-md);
            border: var(--border-light);
        }

        .contact-form-section h2 {
            font-family: 'Playfair Display', serif;
            font-size: 1.8rem;
            color: var(--brown-dark);
            margin-bottom: 0.5rem;
        }

        .form-subtitle {
            color: var(--text-light);
            margin-bottom: 2rem;
            font-size: 0.95rem;
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
            margin-bottom: 1rem;
        }

        .form-group {
            margin-bottom: 1.2rem;
        }

        .form-group label {
            display: block;
            margin-bottom: 0.4rem;
            font-weight: 500;
            color: var(--brown-dark);
            font-size: 0.9rem;
        }

        .form-group label i {
            color: var(--brown);
            margin-right: 0.3rem;
        }

        .form-control {
            width: 100%;
            padding: 0.8rem 1rem;
            border: 2px solid var(--brown-soft);
            border-radius: 12px;
            font-size: 0.95rem;
            background: var(--white);
            transition: all 0.3s;
            color: var(--text-dark);
        }

        .form-control:focus {
            outline: none;
            border-color: var(--brown);
            box-shadow: 0 0 0 3px rgba(139, 107, 77, 0.1);
        }

        textarea.form-control {
            resize: vertical;
            min-height: 120px;
        }

        .form-check {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            margin: 1.5rem 0;
        }

        .form-check input[type="checkbox"] {
            width: 18px;
            height: 18px;
            accent-color: var(--brown);
        }

        .form-check label {
            color: var(--text-light);
            font-size: 0.9rem;
        }

        .submit-btn {
            background: var(--gradient);
            color: var(--white);
            border: none;
            padding: 1rem 2rem;
            border-radius: 40px;
            font-weight: 600;
            font-size: 1rem;
            cursor: pointer;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            width: 100%;
            justify-content: center;
        }

        .submit-btn:hover {
            background: var(--brown-dark);
            transform: translateY(-2px);
            box-shadow: var(--shadow-md);
        }

        .submit-btn i {
            transition: transform 0.3s;
        }

        .submit-btn:hover i {
            transform: translateX(5px);
        }

        /* ===== MAP SECTION ===== */
        .map-section {
            background: var(--white);
            border-radius: 25px;
            padding: 2rem;
            margin-bottom: 3rem;
            box-shadow: var(--shadow-md);
            border: var(--border-light);
        }

        .map-section h2 {
            font-family: 'Playfair Display', serif;
            font-size: 1.8rem;
            color: var(--brown-dark);
            margin-bottom: 1.5rem;
            position: relative;
            padding-bottom: 0.8rem;
        }

        .map-section h2::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            width: 60px;
            height: 3px;
            background: var(--gradient);
            border-radius: 2px;
        }

        .map-container {
            height: 350px;
            border-radius: 16px;
            overflow: hidden;
            border: 1px solid var(--border-light);
            margin-bottom: 1.5rem;
        }

        .map-container iframe {
            width: 100%;
            height: 100%;
            border: 0;
        }

        .map-directions {
            display: flex;
            gap: 1rem;
            flex-wrap: wrap;
        }

        .direction-btn {
            background: var(--brown-soft);
            color: var(--brown-dark);
            text-decoration: none;
            padding: 0.7rem 1.5rem;
            border-radius: 40px;
            font-weight: 500;
            font-size: 0.9rem;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            border: 1px solid var(--border-light);
        }

        .direction-btn:hover {
            background: var(--gradient);
            color: var(--white);
            transform: translateY(-2px);
        }

        .direction-btn:hover i {
            color: var(--white);
        }

        /* ===== BUSINESS HOURS ===== */
        .hours-section {
            background: var(--gradient-dark);
            border-radius: 25px;
            padding: 2rem;
            margin-bottom: 3rem;
            color: var(--white);
        }

        .hours-section h2 {
            font-family: 'Playfair Display', serif;
            font-size: 1.8rem;
            margin-bottom: 1.5rem;
            text-align: center;
        }

        .hours-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 1.5rem;
        }

        .hours-item {
            text-align: center;
            padding: 1.2rem;
            background: rgba(255,255,255,0.1);
            border-radius: 16px;
            backdrop-filter: blur(5px);
            border: 1px solid rgba(255,255,255,0.1);
            transition: all 0.3s;
        }

        .hours-item:hover {
            transform: translateY(-3px);
            background: rgba(255,255,255,0.15);
        }

        .hours-item i {
            font-size: 1.8rem;
            color: var(--brown-light);
            margin-bottom: 0.5rem;
        }

        .hours-item .day {
            font-weight: 600;
            margin-bottom: 0.3rem;
        }

        .hours-item .time {
            font-size: 0.9rem;
            opacity: 0.9;
        }

        /* ===== FAQ SECTION ===== */
        .faq-section {
            background: var(--white);
            border-radius: 25px;
            padding: 2rem;
            margin-bottom: 3rem;
            box-shadow: var(--shadow-md);
            border: var(--border-light);
        }

        .faq-section h2 {
            font-family: 'Playfair Display', serif;
            font-size: 1.8rem;
            color: var(--brown-dark);
            text-align: center;
            margin-bottom: 1rem;
        }

        .faq-section .subtitle {
            text-align: center;
            color: var(--text-light);
            margin-bottom: 2rem;
            font-size: 0.95rem;
        }

        .faq-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 1.5rem;
        }

        .faq-item {
            background: var(--brown-soft);
            padding: 1.5rem;
            border-radius: 16px;
            transition: all 0.3s;
            border: 1px solid transparent;
        }

        .faq-item:hover {
            transform: translateY(-3px);
            background: var(--white);
            border-color: var(--brown-light);
            box-shadow: var(--shadow-hover);
        }

        .faq-question {
            display: flex;
            align-items: center;
            gap: 0.8rem;
            margin-bottom: 0.8rem;
        }

        .faq-question i {
            width: 28px;
            height: 28px;
            background: var(--gradient);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--white);
            font-size: 0.9rem;
        }

        .faq-question h3 {
            font-family: 'Playfair Display', serif;
            color: var(--brown-dark);
            font-size: 1rem;
        }

        .faq-item p {
            color: var(--text-light);
            line-height: 1.6;
            margin-left: 2.2rem;
            font-size: 0.9rem;
        }

        /* ===== CTA SECTION ===== */
        .cta-section {
            background: var(--gradient-dark);
            border-radius: 25px;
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

        /* ===== FOOTER ===== */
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
            gap: 0.8rem;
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

        .footer-section ul {
            list-style: none;
        }

        .footer-section ul li {
            margin-bottom: 0.6rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-size: 0.9rem;
        }

        .footer-section ul li i {
            color: var(--brown-light);
            width: 18px;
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
            padding-top: 1.5rem;
            margin-top: 1.5rem;
            border-top: 1px solid rgba(255,255,255,0.1);
            opacity: 0.6;
            font-size: 0.85rem;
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

        .fade-in-up {
            animation: fadeInUp 0.6s ease;
        }

        /* Additional styles for message count */
        .stats-badge {
            background: var(--brown-soft);
            padding: 0.5rem 1rem;
            border-radius: 40px;
            text-align: center;
            margin-top: 1rem;
        }
        
        .stats-badge p {
            margin: 0;
            font-size: 0.85rem;
            color: var(--brown-dark);
        }
        
        .stats-badge i {
            color: var(--brown);
            margin-right: 0.3rem;
        }

        /* ===== RESPONSIVE ===== */
        @media (max-width: 1200px) {
            .contact-grid {
                grid-template-columns: 1fr;
                gap: 1.5rem;
            }
            
            .hours-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            
            .faq-grid {
                grid-template-columns: 1fr;
            }
            
            .footer-content {
                grid-template-columns: repeat(2, 1fr);
            }
        }
        
        @media (max-width: 992px) {
            .cta-buttons {
                flex-direction: column;
            }
        }
        
        @media (max-width: 768px) {
            .page-header-content h1 {
                font-size: 2.2rem;
            }
            
            .form-row {
                grid-template-columns: 1fr;
            }
            
            .hours-grid {
                grid-template-columns: 1fr;
            }
            
            .map-directions {
                flex-direction: column;
            }
            
            .direction-btn {
                width: 100%;
                justify-content: center;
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
            }
            
            .footer-section ul li {
                justify-content: center;
            }
            
            .footer-section .social-links {
                justify-content: center;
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
                <a href="dashboard-gallery.php">GALLERY</a>
                <a href="dashboard-contact.php" class="active">CONTACT</a>
                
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
            <h1>CONTACT US</h1>
            <div class="breadcrumb">
                <span>HOME</span> <i class="fas fa-chevron-right" style="font-size: 0.8rem; margin: 0 0.5rem;"></i> 
                <span>CONTACT</span>
            </div>
        </div>
    </div>

    <!-- Main Container -->
    <div class="contact-container">
        <!-- Contact Grid -->
        <div class="contact-grid">
            <!-- Contact Information -->
            <div class="contact-info-section">
                <h2>Contact Information</h2>
                
                <div class="info-cards">
                    <div class="info-card">
                        <div class="info-icon">
                            <i class="fas fa-map-marker-alt"></i>
                        </div>
                        <div class="info-details">
                            <h3>Visit Us</h3>
                            <p>Barangay Kabangkalan</p>
                            <p>Tuburan, Cebu, Philippines 6043</p>
                            <p class="small-text"><i class="fas fa-road"></i> 9.2 km from Tuburan Municipal Hall</p>
                        </div>
                    </div>

                    <div class="info-card">
                        <div class="info-icon">
                            <i class="fas fa-phone-alt"></i>
                        </div>
                        <div class="info-details">
                            <h3>Call Us</h3>
                            <p><strong>Main Line:</strong> +63 (19) 317-7254</p>
                            <p class="small-text"><i class="fas fa-clock"></i> Daily: 9AM - 8PM</p>
                        </div>
                    </div>

                    <div class="info-card">
                        <div class="info-icon">
                            <i class="fas fa-envelope"></i>
                        </div>
                        <div class="info-details">
                            <h3>Email Us</h3>
                            <p><strong>General:</strong> tuburan360@gmail.com</p>
                        </div>
                    </div>
                </div>

                <!-- Display message count -->
                <div class="stats-badge">
                    <p><i class="fas fa-envelope"></i> You've sent <strong><?php echo $user_message_count; ?></strong> message(s) to us</p>
                </div>

                <div class="social-contact">
                    <h3>Follow Us</h3>
                    <div class="social-icons">
                        <a href="https://www.facebook.com/tuburan360" class="social-icon"><i class="fab fa-facebook-f"></i></a>
                        <a href="https://www.instagram.com/tuburan360cebu" class="social-icon"><i class="fab fa-instagram"></i></a>
                        <a href="https://www.tiktok.com/@tuburan.360" class="social-icon"><i class="fab fa-tiktok"></i></a>
                    </div>
                </div>
            </div>

            <!-- Contact Form -->
            <div class="contact-form-section">
                <h2>Send Us a Message</h2>
                <p class="form-subtitle">We'll get back to you as soon as possible</p>
                
                <form id="contactForm" method="POST" action="">
                    <input type="hidden" name="submit_contact" value="1">
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label><i class="fas fa-user"></i> First Name *</label>
                            <input type="text" class="form-control" name="first_name" value="<?php echo htmlspecialchars(explode(' ', $user['full_name'])[0]); ?>" required>
                        </div>
                        <div class="form-group">
                            <label><i class="fas fa-user"></i> Last Name</label>
                            <input type="text" class="form-control" name="last_name" value="<?php echo isset(explode(' ', $user['full_name'])[1]) ? htmlspecialchars(explode(' ', $user['full_name'])[1]) : ''; ?>">
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label><i class="fas fa-envelope"></i> Email Address *</label>
                            <input type="email" class="form-control" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" required>
                        </div>
                        <div class="form-group">
                            <label><i class="fas fa-phone"></i> Phone Number</label>
                            <input type="tel" class="form-control" name="phone" value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>" placeholder="+63 XXX XXX XXXX">
                        </div>
                    </div>

                    <div class="form-group">
                        <label><i class="fas fa-tag"></i> Subject *</label>
                        <select class="form-control" name="subject" required>
                            <option value="" disabled selected>Select a subject</option>
                            <option value="General Inquiry">General Inquiry</option>
                            <option value="Booking / Reservation">Booking / Reservation</option>
                            <option value="Event / Private Party">Event / Private Party</option>
                            <option value="Feedback / Suggestion">Feedback / Suggestion</option>
                            <option value="Concern / Issue">Concern / Issue</option>
                            <option value="Other">Other</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label><i class="fas fa-calendar"></i> Preferred Date (Optional)</label>
                        <input type="date" class="form-control" name="preferred_date" min="<?php echo date('Y-m-d'); ?>">
                    </div>

                    <div class="form-group">
                        <label><i class="fas fa-users"></i> Number of Guests (Optional)</label>
                        <select class="form-control" name="guests">
                            <option value="" selected>Select number of guests</option>
                            <option value="1-2">1-2 guests</option>
                            <option value="3-5">3-5 guests</option>
                            <option value="6-10">6-10 guests</option>
                            <option value="11-20">11-20 guests</option>
                            <option value="21+">21+ guests</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label><i class="fas fa-comment"></i> Message *</label>
                        <textarea class="form-control" name="message" rows="5" placeholder="Tell us how we can help you..." required></textarea>
                    </div>

                    <div class="form-check">
                        <input type="checkbox" id="subscribe" name="subscribe" checked>
                        <label for="subscribe">Subscribe to our newsletter for updates and promotions</label>
                    </div>

                    <button type="submit" class="submit-btn" id="submitBtn">
                        <span>Send Message</span>
                        <i class="fas fa-paper-plane"></i>
                    </button>
                </form>
            </div>
        </div>

        <!-- Map Section -->
        <div class="map-section">
            <h2>Find Us Here</h2>
            <div class="map-container">
                <iframe 
                    src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3925.123456789!2d123.8765432!3d10.3456789!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x0%3A0x0!2zMTDCsDIwJzQ0LjUiTiAxMjPCsDUyJzM2LjgiRQ!5e0!3m2!1sen!2sph!4v1234567890"
                    allowfullscreen="" 
                    loading="lazy"
                    referrerpolicy="no-referrer-when-downgrade">
                </iframe>
            </div>
            <div class="map-directions">
                <a href="https://maps.google.com/?q=Tuburan+360+Cebu" target="_blank" class="direction-btn">
                    <i class="fas fa-map-marker-alt"></i> Open in Google Maps
                </a>
                <a href="https://waze.com/ul?ll=10.3456789,123.8765432&navigate=yes" target="_blank" class="direction-btn">
                    <i class="fab fa-waze"></i> Open in Waze
                </a>
            </div>
        </div>

        <!-- Business Hours -->
        <div class="hours-section">
            <h2>Business Hours</h2>
            <div class="hours-grid">
                <div class="hours-item">
                    <i class="fas fa-utensils"></i>
                    <div class="day">Restaurant</div>
                    <div class="time">9AM - 8PM</div>
                </div>
                <div class="hours-item">
                    <i class="fas fa-coffee"></i>
                    <div class="day">Cafe</div>
                    <div class="time">9AM - 8PM</div>
                </div>
                <div class="hours-item">
                    <i class="fas fa-store"></i>
                    <div class="day">Souvenir Shop</div>
                    <div class="time">9AM - 7PM</div>
                </div>
                <div class="hours-item">
                    <i class="fas fa-campground"></i>
                    <div class="day">Activities</div>
                    <div class="time">9AM - 6PM</div>
                </div>
            </div>
        </div>

        <!-- FAQ Section -->
        <div class="faq-section">
            <h2>Frequently Asked Questions</h2>
            <p class="subtitle">Quick answers to common questions</p>
            
            <div class="faq-grid">
                <?php foreach ($faqs as $faq): ?>
                <div class="faq-item">
                    <div class="faq-question">
                        <i class="fas fa-question"></i>
                        <h3><?php echo $faq['question']; ?></h3>
                    </div>
                    <p><?php echo $faq['answer']; ?></p>
                </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- CTA Section -->
        <div class="cta-section">
            <h2>Ready to Experience Paradise?</h2>
            <p>Book your stay now and enjoy the best mountain views in Tuburan</p>
            <div class="cta-buttons">
                <a href="rooms.php" class="cta-primary"><i class="fas fa-calendar-check"></i> Book Now</a>
                <a href="dashboard-gallery.php" class="cta-secondary"><i class="fas fa-images"></i> View Gallery</a>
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

        // Form submission handling - Allow form to submit to PHP
        document.getElementById('contactForm').addEventListener('submit', async function(e) {
            // Don't prevent default - let the form submit normally
            // Just show confirmation dialog
            const firstName = document.querySelector('input[name="first_name"]').value.trim();
            const email = document.querySelector('input[name="email"]').value.trim();
            const subject = document.querySelector('select[name="subject"]').value;
            const message = document.querySelector('textarea[name="message"]').value.trim();
            
            if (!firstName || !email || !subject || !message) {
                e.preventDefault();
                showToast('Please fill in all required fields', 'error');
                return false;
            }
            
            if (!email.includes('@') || !email.includes('.')) {
                e.preventDefault();
                showToast('Please enter a valid email address', 'error');
                return false;
            }
            
            const confirmed = await showConfirm({
                title: 'Send Message',
                message: 'Are you sure you want to send this message? We\'ll get back to you soon.'
            });
            
            if (!confirmed) {
                e.preventDefault();
                return false;
            }
            
            // Show loading state on button
            const submitBtn = document.getElementById('submitBtn');
            const originalText = submitBtn.innerHTML;
            submitBtn.innerHTML = '<span>Sending...</span> <i class="fas fa-spinner fa-spin"></i>';
            submitBtn.disabled = true;
            
            // Allow form to submit - the page will reload
            // The loading state will be lost on reload, but that's okay
            setTimeout(() => {
                // If form hasn't submitted yet (should have by now), restore button
                if (submitBtn.disabled) {
                    submitBtn.innerHTML = originalText;
                    submitBtn.disabled = false;
                }
            }, 5000);
            
            return true; // Allow form submission
        });

        // Logo error fallback
        const logoImage = document.querySelector('.logo-image');
        if (logoImage) {
            logoImage.addEventListener('error', function() {
                this.style.display = 'none';
            });
        }

        // Set minimum date for date input
        const dateInput = document.querySelector('input[type="date"]');
        if (dateInput) {
            const today = new Date().toISOString().split('T')[0];
            dateInput.min = today;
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

        // Close notification dropdown when clicking outside
        document.addEventListener('click', function(e) {
            const dropdown = document.getElementById('notificationDropdown');
            const bell = document.querySelector('.notification-bell');
            
            if (dropdown && dropdown.classList.contains('active') && 
                !dropdown.contains(e.target) && !bell.contains(e.target)) {
                dropdown.classList.remove('active');
            }
        });
    </script>
</body>
</html>