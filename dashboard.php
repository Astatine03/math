<?php
session_start();
include 'config.php';

if (!isset($_SESSION['username'])) {
    header('Location: index.php');
    exit();
}

$user = $_SESSION['username'];

// ensure stats columns exist (same logic as stats.php)
$requiredCols = [
    'total_correct'  => 'INT NOT NULL DEFAULT 0',
    'total_wrong'    => 'INT NOT NULL DEFAULT 0',
    'total_score'   => 'INT NOT NULL DEFAULT 0',
    'rank_score'     => 'INT NOT NULL DEFAULT 0',
    'recent_matches' => "TEXT NOT NULL DEFAULT '[]'",
    'avatar_seed'    => "VARCHAR(100) NOT NULL DEFAULT 'Felix'"
];
foreach ($requiredCols as $col => $def) {
    $res = $conn->query("SHOW COLUMNS FROM userr LIKE '$col'");
    if ($res->num_rows === 0) {
        $conn->query("ALTER TABLE userr ADD COLUMN $col $def");
    }
}

$total_correct = $total_wrong = $total_score = $rank_score = 0;
$recent_matches_json = '[]';
$avatar_seed = '';
$email = '';
$bday = '';

$stmt = $conn->prepare(
    "SELECT total_correct, total_wrong, GREATEST(total_scores, rank_score) AS total_score, GREATEST(total_scores, rank_score) AS rank_score, recent_matches, avatar_seed, email, bday FROM userr WHERE username = ?"
);
if ($stmt) {
    $stmt->bind_param('s', $user);
    $stmt->execute();
    $stmt->bind_result($total_correct, $total_wrong, $total_score, $rank_score, $recent_matches_json, $avatar_seed, $email, $bday);
    $stmt->fetch();
    $stmt->close();
} else {
    // log error for debugging
    file_put_contents(__DIR__.'/debug.txt', date('c') . " dashboard prepare failed: " . $conn->error . "\n", FILE_APPEND);
}

$recent_matches = [];
if (!empty($recent_matches_json)) {
    $recent_matches = json_decode($recent_matches_json, true) ?: [];
}

// Handle POST to update stats
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $correct = (int)($_POST['correct'] ?? 0);
    $wrong = (int)($_POST['wrong'] ?? 0);
    $score = (int)($_POST['score'] ?? 0);
    $mode = trim($_POST['mode'] ?? '');
    $match_score = trim($_POST['match_score'] ?? '');
    $points = (int)($_POST['points'] ?? 0);

    // Update totals
    $stmt = $conn->prepare("UPDATE userr SET total_correct = total_correct + ?, total_wrong = total_wrong + ?, total_scores = GREATEST(total_scores, total_scores + ?), rank_score = GREATEST(rank_score, rank_score + ?) WHERE username = ?");
    $stmt->bind_param('iiiis', $correct, $wrong, $score, $score, $user);
    $stmt->execute();
    $stmt->close();

    // Add to recent matches if provided
    if ($mode && $match_score) {
        $recent_matches[] = [
            'mode' => $mode,
            'score' => $match_score,
            'points' => $points,
            'timestamp' => date('c')
        ];
        // Keep only last 10
        $recent_matches = array_slice($recent_matches, -10);
        $json = json_encode($recent_matches);
        $stmt = $conn->prepare("UPDATE userr SET recent_matches = ? WHERE username = ?");
        $stmt->bind_param('ss', $json, $user);
        $stmt->execute();
        $stmt->close();
    }

    // Redirect to refresh
    header('Location: dashboard.php');
    exit();
}

// Automatically save session stats to DB on load
if (isset($_SESSION['total_correct']) && isset($_SESSION['total_wrong']) && isset($_SESSION['total_score']) && isset($_SESSION['rank_score']) && isset($_SESSION['recent_matches'])) {
    $stmt = $conn->prepare("UPDATE userr SET total_correct = GREATEST(total_correct, ?), total_wrong = GREATEST(total_wrong, ?), total_scores = GREATEST(total_scores, ?), rank_score = GREATEST(rank_score, ?), recent_matches = ? WHERE username = ?");
    $stmt->bind_param('iiiiss', $_SESSION['total_correct'], $_SESSION['total_wrong'], $_SESSION['total_score'], $_SESSION['rank_score'], $_SESSION['recent_matches'], $user);
    $stmt->execute();
    $stmt->close();
}

// Also include recent PvP matches stored separately in the database
$pvp_matches = [];
$stmt = $conn->prepare("SELECT match_id, player1, player2, player1_score, player2_score, winner, created_at FROM pvp_match WHERE player1 = ? OR player2 = ? ORDER BY created_at DESC");
if ($stmt) {
    $stmt->bind_param('ss', $user, $user);
    $stmt->execute();
    $stmt->bind_result($matchId, $p1, $p2, $p1Score, $p2Score, $winner, $createdAt);
    while ($stmt->fetch()) {
        $isPlayer1 = ($p1 === $user);
        $userScore = $isPlayer1 ? $p1Score : $p2Score;
        $oppScore = $isPlayer1 ? $p2Score : $p1Score;
        $opponent = $isPlayer1 ? $p2 : $p1;
        $won = null;
        if ($winner !== null) {
            $won = ($winner === $user);
        }
        $points = 0;
        if ($won === true) $points = 500;
        elseif ($won === false) $points = -500;

        $pvp_match[] = [
            'mode' => 'PVP',
            'score' => "{$userScore} - {$oppScore}",
            'points' => $points,
            'won' => $won,
            'opponentName' => $opponent,
            'timestamp' => $createdAt,
            'isPVP' => true,
            'matchId' => $matchId,
            // Provide fields the client uses for color-coding
            'actualScore' => ($won === true ? 1 : 0),
            'maxScore' => 1
        ];
    }
    $stmt->close();
}

