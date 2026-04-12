<?php
// my-reservations.php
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

// Get all reservations for the user
try {
    $reservations_stmt = $pdo->prepare("
        SELECT r.*, 
               rm.room_name, rm.room_number, rm.room_type, rm.price_per_night, rm.size_sqm, rm.description as room_description,
               (SELECT image_url FROM room_images WHERE room_id = rm.id AND is_primary = 1 LIMIT 1) as room_image,
               (SELECT GROUP_CONCAT(image_url) FROM room_images WHERE room_id = rm.id) as all_images,
               DATEDIFF(r.check_out_date, r.check_in_date) as nights
        FROM reservations r
        JOIN rooms rm ON r.room_id = rm.id
        WHERE r.user_id = ?
        ORDER BY 
            CASE r.status
                WHEN 'confirmed' THEN 1
                WHEN 'complete' THEN 2
                WHEN 'cancelled' THEN 3
                ELSE 4
            END,
            r.created_at DESC
    ");
    $reservations_stmt->execute([$_SESSION['user_id']]);
    $reservations = $reservations_stmt->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    $reservations = [];
    error_log("Error fetching reservations: " . $e->getMessage());
}

// Get statistics
$total_bookings = count($reservations);
$confirmed = count(array_filter($reservations, fn($r) => $r['status'] == 'confirmed'));
$completed = count(array_filter($reservations, fn($r) => $r['status'] == 'complete'));
$cancelled = count(array_filter($reservations, fn($r) => $r['status'] == 'cancelled'));

// Check for session messages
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
    <title>Tuburan 360 · My Reservations</title>
    <link rel="icon" type="image/png" href="img/logo.png">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;500;600;700&family=Montserrat:wght@300;400;500;600&display=swap" rel="stylesheet">
    <style>
        /* All your existing CSS styles remain the same */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Montserrat', sans-serif;
            color: #2c3e50;
            overflow-x: hidden;
            background: #f5f0e8;
            scroll-behavior: smooth;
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

        .toast-success { border-left-color: #4CAF50; }
        .toast-error { border-left-color: #f44336; }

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
        .toast-title { font-weight: 600; color: #5D4A36; margin-bottom: 0.2rem; font-size: 0.95rem; }
        .toast-message { color: #7F8C8D; font-size: 0.85rem; line-height: 1.4; }
        .toast-close { background: none; border: none; color: #7F8C8D; cursor: pointer; font-size: 1.1rem; padding: 0.3rem; transition: color 0.3s; opacity: 0.6; flex-shrink: 0; }
        .toast-close:hover { opacity: 1; color: #5D4A36; }
        .toast-progress { position: absolute; bottom: 0; left: 0; height: 3px; background: linear-gradient(90deg, #C4A27A, #8B6B4D); animation: toastProgress 5s linear forwards; }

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
            box-shadow: 0 20px 40px rgba(93, 74, 54, 0.2);
            animation: slideUp 0.4s ease;
            border: 1px solid rgba(196, 162, 122, 0.2);
        }

        .confirm-dialog-icon {
            width: 70px;
            height: 70px;
            background: #F8F3EE;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1.5rem;
            font-size: 2.5rem;
            color: #8B6B4D;
        }

        .confirm-dialog h3 { color: #5D4A36; font-size: 1.4rem; margin-bottom: 0.8rem; text-align: center; font-family: 'Playfair Display', serif; }
        .confirm-dialog p { color: #7F8C8D; margin-bottom: 1.5rem; text-align: center; font-size: 0.95rem; line-height: 1.6; }
        .confirm-dialog-actions { display: flex; gap: 1rem; justify-content: center; }
        .confirm-btn { padding: 0.8rem 2rem; border: none; border-radius: 40px; font-weight: 600; font-size: 0.95rem; cursor: pointer; transition: all 0.3s; min-width: 120px; }
        .confirm-btn.confirm { background: linear-gradient(135deg, #8B6B4D, #C4A27A); color: white; }
        .confirm-btn.confirm:hover { transform: translateY(-2px); box-shadow: 0 5px 15px rgba(139, 107, 77, 0.3); }
        .confirm-btn.cancel { background: #F8F3EE; color: #5D4A36; border: 1px solid #C4A27A; }
        .confirm-btn.cancel:hover { background: #C4A27A; color: white; transform: translateY(-2px); }

        @keyframes fadeIn { from { opacity: 0; } to { opacity: 1; } }
        @keyframes slideUp {
            from { transform: translateY(30px); opacity: 0; }
            to { transform: translateY(0); opacity: 1; }
        }

        /* Header */
        .hotel-header {
            background: white;
            backdrop-filter: blur(10px);
            padding: 0.8rem 2rem;
            box-shadow: 0 2px 20px rgba(0,0,0,0.05);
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
            border: 3px solid #C4A27A;
            box-shadow: 0 4px 10px rgba(139, 107, 77, 0.2);
            transition: all 0.3s ease;
        }
        .logo-image:hover {
            transform: scale(1.05);
            border-color: #8B6B4D;
            box-shadow: 0 6px 15px rgba(139, 107, 77, 0.3);
        }
        .logo-text { display: flex; flex-direction: column; }
        .hotel-logo {
            font-family: 'Playfair Display', serif;
            font-size: 1.6rem;
            font-weight: 700;
            color: #8B6B4D;
            letter-spacing: 1px;
            line-height: 1.2;
        }
        .hotel-logo span {
            color: #C4A27A;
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
            color: #7F8C8D;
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
            background: #C4A27A;
            transition: width 0.3s;
        }
        .nav-links a:hover { color: #8B6B4D; }
        .nav-links a:hover::after { width: 100%; }
        .nav-links a.active { color: #5D4A36; font-weight: 600; }
        .nav-links a.active::after { width: 100%; }

        .logout-btn {
            background: #8B6B4D;
            color: white !important;
            padding: 0.6rem 1.8rem !important;
            border-radius: 50px !important;
            font-weight: 600 !important;
            transition: all 0.3s !important;
            cursor: pointer;
        }
        .logout-btn:hover {
            transform: translateY(-2px);
            background: #6B4F37;
        }
        .logout-btn::after { display: none !important; }

        /* Page Header */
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
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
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
            color: white;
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

        /* Main Container */
        .reservations-container {
            max-width: 1400px;
            margin: 3rem auto;
            padding: 0 2rem;
        }

        /* Stats Grid */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 1.5rem;
            margin-bottom: 3rem;
        }
        .stat-card {
            background: white;
            padding: 1.5rem;
            border-radius: 20px;
            text-align: center;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
            border: 1px solid rgba(196, 162, 122, 0.2);
            transition: all 0.3s;
        }
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(139, 107, 77, 0.1);
        }
        .stat-icon {
            width: 50px;
            height: 50px;
            background: #F8F3EE;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1rem;
        }
        .stat-icon i { font-size: 1.5rem; color: #8B6B4D; }
        .stat-card h3 {
            font-size: 0.85rem;
            color: #7F8C8D;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-bottom: 0.3rem;
        }
        .stat-number {
            font-size: 1.8rem;
            font-weight: 700;
            color: #5D4A36;
            font-family: 'Playfair Display', serif;
        }
        .stat-label {
            font-size: 0.75rem;
            color: #C4A27A;
            margin-top: 0.3rem;
        }

        /* Filter Bar */
        .filter-bar {
            background: white;
            padding: 1rem 2rem;
            border-radius: 20px;
            margin-bottom: 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 1rem;
            border: 1px solid rgba(196, 162, 122, 0.2);
        }
        .filter-group {
            display: flex;
            align-items: center;
            gap: 1rem;
            flex-wrap: wrap;
        }
        .filter-group label { color: #5D4A36; font-weight: 500; font-size: 0.9rem; }
        .filter-select {
            padding: 0.5rem 1rem;
            border: 1px solid rgba(196, 162, 122, 0.2);
            border-radius: 8px;
            font-size: 0.9rem;
            background: white;
            color: #5D4A36;
        }
        .search-box {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            flex: 1;
            max-width: 300px;
        }
        .search-box i { color: #C4A27A; }
        .search-box input {
            padding: 0.5rem 1rem;
            border: 1px solid rgba(196, 162, 122, 0.2);
            border-radius: 8px;
            width: 100%;
            font-size: 0.9rem;
            color: #5D4A36;
        }

        /* Reservations Grid */
        .reservations-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(380px, 1fr));
            gap: 2rem;
            margin-bottom: 3rem;
        }
        .reservation-card {
            background: white;
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 5px 20px rgba(0,0,0,0.05);
            border: 1px solid rgba(196, 162, 122, 0.2);
            transition: all 0.3s;
            position: relative;
        }
        .reservation-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 35px rgba(139, 107, 77, 0.15);
        }
        .card-header {
            padding: 1rem 1.5rem;
            background: #F8F3EE;
            border-bottom: 1px solid rgba(196, 162, 122, 0.15);
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 0.5rem;
        }
        .booking-number {
            font-weight: 600;
            color: #5D4A36;
            font-size: 0.9rem;
        }
        .booking-number i {
            color: #C4A27A;
            margin-right: 0.3rem;
        }
        .status-badge {
            padding: 0.3rem 1rem;
            border-radius: 30px;
            font-size: 0.75rem;
            font-weight: 600;
        }
        .status-confirmed { background: #d4edda; color: #155724; }
        .status-complete { background: #cce5ff; color: #004085; }
        .status-cancelled { background: #f8d7da; color: #721c24; }
        .card-body { padding: 1.5rem; }
        .room-info {
            display: flex;
            gap: 1rem;
            margin-bottom: 1rem;
        }
        .room-image {
            width: 80px;
            height: 80px;
            border-radius: 12px;
            background-size: cover;
            background-position: center;
            flex-shrink: 0;
            border: 1px solid rgba(196, 162, 122, 0.2);
        }
        .room-details h3 {
            font-family: 'Playfair Display', serif;
            color: #5D4A36;
            font-size: 1.1rem;
            margin-bottom: 0.3rem;
        }
        .room-details p {
            color: #7F8C8D;
            font-size: 0.8rem;
        }
        .booking-dates {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
            margin: 1rem 0;
            padding: 1rem 0;
            border-top: 1px solid rgba(196, 162, 122, 0.15);
            border-bottom: 1px solid rgba(196, 162, 122, 0.15);
        }
        .date-box { text-align: center; }
        .date-label {
            font-size: 0.7rem;
            color: #C4A27A;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        .date-value {
            font-weight: 600;
            color: #5D4A36;
            font-size: 0.9rem;
            margin-top: 0.2rem;
        }
        .booking-details { margin: 1rem 0; }
        .detail-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 0.5rem;
            font-size: 0.85rem;
        }
        .detail-label { color: #7F8C8D; }
        .detail-value { color: #5D4A36; font-weight: 500; }
        .price-total {
            margin-top: 1rem;
            padding-top: 1rem;
            border-top: 2px dashed rgba(196, 162, 122, 0.3);
            display: flex;
            justify-content: space-between;
            font-weight: 700;
            font-size: 1.1rem;
            color: #8B6B4D;
        }
        .card-actions {
            display: flex;
            gap: 0.5rem;
            margin-top: 1rem;
            padding-top: 1rem;
            border-top: 1px solid rgba(196, 162, 122, 0.15);
        }
        .action-btn {
            flex: 1;
            padding: 0.6rem;
            border: none;
            border-radius: 40px;
            font-weight: 500;
            font-size: 0.85rem;
            cursor: pointer;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.3rem;
            text-decoration: none;
        }
        .action-btn.view {
            background: #F8F3EE;
            color: #5D4A36;
            border: 1px solid rgba(196, 162, 122, 0.3);
        }
        .action-btn.view:hover {
            background: #C4A27A;
            color: white;
            transform: translateY(-2px);
        }
        .action-btn.cancel {
            background: #fff3cd;
            color: #856404;
            border: 1px solid #ffeaa7;
        }
        .action-btn.cancel:hover {
            background: #ffc107;
            color: white;
            transform: translateY(-2px);
        }
        .action-btn.extend {
            background: #cce5ff;
            color: #004085;
            border: 1px solid #b8daff;
        }
        .action-btn.extend:hover {
            background: #004085;
            color: white;
            transform: translateY(-2px);
        }

        /* No Results */
        .no-results {
            text-align: center;
            padding: 4rem;
            background: white;
            border-radius: 20px;
            border: 1px solid rgba(196, 162, 122, 0.2);
        }
        .no-results i {
            font-size: 4rem;
            color: #C4A27A;
            margin-bottom: 1rem;
        }
        .no-results h3 { color: #5D4A36; margin-bottom: 0.5rem; }
        .no-results p { color: #7F8C8D; margin-bottom: 1.5rem; }

        /* CTA Section */
        .cta-section {
            background: linear-gradient(135deg, #8B6B4D, #5D4A36);
            border-radius: 25px;
            padding: 3rem;
            text-align: center;
            color: white;
            margin-top: 2rem;
        }
        .cta-section h2 {
            font-family: 'Playfair Display', serif;
            font-size: 1.8rem;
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
            background: white;
            color: #5D4A36;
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
            background: #C4A27A;
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(0,0,0,0.2);
        }

        /* Footer */
        .footer {
            background: #5D4A36;
            color: white;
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
            color: #C4A27A;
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
            color: white;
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
            background: #C4A27A;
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
        .footer-section ul li i { color: #C4A27A; width: 18px; }
        .footer-section ul li a {
            color: white;
            text-decoration: none;
            opacity: 0.8;
            transition: opacity 0.3s;
        }
        .footer-section ul li a:hover { opacity: 1; color: #C4A27A; }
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
        @keyframes fadeIn { from { opacity: 0; } to { opacity: 1; } }

        /* ===== DETAILS MODAL STYLES ===== */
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
        .details-modal.show {
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .details-modal-content {
            background: #ffffff;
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
            background: #ffffff;
            padding: 0.8rem 1.5rem;
            border-bottom: 1px solid #f2e8dd;
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: sticky;
            top: 0;
            z-index: 10;
        }
        .details-modal-header h2 {
            font-family: 'Playfair Display', serif;
            color: #5D4A36;
            font-size: 1.2rem;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            margin: 0;
        }
        .details-modal-header h2 i { color: #8B6B4D; font-size: 1rem; opacity: 0.7; }
        .close-details-modal {
            color: #7F8C8D;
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
            background: #F8F3EE;
            color: #5D4A36;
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
        .modal-slider-dot.active {
            background: #ffffff;
            transform: scale(1.3);
        }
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
            color: #5D4A36;
            font-size: 1rem;
            opacity: 0.8;
        }
        .modal-slider-arrow:hover {
            background: #ffffff;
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
            color: #5D4A36;
            font-size: 1rem;
            font-weight: 600;
            margin-bottom: 0.8rem;
            letter-spacing: 0.3px;
        }
        .modal-room-details p {
            color: #7F8C8D;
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
            color: #5D4A36;
            font-size: 0.85rem;
        }
        .modal-spec i {
            width: 26px;
            height: 26px;
            background: #F8F3EE;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #8B6B4D;
            font-size: 0.8rem;
        }
        .modal-price-section {
            background: #F8F3EE;
            border-radius: 16px;
            padding: 1.2rem;
            text-align: center;
        }
        .modal-price {
            font-size: 2rem;
            font-weight: 700;
            color: #5D4A36;
            line-height: 1.2;
            margin-bottom: 0.3rem;
        }
        .modal-price small {
            font-size: 0.9rem;
            font-weight: 400;
            color: #7F8C8D;
        }
        .modal-print-btn {
            background: linear-gradient(135deg, #8B6B4D, #C4A27A);
            color: #ffffff;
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
            margin-top: 1rem;
        }
        .modal-print-btn:hover {
            background: #5D4A36;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(93, 74, 54, 0.2);
        }

        /* ===== EXTENSION REQUEST MODAL ===== */
        .extension-modal {
            display: none;
            position: fixed;
            z-index: 2001;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.8);
            backdrop-filter: blur(8px);
            animation: fadeIn 0.3s ease;
        }
        .extension-modal.show {
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .extension-modal-content {
            background: #ffffff;
            border-radius: 20px;
            width: 90%;
            max-width: 500px;
            animation: slideUp 0.3s ease;
            position: relative;
        }
        .extension-modal-header {
            background: #ffffff;
            padding: 1rem 1.5rem;
            border-bottom: 1px solid #f2e8dd;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .extension-modal-header h2 {
            font-family: 'Playfair Display', serif;
            color: #5D4A36;
            font-size: 1.2rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        .extension-modal-body { padding: 1.5rem; }
        .extension-form-group { margin-bottom: 1.5rem; }
        .extension-form-group label {
            display: block;
            margin-bottom: 0.5rem;
            color: #5D4A36;
            font-weight: 500;
            font-size: 0.9rem;
        }
        .extension-form-group input,
        .extension-form-group select,
        .extension-form-group textarea {
            width: 100%;
            padding: 0.8rem;
            border: 1px solid #f2e8dd;
            border-radius: 8px;
            font-size: 0.95rem;
            color: #5D4A36;
        }
        .extension-form-group input:focus,
        .extension-form-group select:focus,
        .extension-form-group textarea:focus {
            outline: none;
            border-color: #C4A27A;
            box-shadow: 0 0 0 3px rgba(196, 162, 122, 0.1);
        }
        .extension-info {
            background: #F8F3EE;
            padding: 1rem;
            border-radius: 12px;
            margin-bottom: 1rem;
        }
        .extension-info p {
            margin: 0.5rem 0;
            color: #5D4A36;
            font-size: 0.9rem;
        }
        .extension-info i {
            color: #C4A27A;
            width: 20px;
        }
        .extension-actions {
            display: flex;
            gap: 1rem;
            margin-top: 1.5rem;
        }
        .extension-actions button {
            flex: 1;
            padding: 0.8rem;
            border: none;
            border-radius: 40px;
            font-weight: 600;
            font-size: 0.9rem;
            cursor: pointer;
            transition: all 0.3s;
        }
        .btn-submit {
            background: linear-gradient(135deg, #8B6B4D, #C4A27A);
            color: white;
        }
        .btn-submit:hover {
            background: #5D4A36;
            transform: translateY(-2px);
        }
        .btn-cancel {
            background: #F8F3EE;
            color: #5D4A36;
            border: 1px solid #f2e8dd;
        }
        .btn-cancel:hover {
            background: #C4A27A;
            color: white;
            transform: translateY(-2px);
        }

        /* Responsive */
        @media (max-width: 1200px) {
            .stats-grid { grid-template-columns: repeat(2, 1fr); }
        }
        @media (max-width: 992px) {
            .stats-grid { grid-template-columns: repeat(2, 1fr); }
            .reservations-grid { grid-template-columns: 1fr; }
        }
        @media (max-width: 768px) {
            .page-header-content h1 { font-size: 2.2rem; }
            .stats-grid { grid-template-columns: 1fr; }
            .filter-bar { flex-direction: column; align-items: stretch; }
            .search-box { max-width: none; }
            .hotel-nav { flex-direction: column; gap: 1rem; }
            .nav-links { flex-wrap: wrap; justify-content: center; gap: 1rem; }
            .logo-area { justify-content: center; }
            .footer-content { grid-template-columns: 1fr; text-align: center; }
            .footer-section ul li { justify-content: center; }
            .footer-section .social-links { justify-content: center; }
            .toast-container { max-width: 300px; right: 10px; top: 10px; }
            .modal-room-info { grid-template-columns: 1fr; }
            .modal-image-slider { height: 200px; }
        }
    </style>
</head>
<body>
    <!-- Toast Notification Container -->
    <div id="toastContainer" class="toast-container"></div>

    <!-- Confirm Dialog -->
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

    <!-- Booking Details Modal -->
    <div id="bookingDetailsModal" class="details-modal">
        <div class="details-modal-content">
            <div class="details-modal-header">
                <h2 id="modalRoomTitle"><i class="fas fa-bed"></i> <span>Booking Details</span></h2>
                <span class="close-details-modal" onclick="closeBookingDetailsModal()">&times;</span>
            </div>
            <div class="details-modal-body" id="bookingDetailsBody">
                <!-- Content will be dynamically inserted -->
            </div>
        </div>
    </div>

    <!-- Extension Request Modal -->
    <div id="extensionModal" class="extension-modal">
        <div class="extension-modal-content">
            <div class="extension-modal-header">
                <h2><i class="fas fa-clock"></i> Request Extension</h2>
                <span class="close-details-modal" onclick="closeExtensionModal()">&times;</span>
            </div>
            <div class="extension-modal-body">
                <form id="extensionForm" method="POST" action="request-extension.php">
                    <input type="hidden" name="booking_id" id="ext_booking_id">
                    <div class="extension-info" id="extensionBookingInfo"></div>
                    
                    <div class="extension-form-group">
                        <label><i class="fas fa-calendar-alt"></i> Current Check-out Date</label>
                        <input type="text" id="current_checkout" class="form-control" readonly>
                    </div>
                    
                    <div class="extension-form-group">
                        <label><i class="fas fa-calendar-plus"></i> Requested New Check-out Date *</label>
                        <input type="date" name="requested_check_out" id="requested_check_out" class="form-control" required>
                    </div>
                    
                    <div class="extension-form-group">
                        <label><i class="fas fa-info-circle"></i> Reason for Extension</label>
                        <textarea name="reason" rows="3" class="form-control" placeholder="Please tell us why you need to extend your stay..."></textarea>
                    </div>
                    
                    <div class="extension-actions">
                        <button type="button" class="btn-cancel" onclick="closeExtensionModal()">Cancel</button>
                        <button type="submit" class="btn-submit">Submit Request</button>
                    </div>
                </form>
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
                <a href="dashboard-contact.php">CONTACT</a>
                <a href="#" class="logout-btn" id="logoutBtn"><i class="fas fa-sign-out-alt"></i> LOGOUT</a>
            </div>
        </div>
    </header>

    <!-- Page Header -->
    <div class="page-header">
        <div class="page-header-content">
            <h1>MY RESERVATIONS</h1>
            <div class="breadcrumb">
                <span>HOME</span> <i class="fas fa-chevron-right" style="font-size: 0.8rem; margin: 0 0.5rem;"></i> 
                <span>MY RESERVATIONS</span>
            </div>
        </div>
    </div>

    <!-- Main Container -->
    <div class="reservations-container">
        <!-- Stats Cards -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon"><i class="fas fa-calendar-alt"></i></div>
                <h3>Total Bookings</h3>
                <div class="stat-number"><?php echo $total_bookings; ?></div>
                <div class="stat-label">All time</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon"><i class="fas fa-check-circle"></i></div>
                <h3>Confirmed</h3>
                <div class="stat-number"><?php echo $confirmed; ?></div>
                <div class="stat-label">Upcoming stays</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon"><i class="fas fa-check-double"></i></div>
                <h3>Completed</h3>
                <div class="stat-number"><?php echo $completed; ?></div>
                <div class="stat-label">Past stays</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon"><i class="fas fa-times-circle"></i></div>
                <h3>Cancelled</h3>
                <div class="stat-number"><?php echo $cancelled; ?></div>
                <div class="stat-label">Cancelled bookings</div>
            </div>
        </div>

        <!-- Filter Bar -->
        <div class="filter-bar">
            <div class="filter-group">
                <label>Filter by:</label>
                <select id="statusFilter" class="filter-select" onchange="filterReservations()">
                    <option value="all">All Status</option>
                    <option value="confirmed">Confirmed</option>
                    <option value="complete">Completed</option>
                    <option value="cancelled">Cancelled</option>
                </select>
            </div>
            <div class="search-box">
                <i class="fas fa-search"></i>
                <input type="text" id="searchInput" placeholder="Search by room name or booking #..." onkeyup="filterReservations()">
            </div>
        </div>

        <!-- Reservations Grid -->
        <?php if (empty($reservations)): ?>
            <div class="no-results">
                <i class="fas fa-calendar-times"></i>
                <h3>No Reservations Yet</h3>
                <p>You haven't made any reservations yet. Start your journey with Tuburan 360!</p>
                <a href="rooms.php" class="cta-primary" style="display: inline-block;">Book a Room</a>
            </div>
        <?php else: ?>
            <div class="reservations-grid" id="reservationsGrid">
                <?php foreach ($reservations as $reservation): ?>
                <div class="reservation-card" 
                     data-status="<?php echo $reservation['status']; ?>"
                     data-search="<?php echo strtolower($reservation['room_name'] . ' ' . $reservation['reservation_number']); ?>">
                    
                    <div class="card-header">
                        <span class="booking-number">
                            <i class="fas fa-hashtag"></i> <?php echo htmlspecialchars($reservation['reservation_number']); ?>
                        </span>
                        <span class="status-badge status-<?php echo $reservation['status']; ?>">
                            <?php echo $reservation['status'] == 'complete' ? 'Completed' : ucfirst($reservation['status']); ?>
                        </span>
                    </div>
                    
                    <div class="card-body">
                        <div class="room-info">
                            <div class="room-image" style="background-image: url('<?php echo $reservation['room_image'] ?: 'https://via.placeholder.com/80x80?text=Room'; ?>');"></div>
                            <div class="room-details">
                                <h3><?php echo htmlspecialchars($reservation['room_name']); ?></h3>
                                <p><i class="fas fa-door-open"></i> Room <?php echo $reservation['room_number']; ?></p>
                                <p><i class="fas fa-tag"></i> <?php echo ucfirst($reservation['room_type']); ?></p>
                            </div>
                        </div>
                        
                        <div class="booking-dates">
                            <div class="date-box">
                                <div class="date-label">Check-In</div>
                                <div class="date-value"><?php echo date('M d, Y', strtotime($reservation['check_in_date'])); ?></div>
                            </div>
                            <div class="date-box">
                                <div class="date-label">Check-Out</div>
                                <div class="date-value"><?php echo date('M d, Y', strtotime($reservation['check_out_date'])); ?></div>
                            </div>
                        </div>
                        
                        <div class="booking-details">
                            <div class="detail-row">
                                <span class="detail-label">Nights:</span>
                                <span class="detail-value"><?php echo $reservation['nights']; ?> night(s)</span>
                            </div>
                            <div class="detail-row">
                                <span class="detail-label">Guests:</span>
                                <span class="detail-value"><?php echo $reservation['guests']; ?> guest(s)</span>
                            </div>
                            <div class="detail-row">
                                <span class="detail-label">Payment:</span>
                                <span class="detail-value">
                                    <i class="fas <?php 
                                        echo $reservation['payment_method'] == 'gcash' ? 'fa-mobile-alt' : 
                                            ($reservation['payment_method'] == 'bank_transfer' ? 'fa-university' : 
                                            ($reservation['payment_method'] == 'credit_card' ? 'fa-credit-card' : 'fa-money-bill-wave')); ?>">
                                    </i>
                                    <?php echo ucfirst(str_replace('_', ' ', $reservation['payment_method'] ?? 'cash')); ?>
                                </span>
                            </div>
                            <?php if (!empty($reservation['special_requests'])): ?>
                            <div class="detail-row">
                                <span class="detail-label">Special Request:</span>
                                <span class="detail-value"><?php echo htmlspecialchars(substr($reservation['special_requests'], 0, 50)); ?></span>
                            </div>
                            <?php endif; ?>
                        </div>
                        
                        <div class="price-total">
                            <span>Total Amount:</span>
                            <span>₱<?php echo number_format($reservation['total_amount'], 2); ?></span>
                        </div>
                        
                        <div class="card-actions">
                            <button class="action-btn view" onclick="viewBookingDetails(<?php echo htmlspecialchars(json_encode($reservation)); ?>)">
                                <i class="fas fa-eye"></i> View Details
                            </button>
                            <?php if ($reservation['status'] == 'confirmed'): ?>
                                <button class="action-btn extend" onclick="openExtensionModal(<?php echo $reservation['id']; ?>, '<?php echo $reservation['check_out_date']; ?>')">
                                    <i class="fas fa-clock"></i> Request Extension
                                </button>
                                <button class="action-btn cancel" onclick="requestCancellation(<?php echo $reservation['id']; ?>)">
                                    <i class="fas fa-hourglass-half"></i> Request Cancellation
                                </button>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <!-- CTA Section -->
        <div class="cta-section">
            <h2>Ready for Another Adventure?</h2>
            <p>Experience the breathtaking views and warm hospitality of Tuburan 360 again.</p>
            <div class="cta-buttons">
                <a href="rooms.php" class="cta-primary"><i class="fas fa-bed"></i> Book a Room</a>
                <a href="dashboard-gallery.php" class="cta-primary" style="background: transparent; border: 2px solid white; color: white;"><i class="fas fa-camera"></i> View Gallery</a>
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
            error: 'fa-exclamation-circle'
        };
        
        const titles = {
            success: 'Success',
            error: 'Error'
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

    // Filter reservations
    function filterReservations() {
        const status = document.getElementById('statusFilter').value;
        const searchTerm = document.getElementById('searchInput').value.toLowerCase();
        const cards = document.querySelectorAll('.reservation-card');
        
        cards.forEach(card => {
            const cardStatus = card.dataset.status;
            const cardSearch = card.dataset.search;
            
            const statusMatch = status === 'all' || cardStatus === status;
            const searchMatch = searchTerm === '' || (cardSearch && cardSearch.includes(searchTerm));
            
            card.style.display = (statusMatch && searchMatch) ? '' : 'none';
        });
    }

    // View booking details modal
    let currentSlide = 0;
    let totalSlides = 0;
    let sliderImages = null;
    
    function viewBookingDetails(reservation) {
        let booking;
        if (typeof reservation === 'string') {
            booking = JSON.parse(reservation);
        } else {
            booking = reservation;
        }
        
        const checkIn = new Date(booking.check_in_date);
        const checkOut = new Date(booking.check_out_date);
        const nights = Math.ceil((checkOut - checkIn) / (1000 * 60 * 60 * 24));
        
        let images = [];
        if (booking.all_images) {
            images = booking.all_images.split(',');
        } else if (booking.room_image) {
            images = [booking.room_image];
        } else {
            images = ['https://images.unsplash.com/photo-1566665797739-1674de7a421a'];
        }
        
        let sliderImagesHtml = '';
        let sliderDotsHtml = '';
        images.forEach((img, index) => {
            sliderImagesHtml += `<img src="${img}" alt="Room Image ${index + 1}">`;
            sliderDotsHtml += `<div class="modal-slider-dot ${index === 0 ? 'active' : ''}" onclick="goToSlide(${index})"></div>`;
        });
        
        totalSlides = images.length;
        
        const modalContent = `
            <div class="modal-image-slider">
                <div class="modal-slider-images" id="modalSliderImages">
                    ${sliderImagesHtml}
                </div>
                ${images.length > 1 ? `
                    <div class="modal-slider-arrow left" onclick="changeSlide(-1)">❮</div>
                    <div class="modal-slider-arrow right" onclick="changeSlide(1)">❯</div>
                    <div class="modal-slider-nav" id="modalSliderNav">
                        ${sliderDotsHtml}
                    </div>
                ` : ''}
            </div>
            
            <div class="modal-room-info">
                <div class="modal-room-details">
                    <h3>Booking Information</h3>
                    <div class="modal-specs">
                        <div class="modal-spec">
                            <i class="fas fa-hashtag"></i>
                            <span>Booking #: ${booking.reservation_number}</span>
                        </div>
                        <div class="modal-spec">
                            <i class="fas fa-calendar-alt"></i>
                            <span>Booked on: ${new Date(booking.created_at).toLocaleDateString('en-US', { year: 'numeric', month: 'long', day: 'numeric' })}</span>
                        </div>
                        <div class="modal-spec">
                            <i class="fas fa-info-circle"></i>
                            <span>Status: <span class="status-badge status-${booking.status}" style="display: inline-block; padding: 0.2rem 0.8rem;">${booking.status === 'complete' ? 'Completed' : booking.status.charAt(0).toUpperCase() + booking.status.slice(1)}</span></span>
                        </div>
                    </div>
                    
                    <h3>Room Details</h3>
                    <div class="modal-specs">
                        <div class="modal-spec"><i class="fas fa-bed"></i><span>${booking.room_name}</span></div>
                        <div class="modal-spec"><i class="fas fa-door-open"></i><span>Room ${booking.room_number}</span></div>
                        <div class="modal-spec"><i class="fas fa-tag"></i><span>${booking.room_type.charAt(0).toUpperCase() + booking.room_type.slice(1)}</span></div>
                        <div class="modal-spec"><i class="fas fa-users"></i><span>${booking.guests} Guests</span></div>
                        <div class="modal-spec"><i class="fas fa-ruler-combined"></i><span>${booking.size_sqm} m²</span></div>
                    </div>
                    
                    <h3>Stay Details</h3>
                    <div class="modal-specs">
                        <div class="modal-spec"><i class="fas fa-calendar-check"></i><span>Check-in: ${checkIn.toLocaleDateString('en-US', { year: 'numeric', month: 'long', day: 'numeric' })} (2:00 PM)</span></div>
                        <div class="modal-spec"><i class="fas fa-calendar-times"></i><span>Check-out: ${checkOut.toLocaleDateString('en-US', { year: 'numeric', month: 'long', day: 'numeric' })} (12:00 PM)</span></div>
                        <div class="modal-spec"><i class="fas fa-moon"></i><span>Total Nights: ${nights} night(s)</span></div>
                    </div>
                    
                    <h3>Payment Details</h3>
                    <div class="modal-specs">
                        <div class="modal-spec"><i class="fas fa-money-bill-wave"></i><span>Payment Method: ${booking.payment_method ? booking.payment_method.charAt(0).toUpperCase() + booking.payment_method.slice(1) : 'Cash'}</span></div>
                        <div class="modal-spec"><i class="fas fa-receipt"></i><span>Total Amount: ₱${parseFloat(booking.total_amount).toLocaleString()}</span></div>
                        <div class="modal-spec"><i class="fas fa-tag"></i><span>Rate: ₱${parseFloat(booking.price_per_night).toLocaleString()}/night</span></div>
                    </div>
                    
                    ${booking.special_requests ? `
                    <h3>Special Requests</h3>
                    <p style="background: #f9f3ea; padding: 0.8rem; border-radius: 8px; margin-top: 0.5rem;">
                        <i class="fas fa-comment"></i> ${booking.special_requests}
                    </p>
                    ` : ''}
                </div>
                
                <div class="modal-price-section">
                    <div class="modal-price">₱${parseFloat(booking.total_amount).toLocaleString()}</div>
                    <p>Total amount for ${nights} night(s)</p>
                    <p><small>Rate: ₱${parseFloat(booking.price_per_night).toLocaleString()}/night</small></p>
                    <button class="modal-print-btn" onclick="window.print()">
                        <i class="fas fa-print"></i> Print Receipt
                    </button>
                </div>
            </div>
        `;
        
        document.getElementById('bookingDetailsBody').innerHTML = modalContent;
        document.getElementById('bookingDetailsModal').classList.add('show');
        document.body.style.overflow = 'hidden';
        
        sliderImages = document.getElementById('modalSliderImages');
        currentSlide = 0;
        updateSlider();
    }
    
    function changeSlide(direction) {
        if (totalSlides <= 1) return;
        currentSlide = (currentSlide + direction + totalSlides) % totalSlides;
        updateSlider();
    }
    
    function goToSlide(index) {
        currentSlide = index;
        updateSlider();
    }
    
    function updateSlider() {
        if (sliderImages) {
            sliderImages.style.transform = `translateX(-${currentSlide * 100}%)`;
            const dots = document.querySelectorAll('.modal-slider-dot');
            dots.forEach((dot, idx) => {
                if (idx === currentSlide) {
                    dot.classList.add('active');
                } else {
                    dot.classList.remove('active');
                }
            });
        }
    }
    
    function closeBookingDetailsModal() {
        document.getElementById('bookingDetailsModal').classList.remove('show');
        document.body.style.overflow = 'auto';
    }
    
    // Extension Modal Functions
    function openExtensionModal(bookingId, currentCheckout) {
        document.getElementById('ext_booking_id').value = bookingId;
        document.getElementById('current_checkout').value = currentCheckout;
        
        // Set min date for requested check-out (must be after current check-out)
        const minDate = new Date(currentCheckout);
        minDate.setDate(minDate.getDate() + 1);
        document.getElementById('requested_check_out').min = minDate.toISOString().split('T')[0];
        
        document.getElementById('extensionModal').classList.add('show');
        document.body.style.overflow = 'hidden';
    }
    
    function closeExtensionModal() {
        document.getElementById('extensionModal').classList.remove('show');
        document.body.style.overflow = 'auto';
    }
    
    // Request cancellation for confirmed reservation
    async function requestCancellation(bookingId) {
        const confirmed = await showConfirm({
            title: 'Request Cancellation',
            message: 'Do you want to request cancellation for this booking? Our team will review your request and get back to you.'
        });
        
        if (confirmed) {
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = 'request-cancellation.php';
            
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = 'booking_id';
            input.value = bookingId;
            
            form.appendChild(input);
            document.body.appendChild(form);
            form.submit();
        }
    }
    
    // Close modals on escape key
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            closeBookingDetailsModal();
            closeExtensionModal();
        }
    });
    
    // Close modals when clicking outside
    window.addEventListener('click', function(event) {
        const detailsModal = document.getElementById('bookingDetailsModal');
        const extensionModal = document.getElementById('extensionModal');
        
        if (event.target === detailsModal) {
            closeBookingDetailsModal();
        }
        if (event.target === extensionModal) {
            closeExtensionModal();
        }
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

    // Logo error fallback
    const logoImage = document.querySelector('.logo-image');
    if (logoImage) {
        logoImage.addEventListener('error', function() {
            this.style.display = 'none';
        });
    }
    </script>
</body>
</html>