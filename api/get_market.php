<?php
header('Content-Type: application/json');
require_once '../includes/config.php';
require_once '../includes/functions.php';

try {
    $marketData = NovaFunctions::getCurrentPrice();
    
    // Get user data if logged in
    $userData = null;
    if (isset($_SESSION['user_id'])) {
        $userData = NovaFunctions::getUserPortfolio($_SESSION['user_id']);
    }
    
    echo json_encode([
        'success' => true,
        'market' => $marketData,
        'user' => $userData ? [
            'balance_nova' => $userData['wallet']['balance_nova'],
            'balance_bdt' => $userData['wallet']['balance_bdt']
        ] : null,
        'timestamp' => date('Y-m-d H:i:s')
    ]);
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Error fetching market data'
    ]);
}
?>