<?php
require_once '../includes/functions.php';
require_once '../config/db.php';

requireLogin();

$pageTitle = 'Search Properties';
include '../includes/header.php';

$results = [];
$searchPerformed = false;
$searchQuery = '';
$searchType = 'simple';

if ($_SERVER['REQUEST_METHOD'] === 'GET' && (isset($_GET['q']) || isset($_GET['search']))) {
    $searchPerformed = true;
    
    if (isset($_GET['search']) && $_GET['search'] === 'advanced') {
        $searchType = 'advanced';
        
        // Advanced search
        $title = isset($_GET['title']) ? sanitizeInput($_GET['title']) : '';
        $city = isset($_GET['city']) ? sanitizeInput($_GET['city']) : '';
        $property_type = isset($_GET['property_type']) ? sanitizeInput($_GET['property_type']) : '';
        $status = isset($_GET['status']) ? sanitizeInput($_GET['status']) : '';
        $min_price = isset($_GET['min_price']) && $_GET['min_price'] ? filter_var($_GET['min_price'], FILTER_VALIDATE_FLOAT) : null;
        $max_price = isset($_GET['max_price']) && $_GET['max_price'] ? filter_var($_GET['max_price'], FILTER_VALIDATE_FLOAT) : null;
        $min_bedrooms = isset($_GET['min_bedrooms']) && $_GET['min_bedrooms'] ? (int)$_GET['min_bedrooms'] : null;
        $min_bathrooms = isset($_GET['min_bathrooms']) && $_GET['min_bathrooms'] ? filter_var($_GET['min_bathrooms'], FILTER_VALIDATE_FLOAT) : null;
        
        // Build query with prepared statements
        $sql = "SELECT p.*, u.username FROM properties p JOIN users u ON p.user_id = u.id WHERE 1=1";
        $params = [];
        
        if (!empty($title)) {
            $sql .= " AND (p.title LIKE ? OR p.description LIKE ?)";
            $params[] = '%' . $title . '%';
            $params[] = '%' . $title . '%';
        }
        
        if (!empty($city)) {
            $sql .= " AND p.city LIKE ?";
            $params[] = '%' . $city . '%';
        }
        
        if (!empty($property_type)) {
            $sql .= " AND p.property_type = ?";
            $params[] = $property_type;
        }
        
        if (!empty($status)) {
            $sql .= " AND p.status = ?";
            $params[] = $status;
        }
        
        if ($min_price !== null) {
            $sql .= " AND p.price >= ?";
            $params[] = $min_price;
        }
        
        if ($max_price !== null) {
            $sql .= " AND p.price <= ?";
            $params[] = $max_price;
        }
        
        if ($min_bedrooms !== null) {
            $sql .= " AND p.bedrooms >= ?";
            $params[] = $min_bedrooms;
        }
        
        if ($min_bathrooms !== null) {
            $sql .= " AND p.bathrooms >= ?";
            $params[] = $min_bathrooms;
        }
        
        $sql .= " ORDER BY p.created_at DESC";
        
        $stmt = $conn->prepare($sql);
        $stmt->execute($params);
        $results = $stmt->fetchAll();
    } else {
        // Simple search
        $searchQuery = isset($_GET['q']) ? sanitizeInput($_GET['q']) : '';
        
        if (!empty($searchQuery)) {
            // Use FULLTEXT search or LIKE for broader compatibility
            $stmt = $conn->prepare("
                SELECT p.*, u.username, p.user_id 
                FROM properties p 
                JOIN users u ON p.user_id = u.id 
                WHERE p.title LIKE ? 
                   OR p.description LIKE ? 
                   OR p.address LIKE ? 
                   OR p.city LIKE ? 
                   OR p.state LIKE ?
                ORDER BY p.created_at DESC
            ");
            
            $searchPattern = '%' . $searchQuery . '%';
            $stmt->execute([$searchPattern, $searchPattern, $searchPattern, $searchPattern, $searchPattern]);
            $results = $stmt->fetchAll();
        }
    }
}
?>

<h1>Search Properties</h1>

<div class="search-container">
    <div class="search-tabs">
        <button class="tab-btn <?php echo $searchType === 'simple' ? 'active' : ''; ?>" onclick="showSimpleSearch()">Simple Search</button>
        <button class="tab-btn <?php echo $searchType === 'advanced' ? 'active' : ''; ?>" onclick="showAdvancedSearch()">Advanced Search</button>
    </div>
    
    <!-- Simple Search -->
    <div id="simple-search" class="search-form-container <?php echo $searchType === 'simple' ? 'active' : ''; ?>">
        <form method="GET" action="search.php" class="search-form">
            <div class="search-input-wrapper">
                <input type="text" 
                       id="search-input" 
                       name="q" 
                       placeholder="Search by title, description, location..." 
                       value="<?php echo e($searchQuery); ?>"
                       autocomplete="off">
                <div id="autocomplete-results" class="autocomplete-results"></div>
            </div>
            <button type="submit" class="btn btn-primary">Search</button>
        </form>
    </div>
    
    <!-- Advanced Search -->
    <div id="advanced-search" class="search-form-container <?php echo $searchType === 'advanced' ? 'active' : ''; ?>">
        <form method="GET" action="search.php" class="advanced-search-form">
            <input type="hidden" name="search" value="advanced">
            
            <div class="form-row">
                <div class="form-group">
                    <label for="title">Title/Description</label>
                    <input type="text" id="title" name="title" 
                           value="<?php echo isset($_GET['title']) ? e($_GET['title']) : ''; ?>">
                </div>
                
                <div class="form-group">
                    <label for="city">City</label>
                    <input type="text" id="city" name="city" 
                           value="<?php echo isset($_GET['city']) ? e($_GET['city']) : ''; ?>">
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label for="property_type">Property Type</label>
                    <select id="property_type" name="property_type">
                        <option value="">All Types</option>
                        <?php foreach (getPropertyTypes() as $type): ?>
                            <option value="<?php echo e($type); ?>" 
                                    <?php echo (isset($_GET['property_type']) && $_GET['property_type'] === $type) ? 'selected' : ''; ?>>
                                <?php echo formatPropertyType($type); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="status">Status</label>
                    <select id="status" name="status">
                        <option value="">All Statuses</option>
                        <?php foreach (getStatusOptions() as $stat): ?>
                            <option value="<?php echo e($stat); ?>" 
                                    <?php echo (isset($_GET['status']) && $_GET['status'] === $stat) ? 'selected' : ''; ?>>
                                <?php echo formatStatus($stat); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label for="min_price">Min Price</label>
                    <input type="number" id="min_price" name="min_price" step="0.01" min="0" 
                           value="<?php echo isset($_GET['min_price']) ? e($_GET['min_price']) : ''; ?>">
                </div>
                
                <div class="form-group">
                    <label for="max_price">Max Price</label>
                    <input type="number" id="max_price" name="max_price" step="0.01" min="0" 
                           value="<?php echo isset($_GET['max_price']) ? e($_GET['max_price']) : ''; ?>">
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label for="min_bedrooms">Min Bedrooms</label>
                    <input type="number" id="min_bedrooms" name="min_bedrooms" min="1" 
                           value="<?php echo isset($_GET['min_bedrooms']) ? e($_GET['min_bedrooms']) : ''; ?>">
                </div>
                
                <div class="form-group">
                    <label for="min_bathrooms">Min Bathrooms</label>
                    <input type="number" id="min_bathrooms" name="min_bathrooms" step="0.1" min="0.5" 
                           value="<?php echo isset($_GET['min_bathrooms']) ? e($_GET['min_bathrooms']) : ''; ?>">
                </div>
            </div>
            
            <div class="form-actions">
                <button type="submit" class="btn btn-primary">Search</button>
                <a href="search.php" class="btn btn-secondary">Clear</a>
            </div>
        </form>
    </div>
</div>

<?php if ($searchPerformed): ?>
    <div class="search-results">
        <h2>Search Results (<?php echo count($results); ?> found)</h2>
        
        <?php if (empty($results)): ?>
            <p class="no-results">No properties found matching your criteria.</p>
        <?php else: ?>
            <div class="properties-grid">
                <?php foreach ($results as $property): ?>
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
                                <span class="badge badge-<?php echo $property['status'] === 'sold' ? 'sold' : 'status'; ?>">
                                    <?php echo formatStatus($property['status']); ?>
                                </span>
                            </div>
                            <p class="property-description"><?php echo e(substr($property['description'], 0, 100)) . '...'; ?></p>
                            
                            <div class="property-actions">
                                <a href="view.php?id=<?php echo $property['id']; ?>" class="btn btn-sm btn-primary">View Details</a>
                                <?php if (!hasRole('admin') && !hasRole('agent') && $property['user_id'] != $_SESSION['user_id']): ?>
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
            </div>
        <?php endif; ?>
    </div>
<?php endif; ?>

<script>
function showSimpleSearch() {
    document.getElementById('simple-search').classList.add('active');
    document.getElementById('advanced-search').classList.remove('active');
    document.querySelectorAll('.tab-btn').forEach(btn => btn.classList.remove('active'));
    event.target.classList.add('active');
}

function showAdvancedSearch() {
    document.getElementById('advanced-search').classList.add('active');
    document.getElementById('simple-search').classList.remove('active');
    document.querySelectorAll('.tab-btn').forEach(btn => btn.classList.remove('active'));
    event.target.classList.add('active');
}
</script>

<?php include '../includes/footer.php'; ?>
