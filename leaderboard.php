<?php
session_start();
include 'config.php';

if (!isset($_SESSION['username'])) {
    header('Location: index.php');
    exit();
}

// ensure total_scores column exists
$result = $conn->query("SHOW COLUMNS FROM userr LIKE 'total_scores'");
if ($result->num_rows === 0) {
    $conn->query("ALTER TABLE userr ADD COLUMN total_scores INT NOT NULL DEFAULT 0");
}

$result = $conn->query("SELECT username, rank_score, avatar_seed FROM userr ORDER BY rank_score DESC");

// Get top 3 for podium
$top3 = [];
$i = 0;
while ($row = $result->fetch_assoc() && $i < 3) {
    $top3[] = $row;
    $i++;
}
// Reset result pointer or re-query for full list
$result = $conn->query("SELECT username, rank_score, avatar_seed FROM userr ORDER BY rank_score DESC");

// Define ranks and points per rank (matching JS)
$ranks = ["Iron", "Bronze", "Silver", "Gold", "Platinum", "Diamond", "Grand Master"];
$pointsPerRank = 3000;

function getRankFromScore($score, $ranks, $pointsPerRank) {
    $tierIndex = floor($score / $pointsPerRank);
    $cappedIndex = min($tierIndex, count($ranks) - 1);
    return $ranks[$cappedIndex];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Leaderboard</title>
    <link rel="stylesheet" href="style.css?v=<?php echo time(); ?>">
    <meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate">
    <meta http-equiv="Pragma" content="no-cache">
    <meta http-equiv="Expires" content="0">
    <style>
        .milestone-100 {
            animation: pulse 1s ease-in-out 3;
            box-shadow: 0 0 15px rgba(241, 196, 15, 0.8);
            border: 2px solid #f1c40f;
        }
        .milestone-1000 {
            animation: pulse 2s ease-in-out 5;
            box-shadow: 0 0 25px rgba(255, 0, 255, 0.8);
            border: 3px solid #ff00ff;
            background: linear-gradient(135deg, rgba(255,0,255,0.1), rgba(0,255,255,0.1));
        }
        @keyframes pulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.05); }
            100% { transform: scale(1); }
        }
        @keyframes megaPulse {
            0% { transform: scale(1); box-shadow: 0 0 10px rgba(255,0,255,0.5); }
            50% { transform: scale(1.1); box-shadow: 0 0 30px rgba(255,0,255,0.9); }
            100% { transform: scale(1); box-shadow: 0 0 10px rgba(255,0,255,0.5); }
        }
    </style>
</head>
<body>
<h1>Leaderboard</h1>
<div id="milestoneNotification" style="display: none; position: fixed; top: 20px; right: 20px; background: linear-gradient(135deg, #f1c40f, #e67e22); color: #2c3e50; padding: 20px; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.3); z-index: 1000; font-weight: bold; font-size: 18px; display: flex; align-items: center; gap: 15px; border: 3px solid #f39c12;">
    <span style="font-size: 24px;">🎉</span>
    <div>
        <div style="font-size: 20px;">Milestone Reached!</div>
        <div style="font-size: 14px; opacity: 0.9;">Someone just earned 100 points!</div>
    </div>
</div>
<div id="megaMilestoneNotification" style="display: none; position: fixed; top: 20px; right: 20px; background: linear-gradient(135deg, #ff00ff, #00ffff); color: #2c3e50; padding: 25px; border-radius: 15px; box-shadow: 0 0 30px rgba(255,0,255,0.8); z-index: 1000; font-weight: bold; font-size: 20px; display: flex; align-items: center; gap: 15px; border: 4px solid #ff00ff; animation: megaPulse 2s ease-in-out infinite;">
    <span style="font-size: 30px;">👑</span>
    <div>
        <div style="font-size: 24px; text-shadow: 0 0 10px #fff;">LEGENDARY MILESTONE!</div>
        <div style="font-size: 16px; opacity: 0.9;">A player has reached 1000 points!</div>
        <div style="font-size: 14px; margin-top: 5px; font-weight: normal;">Join the elite ranks of champions!</div>
    </div>
