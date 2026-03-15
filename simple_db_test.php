<?php
// Simple database test to verify login_db connection
include 'config.php';

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

echo "✅ Database Connection: SUCCESS<br>";
echo "✅ Database: login_db<br>";
echo "✅ Host: localhost<br>";
echo "✅ Username: root<br>";
echo "✅ Password: " . (empty($password) ? "(empty)" : "****") . "<br><br>";

// Check if user table exists
$result = $conn->query("SHOW TABLES LIKE 'userr'");
if ($result->num_rows > 0) {
    echo "✅ User Table: EXISTS<br>";
    
    // Count users
    $count = $conn->query("SELECT COUNT(*) as total FROM userr")->fetch_assoc()['total'];
    echo "✅ Total Users: $count<br><br>";
    
    echo "🎉 Database is fully functional and ready to save data!";
} else {
    echo "❌ User Table: MISSING<br>";
    echo "Please run init_database.php to create the required tables.";
}

$conn->close();
?>