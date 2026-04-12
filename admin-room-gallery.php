<?php
// admin-room-gallery.php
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

// Handle room addition/edition/deletion
$message = '';
$message_type = '';

function uploadImages($files, $room_id, $pdo) {
    $uploaded_images = [];
    $upload_dir = 'uploads/rooms/';
    
    if (!file_exists($upload_dir)) {
        mkdir($upload_dir, 0777, true);
    }
    
    $allowed_types = ['image/jpeg', 'image/png', 'image/jpg', 'image/gif', 'image/webp'];
    $max_size = 5 * 1024 * 1024; // 5MB
    
    $check_stmt = $pdo->prepare("SELECT COUNT(*) FROM room_images WHERE room_id = ?");
    $check_stmt->execute([$room_id]);
    $existing_image_count = $check_stmt->fetchColumn();
    
    foreach ($files['tmp_name'] as $key => $tmp_name) {
        if ($files['error'][$key] === 0) {
            $file_name = $files['name'][$key];
            $file_type = $files['type'][$key];
            $file_size = $files['size'][$key];
            $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
            
            if (!in_array($file_type, $allowed_types)) continue;
            if ($file_size > $max_size) continue;
            
            $new_file_name = time() . '_' . uniqid() . '.' . $file_ext;
            $file_path = $upload_dir . $new_file_name;
            
            if (move_uploaded_file($tmp_name, $file_path)) {
                $uploaded_images[] = $file_path;
            }
        }
    }
    
    if (!empty($uploaded_images)) {
        $is_primary = ($existing_image_count == 0);
        
        foreach ($uploaded_images as $index => $image_path) {
            $set_as_primary = ($is_primary && $index === 0);
            $img_stmt = $pdo->prepare("INSERT INTO room_images (room_id, image_url, is_primary) VALUES (?, ?, ?)");
            $img_stmt->execute([$room_id, $image_path, $set_as_primary ? 1 : 0]);
        }
    }
    
    return count($uploaded_images);
}

