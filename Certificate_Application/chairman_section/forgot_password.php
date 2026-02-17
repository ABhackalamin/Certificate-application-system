<?php
include 'auth.php';
include '../db_connect.php';

$message = "";
$message_type = "";

// ===== FETCH EMAILS FROM chairman_login_info TABLE =====
$emails = [];
$result = $conn->query("SELECT email FROM chairman_login_info ORDER BY email ASC");

while ($row = $result->fetch_assoc()) {
    $emails[] = $row['email'];
}

// ===== CREATE OTP TABLE IF NOT EXISTS =====
$conn->query("
CREATE TABLE IF NOT EXISTS otp_verification (
    id INT AUTO_INCREMENT PRIMARY KEY,
    otp_code VARCHAR(6),
    email VARCHAR(255),
    expires_at DATETIME,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");
    
// ===== EMAIL SEND FUNCTION =====
function sendEmailOTP($to, $otp) {
    $subject = "Your Password Reset OTP";
    $message = "Your OTP is: $otp\nValid for 5 minutes.\n";
    $headers = "From: noreply@yourwebsite.com";

    return mail($to, $subject, $message, $headers);
}

// ===== SEND OTP (STEP 1) =====
if (isset($_POST["send_otp"])) {

    $selected_email = $_POST["selected_email"];

    // Check if selected email exists in chairman_login_info
    $stmt = $conn->prepare("SELECT id FROM chairman_login_info WHERE email = ? LIMIT 1");
    $stmt->bind_param("s", $selected_email);
    $stmt->execute();
    $userRes = $stmt->get_result();

    if ($userRes->num_rows > 0) {

        // Create OTP
        $otp = sprintf("%06d", mt_rand(100000, 999999));
        $expires_at = date('Y-m-d H:i:s', time() + 300);

        // Remove old OTP
        $del = $conn->prepare("DELETE FROM otp_verification WHERE email = ?");
        $del->bind_param("s", $selected_email);
        $del->execute();

        // Insert new OTP
        $insert = $conn->prepare("INSERT INTO otp_verification (otp_code, email, expires_at) VALUES (?, ?, ?)");
        $insert->bind_param("sss", $otp, $selected_email, $expires_at);
        $insert->execute();

        $_SESSION['reset_email'] = $selected_email;

        if (sendEmailOTP($selected_email, $otp)) {
            $message = "✅ OTP sent to: $selected_email";
            $message_type = "success";
        } else {
            $message = "❌ Failed to send email!";
            $message_type = "error";
        }

    } else {
        $message = "❌ Email not found in chairman_login_info!";
        $message_type = "error";
    }
}

// ===== VERIFY OTP (STEP 2) =====
if (isset($_POST["verify_otp"])) {

    $user_otp = trim($_POST["otp_input"]);
    $email = $_SESSION['reset_email'];

    $stmt = $conn->prepare("SELECT * FROM otp_verification 
        WHERE otp_code = ? AND email = ? AND expires_at >= NOW()
        ORDER BY id DESC LIMIT 1");
    $stmt->bind_param("ss", $user_otp, $email);
    $stmt->execute();
    $otpRes = $stmt->get_result();

    if ($otpRes->num_rows > 0) {

        // Fetch user from chairman_login_info
        $userStmt = $conn->prepare("SELECT id FROM chairman_login_info WHERE email = ? LIMIT 1");
        $userStmt->bind_param("s", $email);
        $userStmt->execute();
        $uRes = $userStmt->get_result();

        $user = $uRes->fetch_assoc();

        $_SESSION['verified_user_id'] = $user['id'];

        // Delete OTP after successful verification
        $del = $conn->prepare("DELETE FROM otp_verification WHERE email = ?");
        $del->bind_param("s", $email);
        $del->execute();

        header("Location: reset_password.php");
        exit();

    } else {
        $message = "❌ Invalid or expired OTP!";
        $message_type = "error";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
<title>Forgot Password</title>
<!-- Favicons -->
<link rel="icon" type="image/jpeg" href="../assets/pust_logo.jpg">
<link rel="apple-touch-icon" href="../assets/pust_logo.jpg">
<style>
body {
    font-family: Arial;
    background: linear-gradient(135deg, #667eea, #764ba2);
    height: 100vh;
    display: flex;
    justify-content: center;
    align-items: center;
}
.container {
    width: 420px;
    background: white;
    padding: 35px;
    border-radius: 12px;
    box-shadow: 0 4px 20px rgba(0,0,0,0.2);
}
h2 { text-align: center; }
select, input {
    width: 100%;
    padding: 12px;
    border-radius: 8px;
    border: 1px solid #ccc;
    margin-bottom: 15px;
    font-size: 16px;
}
button {
    width: 100%;
    padding: 12px;
    background: #667eea;
    color: white;
    font-size: 17px;
    border-radius: 8px;
    border: none;
    cursor: pointer;
}
button:hover { background: #5567d3; }
.message { padding: 10px; border-radius: 8px; text-align: center; }
.error { background: #f8d7da; color: #721c24; }
.success { background: #d4edda; color: #155724; }
.back-link { text-align: center; margin-top: 15px; }
.back-link a { color: #667eea; text-decoration: none; }
</style>
</head>
<body>

<div class="container">
    <h2>Forgot Password</h2>

    <?php if ($message): ?>
        <div class="message <?= $message_type; ?>"><?= $message; ?></div>
    <?php endif; ?>

    <?php if (isset($_SESSION['reset_email']) && $message_type === "success"): ?>

        <!-- OTP INPUT FORM -->
        <form method="post">
            <input type="text" name="otp_input" placeholder="Enter OTP" maxlength="6" required>
            <button type="submit" name="verify_otp">Verify OTP</button>
        </form>

    <?php else: ?>

        <!-- EMAIL DROPDOWN FORM -->
        <form method="post">
            <label>Select Email Address</label>
            <select name="selected_email" required>
                <option value="">-- Select Admin Email --</option>
                <?php foreach ($emails as $email): ?>
                    <option value="<?= $email; ?>"><?= $email; ?></option>
                <?php endforeach; ?>
            </select>

            <button type="submit" name="send_otp">Send OTP</button>
        </form>

    <?php endif; ?>

    <div class="back-link">
        <a href="login.php">← Back to Login</a>
    </div>
</div>

</body>
</html>
