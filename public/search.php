<?php
session_start();
require_once '../config/db.php';
require_once '../includes/functions.php';

require_login();

$page_title = "Live Search";
require_once '../includes/header.php';

// Get categories for filter
$categories = $conn->query("SELECT collection_id, collection_name FROM beauty_collections ORDER BY display_order");

// Get brand partners for filter
$partners = $conn->query("SELECT partner_id, company_name FROM brand_partners ORDER BY company_name");
?>

<!-- Page Header -->
<div class="page-header">
    <div>
        <h1 class="page-title">
            <i class="fas fa-search"></i>
            Live Product Search
        </h1>
        <p class="page-subtitle">Search products in real-time</p>
    </div>
    <div class="page-actions">
        <a href="products.php" class="btn btn-secondary">
            <i class="fas fa-list"></i>
            All Products
        </a>
    </div>
</div>

<div class="card">
    <div class="card-body">
        <!-- Live Search Input -->
        <div class="form-group">
            <label class="form-label">
                <i class="fas fa-search"></i> Search Products
            </label>
            <div class="live-search-container">
                <input
                    type="text"
                    id="liveSearchInput"
                    class="form-control form-control-lg"
                    placeholder="Start typing product name, brand, or SKU..."
                    autocomplete="off">
                <div id="liveSearchResults" class="live-search-results"></div>
            </div>
            <small class="text-muted">Type at least 2 characters to search</small>
        </div>

        <!-- Filter Options -->
        <div class="form-row mt-3">
            <div class="form-group" style="flex: 1;">
                <label class="form-label">Category</label>
                <select id="filterCategory" class="form-control">
                    <option value="">All Categories</option>
                    <?php while ($cat = $categories->fetch(PDO::FETCH_ASSOC)): ?>
                        <option value="<?php echo $cat['collection_id']; ?>">
                            <?php echo clean_output($cat['collection_name']); ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>
            <div class="form-group" style="flex: 1;">
                <label class="form-label">Brand Partner</label>
                <select id="filterPartner" class="form-control">
                    <option value="">All Partners</option>
                    <?php while ($partner = $partners->fetch(PDO::FETCH_ASSOC)): ?>
                        <option value="<?php echo $partner['partner_id']; ?>">
                            <?php echo clean_output($partner['company_name']); ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>
            <div class="form-group" style="flex: 1;">
                <label class="form-label">Stock Status</label>
                <select id="filterStock" class="form-control">
                    <option value="">All Status</option>
                    <option value="in_stock">In Stock</option>
                    <option value="out_of_stock">Out of Stock</option>
                </select>
            </div>
        </div>
    </div>
</div>

<!-- Search Results Table -->
<div class="card mt-3" id="resultsCard" style="display: none;">
    <div class="card-header">
        <h3 class="card-title">
            <i class="fas fa-list"></i>
            Search Results
            <span id="resultCount" class="badge badge-rose ml-2">0</span>
        </h3>
    </div>
    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Product</th>
                    <th>Brand</th>
                    <th>Category</th>
                    <th>Price</th>
                    <th>Stock</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody id="searchResultsBody">
            </tbody>
        </table>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>