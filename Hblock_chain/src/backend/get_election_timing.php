<?php
// backend/get_election_timing.php
header('Content-Type: application/json');

require_once 'db.php';

date_default_timezone_set('Asia/Kolkata');

$query = "SELECT start_time, end_time FROM election_timing ORDER BY id DESC LIMIT 1";
$result = $conn->query($query);

if ($result->num_rows > 0) {
    $timing = $result->fetch_assoc();
    echo json_encode(['success' => true, 'timing' => $timing]);
} else {
    echo json_encode(['success' => false, 'message' => 'No timing set']);
}

$conn->close();
?>