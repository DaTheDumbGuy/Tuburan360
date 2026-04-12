<?php
// reset-password.php
session_start();

// Database configuration
$host = '127.0.0.1';
$port = '3307';
$dbname = 'booking_system';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;port=$port;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}

$token = isset($_GET['token']) ? $_GET['token'] : '';
$valid_token = false;
$user_id = null;
$email = null;
$error_message = '';
$success_message = '';

if (!empty($token)) {
    // Check if token is valid and not expired
    $stmt = $pdo->prepare("
        SELECT * FROM password_resets 
        WHERE token = ? AND expires_at > NOW() 
        ORDER BY created_at DESC LIMIT 1
    ");
    $stmt->execute([$token]);
    $reset = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($reset) {
        $valid_token = true;
        $user_id = $reset['user_id'];
        $email = $reset['email'];
    } else {
        $error_message = 'Invalid or expired reset link. Please request a new password reset.';
    }
}

// Handle password reset
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reset_password'])) {
    $new_password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $token = $_POST['token'];
    
    if ($new_password !== $confirm_password) {
        $error_message = 'Passwords do not match!';
    } elseif (strlen($new_password) < 6) {
        $error_message = 'Password must be at least 6 characters!';
    } else {
        // Verify token again
        $stmt = $pdo->prepare("
            SELECT * FROM password_resets 
            WHERE token = ? AND expires_at > NOW() 
            ORDER BY created_at DESC LIMIT 1
        ");
        $stmt->execute([$token]);
        $reset = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($reset) {
            // Hash new password
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            
            // Update user password
            $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
            $stmt->execute([$hashed_password, $reset['user_id']]);
            
            // Delete used token
            $stmt = $pdo->prepare("DELETE FROM password_resets WHERE token = ?");
            $stmt->execute([$token]);
            
            $success_message = 'Password has been reset successfully! You can now login with your new password.';
            
            // Redirect to login after 3 seconds
            header("refresh:3;url=index.php");
        } else {
            $error_message = 'Invalid or expired reset link. Please request a new password reset.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password · Tuburan 360</title>
    <link rel="icon" type="image/png" href="img/logo.png">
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
            background: linear-gradient(135deg, #f9f3ea, #e1f0da);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 2rem;
        }

        .reset-container {
            max-width: 500px;
            width: 100%;
            background: white;
            border-radius: 30px;
            overflow: hidden;
            box-shadow: 0 20px 40px rgba(139, 107, 77, 0.15);
            border: 1px solid #f2e8dd;
        }

        .reset-header {
            background: linear-gradient(135deg, #8B6B4D, #C4A27A);
            padding: 2rem;
            text-align: center;
            color: white;
        }

        .reset-header h1 {
            font-family: 'Playfair Display', serif;
            font-size: 1.8rem;
            margin-bottom: 0.5rem;
        }

        .reset-header i {
            font-size: 3rem;
            margin-bottom: 1rem;
        }

        .reset-body {
            padding: 2rem;
        }

        .input-group {
            margin-bottom: 1.5rem;
        }

        .input-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 500;
            color: #5D4A36;
        }

        .input-wrapper {
            position: relative;
            display: flex;
            align-items: center;
        }

        .input-wrapper i:first-child {
            position: absolute;
            left: 15px;
            color: #C4A27A;
            z-index: 2;
        }

        .input-wrapper input {
            width: 100%;
            padding: 1rem 1rem 1rem 3rem;
            border: 2px solid #f0e8dd;
            border-radius: 15px;
            font-size: 1rem;
            background: white;
            transition: all 0.3s ease;
        }

        .input-wrapper input:focus {
            outline: none;
            border-color: #C4A27A;
            box-shadow: 0 8px 18px -12px #8B6B4D;
        }

        .toggle-password {
            position: absolute;
            right: 15px;
            cursor: pointer;
            color: #C4A27A;
            z-index: 2;
        }

        .reset-btn {
            width: 100%;
            padding: 1rem;
            background: #8B6B4D;
            border: none;
            border-radius: 15px;
            color: white;
            font-weight: 600;
            font-size: 1rem;
            cursor: pointer;
            transition: all 0.3s;
            margin-top: 1rem;
        }

        .reset-btn:hover {
            background: #6B4F37;
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(139, 107, 77, 0.3);
        }

        .alert {
            padding: 1rem;
            border-radius: 12px;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .alert-success {
            background: #d4edda;
            color: #155724;
            border-left: 4px solid #28a745;
        }

        .alert-error {
            background: #f8d7da;
            color: #721c24;
            border-left: 4px solid #dc3545;
        }

        .alert i {
            font-size: 1.2rem;
        }

        .back-link {
            text-align: center;
            margin-top: 1.5rem;
        }

        .back-link a {
            color: #8B6B4D;
            text-decoration: none;
            font-weight: 500;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }

        .back-link a:hover {
            color: #5D4A36;
        }

        .password-strength {
            margin-top: 0.5rem;
            height: 4px;
            background: #f0e8dd;
            border-radius: 2px;
            overflow: hidden;
        }

        .strength-bar {
            height: 100%;
            width: 0;
            transition: width 0.3s ease;
        }

        .password-match-indicator {
            margin-top: 0.5rem;
            font-size: 0.85rem;
            display: flex;
            align-items: center;
            gap: 5px;
            color: #ff6b6b;
            opacity: 0;
            transition: all 0.3s ease;
        }

        .password-match-indicator.show {
            opacity: 1;
        }

        .password-match-indicator.match {
            color: #1dd1a1;
        }
    </style>
</head>
<body>
    <div class="reset-container">
        <div class="reset-header">
            <i class="fas fa-key"></i>
            <h1>Reset Password</h1>
            <p>Create a new password for your account</p>
        </div>
        <div class="reset-body">
            <?php if ($valid_token && empty($success_message)): ?>
                <form method="POST">
                    <input type="hidden" name="token" value="<?php echo htmlspecialchars($token); ?>">
                    
                    <div class="input-group">
                        <label><i class="fas fa-envelope"></i> Email</label>
                        <div class="input-wrapper">
                            <i class="far fa-envelope"></i>
                            <input type="email" value="<?php echo htmlspecialchars($email); ?>" disabled>
                        </div>
                        <small style="color: #b7a483;">Resetting password for this email</small>
                    </div>
                    
                    <div class="input-group">
                        <label>New Password</label>
                        <div class="input-wrapper">
                            <i class="fas fa-lock"></i>
                            <input type="password" name="password" id="newPassword" placeholder="Enter new password" required>
                            <i class="fas fa-eye toggle-password" onclick="togglePassword('newPassword')"></i>
                        </div>
                        <div class="password-strength"><div class="strength-bar" id="strengthBar"></div></div>
                    </div>
                    
                    <div class="input-group">
                        <label>Confirm Password</label>
                        <div class="input-wrapper">
                            <i class="fas fa-check-circle"></i>
                            <input type="password" name="confirm_password" id="confirmPassword" placeholder="Confirm new password" required>
                            <i class="fas fa-eye toggle-password" onclick="togglePassword('confirmPassword')"></i>
                        </div>
                        <div class="password-match-indicator" id="matchIndicator"><i class="fas fa-times"></i><span>Passwords don't match</span></div>
                    </div>
                    
                    <button type="submit" name="reset_password" class="reset-btn">
                        <i class="fas fa-save"></i> Reset Password
                    </button>
                </form>
                
                <div class="back-link">
                    <a href="index.php"><i class="fas fa-arrow-left"></i> Back to Login</a>
                </div>
                
            <?php elseif (!empty($success_message)): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i>
                    <?php echo $success_message; ?>
                </div>
                <div class="back-link">
                    <a href="index.php"><i class="fas fa-arrow-left"></i> Go to Login</a>
                </div>
                
            <?php elseif (!empty($error_message)): ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-circle"></i>
                    <?php echo $error_message; ?>
                </div>
                <div class="back-link">
                    <a href="index.php"><i class="fas fa-arrow-left"></i> Back to Login</a>
                </div>
                
            <?php else: ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-circle"></i>
                    Invalid reset link. Please request a new password reset.
                </div>
                <div class="back-link">
                    <a href="index.php"><i class="fas fa-arrow-left"></i> Back to Login</a>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
        // Password strength meter
        const newPassword = document.getElementById('newPassword');
        const strengthBar = document.getElementById('strengthBar');
        
        if (newPassword && strengthBar) {
            newPassword.addEventListener('input', function() {
                const password = this.value;
                let strength = 0;
                
                if (password.length > 6) strength += 25;
                if (password.length > 10) strength += 25;
                if (/[A-Z]/.test(password)) strength += 25;
                if (/[0-9]/.test(password)) strength += 25;
                if (/[^A-Za-z0-9]/.test(password)) strength += 25;
                
                strength = Math.min(strength, 100);
                strengthBar.style.width = strength + '%';
                
                if (strength < 25) strengthBar.style.background = '#ff6b6b';
                else if (strength < 50) strengthBar.style.background = '#feca57';
                else if (strength < 75) strengthBar.style.background = '#48dbfb';
                else strengthBar.style.background = '#1dd1a1';
            });
        }
        
        // Password match checker
        const confirmPassword = document.getElementById('confirmPassword');
        const matchIndicator = document.getElementById('matchIndicator');
        
        function checkMatch() {
            if (newPassword && confirmPassword && matchIndicator) {
                if (confirmPassword.value.length > 0) {
                    if (newPassword.value === confirmPassword.value) {
                        matchIndicator.classList.add('show', 'match');
                        matchIndicator.innerHTML = '<i class="fas fa-check"></i><span>Passwords match</span>';
                    } else {
                        matchIndicator.classList.add('show');
                        matchIndicator.classList.remove('match');
                        matchIndicator.innerHTML = '<i class="fas fa-times"></i><span>Passwords don\'t match</span>';
                    }
                } else {
                    matchIndicator.classList.remove('show', 'match');
                }
            }
        }
        
        if (newPassword && confirmPassword) {
            newPassword.addEventListener('input', checkMatch);
            confirmPassword.addEventListener('input', checkMatch);
        }
        
        // Toggle password visibility
        function togglePassword(fieldId) {
            const field = document.getElementById(fieldId);
            if (field) {
                field.type = field.type === 'password' ? 'text' : 'password';
            }
        }
    </script>
</body>
</html>