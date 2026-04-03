<?php
require_once 'config.php';

$conn = getConnection();

// Get election timing
$timing_sql = "SELECT start_time, end_time FROM election_timing ORDER BY id DESC LIMIT 1";
$timing_result = $conn->query($timing_sql);
$timing = null;
if ($timing_result && $timing_result->num_rows > 0) {
    $timing = $timing_result->fetch_assoc();
}

// Get candidates count
$count_sql = "SELECT COUNT(*) as total FROM candidates";
$count_result = $conn->query($count_sql);
$total_candidates = $count_result ? $count_result->fetch_assoc()['total'] : 0;

echo json_encode([
    'success' => true,
    'timing' => $timing,
    'total_candidates' => $total_candidates
]);

$conn->close();
?>