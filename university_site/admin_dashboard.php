<?php
require_once 'config_database.php';
require_once 'includes_auth.php';

requireAdmin();

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'regular') {
    $app_id = intval($_POST['app_id']);
    $status = $_POST['status'];
    $remarks = isset($_POST['remarks']) ? $conn->real_escape_string($_POST['remarks']) : '';
    
    if ($status == 'approved' || $status == 'rejected') {
        $student_number = null;
        $university_email = null;
        
        if ($status == 'approved') {
            $app_query = $conn->query("SELECT * FROM applications WHERE id = $app_id");
            $app_data = $app_query->fetch_assoc();
            
            $year = date('Y');
            $random_num = rand(100000, 999999);
            $student_number = $year . $random_num;
            
            $university = strtolower($app_data['selected_university']);
            $student_name = strtolower(str_replace(' ', '.', $app_data['fullname']));
            
            $email_domains = [
                'zambia catholic university' => 'zcas.edu.zm',
                'university of zambia' => 'unza.zm',
                'university of lusaka' => 'unilus.ac.zm',
                'mulungushi university' => 'mu.ac.zm',
                'eden university' => 'edenuniversity.edu.zm'
            ];
            
            $domain = $email_domains[$university] ?? 'university.edu';
            $university_email = $student_name . '.' . $student_number . '@' . $domain;
            
            $update = $conn->prepare("UPDATE applications SET status = ?, admin_remarks = ?, student_number = ?, university_email = ? WHERE id = ?");
            $update->bind_param("ssssi", $status, $remarks, $student_number, $university_email, $app_id);
        } else {
            $update = $conn->prepare("UPDATE applications SET status = ?, admin_remarks = ? WHERE id = ?");
            $update->bind_param("ssi", $status, $remarks, $app_id);
        }
        
        if ($update->execute()) {
            header("Location: admin_dashboard.php?msg=updated");
            exit();
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'conditional') {
    $app_id = intval($_POST['app_id']);
    $status = 'approved';
    $remarks = isset($_POST['remarks']) ? $conn->real_escape_string($_POST['remarks']) : '';
    $subjects_below_60 = isset($_POST['subjects_below_60']) ? $conn->real_escape_string($_POST['subjects_below_60']) : '';
    $improvement_plan = isset($_POST['improvement_plan']) ? $conn->real_escape_string($_POST['improvement_plan']) : '';
    
    $app_query = $conn->query("SELECT * FROM applications WHERE id = $app_id");
    $app_data = $app_query->fetch_assoc();
    
    $year = date('Y');
    $random_num = rand(100000, 999999);
    $student_number = $year . $random_num;
    
    $university = strtolower($app_data['selected_university']);
    $student_name = strtolower(str_replace(' ', '.', $app_data['fullname']));
    
    $email_domains = [
        'zambia catholic university' => 'zcas.edu.zm',
        'university of zambia' => 'unza.zm',
        'university of lusaka' => 'unilus.ac.zm',
        'mulungushi university' => 'mu.ac.zm',
        'eden university' => 'edenuniversity.edu.zm'
    ];
    
    $domain = $email_domains[$university] ?? 'university.edu';
    $university_email = $student_name . '.' . $student_number . '@' . $domain;
    
    $update = $conn->prepare("UPDATE applications SET status = ?, admin_remarks = ?, student_number = ?, university_email = ?, subjects_below_60 = ?, improvement_plan = ?, conditional_approval = 1 WHERE id = ?");
    $update->bind_param("ssssssi", $status, $remarks, $student_number, $university_email, $subjects_below_60, $improvement_plan, $app_id);
    
    if ($update->execute()) {
        header("Location: admin_dashboard.php?msg=conditional_approved");
        exit();
    }
}

$applications = $conn->query("
    SELECT a.*, 
           u.fullname as user_fullname, 
           u.email as user_email,
           c.course_code,
           c.course_name,
           c.qualification as course_qualification,
           c.duration_years,
           c.description as course_description,
           uc.requirements as course_requirements,
           uc.tuition_fee,
           uc.intake_months
    FROM applications a 
    JOIN users u ON a.student_id = u.id
    LEFT JOIN courses c ON c.course_name LIKE CONCAT('%', a.course_interest, '%')
    LEFT JOIN university_courses uc ON uc.course_id = c.id
    ORDER BY a.submitted_at DESC
");

$total = $conn->query("SELECT COUNT(*) as count FROM applications")->fetch_assoc()['count'];
$pending = $conn->query("SELECT COUNT(*) as count FROM applications WHERE status='pending'")->fetch_assoc()['count'];
$approved = $conn->query("SELECT COUNT(*) as count FROM applications WHERE status='approved'")->fetch_assoc()['count'];
$rejected = $conn->query("SELECT COUNT(*) as count FROM applications WHERE status='rejected'")->fetch_assoc()['count'];

$total_students = $conn->query("SELECT COUNT(*) as count FROM users WHERE role='student'")->fetch_assoc()['count'];
$total_universities = $conn->query("SELECT COUNT(*) as count FROM universities")->fetch_assoc()['count'];

include 'includes_header.php';
?>

<style>
    .stats-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
        gap: 20px;
        margin-bottom: 30px;
    }
    .stat-card {
        background: white;
        padding: 20px;
        border-radius: 15px;
        text-align: center;
        box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        transition: transform 0.3s;
    }
    .stat-card:hover {
        transform: translateY(-3px);
    }
    .stat-number {
        font-size: 1.8rem;
        font-weight: bold;
    }
    .stat-label {
        color: #666;
        margin-top: 5px;
        font-size: 13px;
    }
    .filter-bar {
        margin-bottom: 20px;
        display: flex;
        gap: 10px;
        flex-wrap: wrap;
        align-items: center;
        background: white;
        padding: 15px;
        border-radius: 10px;
    }
    .filter-btn {
        padding: 8px 20px;
        border: none;
        border-radius: 25px;
        cursor: pointer;
        background: #e9ecef;
        transition: all 0.3s;
    }
    .filter-btn.active {
        background: #007bff;
        color: white;
    }
    .search-box {
        padding: 8px 15px;
        border: 1px solid #ddd;
        border-radius: 25px;
        width: 250px;
        margin-left: auto;
    }
    .applications-table {
        width: 100%;
        border-collapse: collapse;
        background: white;
        border-radius: 15px;
        overflow: hidden;
        box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    }
    .applications-table th {
        background: #f8f9fa;
        padding: 12px;
        text-align: left;
        font-weight: bold;
        color: #333;
        font-size: 12px;
        position: sticky;
        top: 0;
    }
    .applications-table td {
        padding: 12px;
        border-bottom: 1px solid #eee;
        vertical-align: top;
        font-size: 13px;
    }
    .applications-table tr:hover {
        background: #f8f9fa;
    }
    .status-badge {
        display: inline-block;
        padding: 3px 10px;
        border-radius: 20px;
        font-size: 11px;
        font-weight: bold;
    }
    .status-pending { background: #ffc107; color: #333; }
    .status-approved { background: #28a745; color: white; }
    .status-rejected { background: #dc3545; color: white; }
    .status-conditional { background: #17a2b8; color: white; }
    .admin-btn {
        padding: 4px 12px;
        border: none;
        border-radius: 5px;
        cursor: pointer;
        margin: 2px;
        color: white;
        font-size: 11px;
    }
    .btn-approve { background: #28a745; }
    .btn-conditional { background: #17a2b8; }
    .btn-reject { background: #dc3545; }
    .btn-view-marks {
        background: #6c757d;
        color: white;
        padding: 4px 10px;
        border: none;
        border-radius: 5px;
        cursor: pointer;
        font-size: 11px;
    }
    .course-code {
        font-family: monospace;
        font-size: 11px;
        background: #e8f0fe;
        color: #004085;
        padding: 2px 6px;
        border-radius: 5px;
        display: inline-block;
    }
    .success-msg {
        background: #d4edda;
        color: #155724;
        padding: 15px;
        border-radius: 10px;
        margin-bottom: 20px;
    }
    .conditional-msg {
        background: #cfe2ff;
        color: #004085;
        padding: 15px;
        border-radius: 10px;
        margin-bottom: 20px;
    }
    .badge {
        display: inline-block;
        padding: 2px 8px;
        border-radius: 4px;
        font-size: 10px;
        font-weight: bold;
    }
    .badge-meets { background: #d4edda; color: #155724; }
    .badge-below { background: #f8d7da; color: #721c24; }
    .conditional-box {
        background: #fff3cd;
        padding: 8px;
        border-radius: 5px;
        margin-top: 5px;
        font-size: 10px;
    }
    
    .modal {
        display: none;
        position: fixed;
        z-index: 1000;
        left: 0;
        top: 0;
        width: 100%;
        height: 100%;
        background-color: rgba(0,0,0,0.5);
    }
    .modal-content {
        background-color: white;
        margin: 5% auto;
        padding: 0;
        width: 90%;
        max-width: 500px;
        border-radius: 15px;
    }
    .modal-header {
        background: linear-gradient(135deg, #667eea, #764ba2);
        color: white;
        padding: 15px 20px;
        border-radius: 15px 15px 0 0;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }
    .close {
        color: white;
        font-size: 28px;
        cursor: pointer;
    }
    .modal-body {
        padding: 20px;
        max-height: 400px;
        overflow-y: auto;
    }
    .marks-table {
        width: 100%;
        border-collapse: collapse;
    }
    .marks-table th, .marks-table td {
        padding: 8px;
        text-align: left;
        border-bottom: 1px solid #eee;
    }
    .avg-score {
        margin-top: 15px;
        padding: 10px;
        border-radius: 8px;
        text-align: center;
        font-weight: bold;
    }
    .avg-high { background: #d4edda; color: #155724; }
    .avg-low { background: #f8d7da; color: #721c24; }
    
    @media (max-width: 1200px) {
        .applications-table { font-size: 11px; }
        .applications-table th, .applications-table td { padding: 8px; }
    }
</style>

<div class="card">
    <h2> Admin Dashboard - All Applications</h2>
    
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-number" style="color: #007bff;"><?php echo $total; ?></div>
            <div class="stat-label">Total Applications</div>
        </div>
        <div class="stat-card">
            <div class="stat-number" style="color: #ffc107;"><?php echo $pending; ?></div>
            <div class="stat-label">Pending Review</div>
        </div>
        <div class="stat-card">
            <div class="stat-number" style="color: #28a745;"><?php echo $approved; ?></div>
            <div class="stat-label">Approved</div>
        </div>
        <div class="stat-card">
            <div class="stat-number" style="color: #dc3545;"><?php echo $rejected; ?></div>
            <div class="stat-label">Rejected</div>
        </div>
        <div class="stat-card">
            <div class="stat-number" style="color: #6c757d;"><?php echo $total_students; ?></div>
            <div class="stat-label">Total Students</div>
        </div>
        <div class="stat-card">
            <div class="stat-number" style="color: #6c757d;"><?php echo $total_universities; ?></div>
            <div class="stat-label">Partner Universities</div>
        </div>
    </div>
    
    <?php if (isset($_GET['msg']) && $_GET['msg'] == 'updated'): ?>
        <div class="success-msg"> Application status updated successfully!</div>
    <?php endif; ?>
    
    <?php if (isset($_GET['msg']) && $_GET['msg'] == 'conditional_approved'): ?>
        <div class="conditional-msg"> Conditional approval submitted! Student has been notified of required improvements.</div>
    <?php endif; ?>
    
    <div class="filter-bar">
        <button class="filter-btn active" onclick="filterTable('all')"> All</button>
        <button class="filter-btn" onclick="filterTable('pending')"> Pending (<?php echo $pending; ?>)</button>
        <button class="filter-btn" onclick="filterTable('approved')"> Approved (<?php echo $approved; ?>)</button>
        <button class="filter-btn" onclick="filterTable('rejected')"> Rejected (<?php echo $rejected; ?>)</button>
        <input type="text" class="search-box" placeholder="🔍 Search by name, email, or NRC..." onkeyup="searchTable()">
    </div>
    
    <?php if ($applications->num_rows == 0): ?>
        <div style="text-align: center; padding: 60px; background: white; border-radius: 15px;">
            <div style="font-size: 48px;">📭</div>
            <h3>No Applications Yet</h3>
            <p>No students have submitted applications yet.</p>
        </div>
    <?php else: ?>
        <div style="overflow-x: auto;">
            <table class="applications-table" id="applications-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Student Info</th>
                        <th>Course Details</th>
                        <th>University</th>
                        <th>Marks</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($app = $applications->fetch_assoc()): 
                        $subjects = json_decode($app['subjects_selected'], true);
                        $marks = json_decode($app['subject_marks'], true);
                        
                        $avg_mark = 0;
                        $valid_marks = 0;
                        $low_subjects = [];
                        
                        if(is_array($marks) && count($marks) > 0) {
                            foreach($marks as $subject => $mark) {
                                if(is_numeric($mark) && $mark > 0) {
                                    $avg_mark += floatval($mark);
                                    $valid_marks++;
                                    if(floatval($mark) < 60) {
                                        $low_subjects[] = $subject . " (" . $mark . "%)";
                                    }
                                }
                            }
                            if($valid_marks > 0) {
                                $avg_mark = round($avg_mark / $valid_marks, 2);
                            }
                        }
                        $meetsRequirement = ($avg_mark >= 60);
                        $hasLowSubjects = !empty($low_subjects);
                    ?>
                        <tr data-status="<?php echo $app['status']; ?>">
                            <td><strong>#<?php echo $app['id']; ?></strong></td>
                            <td>
                                <strong><?php echo htmlspecialchars($app['fullname'] ?: $app['user_fullname']); ?></strong><br>
                                <small> <?php echo htmlspecialchars($app['email'] ?: $app['user_email']); ?></small><br>
                                <small> <?php echo htmlspecialchars($app['nrc_passport']); ?></small><br>
                                <small> <?php echo htmlspecialchars($app['phone']); ?></small>
                            </td>
                            <td>
                                <strong><?php echo htmlspecialchars($app['course_interest']); ?></strong><br>
                                <?php if($app['course_code']): ?>
                                    <span class="course-code"><?php echo $app['course_code']; ?></span><br>
                                <?php endif; ?>
                                <small> <?php echo htmlspecialchars($app['qualification'] ?? $app['course_qualification']); ?></small><br>
                                <small> <?php echo $app['duration_years'] ?? 'N/A'; ?> years</small>
                            </td>
                            <td><?php echo htmlspecialchars($app['selected_university']); ?></td>
                            <td>
                                <button class="btn-view-marks" onclick="showMarks(<?php echo $app['id']; ?>, '<?php echo addslashes(htmlspecialchars($app['fullname'] ?: $app['user_fullname'])); ?>')">
                                     View Marks
                                </button>
                                <div style="margin-top: 5px;">
                                    <strong>Avg: <?php echo $avg_mark; ?>%</strong><br>
                                    <span class="badge <?php echo $meetsRequirement ? 'badge-meets' : 'badge-below'; ?>">
                                        <?php echo $meetsRequirement ? ' Meets 60%' : ' Below 60%'; ?>
                                    </span>
                                    <?php if($hasLowSubjects && !$meetsRequirement): ?>
                                        <div class="conditional-box">
                                            <strong> Subjects below 60%:</strong><br>
                                            <?php echo implode(', ', array_slice($low_subjects, 0, 3)); ?>
                                            <?php if(count($low_subjects) > 3) echo '...'; ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                <div style="display: none;" id="marks-data-<?php echo $app['id']; ?>">
                                    <?php 
                                    if($subjects && $marks) {
                                        foreach($subjects as $subject) {
                                            $mark = isset($marks[$subject]) ? $marks[$subject] : 'N/A';
                                            echo $subject . '|' . $mark . ';';
                                        }
                                    }
                                    ?>
                                </div>
                            </td>
                            <td>
                                <?php if($app['conditional_approval'] == 1): ?>
                                    <span class="status-badge status-conditional">CONDITIONAL</span>
                                <?php else: ?>
                                    <span class="status-badge status-<?php echo $app['status']; ?>">
                                        <?php echo strtoupper($app['status']); ?>
                                    </span>
                                <?php endif; ?>
                                <?php if($app['student_number']): ?>
                                    <div style="margin-top: 5px;">
                                        <small> <?php echo $app['student_number']; ?></small>
                                    </div>
                                <?php endif; ?>
                                <?php if($app['conditional_approval'] == 1 && $app['subjects_below_60']): ?>
                                    <div class="conditional-box" style="margin-top: 5px;">
                                        <strong> Subjects to improve:</strong><br>
                                        <?php echo htmlspecialchars($app['subjects_below_60']); ?>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($app['status'] == 'pending'): ?>
                                    <?php if ($hasLowSubjects && !$meetsRequirement): ?>
                                        
                                        <div style="margin-bottom: 8px; padding: 8px; background: #fff3cd; border-radius: 5px;">
                                            <div style="font-size: 11px; color: #856404; font-weight: bold; margin-bottom: 8px;">
                                                 Conditional Approval Required
                                            </div>
                                            <form method="POST" style="width: 100%;">
                                                <input type="hidden" name="app_id" value="<?php echo $app['id']; ?>">
                                                <textarea name="remarks" placeholder="Conditional acceptance remarks" style="width:100%;padding:4px; margin-bottom:5px; font-size:10px;" rows="2" required></textarea>
                                                <input type="text" name="subjects_below_60" placeholder="Subjects to improve (comma separated)" style="width:100%;padding:4px; margin-bottom:5px; font-size:10px;" value="<?php echo htmlspecialchars(implode(', ', $low_subjects)); ?>" required>
                                                <textarea name="improvement_plan" placeholder="Required improvement plan / recommendations" style="width:100%;padding:4px; margin-bottom:5px; font-size:10px;" rows="2" required></textarea>
                                                <button type="submit" name="action" value="conditional" class="admin-btn btn-conditional" style="width:100%;">🔄 Conditional Approve</button>
                                            </form>
                                        </div>
                                        
                                        <form method="POST" style="display: inline-block; width: 48%;">
                                            <input type="hidden" name="app_id" value="<?php echo $app['id']; ?>">
                                            <input type="hidden" name="status" value="rejected">
                                            <textarea name="remarks" placeholder="Reason" style="width:100%;padding:4px; margin-bottom:4px; font-size:10px;"></textarea>
                                            <button type="submit" name="action" value="regular" class="admin-btn btn-reject" style="width:100%;">✗ Reject</button>
                                        </form>
                                    <?php else: ?>
                                        
                                        <form method="POST" style="display: inline-block; width: 48%;">
                                            <input type="hidden" name="app_id" value="<?php echo $app['id']; ?>">
                                            <input type="hidden" name="status" value="approved">
                                            <textarea name="remarks" placeholder="Conditions" style="width:100%;padding:4px; margin-bottom:4px; font-size:10px;"></textarea>
                                            <button type="submit" name="action" value="regular" class="admin-btn btn-approve" style="width:100%;">✓ Approve</button>
                                        </form>
                                        
                                        <form method="POST" style="display: inline-block; width: 48%;">
                                            <input type="hidden" name="app_id" value="<?php echo $app['id']; ?>">
                                            <input type="hidden" name="status" value="rejected">
                                            <textarea name="remarks" placeholder="Reason" style="width:100%;padding:4px; margin-bottom:4px; font-size:10px;"></textarea>
                                            <button type="submit" name="action" value="regular" class="admin-btn btn-reject" style="width:100%;">✗ Reject</button>
                                        </form>
                                    <?php endif; ?>
                                <?php elseif ($app['status'] == 'approved'): ?>
                                    <div style="font-size:11px;">
                                         Approved on <?php echo date('M j, Y', strtotime($app['submitted_at'])); ?>
                                    </div>
                                    <?php if($app['conditional_approval'] == 1): ?>
                                        <div class="conditional-box" style="margin-top: 5px;">
                                            <strong> Conditional Acceptance</strong><br>
                                            <strong>Subjects:</strong> <?php echo htmlspecialchars($app['subjects_below_60']); ?><br>
                                            <strong>Plan:</strong> <?php echo htmlspecialchars($app['improvement_plan']); ?>
                                        </div>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <div style="font-size:11px;"> Rejected on <?php echo date('M j, Y', strtotime($app['submitted_at'])); ?></div>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
        <div style="margin-top: 15px; text-align: right; font-size: 12px; color: #666;">
            Showing <?php echo $applications->num_rows; ?> of <?php echo $total; ?> total applications
        </div>
    <?php endif; ?>
</div>

<!-- Marks Modal -->
<div id="marksModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3> Student Academic Record</h3>
            <span class="close" onclick="closeModal()">&times;</span>
        </div>
        <div class="modal-body" id="modalBody"></div>
    </div>
</div>

<script>
function filterTable(status) {
    const rows = document.querySelectorAll('#applications-table tbody tr');
    const buttons = document.querySelectorAll('.filter-btn');
    
    buttons.forEach(btn => btn.classList.remove('active'));
    event.target.classList.add('active');
    
    rows.forEach(row => {
        if (status === 'all' || row.dataset.status === status) {
            row.style.display = '';
        } else {
            row.style.display = 'none';
        }
    });
}

function searchTable() {
    const input = document.querySelector('.search-box');
    const filter = input.value.toLowerCase();
    const rows = document.querySelectorAll('#applications-table tbody tr');
    
    rows.forEach(row => {
        const text = row.textContent.toLowerCase();
        if (text.includes(filter)) {
            row.style.display = '';
        } else {
            row.style.display = 'none';
        }
    });
}

function showMarks(applicationId, studentName) {
    const marksData = document.getElementById(`marks-data-${applicationId}`);
    if (!marksData) return;
    
    const marksText = marksData.innerText;
    const marksArray = marksText.split(';').filter(item => item.length > 0);
    
    let subjectsHtml = '';
    let totalMarks = 0;
    let validMarks = 0;
    let lowSubjectsList = [];
    
    for(let i = 0; i < marksArray.length; i++) {
        const parts = marksArray[i].split('|');
        if(parts.length >= 2) {
            const subject = parts[0];
            const mark = parts[1];
            const markNum = parseFloat(mark);
            subjectsHtml += `
                <tr>
                    <td>${subject}</td>
                    <td><strong>${mark}%</strong></td>
                    <td>${!isNaN(markNum) && markNum >= 60 ? ' Pass' : markNum < 60 && !isNaN(markNum) ? ' Fail' : 'N/A'}</td>
                </tr>
            `;
            if(!isNaN(markNum)) {
                totalMarks += markNum;
                validMarks++;
                if(markNum < 60) {
                    lowSubjectsList.push(subject + " (" + markNum + "%)");
                }
            }
        }
    }
    
    const average = validMarks > 0 ? (totalMarks / validMarks).toFixed(2) : 0;
    const meetsRequirement = average >= 60;
    
    let conditionalHtml = '';
    if(!meetsRequirement && lowSubjectsList.length > 0) {
        conditionalHtml = `
            <div style="margin-top: 15px; padding: 10px; background: #fff3cd; border-radius: 8px; border-left: 4px solid #ffc107;">
                <strong> Conditional Approval Recommended</strong><br>
                <small>Subjects below 60%: ${lowSubjectsList.join(', ')}</small><br>
                <small>Student needs improvement in these subjects before full admission.</small>
            </div>
        `;
    }
    
    document.getElementById('modalBody').innerHTML = `
        <h4 style="margin-bottom: 15px;">Student: ${studentName}</h4>
        <table class="marks-table">
            <thead><tr><th>Subject</th><th>Marks</th><th>Status</th></tr></thead>
            <tbody>${subjectsHtml}</tbody>
        </table>
        <div class="avg-score ${meetsRequirement ? 'avg-high' : 'avg-low'}">
             Overall Average: ${average}%<br>
            ${meetsRequirement ? ' Meets minimum requirement (60%)' : ' Does NOT meet minimum requirement (60%)'}
        </div>
        ${conditionalHtml}
    `;
    
    document.getElementById('marksModal').style.display = 'block';
}

function closeModal() {
    document.getElementById('marksModal').style.display = 'none';
}

window.onclick = function(event) {
    const modal = document.getElementById('marksModal');
    if (event.target == modal) modal.style.display = 'none';
}
</script>

<?php include 'includes_footer.php'; ?>