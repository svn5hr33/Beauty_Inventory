<?php
$page_title = "Products";
require_once '../includes/header.php';
require_login();

// Search and filters
$search = isset($_GET['search']) ? clean_input($_GET['search']) : '';
$collection_filter = isset($_GET['collection']) ? (int)$_GET['collection'] : 0;

$where = "WHERE 1=1";
$params = [];
$types = '';

if (!empty($search)) {
    $where .= " AND (ci.item_name LIKE ? OR ci.brand_name LIKE ? OR ci.sku_code LIKE ?)";
    $search_param = "%{$search}%";
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;
    $types .= 'sss';
}

if ($collection_filter > 0) {
    $where .= " AND ci.collection_id = ?";
    $params[] = $collection_filter;
    $types .= 'i';
}

// Get products from cosmetic_items table
$query = "SELECT ci.*, bc.collection_name, bp.company_name 
          FROM cosmetic_items ci 
          JOIN beauty_collections bc ON ci.collection_id = bc.collection_id 
          JOIN brand_partners bp ON ci.partner_id = bp.partner_id 
          $where ORDER BY ci.item_name LIMIT 100";

$stmt = $conn->prepare($query);

if (!empty($params)) {
    $stmt->execute($params);
} else {
    $stmt->execute();
}
$products = $stmt;

// Get collections for filter
$collections = $conn->query("SELECT * FROM beauty_collections ORDER BY display_order");

// Get unique brands for filter
$brands = $conn->query("SELECT DISTINCT brand_name FROM cosmetic_items WHERE brand_name IS NOT NULL AND brand_name != '' ORDER BY brand_name");

// Get partners for filter
$partners = $conn->query("SELECT partner_id, company_name FROM brand_partners ORDER BY company_name");
?>

<!-- Page Header -->
<div class="page-header">
    <div>
        <h1 class="page-title">
            <i class="fas fa-spa"></i>
            Cosmetic Products
        </h1>
        <p class="page-subtitle">Manage your beauty inventory</p>
    </div>
</div>

<!-- Search & Filters -->
<div class="card mb-3">
    <div class="card-body">
        <div class="filter-row">
            <div class="search-box">
                <i class="fas fa-search"></i>
                <input type="text" id="liveSearch" placeholder="Start typing to search products, brands, SKU..." value="<?php echo clean_output($search); ?>" autocomplete="off">
            </div>

            <div>
                <select id="collectionFilter" class="form-control">
                    <option value="">All Collections</option>
                    <?php while ($col = $collections->fetch(PDO::FETCH_ASSOC)): ?>
                        <option value="<?php echo $col['collection_id']; ?>" <?php echo $collection_filter == $col['collection_id'] ? 'selected' : ''; ?>>
                            <?php echo clean_output($col['collection_name']); ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>

            <div>
                <select id="brandFilter" class="form-control">
                    <option value="">All Brands</option>
                    <?php while ($brand = $brands->fetch(PDO::FETCH_ASSOC)): ?>
                        <option value="<?php echo clean_output($brand['brand_name']); ?>">
                            <?php echo clean_output($brand['brand_name']); ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>

            <div>
                <select id="partnerFilter" class="form-control">
                    <option value="">All Partners</option>
                    <?php while ($partner = $partners->fetch(PDO::FETCH_ASSOC)): ?>
                        <option value="<?php echo $partner['partner_id']; ?>">
                            <?php echo clean_output($partner['company_name']); ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>

            <button type="button" id="clearFilters" class="btn btn-secondary" style="display: none;">
                <i class="fas fa-times"></i>
                Clear
            </button>
        </div>
        <small class="text-muted mt-1" style="display: block;">
            <i class="fas fa-bolt"></i> Live search - results update as you type
        </small>
    </div>
</div>

<!-- Products Table -->
<div class="card">
    <div class="card-header" style="display: flex; justify-content: space-between; align-items: center;">
        <span class="card-title"><i class="fas fa-list"></i> Products</span>
        <span id="resultCount" class="badge badge-rose"><?php echo $products->rowCount(); ?> items</span>
    </div>
    <div class="table-container">
        <table class="table" id="productsTable">
            <thead>
                <tr>
                    <th>Product</th>
                    <th>Brand</th>
                    <th>Collection</th>
                    <th>Partner</th>
                    <th>Price</th>
                    <th>Stock</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody id="productsBody">
                <?php if ($products->rowCount() > 0): ?>
                    <?php while ($item = $products->fetch(PDO::FETCH_ASSOC)): ?>
                        <tr>
                            <td data-label="Product">
                                <strong><?php echo clean_output($item['item_name']); ?></strong>
                                <?php if (!empty($item['color_variant'])): ?>
                                    <br><small class="text-muted"><?php echo clean_output($item['color_variant']); ?></small>
                                <?php endif; ?>
                            </td>
                            <td data-label="Brand"><?php echo clean_output($item['brand_name']); ?></td>
                            <td data-label="Collection">
                                <span class="badge badge-rose">
                                    <?php echo clean_output($item['collection_name']); ?>
                                </span>
                            </td>
                            <td data-label="Partner"><?php echo clean_output($item['company_name']); ?></td>
                            <td data-label="Price">
                                <strong>NPR <?php echo number_format($item['cost_price']); ?></strong>
                            </td>
                            <td data-label="Stock">
                                <?php if ($item['on_hand_qty'] == 0): ?>
                                    <span class="badge badge-danger">Out of Stock</span>
                                <?php else: ?>
                                    <span class="badge badge-success"><?php echo $item['on_hand_qty']; ?> units</span>
                                <?php endif; ?>
                            </td>
                            <td data-label="Actions">
                                <div class="table-actions">
                                    <a href="view_product.php?id=<?php echo $item['item_id']; ?>" class="btn btn-sm btn-info" title="View">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    <a href="update_stock.php?id=<?php echo $item['item_id']; ?>" class="btn btn-sm btn-primary" title="Update Stock">
                                        <i class="fas fa-boxes"></i>
                                    </a>
                                    <?php if (is_admin()): ?>
                                        <a href="edit_product.php?id=<?php echo $item['item_id']; ?>" class="btn btn-sm btn-secondary" title="Edit">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <a href="delete_product.php?id=<?php echo $item['item_id']; ?>" class="btn btn-sm btn-danger" title="Delete" onclick="return confirm('Are you sure you want to delete this product?');">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="7" class="text-center empty-state">
                            <i class="fas fa-search"></i>
                            <span class="text-muted">No products found</span>
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        initProductsPage(<?php echo is_admin() ? 'true' : 'false'; ?>);
    });
</script>

<?php require_once '../includes/footer.php'; ?>