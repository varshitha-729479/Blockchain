<?php
echo "<h2>System Check</h2>";

// Check PHP version
echo "<p>PHP Version: " . phpversion() . "</p>";

// Check if db.php exists
$dbPaths = ['../db.php', '../../db.php', '../../../db.php', 'db.php'];
foreach ($dbPaths as $path) {
    if (file_exists($path)) {
        echo "<p style='color:green'>✓ Found db.php at: $path</p>";
    } else {
        echo "<p style='color:red'>✗ db.php not found at: $path</p>";
    }
}

// Try to connect to database
$host = 'localhost';
$username = 'root';
$password = 'drVa@729479';
$database = 'voting_db';

$conn = new mysqli($host, $username, $password, $database);

if ($conn->connect_error) {
    echo "<p style='color:red'>✗ Database connection failed: " . $conn->connect_error . "</p>";
} else {
    echo "<p style='color:green'>✓ Database connection successful</p>";
    
    // Check if candidates table exists
    $result = $conn->query("SHOW TABLES LIKE 'candidates'");
    if ($result->num_rows > 0) {
        echo "<p style='color:green'>✓ Candidates table exists</p>";
        
        // Count records
        $count = $conn->query("SELECT COUNT(*) as total FROM candidates");
        $row = $count->fetch_assoc();
        echo "<p>Total candidates: " . $row['total'] . "</p>";
    } else {
        echo "<p style='color:orange'>⚠ Candidates table does not exist. It will be created automatically.</p>";
    }
    
    $conn->close();
}

echo "<h3>Current Directory:</h3>";
echo "<p>" . __DIR__ . "</p>";
?>