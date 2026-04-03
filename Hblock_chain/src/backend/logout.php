<?php
// logout.php
// Location: BLOCK_CHAIN/src/backend/logout.php

session_start();

// Destroy all session variables
$_SESSION = array();

// Destroy the session
session_destroy();

// Redirect to login page
header("Location: ../voter-login.html");
exit();
?>