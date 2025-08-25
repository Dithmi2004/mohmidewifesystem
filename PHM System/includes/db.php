<?php
$host = "localhost";
$user = "root";      // ⚠️ only use root locally; on InfinityFree you'll need the DB username from cPanel
$pass = "";
$db   = "phmsystem";

$conn = new mysqli($host, $user, $pass, $db);

// check connection without using 'die'
if ($conn->connect_errno) {
    echo "Database connection failed.";
    exit; 
}
?>