</div>
<div id="leaderboardPodium" style="display: flex; justify-content: center; align-items: flex-end; margin: 20px 0;">
    <?php
    // Silver (2nd)
    if (isset($top3[1])) {
        $player = $top3[1];
        $tier = getRankFromScore($player['rank_score'], $ranks, $pointsPerRank);
        echo '<div style="text-align: center; flex: 1;">
            <div style="font-size: 1.5rem; filter: drop-shadow(0 0 5px silver);">🥈</div>
            <img class="lb-avatar" src="https://api.dicebear.com/7.x/bottts/svg?seed=' . htmlspecialchars($player['avatar_seed']) . '" style="width: 50px; height: 50px; margin: 5px 0; border-color: silver; border-radius: 50%; border: 2px solid silver;">
            <div style="font-size: 0.75rem; font-weight: bold; white-space: nowrap; margin-top: 5px;">' . htmlspecialchars($player['username']) . '</div>
            <div style="font-size: 0.7rem; color: #f1c40f;">' . number_format($player['rank_score']) . '</div>
        </div>';
    } else {
        echo '<div style="text-align: center; flex: 1;"><div style="font-size: 1.5rem; opacity: 0.3;">🥈</div><div style="font-size: 0.7rem; color: #999;">-</div></div>';
    }

    // Gold (1st)
    if (isset($top3[0])) {
        $player = $top3[0];
        $tier = getRankFromScore($player['rank_score'], $ranks, $pointsPerRank);
        echo '<div style="text-align: center; flex: 1.2; transform: translateY(-15px);">
            <div style="font-size: 2.2rem; filter: drop-shadow(0 0 10px #f1c40f);">🥇</div>
            <img class="lb-avatar" src="https://api.dicebear.com/7.x/bottts/svg?seed=' . htmlspecialchars($player['avatar_seed']) . '" style="width: 70px; height: 70px; border-width: 3px; border-color: #f1c40f; margin: 5px 0; border-radius: 50%; box-shadow: 0 0 15px rgba(241, 196, 15, 0.4);">
            <div style="font-size: 0.9rem; font-weight: bold; color: #f1c40f; white-space: nowrap; margin-top: 5px;">' . htmlspecialchars($player['username']) . '</div>
            <div style="font-size: 0.8rem; font-weight: bold;">' . number_format($player['rank_score']) . '</div>
        </div>';
    } else {
        echo '<div style="text-align: center; flex: 1.2; transform: translateY(-15px);"><div style="font-size: 2rem; opacity: 0.3;">🥇</div><div style="font-size: 0.7rem; color: #999;">-</div></div>';
    }

    // Bronze (3rd)
    if (isset($top3[2])) {
        $player = $top3[2];
        $tier = getRankFromScore($player['rank_score'], $ranks, $pointsPerRank);
        echo '<div style="text-align: center; flex: 1;">
            <div style="font-size: 1.5rem; filter: drop-shadow(0 0 5px #cd7f32);">🥉</div>
            <img class="lb-avatar" src="https://api.dicebear.com/7.x/bottts/svg?seed=' . htmlspecialchars($player['avatar_seed']) . '" style="width: 50px; height: 50px; margin: 5px 0; border-color: #cd7f32; border-radius: 50%; border: 2px solid #cd7f32;">
            <div style="font-size: 0.75rem; font-weight: bold; white-space: nowrap; margin-top: 5px;">' . htmlspecialchars($player['username']) . '</div>
            <div style="font-size: 0.7rem; color: #f1c40f;">' . number_format($player['rank_score']) . '</div>
        </div>';
    } else {
        echo '<div style="text-align: center; flex: 1;"><div style="font-size: 1.5rem; opacity: 0.3;">🥉</div><div style="font-size: 0.7rem; color: #999;">-</div></div>';
    }
    ?>
