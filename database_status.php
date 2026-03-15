<?php
// Comprehensive database status check
echo "<!DOCTYPE html>
<html lang='en'>
<head>
    <meta charset='UTF-8'>
    <meta name='viewport' content='width=device-width, initial-scale=1.0'>
    <title>Database Status Check</title>
    <style>
        body { font-family: Arial, sans-serif; max-width: 1000px; margin: 0 auto; padding: 20px; background: #1a1a1a; color: #fff; }
        .container { background: #2d2d2d; padding: 20px; border-radius: 10px; border: 1px solid #444; }
        h1 { color: #f1c40f; text-align: center; }
        h2 { color: #3498db; border-bottom: 2px solid #3498db; padding-bottom: 10px; }
        .status-box { padding: 15px; border-radius: 5px; margin: 10px 0; }
        .success { background: #2d3d3d; color: #2ecc71; border-left: 4px solid #2ecc71; }
        .error { background: #3d2d2d; color: #e74c3c; border-left: 4px solid #e74c3c; }
        .info { background: #2d3d4d; color: #3498db; border-left: 4px solid #3498db; }
        .warning { background: #3d3d2d; color: #f1c40f; border-left: 4px solid #f1c40f; }
        .btn { background: #3498db; color: white; border: none; padding: 10px 20px; border-radius: 5px; cursor: pointer; text-decoration: none; display: inline-block; margin: 10px 5px; }
        .btn:hover { background: #2980b9; }
        table { width: 100%; border-collapse: collapse; margin: 15px 0; }
        th, td { border: 1px solid #555; padding: 8px; text-align: left; }
        th { background: #3d3d3d; }
        tr:nth-child(even) { background: #333; }
        .code { background: #000; padding: 10px; border-radius: 5px; font-family: monospace; color: #0f0; }
    </style>
</head>
<body>
    <div class='container'>
        <h1>🔍 Database Connection Status</h1>
        <p style='text-align: center; color: #888;'>Comprehensive check of your database setup and connection.</p>";

// Test 1: Check config.php file
echo "<h2>📁 Test 1: config.php File</h2>";
if (file_exists('config.php')) {
    echo "<div class='success'>
        <h3>✅ config.php Found</h3>
        <p>The config.php file exists in the current directory.</p>
    </div>";
    
    // Show config.php content
    $config_content = file_get_contents('config.php');
    echo "<h3>Config File Content:</h3>
    <div class='code'>" . htmlspecialchars($config_content) . "</div>";
} else {
    echo "<div class='error'>
        <h3>❌ config.php Not Found</h3>
        <p>The config.php file is missing from the current directory.</p>
    </div>";
}

// Test 2: Test database connection
echo "<h2>🔌 Test 2: Database Connection</h2>";
include 'config.php';

if ($conn->connect_error) {
    echo "<div class='error'>
        <h3>❌ Database Connection Failed</h3>
        <p><strong>Error:</strong> " . $conn->connect_error . "</p>
        <p><strong>Error Code:</strong> " . $conn->connect_errno . "</p>
    </div>";
    
    // Try alternative connection methods
    echo "<h3>🔧 Troubleshooting</h3>";
    
    // Test MySQL server connection without database
    $test_conn = new mysqli("localhost", "root", "");
    if ($test_conn->connect_error) {
        echo "<div class='error'>
            <p><strong>❌ MySQL Server Not Accessible</strong></p>
            <p>The MySQL server itself cannot be reached.</p>
        </div>";
    } else {
        echo "<div class='success'>
            <p><strong>✅ MySQL Server Accessible</strong></p>
            <p>The MySQL server is running and accessible.</p>
        </div>";
        
        // Check available databases
        $result = $test_conn->query("SHOW DATABASES");
        echo "<h4>Available Databases:</h4>";
        echo "<ul>";
        while ($row = $result->fetch_assoc()) {
            echo "<li>" . $row['Database'] . "</li>";
        }
        echo "</ul>";
        
        $test_conn->close();
    }
} else {
    echo "<div class='success'>
        <h3>✅ Database Connection Successful</h3>
        <p>The connection to login_db was established successfully!</p>
    </div>";
    
    // Test 3: Check table structure
    echo "<h2>🗄️ Test 3: Database Structure</h2>";
    
    // Check if user table exists
    $result = $conn->query("SHOW TABLES LIKE 'userr'");
    if ($result->num_rows > 0) {
        echo "<div class='success'>
            <h3>✅ User Table Exists</h3>
        </div>";
        
        // Show table structure
        echo "<h4>Table Structure:</h4>";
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
        
        // Check required columns
        $required_columns = ['total_correct', 'total_wrong', 'total_scores', 'rank_score', 'recent_matches', 'avatar_seed'];
        $missing_columns = [];
        
        foreach ($required_columns as $col) {
            $check = $conn->query("SHOW COLUMNS FROM userr LIKE '$col'");
            if ($check->num_rows == 0) {
                $missing_columns[] = $col;
            }
        }
        
        if (empty($missing_columns)) {
            echo "<div class='success'>
                <h3>✅ All Required Columns Present</h3>
                <p>All necessary columns for the application are present.</p>
            </div>";
        } else {
            echo "<div class='warning'>
                <h3>⚠️ Missing Required Columns</h3>
                <p>Missing columns: " . implode(', ', $missing_columns) . "</p>
            </div>";
        }
        
    } else {
        echo "<div class='error'>
            <h3>❌ User Table Not Found</h3>
            <p>The 'user' table does not exist in the database.</p>
        </div>";
    }
    
    // Test 4: Test data operations
    echo "<h2>📝 Test 4: Data Operations</h2>";
    
    // Test inserting and retrieving data
    $test_username = "connection_test_" . time();
    $test_password = password_hash("test123", PASSWORD_DEFAULT);
    
    $stmt = $conn->prepare("INSERT INTO userr (username, password, email) VALUES (?, ?, ?)");
    $stmt->bind_param("sss", $test_username, $test_password, "test@example.com");
    
    if ($stmt->execute()) {
        echo "<div class='success'>
            <h3>✅ Data Insertion Successful</h3>
            <p>Test user created successfully.</p>
        </div>";
        
        // Test retrieval
        $stmt = $conn->prepare("SELECT * FROM userr WHERE username = ?");
        $stmt->bind_param("s", $test_username);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            echo "<div class='success'>
                <h3>✅ Data Retrieval Successful</h3>
                <p>Data can be saved and retrieved properly!</p>
            </div>";
        } else {
            echo "<div class='error'>
                <h3>❌ Data Retrieval Failed</h3>
                <p>Could not retrieve the data that was just inserted.</p>
            </div>";
        }
        
        // Clean up
        $stmt = $conn->prepare("DELETE FROM userr WHERE username = ?");
        $stmt->bind_param("s", $test_username);
        $stmt->execute();
        
    } else {
        echo "<div class='error'>
            <h3>❌ Data Insertion Failed</h3>
            <p>Error: " . $stmt->error . "</p>
        </div>";
    }
    
    $conn->close();
}

// Test 5: Check other PHP files
echo "<h2>📄 Test 5: PHP Files Using Database</h2>";
$php_files = glob("*.php");
$files_with_db = [];

foreach ($php_files as $file) {
    if ($file !== 'database_status.php') {
        $content = file_get_contents($file);
        if (strpos($content, 'config.php') !== false || 
            strpos($content, 'mysqli') !== false || 
            strpos($content, '$conn') !== false) {
            $files_with_db[] = $file;
        }
    }
}

if (!empty($files_with_db)) {
    echo "<div class='info'>
        <h3>Files Using Database:</h3>
        <ul>";
    foreach ($files_with_db as $file) {
        echo "<li>$file</li>";
    }
    echo "</ul>
    </div>";
} else {
    echo "<div class='warning'>
        <h3>⚠️ No Database Usage Found</h3>
        <p>No other PHP files appear to be using the database connection.</p>
    </div>";
}

echo "<h2>📋 Summary</h2>
<div class='info'>
    <h3>Database Connection Status:</h3>
    <ul>
        <li><strong>Database:</strong> login_db</li>
        <li><strong>Host:</strong> localhost</li>
        <li><strong>Username:</strong> root</li>
        <li><strong>Password:</strong> (empty)</li>
        <li><strong>Table:</strong> user</li>
    </ul>
</div>

<div style='text-align: center; margin-top: 30px;'>
    <a href='index.php' class='btn'>Return to Game</a>
    <a href='init_database.php' class='btn'>Initialize Database</a>
    <a href='test_db_connection.php' class='btn'>Detailed Connection Test</a>
</div>
</div>
</body>
</html>";
?>