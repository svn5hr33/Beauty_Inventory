<?php
session_start();
require_once '../config/db.php';
require_once '../includes/functions.php';

require_login();
require_admin();

$item_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($item_id <= 0) {
    $_SESSION['error'] = "Invalid product ID";
    header("Location: products.php");
    exit();
}

// Get product
$stmt = $conn->prepare("SELECT * FROM cosmetic_items WHERE item_id = ?");
$stmt->execute([$item_id]);
$product = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$product) {
    $_SESSION['error'] = "Product not found";
    header("Location: products.php");
    exit();
}

// Handle delete
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $delete = $conn->prepare("DELETE FROM cosmetic_items WHERE item_id = ?");
    if ($delete->execute([$item_id])) {
        log_activity($conn, $_SESSION['user_id'], 'Delete Product', 'cosmetic_items', $item_id, "Deleted product: " . $product['item_name']);
        $_SESSION['success'] = "Product deleted!";
        header("Location: products.php");
        exit();
    }
}

$page_title = "Delete Product";
require_once '../includes/header.php';
?>

<div class="container" style="max-width: 600px;">
    <a href="products.php" class="btn btn-secondary btn-sm" style="margin-bottom: var(--spacing-lg);">← Back</a>

    <div class="card">
        <div class="card-header" style="background: rgba(198, 40, 40, 0.1);">
            <h2 style="color: var(--danger);">Delete Product</h2>
        </div>

        <div class="alert alert-warning">
            <strong>Warning!</strong> Delete <strong><?php echo clean_output($product['item_name']); ?></strong>?
        </div>

        <form method="POST" action="">
            <div class="btn-group">
                <button type="submit" class="btn btn-danger">Yes, Delete it</button>
                <a href="products.php" class="btn btn-secondary">Cancel</a>
            </div>
        </form>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>