<?php
// auth/reset-password.php
session_start();
require_once '../config/User.php';

$is_ajax = isset($_SERVER['HTTP_X_REQUESTED_WITH']) && 
           strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $user = new User();
    
    if ($action === 'request_reset') {
        $email = $_POST['email'] ?? '';
        $result = $user->generateResetToken($email);
        
        // In production, send email here
        if ($result['success']) {
            // Send email with reset link
            $reset_link = "http://" . $_SERVER['HTTP_HOST'] . "/auth/reset-password.php?token=" . $result['token'];
            // mail($email, "Password Reset", "Click here to reset: " . $reset_link);
            
            if ($is_ajax) {
                echo json_encode(['success' => true, 'message' => 'Password reset link sent to your email']);
                exit();
            }
        }
        
        if ($is_ajax) {
            echo json_encode($result);
            exit();
        }
    } elseif ($action === 'reset_password') {
        $token = $_POST['token'] ?? '';
        $new_password = $_POST['password'] ?? '';
        $result = $user->resetPassword($token, $new_password);
        
        if ($is_ajax) {
            echo json_encode($result);
            exit();
        }
    }
} elseif (isset($_GET['token'])) {
    // Show reset password form
    ?>
    <!DOCTYPE html>
    <html>
    <head>
        <title>Reset Password</title>
        <link rel="stylesheet" href="../css/style.css">
    </head>
    <body>
        <div class="container" style="max-width: 500px;">
            <form method="POST" action="reset-password.php" class="auth-panel">
                <input type="hidden" name="action" value="reset_password">
                <input type="hidden" name="token" value="<?php echo htmlspecialchars($_GET['token']); ?>">
                
                <h2>Reset Password</h2>
                
                <div class="input-group">
                    <label>New Password</label>
                    <input type="password" name="password" required minlength="6">
                </div>
                
                <div class="input-group">
                    <label>Confirm Password</label>
                    <input type="password" name="confirm_password" required>
                </div>
                
                <button type="submit" class="auth-btn">Reset Password</button>
            </form>
        </div>
    </body>
    </html>
    <?php
    exit();
}

header('Location: ../index.php');
exit();
?>