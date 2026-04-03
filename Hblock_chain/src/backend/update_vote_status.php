<?php
// backend/update_vote_status.php

session_start();
require_once "db.php";

// Set JSON response header
header('Content-Type: application/json');

// ✅ 1. Check login
if (!isset($_SESSION['voter_id'])) {
    http_response_code(401);
    echo json_encode([
        'success' => false,
        'message' => 'Not authenticated'
    ]);
    exit();
}

// ✅ 2. Read JSON input properly
$data = json_decode(file_get_contents('php://input'), true);

// Debug (optional - remove later)
// file_put_contents("debug.txt", print_r($data, true));

$candidate_id = $data['candidate_id'] ?? null;
$transaction_hash = $data['transaction_hash'] ?? null;

// ✅ 3. FIXED validation (IMPORTANT)
if ($candidate_id === null || empty($transaction_hash)) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => 'Missing data'
    ]);
    exit();
}

$voter_id = $_SESSION['voter_id'];

// ✅ 4. Check if already voted
$checkStmt = $conn->prepare("SELECT voted FROM voters WHERE id = ?");
$checkStmt->bind_param("i", $voter_id);
$checkStmt->execute();
$result = $checkStmt->get_result();

if ($row = $result->fetch_assoc()) {
    if (!empty($row['voted'])) {
        echo json_encode([
            'success' => false,
            'message' => 'Already voted'
        ]);
        exit();
    }
}
$checkStmt->close();

// ✅ 5. Update voting status
$stmt = $conn->prepare("
    UPDATE voters 
    SET voted = 1, 
        vote_timestamp = NOW(), 
        transaction_hash = ? 
    WHERE id = ?
");

$stmt->bind_param("si", $transaction_hash, $voter_id);

// ❌ If update fails → show error
if (!$stmt->execute()) {
    echo json_encode([
        'success' => false,
        'message' => 'Update failed',
        'error' => $stmt->error
    ]);
    exit();
}

// ✅ 6. Update session
$_SESSION['has_voted'] = true;

// ✅ 7. Insert into votes table (optional but good)
$voteStmt = $conn->prepare("
    INSERT INTO votes (voter_id, candidate_id, transaction_hash) 
    VALUES (?, ?, ?)
");

$voteStmt->bind_param("iis", $voter_id, $candidate_id, $transaction_hash);

// If this fails, don’t break main flow
$voteStmt->execute();
$voteStmt->close();

// ✅ 8. Success response
echo json_encode([
    'success' => true,
    'message' => 'Vote recorded successfully'
]);

// Close connections
$stmt->close();
$conn->close();
?>