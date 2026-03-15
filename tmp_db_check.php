<?php
require 'config.php';

$res = $conn->query("SELECT username,total_scores AS total_score,rank_score,total_correct,total_wrong,recent_matches FROM userr LIMIT 5");
if (!$res) {
    echo "DB query failed: " . $conn->error . "\n";
    exit(1);
}

while ($row = $res->fetch_assoc()) {
    echo json_encode($row) . "\n";
}
