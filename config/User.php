<?php
// config/User.php
require_once 'database.php';

class User {
    private $conn;
    private $table = 'users';

    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
    }

    // Register new user
    public function register($data) {
        try {
            // Check if email already exists
            if ($this->emailExists($data['email'])) {
                return ['success' => false, 'message' => 'Email already exists'];
            }

            // Hash password
            $hashed_password = password_hash($data['password'], PASSWORD_BCRYPT);

            $query = "INSERT INTO " . $this->table . " 
                      (full_name, email, phone, password) 
                      VALUES (:full_name, :email, :phone, :password)";

            $stmt = $this->conn->prepare($query);

            // Sanitize inputs
            $full_name = htmlspecialchars(strip_tags($data['full_name']));
            $email = htmlspecialchars(strip_tags($data['email']));
            $phone = htmlspecialchars(strip_tags($data['phone']));

            // Bind parameters
            $stmt->bindParam(':full_name', $full_name);
            $stmt->bindParam(':email', $email);
            $stmt->bindParam(':phone', $phone);
            $stmt->bindParam(':password', $hashed_password);

            if ($stmt->execute()) {
                return [
                    'success' => true, 
                    'message' => 'Registration successful! You can now log in.',
                    'user_id' => $this->conn->lastInsertId()
                ];
            }

            return ['success' => false, 'message' => 'Registration failed'];

        } catch(PDOException $e) {
            error_log("Registration error: " . $e->getMessage());
            return ['success' => false, 'message' => 'An error occurred during registration'];
        }
    }

    // Login user
    public function login($email, $password) {
        try {
            $query = "SELECT id, full_name, email, phone, password 
                      FROM " . $this->table . " 
                      WHERE email = :email AND is_active = 1";

            $stmt = $this->conn->prepare($query);
            $email = htmlspecialchars(strip_tags($email));
            $stmt->bindParam(':email', $email);
            $stmt->execute();

            if ($stmt->rowCount() > 0) {
                $user = $stmt->fetch();

                if (password_verify($password, $user['password'])) {
                    // Update last login
                    $this->updateLastLogin($user['id']);

                    return [
                        'success' => true,
                        'message' => 'Login successful',
                        'user' => [
                            'id' => $user['id'],
                            'name' => $user['full_name'],
                            'email' => $user['email'],
                            'phone' => $user['phone']
                        ]
                    ];
                }
            }

            return ['success' => false, 'message' => 'Invalid email or password'];

        } catch(PDOException $e) {
            error_log("Login error: " . $e->getMessage());
            return ['success' => false, 'message' => 'An error occurred during login'];
        }
    }

    // Check if email exists
    public function emailExists($email) {
        $query = "SELECT id FROM " . $this->table . " WHERE email = :email";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':email', $email);
        $stmt->execute();

        return $stmt->rowCount() > 0;
    }

    // Update last login timestamp
    private function updateLastLogin($user_id) {
        $query = "UPDATE " . $this->table . " SET last_login = NOW() WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $user_id);
        $stmt->execute();
    }

    // Get user by ID
    public function getUserById($user_id) {
        $query = "SELECT id, full_name, email, phone, created_at, last_login 
                  FROM " . $this->table . " 
                  WHERE id = :id AND is_active = 1";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $user_id);
        $stmt->execute();

        if ($stmt->rowCount() > 0) {
            return $stmt->fetch();
        }

        return null;
    }
}
?>