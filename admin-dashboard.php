<?php
// admin-dashboard.php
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

// Handle status updates
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'update_booking_status') {
        try {
            $stmt = $pdo->prepare("UPDATE reservations SET status = ? WHERE id = ?");
            $stmt->execute([$_POST['status'], $_POST['booking_id']]);
            
            $_SESSION['message'] = "Booking status updated to " . ucfirst($_POST['status']) . " successfully!";
            $_SESSION['message_type'] = "success";
        } catch(PDOException $e) {
            $_SESSION['message'] = "Error updating booking: " . $e->getMessage();
            $_SESSION['message_type'] = "error";
        }
        header('Location: admin-dashboard.php');
        exit();
    }
    
    if ($_POST['action'] === 'delete_user') {
        try {
            $stmt = $pdo->prepare("DELETE FROM reservations WHERE user_id = ?");
            $stmt->execute([$_POST['user_id']]);
            
            $stmt = $pdo->prepare("DELETE FROM users WHERE id = ? AND role != 'admin'");
            $stmt->execute([$_POST['user_id']]);
            
            $_SESSION['message'] = "User deleted successfully!";
            $_SESSION['message_type'] = "success";
        } catch(PDOException $e) {
            $_SESSION['message'] = "Error deleting user: " . $e->getMessage();
            $_SESSION['message_type'] = "error";
        }
        header('Location: admin-dashboard.php');
        exit();
    }
}

// Initialize stats with default values
$stats = [
    'total_users' => 0,
    'total_bookings' => 0,
    'pending_bookings' => 0,
    'confirmed_bookings' => 0,
    'completed_bookings' => 0,
    'cancelled_bookings' => 0,
    'today_bookings' => 0,
    'new_users_month' => 0,
    'total_revenue' => 0
];

// Get statistics
try {
    // Get actual user count (excluding admin users)
    $stmt = $pdo->query("SELECT COUNT(*) FROM users WHERE role != 'admin' OR role IS NULL");
    $stats['total_users'] = $stmt->fetchColumn();
} catch(PDOException $e) {
    // Fallback to count all users if role column doesn't exist or query fails
    try {
        $stmt = $pdo->query("SELECT COUNT(*) FROM users");
        $stats['total_users'] = $stmt->fetchColumn();
    } catch(PDOException $e2) {
        $stats['total_users'] = 0;
    }
}

try {
    $stmt = $pdo->query("SELECT COUNT(*) FROM reservations");
    $stats['total_bookings'] = $stmt->fetchColumn();
} catch(PDOException $e) {}

try {
    $stmt = $pdo->query("SELECT COUNT(*) FROM reservations WHERE status = 'pending'");
    $stats['pending_bookings'] = $stmt->fetchColumn();
} catch(PDOException $e) {}

try {
    $stmt = $pdo->query("SELECT COUNT(*) FROM reservations WHERE status = 'confirmed'");
    $stats['confirmed_bookings'] = $stmt->fetchColumn();
} catch(PDOException $e) {}

try {
    $stmt = $pdo->query("SELECT COUNT(*) FROM reservations WHERE status = 'complete'");
    $stats['completed_bookings'] = $stmt->fetchColumn();
} catch(PDOException $e) {}

try {
    $stmt = $pdo->query("SELECT COUNT(*) FROM reservations WHERE status = 'cancelled'");
    $stats['cancelled_bookings'] = $stmt->fetchColumn();
} catch(PDOException $e) {}

try {
    $stmt = $pdo->query("SELECT COUNT(*) FROM reservations WHERE DATE(created_at) = CURDATE()");
    $stats['today_bookings'] = $stmt->fetchColumn();
} catch(PDOException $e) {}

try {
    // Get new users this month (excluding admins)
    $stmt = $pdo->query("SELECT COUNT(*) FROM users WHERE MONTH(created_at) = MONTH(CURDATE()) AND YEAR(created_at) = YEAR(CURDATE()) AND (role != 'admin' OR role IS NULL)");
    $stats['new_users_month'] = $stmt->fetchColumn();
} catch(PDOException $e) {
    // Fallback to count all new users
    try {
        $stmt = $pdo->query("SELECT COUNT(*) FROM users WHERE MONTH(created_at) = MONTH(CURDATE()) AND YEAR(created_at) = YEAR(CURDATE())");
        $stats['new_users_month'] = $stmt->fetchColumn();
    } catch(PDOException $e2) {
        $stats['new_users_month'] = 0;
    }
}

