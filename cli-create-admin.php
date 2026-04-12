<?php
// cli-create-admin.php - Run from command line: php cli-create-admin.php
if (php_sapi_name() !== 'cli') {
    die("This script can only be run from command line\n");
}

require_once 'config/Database.php';

echo "=== Create Admin Account ===\n\n";

// Get input
echo "Enter admin name: ";
$name = trim(fgets(STDIN));

echo "Enter admin email: ";
$email = trim(fgets(STDIN));

echo "Enter admin password: ";
system('stty -echo');
$password = trim(fgets(STDIN));
system('stty echo');
echo "\n";

// Validate
if (empty($name) || empty($email) || empty($password)) {
    die("All fields are required!\n");
}

if (strlen($password) < 6) {
    die("Password must be at least 6 characters!\n");
}

// Connect to database
$database = new Database();
$db = $database->getConnection();

// Check if email exists
$check = $db->prepare("SELECT id FROM users WHERE email = ?");
$check->execute([$email]);
if ($check->fetch()) {
    die("Email already exists!\n");
}

// Hash password and insert
$hashed_password = password_hash($password, PASSWORD_DEFAULT);
$query = "INSERT INTO users (full_name, email, phone, password, role) VALUES (?, ?, ?, ?, 'admin')";
$stmt = $db->prepare($query);
$phone = ''; // Optional

if ($stmt->execute([$name, $email, $phone, $hashed_password])) {
    echo "\n✅ Admin account created successfully!\n";
    echo "Email: $email\n";
} else {
    echo "❌ Failed to create admin account\n";
}
?>