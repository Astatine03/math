<?php
session_start();
include 'config.php';

echo "<!DOCTYPE html>
<html lang='en'>
<head>
    <meta charset='UTF-8'>
    <meta name='viewport' content='width=device-width, initial-scale=1.0'>
    <title>Database Schema Fix</title>
    <style>
        body { font-family: Arial, sans-serif; max-width: 900px; margin: 0 auto; padding: 20px; background: #1a1a1a; color: #fff; }
        .container { background: #2d2d2d; padding: 20px; border-radius: 10px; border: 1px solid #444; }
        h1 { color: #f1c40f; text-align: center; }
        h2 { color: #3498db; border-bottom: 2px solid #3498db; padding-bottom: 10px; }
        .status-box { padding: 15px; border-radius: 5px; margin: 10px 0; }
        .success { background: #2d3d3d; color: #2ecc71; border-left: 4px solid #2ecc71; }
        .error { background: #3d2d2d; color: #e74c3c; border-left: 4px solid #e74c3c; }
        .info { background: #2d3d4d; color: #3498db; border-left: 4px solid #3498db; }
        .btn { background: #3498db; color: white; border: none; padding: 10px 20px; border-radius: 5px; cursor: pointer; text-decoration: none; display: inline-block; margin: 10px 5px; }
        .btn:hover { background: #2980b9; }
        .btn.success { background: #2ecc71; }
        .btn.success:hover { background: #27ae60; }
        .btn.error { background: #e74c3c; }
        .btn.error:hover { background: #c0392b; }
        table { width: 100%; border-collapse: collapse; margin: 15px 0; }
        th, td { border: 1px solid #555; padding: 8px; text-align: left; }
        th { background: #3d3d3d; }
        tr:nth-child(even) { background: #333; }
    </style>
</head>
<body>
    <div class='container'>
        <h1>🔧 Database Schema Fix</h1>
        <p style='text-align: center; color: #888;'>This tool will check and fix any database schema issues that might prevent your data from being saved.</p>";

// Check database connection
if ($conn->connect_error) {
    echo "<div class='error'>
        <h2>❌ Database Connection Failed</h2>
        <p>Error: " . $conn->connect_error . "</p>
    </div>";
    exit();
}

echo "<h2>📊 Current Database Schema</h2>";

// Check current schema
$res = $conn->query("SHOW COLUMNS FROM userr");
$current_columns = [];
while ($row = $res->fetch_assoc()) {
    $current_columns[] = $row['Field'];
}

echo "<table>
    <tr><th>Column Name</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th></tr>";

$res = $conn->query("SHOW COLUMNS FROM userr");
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

// Required columns for proper data saving
$required_columns = [
    'total_correct' => 'INT NOT NULL DEFAULT 0',
    'total_wrong' => 'INT NOT NULL DEFAULT 0', 
    'total_scores' => 'INT NOT NULL DEFAULT 0',
    'rank_score' => 'INT NOT NULL DEFAULT 0',
    'recent_matches' => "TEXT NOT NULL DEFAULT '[]'",
    'avatar_seed' => "VARCHAR(100) NOT NULL DEFAULT 'Felix'"
];

echo "<h2>🔍 Schema Analysis</h2>";

$missing_columns = [];
$incorrect_columns = [];

foreach ($required_columns as $col => $def) {
    if (!in_array($col, $current_columns)) {
        $missing_columns[] = $col;
    } else {
        // Check if column definition is correct
        $res = $conn->query("SHOW COLUMNS FROM userr LIKE '$col'");
        if ($res->num_rows > 0) {
            $col_info = $res->fetch_assoc();
            $current_def = $col_info['Type'];
            if ($col === 'recent_matches' && strpos($current_def, 'TEXT') === false) {
                $incorrect_columns[] = $col;
            } elseif ($col === 'avatar_seed' && strpos($current_def, 'VARCHAR') === false) {
                $incorrect_columns[] = $col;
            } elseif (in_array($col, ['total_correct', 'total_wrong', 'total_scores', 'rank_score']) && strpos($current_def, 'INT') === false) {
                $incorrect_columns[] = $col;
            }
        }
    }
}

if (empty($missing_columns) && empty($incorrect_columns)) {
    echo "<div class='success'>
        <h3>✅ Schema is Correct</h3>
        <p>All required columns are present and properly configured.</p>
    </div>";
} else {
    echo "<div class='error'>
        <h3>❌ Schema Issues Found</h3>";
    
    if (!empty($missing_columns)) {
        echo "<p><strong>Missing columns:</strong> " . implode(', ', $missing_columns) . "</p>";
    }
    
    if (!empty($incorrect_columns)) {
        echo "<p><strong>Incorrect columns:</strong> " . implode(', ', $incorrect_columns) . "</p>";
    }
    
    echo "</div>";
}

// Fix schema if needed
if (!empty($missing_columns) || !empty($incorrect_columns)) {
    echo "<h2>🔧 Applying Fixes</h2>";
    
    foreach ($missing_columns as $col) {
        $def = $required_columns[$col];
        $sql = "ALTER TABLE userr ADD COLUMN $col $def";
        if ($conn->query($sql) === TRUE) {
            echo "<div class='success'>✅ Added column: $col</div>";
        } else {
            echo "<div class='error'>❌ Failed to add column $col: " . $conn->error . "</div>";
        }
    }
    
    foreach ($incorrect_columns as $col) {
        $def = $required_columns[$col];
        $sql = "ALTER TABLE userr MODIFY COLUMN $col $def";
        if ($conn->query($sql) === TRUE) {
            echo "<div class='success'>✅ Fixed column: $col</div>";
        } else {
            echo "<div class='error'>❌ Failed to fix column $col: " . $conn->error . "</div>";
        }
    }
}

// Check if user exists and has data
if (isset($_SESSION['username'])) {
    $username = $_SESSION['username'];
    echo "<h2>👤 User Data Check</h2>";
    
    $stmt = $conn->prepare("SELECT * FROM userr WHERE username = ?");
    $stmt->bind_param('s', $username);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();
        echo "<div class='info'>
            <h3>✅ User Found in Database</h3>
            <p><strong>Username:</strong> {$row['username']}</p>
            <p><strong>Total Correct:</strong> {$row['total_correct']}</p>
            <p><strong>Total Wrong:</strong> {$row['total_wrong']}</p>
            <p><strong>Total Score:</strong> {$row['total_scores']}</p>
            <p><strong>Rank Score:</strong> {$row['rank_score']}</p>
            <p><strong>Recent Matches:</strong> {$row['recent_matches']}</p>
            <p><strong>Avatar Seed:</strong> {$row['avatar_seed']}</p>
        </div>";
    } else {
        echo "<div class='error'>
            <h3>❌ User Not Found</h3>
            <p>The user '$username' does not exist in the database.</p>
        </div>";
    }
    $stmt->close();
}

echo "<h2>💡 Next Steps</h2>
<div class='info'>
    <p><strong>If your data was missing:</strong></p>
    <ol>
        <li>The schema has been fixed to ensure all required columns exist</li>
        <li>Play a game to generate new data</li>
        <li>Check that data is being saved properly</li>
        <li>Log out and back in to verify data persistence</li>
    </ol>
    
    <p><strong>If data still doesn't save:</strong></p>
    <ol>
        <li>Check the browser console for JavaScript errors</li>
        <li>Verify the logout function is working correctly</li>
        <li>Test with a simple game session</li>
    </ol>
</div>

<div style='text-align: center; margin-top: 30px;'>
    <a href='index.php' class='btn'>Return to Game</a>
    <a href='check_user_data.php' class='btn success'>Check User Data</a>
    <a href='test_logout_fix.php' class='btn'>Test Logout Fix</a>
</div>
</div>
</body>
</html>";
?>