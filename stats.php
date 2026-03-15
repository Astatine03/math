<?php
session_start();
include 'config.php';

// Ensure any legacy tables are renamed to the current schema (for backward compatibility).
function ensureTableRenamed($conn, $old, $new) {
    $resNew = $conn->query("SHOW TABLES LIKE '$new'");
    if ($resNew && $resNew->num_rows === 0) {
        $resOld = $conn->query("SHOW TABLES LIKE '$old'");
        if ($resOld && $resOld->num_rows > 0) {
            $conn->query("RENAME TABLE `$old` TO `$new`");
        }
    }
}
ensureTableRenamed($conn, 'user', 'userr');
ensureTableRenamed($conn, 'pvp_matches', 'pvp_match');
ensureTableRenamed($conn, 'pvp_queue', 'pvp_queues');

// Debug logging: record every request to help trace why stats are not persisting.
// This file should be writable by the webserver (same folder as stats.php).
$logLine = date('c') . " [stats.php] " . ($_SESSION['username'] ?? 'NO_USER') . " " . $_SERVER['REQUEST_METHOD'] . " action=" . ($_GET['action'] ?? 'none') . " raw=" . file_get_contents('php://input') . "\n";
@file_put_contents(__DIR__ . '/debug.txt', $logLine, FILE_APPEND);

// ensure user table and expected columns exist (including stats/leaderboard fields)
$requiredCols = [
    'id'             => 'INT NOT NULL AUTO_INCREMENT PRIMARY KEY',
    'username'       => 'VARCHAR(50) UNIQUE NOT NULL',
    'email'          => 'VARCHAR(100) NOT NULL',
    'bday'           => 'DATE NOT NULL',
    'password'       => 'VARCHAR(255) NOT NULL',
    'created_at'     => 'TIMESTAMP DEFAULT CURRENT_TIMESTAMP',
    'total_correct'  => 'INT NOT NULL DEFAULT 0',
    'total_wrong'    => 'INT NOT NULL DEFAULT 0',
    'total_score'    => 'INT NOT NULL DEFAULT 0',
    'rank_score'     => 'INT NOT NULL DEFAULT 0',
    'recent_matches' => "TEXT NOT NULL DEFAULT '[]'",
    'avatar_seed'    => "VARCHAR(100) NOT NULL DEFAULT 'Felix'"
];

// create table if missing
$result = $conn->query("SHOW TABLES LIKE 'userr'");
if ($result->num_rows === 0) {
    $conn->query("CREATE TABLE userr (
        id INT AUTO_INCREMENT PRIMARY KEY
    ) ENGINE=InnoDB;");
}

// rename old columns if necessary (casing or legacy names)
$renameMap = [
    'Id' => 'id',
    'Username' => 'username',
    'Email' => 'email',
    'Bday' => 'bday',
    'Password' => 'password',
    'Repeat-Password' => null, // drop
    'total_score' => 'total_scores' // legacy column rename
];

// ensure id column type is correct
$col = $conn->query("SHOW COLUMNS FROM userr LIKE 'id'")->fetch_assoc();
if ($col) {
    if (stripos($col['Type'], 'int') === false || stripos($col['Extra'], 'auto_increment') === false) {
        $conn->query("ALTER TABLE userr DROP COLUMN id");
        $conn->query("ALTER TABLE userr ADD COLUMN id INT NOT NULL AUTO_INCREMENT PRIMARY KEY FIRST");
    }
}

foreach ($renameMap as $old => $new) {
    if ($new && strcasecmp($old, $new) === 0) continue;

    $resOld = $conn->query("SHOW COLUMNS FROM userr LIKE '$old'");
    $resNew = $new ? $conn->query("SHOW COLUMNS FROM userr LIKE '$new'") : false;

    $oldExists = $resOld && $resOld->num_rows > 0;
    $newExists = $resNew && $resNew->num_rows > 0;

    if (!$oldExists) continue;

    if ($new) {
        if ($newExists) {
            // Target column already exists; drop the legacy column.
            $conn->query("ALTER TABLE userr DROP COLUMN `$old`");
        } else {
            $conn->query("ALTER TABLE userr CHANGE COLUMN `$old` `$new` " .
                         (isset($requiredCols[$new]) ? $requiredCols[$new] : 'VARCHAR(255)'));
        }
    } else {
        $conn->query("ALTER TABLE userr DROP COLUMN `$old`");
    }
}

