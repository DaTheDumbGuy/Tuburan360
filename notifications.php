<?php
// notifications.php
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

// Handle mark as read
if (isset($_GET['mark_read']) && is_numeric($_GET['mark_read'])) {
    try {
        $stmt = $pdo->prepare("UPDATE notifications SET is_read = TRUE WHERE id = ? AND user_id = ?");
        $stmt->execute([$_GET['mark_read'], $_SESSION['user_id']]);
        header('Location: notifications.php');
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
        header('Location: notifications.php');
        exit();
    } catch(PDOException $e) {
        error_log("Error marking all notifications as read: " . $e->getMessage());
    }
}

// Handle delete notification
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    try {
        $stmt = $pdo->prepare("DELETE FROM notifications WHERE id = ? AND user_id = ?");
        $stmt->execute([$_GET['delete'], $_SESSION['user_id']]);
        header('Location: notifications.php');
        exit();
    } catch(PDOException $e) {
        error_log("Error deleting notification: " . $e->getMessage());
    }
}

// Handle delete all read
if (isset($_GET['delete_all_read'])) {
    try {
        $stmt = $pdo->prepare("DELETE FROM notifications WHERE user_id = ? AND is_read = TRUE");
        $stmt->execute([$_SESSION['user_id']]);
        header('Location: notifications.php');
        exit();
    } catch(PDOException $e) {
        error_log("Error deleting read notifications: " . $e->getMessage());
    }
}

// Get filter parameters
$filter = $_GET['filter'] ?? 'all';
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$per_page = 10;
$offset = ($page - 1) * $per_page;

// Build query based on filter
$where_clause = "WHERE user_id = ?";
$params = [$_SESSION['user_id']];

if ($filter === 'unread') {
    $where_clause .= " AND is_read = FALSE";
} elseif ($filter === 'read') {
    $where_clause .= " AND is_read = TRUE";
}

// Get total count for pagination
$count_stmt = $pdo->prepare("SELECT COUNT(*) FROM notifications $where_clause");
$count_stmt->execute($params);
$total_notifications = $count_stmt->fetchColumn();
$total_pages = ceil($total_notifications / $per_page);

