<?php
require_once 'config_database.php';
require_once 'includes_auth.php';

requireStudent();

$student_id = $_SESSION['user_id'];

$feedback_success = '';
$feedback_error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['submit_feedback'])) {
    $rating = intval($_POST['rating']);
    $comment = $conn->real_escape_string($_POST['comment']);
  
    if ($rating < 1 || $rating > 5) {
        $feedback_error = "Please select a rating!";
    } else {
        $insert = $conn->prepare("INSERT INTO feedback (student_id, rating, comment) VALUES (?, ?, ?)");
        $insert->bind_param("iis", $student_id, $rating, $comment);
        
        if ($insert->execute()) {
            $feedback_success = "Thank you for your feedback!";
        } else {
            $feedback_error = "Error submitting feedback. Please try again.";
        }
    }
}

$feedback_check = $conn->query("SELECT id FROM feedback WHERE student_id = $student_id");
$has_feedback = $feedback_check->num_rows > 0;

$applications = $conn->query("
    SELECT a.* 
    FROM applications a 
    WHERE a.student_id = $student_id
    ORDER BY a.submitted_at DESC
");

$total_apps = $applications->num_rows;
$pending_count = 0;
$approved_count = 0;
$rejected_count = 0;

if ($total_apps > 0) {
    $applications->data_seek(0);
    while($app = $applications->fetch_assoc()) {
        if($app['status'] == 'pending') $pending_count++;
        if($app['status'] == 'approved') $approved_count++;
        if($app['status'] == 'rejected') $rejected_count++;
    }
    $applications->data_seek(0);
}

include 'includes_header.php';
?>

<style>
    .dashboard-title {
        font-size: 28px;
        color: #1a3c5e;
        margin-bottom: 25px;
        border-bottom: 3px solid #ffd700;
        padding-bottom: 10px;
        display: inline-block;
    }
    
    .stats-row {
        display: flex;
        flex-wrap: wrap;
        gap: 20px;
        margin-bottom: 30px;
    }
    
    .stat-box {
        flex: 1;
        min-width: 150px;
        background: #f8f9fa;
        padding: 20px;
        border-radius: 12px;
        text-align: center;
        border: 1px solid #e0e0e0;
    }
    
    .stat-number {
        font-size: 32px;
        font-weight: bold;
    }
    
    .stat-label {
        color: #666;
        font-size: 13px;
        margin-top: 5px;
    }
    
    .stat-total .stat-number { color: #1a3c5e; }
    .stat-pending .stat-number { color: #ffc107; }
    .stat-approved .stat-number { color: #28a745; }
    .stat-rejected .stat-number { color: #dc3545; }
    
    .app-card {
        background: white;
        border: 1px solid #e0e0e0;
        border-radius: 12px;
        margin-bottom: 25px;
        overflow: hidden;
    }
    
    .app-header {
        background: linear-gradient(135deg, #1a3c5e, #2c5a7a);
        color: white;
        padding: 15px 20px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 10px;
    }
    
    .app-header h3 {
        margin: 0;
        font-size: 18px;
    }
    
    .status-badge {
        display: inline-block;
        padding: 4px 12px;
        border-radius: 20px;
        font-size: 12px;
        font-weight: bold;
    }
    .status-pending { background: #ffc107; color: #333; }
    .status-approved { background: #28a745; color: white; }
    .status-rejected { background: #dc3545; color: white; }
    
    .app-body {
        padding: 20px;
    }
    
    .info-box {
        background: #f8f9fa;
        border-radius: 10px;
        padding: 15px;
        margin-bottom: 20px;
    }
    
    .info-box h4 {
        color: #1a3c5e;
        margin-bottom: 12px;
        font-size: 16px;
        border-left: 3px solid #ffd700;
        padding-left: 10px;
    }
    
    .info-row {
        display: flex;
        padding: 8px 0;
        border-bottom: 1px solid #e0e0e0;
    }
    
    .info-row:last-child {
        border-bottom: none;
    }
    
    .info-label {
        width: 130px;
        font-weight: bold;
        color: #555;
        font-size: 13px;
    }
    
    .info-value {
        flex: 1;
        color: #333;
        font-size: 13px;
    }
    
    .subjects-list {
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
    }
    
    .subject-item {
        width: calc(50% - 5px);
        background: white;
        padding: 8px 12px;
        border-radius: 6px;
        display: flex;
        justify-content: space-between;
        border: 1px solid #e0e0e0;
    }
    
    .subject-name {
        font-weight: bold;
        color: #1a3c5e;
    }
    
    .subject-mark {
        color: #28a745;
        font-weight: bold;
    }
    
    .average-score {
        margin-top: 12px;
        padding: 10px;
        background: #e8f0fe;
        border-radius: 8px;
        text-align: center;
    }
    
    .msg-box {
        padding: 15px;
        border-radius: 10px;
        margin-top: 15px;
        text-align: center;
    }
    
    .msg-approved {
        background: #d4edda;
        border-left: 4px solid #28a745;
    }
    
    .msg-rejected {
        background: #f8d7da;
        border-left: 4px solid #dc3545;
    }
    
    .msg-pending {
        background: #fff3cd;
        border-left: 4px solid #ffc107;
    }
    
    .letter-btn {
        background: #1a3c5e;
        color: white;
        padding: 10px 20px;
        border: none;
        border-radius: 6px;
        cursor: pointer;
        font-size: 14px;
        font-weight: bold;
        margin-top: 10px;
        transition: all 0.3s;
    }
    
    .letter-btn:hover {
        background: #ffd700;
        color: #1a3c5e;
    }
    
    .btn-success {
        background: #28a745;
    }
    
    .empty-state {
        text-align: center;
        padding: 50px;
        background: #f8f9fa;
        border-radius: 12px;
        border: 1px dashed #dee2e6;
    }
    
    .apply-btn {
        background: #1a3c5e;
        color: white;
        padding: 12px 30px;
        border: none;
        border-radius: 6px;
        cursor: pointer;
        font-size: 16px;
        margin-top: 15px;
    }
    
    .loader {
        display: inline-block;
        width: 25px;
        height: 25px;
        border: 3px solid #f3f3f3;
        border-top: 3px solid #1a3c5e;
        border-radius: 50%;
        animation: spin 1s linear infinite;
        margin-top: 10px;
    }
    
    @keyframes spin {
        0% { transform: rotate(0deg); }
        100% { transform: rotate(360deg); }
    }
    
    .feedback-btn-container {
        display: flex;
        justify-content: flex-end;
        margin-bottom: 20px;
    }
    
    .feedback-btn {
        background: #17a2b8;
        color: white;
        padding: 10px 25px;
        border: none;
        border-radius: 8px;
        cursor: pointer;
        font-size: 14px;
        font-weight: bold;
        transition: all 0.3s;
        display: inline-flex;
        align-items: center;
        gap: 8px;
    }
    
    .feedback-btn:hover {
        background: #138496;
        transform: translateY(-2px);
        box-shadow: 0 3px 10px rgba(0,0,0,0.2);
    }
    
    @media (max-width: 700px) {
        .stats-row {
            flex-direction: column;
        }
        .subject-item {
            width: 100%;
        }
        .info-row {
            flex-direction: column;
        }
        .info-label {
            width: 100%;
            margin-bottom: 5px;
        }
        .app-header {
            flex-direction: column;
            text-align: center;
        }
        .dashboard-title {
            font-size: 22px;
        }
        .feedback-btn-container {
            justify-content: center;
            margin-top: 15px;
        }
    }
</style>

<div class="main-content">
    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; margin-bottom: 20px;">
        <h2 class="dashboard-title" style="margin-bottom: 0;"> My Applications</h2>
        <button class="feedback-btn" onclick="window.location.href='student_feedback.php'">
             Give Feedback
        </button>
    </div>
    
    <div class="stats-row">
        <div class="stat-box stat-total">
            <div class="stat-number"><?php echo $total_apps; ?></div>
            <div class="stat-label">Total Applications</div>
        </div>
        <div class="stat-box stat-pending">
            <div class="stat-number"><?php echo $pending_count; ?></div>
            <div class="stat-label">Pending Review</div>
        </div>
        <div class="stat-box stat-approved">
            <div class="stat-number"><?php echo $approved_count; ?></div>
            <div class="stat-label">Accepted</div>
        </div>
        <div class="stat-box stat-rejected">
            <div class="stat-number"><?php echo $rejected_count; ?></div>
            <div class="stat-label">Not Accepted</div>
        </div>
    </div>
    
    <?php if ($total_apps == 0): ?>
        <div class="empty-state">
            <div class="empty-icon"></div>
            <h3>No Applications Yet</h3>
            <p>You haven't submitted any applications.</p>
            <button class="apply-btn" onclick="window.location.href='student_new_application.php?mode=new'">🎓 Apply Now</button>
        </div>
    <?php else: ?>
        <?php while ($app = $applications->fetch_assoc()): 
            $subjects = json_decode($app['subjects_selected'], true);
            $marks = json_decode($app['subject_marks'], true);
            
            $avg_mark = 0;
            $subject_count = 0;
            if(is_array($marks) && count($marks) > 0) {
                foreach($marks as $mark) {
                    if(is_numeric($mark) && $mark > 0) {
                        $avg_mark += floatval($mark);
                        $subject_count++;
                    }
                }
                if($subject_count > 0) {
                    $avg_mark = round($avg_mark / $subject_count, 2);
                }
            }
        ?>
            <div class="app-card">
                <div class="app-header">
                    <h3> <?php echo htmlspecialchars($app['course_interest']); ?></h3>
                    <span class="status-badge status-<?php echo $app['status']; ?>">
                        <?php echo strtoupper($app['status']); ?>
                    </span>
                </div>
                
                <div class="app-body">
                    <div class="info-box">
                        <h4> Application Information</h4>
                        <div class="info-row">
                            <div class="info-label">Application ID:</div>
                            <div class="info-value">#<?php echo str_pad($app['id'], 6, '0', STR_PAD_LEFT); ?></div>
                        </div>
                        <div class="info-row">
                            <div class="info-label">University:</div>
                            <div class="info-value"><?php echo htmlspecialchars($app['selected_university']); ?></div>
                        </div>
                        <div class="info-row">
                            <div class="info-label">Submission Date:</div>
                            <div class="info-value"><?php echo date('F j, Y', strtotime($app['submitted_at'])); ?></div>
                        </div>
                        <div class="info-row">
                            <div class="info-label">Mode of Study:</div>
                            <div class="info-value"><?php echo htmlspecialchars($app['mode_of_study'] ?? 'Full-time'); ?></div>
                        </div>
                    </div>
                    
                    <?php if($subjects && count($subjects) > 0): ?>
                    <div class="info-box">
                        <h4> Subjects & Marks</h4>
                        <div class="subjects-list">
                            <?php foreach($subjects as $subject):
                                $mark = isset($marks[$subject]) ? $marks[$subject] : 'N/A';
                            ?>
                            <div class="subject-item">
                                <span class="subject-name"><?php echo htmlspecialchars($subject); ?></span>
                                <span class="subject-mark"><?php echo $mark; ?>%</span>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        <?php if($subject_count > 0): ?>
                        <div class="average-score">
                             Average Score: <strong><?php echo $avg_mark; ?>%</strong>
                        </div>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>
                    
                    <?php if($app['student_number']): ?>
                    <div class="info-box">
                        <h4> Admission Details</h4>
                        <div class="info-row">
                            <div class="info-label">Student Number:</div>
                            <div class="info-value"><strong><?php echo $app['student_number']; ?></strong></div>
                        </div>
                        <div class="info-row">
                            <div class="info-label">University Email:</div>
                            <div class="info-value"><?php echo $app['university_email']; ?></div>
                        </div>
                    </div>
                    <?php endif; ?>

                    <?php if($app['conditional_approval'] == 1): ?>
                    <div style="background: #fff3cd; padding: 15px; border-radius: 8px; margin-top: 10px; border-left: 4px solid #ffc107;">
                        <strong> Conditional Acceptance</strong><br>
                        <strong>Subjects to improve:</strong> <?php echo htmlspecialchars($app['subjects_below_60']); ?><br>
                        <strong>Required Improvement Plan:</strong> <?php echo htmlspecialchars($app['improvement_plan']); ?>
                    </div>
                    <?php endif; ?>

                    <?php if ($app['status'] == 'approved'): ?>
                        <div class="msg-box msg-approved">
                            <h3> CONGRATULATIONS! </h3>
                            <p>You have been accepted to <strong><?php echo htmlspecialchars($app['selected_university']); ?></strong>!</p>
                            <button class="letter-btn btn-success" onclick="window.location.href='generate_letter.php?id=<?php echo $app['id']; ?>&type=acceptance'">
                                 View Acceptance Letter
                            </button>
                            <button class="letter-btn" onclick="window.location.href='student_new_application.php?mode=course_change&app_id=<?php echo $app['id']; ?>'" 
                                    style="background: #17a2b8; margin-top: 10px;">
                                 Request Course Change
                            </button>
                            <button class="letter-btn" onclick="window.location.href='student_new_application.php?mode=new'" 
                                    style="background: #28a745; margin-top: 10px;">
                                 New Application (Different Program)
                            </button>
                        </div>
                    <?php elseif ($app['status'] == 'rejected'): ?>
                        <div class="msg-box msg-rejected">
                            <h3> Application Update</h3>
                            <p>Your application was not accepted at this time.</p>
                            <?php if($app['admin_remarks']): ?>
                                <p><strong>Reason:</strong> <?php echo htmlspecialchars($app['admin_remarks']); ?></p>
                            <?php endif; ?>
                            <button class="letter-btn" onclick="window.location.href='generate_letter.php?id=<?php echo $app['id']; ?>&type=rejection'">
                                 View Decision Letter
                            </button>
                            <button class="letter-btn" onclick="window.location.href='student_new_application.php?mode=new'" 
                                    style="background: #28a745; margin-top: 10px;">
                                 Apply Again
                            </button>
                        </div>
                    <?php else: ?>
                        <div class="msg-box msg-pending">
                            <h3> Application Under Review</h3>
                            <p>Your application is currently under review.</p>
                            <div class="loader"></div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        <?php endwhile; ?>
        
        <!-- Feedback Section -->
        <?php if ($approved_count > 0 && !$has_feedback): ?>
        <div class="card" style="margin-top: 30px;">
            <h2 style="color: #1a3c5e; margin-bottom: 20px; border-bottom: 3px solid #ffd700; padding-bottom: 10px;">
                 We Value Your Feedback
            </h2>
            <p style="margin-bottom: 20px; color: #666;">
                Please rate your experience with our university admission service and share your thoughts.
            </p>
            
            <?php if($feedback_success): ?>
                <div class="success-message" style="background: #d4edda; color: #155724; padding: 12px; border-radius: 8px; margin-bottom: 20px;">
                     <?php echo $feedback_success; ?>
                </div>
            <?php endif; ?>
            
            <?php if($feedback_error): ?>
                <div class="error-message" style="background: #f8d7da; color: #721c24; padding: 12px; border-radius: 8px; margin-bottom: 20px;">
                     <?php echo $feedback_error; ?>
                </div>
            <?php endif; ?>
            
            <form method="POST">
                <div class="form-group" style="margin-bottom: 20px;">
                    <label style="display: block; margin-bottom: 8px; font-weight: 600; color: #1a3c5e;">Rating:</label>
                    <div style="display: flex; gap: 10px; flex-wrap: wrap;">
                        <?php for($i = 1; $i <= 5; $i++): ?>
                            <label style="cursor: pointer; text-align: center;">
                                <input type="radio" name="rating" value="<?php echo $i; ?>" required style="display: none;">
                                <div style="width: 55px; height: 55px; background: #f8f9fa; border: 2px solid #1a3c5e; border-radius: 8px; display: flex; flex-direction: column; align-items: center; justify-content: center; transition: all 0.3s;">
                                    <span style="font-weight: bold; color: #1a3c5e;"><?php echo $i; ?></span>
                                    <span style="font-size: 10px; color: #666;">★</span>
                                </div>
                                <div style="font-size: 10px; margin-top: 5px; color: #666;">
                                    <?php echo $i == 1 ? 'Poor' : ($i == 2 ? 'Fair' : ($i == 3 ? 'Good' : ($i == 4 ? 'Very Good' : 'Excellent'))); ?>
                                </div>
                            </label>
                        <?php endfor; ?>
                    </div>
                </div>
                
                <div class="form-group" style="margin-bottom: 20px;">
                    <label style="display: block; margin-bottom: 8px; font-weight: 600; color: #1a3c5e;">Comments (Optional):</label>
                    <textarea name="comment" rows="4" placeholder="Share your experience with our service..." style="width: 100%; padding: 12px; border: 2px solid #e0e0e0; border-radius: 8px; resize: vertical;"></textarea>
                </div>
                
                <button type="submit" name="submit_feedback" style="background: #1a3c5e; color: white; padding: 12px 30px; border: none; border-radius: 8px; font-weight: bold; cursor: pointer;">
                     Submit Feedback
                </button>
            </form>
        </div>
        <?php elseif ($has_feedback): ?>
        <div class="card" style="margin-top: 30px; background: #d4edda; border: 1px solid #c3e6cb;">
            <h3 style="color: #155724; margin-bottom: 10px;">✅ Thank You!</h3>
            <p style="color: #155724;">You have already submitted feedback. We appreciate your input!</p>
        </div>
        <?php endif; ?>
        
    <?php endif; ?>
    
</div>

<?php include 'includes_footer.php'; ?>