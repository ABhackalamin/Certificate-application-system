<?php
date_default_timezone_set('Asia/Dhaka');
include 'auth.php';

// Get logged-in username
$logged_in_username = $_SESSION['username'];

// Database connection
$conn = require 'config.php';

// Verify the user exists in controller_login_info
$verify_stmt = $conn->prepare("SELECT username FROM controller_login_info WHERE username = ?");
$verify_stmt->bind_param("s", $logged_in_username);
$verify_stmt->execute();
$verify_result = $verify_stmt->get_result();

if ($verify_result->num_rows === 0) {
    // Invalid user, logout
    session_destroy();
    header("Location: login.php");
    exit();
}

// NOTE: The 'controller_approved' table is renamed to 'controller_history' based on your request.
// This table will now serve as the final record of completed applications.
$create_history_table = "
CREATE TABLE IF NOT EXISTS controller_history (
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
    submission_date DATETIME NULL,
    chairman_approved_date DATETIME NULL,
    controller_approved_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_application_id (application_id),
    INDEX idx_roll_no (roll_no),
    INDEX idx_reg_no (reg_no),
    INDEX idx_department (department_name)
)";
$conn->query($create_history_table);

// Handle Complete action
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action']) && isset($_POST['application_id'])) {
        $application_id = $conn->real_escape_string($_POST['application_id']);
        $action = $_POST['action'];
        
        if ($action == 'complete') {
            // Get application data from chairman_approved
            $get_data = "SELECT * FROM chairman_approved WHERE application_id = '$application_id'";
            $result = $conn->query($get_data);
            
            if ($result && $result->num_rows > 0) {
                $app_data = $result->fetch_assoc();
                
                // Insert into controller_history
                $insert_history = $conn->prepare("INSERT INTO controller_history (
                    application_id, application_type, application_for, degree_name, department_name, roll_no, reg_no,
                    academic_year, cgpa, hall_name, examination_year, held_in,
                    student_name_bangla, student_name_english, 
                    father_name_bangla, father_name_english,
                    mother_name_bangla, mother_name_english,
                    student_phone, nid, date_of_birth,
                    village, `union`, subdistrict, district,
                    receipt_no, paydate, amount,
                    photo_path, signature_path, merged_documents_path, 
                    submission_date, chairman_approved_date
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                
                // Binding 33 parameters
                $insert_history->bind_param("sssssssssssssssssssssssssssssssss",
                    $app_data['application_id'], 
                    $app_data['application_type'], 
                    $app_data['application_for'],
                    $app_data['degree_name'], 
                    $app_data['department_name'], 
                    $app_data['roll_no'], 
                    $app_data['reg_no'],
                    $app_data['academic_year'], 
                    $app_data['cgpa'], 
                    $app_data['hall_name'],
                    $app_data['examination_year'], 
                    $app_data['held_in'],
                    $app_data['student_name_bangla'], 
                    $app_data['student_name_english'],
                    $app_data['father_name_bangla'], 
                    $app_data['father_name_english'],
                    $app_data['mother_name_bangla'], 
                    $app_data['mother_name_english'],
                    $app_data['student_phone'], 
                    $app_data['nid'], 
                    $app_data['date_of_birth'],
                    $app_data['village'], 
                    $app_data['union'], 
                    $app_data['subdistrict'], 
                    $app_data['district'],
                    $app_data['receipt_no'], 
                    $app_data['paydate'], 
                    $app_data['amount'],
                    $app_data['photo_path'], 
                    $app_data['signature_path'], 
                    $app_data['merged_documents_path'],
                    $app_data['submission_date'], 
                    $app_data['approved_date']
                );
                
                if ($insert_history->execute()) {
                    // Delete from chairman_approved
                    $delete_stmt = $conn->prepare("DELETE FROM chairman_approved WHERE application_id = ?");
                    $delete_stmt->bind_param("s", $application_id);
                    $delete_stmt->execute();
                    
                    $_SESSION['message'] = "Application completed and moved to history successfully!";
                    $_SESSION['message_type'] = "success";
                } else {
                    $_SESSION['message'] = "Error completing application: " . $insert_history->error;
                    $_SESSION['message_type'] = "error";
                }
            } else {
                $_SESSION['message'] = "Application not found in chairman_approved table";
                $_SESSION['message_type'] = "error";
            }
        }
        
        header("Location: controller_dasboard.php");
        exit();
    }
}

