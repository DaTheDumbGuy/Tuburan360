<?php
// admin-rooms.php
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

// First, check if special_rates column exists, if not add it
try {
    $checkColumn = $pdo->query("SHOW COLUMNS FROM rooms LIKE 'special_rates'");
    if ($checkColumn->rowCount() == 0) {
        $pdo->exec("ALTER TABLE rooms ADD COLUMN special_rates TEXT NULL AFTER amenities");
    }
} catch(PDOException $e) {
    // Column might already exist or other error
}

// ========== GET USER COUNT FOR SIDEBAR BADGE ==========
try {
    $user_count_stmt = $pdo->query("SELECT COUNT(*) FROM users WHERE role != 'admin' OR role IS NULL");
    $total_users = $user_count_stmt->fetchColumn();
} catch(PDOException $e) {
    $total_users = 0;
}

$pending_users = 0;
try {
    $columns = $pdo->query("SHOW COLUMNS FROM users LIKE 'status'");
    if ($columns->rowCount() > 0) {
        $pending_users_stmt = $pdo->query("SELECT COUNT(*) FROM users WHERE status = 'pending' AND (role != 'admin' OR role IS NULL)");
        $pending_users = $pending_users_stmt->fetchColumn();
    }
} catch(PDOException $e) {}

try {
    $columns = $pdo->query("SHOW COLUMNS FROM users LIKE 'email_verified'");
    if ($columns->rowCount() > 0) {
        $unverified_stmt = $pdo->query("SELECT COUNT(*) FROM users WHERE email_verified = 0 AND (role != 'admin' OR role IS NULL)");
        $unverified_users = $unverified_stmt->fetchColumn();
        $pending_users = max($pending_users, $unverified_users);
    }
} catch(PDOException $e) {}

