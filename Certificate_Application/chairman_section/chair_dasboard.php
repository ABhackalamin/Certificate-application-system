<?php
include 'auth.php';

// Get logged-in username (department name)
$logged_in_username = $_SESSION['username'];

// Database connection
$conn = require 'config.php';

// Verify the user exists in chairman_login_info and get department info
$verify_stmt = $conn->prepare("SELECT username FROM chairman_login_info WHERE username = ?");
$verify_stmt->bind_param("s", $logged_in_username);
$verify_stmt->execute();
$verify_result = $verify_stmt->get_result();

if ($verify_result->num_rows === 0) {
    // Invalid user, logout
    session_destroy();
    header("Location: login.php");
    exit();
}

// The username IS the department name
$department_name = $logged_in_username;

// Create chairman_approved table if not exists (This table seems to be the one where applications are sent for the next stage, e.g., Controller's Office)
$create_approved_table = "
CREATE TABLE IF NOT EXISTS chairman_approved (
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
    submission_date TIMESTAMP,
    approved_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    status VARCHAR(20) DEFAULT 'pending',
    INDEX idx_application_id (application_id),
    INDEX idx_roll_no (roll_no),
    INDEX idx_reg_no (reg_no),
    INDEX idx_status (status)
)";
$conn->query($create_approved_table);

// Migration: Add status column if it doesn't exist in chairman_approved
$check_status = "SHOW COLUMNS FROM chairman_approved LIKE 'status'";
$status_check = $conn->query($check_status);
if ($status_check->num_rows == 0) {
    $conn->query("ALTER TABLE chairman_approved ADD COLUMN status VARCHAR(20) DEFAULT 'pending' AFTER approved_date");
    $conn->query("ALTER TABLE chairman_approved ADD INDEX idx_status (status)");
    $conn->query("UPDATE chairman_approved SET status = 'pending' WHERE status IS NULL");
}

// Create chairman_approved_history table if not exists (This table tracks the chairman's approval history)
$create_history_table = "
CREATE TABLE IF NOT EXISTS chairman_approved_history (
    id INT AUTO_INCREMENT PRIMARY KEY,
    application_id VARCHAR(20) NOT NULL,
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
    submission_date TIMESTAMP,
    approved_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_application_id (application_id),
    INDEX idx_roll_no (roll_no),
    INDEX idx_reg_no (reg_no)
)";
$conn->query($create_history_table);

