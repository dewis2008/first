<?php
// Start the session //
session_start();

// Remove session variables //
$_SESSION = array();

// Destroy the session //
session_destroy();

// Redirect to the login //
header("Location: login.php");
exit();
