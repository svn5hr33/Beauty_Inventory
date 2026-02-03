<?php
/**
 * Utility Functions
 * Contains helper functions for security, validation, and common operations
 */

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Security Functions
 */

// Prevent XSS attacks by escaping output
function clean_output($data) {
    return htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
}

// Sanitize input data
function clean_input($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
    return $data;
}

// Generate CSRF token
function generate_csrf_token() {
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

// Verify CSRF token
function verify_csrf_token($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Authentication Functions
 */

// Check if user is logged in
function is_logged_in() {
    return isset($_SESSION['user_id']) && isset($_SESSION['username']);
}

// Check if user is admin
function is_admin() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

// Require login
function require_login() {
    if (!is_logged_in()) {
        $_SESSION['error'] = "Please login to access this page.";
        header("Location: login.php");
        exit();
    }
}

// Require admin role
function require_admin() {
    require_login();
    if (!is_admin()) {
        $_SESSION['error'] = "Access denied. Admin privileges required.";
        header("Location: index.php");
        exit();
    }
}

/**
 * Database Helper Functions
 */

// Simple logging function
function log_activity($conn, $user_id, $action, $table_name = null, $record_id = null, $details = null) {
    $client_ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    
    $stmt = $conn->prepare("INSERT INTO system_audit_log (staff_id, action_type, affected_table, affected_record, action_details, client_ip) VALUES (?, ?, ?, ?, ?, ?)");
    $result = $stmt->execute([$user_id, $action, $table_name, $record_id, $details, $client_ip]);
    
    return $result;
}


/**
 * Count total number of active products
 * Returns how many products are currently active in the system
 */
function get_total_products($conn) {
    // Prepare SQL query to count cosmetic items
    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM cosmetic_items");
    
    // Execute the query
    $stmt->execute();
    
    // Get the result
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Return the count
    return $row['count'];
}

/**
 * Count total number of active suppliers
 * Returns how many suppliers are currently active
 */
function get_total_suppliers($conn) {
    // Prepare SQL query to count brand partners
    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM brand_partners");
    
    // Execute the query
    $stmt->execute();
    
    // Get the result
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Return the count
    return $row['count'];
}

/**
 * Calculate total inventory value
 * Multiplies stock quantity by unit price for all products and sums them up
 * Returns the total value of all inventory in NPR
 */
function get_inventory_value($conn) {
    // Prepare SQL query to calculate total inventory value
    // Formula: SUM(on_hand_qty * cost_price)
    $stmt = $conn->prepare("SELECT SUM(on_hand_qty * cost_price) as total FROM cosmetic_items WHERE availability != 'discontinued'");
    
    // Execute the query
    $stmt->execute();
    
    // Get the result
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Return the total (or 0 if no items)
    return $row['total'] ?? 0;
}


/**
 * Display Functions
 */

// Display alert messages
function display_alert() {
    if (isset($_SESSION['success'])) {
        echo '<div class="alert alert-success alert-dismissible fade-in">
                <i class="fas fa-check-circle"></i> ' . clean_output($_SESSION['success']) . '
                <button type="button" class="close-btn" onclick="this.parentElement.remove()">×</button>
              </div>';
        unset($_SESSION['success']);
    }
    
    if (isset($_SESSION['error'])) {
        echo '<div class="alert alert-error alert-dismissible fade-in">
                <i class="fas fa-exclamation-circle"></i> ' . clean_output($_SESSION['error']) . '
                <button type="button" class="close-btn" onclick="this.parentElement.remove()">×</button>
              </div>';
        unset($_SESSION['error']);
    }
    
    if (isset($_SESSION['warning'])) {
        echo '<div class="alert alert-warning alert-dismissible fade-in">
                <i class="fas fa-exclamation-triangle"></i> ' . clean_output($_SESSION['warning']) . '
                <button type="button" class="close-btn" onclick="this.parentElement.remove()">×</button>
              </div>';
        unset($_SESSION['warning']);
    }
}
?>