</div>
<table border="1" cellpadding="5">
    <thead><tr><th>Rank</th><th>Player</th><th>Tier</th><th>Score</th></tr></thead>
        <tbody id="leaderboardTable">
        <?php
        $rank = 1;
        while ($row = $result->fetch_assoc()):
            $tier = getRankFromScore($row['rank_score'], $ranks, $pointsPerRank);
        ?>
        <tr>
            <td style="font-weight: bold; color: #f1c40f;"><?php echo $rank++; ?></td>
            <td>
                <span style="display: inline-flex; align-items: center; gap: 8px;">
                    <img src="https://api.dicebear.com/7.x/bottts/svg?seed=<?php echo htmlspecialchars($row['avatar_seed']); ?>" style="width: 25px; height: 25px; border-radius: 50%; border: 1px solid #f1c40f;">
                    <span style="font-weight: bold;"><?php echo htmlspecialchars($row['username']); ?></span>
                </span>
            </td>
            <td style="font-weight: bold; color: #3498db;"><?php echo htmlspecialchars($tier); ?></td>
            <td style="font-weight: bold; color: #e74c3c;"><?php echo number_format($row['rank_score']); ?> pts</td>
        </tr>
        <?php endwhile; ?>
    </tbody>
</table>
<p><a href="index.php">Back to game</a></p>
<script>
let lastScores = {};
let milestoneShown = false;

