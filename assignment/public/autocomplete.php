<?php
/**
 * Ajax Autocomplete Endpoint
 * Returns JSON results for autocomplete search
 */
require_once '../includes/functions.php';
require_once '../config/db.php';

// Only allow GET requests
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

// Check if user is logged in
if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$query = isset($_GET['q']) ? sanitizeInput($_GET['q']) : '';

if (strlen($query) < 2) {
    echo json_encode([]);
    exit;
}

// Search properties using prepared statement
$stmt = $conn->prepare("
    SELECT id, title, city, state, price 
    FROM properties 
    WHERE title LIKE ? 
       OR city LIKE ? 
       OR address LIKE ?
    ORDER BY title ASC
    LIMIT 10
");

$searchPattern = '%' . $query . '%';
$stmt->execute([$searchPattern, $searchPattern, $searchPattern]);
$results = $stmt->fetchAll();

// Format results for autocomplete
$suggestions = [];
foreach ($results as $row) {
    $suggestions[] = [
        'id' => $row['id'],
        'title' => $row['title'],
        'location' => $row['city'] . ', ' . $row['state'],
        'price' => formatCurrency($row['price']),
        'display' => $row['title'] . ' - ' . $row['city'] . ', ' . $row['state']
    ];
}

header('Content-Type: application/json');
echo json_encode($suggestions);
?>
