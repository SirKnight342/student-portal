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

// Get all courses
$courses = [];
$sql = "SELECT c.*, i.instructor_name 
        FROM Courses c
        JOIN Instructor i ON c.instructor_id = i.id
        ORDER BY c.course_code ASC";

$result = $conn->query($sql);
if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $courses[] = $row;
    }
}

// Get all activities
$activities = [];
$sql = "SELECT a.*, c.course_name, c.course_code 
        FROM Activities a
        JOIN Courses c ON a.course_id = c.course_id
        ORDER BY a.activity_due ASC";

$result = $conn->query($sql);
if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $activities[] = $row;
    }
}

// Get student activities stats
$submission_stats = [];
$sql = "SELECT a.activity_id, a.activity_name, 
        COUNT(DISTINCT sa.student_id) AS submitted_count,
        (SELECT COUNT(*) FROM Student_Course sc WHERE sc.course_id = a.course_id) AS total_students
        FROM Activities a
        LEFT JOIN Student_Activity sa ON a.activity_id = sa.activity_id
        GROUP BY a.activity_id
        ORDER BY a.activity_due ASC";

$result = $conn->query($sql);
if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $submission_stats[$row['activity_id']] = [
            'submitted' => $row['submitted_count'],
            'total' => $row['total_students']
        ];
    }
}

// Get all students
$students = [];
$sql = "SELECT s.*, 
        (SELECT COUNT(*) FROM Student_Course WHERE student_id = s.id) AS enrolled_courses
        FROM Student s
        ORDER BY s.student_name ASC";

$result = $conn->query($sql);
if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $students[] = $row;
    }
}

// Get all instructors
$instructors = [];
$sql = "SELECT i.*, 
        (SELECT COUNT(*) FROM Courses WHERE instructor_id = i.id) AS courses_count
        FROM Instructor i
        ORDER BY i.instructor_name ASC";

$result = $conn->query($sql);
if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $instructors[] = $row;
    }
}

// Handle activity deletion if requested
if (isset($_GET['delete_activity']) && isset($_GET['id'])) {
    $activity_id = intval($_GET['id']);
    
    // First delete any submissions for this activity
    $sql = "DELETE FROM Student_Activity WHERE activity_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $activity_id);
    $stmt->execute();
    
    // Then delete the activity
    $sql = "DELETE FROM Activities WHERE activity_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $activity_id);
    
    if ($stmt->execute()) {
        $_SESSION['success_message'] = "Activity deleted successfully.";
    } else {
        $_SESSION['error_message'] = "Error deleting activity: " . $conn->error;
    }
    
    // Redirect to remove the GET parameters
    header("Location: admin_dashboard.php");
    exit;
}

