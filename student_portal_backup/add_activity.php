<?php
// Initialize the session
session_start();
 
// Check if the user is logged in as admin, if not then redirect to login page
if (!isset($_SESSION["admin_loggedin"]) || $_SESSION["admin_loggedin"] !== true) {
    header("location: admin_login.php");
    exit;
}

// Include database connection
include 'db_connect.php';

// Process form data when form is submitted
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Validate and sanitize input
    $activity_name = trim($_POST["activity_name"]);
    $course_id = intval($_POST["course_id"]);
    $activity_type = trim($_POST["activity_type"]);
    $activity_date = trim($_POST["activity_date"]);
    $activity_due = trim($_POST["activity_due"]);
    
    // Simple validation
    $error = false;
    
    if (empty($activity_name)) {
        $_SESSION['error_message'] = "Please enter an activity name.";
        $error = true;
    } elseif ($course_id <= 0) {
        $_SESSION['error_message'] = "Please select a valid course.";
        $error = true;
    } elseif (empty($activity_type)) {
        $_SESSION['error_message'] = "Please select an activity type.";
        $error = true;
    } elseif (empty($activity_date)) {
        $_SESSION['error_message'] = "Please enter an assigned date.";
        $error = true;
    } elseif (empty($activity_due)) {
        $_SESSION['error_message'] = "Please enter a due date.";
        $error = true;
    }
    
    // If validation passes, insert the activity
    if (!$error) {
        // Prepare an insert statement
        $sql = "INSERT INTO Activities (course_id, activity_name, activity_date, activity_due, activity_type) 
                VALUES (?, ?, ?, ?, ?)";
        
        if ($stmt = $conn->prepare($sql)) {
            // Bind variables to the prepared statement
            $stmt->bind_param("issss", $course_id, $activity_name, $activity_date, $activity_due, $activity_type);
            
            // Attempt to execute the prepared statement
            if ($stmt->execute()) {
                // Activity added successfully
                $_SESSION['success_message'] = "Activity added successfully.";
                header("location: admin_dashboard.php");
                exit();
            } else {
                $_SESSION['error_message'] = "Something went wrong. Please try again later. Error: " . $conn->error;
            }
            
            // Close statement
            $stmt->close();
        }
    }
    
    // If there was an error, redirect back to the admin dashboard
    header("location: admin_dashboard.php");
    exit();
}

// If not a POST request, redirect to admin dashboard
header("location: admin_dashboard.php");
exit();
?> 