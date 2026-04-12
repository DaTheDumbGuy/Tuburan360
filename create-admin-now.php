<?php
// create-admin-now.php - Run this ONCE, then DELETE
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Database configuration
$host = '127.0.0.1';
$port = '3307';
$dbname = 'booking_system';
$username = 'root';
$password = '';

echo "<!DOCTYPE html>
<html>
<head>
    <title>Creating Admin Account</title>
    <style>
        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(145deg, #e1f0da, #c3e1b5);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0;
            padding: 20px;
        }
        .container {
            background: white;
            padding: 40px;
            border-radius: 30px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
            max-width: 500px;
            width: 100%;
        }
        h1 { color: #2d5a27; margin-bottom: 30px; }
        .success { 
            background: #e1f0da; 
            color: #2d5a27; 
            padding: 20px; 
            border-radius: 15px; 
            border-left: 5px solid #4CAF50;
            margin: 20px 0;
        }
        .error {
            background: #ffebee;
            color: #c62828;
            padding: 20px;
            border-radius: 15px;
            border-left: 5px solid #f44336;
            margin: 20px 0;
        }
        .credentials {
            background: #2d5a27;
            color: white;
            padding: 20px;
            border-radius: 15px;
            font-family: monospace;
            font-size: 18px;
            margin: 20px 0;
            text-align: center;
        }
        .btn {
            background: linear-gradient(135deg, #a6c89b, #b48b5a);
            color: white;
            border: none;
            padding: 15px 30px;
            border-radius: 40px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            margin: 10px 5px;
        }
        .warning {
            background: #fff3cd;
            color: #856404;
            padding: 15px;
            border-radius: 10px;
            margin: 20px 0;
            font-size: 14px;
        }
    </style>
</head>
<body>
    <div class='container'>
        <h1>🔧 Creating Admin Account</h1>";

try {
    $pdo = new PDO("mysql:host=$host;port=$port;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Generate hash for '360admin'
    $plain_password = '360admin';
    $hashed_password = password_hash($plain_password, PASSWORD_DEFAULT);
    
    echo "<div class='success'>✅ Connected to database successfully</div>";
    
    // First, delete any existing admin with this email
    $delete = $pdo->prepare("DELETE FROM users WHERE email = ?");
    $delete->execute(['admin@bookingsystem.com']);
    echo "<div>🗑️ Removed existing admin account (if any)</div>";
    
    // Insert new admin
    $insert = $pdo->prepare("INSERT INTO users (full_name, email, phone, password, role, is_active, created_at) VALUES (?, ?, ?, ?, 'admin', 1, NOW())");
    
    $result = $insert->execute([
        'System Administrator',
        'admin@bookingsystem.com',
        '+1234567890',
        $hashed_password
    ]);
    
    if ($result) {
        echo "<div class='success'>✅ New admin account created successfully!</div>";
        
        // Verify the password works
        $check = $pdo->prepare("SELECT password FROM users WHERE email = ?");
        $check->execute(['admin@bookingsystem.com']);
        $admin = $check->fetch();
        
        if (password_verify('360admin', $admin['password'])) {
            echo "<div class='credentials'>";
            echo "<div style='margin-bottom: 15px;'>🎉 ADMIN LOGIN CREDENTIALS:</div>";
            echo "<div>📧 <strong>Email:</strong> admin@bookingsystem.com</div>";
            echo "<div>🔑 <strong>Password:</strong> 360admin</div>";
            echo "<div>👑 <strong>Role:</strong> admin</div>";
            echo "</div>";
            
            echo "<div style='text-align: center;'>";
            echo "<a href='login.php' class='btn'>🔓 Go to Login Page</a>";
            echo "<a href='admin-dashboard.php' class='btn'>📊 Go to Admin Dashboard</a>";
            echo "</div>";
        } else {
            echo "<div class='error'>❌ Password verification failed! Something went wrong.</div>";
        }
    } else {
        echo "<div class='error'>❌ Failed to create admin account</div>";
    }
    
    // Show all admins in database
    $admins = $pdo->query("SELECT id, full_name, email, role, LEFT(password, 30) as hash_preview FROM users WHERE role = 'admin'");
    if ($admins->rowCount() > 0) {
        echo "<div class='warning'>";
        echo "<strong>Current Admin Accounts:</strong><br>";
        foreach ($admins as $admin) {
            echo "• {$admin['full_name']} - {$admin['email']} (Hash: {$admin['hash_preview']}...)<br>";
        }
        echo "</div>";
    }
    
} catch(PDOException $e) {
    echo "<div class='error'>❌ Database Error: " . $e->getMessage() . "</div>";
}

echo "<div class='warning'>
        <strong>⚠️ IMPORTANT:</strong><br>
        1. Remember your login: <strong>admin@bookingsystem.com</strong> / <strong>360admin</strong><br>
        2. Delete this file (<strong>create-admin-now.php</strong>) immediately after logging in!<br>
        3. If login still doesn't work, check your login.php file
      </div>";
?>
    </div>
</body>
</html>