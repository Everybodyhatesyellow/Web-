<?php
require_once 'config_database.php';
require_once 'includes_auth.php';
requireStudent();

$student_id = $_SESSION['user_id'];
$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $rating = intval($_POST['rating']);
    $comment = $conn->real_escape_string($_POST['comment']);
    $feedback_type = $conn->real_escape_string($_POST['feedback_type']);
    
    if (strlen($comment) < 10) {
        $error = "Please provide more detailed feedback (at least 10 characters).";
    } else {
        $stmt = $conn->prepare("INSERT INTO feedback (student_id, rating, comment, feedback_type) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("iiss", $student_id, $rating, $comment, $feedback_type);
        
        if ($stmt->execute()) {
            $success = "Thank you for your feedback! We value your opinion.";
        } else {
            $error = "Failed to submit feedback. Please try again.";
        }
    }
}

$previous_feedback = $conn->query("SELECT * FROM feedback WHERE student_id = $student_id ORDER BY created_at DESC LIMIT 5");

include 'includes_header.php';
?>

<style>
    .feedback-container {
        max-width: 800px;
        margin: 0 auto;
    }
    .rating-stars {
        display: flex;
        gap: 10px;
        margin: 15px 0;
    }
    .star {
        font-size: 30px;
        cursor: pointer;
        color: #ddd;
        transition: color 0.3s;
    }
    .star.selected {
        color: #ffc107;
    }
    .feedback-card {
        background: white;
        border-radius: 12px;
        padding: 20px;
        margin-bottom: 20px;
        box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        border-left: 4px solid #ffd700;
    }
    .feedback-type {
        display: inline-block;
        padding: 3px 10px;
        border-radius: 15px;
        font-size: 11px;
        font-weight: bold;
    }
    .type-general { background: #e9ecef; color: #333; }
    .type-suggestion { background: #cfe2ff; color: #004085; }
    .type-complaint { background: #f8d7da; color: #721c24; }
    .type-compliment { background: #d4edda; color: #155724; }
    .status-pending { background: #ffc107; color: #333; }
    .status-reviewed { background: #17a2b8; color: white; }
    .status-resolved { background: #28a745; color: white; }
</style>

<div class="feedback-container">
    <div class="card">
        <h2>💬 Share Your Feedback</h2>
        <p>Help us improve Uni-Bridge Pathways! Your feedback is valuable to us.</p>
        
        <?php if ($error): ?>
            <div class="error" style="background: #f8d7da; color: #721c24; padding: 12px; border-radius: 8px; margin-bottom: 15px;">
                <?php echo $error; ?>
            </div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="success" style="background: #d4edda; color: #155724; padding: 12px; border-radius: 8px; margin-bottom: 15px;">
                <?php echo $success; ?>
            </div>
        <?php endif; ?>
        
        <form method="POST">
            <div class="form-group">
                <label>Rating</label>
                <div class="rating-stars">
                    <span class="star" data-rating="1">★</span>
                    <span class="star" data-rating="2">★</span>
                    <span class="star" data-rating="3">★</span>
                    <span class="star" data-rating="4">★</span>
                    <span class="star" data-rating="5">★</span>
                </div>
                <input type="hidden" name="rating" id="rating" value="5">
            </div>
            
            <div class="form-group">
                <label>Feedback Type</label>
                <select name="feedback_type" class="form-control" required>
                    <option value="general">General Feedback</option>
                    <option value="suggestion">Suggestion</option>
                    <option value="complaint">Complaint</option>
                    <option value="compliment">Compliment</option>
                </select>
            </div>
            
            <div class="form-group">
                <label>Your Message</label>
                <textarea name="comment" rows="5" class="form-control" placeholder="Please share your experience, suggestions, or concerns..." required></textarea>
            </div>
            
            <button type="submit" class="btn-primary">Submit Feedback →</button>
        </form>
    </div>
    
    <?php if ($previous_feedback->num_rows > 0): ?>
    <div class="card">
        <h3> Your Previous Feedback</h3>
        <?php while ($fb = $previous_feedback->fetch_assoc()): ?>
            <div class="feedback-card">
                <div style="display: flex; justify-content: space-between; flex-wrap: wrap; margin-bottom: 10px;">
                    <div>
                        <span class="feedback-type type-<?php echo $fb['feedback_type']; ?>">
                            <?php echo ucfirst($fb['feedback_type']); ?>
                        </span>
                        <span class="status-<?php echo $fb['status']; ?>" style="display: inline-block; padding: 2px 8px; border-radius: 12px; font-size: 10px; margin-left: 8px;">
                            <?php echo ucfirst($fb['status']); ?>
                        </span>
                    </div>
                    <div class="rating-display" style="color: #ffc107;">
                        <?php echo str_repeat('★', $fb['rating']) . str_repeat('☆', 5 - $fb['rating']); ?>
                    </div>
                </div>
                <p style="margin: 10px 0;"><?php echo nl2br(htmlspecialchars($fb['comment'])); ?></p>
                <div style="font-size: 11px; color: #666;">
                    Submitted: <?php echo date('F j, Y g:i A', strtotime($fb['created_at'])); ?>
                </div>
                <?php if($fb['admin_response']): ?>
                <div style="margin-top: 10px; padding: 10px; background: #e8f0fe; border-radius: 8px;">
                    <strong>📌 Admin Response:</strong><br>
                    <?php echo nl2br(htmlspecialchars($fb['admin_response'])); ?>
                </div>
                <?php endif; ?>
            </div>
        <?php endwhile; ?>
    </div>
    <?php endif; ?>
</div>

<script>
    const stars = document.querySelectorAll('.star');
    const ratingInput = document.getElementById('rating');
    
    stars.forEach(star => {
        star.addEventListener('click', function() {
            const rating = this.getAttribute('data-rating');
            ratingInput.value = rating;
            
            stars.forEach(s => {
                if (parseInt(s.getAttribute('data-rating')) <= parseInt(rating)) {
                    s.classList.add('selected');
                } else {
                    s.classList.remove('selected');
                }
            });
        });
    });
</script>

<?php include 'includes_footer.php'; ?>