foreach ($requiredCols as $col => $def) {
    $res = $conn->query("SHOW COLUMNS FROM userr LIKE '$col'");
    if (!$res) {
        file_put_contents(__DIR__ . '/debug.txt', date('c') . " stats.php: SHOW COLUMNS failed for $col: " . $conn->error . "\n", FILE_APPEND);
        continue;
    }
    if ($res->num_rows === 0) {
        $conn->query("ALTER TABLE userr ADD COLUMN $col $def");
    }
}

// Helper to ensure a column exists with a safe default type (if absent)
function ensureColumnExists($conn, $table, $column, $definition) {
    $res = $conn->query("SHOW COLUMNS FROM `$table` LIKE '$column'");
    if (!$res || $res->num_rows === 0) {
        $conn->query("ALTER TABLE `$table` ADD COLUMN $column $definition");
    }
}

// Create PvP tables if they don't exist

// Queue table: keeps players waiting for an opponent.
// Once matched, both players get the same match_id.
$pvpQueueSql = <<<'SQL'
CREATE TABLE IF NOT EXISTS pvp_queues (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    status ENUM('waiting', 'matched') DEFAULT 'waiting',
    opponent_username VARCHAR(50) NULL,
    match_id VARCHAR(100) NULL
) ENGINE=InnoDB;
SQL;
$conn->query($pvpQueueSql);

// Ensure queue columns exist if table was created previously with different schema
ensureColumnExists($conn, 'pvp_queues', 'id', 'INT AUTO_INCREMENT PRIMARY KEY');
ensureColumnExists($conn, 'pvp_queues', 'username', 'VARCHAR(50) NOT NULL');
ensureColumnExists($conn, 'pvp_queues', 'created_at', 'TIMESTAMP DEFAULT CURRENT_TIMESTAMP');
ensureColumnExists($conn, 'pvp_queues', 'status', "ENUM('waiting','matched') DEFAULT 'waiting'");
ensureColumnExists($conn, 'pvp_queues', 'opponent_username', 'VARCHAR(50) NULL');
ensureColumnExists($conn, 'pvp_queues', 'match_id', 'VARCHAR(100) NULL');

// Ensure username is unique so a user cannot have multiple queue rows (avoids race conditions)
$idxCheck = $conn->query("SHOW INDEX FROM pvp_queues WHERE Key_name = 'uq_pvp_queues_username'");
if (!$idxCheck || $idxCheck->num_rows === 0) {
    $conn->query("ALTER TABLE pvp_queues ADD UNIQUE KEY uq_pvp_queues_username (username)");
}

