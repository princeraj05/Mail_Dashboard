<?php
session_start();
require 'includes/db.php';

$username = 'ishuy066@gmail.com';
$password = 'jxfp ewek ogbp hqhg';
$userId = $_SESSION['user_id'] ?? 0;

// Connect to Gmail INBOX
$imap = imap_open("{imap.gmail.com:993/imap/ssl}INBOX", $username, $password)
    or die("Can't connect: " . imap_last_error());

// Fetch the most recent email from Gmail
$emails = imap_search($imap, 'UNSEEN');

if ($emails) {
    rsort($emails); // Newest first

    $newEmailCount = 0;
    $latestEmailDate = null;

    foreach ($emails as $email_number) {
        $overview = imap_fetch_overview($imap, $email_number, 0)[0];
        $emailDate = date('Y-m-d H:i:s', strtotime($overview->date));

        $messageId = $overview->message_id ?? null;

        // Skip if message already exists in the database
        if ($messageId) {
            $check = $conn->prepare("SELECT id FROM sent_mails WHERE message_id = ?");
            $check->bind_param("s", $messageId);
            $check->execute();
            $check->store_result();
            if ($check->num_rows > 0) {
                $check->close();
                continue;
            }
            $check->close();
        }

        $message = imap_fetchbody($imap, $email_number, 1);
        $subject = $overview->subject ?? '(No Subject)';
        $from = $overview->from ?? '(Unknown)';
        $message = decodeMessage($message, $overview);
        $category = 'inbox';

        // Insert email to the database with the current timestamp
        $stmt = $conn->prepare("INSERT INTO sent_mails (user_id, sender, recipient, subject, body, category, sent_at, message_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("isssssss", $userId, $from, $username, $subject, $message, $category, $emailDate, $messageId);
        $stmt->execute();
        $stmt->close();

        // Mark email as seen
        imap_setflag_full($imap, $email_number, "\\Seen");

        // Increment the new email counter
        $newEmailCount++;
    }

    // Return the response back to the user
    echo json_encode(['status' => 'success', 'newEmailCount' => $newEmailCount]);

} else {
    // No new emails
    echo json_encode(['status' => 'no-new-emails', 'newEmailCount' => 0]);
}

// Close the IMAP connection
imap_close($imap);

// Decode message depending on encoding
function decodeMessage($message, $overview) {
    $encoding = $overview->encoding ?? 0;
    return match ($encoding) {
        3 => base64_decode($message),
        4 => quoted_printable_decode($message),
        default => $message,
    };
}
?>
