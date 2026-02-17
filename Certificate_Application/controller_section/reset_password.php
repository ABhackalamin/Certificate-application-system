<?php
date_default_timezone_set('Asia/Dhaka');
session_start();

// Check if user came from OTP verification
if (!isset($_SESSION['verified_user_id']) || !isset($_SESSION['verified_email'])) {
    header("Location: forgot_password.php");
    exit();
}

include '../db_connect.php';

$message = "";
$message_type = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    $user_id = $_SESSION['verified_user_id'];
    $new_password = trim($_POST['new_password']);
    $confirm_password = trim($_POST['confirm_password']);
    
    // Password validation
    if (strlen($new_password) < 6) {
        $message = "❌ Password must be at least 6 characters long.";
        $message_type = "error";
    } elseif ($new_password !== $confirm_password) {
        $message = "❌ Passwords do not match.";
        $message_type = "error";
    } else {
        
        $new_password_hashed = password_hash($new_password, PASSWORD_DEFAULT);
        
        // Update password in controller_login_info table
        $stmt = $conn->prepare("UPDATE controller_login_info SET password = ?, otp_code = NULL, otp_expires = NULL WHERE id = ?");
        $stmt->bind_param("si", $new_password_hashed, $user_id);
        
        if ($stmt->execute()) {
            $message = "✅ Password successfully updated. Redirecting to login...";
            $message_type = "success";
            
            // Clear all sessions
            session_unset();
            session_destroy();
            
            // Redirect after 2 seconds
            header("refresh:2;url=login.php");
        } else {
            $message = "❌ Failed to update password. Please try again.";
            $message_type = "error";
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Reset Password - Controller</title>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <!-- Favicons -->
    <link rel="icon" type="image/jpeg" href="../assets/pust_logo.jpg">
    <link rel="apple-touch-icon" href="../assets/pust_logo.jpg">
    <style>
        body {
            font-family: Arial, sans-serif;
            background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%);
            margin: 0;
            padding: 0;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .container {
            width: 420px;
            padding: 40px;
            background: #fff;
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.2);
        }
        h2 {
            text-align: center;
            color: #333;
            margin-bottom: 30px;
        }
        label {
            display: block;
            margin-bottom: 5px;
            color: #555;
            font-weight: 500;
        }
        input {
            width: 100%;
            padding: 12px;
            font-size: 16px;
            border-radius: 8px;
            border: 1px solid #ccc;
            margin-bottom: 15px;
            box-sizing: border-box;
        }
        button {
            width: 100%;
            padding: 12px;
            background: #11998e;
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            cursor: pointer;
            transition: background 0.3s;
        }
        button:hover {
            background: #0d7a6f;
        }
        .message {
            padding: 12px;
            margin-bottom: 20px;
            border-radius: 8px;
            text-align: center;
        }
        .success { background: #d4edda; color: #155724; }
        .error { background: #f8d7da; color: #721c24; }
        .info-text {
            text-align: center;
            color: #666;
            margin-bottom: 20px;
            font-size: 14px;
        }
        .password-requirements {
            font-size: 12px;
            color: #666;
            margin-bottom: 15px;
            padding: 10px;
            background: #f8f9fa;
            border-radius: 5px;
        }
        .back-link {
            text-align: center;
            margin-top: 20px;
        }
        .back-link a {
            color: #11998e;
            text-decoration: none;
            font-weight: 500;
        }
        .back-link a:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>

<div class="container">
    <h2>Reset Password</h2>

    <?php if ($message): ?>
        <div class="message <?php echo $message_type; ?>"><?php echo $message; ?></div>
    <?php endif; ?>

    <?php if ($message_type !== "success"): ?>
    <div class="info-text">
        Resetting password for: <strong><?php echo htmlspecialchars($_SESSION['verified_email']); ?></strong>
    </div>

    <form method="post">
        <label>New Password:</label>
        <input type="password" name="new_password" placeholder="Enter new password" required minlength="6">

        <label>Confirm Password:</label>
        <input type="password" name="confirm_password" placeholder="Re-enter new password" required minlength="6">

        <div class="password-requirements">
            📌 Password must be at least 6 characters long
        </div>

        <button type="submit">Reset Password</button>
    </form>

    <div class="back-link">
        <a href="login.php">← Back to Login</a>
    </div>
    <?php endif; ?>
</div>

</body>
</html>