// Merge PvP history into the recent_matches list (PvP first)
$recent_matches = array_merge($pvp_match, $recent_matches);

// Define ranks and points per rank (matching JS)
$ranks = ["Iron", "Bronze", "Silver", "Gold", "Platinum", "Diamond", "Grand Master"];
$pointsPerRank = 3000;

function getRankFromScore($score, $ranks, $pointsPerRank) {
    $tierIndex = floor($score / $pointsPerRank);
    $cappedIndex = min($tierIndex, count($ranks) - 1);
    return $ranks[$cappedIndex];
}

$currentRank = getRankFromScore($rank_score, $ranks, $pointsPerRank);

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Dashboard - <?php echo htmlspecialchars($user); ?></title>
    <link rel="stylesheet" href="style.css?v=<?php echo time(); ?>">
</head>
<body>
<h1>Player Dashboard</h1>
<p>Username: <?php echo htmlspecialchars($user); ?></p>
<p>Email: <?php echo htmlspecialchars($email); ?></p>
<p>Birthday: <?php echo htmlspecialchars($bday); ?></p>
<hr>
<h2>Stats</h2>
<ul>
    <li id="totalCorrect">Total Correct: <?php echo $total_correct; ?></li>
    <li id="totalWrong">Total Wrong: <?php echo $total_wrong; ?></li>
    <li id="totalScore">Total Score: <?php echo $total_score; ?></li>
    <li id="rankScore">Rank Score: <?php echo $rank_score; ?></li>
    <li id="currentRank">Current Rank: <?php echo htmlspecialchars($currentRank); ?></li>
</ul>
<h2>Recent Matches</h2>
<?php if (count($recent_matches) === 0): ?>
    <p>No recent matches.</p>
<?php else: ?>
    <table border="1" cellpadding="5">
        <thead><tr><th>Mode</th><th>Score</th><th>Points</th></tr></thead>
        <tbody id="recentMatchesTable">
            <?php foreach ($recent_matches as $m): ?>
                <tr>
                    <td><?php echo htmlspecialchars($m['mode'] ?? '-'); ?></td>
                    <td><?php echo htmlspecialchars($m['score'] ?? '-'); ?></td>
                    <td><?php echo htmlspecialchars($m['points'] ?? '-'); ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>
<h2>Global Leaderboard</h2>
<div id="dashboardLeaderboard" style="display: flex; justify-content: center; align-items: flex-end; margin: 20px 0;">
    <div id="dashboardPodium" style="display: flex; justify-content: center; align-items: flex-end; gap: 20px;">
        <!-- Podium will be populated by JavaScript -->
    </div>
</div>
<div style="text-align: center; margin: 20px 0;">
    <a href="leaderboard.php" class="btn">View Full Leaderboard</a>
</div>
<p><a href="index.php">Back to game</a></p>
<p><a href="leaderboard.php">View Leaderboard</a></p>
<script src="script.js"></script>
<script>
function updateDashboard() {
    fetch('stats.php?action=getStats', { cache: 'no-store' })
        .then(r => r.json())
        .then(data => {
            if (data.error) return;
            document.getElementById('totalCorrect').innerText = 'Total Correct: ' + data.total_correct;
            document.getElementById('totalWrong').innerText = 'Total Wrong: ' + data.total_wrong;
            document.getElementById('totalScore').innerText = 'Total Score: ' + data.total_score;
            document.getElementById('rankScore').innerText = 'Rank Score: ' + data.rank_score;
            // Update rank
            const ranks = ["Iron", "Bronze", "Silver", "Gold", "Platinum", "Diamond", "Grand Master"];
            const pointsPerRank = 3000;
            const displayScore = Math.max(data.total_score || 0, data.rank_score || 0);
            const tierIndex = Math.floor(displayScore / pointsPerRank);
            const currentRank = ranks[Math.min(tierIndex, ranks.length - 1)];
            document.getElementById('currentRank').innerText = 'Current Rank: ' + currentRank;
            // Update recent matches
            const tbody = document.getElementById('recentMatchesTable');
            tbody.innerHTML = '';
            const recent = JSON.parse(data.recent_matches || '[]');
            recent.forEach(m => {
                const tr = document.createElement('tr');
                tr.innerHTML = `
                    <td>${m.mode || '-'}</td>
                    <td>${m.score || '-'}</td>
                    <td>${m.points || '-'}</td>
                `;
                tbody.appendChild(tr);
            });
        })
        .catch(err => {
            console.log('Error updating dashboard:', err);
            // Try reloading the page to fix data loading issues
            setTimeout(() => {
                location.reload();
            }, 2000);
        });
}

