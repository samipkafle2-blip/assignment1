<?php
require_once '../includes/functions.php';
require_once '../config/db.php';

requireLogin();

$pageTitle = 'My Inquiries';
include '../includes/header.php';

// Get user's inquiries
$stmt = $conn->prepare("
    SELECT i.*, p.title as property_title, p.price, p.status as property_status, 
           p.property_type, p.address, p.city, p.state, p.image_path,
           owner.username as owner_name, owner.email as owner_email
    FROM inquiries i
    JOIN properties p ON i.property_id = p.id
    JOIN users owner ON p.user_id = owner.id
    WHERE i.user_id = ?
    ORDER BY i.created_at DESC
");
$stmt->execute([$_SESSION['user_id']]);
$inquiries = $stmt->fetchAll();

// Count inquiries by status
$pendingCount = 0;
$approvedCount = 0;
$completedCount = 0;
foreach ($inquiries as $inquiry) {
    if ($inquiry['status'] === 'pending') $pendingCount++;
    if ($inquiry['status'] === 'approved') $approvedCount++;
    if ($inquiry['status'] === 'completed') $completedCount++;
}
?>

<h1>My Inquiries</h1>

<div class="inquiry-stats">
    <div class="stat-card">
        <div class="stat-number"><?php echo $pendingCount; ?></div>
        <div class="stat-label">Pending</div>
    </div>
    <div class="stat-card">
        <div class="stat-number"><?php echo $approvedCount; ?></div>
        <div class="stat-label">Approved</div>
    </div>
    <div class="stat-card">
        <div class="stat-number"><?php echo $completedCount; ?></div>
        <div class="stat-label">Completed</div>
    </div>
    <div class="stat-card">
        <div class="stat-number"><?php echo count($inquiries); ?></div>
        <div class="stat-label">Total</div>
    </div>
</div>

<?php if (empty($inquiries)): ?>
    <div class="alert alert-info">
        <p>You haven't submitted any inquiries yet.</p>
        <a href="index.php" class="btn btn-primary">Browse Properties</a>
    </div>
<?php else: ?>
    <div class="my-inquiries-list">
        <?php foreach ($inquiries as $inquiry): ?>
            <div class="inquiry-card my-inquiry">
                <div class="inquiry-property-info">
                    <?php if ($inquiry['image_path'] && file_exists('../' . $inquiry['image_path'])): ?>
                        <img src="../<?php echo e($inquiry['image_path']); ?>" alt="<?php echo e($inquiry['property_title']); ?>" class="inquiry-property-image">
                    <?php else: ?>
                        <div class="inquiry-property-image-placeholder">No Image</div>
                    <?php endif; ?>
                    
                    <div class="inquiry-property-details">
                        <h3>
                            <a href="view.php?id=<?php echo $inquiry['property_id']; ?>">
                                <?php echo e($inquiry['property_title']); ?>
                            </a>
                        </h3>
                        <p class="inquiry-property-price"><?php echo formatCurrency($inquiry['price']); ?></p>
                        <p class="inquiry-property-location">📍 <?php echo e($inquiry['address'] . ', ' . $inquiry['city'] . ', ' . $inquiry['state']); ?></p>
                        <div class="inquiry-property-meta">
                            <span class="badge badge-type"><?php echo formatPropertyType($inquiry['property_type']); ?></span>
                            <span class="badge badge-status"><?php echo formatStatus($inquiry['property_status']); ?></span>
                        </div>
                    </div>
                </div>
                
                <div class="inquiry-details-section">
                    <div class="inquiry-header">
                        <div>
                            <p class="inquiry-meta">
                                <strong>Inquiry Type:</strong> 
                                <span class="inquiry-type-badge">
                                    <?php if ($inquiry['inquiry_type'] === 'buy'): ?>
                                        🛒 Buy
                                    <?php elseif ($inquiry['inquiry_type'] === 'rent'): ?>
                                        🏠 Rent
                                    <?php else: ?>
                                        📧 Contact
                                    <?php endif; ?>
                                </span>
                            </p>
                            <p class="inquiry-meta">
                                <strong>Submitted:</strong> <?php echo date('F j, Y g:i A', strtotime($inquiry['created_at'])); ?>
                            </p>
                            <p class="inquiry-meta">
                                <strong>Property Owner:</strong> <?php echo e($inquiry['owner_name']); ?> (<?php echo e($inquiry['owner_email']); ?>)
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
                        <p><strong>Your Message:</strong></p>
                        <p class="inquiry-message"><?php echo nl2br(e($inquiry['message'])); ?></p>
                    </div>
                    
                    <?php if ($inquiry['status'] === 'approved'): ?>
                        <div class="alert alert-success">
                            <strong>✓ Approved!</strong> The property owner has approved your inquiry. They should contact you soon.
                        </div>
                    <?php elseif ($inquiry['status'] === 'completed'): ?>
                        <div class="alert alert-success">
                            <strong>✓ Completed!</strong> This inquiry has been marked as completed.
                        </div>
                    <?php elseif ($inquiry['status'] === 'rejected'): ?>
                        <div class="alert alert-error">
                            <strong>✗ Rejected</strong> This inquiry was rejected by the property owner.
                        </div>
                    <?php else: ?>
                        <div class="alert alert-info">
                            <strong>⏳ Pending</strong> Your inquiry is waiting for the property owner's response.
                        </div>
                    <?php endif; ?>
                    
                    <div class="inquiry-actions">
                        <a href="view.php?id=<?php echo $inquiry['property_id']; ?>" class="btn btn-sm btn-primary">View Property</a>
                        <?php if ($inquiry['status'] === 'pending'): ?>
                            <a href="cancel_inquiry.php?id=<?php echo $inquiry['id']; ?>" 
                               class="btn btn-sm btn-danger" 
                               onclick="return confirm('Are you sure you want to cancel this inquiry?')">Cancel Inquiry</a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php include '../includes/footer.php'; ?>
