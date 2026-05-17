<?php
require_once 'config_database.php';
include 'includes_header.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $fullname = $conn->real_escape_string($_POST['fullname']);
    $email = $conn->real_escape_string($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    
   
    if ($password !== $confirm_password) {
        $error = "Passwords do not match!";
    } elseif (strlen($password) < 6) {
        $error = "Password must be at least 6 characters long!";
    } else {
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        
        
        $check = $conn->query("SELECT id FROM users WHERE email = '$email'");
        
        if ($check->num_rows > 0) {
            $error = "Email already registered! Please login instead.";
        } else {
            $stmt = $conn->prepare("INSERT INTO users (fullname, email, password, role) VALUES (?, ?, ?, 'student')");
            $stmt->bind_param("sss", $fullname, $email, $hashed_password);
            
            if ($stmt->execute()) {
                $success = "Registration successful! Redirecting to login...";
                echo '<meta http-equiv="refresh" content="2;url=login.php">';
            } else {
                $error = "Registration failed: " . $conn->error;
            }
        }
    }
}
?>

<style>
    .register-wrapper {
        display: flex;
        justify-content: center;
        align-items: center;
        min-height: calc(100vh - 100px);
        padding: 20px;
    }
    .register-box {
        background: white;
        padding: 40px;
        width: 100%;
        max-width: 500px;
        border-radius: 20px;
        box-shadow: 0 20px 40px rgba(0,0,0,0.2);
        border-top: 5px solid #ffd700;
        animation: fadeInUp 0.6s ease;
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
    .register-logo {
        text-align: center;
        margin-bottom: 20px;
    }
    .register-logo img {
        height: 70px;
        width: auto;
        border-radius: 12px;
        box-shadow: 0 4px 10px rgba(0,0,0,0.1);
    }
    .register-header {
        text-align: center;
        margin-bottom: 25px;
    }
    .register-icon {
        font-size: 50px;
        margin-bottom: 10px;
    }
    .register-header h2 {
        color: #1a3c5e;
        font-size: 28px;
        margin-bottom: 5px;
    }
    .register-header p {
        color: #666;
        font-size: 14px;
    }
    .form-group {
        margin-bottom: 18px;
    }
    .form-group label {
        display: block;
        margin-bottom: 8px;
        font-weight: 600;
        color: #1a3c5e;
    }
    .form-group input {
        width: 100%;
        padding: 12px 15px;
        border: 2px solid #e0e0e0;
        border-radius: 10px;
        font-size: 14px;
        transition: all 0.3s;
    }
    .form-group input:focus {
        border-color: #ffd700;
        outline: none;
        box-shadow: 0 0 0 3px rgba(255,215,0,0.2);
    }
    .password-requirements {
        font-size: 11px;
        color: #999;
        margin-top: 5px;
    }
    .password-requirements ul {
        margin-left: 20px;
        margin-top: 3px;
    }
    .register-btn {
        background: linear-gradient(135deg, #1a3c5e, #2c5a7a);
        color: white;
        padding: 14px;
        width: 100%;
        border: none;
        border-radius: 10px;
        font-size: 16px;
        font-weight: bold;
        cursor: pointer;
        transition: all 0.3s;
        margin-top: 10px;
    }
    .register-btn:hover {
        background: linear-gradient(135deg, #ffd700, #ffed4a);
        color: #1a3c5e;
        transform: translateY(-2px);
        box-shadow: 0 5px 15px rgba(0,0,0,0.2);
    }
    .login-link {
        text-align: center;
        margin-top: 20px;
        padding-top: 15px;
        border-top: 1px solid #eee;
    }
    .login-link a {
        color: #ffd700;
        text-decoration: none;
        font-weight: bold;
    }
    .login-link a:hover {
        color: #1a3c5e;
        text-decoration: underline;
    }
    .error-message {
        background: #f8d7da;
        color: #721c24;
        padding: 12px;
        border-radius: 10px;
        margin-bottom: 20px;
        border-left: 4px solid #dc3545;
        display: flex;
        align-items: center;
        gap: 10px;
    }
    .error-message::before {
        content: "⚠️";
    }
    .success-message {
        background: #d4edda;
        color: #155724;
        padding: 12px;
        border-radius: 10px;
        margin-bottom: 20px;
        border-left: 4px solid #28a745;
        display: flex;
        align-items: center;
        gap: 10px;
    }
    .success-message::before {
        content: "✅";
    }
    .terms {
        text-align: center;
        margin-top: 15px;
        font-size: 11px;
        color: #999;
    }
    .terms a {
        color: #ffd700;
        text-decoration: none;
    }
    @media (max-width: 768px) {
        .register-box {
            padding: 25px;
        }
        .register-logo img {
            height: 50px;
        }
    }
</style>

<div class="register-wrapper">
    <div class="register-box">
        
        
        <div class="register-header">
            <div class="register-logo">
</div>
            <h2>Create Your Account</h2>
            <p>Join Uni-Bridge Pathways to start your university journey</p>
        </div>
        
        <?php if ($error): ?>
            <div class="error-message"><?php echo $error; ?></div>
        <?php endif; ?>
        <?php if ($success): ?>
            <div class="success-message"><?php echo $success; ?></div>
        <?php endif; ?>
        
        <form method="POST" action="">
            <div class="form-group">
                <label> Full Name</label>
                <input type="text" name="fullname" placeholder="Enter your full name" required autofocus>
            </div>
            
            <div class="form-group">
                <label> Email Address</label>
                <input type="email" name="email" placeholder="Enter your email address" required>
            </div>
            
            <div class="form-group">
                <label> Password</label>
                <input type="password" name="password" id="password" placeholder="Create a password" required minlength="6">
                <div class="password-requirements">
                    Password must be at least 6 characters
                </div>
            </div>
            
            <div class="form-group">
                <label> Confirm Password</label>
                <input type="password" name="confirm_password" id="confirm_password" placeholder="Confirm your password" required>
            </div>
            
            <button type="submit" class="register-btn">Create Account →</button>
        </form>
        
        <div class="login-link">
            Already have an account? <a href="login.php">Sign In</a>
        </div>
        
        <div class="terms">
            By creating an account, you agree to our <a href="#">Terms of Service</a> and <a href="#">Privacy Policy</a>
        </div>
    </div>
</div>

<script>
    
    const password = document.getElementById('password');
    const confirm = document.getElementById('confirm_password');
    
    function validatePassword() {
        if (password.value !== confirm.value) {
            confirm.setCustomValidity("Passwords do not match");
        } else {
            confirm.setCustomValidity('');
        }
    }
    
    password.onchange = validatePassword;
    confirm.onkeyup = validatePassword;
</script>

<?php include 'includes_footer.php'; ?>