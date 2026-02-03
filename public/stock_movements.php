<?php
session_start();
require_once '../config/db.php';
require_once '../includes/functions.php';

require_login();

// Handle stock update form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_stock'])) {
    $item_id = (int)($_POST['item_id'] ?? 0);
    $quantity = (int)($_POST['quantity'] ?? 0);
    $type = clean_input($_POST['type'] ?? '');
    $notes = clean_input($_POST['notes'] ?? '');

    // Validate
    $errors = [];
    if ($item_id <= 0) $errors[] = "Please select a product";
    if ($quantity <= 0) $errors[] = "Quantity must be greater than 0";
    if (!in_array($type, ['restock', 'sale', 'return', 'damaged', 'correction'])) {
        $errors[] = "Invalid transaction type";
    }

    // Only admins can do corrections
    if ($type === 'correction' && !is_admin()) {
        $errors[] = "Only managers can make corrections";
    }

    if (empty($errors)) {
        // Get current stock
        $stmt = $conn->prepare("SELECT on_hand_qty, item_name FROM cosmetic_items WHERE item_id = ?");
        $stmt->execute([$item_id]);
        $product = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$product) {
            $errors[] = "Product not found";
        } else {
            $current_stock = $product['on_hand_qty'];

            // Calculate new stock
            if ($type === 'restock' || $type === 'return') {
                $new_stock = $current_stock + $quantity;
                $qty_changed = $quantity;
            } else {
                $new_stock = $current_stock - $quantity;
                $qty_changed = -$quantity;
            }

            if ($new_stock < 0) {
                $errors[] = "Insufficient stock. Current: $current_stock";
            } else {
                // Update stock
                $update = $conn->prepare("UPDATE cosmetic_items SET on_hand_qty = ? WHERE item_id = ?");
                $update->execute([$new_stock, $item_id]);

                // Record transaction
                $staff_id = $_SESSION['user_id'];
                $insert = $conn->prepare("INSERT INTO inventory_transactions (item_id, transaction_type, qty_changed, qty_before, qty_after, notes, processed_by) VALUES (?, ?, ?, ?, ?, ?, ?)");
                $insert->execute([$item_id, $type, $qty_changed, $current_stock, $new_stock, $notes, $staff_id]);

                $_SESSION['success'] = "Stock updated! {$product['item_name']}: $current_stock → $new_stock";
                header("Location: stock_movements.php");
                exit();
            }
        }
    }

    if (!empty($errors)) {
        $_SESSION['error'] = implode(", ", $errors);
    }
}

// Get products for dropdown
$products = $conn->query("SELECT item_id, item_name, brand_name, on_hand_qty FROM cosmetic_items ORDER BY item_name");

