<?php
// test_email_simple.php
session_start();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Test Email - Tuburan 360</title>
    <link rel="icon" type="image/png" href="img/logo.png">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Inter', sans-serif;
        }
        body {
            background: linear-gradient(135deg, #f9f3ea, #e1f0da);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 2rem;
        }
        .card {
            max-width: 500px;
            width: 100%;
            background: white;
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 20px 40px rgba(139, 107, 77, 0.15);
            border: 1px solid #f2e8dd;
        }
        .card-header {
            background: linear-gradient(135deg, #8B6B4D, #C4A27A);
            padding: 2rem;
            text-align: center;
            color: white;
        }
        .card-header i {
            font-size: 3rem;
            margin-bottom: 1rem;
        }
        .card-header h1 {
            font-family: 'Playfair Display', serif;
            font-size: 1.8rem;
            margin-bottom: 0.5rem;
        }
        .card-body {
            padding: 2rem;
        }
        .form-group {
            margin-bottom: 1.5rem;
        }
        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 600;
            color: #5D4A36;
        }
        .form-control {
            width: 100%;
            padding: 0.8rem;
            border: 2px solid #f0e8dd;
            border-radius: 12px;
            font-size: 1rem;
            transition: all 0.3s;
        }
        .form-control:focus {
            outline: none;
            border-color: #C4A27A;
        }
        .btn {
            width: 100%;
            padding: 1rem;
            background: linear-gradient(135deg, #8B6B4D, #C4A27A);
            border: none;
            border-radius: 12px;
            color: white;
            font-weight: 600;
            font-size: 1rem;
            cursor: pointer;
            transition: all 0.3s;
        }
        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(139, 107, 77, 0.3);
        }
        .btn:disabled {
            opacity: 0.7;
            cursor: not-allowed;
        }
        .alert {
            padding: 1rem;
            border-radius: 12px;
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            gap: 0.8rem;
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
        .alert-info {
            background: #cce5ff;
            color: #004085;
            border-left: 4px solid #2196F3;
        }
        .loading {
            display: inline-block;
            width: 20px;
            height: 20px;
            border: 2px solid white;
            border-top-color: transparent;
            border-radius: 50%;
            animation: spin 0.8s linear infinite;
            margin-right: 8px;
        }
        @keyframes spin {
            to { transform: rotate(360deg); }
        }
        .info-box {
            background: #f9f3ea;
            padding: 1rem;
            border-radius: 12px;
            margin-top: 1rem;
        }
        .info-box p {
            margin: 0.5rem 0;
            font-size: 0.85rem;
        }
    </style>
</head>
<body>
    <div class="card">
        <div class="card-header">
            <i class="fas fa-envelope"></i>
            <h1>Email System Test</h1>
            <p>Verify PHPMailer Configuration</p>
        </div>
        <div class="card-body">
            <div id="result"></div>
            
            <div class="info-box">
                <h4><i class="fas fa-info-circle"></i> Current Configuration</h4>
                <p><strong>SMTP Server:</strong> smtp.gmail.com:587</p>
                <p><strong>From Email:</strong> autumnsaffron9@gmail.com</p>
                <p><strong>From Name:</strong> Tuburan 360</p>
            </div>
            
            <form id="testForm">
                <div class="form-group">
                    <label><i class="fas fa-envelope"></i> Send Test Email To:</label>
                    <input type="email" class="form-control" id="test_email" placeholder="Enter your email address" required>
                </div>
                <button type="submit" class="btn" id="sendBtn">
                    <i class="fas fa-paper-plane"></i> Send Test Email
                </button>
            </form>
            
            <div class="info-box" style="margin-top: 1.5rem;">
                <h4><i class="fas fa-lightbulb"></i> Instructions</h4>
                <p>1. Enter your email address above</p>
                <p>2. Click "Send Test Email"</p>
                <p>3. Check your inbox (and spam folder)</p>
                <p>4. You should receive a beautiful HTML email</p>
            </div>
        </div>
    </div>

    <script>
        document.getElementById('testForm').addEventListener('submit', async function(e) {
            e.preventDefault();
            
            const email = document.getElementById('test_email').value;
            const resultDiv = document.getElementById('result');
            const sendBtn = document.getElementById('sendBtn');
            
            if (!email) {
                resultDiv.innerHTML = '<div class="alert alert-error"><i class="fas fa-exclamation-circle"></i> Please enter an email address</div>';
                return;
            }
            
            // Show loading
            sendBtn.innerHTML = '<span class="loading"></span> Sending...';
            sendBtn.disabled = true;
            resultDiv.innerHTML = '<div class="alert alert-info"><i class="fas fa-spinner fa-pulse"></i> Sending test email to ' + email + '...</div>';
            
            try {
                const response = await fetch('send-test-email.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: 'email=' + encodeURIComponent(email)
                });
                
                const data = await response.json();
                
                if (data.success) {
                    resultDiv.innerHTML = `
                        <div class="alert alert-success">
                            <i class="fas fa-check-circle"></i>
                            <div>
                                <strong>✓ Success!</strong><br>
                                ${data.message}
                            </div>
                        </div>
                    `;
                } else {
                    resultDiv.innerHTML = `
                        <div class="alert alert-error">
                            <i class="fas fa-exclamation-circle"></i>
                            <div>
                                <strong>✗ Failed!</strong><br>
                                ${data.message}
                            </div>
                        </div>
                    `;
                }
            } catch (error) {
                resultDiv.innerHTML = `
                    <div class="alert alert-error">
                        <i class="fas fa-exclamation-circle"></i>
                        <div>
                            <strong>Connection Error!</strong><br>
                            ${error.message}
                        </div>
                    </div>
                `;
            } finally {
                sendBtn.innerHTML = '<i class="fas fa-paper-plane"></i> Send Test Email';
                sendBtn.disabled = false;
            }
        });
    </script>
</body>
</html>