$conn->close();
?>
 
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Student Portal</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Poppins', sans-serif;
        }
        
        body {
            background: #f0f2f5;
            color: #333;
        }
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }
        
        header {
            background: #fff;
            padding: 15px 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 20px;
        }
        
        .user-info {
            display: flex;
            align-items: center;
        }
        
        .user-info i {
            font-size: 30px;
            color: #4a6cf7;
            margin-right: 15px;
        }
        
        .user-details h2 {
            font-size: 18px;
            color: #333;
        }
        
        .user-details p {
            font-size: 14px;
            color: #666;
        }
        
        .nav-links a {
            text-decoration: none;
            color: #4a6cf7;
            margin-left: 15px;
            font-weight: 500;
        }
        
        .dashboard-grid {
            display: grid;
            grid-template-columns: 250px 1fr;
            gap: 20px;
        }
        
        .sidebar {
            background: #fff;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            padding: 20px;
        }
        
        .sidebar h3 {
            font-size: 16px;
            margin-bottom: 15px;
            padding-bottom: 10px;
            border-bottom: 1px solid #eee;
            color: #333;
        }
        
        .sidebar-menu {
            list-style: none;
        }
        
        .sidebar-menu li {
            margin-bottom: 10px;
        }
        
        .sidebar-menu a {
            display: flex;
            align-items: center;
            padding: 8px 10px;
            border-radius: 5px;
            text-decoration: none;
            color: #333;
            transition: all 0.3s ease;
        }
        
        .sidebar-menu a:hover, .sidebar-menu a.active {
            background: #f0f4ff;
            color: #4a6cf7;
        }
        
        .sidebar-menu i {
            margin-right: 10px;
            color: #4a6cf7;
        }
        
        .content-area {
            display: grid;
            grid-template-rows: auto 1fr;
            gap: 20px;
        }
        
        .tabs {
            display: flex;
            background: #fff;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            overflow: hidden;
        }
        
        .tab-button {
            flex: 1;
            padding: 15px;
            text-align: center;
            cursor: pointer;
            border: none;
            background: transparent;
            font-size: 14px;
            font-weight: 500;
            color: #333;
            transition: all 0.3s ease;
        }
        
        .tab-button:hover {
            background: #f0f4ff;
        }
        
        .tab-button.active {
            background: #4a6cf7;
            color: #fff;
        }
        
        .tab-content {
            display: none;
            background: #fff;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            padding: 20px;
        }
        
        .tab-content.active {
            display: block;
        }
        
        h2 {
            font-size: 18px;
            margin-bottom: 20px;
            color: #333;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
        }
        
        table th, table td {
            padding: 12px 15px;
            text-align: left;
            border-bottom: 1px solid #eee;
        }
        
        table th {
            font-weight: 600;
            color: #333;
            background: #f8f9fa;
        }
        
        .btn {
            display: inline-block;
            padding: 8px 12px;
            background: #4a6cf7;
            color: #fff;
            border-radius: 4px;
            text-decoration: none;
            font-size: 13px;
            transition: all 0.3s ease;
        }
        
        .btn:hover {
            background: #3a57d7;
        }
        
        .btn-sm {
            padding: 5px 10px;
            font-size: 12px;
        }
        
        .btn-warning {
            background: #ff9800;
        }
        
        .btn-warning:hover {
            background: #e68a00;
        }
        
        .btn-danger {
            background: #f44336;
        }
        
        .btn-danger:hover {
            background: #d32f2f;
        }
        
        .status-badge {
            display: inline-block;
            padding: 3px 8px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: 500;
        }
        
        .status-active {
            background: #e6f7e9;
            color: #4caf50;
        }
        
        .status-archived {
            background: #feeae9;
            color: #f44336;
        }
        
        .status-pending {
            background: #fff8e6;
            color: #ff9800;
        }
        
        .due-soon {
            color: #ff9800;
            font-weight: 500;
        }
        
        .overdue {
            color: #f44336;
            font-weight: 500;
        }
        
        .action-buttons {
            display: flex;
            gap: 5px;
        }
        
        .stats-card {
            background: #fff;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            padding: 20px;
            display: flex;
            align-items: center;
            margin-bottom: 20px;
        }
        
        .stats-icon {
            font-size: 30px;
            color: #4a6cf7;
            margin-right: 20px;
            background: #f0f4ff;
            width: 60px;
            height: 60px;
            display: flex;
            justify-content: center;
            align-items: center;
            border-radius: 50%;
        }
        
        .stats-info h3 {
            font-size: 24px;
            margin-bottom: 5px;
        }
        
        .stats-info p {
            font-size: 14px;
            color: #666;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        /* Modal styles */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            z-index: 1000;
            overflow: auto;
        }
        
        .modal-content {
            background: #fff;
            margin: 10% auto;
            padding: 20px;
            width: 60%;
            max-width: 500px;
            border-radius: 8px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        }
        
        .close-btn {
            float: right;
            font-size: 28px;
            font-weight: bold;
            cursor: pointer;
        }
        
        .close-btn:hover {
            color: #f44336;
        }
        
        .modal-header {
            padding-bottom: 15px;
            margin-bottom: 15px;
            border-bottom: 1px solid #eee;
        }
        
        .modal-header h3 {
            margin: 0;
            font-size: 18px;
        }
        
        .form-group {
            margin-bottom: 15px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: 500;
        }
        
        .form-control {
            width: 100%;
            padding: 8px 12px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 14px;
        }
        
        .alert {
            padding: 12px 15px;
            border-radius: 5px;
            margin-bottom: 20px;
            font-size: 14px;
        }
        
        .alert-success {
            background-color: #d4edda;
            border: 1px solid #c3e6cb;
            color: #155724;
        }
        
        .alert-danger {
            background-color: #f8d7da;
            border: 1px solid #f5c6cb;
            color: #721c24;
        }
        
        .badge {
            display: inline-block;
            padding: 3px 8px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: 500;
        }
        
        .badge-info {
            background: #e6f3ff;
            color: #2196f3;
        }
    </style>
