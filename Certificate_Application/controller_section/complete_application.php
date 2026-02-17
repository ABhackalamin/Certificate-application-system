<?php
session_start();

// Check if user is logged in and is a controller
if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'controller') {
    header("Location: ../login.php");
    exit();
}

// Check if application ID is provided
if (!isset($_POST['application_id']) && !isset($_GET['id'])) {
    die("Invalid request: Application ID is missing");
}

// Get application ID from POST or GET
$application_id = isset($_POST['application_id']) ? $_POST['application_id'] : $_GET['id'];

// Database connection
$conn = require 'config.php';

// Start transaction
$conn->begin_transaction();

try {
    // Fetch the application from chairman_approved table
    $stmt = $conn->prepare("SELECT * FROM chairman_approved WHERE id = ?");
    $stmt->bind_param("i", $application_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        throw new Exception("Application not found in chairman_approved table");
    }
    
    $application = $result->fetch_assoc();
    
    // Insert into controller_approved table
    $insert_stmt = $conn->prepare("INSERT INTO controller_approved 
        (application_id, application_type, application_for, degree_name, submission_date, 
        department_name, roll_no, reg_no, academic_year, examination_year, held_in, cgpa, hall_name,
        student_name_bangla, student_name_english, father_name_bangla, father_name_english,
        mother_name_bangla, mother_name_english, student_phone, nid, date_of_birth,
        village, `union`, subdistrict, district, receipt_no, paydate, amount,
        photo_path, signature_path, merged_documents_path, chairman_approved_date, controller_approved_date)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())");
    
    $insert_stmt->bind_param("sssssssssssssssssssssssssssssssss",
        $application['application_id'],
        $application['application_type'],
        $application['application_for'],
        $application['degree_name'],
        $application['submission_date'],
        $application['department_name'],
        $application['roll_no'],
        $application['reg_no'],
        $application['academic_year'],
        $application['examination_year'],
        $application['held_in'],
        $application['cgpa'],
        $application['hall_name'],
        $application['student_name_bangla'],
        $application['student_name_english'],
        $application['father_name_bangla'],
        $application['father_name_english'],
        $application['mother_name_bangla'],
        $application['mother_name_english'],
        $application['student_phone'],
        $application['nid'],
        $application['date_of_birth'],
        $application['village'],
        $application['union'],
        $application['subdistrict'],
        $application['district'],
        $application['receipt_no'],
        $application['paydate'],
        $application['amount'],
        $application['photo_path'],
        $application['signature_path'],
        $application['merged_documents_path'],
        $application['approved_date'] // This is the chairman's approval date from chairman_approved table
    );
    
    if (!$insert_stmt->execute()) {
        throw new Exception("Failed to insert into controller_approved: " . $insert_stmt->error);
    }
    
    // Delete from chairman_approved table
    $delete_stmt = $conn->prepare("DELETE FROM chairman_approved WHERE id = ?");
    $delete_stmt->bind_param("i", $application_id);
    
    if (!$delete_stmt->execute()) {
        throw new Exception("Failed to delete from chairman_approved: " . $delete_stmt->error);
    }
    
    // Commit transaction
    $conn->commit();
    
    // Redirect with success message
    $_SESSION['success_message'] = "Application completed successfully!";
    header("Location: controller_dasboard.php?status=completed");
    exit();
    
} catch (Exception $e) {
    // Rollback on error
    $conn->rollback();
    
    // Log error and redirect with error message
    error_log("Complete Application Error: " . $e->getMessage());
    $_SESSION['error_message'] = "Error completing application: " . $e->getMessage();
    header("Location: controller_dasboard.php?status=error");
    exit();
}

$conn->close();
?>