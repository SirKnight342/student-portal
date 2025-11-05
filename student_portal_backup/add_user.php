<?php
session_start();
require_once 'config/db_connect.php';

// Check if user is logged in and is an admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

// Process add user form
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $name = $_POST['name'];
    $email = $_POST['email'];
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $role = $_POST['role'];
    
    // Check if email already exists
    $stmt = $conn->prepare("SELECT user_id FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $_SESSION['error'] = "Email already exists. Please use a different email.";
        if ($role === 'student') {
            header("Location: admin_students_instructors.php#addStudentModal");
        } else {
            header("Location: admin_students_instructors.php#addInstructorModal");
        }
        exit();
    }
    
    // Insert new user
    $stmt = $conn->prepare("INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("ssss", $name, $email, $password, $role);
    
    if ($stmt->execute()) {
        $_SESSION['message'] = ucfirst($role) . " added successfully";
    } else {
        $_SESSION['error'] = "Error adding " . $role . ": " . $conn->error;
    }
    
    header("Location: admin_students_instructors.php");
    exit();
}
?> 