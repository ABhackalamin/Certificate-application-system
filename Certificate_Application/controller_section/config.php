<?php
date_default_timezone_set('Asia/Dhaka');
include '../db_connect.php';

// Create controller_login_info table if not exists
$sql = "CREATE TABLE IF NOT EXISTS controller_login_info (
    id INT(11) AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(100) NOT NULL UNIQUE,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    otp_code VARCHAR(6) DEFAULT NULL,
    otp_expires DATETIME DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)";

if (!$conn->query($sql)) {
    die("Error creating controller_login_info table: " . $conn->error);
}

// Insert sample user if table is empty
$result = $conn->query("SELECT COUNT(*) as count FROM controller_login_info");
$row = $result->fetch_assoc();

if ($row['count'] == 0) {
    $sample_users = [
        [
            'username' => 'controller', 
            'email' => 'alaminabl20110@gmail.com',
            'password' => password_hash('123456', PASSWORD_DEFAULT)
        ]
    ];

    $stmt = $conn->prepare("INSERT INTO controller_login_info (username, email, password) VALUES (?, ?, ?)");
    
    foreach ($sample_users as $user) {
        $stmt->bind_param("sss", $user['username'], $user['email'], $user['password']);
        $stmt->execute();
    }
    
    $stmt->close();
}

// Return the connection object
return $conn;
?>