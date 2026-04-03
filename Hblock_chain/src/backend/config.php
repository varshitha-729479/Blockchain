<?php
// Try different possible paths to db.php
$possiblePaths = [
    '../db.php',           // If db.php is one level above backend
    '../../db.php',        // If db.php is two levels above
    '../../../db.php',     // If db.php is three levels above
    'db.php',              // If db.php is in same folder
];

$dbFound = false;
foreach ($possiblePaths as $path) {
    if (file_exists($path)) {
        require_once $path;
        $dbFound = true;
        break;
    }
}


if (!$dbFound) {
    // If db.php not found, try direct connection
    $host = 'localhost';
    $username = 'root';
    $password = 'drVa@729479';
    $database = 'voting_db';
    
    $conn = new mysqli($host, $username, $password, $database);
    
    if ($conn->connect_error) {
        echo json_encode([
            'success' => false, 
            'message' => 'Database connection failed: ' . $conn->connect_error
        ]);
        exit;
    }
    
    date_default_timezone_set('Asia/Kolkata');
    $conn->query("SET time_zone = '+05:30'");
}

// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Set JSON header
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Start session if needed
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>