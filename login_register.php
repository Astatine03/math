<?php
session_start();
include 'config.php';

// log incoming POST data for debugging
if (
    $_SERVER['REQUEST_METHOD'] === 'POST'
) {
    // Removed logging of sensitive POST data for security
}


// ensure user table exists with all required columns
$conn->query("CREATE TABLE IF NOT EXISTS userr (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    email VARCHAR(100) NOT NULL,
    bday DATE NOT NULL,
    password VARCHAR(255) NOT NULL,
    total_correct INT NOT NULL DEFAULT 0,
    total_wrong INT NOT NULL DEFAULT 0,
    total_scores INT NOT NULL DEFAULT 0,
    rank_score INT NOT NULL DEFAULT 0,
    recent_matches TEXT NOT NULL DEFAULT '[]',
    avatar_seed VARCHAR(100) NOT NULL DEFAULT 'Felix'
) ENGINE=InnoDB;");

// Ensure all required columns exist (in case table was created previously without them)
$requiredCols = [
    'total_correct'  => 'INT NOT NULL DEFAULT 0',
    'total_wrong'    => 'INT NOT NULL DEFAULT 0',
    'total_scores'   => 'INT NOT NULL DEFAULT 0',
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

// logout support
if (isset($_GET['logout'])) {
    // Save current session stats to DB before clearing session
    if (isset($_SESSION['username']) && isset($_SESSION['total_correct'])) {
        file_put_contents(__DIR__.'/debug.txt', date('c') . " Logout save: user=" . $_SESSION['username'] . " total_correct=" . $_SESSION['total_correct'] . " total_wrong=" . $_SESSION['total_wrong'] . " total_score=" . $_SESSION['total_score'] . "\n", FILE_APPEND);
        $stmt = $conn->prepare("UPDATE userr SET total_correct = GREATEST(total_correct, ?), total_wrong = GREATEST(total_wrong, ?), total_scores = GREATEST(total_scores, ?), rank_score = GREATEST(rank_score, ?), recent_matches = ?, avatar_seed = ? WHERE username = ?");
        $stmt->bind_param('iiiisss', $_SESSION['total_correct'], $_SESSION['total_wrong'], $_SESSION['total_score'], $_SESSION['rank_score'], $_SESSION['recent_matches'], $_SESSION['avatar_seed'], $_SESSION['username']);
        $result = $stmt->execute();
        file_put_contents(__DIR__.'/debug.txt', date('c') . " Logout save result: " . ($result ? 'success' : 'fail') . " affected=" . $stmt->affected_rows . " error=" . $stmt->error . "\n", FILE_APPEND);
        $stmt->close();
    }
    
    // Clear all session variables
    session_unset();
    // Destroy the session
    session_destroy();
    // Clear any cached data
    header("Cache-Control: no-cache, no-store, must-revalidate");
    header("Pragma: no-cache");
    header("Expires: 0");
    // Redirect to main page
    header("Location: index.php");
    exit();
}

// registration handler (triggered either by button or by presence of fields)
if (isset($_POST['regUser']) && isset($_POST['regPassword'])) {
    $username  = trim($_POST['regUser']);
    $email     = trim($_POST['regEmail']);
    $bday = trim($_POST['regBirth']);
    $password  = password_hash($_POST['regPassword'], PASSWORD_DEFAULT);

    // ensure fields not empty (could also be validated client‑side)
    if (!$username || !$email || !$bday || !$password) {
        $msg = "Please fill in all required fields.";
        $_SESSION['error'] = $msg;
        header("Location: index.php");
        exit();
    }

    // check for existing username
    $stmt = $conn->prepare("SELECT id FROM userr WHERE username = ?");
    if (!$stmt) {
        $msg = "Database error (checking existing user): " . $conn->error;
        $_SESSION['error'] = $msg;
        header("Location: index.php");
        exit();
    }
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $stmt->store_result();
    if ($stmt->num_rows > 0) {
        $_SESSION['error'] = "Username already exists. Please choose another.";
        $stmt->close();
        header("Location: index.php");
        exit();
    }
    $stmt->close();

    // insert new user with all required fields
    $stmt = $conn->prepare(
        "INSERT INTO userr (username, email, bday, password, total_correct, total_wrong, total_scores, rank_score, recent_matches, avatar_seed) VALUES (?, ?, ?, ?, 0, 0, 0, 0, '[]', 'Felix')"
    );
    if (!$stmt) {
        $msg = "Database error (prepare insert user): " . $conn->error;
        $_SESSION['error'] = $msg;
        header("Location: index.php");
        exit();
    }
    $stmt->bind_param("ssss", $username, $email, $bday, $password);
    if (!$stmt->execute()) {
        $msg = "Database error (execute insert): " . $stmt->error;
        $_SESSION['error'] = $msg;
        $stmt->close();
        header("Location: index.php");
        exit();
    }
    $stmt->close();

    // automatically sign the user in
    $_SESSION['username'] = $username;
    $_SESSION['email'] = $email;
    $_SESSION['bday'] = $bday;
    $_SESSION['message'] = "Account created! Welcome, $username.";
    header("Location: index.php");
    exit();
}

// login handler (triggered by form post fields)
if (isset($_POST['logUser']) && isset($_POST['logPassword'])) {
    $username = trim($_POST['logUser']);
    $password = $_POST['logPassword'];

    $stmt = $conn->prepare("SELECT password, email, bday FROM userr WHERE username = ?");
    if (!$stmt) {
        $msg = "Database error (login prepare): " . $conn->error;
        $_SESSION['error'] = $msg;
        header("Location: index.php");
        exit();
    }
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $stmt->bind_result($hash, $email, $bday);
    if ($stmt->fetch() && password_verify($password, $hash)) {
        $_SESSION['username'] = $username;
        $_SESSION['email'] = $email;
        $_SESSION['bday'] = $bday;
        $stmt->close();
        
        // Ensure stats columns exist for this user
        $requiredCols = [
            'total_correct'  => 'INT NOT NULL DEFAULT 0',
            'total_wrong'    => 'INT NOT NULL DEFAULT 0',
            'total_scores'   => 'INT NOT NULL DEFAULT 0',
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
        
        // Load user stats data to ensure progress is available immediately after login
        // Use GREATEST() so we never show a lower score due to temporary desync between total_score and rank_score.
        $stmt = $conn->prepare("SELECT total_correct, total_wrong, GREATEST(total_scores, rank_score) AS total_score, GREATEST(total_scores, rank_score) AS rank_score, recent_matches, avatar_seed FROM userr WHERE username = ?");
        if ($stmt) {
            $stmt->bind_param("s", $username);
            $stmt->execute();
            $stmt->bind_result($total_correct, $total_wrong, $total_score, $rank_score, $recent_matches, $avatar_seed);
            if ($stmt->fetch()) {
                // Store stats in session for immediate access
                $_SESSION['total_correct'] = $total_correct;
                $_SESSION['total_wrong'] = $total_wrong;
                $_SESSION['total_score'] = $total_score;
                $_SESSION['rank_score'] = $rank_score;
                $_SESSION['recent_matches'] = $recent_matches;
                $_SESSION['avatar_seed'] = $avatar_seed;
                file_put_contents(__DIR__.'/debug.txt', date('c') . " Login load: user=$username total_correct=$total_correct total_wrong=$total_wrong total_score=$total_score rank_score=$rank_score\n", FILE_APPEND);
            }
            $stmt->close();
        }
        
        header("Location: index.php");
        exit();
    }
    $stmt->close();

    $msg = "Invalid username or password for user '$username'";
    $_SESSION['error'] = $msg;
    $_SESSION['logUser'] = $username;
    header("Location: index.php");
    exit();
}
?>   