</head>
<body>
    <div class="container">
        <header>
            <div class="user-info">
                <i class="fas fa-user-shield"></i>
                <div class="user-details">
                    <h2>Admin Dashboard</h2>
                    <p>Welcome, <?php echo htmlspecialchars($_SESSION["admin_name"]); ?></p>
                </div>
            </div>
            <div class="nav-links">
                <a href="admin_logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
            </div>
        </header>
        
        <div class="dashboard-grid">
            <div class="sidebar">
                <h3>Navigation</h3>
                <ul class="sidebar-menu">
                    <li><a href="#" class="active" onclick="openTab('dashboard')"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
                    <li><a href="#" onclick="openTab('courses')"><i class="fas fa-book"></i> Courses</a></li>
                    <li><a href="#" onclick="openTab('activities')"><i class="fas fa-clipboard-list"></i> Activities</a></li>
                    <li><a href="#" onclick="openTab('students')"><i class="fas fa-user-graduate"></i> Students</a></li>
                    <li><a href="#" onclick="openTab('instructors')"><i class="fas fa-chalkboard-teacher"></i> Instructors</a></li>
                </ul>
            </div>
            
            <div class="content-area">
                <div class="tabs">
                    <button class="tab-button active" onclick="openTab('dashboard')">Dashboard</button>
                    <button class="tab-button" onclick="openTab('courses')">Courses</button>
                    <button class="tab-button" onclick="openTab('activities')">Activities</button>
                    <button class="tab-button" onclick="openTab('students')">Students</button>
                    <button class="tab-button" onclick="openTab('instructors')">Instructors</button>
                </div>
                
                <!-- Dashboard Tab -->
                <div id="dashboard" class="tab-content active">
                    <h2>Dashboard Overview</h2>
                    
                    <div class="stats-grid">
                        <div class="stats-card">
                            <div class="stats-icon">
                                <i class="fas fa-book"></i>
                            </div>
                            <div class="stats-info">
                                <h3><?php echo count($courses); ?></h3>
                                <p>Total Courses</p>
                            </div>
                        </div>
                        
                        <div class="stats-card">
                            <div class="stats-icon">
                                <i class="fas fa-clipboard-list"></i>
                            </div>
                            <div class="stats-info">
                                <h3><?php echo count($activities); ?></h3>
                                <p>Total Activities</p>
                            </div>
                        </div>
                        
                        <div class="stats-card">
                            <div class="stats-icon">
                                <i class="fas fa-user-graduate"></i>
                            </div>
                            <div class="stats-info">
                                <h3><?php echo count($students); ?></h3>
                                <p>Enrolled Students</p>
                            </div>
                        </div>
                        
                        <div class="stats-card">
                            <div class="stats-icon">
                                <i class="fas fa-chalkboard-teacher"></i>
                            </div>
                            <div class="stats-info">
                                <h3><?php echo count($instructors); ?></h3>
                                <p>Instructors</p>
                            </div>
                        </div>
                    </div>
                    
                    <?php if (isset($_SESSION['success_message'])): ?>
                        <div class="alert alert-success">
                            <?php 
                            echo $_SESSION['success_message']; 
                            unset($_SESSION['success_message']);
                            ?>
                        </div>
                    <?php endif; ?>
                    
                    <?php if (isset($_SESSION['error_message'])): ?>
                        <div class="alert alert-danger">
                            <?php 
                            echo $_SESSION['error_message']; 
                            unset($_SESSION['error_message']);
                            ?>
                        </div>
                    <?php endif; ?>
                    
                    <h2>Recent Activities</h2>
                    <table>
                        <thead>
                            <tr>
                                <th>Activity</th>
                                <th>Course</th>
                                <th>Due Date</th>
                                <th>Submissions</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $recent_count = 0;
                            foreach ($activities as $activity): 
                                if ($recent_count >= 5) break;
                                $recent_count++;
                                
                                $due_date = strtotime($activity['activity_due']);
                                $today = time();
                                $date_class = '';
                                
                                if ($due_date < $today) {
                                    $date_class = 'overdue';
                                } elseif ($due_date - $today < 3 * 24 * 60 * 60) { // 3 days
                                    $date_class = 'due-soon';
                                }
                                
                                $submitted = isset($submission_stats[$activity['activity_id']]) ? $submission_stats[$activity['activity_id']]['submitted'] : 0;
                                $total = isset($submission_stats[$activity['activity_id']]) ? $submission_stats[$activity['activity_id']]['total'] : 0;
                            ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($activity['activity_name']); ?></td>
                                    <td><?php echo htmlspecialchars($activity['course_code']); ?></td>
                                    <td class="<?php echo $date_class; ?>"><?php echo date('M d, Y', strtotime($activity['activity_due'])); ?></td>
                                    <td><?php echo $submitted; ?> / <?php echo $total; ?></td>
                                    <td>
                                        <div class="action-buttons">
                                            <a href="#" class="btn btn-sm" onclick="editActivityDueDate(<?php echo $activity['activity_id']; ?>, '<?php echo $activity['activity_name']; ?>', '<?php echo $activity['activity_due']; ?>')">Edit Due Date</a>
                                            <a href="view_submissions.php?id=<?php echo $activity['activity_id']; ?>" class="btn btn-sm">View Submissions</a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            
                            <?php if ($recent_count === 0): ?>
                                <tr>
                                    <td colspan="5" style="text-align: center;">No activities found.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
                
                <!-- Courses Tab -->
                <div id="courses" class="tab-content">
                    <h2>Course Management</h2>
                    <p style="margin-bottom: 20px;">
                        <a href="#" class="btn" onclick="showAddCourseModal()"><i class="fas fa-plus"></i> Add New Course</a>
                    </p>
                    
                    <table>
                        <thead>
                            <tr>
                                <th>Course Code</th>
                                <th>Course Name</th>
                                <th>Instructor</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($courses as $course): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($course['course_code']); ?></td>
                                    <td><?php echo htmlspecialchars($course['course_name']); ?></td>
                                    <td><?php echo htmlspecialchars($course['instructor_name']); ?></td>
                                    <td>
                                        <span class="status-badge status-<?php echo $course['is_archived'] ? 'archived' : 'active'; ?>">
                                            <?php echo $course['is_archived'] ? 'Archived' : 'Active'; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="action-buttons">
                                            <a href="#" class="btn btn-sm">Edit</a>
                                            <a href="#" class="btn btn-sm btn-warning">View Activities</a>
                                            <a href="#" class="btn btn-sm btn-danger"><?php echo $course['is_archived'] ? 'Unarchive' : 'Archive'; ?></a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            
                            <?php if (empty($courses)): ?>
                                <tr>
                                    <td colspan="5" style="text-align: center;">No courses found.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
                
                <!-- Activities Tab -->
                <div id="activities" class="tab-content">
                    <h2>Activity Management</h2>
                    <p style="margin-bottom: 20px;">
                        <a href="#" class="btn" onclick="showAddActivityModal()"><i class="fas fa-plus"></i> Add New Activity</a>
                        <a href="#" class="btn btn-danger" onclick="confirmDeleteAllActivities()" style="margin-left: 10px;"><i class="fas fa-trash"></i> Delete All Activities</a>
                    </p>
                    
                    <table>
                        <thead>
                            <tr>
                                <th>Activity Name</th>
                                <th>Course</th>
                                <th>Type</th>
                                <th>Assigned Date</th>
                                <th>Due Date</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($activities as $activity): 
                                $due_date = strtotime($activity['activity_due']);
                                $today = time();
                                $date_class = '';
                                
                                if ($due_date < $today) {
                                    $date_class = 'overdue';
                                } elseif ($due_date - $today < 3 * 24 * 60 * 60) { // 3 days
                                    $date_class = 'due-soon';
                                }
                                
                                $submitted = isset($submission_stats[$activity['activity_id']]) ? $submission_stats[$activity['activity_id']]['submitted'] : 0;
                                $total = isset($submission_stats[$activity['activity_id']]) ? $submission_stats[$activity['activity_id']]['total'] : 0;
                            ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($activity['activity_name']); ?></td>
                                    <td><?php echo htmlspecialchars($activity['course_code'] . ' - ' . $activity['course_name']); ?></td>
                                    <td><?php echo ucfirst(htmlspecialchars($activity['activity_type'])); ?></td>
                                    <td><?php echo date('M d, Y', strtotime($activity['activity_date'])); ?></td>
                                    <td class="<?php echo $date_class; ?>"><?php echo date('M d, Y g:i A', strtotime($activity['activity_due'])); ?></td>
                                    <td>
                                        <div class="action-buttons">
                                            <a href="#" class="btn btn-sm" onclick="editActivityDueDate(<?php echo $activity['activity_id']; ?>, '<?php echo $activity['activity_name']; ?>', '<?php echo $activity['activity_due']; ?>')">Edit Due Date</a>
                                            <a href="view_submissions.php?id=<?php echo $activity['activity_id']; ?>" class="btn btn-sm">Submissions (<?php echo $submitted; ?>/<?php echo $total; ?>)</a>
                                            <a href="#" class="btn btn-sm btn-warning" onclick="editActivity(<?php echo $activity['activity_id']; ?>)">Edit</a>
                                            <a href="admin_dashboard.php?delete_activity=1&id=<?php echo $activity['activity_id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Are you sure you want to delete this activity? This will also delete all student submissions for this activity.')">Delete</a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            
                            <?php if (empty($activities)): ?>
                                <tr>
                                    <td colspan="6" style="text-align: center;">No activities found.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
                
                <!-- Students Tab -->
                <div id="students" class="tab-content">
                    <h2>Student Management</h2>
                    <p style="margin-bottom: 20px;">
                        <a href="#" class="btn" onclick="showAddStudentModal()"><i class="fas fa-plus"></i> Add New Student</a>
                    </p>
                    
                    <table>
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Age</th>
                                <th>Courses</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($students as $student): ?>
                                <tr>
                                    <td><?php echo $student['id']; ?></td>
                                    <td><?php echo htmlspecialchars($student['student_name']); ?></td>
                                    <td><?php echo htmlspecialchars($student['student_email']); ?></td>
                                    <td><?php echo $student['student_age']; ?></td>
                                    <td>
                                        <span class="badge badge-info"><?php echo $student['enrolled_courses']; ?> courses</span>
                                    </td>
                                    <td>
                                        <div class="action-buttons">
                                            <a href="#" class="btn btn-sm" onclick="viewStudentDetails(<?php echo $student['id']; ?>)">View Details</a>
                                            <a href="#" class="btn btn-sm btn-warning" onclick="editStudent(<?php echo $student['id']; ?>)">Edit</a>
                                            <a href="#" class="btn btn-sm btn-danger" onclick="deleteStudent(<?php echo $student['id']; ?>)">Delete</a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            
                            <?php if (empty($students)): ?>
                                <tr>
                                    <td colspan="6" style="text-align: center;">No students found.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
                
                <!-- Instructors Tab -->
                <div id="instructors" class="tab-content">
                    <h2>Instructor Management</h2>
                    <p style="margin-bottom: 20px;">
                        <a href="#" class="btn" onclick="showAddInstructorModal()"><i class="fas fa-plus"></i> Add New Instructor</a>
                    </p>
                    
                    <table>
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Courses</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($instructors as $instructor): ?>
                                <tr>
                                    <td><?php echo $instructor['id']; ?></td>
                                    <td><?php echo htmlspecialchars($instructor['instructor_name']); ?></td>
                                    <td><?php echo htmlspecialchars($instructor['instructor_email']); ?></td>
                                    <td>
                                        <span class="badge badge-info"><?php echo $instructor['courses_count']; ?> courses</span>
                                    </td>
                                    <td>
                                        <div class="action-buttons">
                                            <a href="#" class="btn btn-sm" onclick="viewInstructorCourses(<?php echo $instructor['id']; ?>)">View Courses</a>
                                            <a href="#" class="btn btn-sm btn-warning" onclick="editInstructor(<?php echo $instructor['id']; ?>)">Edit</a>
                                            <a href="#" class="btn btn-sm btn-danger" onclick="deleteInstructor(<?php echo $instructor['id']; ?>)">Delete</a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            
                            <?php if (empty($instructors)): ?>
                                <tr>
                                    <td colspan="5" style="text-align: center;">No instructors found.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Edit Activity Due Date Modal -->
    <div id="editDueDateModal" class="modal">
        <div class="modal-content">
            <span class="close-btn" onclick="closeModal('editDueDateModal')">&times;</span>
            <div class="modal-header">
                <h3>Edit Due Date</h3>
            </div>
            <form action="update_due_date.php" method="post">
                <input type="hidden" id="activity_id" name="activity_id">
                
                <div class="form-group">
                    <label for="activity_name">Activity Name:</label>
                    <input type="text" id="activity_name" class="form-control" readonly>
                </div>
                
                <div class="form-group">
                    <label for="current_due_date">Current Due Date:</label>
                    <input type="text" id="current_due_date" class="form-control" readonly>
                </div>
                
                <div class="form-group">
                    <label for="new_due_date">New Due Date:</label>
                    <input type="datetime-local" id="new_due_date" name="new_due_date" class="form-control" required>
                </div>
                
                <div class="form-group">
                    <button type="submit" class="btn">Update Due Date</button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Add Activity Modal -->
    <div id="addActivityModal" class="modal">
        <div class="modal-content">
            <span class="close-btn" onclick="closeModal('addActivityModal')">&times;</span>
            <div class="modal-header">
                <h3>Add New Activity</h3>
            </div>
            <form action="add_activity.php" method="post">
                <div class="form-group">
                    <label for="new_activity_name">Activity Name:</label>
                    <input type="text" id="new_activity_name" name="activity_name" class="form-control" required>
                </div>
                
                <div class="form-group">
                    <label for="new_activity_course">Course:</label>
                    <select id="new_activity_course" name="course_id" class="form-control" required>
                        <option value="">Select a Course</option>
                        <?php foreach ($courses as $course): ?>
                            <option value="<?php echo $course['course_id']; ?>">
                                <?php echo htmlspecialchars($course['course_code'] . ' - ' . $course['course_name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="new_activity_type">Activity Type:</label>
                    <select id="new_activity_type" name="activity_type" class="form-control" required>
                        <option value="assignment">Assignment</option>
                        <option value="quiz">Quiz</option>
                        <option value="project">Project</option>
                        <option value="exam">Exam</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="new_activity_date">Assigned Date:</label>
                    <input type="datetime-local" id="new_activity_date" name="activity_date" class="form-control" required>
                </div>
                
                <div class="form-group">
                    <label for="new_activity_due">Due Date:</label>
                    <input type="datetime-local" id="new_activity_due" name="activity_due" class="form-control" required>
                </div>
                
                <div class="form-group">
                    <button type="submit" class="btn">Add Activity</button>
                </div>
            </form>
        </div>
    </div>
    
    <script>
        function openTab(tabName) {
            // Hide all tab contents
            const tabContents = document.getElementsByClassName('tab-content');
            for (let i = 0; i < tabContents.length; i++) {
                tabContents[i].classList.remove('active');
            }
            
            // Deactivate all tab buttons
            const tabButtons = document.getElementsByClassName('tab-button');
            for (let i = 0; i < tabButtons.length; i++) {
                tabButtons[i].classList.remove('active');
            }
            
            // Deactivate all sidebar menu items
            const sidebarMenuItems = document.querySelectorAll('.sidebar-menu a');
            for (let i = 0; i < sidebarMenuItems.length; i++) {
                sidebarMenuItems[i].classList.remove('active');
            }
            
            // Show the selected tab content
            document.getElementById(tabName).classList.add('active');
            
            // Activate the corresponding tab button
            document.querySelector(`.tab-button[onclick="openTab('${tabName}')"]`).classList.add('active');
            
            // Activate the corresponding sidebar menu item
            document.querySelector(`.sidebar-menu a[onclick="openTab('${tabName}')"]`).classList.add('active');
        }
        
        // Modal functions
        function editActivityDueDate(activityId, activityName, dueDate) {
            document.getElementById('activity_id').value = activityId;
            document.getElementById('activity_name').value = activityName;
            
            // Format the due date for display
            const formattedDate = new Date(dueDate).toLocaleString();
            document.getElementById('current_due_date').value = formattedDate;
            
            // Format the due date for datetime-local input
            const dateObj = new Date(dueDate);
            const year = dateObj.getFullYear();
            const month = String(dateObj.getMonth() + 1).padStart(2, '0');
            const day = String(dateObj.getDate()).padStart(2, '0');
            const hours = String(dateObj.getHours()).padStart(2, '0');
            const minutes = String(dateObj.getMinutes()).padStart(2, '0');
            
            document.getElementById('new_due_date').value = `${year}-${month}-${day}T${hours}:${minutes}`;
            
            // Show the modal
            document.getElementById('editDueDateModal').style.display = 'block';
        }
        
        function confirmDeleteAllActivities() {
            if (confirm('WARNING: Are you sure you want to delete ALL activities? This will also delete ALL student submissions for these activities. This action CANNOT be undone!')) {
                if (confirm('Please confirm again: Delete ALL activities and submissions?')) {
                    window.location.href = 'delete_all_activities.php';
                }
            }
        }
        
        function showAddActivityModal() {
            // Set default dates
            const now = new Date();
            const year = now.getFullYear();
            const month = String(now.getMonth() + 1).padStart(2, '0');
            const day = String(now.getDate()).padStart(2, '0');
            const hours = String(now.getHours()).padStart(2, '0');
            const minutes = String(now.getMinutes()).padStart(2, '0');
            
            document.getElementById('new_activity_date').value = `${year}-${month}-${day}T${hours}:${minutes}`;
            
            // Set due date to one week from now
            const dueDate = new Date();
            dueDate.setDate(dueDate.getDate() + 7);
            const dueYear = dueDate.getFullYear();
            const dueMonth = String(dueDate.getMonth() + 1).padStart(2, '0');
            const dueDay = String(dueDate.getDate()).padStart(2, '0');
            
            document.getElementById('new_activity_due').value = `${dueYear}-${dueMonth}-${dueDay}T${hours}:${minutes}`;
            
            // Show the modal
            document.getElementById('addActivityModal').style.display = 'block';
        }
        
        function closeModal(modalId) {
            document.getElementById(modalId).style.display = 'none';
        }
        
        // Show edit and delete confirmation dialogs
        function editActivity(activityId) {
            // This would open a modal with form to edit the activity
            alert('Edit activity ' + activityId + ' (Not implemented in this demo)');
        }
        
        function viewStudentDetails(studentId) {
            // This would open a modal with student details
            alert('View student ' + studentId + ' details (Not implemented in this demo)');
        }
        
        function editStudent(studentId) {
            // This would open a modal with form to edit the student
            alert('Edit student ' + studentId + ' (Not implemented in this demo)');
        }
        
        function deleteStudent(studentId) {
            if (confirm('Are you sure you want to delete this student? This cannot be undone.')) {
                alert('Delete student ' + studentId + ' (Not implemented in this demo)');
            }
        }
        
        function viewInstructorCourses(instructorId) {
            // This would open a modal with instructor's courses
            alert('View instructor ' + instructorId + ' courses (Not implemented in this demo)');
        }
        
        function editInstructor(instructorId) {
            // This would open a modal with form to edit the instructor
            alert('Edit instructor ' + instructorId + ' (Not implemented in this demo)');
        }
        
        function deleteInstructor(instructorId) {
            if (confirm('Are you sure you want to delete this instructor? This cannot be undone.')) {
                alert('Delete instructor ' + instructorId + ' (Not implemented in this demo)');
            }
        }
        
        function showAddStudentModal() {
            alert('Add student functionality (Not implemented in this demo)');
        }
        
        function showAddInstructorModal() {
            alert('Add instructor functionality (Not implemented in this demo)');
        }
        
        // Close modal when clicking outside of it
        window.onclick = function(event) {
            if (event.target.classList.contains('modal')) {
                event.target.style.display = 'none';
            }
        }
    </script>
</body>
</html> 