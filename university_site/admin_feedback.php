<?php
require_once 'config_database.php';
require_once 'includes_auth.php';
requireAdmin();

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['respond'])) {
    $feedback_id = intval($_POST['feedback_id']);
    $response = $conn->real_escape_string($_POST['admin_response']);
    $status = $conn->real_escape_string($_POST['status']);
    
    $update = $conn->prepare("UPDATE feedback SET admin_response = ?, status = ? WHERE id = ?");
    $update->bind_param("ssi", $response, $status, $feedback_id);
    $update->execute();
    header("Location: admin_feedback.php?msg=responded");
    exit();
}

$feedback = $conn->query("
    SELECT f.*, u.fullname, u.email 
    FROM feedback f 
    JOIN users u ON f.student_id = u.id 
    ORDER BY f.created_at DESC
");

$stats = $conn->query("
    SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
        AVG(rating) as avg_rating
    FROM feedback
")->fetch_assoc();

include 'includes_header.php';
?>

<style>
    .feedback-card {
        background: white;
        border-radius: 12px;
        padding: 20px;
        margin-bottom: 20px;
        box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    }
    .response-form {
        display: none;
        margin-top: 15px;
        padding-top: 15px;
        border-top: 1px solid #eee;
    }
    .response-form.show {
        display: block;
    }
    .btn-sm {
        padding: 5px 12px;
        font-size: 12px;
        width: auto;
    }
</style>

<div class="card">
    <h2> Student Feedback Management</h2>
    
    <div class="stats-grid" style="margin-bottom: 20px;">
        <div class="stat-card">
            <div class="stat-number"><?php echo $stats['total']; ?></div>
            <div class="stat-label">Total Feedback</div>
        </div>
        <div class="stat-card">
            <div class="stat-number" style="color: #ffc107;"><?php echo $stats['pending']; ?></div>
            <div class="stat-label">Pending Response</div>
        </div>
        <div class="stat-card">
            <div class="stat-number"><?php echo round($stats['avg_rating'], 1); ?> ★</div>
            <div class="stat-label">Average Rating</div>
        </div>
    </div>
    
    <?php if (isset($_GET['msg']) && $_GET['msg'] == 'responded'): ?>
        <div class="success-msg"> Response submitted successfully!</div>
    <?php endif; ?>
    
    <?php if ($feedback->num_rows == 0): ?>
        <p>No feedback submitted yet.</p>
    <?php else: ?>
        <?php while ($fb = $feedback->fetch_assoc()): ?>
            <div class="feedback-card">
                <div style="display: flex; justify-content: space-between; flex-wrap: wrap; margin-bottom: 10px;">
                    <div>
                        <strong><?php echo htmlspecialchars($fb['fullname']); ?></strong><br>
                        <small><?php echo htmlspecialchars($fb['email']); ?></small>
                    </div>
                    <div>
                        <span style="color: #ffc107;"><?php echo str_repeat('★', $fb['rating']) . str_repeat('☆', 5 - $fb['rating']); ?></span>
                        <span class="feedback-type type-<?php echo $fb['feedback_type']; ?>">
                            <?php echo ucfirst($fb['feedback_type']); ?>
                        </span>
                    </div>
                </div>
                <p style="margin: 10px 0; background: #f8f9fa; padding: 10px; border-radius: 8px;">
                    <?php echo nl2br(htmlspecialchars($fb['comment'])); ?>
                </p>
                <div style="font-size: 11px; color: #666; margin-bottom: 10px;">
                    Submitted: <?php echo date('F j, Y g:i A', strtotime($fb['created_at'])); ?>
                    | Status: <span class="status-<?php echo $fb['status']; ?>"><?php echo ucfirst($fb['status']); ?></span>
                </div>
                
                <?php if($fb['admin_response']): ?>
                <div style="margin-top: 10px; padding: 10px; background: #e8f0fe; border-radius: 8px;">
                    <strong> Your Response:</strong><br>
                    <?php echo nl2br(htmlspecialchars($fb['admin_response'])); ?>
                </div>
                <?php endif; ?>
                
                <button class="btn-sm" onclick="toggleResponse(<?php echo $fb['id']; ?>)" style="margin-top: 10px;">
                    <?php echo $fb['admin_response'] ? 'Edit Response' : 'Respond'; ?>
                </button>
                
                <form method="POST" id="response-form-<?php echo $fb['id']; ?>" class="response-form">
                    <input type="hidden" name="feedback_id" value="<?php echo $fb['id']; ?>">
                    <textarea name="admin_response" rows="3" placeholder="Type your response here..." style="width:100%; padding:8px; margin-bottom:8px;"><?php echo htmlspecialchars($fb['admin_response']); ?></textarea>
                    <select name="status" style="padding:5px;">
                        <option value="pending" <?php echo $fb['status'] == 'pending' ? 'selected' : ''; ?>>Pending</option>
                        <option value="reviewed" <?php echo $fb['status'] == 'reviewed' ? 'selected' : ''; ?>>Reviewed</option>
                        <option value="resolved" <?php echo $fb['status'] == 'resolved' ? 'selected' : ''; ?>>Resolved</option>
                    </select>
                    <button type="submit" name="respond" class="btn-sm" style="margin-left: 8px;">Submit Response</button>
                </form>
            </div>
        <?php endwhile; ?>
    <?php endif; ?>
</div>

<script>
function toggleResponse(id) {
    const form = document.getElementById(`response-form-${id}`);
    form.classList.toggle('show');
}
</script>

<?php include 'includes_footer.php'; ?>