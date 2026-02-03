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

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Verify CSRF token
    if (!isset($_POST['csrf_token']) || !verifyCSRFToken($_POST['csrf_token'])) {
        $errors[] = 'Invalid CSRF token. Please try again.';
    } else {
        // Sanitize and validate inputs
        $title = sanitizeInput($_POST['title'] ?? '');
        $description = sanitizeInput($_POST['description'] ?? '');
        $price = isset($_POST['price']) ? filter_var($_POST['price'], FILTER_VALIDATE_FLOAT) : false;
        $property_type = sanitizeInput($_POST['property_type'] ?? '');
        $status = sanitizeInput($_POST['status'] ?? '');
        $bedrooms = isset($_POST['bedrooms']) ? (int)$_POST['bedrooms'] : 0;
        $bathrooms = isset($_POST['bathrooms']) ? filter_var($_POST['bathrooms'], FILTER_VALIDATE_FLOAT) : false;
        $area_sqft = isset($_POST['area_sqft']) ? (int)$_POST['area_sqft'] : 0;
        $address = sanitizeInput($_POST['address'] ?? '');
        $city = sanitizeInput($_POST['city'] ?? '');
        $state = sanitizeInput($_POST['state'] ?? '');
        $zip_code = sanitizeInput($_POST['zip_code'] ?? '');
        $year_built = isset($_POST['year_built']) && $_POST['year_built'] ? (int)$_POST['year_built'] : null;
        $parking_spots = isset($_POST['parking_spots']) ? (int)$_POST['parking_spots'] : 0;
        
        // Validation
        if (empty($title)) $errors[] = 'Title is required';
        if (empty($description)) $errors[] = 'Description is required';
        if ($price === false || $price <= 0) $errors[] = 'Valid price is required';
        if (!in_array($property_type, getPropertyTypes())) $errors[] = 'Invalid property type';
        if (!in_array($status, getStatusOptions())) $errors[] = 'Invalid status';
        if ($bedrooms <= 0) $errors[] = 'Bedrooms must be greater than 0';
        if ($bathrooms === false || $bathrooms <= 0) $errors[] = 'Valid bathrooms count is required';
        if ($area_sqft <= 0) $errors[] = 'Area must be greater than 0';
        if (empty($address)) $errors[] = 'Address is required';
        if (empty($city)) $errors[] = 'City is required';
        if (empty($state)) $errors[] = 'State is required';
        
        // Handle file upload
        $image_path = $property['image_path']; // Keep existing image
        if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            $allowed_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
            $file_type = $_FILES['image']['type'];
            $file_size = $_FILES['image']['size'];
            $max_size = 5 * 1024 * 1024; // 5MB
            
            if (!in_array($file_type, $allowed_types)) {
                $errors[] = 'Invalid image type. Only JPEG, PNG, and GIF are allowed.';
            } elseif ($file_size > $max_size) {
                $errors[] = 'Image size must be less than 5MB.';
            } else {
                $upload_dir = '../uploads/properties/';
                if (!is_dir($upload_dir)) {
                    mkdir($upload_dir, 0777, true);
                }
                
                // Delete old image if exists
                if ($image_path && file_exists('../' . $image_path)) {
                    unlink('../' . $image_path);
                }
                
                $file_ext = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
                $new_filename = uniqid('prop_', true) . '.' . $file_ext;
                $upload_path = $upload_dir . $new_filename;
                
                if (move_uploaded_file($_FILES['image']['tmp_name'], $upload_path)) {
                    $image_path = 'uploads/properties/' . $new_filename;
                } else {
                    $errors[] = 'Failed to upload image.';
                }
            }
        }
        
        // Update property if no errors
        if (empty($errors)) {
            try {
                $stmt = $conn->prepare("
                    UPDATE properties SET 
                    title = ?, description = ?, price = ?, property_type = ?, status = ?, 
                    bedrooms = ?, bathrooms = ?, area_sqft = ?, address = ?, city = ?, 
                    state = ?, zip_code = ?, year_built = ?, parking_spots = ?, image_path = ? 
                    WHERE id = ?
                ");
                
                $stmt->execute([
                    $title, $description, $price, $property_type, $status, $bedrooms, $bathrooms, 
                    $area_sqft, $address, $city, $state, $zip_code, $year_built, $parking_spots, 
                    $image_path, $id
                ]);
                
                header('Location: index.php?success=Property updated successfully');
                exit;
            } catch (PDOException $e) {
                $errors[] = 'Database error: ' . $e->getMessage();
            }
        }
    }
} else {
    // Pre-fill form with existing data
    $_POST = $property;
}

