<?php
session_start();
require_once '../config/db.php';
require_once '../includes/functions.php';

// Set JSON header
header('Content-Type: application/json');

// Check if user is logged in and is admin
if (!is_logged_in() || !is_admin()) {
    echo json_encode(['error' => 'Unauthorized']);
    exit();
}

// Get username to check
$username = isset($_GET['username']) ? clean_input($_GET['username']) : '';

if (empty($username)) {
    echo json_encode(['available' => false, 'message' => 'Username is required']);
    exit();
}

// Check if username exists
$stmt = $conn->prepare("SELECT staff_id FROM staff_accounts WHERE username = ?");
$stmt->execute([$username]);

$available = !$stmt->fetch();

echo json_encode([
    'available' => $available,
    'message' => $available ? 'Username is available' : 'Username is already taken'
]);
