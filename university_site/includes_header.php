<?php
session_start();
if (!isset($conn)) {
    require_once 'config_database.php';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
    <title>Uni-Bridge Pathways - University Admission Portal</title>
    <link rel="stylesheet" href="style.css">
    <style>
        *{margin:0;padding:0;box-sizing:border-box;}
        body{background:white !important;padding-top:0;}
        nav{background:linear-gradient(135deg,#1a3c5e,#2c5a7a);padding:12px 30px;display:flex;justify-content:space-between;align-items:center;position:fixed;top:0;left:0;right:0;box-shadow:0 4px 15px rgba(0,0,0,0.2);z-index:1000;border-bottom:3px solid #ffd700;}
        .nav-brand{font-weight:bold;font-size:1.2rem;color:#ffd700;cursor:pointer;display:flex;align-items:center;gap:10px;}
        .nav-brand img{height:40px;width:auto;border-radius:8px;}
        .nav-brand span{color:#ffd700;}
        .nav-links{display:flex;gap:12px;align-items:center;flex-wrap:wrap;}
        .nav-links button{background:#ffd700;border:none;padding:8px 18px;border-radius:30px;color:#1a3c5e;cursor:pointer;font-weight:600;font-size:14px;transition:all 0.3s ease;}
        .nav-links button:hover{background:#ffffff;color:#1a3c5e;transform:translateY(-2px);box-shadow:0 3px 10px rgba(0,0,0,0.2);}
        .welcome-text{background:#ffd700;color:#1a3c5e;padding:6px 15px;border-radius:30px;font-size:13px;font-weight:bold;white-space:nowrap;}
        .dropdown{position:relative;display:inline-block;}
        .dropbtn{background:#1a3c5e;border:none;padding:8px 18px;border-radius:30px;color:#ffd700;cursor:pointer;font-weight:600;font-size:14px;transition:all 0.3s ease;display:flex;align-items:center;gap:8px;}
        .dropbtn:hover{background:#2c5a7a;color:#ffd700;transform:translateY(-2px);}
        .dropdown-content{display:none;position:absolute;top:45px;right:0;background:#1a3c5e;min-width:220px;box-shadow:0 8px 16px rgba(0,0,0,0.2);border-radius:12px;z-index:1001;overflow:hidden;border:1px solid #ffd700;}
        .dropdown-content button{color:#ffd700;padding:12px 20px;display:block;width:100%;border:none;background:#1a3c5e;cursor:pointer;font-size:14px;text-align:left;transition:all 0.3s ease;}
        .dropdown-content button:hover{background:#2c5a7a;color:#ffffff;}
        .dropdown:hover .dropdown-content{display:block;}
        .mobile-menu-btn{display:none;background:#ffd700;border:none;padding:10px 15px;border-radius:8px;color:#1a3c5e;cursor:pointer;font-size:20px;font-weight:bold;}
        .mobile-nav{display:none;position:fixed;top:70px;left:0;right:0;background:#1a3c5e;box-shadow:0 4px 15px rgba(0,0,0,0.2);z-index:999;padding:15px;border-bottom:2px solid #ffd700;}
        .mobile-nav.show{display:block;}
        .mobile-nav button,.mobile-nav .welcome-text{display:block;width:100%;padding:12px 15px;margin:5px 0;text-align:center;border-radius:8px;}
        .mobile-nav button{background:#2c5a7a;color:#ffd700;border:none;cursor:pointer;font-weight:600;font-size:14px;}
        .mobile-nav button:hover{background:#ffd700;color:#1a3c5e;}
        .mobile-nav .welcome-text{background:#ffd700;color:#1a3c5e;margin-bottom:10px;}
        .main-content{margin-top:80px;padding:20px;max-width:1300px;margin-left:auto;margin-right:auto;background:white;min-height:calc(100vh - 80px);}
        @media (max-width:768px){.nav-links{display:none;}.mobile-menu-btn{display:block;}nav{padding:12px 20px;}.main-content{margin-top:70px;}}
        @media (min-width:769px){.mobile-menu-btn{display:none;}.mobile-nav{display:none !important;}}
        .card{background:white;border-radius:15px;padding:25px;margin-bottom:25px;box-shadow:0 2px 10px rgba(0,0,0,0.05);border:1px solid #e0e0e0;}
        button{cursor:pointer;}
    </style>
</head>
<body>
<nav>
    <div class="nav-brand" onclick="window.location.href='landing_page.html'">
        <img src="logo2.png" alt="Uni-Bridge Pathways Logo" onerror="this.style.display='none';" weight="200">
        
    </div>
    <div class="nav-links">
        <?php if(isset($_SESSION['user_id'])): ?>
            <span class="welcome-text"> <?php echo htmlspecialchars($_SESSION['fullname']); ?></span>
            <?php if($_SESSION['role'] == 'admin'): ?>
                <div class="dropdown">
                    <button class="dropbtn"> Admin Menu ▼</button>
                    <div class="dropdown-content">
                        <button onclick="window.location.href='admin_dashboard.php'"> View All Applications</button>
                        <button onclick="window.location.href='admin_analytics.php'"> Analytics Dashboard</button>
                        <button onclick="window.location.href='change_password.php'"> Change Password</button>
                    </div>
                </div>
            <?php else: ?>
                <div class="dropdown">
                    <button class="dropbtn"> Student Menu ▼</button>
                    <div class="dropdown-content">
                        <button onclick="window.location.href='student_dashboard.php'"> My Dashboard</button>
                        <button onclick="window.location.href='student_new_application.php'"> New Application</button>
                        <button onclick="window.location.href='change_password.php'"> Change Password</button>
                    </div>
                </div>
            <?php endif; ?>
            <button onclick="window.location.href='logout.php'"> Logout</button>
        <?php else: ?>
            <button onclick="window.location.href='login.php'"> Login</button>
            <button onclick="window.location.href='register.php'"> Register</button>
        <?php endif; ?>
    </div>
    <button class="mobile-menu-btn" onclick="toggleMobileMenu()">☰</button>
</nav>
<div class="mobile-nav" id="mobileNav">
    <?php if(isset($_SESSION['user_id'])): ?>
        <div class="welcome-text"> <?php echo htmlspecialchars($_SESSION['fullname']); ?></div>
        <?php if($_SESSION['role'] == 'admin'): ?>
            <button onclick="window.location.href='admin_dashboard.php'"> View All Applications</button>
            <button onclick="window.location.href='admin_analytics.php'"> Analytics Dashboard</button>
        <?php else: ?>
            <button onclick="window.location.href='student_dashboard.php'"> My Dashboard</button>
            <button onclick="window.location.href='student_new_application.php'"> New Application</button>
        <?php endif; ?>
        <button onclick="window.location.href='logout.php'"> Logout</button>
    <?php else: ?>
        <button onclick="window.location.href='login.php'"> Login</button>
        <button onclick="window.location.href='register.php'"> Register</button>
    <?php endif; ?>
</div>
<div class="main-content">

<script>
function toggleMobileMenu(){var menu=document.getElementById('mobileNav');if(menu.classList.contains('show')){menu.classList.remove('show');}else{menu.classList.add('show');}}
document.addEventListener('click',function(event){var menu=document.getElementById('mobileNav');var menuBtn=document.querySelector('.mobile-menu-btn');if(menu&&menu.classList.contains('show')){if(!menu.contains(event.target)&&!menuBtn.contains(event.target)){menu.classList.remove('show');}}});
</script>