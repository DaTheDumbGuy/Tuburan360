<?php
// hash-generator.php - Run once, then delete
echo "<h2>Generate Hash for '360admin'</h2>";

$password = '360admin';
$hash = password_hash($password, PASSWORD_DEFAULT);

echo "Password: <strong>360admin</strong><br>";
echo "Hash: <code style='background: #2d5a27; color: #e1f0da; padding: 10px; display: block; margin: 10px 0; word-break: break-all;'>" . $hash . "</code><br>";
echo "Hash length: " . strlen($hash) . " characters<br><br>";

echo "<h3>Copy this SQL:</h3>";
echo "<textarea style='width: 100%; height: 200px; font-family: monospace; padding: 10px;' readonly>";
echo "DELETE FROM users WHERE email = 'admin@bookingsystem.com';

INSERT INTO users (full_name, email, phone, password, role, is_active, created_at) 
VALUES (
    'System Administrator',
    'admin@bookingsystem.com',
    '+1234567890',
    '$hash',
    'admin',
    1,
    NOW()
);";
echo "</textarea>";

echo "<p style='color: red;'><strong>⚠️ Delete this file after copying the hash!</strong></p>";
?>
<style>
    body { font-family: Arial; padding: 20px; background: #f0f7ed; }
    textarea { background: #2d5a27; color: #e1f0da; border-radius: 10px; }
</style>