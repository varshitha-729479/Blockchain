<?php
// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Set JSON header
header('Content-Type: application/json');

try {
    // Include config
    require_once 'config.php';
    
    global $conn;
    
    // Check if connection exists
    if (!isset($conn) || $conn->connect_error) {
        throw new Exception('Database connection failed');
    }
    
    // Check if table exists
    $tableCheck = $conn->query("SHOW TABLES LIKE 'candidates'");
    if ($tableCheck->num_rows == 0) {
        // Create the table if it doesn't exist
        $createTable = "CREATE TABLE IF NOT EXISTS candidates (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(255) NOT NULL,
            age INT NULL,
            party VARCHAR(255) NOT NULL,
            constituency VARCHAR(255) NULL,
            position VARCHAR(255) NOT NULL,
            symbol VARCHAR(100) NULL,
            experience TEXT NULL,
            education VARCHAR(255) NULL,
            manifesto TEXT NULL,
            photo_url TEXT NULL,
            party_color VARCHAR(20) DEFAULT '#1a73e8',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        )";
        
        if (!$conn->query($createTable)) {
            throw new Exception('Failed to create table: ' . $conn->error);
        }
        
        // Insert sample data
        $insertSample = "INSERT INTO candidates (name, age, party, constituency, position, symbol, experience, education, manifesto) VALUES 
        ('Nara Chandrababu Naidu', 74, 'Telugu Desam Party', 'Kuppam Constituency', 'Former Chief Minister', 'Bicycle', 'Former Chief Minister, 40+ years in politics', 'Master\'s in Economics', 'Development, Infrastructure, IT Revolution'),
        ('Y.S. Jagan Mohan Reddy', 51, 'Yuvajana Sramika Rythu Congress Party (YSRCP)', 'Pulivendla Constituency', 'Chief Minister', 'Fan', 'Current Chief Minister, 10+ years in politics', 'Bachelor of Commerce', 'Welfare Schemes, Education, Healthcare')";
        
        $conn->query($insertSample);
    }
    
    // Get all candidates
    $sql = "SELECT * FROM candidates ORDER BY created_at DESC";
    $result = $conn->query($sql);
    
    if (!$result) {
        throw new Exception('Query failed: ' . $conn->error);
    }
    
    $candidates = [];
    if ($result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $candidates[] = $row;
        }
    }
    
    echo json_encode([
        'success' => true,
        'candidates' => $candidates,
        'count' => count($candidates)
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage(),
        'error' => true
    ]);
}

if (isset($conn)) {
    $conn->close();
}
?>