<?php
date_default_timezone_set('Asia/Dhaka');
include '../db_connect.php';

// Create chairman_login_info table if not exists
$sql = "CREATE TABLE IF NOT EXISTS chairman_login_info (
    id INT(11) AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(150) NOT NULL UNIQUE,
    email VARCHAR(150) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role VARCHAR(20) DEFAULT 'admin',
    otp_code VARCHAR(6) DEFAULT NULL,
    otp_expires DATETIME DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)";

if (!$conn->query($sql)) {
    die("Error creating chairman_login_info table: " . $conn->error);
}

// Insert sample users if table is empty
$result = $conn->query("SELECT COUNT(*) as count FROM chairman_login_info");
$row = $result->fetch_assoc();

if ($row['count'] == 0) {
    $sample_users = [
        ['username' => 'Computer Science and Engineering', 'email' => 'cse@pust.ac.bd', 'password' => password_hash('123456', PASSWORD_DEFAULT)],
        ['username' => 'Electrical and Electronic Engineering', 'email' => 'chairman.eee@pust.ac.bd', 'password' => password_hash('123456', PASSWORD_DEFAULT)],
        ['username' => 'Mathematics', 'email' => 'chairman.math@pust.ac.bd', 'password' => password_hash('123456', PASSWORD_DEFAULT)],
        ['username' => 'Business Administration', 'email' => 'chairman_dba@pust.ac.bd', 'password' => password_hash('123456', PASSWORD_DEFAULT)],
        ['username' => 'Electrical, Electronic and Communication Engineering', 'email' => 'chairman.eece@pust.ac.bd', 'password' => password_hash('123456', PASSWORD_DEFAULT)],
        ['username' => 'Information and Communication Engineering', 'email' => 'chairman.ice@pust.ac.bd', 'password' => password_hash('123456', PASSWORD_DEFAULT)],
        ['username' => 'Physics', 'email' => 'chairman.phy@pust.ac.bd', 'password' => password_hash('123456', PASSWORD_DEFAULT)],
        ['username' => 'Economics', 'email' => 'economics@pust.ac.bd', 'password' => password_hash('123456', PASSWORD_DEFAULT)],
        ['username' => 'Geography and Environment', 'email' => 'chairman.ge@pust.ac.bd', 'password' => password_hash('123456', PASSWORD_DEFAULT)],
        ['username' => 'Bangla', 'email' => 'chairman.bangla@pust.ac.bd', 'password' => password_hash('123456', PASSWORD_DEFAULT)],
        ['username' => 'Civil Engineering', 'email' => 'chairman.ce@pust.ac.bd', 'password' => password_hash('123456', PASSWORD_DEFAULT)],
        ['username' => 'Architecture', 'email' => 'chairman.arch@pust.ac.bd', 'password' => password_hash('123456', PASSWORD_DEFAULT)],
        ['username' => 'Pharmacy', 'email' => 'chair.pharm@pust.ac.bd', 'password' => password_hash('123456', PASSWORD_DEFAULT)],
        ['username' => 'Chemistry', 'email' => 'chairman.che@pust.ac.bd', 'password' => password_hash('123456', PASSWORD_DEFAULT)],
        ['username' => 'Social Work', 'email' => 'chairman.sw@pust.ac.bd', 'password' => password_hash('123456', PASSWORD_DEFAULT)],
        ['username' => 'Statistics', 'email' => 'chairman.stat@pust.ac.bd', 'password' => password_hash('123456', PASSWORD_DEFAULT)],
        ['username' => 'Urban and Regional Planning', 'email' => 'chairman.urp@pust.ac.bd', 'password' => password_hash('123456', PASSWORD_DEFAULT)],
        ['username' => 'English', 'email' => 'chair_english@pust.ac.bd', 'password' => password_hash('123456', PASSWORD_DEFAULT)],
        ['username' => 'Public Administration', 'email' => 'chairman.pa@pust.ac.bd', 'password' => password_hash('123456', PASSWORD_DEFAULT)],
        ['username' => 'History', 'email' => 'chairman.hbs@pust.ac.bd', 'password' => password_hash('123456', PASSWORD_DEFAULT)],
        ['username' => 'Tourism and Hospitality Management', 'email' => 'thm@pust.ac.bd', 'password' => password_hash('123456', PASSWORD_DEFAULT)]
    ];

    $stmt = $conn->prepare("INSERT INTO chairman_login_info (username, email, password, role) VALUES (?, ?, ?, 'admin')");
    
    foreach ($sample_users as $user) {
        $username = trim($user['username']);
        $email = trim($user['email']);
        $password = $user['password'];
        $stmt->bind_param("sss", $username, $email, $password);
        $stmt->execute();
    }
    
    $stmt->close();
}

// Return the connection object
return $conn;
?>
