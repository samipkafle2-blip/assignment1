<?php
require_once '../includes/functions.php';
require_once '../config/db.php';

requireLogin();

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$id) {
    header('Location: my_inquiries.php?error=Invalid inquiry ID');
    exit;
}

// Get inquiry and verify ownership
$stmt = $conn->prepare("SELECT * FROM inquiries WHERE id = ? AND user_id = ?");
$stmt->execute([$id, $_SESSION['user_id']]);
$inquiry = $stmt->fetch();

if (!$inquiry) {
    header('Location: my_inquiries.php?error=Inquiry not found or access denied');
    exit;
}

// Only allow cancellation of pending inquiries
if ($inquiry['status'] !== 'pending') {
    header('Location: my_inquiries.php?error=Only pending inquiries can be cancelled');
    exit;
}

// Delete inquiry
try {
    $stmt = $conn->prepare("DELETE FROM inquiries WHERE id = ? AND user_id = ?");
    $stmt->execute([$id, $_SESSION['user_id']]);
    
    header('Location: my_inquiries.php?success=Inquiry cancelled successfully');
    exit;
} catch (PDOException $e) {
    header('Location: my_inquiries.php?error=Failed to cancel inquiry');
    exit;
}
?>
