<?php
// backend/login.php
session_start();
require_once "db.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../voter-login.html");
    exit();
}
$name = trim($_POST['Person_name'] ?? ''); // New: Get name from form
$aadhar = trim($_POST['aadhar'] ?? '');
$password = $_POST['password'] ?? '';

if (empty($aadhar) || empty($password) || empty($name)) {
    die("❌ All fields are required.");
}

// Get user with voting status
$stmt = $conn->prepare("SELECT id, name, aadhar, password, voted FROM voters WHERE aadhar = ? AND name = ?");
$stmt->bind_param("ss", $aadhar, $name);
$stmt->execute();
$result = $stmt->get_result();

if ($row = $result->fetch_assoc()) {
    if ($password === $row['password']) {
        // Store ALL necessary info in session
        $_SESSION['voter_id'] = $row['id'];
        $_SESSION['voter_name'] = $row['name'];
        $_SESSION['voter_aadhar'] = $row['aadhar'];
        $_SESSION['has_voted'] = (bool)$row['voted']; // Critical: Store voting status
        
        // Redirect to election page
        // Change to:
header("Location: ../election.php");
        exit();
    } else {
        die("❌ Invalid password. <a href='../voter-login.html'>Try again</a>");
    }
} else {
    die("❌ Aadhar not found. <a href='../voter-register.html'>Register here</a>");
}

$stmt->close();
$conn->close();
?>