<?php
// config/database.php - SIMPLIFIED WORKING VERSION
class Database {
    private $host = '127.0.0.1';
    private $port = '3307';
    private $db_name = 'booking_system';
    private $username = 'root';
    private $password = '';
    private $conn;

    public function getConnection() {
        try {
            // Create connection
            $dsn = "mysql:host=" . $this->host . ";port=" . $this->port . ";dbname=" . $this->db_name . ";charset=utf8mb4";
            $this->conn = new PDO($dsn, $this->username, $this->password);
            
            // Set attributes
            $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $this->conn->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
            
            return $this->conn;
            
        } catch(PDOException $e) {
            // Log error and return JSON for debugging
            $error_response = [
                'error' => 'Database connection failed',
                'details' => $e->getMessage(),
                'host' => $this->host,
                'port' => $this->port,
                'database' => $this->db_name
            ];
            
            // If this is an AJAX request, return JSON
            if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && 
                strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
                header('Content-Type: application/json');
                echo json_encode($error_response);
                exit();
            }
            
            // Otherwise return null
            return null;
        }
    }
}
?>