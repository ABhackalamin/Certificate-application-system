<?php
// Start session at the very beginning before any output
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
// Generate unique form token to prevent duplicate submissions
$form_token = uniqid('cert_', true);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <!-- Favicons -->
    <link rel="icon" type="image/jpeg" href="assets/pust_logo.jpg">
    <link rel="apple-touch-icon" href="assets/pust_logo.jpg">
    <title>Certificate Application Form</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="css/style.css">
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

        .form-container {
            max-width: 900px;
            margin: 0 auto;
            background: white;
            border-radius: 15px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.2);
            overflow: hidden;
        }

        .form-title {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 25px;
            text-align: center;
            font-size: 28px;
            font-weight: 600;
        }

        .photo-section {
            padding: 30px 20px;
            background: #f8f9fa;
            border-bottom: 2px solid #e9ecef;
        }

        .photo-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            max-width: 800px;
            margin: 0 auto;
        }

        .photo-item {
            text-align: center;
        }

        .photo-upload-box {
            border: 3px dashed #667eea;
            border-radius: 10px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.3s ease;
            margin: 0 auto;
            background: white;
            position: relative;
            overflow: hidden;
            width: 100%;
            max-width: 300px;
        }

        .photo-upload-box.passport {
            height: 400px;
        }

        .photo-upload-box.signature {
            height: 120px;
        }

        .photo-upload-box:hover {
            border-color: #764ba2;
            background: #f8f9ff;
        }

        .photo-upload-box.error {
            border-color: #dc3545;
        }

        .photo-upload-box i {
            font-size: 40px;
            color: #667eea;
            margin-bottom: 10px;
        }

        .photo-upload-box span {
            font-size: 14px;
            color: #333;
            font-weight: 500;
        }

        .photo-upload-box small {
            font-size: 11px;
            color: #666;
            margin-top: 3px;
            display: block;
        }

        .photo-preview {
            width: 100%;
            height: 100%;
            object-fit: cover;
            position: absolute;
            top: 0;
            left: 0;
        }

        .form-content {
            padding: 30px 20px;
        }

        .inline-group {
            display: grid;
            grid-template-columns: 1fr;
            gap: 20px;
            margin-bottom: 25px;
        }

        .form-group {
            display: flex;
            flex-direction: column;
        }

        .form-group label {
            font-weight: 600;
            color: #333;
            margin-bottom: 8px;
            font-size: 14px;
        }

        .form-group input,
        .form-group select {
            padding: 12px;
            border: 2px solid #e4dfaaff;
            border-radius: 8px;
            font-size: 14px;
            transition: all 0.3s ease;
        }

        .form-group input:focus,
        .form-group select:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }

        .form-group input.error,
        .form-group select.error {
            border-color: #dc3545;
        }

        .error-message {
            color: #dc3545;
            font-size: 12px;
            margin-top: 5px;
            display: none;
        }

        .error-message.show {
            display: block;
        }

        .section-title {
            font-size: 20px;
            font-weight: 600;
            color: #333;
            margin: 30px 0 20px 0;
            padding-bottom: 10px;
            border-bottom: 2px solid #667eea;
        }

        .file-upload-group {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 20px;
        }

        .file-upload-group.error {
            border: 2px solid #dc3545;
        }

        .file-upload-label {
            display: block;
            font-weight: 600;
            color: #333;
            margin-bottom: 15px;
            font-size: 14px;
        }

        .instructions {
            background: #fff3cd;
            border-left: 4px solid #ffc107;
            padding: 15px;
            margin-bottom: 15px;
            border-radius: 5px;
            font-size: 13px;
            line-height: 1.6;
        }

        .instructions strong {
            display: block;
            margin-bottom: 8px;
            color: #856404;
        }

        .instructions ol {
            margin-left: 20px;
            margin-top: 8px;
        }

        .instructions li {
            margin-bottom: 5px;
        }

        .file-input-wrapper {
            position: relative;
            display: inline-block;
            width: 100%;
        }

        .file-input-wrapper input[type="file"] {
            display: none;
        }

        .file-input-button {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            padding: 12px 20px;
            background: white;
            border: 2px solid #667eea;
            border-radius: 8px;
            color: #667eea;
            cursor: pointer;
            transition: all 0.3s ease;
            font-weight: 500;
            font-size: 14px;
        }

        .file-input-button:hover {
            background: #667eea;
            color: white;
        }

        .file-name {
            display: block;
            margin-top: 10px;
            color: #28a745;
            font-weight: 500;
            font-size: 13px;
            word-break: break-all;
        }

        .submit-btn {
            width: 100%;
            padding: 15px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 10px;
            font-size: 18px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            margin-top: 30px;
        }

        .submit-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 20px rgba(102, 126, 234, 0.4);
        }

        .submit-btn:active {
            transform: translateY(0);
        }

        .submit-btn:disabled {
            opacity: 0.6;
            cursor: not-allowed;
            transform: none;
        }

        .required {
            color: #dc3545;
        }

        .alert {
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 8px;
            display: none;
        }

        .alert.show {
            display: block;
        }

        .alert-danger {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        footer {
            background: linear-gradient(135deg, #1f2937 0%, #111827 100%);
            color: white;
            text-align: center;
            padding: 3rem 2rem;
            position: relative;
            overflow: hidden;
            margin-top: 40px;
        }

        footer::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 1px;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.3), transparent);
        }

        footer p {
            font-size: 1rem;
            opacity: 0.8;
            margin-bottom: 0.5rem;
        }

        @media (max-width: 768px) {
            body {
                padding: 10px;
            }

            .form-title {
                font-size: 22px;
                padding: 20px 15px;
            }

            .photo-section {
                padding: 20px 15px;
            }

            .photo-grid {
                grid-template-columns: 1fr;
                gap: 20px;
            }

            .photo-upload-box {
                max-width: 100%;
            }

            .photo-upload-box.passport {
                height: 300px;
            }

            .photo-upload-box.signature {
                height: 100px;
            }

            .form-content {
                padding: 20px 15px;
            }

            .inline-group {
                grid-template-columns: 1fr;
                gap: 15px;
            }

            .section-title {
                font-size: 18px;
                margin: 20px 0 15px 0;
            }

            .file-upload-group {
                padding: 15px;
            }

            .instructions {
                padding: 12px;
                font-size: 12px;
            }

            .instructions ol {
                margin-left: 15px;
            }

            .file-input-button {
                width: 100%;
                justify-content: center;
            }

            .submit-btn {
                font-size: 16px;
                padding: 12px;
            }

            footer {
                padding: 2rem 1rem;
            }
        }

        @media (max-width: 480px) {
            .form-title {
                font-size: 18px;
            }

            .photo-upload-box i {
                font-size: 30px;
            }

            .photo-upload-box span {
                font-size: 12px;
            }

            .photo-upload-box small {
                font-size: 10px;
            }

            .form-group label {
                font-size: 13px;
            }

            .form-group input,
            .form-group select {
                padding: 10px;
                font-size: 13px;
            }
        }
    </style>
    
