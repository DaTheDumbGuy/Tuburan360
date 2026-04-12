<?php
// config/Reservation.php
require_once __DIR__ . '/database.php';
require_once __DIR__ . '/Room.php';

class Reservation {
    private $conn;
    private $table = 'reservations';

    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
    }

    // Create new reservation
    public function create($user_id, $data) {
        try {
            // Start transaction
            $this->conn->beginTransaction();

            // Generate unique reservation number
            $reservation_number = 'TUB' . date('Ymd') . rand(1000, 9999);

            // Calculate total nights and amount using Room class
            $room = new Room();
            $pricing = $room->calculatePrice($data['room_id'], $data['check_in'], $data['check_out']);

            // Check if room is available
            if (!$this->checkAvailability($data['room_id'], $data['check_in'], $data['check_out'])) {
                $this->conn->rollBack();
                return ['success' => false, 'message' => 'Room is not available for these dates'];
            }

            $query = "INSERT INTO " . $this->table . " 
                      (user_id, room_id, reservation_number, check_in_date, check_out_date, 
                       guests, total_nights, total_amount, special_requests, guest_names, contact_phone, payment_method, status) 
                      VALUES 
                      (:user_id, :room_id, :reservation_number, :check_in, :check_out, 
                       :guests, :total_nights, :total_amount, :special_requests, :guest_names, :contact_phone, :payment_method, 'pending')";

            $stmt = $this->conn->prepare($query);
            
            $payment_method = $data['payment_method'] ?? 'cash';
            
            $stmt->bindParam(':user_id', $user_id);
            $stmt->bindParam(':room_id', $data['room_id']);
            $stmt->bindParam(':reservation_number', $reservation_number);
            $stmt->bindParam(':check_in', $data['check_in']);
            $stmt->bindParam(':check_out', $data['check_out']);
            $stmt->bindParam(':guests', $data['guests']);
            $stmt->bindParam(':total_nights', $pricing['total_nights']);
            $stmt->bindParam(':total_amount', $pricing['total_amount']);
            $stmt->bindParam(':special_requests', $data['special_requests']);
            $stmt->bindParam(':guest_names', $data['guest_names']);
            $stmt->bindParam(':contact_phone', $data['contact_phone']);
            $stmt->bindParam(':payment_method', $payment_method);

            if ($stmt->execute()) {
                $this->conn->commit();
                return [
                    'success' => true,
                    'message' => 'Reservation created successfully!',
                    'reservation_id' => $this->conn->lastInsertId(),
                    'reservation_number' => $reservation_number
                ];
            } else {
                $this->conn->rollBack();
                return ['success' => false, 'message' => 'Reservation failed'];
            }
        } catch(PDOException $e) {
            $this->conn->rollBack();
            error_log("Reservation creation error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Error: ' . $e->getMessage()];
        }
    }

    // Check room availability
    public function checkAvailability($room_id, $check_in, $check_out) {
        try {
            $query = "SELECT COUNT(*) as count FROM " . $this->table . " 
                      WHERE room_id = :room_id 
                      AND status IN ('pending', 'confirmed')
                      AND (
                          (check_in_date <= :check_out AND check_out_date >= :check_in)
                      )";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':room_id', $room_id);
            $stmt->bindParam(':check_in', $check_in);
            $stmt->bindParam(':check_out', $check_out);
            $stmt->execute();
            
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            return $result['count'] == 0;
        } catch(PDOException $e) {
            error_log("Check availability error: " . $e->getMessage());
            return false;
        }
    }

    // Get user's reservations
    public function getUserReservations($user_id) {
        try {
            $query = "SELECT r.*, rm.room_number, rm.room_name, rm.room_type, rm.price_per_night,
                      (SELECT image_url FROM room_images WHERE room_id = rm.id AND is_primary = 1 LIMIT 1) as room_image
                      FROM " . $this->table . " r
                      JOIN rooms rm ON r.room_id = rm.id
                      WHERE r.user_id = :user_id
                      ORDER BY r.created_at DESC";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':user_id', $user_id);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch(PDOException $e) {
            error_log("Get user reservations error: " . $e->getMessage());
            return [];
        }
    }

    // Get upcoming reservations
    public function getUpcomingReservations($user_id) {
        try {
            $query = "SELECT r.*, rm.room_number, rm.room_name, rm.room_type, rm.price_per_night,
                      (SELECT image_url FROM room_images WHERE room_id = rm.id AND is_primary = 1 LIMIT 1) as room_image
                      FROM " . $this->table . " r
                      JOIN rooms rm ON r.room_id = rm.id
                      WHERE r.user_id = :user_id 
                      AND r.check_in_date >= CURDATE()
                      AND r.status IN ('pending', 'confirmed')
                      ORDER BY r.check_in_date ASC";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':user_id', $user_id);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch(PDOException $e) {
            error_log("Get upcoming reservations error: " . $e->getMessage());
            return [];
        }
    }

    // Get reservation by ID
    public function getReservation($reservation_id, $user_id) {
        try {
            $query = "SELECT r.*, rm.*, 
                      (SELECT GROUP_CONCAT(image_url) FROM room_images WHERE room_id = rm.id) as room_images
                      FROM " . $this->table . " r
                      JOIN rooms rm ON r.room_id = rm.id
                      WHERE r.id = :id AND r.user_id = :user_id";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':id', $reservation_id);
            $stmt->bindParam(':user_id', $user_id);
            $stmt->execute();
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch(PDOException $e) {
            error_log("Get reservation error: " . $e->getMessage());
            return null;
        }
    }

    // Cancel reservation
    public function cancelReservation($reservation_id, $user_id) {
        try {
            $query = "UPDATE " . $this->table . " 
                      SET status = 'cancelled' 
                      WHERE id = :id AND user_id = :user_id 
                      AND status IN ('pending', 'confirmed')
                      AND check_in_date > DATE_ADD(CURDATE(), INTERVAL 1 DAY)";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':id', $reservation_id);
            $stmt->bindParam(':user_id', $user_id);
            
            if ($stmt->execute() && $stmt->rowCount() > 0) {
                return ['success' => true, 'message' => 'Reservation cancelled successfully'];
            }
            return ['success' => false, 'message' => 'Unable to cancel reservation'];
        } catch(PDOException $e) {
            error_log("Cancel reservation error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Error: ' . $e->getMessage()];
        }
    }

    // Get reservation stats for user
    public function getUserStats($user_id) {
        try {
            $query = "SELECT 
                        COUNT(*) as total,
                        SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
                        SUM(CASE WHEN status = 'confirmed' THEN 1 ELSE 0 END) as confirmed,
                        SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed,
                        SUM(CASE WHEN status = 'cancelled' THEN 1 ELSE 0 END) as cancelled,
                        SUM(CASE WHEN check_in_date >= CURDATE() AND status IN ('pending', 'confirmed') THEN 1 ELSE 0 END) as upcoming
                      FROM " . $this->table . " 
                      WHERE user_id = :user_id";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':user_id', $user_id);
            $stmt->execute();
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$result) {
                return ['total' => 0, 'pending' => 0, 'confirmed' => 0, 'completed' => 0, 'cancelled' => 0, 'upcoming' => 0];
            }
            
            // Ensure all values are set
            return [
                'total' => (int)($result['total'] ?? 0),
                'pending' => (int)($result['pending'] ?? 0),
                'confirmed' => (int)($result['confirmed'] ?? 0),
                'completed' => (int)($result['completed'] ?? 0),
                'cancelled' => (int)($result['cancelled'] ?? 0),
                'upcoming' => (int)($result['upcoming'] ?? 0)
            ];
        } catch(PDOException $e) {
            error_log("Get user stats error: " . $e->getMessage());
            return ['total' => 0, 'pending' => 0, 'confirmed' => 0, 'completed' => 0, 'cancelled' => 0, 'upcoming' => 0];
        }
    }

    // Update reservation status (for admin)
    public function updateStatus($reservation_id, $status) {
        try {
            $query = "UPDATE " . $this->table . " SET status = :status WHERE id = :id";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':status', $status);
            $stmt->bindParam(':id', $reservation_id);
            
            if ($stmt->execute()) {
                return ['success' => true, 'message' => 'Status updated successfully'];
            }
            return ['success' => false, 'message' => 'Update failed'];
        } catch(PDOException $e) {
            error_log("Update status error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Error: ' . $e->getMessage()];
        }
    }

    // Get all reservations (for admin)
    public function getAllReservations() {
        try {
            $query = "SELECT r.*, u.full_name, u.email, u.phone as user_phone,
                      rm.room_name, rm.room_number, rm.price_per_night,
                      (SELECT image_url FROM room_images WHERE room_id = rm.id AND is_primary = 1 LIMIT 1) as room_image
                      FROM " . $this->table . " r
                      JOIN users u ON r.user_id = u.id
                      JOIN rooms rm ON r.room_id = rm.id
                      ORDER BY r.created_at DESC";
            $stmt = $this->conn->prepare($query);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch(PDOException $e) {
            error_log("Get all reservations error: " . $e->getMessage());
            return [];
        }
    }

    // Get reservations by date range
    public function getReservationsByDateRange($start_date, $end_date) {
        try {
            $query = "SELECT r.*, u.full_name, u.email, rm.room_name, rm.room_number
                      FROM " . $this->table . " r
                      JOIN users u ON r.user_id = u.id
                      JOIN rooms rm ON r.room_id = rm.id
                      WHERE r.check_in_date >= :start_date AND r.check_out_date <= :end_date
                      ORDER BY r.check_in_date ASC";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':start_date', $start_date);
            $stmt->bindParam(':end_date', $end_date);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch(PDOException $e) {
            error_log("Get reservations by date range error: " . $e->getMessage());
            return [];
        }
    }

    // Get reservation statistics for admin dashboard
    public function getAdminStats() {
        try {
            $stats = [];
            
            // Total reservations
            $query = "SELECT COUNT(*) FROM " . $this->table;
            $stmt = $this->conn->prepare($query);
            $stmt->execute();
            $stats['total'] = $stmt->fetchColumn();
            
            // Pending reservations
            $query = "SELECT COUNT(*) FROM " . $this->table . " WHERE status = 'pending'";
            $stmt = $this->conn->prepare($query);
            $stmt->execute();
            $stats['pending'] = $stmt->fetchColumn();
            
            // Confirmed reservations
            $query = "SELECT COUNT(*) FROM " . $this->table . " WHERE status = 'confirmed'";
            $stmt = $this->conn->prepare($query);
            $stmt->execute();
            $stats['confirmed'] = $stmt->fetchColumn();
            
            // Completed reservations
            $query = "SELECT COUNT(*) FROM " . $this->table . " WHERE status = 'completed'";
            $stmt = $this->conn->prepare($query);
            $stmt->execute();
            $stats['completed'] = $stmt->fetchColumn();
            
            // Cancelled reservations
            $query = "SELECT COUNT(*) FROM " . $this->table . " WHERE status = 'cancelled'";
            $stmt = $this->conn->prepare($query);
            $stmt->execute();
            $stats['cancelled'] = $stmt->fetchColumn();
            
            // Today's check-ins
            $query = "SELECT COUNT(*) FROM " . $this->table . " WHERE check_in_date = CURDATE() AND status IN ('confirmed', 'pending')";
            $stmt = $this->conn->prepare($query);
            $stmt->execute();
            $stats['today_checkins'] = $stmt->fetchColumn();
            
            // Today's check-outs
            $query = "SELECT COUNT(*) FROM " . $this->table . " WHERE check_out_date = CURDATE() AND status IN ('confirmed', 'completed')";
            $stmt = $this->conn->prepare($query);
            $stmt->execute();
            $stats['today_checkouts'] = $stmt->fetchColumn();
            
            // Total revenue (from completed bookings)
            $query = "SELECT SUM(total_amount) FROM " . $this->table . " WHERE status = 'completed'";
            $stmt = $this->conn->prepare($query);
            $stmt->execute();
            $stats['total_revenue'] = $stmt->fetchColumn() ?? 0;
            
            return $stats;
        } catch(PDOException $e) {
            error_log("Get admin stats error: " . $e->getMessage());
            return [
                'total' => 0,
                'pending' => 0,
                'confirmed' => 0,
                'completed' => 0,
                'cancelled' => 0,
                'today_checkins' => 0,
                'today_checkouts' => 0,
                'total_revenue' => 0
            ];
        }
    }
}
?>