// Handle Approve/Reject actions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action']) && isset($_POST['application_id'])) {
        $application_id = $conn->real_escape_string($_POST['application_id']);
        $action = $_POST['action'];
        
        if ($action == 'approve') {
            // Get application data
            $get_data = "SELECT * FROM certificate_applications WHERE application_id = '$application_id' AND department_name = '$department_name'";
            $result = $conn->query($get_data);
            
            if ($result && $result->num_rows > 0) {
                $app_data = $result->fetch_assoc();
                
                // Prepare common parameters for both inserts
                $params = [
                    $app_data['application_id'], $app_data['application_type'], $app_data['application_for'],
                    $app_data['degree_name'], $app_data['department_name'], $app_data['roll_no'], $app_data['reg_no'],
                    $app_data['academic_year'], $app_data['cgpa'], $app_data['hall_name'],
                    $app_data['examination_year'], $app_data['held_in'],
                    $app_data['student_name_bangla'], $app_data['student_name_english'],
                    $app_data['father_name_bangla'], $app_data['father_name_english'],
                    $app_data['mother_name_bangla'], $app_data['mother_name_english'],
                    $app_data['student_phone'], $app_data['nid'], $app_data['date_of_birth'],
                    $app_data['village'], $app_data['union'], $app_data['subdistrict'], $app_data['district'],
                    $app_data['receipt_no'], $app_data['paydate'], $app_data['amount'],
                    $app_data['photo_path'], $app_data['signature_path'], $app_data['merged_documents_path'],
                    $app_data['submission_date']
                ];

                $types = "ssssssssssssssssssssssssssssssss"; // 32 s's

                // 1. Insert into chairman_approved (for next step in process)
                $insert_approved_sql = "INSERT INTO chairman_approved (
                    application_id, application_type, application_for, degree_name, department_name, roll_no, reg_no,
                    academic_year, cgpa, hall_name, examination_year, held_in,
                    student_name_bangla, student_name_english, 
                    father_name_bangla, father_name_english,
                    mother_name_bangla, mother_name_english,
                    student_phone, nid, date_of_birth,
                    village, `union`, subdistrict, district,
                    receipt_no, paydate, amount,
                    photo_path, signature_path, merged_documents_path, submission_date
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
                
                $insert_approved = $conn->prepare($insert_approved_sql);
                $insert_approved->bind_param($types, ...$params);
                $approved_success = $insert_approved->execute();

                // 2. Insert into chairman_approved_history (for audit/record)
                $insert_history_sql = "INSERT INTO chairman_approved_history (
                    application_id, application_type, application_for, degree_name, department_name, roll_no, reg_no,
                    academic_year, cgpa, hall_name, examination_year, held_in,
                    student_name_bangla, student_name_english, 
                    father_name_bangla, father_name_english,
                    mother_name_bangla, mother_name_english,
                    student_phone, nid, date_of_birth,
                    village, `union`, subdistrict, district,
                    receipt_no, paydate, amount,
                    photo_path, signature_path, merged_documents_path, submission_date
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
                
                $insert_history = $conn->prepare($insert_history_sql);
                $insert_history->bind_param($types, ...$params);
                $history_success = $insert_history->execute();
                
                if ($approved_success && $history_success) {
                    // Update status in certificate_applications instead of deleting
                    $update_stmt = $conn->prepare("UPDATE certificate_applications SET status = 'approved' WHERE application_id = ? AND department_name = ?");
                    $update_stmt->bind_param("ss", $application_id, $department_name);
                    $update_stmt->execute();
                    
                    $_SESSION['message'] = "Application approved and recorded successfully!";
                    $_SESSION['message_type'] = "success";
                } else {
                    $_SESSION['message'] = "Error approving or recording application. Chairman Approved Status: " . ($approved_success ? 'Success' : 'Fail') . ". History Status: " . ($history_success ? 'Success' : 'Fail') . ". Error: " . $conn->error;
                    $_SESSION['message_type'] = "error";
                }
            }
        } elseif ($action == 'reject') {
            // Update status in certificate_applications instead of deleting
            $update_stmt = $conn->prepare("UPDATE certificate_applications SET status = 'rejected' WHERE application_id = ? AND department_name = ?");
            $update_stmt->bind_param("ss", $application_id, $department_name);
            
            if ($update_stmt->execute()) {
                $_SESSION['message'] = "Application rejected successfully!";
                $_SESSION['message_type'] = "success";
            } else {
                $_SESSION['message'] = "Error rejecting application: " . $conn->error;
                $_SESSION['message_type'] = "error";
            }
        }
        
        header("Location: chair_dasboard.php");
        exit();
    }
}