function uploadAdditionalImages($files, $room_id, $pdo) {
    $uploaded_images = [];
    $upload_dir = 'uploads/rooms/';
    
    if (!file_exists($upload_dir)) {
        mkdir($upload_dir, 0777, true);
    }
    
    $allowed_types = ['image/jpeg', 'image/png', 'image/jpg', 'image/gif', 'image/webp'];
    $max_size = 5 * 1024 * 1024;
    
    foreach ($files['tmp_name'] as $key => $tmp_name) {
        if ($files['error'][$key] === 0) {
            $file_name = $files['name'][$key];
            $file_type = $files['type'][$key];
            $file_size = $files['size'][$key];
            $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
            
            if (!in_array($file_type, $allowed_types)) continue;
            if ($file_size > $max_size) continue;
            
            $new_file_name = time() . '_' . uniqid() . '.' . $file_ext;
            $file_path = $upload_dir . $new_file_name;
            
            if (move_uploaded_file($tmp_name, $file_path)) {
                $uploaded_images[] = $file_path;
            }
        }
    }
    
    if (!empty($uploaded_images)) {
        foreach ($uploaded_images as $image_path) {
            $img_stmt = $pdo->prepare("INSERT INTO room_images (room_id, image_url, is_primary) VALUES (?, ?, 0)");
            $img_stmt->execute([$room_id, $image_path]);
        }
    }
    
    return count($uploaded_images);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        // Add new room
        if ($_POST['action'] === 'add_room') {
            try {
                $pdo->beginTransaction();
                
                $amenities_list = isset($_POST['amenities_list']) ? array_values(array_filter($_POST['amenities_list'])) : [];
                $amenities_json = !empty($amenities_list) ? json_encode($amenities_list) : null;
                
                $stmt = $pdo->prepare("
                    INSERT INTO rooms (
                        room_number, room_name, room_type, description, capacity, 
                        price_per_night, size_sqm, amenities_list, is_available, created_at
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
                ");
                
                $stmt->execute([
                    $_POST['room_number'],
                    $_POST['room_name'],
                    $_POST['room_type'],
                    $_POST['description'],
                    $_POST['capacity'],
                    $_POST['price_per_night'],
                    $_POST['size_sqm'],
                    $amenities_json,
                    isset($_POST['is_available']) ? 1 : 0
                ]);
                
                $room_id = $pdo->lastInsertId();
                
                if (!empty($_FILES['room_images']['name'][0])) {
                    uploadImages($_FILES['room_images'], $room_id, $pdo);
                }
                
                $pdo->commit();
                
                $_SESSION['message'] = "Room added successfully!";
                $_SESSION['message_type'] = "success";
                
            } catch(PDOException $e) {
                $pdo->rollBack();
                $_SESSION['message'] = "Error adding room: " . $e->getMessage();
                $_SESSION['message_type'] = "error";
            }
            
            header('Location: admin-room-gallery.php');
            exit();
        }
        
        // Edit room
        if ($_POST['action'] === 'edit_room') {
            try {
                $pdo->beginTransaction();
                
                $amenities_list = isset($_POST['amenities_list']) ? array_values(array_filter($_POST['amenities_list'])) : [];
                $amenities_json = !empty($amenities_list) ? json_encode($amenities_list) : null;
                
                $stmt = $pdo->prepare("
                    UPDATE rooms SET 
                        room_number = ?, room_name = ?, room_type = ?, description = ?, 
                        capacity = ?, price_per_night = ?, size_sqm = ?, 
                        amenities_list = ?, is_available = ?
                    WHERE id = ?
                ");
                
                $stmt->execute([
                    $_POST['room_number'],
                    $_POST['room_name'],
                    $_POST['room_type'],
                    $_POST['description'],
                    $_POST['capacity'],
                    $_POST['price_per_night'],
                    $_POST['size_sqm'],
                    $amenities_json,
                    isset($_POST['is_available']) ? 1 : 0,
                    $_POST['room_id']
                ]);
                
                if (!empty($_FILES['room_images']['name'][0])) {
                    uploadAdditionalImages($_FILES['room_images'], $_POST['room_id'], $pdo);
                }
                
                $pdo->commit();
                
                $_SESSION['message'] = "Room updated successfully!";
                $_SESSION['message_type'] = "success";
                
            } catch(PDOException $e) {
                $pdo->rollBack();
                $_SESSION['message'] = "Error updating room: " . $e->getMessage();
                $_SESSION['message_type'] = "error";
            }
            
            header('Location: admin-room-gallery.php');
            exit();
        }
        
        // Add images to existing room
        if ($_POST['action'] === 'add_images') {
            try {
                if (!empty($_FILES['room_images']['name'][0])) {
                    uploadAdditionalImages($_FILES['room_images'], $_POST['room_id'], $pdo);
                    $_SESSION['message'] = "Images uploaded successfully!";
                    $_SESSION['message_type'] = "success";
                } else {
                    $_SESSION['message'] = "No images selected.";
                    $_SESSION['message_type'] = "error";
                }
            } catch(Exception $e) {
                $_SESSION['message'] = "Error uploading images: " . $e->getMessage();
                $_SESSION['message_type'] = "error";
            }
            
            header('Location: admin-room-gallery.php');
            exit();
        }
        
        // Delete room
        if ($_POST['action'] === 'delete_room') {
            try {
                $img_stmt = $pdo->prepare("SELECT image_url FROM room_images WHERE room_id = ?");
                $img_stmt->execute([$_POST['room_id']]);
                $images = $img_stmt->fetchAll();
                
                foreach ($images as $image) {
                    if (file_exists($image['image_url'])) {
                        unlink($image['image_url']);
                    }
                }
                
                $stmt = $pdo->prepare("DELETE FROM rooms WHERE id = ?");
                $stmt->execute([$_POST['room_id']]);
                
                $_SESSION['message'] = "Room deleted successfully!";
                $_SESSION['message_type'] = "success";
                
            } catch(PDOException $e) {
                $_SESSION['message'] = "Error deleting room: " . $e->getMessage();
                $_SESSION['message_type'] = "error";
            }
            
            header('Location: admin-room-gallery.php');
            exit();
        }
        
        // Delete image
        if ($_POST['action'] === 'delete_image') {
            try {
                $img_stmt = $pdo->prepare("SELECT image_url, room_id, is_primary FROM room_images WHERE id = ?");
                $img_stmt->execute([$_POST['image_id']]);
                $image = $img_stmt->fetch();
                
                if ($image) {
                    if (file_exists($image['image_url'])) {
                        unlink($image['image_url']);
                    }
                    
                    $pdo->prepare("DELETE FROM room_images WHERE id = ?")->execute([$_POST['image_id']]);
                    
                    if ($image['is_primary'] == 1) {
                        $remaining_stmt = $pdo->prepare("SELECT id FROM room_images WHERE room_id = ? ORDER BY id LIMIT 1");
                        $remaining_stmt->execute([$image['room_id']]);
                        $remaining = $remaining_stmt->fetch();
                        
                        if ($remaining) {
                            $pdo->prepare("UPDATE room_images SET is_primary = 1 WHERE id = ?")->execute([$remaining['id']]);
                        }
                    }
                }
                
                $_SESSION['message'] = "Image deleted successfully!";
                $_SESSION['message_type'] = "success";
                
            } catch(PDOException $e) {
                $_SESSION['message'] = "Error deleting image: " . $e->getMessage();
                $_SESSION['message_type'] = "error";
            }
            
            header('Location: admin-room-gallery.php');
            exit();
        }
        
        // Set primary image
        if ($_POST['action'] === 'set_primary') {
            try {
                $pdo->prepare("UPDATE room_images SET is_primary = 0 WHERE room_id = ?")->execute([$_POST['room_id']]);
                $pdo->prepare("UPDATE room_images SET is_primary = 1 WHERE id = ?")->execute([$_POST['image_id']]);
                
                $_SESSION['message'] = "Primary image updated!";
                $_SESSION['message_type'] = "success";
                
            } catch(PDOException $e) {
                $_SESSION['message'] = "Error updating primary image: " . $e->getMessage();
                $_SESSION['message_type'] = "error";
            }
            
            header('Location: admin-room-gallery.php');
            exit();
        }
    }
}

// Get all rooms with their images for gallery view
$rooms = $pdo->query("
    SELECT r.*, 
           (SELECT image_url FROM room_images WHERE room_id = r.id AND is_primary = 1 LIMIT 1) as primary_image,
           (SELECT COUNT(*) FROM room_images WHERE room_id = r.id) as image_count
    FROM rooms r
    ORDER BY r.id DESC
")->fetchAll();

// Get session messages
if (isset($_SESSION['message'])) {
    $message = $_SESSION['message'];
    $message_type = $_SESSION['message_type'];
    unset($_SESSION['message']);
    unset($_SESSION['message_type']);
}

// Calculate stats
$total_rooms = count($rooms);
$available_rooms = count(array_filter($rooms, fn($r) => $r['is_available'] == 1));
$unavailable_rooms = $total_rooms - $available_rooms;
$total_images = array_sum(array_column($rooms, 'image_count'));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin · Room Gallery</title>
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
            --danger: #ef4444; --success: #10b981; --orange: #f97316;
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
        .nav-link:hover, .nav-link.active { background: var(--brown-100); color: var(--brown-800); }
        .nav-link.active { border-left: 3px solid var(--brown-600); }
        .nav-link i { width: 24px; font-size: 1.2rem; color: var(--brown-500); }
        .nav-link .badge { background: var(--brown-200); color: var(--brown-700); padding: 0.2rem 0.6rem; border-radius: 20px; font-size: 0.7rem; font-weight: 600; }
        .nav-divider { height: 1px; background: var(--brown-200); margin: 1rem 1.5rem; }
        .main-content { flex: 1; margin-left: var(--sidebar-width); padding: 2rem; transition: all 0.3s ease; }
        .top-bar { background: white; border-radius: 16px; padding: 1rem 2rem; margin-bottom: 2rem; display: flex; justify-content: space-between; align-items: center; box-shadow: 0 2px 10px rgba(139, 107, 77, 0.05); border: 1px solid var(--brown-200); }
        .page-title h1 { color: var(--brown-800); font-size: 1.3rem; font-weight: 600; display: flex; align-items: center; gap: 10px; }
        .page-title .subtitle { font-size: 0.85rem; color: var(--brown-500); margin-top: 0.2rem; }
        .top-bar-actions { display: flex; align-items: center; gap: 1rem; }
        .date-display { background: var(--brown-50); padding: 0.5rem 1.5rem; border-radius: 40px; color: var(--brown-700); font-size: 0.9rem; display: flex; align-items: center; gap: 8px; border: 1px solid var(--brown-200); }
        .btn { padding: 0.6rem 1.2rem; border-radius: 8px; text-decoration: none; font-weight: 500; transition: all 0.3s; display: inline-flex; align-items: center; gap: 0.5rem; border: none; cursor: pointer; font-size: 0.9rem; }
        .btn-primary { background: var(--brown-600); color: white; }
        .btn-primary:hover { background: var(--brown-700); transform: translateY(-2px); }
        .btn-secondary { background: var(--brown-100); color: var(--brown-800); border: 1px solid var(--brown-200); }
        .btn-secondary:hover { background: var(--brown-200); transform: translateY(-2px); }
        .alert { padding: 1rem 1.5rem; border-radius: 12px; margin-bottom: 2rem; display: flex; align-items: center; gap: 10px; border-left: 4px solid; background: white; border: 1px solid var(--brown-200); animation: slideIn 0.3s ease; }
        .alert-success { border-left-color: var(--success); background: #f0fdf4; }
        .alert-error { border-left-color: var(--danger); background: #fef2f2; }
        @keyframes slideIn { from { transform: translateY(-20px); opacity: 0; } to { transform: translateY(0); opacity: 1; } }
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1.5rem; margin-bottom: 2rem; }
        .stat-card { background: white; padding: 1.5rem; border-radius: 16px; border: 1px solid var(--brown-200); display: flex; align-items: center; gap: 1rem; transition: all 0.3s; }
        .stat-card:hover { transform: translateY(-3px); box-shadow: 0 8px 20px rgba(139, 107, 77, 0.1); }
        .stat-icon { width: 50px; height: 50px; background: var(--brown-100); border-radius: 12px; display: flex; align-items: center; justify-content: center; }
        .stat-icon i { font-size: 1.8rem; color: var(--brown-600); }
        .stat-info h3 { color: var(--brown-500); font-size: 0.85rem; margin-bottom: 0.2rem; text-transform: uppercase; }
        .stat-info .number { font-size: 1.8rem; font-weight: 700; color: var(--brown-800); }
        .filter-bar { background: white; padding: 1rem 1.5rem; border-radius: 16px; margin-bottom: 2rem; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem; border: 1px solid var(--brown-200); }
        .filter-select { padding: 0.5rem 1rem; border: 1px solid var(--brown-200); border-radius: 8px; font-size: 0.9rem; background: white; color: var(--brown-800); }
        .search-box { display: flex; align-items: center; gap: 0.5rem; }
        .search-box input { padding: 0.5rem 1rem; border: 1px solid var(--brown-200); border-radius: 8px; width: 250px; }
        .gallery-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(350px, 1fr)); gap: 1.5rem; }
        .gallery-card { background: white; border-radius: 16px; overflow: hidden; border: 1px solid var(--brown-200); transition: all 0.3s; }
        .gallery-card:hover { transform: translateY(-5px); box-shadow: 0 8px 20px rgba(139, 107, 77, 0.1); }
        .card-image { height: 240px; background-size: cover; background-position: center; position: relative; }
        .room-badge { position: absolute; top: 1rem; right: 1rem; padding: 0.4rem 1rem; border-radius: 40px; font-size: 0.8rem; font-weight: 500; z-index: 2; }
        .badge-available { background: var(--success); color: white; }
        .badge-unavailable { background: var(--danger); color: white; }
        .image-count { position: absolute; bottom: 1rem; left: 1rem; background: rgba(0,0,0,0.6); color: white; padding: 0.3rem 1rem; border-radius: 40px; font-size: 0.8rem; }
        .card-content { padding: 1.5rem; }
        .card-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.5rem; }
        .room-number { font-size: 0.85rem; color: var(--brown-500); font-weight: 600; background: var(--brown-100); padding: 0.2rem 0.8rem; border-radius: 40px; }
        .room-type { background: var(--brown-100); padding: 0.2rem 0.8rem; border-radius: 40px; font-size: 0.8rem; color: var(--brown-700); text-transform: capitalize; }
        .room-name { font-size: 1.2rem; font-weight: 600; color: var(--brown-800); margin-bottom: 0.8rem; }
        .room-specs { display: flex; gap: 1rem; margin: 1rem 0; color: var(--brown-600); font-size: 0.9rem; }
        .room-description { color: var(--brown-600); font-size: 0.9rem; line-height: 1.6; margin-bottom: 1rem; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }
        .amenities-list { display: flex; flex-wrap: wrap; gap: 0.5rem; margin: 1rem 0; padding: 0.5rem 0; border-top: 1px solid var(--brown-200); border-bottom: 1px solid var(--brown-200); }
        .amenity-tag { background: var(--brown-100); color: var(--brown-700); padding: 0.2rem 0.8rem; border-radius: 20px; font-size: 0.75rem; display: inline-flex; align-items: center; gap: 0.3rem; }
        .amenity-tag i { font-size: 0.7rem; color: var(--brown-500); }
        .room-price { display: flex; justify-content: space-between; align-items: center; margin: 1rem 0; padding-top: 1rem; border-top: 1px solid var(--brown-200); }
        .price-amount { font-size: 1.4rem; font-weight: 700; color: var(--brown-800); }
        .price-amount small { font-size: 0.85rem; font-weight: 400; color: var(--brown-500); }
        .card-actions { display: flex; gap: 0.5rem; }
        .card-actions button { flex: 1; padding: 0.6rem; border: none; border-radius: 8px; font-weight: 500; cursor: pointer; transition: all 0.3s; font-size: 0.85rem; }
        .action-edit { background: var(--brown-100); color: var(--brown-800); border: 1px solid var(--brown-200); }
        .action-edit:hover { background: var(--brown-200); }
        .action-images { background: var(--brown-600); color: white; }
        .action-images:hover { background: var(--brown-700); }
        .action-delete { background: white; color: var(--danger); border: 1px solid var(--brown-200); }
        .action-delete:hover { background: #fee2e2; border-color: var(--danger); }
        .modal { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1000; overflow-y: auto; padding: 2rem; }
        .modal-content { background: white; max-width: 800px; margin: 2rem auto; padding: 2rem; border-radius: 24px; position: relative; border: 1px solid var(--brown-200); animation: slideUp 0.3s ease; }
        @keyframes slideUp { from { transform: translateY(30px); opacity: 0; } to { transform: translateY(0); opacity: 1; } }
        .modal-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem; padding-bottom: 1rem; border-bottom: 1px solid var(--brown-200); }
        .modal-header h2 { color: var(--brown-800); font-size: 1.3rem; }
        .close-modal { font-size: 1.5rem; cursor: pointer; color: var(--brown-400); transition: all 0.3s; width: 36px; height: 36px; display: flex; align-items: center; justify-content: center; border-radius: 50%; }
        .close-modal:hover { background: var(--brown-100); color: var(--brown-600); }
        .form-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 1rem; }
        .form-group { margin-bottom: 1rem; }
        .form-group.full-width { grid-column: span 2; }
        .form-group label { display: block; margin-bottom: 0.5rem; color: var(--brown-800); font-weight: 500; font-size: 0.9rem; }
        .form-control { width: 100%; padding: 0.8rem; border: 1px solid var(--brown-200); border-radius: 8px; font-size: 0.95rem; transition: all 0.3s; color: var(--brown-800); }
        .form-control:focus { outline: none; border-color: var(--brown-400); box-shadow: 0 0 0 3px rgba(180, 139, 90, 0.1); }
        textarea.form-control { resize: vertical; min-height: 80px; }
        .checkbox-group { display: flex; align-items: center; gap: 0.5rem; margin-top: 0.5rem; }
        .checkbox-group input[type="checkbox"] { width: 18px; height: 18px; accent-color: var(--brown-600); }
        .dynamic-list { background: var(--brown-50); padding: 1rem; border-radius: 12px; margin: 1rem 0; border: 1px solid var(--brown-200); }
        .list-items { display: flex; flex-direction: column; gap: 0.5rem; margin-bottom: 1rem; }
        .list-item { display: flex; align-items: center; gap: 0.5rem; background: white; padding: 0.5rem; border-radius: 8px; border: 1px solid var(--brown-200); }
        .list-item input { flex: 1; border: none; border-radius: 4px; padding: 0.4rem; font-size: 0.9rem; color: var(--brown-800); }
        .list-item input:focus { outline: none; }
        .remove-item { color: var(--danger); cursor: pointer; padding: 0.3rem 0.6rem; border-radius: 6px; transition: all 0.3s; }
        .remove-item:hover { background: #fee2e2; }
        .add-item-btn { background: white; border: 1px dashed var(--brown-300); padding: 0.8rem; border-radius: 8px; width: 100%; cursor: pointer; font-weight: 500; color: var(--brown-600); transition: all 0.3s; }
        .add-item-btn:hover { border-color: var(--brown-600); color: var(--brown-700); }
        .image-gallery { display: grid; grid-template-columns: repeat(auto-fill, minmax(150px, 1fr)); gap: 1rem; margin: 1rem 0; }
        .gallery-item { position: relative; border-radius: 8px; overflow: hidden; aspect-ratio: 1; border: 1px solid var(--brown-200); }
        .gallery-item img { width: 100%; height: 100%; object-fit: cover; }
        .gallery-item-overlay { position: absolute; top: 0; left: 0; right: 0; bottom: 0; background: rgba(0,0,0,0.6); display: flex; flex-direction: column; justify-content: center; align-items: center; gap: 0.5rem; opacity: 0; transition: opacity 0.3s; }
        .gallery-item:hover .gallery-item-overlay { opacity: 1; }
        .gallery-item-overlay button { padding: 0.4rem 1rem; border: none; border-radius: 6px; cursor: pointer; font-size: 0.8rem; font-weight: 500; width: 80%; }
        .primary-badge { position: absolute; top: 0.5rem; left: 0.5rem; background: var(--success); color: white; padding: 0.2rem 0.8rem; border-radius: 40px; font-size: 0.7rem; }
        .empty-state { text-align: center; padding: 3rem; background: white; border-radius: 16px; grid-column: 1 / -1; }
        .menu-toggle { display: none; position: fixed; top: 1rem; left: 1rem; z-index: 1001; background: white; border: 1px solid var(--brown-200); padding: 0.5rem 1rem; border-radius: 8px; cursor: pointer; }
        @media (max-width: 1024px) { .sidebar { transform: translateX(-100%); } .sidebar.show { transform: translateX(0); } .main-content { margin-left: 0; } .menu-toggle { display: block; } }
        @media (max-width: 768px) { .main-content { padding: 1rem; padding-top: 4rem; } .top-bar { flex-direction: column; } .form-grid { grid-template-columns: 1fr; } .form-group.full-width { grid-column: span 1; } .gallery-grid { grid-template-columns: 1fr; } .filter-bar { flex-direction: column; } .search-box input { width: 100%; } }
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
            <li class="nav-item"><a href="admin-rooms.php" class="nav-link"><i class="fas fa-bed"></i><span>Rooms</span></a></li>
            <li class="nav-item"><a href="admin-room-gallery.php" class="nav-link active"><i class="fas fa-images"></i><span>Room Gallery</span></a></li>
            <li class="nav-item"><a href="admin-users.php" class="nav-link"><i class="fas fa-users"></i><span>Users</span>
                <?php if ($pending_users > 0): ?>
                    <span class="badge" style="background: var(--orange);"><?php echo $total_users; ?> (<?php echo $pending_users; ?> pending)</span>
                <?php else: ?>
                    <span class="badge"><?php echo $total_users; ?></span>
                <?php endif; ?>
            </a></li>
            <div class="nav-divider"></div>
            <li class="nav-item"><a href="logout.php" class="nav-link" style="color: var(--danger);"><i class="fas fa-sign-out-alt" style="color: var(--danger);"></i><span>Logout</span></a></li>
        </ul>
    </div>

    <div class="main-content">
        <div class="top-bar">
            <div class="page-title">
                <h1><i class="fas fa-images"></i> Room Gallery Management</h1>
                <div class="subtitle">Browse and manage all rooms in a beautiful gallery view</div>
            </div>
            <div class="top-bar-actions">
                <div class="date-display"><i class="fas fa-calendar-alt"></i> <?php echo date('l, F j, Y'); ?></div>
                <a href="admin-dashboard.php" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Dashboard</a>
                <button class="btn btn-primary" onclick="openModal('addRoomModal')"><i class="fas fa-plus"></i> Add Room</button>
            </div>
        </div>

        <?php if ($message): ?>
            <div class="alert alert-<?php echo $message_type; ?>">
                <i class="fas <?php echo $message_type == 'success' ? 'fa-check-circle' : 'fa-exclamation-circle'; ?>"></i>
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <div class="stats-grid">
            <div class="stat-card"><div class="stat-icon"><i class="fas fa-bed"></i></div><div class="stat-info"><h3>Total Rooms</h3><div class="number"><?php echo $total_rooms; ?></div></div></div>
            <div class="stat-card"><div class="stat-icon"><i class="fas fa-check-circle" style="color: var(--success);"></i></div><div class="stat-info"><h3>Available</h3><div class="number"><?php echo $available_rooms; ?></div></div></div>
            <div class="stat-card"><div class="stat-icon"><i class="fas fa-times-circle" style="color: var(--danger);"></i></div><div class="stat-info"><h3>Unavailable</h3><div class="number"><?php echo $unavailable_rooms; ?></div></div></div>
            <div class="stat-card"><div class="stat-icon"><i class="fas fa-images"></i></div><div class="stat-info"><h3>Total Images</h3><div class="number"><?php echo $total_images; ?></div></div></div>
        </div>

        <div class="filter-bar">
            <div class="filter-group">
                <label>Filter by:</label>
                <select id="typeFilter" class="filter-select" onchange="filterRooms()">
                    <option value="all">All Types</option>
                    <option value="standard">Standard</option>
                    <option value="deluxe">Deluxe</option>
                    <option value="suite">Suite</option>
                    <option value="family">Family</option>
                    <option value="barkada">Barkada</option>
                    <option value="camping">Camping Van</option>
                </select>
                <select id="statusFilter" class="filter-select" onchange="filterRooms()">
                    <option value="all">All Status</option>
                    <option value="available">Available</option>
                    <option value="unavailable">Unavailable</option>
                </select>
            </div>
            <div class="search-box">
                <i class="fas fa-search"></i>
                <input type="text" id="searchInput" placeholder="Search rooms..." onkeyup="filterRooms()">
            </div>
        </div>

        <div class="gallery-grid" id="galleryGrid">
            <?php if (empty($rooms)): ?>
                <div class="empty-state">
                    <i class="fas fa-images" style="font-size: 3rem; color: var(--brown-400); margin-bottom: 1rem;"></i>
                    <h3>No Rooms Found</h3>
                    <p>Get started by adding your first room to the gallery.</p>
                    <button class="btn btn-primary" onclick="openModal('addRoomModal')"><i class="fas fa-plus"></i> Add Room</button>
                </div>
            <?php else: ?>
                <?php foreach ($rooms as $room): 
                    $amenities_list = !empty($room['amenities_list']) ? json_decode($room['amenities_list'], true) : [];
                ?>
                <div class="gallery-card" data-type="<?php echo $room['room_type']; ?>" data-status="<?php echo $room['is_available'] ? 'available' : 'unavailable'; ?>" data-name="<?php echo strtolower($room['room_name']); ?>" data-number="<?php echo $room['room_number']; ?>">
                    <div class="card-image" style="background-image: url('<?php echo $room['primary_image'] ?: 'https://via.placeholder.com/400x300?text=No+Image'; ?>');">
                        <span class="room-badge <?php echo $room['is_available'] ? 'badge-available' : 'badge-unavailable'; ?>"><?php echo $room['is_available'] ? 'Available' : 'Unavailable'; ?></span>
                        <?php if ($room['image_count'] > 0): ?>
                        <span class="image-count"><i class="fas fa-images"></i> <?php echo $room['image_count']; ?> photo<?php echo $room['image_count'] > 1 ? 's' : ''; ?></span>
                        <?php endif; ?>
                    </div>
                    <div class="card-content">
                        <div class="card-header">
                            <span class="room-number">Room <?php echo $room['room_number']; ?></span>
                            <span class="room-type"><?php echo ucfirst($room['room_type']); ?></span>
                        </div>
                        <h3 class="room-name"><?php echo htmlspecialchars($room['room_name']); ?></h3>
                        <div class="room-specs">
                            <span><i class="fas fa-users"></i> <?php echo $room['capacity']; ?> guests</span>
                            <span><i class="fas fa-ruler-combined"></i> <?php echo $room['size_sqm']; ?> m²</span>
                        </div>
                        <div class="room-description"><?php echo htmlspecialchars($room['description']); ?></div>
                        
                        <?php if (!empty($amenities_list)): ?>
                        <div class="amenities-list">
                            <?php foreach ($amenities_list as $amenity): ?>
                                <span class="amenity-tag"><i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($amenity); ?></span>
                            <?php endforeach; ?>
                        </div>
                        <?php endif; ?>
                        
                        <div class="room-price">
                            <span class="price-amount">₱<?php echo number_format($room['price_per_night']); ?> <small>/night</small></span>
                        </div>
                        <div class="card-actions">
                            <button class="action-edit" onclick="editRoom(<?php echo $room['id']; ?>)"><i class="fas fa-edit"></i> Edit</button>
                            <button class="action-images" onclick="manageImages(<?php echo $room['id']; ?>)"><i class="fas fa-images"></i> Images</button>
                            <button class="action-delete" onclick="deleteRoom(<?php echo $room['id']; ?>, '<?php echo addslashes($room['room_name']); ?>')"><i class="fas fa-trash"></i> Delete</button>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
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
                    <div class="form-group"><label>Room Number *</label><input type="text" name="room_number" class="form-control" required placeholder="e.g., 101"></div>
                    <div class="form-group"><label>Room Name *</label><input type="text" name="room_name" class="form-control" required placeholder="e.g., Garden View"></div>
                    <div class="form-group"><label>Room Type *</label>
                        <select name="room_type" class="form-control" required>
                            <option value="">Select Type</option>
                            <option value="standard">Standard</option>
                            <option value="deluxe">Deluxe</option>
                            <option value="suite">Suite</option>
                            <option value="family">Family</option>
                            <option value="barkada">Barkada</option>
                            <option value="camping">Camping Van</option>
                        </select>
                    </div>
                    <div class="form-group"><label>Capacity (Guests) *</label><input type="number" name="capacity" class="form-control" required min="1" value="2"></div>
                    <div class="form-group"><label>Price per Night (₱) *</label><input type="number" name="price_per_night" class="form-control" required min="0" step="100" value="2500"></div>
                    <div class="form-group"><label>Size (m²) *</label><input type="number" name="size_sqm" class="form-control" required min="10" value="25"></div>
                    <div class="form-group"><div class="checkbox-group"><input type="checkbox" name="is_available" id="is_available" checked><label for="is_available">Available for booking</label></div></div>
                    <div class="form-group full-width"><label>Description *</label><textarea name="description" class="form-control" required placeholder="Describe the room..."></textarea></div>
                </div>

                <div class="form-group full-width">
                    <label><i class="fas fa-gem"></i> Amenities List</label>
                    <div class="dynamic-list">
                        <div class="list-items" id="addAmenitiesList">
                            <div class="list-item"><input type="text" name="amenities_list[]" placeholder="e.g., Free WiFi" value="Free WiFi"><span class="remove-item" onclick="removeListItem(this)"><i class="fas fa-times"></i></span></div>
                            <div class="list-item"><input type="text" name="amenities_list[]" placeholder="e.g., Air Conditioning" value="Air Conditioning"><span class="remove-item" onclick="removeListItem(this)"><i class="fas fa-times"></i></span></div>
                            <div class="list-item"><input type="text" name="amenities_list[]" placeholder="e.g., Private Bath" value="Private Bath"><span class="remove-item" onclick="removeListItem(this)"><i class="fas fa-times"></i></span></div>
                        </div>
                        <button type="button" class="add-item-btn" onclick="addAmenityItem('addAmenitiesList')"><i class="fas fa-plus"></i> Add Amenity</button>
                    </div>
                </div>
                
                <div class="form-group full-width">
                    <label><i class="fas fa-images"></i> Room Images</label>
                    <input type="file" name="room_images[]" multiple accept="image/*" class="form-control">
                    <small style="color: var(--brown-500);">Select multiple images. First image becomes primary.</small>
                </div>
                
                <button type="submit" class="btn btn-primary" style="width: 100%; margin-top: 1rem; padding: 1rem;"><i class="fas fa-save"></i> Add Room</button>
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
                <div id="editRoomFields"></div>
                <div class="form-group full-width"><label><i class="fas fa-images"></i> Add More Images</label><input type="file" name="room_images[]" multiple accept="image/*" class="form-control"><small style="color: var(--brown-500);"></small></div>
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
                <input type="hidden" name="action" value="add_images">
                <input type="hidden" name="room_id" id="image_room_id">
                <div class="form-group"><label><i class="fas fa-upload"></i> Add More Images</label><input type="file" name="room_images[]" multiple accept="image/*" class="form-control" required><small style="color: var(--brown-500);">New images will be added as additional photos (not primary).</small></div>
                <button type="submit" class="btn btn-primary" style="width: 100%;"><i class="fas fa-upload"></i> Upload Images</button>
            </form>
        </div>
    </div>

    <form id="deleteRoomForm" method="POST" style="display: none;"><input type="hidden" name="action" value="delete_room"><input type="hidden" name="room_id" id="delete_room_id"></form>
    <form id="deleteImageForm" method="POST" style="display: none;"><input type="hidden" name="action" value="delete_image"><input type="hidden" name="image_id" id="delete_image_id"></form>
    <form id="setPrimaryForm" method="POST" style="display: none;"><input type="hidden" name="action" value="set_primary"><input type="hidden" name="room_id" id="primary_room_id"><input type="hidden" name="image_id" id="primary_image_id"></form>

    <script>
        const rooms = <?php echo json_encode($rooms); ?>;

        function toggleSidebar() {
            document.getElementById('sidebar').classList.toggle('show');
        }

        function openModal(modalId) {
            document.getElementById(modalId).style.display = 'block';
            document.body.style.overflow = 'hidden';
        }

        function closeModal(modalId) {
            document.getElementById(modalId).style.display = 'none';
            document.body.style.overflow = 'auto';
        }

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

        function filterRooms() {
            const typeFilter = document.getElementById('typeFilter').value;
            const statusFilter = document.getElementById('statusFilter').value;
            const searchTerm = document.getElementById('searchInput').value.toLowerCase();
            const cards = document.querySelectorAll('.gallery-card');
            
            cards.forEach(card => {
                const cardType = card.dataset.type;
                const cardStatus = card.dataset.status;
                const cardName = card.dataset.name;
                const cardNumber = card.dataset.number;
                
                const typeMatch = typeFilter === 'all' || cardType === typeFilter;
                const statusMatch = statusFilter === 'all' || cardStatus === statusFilter;
                const searchMatch = searchTerm === '' || cardName.includes(searchTerm) || cardNumber.includes(searchTerm);
                
                card.style.display = (typeMatch && statusMatch && searchMatch) ? 'block' : 'none';
            });
        }

        function addAmenityItem(listId) {
            const list = document.getElementById(listId);
            const newItem = document.createElement('div');
            newItem.className = 'list-item';
            newItem.innerHTML = `<input type="text" name="amenities_list[]" placeholder="Enter amenity"><span class="remove-item" onclick="removeListItem(this)"><i class="fas fa-times"></i></span>`;
            list.appendChild(newItem);
        }

        function removeListItem(element) {
            const listItem = element.closest('.list-item');
            const list = listItem.parentNode;
            if (list.children.length > 1) {
                listItem.remove();
            } else {
                alert('At least one amenity is required');
            }
        }

        function editRoom(roomId) {
            const room = rooms.find(r => r.id == roomId);
            if (!room) return;

            const amenities_list = room.amenities_list ? JSON.parse(room.amenities_list) : [];

            let amenitiesHtml = '';
            if (amenities_list.length > 0) {
                amenities_list.forEach(amenity => {
                    amenitiesHtml += `<div class="list-item"><input type="text" name="amenities_list[]" value="${amenity.replace(/"/g, '&quot;')}"><span class="remove-item" onclick="removeListItem(this)"><i class="fas fa-times"></i></span></div>`;
                });
            } else {
                amenitiesHtml = `<div class="list-item"><input type="text" name="amenities_list[]" placeholder="Enter amenity"><span class="remove-item" onclick="removeListItem(this)"><i class="fas fa-times"></i></span></div>`;
            }

            const formFields = `
                <div class="form-grid">
                    <div class="form-group"><label>Room Number *</label><input type="text" name="room_number" value="${room.room_number}" class="form-control" required></div>
                    <div class="form-group"><label>Room Name *</label><input type="text" name="room_name" value="${room.room_name.replace(/"/g, '&quot;')}" class="form-control" required></div>
                    <div class="form-group"><label>Room Type *</label>
                        <select name="room_type" class="form-control" required>
                            <option value="standard" ${room.room_type == 'standard' ? 'selected' : ''}>Standard</option>
                            <option value="deluxe" ${room.room_type == 'deluxe' ? 'selected' : ''}>Deluxe</option>
                            <option value="suite" ${room.room_type == 'suite' ? 'selected' : ''}>Suite</option>
                            <option value="family" ${room.room_type == 'family' ? 'selected' : ''}>Family</option>
                            <option value="barkada" ${room.room_type == 'barkada' ? 'selected' : ''}>Barkada</option>
                            <option value="camping" ${room.room_type == 'camping' ? 'selected' : ''}>Camping Van</option>
                        </select>
                    </div>
                    <div class="form-group"><label>Capacity (Guests) *</label><input type="number" name="capacity" value="${room.capacity}" class="form-control" required></div>
                    <div class="form-group"><label>Price per Night (₱) *</label><input type="number" name="price_per_night" value="${room.price_per_night}" class="form-control" required></div>
                    <div class="form-group"><label>Size (m²) *</label><input type="number" name="size_sqm" value="${room.size_sqm}" class="form-control" required></div>
                    <div class="form-group"><div class="checkbox-group"><input type="checkbox" name="is_available" id="edit_is_available" ${room.is_available ? 'checked' : ''}><label for="edit_is_available">Available for booking</label></div></div>
                    <div class="form-group full-width"><label>Description *</label><textarea name="description" class="form-control" required>${room.description.replace(/"/g, '&quot;')}</textarea></div>
                </div>
                <div class="form-group full-width">
                    <label><i class="fas fa-gem"></i> Amenities List</label>
                    <div class="dynamic-list">
                        <div class="list-items" id="editAmenitiesList">${amenitiesHtml}</div>
                        <button type="button" class="add-item-btn" onclick="addAmenityItem('editAmenitiesList')"><i class="fas fa-plus"></i> Add Amenity</button>
                    </div>
                </div>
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
                            galleryHtml += `
                                <div class="gallery-item">
                                    <img src="${img.image_url}" alt="Room Image">
                                    ${img.is_primary ? '<span class="primary-badge">Primary</span>' : ''}
                                    <div class="gallery-item-overlay">
                                        ${!img.is_primary ? `<button onclick="setPrimaryImage(${roomId}, ${img.id})" style="background: var(--brown-600); color: white;">Set Primary</button>` : ''}
                                        <button onclick="deleteImage(${img.id})" style="background: var(--danger); color: white;">Delete</button>
                                    </div>
                                </div>
                            `;
                        });
                        galleryHtml += '</div>';
                    }
                    document.getElementById('imageGallery').innerHTML = galleryHtml;
                    openModal('imageModal');
                });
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

        function deleteRoom(roomId, roomName) {
            if (confirm(`Delete room "${roomName}"? This action cannot be undone.`)) {
                document.getElementById('delete_room_id').value = roomId;
                document.getElementById('deleteRoomForm').submit();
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
    </script>
</body>
</html>