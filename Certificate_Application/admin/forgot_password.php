<?php
date_default_timezone_set('Asia/Dhaka');
session_start();

include '../db_connect.php';

$message = "";
$message_type = "";

// FIXED EMAIL - Admin Email Only
$fixed_email = "alaminabl20110@gmail.com";

// ======================================================
// 🔥 CREATE TABLE AUTOMATICALLY IF NOT EXISTS
// ======================================================
$createTableQuery = "
CREATE TABLE IF NOT EXISTS otp_verification (
    id INT AUTO_INCREMENT PRIMARY KEY,
    otp_code VARCHAR(6),
    email VARCHAR(255),
    expires_at DATETIME,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)";
$conn->query($createTableQuery);


// ======================================================
// Email OTP Function
// ======================================================
function sendEmailOTP($to, $otp) {
    $subject = "Your Password Reset OTP";
    $message = "Your OTP: $otp\nValid for 5 minutes.\n";
    $headers = "From: noreply@yourwebsite.com";

    return mail($to, $subject, $message, $headers);
}


// ======================================================
// SEND OTP BUTTON PRESSED
// ======================================================
if (isset($_POST["send_otp"])) {
    
    // Check if fixed email exists in users table
    $stmt = $conn->prepare("SELECT id, email FROM users WHERE email = ? LIMIT 1");
    $stmt->bind_param("s", $fixed_email);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        
        $otp = sprintf("%06d", mt_rand(100000, 999999));
        $expires_at = date('Y-m-d H:i:s', time() + (5 * 60));

        // Delete old OTPs for this email
        $deleteStmt = $conn->prepare("DELETE FROM otp_verification WHERE email = ?");
        $deleteStmt->bind_param("s", $fixed_email);
        $deleteStmt->execute();

        // Save OTP into Database
        $insertStmt = $conn->prepare("INSERT INTO otp_verification (otp_code, email, expires_at) VALUES (?, ?, ?)");
        $insertStmt->bind_param("sss", $otp, $fixed_email, $expires_at);
        $insertStmt->execute();

        // Store email in session
        $_SESSION['reset_email'] = $fixed_email;

        // Send email
        if (sendEmailOTP($fixed_email, $otp)) {
            $message = "✅ OTP sent to admin email.";
            $message_type = "success";
        } else {
            $message = "❌ Failed to send email. Check server mail settings.";
            $message_type = "error";
        }
        
    } else {
        $message = "❌ Admin email not found in system!";
        $message_type = "error";
    }
}


// ======================================================
// VERIFY OTP
// ======================================================
if (isset($_POST["verify_otp"])) {

    $user_otp = trim($_POST["otp_input"]);
    $email = $fixed_email;
    
    $stmt = $conn->prepare("SELECT * FROM otp_verification 
                           WHERE otp_code = ? 
                           AND email = ?
                           AND expires_at >= NOW()
                           ORDER BY id DESC LIMIT 1");
    $stmt->bind_param("ss", $user_otp, $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        // OTP matched → Find user by email
        $userStmt = $conn->prepare("SELECT id FROM users WHERE email = ? LIMIT 1");
        $userStmt->bind_param("s", $email);
        $userStmt->execute();
        $userResult = $userStmt->get_result();
        
        if ($userResult->num_rows > 0) {
            $user = $userResult->fetch_assoc();
            
            // Set session for verified user
            $_SESSION['verified_user_id'] = $user['id'];
            $_SESSION['verified_email'] = $email;
            
            // Delete used OTP
            $deleteStmt = $conn->prepare("DELETE FROM otp_verification WHERE otp_code = ? AND email = ?");
            $deleteStmt->bind_param("ss", $user_otp, $email);
            $deleteStmt->execute();
            
            // Clear reset email from session
            unset($_SESSION['reset_email']);
            
            // Redirect to reset password page
            header("Location: reset_password.php");
            exit();
        } else {
            $message = "❌ No user found with this email!";
            $message_type = "error";
        }
    } else {
        $message = "❌ Invalid or Expired OTP!";
        $message_type = "error";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Forgot Password</title>
    <meta charset="UTF-8">
    <!-- Favicons -->
    <link rel="icon" type="image/jpeg" href="../assets/pust_logo.jpg">
    <link rel="apple-touch-icon" href="../assets/pust_logo.jpg">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <style>
        body {
            font-family: Arial, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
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
        button {
            width: 100%;
            padding: 12px;
            background: #667eea;
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            cursor: pointer;
            transition: background 0.3s;
        }
        button:hover {
            background: #5568d3;
        }
        .message {
            padding: 12px;
            margin-bottom: 20px;
            border-radius: 8px;
            text-align: center;
        }
        .success { background: #d4edda; color: #155724; }
        .error { background: #f8d7da; color: #721c24; }
        input {
            width: 100%;
            padding: 12px;
            font-size: 16px;
            border-radius: 8px;
            border: 1px solid #ccc;
            margin-bottom: 15px;
            box-sizing: border-box;
        }
        .back-link {
            text-align: center;
            margin-top: 20px;
        }
        .back-link a {
            color: #667eea;
            text-decoration: none;
            font-weight: 500;
        }
        .back-link a:hover {
            text-decoration: underline;
        }
        .info-text {
            text-align: center;
            color: #666;
            margin-bottom: 20px;
            font-size: 14px;
        }
        .email-display {
            text-align: center;
            padding: 10px;
            background: #f8f9fa;
            border-radius: 8px;
            margin-bottom: 20px;
            color: #333;
            font-weight: 500;
        }
    </style>
</head>
<body>

<div class="container">
    <h2>Forgot Password</h2>

    <?php if ($message): ?>
        <div class="message <?php echo $message_type; ?>"><?php echo $message; ?></div>
    <?php endif; ?>

    <?php if ($message_type === "success" && isset($_SESSION['reset_email'])): ?>

        <!-- OTP INPUT BOX -->
        <form method="post">
            <input type="text" name="otp_input" placeholder="Enter 6-digit OTP" required maxlength="6" pattern="[0-9]{6}">
            <button type="submit" name="verify_otp">Verify OTP</button>
        </form>

    <?php else: ?>

        <!-- Send OTP Button -->
        <form method="post">
            <div class="info-text">
                Click below to receive OTP on admin email
            </div>
            <div class="email-display">
                📧 <?php echo $fixed_email; ?>
            </div>
            <button type="submit" name="send_otp">Send OTP</button>
        </form>

    <?php endif; ?>

    <div class="back-link">
        <a href="login.php">← Back to Login</a>
    </div>
</div>

</body>
</html>