// Get recent transactions
$stmt = $conn->prepare("
    SELECT it.*, ci.item_name, sa.display_name 
    FROM inventory_transactions it
    JOIN cosmetic_items ci ON it.item_id = ci.item_id
    JOIN staff_accounts sa ON it.processed_by = sa.staff_id
    ORDER BY it.processed_at DESC
    LIMIT 100
");
$stmt->execute();
$movements = $stmt;

$page_title = "Manage Stock";
require_once '../includes/header.php';
?>

<!-- Page Header -->
<div class="page-header">
    <div>
        <h1 class="page-title">
            <i class="fas fa-exchange-alt"></i>
            Manage Stock
        </h1>
        <p class="page-subtitle">Add or remove inventory stock</p>
    </div>
    <div class="page-actions">
        <a href="products.php" class="btn btn-secondary">
            <i class="fas fa-list"></i>
            Products
        </a>
    </div>
</div>

<div class="stock-row" style="display: grid; grid-template-columns: 1fr 2fr; gap: 24px;">
    <!-- Stock Update Form -->
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">
                <i class="fas fa-boxes"></i>
                Update Stock
            </h3>
        </div>
        <div class="card-body">
            <form method="POST" action="">
                <div class="form-group">
                    <label class="form-label">Select Product *</label>
                    <select name="item_id" id="productSelect" class="form-control" required>
                        <option value="">-- Choose Product --</option>
                        <?php while ($prod = $products->fetch(PDO::FETCH_ASSOC)): ?>
                            <option value="<?php echo $prod['item_id']; ?>"
                                data-stock="<?php echo $prod['on_hand_qty']; ?>">
                                <?php echo clean_output($prod['item_name']); ?>
                                (<?php echo clean_output($prod['brand_name']); ?>)
                                - Stock: <?php echo $prod['on_hand_qty']; ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>

                <!-- Current Stock Display -->
                <div id="currentStockDisplay" class="mb-3" style="display: none;">
                    <div style="background: #fdf2f8; padding: 15px; border-radius: 8px; text-align: center;">
                        <small class="text-muted">Current Stock</small>
                        <p id="currentStockValue" style="font-size: 28px; font-weight: 700; color: #ec4899; margin: 0;">0</p>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Transaction Type *</label>
                    <select name="type" id="transactionType" class="form-control" required>
                        <option value="restock">📦 Restock (Add)</option>
                        <option value="sale">🛒 Sale (Remove)</option>
                        <option value="return">↩️ Return (Add)</option>
                        <option value="damaged">❌ Damaged (Remove)</option>
                        <?php if (is_admin()): ?>
                            <option value="correction">🔧 Correction (Admin Only)</option>
                        <?php endif; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label">Quantity *</label>
                    <input type="number" name="quantity" id="quantityInput" class="form-control" min="1" value="1" required>

                    <!-- Quick Quantity Buttons -->
                    <div class="mt-2" style="display: flex; gap: 5px; flex-wrap: wrap;">
                        <button type="button" class="btn btn-sm btn-secondary" onclick="setQty(1)">1</button>
                        <button type="button" class="btn btn-sm btn-secondary" onclick="setQty(5)">5</button>
                        <button type="button" class="btn btn-sm btn-secondary" onclick="setQty(10)">10</button>
                        <button type="button" class="btn btn-sm btn-secondary" onclick="setQty(25)">25</button>
                        <button type="button" class="btn btn-sm btn-secondary" onclick="setQty(50)">50</button>
                    </div>
                </div>

                <!-- New Stock Preview -->
                <div id="newStockPreview" class="mb-3" style="display: none;">
                    <div id="previewBox" style="background: #f0fdf4; border: 1px solid #bbf7d0; padding: 15px; border-radius: 8px; text-align: center;">
                        <small class="text-muted">New Stock Will Be</small>
                        <p id="newStockValue" style="font-size: 24px; font-weight: 700; color: #10b981; margin: 0;">0</p>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Notes</label>
                    <textarea name="notes" class="form-control" rows="2" placeholder="Optional notes..."></textarea>
                </div>

                <button type="submit" name="update_stock" class="btn btn-primary btn-block">
                    <i class="fas fa-check"></i>
                    Update Stock
                </button>
            </form>
        </div>
    </div>

    <!-- Transaction History -->
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">
                <i class="fas fa-history"></i>
                Recent Transactions
            </h3>
        </div>
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Product</th>
                        <th>Type</th>
                        <th>Change</th>
                        <th>Stock</th>
                        <th>Notes</th>
                        <th>By</th>
                        <?php if (is_admin()): ?>
                            <th>Action</th>
                        <?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($movements->rowCount() === 0): ?>
                        <tr>
                            <td colspan="<?php echo is_admin() ? 8 : 7; ?>" class="text-center text-muted">No transactions found</td>
                        </tr>
                    <?php else: ?>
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
                                <td><small><?php echo date('M j, g:i A', strtotime($mov['processed_at'])); ?></small></td>
                                <td><strong><?php echo clean_output($mov['item_name']); ?></strong></td>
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
                                <td><small><?php echo clean_output($mov['notes'] ?: '-'); ?></small></td>
                                <td><small><?php echo clean_output($mov['display_name']); ?></small></td>
                                <?php if (is_admin()): ?>
                                    <td>
                                        <a href="view_product.php?id=<?php echo $mov['item_id']; ?>" class="btn btn-sm btn-secondary" title="View Product">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                    </td>
                                <?php endif; ?>
                            </tr>
                        <?php endwhile; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>