</head>
<body>
    <?php include 'header.php'; ?>
    <div class="form-container">
        <h2 class="form-title">Application Form for Certificate</h2>
        <div class="alert alert-danger" id="errorAlert"></div>

        <!-- Photo Upload Section -->
        <div class="photo-section">
            <div class="photo-grid">
                <div class="photo-item">
                    <div class="photo-upload-box passport" id="photoUploadBox">
                        <i class="fas fa-camera"></i>
                        <span>Passport Photo</span>
                        <small>(400x300px)</small>
                        <small>(Max 500KB - JPG, PNG)</small>
                    </div>
                    <div class="error-message" id="photoError">Please upload passport photo</div>
                </div>
                <div class="photo-item">
                    <div class="photo-upload-box signature" id="signatureUploadBox">
                        <i class="fas fa-signature"></i>
                        <span>Signature 300*80</span>
                        <small>(Max 500KB - JPG, PNG)</small>
                    </div>
                    <div class="error-message" id="signatureError">Please upload signature</div>
                </div>
            </div>
        </div>

        <div class="form-content">
            <form id="admissionForm" action="submit_certificate_application_form.php" method="POST" enctype="multipart/form-data">
                <!-- Form token to prevent duplicate submission on refresh -->
                <input type="hidden" name="form_token" value="<?php echo $form_token; ?>">
                
                <!-- Hidden file inputs -->
                <input type="file" id="photoInput" name="photo" accept="image/jpeg,image/jpg,image/png" style="display: none;">
                <input type="file" id="signatureInput" name="signature" accept="image/jpeg,image/jpg,image/png" style="display: none;">
                
                <div class="inline-group">
                    <div class="form-group">
                        <label>Application Type <span class="required">*</span>:</label>
                        <select name="application_type" id="application_type" required>
                            <option value="">Select Type</option>
                            <option value="Normal">Normal</option>
                            <option value="Emergency">Emergency</option>
                        </select>
                        <div class="error-message" id="application_type_error">Please select application type</div>
                    </div>
                    
                    <div class="form-group">
                        <label>Application for <span class="required">*</span>:</label>
                        <input type="text" name="application_for" id="application_for" placeholder="e.g., Provisional Certificate, Academic Transcript & Transcript of Academic Record, English Proficiency Certificate." required>
                        <div class="error-message" id="application_for_error">Please enter what you are applying for</div>
                    </div>
                </div>

                <!-- Bank Information Section -->
                <div class="section-title">Janata Bank PLC. Receipt Information</div>
                <div class="inline-group">
                    <div class="form-group">
                        <label>Receipt No:</label>
                        <input type="text" name="receipt_no" id="receipt_no">
                        <div class="error-message" id="receipt_no_error">Please enter receipt number</div>
                    </div>
                    <div class="form-group">
                        <label>Pay Date:</label>
                        <input type="date" name="paydate" id="paydate">
                        <div class="error-message" id="paydate_error">Please enter pay date</div>
                    </div>
                    <div class="form-group">
                        <label>Amount:</label>
                        <input type="text" name="amount" id="amount">
                        <div class="error-message" id="amount_error">Please enter amount</div>
                    </div>
                </div>

                <!-- Name Information Section -->
                <div class="section-title">Personal Information</div>
                <div class="inline-group">
                    <div class="form-group">
                        <label>Full Name Bangla <span class="required">*</span>:</label>
                        <input type="text" name="student_name_bangla" id="student_name_bangla" placeholder="Please enter full name in bangla" required>
                        <div class="error-message" id="student_name_bangla_error">Please enter full name bangla</div>
                    </div>
                    <div class="form-group">
                        <label>Full Name English (Block Letter) <span class="required">*</span>:</label>
                        <input type="text" name="student_name_english" id="student_name_english" placeholder="Full name in English Block letter according to SSC certificate" required>
                        <div class="error-message" id="student_name_english_error">Please enter full name according to SSC certificate</div>
                    </div>

                    <div class="form-group">
                        <label>Father's Name Bangla <span class="required">*</span>:</label>
                        <input type="text" name="father_name_bangla" id="father_name_bangla" placeholder="Please enter Father's name in bangla" required>
                        <div class="error-message" id="father_name_bangla_error">Please enter father name</div>
                    </div>
                    <div class="form-group">
                        <label>Father's Name English (Block Letter) <span class="required">*</span>:</label>
                        <input type="text" name="father_name_english" id="father_name_english" placeholder="Father's name in English Block letter according to SSC certificate" required>
                        <div class="error-message" id="father_name_english_error">Please enter father name according to SSC certificate</div>
                    </div>

                    <div class="form-group">
                        <label>Mother's Name Bangla <span class="required">*</span>:</label>
                        <input type="text" name="mother_name_bangla" id="mother_name_bangla" placeholder="Please enter mother's name in bangla" required>
                        <div class="error-message" id="mother_name_bangla_error">Please enter mother's name</div>
                    </div>
                    <div class="form-group">
                        <label>Mother's Name English (Block Letter) <span class="required">*</span>:</label>
                        <input type="text" name="mother_name_english" id="mother_name_english" placeholder="Mother's name in English Block letter according to SSC certificate" required>
                        <div class="error-message" id="mother_name_english_error">Please enter mother name according to SSC certificate</div>
                    </div>

                    <div class="form-group">
                        <label>Student Phone No<span class="required">*</span>:</label>
                        <input type="tel" name="student_phone" id="student_phone" placeholder="01..." required>
                        <div class="error-message" id="student_phone_error">Invalid phone number</div>
                    </div>

                    <div class="form-group">
                        <label>Student Email Address<span class="required">*</span>:</label>
                        <input type="email" name="student_email" id="student_email" placeholder="example@email.com" required>
                        <div class="error-message" id="student_phone_error">Invalid phone number</div>
                    </div>
                    
                    <div class="form-group">
                        <label>NID No<span class="required">*</span>:</label>
                        <input type="text" name="nid" id="nid" required>
                        <div class="error-message" id="nid_error">Please enter NID</div>
                    </div>
                   
                    <div class="form-group">
                        <label>Date of Birth<span class="required">*</span>:</label>
                        <input type="date" name="date_of_birth" id="date_of_birth" required>
                        <div class="error-message" id="date_of_birth_error">Please enter date of birth</div>
                    </div>
                </div>

                <!-- Address Section -->
                <div class="section-title">Address Information</div>
                <div class="inline-group">
                    <div class="form-group">
                        <label>Village<span class="required">*</span>:</label>
                        <input type="text" name="village" id="village" required>
                        <div class="error-message" id="village_error">Please enter village</div>
                    </div>
                    <div class="form-group">
                        <label>Union<span class="required">*</span>:</label>
                        <input type="text" name="union" id="union" required>
                        <div class="error-message" id="union_error">Please enter union</div>
                    </div>
                    <div class="form-group">
                        <label>Subdistrict<span class="required">*</span>:</label>
                        <input type="text" name="subdistrict" id="subdistrict" required>
                        <div class="error-message" id="subdistrict_error">Please enter subdistrict</div>
                    </div>
                    <div class="form-group">
                        <label>District<span class="required">*</span>:</label>
                        <input type="text" name="district" id="district" required>
                        <div class="error-message" id="district_error">Please enter district</div>
                    </div>
                </div>

                <!-- Examination Section -->
                <div class="section-title">Academic Information</div>
                <div class="inline-group">
                    <div class="form-group">
                        <label>Degree Name <span class="required">*</span>:</label>
                        <input type="text" name="degree_name" id="degree_name" placeholder="B.Sc. or M.Sc. etc" required>
                        <div class="error-message" id="degree_name_error">Please enter degree name</div>
                    </div>
                    <div class="form-group">
                        <label>Examination Year<span class="required">*</span>:</label>
                        <input type="text" name="examination_year" id="examination_year" placeholder="e.g., 2023" required>
                        <div class="error-message" id="examination_year_error">Please enter examination year</div>
                    </div>
                    <div class="form-group">
                        <label>Held In<span class="required">*</span>:</label>
                        <input type="text" name="held_in" id="held_in" placeholder="e.g., 2025" required>
                        <div class="error-message" id="held_in_error">Please enter held in year</div>
                    </div>
                    <div class="form-group">
                    <label>Name of the Department <span class="required">*</span>:</label>
                    <select name="department_name" id="department_name" required>
                    <option value="">-- Select Department --</option>
                    <option value="Computer Science and Engineering">Computer Science and Engineering</option>
                    <option value="Electrical and Electronic Engineering">Electrical and Electronic Engineering</option>
                    <option value="Mathematics">Mathematics</option>
                    <option value="Business Administration">Business Administration</option>
                    <option value="Electrical, Electronic and Communication Engineering">Electrical, Electronic and Communication Engineering</option>
                    <option value="Information and Communication Engineering">Information and Communication Engineering</option>
                    <option value="Physics">Physics</option>
                    <option value="Economics">Economics</option>
                    <option value="Geography and Environment">Geography and Environment</option>
                    <option value="Bangla">Bangla</option>
                    <option value="Civil Engineering">Civil Engineering</option>
                    <option value="Architecture">Architecture</option>
                   <option value="Pharmacy">Pharmacy</option>
                   <option value="Chemistry">Chemistry</option>
                   <option value="Social Work">Social Work</option>
                   <option value="Statistics">Statistics</option>
                   <option value="Urban and Regional Planning">Urban and Regional Planning</option>
                   <option value="English">English</option>
                  <option value="Public Administration">Public Administration</option>
                  <option value="History">History</option>
                  <option value="Tourism and Hospitality Management">Tourism and Hospitality Management</option>
                  </select>
                      <div class="error-message" id="department_name_error">Please select a department</div>
                   </div>
                    <div class="form-group">
                        <label>Roll No <span class="required">*</span>:</label>
                        <input type="text" name="roll_no" id="roll_no" required>
                        <div class="error-message" id="roll_no_error">Please enter roll number</div>
                    </div>
                    <div class="form-group">
                        <label>Reg No <span class="required">*</span>:</label>
                        <input type="text" name="reg_no" id="reg_no" required>
                        <div class="error-message" id="reg_no_error">Please enter registration number</div>
                    </div>
                    <div class="form-group">
                        <label>Session <span class="required">*</span>:</label>
                        <input type="text" name="academic_year" id="academic_year" required>
                        <div class="error-message" id="academic_year_error">Please enter academic year</div>
                    </div>
                    <div class="form-group">
                        <label>Obtained CGPA <span class="required">*</span>:</label>
                        <input type="text" name="cgpa" id="cgpa" required>
                        <div class="error-message" id="cgpa_error">Please enter CGPA</div>
                    </div>
                    <div class="form-group">
                        <label>Hall Name <span class="required">*</span>:</label>
                        <input type="text" name="hall_name" id="hall_name" required>
                        <div class="error-message" id="hall_name_error">Please enter hall name</div>
                    </div>
                </div>

                <!-- File Attachments Section -->
                <div class="section-title">Required Documents</div>
                
                <div class="instructions">
                    <strong>Instructions for File Upload:</strong>
                    Please merge the following documents into a single PDF file and rename it as <strong>(roll.pdf)</strong> for example 200610.pdf:
                    <ol>
                        <li>Admit Card (Last Exam/ Improvement / Retake)</li>
                        <li style="color: red;">বিঃ দ্রঃ যদি ৪ ইয়ার ২ সেমিস্টার পরিক্ষার পর কোনো ইম্প্রভমেন্ট বা রিটেক দেওয়া হয় তা হলে সেই পরিক্ষার Admit Card দিতে হবে</li>
                        <li>SSC or HSC Certificate</li>
                        <li>University Registration Card</li>
                        <li>Bank Receipt</li>
                    </ol>
                </div>

                <div class="file-upload-group" id="allFileGroup">
                    <label class="file-upload-label">Upload Merged PDF File (roll.pdf) <span class="required">*</span></label>
                    <div class="file-input-wrapper">
                        <input type="file" id="allFile" name="merged_documents" accept=".pdf" required>
                        <label for="allFile" class="file-input-button">
                            <i class="fas fa-upload"></i> Choose File
                        </label>
                        <span class="file-name" id="allFileName"></span>
                    </div>
                    <div class="error-message" id="allFile_error">Please upload the merged PDF file</div>
                </div>

                <button type="submit" class="submit-btn" id="submitBtn">
                    <i class="fas fa-paper-plane"></i> Submit Application
                </button>
            </form>
        </div>
    </div>

   <?php include 'footer.php'; ?>

    <script>
        // Photo upload functionality
        const photoUploadBox = document.getElementById('photoUploadBox');
        const photoInput = document.getElementById('photoInput');

        photoUploadBox.addEventListener('click', () => {
            photoInput.click();
        });

        photoInput.addEventListener('change', (e) => {
            const file = e.target.files[0];
            if (file) {
                if (file.size > 500000) {
                    showError('photoError', 'File size should not exceed 500KB');
                    photoUploadBox.classList.add('error');
                    photoInput.value = '';
                    return;
                }

                const allowedTypes = ['image/jpeg', 'image/jpg', 'image/png'];
                if (!allowedTypes.includes(file.type)) {
                    showError('photoError', 'Only JPG and PNG files are allowed');
                    photoUploadBox.classList.add('error');
                    photoInput.value = '';
                    return;
                }

                hideError('photoError');
                photoUploadBox.classList.remove('error');

                const reader = new FileReader();
                reader.onload = (e) => {
                    photoUploadBox.innerHTML = `<img src="${e.target.result}" class="photo-preview" alt="Photo">`;
                };
                reader.readAsDataURL(file);
            }
        });

        // Signature upload functionality
        const signatureUploadBox = document.getElementById('signatureUploadBox');
        const signatureInput = document.getElementById('signatureInput');

        signatureUploadBox.addEventListener('click', () => {
            signatureInput.click();
        });

        signatureInput.addEventListener('change', (e) => {
            const file = e.target.files[0];
            if (file) {
                if (file.size > 500000) {
                    showError('signatureError', 'File size should not exceed 500KB');
                    signatureUploadBox.classList.add('error');
                    signatureInput.value = '';
                    return;
                }

                const allowedTypes = ['image/jpeg', 'image/jpg', 'image/png'];
                if (!allowedTypes.includes(file.type)) {
                    showError('signatureError', 'Only JPG and PNG files are allowed');
                    signatureUploadBox.classList.add('error');
                    signatureInput.value = '';
                    return;
                }

                hideError('signatureError');
                signatureUploadBox.classList.remove('error');

                const reader = new FileReader();
                reader.onload = (e) => {
                    signatureUploadBox.innerHTML = `<img src="${e.target.result}" class="photo-preview" alt="Signature">`;
                };
                reader.readAsDataURL(file);
            }
        });

        // Single file upload functionality
        const allFileInput = document.getElementById('allFile');
        const allFileName = document.getElementById('allFileName');

        allFileInput.addEventListener('change', (e) => {
            const file = e.target.files[0];
            if (file) {
                if (file.size > 10000000) {
                    showError('allFile_error', 'File size should not exceed 10MB');
                    document.getElementById('allFileGroup').classList.add('error');
                    allFileInput.value = '';
                    allFileName.textContent = '';
                    return;
                }

                if (file.type !== 'application/pdf') {
                    showError('allFile_error', 'Only PDF files are allowed');
                    document.getElementById('allFileGroup').classList.add('error');
                    allFileInput.value = '';
                    allFileName.textContent = '';
                    return;
                }

                allFileName.textContent = file.name;
                hideError('allFile_error');
                document.getElementById('allFileGroup').classList.remove('error');
            } else {
                allFileName.textContent = '';
            }
        });

        // Form validation
        function validateForm() {
            let isValid = true;
            const errors = [];

            document.querySelectorAll('.error-message').forEach(el => el.classList.remove('show'));
            document.querySelectorAll('.error').forEach(el => el.classList.remove('error'));

            const requiredFields = [
                { id: 'application_type', name: 'Application Type' },
                { id: 'application_for', name: 'Application for' },
                { id: 'degree_name', name: 'Degree Name' },
                { id: 'examination_year', name: 'Examination Year' },
                { id: 'held_in', name: 'Held In' },
                { id: 'department_name', name: 'Department Name' },
                { id: 'roll_no', name: 'Roll No' },
                { id: 'reg_no', name: 'Reg No' },
                { id: 'academic_year', name: 'Academic Year' },
                { id: 'cgpa', name: 'CGPA' },
                { id: 'hall_name', name: 'Hall Name' },
                { id: 'student_name_bangla', name: 'Full Name Bangla' },
                { id: 'student_name_english', name: 'Full Name English' },
                { id: 'father_name_bangla', name: "Father's Name Bangla" },
                { id: 'father_name_english', name: "Father's Name English" },
                { id: 'mother_name_bangla', name: "Mother's Name Bangla" },
                { id: 'mother_name_english', name: "Mother's Name English" },
                { id: 'student_phone', name: 'Student Phone No' },
                { id: 'student_email', name: 'Student Email Address' },
                { id: 'nid', name: 'NID No' },
                { id: 'date_of_birth', name: 'Date of Birth' },
                { id: 'village', name: 'Village' },
                { id: 'union', name: 'Union' },
                { id: 'subdistrict', name: 'Subdistrict' },
                { id: 'district', name: 'District' }
            ];

            requiredFields.forEach(field => {
                const element = document.getElementById(field.id);
                if (!element.value.trim()) {
                    showError(field.id + '_error', `${field.name} is required`);
                    element.classList.add('error');
                    errors.push(`${field.name} is required`);
                    isValid = false;
                }
            });

            if (!photoInput.files[0]) {
                showError('photoError', 'Please upload passport photo');
                photoUploadBox.classList.add('error');
                errors.push('Passport photo is required');
                isValid = false;
            }

            if (!signatureInput.files[0]) {
                showError('signatureError', 'Please upload signature');
                signatureUploadBox.classList.add('error');
                errors.push('Signature is required');
                isValid = false;
            }

            if (!allFileInput.files[0]) {
                showError('allFile_error', 'Please upload the merged PDF file');
                document.getElementById('allFileGroup').classList.add('error');
                errors.push('Merged PDF file is required');
                isValid = false;
                }

            if (!isValid && errors.length > 0) {
                const errorAlert = document.getElementById('errorAlert');
                errorAlert.innerHTML = '<strong>Please fix the following errors:</strong><br>' + errors.join('<br>');
                errorAlert.classList.add('show');
                errorAlert.scrollIntoView({ behavior: 'smooth', block: 'center' });
            } else {
                document.getElementById('errorAlert').classList.remove('show');
            }

            return isValid;
        }

        function showError(elementId, message) {
            const errorElement = document.getElementById(elementId);
            if (errorElement) {
                errorElement.textContent = message;
                errorElement.classList.add('show');
            }
        }

        function hideError(elementId) {
            const errorElement = document.getElementById(elementId);
            if (errorElement) {
                errorElement.classList.remove('show');
            }
        }

        // Form submission
        const form = document.getElementById('admissionForm');
        const submitBtn = document.getElementById('submitBtn');

        form.addEventListener('submit', (e) => {
            e.preventDefault();

            if (validateForm()) {
                submitBtn.disabled = true;
                submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Submitting...';

                // Submit the form
                form.submit();
            }
        });

        // Real-time validation on blur
        const allInputs = document.querySelectorAll('input, select');
        allInputs.forEach(input => {
            input.addEventListener('blur', () => {
                if (input.hasAttribute('required') && !input.value.trim()) {
                    input.classList.add('error');
                    const errorId = input.id + '_error';
                    showError(errorId, 'This field is required');
                } else {
                    input.classList.remove('error');
                    const errorId = input.id + '_error';
                    hideError(errorId);
                }
            });

            input.addEventListener('input', () => {
                if (input.value.trim()) {
                    input.classList.remove('error');
                    const errorId = input.id + '_error';
                    hideError(errorId);
                }
            });
        });

        // Phone number validation
        const phoneInput = document.getElementById('student_phone');
        if (phoneInput) {
            phoneInput.addEventListener('blur', () => {
                const phoneValue = phoneInput.value.trim();
                if (phoneValue && !/^01[0-9]{9}$/.test(phoneValue)) {
                    showError('student_phone_error', 'Please enter a valid 11-digit phone number starting with 01');
                    phoneInput.classList.add('error');
                } else {
                    hideError('student_phone_error');
                    phoneInput.classList.remove('error');
                }
            });
        }

        // CGPA validation
        const cgpaInput = document.getElementById('cgpa');
        if (cgpaInput) {
            cgpaInput.addEventListener('blur', () => {
                const cgpaValue = parseFloat(cgpaInput.value);
                if (cgpaInput.value.trim() && (isNaN(cgpaValue) || cgpaValue < 0 || cgpaValue > 4)) {
                    showError('cgpa_error', 'Please enter a valid CGPA between 0 and 4');
                    cgpaInput.classList.add('error');
                } else if (cgpaInput.value.trim()) {
                    hideError('cgpa_error');
                    cgpaInput.classList.remove('error');
                }
            });
        }

        // Clear error alert when user starts fixing issues
        document.addEventListener('input', () => {
            const errorAlert = document.getElementById('errorAlert');
            if (errorAlert.classList.contains('show')) {
                setTimeout(() => {
                    errorAlert.classList.remove('show');
                }, 3000);
            }
        });
    </script>
</body>
</html>