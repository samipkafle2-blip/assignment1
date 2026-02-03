<?php
require_once '../includes/functions.php';
require_once '../config/db.php';

requireLogin();

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$id) {
    header('Location: index.php?error=Invalid property ID');
    exit;
}

// Get property details using prepared statement
$stmt = $conn->prepare("
    SELECT p.*, u.username, u.email as user_email 
    FROM properties p 
    JOIN users u ON p.user_id = u.id 
    WHERE p.id = ?
");
$stmt->execute([$id]);
$property = $stmt->fetch();

if (!$property) {
    header('Location: index.php?error=Property not found');
    exit;
}

$pageTitle = $property['title'];
include '../includes/header.php';
?>

<div class="property-view">
    <div class="property-view-header">
        <h1><?php echo e($property['title']); ?></h1>
        <p class="property-price-large"><?php echo formatCurrency($property['price']); ?></p>
    </div>
    
    <?php if ($property['image_path'] && file_exists('../' . $property['image_path'])): ?>
        <img src="../<?php echo e($property['image_path']); ?>" alt="<?php echo e($property['title']); ?>" class="property-view-image">
    <?php else: ?>
        <div class="property-image-placeholder-large">No Image Available</div>
    <?php endif; ?>
    
    <div class="property-view-details">
        <div class="detail-section">
            <h2>Property Details</h2>
            <div class="detail-grid">
                <div class="detail-item">
                    <strong>Type:</strong> <?php echo formatPropertyType($property['property_type']); ?>
                </div>
                <div class="detail-item">
                    <strong>Status:</strong> 
                    <span class="badge badge-<?php echo $property['status'] === 'sold' ? 'sold' : 'status'; ?>">
                        <?php echo formatStatus($property['status']); ?>
                    </span>
                </div>
                <div class="detail-item">
                    <strong>Bedrooms:</strong> <?php echo e($property['bedrooms']); ?>
                </div>
                <div class="detail-item">
                    <strong>Bathrooms:</strong> <?php echo e($property['bathrooms']); ?>
                </div>
                <div class="detail-item">
                    <strong>Area:</strong> <?php echo e($property['area_sqft']); ?> sqft
                </div>
                <div class="detail-item">
                    <strong>Parking:</strong> <?php echo e($property['parking_spots']); ?> spots
                </div>
                <?php if ($property['year_built']): ?>
                    <div class="detail-item">
                        <strong>Year Built:</strong> <?php echo e($property['year_built']); ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
        <div class="detail-section">
            <h2>Location</h2>
            <p>📍 <?php echo e($property['address']); ?></p>
            <p><?php echo e($property['city'] . ', ' . $property['state'] . ' ' . $property['zip_code']); ?></p>
        </div>
        
        <div class="detail-section">
            <h2>Description</h2>
            <p><?php echo nl2br(e($property['description'])); ?></p>
        </div>
        
        <div class="detail-section">
            <h2>Listed By</h2>
            <p><?php echo e($property['username']); ?> (<?php echo e($property['user_email']); ?>)</p>
            <p><small>Listed on: <?php echo date('F j, Y', strtotime($property['created_at'])); ?></small></p>
        </div>
    </div>
    
    <div class="property-view-actions">
        <a href="index.php" class="btn btn-secondary">Back to Listings</a>
        <?php if (hasRole('admin') || (isLoggedIn() && $_SESSION['user_id'] == $property['user_id'])): ?>
            <a href="edit.php?id=<?php echo $property['id']; ?>" class="btn btn-primary">Edit Property</a>
        <?php else: ?>
            <?php if ($property['status'] === 'sold'): ?>
                <div class="alert alert-info" style="margin-bottom: 1rem;">
                    <strong>⚠️ This property has been sold.</strong>
                </div>
            <?php elseif ($property['status'] === 'sale'): ?>
                <a href="purchase.php?id=<?php echo $property['id']; ?>&type=buy" class="btn btn-success btn-large">🛒 Buy This Property</a>
            <?php elseif ($property['status'] === 'rent'): ?>
                <a href="purchase.php?id=<?php echo $property['id']; ?>&type=rent" class="btn btn-success btn-large">🏠 Rent This Property</a>
            <?php endif; ?>
            <?php if ($property['status'] !== 'sold'): ?>
                <a href="purchase.php?id=<?php echo $property['id']; ?>&type=contact" class="btn btn-primary">📧 Contact Agent</a>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
