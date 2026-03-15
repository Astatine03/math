<?php
session_start();
include 'config.php';

echo "<!DOCTYPE html>
<html lang='en'>
<head>
    <meta charset='UTF-8'>
    <title>Leaderboard Test</title>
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
        <h1>🧪 Leaderboard Test</h1>
        
        <h2>📊 Database Status</h2>";

// Check if user table exists
$result = $conn->query("SHOW TABLES LIKE 'userr'");
if ($result->num_rows > 0) {
    echo "<div class='success'>✅ User table exists</div>";
    
    // Check total users
    $total_users = $conn->query("SELECT COUNT(*) as count FROM userr")->fetch_assoc()['count'];
    echo "<div class='info'>Total users: $total_users</div>";
    
    // Check users with rank_score > 0
    $active_users = $conn->query("SELECT COUNT(*) as count FROM userr WHERE rank_score > 0")->fetch_assoc()['count'];
    echo "<div class='info'>Users with points: $active_users</div>";
    
    // Show all users
    echo "<h3>👥 All Users</h3>";
    $users = $conn->query("SELECT username, rank_score, total_score AS total_score FROM userr ORDER BY rank_score DESC");
    echo "<table>
        <tr><th>Username</th><th>Rank Score</th><th>Total Score</th></tr>";
    
    while ($row = $users->fetch_assoc()) {
        echo "<tr>
            <td>{$row['username']}</td>
            <td>{$row['rank_score']}</td>
            <td>{$row['total_score']}</td>
        </tr>";
    }
    echo "</table>";
    
    // Test leaderboard API
    echo "<h3>🎯 Leaderboard API Test</h3>";
    $leaderboard = $conn->query("SELECT username, total_scores AS total_score, rank_score, avatar_seed FROM userr WHERE rank_score > 0 ORDER BY rank_score DESC");
    $out = [];
    if ($leaderboard) {
        while ($row = $leaderboard->fetch_assoc()) {
            $out[] = $row;
        }
    }
    
    if (count($out) > 0) {
        echo "<div class='success'>✅ Leaderboard API working - " . count($out) . " active players</div>";
        echo "<table>
            <tr><th>Rank</th><th>Username</th><th>Rank Score</th><th>Total Score</th></tr>";
        
        foreach ($out as $index => $player) {
            echo "<tr>
                <td>" . ($index + 1) . "</td>
                <td>{$player['username']}</td>
                <td>{$player['rank_score']}</td>
                <td>{$player['total_score']}</td>
            </tr>";
        }
        echo "</table>";
    } else {
        echo "<div class='error'>❌ No active players found (rank_score > 0)</div>";
        echo "<p>The leaderboard is showing 'loading' because there are no players with points yet.</p>";
        
        // Add test data
        echo "<h3>➕ Adding Test Data</h3>";
        $test_data = [
            ['test_player_1', 1500, 1500],
            ['test_player_2', 1200, 1200],
            ['test_player_3', 900, 900],
            ['test_player_4', 600, 600],
            ['test_player_5', 300, 300]
        ];
        
        foreach ($test_data as $data) {
            $username = $data[0];
            $rank_score = $data[1];
            $total_score = $data[2];
            
            // Check if user exists
            $check = $conn->prepare("SELECT id FROM userr WHERE username = ?");
            $check->bind_param('s', $username);
            $check->execute();
            $check->store_result();
            
            if ($check->num_rows == 0) {
                // Insert new user
                $password = password_hash('test123', PASSWORD_DEFAULT);
                $stmt = $conn->prepare("INSERT INTO userr (username, password, email, rank_score, total_scores) VALUES (?, ?, ?, ?, ?)");
                $stmt->bind_param('sssss', $username, $password, 'test@example.com', $rank_score, $total_score);
                if ($stmt->execute()) {
                    echo "<div class='success'>✅ Added $username with $rank_score points</div>";
                } else {
                    echo "<div class='error'>❌ Failed to add $username</div>";
                }
            } else {
                // Update existing user
                $stmt = $conn->prepare("UPDATE userr SET rank_score = ?, total_scores = ? WHERE username = ?");
                $stmt->bind_param('iis', $rank_score, $total_score, $username);
                if ($stmt->execute()) {
                    echo "<div class='success'>✅ Updated $username with $rank_score points</div>";
                } else {
                    echo "<div class='error'>❌ Failed to update $username</div>";
                }
            }
        }
        
        echo "<div style='text-align: center; margin-top: 20px;'>
            <a href='test_leaderboard.php' class='btn'>Refresh Test</a>
            <a href='leaderboard.php' class='btn'>View Leaderboard</a>
            <a href='index.php' class='btn'>Return to Game</a>
        </div>";
    }
    
} else {
    echo "<div class='error'>❌ User table does not exist</div>";
    echo "<p>Please run init_database.php first to create the database and tables.</p>";
}

echo "</div>
</body>
</html>";
?>