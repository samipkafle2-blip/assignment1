<?php
require_once '../includes/functions.php';
require_once '../config/db.php';

requireLogin();

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$type = isset($_GET['type']) ? sanitizeInput($_GET['type']) : 'buy'; // buy or rent

if (!$id) {
    header('Location: index.php?error=Invalid property ID');
    exit;
}

if (!in_array($type, ['buy', 'rent', 'contact'])) {
    $type = 'buy';
}

// Get property details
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

// Check if property is sold
if ($property['status'] === 'sold') {
    header('Location: view.php?id=' . $id . '&error=This property has been sold');
    exit;
}

// Check if user is trying to buy/rent their own property
if ($property['user_id'] == $_SESSION['user_id']) {
    header('Location: view.php?id=' . $id . '&error=You cannot purchase or rent your own property');
    exit;
}

$errors = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Verify CSRF token
    if (!isset($_POST['csrf_token']) || !verifyCSRFToken($_POST['csrf_token'])) {
        $errors[] = 'Invalid CSRF token. Please try again.';
    } else {
        $message = sanitizeInput($_POST['message'] ?? '');
        $inquiry_type = sanitizeInput($_POST['inquiry_type'] ?? 'buy');
        
        if (empty($message)) {
            $errors[] = 'Please provide a message or inquiry details.';
        }
        
        if (!in_array($inquiry_type, ['buy', 'rent', 'contact'])) {
            $errors[] = 'Invalid inquiry type.';
        }
        
        // Check if user already has a pending inquiry for this property
        $checkStmt = $conn->prepare("
            SELECT id FROM inquiries 
            WHERE property_id = ? AND user_id = ? AND status = 'pending'
        ");
        $checkStmt->execute([$id, $_SESSION['user_id']]);
        if ($checkStmt->fetch()) {
            $errors[] = 'You already have a pending inquiry for this property.';
        }
        
        if (empty($errors)) {
            try {
                $stmt = $conn->prepare("
                    INSERT INTO inquiries (property_id, user_id, inquiry_type, message, status) 
                    VALUES (?, ?, ?, ?, 'pending')
                ");
                $stmt->execute([$id, $_SESSION['user_id'], $inquiry_type, $message]);
                
                $success = 'Your ' . ($inquiry_type === 'buy' ? 'purchase' : 'rental') . ' inquiry has been submitted successfully! The property owner will contact you soon.';
                $showViewInquiries = true;
            } catch (PDOException $e) {
                $errors[] = 'Failed to submit inquiry. Please try again.';
            }
        }
    }
}

$pageTitle = ucfirst($type) . ' Property';
include '../includes/header.php';
?>

<div class="purchase-container">
    <div class="purchase-header">
        <h1><?php echo ucfirst($type); ?> Property Inquiry</h1>
        <div class="property-summary">
            <h3><?php echo e($property['title']); ?></h3>
            <p class="property-price"><?php echo formatCurrency($property['price']); ?> 
                <span class="property-status">(<?php echo formatStatus($property['status']); ?>)</span>
            </p>
            <p class="property-location">📍 <?php echo e($property['address'] . ', ' . $property['city'] . ', ' . $property['state']); ?></p>
        </div>
    </div>
    
    <?php if ($success): ?>
        <div class="alert alert-success">
            <?php echo e($success); ?>
            <div style="margin-top: 1rem;">
                <a href="my_inquiries.php" class="btn btn-primary">🛒 View My Inquiries</a>
                <a href="view.php?id=<?php echo $id; ?>" class="btn btn-secondary">View Property</a>
                <a href="index.php" class="btn btn-secondary">Back to Listings</a>
            </div>
        </div>
    <?php else: ?>
        <?php if (!empty($errors)): ?>
            <div class="alert alert-error">
                <ul>
                    <?php foreach ($errors as $error): ?>
                        <li><?php echo e($error); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>
        
        <div class="purchase-form-container">
            <form method="POST" action="purchase.php?id=<?php echo $id; ?>&type=<?php echo $type; ?>" class="purchase-form">
                <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                <input type="hidden" name="inquiry_type" value="<?php echo e($type); ?>">
                
                <div class="form-group">
                    <label>Property</label>
                    <p class="form-readonly"><?php echo e($property['title']); ?></p>
                </div>
                
                <div class="form-group">
                    <label>Price</label>
                    <p class="form-readonly"><?php echo formatCurrency($property['price']); ?> 
                        <?php if ($property['status'] === 'rent'): ?>
                            <span class="rent-note">(per month)</span>
                        <?php endif; ?>
                    </p>
                </div>
                
                <div class="form-group">
                    <label>Your Information</label>
                    <p class="form-readonly">
                        <strong>Name:</strong> <?php echo e($_SESSION['username']); ?><br>
                        <strong>Email:</strong> <?php echo e($_SESSION['email']); ?>
                    </p>
                </div>
                
                <div class="form-group">
                    <label for="message">Your Message / Inquiry Details *</label>
                    <textarea id="message" name="message" rows="8" required 
                              placeholder="Please provide details about your <?php echo $type === 'buy' ? 'purchase' : 'rental'; ?> inquiry. Include any questions, preferred viewing dates, or other relevant information."><?php echo isset($_POST['message']) ? e($_POST['message']) : ''; ?></textarea>
                    <small>Please include any questions, preferred viewing dates, financing details, or other relevant information.</small>
                </div>
                
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary btn-large">
                        Submit <?php echo ucfirst($type); ?> Inquiry
                    </button>
                    <a href="view.php?id=<?php echo $id; ?>" class="btn btn-secondary">Cancel</a>
                </div>
            </form>
        </div>
    <?php endif; ?>
</div>

<?php include '../includes/footer.php'; ?>