// Match table: stores scores and outcome for each PvP match.
$pvpMatchesSql = <<<'SQL'
CREATE TABLE IF NOT EXISTS pvp_match (
    match_id VARCHAR(100) PRIMARY KEY,
    player1 VARCHAR(50) NOT NULL,
    player2 VARCHAR(50) NOT NULL,
    player1_score INT DEFAULT 0,
    player2_score INT DEFAULT 0,
    winner VARCHAR(50) NULL,
    status ENUM('ongoing', 'completed') DEFAULT 'ongoing',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;
SQL;
$conn->query($pvpMatchesSql);

// Ensure match table columns exist if table was created previously with different schema
ensureColumnExists($conn, 'pvp_match', 'match_id', 'VARCHAR(100) PRIMARY KEY');
ensureColumnExists($conn, 'pvp_match', 'player1', 'VARCHAR(50) NOT NULL');
ensureColumnExists($conn, 'pvp_match', 'player2', 'VARCHAR(50) NOT NULL');
ensureColumnExists($conn, 'pvp_match', 'player1_score', 'INT DEFAULT 0');
ensureColumnExists($conn, 'pvp_match', 'player2_score', 'INT DEFAULT 0');
ensureColumnExists($conn, 'pvp_match', 'winner', 'VARCHAR(50) NULL');
ensureColumnExists($conn, 'pvp_match', 'status', "ENUM('ongoing','completed') DEFAULT 'ongoing'");
ensureColumnExists($conn, 'pvp_match', 'created_at', 'TIMESTAMP DEFAULT CURRENT_TIMESTAMP');

// API for stats/dashboard/leaderboard
if (isset($_GET['action'])) {
    header('Content-Type: application/json');

    // Determine which username we should act on.
    // Prefer session username, but fall back to an explicit username in the request body when session is missing.
    $user = $_SESSION['username'] ?? null;

    // Parse JSON body once for use below (if needed)
    $requestBody = json_decode(file_get_contents('php://input'), true);

    if (!$user && is_array($requestBody) && !empty($requestBody['username'])) {
        // Validate that the provided username exists in the database.
        $stmt = $conn->prepare("SELECT username FROM userr WHERE username = ?");
        if ($stmt) {
            $stmt->bind_param('s', $requestBody['username']);
            $stmt->execute();
            $stmt->store_result();
            if ($stmt->num_rows > 0) {
                $user = $requestBody['username'];
                // Also store in session so subsequent calls work as expected
                $_SESSION['username'] = $user;
            }
            $stmt->close();
        }
    }

    // Allow username to be passed via query param when session cookies are missing
    if (!$user && !empty($_GET['username'])) {
        $candidate = $_GET['username'];
        $stmt = $conn->prepare("SELECT username FROM userr WHERE username = ?");
        if ($stmt) {
            $stmt->bind_param('s', $candidate);
            $stmt->execute();
            $stmt->store_result();
            if ($stmt->num_rows > 0) {
                $user = $candidate;
                $_SESSION['username'] = $user;
            }
            $stmt->close();
        }
    }

    if (!$user) {
        echo json_encode(['error' => 'not logged in']);
        exit();
    }

    switch ($_GET['action']) {
        case 'getStats':
             // Use GREATEST() to ensure we always return the highest value between total_score and rank_score
            // This prevents displaying lower historical values if scores get out of sync.
            $stmt = $conn->prepare(
                "SELECT total_correct, total_wrong, GREATEST(total_scores, rank_score) AS total_score, GREATEST(total_scores, rank_score) AS rank_score, recent_matches, avatar_seed
                 FROM userr WHERE username = ?"
            );
            $stmt->bind_param('s', $user);
            $stmt->execute();
            $stmt->bind_result($total_correct, $total_wrong, $total_score, $rank_score, $recent_matches, $avatar_seed);
            if ($stmt->fetch()) {
                // Parse stored recent matches from the user record
                $recentMatches = [];
                if (!empty($recent_matches)) {
                    $recentMatches = json_decode($recent_matches, true) ?: [];
                }

                // Also include recent PvP match history from the database (most recent first)
                $pvpMatches = [];
                $pvpStmt = $conn->prepare(
                    "SELECT match_id, player1, player2, player1_score, player2_score, winner, created_at \
                     FROM pvp_match WHERE player1 = ? OR player2 = ? ORDER BY created_at DESC LIMIT 50"
                );
                if ($pvpStmt) {
                    $pvpStmt->bind_param('ss', $user, $user);
                    $pvpStmt->execute();
                    $pvpStmt->bind_result($matchId, $p1, $p2, $p1Score, $p2Score, $winner, $createdAt);
                    while ($pvpStmt->fetch()) {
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

                        $pvpMatches[] = [
                            'mode' => 'PVP',
                            'score' => "{$userScore} - {$oppScore}",
                            'points' => $points,
                            'won' => $won,
                            'opponentName' => $opponent,
                            'timestamp' => $createdAt,
                            'isPVP' => true,
                            'matchId' => $matchId
                        ];
                    }
                    $pvpStmt->close();
                }

                // Merge PvP history and other recent match history (PvP first)
                $combinedMatches = array_merge($pvpMatches, $recentMatches);

                echo json_encode([
                    'total_correct' => $total_correct,
                    'total_wrong'   => $total_wrong,
                    'total_score'   => $total_score,
                    'rank_score'    => $rank_score,
                    'recent_matches'=> json_encode($combinedMatches),
                    'avatar_seed'   => $avatar_seed
                ]);
            } else {
                echo json_encode(['error' => 'no data']);
            }
            $stmt->close();
            exit();
        case 'syncScores':
            // Sync leaderboard/score data so total_score and rank_score match the highest value to avoid inconsistencies.
            $conn->query("UPDATE userr u
                JOIN (SELECT id, GREATEST(total_scores, rank_score) AS max_score FROM userr) m
                ON u.id = m.id
                SET u.total_scores = m.max_score, u.rank_score = m.max_score");
            echo json_encode(['success' => true, 'message' => 'Scores synced for all accounts']);
            exit();
        case 'updateStats':
            $input = $requestBody;
            file_put_contents(__DIR__.'/debug.txt', date('c') . " updateStats called for user=$user input=" . json_encode($input) . "\n", FILE_APPEND);
            if (!$input || !is_array($input)) {
                echo json_encode(['error' => 'invalid json', 'success' => false]);
                exit();
            }

            // Ignore empty/no-op updates to prevent accidental overwrites (e.g., auto-save with zeros)
            $hasAny = false;
            if (isset($input['addScore'])) $hasAny = true;
            foreach (['totalCorrect', 'totalWrong', 'totalScore', 'rankScore'] as $k) {
                if (isset($input[$k]) && (int)$input[$k] !== 0) {
                    $hasAny = true;
                    break;
                }
            }
            if (!$hasAny) {
                if (isset($input['recentMatches']) && is_array($input['recentMatches']) && count($input['recentMatches']) > 0) {
                    $hasAny = true;
                }
            }
            if (!$hasAny && isset($input['avatarSeed']) && trim((string)$input['avatarSeed']) !== '') {
                $hasAny = true;
            }
            if (!$hasAny) {
                // Nothing meaningful to persist, so return success without touching DB
                echo json_encode(['success' => true, 'message' => 'No update needed']);
                exit();
            }

            if (isset($input['addScore']) && !isset($input['totalScore']) && !isset($input['rankScore'])) {
                $inc = (int)$input['addScore'];
                $stmt = $conn->prepare(
                    "UPDATE userr SET total_scores = total_scores + ?, rank_score = rank_score + ? WHERE username = ?"
                );
                $stmt->bind_param('iis', $inc, $inc, $user);
                if (!$stmt->execute()) {
                    echo json_encode(['error' => 'Failed to update scores', 'success' => false]);
                    $stmt->close();
                    exit();
                }
                file_put_contents(__DIR__.'/debug.txt', date('c') . " updateStats: addScore updated rows=" . $stmt->affected_rows . "\n", FILE_APPEND);
                $stmt->close();
            }

            $updates = [];
            $params = [];
            $types = '';
            if (isset($input['totalCorrect'])) { $updates[] = 'total_correct = GREATEST(total_correct, ?)'; $params[] = (int)$input['totalCorrect']; $types .= 'i'; }
            if (isset($input['totalWrong']))   { $updates[] = 'total_wrong = GREATEST(total_wrong, ?)';   $params[] = (int)$input['totalWrong'];   $types .= 'i'; }
            if (isset($input['totalScore'])) {
                // Never allow total_scores to drop below what it already is in the database
                $updates[] = 'total_scores = GREATEST(total_scores, ?)';
                $params[] = (int)$input['totalScore'];
                $types .= 'i';
            }
            if (isset($input['rankScore'])) {
                // Never allow rank_score to drop below what it already is in the database
                $rs = (int)$input['rankScore'];
                $updates[] = 'rank_score = GREATEST(rank_score, ?)';
                $params[] = $rs;
                $types .= 'i';
                if (!isset($input['totalScore'])) {
                    $updates[] = 'total_scores = GREATEST(total_scores, ?)';
                    $params[] = $rs;
                    $types .= 'i';
                }
            }
            if (isset($input['avatarSeed']))   { $updates[] = 'avatar_seed = ?';   $params[] = $input['avatarSeed'];        $types .= 's'; }
            if (isset($input['recentMatches'])) {
                // Only update recent_matches when there are actual items to save.
                // This prevents empty auto-save payloads from wiping history.
                $recentIncoming = $input['recentMatches'];
                if (!is_array($recentIncoming)) {
                    $decoded = json_decode($recentIncoming, true);
                    $recentIncoming = is_array($decoded) ? $decoded : [];
                }

                if (count($recentIncoming) > 0) {
                    // Merge with stored history so we keep up to the last 10 matches.
                    $stmtExisting = $conn->prepare("SELECT recent_matches FROM userr WHERE username = ?");
                    $existingMatches = [];
                    if ($stmtExisting) {
                        $stmtExisting->bind_param('s', $user);
                        $stmtExisting->execute();
                        $stmtExisting->bind_result($existingJson);
                        if ($stmtExisting->fetch()) {
                            $decoded = json_decode($existingJson, true);
                            if (is_array($decoded)) {
                                $existingMatches = $decoded;
                            }
                        }
                        $stmtExisting->close();
                    }

                    $merged = array_merge($existingMatches, $recentIncoming);

                    // Optional: remove duplicates by matchId when present
                    $seen = [];
                    $cleaned = [];
                    foreach ($merged as $match) {
                        if (!is_array($match)) continue;
                        $key = $match['matchId'] ?? null;
                        if ($key) {
                            if (isset($seen[$key])) continue;
                            $seen[$key] = true;
                        }
                        $cleaned[] = $match;
                    }

                    $recent = array_slice($cleaned, -5);
                    $updates[] = 'recent_matches = ?';
                    $params[] = json_encode($recent);
                    $types .= 's';
                }
            }

            if (count($updates) > 0) {
                $sql = 'UPDATE userr SET ' . implode(', ', $updates) . ' WHERE username = ?';
                $stmt = $conn->prepare($sql);
                if (!$stmt) {
                    echo json_encode(['error' => 'Prepare failed: ' . $conn->error, 'success' => false]);
                    exit();
                }
                $types .= 's';
                $params[] = $user;
                if (!$stmt->bind_param($types, ...$params)) {
                    echo json_encode(['error' => 'Bind failed: ' . $stmt->error, 'success' => false]);
                    $stmt->close();
                    exit();
                }
                if (!$stmt->execute()) {
                    echo json_encode(['error' => 'Execute failed: ' . $stmt->error, 'success' => false]);
                    $stmt->close();
                    exit();
                }
                file_put_contents(__DIR__.'/debug.txt', date('c') . " updateStats: main update affected=" . $stmt->affected_rows . " updates=" . implode(', ', $updates) . "\n", FILE_APPEND);
                $stmt->close();

                // Ensure both scores remain in sync (never decrease)
                $stmtSync = $conn->prepare(
                    "UPDATE userr SET total_scores = GREATEST(total_scores, rank_score), rank_score = GREATEST(total_scores, rank_score) WHERE username = ?"
                );
                if ($stmtSync) {
                    $stmtSync->bind_param('s', $user);
                    $stmtSync->execute();
                    file_put_contents(__DIR__.'/debug.txt', date('c') . " updateStats: sync update affected=" . $stmtSync->affected_rows . "\n", FILE_APPEND);
                    $stmtSync->close();
                }
            }

            // Update session with the latest authoritative stats
            $stmt = $conn->prepare(
                "SELECT total_correct, total_wrong, GREATEST(total_scores, rank_score) AS total_score, GREATEST(total_scores, rank_score) AS rank_score, recent_matches, avatar_seed FROM userr WHERE username = ?"
            );
            $stmt->bind_param('s', $user);
            $stmt->execute();
            $stmt->bind_result($total_correct, $total_wrong, $total_score, $rank_score, $recent_matches, $avatar_seed);
            if ($stmt->fetch()) {
                $_SESSION['total_correct'] = $total_correct;
                $_SESSION['total_wrong'] = $total_wrong;
                $_SESSION['total_score'] = $total_score;
                $_SESSION['rank_score'] = $rank_score;
                $_SESSION['recent_matches'] = $recent_matches;
                $_SESSION['avatar_seed'] = $avatar_seed;
            }
            $stmt->close();

            // Log what we are returning so we can debug why scores may not persist
            file_put_contents(__DIR__.'/debug.txt', date('c') . " updateStats result: total_score=$total_score rank_score=$rank_score total_correct=$total_correct total_wrong=$total_wrong\n", FILE_APPEND);

            // Return the authoritative stats so the client can sync immediately
            echo json_encode([
                'success' => true,
                'message' => 'Stats updated successfully',
                'total_correct' => $total_correct,
                'total_wrong' => $total_wrong,
                'total_score' => $total_score,
                'rank_score' => $rank_score,
                'recent_matches' => $recent_matches,
                'avatar_seed' => $avatar_seed
            ]);
            exit();
        case 'joinPvpQueue':
            // Ensure user has exactly one queue row (unique index ensures it)
            $stmt = $conn->prepare("INSERT INTO pvp_queues (username, status) VALUES (?, 'waiting') ON DUPLICATE KEY UPDATE status = 'waiting', opponent_username = NULL, match_id = NULL");
            $stmt->bind_param('s', $user);
            $stmt->execute();
            $stmt->close();

            $stmt = $conn->prepare("SELECT username FROM pvp_queues WHERE status = 'waiting' AND username != ? LIMIT 1");
            $stmt->bind_param('s', $user);
            $stmt->execute();
            $result = $stmt->get_result();
            if ($result && $result->num_rows > 0) {
                $row = $result->fetch_assoc();
                $opponent = $row['username'];
                $match_id = uniqid('pvp_', true);

                file_put_contents(__DIR__.'/debug.txt', date('c') . " joinPvpQueue: matched user=$user with opponent=$opponent match_id=$match_id\n", FILE_APPEND);

                // Mark both players as matched and set match_id (use prepared statements to avoid quoting issues)
                $updateStmt = $conn->prepare("UPDATE pvp_queues SET status = 'matched', opponent_username = ?, match_id = ? WHERE username = ?");
                $updateStmt->bind_param('sss', $opponent, $match_id, $user);
                $updateStmt->execute();

                $updateStmt->bind_param('sss', $user, $match_id, $opponent);
                $updateStmt->execute();
                $updateStmt->close();

                // Create match record
                $insertMatchStmt = $conn->prepare("INSERT INTO pvp_match (match_id, player1, player2) VALUES (?, ?, ?)");
                $insertMatchStmt->bind_param('sss', $match_id, $user, $opponent);
                $insertMatchStmt->execute();
                $insertMatchStmt->close();

                echo json_encode(['success' => true, 'message' => 'Matched!', 'opponent' => $opponent, 'match_id' => $match_id]);
            } else {
                file_put_contents(__DIR__.'/debug.txt', date('c') . " joinPvpQueue: waiting (no opponent yet) user=$user\n", FILE_APPEND);
                echo json_encode(['success' => true, 'message' => 'Waiting for opponent']);
            }
            exit();
        case 'checkPvpQueue':
            file_put_contents(__DIR__.'/debug.txt', date('c') . " checkPvpQueue: user=$user\n", FILE_APPEND);
            $stmt = $conn->prepare("SELECT status, opponent_username, match_id FROM pvp_queues WHERE username = ?");
            $stmt->bind_param('s', $user);
            $stmt->execute();
            $stmt->bind_result($status, $opponent, $match_id);
            if ($stmt->fetch()) {
                file_put_contents(__DIR__.'/debug.txt', date('c') . " checkPvpQueue: user=$user status=$status opponent=$opponent match_id=$match_id\n", FILE_APPEND);
                echo json_encode([ 'success' => true, 'status' => $status, 'opponent' => $opponent, 'match_id' => $match_id ]);
            } else {
                file_put_contents(__DIR__.'/debug.txt', date('c') . " checkPvpQueue: user=$user not in queue\n", FILE_APPEND);
                echo json_encode([ 'success' => false, 'message' => 'Not in queue', 'status' => 'not_in_queue' ]);
            }
            $stmt->close();
            exit();
        case 'submitPvpScore':
            $input = json_decode(file_get_contents('php://input'), true);
            if (!$input || !isset($input['match_id']) || !isset($input['score'])) {
                echo json_encode(['error' => 'Invalid data']);
                exit();
            }
            $match_id = $input['match_id'];
            $score = (int)$input['score'];
            // Find the match
            $stmt = $conn->prepare("SELECT player1, player2, player1_score, player2_score FROM pvp_match WHERE match_id = ?");
            $stmt->bind_param('s', $match_id);
            $stmt->execute();
            $stmt->bind_result($p1, $p2, $s1, $s2);
            if ($stmt->fetch()) {
                if ($p1 == $user) {
                    $stmt_update = $conn->prepare("UPDATE pvp_match SET player1_score = ? WHERE match_id = ?");
                    $stmt_update->bind_param('is', $score, $match_id);
                    $stmt_update->execute();
                    $s1 = $score;
                } elseif ($p2 == $user) {
                    $stmt_update = $conn->prepare("UPDATE pvp_match SET player2_score = ? WHERE match_id = ?");
                    $stmt_update->bind_param('is', $score, $match_id);
                    $stmt_update->execute();
                    $s2 = $score;
                }
                // Check if both submitted
                if ($s1 > 0 && $s2 > 0) {
                    $winner = $s1 > $s2 ? $p1 : ($s2 > $s1 ? $p2 : null);
                    $stmt_update = $conn->prepare("UPDATE pvp_match SET winner = ?, status = 'completed' WHERE match_id = ?");
                    $stmt_update->bind_param('ss', $winner, $match_id);
                    $stmt_update->execute();
                    // Update user stats
                    if ($winner == $p1) {
                        $stmt_update_user = $conn->prepare("UPDATE userr SET rank_score = rank_score + 500 WHERE username = ?");
                        $stmt_update_user->bind_param('s', $p1);
                        $stmt_update_user->execute();
                        $stmt_update_user = $conn->prepare("UPDATE userr SET rank_score = GREATEST(0, rank_score - 500) WHERE username = ?");
                        $stmt_update_user->bind_param('s', $p2);
                        $stmt_update_user->execute();
                    } elseif ($winner == $p2) {
                        $stmt_update_user = $conn->prepare("UPDATE userr SET rank_score = rank_score + 500 WHERE username = ?");
                        $stmt_update_user->bind_param('s', $p2);
                        $stmt_update_user->execute();
                        $stmt_update_user = $conn->prepare("UPDATE userr SET rank_score = GREATEST(0, rank_score - 500) WHERE username = ?");
                        $stmt_update_user->bind_param('s', $p1);
                        $stmt_update_user->execute();
                    }
                    // Sync total_scores to ensure it matches or exceeds rank_score
                    $stmt_sync = $conn->prepare("UPDATE userr SET total_scores = GREATEST(total_scores, rank_score) WHERE username = ? OR username = ?");
                    $stmt_sync->bind_param('ss', $p1, $p2);
                    $stmt_sync->execute();
                    $stmt_sync->close();
                }
                echo json_encode(['success' => true]);
            } else {
                echo json_encode(['error' => 'Match not found']);
            }
            $stmt->close();
            exit();
        case 'leavePvpQueue':
            $stmt = $conn->prepare("DELETE FROM pvp_queues WHERE username = ?");
            $stmt->bind_param('s', $user);
            $stmt->execute();
            echo json_encode(['success' => true]);
            exit();
        case 'getPvpResult':
            if (!isset($_GET['match_id'])) {
                echo json_encode(['error' => 'No match_id']);
                exit();
            }
            $match_id = $_GET['match_id'];
            $stmt = $conn->prepare("SELECT player1, player2, player1_score, player2_score, winner, status FROM pvp_match WHERE match_id = ?");
            $stmt->bind_param('s', $match_id);
            $stmt->execute();
            $stmt->bind_result($p1, $p2, $s1, $s2, $winner, $status);
            if ($stmt->fetch()) {
                echo json_encode([
                    'status' => $status,
                    'player1' => $p1,
                    'player2' => $p2,
                    'player1_score' => $s1,
                    'player2_score' => $s2,
                    'winner' => $winner
                ]);
            } else {
                echo json_encode(['error' => 'Match not found']);
            }
            $stmt->close();
            exit();
        case 'leaderboard':
            // Leaderboard should reflect the rank points system (rank_score) so it stays synced with dashboard rank.
            // Show all players, including those with 0 points
            // Use GREATEST() to make sure the leaderboard reflects the highest known score for each player.
            $res = $conn->query("SELECT username, GREATEST(total_scores, rank_score) AS total_score, GREATEST(total_scores, rank_score) AS rank_score, avatar_seed FROM userr ORDER BY GREATEST(total_scores, rank_score) DESC");
            $out = [];
            if ($res) {
                while ($row = $res->fetch_assoc()) {
                    $out[] = $row;
                }
            }
            // If no players, still return empty array to prevent errors
            echo json_encode($out);
            exit();
    }
}

// nothing else to handle here
?>