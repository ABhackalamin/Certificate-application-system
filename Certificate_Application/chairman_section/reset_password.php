<?php
date_default_timezone_set('Asia/Dhaka');
session_start();

// Check if user came from OTP verification
if (!isset($_SESSION['verified_user_id']) || !isset($_SESSION['reset_email'])) {
    header("Location: forgot_password.php");
    exit();
}

include '../db_connect.php';

$message = "";
$message_type = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $user_id = $_SESSION['verified_user_id'];
    $email = $_SESSION['reset_email'];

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

        // Update password in chairman_login_info
        $stmt = $conn->prepare("UPDATE chairman_login_info SET password = ? WHERE id = ?");
        $stmt->bind_param("si", $new_password_hashed, $user_id);

        if ($stmt->execute()) {
            $message = "✅ Password successfully updated. Redirecting to login...";
            $message_type = "success";

            // Clear session after update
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
    <title>Reset Password</title>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <!-- Favicons -->
    <link rel="icon" type="image/jpeg" href="../assets/pust_logo.jpg">
    <link rel="apple-touch-icon" href="../assets/pust_logo.jpg">
    <style>
        body {
            font-family: Arial, sans-serif;
            background: linear-gradient(135deg, #667eea, #764ba2);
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
            margin-bottom: 5px;
            display: block;
            font-weight: 500;
            color: #555;
        }
        input {
            width: 100%;
            padding: 12px;
            font-size: 16px;
            border-radius: 8px;
            border: 1px solid #ccc;
            margin-bottom: 15px;
        }
        button {
            width: 100%;
            padding: 12px;
            background: #667eea;
            color: #fff;
            border: none;
            font-size: 16px;
            border-radius: 8px;
            cursor: pointer;
        }
        button:hover { background: #5568d3; }
        .message {
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 20px;
            text-align: center;
        }
        .success { background: #d4edda; color: #155724; }
        .error { background: #f8d7da; color: #721c24; }
        .back-link {
            text-align: center;
            margin-top: 15px;
        }
        .back-link a {
            color: #667eea;
            text-decoration: none;
        }
    </style>
</head>
<body>

<div class="container">
    <h2>Reset Password</h2>

    <?php if ($message): ?>
    <div class="message <?= $message_type; ?>"><?= $message; ?></div>
    <?php endif; ?>

<?php if ($message_type !== "success"): ?>
    <p style="text-align:center;color:#666;">
        Resetting password for: <strong><?= htmlspecialchars($_SESSION['reset_email']); ?></strong>
    </p>

    <form method="post">
        <label>New Password:</label>
        <input type="password" name="new_password" required minlength="6" placeholder="Enter new password">

        <label>Confirm Password:</label>
        <input type="password" name="confirm_password" required minlength="6" placeholder="Re-enter password">

        <button type="submit">Reset Password</button>
    </form>

    <div class="back-link">
        <a href="login.php">← Back to Login</a>
    </div>
<?php endif; ?>
</div>

</body>
</html>