// ========== GET BOOKING STATS FOR ROOMS ==========
// Get count of active bookings for each room
try {
    $booking_counts = $pdo->query("
        SELECT room_id, COUNT(*) as active_bookings 
        FROM reservations 
        WHERE status IN ('confirmed', 'pending')
        GROUP BY room_id
    ")->fetchAll(PDO::FETCH_KEY_PAIR);
} catch(PDOException $e) {
    $booking_counts = [];
}

// Handle room addition/edition/deletion
$message = '';
$message_type = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        // Add new room
        if ($_POST['action'] === 'add_room') {
            try {
                $special_rates = [];
                if (isset($_POST['weekend_rate']) && $_POST['weekend_rate'] == 1) {
                    $special_rates['weekend'] = ['enabled' => true, 'label' => 'Weekend Rate Available', 'description' => 'Special weekend rates apply'];
                }
                if (isset($_POST['holiday_rate']) && $_POST['holiday_rate'] == 1) {
                    $special_rates['holiday'] = ['enabled' => true, 'label' => 'Holiday Rate Available', 'description' => 'Special holiday rates apply'];
                }
                if (isset($_POST['long_stay']) && $_POST['long_stay'] == 1) {
                    $special_rates['long_stay'] = ['enabled' => true, 'label' => 'Long Stay Discount', 'description' => 'Discount for stays of 3+ nights'];
                }
                if (isset($_POST['early_bird']) && $_POST['early_bird'] == 1) {
                    $special_rates['early_bird'] = ['enabled' => true, 'label' => 'Early Bird Special', 'description' => '10% off when booking 30 days in advance'];
                }
                
                $special_rates_json = !empty($special_rates) ? json_encode($special_rates) : null;
                
                $stmt = $pdo->prepare("INSERT INTO rooms (room_number, room_name, room_type, description, capacity, price_per_night, amenities, special_rates, size_sqm, is_available) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                $stmt->execute([
                    $_POST['room_number'],
                    $_POST['room_name'],
                    $_POST['room_type'],
                    $_POST['description'],
                    $_POST['capacity'],
                    $_POST['price_per_night'],
                    $_POST['amenities'] ?? '',
                    $special_rates_json,
                    $_POST['size_sqm'],
                    isset($_POST['is_available']) ? 1 : 0
                ]);
                
                $room_id = $pdo->lastInsertId();
                
                if (!empty($_FILES['room_images']['name'][0])) {
                    $upload_dir = 'uploads/rooms/';
                    if (!file_exists($upload_dir)) mkdir($upload_dir, 0777, true);
                    
                    $is_primary = true;
                    foreach ($_FILES['room_images']['tmp_name'] as $key => $tmp_name) {
                        if ($_FILES['room_images']['error'][$key] === 0) {
                            $file_name = time() . '_' . $_FILES['room_images']['name'][$key];
                            $file_path = $upload_dir . $file_name;
                            
                            if (move_uploaded_file($tmp_name, $file_path)) {
                                $img_stmt = $pdo->prepare("INSERT INTO room_images (room_id, image_url, is_primary) VALUES (?, ?, ?)");
                                $img_stmt->execute([$room_id, $file_path, $is_primary ? 1 : 0]);
                                $is_primary = false;
                            }
                        }
                    }
                }
                
                $_SESSION['message'] = "Room added successfully!";
                $_SESSION['message_type'] = "success";
                header('Location: admin-rooms.php');
                exit();
                
            } catch(PDOException $e) {
                $_SESSION['message'] = "Error adding room: " . $e->getMessage();
                $_SESSION['message_type'] = "error";
                header('Location: admin-rooms.php');
                exit();
            }
        }
        
        // Edit room
        if ($_POST['action'] === 'edit_room') {
            try {
                $special_rates = [];
                if (isset($_POST['weekend_rate']) && $_POST['weekend_rate'] == 1) {
                    $special_rates['weekend'] = ['enabled' => true, 'label' => 'Weekend Rate Available', 'description' => 'Special weekend rates apply'];
                }
                if (isset($_POST['holiday_rate']) && $_POST['holiday_rate'] == 1) {
                    $special_rates['holiday'] = ['enabled' => true, 'label' => 'Holiday Rate Available', 'description' => 'Special holiday rates apply'];
                }
                if (isset($_POST['long_stay']) && $_POST['long_stay'] == 1) {
                    $special_rates['long_stay'] = ['enabled' => true, 'label' => 'Long Stay Discount', 'description' => 'Discount for stays of 3+ nights'];
                }
                if (isset($_POST['early_bird']) && $_POST['early_bird'] == 1) {
                    $special_rates['early_bird'] = ['enabled' => true, 'label' => 'Early Bird Special', 'description' => '10% off when booking 30 days in advance'];
                }
                
                $special_rates_json = !empty($special_rates) ? json_encode($special_rates) : null;
                
                $stmt = $pdo->prepare("UPDATE rooms SET room_number=?, room_name=?, room_type=?, description=?, capacity=?, price_per_night=?, amenities=?, special_rates=?, size_sqm=?, is_available=? WHERE id=?");
                $stmt->execute([
                    $_POST['room_number'],
                    $_POST['room_name'],
                    $_POST['room_type'],
                    $_POST['description'],
                    $_POST['capacity'],
                    $_POST['price_per_night'],
                    $_POST['amenities'] ?? '',
                    $special_rates_json,
                    $_POST['size_sqm'],
                    isset($_POST['is_available']) ? 1 : 0,
                    $_POST['room_id']
                ]);
                
                if (!empty($_FILES['room_images']['name'][0])) {
                    $upload_dir = 'uploads/rooms/';
                    if (!file_exists($upload_dir)) mkdir($upload_dir, 0777, true);
                    
                    foreach ($_FILES['room_images']['tmp_name'] as $key => $tmp_name) {
                        if ($_FILES['room_images']['error'][$key] === 0) {
                            $file_name = time() . '_' . $_FILES['room_images']['name'][$key];
                            $file_path = $upload_dir . $file_name;
                            
                            if (move_uploaded_file($tmp_name, $file_path)) {
                                $img_stmt = $pdo->prepare("INSERT INTO room_images (room_id, image_url, is_primary) VALUES (?, ?, 0)");
                                $img_stmt->execute([$_POST['room_id'], $file_path]);
                            }
                        }
                    }
                }
                
                $_SESSION['message'] = "Room updated successfully!";
                $_SESSION['message_type'] = "success";
                header('Location: admin-rooms.php');
                exit();
                
            } catch(PDOException $e) {
                $_SESSION['message'] = "Error updating room: " . $e->getMessage();
                $_SESSION['message_type'] = "error";
                header('Location: admin-rooms.php');
                exit();
            }
        }
        
        // Toggle room availability (mark as available/unavailable)
        if ($_POST['action'] === 'toggle_availability') {
            try {
                $room_id = $_POST['room_id'];
                $new_status = $_POST['is_available'] == 1 ? 1 : 0;
                
                $stmt = $pdo->prepare("UPDATE rooms SET is_available = ? WHERE id = ?");
                $stmt->execute([$new_status, $room_id]);
                
                $_SESSION['message'] = "Room availability updated successfully!";
                $_SESSION['message_type'] = "success";
                header('Location: admin-rooms.php');
                exit();
                
            } catch(PDOException $e) {
                $_SESSION['message'] = "Error updating room availability: " . $e->getMessage();
                $_SESSION['message_type'] = "error";
                header('Location: admin-rooms.php');
                exit();
            }
        }
        
        // Delete room
        if ($_POST['action'] === 'delete_room') {
            try {
                // Check if room has active bookings
                $check_bookings = $pdo->prepare("SELECT COUNT(*) FROM reservations WHERE room_id = ? AND status IN ('confirmed', 'pending')");
                $check_bookings->execute([$_POST['room_id']]);
                $active_bookings = $check_bookings->fetchColumn();
                
                if ($active_bookings > 0) {
                    $_SESSION['message'] = "Cannot delete room with active bookings. Please cancel or complete existing bookings first.";
                    $_SESSION['message_type'] = "error";
                    header('Location: admin-rooms.php');
                    exit();
                }
                
                $img_stmt = $pdo->prepare("SELECT image_url FROM room_images WHERE room_id = ?");
                $img_stmt->execute([$_POST['room_id']]);
                $images = $img_stmt->fetchAll();
                
                foreach ($images as $image) {
                    if (file_exists($image['image_url'])) unlink($image['image_url']);
                }
                
                $stmt = $pdo->prepare("DELETE FROM rooms WHERE id = ?");
                $stmt->execute([$_POST['room_id']]);
                
                $_SESSION['message'] = "Room deleted successfully!";
                $_SESSION['message_type'] = "success";
                header('Location: admin-rooms.php');
                exit();
                
            } catch(PDOException $e) {
                $_SESSION['message'] = "Error deleting room: " . $e->getMessage();
                $_SESSION['message_type'] = "error";
                header('Location: admin-rooms.php');
                exit();
            }
        }
        
        // Upload images
        if ($_POST['action'] === 'upload_images') {
            try {
                $room_id = $_POST['room_id'];
                $upload_dir = 'uploads/rooms/';
                
                if (!file_exists($upload_dir)) mkdir($upload_dir, 0777, true);
                
                $uploaded = 0;
                foreach ($_FILES['room_images']['tmp_name'] as $key => $tmp_name) {
                    if ($_FILES['room_images']['error'][$key] === 0) {
                        $file_name = time() . '_' . $_FILES['room_images']['name'][$key];
                        $file_path = $upload_dir . $file_name;
                        
                        if (move_uploaded_file($tmp_name, $file_path)) {
                            $img_stmt = $pdo->prepare("INSERT INTO room_images (room_id, image_url, is_primary) VALUES (?, ?, 0)");
                            $img_stmt->execute([$room_id, $file_path]);
                            $uploaded++;
                        }
                    }
                }
                
                $_SESSION['message'] = "$uploaded image(s) uploaded successfully!";
                $_SESSION['message_type'] = "success";
                header('Location: admin-rooms.php');
                exit();
                
            } catch(PDOException $e) {
                $_SESSION['message'] = "Error uploading images: " . $e->getMessage();
                $_SESSION['message_type'] = "error";
                header('Location: admin-rooms.php');
                exit();
            }
        }
        
        // Set primary image
        if ($_POST['action'] === 'set_primary_image') {
            try {
                $pdo->prepare("UPDATE room_images SET is_primary = 0 WHERE room_id = ?")->execute([$_POST['room_id']]);
                $pdo->prepare("UPDATE room_images SET is_primary = 1 WHERE id = ?")->execute([$_POST['image_id']]);
                
                $_SESSION['message'] = "Primary image updated!";
                $_SESSION['message_type'] = "success";
                header('Location: admin-rooms.php');
                exit();
                
            } catch(PDOException $e) {
                $_SESSION['message'] = "Error updating primary image: " . $e->getMessage();
                $_SESSION['message_type'] = "error";
                header('Location: admin-rooms.php');
                exit();
            }
        }
        
        // Delete image
        if ($_POST['action'] === 'delete_image') {
            try {
                $img_stmt = $pdo->prepare("SELECT image_url FROM room_images WHERE id = ?");
                $img_stmt->execute([$_POST['image_id']]);
                $image = $img_stmt->fetch();
                
                if (file_exists($image['image_url'])) unlink($image['image_url']);
                
                $pdo->prepare("DELETE FROM room_images WHERE id = ?")->execute([$_POST['image_id']]);
                
                $_SESSION['message'] = "Image deleted successfully!";
                $_SESSION['message_type'] = "success";
                header('Location: admin-rooms.php');
                exit();
                
            } catch(PDOException $e) {
                $_SESSION['message'] = "Error deleting image: " . $e->getMessage();
                $_SESSION['message_type'] = "error";
                header('Location: admin-rooms.php');
                exit();
            }
        }
    }
}

