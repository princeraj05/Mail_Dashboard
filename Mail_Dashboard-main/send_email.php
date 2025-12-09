<?php
session_start();
require 'includes/db.php';
header('Content-Type: application/json');

// ✅ Include PHPMailer
require 'includes/PHPMailer-master/src/Exception.php';
require 'includes/PHPMailer-master/src/PHPMailer.php';
require 'includes/PHPMailer-master/src/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(["success" => false, "error" => "Invalid request"]);
    exit;
}

$to       = $_POST['to'] ?? '';
$subject  = $_POST['subject'] ?? '';
$body     = $_POST['message'] ?? '';
$from     = $_SESSION['email'] ?? 'noreply@example.com';
$userId   = $_SESSION['user_id'] ?? 0; // 👈 you must store user_id in session during login
$category = $_POST['category'] ?? 'sent';
$attachmentName = null;

// ✅ Sanitize input
$to       = filter_var($to, FILTER_SANITIZE_EMAIL);
$subject  = strip_tags($subject);
$body     = htmlspecialchars($body);

// ✅ Handle file upload
if (!empty($_FILES['attachment']['name'])) {
    $fileTmp  = $_FILES['attachment']['tmp_name'];
    $fileName = basename($_FILES['attachment']['name']);
    $targetDir = 'uploads/';
    $targetPath = $targetDir . $fileName;

    if (!is_dir($targetDir)) {
        mkdir($targetDir, 0777, true);
    }

    if (move_uploaded_file($fileTmp, $targetPath)) {
        $attachmentName = $fileName;
    }
}

// ✅ Save to database
function saveEmailToDB($conn, $userId, $from, $to, $subject, $body, $category) {
    $stmt = $conn->prepare("INSERT INTO sent_mails (user_id, sender, recipient, subject, body, category, sent_at) VALUES (?, ?, ?, ?, ?, ?, NOW())");
    $stmt->bind_param("isssss", $userId, $from, $to, $subject, $body, $category);
    $stmt->execute();
    $stmt->close();
}

// ✅ Handle draft only
if ($category === 'draft') {
    saveEmailToDB($conn, $userId, $from, $to, $subject, $body, $category);
    echo json_encode(["success" => true, "message" => "Draft saved successfully!"]);
    exit;
}

// ✅ Send email via PHPMailer
$mail = new PHPMailer(true);

try {
    $mail->isSMTP();
    $mail->Host       = 'smtp.gmail.com';
    $mail->SMTPAuth   = true;
    $mail->Username   = 'ishuy066@gmail.com';
    $mail->Password   = 'jxfp ewek ogbp hqhg'; // ⚠️ store securely
    $mail->SMTPSecure = 'tls';
    $mail->Port       = 587;

    $mail->setFrom($from, 'Mail Dashboard');
    $mail->addAddress($to);

    if ($attachmentName) {
        $mail->addAttachment('uploads/' . $attachmentName);
    }

    $mail->isHTML(true);
    $mail->Subject = $subject;
    $mail->Body    = nl2br($body);

    $mail->send();

    saveEmailToDB($conn, $userId, $from, $to, $subject, $body, $category);

    echo json_encode(["success" => true, "message" => "Mail sent successfully!"]);
} catch (Exception $e) {
    echo json_encode([
        "success" => false,
        "error" => "Mailer Error: " . $mail->ErrorInfo
    ]);
}
