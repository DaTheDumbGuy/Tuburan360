<?php
echo "<h2>🔍 Debugging register.php</h2>";

// Show the current register.php content
$filename = 'register.php';
if (file_exists($filename)) {
    echo "✅ register.php found<br><br>";
    
    // Extract the connection code
    $content = file_get_contents($filename);
    
    // Find the connection lines
    echo "<strong>Connection code in your register.php:</strong><br>";
    echo "<pre style='background: #f4f4f4; padding: 10px; border: 1px solid #ddd;'>";
    
    // Look for host, port, dbname
    $lines = explode("\n", $content);
    foreach ($lines as $line) {
        if (strpos($line, '$host') !== false || 
            strpos($line, '$port') !== false || 
            strpos($line, '$dbname') !== false || 
            strpos($line, 'new PDO') !== false) {
            echo htmlspecialchars($line) . "\n";
        }
    }
    echo "</pre>";
    
} else {
    echo "❌ register.php not found!<br>";
}

// Test direct connection with port 3307
echo "<br><strong>Testing direct connection with port 3307:</strong><br>";
$host = 'localhost';
$port = '3307';
$dbname = 'booking_system';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;port=$port;dbname=$dbname", $username, $password);
    echo "✅ SUCCESS! Connected with port 3307<br>";
} catch(PDOException $e) {
    echo "❌ FAILED: " . $e->getMessage() . "<br>";
}

// Test with different formats
echo "<br><strong>Testing different connection formats:</strong><br>";

// Format 1: localhost (should use port 3306 by default)
try {
    $pdo = new PDO("mysql:host=localhost;dbname=$dbname", $username, $password);
    echo "❌ localhost (default port) - SHOULD FAIL (and it did if you see this)<br>";
} catch(PDOException $e) {
    echo "✅ localhost (default port) - Failed as expected<br>";
}

// Format 2: 127.0.0.1 with port
try {
    $pdo = new PDO("mysql:host=127.0.0.1;port=3307;dbname=$dbname", $username, $password);
    echo "✅ 127.0.0.1:3307 - Connected!<br>";
} catch(PDOException $e) {
    echo "❌ 127.0.0.1:3307 - Failed: " . $e->getMessage() . "<br>";
}
?>