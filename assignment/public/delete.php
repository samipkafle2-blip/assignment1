<?php
require_once '../includes/functions.php';
require_once '../config/db.php';

requireLogin();

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$id) {
    header('Location: index.php?error=Invalid property ID');
    exit;
}

// Get property
$stmt = $conn->prepare("SELECT * FROM properties WHERE id = ?");
$stmt->execute([$id]);
$property = $stmt->fetch();

if (!$property) {
    header('Location: index.php?error=Property not found');
    exit;
}

// Check if user has permission (admin, agent, or owner)
if (!hasRole('admin') && !hasRole('agent') && $property['user_id'] != $_SESSION['user_id']) {
    header('Location: index.php?error=Access denied');
    exit;
}

// Delete property
try {
    // Delete image if exists
    if ($property['image_path'] && file_exists('../' . $property['image_path'])) {
        unlink('../' . $property['image_path']);
    }
    
    // Delete from database
    $stmt = $conn->prepare("DELETE FROM properties WHERE id = ?");
    $stmt->execute([$id]);
    
    header('Location: index.php?success=Property deleted successfully');
    exit;
} catch (PDOException $e) {
    header('Location: index.php?error=Failed to delete property');
    exit;
}
?>
