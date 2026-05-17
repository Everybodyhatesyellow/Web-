<?php
require_once 'config_database.php';
require_once 'includes_auth.php';

requireStudent();

$success = '';
$error = '';
$mode = isset($_GET['mode']) ? $_GET['mode'] : 'full'; // 'full', 'course_change', or 'quick'

// For quick apply mode, get existing student data from most recent application
$existing_data = null;
if ($mode == 'quick') {
    $existing_query = $conn->query("SELECT * FROM applications WHERE student_id = {$_SESSION['user_id']} ORDER BY id DESC LIMIT 1");
    if ($existing_query->num_rows > 0) {
        $existing_data = $existing_query->fetch_assoc();
    }
}

// For course change mode
$current_application = null;
if ($mode == 'course_change' && isset($_GET['app_id'])) {
    $app_id = intval($_GET['app_id']);
    $current_app_query = $conn->query("SELECT * FROM applications WHERE id = $app_id AND student_id = {$_SESSION['user_id']}");
    if ($current_app_query->num_rows > 0) {
        $current_application = $current_app_query->fetch_assoc();
    }
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['submit_final'])) {
    
    // COURSE CHANGE MODE
    if ($mode == 'course_change' && isset($_POST['original_app_id'])) {
        $original_app_id = intval($_POST['original_app_id']);
        $user_id = $_SESSION['user_id'];
        $qualification = $conn->real_escape_string($_POST['qualification']);
        $mode_of_study = $conn->real_escape_string($_POST['mode-of-study']);
        $preferred_university = $conn->real_escape_string($_POST['university']);
        $course_name = isset($_POST['course_name']) ? $conn->real_escape_string($_POST['course_name']) : '';
        $course_code = isset($_POST['course_code']) ? $conn->real_escape_string($_POST['course_code']) : '';
        $course_interest = $qualification . " - " . $course_name;
        
        $update = $conn->prepare("UPDATE applications SET 
            selected_university = ?, 
            course_interest = ?, 
            qualification = ?, 
            mode_of_study = ?,
            course_code = ?,
            status = 'pending',
            admin_remarks = NULL,
            student_number = NULL,
            university_email = NULL,
            conditional_approval = 0
            WHERE id = ? AND student_id = ?");
        
        $update->bind_param("sssssii", $preferred_university, $course_interest, $qualification, $mode_of_study, $course_code, $original_app_id, $user_id);
        
        if ($update->execute()) {
            $success = "✅ Course change request submitted successfully! Awaiting admin approval.";
            echo '<meta http-equiv="refresh" content="3;url=student_dashboard.php">';
        } else {
            $error = "❌ Failed to submit course change: " . $conn->error;
        }
    } 
    // QUICK APPLY MODE
    elseif ($mode == 'quick' && $existing_data) {
        $user_id = $_SESSION['user_id'];
        $qualification = $conn->real_escape_string($_POST['qualification']);
        $mode_of_study = $conn->real_escape_string($_POST['mode-of-study']);
        $preferred_university = $conn->real_escape_string($_POST['university']);
        $course_name = isset($_POST['course_name']) ? $conn->real_escape_string($_POST['course_name']) : '';
        $course_code = isset($_POST['course_code']) ? $conn->real_escape_string($_POST['course_code']) : '';
        $course_interest = $qualification . " - " . $course_name;
        
        // Reuse existing data from most recent application
        $fullname = $existing_data['fullname'];
        $nrc_passport = $existing_data['nrc_passport'];
        $dob = $existing_data['dob'];
        $gender = $existing_data['gender'];
        $nationality = $existing_data['nationality'];
        $phone = $existing_data['phone'];
        $address = $existing_data['address'];
        $email = $existing_data['email'];
        $highest_education = $existing_data['highest_education'];
        $subjects_selected = $existing_data['subjects_selected'];
        $subject_marks = $existing_data['subject_marks'];
        $year_of_completion = $existing_data['year_of_completion'];
        $id_document = $existing_data['id_document'];
        $academic_results = $existing_data['academic_results'];
        $personal_details = $existing_data['personal_details'];
        $marks_summary = $existing_data['marks'];
        
        $stmt = $conn->prepare("INSERT INTO applications 
            (student_id, fullname, nrc_passport, dob, gender, nationality, phone, address, email, 
             highest_education, subjects_selected, subject_marks, id_document, academic_results, 
             year_of_completion, qualification, mode_of_study, selected_university, course_interest, 
             personal_details, marks, status, course_code) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending', ?)");
        
        $stmt->bind_param("isssssssssssssisssssss", 
            $user_id, $fullname, $nrc_passport, $dob, $gender, $nationality, $phone, $address, $email,
            $highest_education, $subjects_selected, $subject_marks, $id_document, $academic_results,
            $year_of_completion, $qualification, $mode_of_study, $preferred_university, $course_interest,
            $personal_details, $marks_summary, $course_code
        );
        
        if ($stmt->execute()) {
            $success = "✅ Quick application submitted successfully! Awaiting admin approval.";
            echo '<meta http-equiv="refresh" content="3;url=student_dashboard.php">';
        } else {
            $error = "❌ Failed to submit application: " . $conn->error;
        }
    }
    // FULL APPLICATION MODE
    else {
        $user_id = $_SESSION['user_id'];
        $fullname = $conn->real_escape_string($_POST['fullname']);
        $nrc_passport = $conn->real_escape_string($_POST['nrc']);
        $dob = $conn->real_escape_string($_POST['dob']);
        $gender = $conn->real_escape_string($_POST['gender']);
        $nationality = $conn->real_escape_string($_POST['nationality']);
        $phone = $conn->real_escape_string($_POST['phone']);
        $address = $conn->real_escape_string($_POST['address']);
        $email = $conn->real_escape_string($_POST['email']);
        $highest_education = $conn->real_escape_string($_POST['highest-education']);
        
        $subjects_selected = isset($_POST['subjects_selected']) ? $_POST['subjects_selected'] : '[]';
        $subject_marks = isset($_POST['subject_marks']) ? $_POST['subject_marks'] : '{}';
        
        $year_of_completion = $conn->real_escape_string($_POST['year-of-completion']);
        $qualification = $conn->real_escape_string($_POST['qualification']);
        $mode_of_study = $conn->real_escape_string($_POST['mode-of-study']);
        $preferred_university = $conn->real_escape_string($_POST['university']);
        $course_name = isset($_POST['course_name']) ? $conn->real_escape_string($_POST['course_name']) : $highest_education;
        $course_code = isset($_POST['course_code']) ? $conn->real_escape_string($_POST['course_code']) : '';
        
        $id_document = '';
        $academic_results = '';
        
        $upload_dir = 'uploads/';
        if(!file_exists($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }
        
        if(isset($_FILES['attach-id']) && $_FILES['attach-id']['error'] == 0) {
            $file_ext = pathinfo($_FILES['attach-id']['name'], PATHINFO_EXTENSION);
            $id_document = $upload_dir . time() . '_id_' . uniqid() . '.' . $file_ext;
            move_uploaded_file($_FILES['attach-id']['tmp_name'], $id_document);
        }
        
        if(isset($_FILES['attach-results']) && $_FILES['attach-results']['error'] == 0) {
            $file_ext = pathinfo($_FILES['attach-results']['name'], PATHINFO_EXTENSION);
            $academic_results = $upload_dir . time() . '_results_' . uniqid() . '.' . $file_ext;
            move_uploaded_file($_FILES['attach-results']['tmp_name'], $academic_results);
        }
        
        $course_interest = $qualification . " - " . $course_name;
        $personal_details = "Full Name: $fullname\nNRC/Passport: $nrc_passport\nDOB: $dob\nGender: $gender\nNationality: $nationality\nPhone: $phone\nAddress: $address\nEmail: $email";
        $marks_summary = "Highest Education: $highest_education\nYear Completed: $year_of_completion\nQualification: $qualification\nMode of Study: $mode_of_study\nSubjects: $subjects_selected\nMarks: $subject_marks";
        
        $stmt = $conn->prepare("INSERT INTO applications 
            (student_id, fullname, nrc_passport, dob, gender, nationality, phone, address, email, 
             highest_education, subjects_selected, subject_marks, id_document, academic_results, 
             year_of_completion, qualification, mode_of_study, selected_university, course_interest, 
             personal_details, marks, status, course_code) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending', ?)");
        
        $stmt->bind_param("isssssssssssssisssssss", 
            $user_id, $fullname, $nrc_passport, $dob, $gender, $nationality, $phone, $address, $email,
            $highest_education, $subjects_selected, $subject_marks, $id_document, $academic_results,
            $year_of_completion, $qualification, $mode_of_study, $preferred_university, $course_interest,
            $personal_details, $marks_summary, $course_code
        );
        
        if ($stmt->execute()) {
            $success = "✅ Application submitted successfully! Awaiting admin approval.";
            echo '<meta http-equiv="refresh" content="3;url=student_dashboard.php">';
        } else {
            $error = "❌ Failed to submit application: " . $conn->error;
        }
    }
}

include 'includes_header.php';
?>

<style>
    body {
        background: white !important;
    }
    
    .main-content {
        background: white;
        margin-top: 80px;
        padding: 20px;
    }
    
    .form-wrapper {
        display: flex;
        justify-content: center;
        align-items: center;
        min-height: calc(100vh - 100px);
        padding: 20px;
        background: white;
    }
    .form-box {
        background: white;
        padding: 40px;
        width: 100%;
        max-width: 800px;
        border-radius: 20px;
        box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        border-top: 5px solid #ffd700;
        border: 1px solid #e0e0e0;
    }
    .form-box h2 {
        text-align: center;
        margin-bottom: 10px;
        color: #1a3c5e;
    }
    .form-box .subtitle {
        text-align: center;
        margin-bottom: 30px;
        color: #666;
        font-size: 14px;
    }
    .info-note {
        background: #e8f0fe;
        padding: 15px;
        border-radius: 10px;
        margin-bottom: 25px;
        border-left: 4px solid #ffd700;
        font-size: 14px;
    }
    .current-course-info {
        background: #e8f0fe;
        padding: 15px;
        border-radius: 10px;
        margin-bottom: 25px;
        border-left: 4px solid #ffd700;
    }
    .current-course-info strong {
        color: #1a3c5e;
    }
    .btn-back {
        background: #6c757d;
        margin-top: 10px;
    }
    .btn-back:hover {
        background: #5a6268;
        color: white;
    }
    
    .progress-container {
        margin-bottom: 30px;
    }
    .progress-steps {
        display: flex;
        justify-content: space-between;
        position: relative;
        margin-bottom: 30px;
    }
    .progress-steps::before {
        content: '';
        position: absolute;
        top: 25px;
        left: 0;
        right: 0;
        height: 3px;
        background: #e0e0e0;
        z-index: 1;
    }
    .step {
        text-align: center;
        position: relative;
        z-index: 2;
        flex: 1;
    }
    .step-circle {
        width: 45px;
        height: 45px;
        background: white;
        border: 3px solid #e0e0e0;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        margin: 0 auto 10px;
        font-weight: bold;
        font-size: 1.1rem;
        color: #999;
        transition: all 0.3s ease;
    }
    .step.active .step-circle {
        border-color: #1a3c5e;
        background: #ffd700;
        color: #1a3c5e;
    }
    .step.completed .step-circle {
        border-color: #28a745;
        background: #28a745;
        color: white;
    }
    .step-label {
        font-size: 0.8rem;
        color: #666;
    }
    .step.active .step-label {
        color: #1a3c5e;
        font-weight: bold;
    }
    
    .form-section {
        display: none;
        animation: fadeIn 0.4s ease;
    }
    .form-section.active-section {
        display: block;
    }
    @keyframes fadeIn {
        from { opacity: 0; transform: translateX(20px); }
        to { opacity: 1; transform: translateX(0); }
    }
    
    .section-title {
        background: linear-gradient(135deg, #1a3c5e, #2c5a7a);
        color: white;
        padding: 10px 15px;
        border-radius: 8px;
        margin: 20px 0 15px 0;
        font-size: 1rem;
    }
    .form-group {
        margin-bottom: 15px;
    }
    .form-group label {
        display: block;
        margin-bottom: 5px;
        font-weight: 600;
        color: #1a3c5e;
        font-size: 14px;
    }
    .form-group input, .form-group select, .form-group textarea {
        width: 100%;
        padding: 10px 12px;
        border: 2px solid #e0e0e0;
        border-radius: 8px;
        font-size: 14px;
        transition: all 0.3s;
        background: #f9f9f9;
    }
    .form-group input:focus, .form-group select:focus, .form-group textarea:focus {
        border-color: #ffd700;
        outline: none;
        box-shadow: 0 0 0 3px rgba(255,215,0,0.2);
        background: white;
    }
    .row-2 {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 15px;
    }
    
    .navigation-buttons {
        display: flex;
        justify-content: space-between;
        margin-top: 30px;
        gap: 15px;
    }
    .btn-prev, .btn-next, .btn-submit {
        padding: 12px 30px;
        border: none;
        border-radius: 50px;
        font-size: 15px;
        font-weight: bold;
        cursor: pointer;
        transition: all 0.3s ease;
    }
    .btn-prev {
        background: #6c757d;
        color: white;
    }
    .btn-prev:hover {
        background: #5a6268;
        transform: translateY(-2px);
    }
    .btn-next, .btn-submit {
        background: linear-gradient(135deg, #1a3c5e, #2c5a7a);
        color: white;
    }
    .btn-next:hover, .btn-submit:hover {
        background: #ffd700;
        color: #1a3c5e;
        transform: translateY(-2px);
        box-shadow: 0 5px 15px rgba(0,0,0,0.2);
    }
    
    .course-details-card {
        background: #f8f9fa;
        border-radius: 12px;
        padding: 15px;
        margin-top: 15px;
        border-left: 4px solid #ffd700;
        display: none;
    }
    .course-details-card h4 {
        color: #1a3c5e;
        margin-bottom: 10px;
    }
    .detail-row {
        display: flex;
        padding: 5px 0;
        font-size: 13px;
    }
    .detail-label {
        font-weight: bold;
        width: 130px;
        color: #555;
    }
    .detail-value {
        flex: 1;
        color: #333;
    }
    .requirement-box {
        background: #fff3cd;
        padding: 8px;
        border-radius: 5px;
        margin-top: 5px;
    }
    
    .selected-subjects-container {
        background: #f8f9fa;
        padding: 15px;
        border-radius: 10px;
        min-height: 80px;
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
        margin-bottom: 15px;
        border: 2px dashed #dee2e6;
    }
    .subject-tag {
        background: #1a3c5e;
        color: white;
        padding: 6px 12px;
        border-radius: 20px;
        display: flex;
        align-items: center;
        gap: 8px;
        font-size: 13px;
    }
    .remove-subject {
        background: none;
        border: none;
        color: white;
        cursor: pointer;
        font-size: 16px;
    }
    .remove-subject:hover {
        color: #ffd700;
    }
    .subject-marks-container {
        background: #f8f9fa;
        padding: 15px;
        border-radius: 10px;
        margin-bottom: 15px;
    }
    .mark-input-group {
        display: flex;
        gap: 15px;
        align-items: center;
        padding: 10px;
        background: white;
        border-radius: 8px;
        margin-bottom: 10px;
        border: 1px solid #e0e0e0;
    }
    .mark-input-group label {
        min-width: 120px;
        margin-bottom: 0;
        font-weight: 600;
        color: #1a3c5e;
    }
    .mark-input-group input {
        max-width: 100px;
        margin-bottom: 0;
        background: #f9f9f9;
    }
    .btn-add {
        background: #28a745;
        color: white;
        padding: 10px 20px;
        border: none;
        border-radius: 8px;
        cursor: pointer;
        font-weight: bold;
        width: auto;
        transition: all 0.3s;
    }
    .btn-add:hover {
        background: #218838;
        transform: translateY(-2px);
    }
    
    .error, .success {
        padding: 12px;
        border-radius: 8px;
        margin-bottom: 20px;
    }
    .error { background: #f8d7da; color: #721c24; border-left: 4px solid #dc3545; }
    .success { background: #d4edda; color: #155724; border-left: 4px solid #28a745; }
    
    @media (max-width: 768px) {
        .form-box { padding: 20px; }
        .row-2 { grid-template-columns: 1fr; gap: 0; }
        .progress-steps { flex-direction: column; gap: 15px; }
        .progress-steps::before { display: none; }
        .step { display: flex; align-items: center; gap: 15px; }
        .step-circle { margin: 0; }
        .navigation-buttons { flex-direction: column; }
        .btn-prev, .btn-next, .btn-submit { width: 100%; }
        .mark-input-group { flex-direction: column; align-items: flex-start; }
        .mark-input-group input { max-width: 100%; width: 100%; }
        .detail-row { flex-direction: column; }
        .detail-label { width: 100%; margin-bottom: 3px; }
    }
</style>

<div class="form-wrapper">
    <div class="form-box">
        
        <?php if ($mode == 'quick'): ?>
            <h2>⚡ Quick Apply</h2>
            <div class="subtitle">Submit a new application using your saved information</div>
            
            <div class="info-note">
                 <strong>Quick Apply:</strong> Your personal information, academic results, and documents from your previous application will be reused. You only need to select your new program.
            </div>
            
            <?php if ($error): ?>
                <div class="error"><?php echo $error; ?></div>
            <?php endif; ?>
            <?php if ($success): ?>
                <div class="success"><?php echo $success; ?></div>
            <?php endif; ?>
            
            <form method="POST">
                <div class="section-title"> Select Your New Program</div>
                
                <div class="row-2">
                    <div class="form-group">
                        <label>Qualification *</label>
                        <select name="qualification" id="qualification_quick" required>
                            <option value="">Select</option>
                            <option value="BSc">Bachelor of Science (BSc)</option>
                            <option value="BA">Bachelor of Arts (BA)</option>
                            <option value="Diploma">Diploma</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Mode of Study *</label>
                        <select name="mode-of-study" id="mode-of-study_quick" required>
                            <option value="">Select</option>
                            <option value="Full-time">Full-time</option>
                            <option value="Part-time">Part-time</option>
                            <option value="Online">Online</option>
                        </select>
                    </div>
                </div>
                
                <div class="row-2">
                    <div class="form-group">
                        <label>Preferred University *</label>
                        <select name="university" id="university_quick" required onchange="loadCoursesQuick()">
                            <option value="">-- Select University --</option>
                            <option value="Zambia Catholic University" data-id="1">Zambia Catholic University (ZCAS)</option>
                            <option value="University of Zambia" data-id="2">University of Zambia (UNZA)</option>
                            <option value="University of Lusaka" data-id="3">University of Lusaka (UNILUS)</option>
                            <option value="Mulungushi University" data-id="4">Mulungushi University</option>
                            <option value="Eden University" data-id="5">Eden University</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Select Course *</label>
                        <select name="course_name" id="course_name_quick" required onchange="updateCourseDetailsQuick()">
                            <option value="">-- First select a university --</option>
                        </select>
                        <input type="hidden" name="course_code" id="course_code_quick">
                    </div>
                </div>
                
                <div id="courseDetailsCardQuick" class="course-details-card">
                    <h4> Course Information</h4>
                    <div id="courseDetailsQuick"></div>
                </div>
                
                <button type="submit" name="submit_final" class="btn-submit" style="width: 100%;">⚡ Submit Quick Application</button>
                <button type="button" class="btn-prev btn-back" onclick="window.location.href='student_dashboard.php'" style="margin-top: 10px; width: 100%;">← Back to Dashboard</button>
            </form>
            
        
        <?php elseif ($mode == 'course_change' && $current_application): ?>
            <h2> Request Course Change</h2>
            <div class="subtitle">Submit a request to change your course or university</div>
            
            <div class="current-course-info">
                <strong>Current Application:</strong><br>
                 <strong>University:</strong> <?php echo htmlspecialchars($current_application['selected_university']); ?><br>
                 <strong>Course:</strong> <?php echo htmlspecialchars($current_application['course_interest']); ?><br>
                 <strong>Submitted:</strong> <?php echo date('F j, Y', strtotime($current_application['submitted_at'])); ?><br>
                 <strong>Status:</strong> 
                <span class="status-badge status-<?php echo $current_application['status']; ?>">
                    <?php echo strtoupper($current_application['status']); ?>
                </span>
            </div>
            
            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="original_app_id" value="<?php echo $current_application['id']; ?>">
                
                <div class="section-title"> Select New Program</div>
                
                <div class="row-2">
                    <div class="form-group">
                        <label>Qualification *</label>
                        <select name="qualification" id="qualification_course" required>
                            <option value="">Select</option>
                            <option value="BSc">Bachelor of Science (BSc)</option>
                            <option value="BA">Bachelor of Arts (BA)</option>
                            <option value="Diploma">Diploma</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Mode of Study *</label>
                        <select name="mode-of-study" id="mode-of-study_course" required>
                            <option value="">Select</option>
                            <option value="Full-time">Full-time</option>
                            <option value="Part-time">Part-time</option>
                            <option value="Online">Online</option>
                        </select>
                    </div>
                </div>
                
                <div class="row-2">
                    <div class="form-group">
                        <label>Preferred University *</label>
                        <select name="university" id="university_course" required onchange="loadCoursesCourse()">
                            <option value="">-- Select University --</option>
                            <option value="Zambia Catholic University" data-id="1">Zambia Catholic University (ZCAS)</option>
                            <option value="University of Zambia" data-id="2">University of Zambia (UNZA)</option>
                            <option value="University of Lusaka" data-id="3">University of Lusaka (UNILUS)</option>
                            <option value="Mulungushi University" data-id="4">Mulungushi University</option>
                            <option value="Eden University" data-id="5">Eden University</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Select Course *</label>
                        <select name="course_name" id="course_name_course" required onchange="updateCourseDetailsCourse()">
                            <option value="">-- First select a university --</option>
                        </select>
                        <input type="hidden" name="course_code" id="course_code_course">
                    </div>
                </div>
                
                <div id="courseDetailsCardCourse" class="course-details-card">
                    <h4> Course Information</h4>
                    <div id="courseDetailsCourse"></div>
                </div>
                
                <button type="submit" name="submit_final" class="btn-submit" style="width: 100%;">🔄 Submit Course Change Request</button>
                <button type="button" class="btn-prev btn-back" onclick="window.location.href='student_dashboard.php'" style="margin-top: 10px; width: 100%;">← Back to Dashboard</button>
            </form>
            
        
        <?php else: ?>
            <h2> Uni-Bridge Pathways - Application Form</h2>
            
            <?php if ($error): ?>
                <div class="error"><?php echo $error; ?></div>
            <?php endif; ?>
            <?php if ($success): ?>
                <div class="success"><?php echo $success; ?></div>
            <?php endif; ?>
            
            <form method="POST" enctype="multipart/form-data" id="multiStepForm">
                
                <div class="progress-container">
                    <div class="progress-steps">
                        <div class="step active" id="step1">
                            <div class="step-circle">1</div>
                            <div class="step-label">Personal Info</div>
                        </div>
                        <div class="step" id="step2">
                            <div class="step-circle">2</div>
                            <div class="step-label">Education</div>
                        </div>
                        <div class="step" id="step3">
                            <div class="step-circle">3</div>
                            <div class="step-label">Subjects & Marks</div>
                        </div>
                        <div class="step" id="step4">
                            <div class="step-circle">4</div>
                            <div class="step-label">Program & Documents</div>
                        </div>
                    </div>
                </div>
                
                <div class="form-section active-section" id="section1">
                    <div class="section-title"> Personal Information</div>
                    
                    <div class="form-group">
                        <label>Full Name *</label>
                        <input type="text" name="fullname" id="fullname" placeholder="Enter your full name" required>
                    </div>
                    
                    <div class="row-2">
                        <div class="form-group">
                            <label>NRC/Passport Number *</label>
                            <input type="text" name="nrc" id="nrc" placeholder="NRC or Passport number" required>
                        </div>
                        <div class="form-group">
                            <label>Date of Birth *</label>
                            <input type="date" name="dob" id="dob" required>
                        </div>
                    </div>
                    
                    <div class="row-2">
                        <div class="form-group">
                            <label>Gender *</label>
                            <select name="gender" id="gender" required>
                                <option value="">Select</option>
                                <option value="Male">Male</option>
                                <option value="Female">Female</option>
                                <option value="Other">Other</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Nationality *</label>
                            <input type="text" name="nationality" id="nationality" placeholder="Your nationality" required>
                        </div>
                    </div>
                    
                    <div class="row-2">
                        <div class="form-group">
                            <label>Phone Number *</label>
                            <input type="tel" name="phone" id="phone" placeholder="Phone number" required>
                        </div>
                        <div class="form-group">
                            <label>Email Address *</label>
                            <input type="email" name="email" id="email" placeholder="Email address" required>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label>Address *</label>
                        <textarea name="address" id="address" rows="2" placeholder="Your full address" required></textarea>
                    </div>
                </div>
                
                <div class="form-section" id="section2">
                    <div class="section-title"> Educational Background</div>
                    
                    <div class="form-group">
                        <label>Highest Level of Education *</label>
                        <input type="text" name="highest-education" id="highest-education" placeholder="e.g., High School, Bachelor's" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Year of Completion *</label>
                        <input type="number" name="year-of-completion" id="year-of-completion" placeholder="Year" required>
                    </div>
                </div>
                
                <div class="form-section" id="section3">
                    <div class="section-title"> Subjects & Marks (Add up to 7 subjects)</div>
                    
                    <div class="form-group">
                        <label>Add Subject</label>
                        <div style="display: flex; gap: 10px;">
                            <select id="subject-selector" style="flex:2;">
                                <option value="">-- Select Subject --</option>
                                <option value="Mathematics">Mathematics</option>
                                <option value="English">English</option>
                                <option value="Physics">Physics</option>
                                <option value="Chemistry">Chemistry</option>
                                <option value="Biology">Biology</option>
                                <option value="History">History</option>
                                <option value="Geography">Geography</option>
                                <option value="Computer Science">Computer Science</option>
                                <option value="Economics">Economics</option>
                                <option value="Accounting">Accounting</option>
                                <option value="Business Studies">Business Studies</option>
                            </select>
                            <input type="text" id="custom-subject" placeholder="Custom subject" style="flex:2;">
                            <button type="button" class="btn-add" onclick="addSubject()">+ Add</button>
                        </div>
                    </div>
                    
                    <label>Selected Subjects</label>
                    <div id="selected-subjects" class="selected-subjects-container">
                        <p style="color:#999;">No subjects added yet. Select or type a subject and click Add.</p>
                    </div>
                    
                    <label>Subject Marks (0-100%)</label>
                    <div id="subject-marks" class="subject-marks-container">
                        <p style="color:#999;">Add subjects first to enter marks.</p>
                    </div>
                    
                    <input type="hidden" id="subjects_selected" name="subjects_selected">
                    <input type="hidden" id="subject_marks" name="subject_marks">
                </div>
                
                <div class="form-section" id="section4">
                    <div class="section-title"> Program Selection</div>
                    
                    <div class="row-2">
                        <div class="form-group">
                            <label>Qualification *</label>
                            <select name="qualification" id="qualification" required>
                                <option value="">Select</option>
                                <option value="BSc">Bachelor of Science (BSc)</option>
                                <option value="BA">Bachelor of Arts (BA)</option>
                                <option value="Diploma">Diploma</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Mode of Study *</label>
                            <select name="mode-of-study" id="mode-of-study" required>
                                <option value="">Select</option>
                                <option value="Full-time">Full-time</option>
                                <option value="Part-time">Part-time</option>
                                <option value="Online">Online</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="row-2">
                        <div class="form-group">
                            <label>Preferred University *</label>
                            <select name="university" id="university" required onchange="loadCourses()">
                                <option value="">-- Select University --</option>
                                <option value="Zambia Catholic University" data-id="1">Zambia Catholic University (ZCAS)</option>
                                <option value="University of Zambia" data-id="2">University of Zambia (UNZA)</option>
                                <option value="University of Lusaka" data-id="3">University of Lusaka (UNILUS)</option>
                                <option value="Mulungushi University" data-id="4">Mulungushi University</option>
                                <option value="Eden University" data-id="5">Eden University</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Select Course *</label>
                            <select name="course_name" id="course_name" required onchange="updateCourseDetails()">
                                <option value="">-- First select a university --</option>
                            </select>
                            <input type="hidden" name="course_code" id="course_code">
                        </div>
                    </div>
                    
                    <div id="courseDetailsCard" class="course-details-card">
                        <h4> Course Information</h4>
                        <div id="courseDetails"></div>
                    </div>
                    
                    <div class="section-title"> Document Upload</div>
                    
                    <div class="form-group">
                        <label>ID Document (PDF, JPG, PNG)</label>
                        <input type="file" name="attach-id" accept=".pdf,.jpg,.jpeg,.png" required> 
                        <small>Upload your NRC, Passport, or National ID</small>
                    </div>
                    
                    <div class="form-group">
                        <label>Academic Results (PDF, JPG, PNG)</label>
                        <input type="file" name="attach-results" accept=".pdf,.jpg,.jpeg,.png" required>
                        <small>Upload your certificates or academic transcripts</small>
                    </div>
                </div>
                
                <div class="navigation-buttons">
                    <button type="button" class="btn-prev" id="prevBtn" onclick="changeStep(-1)">← Previous</button>
                    <button type="button" class="btn-next" id="nextBtn" onclick="changeStep(1)">Next →</button>
                    <button type="submit" class="btn-submit" id="submitBtn" name="submit_final" style="display: none;">✓ Submit Application</button>
                </div>
            </form>
        <?php endif; ?>
    </div>
</div>

<script>
    let currentStep = 1;
    const totalSteps = 4;
    let selectedSubjects = [];
    let subjectMarks = {};
    
    
    function updateSteps() {
        for(let i = 1; i <= totalSteps; i++) {
            const section = document.getElementById(`section${i}`);
            const step = document.getElementById(`step${i}`);
            if(section) section.classList.remove('active-section');
            if(step) {
                step.classList.remove('active');
                step.classList.remove('completed');
            }
        }
        
        const currentSection = document.getElementById(`section${currentStep}`);
        const currentStepEl = document.getElementById(`step${currentStep}`);
        if(currentSection) currentSection.classList.add('active-section');
        if(currentStepEl) currentStepEl.classList.add('active');
        
        for(let i = 1; i < currentStep; i++) {
            const step = document.getElementById(`step${i}`);
            if(step) step.classList.add('completed');
        }
        
        const prevBtn = document.getElementById('prevBtn');
        const nextBtn = document.getElementById('nextBtn');
        const submitBtn = document.getElementById('submitBtn');
        
        if(prevBtn) prevBtn.style.display = currentStep === 1 ? 'none' : 'block';
        if(nextBtn) nextBtn.style.display = currentStep === totalSteps ? 'none' : 'block';
        if(submitBtn) submitBtn.style.display = currentStep === totalSteps ? 'block' : 'none';
    }
    
    function validateSection(section) {
        const sectionDiv = document.getElementById(`section${section}`);
        if(!sectionDiv) return true;
        
        const requiredFields = sectionDiv.querySelectorAll('[required]');
        let isValid = true;
        
        requiredFields.forEach(field => {
            if(!field.value.trim()) {
                field.style.borderColor = '#dc3545';
                isValid = false;
            } else {
                field.style.borderColor = '#e0e0e0';
            }
        });
        
        if(section === 3 && selectedSubjects.length === 0) {
            alert(' Please add at least one subject before proceeding.');
            isValid = false;
        }
        
        if(section === 4) {
            const university = document.getElementById('university').value;
            const course = document.getElementById('course_name').value;
            if(!university || !course) {
                alert(' Please select both a university and a course.');
                isValid = false;
            }
        }
        
        if(!isValid) {
            alert('Please fill all required fields before proceeding.');
        }
        
        return isValid;
    }
    
    function changeStep(direction) {
        if(direction === 1 && !validateSection(currentStep)) {
            return;
        }
        
        const newStep = currentStep + direction;
        if(newStep >= 1 && newStep <= totalSteps) {
            currentStep = newStep;
            updateSteps();
        }
    }
    
    
    function loadCourses() {
        const universitySelect = document.getElementById('university');
        const courseSelect = document.getElementById('course_name');
        const courseDetailsCard = document.getElementById('courseDetailsCard');
        
        const selectedOption = universitySelect.options[universitySelect.selectedIndex];
        const universityId = selectedOption.getAttribute('data-id');
        
        if (!universityId) {
            courseSelect.innerHTML = '<option value="">-- First select a university --</option>';
            courseDetailsCard.style.display = 'none';
            return;
        }
        
        courseSelect.innerHTML = '<option value="">Loading courses...</option>';
        
        fetch(`get_courses.php?university_id=${universityId}`)
            .then(response => response.json())
            .then(data => {
                if (data.success && data.courses && data.courses.length > 0) {
                    let options = '<option value="">-- Select a course --</option>';
                    data.courses.forEach(course => {
                        options += `<option value="${course.course_name}" 
                                        data-code="${course.course_code}"
                                        data-duration="${course.duration_years}"
                                        data-qualification="${course.qualification}"
                                        data-requirements="${(course.requirements || 'Standard entry requirements apply').replace(/"/g, '&quot;')}"
                                        data-fee="${course.tuition_fee || 'Contact university'}"
                                        data-intake="${course.intake_months || 'January, August'}">
                                        ${course.course_name} (${course.course_code}) - ${course.qualification}
                                   </option>`;
                    });
                    courseSelect.innerHTML = options;
                    courseDetailsCard.style.display = 'none';
                } else {
                    courseSelect.innerHTML = '<option value="">No courses available for this university</option>';
                    courseDetailsCard.style.display = 'none';
                }
            })
            .catch(error => {
                console.error('Error loading courses:', error);
                courseSelect.innerHTML = '<option value="">Error loading courses</option>';
            });
    }
    
    function updateCourseDetails() {
        const courseSelect = document.getElementById('course_name');
        const selectedOption = courseSelect.options[courseSelect.selectedIndex];
        const courseDetailsCard = document.getElementById('courseDetailsCard');
        const courseDetails = document.getElementById('courseDetails');
        const courseCodeInput = document.getElementById('course_code');
        
        if (!courseSelect.value || !selectedOption || selectedOption.value === '') {
            courseDetailsCard.style.display = 'none';
            return;
        }
        
        const courseCode = selectedOption.getAttribute('data-code') || '';
        const duration = selectedOption.getAttribute('data-duration') || 'N/A';
        const qualification = selectedOption.getAttribute('data-qualification') || 'N/A';
        const requirements = selectedOption.getAttribute('data-requirements') || 'Standard entry requirements apply';
        const fee = selectedOption.getAttribute('data-fee') || 'Contact university';
        const intake = selectedOption.getAttribute('data-intake') || 'January, August';
        
        if (courseCodeInput) courseCodeInput.value = courseCode;
        
        courseDetails.innerHTML = `
            <div class="detail-row">
                <div class="detail-label">Course Code:</div>
                <div class="detail-value"><strong>${courseCode}</strong></div>
            </div>
            <div class="detail-row">
                <div class="detail-label">Qualification:</div>
                <div class="detail-value">${qualification}</div>
            </div>
            <div class="detail-row">
                <div class="detail-label">Duration:</div>
                <div class="detail-value">${duration} years</div>
            </div>
            <div class="detail-row">
                <div class="detail-label">Tuition Fee:</div>
                <div class="detail-value"><strong style="color: #28a745;">ZMW ${fee}</strong> per year</div>
            </div>
            <div class="detail-row">
                <div class="detail-label">Intake Months:</div>
                <div class="detail-value">${intake}</div>
            </div>
            <div class="detail-row">
                <div class="detail-label">Entry Requirements:</div>
                <div class="detail-value requirement-box">${requirements}</div>
            </div>
        `;
        
        courseDetailsCard.style.display = 'block';
    }
    
    // Course change functions
    function loadCoursesCourse() {
        const universitySelect = document.getElementById('university_course');
        const courseSelect = document.getElementById('course_name_course');
        const courseDetailsCard = document.getElementById('courseDetailsCardCourse');
        
        if (!universitySelect) return;
        
        const selectedOption = universitySelect.options[universitySelect.selectedIndex];
        const universityId = selectedOption.getAttribute('data-id');
        
        if (!universityId) {
            if (courseSelect) courseSelect.innerHTML = '<option value="">-- First select a university --</option>';
            if (courseDetailsCard) courseDetailsCard.style.display = 'none';
            return;
        }
        
        if (courseSelect) courseSelect.innerHTML = '<option value="">Loading courses...</option>';
        
        fetch(`get_courses.php?university_id=${universityId}`)
            .then(response => response.json())
            .then(data => {
                if (data.success && data.courses && data.courses.length > 0) {
                    let options = '<option value="">-- Select a course --</option>';
                    data.courses.forEach(course => {
                        options += `<option value="${course.course_name}" 
                                        data-code="${course.course_code}"
                                        data-duration="${course.duration_years}"
                                        data-qualification="${course.qualification}"
                                        data-requirements="${(course.requirements || 'Standard entry requirements apply').replace(/"/g, '&quot;')}"
                                        data-fee="${course.tuition_fee || 'Contact university'}"
                                        data-intake="${course.intake_months || 'January, August'}">
                                        ${course.course_name} (${course.course_code}) - ${course.qualification}
                                   </option>`;
                    });
                    if (courseSelect) courseSelect.innerHTML = options;
                    if (courseDetailsCard) courseDetailsCard.style.display = 'none';
                } else {
                    if (courseSelect) courseSelect.innerHTML = '<option value="">No courses available for this university</option>';
                    if (courseDetailsCard) courseDetailsCard.style.display = 'none';
                }
            })
            .catch(error => {
                console.error('Error loading courses:', error);
                if (courseSelect) courseSelect.innerHTML = '<option value="">Error loading courses</option>';
            });
    }
    
    function updateCourseDetailsCourse() {
        const courseSelect = document.getElementById('course_name_course');
        const selectedOption = courseSelect ? courseSelect.options[courseSelect.selectedIndex] : null;
        const courseDetailsCard = document.getElementById('courseDetailsCardCourse');
        const courseDetails = document.getElementById('courseDetailsCourse');
        const courseCodeInput = document.getElementById('course_code_course');
        
        if (!courseSelect || !courseSelect.value || !selectedOption || selectedOption.value === '') {
            if (courseDetailsCard) courseDetailsCard.style.display = 'none';
            return;
        }
        
        const courseCode = selectedOption.getAttribute('data-code') || '';
        const duration = selectedOption.getAttribute('data-duration') || 'N/A';
        const qualification = selectedOption.getAttribute('data-qualification') || 'N/A';
        const requirements = selectedOption.getAttribute('data-requirements') || 'Standard entry requirements apply';
        const fee = selectedOption.getAttribute('data-fee') || 'Contact university';
        const intake = selectedOption.getAttribute('data-intake') || 'January, August';
        
        if (courseCodeInput) courseCodeInput.value = courseCode;
        
        if (courseDetails) {
            courseDetails.innerHTML = `
                <div class="detail-row">
                    <div class="detail-label">Course Code:</div>
                    <div class="detail-value"><strong>${courseCode}</strong></div>
                </div>
                <div class="detail-row">
                    <div class="detail-label">Qualification:</div>
                    <div class="detail-value">${qualification}</div>
                </div>
                <div class="detail-row">
                    <div class="detail-label">Duration:</div>
                    <div class="detail-value">${duration} years</div>
                </div>
                <div class="detail-row">
                    <div class="detail-label">Tuition Fee:</div>
                    <div class="detail-value"><strong style="color: #28a745;">ZMW ${fee}</strong> per year</div>
                </div>
                <div class="detail-row">
                    <div class="detail-label">Intake Months:</div>
                    <div class="detail-value">${intake}</div>
                </div>
                <div class="detail-row">
                    <div class="detail-label">Entry Requirements:</div>
                    <div class="detail-value requirement-box">${requirements}</div>
                </div>
            `;
        }
        
        if (courseDetailsCard) courseDetailsCard.style.display = 'block';
    }
    
    // Quick apply functions
    function loadCoursesQuick() {
        const universitySelect = document.getElementById('university_quick');
        const courseSelect = document.getElementById('course_name_quick');
        const courseDetailsCard = document.getElementById('courseDetailsCardQuick');
        
        if (!universitySelect) return;
        
        const selectedOption = universitySelect.options[universitySelect.selectedIndex];
        const universityId = selectedOption.getAttribute('data-id');
        
        if (!universityId) {
            if (courseSelect) courseSelect.innerHTML = '<option value="">-- First select a university --</option>';
            if (courseDetailsCard) courseDetailsCard.style.display = 'none';
            return;
        }
        
        if (courseSelect) courseSelect.innerHTML = '<option value="">Loading courses...</option>';
        
        fetch(`get_courses.php?university_id=${universityId}`)
            .then(response => response.json())
            .then(data => {
                if (data.success && data.courses && data.courses.length > 0) {
                    let options = '<option value="">-- Select a course --</option>';
                    data.courses.forEach(course => {
                        options += `<option value="${course.course_name}" 
                                        data-code="${course.course_code}"
                                        data-duration="${course.duration_years}"
                                        data-qualification="${course.qualification}"
                                        data-requirements="${(course.requirements || 'Standard entry requirements apply').replace(/"/g, '&quot;')}"
                                        data-fee="${course.tuition_fee || 'Contact university'}"
                                        data-intake="${course.intake_months || 'January, August'}">
                                        ${course.course_name} (${course.course_code}) - ${course.qualification}
                                   </option>`;
                    });
                    if (courseSelect) courseSelect.innerHTML = options;
                    if (courseDetailsCard) courseDetailsCard.style.display = 'none';
                } else {
                    if (courseSelect) courseSelect.innerHTML = '<option value="">No courses available for this university</option>';
                    if (courseDetailsCard) courseDetailsCard.style.display = 'none';
                }
            })
            .catch(error => {
                console.error('Error loading courses:', error);
                if (courseSelect) courseSelect.innerHTML = '<option value="">Error loading courses</option>';
            });
    }
    
    function updateCourseDetailsQuick() {
        const courseSelect = document.getElementById('course_name_quick');
        const selectedOption = courseSelect ? courseSelect.options[courseSelect.selectedIndex] : null;
        const courseDetailsCard = document.getElementById('courseDetailsCardQuick');
        const courseDetails = document.getElementById('courseDetailsQuick');
        const courseCodeInput = document.getElementById('course_code_quick');
        
        if (!courseSelect || !courseSelect.value || !selectedOption || selectedOption.value === '') {
            if (courseDetailsCard) courseDetailsCard.style.display = 'none';
            return;
        }
        
        const courseCode = selectedOption.getAttribute('data-code') || '';
        const duration = selectedOption.getAttribute('data-duration') || 'N/A';
        const qualification = selectedOption.getAttribute('data-qualification') || 'N/A';
        const requirements = selectedOption.getAttribute('data-requirements') || 'Standard entry requirements apply';
        const fee = selectedOption.getAttribute('data-fee') || 'Contact university';
        const intake = selectedOption.getAttribute('data-intake') || 'January, August';
        
        if (courseCodeInput) courseCodeInput.value = courseCode;
        
        if (courseDetails) {
            courseDetails.innerHTML = `
                <div class="detail-row">
                    <div class="detail-label">Course Code:</div>
                    <div class="detail-value"><strong>${courseCode}</strong></div>
                </div>
                <div class="detail-row">
                    <div class="detail-label">Qualification:</div>
                    <div class="detail-value">${qualification}</div>
                </div>
                <div class="detail-row">
                    <div class="detail-label">Duration:</div>
                    <div class="detail-value">${duration} years</div>
                </div>
                <div class="detail-row">
                    <div class="detail-label">Tuition Fee:</div>
                    <div class="detail-value"><strong style="color: #28a745;">ZMW ${fee}</strong> per year</div>
                </div>
                <div class="detail-row">
                    <div class="detail-label">Intake Months:</div>
                    <div class="detail-value">${intake}</div>
                </div>
                <div class="detail-row">
                    <div class="detail-label">Entry Requirements:</div>
                    <div class="detail-value requirement-box">${requirements}</div>
                </div>
            `;
        }
        
        if (courseDetailsCard) courseDetailsCard.style.display = 'block';
    }
    
    // Subjects management
    function addSubject() {
        const selectSubject = document.getElementById('subject-selector');
        const customSubject = document.getElementById('custom-subject');
        let subjectName = '';
        
        if(customSubject.value.trim()) {
            subjectName = customSubject.value.trim();
            customSubject.value = '';
        } else if(selectSubject.value) {
            subjectName = selectSubject.value;
            selectSubject.value = '';
        } else {
            alert('Please select a subject or enter a subject name.');
            return;
        }
        
        if(selectedSubjects.includes(subjectName)) {
            alert(`"${subjectName}" has already been added.`);
            return;
        }
        
        if(selectedSubjects.length >= 7) {
            alert('You can only add up to 7 subjects.');
            return;
        }
        
        selectedSubjects.push(subjectName);
        subjectMarks[subjectName] = '';
        renderSubjects();
    }
    
    function renderSubjects() {
        const container = document.getElementById('selected-subjects');
        const marksContainer = document.getElementById('subject-marks');
        
        if (selectedSubjects.length === 0) {
            container.innerHTML = '<p style="color:#999;">No subjects added yet. Select or type a subject and click Add.</p>';
            marksContainer.innerHTML = '<p style="color:#999;">Add subjects first to enter marks.</p>';
        } else {
            container.innerHTML = selectedSubjects.map(subject => 
                `<span class="subject-tag">
                     ${subject}
                    <button type="button" class="remove-subject" onclick="removeSubject('${subject.replace(/'/g, "\\'")}')">&times;</button>
                </span>`
            ).join('');
            
            marksContainer.innerHTML = selectedSubjects.map(subject =>
                `<div class="mark-input-group">
                    <label> ${subject}:</label>
                    <input type="number" min="0" max="100" step="0.01" placeholder="Marks (0-100)" 
                           value="${subjectMarks[subject] || ''}" 
                           onchange="updateMarks('${subject.replace(/'/g, "\\'")}', this.value)">
                    <span>%</span>
                </div>`
            ).join('');
        }
        
        updateHiddenFields();
    }
    
    function updateMarks(subject, value) {
        subjectMarks[subject] = value;
        updateHiddenFields();
    }
    
    function removeSubject(subject) {
        selectedSubjects = selectedSubjects.filter(s => s !== subject);
        delete subjectMarks[subject];
        renderSubjects();
    }
    
    function updateHiddenFields() {
        document.getElementById('subjects_selected').value = JSON.stringify(selectedSubjects);
        document.getElementById('subject_marks').value = JSON.stringify(subjectMarks);
    }
    
    document.getElementById('custom-subject')?.addEventListener('keypress', function(e) {
        if(e.key === 'Enter') {
            e.preventDefault();
            addSubject();
        }
    });
    
    updateSteps();
    renderSubjects();
    
    // Initialize course change functions if on course change mode
    if (document.getElementById('university_course')) {
        document.getElementById('university_course').addEventListener('change', loadCoursesCourse);
        document.getElementById('course_name_course').addEventListener('change', updateCourseDetailsCourse);
    }
    
    // Initialize quick apply functions if on quick apply mode
    if (document.getElementById('university_quick')) {
        document.getElementById('university_quick').addEventListener('change', loadCoursesQuick);
        document.getElementById('course_name_quick').addEventListener('change', updateCourseDetailsQuick);
    }
</script>

<?php include 'includes_footer.php'; ?>