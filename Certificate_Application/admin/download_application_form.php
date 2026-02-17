<?php
include 'db_connect.php';

$student_data = null;
$error_message = '';
$search_application_id = '';

// Handle search request
if (isset($_GET['application_id_search']) && !empty($_GET['application_id_search'])) {
    $search_application_id = $conn->real_escape_string(trim($_GET['application_id_search']));
    
    $query = "SELECT * FROM certificate_applications WHERE application_id = '$search_application_id'";
    $result = $conn->query($query);
    
    if ($result && $result->num_rows > 0) {
        $student_data = $result->fetch_assoc();
    } else {
        $error_message = "No application found with Application ID: " . htmlspecialchars($search_application_id);
    }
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
    <title>Search Application Form and File</title>
    <link href="https://fonts.googleapis.com/css2?family=Noto+Sans+Bengali:wght@400;600;700&display=swap" rel="stylesheet">
    
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 20px;
            background-color: #f5f5f5;
        }
        .container {
            max-width: 800px;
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
        .search-section {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 30px;
        }
        .form-group {
            margin-bottom: 15px;
        }
        .form-group label {
            display: block;
            font-weight: bold;
            margin-bottom: 5px;
            color: #333;
        }
        .form-group input {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 16px;
        }
        .btn {
            background: #1a73e8;
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 16px;
            text-decoration: none;
            display: inline-block;
            margin-right: 10px;
        }
        .btn:hover {
            background: #0c47a1;
        }
        .btn-success {
            background: #28a745;
        }
        .btn-success:hover {
            background: #218838;
        }
        .error {
            background-color: #f8d7da;
            color: #721c24;
            padding: 15px;
            border-radius: 5px;
            border: 1px solid #f5c6cb;
            margin-bottom: 20px;
        }
        .success {
            background-color: #d4edda;
            color: #155724;
            padding: 15px;
            border-radius: 5px;
            border: 1px solid #c3e6cb;
            margin-bottom: 20px;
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
            width: 180px;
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
            width: 100px;
            height: 130px;
            border: 2px solid #ddd;
            border-radius: 4px;
            object-fit: cover;
            float: right;
            margin-left: 20px;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>🔍 Search Certificate Application</h1>
            <p>Enter Application ID to view and download form</p>
        </div>
        
        <!-- Search Form -->
        <div class="search-section">
            <form method="GET">
                <div class="form-group">
                    <label for="application_id_search">Application ID:</label>
                    <input type="text" 
                           id="application_id_search" 
                           name="application_id_search" 
                           value="<?php echo htmlspecialchars($search_application_id); ?>" 
                           placeholder="Enter Application ID (e.g., CERT202411221234)"
                           required>
                </div>
                <button type="submit" class="btn">🔍 Search</button>
            </form>
        </div>
        
        <!-- Error Message -->
        <?php if (!empty($error_message)): ?>
            <div class="error">
                <strong>❌ Not Found!</strong>
                <p><?php echo htmlspecialchars($error_message); ?></p>
            </div>
        <?php endif; ?>
        
        <!-- Student Information -->
        <?php if ($student_data): ?>
            <div class="success">
                <strong>✅ Application Found!</strong>
                <p>Application details found. You can now download the form.</p>
            </div>
            
            <div class="student-info">
                <?php if (!empty($student_data['photo_path']) && file_exists($student_data['photo_path'])): ?>
                    <img src="<?php echo htmlspecialchars($student_data['photo_path']); ?>" 
                         alt="Student Photo" class="student-photo">
                <?php endif; ?>
                
                <div class="info-row">
                    <div class="info-label">Application ID:</div>
                    <div class="info-value"><?php echo htmlspecialchars($student_data['application_id']); ?></div>
                </div>
                <div class="info-row">
                    <div class="info-label">Application Type:</div>
                    <div class="info-value"><?php echo htmlspecialchars($student_data['application_type']); ?></div>
                </div>
                <div class="info-row">
                    <div class="info-label">Name (English):</div>
                    <div class="info-value"><?php echo htmlspecialchars($student_data['student_name_english']); ?></div>
                </div>
                <div class="info-row">
                    <div class="info-label">Name (Bangla):</div>
                    <div class="info-value bangla-text"><?php echo htmlspecialchars($student_data['student_name_bangla']); ?></div>
                </div>
                <div class="info-row">
                    <div class="info-label">Roll No:</div>
                    <div class="info-value"><?php echo htmlspecialchars($student_data['roll_no']); ?></div>
                </div>
                <div class="info-row">
                    <div class="info-label">Department:</div>
                    <div class="info-value"><?php echo htmlspecialchars($student_data['department_name']); ?></div>
                </div>
                <div class="info-row">
                    <div class="info-label">Phone:</div>
                    <div class="info-value"><?php echo htmlspecialchars($student_data['student_phone']); ?></div>
                </div>
                
                <div style="clear: both;"></div>
            </div>
            
            <!-- Download Button -->
            <div style="text-align: center; margin: 20px 0;">
                <button onclick="printAdmissionForm()" class="btn btn-success">
                    🖨️ Download / Print Application Form
                </button>
            </div>
        <?php endif; ?>
    </div>

    <?php if ($student_data): ?>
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

            .status-badge {
                display: inline-block;
                padding: 4px 8px;
                border-radius: 4px;
                font-size: 10px;
                font-weight: bold;
            }

            .status-pending {
                background: #fff3cd;
                color: #856404;
            }

            .status-approved {
                background: #d4edda;
                color: #155724;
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
                            <img src="assets/pust_logo.jpg" alt="Logo" class="logo" onerror="this.style.display='none'">
                        </td>
                        <td style="vertical-align: middle; border: none; text-align: left;">
                            <div class="institute-name">Pabna University of Science and Technology</div>
                            <div class="institute-name">Office of the Controller of Examinations</div>
                            <div class="form-title" style=" text-align: center;" >Application Form for Certificate</div>
                        </td>
                    </tr>
                </table>
            </div>
        `);

        // Payment Information
        printWindow.document.write('<div class="section-title">Janata Bank Payment Information</div><table>');
        printWindow.document.write(`
            <tr>
                <td><?php echo "Bank Receipt No: " . htmlspecialchars($student_data['receipt_no']); ?></td>
                <td><?php echo "Payment Date: " . htmlspecialchars($student_data['paydate']);?></td>
                <td><?php echo "Amount: " . htmlspecialchars($student_data['amount']); ?></td>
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
                    <?php if (!empty($student_data['photo_path']) && file_exists($student_data['photo_path'])): ?>
                        <img src="<?php echo htmlspecialchars($student_data['photo_path']); ?>" alt="Photo" class="student-photo">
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
                <td><?php echo "Roll: " . htmlspecialchars($student_data['roll_no']) . "   |   Reg: " . htmlspecialchars($student_data['reg_no']); ?></td>
            </tr>
            <tr>
                <th>Year</th>
                <td><?php echo "Session: " . htmlspecialchars($student_data['academic_year']) . "   |   Examination Year: " . htmlspecialchars($student_data['examination_year']) . "  |  Held In: " . htmlspecialchars($student_data['held_in']); ?></td>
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
                <td><?php echo "Phone: " . htmlspecialchars($student_data['student_phone']) . " | NID No: " . htmlspecialchars($student_data['nid']); ?></td>
            </tr>
            <tr>
                <th>Date of Birth</th>
                <td><?php echo date('d/m/Y', strtotime($student_data['date_of_birth'])); ?></td>
            </tr>
            <tr>
                <th>Address</th>
                <td><?php echo "Village: " . htmlspecialchars($student_data['village']) . " | Union: " . htmlspecialchars($student_data['union']) . " | Subdistrict: " . htmlspecialchars($student_data['subdistrict']). " | District: " . htmlspecialchars($student_data['district']); ?></td>
            </tr>
            <tr>
                <th>Merged Documents (PDF)</th>
                <td><?php echo !empty($student_data['merged_documents_path']) && file_exists($student_data['merged_documents_path']) ? '✅ Attached' : '❌ Not Attached'; ?></td>
            </tr>
        `);
        printWindow.document.write('</table>');

        // Signature
        printWindow.document.write(`
            <div class="signature-section">
                <?php if (!empty($student_data['signature_path']) && file_exists($student_data['signature_path'])): ?>
                    <img src="<?php echo htmlspecialchars($student_data['signature_path']); ?>" alt="Signature" class="signature-img">
                    <p style="margin-top: 5px; font-size: 10px;">Applicant's Signature</p>
                <?php else: ?>
                    <div style="margin-top: 50px; border-top: 1px solid #333; width: 200px; margin-left: auto; margin-right: auto; padding-top: 5px; font-size: 10px;">
                        Applicant's Signature
                    </div>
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

        setTimeout(() => {
            printWindow.print();
        }, 500);
    }
    </script>
    <?php endif; ?>
</body>
</html>