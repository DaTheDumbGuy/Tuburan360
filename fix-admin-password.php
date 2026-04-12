<?php
// fix-admin-password.php - Run this ONCE then DELETE
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h2>🔧 Fixing Admin Password</h2>";

$host = '127.0.0.1';
$port = '3307';
$dbname = 'booking_system';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;port=$port;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "✅ Database connected<br><br>";
    
    // Show current admin record
    $stmt = $pdo->query("SELECT id, full_name, email, role, password FROM users WHERE id = 2 OR email = 'admin@bookingsystem.com'");
    $admin = $stmt->fetch();
    
    echo "<h3>Current Admin Record:</h3>";
    echo "<pre>";
    print_r($admin);
    echo "</pre>";
    
    // Generate proper hash for '360admin'
    $plain_password = '360admin';
    $hashed_password = password_hash($plain_password, PASSWORD_DEFAULT);
    
    echo "<p>Generated new hash: <code>" . htmlspecialchars($hashed_password) . "</code></p>";
    echo "<p>Hash length: " . strlen($hashed_password) . " characters</p><br>";
    
    // Update the admin password with proper hash
    $update = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
    $result = $update->execute([$hashed_password, $admin['id']]);
    
    if ($result) {
        echo "<p style='color: green; font-size: 18px;'>✅ Admin password updated successfully!</p>";
        
        // Verify the new password
        $verify = $pdo->prepare("SELECT password FROM users WHERE id = ?");
        $verify->execute([$admin['id']]);
        $new_admin = $verify->fetch();
        
        if (password_verify('360admin', $new_admin['password'])) {
            echo "<p style='color: green; font-size: 18px;'>✅ VERIFICATION SUCCESSFUL! Password '360admin' now works!</p>";
        } else {
            echo "<p style='color: red; font-size: 18px;'>❌ Verification failed - something went wrong</p>";
        }
    } else {
        echo "<p style='color: red;'>❌ Update failed</p>";
    }
    
    echo "<p style='color: red; margin-top: 30px;'><strong>⚠️ IMPORTANT: Delete this file (fix-admin-password.php) now!</strong></p>";
    
} catch(PDOException $e) {
    echo "<p style='color: red;'>❌ Error: " . $e->getMessage() . "</p>";
}
?>

<style>
    body {
        font-family: Arial, sans-serif;
        max-width: 800px;
        margin: 50px auto;
        padding: 30px;
        background: #f0f7ed;
        border-radius: 20px;
    }
    pre {
        background: white;
        padding: 15px;
        border-radius: 10px;
        border: 1px solid #a6c89b;
    }
    code {
        background: #e1f0da;
        padding: 5px;
        border-radius: 5px;
        word-break: break-all;
    }
</style>