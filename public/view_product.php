<?php
session_start();
require_once '../config/db.php';
require_once '../includes/functions.php';

require_login();

// Get product ID
$item_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($item_id <= 0) {
    $_SESSION['error'] = "Invalid product ID";
    header("Location: products.php");
    exit();
}

// Get product details
$stmt = $conn->prepare("
    SELECT ci.*, bc.collection_name, bp.company_name as partner_name
    FROM cosmetic_items ci
    JOIN beauty_collections bc ON ci.collection_id = bc.collection_id
    JOIN brand_partners bp ON ci.partner_id = bp.partner_id
    WHERE ci.item_id = ?
");
$stmt->execute([$item_id]);
$product = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$product) {
    $_SESSION['error'] = "Product not found";
    header("Location: products.php");
    exit();
}

// Get recent stock movements for this product
$stmt = $conn->prepare("
    SELECT it.*, sa.display_name
    FROM inventory_transactions it
    JOIN staff_accounts sa ON it.processed_by = sa.staff_id
    WHERE it.item_id = ?
    ORDER BY it.processed_at DESC
    LIMIT 10
");
$stmt->execute([$item_id]);
$movements = $stmt;

$page_title = "View Product";
require_once '../includes/header.php';
?>

<!-- Page Header -->
<div class="page-header">
    <div>
        <h1 class="page-title">
            <i class="fas fa-box"></i>
            <?php echo clean_output($product['item_name']); ?>
        </h1>
        <p class="page-subtitle"><?php echo clean_output($product['brand_name']); ?></p>
    </div>
    <div class="page-actions">
        <a href="products.php" class="btn btn-secondary">
            <i class="fas fa-arrow-left"></i>
            Back
        </a>
        <a href="update_stock.php?id=<?php echo $product['item_id']; ?>" class="btn btn-primary">
            <i class="fas fa-boxes"></i>
            Update Stock
        </a>
        <?php if (is_admin()): ?>
            <a href="edit_product.php?id=<?php echo $product['item_id']; ?>" class="btn btn-secondary">
                <i class="fas fa-edit"></i>
                Edit
            </a>
        <?php endif; ?>
    </div>
</div>

<div class="row" style="display: grid; grid-template-columns: 1fr 1fr; gap: 24px;">
    <!-- Left Column - Product Details -->
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">
                <i class="fas fa-info-circle"></i>
                Product Details
            </h3>
        </div>
        <div class="card-body">
            <div class="detail-grid" style="display: grid; gap: 16px;">
                <div class="detail-item">
                    <label class="text-muted">Category</label>
                    <p><span class="badge badge-rose"><?php echo clean_output($product['collection_name']); ?></span></p>
                </div>

                <div class="detail-item">
                    <label class="text-muted">Brand Partner</label>
                    <p><strong><?php echo clean_output($product['partner_name']); ?></strong></p>
                </div>

                <?php if ($product['product_size']): ?>
                    <div class="detail-item">
                        <label class="text-muted">Size</label>
                        <p><?php echo clean_output($product['product_size']); ?></p>
                    </div>
                <?php endif; ?>

                <?php if ($product['color_variant']): ?>
                    <div class="detail-item">
                        <label class="text-muted">Color/Shade</label>
                        <p><?php echo clean_output($product['color_variant']); ?></p>
                    </div>
                <?php endif; ?>

                <?php if ($product['finish_type']): ?>
                    <div class="detail-item">
                        <label class="text-muted">Finish</label>
                        <p><?php echo ucfirst($product['finish_type']); ?></p>
                    </div>
                <?php endif; ?>

                <?php if ($product['sku_code']): ?>
                    <div class="detail-item">
                        <label class="text-muted">SKU Code</label>
                        <p><code><?php echo clean_output($product['sku_code']); ?></code></p>
                    </div>
                <?php endif; ?>

                <div class="detail-item">
                    <label class="text-muted">Status</label>
                    <p>
                        <?php
                        $statusColors = [
                            'in_stock' => 'success',
                            'out_of_stock' => 'danger'
                        ];
                        $color = $statusColors[$product['availability']] ?? 'secondary';
                        ?>
                        <span class="badge badge-<?php echo $color; ?>">
                            <?php echo ucwords(str_replace('_', ' ', $product['availability'])); ?>
                        </span>
                    </p>
                </div>
            </div>
        </div>
    </div>

    <!-- Right Column - Stock & Pricing -->
    <div>
        <!-- Stock Card -->
        <div class="card mb-3">
            <div class="card-body" style="text-align: center; padding: 30px;">
                <p class="text-muted" style="font-size: 14px; margin-bottom: 8px;">Current Stock</p>
                <p style="font-size: 48px; font-weight: 700; margin: 0; color: <?php echo $product['on_hand_qty'] == 0 ? '#ef4444' : '#10b981'; ?>;">
                    <?php echo number_format($product['on_hand_qty']); ?>
                </p>
                <p class="text-muted" style="font-size: 13px; margin-top: 8px;">
                    units in stock
                </p>
                <?php if ($product['on_hand_qty'] == 0): ?>
                    <div class="mt-3">
                        <span class="badge badge-danger">
                            <i class="fas fa-exclamation-triangle"></i>
                            Out of Stock
                        </span>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Pricing Card -->
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">
                    <i class="fas fa-tag"></i>
                    Pricing
                </h3>
            </div>
            <div class="card-body">
                <div class="detail-item" style="margin-bottom: 16px;">
                    <label class="text-muted">Cost Price</label>
                    <p style="font-size: 24px; font-weight: 700; color: #ec4899; margin: 0;">
                        Rs. <?php echo number_format($product['cost_price'], 2); ?>
                    </p>
                </div>

                <div class="detail-item">
                    <label class="text-muted">Total Inventory Value</label>
                    <p style="font-size: 18px; font-weight: 600; color: #10b981; margin: 0;">
                        Rs. <?php echo number_format($product['cost_price'] * $product['on_hand_qty'], 2); ?>
                    </p>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Stock Movement History -->
<div class="card mt-3">
    <div class="card-header">
        <h3 class="card-title">
            <i class="fas fa-history"></i>
            Stock Movement History
        </h3>
    </div>
    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Type</th>
                    <th>Change</th>
                    <th>Stock</th>
                    <th>Notes</th>
                    <th>By</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($movements->rowCount() > 0): ?>
                    <?php while ($mov = $movements->fetch(PDO::FETCH_ASSOC)):
                        $changeClass = $mov['qty_changed'] > 0 ? 'text-success' : 'text-danger';
                        $changeSign = $mov['qty_changed'] > 0 ? '+' : '';
                        $typeColors = [
                            'restock' => 'success',
                            'sale' => 'danger',
                            'return' => 'primary',
                            'damaged' => 'warning',
                            'correction' => 'secondary'
                        ];
                        $badgeColor = $typeColors[$mov['transaction_type']] ?? 'secondary';
                    ?>
                        <tr>
                            <td><?php echo date('M j, Y g:i A', strtotime($mov['processed_at'])); ?></td>
                            <td>
                                <span class="badge badge-<?php echo $badgeColor; ?>">
                                    <?php echo ucfirst($mov['transaction_type']); ?>
                                </span>
                            </td>
                            <td class="<?php echo $changeClass; ?>" style="font-weight: 600;">
                                <?php echo $changeSign . $mov['qty_changed']; ?>
                            </td>
                            <td>
                                <?php echo $mov['qty_before']; ?> → <strong><?php echo $mov['qty_after']; ?></strong>
                            </td>
                            <td><?php echo clean_output($mov['notes'] ?: '-'); ?></td>
                            <td><?php echo clean_output($mov['display_name']); ?></td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="6" class="text-center text-muted" style="padding: 30px;">
                            <i class="fas fa-inbox"></i> No stock movements recorded yet
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>