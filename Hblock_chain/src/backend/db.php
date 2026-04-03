<?php
$host = 'localhost';
$username = 'root';
$password = 'drVa@729479';  // IMPORTANT: Must be empty
$database = 'voting_db';

$conn = new mysqli($host, $username, $password, $database);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

date_default_timezone_set('Asia/Kolkata');
$conn->query("SET time_zone = '+05:30'");
?>