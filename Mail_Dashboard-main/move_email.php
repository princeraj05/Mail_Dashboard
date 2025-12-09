<?php
session_start();
require_once 'includes/db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Check if both email_id and new_category are set in the POST request
    if (isset($_POST['email_id'], $_POST['new_category'])) {
        $email_id = $_POST['email_id'];
        $category = $_POST['new_category']; // Change from 'category' to 'new_category'

        // Validate category
        $validCategories = ['inbox', 'spam', 'starred', 'trash', 'draft'];
        if (!in_array($category, $validCategories)) {
            die('Invalid category');
        }

        // Update the email category in the database
        $query = "UPDATE sent_mails SET category = ? WHERE id = ? AND (sender = ? OR recipient = ?)";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("siss", $category, $email_id, $_SESSION['email'], $_SESSION['email']);

        if ($stmt->execute()) {
            // Successfully moved the email
            header("Location: dashboard.php?view=" . $_GET['view']);
            exit;
        } else {
            echo "Error moving email: " . $stmt->error;
        }

        $stmt->close();
    } else {
        echo "Error: 'email_id' or 'new_category' not set in the POST request.";
    }
}
?>
