<?php
require_once 'config_database.php';
require_once 'includes_auth.php';
requireStudent();

$app_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$letter_type = isset($_GET['type']) ? $_GET['type'] : '';


$app_query = $conn->query("
    SELECT a.*, u.email as user_email, u.fullname as user_fullname
    FROM applications a 
    JOIN users u ON a.student_id = u.id 
    WHERE a.id = $app_id AND a.student_id = {$_SESSION['user_id']}
");

if($app_query->num_rows == 0) {
    die("Application not found or you don't have permission.");
}

$app = $app_query->fetch_assoc();


if($letter_type == 'acceptance' && $app['status'] != 'approved') {
    die("Acceptance letter is only available for approved applications.");
}
if($letter_type == 'rejection' && $app['status'] != 'rejected') {
    die("Rejection letter is only available for rejected applications.");
}

include 'includes_header.php';
?>

<style>
    .letter-wrapper {
        display: flex;
        justify-content: center;
        align-items: center;
        min-height: calc(100vh - 100px);
        padding: 20px;
        background: #f0f2f5;
    }
    .letter-container {
        max-width: 900px;
        width: 100%;
        background: white;
        border-radius: 15px;
        box-shadow: 0 20px 40px rgba(0,0,0,0.2);
        overflow: hidden;
        animation: fadeInUp 0.5s ease;
    }
    @keyframes fadeInUp {
        from {
            opacity: 0;
            transform: translateY(30px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }
    
   
    .letter-header-acceptance {
        background: linear-gradient(135deg, #28a745, #1e7e34);
        color: white;
        padding: 30px;
        text-align: center;
    }
    
  
    .letter-header-rejection {
        background: linear-gradient(135deg, #6c757d, #5a6268);
        color: white;
        padding: 30px;
        text-align: center;
    }
    
    .letter-header h1 {
        margin: 0;
        font-size: 28px;
    }
    .letter-header p {
        margin: 10px 0 0;
        opacity: 0.9;
    }
    .letter-body {
        padding: 40px;
        line-height: 1.6;
    }
    .letter-date {
        text-align: right;
        margin-bottom: 30px;
        color: #666;
        font-size: 14px;
    }
    .student-details {
        background: #f8f9fa;
        padding: 20px;
        border-radius: 10px;
        margin: 20px 0;
        border-left: 4px solid #ffd700;
    }
    .student-details h4 {
        color: #1a3c5e;
        margin-bottom: 15px;
    }
    .detail-row {
        display: flex;
        padding: 8px 0;
        border-bottom: 1px solid #eee;
    }
    .detail-label {
        font-weight: bold;
        width: 150px;
        color: #555;
    }
    .detail-value {
        flex: 1;
        color: #333;
    }
    .signature {
        margin-top: 40px;
        padding-top: 20px;
        border-top: 2px solid #eee;
    }
    .btn-group {
        display: flex;
        gap: 15px;
        justify-content: center;
        padding: 20px;
        background: #f8f9fa;
        border-top: 1px solid #eee;
    }
    .btn-print, .btn-download, .btn-back {
        padding: 10px 25px;
        border: none;
        border-radius: 8px;
        cursor: pointer;
        font-weight: bold;
        transition: all 0.3s;
    }
    .btn-print {
        background: #6c757d;
        color: white;
    }
    .btn-download {
        background: #28a745;
        color: white;
    }
    .btn-back {
        background: #1a3c5e;
        color: white;
    }
    .btn-print:hover, .btn-download:hover, .btn-back:hover {
        transform: translateY(-2px);
        box-shadow: 0 5px 15px rgba(0,0,0,0.2);
    }
    .uni-logo {
        text-align: center;
        margin-bottom: 20px;
    }
    .uni-logo img {
        height: 60px;
        width: auto;
    }
    .letter-title {
        font-size: 22px;
        margin-bottom: 20px;
        color: #1a3c5e;
    }
    .conditions-list {
        margin: 15px 0;
        padding-left: 20px;
    }
    .conditions-list li {
        margin: 5px 0;
    }
    @media print {
        .btn-group, nav, .no-print {
            display: none !important;
        }
        .letter-container {
            box-shadow: none;
            margin: 0;
            padding: 0;
        }
        .letter-wrapper {
            background: white;
            padding: 0;
        }
        .letter-body {
            padding: 20px;
        }
    }
</style>

<div class="letter-wrapper">
    <div class="letter-container">
        
        <?php if ($letter_type == 'acceptance' && $app['status'] == 'approved'): ?>
            
            <div class="letter-header-acceptance">
                <div class="uni-logo">
                    <img src="logo2.png" alt="Uni-Bridge Pathways Logo" style="background: white; padding: 5px; border-radius: 10px;">
                </div>
                <h1> LETTER OF ACCEPTANCE </h1>
                <p>Congratulations! You have been admitted to your chosen program</p>
            </div>
            <div class="letter-body">
                <div class="letter-date">
                    Date: <?php echo date('F j, Y'); ?>
                </div>
                
                <p><strong>To: <?php echo htmlspecialchars($app['fullname']); ?></strong></p>
                <p><strong>Application ID: #<?php echo str_pad($app['id'], 6, '0', STR_PAD_LEFT); ?></strong></p>
                
                <p>Dear <?php echo htmlspecialchars($app['fullname']); ?>,</p>
                
                <p>We are absolutely delighted to inform you that your application to <strong><?php echo htmlspecialchars($app['selected_university']); ?></strong> for the <strong><?php echo htmlspecialchars($app['course_interest']); ?></strong> program has been <strong style="color: #28a745;">ACCEPTED</strong>!</p>
                
                <div class="student-details">
                    <h4> Admission Details</h4>
                    <div class="detail-row">
                        <div class="detail-label">Student Number:</div>
                        <div class="detail-value"><strong style="color: #1a3c5e; font-size: 16px;"><?php echo $app['student_number']; ?></strong></div>
                    </div>
                    <div class="detail-row">
                        <div class="detail-label">University Email:</div>
                        <div class="detail-value"><strong style="color: #28a745;"><?php echo $app['university_email']; ?></strong></div>
                    </div>
                    <div class="detail-row">
                        <div class="detail-label">Program:</div>
                        <div class="detail-value"><?php echo htmlspecialchars($app['course_interest']); ?></div>
                    </div>
                    <div class="detail-row">
                        <div class="detail-label">Qualification:</div>
                        <div class="detail-value"><?php echo htmlspecialchars($app['qualification'] ?? 'Bachelor\'s Degree'); ?></div>
                    </div>
                    <div class="detail-row">
                        <div class="detail-label">Mode of Study:</div>
                        <div class="detail-value"><?php echo htmlspecialchars($app['mode_of_study'] ?? 'Full-time'); ?></div>
                    </div>
                    <div class="detail-row">
                        <div class="detail-label">University:</div>
                        <div class="detail-value"><?php echo htmlspecialchars($app['selected_university']); ?></div>
                    </div>
                </div>
                
                <h4> Important Next Steps</h4>
                <ol>
                    <li><strong>Register for Courses:</strong> Log in to your student portal using your student number and password</li>
                    <li><strong>Check Your Email:</strong> Your university email <?php echo $app['university_email']; ?> will be used for all official communication</li>
                    <li><strong>Pay Tuition Fees:</strong> Fee payment deadline is <?php echo date('F d, Y', strtotime('+30 days')); ?></li>
                    <li><strong>Attend Orientation:</strong> Mandatory orientation for new students on <?php echo date('F d, Y', strtotime('+14 days')); ?></li>
                    <li><strong>Submit Documents:</strong> Submit original copies of your academic documents for verification</li>
                </ol>
                
                <?php if($app['admin_remarks']): ?>
                <div style="background: #fff3cd; padding: 15px; border-radius: 8px; margin: 15px 0;">
                    <strong> Admission Conditions:</strong><br>
                    <?php echo htmlspecialchars($app['admin_remarks']); ?>
                </div>
                <?php endif; ?>
                
                <h4> Important Dates</h4>
                <ul>
                    <li><strong>Registration Period:</strong> <?php echo date('F d', strtotime('+7 days')); ?> - <?php echo date('F d, Y', strtotime('+21 days')); ?></li>
                    <li><strong>Classes Begin:</strong> <?php echo date('F d, Y', strtotime('+45 days')); ?></li>
                    <li><strong>Tuition Fee Deadline:</strong> <?php echo date('F d, Y', strtotime('+30 days')); ?></li>
                    <li><strong>Late Registration:</strong> <?php echo date('F d', strtotime('+22 days')); ?> - <?php echo date('F d, Y', strtotime('+28 days')); ?> (with penalty)</li>
                </ul>
                
                <p>We look forward to welcoming you to our university community. Your journey to excellence begins here at <strong><?php echo htmlspecialchars($app['selected_university']); ?></strong>!</p>
                
                <div class="signature">
                    <p>Sincerely,</p>
                    <p><strong>Prof. James Mwila</strong><br>
                    Vice Chancellor<br>
                    <?php echo htmlspecialchars($app['selected_university']); ?><br>
                    <?php echo date('F j, Y'); ?></p>
                </div>
            </div>
            
        <?php elseif ($letter_type == 'rejection' && $app['status'] == 'rejected'): ?>
            
            <div class="letter-header-rejection">
                <div class="uni-logo">
                    <img src="logo2.png" alt="Uni-Bridge Pathways Logo" style="background: white; padding: 5px; border-radius: 10px;">
                </div>
                <h1> APPLICATION STATUS NOTIFICATION</h1>
                <p>Decision on your application</p>
            </div>
            <div class="letter-body">
                <div class="letter-date">
                    Date: <?php echo date('F j, Y'); ?>
                </div>
                
                <p><strong>To: <?php echo htmlspecialchars($app['fullname']); ?></strong></p>
                <p><strong>Application ID: #<?php echo str_pad($app['id'], 6, '0', STR_PAD_LEFT); ?></strong></p>
                
                <p>Dear <?php echo htmlspecialchars($app['fullname']); ?>,</p>
                
                <p>Thank you for your interest in <strong><?php echo htmlspecialchars($app['selected_university']); ?></strong> and for submitting an application for the <strong><?php echo htmlspecialchars($app['course_interest']); ?></strong> program.</p>
                
                <div class="student-details">
                    <h4> Application Summary</h4>
                    <div class="detail-row">
                        <div class="detail-label">Application ID:</div>
                        <div class="detail-value">#<?php echo str_pad($app['id'], 6, '0', STR_PAD_LEFT); ?></div>
                    </div>
                    <div class="detail-row">
                        <div class="detail-label">Program Applied:</div>
                        <div class="detail-value"><?php echo htmlspecialchars($app['course_interest']); ?></div>
                    </div>
                    <div class="detail-row">
                        <div class="detail-label">University:</div>
                        <div class="detail-value"><?php echo htmlspecialchars($app['selected_university']); ?></div>
                    </div>
                    <div class="detail-row">
                        <div class="detail-label">Application Date:</div>
                        <div class="detail-value"><?php echo date('F j, Y', strtotime($app['submitted_at'])); ?></div>
                    </div>
                </div>
                
                <div style="background: #f8d7da; padding: 20px; border-radius: 8px; margin: 20px 0; border-left: 4px solid #dc3545;">
                    <strong style="color: #721c24;">Decision:</strong>
                    <p style="margin-top: 10px;">After careful review of your application by the admissions committee, we regret to inform you that <strong>we are unable to offer you admission</strong> at this time.</p>
                    <?php if($app['admin_remarks']): ?>
                    <p style="margin-top: 10px;"><strong>Reason for Decision:</strong> <?php echo htmlspecialchars($app['admin_remarks']); ?></p>
                    <?php endif; ?>
                </div>
                
                <h4> What You Can Do</h4>
                <ul>
                    <li><strong>Review Requirements:</strong> Review the admission requirements for your chosen program</li>
                    <li><strong>Strengthen Application:</strong> Consider improving your grades or gaining relevant experience</li>
                    <li><strong>Reapply:</strong> You are welcome to reapply for the next intake period</li>
                    <li><strong>Alternative Programs:</strong> Consider other programs that may match your qualifications</li>
                    <li><strong>Contact Admissions:</strong> Request feedback on how to strengthen your application</li>
                </ul>
                
                <h4> Next Intake Information</h4>
                <ul>
                    <li><strong>Next Application Deadline:</strong> <?php echo date('F d, Y', strtotime('+3 months')); ?></li>
                    <li><strong>Next Semester Begins:</strong> <?php echo date('F d, Y', strtotime('+4 months')); ?></li>
                    <li><strong>Early Application Deadline:</strong> <?php echo date('F d, Y', strtotime('+2 months')); ?> (reduced fees)</li>
                </ul>
                
                <p>We encourage you to reapply in the future. Many successful students were admitted after strengthening their applications. If you have any questions about this decision, please contact our admissions office at <strong>admissions@<?php echo strtolower(str_replace(' ', '', $app['selected_university'])); ?>.edu</strong>.</p>
                
                <p>Thank you again for your interest in <?php echo htmlspecialchars($app['selected_university']); ?>. We wish you the best in your academic journey.</p>
                
                <div class="signature">
                    <p>Sincerely,</p>
                    <p><strong>Admissions Committee</strong><br>
                    <?php echo htmlspecialchars($app['selected_university']); ?><br>
                    <?php echo date('F j, Y'); ?></p>
                </div>
            </div>
            
        <?php else: ?>
            <div class="letter-header-rejection">
                <h1> Letter Not Available</h1>
            </div>
            <div class="letter-body">
                <p>No letter is available for this application at this time.</p>
                <p><strong>Current Status:</strong> <?php echo strtoupper($app['status']); ?></p>
                <?php if($app['status'] == 'pending'): ?>
                    <p>Your application is still under review. Once a decision is made, you will be able to view the appropriate letter here.</p>
                <?php endif; ?>
            </div>
        <?php endif; ?>
        
        <div class="btn-group no-print">
            <button class="btn-print" onclick="window.print()">🖨️ Print / Save as PDF</button>
            <button class="btn-back" onclick="window.location.href='student_dashboard.php'">← Back to Dashboard</button>
        </div>
    </div>
</div>

<script>
    
    document.title = "<?php echo ucfirst($letter_type); ?> Letter - Uni-Bridge Pathways";
</script>

<?php include 'includes_footer.php'; ?>