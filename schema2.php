<?php
$conn=new mysqli("localhost","root","","login_db");
$res=$conn->query("SHOW COLUMNS FROM userr");
while($row=$res->fetch_assoc()){echo $row["Field"]."\n";} 
?>
