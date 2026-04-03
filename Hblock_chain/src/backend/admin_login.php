<?php
session_start();
header('Content-Type: application/json');

$data = json_decode(file_get_contents('php://input'), true);
$username = $data['username'] ?? '';
$password = $data['password'] ?? '';

// Your admin credentials (should be stored securely in database)
$admins = [
    ['username' => 'admin', 'password' => 'admin123'],
    // Add more admins
];

$authenticated = false;
foreach ($admins as $admin) {
    if ($admin['username'] === $username && $admin['password'] === $password) {
        $authenticated = true;
        $_SESSION['admin_logged_in'] = true;
        $_SESSION['admin_username'] = $username;
        break;
    }
}

echo json_encode(['success' => $authenticated]);
?>