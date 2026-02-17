<?php
date_default_timezone_set('Asia/Dhaka');
session_start();

// 30 সেকেন্ড timeout
$timeout_duration = 300;

// যদি লগইন করা থাকে
if (isset($_SESSION['loggedin']) && $_SESSION['loggedin'] === true) {
    // Session এর মধ্যে last_activity আছে কিনা চেক করো
    if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity']) > $timeout_duration) {
        // সময় শেষ — session destroy করে logout
        session_unset();
        session_destroy();
        header("Location: login.php?timeout=1");
        exit();
    }
    
    // না হলে last_activity update করো
    $_SESSION['last_activity'] = time();
} else {
    header("Location: login.php");
    exit();
}
?>