// Check and add status column to chairman_approved if it doesn't exist
$check_status_column = "SHOW COLUMNS FROM chairman_approved LIKE 'status'";
$status_result = $conn->query($check_status_column);
if ($status_result->num_rows == 0) {
    $add_status_column = "ALTER TABLE chairman_approved ADD COLUMN status VARCHAR(20) DEFAULT 'pending' AFTER approved_date";
    $conn->query($add_status_column);
    // Update existing records to have 'pending' status
    $conn->query("UPDATE chairman_approved SET status = 'pending' WHERE status IS NULL");
}

// Fetch all applications from chairman_approved that are still pending (controller sees all departments)
// This remains the source for applications pending Controller's completion.
$stmt = $conn->prepare("SELECT * FROM chairman_approved WHERE status = 'pending' OR status IS NULL ORDER BY approved_date DESC");
$stmt->execute();
$result = $stmt->get_result();
$applications = $result->fetch_all(MYSQLI_ASSOC);

// Count by department
$dept_counts = [];
foreach ($applications as $app) {
    $dept = $app['department_name'];
    if (!isset($dept_counts[$dept])) {
        $dept_counts[$dept] = 0;
    }
    $dept_counts[$dept]++;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/jpeg" href="../assets/pust_logo.jpg">
    <link rel="apple-touch-icon" href="../assets/pust_logo.jpg">
    <title>Controller Dashboard - Certificate Applications</title>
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
            background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%);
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
            background: linear-gradient(135deg, #11998e, #38ef7d);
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
            color: #11998e;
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
        
        /* New History Button Style */
        .history-btn {
            background: #f0f0f0;
            color: #11998e;
            padding: 10px 20px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: bold;
            transition: all 0.3s;
            margin-right: 15px; /* Spacing between buttons */
        }
        
        .history-btn:hover {
            background: #e0e0e0;
            transform: translateY(-2px);
        }
        /* End New History Button Style */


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
            background: linear-gradient(135deg, #11998e, #38ef7d);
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

        .filter-item input, .filter-item select {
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
            background: linear-gradient(135deg, #11998e, #38ef7d);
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

        .btn-complete {
            background: #28a745;
            color: white;
        }

        .btn-complete:hover {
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
            transition: all 0.3s;
        }

        .btn-confirm {
            background: #28a745;
            color: white;
        }

        .btn-confirm:hover {
            background: #218838;
        }

        .btn-confirm:disabled {
            background: #6c757d;
            cursor: not-allowed;
        }

        .btn-cancel {
            background: #6c757d;
            color: white;
        }

        .btn-cancel:hover {
            background: #5a6268;
        }

        .dept-badge {
            display: inline-block;
            padding: 4px 8px;
            background: #e3f2fd;
            color: #1976d2;
            border-radius: 4px;
            font-size: 0.75rem;
            font-weight: 600;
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
                <h1><i class="fas fa-user-cog"></i> Controller Dashboard</h1>
                <p>All the Applications are Approved by Chairman</p>
            </div>
            <div style="display: flex; align-items: center;">
                <a href="controller_history.php" class="history-btn">
                    <i class="fas fa-history"></i> Completed History
                </a>
                <a href="notices_home.php" class="logout-btn">
                    <i class="fas fa-bell"></i> Notices
                </a>
                <a href="logout.php" class="logout-btn" style="margin-left: 15px;">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </a>
            </div>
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
                    <p>Total Pending Applications</p>
                </div>
                <div class="stat-card">
                    <h3><?php echo count($dept_counts); ?></h3>
                    <p>Departments</p>
                </div>
            </div>

            <div class="filters">
                <div class="filter-item">
                    <label>Search</label>
                    <input type="text" id="searchInput" placeholder="Name, Roll, Reg, Phone..." onkeyup="filterTable()">
                </div>
                <div class="filter-item">
                    <label>Department</label>
                    <select id="departmentFilter" onchange="filterTable()">
                        <option value="">All Departments</option>
                        <?php foreach (array_keys($dept_counts) as $dept): ?>
                            <option value="<?php echo htmlspecialchars($dept); ?>">
                                <?php echo htmlspecialchars($dept); ?> (<?php echo $dept_counts[$dept]; ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="table-container">
                <?php if (count($applications) > 0): ?>
                    <table id="applicationsTable">
                        <thead>
                            <tr>
                                <th>Photo</th>
                                <th>Application ID</th>
                                <th>Department</th>
                                <th>Student Name</th>
                                <th>Roll No</th>
                                <th>Reg No</th>
                                <th>Phone</th>
                                <th>Approved Date</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($applications as $app): ?>
                                <tr data-search="<?php echo strtolower($app['student_name_english'] . ' ' . $app['roll_no'] . ' ' . $app['reg_no'] . ' ' . $app['student_phone']); ?>"
                                    data-department="<?php echo htmlspecialchars($app['department_name']); ?>">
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
                                        <span class="dept-badge"><?php echo htmlspecialchars($app['department_name']); ?></span>
                                    </td>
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
                                        <small><?php echo date('d M Y', strtotime($app['approved_date'])); ?></small><br>
                                        <small style="color: #666;"><?php echo date('h:i A', strtotime($app['approved_date'])); ?></small>
                                    </td>
                                    <td>
                                         <a href="view_certificate_application.php?app_id=<?php echo htmlspecialchars($app['application_id']); ?>&source=chairman" 
                                            class="action-btn btn-view" 
                                            title="View Application Form"
                                            target="_blank">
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
                                               download
                                               title="Download PDF Documents">
                                                <i class="fas fa-download"></i> PDF
                                            </a>
                                        <?php 
                                            endif;
                                        endif; 
                                        ?>
                                        <button onclick="showCompleteModal('<?php echo htmlspecialchars($app['application_id']); ?>', '<?php echo htmlspecialchars($app['student_name_english']); ?>')" 
                                                class="action-btn btn-complete" title="Mark as Complete">
                                            <i class="fas fa-check-circle"></i> Complete
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <div class="no-data">
                        <i class="fas fa-inbox" style="font-size: 3rem; color: #ccc; margin-bottom: 15px;"></i>
                        <p>No pending applications from chairmen.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div id="completeModal" class="modal">
        <div class="modal-content">
            <h3><i class="fas fa-check-circle" style="color: #28a745;"></i> Complete Application</h3>
            <p>Are you sure you want to mark this application as complete for <strong id="completeStudentName"></strong>?</p>
            <p style="margin-top: 10px; color: #666; font-size: 0.9rem;">This will finalize the application and move it to completed status (Controller History).</p>
            <div class="modal-buttons">
                <form method="POST" action="" id="completeForm">
                    <input type="hidden" name="application_id" id="completeAppId">
                    <input type="hidden" name="action" value="complete">
                    <button type="submit" class="modal-btn btn-confirm">
                        <i class="fas fa-check-circle"></i> Yes, Complete
                    </button>
                </form>
                <button onclick="closeModal('completeModal')" class="modal-btn btn-cancel">
                    Cancel
                </button>
            </div>
        </div>
    </div>

    <script>
        function showCompleteModal(appId, studentName) {
            document.getElementById('completeAppId').value = appId;
            document.getElementById('completeStudentName').textContent = studentName;
            document.getElementById('completeModal').style.display = 'block';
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

        function filterTable() {
            const searchInput = document.getElementById('searchInput').value.toLowerCase();
            const departmentFilter = document.getElementById('departmentFilter').value;
            const table = document.getElementById('applicationsTable');
            const rows = table.getElementsByTagName('tr');

            for (let i = 1; i < rows.length; i++) {
                const row = rows[i];
                const searchData = row.getAttribute('data-search');
                const department = row.getAttribute('data-department');

                const searchMatch = !searchInput || searchData.includes(searchInput);
                const departmentMatch = !departmentFilter || department === departmentFilter;

                if (searchMatch && departmentMatch) {
                    row.style.display = '';
                } else {
                    row.style.display = 'none';
                }
            }
        }

        // Auto-hide success message after 5 seconds
        setTimeout(function() {
            const messageBox = document.querySelector('.message-box.show');
            if (messageBox) {
                messageBox.style.display = 'none';
            }
        }, 5000);

        // Print application form
        function printApplicationForm(applicationId) {
            // Find the application data
            const applications = <?php echo json_encode($applications); ?>;
            const app = applications.find(a => a.application_id === applicationId);
            
            if (!app) {
                alert('Application not found');
                return;
            }

            const printWindow = window.open('', '', 'height=900,width=800');
            printWindow.document.write('<html><head><title>Certificate Application Form</title>');
            printWindow.document.write('<meta charset="UTF-8">');
            printWindow.document.write('<link href="https://fonts.googleapis.com/css2?family=Noto+Sans+Bengali:wght@400;600;700&display=swap" rel="stylesheet">');
            printWindow.document.write('<style>');
            printWindow.document.write(`
                @page { size: A4; margin: .5cm; }
                @media print {
                    html, body { width: 210mm; height: 297mm; margin: 0; padding: 0; font-size: 10pt; }
                }
                body { font-family: Arial, sans-serif; padding: 20px; margin: 0; line-height: 1.4; color: #333; }
                .bangla-text { font-family: 'Noto Sans Bengali', sans-serif; }
                .header { text-align: center; padding-bottom: 10px; margin-bottom: 10px; border-bottom: 2px solid #333; }
                .logo { width: 80px; height: 80px; margin: 0 auto 10px; display: block; }
                .institute-name { font-size: 20px; font-weight: bold; color: #1a73e8; margin: 5px 0; }
                .form-title { font-size: 14px; margin: 5px 0; text-decoration: underline; }
                table { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
                td, th { border: 1px solid #333; padding: 6px 8px; text-align: left; }
                th { background-color: #f0f0f0; font-weight: bold; width: 35%; }
                .section-title { background: #f0f0f0; font-weight: bold; font-size: 11px; padding: 6px 10px; border-left: 4px solid #1a73e8; margin: 10px 0 5px 0; }
                .student-photo { width: 100px; height: 130px; border: 2px solid #ccc; object-fit: cover; }
                .signature-img { width: 150px; height: 60px; border: 1px solid #ccc; object-fit: contain; }
                .signature-section { margin-top: 30px; text-align: center; }
                .footer { margin-top: 20px; text-align: center; font-size: 9px; border-top: 1px solid #ccc; padding-top: 8px; }
            `);
            printWindow.document.write('</style></head><body>');

            // Header
            printWindow.document.write(`
                <div class="header">
                    <div class="institute-name">Pabna University of Science and Technology</div>
                    <div class="institute-name">Office of the Controller of Examinations</div>
                    <div class="form-title">Application Form for Certificate</div>
                </div>
            `);

            // Payment Information
            printWindow.document.write('<div class="section-title">Payment Information</div><table>');
            printWindow.document.write(`
                <tr>
                    <td>Bank Receipt No: ${app.receipt_no || ''}</td>
                    <td>Payment Date: ${app.paydate ? new Date(app.paydate).toLocaleDateString('en-GB') : ''}</td>
                    <td>Amount: ${app.amount || ''} BDT</td>
                </tr>
            `);
            printWindow.document.write('</table>');

            // Application Info
            printWindow.document.write('<div class="section-title">Application Information</div><table>');
            printWindow.document.write(`
                <tr>
                    <th>Application ID</th>
                    <td>${app.application_id}</td>
                    <td rowspan="5" style="text-align:center; width: 120px;">
                        ${app.photo_path ? `<img src="../${app.photo_path}" alt="Photo" class="student-photo" onerror="this.style.display='none'">` : 'No Photo'}
                    </td>
                </tr>
                <tr><th>Application Type</th><td>${app.application_type}</td></tr>
                <tr><th>Application For</th><td>${app.application_for}</td></tr>
                <tr><th>Submission Date</th><td>${app.submission_date ? new Date(app.submission_date).toLocaleDateString('en-GB') : ''}</td></tr>
                <tr><th>Degree Name</th><td>${app.degree_name}</td></tr>
            `);
            printWindow.document.write('</table>');

            // Academic Information
            printWindow.document.write('<div class="section-title">Academic Information</div><table>');
            printWindow.document.write(`
                <tr><th>Department</th><td>${app.department_name}</td></tr>
                <tr><th>Roll & Reg</th><td>Roll: ${app.roll_no} | Reg: ${app.reg_no}</td></tr>
                <tr><th>Year</th><td>Session: ${app.academic_year} | Examination: ${app.examination_year} | Held In: ${app.held_in}</td></tr>
                <tr><th>CGPA</th><td>${app.cgpa}</td></tr>
                <tr><th>Hall Name</th><td>${app.hall_name}</td></tr>
            `);
            printWindow.document.write('</table>');

            // Personal Information
            printWindow.document.write('<div class="section-title">Personal Information</div><table>');
            printWindow.document.write(`
                <tr><th>Name (Bangla)</th><td class="bangla-text">${app.student_name_bangla || ''}</td></tr>
                <tr><th>Name (English)</th><td>${app.student_name_english}</td></tr>
                <tr><th>Father's Name (Bangla)</th><td class="bangla-text">${app.father_name_bangla || ''}</td></tr>
                <tr><th>Father's Name (English)</th><td>${app.father_name_english}</td></tr>
                <tr><th>Mother's Name (Bangla)</th><td class="bangla-text">${app.mother_name_bangla || ''}</td></tr>
                <tr><th>Mother's Name (English)</th><td>${app.mother_name_english}</td></tr>
                <tr><th>Phone & NID</th><td>Phone: ${app.student_phone || ''} | NID: ${app.nid || ''}</td></tr>
                <tr><th>Date of Birth</th><td>${app.date_of_birth ? new Date(app.date_of_birth).toLocaleDateString('en-GB') : ''}</td></tr>
                <tr><th>Address</th><td>Village: ${app.village || ''} | Union: ${app.union || ''} | Subdistrict: ${app.subdistrict || ''} | District: ${app.district || ''}</td></tr>
            `);
            printWindow.document.write('</table>');

            // Signature
            if (app.signature_path) {
                printWindow.document.write(`
                    <div class="signature-section">
                        <img src="../${app.signature_path}" alt="Signature" class="signature-img" onerror="this.style.display='none'">
                        <p style="margin-top: 5px;">Applicant's Signature</p>
                    </div>
                `);
            }

            // Footer
            printWindow.document.write(`
                <div class="footer">
                    <p><strong>Note:</strong> This is a computer-generated certificate application form.</p>
                    <p>Generated on: ${new Date().toLocaleDateString('en-GB')} | PUST - Controller of Examinations</p>
                </div>
            `);

            printWindow.document.write('</body></html>');
            printWindow.document.close();

            setTimeout(() => { 
                printWindow.print(); 
            }, 500);
        }
    </script>
</body>
</html>