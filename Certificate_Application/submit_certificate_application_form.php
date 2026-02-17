<?php
date_default_timezone_set('Asia/Dhaka');

// Prevent resubmission on page refresh using token system
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Check if this is a resubmission of the same form (page refresh)
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['form_token']) && isset($_SESSION['last_form_token'])) {
        if ($_POST['form_token'] === $_SESSION['last_form_token']) {
            // This is a page refresh resubmission, redirect to avoid duplicate
            if (isset($_SESSION['last_application_id'])) {
                header("Location: " . $_SERVER['PHP_SELF'] . "?resubmit=1&app_id=" . $_SESSION['last_application_id']);
                exit();
            }
        }
    }
}

// Connect to the database
include 'db_connect.php';

// Initialize variables
$errors = [];
$success = false;
$application_id = '';

// Create certificate applications table if not exists
function createCertificateTable($conn) {
    $checkTable = "SHOW TABLES LIKE 'certificate_applications'";
    $result = $conn->query($checkTable);
    
    if ($result->num_rows == 0) {
        $sqlCreateTable = "
        CREATE TABLE `certificate_applications` (
            id INT AUTO_INCREMENT PRIMARY KEY,
            application_id VARCHAR(20) NOT NULL UNIQUE,
            application_type VARCHAR(20) NOT NULL,
            application_for TEXT NOT NULL,
            degree_name VARCHAR(100) NOT NULL,
            department_name VARCHAR(100) NOT NULL,
            roll_no VARCHAR(50) NOT NULL,
            reg_no VARCHAR(50) NOT NULL,
            academic_year VARCHAR(20),
            cgpa VARCHAR(10),
            hall_name VARCHAR(100),
            examination_year VARCHAR(10),
            held_in VARCHAR(10),
            student_name_bangla VARCHAR(200),
            student_name_english VARCHAR(200) NOT NULL,
            father_name_bangla VARCHAR(200),
            father_name_english VARCHAR(200) NOT NULL,
            mother_name_bangla VARCHAR(200),
            mother_name_english VARCHAR(200) NOT NULL,
            student_phone VARCHAR(15),
            student_email VARCHAR(100),
            nid VARCHAR(20),
            date_of_birth DATE,
            village VARCHAR(100),
            `union` VARCHAR(100),
            subdistrict VARCHAR(100),
            district VARCHAR(100),
            receipt_no VARCHAR(50),
            paydate DATE,
            amount VARCHAR(20),
            photo_path VARCHAR(255),
            signature_path VARCHAR(255),
            merged_documents_path VARCHAR(255),
            submission_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            status VARCHAR(20) DEFAULT 'pending',
            INDEX idx_application_id (application_id),
            INDEX idx_roll_no (roll_no),
            INDEX idx_reg_no (reg_no),
            INDEX idx_status (status)
        );
        ";
        
        if (!$conn->query($sqlCreateTable)) {
            throw new Exception("Error creating certificate_applications table: " . $conn->error);
        }
    } else {
        $checkColumn = "SHOW COLUMNS FROM certificate_applications LIKE 'application_for'";
        $result = $conn->query($checkColumn);
        if ($result->num_rows == 0) {
            $addColumn = "ALTER TABLE certificate_applications ADD COLUMN application_for TEXT NOT NULL AFTER application_type";
            $conn->query($addColumn);
        }
        
        // Check and add student_email column if it doesn't exist
        $checkEmailColumn = "SHOW COLUMNS FROM certificate_applications LIKE 'student_email'";
        $emailResult = $conn->query($checkEmailColumn);
        if ($emailResult->num_rows == 0) {
            $addEmailColumn = "ALTER TABLE certificate_applications ADD COLUMN student_email VARCHAR(100) AFTER student_phone";
            $conn->query($addEmailColumn);
        }
    }
    return true;
}

// Create table
try {
    createCertificateTable($conn);
} catch (Exception $e) {
    die("Database setup error: " . $e->getMessage());
}

// Function to handle file uploads
function uploadFile($file, $prefix = '') {
    $target_dir = "uploads/certificates/";
    
    if (!file_exists($target_dir)) {
        mkdir($target_dir, 0777, true);
    }
    
    if ($file['error'] == UPLOAD_ERR_NO_FILE) {
        return ["success" => true, "path" => ''];
    }
    
    if ($file['error'] != UPLOAD_ERR_OK) {
        return ["success" => false, "message" => "File upload failed."];
    }
    
    $file_extension = strtolower(pathinfo($file["name"], PATHINFO_EXTENSION));
    $allowed_types = ["jpg", "jpeg", "png", "pdf"];
    
    if (!in_array($file_extension, $allowed_types)) {
        return ["success" => false, "message" => "Only JPG, PNG & PDF files are allowed."];
    }
    
    $max_size = ($file_extension == 'pdf') ? 10000000 : 500000;
    if ($file["size"] > $max_size) {
        $size_text = ($file_extension == 'pdf') ? '10MB' : '500KB';
        return ["success" => false, "message" => "File size exceeds $size_text limit."];
    }
    
    $new_filename = $prefix . '_' . time() . '_' . uniqid() . '.' . $file_extension;
    $target_file = $target_dir . $new_filename;
    
    if (move_uploaded_file($file["tmp_name"], $target_file)) {
        return ["success" => true, "path" => $target_file];
    } else {
        return ["success" => false, "message" => "Failed to save file."];
    }
}

