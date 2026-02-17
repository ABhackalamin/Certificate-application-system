<?php
include 'auth.php';

// Get the application ID from URL - accept 'app_id' parameter for application_id
if (!isset($_GET['app_id']) || empty($_GET['app_id'])) {
    die("Invalid application ID");
}

$application_id = $_GET['app_id'];
$source_table = isset($_GET['source']) && $_GET['source'] == 'approved' ? 'controller_approved' : 'chairman_approved';

// Database connection
$conn = require 'config.php';

// Fetch the application data from the appropriate table (chairman_approved or controller_approved)
// Controllers should be able to view all applications in these tables, so no department/username restriction is needed.
$stmt = $conn->prepare("SELECT * FROM " . $source_table . " WHERE application_id = ?");
$stmt->bind_param("s", $application_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    // If application is not found in the primary table (chairman_approved), 
    // try checking the completed table (controller_approved) as a fallback
    if ($source_table == 'chairman_approved') {
         $source_table = 'controller_approved';
         $stmt = $conn->prepare("SELECT * FROM " . $source_table . " WHERE application_id = ?");
         $stmt->bind_param("s", $application_id);
         $stmt->execute();
         $result = $stmt->get_result();
    }
    
    // If still not found, throw error
    if ($result->num_rows === 0) {
        die("Application not found or you don't have permission to view it. (Searched: chairman_approved and controller_approved)");
    }
}

