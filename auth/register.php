<?php
// register.php - DEFINITIVE WORKING VERSION
header('Content-Type: application/json');

// Database configuration - USING THE WORKING CONNECTION FROM YOUR TEST
$host = '127.0.0.1';  // Using IP instead of localhost
$port = '3307';        // Your MySQL port from XAMPP
$dbname = 'booking_system';
$username = 'root';
$password = '';        // Empty for XAMPP

// For debugging - log the connection attempt
error_log("Register.php: Attempting connection to $host:$port");

try {
    // Create connection with exact format that worked in tests
    $dsn = "mysql:host=$host;port=$port;dbname=$dbname;charset=utf8mb4";
    $pdo = new PDO($dsn, $username, $password);
    
    // Set PDO to throw exceptions on errors
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    error_log("Register.php: Connection successful!");
    
} catch(PDOException $e) {
    error_log("Register.php: Connection failed - " . $e->getMessage());
    
    // Return clean error message
    echo json_encode([
        'success' => false,
        'message' => 'Database connection failed. Please try again later.'
    ]);
    exit();
}

// Get POST data
$full_name = isset($_POST['full_name']) ? trim($_POST['full_name']) : '';
$email = isset($_POST['email']) ? trim($_POST['email']) : '';
$phone = isset($_POST['phone']) ? trim($_POST['phone']) : '';
$password = isset($_POST['password']) ? $_POST['password'] : '';
$confirm_password = isset($_POST['confirm_password']) ? $_POST['confirm_password'] : '';
$terms = isset($_POST['terms']);

// Validate input
$errors = [];

if (empty($full_name)) {
    $errors[] = 'Full name is required';
}

if (empty($email)) {
    $errors[] = 'Email is required';
} elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors[] = 'Invalid email format';
}

if (empty($password)) {
    $errors[] = 'Password is required';
} elseif (strlen($password) < 6) {
    $errors[] = 'Password must be at least 6 characters';
}

if ($password !== $confirm_password) {
    $errors[] = 'Passwords do not match';
}

if (!$terms) {
    $errors[] = 'You must accept the Terms and Privacy Policy';
}

if (!empty($errors)) {
    echo json_encode([
        'success' => false,
        'message' => implode('<br>', $errors)
    ]);
    exit();
}

// Check if email exists
try {
    $check_stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
    $check_stmt->execute([$email]);
    
    if ($check_stmt->fetch()) {
        echo json_encode([
            'success' => false,
            'message' => 'This email is already registered'
        ]);
        exit();
    }
} catch(PDOException $e) {
    error_log("Register.php: Email check failed - " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Database error occurred'
    ]);
    exit();
}

// Hash password and insert user
$hashed_password = password_hash($password, PASSWORD_DEFAULT);

try {
    $insert_stmt = $pdo->prepare("INSERT INTO users (full_name, email, phone, password) VALUES (?, ?, ?, ?)");
    $result = $insert_stmt->execute([$full_name, $email, $phone, $hashed_password]);
    
    if ($result) {
        echo json_encode([
            'success' => true,
            'message' => 'Registration successful! You can now log in.'
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Registration failed. Please try again.'
        ]);
    }
    
} catch(PDOException $e) {
    error_log("Register.php: Insert failed - " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Registration failed. Please try again.'
    ]);
}
?>