// Only process if form is submitted via POST
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    try {
        $required_fields = [
            'application_type' => 'Application Type',
            'application_for' => 'Application for',
            'degree_name' => 'Degree Name',
            'department_name' => 'Department Name',
            'roll_no' => 'Roll No',
            'reg_no' => 'Registration No',
            'academic_year' => 'Academic Year',
            'cgpa' => 'CGPA',
            'hall_name' => 'Hall Name',
            'student_name_bangla' => 'Full Name Bangla',
            'student_name_english' => 'Full Name English',
            'father_name_bangla' => "Father's Name Bangla",
            'father_name_english' => "Father's Name English",
            'mother_name_bangla' => "Mother's Name Bangla",
            'mother_name_english' => "Mother's Name English"
        ];
        
        foreach ($required_fields as $field => $label) {
            if (empty($_POST[$field])) {
                $errors[] = "$label is required.";
            }
        }
        
        $photo_path = '';
        if (isset($_FILES['photo']) && $_FILES['photo']['error'] != UPLOAD_ERR_NO_FILE) {
            $photo_upload = uploadFile($_FILES['photo'], 'photo');
            if (!$photo_upload['success']) {
                $errors[] = "Photo upload error: " . $photo_upload['message'];
            } else {
                $photo_path = $photo_upload['path'];
            }
        } else {
            $errors[] = "Passport photo is required.";
        }
        
        $signature_path = '';
        if (isset($_FILES['signature']) && $_FILES['signature']['error'] != UPLOAD_ERR_NO_FILE) {
            $signature_upload = uploadFile($_FILES['signature'], 'signature');
            if (!$signature_upload['success']) {
                $errors[] = "Signature upload error: " . $signature_upload['message'];
            } else {
                $signature_path = $signature_upload['path'];
            }
        } else {
            $errors[] = "Signature is required.";
        }
        
        $merged_documents_path = '';
        if (isset($_FILES['merged_documents']) && $_FILES['merged_documents']['error'] != UPLOAD_ERR_NO_FILE) {
            $merged_upload = uploadFile($_FILES['merged_documents'], 'merged_docs');
            if (!$merged_upload['success']) {
                $errors[] = "Merged documents upload error: " . $merged_upload['message'];
            } else {
                $merged_documents_path = $merged_upload['path'];
            }
        } else {
            $errors[] = "Merged PDF document is required.";
        }
        
        if (empty($errors)) {
            $application_id = 'CERT' . date('Ymd') . rand(1000, 9999);
            
            $check_id = "SELECT COUNT(*) as count FROM certificate_applications WHERE application_id = '$application_id'";
            $result = $conn->query($check_id);
            $row = $result->fetch_assoc();
            
            while ($row['count'] > 0) {
                $application_id = 'CERT' . date('Ymd') . rand(1000, 9999);
                $result = $conn->query($check_id);
                $row = $result->fetch_assoc();
            }
            
            $application_type = mysqli_real_escape_string($conn, trim($_POST['application_type']));
            $application_for = mysqli_real_escape_string($conn, trim($_POST['application_for']));
            $degree_name = mysqli_real_escape_string($conn, trim($_POST['degree_name']));
            $department_name = mysqli_real_escape_string($conn, trim($_POST['department_name']));
            $roll_no = mysqli_real_escape_string($conn, trim($_POST['roll_no']));
            $reg_no = mysqli_real_escape_string($conn, trim($_POST['reg_no']));
            $academic_year = mysqli_real_escape_string($conn, trim($_POST['academic_year']));
            $cgpa = mysqli_real_escape_string($conn, trim($_POST['cgpa']));
            $hall_name = mysqli_real_escape_string($conn, trim($_POST['hall_name']));
            $examination_year = mysqli_real_escape_string($conn, trim($_POST['examination_year'] ?? ''));
            $held_in = mysqli_real_escape_string($conn, trim($_POST['held_in'] ?? ''));
            
            $student_name_bangla = mysqli_real_escape_string($conn, trim($_POST['student_name_bangla']));
            $student_name_english = mysqli_real_escape_string($conn, trim($_POST['student_name_english']));
            $father_name_bangla = mysqli_real_escape_string($conn, trim($_POST['father_name_bangla']));
            $father_name_english = mysqli_real_escape_string($conn, trim($_POST['father_name_english']));
            $mother_name_bangla = mysqli_real_escape_string($conn, trim($_POST['mother_name_bangla']));
            $mother_name_english = mysqli_real_escape_string($conn, trim($_POST['mother_name_english']));
            
            $student_phone = mysqli_real_escape_string($conn, trim($_POST['student_phone'] ?? ''));
            $student_email = mysqli_real_escape_string($conn, trim($_POST['student_email'] ?? ''));
            $nid = mysqli_real_escape_string($conn, trim($_POST['nid'] ?? ''));
            $date_of_birth = !empty($_POST['date_of_birth']) ? mysqli_real_escape_string($conn, $_POST['date_of_birth']) : NULL;
            
            $village = mysqli_real_escape_string($conn, trim($_POST['village'] ?? ''));
            $union = mysqli_real_escape_string($conn, trim($_POST['union'] ?? ''));
            $subdistrict = mysqli_real_escape_string($conn, trim($_POST['subdistrict'] ?? ''));
            $district = mysqli_real_escape_string($conn, trim($_POST['district'] ?? ''));
            
            $receipt_no = mysqli_real_escape_string($conn, trim($_POST['receipt_no'] ?? ''));
            $paydate = !empty($_POST['paydate']) ? mysqli_real_escape_string($conn, $_POST['paydate']) : NULL;
            $amount = mysqli_real_escape_string($conn, trim($_POST['amount'] ?? ''));
            
            $sql = "INSERT INTO certificate_applications (
                application_id, application_type, application_for, degree_name, department_name, roll_no, reg_no,
                academic_year, cgpa, hall_name, examination_year, held_in,
                student_name_bangla, student_name_english, 
                father_name_bangla, father_name_english,
                mother_name_bangla, mother_name_english,
                student_phone, student_email, nid, date_of_birth,
                village, `union`, subdistrict, district,
                receipt_no, paydate, amount,
                photo_path, signature_path, merged_documents_path, status
            ) VALUES (
                '$application_id', '$application_type', '$application_for', '$degree_name', '$department_name', '$roll_no', '$reg_no',
                '$academic_year', '$cgpa', '$hall_name', '$examination_year', '$held_in',
                '$student_name_bangla', '$student_name_english',
                '$father_name_bangla', '$father_name_english',
                '$mother_name_bangla', '$mother_name_english',
                '$student_phone', '$student_email', '$nid', " . ($date_of_birth ? "'$date_of_birth'" : "NULL") . ",
                '$village', '$union', '$subdistrict', '$district',
                '$receipt_no', " . ($paydate ? "'$paydate'" : "NULL") . ", '$amount',
                '$photo_path', '$signature_path', '$merged_documents_path', 'pending'
            )";
            
            if ($conn->query($sql) === TRUE) {
                $success = true;
                
                // Store the form token to prevent refresh resubmission
                if (isset($_POST['form_token'])) {
                    $_SESSION['last_form_token'] = $_POST['form_token'];
                    $_SESSION['last_application_id'] = $application_id;
                }
                
                $_SESSION['cert_application_data'] = [
                    'application_id' => $application_id,
                    'application_type' => $application_type,
                    'application_for' => $application_for,
                    'degree_name' => $degree_name,
                    'department_name' => $department_name,
                    'roll_no' => $roll_no,
                    'reg_no' => $reg_no,
                    'academic_year' => $academic_year,
                    'cgpa' => $cgpa,
                    'hall_name' => $hall_name,
                    'examination_year' => $examination_year,
                    'held_in' => $held_in,
                    'student_name_bangla' => $student_name_bangla,
                    'student_name_english' => $student_name_english,
                    'father_name_bangla' => $father_name_bangla,
                    'father_name_english' => $father_name_english,
                    'mother_name_bangla' => $mother_name_bangla,
                    'mother_name_english' => $mother_name_english,
                    'student_phone' => $student_phone,
                    'student_email' => $student_email,
                    'nid' => $nid,
                    'date_of_birth' => $date_of_birth,
                    'village' => $village,
                    'union' => $union,
                    'subdistrict' => $subdistrict,
                    'district' => $district,
                    'receipt_no' => $receipt_no,
                    'paydate' => $paydate,
                    'amount' => $amount,
                    'photo_path' => $photo_path,
                    'signature_path' => $signature_path,
                    'merged_documents_path' => $merged_documents_path
                ];
            } else {
                $errors[] = "Database error: " . $conn->error;
            }
        }
        
    } catch (Exception $e) {
        $errors[] = "An error occurred: " . $e->getMessage();
    }
} else {
    // Check if this is a redirect from resubmission detection
    if (isset($_GET['resubmit']) && isset($_GET['app_id'])) {
        // Retrieve the application data from database
        $app_id = mysqli_real_escape_string($conn, $_GET['app_id']);
        $query = "SELECT * FROM certificate_applications WHERE application_id = '$app_id' LIMIT 1";
        $result = $conn->query($query);
        
        if ($result && $result->num_rows > 0) {
            $db_data = $result->fetch_assoc();
            $_SESSION['cert_application_data'] = $db_data;
            $success = true;
            $app_data = $db_data;
        } else {
            header("Location: certificate_application_form.php");
            exit();
        }
    } else {
        header("Location: certificate_application_form.php");
        exit();
    }
}

