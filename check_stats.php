<?php
$c = new mysqli('localhost','root','','login_db');
$u = 'owap';
$r = $c->query("SELECT total_correct,total_wrong,total_scores,rank_score,recent_matches FROM userr WHERE username='".$c->real_escape_string($u)."'");
$row = $r->fetch_assoc();
var_export($row);
