<?php
require_once 'config.php';

$input = json_decode(file_get_contents('php://input'), true);
$conn = getConnection();

// Clear existing timings
$conn->query("TRUNCATE TABLE election_timing");

$start_time = isset($input['start_time']) && !empty($input['start_time']) ? "'" . $conn->real_escape_string($input['start_time']) . "'" : "NULL";
$end_time = isset($input['end_time']) && !empty($input['end_time']) ? "'" . $conn->real_escape_string($input['end_time']) . "'" : "NULL";

$sql = "INSERT INTO election_timing (start_time, end_time) VALUES ($start_time, $end_time)";

if ($conn->query($sql)) {
    echo json_encode(['success' => true, 'message' => 'Election timing updated successfully']);
} else {
    echo json_encode(['success' => false, 'message' => 'Error updating timing: ' . $conn->error]);
}

$conn->close();
?>