<?php
session_start();
require_once '../config/db.php';
require_once '../includes/functions.php';

// Redirect if already logged in
if (is_logged_in()) {
    header("Location: index.php");
    exit();
}

// Handle login form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf_token = $_POST['_token'] ?? '';
    if (!verify_csrf_token($csrf_token)) {
        $_SESSION['error'] = "CSRF token validation failed";
        header("Location: login.php");
        exit();
    }
    
    $username = clean_input($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    
    if (empty($username) || empty($password)) {
        $_SESSION['error'] = "Please enter both username and password";
    } else {
        // Query the new staff_accounts table
        $stmt = $conn->prepare("SELECT staff_id, username, password_hash, display_name, access_level FROM staff_accounts WHERE username = ? OR email = ?");
        $stmt->execute([$username, $username]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($user) {
            if (password_verify($password, $user['password_hash'])) {
                // Login successful - map to session variables
                $_SESSION['user_id'] = $user['staff_id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['full_name'] = $user['display_name'];
                $_SESSION['role'] = ($user['access_level'] === 'manager') ? 'admin' : 'staff';
                
                // Update last activity
                $update_stmt = $conn->prepare("UPDATE staff_accounts SET last_activity = NOW() WHERE staff_id = ?");
                $update_stmt->execute([$user['staff_id']]);
                
                // Log activity
                log_activity($conn, $user['staff_id'], 'Staff Login', 'staff_accounts', $user['staff_id'], 'Successful login');
                
                $_SESSION['success'] = "Welcome back, " . $user['display_name'] . "! ✨";
                header("Location: index.php");
                exit();
            } else {
                $_SESSION['error'] = "Invalid username or password";
            }
        } else {
            $_SESSION['error'] = "Invalid username or password";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Glamour Beauty</title>
    
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:ital,opsz,wght@0,9..40,100..1000;1,9..40,100..1000&display=swap" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Custom CSS -->
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <div class="login-page">
        <div class="login-container">
            <div class="login-card">
                <div class="login-header">
                    <div class="login-logo">💄</div>
                    <h1 class="login-title">Glamour Beauty</h1>
                    <p class="login-subtitle">Cosmetics Management System</p>
                </div>
                
                <!-- Display alerts -->
                <?php if (isset($_SESSION['error'])): ?>
                    <div class="alert alert-error">
                        <i class="fas fa-exclamation-circle"></i>
                        <div class="alert-content"><?php echo $_SESSION['error']; unset($_SESSION['error']); ?></div>
                    </div>
                <?php endif; ?>
                
                <?php if (isset($_SESSION['success'])): ?>
                    <div class="alert alert-success">
                        <i class="fas fa-check-circle"></i>
                        <div class="alert-content"><?php echo $_SESSION['success']; unset($_SESSION['success']); ?></div>
                    </div>
                <?php endif; ?>
                
                <form method="POST" action="" class="login-form">
                    <input type="hidden" name="_token" value="<?php echo generate_csrf_token(); ?>">
                    
                    <div class="form-group">
                        <label class="form-label" for="username">Username or Email</label>
                        <input 
                            type="text" 
                            id="username" 
                            name="username" 
                            class="form-control" 
                            placeholder="Enter your username"
                            required
                            autofocus
                        >
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label" for="password">Password</label>
                        <input 
                            type="password" 
                            id="password" 
                            name="password" 
                            class="form-control" 
                            placeholder="Enter your password"
                            required
                        >
                    </div>
                    
                    <button type="submit" class="btn btn-primary btn-lg" style="width: 100%;">
                        <i class="fas fa-sign-in-alt"></i>
                        Sign In
                    </button>
                </form>
                
                <div style="margin-top: 24px; padding: 16px; background: var(--rose-50); border-radius: var(--radius-md); border: 1px solid var(--rose-200);">
                    <p style="font-size: 12px; font-weight: 600; color: var(--rose-600); text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 8px;">
                        <i class="fas fa-key"></i> Demo Credentials
                    </p>
                    <p style="font-size: 13px; color: var(--gray-700); margin-bottom: 4px;">
                        <strong>Manager:</strong> admin / admin1234
                    </p>
                    <p style="font-size: 13px; color: var(--gray-700); margin: 0;">
                        <strong>Associate:</strong> staff1 / staff123
                    </p>
                </div>
            </div>
            
            <p style="text-align: center; margin-top: 20px; color: var(--gray-500); font-size: 13px;">
                © <?php echo date('Y'); ?> Glamour Beauty. Made with 💕
            </p>
        </div>
    </div>
    
    <script src="../assets/js/main.js"></script>
</body>
</html>
