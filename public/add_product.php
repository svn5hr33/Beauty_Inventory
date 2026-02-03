<?php
session_start();
require_once '../config/db.php';
require_once '../includes/functions.php';

require_login();
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $item_name = clean_input($_POST['item_name'] ?? '');
    $collection_id = (int)($_POST['collection_id'] ?? 0);
    $partner_id = (int)($_POST['partner_id'] ?? 0);
    $brand_name = clean_input($_POST['brand_name'] ?? '');
    $product_size = clean_input($_POST['product_size'] ?? '');
    $color_variant = clean_input($_POST['color_variant'] ?? '');
    $finish_type = clean_input($_POST['finish_type'] ?? 'natural');
    $sku_code = clean_input($_POST['sku_code'] ?? '');
    $cost_price = (float)($_POST['cost_price'] ?? 0);
    $on_hand_qty = (int)($_POST['on_hand_qty'] ?? 0);

    if (empty($item_name)) {
        $_SESSION['error'] = "Product name is required";
    } elseif ($collection_id <= 0) {
        $_SESSION['error'] = "Please select a category";
    } elseif ($partner_id <= 0) {
        $_SESSION['error'] = "Please select a supplier";
    } elseif ($cost_price <= 0) {
        $_SESSION['error'] = "Cost price must be greater than 0";
    } else {
        // Check if SKU already exists (if provided)
        if (!empty($sku_code)) {
            $check = $conn->prepare("SELECT item_id FROM cosmetic_items WHERE sku_code = ?");
            $check->execute([$sku_code]);
            if ($check->fetch()) {
                $_SESSION['error'] = "SKU code already exists";
                header("Location: add_product.php");
                exit();
            }
        }

        $sku_code = !empty($sku_code) ? $sku_code : null;

        $stmt = $conn->prepare("INSERT INTO cosmetic_items (item_name, collection_id, partner_id, brand_name, product_size, color_variant, finish_type, sku_code, cost_price, on_hand_qty, availability) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'in_stock')");

        if ($stmt->execute([$item_name, $collection_id, $partner_id, $brand_name, $product_size, $color_variant, $finish_type, $sku_code, $cost_price, $on_hand_qty])) {
            $new_item_id = $conn->lastInsertId();
            log_activity($conn, $_SESSION['user_id'], 'Add Product', 'cosmetic_items', $new_item_id, "Added product: $item_name");
            $_SESSION['success'] = "Product added successfully!";
            header("Location: products.php");
            exit();
        } else {
            $_SESSION['error'] = "Error adding product";
        }
    }
}

$page_title = "Add Beauty Product";
require_once '../includes/header.php';

$categories_result = $conn->query("SELECT * FROM beauty_collections ORDER BY collection_name");
$suppliers_result = $conn->query("SELECT * FROM brand_partners ORDER BY company_name");
?>

<div class="container">
    <div class="card">
        <div class="card-header">
            <h2><i class="fas fa-plus-circle"></i> ✨ Add New Beauty Product</h2>
        </div>

        <form method="POST" action="">
            <div class="form-group">
                <label for="item_name">Product Name *</label>
                <input type="text" name="item_name" class="form-control" required>
            </div>

            <div class="form-group">
                <label for="brand_name">Brand</label>
                <input type="text" name="brand_name" class="form-control" placeholder="e.g., MAC, NYX, Maybelline">
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="collection_id">Category *</label>
                    <select name="collection_id" class="form-control" required>
                        <option value="">Select Category</option>
                        <?php while ($cat = $categories_result->fetch(PDO::FETCH_ASSOC)): ?>
                            <option value="<?php echo $cat['collection_id']; ?>"><?php echo clean_output($cat['collection_name']); ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="partner_id">Supplier *</label>
                    <select name="partner_id" class="form-control" required>
                        <option value="">Select Supplier</option>
                        <?php while ($sup = $suppliers_result->fetch(PDO::FETCH_ASSOC)): ?>
                            <option value="<?php echo $sup['partner_id']; ?>"><?php echo clean_output($sup['company_name']); ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="product_size">Product Size</label>
                    <input type="text" name="product_size" class="form-control" placeholder="e.g., 50ml, 15g, 12 shades">
                </div>

                <div class="form-group">
                    <label for="color_variant">Color/Shade</label>
                    <input type="text" name="color_variant" class="form-control" placeholder="e.g., Ruby Woo, Natural Beige">
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="finish_type">Finish Type</label>
                    <select name="finish_type" class="form-control">
                        <option value="natural">Natural</option>
                        <option value="matte">Matte</option>
                        <option value="glossy">Glossy</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="sku_code">SKU Code</label>
                    <input type="text" name="sku_code" class="form-control" placeholder="e.g., LIP-MAC-001">
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="cost_price">Cost Price (NPR) *</label>
                    <input type="number" name="cost_price" class="form-control" step="1.00" min="0" required>
                </div>

                <div class="form-group">
                    <label for="on_hand_qty">Initial Stock</label>
                    <input type="number" name="on_hand_qty" class="form-control" min="0" value="0">
                </div>
            </div>

            <div class="btn-group">
                <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Add Product</button>
                <a href="products.php" class="btn btn-secondary">Cancel</a>
            </div>
        </form>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>