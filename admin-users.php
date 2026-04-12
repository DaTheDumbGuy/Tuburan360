<?php
// admin-users.php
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

// Handle user actions
$message = '';
$message_type = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    
    // Delete user
    if ($_POST['action'] === 'delete_user') {
        try {
            $pdo->beginTransaction();
            
            $check_stmt = $pdo->prepare("SELECT role, full_name FROM users WHERE id = ?");
            $check_stmt->execute([$_POST['user_id']]);
            $user = $check_stmt->fetch();
            
            if (!$user) {
                throw new Exception("User not found");
            }
            
            if ($user['role'] === 'admin') {
                throw new Exception("Cannot delete admin users");
            }
            
            $user_name = $user['full_name'];
            
            $pdo->prepare("DELETE FROM notifications WHERE user_id = ?")->execute([$_POST['user_id']]);
            $pdo->prepare("DELETE FROM reservations WHERE user_id = ?")->execute([$_POST['user_id']]);
            $pdo->prepare("DELETE FROM users WHERE id = ?")->execute([$_POST['user_id']]);
            
            $pdo->commit();
            
            $_SESSION['message'] = "User '" . htmlspecialchars($user_name) . "' has been deleted successfully!";
            $_SESSION['message_type'] = "success";
            
        } catch(Exception $e) {
            $pdo->rollBack();
            $_SESSION['message'] = "Error deleting user: " . $e->getMessage();
            $_SESSION['message_type'] = "error";
        }
        
        header('Location: admin-users.php');
        exit();
    }
    
    // Update user role
    if ($_POST['action'] === 'update_role') {
        try {
            $check_stmt = $pdo->prepare("SELECT role, full_name FROM users WHERE id = ?");
            $check_stmt->execute([$_POST['user_id']]);
            $user = $check_stmt->fetch();
            
            if (!$user) {
                throw new Exception("User not found");
            }
            
            if ($user['role'] === 'admin' && $_POST['role'] !== 'admin') {
                throw new Exception("Cannot change admin user role");
            }
            
            $old_role = $user['role'];
            $new_role = $_POST['role'];
            $user_name = $user['full_name'];
            
            $stmt = $pdo->prepare("UPDATE users SET role = ? WHERE id = ?");
            $stmt->execute([$new_role, $_POST['user_id']]);
            
            $_SESSION['message'] = "User '" . htmlspecialchars($user_name) . "' role changed from " . ucfirst($old_role) . " to " . ucfirst($new_role) . "!";
            $_SESSION['message_type'] = "success";
            
        } catch(Exception $e) {
            $_SESSION['message'] = "Error updating user role: " . $e->getMessage();
            $_SESSION['message_type'] = "error";
        }
        
        header('Location: admin-users.php');
        exit();
    }
    
    // Send notification to user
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
                FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
            )");
            
            $user_stmt = $pdo->prepare("SELECT full_name FROM users WHERE id = ?");
            $user_stmt->execute([$_POST['user_id']]);
            $user = $user_stmt->fetch();
            $user_name = $user ? $user['full_name'] : 'User';
            
            $stmt = $pdo->prepare("
                INSERT INTO notifications (user_id, type, subject, message, sent_via, sent_at) 
                VALUES (?, ?, ?, ?, ?, NOW())
            ");
            
            $sent_via = isset($_POST['send_email']) && isset($_POST['send_sms']) ? 'both' : 
                       (isset($_POST['send_email']) ? 'email' : 
                       (isset($_POST['send_sms']) ? 'sms' : 'email'));
            
            $stmt->execute([
                $_POST['user_id'],
                'admin_message',
                $_POST['subject'],
                $_POST['message'],
                $sent_via
            ]);
            
            $_SESSION['message'] = "Notification sent to " . htmlspecialchars($user_name) . " successfully!";
            $_SESSION['message_type'] = "success";
            
        } catch(Exception $e) {
            $_SESSION['message'] = "Error sending notification: " . $e->getMessage();
            $_SESSION['message_type'] = "error";
        }
        
        header('Location: admin-users.php');
        exit();
    }
}

