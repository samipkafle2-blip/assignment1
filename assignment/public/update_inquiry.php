<?php
require_once '../includes/functions.php';
require_once '../config/db.php';

requireLogin();

// Only admin, agent, or property owner can update inquiries
if (!hasRole('admin') && !hasRole('agent')) {
    header('Location: index.php?error=Access denied');
    exit;
}

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$status = isset($_GET['status']) ? sanitizeInput($_GET['status']) : '';

if (!$id || !in_array($status, ['approved', 'rejected', 'completed'])) {
    header('Location: inquiries.php?error=Invalid request');
    exit;
}

// Get inquiry and check ownership
$stmt = $conn->prepare("
    SELECT i.*, p.user_id as property_owner_id 
    FROM inquiries i 
    JOIN properties p ON i.property_id = p.id 
    WHERE i.id = ?
");
$stmt->execute([$id]);
$inquiry = $stmt->fetch();

if (!$inquiry) {
    header('Location: inquiries.php?error=Inquiry not found');
    exit;
}

// Check if user has permission (admin, agent, or property owner)
if (!hasRole('admin') && !hasRole('agent') && $inquiry['property_owner_id'] != $_SESSION['user_id']) {
    header('Location: inquiries.php?error=Access denied');
    exit;
}

// Update inquiry status
try {
    $stmt = $conn->prepare("UPDATE inquiries SET status = ? WHERE id = ?");
    $stmt->execute([$status, $id]);
    
    header('Location: inquiries.php?success=Inquiry status updated successfully');
    exit;
} catch (PDOException $e) {
    header('Location: inquiries.php?error=Failed to update inquiry');
    exit;
}
?>