$pageTitle = 'Edit Property';
include '../includes/header.php';
?>

<h1>Edit Property</h1>

<?php if (!empty($errors)): ?>
    <div class="alert alert-error">
        <ul>
            <?php foreach ($errors as $error): ?>
                <li><?php echo e($error); ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<form method="POST" action="edit.php?id=<?php echo $id; ?>" enctype="multipart/form-data" class="property-form">
    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
    
    <div class="form-row">
        <div class="form-group">
            <label for="title">Title *</label>
            <input type="text" id="title" name="title" required value="<?php echo e($property['title']); ?>">
        </div>
        
        <div class="form-group">
            <label for="price">Price *</label>
            <input type="number" id="price" name="price" step="0.01" min="0" required value="<?php echo e($property['price']); ?>">
        </div>
    </div>
    
    <div class="form-group">
        <label for="description">Description *</label>
        <textarea id="description" name="description" rows="5" required><?php echo e($property['description']); ?></textarea>
    </div>
    
    <div class="form-row">
        <div class="form-group">
            <label for="property_type">Property Type *</label>
            <select id="property_type" name="property_type" required>
                <?php foreach (getPropertyTypes() as $type): ?>
                    <option value="<?php echo e($type); ?>" <?php echo $property['property_type'] === $type ? 'selected' : ''; ?>>
                        <?php echo formatPropertyType($type); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        
        <div class="form-group">
            <label for="status">Status *</label>
            <select id="status" name="status" required>
                <?php foreach (getStatusOptions() as $stat): ?>
                    <option value="<?php echo e($stat); ?>" <?php echo $property['status'] === $stat ? 'selected' : ''; ?>>
                        <?php echo formatStatus($stat); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>
    
    <div class="form-row">
        <div class="form-group">
            <label for="bedrooms">Bedrooms *</label>
            <input type="number" id="bedrooms" name="bedrooms" min="1" required value="<?php echo e($property['bedrooms']); ?>">
        </div>
        
        <div class="form-group">
            <label for="bathrooms">Bathrooms *</label>
            <input type="number" id="bathrooms" name="bathrooms" step="0.1" min="0.5" required value="<?php echo e($property['bathrooms']); ?>">
        </div>
        
        <div class="form-group">
            <label for="area_sqft">Area (sqft) *</label>
            <input type="number" id="area_sqft" name="area_sqft" min="1" required value="<?php echo e($property['area_sqft']); ?>">
        </div>
    </div>
    
    <div class="form-group">
        <label for="address">Address *</label>
        <input type="text" id="address" name="address" required value="<?php echo e($property['address']); ?>">
    </div>
    
    <div class="form-row">
        <div class="form-group">
            <label for="city">City *</label>
            <input type="text" id="city" name="city" required value="<?php echo e($property['city']); ?>">
        </div>
        
        <div class="form-group">
            <label for="state">State *</label>
            <input type="text" id="state" name="state" required value="<?php echo e($property['state']); ?>">
        </div>
        
        <div class="form-group">
            <label for="zip_code">Zip Code</label>
            <input type="text" id="zip_code" name="zip_code" value="<?php echo e($property['zip_code']); ?>">
        </div>
    </div>
    
    <div class="form-row">
        <div class="form-group">
            <label for="year_built">Year Built</label>
            <input type="number" id="year_built" name="year_built" min="1800" max="<?php echo date('Y'); ?>" 
                   value="<?php echo e($property['year_built']); ?>">
        </div>
        
        <div class="form-group">
            <label for="parking_spots">Parking Spots</label>
            <input type="number" id="parking_spots" name="parking_spots" min="0" value="<?php echo e($property['parking_spots']); ?>">
        </div>
    </div>
    
    <div class="form-group">
        <label for="image">Property Image</label>
        <?php if ($property['image_path'] && file_exists('../' . $property['image_path'])): ?>
            <div class="current-image">
                <img src="../<?php echo e($property['image_path']); ?>" alt="Current image" style="max-width: 200px; margin-bottom: 10px;">
                <p><small>Current image</small></p>
            </div>
        <?php endif; ?>
        <input type="file" id="image" name="image" accept="image/jpeg,image/jpg,image/png,image/gif">
        <small>Max size: 5MB. Allowed types: JPEG, PNG, GIF. Leave empty to keep current image.</small>
    </div>
    
    <div class="form-actions">
        <button type="submit" class="btn btn-primary">Update Property</button>
        <a href="view.php?id=<?php echo $id; ?>" class="btn btn-secondary">Cancel</a>
    </div>
</form>

<?php include '../includes/footer.php'; ?>
