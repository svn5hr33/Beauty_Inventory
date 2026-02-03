<?php
$page_title = "Dashboard";
require_once '../includes/header.php';
require_login();

// Get dashboard statistics
$total_products = get_total_products($conn);
$total_suppliers = get_total_suppliers($conn);
$inventory_value = get_inventory_value($conn);

// Get recent inventory transactions
$stmt = $conn->prepare("
    SELECT it.*, ci.item_name, sa.display_name 
    FROM inventory_transactions it
    JOIN cosmetic_items ci ON it.item_id = ci.item_id
    JOIN staff_accounts sa ON it.processed_by = sa.staff_id
    ORDER BY it.processed_at DESC
    LIMIT 8
");
$stmt->execute();
$recent_transactions = $stmt;
?>

<!-- Page Header -->
<div class="page-header">
    <div>
        <h1 class="page-title">
            <i class="fas fa-home"></i>
            Dashboard
        </h1>
        <p class="page-subtitle">Welcome back, <?php echo clean_output($_SESSION['full_name']); ?>! ✨</p>
    </div>
</div>

<!-- Statistics Cards -->
<div class="stats-grid">
    <!-- Total Products -->
    <div class="stat-card">
        <div class="stat-content">
            <div class="stat-label">Total Products</div>
            <div class="stat-value"><?php echo number_format($total_products); ?></div>
        </div>
    </div>

    <!-- Brand Partners -->
    <div class="stat-card">
        <div class="stat-content">
            <div class="stat-label">Brand Partners</div>
            <div class="stat-value"><?php echo number_format($total_suppliers); ?></div>
            <div class="stat-change positive">
                <i class="fas fa-check"></i> Active suppliers
            </div>
        </div>
    </div>

    <!-- Inventory Value -->
    <div class="stat-card">
        <div class="stat-content">
            <div class="stat-label">Inventory Value</div>
            <div class="stat-value">NPR <?php echo number_format($inventory_value); ?></div>
            <div class="stat-change positive">
                <i class="fas fa-chart-line"></i> Total cost value
            </div>
        </div>
    </div>
</div>

<!-- Recent Transactions -->
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">
                <i class="fas fa-exchange-alt"></i>
                Recent Transactions
            </h3>
            <a href="stock_movements.php" class="btn btn-secondary btn-sm">View All</a>
        </div>

        <div class="table-container">
            <table class="table">
                <thead>
                    <tr>
                        <th>Item</th>
                        <th>Type</th>
                        <th>Qty</th>
                        <th>By</th>
                        <th>Date</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($recent_transactions->rowCount() > 0): ?>
                        <?php while ($tx = $recent_transactions->fetch(PDO::FETCH_ASSOC)): ?>
                            <tr>
                                <td><strong><?php echo clean_output($tx['item_name']); ?></strong></td>
                                <td>
                                    <?php
                                    $badge_class = 'badge-gray';
                                    switch ($tx['transaction_type']) {
                                        case 'restock':
                                            $badge_class = 'badge-success';
                                            break;
                                        case 'sale':
                                            $badge_class = 'badge-rose';
                                            break;
                                        case 'return':
                                            $badge_class = 'badge-info';
                                            break;
                                        case 'damaged':
                                            $badge_class = 'badge-danger';
                                            break;
                                        case 'correction':
                                            $badge_class = 'badge-warning';
                                            break;
                                    }
                                    ?>
                                    <span class="badge <?php echo $badge_class; ?>">
                                        <?php echo ucfirst($tx['transaction_type']); ?>
                                    </span>
                                </td>
                                <td>
                                    <strong><?php echo $tx['qty_changed'] > 0 ? '+' : ''; ?><?php echo $tx['qty_changed']; ?></strong>
                                </td>
                                <td><?php echo clean_output($tx['display_name']); ?></td>
                                <td class="text-muted"><?php echo date('M j, g:i A', strtotime($tx['processed_at'])); ?></td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="5" class="empty-state">
                                <i class="fas fa-inbox"></i>
                                <span class="text-muted">No transactions yet</span>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>