try {
    $stmt = $pdo->query("SELECT COALESCE(SUM(total_amount), 0) FROM reservations WHERE status = 'complete'");
    $stats['total_revenue'] = $stmt->fetchColumn();
} catch(PDOException $e) {}

// Get all users (excluding admins)
$users = [];
try {
    $users = $pdo->query("SELECT id, full_name, email, phone, role, created_at, last_login FROM users WHERE role != 'admin' OR role IS NULL ORDER BY created_at DESC")->fetchAll();
} catch(PDOException $e) {
    // Fallback to get all users
    try {
        $users = $pdo->query("SELECT id, full_name, email, phone, role, created_at, last_login FROM users ORDER BY created_at DESC")->fetchAll();
    } catch(PDOException $e2) {
        $users = [];
    }
}

// Get recent logins
$recent_logins = [];
try {
    $recent_logins = $pdo->query("
        SELECT full_name, email, last_login 
        FROM users 
        WHERE last_login IS NOT NULL 
        ORDER BY last_login DESC 
        LIMIT 10
    ")->fetchAll();
} catch(PDOException $e) {}

// Get recent bookings for dashboard
$recent_bookings = [];
try {
    $bookings_query = $pdo->query("
        SELECT r.*, 
               u.full_name, u.email,
               rm.room_name,
               DATEDIFF(r.check_out_date, r.check_in_date) as nights
        FROM reservations r
        JOIN users u ON r.user_id = u.id
        JOIN rooms rm ON r.room_id = rm.id
        ORDER BY r.created_at DESC
        LIMIT 10
    ");
    $recent_bookings = $bookings_query->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {}

// Get pending users count for badge
$pending_users = 0;
try {
    // Check if status column exists
    $columns = $pdo->query("SHOW COLUMNS FROM users LIKE 'status'");
    if ($columns->rowCount() > 0) {
        $pending_users_stmt = $pdo->query("SELECT COUNT(*) FROM users WHERE status = 'pending' AND (role != 'admin' OR role IS NULL)");
        $pending_users = $pending_users_stmt->fetchColumn();
    }
} catch(PDOException $e) {
    $pending_users = 0;
}

// Also check for email_verified column
try {
    $columns = $pdo->query("SHOW COLUMNS FROM users LIKE 'email_verified'");
    if ($columns->rowCount() > 0) {
        $unverified_stmt = $pdo->query("SELECT COUNT(*) FROM users WHERE email_verified = 0 AND (role != 'admin' OR role IS NULL)");
        $unverified_users = $unverified_stmt->fetchColumn();
        $pending_users = max($pending_users, $unverified_users);
    }
} catch(PDOException $e) {
    // Column doesn't exist, ignore
}

// Get session message
$message = '';
$message_type = '';
if (isset($_SESSION['message'])) {
    $message = $_SESSION['message'];
    $message_type = $_SESSION['message_type'];
    unset($_SESSION['message']);
    unset($_SESSION['message_type']);
}

// Check if this is a fresh login (for welcome notification)
$show_welcome_notification = false;
if (isset($_SESSION['just_logged_in']) && $_SESSION['just_logged_in'] === true) {
    $show_welcome_notification = true;
    unset($_SESSION['just_logged_in']);
}

// Get admin name for welcome message
$admin_name = $_SESSION['full_name'] ?? 'Admin';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin · Dashboard</title>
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
            --gray-600: #4b5563;
            --danger: #ef4444;
            --danger-dark: #dc2626;
            --success: #10b981;
            --warning: #f59e0b;
            --info: #3b82f6;
            --orange: #f97316;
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

        .page-title .subtitle {
            font-size: 0.85rem;
            color: var(--brown-500);
            margin-top: 0.2rem;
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

        .logout-btn {
            background: white;
            color: var(--brown-700);
            padding: 0.6rem 1.2rem;
            border-radius: 30px;
            text-decoration: none;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 6px;
            transition: all 0.3s;
            border: 1px solid var(--brown-200);
            font-size: 0.9rem;
        }

        .logout-btn:hover {
            background: #fee2e2;
            color: var(--danger);
            border-color: #fee2e2;
            transform: translateY(-2px);
        }

        /* Stats Grid */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            margin-bottom: 2rem;
        }

        .stat-card {
            background: white;
            padding: 1.5rem;
            border-radius: 16px;
            box-shadow: 0 2px 10px rgba(139, 107, 77, 0.05);
            transition: all 0.3s;
            border: 1px solid var(--brown-200);
            position: relative;
            overflow: hidden;
        }

        .stat-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(139, 107, 77, 0.1);
        }

        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 4px;
            height: 100%;
            background: var(--brown-500);
        }

        .stat-card.users::before { background: var(--brown-500); }
        .stat-card.bookings::before { background: var(--info); }
        .stat-card.revenue::before { background: var(--success); }

        .stat-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 1rem;
        }

        .stat-icon {
            width: 48px;
            height: 48px;
            background: var(--brown-100);
            border-radius: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .stat-icon i {
            font-size: 1.5rem;
            color: var(--brown-600);
        }

        .stat-value {
            font-size: 2rem;
            font-weight: 700;
            color: var(--brown-800);
            line-height: 1.2;
            margin-bottom: 0.3rem;
        }

        .stat-label {
            color: var(--brown-500);
            font-size: 0.85rem;
            font-weight: 500;
        }

        .stat-footer {
            margin-top: 0.8rem;
            padding-top: 0.8rem;
            border-top: 1px solid var(--brown-200);
            color: var(--brown-600);
            font-size: 0.75rem;
        }

        /* Content Cards */
        .content-card {
            background: white;
            border-radius: 16px;
            padding: 1.5rem;
            margin-bottom: 2rem;
            box-shadow: 0 2px 10px rgba(139, 107, 77, 0.05);
            border: 1px solid var(--brown-200);
        }

        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
            flex-wrap: wrap;
            gap: 1rem;
        }

        .card-header h2 {
            font-size: 1.1rem;
            color: var(--brown-800);
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .card-header h2 i {
            color: var(--brown-500);
        }

        .card-header a {
            color: var(--brown-600);
            text-decoration: none;
            font-size: 0.85rem;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .card-header a:hover {
            color: var(--brown-800);
        }

        /* Table Styles */
        .table-responsive {
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th {
            text-align: left;
            padding: 0.8rem;
            background: var(--brown-50);
            color: var(--brown-700);
            font-weight: 600;
            font-size: 0.8rem;
            border-bottom: 1px solid var(--brown-200);
        }

        td {
            padding: 0.8rem;
            border-bottom: 1px solid var(--brown-200);
            color: var(--brown-600);
            font-size: 0.85rem;
        }

        tr:hover td {
            background: var(--brown-50);
        }

        /* Status Badges */
        .status-badge {
            padding: 0.25rem 0.8rem;
            border-radius: 30px;
            font-size: 0.7rem;
            font-weight: 500;
            display: inline-block;
        }

        .status-pending {
            background: #fff3cd;
            color: #856404;
        }

        .status-confirmed {
            background: #d4edda;
            color: #155724;
        }

        .status-complete {
            background: #cce5ff;
            color: #004085;
        }

        .status-cancelled {
            background: #f8d7da;
            color: #721c24;
        }

        .role-badge {
            padding: 0.25rem 0.8rem;
            border-radius: 30px;
            font-size: 0.7rem;
            font-weight: 500;
            display: inline-block;
        }

        .role-admin {
            background: var(--brown-200);
            color: var(--brown-800);
        }

        .role-user {
            background: var(--brown-100);
            color: var(--brown-700);
        }

        /* Action Buttons */
        .action-buttons {
            display: flex;
            gap: 0.3rem;
            flex-wrap: wrap;
        }

        .action-btn {
            padding: 0.3rem 0.6rem;
            border: none;
            border-radius: 6px;
            font-size: 0.7rem;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 0.2rem;
            text-decoration: none;
        }

        .action-btn.confirm {
            background: var(--success);
            color: white;
        }

        .action-btn.complete {
            background: var(--info);
            color: white;
        }

        .action-btn.cancel {
            background: var(--danger);
            color: white;
        }

        .action-btn.view {
            background: var(--brown-200);
            color: var(--brown-700);
        }

        .action-btn.delete {
            background: var(--danger);
            color: white;
        }

        .action-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }

        /* Activity List */
        .activity-list {
            background: white;
        }

        .activity-item {
            padding: 1rem;
            border-bottom: 1px solid var(--brown-200);
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 1rem;
        }

        .activity-item:last-child {
            border-bottom: none;
        }

        .activity-user {
            display: flex;
            align-items: center;
            gap: 1rem;
            min-width: 0;
        }

        .activity-user i {
            color: var(--brown-500);
            font-size: 1.8rem;
            flex-shrink: 0;
        }

        .activity-user strong {
            color: var(--brown-800);
            font-size: 0.9rem;
        }

        .activity-user small {
            color: var(--brown-500);
            font-size: 0.75rem;
        }

        .activity-time {
            color: var(--brown-500);
            font-size: 0.75rem;
            white-space: nowrap;
        }

        /* Info Message */
        .info-message {
            padding: 2rem;
            text-align: center;
            color: var(--brown-500);
        }

        .info-message i {
            font-size: 2.5rem;
            color: var(--brown-400);
            margin-bottom: 0.8rem;
        }

        .info-message h3 {
            font-size: 1rem;
            margin-bottom: 0.3rem;
            color: var(--brown-700);
        }

        .info-message p {
            font-size: 0.85rem;
        }

        /* Alert */
        .alert {
            padding: 1rem 1.2rem;
            border-radius: 12px;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 10px;
            background: white;
            border: 1px solid var(--brown-200);
            font-size: 0.9rem;
            animation: slideIn 0.3s ease;
        }

        .alert-success {
            border-left: 4px solid var(--success);
            background: #f0fdf4;
        }

        .alert-error {
            border-left: 4px solid var(--danger);
            background: #fef2f2;
        }

        /* Welcome Notification Popup */
        .notification-popup {
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 1002;
            min-width: 320px;
            max-width: 400px;
            background: white;
            border-radius: 16px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.15);
            border-left: 4px solid var(--success);
            animation: slideInRight 0.4s ease;
            overflow: hidden;
        }

        .notification-popup.success {
            border-left-color: var(--success);
        }

        .notification-popup.warning {
            border-left-color: var(--warning);
        }

        .notification-popup.info {
            border-left-color: var(--info);
        }

        .notification-header {
            padding: 1rem 1rem 0.5rem 1rem;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .notification-header i {
            font-size: 1.5rem;
        }

        .notification-header.success i { color: var(--success); }
        .notification-header.warning i { color: var(--warning); }
        .notification-header.info i { color: var(--info); }

        .notification-header h3 {
            flex: 1;
            font-size: 1rem;
            font-weight: 600;
            color: var(--brown-800);
        }

        .notification-close {
            cursor: pointer;
            color: var(--brown-400);
            font-size: 1.2rem;
            transition: all 0.3s;
        }

        .notification-close:hover {
            color: var(--danger);
        }

        .notification-body {
            padding: 0 1rem 1rem 1rem;
            color: var(--brown-600);
            font-size: 0.85rem;
            line-height: 1.5;
        }

        .notification-footer {
            padding: 0.75rem 1rem;
            background: var(--brown-50);
            border-top: 1px solid var(--brown-200);
            font-size: 0.75rem;
            color: var(--brown-500);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .notification-footer a {
            color: var(--brown-600);
            text-decoration: none;
        }

        .notification-footer a:hover {
            text-decoration: underline;
        }

        @keyframes slideInRight {
            from {
                transform: translateX(100%);
                opacity: 0;
            }
            to {
                transform: translateX(0);
                opacity: 1;
            }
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

        /* Two Column Layout */
        .two-column {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 2rem;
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
            
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
                gap: 0.8rem;
            }
            
            .two-column {
                grid-template-columns: 1fr;
                gap: 1rem;
            }
            
            .stat-card {
                padding: 1rem;
            }
            
            .stat-value {
                font-size: 1.5rem;
            }
            
            .activity-item {
                flex-direction: column;
                align-items: flex-start;
            }
            
            .activity-time {
                align-self: flex-end;
            }
            
            .action-buttons {
                flex-direction: column;
            }
            
            .action-btn {
                width: 100%;
                justify-content: center;
            }
            
            .notification-popup {
                top: 10px;
                right: 10px;
                left: 10px;
                min-width: auto;
                max-width: none;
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
                <a href="admin-dashboard.php" class="nav-link active">
                    <i class="fas fa-home"></i>
                    <span>Dashboard</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="admin-bookings.php" class="nav-link">
                    <i class="fas fa-calendar-check"></i>
                    <span>Bookings</span>
                    <span class="badge"><?php echo $stats['pending_bookings']; ?></span>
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
                    <?php if ($pending_users > 0): ?>
                        <span class="badge" style="background: var(--orange);"><?php echo $stats['total_users']; ?> (<?php echo $pending_users; ?> pending)</span>
                    <?php else: ?>
                        <span class="badge"><?php echo $stats['total_users']; ?></span>
                    <?php endif; ?>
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
                <h1><i class="fas fa-tachometer-alt"></i> Dashboard Overview</h1>
                <div class="subtitle">Welcome back, <?php echo htmlspecialchars($admin_name); ?>! Here's what's happening with your bookings today.</div>
            </div>
            <div class="top-bar-actions">
                <div class="date-display">
                    <i class="fas fa-calendar-alt"></i>
                    <?php echo date('l, F j, Y'); ?>
                </div>
                <a href="logout.php" class="logout-btn">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </a>
            </div>
        </div>

        <!-- Alert Message -->
        <?php if ($message): ?>
            <div class="alert alert-<?php echo $message_type; ?>">
                <i class="fas <?php echo $message_type == 'success' ? 'fa-check-circle' : 'fa-exclamation-circle'; ?>"></i>
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <!-- Welcome Notification Popup (only on fresh login) -->
        <?php if ($show_welcome_notification): ?>
        <div id="welcomePopup" class="notification-popup success">
            <div class="notification-header success">
                <i class="fas fa-user-check"></i>
                <h3>Welcome back, <?php echo htmlspecialchars($admin_name); ?>!</h3>
                <i class="fas fa-times notification-close" onclick="closeWelcomePopup()"></i>
            </div>
            <div class="notification-body">
                <p>You have successfully logged in to the Tuburan 360 Admin Panel.</p>
                <p style="margin-top: 8px;"><strong>Quick Stats:</strong></p>
                <ul style="margin-left: 20px; margin-top: 5px;">
                    <li><?php echo $stats['total_bookings']; ?> total bookings</li>
                    <li><?php echo $stats['pending_bookings']; ?> pending bookings</li>
                    <li><?php echo $stats['today_bookings']; ?> new bookings today</li>
                    <li><?php echo $stats['total_users']; ?> registered users</li>
                </ul>
            </div>
            <div class="notification-footer">
                <span><i class="fas fa-clock"></i> <?php echo date('h:i A'); ?></span>
                <a href="admin-bookings.php">View Pending Bookings →</a>
            </div>
        </div>
        <?php endif; ?>

        <!-- Stats Grid - Pending and Completion Rate Removed -->
        <div class="stats-grid">
            <div class="stat-card users">
                <div class="stat-header">
                    <div class="stat-icon"><i class="fas fa-users"></i></div>
                </div>
                <div class="stat-value"><?php echo $stats['total_users']; ?></div>
                <div class="stat-label">Total Users</div>
                <div class="stat-footer">
                    <i class="fas fa-user-plus"></i> +<?php echo $stats['new_users_month']; ?> this month
                </div>
            </div>

            <div class="stat-card bookings">
                <div class="stat-header">
                    <div class="stat-icon"><i class="fas fa-calendar-check"></i></div>
                </div>
                <div class="stat-value"><?php echo $stats['total_bookings']; ?></div>
                <div class="stat-label">Total Bookings</div>
                <div class="stat-footer">
                    <i class="fas fa-clock"></i> <?php echo $stats['today_bookings']; ?> today
                </div>
            </div>

            <div class="stat-card revenue">
                <div class="stat-header">
                    <div class="stat-icon"><i class="fas fa-peso-sign"></i></div>
                </div>
                <div class="stat-value">₱<?php echo number_format($stats['total_revenue'], 0); ?></div>
                <div class="stat-label">Total Revenue</div>
                <div class="stat-footer">
                    <i class="fas fa-check-double"></i> <?php echo $stats['completed_bookings']; ?> completed
                </div>
            </div>
        </div>

        <!-- Additional Stats Row - Confirmed and Completed Only -->
        <div class="stats-grid" style="margin-top: -0.5rem;">
            <div class="stat-card">
                <div class="stat-header">
                    <div class="stat-icon"><i class="fas fa-check-circle"></i></div>
                </div>
                <div class="stat-value"><?php echo $stats['confirmed_bookings']; ?></div>
                <div class="stat-label">Confirmed</div>
            </div>

            <div class="stat-card">
                <div class="stat-header">
                    <div class="stat-icon"><i class="fas fa-check-double"></i></div>
                </div>
                <div class="stat-value"><?php echo $stats['completed_bookings']; ?></div>
                <div class="stat-label">Completed</div>
            </div>

            <div class="stat-card">
                <div class="stat-header">
                    <div class="stat-icon"><i class="fas fa-times-circle"></i></div>
                </div>
                <div class="stat-value"><?php echo $stats['cancelled_bookings']; ?></div>
                <div class="stat-label">Cancelled</div>
            </div>
        </div>

        <!-- Recent Bookings -->
        <div class="content-card">
            <div class="card-header">
                <h2><i class="fas fa-calendar-alt"></i> Recent Bookings</h2>
                <a href="admin-bookings.php">View All <i class="fas fa-arrow-right"></i></a>
            </div>

            <?php if (empty($recent_bookings)): ?>
                <div class="info-message">
                    <i class="fas fa-info-circle"></i>
                    <h3>No Bookings Yet</h3>
                    <p>Bookings will appear here once customers start booking.</p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table id="recentBookingsTable">
                        <thead>
                            <tr>
                                <th>Booking #</th>
                                <th>Customer</th>
                                <th>Room</th>
                                <th>Check In</th>
                                <th>Check Out</th>
                                <th>Nights</th>
                                <th>Total</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recent_bookings as $booking): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($booking['reservation_number']); ?></strong></td>
                                <td>
                                    <div>
                                        <strong><?php echo htmlspecialchars($booking['full_name']); ?></strong>
                                        <br><small style="color: var(--brown-500);"><?php echo $booking['email']; ?></small>
                                    </div>
                                </td>
                                <td><?php echo htmlspecialchars($booking['room_name']); ?></td>
                                <td><?php echo date('M d, Y', strtotime($booking['check_in_date'])); ?></td>
                                <td><?php echo date('M d, Y', strtotime($booking['check_out_date'])); ?></td>
                                <td style="text-align: center;"><?php echo $booking['nights']; ?></td>
                                <td><strong>₱<?php echo number_format($booking['total_amount'], 2); ?></strong></td>
                                <td>
                                    <span class="status-badge status-<?php echo $booking['status']; ?>">
                                        <?php echo ucfirst($booking['status'] == 'complete' ? 'Completed' : $booking['status']); ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="action-buttons">
                                        <?php if ($booking['status'] == 'pending'): ?>
                                            <form method="POST" style="display: inline;" onsubmit="return confirmBooking(this, '<?php echo $booking['reservation_number']; ?>')">
                                                <input type="hidden" name="action" value="update_booking_status">
                                                <input type="hidden" name="booking_id" value="<?php echo $booking['id']; ?>">
                                                <input type="hidden" name="status" value="confirmed">
                                                <button type="submit" class="action-btn confirm" title="Confirm Booking">
                                                    <i class="fas fa-check"></i>
                                                </button>
                                            </form>
                                            <form method="POST" style="display: inline;" onsubmit="return cancelBooking(this, '<?php echo $booking['reservation_number']; ?>')">
                                                <input type="hidden" name="action" value="update_booking_status">
                                                <input type="hidden" name="booking_id" value="<?php echo $booking['id']; ?>">
                                                <input type="hidden" name="status" value="cancelled">
                                                <button type="submit" class="action-btn cancel" title="Cancel Booking">
                                                    <i class="fas fa-times"></i>
                                                </button>
                                            </form>
                                        <?php elseif ($booking['status'] == 'confirmed'): ?>
                                            <form method="POST" style="display: inline;" onsubmit="return completeBooking(this, '<?php echo $booking['reservation_number']; ?>')">
                                                <input type="hidden" name="action" value="update_booking_status">
                                                <input type="hidden" name="booking_id" value="<?php echo $booking['id']; ?>">
                                                <input type="hidden" name="status" value="complete">
                                                <button type="submit" class="action-btn complete" title="Mark Completed">
                                                    <i class="fas fa-check-double"></i>
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                        <a href="admin-booking-details.php?id=<?php echo $booking['id']; ?>" class="action-btn view" title="View Details">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>

        <!-- Two Column Layout -->
        <div class="two-column">
            <!-- Recent Users -->
            <div class="content-card">
                <div class="card-header">
                    <h2><i class="fas fa-users"></i> Recent Users</h2>
                    <a href="admin-users.php">View All <i class="fas fa-arrow-right"></i></a>
                </div>
                
                <?php if (empty($users)): ?>
                    <div class="info-message">
                        <i class="fas fa-users"></i>
                        <p>No users yet</p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table>
                            <thead>
                                <tr>
                                    <th>Name</th>
                                    <th>Email</th>
                                    <th>Role</th>
                                    <th>Joined</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                $recent_users = array_slice($users, 0, 5);
                                foreach ($recent_users as $user): 
                                ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($user['full_name']); ?></td>
                                    <td><?php echo $user['email']; ?></td>
                                    <td>
                                        <span class="role-badge role-<?php echo $user['role']; ?>">
                                            <?php echo ucfirst($user['role']); ?>
                                        </span>
                                    </td>
                                    <td><?php echo date('M d, Y', strtotime($user['created_at'])); ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Recent Activity -->
            <div class="content-card">
                <div class="card-header">
                    <h2><i class="fas fa-history"></i> Recent Activity</h2>
                </div>
                
                <?php if (empty($recent_logins)): ?>
                    <div class="info-message">
                        <i class="fas fa-history"></i>
                        <p>No activity yet</p>
                    </div>
                <?php else: ?>
                    <div class="activity-list">
                        <?php foreach ($recent_logins as $login): ?>
                        <div class="activity-item">
                            <div class="activity-user">
                                <i class="fas fa-user-circle"></i>
                                <div>
                                    <strong><?php echo htmlspecialchars($login['full_name']); ?></strong>
                                    <br><small><?php echo $login['email']; ?></small>
                                </div>
                            </div>
                            <div class="activity-time">
                                <i class="fas fa-clock"></i> <?php echo date('M d, Y h:i A', strtotime($login['last_login'])); ?>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Hidden Form for Status Updates -->
    <form id="updateStatusForm" method="POST" style="display: none;">
        <input type="hidden" name="action" value="update_booking_status">
        <input type="hidden" name="booking_id" id="update_booking_id">
        <input type="hidden" name="status" id="update_status">
    </form>

    <script>
        // Sidebar Toggle for Mobile
        function toggleSidebar() {
            document.getElementById('sidebar').classList.toggle('show');
        }

        // Welcome popup auto-close after 10 seconds
        let welcomePopupTimeout;
        
        function closeWelcomePopup() {
            const popup = document.getElementById('welcomePopup');
            if (popup) {
                popup.style.animation = 'slideInRight 0.3s reverse';
                setTimeout(() => {
                    popup.remove();
                }, 300);
            }
            if (welcomePopupTimeout) clearTimeout(welcomePopupTimeout);
        }

        // Auto-close welcome popup after 10 seconds
        if (document.getElementById('welcomePopup')) {
            welcomePopupTimeout = setTimeout(() => {
                closeWelcomePopup();
            }, 10000);
        }

        // Show notification function
        function showNotification(title, message, type = 'success', duration = 5000) {
            const notification = document.createElement('div');
            notification.className = `notification-popup ${type}`;
            
            let icon = 'fa-check-circle';
            if (type === 'warning') icon = 'fa-exclamation-triangle';
            if (type === 'error') icon = 'fa-times-circle';
            if (type === 'info') icon = 'fa-info-circle';
            
            notification.innerHTML = `
                <div class="notification-header ${type}">
                    <i class="fas ${icon}"></i>
                    <h3>${title}</h3>
                    <i class="fas fa-times notification-close" onclick="this.parentElement.parentElement.remove()"></i>
                </div>
                <div class="notification-body">
                    <p>${message}</p>
                </div>
                <div class="notification-footer">
                    <span><i class="fas fa-clock"></i> Just now</span>
                </div>
            `;
            
            document.body.appendChild(notification);
            
            // Auto-remove after duration
            setTimeout(() => {
                if (notification && notification.parentElement) {
                    notification.style.animation = 'slideInRight 0.3s reverse';
                    setTimeout(() => notification.remove(), 300);
                }
            }, duration);
        }

        // Confirm booking with notification
        function confirmBooking(form, bookingNumber) {
            if (confirm(`Confirm booking #${bookingNumber}?`)) {
                showNotification('Booking Confirmed', `Booking #${bookingNumber} has been confirmed successfully.`, 'success');
                return true;
            }
            return false;
        }

        // Cancel booking with notification
        function cancelBooking(form, bookingNumber) {
            if (confirm(`Cancel booking #${bookingNumber}? This action cannot be undone.`)) {
                showNotification('Booking Cancelled', `Booking #${bookingNumber} has been cancelled.`, 'warning');
                return true;
            }
            return false;
        }

        // Complete booking with notification
        function completeBooking(form, bookingNumber) {
            if (confirm(`Mark booking #${bookingNumber} as completed?`)) {
                showNotification('Booking Completed', `Booking #${bookingNumber} has been marked as completed.`, 'success');
                return true;
            }
            return false;
        }

        // Update booking status function
        function updateBookingStatus(bookingId, status, bookingNumber) {
            if (confirm(`Are you sure you want to mark this booking as ${status}?`)) {
                document.getElementById('update_booking_id').value = bookingId;
                document.getElementById('update_status').value = status;
                document.getElementById('updateStatusForm').submit();
                showNotification('Status Updated', `Booking #${bookingNumber} status updated to ${status}.`, 'info');
            }
        }

        // Refresh stats function (for real-time updates)
        function refreshStats() {
            fetch(window.location.href)
                .then(response => response.text())
                .then(html => {
                    const parser = new DOMParser();
                    const doc = parser.parseFromString(html, 'text/html');
                    
                    // Update stats values
                    const newStats = {
                        total_users: doc.querySelector('.stat-card.users .stat-value')?.innerText || '0',
                        total_bookings: doc.querySelector('.stat-card.bookings .stat-value')?.innerText || '0',
                        total_revenue: doc.querySelector('.stat-card.revenue .stat-value')?.innerText || '₱0'
                    };
                    
                    document.querySelector('.stat-card.users .stat-value').innerText = newStats.total_users;
                    document.querySelector('.stat-card.bookings .stat-value').innerText = newStats.total_bookings;
                    document.querySelector('.stat-card.revenue .stat-value').innerText = newStats.total_revenue;
                    
                    showNotification('Dashboard Refreshed', 'Statistics have been updated.', 'info', 3000);
                })
                .catch(error => {
                    console.error('Error refreshing stats:', error);
                });
        }

        // Auto-refresh stats every 60 seconds
        setInterval(refreshStats, 60000);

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

        // Handle alert auto-dismiss
        const alerts = document.querySelectorAll('.alert');
        alerts.forEach(alert => {
            setTimeout(() => {
                alert.style.animation = 'slideIn 0.3s reverse';
                setTimeout(() => alert.remove(), 300);
            }, 5000);
        });

        // Keyboard shortcuts
        document.addEventListener('keydown', function(e) {
            // Ctrl + R to refresh stats
            if (e.ctrlKey && e.key === 'r') {
                e.preventDefault();
                refreshStats();
            }
            // Ctrl + B to go to bookings
            if (e.ctrlKey && e.key === 'b') {
                e.preventDefault();
                window.location.href = 'admin-bookings.php';
            }
            // Ctrl + U to go to users
            if (e.ctrlKey && e.key === 'u') {
                e.preventDefault();
                window.location.href = 'admin-users.php';
            }
        });

        // Show a quick tip notification on first visit
        if (!localStorage.getItem('admin_dashboard_tip_shown')) {
            setTimeout(() => {
                showNotification('Quick Tip', 'Use Ctrl+B to go to Bookings, Ctrl+U to go to Users, and Ctrl+R to refresh stats.', 'info', 8000);
                localStorage.setItem('admin_dashboard_tip_shown', 'true');
            }, 2000);
        }
    </script>
</body>
</html>