// Get all users with their statistics
$users = $pdo->query("
    SELECT u.*, 
           (SELECT COUNT(*) FROM reservations WHERE user_id = u.id) as total_bookings,
           (SELECT COUNT(*) FROM reservations WHERE user_id = u.id AND status IN ('confirmed', 'pending')) as active_bookings,
           (SELECT COUNT(*) FROM reservations WHERE user_id = u.id AND status = 'complete') as completed_bookings,
           (SELECT SUM(total_amount) FROM reservations WHERE user_id = u.id AND status = 'complete') as total_spent,
           (SELECT MAX(created_at) FROM reservations WHERE user_id = u.id) as last_booking
    FROM users u
    ORDER BY 
        CASE u.role 
            WHEN 'admin' THEN 1 
            ELSE 2 
        END,
        u.created_at DESC
")->fetchAll();

// Get statistics
$total_users = count($users);
$admin_count = count(array_filter($users, fn($u) => $u['role'] == 'admin'));
$regular_users = $total_users - $admin_count;
$active_today = count(array_filter($users, function($u) {
    return $u['last_login'] && date('Y-m-d', strtotime($u['last_login'])) == date('Y-m-d');
}));

// Get session messages
if (isset($_SESSION['message'])) {
    $message = $_SESSION['message'];
    $message_type = $_SESSION['message_type'];
    unset($_SESSION['message']);
    unset($_SESSION['message_type']);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin · User Management</title>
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

        .main-content {
            flex: 1;
            margin-left: var(--sidebar-width);
            padding: 2rem;
            transition: all 0.3s ease;
        }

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
            flex-wrap: wrap;
            gap: 1rem;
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

        .alert {
            padding: 1rem 1.5rem;
            border-radius: 12px;
            margin-bottom: 2rem;
            display: flex;
            align-items: center;
            gap: 12px;
            border-left: 4px solid;
            background: white;
            border: 1px solid var(--brown-200);
            animation: slideIn 0.3s ease;
        }

        .alert-success {
            border-left-color: var(--success);
            background: #f0fdf4;
        }

        .alert-error {
            border-left-color: var(--danger);
            background: #fef2f2;
        }

        .alert i {
            font-size: 1.2rem;
        }

        @keyframes slideIn {
            from {
                transform: translateY(-20px);
                opacity: 0;
            }
            to {
                transform: translateY(0);
                opacity: 1;
            }
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .stat-card {
            background: white;
            padding: 1.5rem;
            border-radius: 16px;
            border: 1px solid var(--brown-200);
            display: flex;
            align-items: center;
            gap: 1rem;
            transition: all 0.3s;
        }

        .stat-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(139, 107, 77, 0.1);
        }

        .stat-icon {
            width: 50px;
            height: 50px;
            background: var(--brown-100);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .stat-icon i {
            font-size: 1.8rem;
            color: var(--brown-600);
        }

        .stat-info h3 {
            color: var(--brown-500);
            font-size: 0.85rem;
            margin-bottom: 0.2rem;
            text-transform: uppercase;
        }

        .stat-info .number {
            font-size: 1.8rem;
            font-weight: 700;
            color: var(--brown-800);
        }

        .filter-bar {
            background: white;
            padding: 1rem 1.5rem;
            border-radius: 16px;
            margin-bottom: 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 1rem;
            border: 1px solid var(--brown-200);
        }

        .filter-group {
            display: flex;
            align-items: center;
            gap: 1rem;
            flex-wrap: wrap;
        }

        .filter-group label {
            color: var(--brown-600);
            font-weight: 500;
            font-size: 0.9rem;
        }

        .filter-select {
            padding: 0.5rem 1rem;
            border: 1px solid var(--brown-200);
            border-radius: 8px;
            font-size: 0.9rem;
            background: white;
            color: var(--brown-800);
        }

        .search-box {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .search-box i {
            color: var(--brown-400);
        }

        .search-box input {
            padding: 0.5rem 1rem;
            border: 1px solid var(--brown-200);
            border-radius: 8px;
            width: 250px;
            font-size: 0.9rem;
        }

        .search-box input:focus {
            outline: none;
            border-color: var(--brown-400);
        }

        /* Users Table - Responsive without horizontal scroll */
        .table-container {
            background: white;
            border-radius: 16px;
            border: 1px solid var(--brown-200);
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th {
            text-align: left;
            padding: 1rem;
            background: var(--brown-50);
            color: var(--brown-700);
            font-weight: 600;
            font-size: 0.85rem;
            border-bottom: 1px solid var(--brown-200);
            white-space: nowrap;
        }

        td {
            padding: 1rem;
            border-bottom: 1px solid var(--brown-200);
            color: var(--brown-600);
            font-size: 0.9rem;
            vertical-align: middle;
        }

        tr:hover td {
            background: var(--brown-50);
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 0.8rem;
        }

        .user-avatar {
            width: 40px;
            height: 40px;
            background: var(--brown-100);
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--brown-700);
            font-weight: 600;
            font-size: 1rem;
            flex-shrink: 0;
        }

        .user-name {
            font-weight: 600;
            color: var(--brown-800);
            font-size: 0.9rem;
        }

        .user-email {
            font-size: 0.75rem;
            color: var(--brown-500);
            word-break: break-word;
        }

        .role-badge, .status-badge {
            padding: 0.25rem 0.8rem;
            border-radius: 40px;
            font-size: 0.75rem;
            font-weight: 500;
            display: inline-block;
            white-space: nowrap;
        }

        .role-admin {
            background: var(--brown-200);
            color: var(--brown-800);
        }

        .role-user {
            background: var(--brown-100);
            color: var(--brown-700);
        }

        .status-online {
            background: #d4edda;
            color: #155724;
        }

        .status-offline {
            background: var(--gray-200);
            color: var(--gray-600);
        }

        .action-buttons {
            display: flex;
            gap: 0.5rem;
            flex-wrap: wrap;
        }

        .action-btn {
            padding: 0.4rem 0.8rem;
            border: none;
            border-radius: 6px;
            font-size: 0.75rem;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 0.3rem;
        }

        .action-btn.view {
            background: var(--brown-100);
            color: var(--brown-800);
            border: 1px solid var(--brown-200);
        }

        .action-btn.view:hover {
            background: var(--brown-200);
        }

        .action-btn.notify {
            background: var(--info);
            color: white;
        }

        .action-btn.notify:hover {
            background: #2563eb;
        }

        .action-btn.delete {
            background: white;
            color: var(--danger);
            border: 1px solid var(--brown-200);
        }

        .action-btn.delete:hover {
            background: #fee2e2;
            border-color: var(--danger);
        }

        .role-select {
            padding: 0.3rem 0.5rem;
            border: 1px solid var(--brown-200);
            border-radius: 6px;
            font-size: 0.75rem;
            background: white;
            cursor: pointer;
        }

        /* Modal */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            z-index: 2000;
            justify-content: center;
            align-items: center;
            padding: 2rem;
        }

        .modal-content {
            background: white;
            max-width: 500px;
            width: 100%;
            padding: 2rem;
            border-radius: 24px;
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

        .form-control {
            width: 100%;
            padding: 0.8rem;
            border: 1px solid var(--brown-200);
            border-radius: 8px;
            font-size: 0.95rem;
        }

        .form-control:disabled {
            background: var(--brown-50);
        }

        textarea.form-control {
            min-height: 100px;
            resize: vertical;
        }

        .checkbox-group {
            display: flex;
            gap: 1.5rem;
            flex-wrap: wrap;
        }

        .checkbox-group label {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-weight: 400;
            cursor: pointer;
        }

        .user-detail-row {
            display: flex;
            margin-bottom: 1rem;
            padding: 0.5rem 0;
            border-bottom: 1px dashed var(--brown-200);
        }

        .user-detail-label {
            width: 120px;
            font-weight: 600;
            color: var(--brown-600);
            font-size: 0.9rem;
        }

        .user-detail-value {
            flex: 1;
            color: var(--brown-800);
            word-break: break-word;
        }

        .stats-mini-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 1rem;
            margin: 1.5rem 0;
        }

        .stat-mini-item {
            text-align: center;
            padding: 1rem;
            background: var(--brown-50);
            border-radius: 8px;
        }

        .stat-mini-value {
            font-size: 1.3rem;
            font-weight: 700;
            color: var(--brown-800);
        }

        .stat-mini-label {
            font-size: 0.75rem;
            color: var(--brown-500);
        }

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
            cursor: pointer;
        }

        /* Responsive */
        @media (max-width: 1200px) {
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            
            .filter-bar {
                flex-direction: column;
                align-items: stretch;
            }
            
            .filter-group {
                justify-content: space-between;
            }
            
            .filter-select {
                flex: 1;
            }
            
            .search-box input {
                width: 100%;
            }
        }

        @media (max-width: 1024px) {
            .sidebar {
                transform: translateX(-100%);
            }
            .sidebar.show {
                transform: translateX(0);
            }
            .main-content {
                margin-left: 0;
                padding: 1.5rem;
                padding-top: 5rem;
            }
            .menu-toggle {
                display: block;
            }
        }

        @media (max-width: 768px) {
            .main-content {
                padding: 1rem;
                padding-top: 5rem;
            }
            
            .top-bar {
                flex-direction: column;
                align-items: flex-start;
            }
            
            .top-bar-actions {
                width: 100%;
                justify-content: space-between;
            }
            
            .date-display {
                width: 100%;
                justify-content: center;
            }
            
            .stats-grid {
                grid-template-columns: 1fr;
                gap: 1rem;
            }
            
            .stat-card {
                padding: 1rem;
            }
            
            .stat-icon {
                width: 40px;
                height: 40px;
            }
            
            .stat-icon i {
                font-size: 1.4rem;
            }
            
            .stat-info .number {
                font-size: 1.4rem;
            }
            
            .stats-mini-grid {
                grid-template-columns: 1fr;
            }
            
            .user-detail-row {
                flex-direction: column;
                gap: 0.3rem;
            }
            
            .user-detail-label {
                width: 100%;
            }
            
            .modal-content {
                padding: 1.5rem;
                margin: 1rem;
            }
            
            .action-buttons {
                flex-direction: column;
            }
            
            .action-btn {
                width: 100%;
                justify-content: center;
            }
            
            .role-select {
                width: 100%;
            }
        }

        @media (max-width: 480px) {
            .table-container {
                overflow-x: auto;
            }
            
            table {
                min-width: 700px;
            }
        }
    </style>
</head>
<body>
    <button class="menu-toggle" id="menuToggle" onclick="toggleSidebar()">
        <i class="fas fa-bars"></i>
    </button>

    <div class="sidebar" id="sidebar">
        <div class="sidebar-header">
            <div class="sidebar-logo">
                <img src="img/logo.png" alt="Tuburan 360 Logo" onerror="this.style.display='none'; this.parentElement.innerHTML='<i class=\'fas fa-mountain\' style=\'font-size: 2rem; color: var(--brown-600);\'></i>';">
            </div>
            <h2>TUBURAN 360 <span>Admin Panel</span></h2>
        </div>

        <ul class="nav-menu">
            <li class="nav-item"><a href="admin-dashboard.php" class="nav-link"><i class="fas fa-home"></i><span>Dashboard</span></a></li>
            <li class="nav-item"><a href="admin-bookings.php" class="nav-link"><i class="fas fa-calendar-check"></i><span>Bookings</span></a></li>
            <li class="nav-item"><a href="admin-rooms.php" class="nav-link"><i class="fas fa-bed"></i><span>Rooms</span></a></li>
            <li class="nav-item"><a href="admin-room-gallery.php" class="nav-link"><i class="fas fa-images"></i><span>Room Gallery</span></a></li>
            <li class="nav-item"><a href="admin-users.php" class="nav-link active"><i class="fas fa-users"></i><span>Users</span><span class="badge"><?php echo $total_users; ?></span></a></li>
            <div class="nav-divider"></div>
            <li class="nav-item"><a href="logout.php" class="nav-link" style="color: var(--danger);"><i class="fas fa-sign-out-alt" style="color: var(--danger);"></i><span>Logout</span></a></li>
        </ul>
    </div>

    <div class="main-content">
        <div class="top-bar">
            <div class="page-title">
                <h1><i class="fas fa-users"></i> User Management</h1>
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

        <div class="stats-grid">
            <div class="stat-card"><div class="stat-icon"><i class="fas fa-users"></i></div><div class="stat-info"><h3>Total Users</h3><div class="number"><?php echo $total_users; ?></div></div></div>
            <div class="stat-card"><div class="stat-icon"><i class="fas fa-user-shield"></i></div><div class="stat-info"><h3>Admins</h3><div class="number"><?php echo $admin_count; ?></div></div></div>
            <div class="stat-card"><div class="stat-icon"><i class="fas fa-user"></i></div><div class="stat-info"><h3>Regular</h3><div class="number"><?php echo $regular_users; ?></div></div></div>
            <div class="stat-card"><div class="stat-icon"><i class="fas fa-signal"></i></div><div class="stat-info"><h3>Active Today</h3><div class="number"><?php echo $active_today; ?></div></div></div>
        </div>

        <div class="filter-bar">
            <div class="filter-group">
                <label>Filter:</label>
                <select id="roleFilter" class="filter-select" onchange="filterUsers()">
                    <option value="all">All Roles</option>
                    <option value="admin">Admins</option>
                    <option value="user">Regular</option>
                </select>
                <select id="statusFilter" class="filter-select" onchange="filterUsers()">
                    <option value="all">All Status</option>
                    <option value="online">Online</option>
                    <option value="offline">Offline</option>
                </select>
            </div>
            <div class="search-box">
                <i class="fas fa-search"></i>
                <input type="text" id="searchInput" placeholder="Search users..." onkeyup="filterUsers()">
            </div>
        </div>

        <div class="table-container">
            <table id="usersTable">
                <thead>
                    <tr>
                        <th>User</th>
                        <th>Phone</th>
                        <th>Role</th>
                        <th>Status</th>
                        <th>Joined</th>
                        <th>Last Login</th>
                        <th>Bookings</th>
                        <th>Spent</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $user): 
                        $is_online = $user['last_login'] && date('Y-m-d', strtotime($user['last_login'])) == date('Y-m-d');
                        $avatar_letter = strtoupper(substr($user['full_name'], 0, 1));
                    ?>
                    <tr data-role="<?php echo $user['role']; ?>"
                        data-status="<?php echo $is_online ? 'online' : 'offline'; ?>"
                        data-search="<?php echo strtolower($user['full_name'] . ' ' . $user['email']); ?>">
                        <td>
                            <div class="user-info">
                                <div class="user-avatar"><?php echo $avatar_letter; ?></div>
                                <div>
                                    <div class="user-name"><?php echo htmlspecialchars($user['full_name']); ?></div>
                                    <div class="user-email"><?php echo $user['email']; ?></div>
                                </div>
                            </div>
                        </td>
                        <td><?php echo $user['phone'] ?: 'N/A'; ?></td>
                        <td><span class="role-badge role-<?php echo $user['role']; ?>"><?php echo ucfirst($user['role']); ?></span></td>
                        <td><span class="status-badge status-<?php echo $is_online ? 'online' : 'offline'; ?>"><?php echo $is_online ? 'Online' : 'Offline'; ?></span></td>
                        <td><?php echo date('M d, Y', strtotime($user['created_at'])); ?></td>
                        <td><?php echo $user['last_login'] ? date('M d, g:i A', strtotime($user['last_login'])) : 'Never'; ?></td>
                        <td><?php echo $user['total_bookings']; ?></td>
                        <td><?php echo $user['total_spent'] ? '₱'.number_format($user['total_spent'], 0) : '₱0'; ?></td>
                        <td>
                            <div class="action-buttons">
                                <?php if ($user['role'] !== 'admin'): ?>
                                    <select class="role-select" onchange="updateUserRole(<?php echo $user['id']; ?>, this.value, '<?php echo htmlspecialchars($user['full_name']); ?>')">
                                        <option value="user" <?php echo $user['role'] == 'user' ? 'selected' : ''; ?>>User</option>
                                        <option value="admin" <?php echo $user['role'] == 'admin' ? 'selected' : ''; ?>>Admin</option>
                                    </select>
                                <?php else: ?>
                                    <span class="role-badge role-admin">Admin</span>
                                <?php endif; ?>
                                
                                <button class="action-btn view" onclick="viewUser(<?php echo $user['id']; ?>)" title="View Details"><i class="fas fa-eye"></i></button>
                                <button class="action-btn notify" onclick="openNotificationModal(<?php echo $user['id']; ?>, '<?php echo htmlspecialchars($user['full_name']); ?>')" title="Send Notification"><i class="fas fa-bell"></i></button>
                                
                                <?php if ($user['role'] !== 'admin'): ?>
                                    <button class="action-btn delete" onclick="deleteUser(<?php echo $user['id']; ?>, '<?php echo htmlspecialchars($user['full_name']); ?>')" title="Delete User"><i class="fas fa-trash"></i></button>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- View User Modal -->
    <div id="viewUserModal" class="modal" onclick="if(event.target===this) closeModal('viewUserModal')">
        <div class="modal-content">
            <div class="modal-header">
                <h2><i class="fas fa-user-circle"></i> User Details</h2>
                <span class="close-modal" onclick="closeModal('viewUserModal')">&times;</span>
            </div>
            <div id="userDetailsContent"></div>
        </div>
    </div>

    <!-- Notification Modal -->
    <div id="notificationModal" class="modal" onclick="if(event.target===this) closeModal('notificationModal')">
        <div class="modal-content">
            <div class="modal-header">
                <h2><i class="fas fa-bell"></i> Send Notification</h2>
                <span class="close-modal" onclick="closeModal('notificationModal')">&times;</span>
            </div>
            <form method="POST" action="admin-users.php">
                <input type="hidden" name="action" value="send_notification">
                <input type="hidden" name="user_id" id="notify_user_id">
                <div class="form-group">
                    <label><i class="fas fa-user"></i> User</label>
                    <input type="text" id="notify_user_name" class="form-control" readonly disabled>
                </div>
                <div class="form-group">
                    <label><i class="fas fa-heading"></i> Subject</label>
                    <input type="text" name="subject" class="form-control" required>
                </div>
                <div class="form-group">
                    <label><i class="fas fa-comment"></i> Message</label>
                    <textarea name="message" class="form-control" rows="5" required></textarea>
                </div>
                <div class="form-group">
                    <label><i class="fas fa-paper-plane"></i> Send via</label>
                    <div class="checkbox-group">
                        <label><input type="checkbox" name="send_email" value="1" checked> Email</label>
                        <label><input type="checkbox" name="send_sms" value="1"> SMS</label>
                    </div>
                </div>
                <button type="submit" class="btn btn-primary" style="width: 100%; padding: 1rem;"><i class="fas fa-paper-plane"></i> Send Notification</button>
            </form>
        </div>
    </div>

    <form id="deleteUserForm" method="POST" style="display: none;"><input type="hidden" name="action" value="delete_user"><input type="hidden" name="user_id" id="delete_user_id"></form>
    <form id="updateRoleForm" method="POST" style="display: none;"><input type="hidden" name="action" value="update_role"><input type="hidden" name="user_id" id="role_user_id"><input type="hidden" name="role" id="role_value"></form>

    <script>
        const users = <?php echo json_encode($users); ?>;

        function toggleSidebar() {
            document.getElementById('sidebar').classList.toggle('show');
        }

        function openModal(modalId) {
            document.getElementById(modalId).style.display = 'flex';
            document.body.style.overflow = 'hidden';
        }

        function closeModal(modalId) {
            document.getElementById(modalId).style.display = 'none';
            document.body.style.overflow = 'auto';
        }

        function filterUsers() {
            const roleFilter = document.getElementById('roleFilter').value;
            const statusFilter = document.getElementById('statusFilter').value;
            const searchTerm = document.getElementById('searchInput').value.toLowerCase();
            const rows = document.querySelectorAll('#usersTable tbody tr');
            
            rows.forEach(row => {
                const rowRole = row.dataset.role;
                const rowStatus = row.dataset.status;
                const rowSearch = row.dataset.search;
                const roleMatch = roleFilter === 'all' || rowRole === roleFilter;
                const statusMatch = statusFilter === 'all' || rowStatus === statusFilter;
                const searchMatch = searchTerm === '' || (rowSearch && rowSearch.includes(searchTerm));
                row.style.display = (roleMatch && statusMatch && searchMatch) ? '' : 'none';
            });
        }

        function viewUser(userId) {
            const user = users.find(u => u.id == userId);
            if (!user) return;

            const isOnline = user.last_login && new Date(user.last_login).toDateString() === new Date().toDateString();
            
            const html = `
                <div style="text-align: center; margin-bottom: 2rem;">
                    <div style="width: 80px; height: 80px; background: var(--brown-100); border-radius: 20px; display: flex; align-items: center; justify-content: center; margin: 0 auto 1rem;">
                        <span style="font-size: 2rem; color: var(--brown-700);">${user.full_name.charAt(0).toUpperCase()}</span>
                    </div>
                    <h3 style="color: var(--brown-800); margin-bottom: 0.3rem;">${user.full_name}</h3>
                    <p style="color: var(--brown-500);">${user.email}</p>
                </div>
                <div class="user-detail-row"><span class="user-detail-label">Phone:</span><span class="user-detail-value">${user.phone || 'N/A'}</span></div>
                <div class="user-detail-row"><span class="user-detail-label">Role:</span><span class="user-detail-value"><span class="role-badge role-${user.role}">${user.role.charAt(0).toUpperCase() + user.role.slice(1)}</span></span></div>
                <div class="user-detail-row"><span class="user-detail-label">Status:</span><span class="user-detail-value"><span class="status-badge status-${isOnline ? 'online' : 'offline'}">${isOnline ? 'Online Today' : 'Offline'}</span></span></div>
                <div class="user-detail-row"><span class="user-detail-label">Member Since:</span><span class="user-detail-value">${new Date(user.created_at).toLocaleDateString('en-US', { year: 'numeric', month: 'long', day: 'numeric' })}</span></div>
                <div class="user-detail-row"><span class="user-detail-label">Last Login:</span><span class="user-detail-value">${user.last_login ? new Date(user.last_login).toLocaleString() : 'Never'}</span></div>
                <div class="stats-mini-grid">
                    <div class="stat-mini-item"><div class="stat-mini-value">${user.total_bookings || 0}</div><div class="stat-mini-label">Total</div></div>
                    <div class="stat-mini-item"><div class="stat-mini-value">${user.active_bookings || 0}</div><div class="stat-mini-label">Active</div></div>
                    <div class="stat-mini-item"><div class="stat-mini-value">${user.completed_bookings || 0}</div><div class="stat-mini-label">Completed</div></div>
                </div>
                <div class="user-detail-row"><span class="user-detail-label">Total Spent:</span><span class="user-detail-value"><strong>₱${user.total_spent ? user.total_spent.toLocaleString() : '0'}</strong></span></div>
                ${user.last_booking ? `<div class="user-detail-row"><span class="user-detail-label">Last Booking:</span><span class="user-detail-value">${new Date(user.last_booking).toLocaleDateString()}</span></div>` : ''}
            `;

            document.getElementById('userDetailsContent').innerHTML = html;
            openModal('viewUserModal');
        }

        function openNotificationModal(userId, userName) {
            document.getElementById('notify_user_id').value = userId;
            document.getElementById('notify_user_name').value = userName;
            document.querySelector('#notificationModal input[name="subject"]').value = 'Message from Tuburan 360';
            document.querySelector('#notificationModal textarea[name="message"]').value = `Dear ${userName},\n\nThank you for being a valued customer of Tuburan 360.\n\nBest regards,\nTuburan 360 Management`;
            openModal('notificationModal');
        }

        function updateUserRole(userId, newRole, userName) {
            const roleText = newRole === 'admin' ? 'Admin' : 'Regular User';
            if (confirm(`Change ${userName}'s role to ${roleText}?`)) {
                document.getElementById('role_user_id').value = userId;
                document.getElementById('role_value').value = newRole;
                document.getElementById('updateRoleForm').submit();
            }
        }

        function deleteUser(userId, userName) {
            if (confirm(`⚠️ Delete user "${userName}"?\n\nThis will permanently delete:\n- All user data\n- All booking records\n- All notifications\n\nThis action cannot be undone!`)) {
                document.getElementById('delete_user_id').value = userId;
                document.getElementById('deleteUserForm').submit();
            }
        }

        // Auto-dismiss alerts after 5 seconds
        const alerts = document.querySelectorAll('.alert');
        alerts.forEach(alert => {
            setTimeout(() => {
                alert.style.animation = 'slideIn 0.3s reverse';
                setTimeout(() => alert.remove(), 300);
            }, 5000);
        });

        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closeModal('viewUserModal');
                closeModal('notificationModal');
            }
        });

        document.addEventListener('click', function(event) {
            const sidebar = document.getElementById('sidebar');
            const menuToggle = document.getElementById('menuToggle');
            if (window.innerWidth <= 1024 && sidebar.classList.contains('show')) {
                if (!sidebar.contains(event.target) && !menuToggle.contains(event.target)) {
                    sidebar.classList.remove('show');
                }
            }
        });
    </script>
</body>
</html>