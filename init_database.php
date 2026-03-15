<?php
// Database initialization script
$host = "localhost";
$username = "root";
$password = "";

echo "<!DOCTYPE html>
<html lang='en'>
<head>
    <meta charset='UTF-8'>
    <meta name='viewport' content='width=device-width, initial-scale=1.0'>
    <title>Database Initialization</title>
    <style>
        body { font-family: Arial, sans-serif; max-width: 800px; margin: 0 auto; padding: 20px; background: #1a1a1a; color: #fff; }
        .container { background: #2d2d2d; padding: 20px; border-radius: 10px; border: 1px solid #444; }
        h1 { color: #f1c40f; text-align: center; }
        h2 { color: #3498db; border-bottom: 2px solid #3498db; padding-bottom: 10px; }
        .status-box { padding: 15px; border-radius: 5px; margin: 10px 0; }
        .success { background: #2d3d3d; color: #2ecc71; border-left: 4px solid #2ecc71; }
        .error { background: #3d2d2d; color: #e74c3c; border-left: 4px solid #e74c3c; }
        .info { background: #2d3d4d; color: #3498db; border-left: 4px solid #3498db; }
        .btn { background: #3498db; color: white; border: none; padding: 10px 20px; border-radius: 5px; cursor: pointer; text-decoration: none; display: inline-block; margin: 10px 5px; }
        .btn:hover { background: #2980b9; }
        table { width: 100%; border-collapse: collapse; margin: 15px 0; }
        th, td { border: 1px solid #555; padding: 8px; text-align: left; }
        th { background: #3d3d3d; }
        tr:nth-child(even) { background: #333; }
    </style>
</head>
<body>
    <div class='container'>
        <h1>🗄️ Database Initialization</h1>
        <p style='text-align: center; color: #888;'>This script will create the login_db database and user table if they don't exist.</p>";

// Connect to MySQL server (without selecting database)
$conn = new mysqli($host, $username, $password);

if ($conn->connect_error) {
    echo "<div class='error'>
        <h2>❌ MySQL Connection Failed</h2>
        <p>Error: " . $conn->connect_error . "</p>
    </div>";
    exit();
}

echo "<div class='info'>
    <h3>✅ Connected to MySQL Server</h3>
    <p>Host: $host</p>
    <p>Username: $username</p>
    <p>Password: " . (empty($password) ? "(empty)" : "****") . "</p>
</div>";

// Check if login_db database exists
$dbname = "login_db";
$result = $conn->query("SHOW DATABASES LIKE '$dbname'");

if ($result->num_rows > 0) {
    echo "<div class='success'>
        <h3>✅ Database '$dbname' Already Exists</h3>
    </div>";
} else {
    echo "<div class='info'>
        <h3>🏗️ Creating Database '$dbname'</h3>
    </div>";
    
    if ($conn->query("CREATE DATABASE $dbname") === TRUE) {
        echo "<div class='success'>
            <h3>✅ Database Created Successfully</h3>
        </div>";
    } else {
        echo "<div class='error'>
            <h3>❌ Failed to Create Database</h3>
            <p>Error: " . $conn->error . "</p>
        </div>";
        $conn->close();
        exit();
    }
}

// Select the database
$conn->select_db($dbname);

// Check if user table exists
$result = $conn->query("SHOW TABLES LIKE 'userr'");

if ($result->num_rows > 0) {
    echo "<div class='success'>
        <h3>✅ Table 'userr' Already Exists</h3>
    </div>";
    
    // Show current table structure
    echo "<h2>📊 Current Table Structure</h2>";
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
} else {
    echo "<div class='info'>
        <h3>🏗️ Creating Table 'user'</h3>
    </div>";
    
    // Create user table with proper structure
    $sql = "CREATE TABLE userr (
        id INT AUTO_INCREMENT PRIMARY KEY,
        username VARCHAR(50) NOT NULL UNIQUE,
        password VARCHAR(255) NOT NULL,
        email VARCHAR(100),
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        total_correct INT NOT NULL DEFAULT 0,
        total_wrong INT NOT NULL DEFAULT 0,
        total_scores INT NOT NULL DEFAULT 0,
        rank_score INT NOT NULL DEFAULT 0,
        recent_matches TEXT NOT NULL DEFAULT '[]',
        avatar_seed VARCHAR(100) NOT NULL DEFAULT 'Felix',
        INDEX idx_username (username),
        INDEX idx_total_scores (total_scores),
        INDEX idx_rank_score (rank_score)
    )";
    
    if ($conn->query($sql) === TRUE) {
        echo "<div class='success'>
            <h3>✅ Table 'user' Created Successfully</h3>
        </div>";
        
        // Show new table structure
        echo "<h2>📊 New Table Structure</h2>";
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
    } else {
        echo "<div class='error'>
            <h3>❌ Failed to Create Table</h3>
            <p>Error: " . $conn->error . "</p>
        </div>";
    }
}

// Test the connection with the config.php settings
echo "<h2>🧪 Testing Connection with config.php Settings</h2>";
include 'config.php';

if ($conn->connect_error) {
    echo "<div class='error'>
        <h3>❌ Connection Test Failed</h3>
        <p>Error: " . $conn->connect_error . "</p>
    </div>";
} else {
    echo "<div class='success'>
        <h3>✅ Connection Test Successful</h3>
        <p>The config.php settings work correctly!</p>
    </div>";
    
    // Test if we can insert and retrieve data
    echo "<h2>🧪 Testing Data Operations</h2>";
    
    // Insert test user
    $test_username = "test_user_" . time();
    $test_password = password_hash("test123", PASSWORD_DEFAULT);
    
    $stmt = $conn->prepare("INSERT INTO userr (username, password, email) VALUES (?, ?, ?)");
    $stmt->bind_param("sss", $test_username, $test_password, "test@example.com");
    
    if ($stmt->execute()) {
        echo "<div class='success'>
            <h3>✅ Test User Created</h3>
            <p>Username: $test_username</p>
        </div>";
        
        // Retrieve the user
        $stmt = $conn->prepare("SELECT * FROM userr WHERE username = ?");
        $stmt->bind_param("s", $test_username);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            echo "<div class='success'>
                <h3>✅ User Retrieved Successfully</h3>
                <p>Data can be saved and retrieved properly!</p>
            </div>";
        } else {
            echo "<div class='error'>
                <h3>❌ Failed to Retrieve User</h3>
            </div>";
        }
        
        // Clean up test user
        $stmt = $conn->prepare("DELETE FROM userr WHERE username = ?");
        $stmt->bind_param("s", $test_username);
        $stmt->execute();
        
    } else {
        echo "<div class='error'>
            <h3>❌ Failed to Create Test User</h3>
            <p>Error: " . $stmt->error . "</p>
        </div>";
    }
}

$conn->close();

echo "<div style='text-align: center; margin-top: 30px;'>
    <a href='index.php' class='btn'>Return to Game</a>
    <a href='test_db_connection.php' class='btn'>Test Database Connection</a>
    <a href='config.php' class='btn'>View config.php</a>
</div>
</div>
</body>
</html>";
?>