<?php
$host = "localhost";
$user = "root";
$pass = "";
$db   = "GulfCenter"; // Make sure this matches the DB name you imported

$conn = new mysqli($host, $user, $pass, $db);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
?>
