<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../config/db.php';

// Check if user is logged in
if (!is_logged_in() && basename($_SERVER['PHP_SELF']) != 'login.php') {
    header("Location: login.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($page_title) ? clean_output($page_title) . ' - ' : ''; ?>Glamour Beauty</title>

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:ital,opsz,wght@0,9..40,100..1000;1,9..40,100..1000&display=swap" rel="stylesheet">

    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <!-- Custom CSS -->
    <link rel="stylesheet" href="../assets/css/style.css?v=<?php echo time(); ?>">

    <?php if (isset($extra_css)) echo $extra_css; ?>
</head>

<body>
    <div class="app-container">
        <?php if (is_logged_in()): ?>
            <!-- Navigation Bar -->
            <nav class="navbar">
                <!-- Brand -->
                <a href="index.php" class="navbar-brand">
                    <div class="navbar-brand-icon">💄</div>
                    <span class="navbar-brand-text">Glamour Beauty</span>
                </a>

                <!-- Navigation Menu -->
                <ul class="navbar-menu" id="navMenu">
                    <li>
                        <a href="index.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'index.php' ? 'active' : ''; ?>">
                            <i class="fas fa-home"></i>
                            Dashboard
                        </a>
                    </li>

                    <li>
                        <a href="products.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'products.php' ? 'active' : ''; ?>">
                            <i class="fas fa-spa"></i>
                            Products
                        </a>
                    </li>

                    <?php if (is_admin()): ?>
                        <li>
                            <a href="add_product.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'add_product.php' ? 'active' : ''; ?>">
                                <i class="fas fa-plus"></i>
                                Add New
                            </a>
                        </li>
                    <?php endif; ?>

                    <li>
                        <a href="stock_movements.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'stock_movements.php' ? 'active' : ''; ?>">
                            <i class="fas fa-exchange-alt"></i>
                            Manage Stock
                        </a>
                    </li>

                    <?php if (is_admin()): ?>
                        <li>
                            <a href="partners.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'partners.php' ? 'active' : ''; ?>">
                                <i class="fas fa-truck"></i>
                                Partners
                            </a>
                        </li>

                        <li>
                            <a href="users.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'users.php' ? 'active' : ''; ?>">
                                <i class="fas fa-users"></i>
                                Staff
                            </a>
                        </li>
                    <?php endif; ?>
                </ul>

                <!-- User Menu -->
                <div class="navbar-user">
                    <div class="user-info">
                        <div class="user-avatar">
                            <?php echo strtoupper(substr($_SESSION['full_name'] ?? 'U', 0, 1)); ?>
                        </div>
                        <div class="user-details">
                            <span class="user-name"><?php echo clean_output($_SESSION['full_name'] ?? 'User'); ?></span>
                            <span class="user-role"><?php echo $_SESSION['role'] === 'admin' ? 'Manager' : 'Associate'; ?></span>
                        </div>
                    </div>

                    <a href="logout.php" class="logout-btn">
                        <i class="fas fa-sign-out-alt"></i>
                        Logout
                    </a>

                    <button class="mobile-toggle" onclick="toggleMobileMenu()">
                        <i class="fas fa-bars"></i>
                    </button>
                </div>
            </nav>
        <?php endif; ?>

        <!-- Main Content -->
        <main class="main-content">
            <?php display_alert(); ?>