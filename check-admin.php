<?php
// test-admin-login.php - Test admin login directly
error_reporting(E_ALL);
ini_set('display_errors', 1);

$host = '127.0.0.1';
$port = '3307';
$dbname = 'booking_system';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;port=$port;dbname=$dbname", $username, $password);
    
    // Get admin
    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->execute(['admin@bookingsystem.com']);
    $admin = $stmt->fetch();
    
    echo "<h2>Admin Login Test</h2>";
    
    if ($admin) {
        echo "✅ Admin found: {$admin['full_name']}<br>";
        echo "Email: {$admin['email']}<br>";
        echo "Role: {$admin['role']}<br>";
        echo "Password hash length: " . strlen($admin['password']) . " chars<br>";
        
        // Test password
        if (password_verify('360admin', $admin['password'])) {
            echo "<p style='color: green; font-size: 20px;'>✅ SUCCESS! Password '360admin' works!</p>";
            echo "<p><a href='login.php' style='background: #a6c89b; padding: 10px 20px; color: white; text-decoration: none; border-radius: 5px;'>Go to Login Page</a></p>";
        } else {
            echo "<p style='color: red; font-size: 20px;'>❌ Password '360admin' does NOT match</p>";
        }
    } else {
        echo "❌ Admin not found";
    }
    
} catch(PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>