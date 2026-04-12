<?php
// create-admin.php - RUN THIS ONCE THEN DELETE IT!
require_once 'config/Database.php';
require_once 'config/User.php';

// Only allow access from localhost for security
if ($_SERVER['REMOTE_ADDR'] !== '127.0.0.1' && $_SERVER['REMOTE_ADDR'] !== '::1') {
    die('Access denied');
}

$database = new Database();
$db = $database->getConnection();

// Admin details - CHANGE THESE
$full_name = 'System Administrator';
$email = 'admin@bookingsystem.com';
$phone = '+1234567890';
$password = 'Admin@123'; // Change this to your desired password
$role = 'admin';

// Check if admin already exists
$check = $db->prepare("SELECT id FROM users WHERE email = ?");
$check->execute([$email]);
if ($check->fetch()) {
    die("Admin account already exists!");
}

// Hash password
$hashed_password = password_hash($password, PASSWORD_DEFAULT);

// Insert admin
$query = "INSERT INTO users (full_name, email, phone, password, role) VALUES (?, ?, ?, ?, ?)";
$stmt = $db->prepare($query);

if ($stmt->execute([$full_name, $email, $phone, $hashed_password, $role])) {
    echo "✅ Admin account created successfully!<br>";
    echo "Email: $email<br>";
    echo "Password: $password<br>";
    echo "<br><strong>⚠️ IMPORTANT: Delete this file now!</strong>";
} else {
    echo "❌ Failed to create admin account";
}
?>