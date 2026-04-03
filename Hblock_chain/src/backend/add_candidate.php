<?php
// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Set JSON header
header('Content-Type: application/json');

try {
    require_once 'config.php';
    
    global $conn;
    
    // Check connection
    if (!isset($conn) || $conn->connect_error) {
        throw new Exception('Database connection failed');
    }
    
    // Get JSON data
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!$input) {
        throw new Exception('No data received or invalid JSON');
    }
    
    // Validate required fields
    if (!isset($input['name']) || empty(trim($input['name']))) {
        throw new Exception('Candidate name is required');
    }
    
    if (!isset($input['party']) || empty(trim($input['party']))) {
        throw new Exception('Party name is required');
    }
    
    if (!isset($input['position']) || empty(trim($input['position']))) {
        throw new Exception('Position is required');
    }
    
    // Prepare data
    $name = $conn->real_escape_string(trim($input['name']));
    $age = isset($input['age']) && !empty($input['age']) ? intval($input['age']) : 'NULL';
    $party = $conn->real_escape_string(trim($input['party']));
    $constituency = isset($input['constituency']) ? $conn->real_escape_string(trim($input['constituency'])) : '';
    $position = $conn->real_escape_string(trim($input['position']));
    $symbol = isset($input['symbol']) ? $conn->real_escape_string(trim($input['symbol'])) : '';
    $experience = isset($input['experience']) ? $conn->real_escape_string(trim($input['experience'])) : '';
    $education = isset($input['education']) ? $conn->real_escape_string(trim($input['education'])) : '';
    $manifesto = isset($input['manifesto']) ? $conn->real_escape_string(trim($input['manifesto'])) : '';
    $photo_url = isset($input['photo_url']) ? $conn->real_escape_string(trim($input['photo_url'])) : '';
    $party_color = isset($input['party_color']) ? $conn->real_escape_string($input['party_color']) : '#1a73e8';
    
    // Insert into database
    $sql = "INSERT INTO candidates (name, age, party, constituency, position, symbol, experience, education, manifesto, photo_url, party_color) 
            VALUES ('$name', $age, '$party', '$constituency', '$position', '$symbol', '$experience', '$education', '$manifesto', '$photo_url', '$party_color')";
    
    if ($conn->query($sql)) {
        echo json_encode([
            'success' => true, 
            'message' => 'Candidate added successfully',
            'candidate_id' => $conn->insert_id
        ]);
    } else {
        throw new Exception('Database error: ' . $conn->error);
    }
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false, 
        'message' => $e->getMessage()
    ]);
}

if (isset($conn)) {
    $conn->close();
}
?>