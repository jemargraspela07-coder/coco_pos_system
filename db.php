<?php
$host = "localhost";
$dbname = "coco_pos_system";
$user = "root"; // i-adjust kung iba ang DB user mo
$pass = "";

$conn = new mysqli($host, $user, $pass, $dbname);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
?>