// Fetch certificate applications ONLY for this specific department and only pending ones
$stmt = $conn->prepare("SELECT * FROM certificate_applications WHERE department_name = ? AND status = 'pending' ORDER BY submission_date DESC");
$stmt->bind_param("s", $department_name);
$stmt->execute();
$result = $stmt->get_result();
$applications = $result->fetch_all(MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/jpeg" href="../assets/pust_logo.jpg">
    <link rel="apple-touch-icon" href="../assets/pust_logo.jpg">
    <title>Certificate Applications - <?php echo htmlspecialchars($department_name); ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Noto+Sans+Bengali:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
        }

        .container {
            max-width: 1600px;
            margin: 0 auto;
            background: white;
            border-radius: 15px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.2);
            overflow: hidden;
        }

        .header {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            padding: 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .header h1 {
            font-size: 2rem;
            margin-bottom: 5px;
        }

        .header p {
            opacity: 0.9;
            font-size: 1.1rem;
        }

        .logout-btn {
            background: white;
            color: #667eea;
            padding: 10px 20px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: bold;
            transition: all 0.3s;
        }

        .logout-btn:hover {
            background: #f0f0f0;
            transform: translateY(-2px);
        }

        .content {
            padding: 30px;
        }

        .message-box {
            padding: 15px 20px;
            margin-bottom: 20px;
            border-radius: 8px;
            display: none;
        }

        .message-box.show {
            display: block;
        }

        .message-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .message-error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        .stats-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            padding: 20px;
            border-radius: 10px;
            text-align: center;
        }

        .stat-card h3 {
            font-size: 2rem;
            margin-bottom: 5px;
        }

        .stat-card p {
            opacity: 0.9;
        }

        .filters {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
            align-items: center;
        }

        .filter-item {
            display: flex;
            flex-direction: column;
            gap: 5px;
        }

        .filter-item label {
            font-weight: 600;
            font-size: 0.9rem;
            color: #333;
        }

        .filter-item input {
            padding: 8px 12px;
            border: 1px solid #ddd;
            border-radius: 6px;
            font-size: 0.95rem;
        }

        .table-container {
            overflow-x: auto;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        table {
            width: 100%;
            border-collapse: collapse;
            background: white;
        }

        thead {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
        }

        th {
            padding: 15px 10px;
            text-align: left;
            font-weight: 600;
            white-space: nowrap;
            font-size: 0.9rem;
        }

        td {
            padding: 12px 10px;
            border-bottom: 1px solid #eee;
            font-size: 0.85rem;
        }

        tr:hover {
            background: #f8f9fa;
        }

        .action-btn {
            padding: 6px 12px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 0.8rem;
            margin: 2px;
            text-decoration: none;
            display: inline-block;
            transition: all 0.3s;
        }

        .btn-view {
            background: #0d6efd;
            color: white;
        }

        .btn-view:hover {
            background: #0b5ed7;
        }

        .btn-download {
            background: #198754;
            color: white;
        }

        .btn-download:hover {
            background: #157347;
        }

        .btn-approve {
            background: #28a745;
            color: white;
        }

        .btn-approve:hover {
            background: #218838;
        }

        .btn-reject {
            background: #dc3545;
            color: white;
        }

        .btn-reject:hover {
            background: #c82333;
        }

        .no-data {
            text-align: center;
            padding: 40px;
            color: #666;
            font-size: 1.1rem;
        }

        .bangla-text {
            font-family: 'Noto Sans Bengali', 'SolaimanLipi', 'Kalpurush', sans-serif;
        }

        .photo-thumb {
            width: 50px;
            height: 60px;
            border-radius: 4px;
            object-fit: cover;
            border: 2px solid #ddd;
        }

        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.7);
        }

        .modal-content {
            background: white;
            margin: 10% auto;
            padding: 30px;
            border-radius: 10px;
            width: 90%;
            max-width: 500px;
            text-align: center;
        }

        .modal-content h3 {
            margin-bottom: 20px;
            color: #333;
        }

        .modal-buttons {
            display: flex;
            gap: 15px;
            justify-content: center;
            margin-top: 25px;
        }

        .modal-btn {
            padding: 10px 25px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 600;
            font-size: 1rem;
        }

        .btn-confirm {
            background: #28a745;
            color: white;
        }

        .btn-confirm:hover {
            background: #218838;
        }

        .btn-cancel {
            background: #6c757d;
            color: white;
        }

        .btn-cancel:hover {
            background: #5a6268;
        }

        @media (max-width: 768px) {
            .header {
                flex-direction: column;
                gap: 15px;
                text-align: center;
            }

            .stats-container {
                grid-template-columns: 1fr;
            }

            .filters {
                flex-direction: column;
            }

            .filter-item {
                width: 100%;
            }

            table {
                font-size: 0.75rem;
            }

            th, td {
                padding: 8px 5px;
            }

            .photo-thumb {
                width: 40px;
                height: 50px;
            }

            .action-btn {
                padding: 5px 8px;
                font-size: 0.7rem;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <div>
                <h1>Certificate Applications</h1>
                <p>Department: <?php echo htmlspecialchars($department_name); ?></p>
            </div>
            <a href="logout.php" class="logout-btn">
                <i class="fas fa-sign-out-alt"></i> Logout
            </a>
        </div>

        <div class="content">
            <?php if (isset($_SESSION['message'])): ?>
                <div class="message-box <?php echo $_SESSION['message_type'] == 'success' ? 'message-success' : 'message-error'; ?> show">
                    <?php 
                    echo htmlspecialchars($_SESSION['message']); 
                    unset($_SESSION['message']);
                    unset($_SESSION['message_type']);
                    ?>
                </div>
            <?php endif; ?>

            <div class="stats-container">
                <div class="stat-card">
                    <h3><?php echo count($applications); ?></h3>
                    <p>Total Applications</p>
                </div>
            </div>

            <div class="filters">
                <div class="filter-item">
                    <label>Search</label>
                    <input type="text" id="searchInput" placeholder="Name, Roll, Reg, Phone..." onkeyup="filterTable()">
                </div>
            </div>

            <div class="table-container">
                <?php if (count($applications) > 0): ?>
                    <table id="applicationsTable">
                        <thead>
                            <tr>
                                <th>Photo</th>
                                <th>Application ID</th>
                                <th>Student Name</th>
                                <th>Roll No</th>
                                <th>Reg No</th>
                                <th>Phone</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($applications as $app): ?>
                                <tr data-search="<?php echo strtolower($app['student_name_english'] . ' ' . $app['roll_no'] . ' ' . $app['reg_no'] . ' ' . $app['student_phone']); ?>">
                                    <td>
                                        <?php 
                                        if (!empty($app['photo_path']) && file_exists('../' . $app['photo_path'])) {
                                            $photo_path = '../' . $app['photo_path'];
                                        } elseif (!empty($app['photo_path']) && file_exists($app['photo_path'])) {
                                            $photo_path = $app['photo_path'];
                                        } else {
                                            $photo_path = '';
                                        }
                                        
                                        if ($photo_path && file_exists($photo_path)):
                                        ?>
                                            <img src="<?php echo htmlspecialchars($photo_path); ?>" 
                                                 alt="Photo" 
                                                 class="photo-thumb"
                                                 onerror="this.parentElement.innerHTML='<div style=\'width:50px;height:60px;background:#eee;border-radius:4px;display:flex;align-items:center;justify-content:center;font-size:10px;color:#999;border:2px solid #ddd;\'>No Photo</div>';">
                                        <?php else: ?>
                                            <div style="width:50px;height:60px;background:#eee;border-radius:4px;display:flex;align-items:center;justify-content:center;font-size:10px;color:#999;border:2px solid #ddd;">No Photo</div>
                                        <?php endif; ?>
                                    </td>
                                    <td><strong><?php echo htmlspecialchars($app['application_id']); ?></strong></td>
                                    <td>
                                        <div><?php echo htmlspecialchars($app['student_name_english']); ?></div>
                                        <div class="bangla-text" style="font-size:0.75rem;color:#666;">
                                            <?php echo htmlspecialchars($app['student_name_bangla']); ?>
                                        </div>
                                    </td>
                                    <td><?php echo htmlspecialchars($app['roll_no']); ?></td>
                                    <td><?php echo htmlspecialchars($app['reg_no']); ?></td>
                                    <td><?php echo htmlspecialchars($app['student_phone']); ?></td>
                                    <td>
                                        <a href="view_certificate_application.php?id=<?php echo $app['id']; ?>" 
                                           class="action-btn btn-view" title="View Application Form">
                                            <i class="fas fa-file-alt"></i> Form
                                        </a>
                                        <?php if (!empty($app['merged_documents_path'])): 
                                            $pdf_path = '';
                                            if (file_exists('../' . $app['merged_documents_path'])) {
                                                $pdf_path = '../' . $app['merged_documents_path'];
                                            } elseif (file_exists($app['merged_documents_path'])) {
                                                $pdf_path = $app['merged_documents_path'];
                                            }
                                            
                                            if ($pdf_path && file_exists($pdf_path)):
                                        ?>
                                            <a href="<?php echo htmlspecialchars($pdf_path); ?>" 
                                               class="action-btn btn-download" 
                                               target="_blank"
                                               title="Download PDF Documents">
                                                <i class="fas fa-file-pdf"></i> PDF
                                            </a>
                                        <?php 
                                            endif;
                                        endif; 
                                        ?>
                                        <button onclick="showApproveModal('<?php echo htmlspecialchars($app['application_id']); ?>', '<?php echo htmlspecialchars($app['student_name_english']); ?>')" 
                                                class="action-btn btn-approve" title="Approve Application">
                                            <i class="fas fa-check"></i> Approve
                                        </button>
                                        <button onclick="showRejectModal('<?php echo htmlspecialchars($app['application_id']); ?>', '<?php echo htmlspecialchars($app['student_name_english']); ?>')" 
                                                class="action-btn btn-reject" title="Reject Application">
                                            <i class="fas fa-times"></i> Reject
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <div class="no-data">
                        <i class="fas fa-inbox" style="font-size: 3rem; color: #ccc; margin-bottom: 15px;"></i>
                        <p>No certificate applications found for this department.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div id="approveModal" class="modal">
        <div class="modal-content">
            <h3>Approve Application</h3>
            <p>Are you sure you want to approve the application for <strong id="approveStudentName"></strong>?</p>
            <p style="margin-top: 10px; color: #666; font-size: 0.9rem;">This will move the application to the approved list.</p>
            <div class="modal-buttons">
                <form method="POST" action="" id="approveForm">
                    <input type="hidden" name="application_id" id="approveAppId">
                    <input type="hidden" name="action" value="approve">
                    <button type="submit" class="modal-btn btn-confirm">
                        <i class="fas fa-check"></i> Yes, Approve
                    </button>
                </form>
                <button onclick="closeModal('approveModal')" class="modal-btn btn-cancel">
                    Cancel
                </button>
            </div>
        </div>
    </div>

    <div id="rejectModal" class="modal">
        <div class="modal-content">
            <h3 style="color: #dc3545;">Reject Application</h3>
            <p>Are you sure you want to reject the application for <strong id="rejectStudentName"></strong>?</p>
            <p style="margin-top: 10px; color: #dc3545; font-size: 0.9rem; font-weight: 600;">This will mark the application as rejected.</p>
            <div class="modal-buttons">
                <form method="POST" action="" id="rejectForm">
                    <input type="hidden" name="application_id" id="rejectAppId">
                    <input type="hidden" name="action" value="reject">
                    <button type="submit" class="modal-btn btn-confirm" style="background: #dc3545;">
                        <i class="fas fa-times"></i> Yes, Reject
                    </button>
                </form>
                <button onclick="closeModal('rejectModal')" class="modal-btn btn-cancel">
                    Cancel
                </button>
            </div>
        </div>
    </div>

    <script>
        function filterTable() {
            const searchInput = document.getElementById('searchInput').value.toLowerCase();
            const table = document.getElementById('applicationsTable');
            const rows = table.getElementsByTagName('tr');

            for (let i = 1; i < rows.length; i++) {
                const row = rows[i];
                const searchData = row.getAttribute('data-search');

                const searchMatch = !searchInput || searchData.includes(searchInput);

                if (searchMatch) {
                    row.style.display = '';
                } else {
                    row.style.display = 'none';
                }
            }
        }

        function showApproveModal(appId, studentName) {
            document.getElementById('approveAppId').value = appId;
            document.getElementById('approveStudentName').textContent = studentName;
            document.getElementById('approveModal').style.display = 'block';
        }

        function showRejectModal(appId, studentName) {
            document.getElementById('rejectAppId').value = appId;
            document.getElementById('rejectStudentName').textContent = studentName;
            document.getElementById('rejectModal').style.display = 'block';
        }

        function closeModal(modalId) {
            document.getElementById(modalId).style.display = 'none';
        }

        // Close modal when clicking outside
        window.onclick = function(event) {
            if (event.target.classList.contains('modal')) {
                event.target.style.display = 'none';
            }
        }

        // Auto-hide success message after 5 seconds
        setTimeout(function() {
            const messageBox = document.querySelector('.message-box.show');
            if (messageBox) {
                messageBox.style.display = 'none';
            }
        }, 5000);
    </script>
</body>
</html>