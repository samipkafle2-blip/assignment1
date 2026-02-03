<?php
require_once '../includes/functions.php';
require_once '../config/db.php';

requireLogin();

$pageTitle = 'Property Listings';
include '../includes/header.php';

// Pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$perPage = 10;
$offset = ($page - 1) * $perPage;

// Get total count
$countStmt = $conn->query("SELECT COUNT(*) as total FROM properties");
$totalProperties = $countStmt->fetch()['total'];
$totalPages = ceil($totalProperties / $perPage);

// Get properties with pagination
$stmt = $conn->prepare("
    SELECT p.*, u.username 
    FROM properties p 
    JOIN users u ON p.user_id = u.id 
    ORDER BY p.created_at DESC 
    LIMIT ? OFFSET ?
");
$stmt->bindValue(1, $perPage, PDO::PARAM_INT);
$stmt->bindValue(2, $offset, PDO::PARAM_INT);
$stmt->execute();
$properties = $stmt->fetchAll();
?>

<h1>Property Listings</h1>

<div class="properties-grid">
    <?php if (empty($properties)): ?>
        <p class="no-results">No properties found. <a href="add.php">Add your first property</a></p>
    <?php else: ?>
        <?php foreach ($properties as $property): ?>
            <div class="property-card">
                <?php if ($property['image_path'] && file_exists('../' . $property['image_path'])): ?>
                    <img src="../<?php echo e($property['image_path']); ?>" alt="<?php echo e($property['title']); ?>" class="property-image">
                <?php else: ?>
                    <div class="property-image-placeholder">No Image</div>
                <?php endif; ?>
                
                <div class="property-content">
                    <h3><?php echo e($property['title']); ?></h3>
                    <p class="property-price"><?php echo formatCurrency($property['price']); ?></p>
                    <p class="property-location">📍 <?php echo e($property['address'] . ', ' . $property['city'] . ', ' . $property['state']); ?></p>
                    <div class="property-details">
                        <span>🛏️ <?php echo e($property['bedrooms']); ?> Bed</span>
                        <span>🚿 <?php echo e($property['bathrooms']); ?> Bath</span>
                        <span>📐 <?php echo e($property['area_sqft']); ?> sqft</span>
                    </div>
                    <div class="property-meta">
                        <span class="badge badge-type"><?php echo formatPropertyType($property['property_type']); ?></span>
                        <span class="badge badge-status badge-<?php echo $property['status'] === 'sold' ? 'sold' : ($property['status'] === 'sale' ? 'status' : 'status'); ?>">
                            <?php echo formatStatus($property['status']); ?>
                        </span>
                    </div>
                    <p class="property-description"><?php echo e(substr($property['description'], 0, 100)) . '...'; ?></p>
                    
                    <div class="property-actions">
                        <a href="view.php?id=<?php echo $property['id']; ?>" class="btn btn-sm btn-primary">View Details</a>
                        <?php if (hasRole('admin') || (isLoggedIn() && $_SESSION['user_id'] == $property['user_id'])): ?>
                            <a href="edit.php?id=<?php echo $property['id']; ?>" class="btn btn-sm btn-secondary">Edit</a>
                            <a href="delete.php?id=<?php echo $property['id']; ?>" 
                               class="btn btn-sm btn-danger" 
                               onclick="return confirm('Are you sure you want to delete this property?')">Delete</a>
                        <?php else: ?>
                            <?php if ($property['status'] === 'sold'): ?>
                                <span class="btn btn-sm btn-disabled" style="opacity: 0.6; cursor: not-allowed;">Sold</span>
                            <?php elseif ($property['status'] === 'sale'): ?>
                                <a href="purchase.php?id=<?php echo $property['id']; ?>&type=buy" class="btn btn-sm btn-success">🛒 Buy</a>
                            <?php elseif ($property['status'] === 'rent'): ?>
                                <a href="purchase.php?id=<?php echo $property['id']; ?>&type=rent" class="btn btn-sm btn-success">🏠 Rent</a>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<?php if ($totalPages > 1): ?>
    <div class="pagination">
        <?php if ($page > 1): ?>
            <a href="?page=<?php echo $page - 1; ?>" class="btn">Previous</a>
        <?php endif; ?>
        
        <span>Page <?php echo $page; ?> of <?php echo $totalPages; ?></span>
        
        <?php if ($page < $totalPages): ?>
            <a href="?page=<?php echo $page + 1; ?>" class="btn">Next</a>
        <?php endif; ?>
    </div>
<?php endif; ?>

<?php include '../includes/footer.php'; ?>