// Get session messages if they exist
if (isset($_SESSION['message'])) {
    $message = $_SESSION['message'];
    $message_type = $_SESSION['message_type'];
    unset($_SESSION['message']);
    unset($_SESSION['message_type']);
}

// Get all rooms with their primary image and booking counts
$rooms = $pdo->query("
    SELECT r.*, 
           (SELECT image_url FROM room_images WHERE room_id = r.id AND is_primary = 1 LIMIT 1) as primary_image,
           (SELECT COUNT(*) FROM room_images WHERE room_id = r.id) as image_count,
           (SELECT COUNT(*) FROM reservations WHERE room_id = r.id AND status IN ('confirmed', 'pending')) as active_bookings
    FROM rooms r
    ORDER BY r.room_number
")->fetchAll();

$room_types = $pdo->query("SELECT DISTINCT room_type FROM rooms ORDER BY room_type")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin · Room Management</title>
    <link rel="icon" type="image/png" href="img/logo.png">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Inter', sans-serif; }
        :root {
            --brown-50: #fdf8f3; --brown-100: #f9f3ea; --brown-200: #f2e8dd;
            --brown-300: #e2d9cb; --brown-400: #d9c3a6; --brown-500: #b7a483;
            --brown-600: #b48b5a; --brown-700: #8B6B4D; --brown-800: #5D4A36;
            --gray-50: #f9fafb; --gray-100: #f3f4f6; --gray-200: #e5e7eb;
            --danger: #ef4444; --danger-dark: #dc2626; --success: #10b981;
            --warning: #f59e0b; --info: #3b82f6; --orange: #f97316;
            --sidebar-width: 280px;
        }
        body { background: var(--gray-50); min-height: 100vh; display: flex; }
        .sidebar { width: var(--sidebar-width); background: white; position: fixed; left: 0; top: 0; bottom: 0; overflow-y: auto; transition: all 0.3s ease; z-index: 1000; box-shadow: 2px 0 20px rgba(139, 107, 77, 0.08); border-right: 1px solid var(--brown-200); }
        .sidebar-header { padding: 2rem 1.5rem; border-bottom: 1px solid var(--brown-200); display: flex; align-items: center; gap: 12px; }
        .sidebar-logo { width: 45px; height: 45px; border-radius: 12px; overflow: hidden; }
        .sidebar-logo img { width: 100%; height: 100%; object-fit: cover; }
        .sidebar-header h2 { font-size: 1.3rem; font-weight: 700; color: var(--brown-800); line-height: 1.2; }
        .sidebar-header span { font-size: 0.7rem; color: var(--brown-500); display: block; font-weight: 400; }
        .nav-menu { padding: 1.5rem 0; }
        .nav-item { list-style: none; }
        .nav-link { display: flex; align-items: center; gap: 1rem; padding: 0.8rem 1.5rem; color: var(--brown-600); text-decoration: none; transition: all 0.3s; margin: 0.2rem 0.8rem; border-radius: 10px; font-weight: 500; }
        .nav-link:hover { background: var(--brown-100); color: var(--brown-800); }
        .nav-link.active { background: var(--brown-100); color: var(--brown-800); border-left: 3px solid var(--brown-600); }
        .nav-link i { width: 24px; font-size: 1.2rem; color: var(--brown-500); }
        .nav-link .badge { background: var(--brown-200); color: var(--brown-700); padding: 0.2rem 0.6rem; border-radius: 20px; font-size: 0.7rem; font-weight: 600; }
        .nav-divider { height: 1px; background: var(--brown-200); margin: 1rem 1.5rem; }
        .main-content { flex: 1; margin-left: var(--sidebar-width); padding: 2rem; transition: all 0.3s ease; }
        .top-bar { background: white; border-radius: 16px; padding: 1rem 2rem; margin-bottom: 2rem; display: flex; justify-content: space-between; align-items: center; box-shadow: 0 2px 10px rgba(139, 107, 77, 0.05); border: 1px solid var(--brown-200); }
        .page-title h1 { color: var(--brown-800); font-size: 1.3rem; font-weight: 600; display: flex; align-items: center; gap: 10px; }
        .top-bar-actions { display: flex; align-items: center; gap: 1rem; }
        .date-display { background: var(--brown-50); padding: 0.5rem 1.5rem; border-radius: 40px; color: var(--brown-700); font-size: 0.9rem; display: flex; align-items: center; gap: 8px; border: 1px solid var(--brown-200); }
        .btn { padding: 0.6rem 1.2rem; border-radius: 8px; text-decoration: none; font-weight: 500; transition: all 0.3s; display: inline-flex; align-items: center; gap: 0.5rem; border: none; cursor: pointer; font-size: 0.9rem; }
        .btn-primary { background: var(--brown-600); color: white; }
        .btn-primary:hover { background: var(--brown-700); transform: translateY(-2px); }
        .btn-secondary { background: var(--brown-100); color: var(--brown-800); border: 1px solid var(--brown-200); }
        .btn-secondary:hover { background: var(--brown-200); transform: translateY(-2px); }
        .btn-danger { background: white; color: var(--danger); border: 1px solid var(--brown-200); }
        .btn-danger:hover { background: #fee2e2; border-color: var(--danger); transform: translateY(-2px); }
        .btn-warning { background: var(--warning); color: white; }
        .btn-warning:hover { background: #ea580c; transform: translateY(-2px); }
        .alert { padding: 1rem 1.5rem; border-radius: 12px; margin-bottom: 2rem; display: flex; align-items: center; gap: 10px; border-left: 4px solid; background: white; border: 1px solid var(--brown-200); animation: slideIn 0.3s ease; }
        .alert-success { border-left-color: var(--success); background: #f0fdf4; }
        .alert-error { border-left-color: var(--danger); background: #fef2f2; }
        @keyframes slideIn { from { transform: translateY(-20px); opacity: 0; } to { transform: translateY(0); opacity: 1; } }
        
        /* Rooms Grid */
        .rooms-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(350px, 1fr)); gap: 1.5rem; margin-top: 2rem; }
        .room-card { background: white; border-radius: 16px; overflow: hidden; border: 1px solid var(--brown-200); transition: all 0.3s; position: relative; }
        .room-card:hover { transform: translateY(-5px); box-shadow: 0 8px 20px rgba(139, 107, 77, 0.1); }
        .room-card.blocked { opacity: 0.7; position: relative; }
        .room-card.blocked::after { content: 'UNAVAILABLE'; position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); background: rgba(0,0,0,0.8); color: white; padding: 0.3rem 1rem; border-radius: 30px; font-size: 0.8rem; font-weight: 600; z-index: 10; white-space: nowrap; }
        .room-image { height: 200px; background-size: cover; background-position: center; position: relative; }
        .room-status { position: absolute; top: 1rem; right: 1rem; padding: 0.3rem 1rem; border-radius: 40px; font-size: 0.8rem; font-weight: 500; z-index: 2; }
        .status-available { background: #d4edda; color: #155724; }
        .status-unavailable { background: #f8d7da; color: #721c24; }
        .active-bookings-badge { position: absolute; bottom: 1rem; right: 1rem; background: rgba(0,0,0,0.7); color: white; padding: 0.2rem 0.8rem; border-radius: 20px; font-size: 0.7rem; backdrop-filter: blur(4px); }
        .image-count { position: absolute; bottom: 1rem; left: 1rem; background: rgba(0,0,0,0.6); color: white; padding: 0.3rem 1rem; border-radius: 40px; font-size: 0.8rem; backdrop-filter: blur(5px); }
        .room-content { padding: 1.5rem; }
        .room-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.5rem; }
        .room-number { font-size: 0.85rem; color: var(--brown-500); font-weight: 600; background: var(--brown-100); padding: 0.2rem 0.8rem; border-radius: 40px; }
        .room-type { background: var(--brown-100); padding: 0.2rem 0.8rem; border-radius: 40px; font-size: 0.8rem; color: var(--brown-700); text-transform: capitalize; }
        .room-name { font-size: 1.2rem; font-weight: 600; color: var(--brown-800); margin-bottom: 0.8rem; }
        .room-details { display: grid; grid-template-columns: repeat(2, 1fr); gap: 0.5rem; margin: 1rem 0; font-size: 0.9rem; color: var(--brown-600); }
        .room-details i { color: var(--brown-500); width: 20px; }
        .room-price { font-size: 1.4rem; font-weight: 700; color: var(--brown-800); margin: 1rem 0; }
        .room-price small { font-size: 0.85rem; font-weight: 400; color: var(--brown-500); }
        .special-rates-badge { display: flex; flex-wrap: wrap; gap: 0.5rem; margin: 1rem 0; }
        .rate-badge { background: var(--brown-100); color: var(--brown-700); padding: 0.3rem 0.8rem; border-radius: 40px; font-size: 0.75rem; display: inline-flex; align-items: center; gap: 0.3rem; border: 1px solid var(--brown-200); }
        .room-actions { display: flex; gap: 0.5rem; margin-top: 1rem; flex-wrap: wrap; }
        .room-actions button, .room-actions a { flex: 1; padding: 0.6rem; border: none; border-radius: 8px; cursor: pointer; font-weight: 500; transition: all 0.3s; text-align: center; text-decoration: none; font-size: 0.85rem; }
        
        /* Modal Styles */
        .modal { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1000; overflow-y: auto; padding: 2rem; }
        .modal-content { background: white; max-width: 800px; margin: 2rem auto; padding: 2rem; border-radius: 24px; position: relative; border: 1px solid var(--brown-200); animation: modalSlideIn 0.3s ease; }
        @keyframes modalSlideIn { from { transform: translateY(-50px); opacity: 0; } to { transform: translateY(0); opacity: 1; } }
        .modal-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem; padding-bottom: 1rem; border-bottom: 1px solid var(--brown-200); }
        .modal-header h2 { color: var(--brown-800); font-size: 1.3rem; display: flex; align-items: center; gap: 0.5rem; }
        .close-modal { font-size: 1.5rem; cursor: pointer; color: var(--brown-400); transition: all 0.3s; width: 36px; height: 36px; display: flex; align-items: center; justify-content: center; border-radius: 50%; }
        .close-modal:hover { background: var(--brown-100); color: var(--brown-600); }
        
        /* Form Styles */
        .form-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 1rem; }
        .form-group { margin-bottom: 1rem; }
        .form-group.full-width { grid-column: span 2; }
        .form-group label { display: block; margin-bottom: 0.5rem; color: var(--brown-800); font-weight: 500; font-size: 0.9rem; }
        .form-group label i { color: var(--brown-500); margin-right: 0.5rem; }
        .form-control { width: 100%; padding: 0.8rem; border: 1px solid var(--brown-200); border-radius: 8px; font-size: 0.95rem; transition: all 0.3s; color: var(--brown-800); }
        .form-control:focus { outline: none; border-color: var(--brown-400); box-shadow: 0 0 0 3px rgba(180, 139, 90, 0.1); }
        textarea.form-control { resize: vertical; min-height: 80px; }
        .checkbox-group { display: flex; align-items: center; gap: 0.5rem; margin-top: 0.5rem; }
        .checkbox-group input[type="checkbox"] { width: 18px; height: 18px; accent-color: var(--brown-600); }
        
        /* Special Rates Section */
        .special-rates-section { background: var(--brown-50); padding: 1.5rem; border-radius: 12px; margin: 1rem 0; border: 1px solid var(--brown-200); }
        .special-rates-section h3 { color: var(--brown-800); margin-bottom: 1rem; font-size: 1.1rem; display: flex; align-items: center; gap: 0.5rem; }
        .rates-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 1rem; }
        .rate-checkbox { display: flex; align-items: center; gap: 0.8rem; padding: 0.8rem; background: white; border-radius: 8px; border: 1px solid var(--brown-200); }
        .rate-checkbox input[type="checkbox"] { width: 18px; height: 18px; accent-color: var(--brown-600); }
        .rate-checkbox label { font-weight: 500; color: var(--brown-700); font-size: 0.9rem; flex: 1; }
        .rate-checkbox small { color: var(--brown-500); font-size: 0.75rem; }
        
        /* Image Gallery */
        .image-gallery { display: grid; grid-template-columns: repeat(auto-fill, minmax(150px, 1fr)); gap: 1rem; margin: 1rem 0; }
        .gallery-item { position: relative; border-radius: 8px; overflow: hidden; aspect-ratio: 1; border: 1px solid var(--brown-200); }
        .gallery-item img { width: 100%; height: 100%; object-fit: cover; }
        .gallery-item-overlay { position: absolute; top: 0; left: 0; right: 0; bottom: 0; background: rgba(0,0,0,0.7); display: flex; flex-direction: column; justify-content: center; align-items: center; gap: 0.5rem; opacity: 0; transition: opacity 0.3s; }
        .gallery-item:hover .gallery-item-overlay { opacity: 1; }
        .gallery-item-overlay button { padding: 0.4rem 1rem; border: none; border-radius: 6px; cursor: pointer; font-size: 0.8rem; font-weight: 500; width: 80%; }
        .primary-badge { position: absolute; top: 0.5rem; left: 0.5rem; background: var(--success); color: white; padding: 0.2rem 0.8rem; border-radius: 40px; font-size: 0.7rem; font-weight: 500; }
        
        .menu-toggle { display: none; position: fixed; top: 1rem; left: 1rem; z-index: 1001; background: white; border: 1px solid var(--brown-200); padding: 0.5rem 1rem; border-radius: 8px; color: var(--brown-700); cursor: pointer; font-size: 1.2rem; }
        
        @media (max-width: 1024px) { .sidebar { transform: translateX(-100%); } .sidebar.show { transform: translateX(0); } .main-content { margin-left: 0; } .menu-toggle { display: block; } }
        @media (max-width: 768px) { .main-content { padding: 1rem; padding-top: 4rem; } .top-bar { flex-direction: column; gap: 1rem; text-align: center; } .form-grid { grid-template-columns: 1fr; } .form-group.full-width { grid-column: span 1; } .rates-grid { grid-template-columns: 1fr; } .rooms-grid { grid-template-columns: 1fr; } .modal-content { padding: 1.5rem; margin: 1rem; } .room-actions { flex-direction: column; } }
    </style>
