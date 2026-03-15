<?php
// Simple database connection test
echo "<!DOCTYPE html>
<html lang='en'>
<head>
    <meta charset='UTF-8'>
    <meta name='viewport' content='width=device-width, initial-scale=1.0'>
    <title>Database Connection Test</title>
    <style>
        body { font-family: Arial, sans-serif; max-width: 800px; margin: 0 auto; padding: 20px; background: #1a1a1a; color: #fff; }
        .container { background: #2d2d2d; padding: 20px; border-radius: 10px; border: 1px solid #444; }
        h1 { color: #f1c40f; text-align: center; }
        .status-box { padding: 15px; border-radius: 5px; margin: 10px 0; }
        .success { background: #2d3d3d; color: #2ecc71; border-left: 4px solid #2ecc71; }
        .error { background: #3d2d2d; color: #e74c3c; border-left: 4px solid #e74c3c; }
        .info { background: #2d3d4d; color: #3498db; border-left: 4px solid #3498db; }
        table { width: 100%; border-collapse: collapse; margin: 15px 0; }
        th, td { border: 1px solid #555; padding: 8px; text-align: left; }
        th { background: #3d3d3d; }
        tr:nth-child(even) { background: #333; }
        .btn { background: #3498db; color: white; border: none; padding: 10px 20px; border-radius: 5px; cursor: pointer; text-decoration: none; display: inline-block; margin: 10px 5px; }
        .btn:hover { background: #2980b9; }
    </style>
</head>
<body>
    <div class='container'>
        <h1>🧪 Database Connection Test</h1>
        <p style='text-align: center; color: #888;'>Testing connection to login_db database</p>";

// Test database connection
include 'config.php';

if ($conn->connect_error) {
    echo "<div class='error'>
        <h2>❌ Database Connection Failed</h2>
        <p>Error: " . $conn->connect_error . "</p>
    </div>";
    exit();
}

echo "<div class='success'>
    <h2>✅ Database Connection Successful</h2>
    <p>Connected to: login_db</p>
    <p>Host: localhost</p>
    <p>Username: root</p>
    <p>Password: " . (empty($password) ? "(empty)" : "****") . "</p>
</div>";

// Test if user table exists
$result = $conn->query("SHOW TABLES LIKE 'userr'");
if ($result->num_rows > 0) {
    echo "<div class='success'>
        <h3>✅ User Table Exists</h3>
    </div>";
    
    // Show table structure
    echo "<h3>📊 Table Structure</h3>";
    $res = $conn->query("SHOW COLUMNS FROM userr");
    echo "<table>
        <tr><th>Column Name</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th></tr>";
    
    while ($row = $res->fetch_assoc()) {
        echo "<tr>
            <td>{$row['Field']}</td>
            <td>{$row['Type']}</td>
            <td>{$row['Null']}</td>
            <td>{$row['Key']}</td>
            <td>{$row['Default']}</td>
            <td>{$row['Extra']}</td>
        </tr>";
    }
    echo "</table>";
    
    // Test data operations
    echo "<h3>🧪 Testing Data Operations</h3>";
    
    // Get current user count
    $user_count = $conn->query("SELECT COUNT(*) as count FROM userr")->fetch_assoc()['count'];
    echo "<div class='info'>Current users in database: $user_count</div>";
    
    // Test insert operation
    $test_username = "test_user_" . time();
    $test_password = password_hash("test123", PASSWORD_DEFAULT);
    $test_email = "test@example.com";
    
    $stmt = $conn->prepare("INSERT INTO userr (username, password, email) VALUES (?, ?, ?)");
    $stmt->bind_param("sss", $test_username, $test_password, $test_email);
    
    if ($stmt->execute()) {
        echo "<div class='success'>
            <h4>✅ Test User Created Successfully</h4>
            <p>Username: $test_username</p>
        </div>";
        
        // Test retrieve operation
        $stmt = $conn->prepare("SELECT id, username, email, created_at FROM userr WHERE username = ?");
        $stmt->bind_param("s", $test_username);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $user = $result->fetch_assoc();
            echo "<div class='success'>
                <h4>✅ User Retrieved Successfully</h4>
                <p>ID: {$user['id']}</p>
                <p>Username: {$user['username']}</p>
                <p>Email: {$user['email']}</p>
                <p>Created: {$user['created_at']}</p>
            </div>";
            
            // Test update operation
            $new_email = "updated_test@example.com";
            $stmt = $conn->prepare("UPDATE userr SET email = ? WHERE username = ?");
            $stmt->bind_param("ss", $new_email, $test_username);
            
            if ($stmt->execute()) {
                echo "<div class='success'>
                    <h4>✅ User Updated Successfully</h4>
                    <p>Email updated to: $new_email</p>
                </div>";
            } else {
                echo "<div class='error'>
                    <h4>❌ Failed to Update User</h4>
                    <p>Error: " . $stmt->error . "</p>
                </div>";
            }
            
        } else {
            echo "<div class='error'>
                <h4>❌ Failed to Retrieve Test User</h4>
            </div>";
        }
        
        // Clean up test user
        $stmt = $conn->prepare("DELETE FROM userr WHERE username = ?");
        $stmt->bind_param("s", $test_username);
        if ($stmt->execute()) {
            echo "<div class='success'>
                <h4>✅ Test User Cleaned Up</h4>
                <p>Test data removed from database</p>
            </div>";
        } else {
            echo "<div class='error'>
                <h4>❌ Failed to Clean Up Test User</h4>
                <p>Error: " . $stmt->error . "</p>
            </div>";
        }
        
    } else {
        echo "<div class='error'>
            <h4>❌ Failed to Create Test User</h4>
            <p>Error: " . $stmt->error . "</p>
        </div>";
    }
    
} else {
    echo "<div class='error'>
        <h3>❌ User Table Does Not Exist</h3>
        <p>The 'userr' table is missing from the database.</p>
    </div>";
    
    echo "<div style='text-align: center; margin-top: 20px;'>
        <a href='init_database.php' class='btn'>Initialize Database</a>
    </div>";
}

$conn->close();

echo "<div style='text-align: center; margin-top: 30px;'>
    <a href='index.php' class='btn'>Return to Game</a>
    <a href='test_leaderboard.php' class='btn'>Test Leaderboard</a>
    <a href='config.php' class='btn'>View config.php</a>
</div>
</div>
</body>
</html>";
?>