<?php
session_start();
require_once 'config/db_connect.php';

// Check if user is logged in and is an admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

// Process delete requests
if (isset($_POST['delete_student'])) {
    $student_id = $_POST['student_id'];
    
    // First delete enrollments
    $stmt = $conn->prepare("DELETE FROM enrollments WHERE student_id = ?");
    $stmt->bind_param("i", $student_id);
    $stmt->execute();
    
    // Then delete submissions
    $stmt = $conn->prepare("DELETE FROM submissions WHERE student_id = ?");
    $stmt->bind_param("i", $student_id);
    $stmt->execute();
    
    // Finally delete the student
    $stmt = $conn->prepare("DELETE FROM users WHERE user_id = ?");
    $stmt->bind_param("i", $student_id);
    $stmt->execute();
    
    $_SESSION['message'] = "Student deleted successfully";
    header("Location: admin_students_instructors.php");
    exit();
}

if (isset($_POST['delete_instructor'])) {
    $instructor_id = $_POST['instructor_id'];
    
    // First check if instructor has any courses
    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM courses WHERE instructor_id = ?");
    $stmt->bind_param("i", $instructor_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    
    if ($row['count'] > 0) {
        $_SESSION['error'] = "Cannot delete instructor with assigned courses. Reassign courses first.";
    } else {
        // Delete the instructor
        $stmt = $conn->prepare("DELETE FROM users WHERE user_id = ?");
        $stmt->bind_param("i", $instructor_id);
        $stmt->execute();
        
        $_SESSION['message'] = "Instructor deleted successfully";
    }
    
    header("Location: admin_students_instructors.php");
    exit();
}

// Fetch all students with enrollment counts
$sql_students = "SELECT u.user_id, u.name, u.email, COUNT(e.enrollment_id) as enrolled_courses
                FROM users u
                LEFT JOIN enrollments e ON u.user_id = e.student_id
                WHERE u.role = 'student'
                GROUP BY u.user_id
                ORDER BY u.name";
$result_students = $conn->query($sql_students);

// Fetch all instructors with course counts
$sql_instructors = "SELECT u.user_id, u.name, u.email, COUNT(c.course_id) as courses_teaching
                   FROM users u
                   LEFT JOIN courses c ON u.user_id = c.instructor_id
                   WHERE u.role = 'instructor'
                   GROUP BY u.user_id
                   ORDER BY u.name";
$result_instructors = $conn->query($sql_instructors);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - Students & Instructors</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .card {
            margin-bottom: 20px;
        }
        .action-buttons .btn {
            margin-right: 5px;
        }
    </style>
</head>
<body>
    <?php include 'includes/navbar.php'; ?>
    
    <div class="container mt-4">
        <?php if (isset($_SESSION['message'])): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <?php 
                echo $_SESSION['message']; 
                unset($_SESSION['message']);
                ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>
        
        <?php if (isset($_SESSION['error'])): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <?php 
                echo $_SESSION['error']; 
                unset($_SESSION['error']);
                ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>
        
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1>Manage Students & Instructors</h1>
            <div>
                <a href="admin_dashboard.php" class="btn btn-outline-primary me-2">
                    <i class="fas fa-arrow-left"></i> Back to Dashboard
                </a>
                <button class="btn btn-success me-2" data-bs-toggle="modal" data-bs-target="#addStudentModal">
                    <i class="fas fa-plus"></i> Add Student
                </button>
                <button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#addInstructorModal">
                    <i class="fas fa-plus"></i> Add Instructor
                </button>
            </div>
        </div>
        
        <!-- Students Section -->
        <div class="card">
            <div class="card-header bg-primary text-white">
                <h3><i class="fas fa-user-graduate"></i> Students</h3>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped table-hover">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Enrolled Courses</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($result_students->num_rows > 0): ?>
                                <?php while ($student = $result_students->fetch_assoc()): ?>
                                    <tr>
                                        <td><?php echo $student['user_id']; ?></td>
                                        <td><?php echo htmlspecialchars($student['name']); ?></td>
                                        <td><?php echo htmlspecialchars($student['email']); ?></td>
                                        <td><?php echo $student['enrolled_courses']; ?></td>
                                        <td class="action-buttons">
                                            <a href="view_student.php?id=<?php echo $student['user_id']; ?>" class="btn btn-sm btn-info">
                                                <i class="fas fa-eye"></i> View
                                            </a>
                                            <a href="edit_user.php?id=<?php echo $student['user_id']; ?>" class="btn btn-sm btn-warning">
                                                <i class="fas fa-edit"></i> Edit
                                            </a>
                                            <button class="btn btn-sm btn-danger" 
                                                    data-bs-toggle="modal" 
                                                    data-bs-target="#deleteStudentModal" 
                                                    data-student-id="<?php echo $student['user_id']; ?>"
                                                    data-student-name="<?php echo htmlspecialchars($student['name']); ?>">
                                                <i class="fas fa-trash"></i> Delete
                                            </button>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="5" class="text-center">No students found</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        
        <!-- Instructors Section -->
        <div class="card">
            <div class="card-header bg-info text-white">
                <h3><i class="fas fa-chalkboard-teacher"></i> Instructors</h3>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped table-hover">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Courses Teaching</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($result_instructors->num_rows > 0): ?>
                                <?php while ($instructor = $result_instructors->fetch_assoc()): ?>
                                    <tr>
                                        <td><?php echo $instructor['user_id']; ?></td>
                                        <td><?php echo htmlspecialchars($instructor['name']); ?></td>
                                        <td><?php echo htmlspecialchars($instructor['email']); ?></td>
                                        <td><?php echo $instructor['courses_teaching']; ?></td>
                                        <td class="action-buttons">
                                            <a href="view_instructor.php?id=<?php echo $instructor['user_id']; ?>" class="btn btn-sm btn-info">
                                                <i class="fas fa-eye"></i> View
                                            </a>
                                            <a href="edit_user.php?id=<?php echo $instructor['user_id']; ?>" class="btn btn-sm btn-warning">
                                                <i class="fas fa-edit"></i> Edit
                                            </a>
                                            <button class="btn btn-sm btn-danger" 
                                                    data-bs-toggle="modal" 
                                                    data-bs-target="#deleteInstructorModal" 
                                                    data-instructor-id="<?php echo $instructor['user_id']; ?>"
                                                    data-instructor-name="<?php echo htmlspecialchars($instructor['name']); ?>">
                                                <i class="fas fa-trash"></i> Delete
                                            </button>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="5" class="text-center">No instructors found</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Delete Student Modal -->
    <div class="modal fade" id="deleteStudentModal" tabindex="-1" aria-labelledby="deleteStudentModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title" id="deleteStudentModalLabel">Confirm Delete</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p>Are you sure you want to delete the student <span id="studentName"></span>?</p>
                    <p class="text-danger">This will also delete all enrollments and submissions for this student!</p>
                </div>
                <div class="modal-footer">
                    <form action="" method="POST">
                        <input type="hidden" name="student_id" id="studentIdInput">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="delete_student" class="btn btn-danger">Delete</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Delete Instructor Modal -->
    <div class="modal fade" id="deleteInstructorModal" tabindex="-1" aria-labelledby="deleteInstructorModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title" id="deleteInstructorModalLabel">Confirm Delete</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p>Are you sure you want to delete the instructor <span id="instructorName"></span>?</p>
                    <p class="text-danger">You cannot delete an instructor who has courses assigned.</p>
                </div>
                <div class="modal-footer">
                    <form action="" method="POST">
                        <input type="hidden" name="instructor_id" id="instructorIdInput">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="delete_instructor" class="btn btn-danger">Delete</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Add Student Modal -->
    <div class="modal fade" id="addStudentModal" tabindex="-1" aria-labelledby="addStudentModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-success text-white">
                    <h5 class="modal-title" id="addStudentModalLabel">Add New Student</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form action="add_user.php" method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="role" value="student">
                        <div class="mb-3">
                            <label for="studentName" class="form-label">Full Name</label>
                            <input type="text" class="form-control" id="studentName" name="name" required>
                        </div>
                        <div class="mb-3">
                            <label for="studentEmail" class="form-label">Email</label>
                            <input type="email" class="form-control" id="studentEmail" name="email" required>
                        </div>
                        <div class="mb-3">
                            <label for="studentPassword" class="form-label">Password</label>
                            <input type="password" class="form-control" id="studentPassword" name="password" required>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-success">Add Student</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Add Instructor Modal -->
    <div class="modal fade" id="addInstructorModal" tabindex="-1" aria-labelledby="addInstructorModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-success text-white">
                    <h5 class="modal-title" id="addInstructorModalLabel">Add New Instructor</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form action="add_user.php" method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="role" value="instructor">
                        <div class="mb-3">
                            <label for="instructorName" class="form-label">Full Name</label>
                            <input type="text" class="form-control" id="instructorName" name="name" required>
                        </div>
                        <div class="mb-3">
                            <label for="instructorEmail" class="form-label">Email</label>
                            <input type="email" class="form-control" id="instructorEmail" name="email" required>
                        </div>
                        <div class="mb-3">
                            <label for="instructorPassword" class="form-label">Password</label>
                            <input type="password" class="form-control" id="instructorPassword" name="password" required>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-success">Add Instructor</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Set up the delete student modal
        const deleteStudentModal = document.getElementById('deleteStudentModal');
        if (deleteStudentModal) {
            deleteStudentModal.addEventListener('show.bs.modal', function (event) {
                const button = event.relatedTarget;
                const studentId = button.getAttribute('data-student-id');
                const studentName = button.getAttribute('data-student-name');
                
                document.getElementById('studentName').textContent = studentName;
                document.getElementById('studentIdInput').value = studentId;
            });
        }
        
        // Set up the delete instructor modal
        const deleteInstructorModal = document.getElementById('deleteInstructorModal');
        if (deleteInstructorModal) {
            deleteInstructorModal.addEventListener('show.bs.modal', function (event) {
                const button = event.relatedTarget;
                const instructorId = button.getAttribute('data-instructor-id');
                const instructorName = button.getAttribute('data-instructor-name');
                
                document.getElementById('instructorName').textContent = instructorName;
                document.getElementById('instructorIdInput').value = instructorId;
            });
        }
    </script>
</body>
</html> 