</head>
<body>
    <button class="menu-toggle" id="menuToggle" onclick="toggleSidebar()"><i class="fas fa-bars"></i></button>

    <div class="sidebar" id="sidebar">
        <div class="sidebar-header">
            <div class="sidebar-logo"><img src="img/logo.png" alt="Tuburan 360 Logo" onerror="this.style.display='none'; this.parentElement.innerHTML='<i class=\'fas fa-mountain\' style=\'font-size: 2rem; color: var(--brown-600);\'></i>';"></div>
            <h2>TUBURAN 360 <span>Admin Panel</span></h2>
        </div>
        <ul class="nav-menu">
            <li class="nav-item"><a href="admin-dashboard.php" class="nav-link"><i class="fas fa-home"></i><span>Dashboard</span></a></li>
            <li class="nav-item"><a href="admin-bookings.php" class="nav-link"><i class="fas fa-calendar-check"></i><span>Bookings</span></a></li>
            <li class="nav-item"><a href="admin-rooms.php" class="nav-link active"><i class="fas fa-bed"></i><span>Rooms</span></a></li>
            <li class="nav-item"><a href="admin-room-gallery.php" class="nav-link"><i class="fas fa-images"></i><span>Room Gallery</span></a></li>
            <li class="nav-item"><a href="admin-users.php" class="nav-link"><i class="fas fa-users"></i><span>Users</span><?php if ($pending_users > 0): ?><span class="badge" style="background: var(--orange);"><?php echo $total_users; ?> (<?php echo $pending_users; ?> pending)</span><?php else: ?><span class="badge"><?php echo $total_users; ?></span><?php endif; ?></a></li>
            <div class="nav-divider"></div>
            <li class="nav-item"><a href="logout.php" class="nav-link" style="color: var(--danger);"><i class="fas fa-sign-out-alt" style="color: var(--danger);"></i><span>Logout</span></a></li>
        </ul>
    </div>

    <div class="main-content">
        <div class="top-bar">
            <div class="page-title">
                <h1><i class="fas fa-bed"></i> Room Management</h1>
            </div>
            <div class="top-bar-actions">
                <div class="date-display"><i class="fas fa-calendar-alt"></i><?php echo date('l, F j, Y'); ?></div>
                <a href="admin-dashboard.php" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Dashboard</a>
                <button class="btn btn-primary" onclick="openModal('addRoomModal')"><i class="fas fa-plus"></i> Add Room</button>
            </div>
        </div>

        <?php if ($message): ?>
            <div class="alert alert-<?php echo $message_type; ?>">
                <i class="fas <?php echo $message_type == 'success' ? 'fa-check-circle' : 'fa-exclamation-circle'; ?>"></i>
                <?php echo $message; ?>
            </div>
        <?php endif; ?>

        <div class="rooms-grid">
            <?php foreach ($rooms as $room): 
                $has_active_bookings = $room['active_bookings'] > 0;
                $is_available = $room['is_available'] == 1 && !$has_active_bookings;
            ?>
            <div class="room-card <?php echo !$is_available ? 'blocked' : ''; ?>">
                <div class="room-image" style="background-image: url('<?php echo $room['primary_image'] ?: 'https://via.placeholder.com/400x300?text=No+Image'; ?>');">
                    <span class="room-status status-<?php echo $is_available ? 'available' : 'unavailable'; ?>">
                        <?php echo $is_available ? 'Available' : ($has_active_bookings ? 'Booked' : 'Unavailable'); ?>
                    </span>
                    <?php if ($room['image_count'] > 0): ?>
                    <span class="image-count"><i class="fas fa-images"></i> <?php echo $room['image_count']; ?></span>
                    <?php endif; ?>
                    <?php if ($has_active_bookings): ?>
                    <span class="active-bookings-badge"><i class="fas fa-calendar-check"></i> <?php echo $room['active_bookings']; ?> active booking(s)</span>
                    <?php endif; ?>
                </div>
                <div class="room-content">
                    <div class="room-header">
                        <span class="room-number">Room <?php echo $room['room_number']; ?></span>
                        <span class="room-type"><?php echo ucfirst($room['room_type']); ?></span>
                    </div>
                    <h3 class="room-name"><?php echo htmlspecialchars($room['room_name']); ?></h3>
                    <div class="room-details">
                        <span><i class="fas fa-users"></i> <?php echo $room['capacity']; ?> guests</span>
                        <span><i class="fas fa-ruler-combined"></i> <?php echo $room['size_sqm']; ?> m²</span>
                    </div>
                    <?php if (!empty($room['special_rates'])): $special_rates = json_decode($room['special_rates'], true); if (!empty($special_rates)): ?>
                    <div class="special-rates-badge">
                        <?php foreach ($special_rates as $rate): if (isset($rate['enabled']) && $rate['enabled']): ?>
                        <span class="rate-badge"><i class="fas fa-tag"></i> <?php echo htmlspecialchars($rate['label']); ?></span>
                        <?php endif; endforeach; ?>
                    </div>
                    <?php endif; endif; ?>
                    <div class="room-price">₱<?php echo number_format($room['price_per_night']); ?> <small>/night</small></div>
                    <div class="room-actions">
                        <button class="btn btn-secondary" onclick="editRoom(<?php echo $room['id']; ?>)"><i class="fas fa-edit"></i> Edit</button>
                        <button class="btn btn-secondary" onclick="manageImages(<?php echo $room['id']; ?>)"><i class="fas fa-images"></i> Images</button>
                        <?php if (!$has_active_bookings): ?>
                            <button class="btn btn-danger" onclick="deleteRoom(<?php echo $room['id']; ?>, '<?php echo htmlspecialchars($room['room_name']); ?>')"><i class="fas fa-trash"></i> Delete</button>
                        <?php else: ?>
                            <button class="btn btn-danger" disabled style="opacity:0.5; cursor:not-allowed;" title="Cannot delete room with active bookings"><i class="fas fa-ban"></i> Has Bookings</button>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Add Room Modal -->
    <div id="addRoomModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2><i class="fas fa-plus-circle"></i> Add New Room</h2>
                <span class="close-modal" onclick="closeModal('addRoomModal')">&times;</span>
            </div>
            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="action" value="add_room">
                <div class="form-grid">
                    <div class="form-group"><label><i class="fas fa-hashtag"></i> Room Number</label><input type="text" name="room_number" class="form-control" required placeholder="e.g., 101, 202A"></div>
                    <div class="form-group"><label><i class="fas fa-tag"></i> Room Name</label><input type="text" name="room_name" class="form-control" required placeholder="e.g., Garden View Deluxe"></div>
                    <div class="form-group"><label><i class="fas fa-layer-group"></i> Room Type</label>
                        <select name="room_type" class="form-control" required>
                            <option value="">Select Type</option>
                            <option value="standard">Standard</option>
                            <option value="superior">Superior</option>
                            <option value="deluxe">Deluxe</option>
                            <option value="suite">Suite</option>
                            <option value="family">Family</option>
                            <option value="barkada">Barkada</option>
                            <option value="attic">Attic</option>
                            <option value="camper van">Camper Van</option>
                        </select>
                    </div>
                    <div class="form-group"><label><i class="fas fa-users"></i> Capacity</label><input type="number" name="capacity" class="form-control" required min="1" value="2"></div>
                    <div class="form-group"><label><i class="fas fa-money-bill"></i> Price per Night (₱)</label><input type="number" name="price_per_night" class="form-control" required min="0" step="100" value="2500"></div>
                    <div class="form-group"><label><i class="fas fa-ruler-combined"></i> Size (m²)</label><input type="number" name="size_sqm" class="form-control" required min="10" value="25"></div>
                    <div class="form-group"><div class="checkbox-group"><input type="checkbox" name="is_available" id="is_available" checked><label for="is_available">Room is available for booking</label></div></div>
                    <div class="form-group full-width"><label><i class="fas fa-align-left"></i> Description</label><textarea name="description" class="form-control" required placeholder="Describe the room, its features, and what makes it special..."></textarea></div>
                    <div class="form-group full-width"><div class="special-rates-section"><h3><i class="fas fa-tags"></i> Special Rates & Promotions</h3><p style="color: var(--brown-500); margin-bottom: 1rem; font-size: 0.85rem;">Check the boxes to enable special rates that will be displayed to users</p><div class="rates-grid"><div class="rate-checkbox"><input type="checkbox" name="weekend_rate" id="weekend_rate" value="1"><label for="weekend_rate">Weekend Rate Available</label><small>Fri-Sun</small></div><div class="rate-checkbox"><input type="checkbox" name="holiday_rate" id="holiday_rate" value="1"><label for="holiday_rate">Holiday Rate Available</label><small>Special holidays</small></div><div class="rate-checkbox"><input type="checkbox" name="long_stay" id="long_stay" value="1"><label for="long_stay">Long Stay Discount</label><small>3+ nights</small></div><div class="rate-checkbox"><input type="checkbox" name="early_bird" id="early_bird" value="1"><label for="early_bird">Early Bird Special</label><small>30 days advance</small></div></div></div></div>
                    <div class="form-group full-width"><label><i class="fas fa-images"></i> Room Images</label><input type="file" name="room_images[]" multiple accept="image/*" class="form-control"><small style="color: var(--brown-500);">You can select multiple images. The first image will be set as primary.</small></div>
                </div>
                <button type="submit" class="btn btn-primary" style="width: 100%; margin-top: 1rem; padding: 1rem;"><i class="fas fa-save"></i> Save Room</button>
            </form>
        </div>
    </div>

    <!-- Edit Room Modal -->
    <div id="editRoomModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2><i class="fas fa-edit"></i> Edit Room</h2>
                <span class="close-modal" onclick="closeModal('editRoomModal')">&times;</span>
            </div>
            <form method="POST" enctype="multipart/form-data" id="editRoomForm">
                <input type="hidden" name="action" value="edit_room">
                <input type="hidden" name="room_id" id="edit_room_id">
                <div class="form-grid" id="editRoomFields"></div>
                <button type="submit" class="btn btn-primary" style="width: 100%; margin-top: 1rem; padding: 1rem;"><i class="fas fa-save"></i> Update Room</button>
            </form>
        </div>
    </div>

    <!-- Manage Images Modal -->
    <div id="imageModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2><i class="fas fa-images"></i> Manage Room Images</h2>
                <span class="close-modal" onclick="closeModal('imageModal')">&times;</span>
            </div>
            <div id="imageGallery"></div>
            <form method="POST" enctype="multipart/form-data" style="margin-top: 2rem;">
                <input type="hidden" name="action" value="upload_images">
                <input type="hidden" name="room_id" id="image_room_id">
                <div class="form-group"><label><i class="fas fa-upload"></i> Add More Images</label><input type="file" name="room_images[]" multiple accept="image/*" class="form-control"><small style="color: var(--brown-500);">New images will be added to the gallery</small></div>
                <button type="submit" class="btn btn-primary" style="width: 100%; margin-top: 1rem;"><i class="fas fa-upload"></i> Upload Images</button>
            </form>
        </div>
    </div>

    <!-- Hidden Forms -->
    <form id="deleteRoomForm" method="POST" style="display: none;"><input type="hidden" name="action" value="delete_room"><input type="hidden" name="room_id" id="delete_room_id"></form>
    <form id="deleteImageForm" method="POST" style="display: none;"><input type="hidden" name="action" value="delete_image"><input type="hidden" name="image_id" id="delete_image_id"></form>
    <form id="setPrimaryForm" method="POST" style="display: none;"><input type="hidden" name="action" value="set_primary_image"><input type="hidden" name="room_id" id="primary_room_id"><input type="hidden" name="image_id" id="primary_image_id"></form>
    <form id="toggleAvailabilityForm" method="POST" style="display: none;"><input type="hidden" name="action" value="toggle_availability"><input type="hidden" name="room_id" id="toggle_room_id"><input type="hidden" name="is_available" id="toggle_is_available"></form>

    <script>
        const rooms = <?php echo json_encode($rooms); ?>;

        // Modal functions
        function openModal(modalId) {
            document.getElementById(modalId).style.display = 'block';
            document.body.style.overflow = 'hidden';
        }

        function closeModal(modalId) {
            document.getElementById(modalId).style.display = 'none';
            document.body.style.overflow = 'auto';
        }

        // Delete room with confirmation
        function deleteRoom(roomId, roomName) {
            if (confirm(`Delete room "${roomName}"? This action cannot be undone.`)) {
                document.getElementById('delete_room_id').value = roomId;
                document.getElementById('deleteRoomForm').submit();
            }
        }

        function setPrimaryImage(roomId, imageId) {
            if (confirm('Set this as the primary image?')) {
                document.getElementById('primary_room_id').value = roomId;
                document.getElementById('primary_image_id').value = imageId;
                document.getElementById('setPrimaryForm').submit();
            }
        }

        function deleteImage(imageId) {
            if (confirm('Delete this image?')) {
                document.getElementById('delete_image_id').value = imageId;
                document.getElementById('deleteImageForm').submit();
            }
        }

        function editRoom(roomId) {
            const room = rooms.find(r => r.id == roomId);
            if (!room) return;

            let weekendChecked = '', holidayChecked = '', longStayChecked = '', earlyBirdChecked = '';
            if (room.special_rates) {
                try {
                    const rates = JSON.parse(room.special_rates);
                    weekendChecked = rates.weekend && rates.weekend.enabled ? 'checked' : '';
                    holidayChecked = rates.holiday && rates.holiday.enabled ? 'checked' : '';
                    longStayChecked = rates.long_stay && rates.long_stay.enabled ? 'checked' : '';
                    earlyBirdChecked = rates.early_bird && rates.early_bird.enabled ? 'checked' : '';
                } catch(e) {}
            }

            const formFields = `
                <div class="form-group"><label>Room Number</label><input type="text" name="room_number" value="${room.room_number}" class="form-control" required></div>
                <div class="form-group"><label>Room Name</label><input type="text" name="room_name" value="${room.room_name.replace(/"/g, '&quot;')}" class="form-control" required></div>
                <div class="form-group"><label>Room Type</label>
                    <select name="room_type" class="form-control" required>
                        <option value="standard" ${room.room_type == 'standard' ? 'selected' : ''}>Standard</option>
                        <option value="superior" ${room.room_type == 'superior' ? 'selected' : ''}>Superior</option>
                        <option value="deluxe" ${room.room_type == 'deluxe' ? 'selected' : ''}>Deluxe</option>
                        <option value="suite" ${room.room_type == 'suite' ? 'selected' : ''}>Suite</option>
                        <option value="family" ${room.room_type == 'family' ? 'selected' : ''}>Family</option>
                        <option value="barkada" ${room.room_type == 'barkada' ? 'selected' : ''}>Barkada</option>
                        <option value="attic" ${room.room_type == 'attic' ? 'selected' : ''}>Attic</option>
                        <option value="camper van" ${room.room_type == 'camper van' ? 'selected' : ''}>Camper Van</option>
                    </select>
                </div>
                <div class="form-group"><label>Capacity</label><input type="number" name="capacity" value="${room.capacity}" class="form-control" required min="1"></div>
                <div class="form-group"><label>Price per Night</label><input type="number" name="price_per_night" value="${room.price_per_night}" class="form-control" required min="0"></div>
                <div class="form-group"><label>Size (m²)</label><input type="number" name="size_sqm" value="${room.size_sqm}" class="form-control" required min="10"></div>
                <div class="form-group"><div class="checkbox-group"><input type="checkbox" name="is_available" id="edit_is_available" ${room.is_available ? 'checked' : ''}><label for="edit_is_available">Room is available for booking</label></div></div>
                <div class="form-group full-width"><label>Description</label><textarea name="description" class="form-control" required>${room.description.replace(/"/g, '&quot;')}</textarea></div>
                <div class="form-group full-width"><div class="special-rates-section"><h3><i class="fas fa-tags"></i> Special Rates & Promotions</h3><p style="color: var(--brown-500); margin-bottom: 1rem;">Check the boxes to enable special rates</p><div class="rates-grid"><div class="rate-checkbox"><input type="checkbox" name="weekend_rate" id="edit_weekend_rate" value="1" ${weekendChecked}><label for="edit_weekend_rate">Weekend Rate Available</label><small>Fri-Sun</small></div><div class="rate-checkbox"><input type="checkbox" name="holiday_rate" id="edit_holiday_rate" value="1" ${holidayChecked}><label for="edit_holiday_rate">Holiday Rate Available</label><small>Special holidays</small></div><div class="rate-checkbox"><input type="checkbox" name="long_stay" id="edit_long_stay" value="1" ${longStayChecked}><label for="edit_long_stay">Long Stay Discount</label><small>3+ nights</small></div><div class="rate-checkbox"><input type="checkbox" name="early_bird" id="edit_early_bird" value="1" ${earlyBirdChecked}><label for="edit_early_bird">Early Bird Special</label><small>30 days advance</small></div></div></div></div>
                <div class="form-group full-width"><label>Add More Images (optional)</label><input type="file" name="room_images[]" multiple accept="image/*" class="form-control"><small style="color: var(--brown-500);">New images will be added to existing gallery</small></div>
            `;
            document.getElementById('edit_room_id').value = roomId;
            document.getElementById('editRoomFields').innerHTML = formFields;
            openModal('editRoomModal');
        }

        function manageImages(roomId) {
            document.getElementById('image_room_id').value = roomId;
            fetch(`get-room-images.php?room_id=${roomId}`)
                .then(response => response.json())
                .then(images => {
                    let galleryHtml = '<div class="image-gallery">';
                    if (images.length === 0) {
                        galleryHtml = '<p style="text-align: center; color: var(--brown-500); padding: 2rem;">No images uploaded yet.</p>';
                    } else {
                        images.forEach(img => {
                            galleryHtml += `<div class="gallery-item"><img src="${img.image_url}" alt="Room Image">${img.is_primary ? '<span class="primary-badge">Primary</span>' : ''}<div class="gallery-item-overlay">${!img.is_primary ? `<button onclick="setPrimaryImage(${roomId}, ${img.id})" style="background: white; color: var(--brown-800);">Set as Primary</button>` : ''}<button onclick="deleteImage(${img.id})" style="background: var(--danger); color: white;">Delete</button></div></div>`;
                        });
                    }
                    galleryHtml += '</div>';
                    document.getElementById('imageGallery').innerHTML = galleryHtml;
                    openModal('imageModal');
                })
                .catch(error => {
                    document.getElementById('imageGallery').innerHTML = '<p style="text-align: center; color: var(--brown-500); padding: 2rem;">Error loading images.</p>';
                });
        }

        function toggleSidebar() {
            document.getElementById('sidebar').classList.toggle('show');
        }

        // Auto-dismiss alerts
        const alerts = document.querySelectorAll('.alert');
        alerts.forEach(alert => {
            setTimeout(() => {
                alert.style.animation = 'slideIn 0.3s reverse';
                setTimeout(() => alert.remove(), 300);
            }, 5000);
        });

        // Close modals on escape
        window.onclick = function(event) {
            if (event.target.classList.contains('modal')) {
                event.target.style.display = 'none';
                document.body.style.overflow = 'auto';
            }
        }

        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                document.querySelectorAll('.modal').forEach(modal => {
                    modal.style.display = 'none';
                });
                document.body.style.overflow = 'auto';
            }
        });

        document.addEventListener('click', function(event) {
            const sidebar = document.getElementById('sidebar');
            const menuToggle = document.getElementById('menuToggle');
            if (window.innerWidth <= 1024 && sidebar && menuToggle) {
                if (!sidebar.contains(event.target) && !menuToggle.contains(event.target)) {
                    sidebar.classList.remove('show');
                }
            }
        });
    </script>
</body>
</html>