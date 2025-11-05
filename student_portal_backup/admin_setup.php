<?php
// Include database connection
include 'db_connect.php';

echo "<h2>Creating Admin Table and Default Account</h2>";

// Create Admin table
$sql_admin = "CREATE TABLE IF NOT EXISTS Admin (
    id INT NOT NULL AUTO_INCREMENT,
    admin_name VARCHAR(100) NOT NULL,
    admin_email VARCHAR(100) NOT NULL UNIQUE,
    admin_password VARCHAR(255) NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id)
)";

if ($conn->query($sql_admin) === TRUE) {
    echo "<p>✓ Table <strong>Admin</strong> created successfully</p>";
} else {
    echo "<p>✗ Error creating table Admin: " . $conn->error . "</p>";
    exit;
}

// Check if admin already exists
$sql = "SELECT * FROM Admin WHERE admin_email = 'admin@example.com'";
$result = $conn->query($sql);
if ($result->num_rows > 0) {
    echo "<p>✓ Admin account already exists</p>";
} else {
    // Create default admin account
    $admin_name = "System Administrator";
    $admin_email = "admin@example.com";
    $admin_password = "admin123"; // In a production system, this should be hashed
    
    $sql = "INSERT INTO Admin (admin_name, admin_email, admin_password) 
            VALUES (?, ?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("sss", $admin_name, $admin_email, $admin_password);
    
    if ($stmt->execute()) {
        echo "<p>✓ Default admin account created</p>";
        echo "<div style='background-color: #e8f5e9; padding: 10px; margin: 10px 0; border-radius: 5px;'>";
        echo "<p><strong>Admin Login Credentials:</strong></p>";
        echo "<p>Email: $admin_email</p>";
        echo "<p>Password: $admin_password</p>";
        echo "<p style='color: red;'><strong>Important:</strong> Please change this password immediately after your first login.</p>";
        echo "</div>";
    } else {
        echo "<p>✗ Error creating admin account: " . $stmt->error . "</p>";
    }
    
    $stmt->close();
}

// Add file_path and file_name columns to Student_Activity table if they don't exist
$result = $conn->query("SHOW COLUMNS FROM Student_Activity LIKE 'file_path'");
if ($result->num_rows == 0) {
    $sql = "ALTER TABLE Student_Activity ADD COLUMN file_path VARCHAR(255) AFTER grade";
    if ($conn->query($sql) === TRUE) {
        echo "<p>✓ Added file_path column to Student_Activity table</p>";
    } else {
        echo "<p>✗ Error adding file_path column: " . $conn->error . "</p>";
    }
}

$result = $conn->query("SHOW COLUMNS FROM Student_Activity LIKE 'file_name'");
if ($result->num_rows == 0) {
    $sql = "ALTER TABLE Student_Activity ADD COLUMN file_name VARCHAR(255) AFTER file_path";
    if ($conn->query($sql) === TRUE) {
        echo "<p>✓ Added file_name column to Student_Activity table</p>";
    } else {
        echo "<p>✗ Error adding file_name column: " . $conn->error . "</p>";
    }
}

$result = $conn->query("SHOW COLUMNS FROM Student_Activity LIKE 'submission_text'");
if ($result->num_rows == 0) {
    $sql = "ALTER TABLE Student_Activity ADD COLUMN submission_text TEXT AFTER status";
    if ($conn->query($sql) === TRUE) {
        echo "<p>✓ Added submission_text column to Student_Activity table</p>";
    } else {
        echo "<p>✗ Error adding submission_text column: " . $conn->error . "</p>";
    }
}

$result = $conn->query("SHOW COLUMNS FROM Student_Activity LIKE 'feedback'");
if ($result->num_rows == 0) {
    $sql = "ALTER TABLE Student_Activity ADD COLUMN feedback TEXT AFTER grade";
    if ($conn->query($sql) === TRUE) {
        echo "<p>✓ Added feedback column to Student_Activity table</p>";
    } else {
        echo "<p>✗ Error adding feedback column: " . $conn->error . "</p>";
    }
}

$conn->close();

echo "<p>Setup complete. <a href='admin_login.php'>Go to Admin Login</a></p>";
?> 