function updateLeaderboard() {
    fetch('stats.php?action=leaderboard', { cache: 'no-store' })
        .then(r => r.json())
        .then(arr => {
            // Check for 100-point milestones
            arr.forEach(player => {
                const prevScore = lastScores[player.username] || 0;
                const currentScore = player.rank_score;
                
                // Check if player just reached exactly 100 points
                if (prevScore < 100 && currentScore >= 100 && !milestoneShown) {
                    showMilestoneNotification();
                    milestoneShown = true;
                    // Reset milestone flag after 10 seconds to allow showing again
                    setTimeout(() => { milestoneShown = false; }, 10000);
                }
                
                // Check if player just reached 1000 points
                if (prevScore < 1000 && currentScore >= 1000) {
                    showMegaMilestoneNotification(player.username);
                }
                
                lastScores[player.username] = currentScore;
            });

            // Update podium
            const podiumDiv = document.getElementById('leaderboardPodium');
            const top3 = arr.slice(0, 3);
            const ranks = ["Iron", "Bronze", "Silver", "Gold", "Platinum", "Diamond", "Grand Master"];
            const pointsPerRank = 3000;
            let podiumHTML = '';

            // Silver (2nd)
            if (top3[1]) {
                const tier = ranks[Math.min(Math.floor(top3[1].rank_score / pointsPerRank), ranks.length - 1)];
                const milestoneClass = top3[1].rank_score >= 100 ? 'milestone-100' : '';
                podiumHTML += `<div style="text-align: center; flex: 1;" class="${milestoneClass}">
                    <div style="font-size: 1.5rem; filter: drop-shadow(0 0 5px silver);">🥈</div>
                    <img class="lb-avatar" src="https://api.dicebear.com/7.x/bottts/svg?seed=${top3[1].avatar_seed}" style="width: 50px; height: 50px; margin: 5px 0; border-color: silver; border-radius: 50%; border: 2px solid silver;">
                    <div style="font-size: 0.75rem; font-weight: bold; white-space: nowrap; margin-top: 5px;">${top3[1].username}</div>
                    <div style="font-size: 0.7rem; color: #f1c40f;">${top3[1].rank_score.toLocaleString()}</div>
                </div>`;
            } else {
                podiumHTML += `<div style="text-align: center; flex: 1;"><div style="font-size: 1.5rem; opacity: 0.3;">🥈</div><div style="font-size: 0.7rem; color: #999;">-</div></div>`;
            }

            // Gold (1st)
            if (top3[0]) {
                const tier = ranks[Math.min(Math.floor(top3[0].rank_score / pointsPerRank), ranks.length - 1)];
                const milestoneClass = top3[0].rank_score >= 100 ? 'milestone-100' : '';
                podiumHTML += `<div style="text-align: center; flex: 1.2; transform: translateY(-15px);" class="${milestoneClass}">
                    <div style="font-size: 2.2rem; filter: drop-shadow(0 0 10px #f1c40f);">🥇</div>
                    <img class="lb-avatar" src="https://api.dicebear.com/7.x/bottts/svg?seed=${top3[0].avatar_seed}" style="width: 70px; height: 70px; border-width: 3px; border-color: #f1c40f; margin: 5px 0; border-radius: 50%; box-shadow: 0 0 15px rgba(241, 196, 15, 0.4);">
                    <div style="font-size: 0.9rem; font-weight: bold; color: #f1c40f; white-space: nowrap; margin-top: 5px;">${top3[0].username}</div>
                    <div style="font-size: 0.8rem; font-weight: bold;">${top3[0].rank_score.toLocaleString()}</div>
                </div>`;
            } else {
                podiumHTML += `<div style="text-align: center; flex: 1.2; transform: translateY(-15px);"><div style="font-size: 2rem; opacity: 0.3;">🥇</div><div style="font-size: 0.7rem; color: #999;">-</div></div>`;
            }

            // Bronze (3rd)
            if (top3[2]) {
                const tier = ranks[Math.min(Math.floor(top3[2].rank_score / pointsPerRank), ranks.length - 1)];
                const milestoneClass = top3[2].rank_score >= 100 ? 'milestone-100' : '';
                podiumHTML += `<div style="text-align: center; flex: 1;" class="${milestoneClass}">
                    <div style="font-size: 1.5rem; filter: drop-shadow(0 0 5px #cd7f32);">🥉</div>
                    <img class="lb-avatar" src="https://api.dicebear.com/7.x/bottts/svg?seed=${top3[2].avatar_seed}" style="width: 50px; height: 50px; margin: 5px 0; border-color: #cd7f32; border-radius: 50%; border: 2px solid #cd7f32;">
                    <div style="font-size: 0.75rem; font-weight: bold; white-space: nowrap; margin-top: 5px;">${top3[2].username}</div>
                    <div style="font-size: 0.7rem; color: #f1c40f;">${top3[2].rank_score.toLocaleString()}</div>
                </div>`;
            } else {
                podiumHTML += `<div style="text-align: center; flex: 1;"><div style="font-size: 1.5rem; opacity: 0.3;">🥉</div><div style="font-size: 0.7rem; color: #999;">-</div></div>`;
            }

            podiumDiv.innerHTML = podiumHTML;

            // Update table
            const tbody = document.getElementById('leaderboardTable');
            tbody.innerHTML = '';
            arr.forEach((player, index) => {
                const tier = ranks[Math.min(Math.floor(player.rank_score / pointsPerRank), ranks.length - 1)];
                const milestoneClass = player.rank_score >= 100 ? 'milestone-100' : '';
                const tr = document.createElement('tr');
                tr.className = milestoneClass;
                tr.innerHTML = `
                    <td style="font-weight: bold; color: #f1c40f;">${index + 1}</td>
                    <td>
                        <span style="display: inline-flex; align-items: center; gap: 8px;">
                            <img src="https://api.dicebear.com/7.x/bottts/svg?seed=${player.avatar_seed}" style="width: 25px; height: 25px; border-radius: 50%; border: 1px solid #f1c40f;">
                            <span style="font-weight: bold;">${player.username}</span>
                        </span>
                    </td>
                    <td style="font-weight: bold; color: #3498db;">${tier}</td>
                    <td style="font-weight: bold; color: #e74c3c;">${player.rank_score.toLocaleString()} pts</td>
                `;
                tbody.appendChild(tr);
            });
        })
        .catch(err => console.log('Error updating leaderboard:', err));
}

function showMilestoneNotification() {
    const notification = document.getElementById('milestoneNotification');
    notification.style.display = 'block';
    setTimeout(() => {
        notification.style.display = 'none';
    }, 5000);
}

function showMegaMilestoneNotification(username) {
    const notification = document.getElementById('megaMilestoneNotification');
    const playerName = document.querySelector('#megaMilestoneNotification div div:first-child');
    if (playerName) {
        playerName.innerHTML = `<span style="font-size: 24px; text-shadow: 0 0 10px #fff;">${username} REACHED 1000 POINTS!</span>`;
    }
    notification.style.display = 'block';
    // Auto-hide after 10 seconds
    setTimeout(() => {
        notification.style.display = 'none';
    }, 10000);
}

// Initialize scores on page load
fetch('stats.php?action=leaderboard', { cache: 'no-store' })
    .then(r => r.json())
    .then(arr => {
        arr.forEach(player => {
            lastScores[player.username] = player.rank_score;
        });
    });

// Update every 500ms for faster real-time updates
setInterval(updateLeaderboard, 500);
</script>
</body>
</html>
