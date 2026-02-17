<?php
date_default_timezone_set('Asia/Dhaka');
session_start();
$conn = require 'config.php'; // your database connection

$error = "";

// Fetch all users for dropdown
$users_dropdown = [];
$result = $conn->query("SELECT username, email FROM chairman_login_info ORDER BY username ASC");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $users_dropdown[] = $row;
    }
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username_email = $_POST["username_email"]; // value from dropdown
    $password = $_POST["password"];

    $stmt = $conn->prepare("SELECT * FROM chairman_login_info WHERE username=? OR email=?");
    $stmt->bind_param("ss", $username_email, $username_email);
    $stmt->execute();
    $res = $stmt->get_result();

    if ($res->num_rows === 1) {
        $user = $res->fetch_assoc();
        if (password_verify($password, $user["password"])) {
            $_SESSION['loggedin'] = true;
            $_SESSION['username'] = $user["username"];
            header("Location: chair_dasboard.php");
            exit();
        } else {
            $error = "❌ Invalid password!";
        }
    } else {
        $error = "❌ Username or Email not found!";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Login Page</title>
    <!-- Favicons -->
    <link rel="icon" type="image/jpeg" href="../assets/pust_logo.jpg">
    <link rel="apple-touch-icon" href="../assets/pust_logo.jpg">
    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f4f4f4;
            margin: 0;
            padding: 0;
        }

        .login-container {
            width: 350px;
            margin: 100px auto;
            padding: 30px;
            background: #fff;
            border-radius: 10px;
            box-shadow: 0px 0px 10px rgba(0,0,0,0.1);
        }

        h2 {
            text-align: center;
            color: #333;
        }

        form {
            display: flex;
            flex-direction: column;
        }

        label {
            margin-top: 10px;
            color: #333;
        }

        select,
        input[type="password"] {
            padding: 10px;
            margin-top: 5px;
            border: 1px solid #ccc;
            border-radius: 6px;
        }

        button {
            margin-top: 20px;
            padding: 10px;
            background-color: #1a73e8;
            color: white;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-weight: bold;
        }

        button:hover {
            background-color: #0c5cd4;
        }

        .error-message {
            color: red;
            text-align: center;
            margin-top: 10px;
        }

        .link {
            text-align: center;
            margin-top: 10px;
        }

        .link a {
            color: #1a73e8;
            text-decoration: none;
        }

        .back-link {
            margin-top: 25px;
            text-align: center;
        }

        .back-link a {
            display: inline-block;
            padding: 10px 20px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 30px;
            text-decoration: none;
            font-weight: bold;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
            transition: background 0.3s, transform 0.2s;
        }

        .back-link a:hover {
            background: linear-gradient(135deg, #5a67d8 0%, #6b46c1 100%);
            transform: translateY(-2px);
        }
    </style>
</head>
<body>
    <div class="login-container">
        <h2>Login</h2>

        <?php if ($error): ?>
            <div class="error-message"><?php echo $error; ?></div>
        <?php endif; ?>

        <form method="POST">
            <label>Username / Email:</label>
            <select name="username_email" required>
                <option value="">-- Select Username or Email --</option>
                <?php foreach ($users_dropdown as $user): ?>
                    <option value="<?php echo htmlspecialchars($user['username']); ?>">
                        <?php echo htmlspecialchars($user['username']) . " (" . htmlspecialchars($user['email']) . ")"; ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <label>Password:</label>
            <input type="password" name="password" required>

            <button type="submit">Login</button>
        </form>

        <div class="link">
            <a href="forgot_password.php">Forgot Password?</a>
        </div>
    </div>

    <div class="back-link">
        <a href="../index.php">← Back to Home</a>
    </div>
</body>
</html>
