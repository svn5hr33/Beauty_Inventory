<?php
session_start();
require_once '../config/db.php';
require_once '../includes/functions.php';

// Check if user is logged in
if (!is_logged_in()) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit();
}

// Get search parameters
$query = isset($_GET['q']) ? clean_input($_GET['q']) : '';
$category = isset($_GET['category']) ? (int)$_GET['category'] : 0;
$partner = isset($_GET['partner']) ? (int)$_GET['partner'] : 0;
$brand = isset($_GET['brand']) ? clean_input($_GET['brand']) : '';
$stock = isset($_GET['stock']) ? clean_input($_GET['stock']) : '';

$results = [];

// Build dynamic query with filters
$sql = "
    SELECT
        ci.item_id as id,
        ci.item_name as name,
        ci.brand_name as brand,
        ci.sku_code as sku,
        ci.cost_price,
        ci.on_hand_qty,
        ci.availability,
        bc.collection_name as category,
        bp.company_name as partner_name,
        'product' as type
    FROM cosmetic_items ci
    JOIN beauty_collections bc ON ci.collection_id = bc.collection_id
    JOIN brand_partners bp ON ci.partner_id = bp.partner_id
    WHERE 1=1
";

$params = [];

// Add search filter if query provided
if (strlen($query) >= 1) {
    $search_param = "%{$query}%";
    $sql .= " AND (ci.item_name LIKE ? OR ci.brand_name LIKE ? OR ci.sku_code LIKE ?)";
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;
}

// Add category filter
if ($category > 0) {
    $sql .= " AND ci.collection_id = ?";
    $params[] = $category;
}

// Add partner filter
if ($partner > 0) {
    $sql .= " AND ci.partner_id = ?";
    $params[] = $partner;
}

// Add brand filter
if (!empty($brand)) {
    $sql .= " AND ci.brand_name = ?";
    $params[] = $brand;
}

// Add stock status filter
if ($stock) {
    $sql .= " AND ci.availability = ?";
    $params[] = $stock;
}

$sql .= " ORDER BY ci.item_name ASC LIMIT 100";

$stmt = $conn->prepare($sql);
if (!empty($params)) {
    $stmt->execute($params);
} else {
    $stmt->execute();
}

while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $results[] = $row;
}

// Return JSON response
header('Content-Type: application/json');
echo json_encode($results);
