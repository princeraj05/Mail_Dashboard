<?php
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "mail_dashboard";

// Create connection
$conn = new mysqli($servername, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Optional: Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);
?>
