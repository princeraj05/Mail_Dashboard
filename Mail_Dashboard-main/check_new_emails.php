<?php
session_start();
require_once 'includes/db.php';

$user = $_SESSION['email'];
$query = "SELECT id, sender FROM sent_mails WHERE recipient = ? AND is_read = 0 ORDER BY sent_at DESC LIMIT 1";
$stmt = $conn->prepare($query);
$stmt->bind_param("s", $user);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    $row = $result->fetch_assoc();
    echo json_encode([
        'newEmails' => 1, // You can return a count of new emails here
        'senderName' => $row['sender'],
    ]);
} else {
    echo json_encode(['newEmails' => 0]);
}

$stmt->close();
?>
