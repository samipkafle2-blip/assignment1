<?php
require_once '../includes/functions.php';
require_once '../config/db.php';

requireLogin();

// Only property owners, agents, and admins can view inquiries
if (!hasRole('admin') && !hasRole('agent')) {
    // Check if user has any properties
    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM properties WHERE user_id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $propertyCount = $stmt->fetch()['count'];
    
    if ($propertyCount == 0) {
        header('Location: index.php?error=Access denied');
        exit;
    }
}

$pageTitle = 'Property Inquiries';
include '../includes/header.php';

// Get inquiries
if (hasRole('admin')) {
    // Admin can see all inquiries
    $stmt = $conn->prepare("
        SELECT i.*, p.title as property_title, p.price, u.username as buyer_name, u.email as buyer_email,
               owner.username as owner_name, owner.email as owner_email
        FROM inquiries i
        JOIN properties p ON i.property_id = p.id
        JOIN users u ON i.user_id = u.id
        JOIN users owner ON p.user_id = owner.id
        ORDER BY i.created_at DESC
    ");
    $stmt->execute();
} else {
    // Property owners/agents can only see inquiries for their properties
    $stmt = $conn->prepare("
        SELECT i.*, p.title as property_title, p.price, u.username as buyer_name, u.email as buyer_email,
               owner.username as owner_name, owner.email as owner_email
        FROM inquiries i
        JOIN properties p ON i.property_id = p.id
        JOIN users u ON i.user_id = u.id
        JOIN users owner ON p.user_id = owner.id
        WHERE p.user_id = ?
        ORDER BY i.created_at DESC
    ");
    $stmt->execute([$_SESSION['user_id']]);
}

$inquiries = $stmt->fetchAll();
?>

<h1>Property Inquiries</h1>

<?php if (empty($inquiries)): ?>
    <div class="alert alert-info">
        <p>No inquiries found.</p>
    </div>
<?php else: ?>
    <div class="inquiries-list">
        <?php foreach ($inquiries as $inquiry): ?>
            <div class="inquiry-card">
                <div class="inquiry-header">
                    <div>
                        <h3><?php echo e($inquiry['property_title']); ?></h3>
                        <p class="inquiry-meta">
                            <strong>Inquiry Type:</strong> <?php echo ucfirst($inquiry['inquiry_type']); ?> | 
                            <strong>From:</strong> <?php echo e($inquiry['buyer_name']); ?> (<?php echo e($inquiry['buyer_email']); ?>) |
                            <strong>Date:</strong> <?php echo date('F j, Y g:i A', strtotime($inquiry['created_at'])); ?>
                        </p>
                    </div>
                    <div class="inquiry-status">
                        <span class="badge badge-<?php 
                            echo $inquiry['status'] === 'pending' ? 'warning' : 
                                ($inquiry['status'] === 'approved' ? 'success' : 
                                ($inquiry['status'] === 'completed' ? 'success' : 'danger')); 
                        ?>">
                            <?php echo ucfirst($inquiry['status']); ?>
                        </span>
                    </div>
                </div>
                
                <div class="inquiry-body">
                    <p><strong>Message:</strong></p>
                    <p><?php echo nl2br(e($inquiry['message'])); ?></p>
                </div>
                
                <?php if (hasRole('admin') || hasRole('agent')): ?>
                    <div class="inquiry-actions">
                        <?php if ($inquiry['status'] === 'pending'): ?>
                            <a href="update_inquiry.php?id=<?php echo $inquiry['id']; ?>&status=approved" 
                               class="btn btn-sm btn-success">Approve</a>
                            <a href="update_inquiry.php?id=<?php echo $inquiry['id']; ?>&status=rejected" 
                               class="btn btn-sm btn-danger">Reject</a>
                        <?php endif; ?>
                        <?php if ($inquiry['status'] === 'approved'): ?>
                            <a href="update_inquiry.php?id=<?php echo $inquiry['id']; ?>&status=completed" 
                               class="btn btn-sm btn-primary">Mark as Completed</a>
                        <?php endif; ?>
                        <a href="view.php?id=<?php echo $inquiry['property_id']; ?>" 
                           class="btn btn-sm btn-secondary">View Property</a>
                    </div>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php include '../includes/footer.php'; ?>
