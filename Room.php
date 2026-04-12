<?php
// config/Room.php
require_once __DIR__ . '/database.php';

class Room {
    private $conn;
    private $table = 'rooms';

    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
    }

    // Get all available rooms
    public function getAvailableRooms($check_in = null, $check_out = null, $guests = null, $type = null) {
        try {
            $query = "SELECT r.*, 
                      (SELECT image_url FROM room_images WHERE room_id = r.id AND is_primary = 1 LIMIT 1) as primary_image
                      FROM " . $this->table . " r
                      WHERE r.is_available = 1";
            
            $params = [];

            if ($type && $type != 'all') {
                $query .= " AND r.room_type = :type";
                $params[':type'] = $type;
            }

            if ($guests) {
                $query .= " AND r.capacity >= :guests";
                $params[':guests'] = $guests;
            }

            // Check availability for dates if provided
            if ($check_in && $check_out) {
                $query .= " AND r.id NOT IN (
                    SELECT room_id FROM reservations 
                    WHERE status IN ('pending', 'confirmed')
                    AND (
                        (check_in_date <= :check_out AND check_out_date >= :check_in)
                    )
                )";
                $params[':check_in'] = $check_in;
                $params[':check_out'] = $check_out;
            }

            $query .= " ORDER BY r.price_per_night ASC";
            
            $stmt = $this->conn->prepare($query);
            foreach ($params as $key => $value) {
                $stmt->bindValue($key, $value);
            }
            $stmt->execute();
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch(PDOException $e) {
            error_log("Error in getAvailableRooms: " . $e->getMessage());
            return [];
        }
    }

    // Get single room details
    public function getRoomById($room_id) {
        try {
            $query = "SELECT r.*, 
                      GROUP_CONCAT(ri.image_url) as all_images
                      FROM " . $this->table . " r
                      LEFT JOIN room_images ri ON r.id = ri.room_id
                      WHERE r.id = :id
                      GROUP BY r.id";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':id', $room_id);
            $stmt->execute();
            
            $room = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($room && $room['all_images']) {
                $room['images'] = explode(',', $room['all_images']);
            }
            
            // Decode special rates if they exist
            if ($room && isset($room['special_rates']) && $room['special_rates']) {
                $room['special_rates'] = json_decode($room['special_rates'], true);
            }
            
            return $room;
        } catch(PDOException $e) {
            error_log("Error in getRoomById: " . $e->getMessage());
            return null;
        }
    }

    // Get room with special rates (enhanced version)
    public function getRoomWithSpecialRates($room_id) {
        return $this->getRoomById($room_id);
    }

    // Get all room types
    public function getRoomTypes() {
        try {
            $query = "SELECT DISTINCT room_type FROM " . $this->table . " ORDER BY room_type";
            $stmt = $this->conn->prepare($query);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch(PDOException $e) {
            error_log("Error in getRoomTypes: " . $e->getMessage());
            return [];
        }
    }

    // Calculate price for dates with special rates
    public function calculatePrice($room_id, $check_in, $check_out, $check_special_rates = true) {
        try {
            $query = "SELECT price_per_night, special_rates FROM " . $this->table . " WHERE id = :id";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':id', $room_id);
            $stmt->execute();
            $room = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$room) {
                return [
                    'price_per_night' => 0, 
                    'total_nights' => 0, 
                    'total_amount' => 0, 
                    'base_amount' => 0,
                    'surcharges' => [], 
                    'total_surcharge' => 0
                ];
            }
            
            $base_price = $room['price_per_night'];
            $surcharges = [];
            $total_surcharge = 0;
            
            // Decode special rates
            $special_rates = [];
            if ($check_special_rates && isset($room['special_rates']) && $room['special_rates']) {
                $special_rates = json_decode($room['special_rates'], true);
            }
            
            $datetime1 = new DateTime($check_in);
            $datetime2 = new DateTime($check_out);
            $nights = $datetime1->diff($datetime2)->days;
            
            if ($nights <= 0) {
                return [
                    'price_per_night' => $base_price,
                    'total_nights' => 0,
                    'total_amount' => 0,
                    'base_amount' => 0,
                    'surcharges' => [],
                    'total_surcharge' => 0
                ];
            }
            
            // Check each night for special rates
            $has_weekend = false;
            $has_holiday = false;
            
            for ($i = 0; $i < $nights; $i++) {
                $current_date = clone $datetime1;
                $current_date->modify("+$i days");
                $day_of_week = $current_date->format('N'); // 1-7 (Monday-Sunday)
                $month_day = $current_date->format('m-d');
                
                // Check if it's weekend (Friday=5, Saturday=6)
                if ($day_of_week >= 5 && $day_of_week <= 6) {
                    $has_weekend = true;
                }
                
                // Check for holidays (you can expand this list)
                $holidays = ['12-25', '01-01', '04-09', '05-01', '06-12', '08-21', '11-01', '11-02', '12-30', '12-31'];
                if (in_array($month_day, $holidays)) {
                    $has_holiday = true;
                }
            }
            
            // Apply surcharges based on special rates configuration
            if ($has_weekend && isset($special_rates['weekend']) && $special_rates['weekend']['enabled']) {
                $surcharges[] = [
                    'type' => 'weekend',
                    'label' => $special_rates['weekend']['label'] ?? 'Weekend Surcharge',
                    'amount' => 500,
                    'per_night' => true,
                    'total' => 500 * $nights
                ];
                $total_surcharge += 500 * $nights;
            }
            
            if ($has_holiday && isset($special_rates['holiday']) && $special_rates['holiday']['enabled']) {
                $surcharges[] = [
                    'type' => 'holiday',
                    'label' => $special_rates['holiday']['label'] ?? 'Holiday Surcharge',
                    'amount' => 500,
                    'per_night' => true,
                    'total' => 500 * $nights
                ];
                $total_surcharge += 500 * $nights;
            }
            
            // Long stay discount (if enabled)
            if ($nights >= 3 && isset($special_rates['long_stay']) && $special_rates['long_stay']['enabled']) {
                $discount = $base_price * $nights * 0.10; // 10% discount
                $surcharges[] = [
                    'type' => 'long_stay',
                    'label' => $special_rates['long_stay']['label'] ?? 'Long Stay Discount',
                    'amount' => -$discount,
                    'per_night' => false,
                    'total' => -$discount
                ];
                $total_surcharge -= $discount;
            }
            
            // Early bird discount (if enabled)
            $days_in_advance = $datetime1->diff(new DateTime())->days;
            if ($days_in_advance >= 30 && isset($special_rates['early_bird']) && $special_rates['early_bird']['enabled']) {
                $discount = $base_price * $nights * 0.10; // 10% discount
                $surcharges[] = [
                    'type' => 'early_bird',
                    'label' => $special_rates['early_bird']['label'] ?? 'Early Bird Discount',
                    'amount' => -$discount,
                    'per_night' => false,
                    'total' => -$discount
                ];
                $total_surcharge -= $discount;
            }
            
            $base_amount = $base_price * $nights;
            $total_amount = $base_amount + $total_surcharge;
            
            return [
                'price_per_night' => $base_price,
                'price_with_surcharges' => $nights > 0 ? ($total_amount / $nights) : $base_price,
                'total_nights' => $nights,
                'total_amount' => max(0, $total_amount), // Ensure non-negative
                'base_amount' => $base_amount,
                'surcharges' => $surcharges,
                'total_surcharge' => $total_surcharge,
                'has_weekend' => $has_weekend,
                'has_holiday' => $has_holiday
            ];
            
        } catch(PDOException $e) {
            error_log("Error in calculatePrice: " . $e->getMessage());
            return [
                'price_per_night' => 0, 
                'total_nights' => 0, 
                'total_amount' => 0, 
                'base_amount' => 0,
                'surcharges' => [], 
                'total_surcharge' => 0,
                'has_weekend' => false,
                'has_holiday' => false
            ];
        }
    }

    // Check if room is available for specific dates
    public function checkAvailability($room_id, $check_in, $check_out) {
        try {
            $query = "SELECT COUNT(*) as count FROM reservations 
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
            error_log("Error in checkAvailability: " . $e->getMessage());
            return false;
        }
    }

    // Get similar rooms
    public function getSimilarRooms($room_id, $limit = 3) {
        try {
            // First get the room type of the current room
            $typeQuery = "SELECT room_type FROM " . $this->table . " WHERE id = :id";
            $typeStmt = $this->conn->prepare($typeQuery);
            $typeStmt->bindParam(':id', $room_id);
            $typeStmt->execute();
            $roomType = $typeStmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$roomType) {
                return [];
            }
            
            $query = "SELECT r.*, 
                      (SELECT image_url FROM room_images WHERE room_id = r.id AND is_primary = 1 LIMIT 1) as primary_image
                      FROM " . $this->table . " r
                      WHERE r.id != :id AND r.room_type = :room_type
                      ORDER BY RAND()
                      LIMIT :limit";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':id', $room_id);
            $stmt->bindParam(':room_type', $roomType['room_type']);
            $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
            $stmt->execute();
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch(PDOException $e) {
            error_log("Error in getSimilarRooms: " . $e->getMessage());
            return [];
        }
    }

    // Get all rooms (for admin)
    public function getAllRooms() {
        try {
            $query = "SELECT r.*, 
                      (SELECT image_url FROM room_images WHERE room_id = r.id AND is_primary = 1 LIMIT 1) as primary_image,
                      (SELECT COUNT(*) FROM room_images WHERE room_id = r.id) as image_count
                      FROM " . $this->table . " r
                      ORDER BY r.room_number";
            $stmt = $this->conn->prepare($query);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch(PDOException $e) {
            error_log("Error in getAllRooms: " . $e->getMessage());
            return [];
        }
    }

    // Get room statistics
    public function getRoomStats() {
        try {
            $stats = [];
            
            // Total rooms
            $query = "SELECT COUNT(*) as total FROM " . $this->table;
            $stmt = $this->conn->prepare($query);
            $stmt->execute();
            $stats['total'] = $stmt->fetchColumn();
            
            // Available rooms
            $query = "SELECT COUNT(*) as available FROM " . $this->table . " WHERE is_available = 1";
            $stmt = $this->conn->prepare($query);
            $stmt->execute();
            $stats['available'] = $stmt->fetchColumn();
            
            // By room type
            $query = "SELECT room_type, COUNT(*) as count FROM " . $this->table . " GROUP BY room_type";
            $stmt = $this->conn->prepare($query);
            $stmt->execute();
            $stats['by_type'] = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
            
            // Average price
            $query = "SELECT AVG(price_per_night) as avg_price FROM " . $this->table;
            $stmt = $this->conn->prepare($query);
            $stmt->execute();
            $stats['avg_price'] = round($stmt->fetchColumn(), 2);
            
            return $stats;
        } catch(PDOException $e) {
            error_log("Error in getRoomStats: " . $e->getMessage());
            return [];
        }
    }
}
?>