// Get notifications with room and booking details
try {
    $notifications_stmt = $pdo->prepare("
        SELECT n.*, 
               r.reservation_number,
               rm.room_name, rm.room_image,
               u.full_name
        FROM notifications n
        LEFT JOIN reservations r ON n.booking_id = r.id
        LEFT JOIN rooms rm ON r.room_id = rm.id
        LEFT JOIN users u ON n.user_id = u.id
        $where_clause
        ORDER BY n.sent_at DESC
        LIMIT ? OFFSET ?
    ");
    
    $params[] = $per_page;
    $params[] = $offset;
    $notifications_stmt->execute($params);
    $notifications = $notifications_stmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch(PDOException $e) {
    $notifications = [];
    error_log("Error fetching notifications: " . $e->getMessage());
}

// Get counts for stats
$unread_count = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = FALSE");
$unread_count->execute([$_SESSION['user_id']]);
$unread_total = $unread_count->fetchColumn();

$read_count = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = TRUE");
$read_count->execute([$_SESSION['user_id']]);
$read_total = $read_count->fetchColumn();

// Get email delivery stats
$email_sent_count = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND sent_via LIKE '%email%'");
$email_sent_count->execute([$_SESSION['user_id']]);
$email_total = $email_sent_count->fetchColumn();

$sms_sent_count = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND sent_via LIKE '%sms%'");
$sms_sent_count->execute([$_SESSION['user_id']]);
$sms_total = $sms_sent_count->fetchColumn();

// Get monthly stats
$monthly_stats = $pdo->prepare("
    SELECT 
        DATE_FORMAT(sent_at, '%Y-%m') as month,
        COUNT(*) as total,
        SUM(CASE WHEN is_read = TRUE THEN 1 ELSE 0 END) as read_count,
        SUM(CASE WHEN sent_via LIKE '%email%' THEN 1 ELSE 0 END) as email_count
    FROM notifications 
    WHERE user_id = ?
    GROUP BY DATE_FORMAT(sent_at, '%Y-%m')
    ORDER BY month DESC
    LIMIT 6
");
$monthly_stats->execute([$_SESSION['user_id']]);
$monthly_data = $monthly_stats->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notification Center · Tuburan 360</title>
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
            --text-dark: #5D4A36;
            --text-light: #7F8C8D;
            --success: #4CAF50;
            --warning: #ff9800;
            --error: #f44336;
            --info: #2196F3;
            
            --shadow-sm: 0 5px 20px rgba(139, 107, 77, 0.1);
            --shadow-md: 0 10px 30px rgba(139, 107, 77, 0.15);
            --shadow-lg: 0 20px 40px rgba(139, 107, 77, 0.2);
            
            --gradient: linear-gradient(135deg, var(--brown), var(--brown-light));
            --gradient-dark: linear-gradient(135deg, var(--brown-dark), var(--brown));
        }

        body {
            font-family: 'Montserrat', sans-serif;
            background: var(--white-off);
            color: var(--text-dark);
            min-height: 100vh;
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

        .logout-btn {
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

        .logout-btn:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-lg);
            background: var(--brown-dark);
        }

        .logout-btn::after {
            display: none !important;
        }

        .back-btn {
            background: var(--brown-soft);
            color: var(--brown-dark);
            padding: 0.6rem 1.5rem;
            border-radius: 50px;
            text-decoration: none;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            transition: all 0.3s;
        }

        .back-btn:hover {
            background: var(--gradient);
            color: var(--white);
            transform: translateX(-5px);
        }

        /* Main Container */
        .notifications-container {
            max-width: 1200px;
            margin: 2rem auto;
            padding: 0 2rem;
        }

        /* Page Header */
        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
            flex-wrap: wrap;
            gap: 1rem;
        }

        .page-header-left h1 {
            font-family: 'Playfair Display', serif;
            font-size: 2.5rem;
            color: var(--brown-dark);
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .page-header-left h1 i {
            color: var(--brown);
            font-size: 2rem;
        }

        .page-header-left p {
            color: var(--text-light);
            margin-top: 0.3rem;
        }

        .page-header-right {
            display: flex;
            gap: 1rem;
            flex-wrap: wrap;
        }

        .btn {
            padding: 0.8rem 1.5rem;
            border-radius: 40px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            border: none;
            cursor: pointer;
            font-size: 0.9rem;
        }

        .btn-primary {
            background: var(--gradient);
            color: var(--white);
            box-shadow: var(--shadow-sm);
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-lg);
        }

        .btn-secondary {
            background: var(--brown-soft);
            color: var(--brown-dark);
        }

        .btn-secondary:hover {
            background: var(--brown);
            color: var(--white);
        }

        .btn-danger {
            background: #fee;
            color: var(--error);
        }

        .btn-danger:hover {
            background: var(--error);
            color: var(--white);
        }

        /* Stats Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2.5rem;
        }

        .stat-card {
            background: var(--white);
            border-radius: 20px;
            padding: 1.5rem;
            box-shadow: var(--shadow-sm);
            border: 1px solid rgba(196, 162, 122, 0.15);
            transition: all 0.3s;
            position: relative;
            overflow: hidden;
        }

        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 5px;
            height: 100%;
            background: var(--gradient);
        }

        .stat-card:hover {
            transform: translateY(-3px);
            box-shadow: var(--shadow-md);
        }

        .stat-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem;
        }

        .stat-header h3 {
            color: var(--text-light);
            font-size: 0.85rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .stat-icon {
            width: 40px;
            height: 40px;
            background: var(--brown-soft);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .stat-icon i {
            font-size: 1.3rem;
            color: var(--brown);
        }

        .stat-number {
            font-size: 2.2rem;
            font-weight: 700;
            color: var(--brown-dark);
            font-family: 'Playfair Display', serif;
            line-height: 1.2;
        }

        .stat-label {
            color: var(--text-light);
            font-size: 0.75rem;
            margin-top: 0.3rem;
        }

        /* Filter Tabs */
        .filter-tabs {
            display: flex;
            gap: 0.5rem;
            margin-bottom: 2rem;
            flex-wrap: wrap;
        }

        .filter-tab {
            padding: 0.7rem 1.5rem;
            border-radius: 40px;
            background: var(--white);
            color: var(--text-light);
            text-decoration: none;
            font-weight: 500;
            font-size: 0.9rem;
            transition: all 0.3s;
            border: 1px solid rgba(196, 162, 122, 0.2);
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .filter-tab i {
            font-size: 0.9rem;
        }

        .filter-tab:hover {
            background: var(--brown-soft);
            border-color: var(--brown);
        }

        .filter-tab.active {
            background: var(--gradient);
            color: var(--white);
            border-color: transparent;
        }

        .filter-tab.active i {
            color: var(--white);
        }

        .filter-tab .count {
            background: rgba(255,255,255,0.2);
            padding: 0.2rem 0.6rem;
            border-radius: 30px;
            font-size: 0.7rem;
            margin-left: 0.3rem;
        }

        .filter-tab:not(.active) .count {
            background: var(--brown-soft);
            color: var(--brown-dark);
        }

        /* Action Bar */
        .action-bar {
            background: var(--white);
            border-radius: 20px;
            padding: 1rem 1.5rem;
            margin-bottom: 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 1rem;
            box-shadow: var(--shadow-sm);
        }

        .bulk-actions {
            display: flex;
            gap: 0.5rem;
            flex-wrap: wrap;
            align-items: center;
        }

        .search-box {
            display: flex;
            align-items: center;
            background: var(--brown-soft);
            border-radius: 40px;
            padding: 0.3rem 0.3rem 0.3rem 1rem;
        }

        .search-box input {
            border: none;
            background: transparent;
            padding: 0.5rem;
            font-size: 0.9rem;
            width: 200px;
        }

        .search-box input:focus {
            outline: none;
        }

        .search-box button {
            background: var(--gradient);
            border: none;
            color: var(--white);
            padding: 0.5rem 1rem;
            border-radius: 40px;
            cursor: pointer;
            transition: all 0.3s;
        }

        .search-box button:hover {
            background: var(--brown-dark);
        }

        /* Notifications List */
        .notifications-list {
            background: var(--white);
            border-radius: 30px;
            overflow: hidden;
            box-shadow: var(--shadow-md);
            margin-bottom: 2rem;
        }

        .notification-item {
            display: flex;
            align-items: flex-start;
            gap: 1.5rem;
            padding: 1.5rem;
            border-bottom: 1px solid rgba(196, 162, 122, 0.1);
            transition: all 0.3s;
            position: relative;
        }

        .notification-item:last-child {
            border-bottom: none;
        }

        .notification-item:hover {
            background: var(--brown-soft);
        }

        .notification-item.unread {
            background: rgba(196, 162, 122, 0.05);
        }

        .notification-item.unread::before {
            content: '';
            position: absolute;
            left: 0;
            top: 0;
            bottom: 0;
            width: 4px;
            background: var(--gradient);
        }

        .notification-icon {
            width: 50px;
            height: 50px;
            border-radius: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        .icon-info {
            background: rgba(33, 150, 243, 0.1);
            color: var(--info);
        }

        .icon-success {
            background: rgba(76, 175, 80, 0.1);
            color: var(--success);
        }

        .icon-warning {
            background: rgba(255, 152, 0, 0.1);
            color: var(--warning);
        }

        .icon-error {
            background: rgba(244, 67, 54, 0.1);
            color: var(--error);
        }

        .icon-email {
            background: rgba(139, 107, 77, 0.1);
            color: var(--brown);
        }

        .notification-content {
            flex: 1;
        }

        .notification-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 0.5rem;
            flex-wrap: wrap;
            gap: 0.5rem;
        }

        .notification-title {
            font-weight: 700;
            color: var(--brown-dark);
            font-size: 1rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            flex-wrap: wrap;
        }

        .notification-badge {
            background: var(--gradient);
            color: var(--white);
            padding: 0.2rem 0.8rem;
            border-radius: 30px;
            font-size: 0.7rem;
            font-weight: 600;
        }

        .email-badge {
            background: rgba(139, 107, 77, 0.1);
            color: var(--brown);
            padding: 0.2rem 0.6rem;
            border-radius: 30px;
            font-size: 0.65rem;
            font-weight: 500;
            display: inline-flex;
            align-items: center;
            gap: 0.2rem;
        }

        .sms-badge {
            background: rgba(33, 150, 243, 0.1);
            color: var(--info);
            padding: 0.2rem 0.6rem;
            border-radius: 30px;
            font-size: 0.65rem;
            font-weight: 500;
            display: inline-flex;
            align-items: center;
            gap: 0.2rem;
        }

        .notification-time {
            color: var(--text-light);
            font-size: 0.8rem;
            display: flex;
            align-items: center;
            gap: 0.3rem;
        }

        .notification-message {
            color: var(--text-dark);
            font-size: 0.95rem;
            line-height: 1.6;
            margin-bottom: 0.8rem;
        }

        .notification-meta {
            display: flex;
            gap: 1.5rem;
            font-size: 0.8rem;
            color: var(--text-light);
            flex-wrap: wrap;
        }

        .notification-meta i {
            color: var(--brown);
            width: 16px;
            margin-right: 0.3rem;
        }

        .notification-actions {
            display: flex;
            gap: 0.5rem;
            margin-top: 0.5rem;
            flex-wrap: wrap;
        }

        .action-icon {
            width: 32px;
            height: 32px;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.2s;
            background: var(--brown-soft);
            color: var(--brown-dark);
            border: none;
        }

        .action-icon:hover {
            background: var(--gradient);
            color: var(--white);
            transform: translateY(-2px);
        }

        .action-icon.delete:hover {
            background: var(--error);
        }

        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 4rem 2rem;
            background: var(--white);
            border-radius: 30px;
        }

        .empty-state i {
            font-size: 4rem;
            color: var(--brown-light);
            margin-bottom: 1rem;
        }

        .empty-state h3 {
            color: var(--brown-dark);
            margin-bottom: 0.5rem;
        }

        .empty-state p {
            color: var(--text-light);
            margin-bottom: 2rem;
        }

        /* Pagination */
        .pagination {
            display: flex;
            justify-content: center;
            gap: 0.5rem;
            margin-top: 2rem;
            flex-wrap: wrap;
        }

        .page-link {
            width: 40px;
            height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 12px;
            background: var(--white);
            color: var(--text-dark);
            text-decoration: none;
            transition: all 0.3s;
            border: 1px solid rgba(196, 162, 122, 0.2);
        }

        .page-link:hover {
            background: var(--brown-soft);
            border-color: var(--brown);
        }

        .page-link.active {
            background: var(--gradient);
            color: var(--white);
            border-color: transparent;
        }

        .page-link.disabled {
            opacity: 0.5;
            pointer-events: none;
        }

        /* Chart */
        .chart-container {
            background: var(--white);
            border-radius: 20px;
            padding: 1.5rem;
            margin-bottom: 2rem;
            box-shadow: var(--shadow-sm);
        }

        .chart-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
        }

        .chart-header h3 {
            color: var(--brown-dark);
            font-size: 1.1rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .chart-grid {
            display: flex;
            align-items: flex-end;
            gap: 1rem;
            height: 200px;
            padding: 1rem 0;
        }

        .chart-bar-container {
            flex: 1;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 0.5rem;
            position: relative;
        }

        .chart-bar {
            width: 100%;
            background: linear-gradient(to top, var(--brown), var(--brown-light));
            border-radius: 10px 10px 0 0;
            transition: height 0.3s;
            min-height: 4px;
            cursor: pointer;
        }

        .chart-bar:hover {
            opacity: 0.8;
            transform: scaleX(1.05);
        }

        .chart-label {
            font-size: 0.75rem;
            color: var(--text-light);
            text-align: center;
        }

        .chart-legend {
            display: flex;
            justify-content: center;
            gap: 1.5rem;
            margin-top: 1rem;
            padding-top: 1rem;
            border-top: 1px solid rgba(196, 162, 122, 0.2);
        }

        .legend-item {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-size: 0.8rem;
            color: var(--text-light);
        }

        .legend-color {
            width: 12px;
            height: 12px;
            border-radius: 2px;
        }

        .legend-color.total {
            background: var(--gradient);
        }

        .legend-color.email {
            background: var(--brown);
        }

        /* Responsive */
        @media (max-width: 768px) {
            .hotel-nav {
                flex-direction: column;
                gap: 1rem;
            }

            .nav-links {
                flex-wrap: wrap;
                justify-content: center;
            }

            .notification-item {
                flex-direction: column;
                align-items: flex-start;
            }

            .notification-header {
                flex-direction: column;
                align-items: flex-start;
            }

            .action-bar {
                flex-direction: column;
                align-items: stretch;
            }

            .search-box {
                width: 100%;
            }

            .search-box input {
                width: 100%;
            }
            
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }
    </style>
</head>
<body>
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
                <a href="dashboard-contact.php">CONTACT</a>
                <a href="notifications.php" class="active">NOTIFICATIONS</a>
                <a href="logout.php" class="logout-btn"><i class="fas fa-sign-out-alt"></i> LOGOUT</a>
            </div>
        </div>
    </header>

    <!-- Main Container -->
    <div class="notifications-container">
        <!-- Page Header -->
        <div class="page-header">
            <div class="page-header-left">
                <h1>
                    <i class="fas fa-bell"></i> 
                    Notification Center
                </h1>
                <p>Stay updated with your booking activities and email announcements</p>
            </div>
            <div class="page-header-right">
                <a href="dashboard.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Back to Dashboard
                </a>
                <?php if ($unread_total > 0): ?>
                <a href="?mark_all_read=1" class="btn btn-primary">
                    <i class="fas fa-check-double"></i> Mark All as Read
                </a>
                <?php endif; ?>
                <?php if ($read_total > 0): ?>
                <a href="?delete_all_read=1" class="btn btn-danger" onclick="return confirm('Delete all read notifications?')">
                    <i class="fas fa-trash-alt"></i> Clear Read
                </a>
                <?php endif; ?>
            </div>
        </div>

        <!-- Stats Cards -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-header">
                    <h3>Total</h3>
                    <div class="stat-icon">
                        <i class="fas fa-bell"></i>
                    </div>
                </div>
                <div class="stat-number"><?php echo $total_notifications; ?></div>
                <div class="stat-label">All notifications</div>
            </div>
            <div class="stat-card">
                <div class="stat-header">
                    <h3>Unread</h3>
                    <div class="stat-icon">
                        <i class="fas fa-envelope"></i>
                    </div>
                </div>
                <div class="stat-number"><?php echo $unread_total; ?></div>
                <div class="stat-label">Awaiting your attention</div>
            </div>
            <div class="stat-card">
                <div class="stat-header">
                    <h3>Read</h3>
                    <div class="stat-icon">
                        <i class="fas fa-envelope-open"></i>
                    </div>
                </div>
                <div class="stat-number"><?php echo $read_total; ?></div>
                <div class="stat-label">Already viewed</div>
            </div>
            <div class="stat-card">
                <div class="stat-header">
                    <h3>Email Sent</h3>
                    <div class="stat-icon">
                        <i class="fas fa-envelope"></i>
                    </div>
                </div>
                <div class="stat-number"><?php echo $email_total; ?></div>
                <div class="stat-label">Notifications sent via email</div>
            </div>
            <div class="stat-card">
                <div class="stat-header">
                    <h3>This Month</h3>
                    <div class="stat-icon">
                        <i class="fas fa-calendar"></i>
                    </div>
                </div>
                <div class="stat-number"><?php echo isset($monthly_data[0]) ? $monthly_data[0]['total'] : 0; ?></div>
                <div class="stat-label">Notifications this month</div>
            </div>
        </div>

        <!-- Monthly Chart (if there's data) -->
        <?php if (!empty($monthly_data)): ?>
        <div class="chart-container">
            <div class="chart-header">
                <h3><i class="fas fa-chart-line"></i> Monthly Activity</h3>
                <span class="badge" style="font-size: 0.8rem; color: var(--text-light);">Last 6 months</span>
            </div>
            <div class="chart-grid">
                <?php 
                $max_total = max(array_column($monthly_data, 'total'));
                foreach ($monthly_data as $month): 
                    $height = $max_total > 0 ? ($month['total'] / $max_total) * 160 : 0;
                ?>
                <div class="chart-bar-container" title="<?php echo $month['total']; ?> total notifications, <?php echo $month['email_count']; ?> via email">
                    <div class="chart-bar" style="height: <?php echo $height; ?>px;"></div>
                    <div class="chart-label">
                        <?php echo date('M', strtotime($month['month'])); ?>
                        <br>
                        <small style="font-size: 0.65rem;"><?php echo $month['total']; ?></small>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <div class="chart-legend">
                <div class="legend-item">
                    <div class="legend-color total"></div>
                    <span>Total Notifications</span>
                </div>
                <div class="legend-item">
                    <div class="legend-color email" style="background: var(--brown);"></div>
                    <span>Email Notifications</span>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- Filter Tabs -->
        <div class="filter-tabs">
            <a href="?filter=all" class="filter-tab <?php echo $filter === 'all' ? 'active' : ''; ?>">
                <i class="fas fa-inbox"></i> All
                <span class="count"><?php echo $total_notifications; ?></span>
            </a>
            <a href="?filter=unread" class="filter-tab <?php echo $filter === 'unread' ? 'active' : ''; ?>">
                <i class="fas fa-envelope"></i> Unread
                <span class="count"><?php echo $unread_total; ?></span>
            </a>
            <a href="?filter=read" class="filter-tab <?php echo $filter === 'read' ? 'active' : ''; ?>">
                <i class="fas fa-envelope-open"></i> Read
                <span class="count"><?php echo $read_total; ?></span>
            </a>
        </div>

        <!-- Action Bar -->
        <div class="action-bar">
            <div class="bulk-actions">
                <span style="color: var(--text-light);">
                    <i class="fas fa-info-circle"></i> 
                    <?php echo $total_notifications; ?> notification<?php echo $total_notifications != 1 ? 's' : ''; ?>
                </span>
                <span style="color: var(--success); font-size: 0.85rem;">
                    <i class="fas fa-envelope"></i> <?php echo $email_total; ?> sent via email
                </span>
            </div>
            <div class="search-box">
                <input type="text" id="searchInput" placeholder="Search notifications...">
                <button onclick="searchNotifications()"><i class="fas fa-search"></i></button>
            </div>
        </div>

        <!-- Notifications List -->
        <?php if (empty($notifications)): ?>
            <div class="empty-state">
                <i class="fas fa-bell-slash"></i>
                <h3>No Notifications Found</h3>
                <p>You don't have any notifications at the moment. Check back later!</p>
                <a href="dashboard.php" class="btn btn-primary">
                    <i class="fas fa-home"></i> Back to Dashboard
                </a>
            </div>
        <?php else: ?>
            <div class="notifications-list" id="notificationsList">
                <?php foreach ($notifications as $notif): 
                    // Determine icon based on type
                    $icon_class = 'icon-info';
                    $icon = 'fa-info-circle';
                    
                    if (strpos($notif['type'], 'extension') !== false) {
                        $icon_class = 'icon-warning';
                        $icon = 'fa-clock';
                    } elseif (strpos($notif['type'], 'cancellation') !== false) {
                        $icon_class = 'icon-error';
                        $icon = 'fa-times-circle';
                    } elseif (strpos($notif['type'], 'approved') !== false) {
                        $icon_class = 'icon-success';
                        $icon = 'fa-check-circle';
                    } elseif (strpos($notif['type'], 'rejected') !== false) {
                        $icon_class = 'icon-error';
                        $icon = 'fa-exclamation-circle';
                    } elseif (strpos($notif['type'], 'message') !== false) {
                        $icon_class = 'icon-email';
                        $icon = 'fa-envelope';
                    } elseif (strpos($notif['type'], 'status_update') !== false) {
                        $icon_class = 'icon-info';
                        $icon = 'fa-sync-alt';
                    }
                    
                    // Check if email was sent
                    $email_sent = strpos($notif['sent_via'], 'email') !== false;
                    $sms_sent = strpos($notif['sent_via'], 'sms') !== false;
                    
                    // Format time
                    $time = strtotime($notif['sent_at']);
                    $now = time();
                    $diff = $now - $time;
                    
                    if ($diff < 60) {
                        $time_display = 'Just now';
                    } elseif ($diff < 3600) {
                        $minutes = floor($diff / 60);
                        $time_display = $minutes . ' minute' . ($minutes > 1 ? 's' : '') . ' ago';
                    } elseif ($diff < 86400) {
                        $hours = floor($diff / 3600);
                        $time_display = $hours . ' hour' . ($hours > 1 ? 's' : '') . ' ago';
                    } elseif ($diff < 604800) {
                        $days = floor($diff / 86400);
                        $time_display = $days . ' day' . ($days > 1 ? 's' : '') . ' ago';
                    } else {
                        $time_display = date('M d, Y', $time);
                    }
                ?>
                <div class="notification-item <?php echo !$notif['is_read'] ? 'unread' : ''; ?>" data-id="<?php echo $notif['id']; ?>">
                    <div class="notification-icon <?php echo $icon_class; ?>">
                        <i class="fas <?php echo $icon; ?>"></i>
                    </div>
                    
                    <div class="notification-content">
                        <div class="notification-header">
                            <div class="notification-title">
                                <?php echo htmlspecialchars($notif['subject']); ?>
                                <?php if (!$notif['is_read']): ?>
                                    <span class="notification-badge">New</span>
                                <?php endif; ?>
                                <?php if ($email_sent): ?>
                                    <span class="email-badge">
                                        <i class="fas fa-envelope"></i> Email Sent
                                    </span>
                                <?php endif; ?>
                                <?php if ($sms_sent): ?>
                                    <span class="sms-badge">
                                        <i class="fas fa-phone"></i> SMS Sent
                                    </span>
                                <?php endif; ?>
                            </div>
                            <div class="notification-time">
                                <i class="far fa-clock"></i> <?php echo $time_display; ?>
                            </div>
                        </div>
                        
                        <div class="notification-message">
                            <?php echo nl2br(htmlspecialchars($notif['message'])); ?>
                        </div>
                        
                        <div class="notification-meta">
                            <?php if (!empty($notif['room_name'])): ?>
                                <span><i class="fas fa-bed"></i> Room: <?php echo htmlspecialchars($notif['room_name']); ?></span>
                            <?php endif; ?>
                            <?php if (!empty($notif['reservation_number'])): ?>
                                <span><i class="fas fa-hashtag"></i> Booking: <?php echo $notif['reservation_number']; ?></span>
                            <?php endif; ?>
                            <span><i class="fas fa-tag"></i> Type: <?php echo ucfirst(str_replace('_', ' ', $notif['type'])); ?></span>
                            <?php if ($email_sent): ?>
                                <span><i class="fas fa-envelope"></i> Email delivered to your inbox</span>
                            <?php endif; ?>
                        </div>
                        
                        <div class="notification-actions">
                            <?php if (!$notif['is_read']): ?>
                                <a href="?mark_read=<?php echo $notif['id']; ?>" class="action-icon" title="Mark as read">
                                    <i class="fas fa-check"></i>
                                </a>
                            <?php endif; ?>
                            <?php if (!empty($notif['booking_id'])): ?>
                                <a href="reservation-details.php?id=<?php echo $notif['booking_id']; ?>" class="action-icon" title="View booking">
                                    <i class="fas fa-eye"></i>
                                </a>
                            <?php endif; ?>
                            <a href="?delete=<?php echo $notif['id']; ?>" class="action-icon delete" title="Delete" onclick="return confirm('Delete this notification?')">
                                <i class="fas fa-trash"></i>
                            </a>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>

            <!-- Pagination -->
            <?php if ($total_pages > 1): ?>
            <div class="pagination">
                <a href="?filter=<?php echo $filter; ?>&page=<?php echo max(1, $page-1); ?>" class="page-link <?php echo $page <= 1 ? 'disabled' : ''; ?>">
                    <i class="fas fa-chevron-left"></i>
                </a>
                
                <?php 
                $start = max(1, min($page - 2, $total_pages - 4));
                $end = min($total_pages, max($page + 2, 5));
                
                for ($i = $start; $i <= $end; $i++): 
                ?>
                <a href="?filter=<?php echo $filter; ?>&page=<?php echo $i; ?>" class="page-link <?php echo $i == $page ? 'active' : ''; ?>">
                    <?php echo $i; ?>
                </a>
                <?php endfor; ?>
                
                <a href="?filter=<?php echo $filter; ?>&page=<?php echo min($total_pages, $page+1); ?>" class="page-link <?php echo $page >= $total_pages ? 'disabled' : ''; ?>">
                    <i class="fas fa-chevron-right"></i>
                </a>
            </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>

    <script>
        // Search functionality
        function searchNotifications() {
            const searchTerm = document.getElementById('searchInput').value.toLowerCase();
            const items = document.querySelectorAll('.notification-item');
            
            items.forEach(item => {
                const title = item.querySelector('.notification-title').textContent.toLowerCase();
                const message = item.querySelector('.notification-message').textContent.toLowerCase();
                const meta = item.querySelector('.notification-meta').textContent.toLowerCase();
                
                if (title.includes(searchTerm) || message.includes(searchTerm) || meta.includes(searchTerm)) {
                    item.style.display = 'flex';
                } else {
                    item.style.display = 'none';
                }
            });
        }

        // Real-time search with debounce
        let searchTimeout;
        document.getElementById('searchInput').addEventListener('input', function() {
            clearTimeout(searchTimeout);
            searchTimeout = setTimeout(searchNotifications, 300);
        });

        // Mark as read on click (optional)
        document.querySelectorAll('.notification-item').forEach(item => {
            item.addEventListener('click', function(e) {
                // Don't trigger if clicking on action buttons
                if (e.target.closest('.notification-actions')) return;
                
                const notificationId = this.dataset.id;
                if (notificationId && !this.classList.contains('unread')) {
                    window.location.href = '?mark_read=' + notificationId;
                }
            });
        });

        // Logo error fallback
        const logoImage = document.querySelector('.logo-image');
        if (logoImage) {
            logoImage.addEventListener('error', function() {
                this.style.display = 'none';
            });
        }

        // Add tooltip for chart bars
        document.querySelectorAll('.chart-bar').forEach(bar => {
            const parent = bar.parentElement;
            const label = parent.querySelector('.chart-label').textContent;
            bar.setAttribute('title', `${label} notifications`);
        });
    </script>
</body>
</html>