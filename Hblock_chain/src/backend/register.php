<?php
// register.php
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Allow only POST requests
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    echo "Method Not Allowed";
    exit;
}

// Include database connection
require_once "db.php";

// Get form data
$name = trim($_POST['name'] ?? '');
$dob = trim($_POST['dob'] ?? '');
$aadhar = trim($_POST['aadhar'] ?? '');
$state = trim($_POST['state'] ?? '');
$phone = trim($_POST['phone'] ?? '');
$password = $_POST['password'] ?? '';

// Validate required fields
if (empty($name) || empty($dob) || empty($aadhar) || empty($state) || empty($phone) || empty($password)) {
    die("❌ All fields are required. Please fill all fields.");
}

// Check if Aadhar already exists
$checkStmt = $conn->prepare("SELECT id FROM voters WHERE aadhar = ?");
$checkStmt->bind_param("s", $aadhar);
$checkStmt->execute();
$checkStmt->store_result();

if ($checkStmt->num_rows > 0) {
    die("❌ Aadhar number already registered. <a href='../voter-login.html'>Login here</a>");
}
$checkStmt->close();

// Insert voter
$stmt = $conn->prepare("INSERT INTO voters (name, dob, aadhar, state, phone, password) VALUES (?, ?, ?, ?, ?, ?)");
$hashedPassword = password_hash($password, PASSWORD_DEFAULT);
$stmt->bind_param("ssssss", $name, $dob, $aadhar, $state, $phone, $hashedPassword);

if ($stmt->execute()) {
    echo "✅ Registration successful!<br>";
    echo "You can now <a href='../voter-login.html'>login here</a>";
} else {
    echo "❌ Registration failed: " . $stmt->error;
}

$stmt->close();
$conn->close();
?>