<?php
include 'auth.php';

include '../db_connect.php';

// Connect without database first
$conn = new mysqli($host, $user, $pass);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Create Database if not exists
$sql = "CREATE DATABASE IF NOT EXISTS $db_name";
$conn->query($sql);

// Now connect to the new database
$conn = new mysqli($host, $user, $pass, $db_name);

// Create Table if not exists
$table = "
CREATE TABLE IF NOT EXISTS chairman_list (
    id INT AUTO_INCREMENT PRIMARY KEY,
    department VARCHAR(50),
    email VARCHAR(100),
    password VARCHAR(255)
)";
$conn->query($table);

// Insert Data After Form Submit
if (isset($_POST['submit'])) {

    $department = $_POST['department'];
    $email = $_POST['email'];
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);

    $insert = "INSERT INTO chairman_list (department, email, password)
               VALUES ('$department', '$email', '$password')";

    if ($conn->query($insert) === TRUE) {
        echo "<script>alert('Chairman Added Successfully');</script>";
    } else {
        echo "Error: " . $conn->error;
    }
}

?>

<!DOCTYPE html>
<html>
<head>
    <!-- Favicons -->
    <link rel="icon" type="image/jpeg" href="../assets/pust_logo.jpg">
    <link rel="apple-touch-icon" href="../assets/pust_logo.jpg">
    <title>Chairman Panel</title>

    <style>
        body { font-family: Arial; background: #f4f4f4; padding: 40px; }
        .form-box {
            width: 450px; background: #fff; padding: 25px; margin: auto;
            border-radius: 8px; box-shadow: 0 0 10px #ccc;
        }
        input, select {
            width: 100%; padding: 10px; margin: 12px 0;
            border-radius: 5px; border: 1px solid #777;
        }
        button {
            background: blue; color: white; padding: 10px 20px;
            border: 0; border-radius: 5px; cursor: pointer;
        }
    </style>
</head>
<body>

<div class="form-box">
    <h2>Add Chairman Details</h2>

    <form method="POST">

        <label>Select Department:</label>
        <select name="department" required>
            <option value="">-- Select Department --</option>
            <option value="CSE">Computer Science and Engineering (CSE)</option>
            <option value="EEE">Electrical and Electronic Engineering (EEE)</option>
            <option value="MATH">Mathematics (MATH)</option>
            <option value="BBA">Business Administration (BBA)</option>
            <option value="EECE">Electrical, Electronic and Communication Engineering (EECE)</option>
            <option value="ICE">Information and Communication Engineering (ICE)</option>
            <option value="PHY">Physics (PHY)</option>
            <option value="ECON">Economics (ECON)</option>
            <option value="GEO">Geography and Environment (GEO)</option>
            <option value="BAN">Bangla (BAN)</option>
            <option value="CE">Civil Engineering (CE)</option>
            <option value="ARCH">Architecture (ARCH)</option>
            <option value="PHARM">Pharmacy (PHARM)</option>
            <option value="CHEM">Chemistry (CHEM)</option>
            <option value="SW">Social Work (SW)</option>
            <option value="STAT">Statistics (STAT)</option>
            <option value="URP">Urban and Regional Planning (URP)</option>
            <option value="ENG">English (ENG)</option>
            <option value="PA">Public Administration (PA)</option>
            <option value="HIST">History (HIST)</option>
            <option value="THM">Tourism and Hospitality Management (THM)</option>
        </select>

        <label>Email Address:</label>
        <input type="email" name="email" required>

        <label>Password:</label>
        <input type="password" name="password" required>

        <button type="submit" name="submit">Add Chairman</button>

    </form>
</div>

</body>
</html>
