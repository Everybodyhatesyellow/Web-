<?php
ob_start();
require_once 'config_database.php';
include 'includes_header.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = $conn->real_escape_string($_POST['email']);
    $password = $_POST['password'];
    
    $result = $conn->query("SELECT * FROM users WHERE email = '$email'");
    
    if ($result->num_rows > 0) {
        $user = $result->fetch_assoc();
        if (password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['fullname'] = $user['fullname'];
            $_SESSION['role'] = $user['role'];
            
            if ($user['role'] == 'admin') {
                header("Location: admin_dashboard.php");
                ob_end_flush();
                exit();
            } else {
                header("Location: student_dashboard.php");
                ob_end_flush();
                exit();
            }
        } else {
            $error = "Invalid password!";
        }
    } else {
        $error = "User not found!";
    }
}
?>

<style>
.login-wrapper{display:flex;justify-content:center;align-items:center;min-height:calc(100vh - 100px);padding:20px;}
.login-box{background:white;padding:40px;width:100%;max-width:450px;border-radius:20px;box-shadow:0 20px 40px rgba(0,0,0,0.1);border-top:5px solid #ffd700;}
.login-header{text-align:center;margin-bottom:30px;}
.login-header h2{color:#1a3c5e;font-size:28px;}
.form-group{margin-bottom:20px;}
.form-group label{display:block;margin-bottom:8px;font-weight:600;color:#1a3c5e;}
.form-group input{width:100%;padding:12px;border:2px solid #e0e0e0;border-radius:8px;}
.login-btn{background:#1a3c5e;color:white;padding:12px;width:100%;border:none;border-radius:8px;font-weight:bold;cursor:pointer;}
.login-btn:hover{background:#ffd700;color:#1a3c5e;}
.error-message{background:#f8d7da;color:#721c24;padding:12px;border-radius:8px;margin-bottom:20px;}
.register-link{text-align:center;margin-top:20px;}
.register-link a{color:#1a3c5e;text-decoration:none;}
</style>

<div class="login-wrapper">
    <div class="login-box">
        <div class="login-header">
            <h2> Welcome Back!</h2>
            <p>Login to access your portal</p>
        </div>
        <?php if($error): ?>
            <div class="error-message"><?php echo $error; ?></div>
        <?php endif; ?>
        <form method="POST">
            <div class="form-group">
                <label>Email Address</label>
                <input type="email" name="email" placeholder="Enter your email" required>
            </div>
            <div class="form-group">
                <label>Password</label>
                <input type="password" name="password" placeholder="Enter your password" required>
            </div>
            <button type="submit" class="login-btn">Sign In →</button>
        </form>
        <div class="register-link">
            Don't have an account? <a href="register.php">Register here</a>
        </div>
    </div>
</div>

<?php include 'includes_footer.php'; ?>