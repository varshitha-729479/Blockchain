<?php
// backend/check_vote_eligibility.php
session_start();
header('Content-Type: application/json');

require_once 'db.php';

date_default_timezone_set('Asia/Kolkata');

if (!isset($_SESSION['voter_id'])) {
    echo json_encode(['eligible' => false, 'message' => 'Not logged in']);
    exit();
}

$voterId = $_SESSION['voter_id'];

// Check if already voted
$checkVoted = $conn->prepare("SELECT voted FROM voters WHERE id = ?");
$checkVoted->bind_param("i", $voterId);
$checkVoted->execute();
$result = $checkVoted->get_result();
$voter = $result->fetch_assoc();

if ($voter['voted']) {
    echo json_encode(['eligible' => false, 'message' => 'You have already cast your vote']);
    exit();
}

// Check election timing
$timingQuery = "SELECT start_time, end_time FROM election_timing ORDER BY id DESC LIMIT 1";
$timingResult = $conn->query($timingQuery);

if ($timingResult->num_rows === 0) {
    echo json_encode(['eligible' => false, 'message' => 'Election timing has not been set by admin']);
    exit();
}

$timing = $timingResult->fetch_assoc();
$now = date('Y-m-d H:i:s');

if ($now < $timing['start_time']) {
    $startDate = date('d M Y, h:i A', strtotime($timing['start_time']));
    echo json_encode([
        'eligible' => false, 
        'message' => "Voting has not started yet. Voting will begin on $startDate",
        'start_time' => $timing['start_time']
    ]);
    exit();
}

if ($now > $timing['end_time']) {
    $endDate = date('d M Y, h:i A', strtotime($timing['end_time']));
    echo json_encode([
        'eligible' => false, 
        'message' => "Voting period has ended. Voting ended on $endDate",
        'end_time' => $timing['end_time']
    ]);
    exit();
}

echo json_encode(['eligible' => true, 'message' => 'You can vote now']);
$conn->close();
?>