// Initial load
updateDashboard();
// Update every 2 seconds
setInterval(updateDashboard, 2000);

// Update leaderboard podium
function updateDashboardLeaderboard() {
    fetch('stats.php?action=leaderboard', { cache: 'no-store' })
        .then(r => r.json())
        .then(data => {
            const podium = document.getElementById('dashboardPodium');
            podium.innerHTML = '';
            
            // Get top 3 players
            const top3 = data.slice(0, 3);
            
            // Silver (2nd place)
            if (top3[1]) {
                const player = top3[1];
                const milestoneClass = player.rank_score >= 100 ? 'milestone-100' : '';
                const div = document.createElement('div');
                div.className = `dashboard-podium-item ${milestoneClass}`;
                div.style.cssText = "text-align: center; flex: 1;";
                div.innerHTML = `
                    <div style="font-size: 1.5rem; filter: drop-shadow(0 0 5px silver);">🥈</div>
                    <img class="lb-avatar" src="https://api.dicebear.com/7.x/bottts/svg?seed=${player.avatar_seed}" style="width: 40px; height: 40px; margin: 5px 0; border-color: silver; border-radius: 50%; border: 2px solid silver;">
                    <div style="font-size: 0.75rem; font-weight: bold; white-space: nowrap; margin-top: 5px;">${player.username}</div>
                    <div style="font-size: 0.7rem; color: #f1c40f;">${player.rank_score.toLocaleString()}</div>
                `;
                podium.appendChild(div);
            } else {
                const div = document.createElement('div');
                div.style.cssText = "text-align: center; flex: 1;";
                div.innerHTML = '<div style="font-size: 1.5rem; opacity: 0.3;">🥈</div><div style="font-size: 0.7rem; color: #999;">-</div>';
                podium.appendChild(div);
            }
            
            // Gold (1st place)
            if (top3[0]) {
                const player = top3[0];
                const milestoneClass = player.rank_score >= 100 ? 'milestone-100' : '';
                const div = document.createElement('div');
                div.className = `dashboard-podium-item ${milestoneClass}`;
                div.style.cssText = "text-align: center; flex: 1.2; transform: translateY(-15px);";
                div.innerHTML = `
                    <div style="font-size: 2.2rem; filter: drop-shadow(0 0 10px #f1c40f);">🥇</div>
                    <img class="lb-avatar" src="https://api.dicebear.com/7.x/bottts/svg?seed=${player.avatar_seed}" style="width: 60px; height: 60px; border-width: 3px; border-color: #f1c40f; margin: 5px 0; border-radius: 50%; box-shadow: 0 0 15px rgba(241, 196, 15, 0.4);">
                    <div style="font-size: 0.9rem; font-weight: bold; color: #f1c40f; white-space: nowrap; margin-top: 5px;">${player.username}</div>
                    <div style="font-size: 0.8rem; font-weight: bold;">${player.rank_score.toLocaleString()}</div>
                `;
                podium.appendChild(div);
            } else {
                const div = document.createElement('div');
                div.style.cssText = "text-align: center; flex: 1.2; transform: translateY(-15px);";
                div.innerHTML = '<div style="font-size: 2rem; opacity: 0.3;">🥇</div><div style="font-size: 0.7rem; color: #999;">-</div>';
                podium.appendChild(div);
            }
            
            // Bronze (3rd place)
            if (top3[2]) {
                const player = top3[2];
                const milestoneClass = player.rank_score >= 100 ? 'milestone-100' : '';
                const div = document.createElement('div');
                div.className = `dashboard-podium-item ${milestoneClass}`;
                div.style.cssText = "text-align: center; flex: 1;";
                div.innerHTML = `
                    <div style="font-size: 1.5rem; filter: drop-shadow(0 0 5px #cd7f32);">🥉</div>
                    <img class="lb-avatar" src="https://api.dicebear.com/7.x/bottts/svg?seed=${player.avatar_seed}" style="width: 40px; height: 40px; margin: 5px 0; border-color: #cd7f32; border-radius: 50%; border: 2px solid #cd7f32;">
                    <div style="font-size: 0.75rem; font-weight: bold; white-space: nowrap; margin-top: 5px;">${player.username}</div>
                    <div style="font-size: 0.7rem; color: #f1c40f;">${player.rank_score.toLocaleString()}</div>
                `;
                podium.appendChild(div);
            } else {
                const div = document.createElement('div');
                div.style.cssText = "text-align: center; flex: 1;";
                div.innerHTML = '<div style="font-size: 1.5rem; opacity: 0.3;">🥉</div><div style="font-size: 0.7rem; color: #999;">-</div>';
                podium.appendChild(div);
            }
        })
        .catch(err => {
            console.log('Error updating dashboard leaderboard:', err);
        });
}

// Initial load and update every 3 seconds
updateDashboardLeaderboard();
setInterval(updateDashboardLeaderboard, 3000);
</script>
</body>
</html>