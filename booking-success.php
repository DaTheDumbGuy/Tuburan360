<?php
// booking-success.php
session_start();

if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header('Location: index.php');
    exit();
}

// Database connection to fetch booking details
$host = '127.0.0.1';
$port = '3307';
$dbname = 'booking_system';
$username = 'root';
$password = '';

$booking_details = null;

try {
    $pdo = new PDO("mysql:host=$host;port=$port;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    $reservation_number = $_GET['ref'] ?? $_SESSION['reservation_number'] ?? '';
    
    if (!empty($reservation_number)) {
        $stmt = $pdo->prepare("
            SELECT r.*, 
                   u.full_name, u.email, u.phone as user_phone,
                   rm.room_name, rm.room_number, rm.price_per_night,
                   DATEDIFF(r.check_out_date, r.check_in_date) as nights
            FROM reservations r
            JOIN users u ON r.user_id = u.id
            JOIN rooms rm ON r.room_id = rm.id
            WHERE r.reservation_number = ?
        ");
        $stmt->execute([$reservation_number]);
        $booking_details = $stmt->fetch(PDO::FETCH_ASSOC);
    }
} catch(PDOException $e) {
    error_log("Error fetching booking details: " . $e->getMessage());
}

$reservation_number = $_GET['ref'] ?? $_SESSION['reservation_number'] ?? '';
$success_message = $_SESSION['booking_success'] ?? '';
unset($_SESSION['reservation_number']);
unset($_SESSION['booking_success']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Booking Successful · Tuburan 360</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;500;600;700&family=Montserrat:wght@300;400;500;600&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Montserrat', sans-serif;
            background: linear-gradient(145deg, #f5f0e8, #e8dfd3);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 2rem;
        }
        
        .success-card {
            background: white;
            max-width: 600px;
            width: 100%;
            padding: 3rem;
            border-radius: 40px;
            box-shadow: 0 30px 60px rgba(139, 107, 77, 0.2);
            text-align: center;
        }
        
        .success-icon {
            width: 100px;
            height: 100px;
            background: #8B6B4D20;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 2rem;
            border: 4px solid #8B6B4D;
            animation: scaleIn 0.5s ease;
        }
        
        @keyframes scaleIn {
            from { transform: scale(0); }
            to { transform: scale(1); }
        }
        
        .success-icon i {
            font-size: 3rem;
            color: #8B6B4D;
        }
        
        h1 {
            font-family: 'Playfair Display', serif;
            color: #5D4A36;
            font-size: 2.5rem;
            margin-bottom: 1rem;
        }
        
        .reservation-number {
            background: #F8F3EE;
            padding: 1.5rem;
            border-radius: 20px;
            margin: 2rem 0;
        }
        
        .reservation-number .label {
            color: #7F8C8D;
            font-size: 0.9rem;
            margin-bottom: 0.5rem;
        }
        
        .reservation-number .number {
            font-size: 2rem;
            font-weight: 700;
            color: #8B6B4D;
            font-family: monospace;
            letter-spacing: 3px;
        }
        
        .message {
            color: #7F8C8D;
            line-height: 1.8;
            margin-bottom: 2rem;
        }
        
        .actions {
            display: flex;
            gap: 1rem;
            justify-content: center;
            flex-wrap: wrap;
        }
        
        .btn {
            padding: 1rem 2rem;
            border-radius: 40px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            border: none;
            cursor: pointer;
            font-size: 1rem;
        }
        
        .btn-primary {
            background: #8B6B4D;
            color: white;
        }
        
        .btn-primary:hover {
            background: #6B4F37;
            transform: translateY(-3px);
            box-shadow: 0 10px 20px rgba(139, 107, 77, 0.3);
        }
        
        .btn-secondary {
            background: #F8F3EE;
            color: #5D4A36;
        }
        
        .btn-secondary:hover {
            background: #e5d9cf;
            transform: translateY(-3px);
        }
        
        .btn-download {
            background: #2196F3;
            color: white;
        }
        
        .btn-download:hover {
            background: #1976d2;
            transform: translateY(-3px);
            box-shadow: 0 10px 20px rgba(33, 150, 243, 0.3);
        }
        
        .receipt-preview {
            background: #F8F3EE;
            padding: 1.5rem;
            border-radius: 20px;
            margin: 2rem 0;
            text-align: left;
            border: 2px dashed #C4A27A;
            display: none;
        }
        
        .receipt-preview.show {
            display: block;
        }
        
        .receipt-header {
            text-align: center;
            margin-bottom: 1.5rem;
            padding-bottom: 1rem;
            border-bottom: 2px solid #C4A27A;
        }
        
        .receipt-header h2 {
            font-family: 'Playfair Display', serif;
            color: #8B6B4D;
            margin-bottom: 0.3rem;
        }
        
        .receipt-header p {
            color: #5D4A36;
            font-size: 0.9rem;
        }
        
        .receipt-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 0.8rem;
            padding-bottom: 0.8rem;
            border-bottom: 1px dashed #C4A27A40;
        }
        
        .receipt-label {
            font-weight: 600;
            color: #5D4A36;
        }
        
        .receipt-value {
            color: #8B6B4D;
        }
        
        .receipt-total {
            display: flex;
            justify-content: space-between;
            margin-top: 1rem;
            padding-top: 1rem;
            border-top: 2px solid #8B6B4D;
            font-weight: 700;
            font-size: 1.2rem;
            color: #8B6B4D;
        }
        
        .receipt-footer {
            margin-top: 1.5rem;
            text-align: center;
            font-size: 0.8rem;
            color: #7F8C8D;
        }
        
        @media (max-width: 600px) {
            .success-card {
                padding: 2rem;
            }
            
            .actions {
                flex-direction: column;
            }
            
            .btn {
                width: 100%;
                justify-content: center;
            }
        }
    </style>
</head>
<body>
    <div class="success-card">
        <div class="success-icon">
            <i class="fas fa-check"></i>
        </div>
        
        <h1>Booking Successful! 🎉</h1>
        
        <?php if ($success_message): ?>
            <div style="background: #d4edda; color: #155724; padding: 1rem; border-radius: 10px; margin-bottom: 1rem;">
                <?php echo $success_message; ?>
            </div>
        <?php endif; ?>
        
        <div class="reservation-number">
            <div class="label">Your Reservation Number</div>
            <div class="number"><?php echo htmlspecialchars($reservation_number); ?></div>
        </div>
        
        <div class="message">
            <p>Thank you for choosing Tuburan 360!</p>
            <p>A confirmation has been sent to your email.</p>
            <p style="font-size: 0.9rem; margin-top: 1rem;">Please save your reservation number for reference.</p>
        </div>
        
        <!-- Receipt Preview (Hidden by default) -->
        <div id="receiptPreview" class="receipt-preview">
            <div class="receipt-header">
                <h2>TUBURAN 360</h2>
                <p>Barangay Kabangkalan, Tuburan, Cebu</p>
                <p>+63 (32) 253-6730</p>
            </div>
            
            <?php if ($booking_details): ?>
            <div class="receipt-row">
                <span class="receipt-label">Reservation #:</span>
                <span class="receipt-value"><?php echo htmlspecialchars($booking_details['reservation_number']); ?></span>
            </div>
            <div class="receipt-row">
                <span class="receipt-label">Guest Name:</span>
                <span class="receipt-value"><?php echo htmlspecialchars($booking_details['full_name']); ?></span>
            </div>
            <div class="receipt-row">
                <span class="receipt-label">Email:</span>
                <span class="receipt-value"><?php echo htmlspecialchars($booking_details['email']); ?></span>
            </div>
            <div class="receipt-row">
                <span class="receipt-label">Phone:</span>
                <span class="receipt-value"><?php echo htmlspecialchars($booking_details['contact_phone'] ?: $booking_details['user_phone'] ?: 'N/A'); ?></span>
            </div>
            <div class="receipt-row">
                <span class="receipt-label">Room:</span>
                <span class="receipt-value"><?php echo htmlspecialchars($booking_details['room_name']); ?> (Room <?php echo $booking_details['room_number']; ?>)</span>
            </div>
            <div class="receipt-row">
                <span class="receipt-label">Check-in:</span>
                <span class="receipt-value"><?php echo date('F j, Y', strtotime($booking_details['check_in_date'])); ?></span>
            </div>
            <div class="receipt-row">
                <span class="receipt-label">Check-out:</span>
                <span class="receipt-value"><?php echo date('F j, Y', strtotime($booking_details['check_out_date'])); ?></span>
            </div>
            <div class="receipt-row">
                <span class="receipt-label">Nights:</span>
                <span class="receipt-value"><?php echo $booking_details['nights']; ?></span>
            </div>
            <div class="receipt-row">
                <span class="receipt-label">Guests:</span>
                <span class="receipt-value"><?php echo $booking_details['guests']; ?></span>
            </div>
            <div class="receipt-row">
                <span class="receipt-label">Payment Method:</span>
                <span class="receipt-value"><?php echo ucfirst(str_replace('_', ' ', $booking_details['payment_method'] ?? 'cash')); ?></span>
            </div>
            <div class="receipt-total">
                <span>TOTAL AMOUNT:</span>
                <span>₱<?php echo number_format($booking_details['total_amount'], 2); ?></span>
            </div>
            <?php else: ?>
            <div class="receipt-row">
                <span class="receipt-label">Reservation #:</span>
                <span class="receipt-value"><?php echo htmlspecialchars($reservation_number); ?></span>
            </div>
            <div class="receipt-row">
                <span class="receipt-label">Status:</span>
                <span class="receipt-value">Confirmed</span>
            </div>
            <div class="receipt-total">
                <span>Thank you for your booking!</span>
            </div>
            <?php endif; ?>
            
            <div class="receipt-footer">
                <p>This is a computer-generated receipt. No signature required.</p>
                <p>Date: <?php echo date('F j, Y h:i A'); ?></p>
            </div>
        </div>
        
        <div class="actions">
            <a href="dashboard.php" class="btn btn-primary">
                <i class="fas fa-home"></i> Dashboard
            </a>
            <a href="my-reservations.php" class="btn btn-secondary">
                <i class="fas fa-calendar-check"></i> My Reservations
            </a>
            <button class="btn btn-download" onclick="downloadReceipt()">
                <i class="fas fa-download"></i> Download Receipt
            </button>
            <button class="btn btn-secondary" onclick="toggleReceipt()">
                <i class="fas fa-eye"></i> Preview Receipt
            </button>
        </div>
    </div>

    <script>
        function toggleReceipt() {
            const receipt = document.getElementById('receiptPreview');
            receipt.classList.toggle('show');
            
            // Change button text based on state
            const btn = event.target;
            if (receipt.classList.contains('show')) {
                btn.innerHTML = '<i class="fas fa-eye-slash"></i> Hide Receipt';
            } else {
                btn.innerHTML = '<i class="fas fa-eye"></i> Preview Receipt';
            }
        }
        
        function downloadReceipt() {
            const receipt = document.getElementById('receiptPreview');
            const reservationNumber = '<?php echo $reservation_number; ?>';
            
            // Create a clone of the receipt for download
            const receiptClone = receipt.cloneNode(true);
            receiptClone.classList.add('show');
            
            // Add print-specific styles
            const style = document.createElement('style');
            style.textContent = `
                body {
                    font-family: 'Montserrat', sans-serif;
                    padding: 2rem;
                    background: white;
                }
                .receipt-preview {
                    max-width: 600px;
                    margin: 0 auto;
                    padding: 2rem;
                    background: white;
                    border: 2px solid #C4A27A;
                    border-radius: 20px;
                }
                .receipt-header {
                    text-align: center;
                    margin-bottom: 1.5rem;
                    padding-bottom: 1rem;
                    border-bottom: 2px solid #C4A27A;
                }
                .receipt-header h2 {
                    font-family: 'Playfair Display', serif;
                    color: #8B6B4D;
                    margin-bottom: 0.3rem;
                }
                .receipt-row {
                    display: flex;
                    justify-content: space-between;
                    margin-bottom: 0.8rem;
                    padding-bottom: 0.8rem;
                    border-bottom: 1px dashed #C4A27A40;
                }
                .receipt-label {
                    font-weight: 600;
                    color: #5D4A36;
                }
                .receipt-value {
                    color: #8B6B4D;
                }
                .receipt-total {
                    display: flex;
                    justify-content: space-between;
                    margin-top: 1rem;
                    padding-top: 1rem;
                    border-top: 2px solid #8B6B4D;
                    font-weight: 700;
                    font-size: 1.2rem;
                    color: #8B6B4D;
                }
                .receipt-footer {
                    margin-top: 1.5rem;
                    text-align: center;
                    font-size: 0.8rem;
                    color: #7F8C8D;
                }
            `;
            
            // Create a new window for printing
            const printWindow = window.open('', '_blank');
            printWindow.document.write('<html><head><title>Tuburan 360 - Receipt ' + reservationNumber + '</title>');
            printWindow.document.write('<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;500;600;700&family=Montserrat:wght@300;400;500;600&display=swap" rel="stylesheet">');
            printWindow.document.write('</head><body>');
            printWindow.document.write(style.outerHTML);
            printWindow.document.write(receiptClone.outerHTML);
            printWindow.document.write('</body></html>');
            printWindow.document.close();
            
            // Wait for content to load then print/download as PDF
            printWindow.onload = function() {
                printWindow.print();
                // Optional: close the window after printing
                // printWindow.onafterprint = function() { printWindow.close(); };
            };
        }
        
        // Alternative: Download as HTML file
        function downloadReceiptAsHTML() {
            const receipt = document.getElementById('receiptPreview');
            const reservationNumber = '<?php echo $reservation_number; ?>';
            
            const receiptClone = receipt.cloneNode(true);
            receiptClone.classList.add('show');
            
            const htmlContent = `
<!DOCTYPE html>
<html>
<head>
    <title>Tuburan 360 - Receipt ${reservationNumber}</title>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;500;600;700&family=Montserrat:wght@300;400;500;600&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Montserrat', sans-serif;
            padding: 2rem;
            background: white;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
        }
        .receipt-preview {
            max-width: 600px;
            margin: 0 auto;
            padding: 2rem;
            background: white;
            border: 2px solid #C4A27A;
            border-radius: 20px;
        }
        .receipt-header {
            text-align: center;
            margin-bottom: 1.5rem;
            padding-bottom: 1rem;
            border-bottom: 2px solid #C4A27A;
        }
        .receipt-header h2 {
            font-family: 'Playfair Display', serif;
            color: #8B6B4D;
            margin-bottom: 0.3rem;
        }
        .receipt-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 0.8rem;
            padding-bottom: 0.8rem;
            border-bottom: 1px dashed #C4A27A40;
        }
        .receipt-label {
            font-weight: 600;
            color: #5D4A36;
        }
        .receipt-value {
            color: #8B6B4D;
        }
        .receipt-total {
            display: flex;
            justify-content: space-between;
            margin-top: 1rem;
            padding-top: 1rem;
            border-top: 2px solid #8B6B4D;
            font-weight: 700;
            font-size: 1.2rem;
            color: #8B6B4D;
        }
        .receipt-footer {
            margin-top: 1.5rem;
            text-align: center;
            font-size: 0.8rem;
            color: #7F8C8D;
        }
    </style>
</head>
<body>
    ${receiptClone.outerHTML}
</body>
</html>
            `;
            
            // Create blob and download
            const blob = new Blob([htmlContent], { type: 'text/html' });
            const url = window.URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = `Tuburan360_Receipt_${reservationNumber}.html`;
            document.body.appendChild(a);
            a.click();
            document.body.removeChild(a);
            window.URL.revokeObjectURL(url);
        }
    </script>
</body>
</html>