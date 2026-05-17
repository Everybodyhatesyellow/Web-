<?php

session_start();

$host = 'localhost';
$user = 'root';
$pass = '';
$dbname = 'university_app4';

$conn = new mysqli($host, $user, $pass, $dbname);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$conn->set_charset("utf8mb4");


$conn->query("CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    fullname VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('student', 'admin') DEFAULT 'student',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");


$conn->query("CREATE TABLE IF NOT EXISTS student_applications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    fullname VARCHAR(100) NOT NULL,
    nrc_passport VARCHAR(100) NOT NULL UNIQUE,
    dob DATE NOT NULL,
    gender ENUM('Male', 'Female', 'Other') NOT NULL,
    nationality VARCHAR(100) NOT NULL,
    phone VARCHAR(20) NOT NULL,
    address TEXT NOT NULL,
    email VARCHAR(100) NOT NULL,
    highest_education VARCHAR(255) NOT NULL,
    subjects_selected JSON,
    subject_marks JSON,
    id_document VARCHAR(255),
    academic_results VARCHAR(255),
    year_of_completion INT,
    qualification ENUM('BSc', 'Diploma') NOT NULL,
    mode_of_study ENUM('Full-time', 'Part-time', 'Online') NOT NULL,
    preferred_university VARCHAR(200),
    status ENUM('pending', 'approved', 'rejected') DEFAULT 'pending',
    admin_remarks TEXT,
    submitted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
)");


$conn->query("CREATE TABLE IF NOT EXISTS applications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    personal_details TEXT,
    marks TEXT,
    course_interest VARCHAR(150),
    selected_university VARCHAR(200),
    status ENUM('pending', 'approved', 'rejected') DEFAULT 'pending',
    admin_remarks TEXT,
    conditions_met TEXT,
    subjects_below_60 TEXT,
    submitted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");


$conn->query("CREATE TABLE IF NOT EXISTS feedback (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    application_id INT,
    rating INT NOT NULL,
    comment TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (application_id) REFERENCES applications(id) ON DELETE SET NULL
)");


$admin_check = $conn->query("SELECT id FROM users WHERE email='admin@university.com'");
if($admin_check->num_rows == 0){
    $hashed = password_hash('admin123', PASSWORD_DEFAULT);
    $conn->query("INSERT INTO users (fullname, email, password, role) VALUES ('Admin User', 'admin@university.com', '$hashed', 'admin')");
}
?>