<?php
header('Content-Type: application/json');
require_once '../includes/config.php';
require_once '../includes/auth.php';

if (!Auth::isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit;
}

$novaAmount = floatval($_POST['nova_amount'] ?? 0);

if ($novaAmount <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid NOVA amount']);
    exit;
}

try {
    $db = Config::getDB();
    
    // Get user's portfolio
    $portfolio = NovaFunctions::getUserPortfolio($_SESSION['user_id']);
    
    // Calculate average cost per NOVA
    $totalNova = $portfolio['wallet']['balance_nova'];
    $totalInvestment = $portfolio['wallet']['total_investment'];
    
    if ($totalNova <= 0) {
        $averageCostPerNova = 0;
    } else {
        $averageCostPerNova = $totalInvestment / $totalNova;
    }
    
    // Calculate values
    $currentPrice = $portfolio['current_price'];
    $investmentValue = $novaAmount * $averageCostPerNova;
    $currentValue = $novaAmount * $currentPrice;
    $profit = $currentValue - $investmentValue;
    
    // Platform fee (10% of profit, only if profit > 0)
    $platformFee = $profit > 0 ? $profit * 0.1 : 0;
    
    echo json_encode([
        'success' => true,
        'investment_value' => $investmentValue,
        'current_value' => $currentValue,
        'profit' => $profit,
        'platform_fee' => $platformFee,
        'average_cost_per_nova' => $averageCostPerNova,
        'current_price' => $currentPrice
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Error calculating fee: ' . $e->getMessage()
    ]);
}
?>