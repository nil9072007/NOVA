<?php
header('Content-Type: application/json');
require_once '../includes/config.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';

if (!Auth::isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit;
}

try {
    $portfolio = NovaFunctions::getUserPortfolio($_SESSION['user_id']);
    
    echo json_encode([
        'success' => true,
        'portfolio' => $portfolio,
        'timestamp' => date('Y-m-d H:i:s')
    ]);
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Error fetching user data'
    ]);
}
?>