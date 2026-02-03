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

// Handle update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = clean_input($_POST['item_name'] ?? '');
    $brand = clean_input($_POST['brand_name'] ?? '');
    $product_size = clean_input($_POST['product_size'] ?? '');
    $color_variant = clean_input($_POST['color_variant'] ?? '');
    $finish_type = clean_input($_POST['finish_type'] ?? 'natural');
    $sku_code = clean_input($_POST['sku_code'] ?? '');
    $cost_price = (float)($_POST['cost_price'] ?? 0);
    $collection_id = (int)($_POST['collection_id'] ?? 0);
    $partner_id = (int)($_POST['partner_id'] ?? 0);

    if (empty($name)) {
        $_SESSION['error'] = "Product name is required";
    } else {
        // Check if SKU already exists (if provided and changed)
        if (!empty($sku_code) && $sku_code !== $product['sku_code']) {
            $check = $conn->prepare("SELECT item_id FROM cosmetic_items WHERE sku_code = ? AND item_id != ?");
            $check->execute([$sku_code, $item_id]);
            if ($check->fetch()) {
                $_SESSION['error'] = "SKU code already exists";
                header("Location: edit_product.php?id=" . $item_id);
                exit();
            }
        }

        $sku_code = !empty($sku_code) ? $sku_code : null;

        $update = $conn->prepare("UPDATE cosmetic_items SET item_name=?, brand_name=?, product_size=?, color_variant=?, finish_type=?, sku_code=?, cost_price=?, collection_id=?, partner_id=? WHERE item_id=?");
        if ($update->execute([$name, $brand, $product_size, $color_variant, $finish_type, $sku_code, $cost_price, $collection_id, $partner_id, $item_id])) {
            log_activity($conn, $_SESSION['user_id'], 'Edit Product', 'cosmetic_items', $item_id, "Updated product: $name");
            $_SESSION['success'] = "Product updated!";
            header("Location: products.php");
            exit();
        } else {
            $_SESSION['error'] = "Error updating product";
        }
    }
}

$page_title = "Edit Product";
require_once '../includes/header.php';

$categories_result = $conn->query("SELECT * FROM beauty_collections ORDER BY collection_name");
$suppliers_result = $conn->query("SELECT * FROM brand_partners ORDER BY company_name");
?>

<div class="container" style="max-width: 700px;">
    <a href="products.php" class="btn btn-secondary btn-sm" style="margin-bottom: var(--spacing-lg);">← Back</a>

    <div class="card">
        <div class="card-header">
            <h2>Edit Product</h2>
        </div>

        <form method="POST" action="">
            <div class="form-group">
                <label for="item_name">Product Name *</label>
                <input type="text" name="item_name" class="form-control" value="<?php echo clean_output($product['item_name']); ?>" required>
            </div>

            <div class="form-group">
                <label for="brand_name">Brand</label>
                <input type="text" name="brand_name" class="form-control" value="<?php echo clean_output($product['brand_name']); ?>" placeholder="e.g., MAC, NYX, Maybelline">
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="collection_id">Category *</label>
                    <select name="collection_id" class="form-control" required>
                        <option value="">Select Category</option>
                        <?php while ($cat = $categories_result->fetch(PDO::FETCH_ASSOC)): ?>
                            <option value="<?php echo $cat['collection_id']; ?>" <?php echo $product['collection_id'] == $cat['collection_id'] ? 'selected' : ''; ?>><?php echo clean_output($cat['collection_name']); ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="partner_id">Supplier *</label>
                    <select name="partner_id" class="form-control" required>
                        <option value="">Select Supplier</option>
                        <?php while ($sup = $suppliers_result->fetch(PDO::FETCH_ASSOC)): ?>
                            <option value="<?php echo $sup['partner_id']; ?>" <?php echo $product['partner_id'] == $sup['partner_id'] ? 'selected' : ''; ?>><?php echo clean_output($sup['company_name']); ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="product_size">Product Size</label>
                    <input type="text" name="product_size" class="form-control" value="<?php echo clean_output($product['product_size']); ?>" placeholder="e.g., 50ml, 15g">
                </div>

                <div class="form-group">
                    <label for="color_variant">Color/Shade</label>
                    <input type="text" name="color_variant" class="form-control" value="<?php echo clean_output($product['color_variant']); ?>" placeholder="e.g., Ruby Woo">
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="finish_type">Finish Type</label>
                    <select name="finish_type" class="form-control">
                        <option value="natural" <?php echo $product['finish_type'] == 'natural' ? 'selected' : ''; ?>>Natural</option>
                        <option value="matte" <?php echo $product['finish_type'] == 'matte' ? 'selected' : ''; ?>>Matte</option>
                        <option value="glossy" <?php echo $product['finish_type'] == 'glossy' ? 'selected' : ''; ?>>Glossy</option>
                        <option value="satin" <?php echo $product['finish_type'] == 'satin' ? 'selected' : ''; ?>>Satin</option>
                        <option value="shimmer" <?php echo $product['finish_type'] == 'shimmer' ? 'selected' : ''; ?>>Shimmer</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="sku_code">SKU Code</label>
                    <input type="text" name="sku_code" class="form-control" value="<?php echo clean_output($product['sku_code']); ?>" placeholder="e.g., LIP-MAC-001">
                </div>
            </div>

            <div class="form-group">
                <label for="cost_price">Cost Price (NPR) *</label>
                <input type="number" name="cost_price" class="form-control" step="0.01" value="<?php echo $product['cost_price']; ?>" required>
            </div>

            <div class="btn-group">
                <button type="submit" class="btn btn-primary">Save Changes</button>
                <a href="products.php" class="btn btn-secondary">Cancel</a>
            </div>
        </form>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>