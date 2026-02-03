<?php
session_start();
require_once '../config/db.php';
require_once '../includes/functions.php';

require_login();

$item_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($item_id <= 0) {
    $_SESSION['error'] = "Invalid item ID";
    header("Location: products.php");
    exit();
}

// Get item from cosmetic_items table
$stmt = $conn->prepare("SELECT ci.*, bc.collection_name 
                        FROM cosmetic_items ci 
                        JOIN beauty_collections bc ON ci.collection_id = bc.collection_id 
                        WHERE ci.item_id = ?");
$stmt->execute([$item_id]);
$item = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$item) {
    $_SESSION['error'] = "Item not found";
    header("Location: products.php");
    exit();
}

// Handle stock update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $quantity = (int)($_POST['quantity'] ?? 0);
    $type = clean_input($_POST['type'] ?? 'restock');
    $notes = clean_input($_POST['notes'] ?? '');

    if ($quantity <= 0) {
        $_SESSION['error'] = "Quantity must be greater than 0";
    } else {
        $current = $item['on_hand_qty'];

        // Calculate new stock based on transaction type
        if ($type === 'restock' || $type === 'return') {
            $new_stock = $current + $quantity;
            $qty_changed = $quantity;
        } else {
            $new_stock = $current - $quantity;
            $qty_changed = -$quantity;
        }

        if ($new_stock < 0) {
            $_SESSION['error'] = "Not enough stock available";
        } else {
            // Update cosmetic_items stock
            $update = $conn->prepare("UPDATE cosmetic_items SET on_hand_qty = ? WHERE item_id = ?");
            $update->execute([$new_stock, $item_id]);

            // Insert into inventory_transactions
            $staff_id = $_SESSION['user_id'];
            $insert = $conn->prepare("INSERT INTO inventory_transactions (item_id, transaction_type, qty_changed, qty_before, qty_after, notes, processed_by) 
                                      VALUES (?, ?, ?, ?, ?, ?, ?)");
            $insert->execute([$item_id, $type, $qty_changed, $current, $new_stock, $notes, $staff_id]);

            log_activity($conn, $_SESSION['user_id'], 'Update Stock', 'cosmetic_items', $item_id, "Stock $type: $quantity units. New total: $new_stock");

            $_SESSION['success'] = "Stock updated successfully! New quantity: $new_stock";
            header("Location: products.php");
            exit();
        }
    }
}

$page_title = "Update Stock";
require_once '../includes/header.php';
?>

<!-- Page Header -->
<div class="page-header">
    <div>
        <h1 class="page-title">
            <i class="fas fa-boxes"></i>
            Update Stock
        </h1>
        <p class="page-subtitle"><?php echo clean_output($item['item_name']); ?></p>
    </div>
    <div class="page-actions">
        <a href="products.php" class="btn btn-secondary">
            <i class="fas fa-arrow-left"></i>
            Back to Products
        </a>
    </div>
</div>

<div style="max-width: 600px;">
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">
                <i class="fas fa-box"></i>
                <?php echo clean_output($item['item_name']); ?>
            </h3>
            <span class="badge badge-rose"><?php echo clean_output($item['brand_name']); ?></span>
        </div>

        <div class="card-body">
            <!-- Current Stock Display -->
            <div style="background: #fdf2f8; padding: 20px; border-radius: 8px; text-align: center; margin-bottom: 24px;">
                <p style="color: #888; font-size: 13px; margin-bottom: 4px;">Current Stock</p>
                <p style="font-size: 36px; font-weight: 700; color: <?php echo $item['on_hand_qty'] == 0 ? '#ef4444' : '#10b981'; ?>; margin: 0;">
                    <?php echo $item['on_hand_qty']; ?>
                </p>
                <p style="color: #888; font-size: 12px; margin-top: 4px;">units available</p>
            </div>

            <form method="POST" action="">
                <div class="form-group">
                    <label class="form-label">Transaction Type</label>
                    <select name="type" class="form-control" required>
                        <option value="restock">📦 Restock (Add Inventory)</option>
                        <option value="sale">🛒 Sale (Remove - Sold)</option>
                        <option value="return">↩️ Return (Add - Customer Return)</option>
                        <option value="damaged">❌ Damaged (Remove - Damaged/Expired)</option>
                        <option value="correction">🔧 Correction (Inventory Adjustment)</option>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label">Quantity</label>
                    <input type="number" name="quantity" class="form-control" min="1" value="1" required>
                </div>

                <div class="form-group">
                    <label class="form-label">Notes (Optional)</label>
                    <textarea name="notes" class="form-control" rows="3" placeholder="Reason for this stock change..."></textarea>
                </div>

                <div class="btn-group mt-3">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-check"></i>
                        Update Stock
                    </button>
                    <a href="products.php" class="btn btn-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>