$student_data = $result->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/jpeg" href="../assets/pust_logo.jpg">
    <link rel="apple-touch-icon" href="../assets/pust_logo.jpg">
    <title>Certificate Application Form - <?php echo htmlspecialchars($student_data['application_id']); ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Noto+Sans+Bengali:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 20px;
            background-color: #f5f5f5;
        }
        .container {
            max-width: 900px;
            margin: 0 auto;
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
        }
        .header {
            text-align: center;
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 3px solid #1a73e8;
        }
        .header h1 {
            color: #1a73e8;
            margin: 0;
        }
        .action-buttons {
            display: flex;
            gap: 15px;
            justify-content: center;
            margin-bottom: 30px;
        }
        .btn {
            background: #1a73e8;
            color: white;
            padding: 12px 25px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 16px;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        .btn:hover {
            background: #0c47a1;
        }
        .btn-success {
            background: hsla(230, 37%, 45%, 1.00);
        }
        .btn-success:hover {
            background: #218838;
        }
        .btn-back {
            background: #6c757d;
        }
        .btn-back:hover {
            background: #5a6268;
        }
        .student-info {
            background: #e3f2fd;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        .info-row {
            display: flex;
            margin-bottom: 10px;
        }
        .info-label {
            font-weight: bold;
            width: 200px;
            color: #333;
        }
        .info-value {
            flex: 1;
            color: #555;
        }
        .bangla-text {
            font-family: 'Noto Sans Bengali', 'SolaimanLipi', 'Kalpurush', sans-serif;
        }
        .student-photo {
            width: 120px;
            height: 150px;
            border: 2px solid #ddd;
            border-radius: 4px;
            object-fit: cover;
            float: right;
            margin-left: 20px;
        }
        .signature-img {
            width: 200px;
            height: 80px;
            border: 2px solid #ddd;
            border-radius: 4px;
            object-fit: contain;
            background: white;
            padding: 5px;
        }
        .section-title {
            background: #1a73e8;
            color: white;
            padding: 10px 15px;
            margin: 20px 0 15px 0;
            border-radius: 5px;
            font-weight: bold;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>📄 Certificate Application Form</h1>
            <p>Application ID: <strong><?php echo htmlspecialchars($student_data['application_id']); ?></strong> (Source: <?php echo htmlspecialchars($source_table); ?>)</p>
        </div>
        
        <div class="action-buttons">
            <button onclick="printAdmissionForm()" class="btn btn-success">
                <i class="fas fa-print"></i> Download / Print Form
            </button>
            <a href="controller_dasboard.php" class="btn btn-back">
                <i class="fas fa-arrow-left"></i> Back to Dashboard
            </a>
        </div>
        
        <div class="student-info">
            <?php 
            $photo_path = '';
            // Check paths relative to the current script (e.g., in controller folder) and one level up (where '../' points)
            if (!empty($student_data['photo_path'])) {
                if (file_exists('../' . $student_data['photo_path'])) {
                    $photo_path = '../' . $student_data['photo_path'];
                } elseif (file_exists($student_data['photo_path'])) {
                    $photo_path = $student_data['photo_path'];
                }
            }
            
            if ($photo_path && file_exists($photo_path)): 
            ?>
                <img src="<?php echo htmlspecialchars($photo_path); ?>" 
                     alt="Student Photo" class="student-photo">
            <?php endif; ?>
            
            <div class="section-title">Application Information</div>
            <div class="info-row">
                <div class="info-label">Application ID:</div>
                <div class="info-value"><?php echo htmlspecialchars($student_data['application_id']); ?></div>
            </div>
            <div class="info-row">
                <div class="info-label">Application Type:</div>
                <div class="info-value"><?php echo htmlspecialchars($student_data['application_type']); ?></div>
            </div>
            <div class="info-row">
                <div class="info-label">Application For:</div>
                <div class="info-value"><?php echo htmlspecialchars($student_data['application_for']); ?></div>
            </div>
            <div class="info-row">
                <div class="info-label">Degree Name:</div>
                <div class="info-value"><?php echo htmlspecialchars($student_data['degree_name']); ?></div>
            </div>
            <div class="info-row">
                <div class="info-label">Submission Date:</div>
                <div class="info-value"><?php echo date('d/m/Y', strtotime($student_data['submission_date'])); ?></div>
            </div>
            
            <div style="clear: both;"></div>
            
            <div class="section-title">Academic Information</div>
            <div class="info-row">
                <div class="info-label">Department:</div>
                <div class="info-value"><?php echo htmlspecialchars($student_data['department_name']); ?></div>
            </div>
            <div class="info-row">
                <div class="info-label">Roll No:</div>
                <div class="info-value"><?php echo htmlspecialchars($student_data['roll_no']); ?></div>
            </div>
            <div class="info-row">
                <div class="info-label">Registration No:</div>
                <div class="info-value"><?php echo htmlspecialchars($student_data['reg_no']); ?></div>
            </div>
            <div class="info-row">
                <div class="info-label">Academic Year:</div>
                <div class="info-value"><?php echo htmlspecialchars($student_data['academic_year']); ?></div>
            </div>
            <div class="info-row">
                <div class="info-label">Examination Year:</div>
                <div class="info-value"><?php echo htmlspecialchars($student_data['examination_year']); ?></div>
            </div>
            <div class="info-row">
                <div class="info-label">Held In:</div>
                <div class="info-value"><?php echo htmlspecialchars($student_data['held_in']); ?></div>
            </div>
            <div class="info-row">
                <div class="info-label">CGPA:</div>
                <div class="info-value"><?php echo htmlspecialchars($student_data['cgpa']); ?></div>
            </div>
            <div class="info-row">
                <div class="info-label">Hall Name:</div>
                <div class="info-value"><?php echo htmlspecialchars($student_data['hall_name']); ?></div>
            </div>
            
            <div class="section-title">Personal Information</div>
            <div class="info-row">
                <div class="info-label">Name (Bangla):</div>
                <div class="info-value bangla-text"><?php echo htmlspecialchars($student_data['student_name_bangla']); ?></div>
            </div>
            <div class="info-row">
                <div class="info-label">Name (English):</div>
                <div class="info-value"><?php echo htmlspecialchars($student_data['student_name_english']); ?></div>
            </div>
            <div class="info-row">
                <div class="info-label">Father's Name (Bangla):</div>
                <div class="info-value bangla-text"><?php echo htmlspecialchars($student_data['father_name_bangla']); ?></div>
            </div>
            <div class="info-row">
                <div class="info-label">Father's Name (English):</div>
                <div class="info-value"><?php echo htmlspecialchars($student_data['father_name_english']); ?></div>
            </div>
            <div class="info-row">
                <div class="info-label">Mother's Name (Bangla):</div>
                <div class="info-value bangla-text"><?php echo htmlspecialchars($student_data['mother_name_bangla']); ?></div>
            </div>
            <div class="info-row">
                <div class="info-label">Mother's Name (English):</div>
                <div class="info-value"><?php echo htmlspecialchars($student_data['mother_name_english']); ?></div>
            </div>
            <div class="info-row">
                <div class="info-label">Phone:</div>
                <div class="info-value"><?php echo htmlspecialchars($student_data['student_phone']); ?></div>
            </div>
            <div class="info-row">
                <div class="info-label">NID:</div>
                <div class="info-value"><?php echo htmlspecialchars($student_data['nid']); ?></div>
            </div>
            <div class="info-row">
                <div class="info-label">Date of Birth:</div>
                <div class="info-value"><?php echo date('d/m/Y', strtotime($student_data['date_of_birth'])); ?></div>
            </div>
            
            <div class="section-title">Address Information</div>
            <div class="info-row">
                <div class="info-label">Village:</div>
                <div class="info-value bangla-text"><?php echo htmlspecialchars($student_data['village']); ?></div>
            </div>
            <div class="info-row">
                <div class="info-label">Union:</div>
                <div class="info-value bangla-text"><?php echo htmlspecialchars($student_data['union']); ?></div>
            </div>
            <div class="info-row">
                <div class="info-label">Subdistrict:</div>
                <div class="info-value bangla-text"><?php echo htmlspecialchars($student_data['subdistrict']); ?></div>
            </div>
            <div class="info-row">
                <div class="info-label">District:</div>
                <div class="info-value bangla-text"><?php echo htmlspecialchars($student_data['district']); ?></div>
            </div>
            
            <div class="section-title">Payment Information</div>
            <div class="info-row">
                <div class="info-label">Receipt No:</div>
                <div class="info-value"><?php echo htmlspecialchars($student_data['receipt_no']); ?></div>
            </div>
            <div class="info-row">
                <div class="info-label">Payment Date:</div>
                <div class="info-value"><?php echo date('d/m/Y', strtotime($student_data['paydate'])); ?></div>
            </div>
            <div class="info-row">
                <div class="info-label">Amount:</div>
                <div class="info-value"><?php echo htmlspecialchars($student_data['amount']); ?> BDT</div>
            </div>
            
            <div class="section-title">Signature</div>
            <div style="text-align: center; margin-top: 20px;">
                <?php 
                $signature_path = '';
                if (!empty($student_data['signature_path'])) {
                    if (file_exists('../' . $student_data['signature_path'])) {
                        $signature_path = '../' . $student_data['signature_path'];
                    } elseif (file_exists($student_data['signature_path'])) {
                        $signature_path = $student_data['signature_path'];
                    }
                }
                
                if ($signature_path && file_exists($signature_path)): 
                ?>
                    <img src="<?php echo htmlspecialchars($signature_path); ?>" alt="Signature" class="signature-img">
                    <p style="margin-top: 5px; font-size: 12px; color: #666;">Applicant's Signature</p>
                <?php else: ?>
                    <div style="width: 200px; margin: 20px auto; border-top: 2px solid #333; padding-top: 10px;">
                        Applicant's Signature
                    </div>
                <?php endif; ?>
            </div>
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
            @page {
                size: A4;
                margin: .5cm;
            }

            @media print {
                html, body {
                    width: 210mm;
                    height: 297mm;
                    margin: 0;
                    padding: 0;
                    font-size: 10pt;
                    -webkit-print-color-adjust: exact;
                }
            }

            body {
                font-family: Arial, sans-serif;
                padding: 20px;
                margin: 0;
                line-height: 1.4;
                color: #333;
            }

            .bangla-text {
                font-family: 'Noto Sans Bengali', 'SolaimanLipi', 'Kalpurush', sans-serif;
            }

            .header {
                text-align: center;
                padding-bottom: 10px;
                margin-bottom: 10px;
            }

            .logo {
                width: 80px;
                height: 80px;
                margin: 0 auto 15px;
                display: block;
            }

            .institute-name {
                font-size: 22px;
                font-weight: bold;
                color: #1a73e8;
                margin: 10px 0 5px;
                text-transform: uppercase;
                letter-spacing: 1px;
            }

            .form-title {
                font-size: 16px;
                color: #666;
                margin: 5px 0;
                text-decoration: underline;
            }

            table {
                width: 100%;
                border-collapse: collapse;
                margin-bottom: 10px;
                font-size: 10pt;
            }

            td, th {
                border: 1px solid #ddd;
                padding: 6px 8px;
                text-align: left;
            }

            th {
                background-color: #f8f9fa;
                font-weight: bold;
                width: 35%;
                color: #495057;
            }

            td {
                background-color: #fff;
            }

            .section-title {
                background: #f8f9fa;
                color: #1a73e8;
                font-weight: bold;
                font-size: 12px;
                padding: 6px 10px;
                border-left: 4px solid #1a73e8;
                margin: 15px 0 8px 0;
                text-transform: uppercase;
            }

            .student-photo {
                width: 100px;
                height: 130px;
                border: 2px solid #ccc;
                border-radius: 4px;
                object-fit: cover;
            }

            .signature-img {
                width: 150px;
                height: 60px;
                border: 1px solid #ccc;
                object-fit: contain;
            }

            .signature-section {
                margin-top: 30px;
                text-align: center;
            }

            .footer {
                margin-top: 20px;
                text-align: center;
                font-size: 9px;
                color: #666;
                border-top: 1px solid #eee;
                padding-top: 8px;
            }
        `);
        printWindow.document.write('</style>');
        printWindow.document.write('</head><body>');

        // Header Section
        printWindow.document.write(`
            <div class="header">
                <table style="width: 100%; border: none;">
                    <tr>
                        <td style="width: 120px; vertical-align: middle; border: none; text-align: center;">
                            <img src="../assets/pust_logo.jpg" alt="Logo" class="logo" onerror="this.style.display='none'">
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
                <td>Bank Receipt No: <?php echo htmlspecialchars($student_data['receipt_no']); ?></td>
                <td>Payment Date: <?php echo htmlspecialchars($student_data['paydate']); ?></td>
                <td>Amount(BDT): <?php echo htmlspecialchars($student_data['amount']); ?> </td>
            </tr>
        `);
        printWindow.document.write('</table>');

        // Basic Info with Photo
        printWindow.document.write('<div class="section-title">Application Information</div><table>');
        printWindow.document.write(`
            <tr>
                <th>Application ID</th>
                <td><?php echo htmlspecialchars($student_data['application_id']); ?></td>
                <td rowspan="6" style="text-align:center; width: 120px;">
                    <?php if ($photo_path && file_exists($photo_path)): ?>
                        <img src="<?php echo htmlspecialchars($photo_path); ?>" alt="Photo" class="student-photo">
                    <?php else: ?>
                        <div style="width:100px;height:130px;border:2px solid #ccc;display:flex;align-items:center;justify-content:center;color:#999;">No Photo</div>
                    <?php endif; ?>
                </td>
            </tr>
            <tr>
                <th>Application Type</th>
                <td><?php echo htmlspecialchars($student_data['application_type']); ?></td>
            </tr>
            <tr>
                <th>Application For</th>
                <td><?php echo htmlspecialchars($student_data['application_for']); ?></td>
            </tr>
            <tr>
                <th>Submission Date</th>
                <td><?php echo date('d/m/Y', strtotime($student_data['submission_date'])); ?></td>
            </tr>
            <tr>
                <th>Degree Name</th>
                <td><?php echo htmlspecialchars($student_data['degree_name']); ?></td>
            </tr>
        `);
        printWindow.document.write('</table>');

        // Academic Information
        printWindow.document.write('<div class="section-title">Academic Information</div><table>');
        printWindow.document.write(`
            <tr>
                <th>Name of the Department</th>
                <td><?php echo htmlspecialchars($student_data['department_name']); ?></td>
            </tr>
            <tr>
                <th>Roll & Reg</th>
                <td>Roll: <?php echo htmlspecialchars($student_data['roll_no']); ?>   |   Reg: <?php echo htmlspecialchars($student_data['reg_no']); ?></td>
            </tr>
            <tr>
                <th>Year</th>
                <td>Session: <?php echo htmlspecialchars($student_data['academic_year']); ?> | Examination Year: <?php echo htmlspecialchars($student_data['examination_year']); ?> | Held In: <?php echo htmlspecialchars($student_data['held_in']); ?></td>
            </tr>
            <tr>
                <th>Obtained CGPA</th>
                <td><?php echo htmlspecialchars($student_data['cgpa']); ?></td>
            </tr>
            <tr>
                <th>Hall Name</th>
                <td><?php echo htmlspecialchars($student_data['hall_name']); ?></td>
            </tr>
        `);
        printWindow.document.write('</table>');

        // Personal Information
        printWindow.document.write('<div class="section-title">Personal Information</div><table>');
        printWindow.document.write(`
            <tr>
                <th>Name (Bangla)</th>
                <td class="bangla-text"><?php echo htmlspecialchars($student_data['student_name_bangla']); ?></td>
            </tr>
            <tr>
                <th>Name (English)</th>
                <td><?php echo htmlspecialchars($student_data['student_name_english']); ?></td>
            </tr>
            <tr>
                <th>Father's Name (Bangla)</th>
                <td class="bangla-text"><?php echo htmlspecialchars($student_data['father_name_bangla']); ?></td>
            </tr>
            <tr>
                <th>Father's Name (English)</th>
                <td><?php echo htmlspecialchars($student_data['father_name_english']); ?></td>
            </tr>
            <tr>
                <th>Mother's Name (Bangla)</th>
                <td class="bangla-text"><?php echo htmlspecialchars($student_data['mother_name_bangla']); ?></td>
            </tr>
            <tr>
                <th>Mother's Name (English)</th>
                <td><?php echo htmlspecialchars($student_data['mother_name_english']); ?></td>
            </tr>
            <tr>
                <th>Phone No & NID</th>
                <td>Phone: <?php echo htmlspecialchars($student_data['student_phone']); ?> | NID No: <?php echo htmlspecialchars($student_data['nid']); ?></td>
            </tr>
            <tr>
                <th>Date of Birth</th>
                <td><?php echo date('d/m/Y', strtotime($student_data['date_of_birth'])); ?></td>
            </tr>
            <tr>
                <th>Address</th>
                <td class="bangla-text">Village: <?php echo htmlspecialchars($student_data['village']); ?> | Union: <?php echo htmlspecialchars($student_data['union']); ?> | Subdistrict: <?php echo htmlspecialchars($student_data['subdistrict']); ?> | District: <?php echo htmlspecialchars($student_data['district']); ?></td>
            </tr>
        `);
        printWindow.document.write('</table>');

        // Signature
        printWindow.document.write(`
            <div class="signature-section">
                <?php if ($signature_path && file_exists($signature_path)): ?>
                    <img src="<?php echo htmlspecialchars($signature_path); ?>" alt="Signature" class="signature-img">
                    <p style="margin-top: 5px; font-size: 10px;">Applicant's Signature</p>
                <?php else: ?>
                    <div style="margin-top: 50px; border-top: 1px solid #333; width: 200px; margin-left: auto; margin-right: auto; padding-top: 5px; font-size: 10px;">
                        Applicant's Signature
                    </div>
                <?php endif; ?>
            </div>
        `);
        // Verification by chairman
            printWindow.document.write('<table>');
            printWindow.document.write(`
            <tr>
           <td><?php echo "Verified by Chairman, Department of " . htmlspecialchars($student_data['department_name']) . " on " . date('d/m/Y h:i A', strtotime($student_data['approved_date'])); ?></td>
            </tr>
          `);
          printWindow.document.write('</table>');

        // Footer
        printWindow.document.write(`
            <div class="footer">
                <p><strong>Note:</strong> This is a computer-generated certificate application form.</p>
                <p>Generated on: ${new Date().toLocaleDateString('en-BD')} | PUST - Office of the Controller of Examinations</p>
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