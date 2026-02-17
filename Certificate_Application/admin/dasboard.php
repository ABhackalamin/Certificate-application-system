<?php  
include 'auth.php';

?>


<!DOCTYPE html>
<html>
<head>
    <!-- Favicons -->
    <link rel="icon" type="image/jpeg" href="../assets/pust_logo.jpg">
    <link rel="apple-touch-icon" href="../assets/pust_logo.jpg">
    <title>Dashboard</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f2f2f2;
            text-align: center;
            padding: 50px;
        }

        h1 {
            color: #333;
        }

        .btn-container {
            margin-top: 40px;
        }

        .btn-container a {
            display: inline-block;
            padding: 12px 25px;
            margin: 10px;
            font-size: 16px;
            background-color: #007BFF;
            color: white;
            text-decoration: none;
            border-radius: 6px;
            transition: background-color 0.3s;
        }

        .btn-container a:hover {
            background-color: #0056b3;
        }

        .logout {
            margin-top: 30px;
            font-size: 16px;
        }

        .logout a {
            color: red;
            text-decoration: none;
            font-weight: bold;
        }

        .logout a:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>

    <h1>🎛️ Welcome to Masud Physics Professionals Admin Panel</h1>
    <div class="btn-container">
        <a href="chairman_input_panel.php">Chairman Info Input</a>
        <a href="download_application_form.php"><i class="fas fa-download"></i> Download Application Form</a>
    </div>

    <div class="logout">
        <p><a href="logout.php">🚪 Logout</a></p>
    </div>

</body>
</html>