if (!isset($app_data)) {
    $app_data = $_SESSION['cert_application_data'] ?? [];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <!-- Favicons -->
    <link rel="icon" type="image/jpeg" href="assets/pust_logo.jpg">
    <link rel="apple-touch-icon" href="assets/pust_logo.jpg">
    <title>Certificate Application Result</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Noto+Sans+Bengali:wght@400;600;700&display=swap" rel="stylesheet">
    
    <style>
        :root {
            --primary-color: #667eea;
            --primary-dark: #764ba2;
            --success-color: #059669;
            --error-color: #dc2626;
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
        }

        .container {
            max-width: 900px;
            margin: 0 auto;
            background: white;
            border-radius: 15px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.2);
            overflow: hidden;
            animation: slideIn 0.6s ease-out;
        }

        @keyframes slideIn {
            from { opacity: 0; transform: translateY(-30px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .header {
            background: linear-gradient(135deg, var(--primary-color), var(--primary-dark));
            color: white;
            padding: 40px;
            text-align: center;
        }

        .header h1 { font-size: 2.5rem; margin-bottom: 10px; }

        .content { padding: 40px; }

        .result-box {
            padding: 30px;
            border-radius: 15px;
            margin-bottom: 30px;
            border-left: 6px solid;
        }

        .success-box {
            background: linear-gradient(135deg, #d1fae5, #a7f3d0);
            border-color: var(--success-color);
            color: #047857;
        }

        .error-box {
            background: linear-gradient(135deg, #fecaca, #fca5a5);
            border-color: var(--error-color);
            color: #991b1b;
        }

        .result-icon {
            font-size: 4rem;
            margin-bottom: 20px;
            text-align: center;
            display: block;
        }

        .result-title {
            font-size: 1.8rem;
            font-weight: bold;
            margin-bottom: 15px;
            text-align: center;
        }

        .application-id {
            background: linear-gradient(135deg, #fbbf24, #f59e0b);
            color: white;
            padding: 15px 20px;
            border-radius: 10px;
            text-align: center;
            font-size: 1.3rem;
            font-weight: bold;
            margin: 20px 0;
        }

        .details-section {
            background: #f8f9fa;
            padding: 25px;
            border-radius: 12px;
            margin: 20px 0;
        }

        .details-section h3 {
            color: var(--primary-color);
            margin-bottom: 20px;
            font-size: 1.3rem;
            border-bottom: 2px solid var(--primary-color);
            padding-bottom: 10px;
        }

        .detail-row {
            display: flex;
            justify-content: space-between;
            padding: 10px 0;
            border-bottom: 1px solid #e5e7eb;
        }

        .detail-label { font-weight: 600; color: #333; }

        .detail-value {
            color: #666;
            text-align: right;
            max-width: 60%;
        }

        .bangla-text {
            font-family: 'Noto Sans Bengali', 'SolaimanLipi', 'Kalpurush', sans-serif !important;
            font-size: 15px;
            line-height: 1.8;
        }

        .photo-signature-container {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin: 20px 0;
            gap: 20px;
        }

        .photo-display, .signature-display { text-align: center; flex: 1; }

        .photo-display img {
            max-width: 200px;
            max-height: 250px;
            border-radius: 10px;
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
            border: 3px solid var(--primary-color);
        }

        .signature-display img {
            max-width: 250px;
            max-height: 100px;
            border-radius: 8px;
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
            border: 2px solid var(--primary-color);
            background: white;
            padding: 5px;
        }

        .photo-display p, .signature-display p {
            margin-top: 10px;
            font-weight: 600;
            color: #333;
        }

        @media print {
            body { background: white; padding: 0; }
            .container { box-shadow: none; max-width: 100%; border-radius: 0; }
            .actions { display: none !important; }
            .result-box, .details-section { page-break-inside: avoid; }
            .bangla-text { font-family: 'Noto Sans Bengali', 'SolaimanLipi', 'Kalpurush', sans-serif !important; }
        }

        .actions {
            display: flex;
            gap: 15px;
            justify-content: center;
            margin-top: 30px;
            flex-wrap: wrap;
        }

        .btn {
            padding: 12px 25px;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s ease;
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--primary-color), var(--primary-dark));
            color: white;
        }

        .btn-success {
            background: linear-gradient(135deg, #10b981, #059669);
            color: white;
        }

        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(0,0,0,0.2);
        }

        .error-list { list-style: none; margin: 20px 0; }

        .error-list li {
            background: #fef2f2;
            color: #991b1b;
            padding: 10px 15px;
            margin: 8px 0;
            border-radius: 6px;
            border-left: 4px solid #dc2626;
        }

        .info-note {
            background: #fff3cd;
            border-left: 4px solid #ffc107;
            padding: 15px;
            margin: 20px 0;
            border-radius: 5px;
            color: #856404;
        }

        .info-note i { margin-right: 8px; }

        @media (max-width: 768px) {
            .header h1 { font-size: 2rem; }
            .content { padding: 20px; }
            .photo-signature-container { flex-direction: column; align-items: center; }
            .actions { flex-direction: column; }
            .btn { width: 100%; justify-content: center; }
            .detail-row { flex-direction: column; gap: 5px; }
            .detail-value { text-align: left; max-width: 100%; }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Certificate Application</h1>
            <p>Application Submission Result</p>
        </div>

        <div class="content">
            <?php if (!empty($errors)): ?>
                <div class="result-box error-box">
                    <i class="fas fa-times-circle result-icon"></i>
                    <div class="result-title">Application Submission Failed</div>
                    <ul class="error-list">
                        <?php foreach ($errors as $error): ?>
                            <li><?php echo htmlspecialchars($error); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>

                <div class="actions">
                    <a href="certificate_application_form.php" class="btn btn-primary">
                        <i class="fas fa-arrow-left"></i> Try Again
                    </a>
                </div>

            <?php elseif ($success && !empty($app_data)): ?>
                <div class="result-box success-box">
                    <i class="fas fa-check-circle result-icon"></i>
                    <div class="result-title">Application Submitted Successfully!</div>
                    
                    <div class="application-id">
                        <i class="fas fa-id-card"></i>
                        Application ID: <?php echo htmlspecialchars($app_data['application_id']); ?>
                    </div>
                </div>

                

                <div class="details-section" id="printableArea">
                    <h3>Application Details</h3>
                    
                    <div class="photo-signature-container">
                        <?php if (!empty($app_data['photo_path']) && file_exists($app_data['photo_path'])): ?>
                            <div class="photo-display">
                                <img src="<?php echo htmlspecialchars($app_data['photo_path']); ?>" alt="Student Photo">
                                <p>Passport Photo</p>
                            </div>
                        <?php endif; ?>
                        
                        <?php if (!empty($app_data['signature_path']) && file_exists($app_data['signature_path'])): ?>
                            <div class="signature-display">
                                <img src="<?php echo htmlspecialchars($app_data['signature_path']); ?>" alt="Signature">
                                <p>Signature</p>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="detail-row">
                        <span class="detail-label">Application Type:</span>
                        <span class="detail-value"><?php echo htmlspecialchars($app_data['application_type']); ?></span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Application For:</span>
                        <span class="detail-value"><?php echo htmlspecialchars($app_data['application_for']); ?></span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Degree Name:</span>
                        <span class="detail-value"><?php echo htmlspecialchars($app_data['degree_name']); ?></span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Department:</span>
                        <span class="detail-value"><?php echo htmlspecialchars($app_data['department_name']); ?></span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Roll No:</span>
                        <span class="detail-value"><?php echo htmlspecialchars($app_data['roll_no']); ?></span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Registration No:</span>
                        <span class="detail-value"><?php echo htmlspecialchars($app_data['reg_no']); ?></span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Academic Year:</span>
                        <span class="detail-value"><?php echo htmlspecialchars($app_data['academic_year']); ?></span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">CGPA:</span>
                        <span class="detail-value"><?php echo htmlspecialchars($app_data['cgpa']); ?></span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Hall Name:</span>
                        <span class="detail-value"><?php echo htmlspecialchars($app_data['hall_name']); ?></span>
                    </div>

                    <h3 style="margin-top: 30px;">Personal Information</h3>
                    <div class="detail-row">
                        <span class="detail-label">Full Name (Bangla):</span>
                        <span class="detail-value bangla-text"><?php echo htmlspecialchars($app_data['student_name_bangla']); ?></span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Full Name (English):</span>
                        <span class="detail-value"><?php echo htmlspecialchars($app_data['student_name_english']); ?></span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Father's Name (Bangla):</span>
                        <span class="detail-value bangla-text"><?php echo htmlspecialchars($app_data['father_name_bangla']); ?></span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Father's Name (English):</span>
                        <span class="detail-value"><?php echo htmlspecialchars($app_data['father_name_english']); ?></span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Mother's Name (Bangla):</span>
                        <span class="detail-value bangla-text"><?php echo htmlspecialchars($app_data['mother_name_bangla']); ?></span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Mother's Name (English):</span>
                        <span class="detail-value"><?php echo htmlspecialchars($app_data['mother_name_english']); ?></span>
                    </div>
                    <?php if (!empty($app_data['student_phone'])): ?>
                    <div class="detail-row">
                        <span class="detail-label">Phone:</span>
                        <span class="detail-value"><?php echo htmlspecialchars($app_data['student_phone']); ?></span>
                    </div>
                    <?php endif; ?>
                    <?php if (!empty($app_data['student_email'])): ?>
                    <div class="detail-row">
                        <span class="detail-label">Email:</span>
                        <span class="detail-value"><?php echo htmlspecialchars($app_data['student_email']); ?></span>
                    </div>
                    <?php endif; ?>
                    <?php if (!empty($app_data['nid'])): ?>
                    <div class="detail-row">
                        <span class="detail-label">NID:</span>
                        <span class="detail-value"><?php echo htmlspecialchars($app_data['nid']); ?></span>
                    </div>
                    <?php endif; ?>
                    <?php if (!empty($app_data['date_of_birth'])): ?>
                    <div class="detail-row">
                        <span class="detail-label">Date of Birth:</span>
                        <span class="detail-value"><?php echo htmlspecialchars(date('d/m/Y', strtotime($app_data['date_of_birth']))); ?></span>
                    </div>
                    <?php endif; ?>

                    <?php if (!empty($app_data['village']) || !empty($app_data['union']) || !empty($app_data['subdistrict']) || !empty($app_data['district'])): ?>
                    <h3 style="margin-top: 30px;">Address Information</h3>
                    <?php endif; ?>
                    
                    <?php if (!empty($app_data['village'])): ?>
                    <div class="detail-row">
                        <span class="detail-label">Village:</span>
                        <span class="detail-value bangla-text"><?php echo htmlspecialchars($app_data['village']); ?></span>
                    </div>
                    <?php endif; ?>
                    <?php if (!empty($app_data['union'])): ?>
                    <div class="detail-row">
                        <span class="detail-label">Union:</span>
                        <span class="detail-value bangla-text"><?php echo htmlspecialchars($app_data['union']); ?></span>
                    </div>
                    <?php endif; ?>
                    <?php if (!empty($app_data['subdistrict'])): ?>
                    <div class="detail-row">
                        <span class="detail-label">Subdistrict:</span>
                        <span class="detail-value bangla-text"><?php echo htmlspecialchars($app_data['subdistrict']); ?></span>
                    </div>
                    <?php endif; ?>
                    <?php if (!empty($app_data['district'])): ?>
                    <div class="detail-row">
                        <span class="detail-label">District:</span>
                        <span class="detail-value bangla-text"><?php echo htmlspecialchars($app_data['district']); ?></span>
                    </div>
                    <?php endif; ?>

                    <?php if (!empty($app_data['examination_year'])): ?>
                    <h3 style="margin-top: 30px;">Examination Information</h3>
                    <div class="detail-row">
                        <span class="detail-label">Examination Year:</span>
                        <span class="detail-value"><?php echo htmlspecialchars($app_data['examination_year']); ?></span>
                    </div>
                    <?php endif; ?>
                    <?php if (!empty($app_data['held_in'])): ?>
                    <div class="detail-row">
                        <span class="detail-label">Held In:</span>
                        <span class="detail-value"><?php echo htmlspecialchars($app_data['held_in']); ?></span>
                    </div>
                    <?php endif; ?>
                    
                    <?php if (!empty($app_data['receipt_no']) || !empty($app_data['amount'])): ?>
                    <h3 style="margin-top: 30px;">Bank Information</h3>
                    <?php endif; ?>
                    <?php if (!empty($app_data['receipt_no'])): ?>
                    <div class="detail-row">
                        <span class="detail-label">Receipt No:</span>
                        <span class="detail-value"><?php echo htmlspecialchars($app_data['receipt_no']); ?></span>
                    </div>
                    <?php endif; ?>
                    <?php if (!empty($app_data['paydate'])): ?>
                    <div class="detail-row">
                        <span class="detail-label">Pay Date:</span>
                        <span class="detail-value"><?php echo htmlspecialchars(date('d/m/Y', strtotime($app_data['paydate']))); ?></span>
                    </div>
                    <?php endif; ?>
                    <?php if (!empty($app_data['amount'])): ?>
                    <div class="detail-row">
                        <span class="detail-label">Amount:</span>
                        <span class="detail-value"><?php echo htmlspecialchars($app_data['amount']); ?> BDT</span>
                    </div>
                    <?php endif; ?>
                </div>

                <div class="actions">
                    <button onclick="printAdmissionForm()" class="btn btn-success">
                        <i class="fas fa-print"></i> Print Form/Download
                    </button>
                    <a href="certificate_application_form.php" class="btn btn-primary">
                        <i class="fas fa-plus"></i> New Application
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
    function printAdmissionForm() {
        const printWindow = window.open('', '', 'height=900,width=800');

        printWindow.document.write('<html><head><title>Certificate Application Form</title>');
        printWindow.document.write('<meta charset="UTF-8">');
        printWindow.document.write('<link href="https://fonts.googleapis.com/css2?family=Noto+Sans+Bengali:wght@400;600;700&display=swap" rel="stylesheet">');
        printWindow.document.write('<style>');
        printWindow.document.write(`
            @page { size: A4; margin: .5cm; }
            @media print {
                html, body { width: 210mm; height: 297mm; margin: 0; padding: 0; font-size: 10pt; -webkit-print-color-adjust: exact; }
            }
            body { font-family: Arial, sans-serif; padding: 20px; margin: 0; line-height: 1.4; color: #333; }
            .bangla-text { font-family: 'Noto Sans Bengali', 'SolaimanLipi', 'Kalpurush', sans-serif; }
            .header { text-align: center; padding-bottom: 10px; margin-bottom: 10px; }
            .logo { width: 80px; height: 80px; margin: 0 auto 15px; display: block; }
            .institute-name { font-size: 22px; font-weight: bold; color: #1a73e8; margin: 10px 0 5px; text-transform: uppercase; letter-spacing: 1px; }
            .form-title { font-size: 16px; color: #666; margin: 5px 0; text-decoration: underline; }
            table { width: 100%; border-collapse: collapse; margin-bottom: 10px; font-size: 10pt; }
            td, th { border: 1px solid #ddd; padding: 6px 8px; text-align: left; }
            th { background-color: #f8f9fa; font-weight: bold; width: 35%; color: #495057; }
            td { background-color: #fff; }
            .section-title { background: #f8f9fa; color: #1a73e8; font-weight: bold; font-size: 12px; padding: 6px 10px; border-left: 4px solid #1a73e8; margin: 15px 0 8px 0; text-transform: uppercase; }
            .student-photo { width: 100px; height: 130px; border: 2px solid #ccc; border-radius: 4px; object-fit: cover; }
            .signature-img { width: 150px; height: 60px; border: 1px solid #ccc; object-fit: contain; }
            .signature-section { margin-top: 30px; text-align: center; }
            .footer { margin-top: 20px; text-align: center; font-size: 9px; color: #666; border-top: 1px solid #eee; padding-top: 8px; }
        `);
        printWindow.document.write('</style></head><body>');

        // Header Section
        printWindow.document.write(`
            <div class="header">
                <table style="width: 100%; border: none;">
                    <tr>
                        <td style="width: 120px; vertical-align: middle; border: none; text-align: center;">
                            <img src="assets/pust_logo.jpg" alt="Logo" class="logo" onerror="this.style.display='none'">
                        </td>
                        <td style="vertical-align: middle; border: none; text-align: left;">
                            <div class="institute-name">Pabna University of Science and Technology</div>
                            <div class="institute-name">Office of the Controller of Examinations</div>
                            <div class="form-title" style="text-align: center;">Application Form for Certificate</div>
                        </td>
                    </tr>
                </table>
            </div>
        `);

        // Payment Information
        printWindow.document.write('<div class="section-title">Janata Bank Payment Information</div><table>');
        printWindow.document.write(`
            <tr>
                <td>Bank Receipt No: <?php echo htmlspecialchars($app_data['receipt_no'] ?? ''); ?></td>
                <td>Payment Date: <?php echo !empty($app_data['paydate']) ? date('d/m/Y', strtotime($app_data['paydate'])) : ''; ?></td>
                <td>Amount: <?php echo htmlspecialchars($app_data['amount'] ?? ''); ?> BDT</td>
            </tr>
        `);
        printWindow.document.write('</table>');

        // Application Info with Photo
        printWindow.document.write('<div class="section-title">Application Information</div><table>');
        printWindow.document.write(`
            <tr>
                <th>Application ID</th>
                <td><?php echo htmlspecialchars($app_data['application_id'] ?? ''); ?></td>
                <td rowspan="5" style="text-align:center; width: 120px;">
                    <?php if (!empty($app_data['photo_path']) && file_exists($app_data['photo_path'])): ?>
                        <img src="<?php echo htmlspecialchars($app_data['photo_path']); ?>" alt="Photo" class="student-photo">
                    <?php else: ?>
                        <div style="width:100px;height:130px;border:2px solid #ccc;display:flex;align-items:center;justify-content:center;color:#999;">No Photo</div>
                    <?php endif; ?>
                </td>
            </tr>
            <tr><th>Application Type</th><td><?php echo htmlspecialchars($app_data['application_type'] ?? ''); ?></td></tr>
            <tr><th>Application For</th><td><?php echo htmlspecialchars($app_data['application_for'] ?? ''); ?></td></tr>
            <tr><th>Submission Date</th><td><?php echo date('d/m/Y'); ?></td></tr>
            <tr><th>Degree Name</th><td><?php echo htmlspecialchars($app_data['degree_name'] ?? ''); ?></td></tr>
        `);
        printWindow.document.write('</table>');

        // Academic Information
        printWindow.document.write('<div class="section-title">Academic Information</div><table>');
        printWindow.document.write(`
            <tr><th>Name of the Department</th><td><?php echo htmlspecialchars($app_data['department_name'] ?? ''); ?></td></tr>
            <tr><th>Roll & Reg</th><td>Roll: <?php echo htmlspecialchars($app_data['roll_no'] ?? ''); ?> | Reg: <?php echo htmlspecialchars($app_data['reg_no'] ?? ''); ?></td></tr>
            <tr><th>Year</th><td>Session: <?php echo htmlspecialchars($app_data['academic_year'] ?? ''); ?> | Examination Year: <?php echo htmlspecialchars($app_data['examination_year'] ?? ''); ?> | Held In: <?php echo htmlspecialchars($app_data['held_in'] ?? ''); ?></td></tr>
            <tr><th>Obtained CGPA</th><td><?php echo htmlspecialchars($app_data['cgpa'] ?? ''); ?></td></tr>
            <tr><th>Hall Name</th><td><?php echo htmlspecialchars($app_data['hall_name'] ?? ''); ?></td></tr>
        `);
        printWindow.document.write('</table>');

        // Personal Information
        printWindow.document.write('<div class="section-title">Personal Information</div><table>');
        printWindow.document.write(`
            <tr><th>Name (Bangla)</th><td class="bangla-text"><?php echo htmlspecialchars($app_data['student_name_bangla'] ?? ''); ?></td></tr>
            <tr><th>Name (English)</th><td><?php echo htmlspecialchars($app_data['student_name_english'] ?? ''); ?></td></tr>
            <tr><th>Father's Name (Bangla)</th><td class="bangla-text"><?php echo htmlspecialchars($app_data['father_name_bangla'] ?? ''); ?></td></tr>
            <tr><th>Father's Name (English)</th><td><?php echo htmlspecialchars($app_data['father_name_english'] ?? ''); ?></td></tr>
            <tr><th>Mother's Name (Bangla)</th><td class="bangla-text"><?php echo htmlspecialchars($app_data['mother_name_bangla'] ?? ''); ?></td></tr>
            <tr><th>Mother's Name (English)</th><td><?php echo htmlspecialchars($app_data['mother_name_english'] ?? ''); ?></td></tr>
            <tr><th>Phone No & NID</th><td>Phone: <?php echo htmlspecialchars($app_data['student_phone'] ?? ''); ?> | NID: <?php echo htmlspecialchars($app_data['nid'] ?? ''); ?></td></tr>
            <tr><th>Date of Birth</th><td><?php echo !empty($app_data['date_of_birth']) ? date('d/m/Y', strtotime($app_data['date_of_birth'])) : ''; ?></td></tr>
            <tr><th>Address</th><td>Village: <?php echo htmlspecialchars($app_data['village'] ?? ''); ?> | Union: <?php echo htmlspecialchars($app_data['union'] ?? ''); ?> | Subdistrict: <?php echo htmlspecialchars($app_data['subdistrict'] ?? ''); ?> | District: <?php echo htmlspecialchars($app_data['district'] ?? ''); ?></td></tr>
            <tr><th>Merged Documents</th><td><?php echo !empty($app_data['merged_documents_path']) && file_exists($app_data['merged_documents_path']) ? '✅ Attached' : '❌ Not Attached'; ?></td></tr>
        `);
        printWindow.document.write('</table>');

        // Signature
        printWindow.document.write(`
            <div class="signature-section">
                <?php if (!empty($app_data['signature_path']) && file_exists($app_data['signature_path'])): ?>
                    <img src="<?php echo htmlspecialchars($app_data['signature_path']); ?>" alt="Signature" class="signature-img">
                    <p style="margin-top: 5px; font-size: 10px;">Applicant's Signature</p>
                <?php else: ?>
                    <div style="margin-top: 50px; border-top: 1px solid #333; width: 200px; margin-left: auto; margin-right: auto; padding-top: 5px; font-size: 10px;">Applicant's Signature</div>
                <?php endif; ?>
            </div>
        `);

        // Footer
        printWindow.document.write(`
            <div class="footer">
                <p><strong>Note:</strong> This is a computer-generated certificate application form.</p>
                <p>Generated on: ${new Date().toLocaleDateString('en-BD')} | PUST - Office of the Controller of Examinations</p>
            </div>
        `);

        printWindow.document.write('</body></html>');
        printWindow.document.close();

        setTimeout(() => { printWindow.print(); }, 500);
    }

    // Clear session on new application - just navigate directly
    document.querySelectorAll('a[href="certificate_application_form.php"]').forEach(function(link) {
        link.addEventListener('click', function(e) {
            // Allow navigation to new form - session tokens will handle duplicates
            return true;
        });
    });
    </script>
</body>
</html>