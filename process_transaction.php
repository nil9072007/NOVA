<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';

header('Content-Type: application/json');

if (!Auth::isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

// Verify CSRF token
if (!Config::verifyCSRFToken($_POST['csrf_token'] ?? '')) {
    echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
    exit;
}

$action = $_POST['action'] ?? '';
$db = Config::getDB();

try {
    $db->beginTransaction();
    
    switch ($action) {
        case 'deposit':
            $result = processDeposit($db, $_POST);
            break;
            
        case 'withdraw':
            $result = processWithdraw($db, $_POST);
            break;
            
        case 'buy':
            $result = processBuy($db, $_POST);
            break;
            
        case 'sell':
            $result = processSell($db, $_POST);
            break;
            
        default:
            $result = ['success' => false, 'message' => 'Invalid action'];
    }
    
    if ($result['success']) {
        $db->commit();
    } else {
        $db->rollBack();
    }
    
    echo json_encode($result);
    
} catch (Exception $e) {
    $db->rollBack();
    echo json_encode(['success' => false, 'message' => 'Transaction failed: ' . $e->getMessage()]);
}

function processDeposit($db, $data) {
    $amount = floatval($data['amount']);
    $paymentMethod = Config::sanitize($data['payment_method']);
    $txnCode = Config::sanitize($data['txn_code']);
    
    if ($amount < 100) {
        return ['success' => false, 'message' => 'Minimum deposit amount is ৳ 100'];
    }
    
    // Create transaction record
    $stmt = $db->prepare("
        INSERT INTO transactions (user_id, type, amount, txn_code, status) 
        VALUES (?, 'deposit', ?, ?, 'pending')
    ");
    $stmt->execute([$_SESSION['user_id'], $amount, $txnCode . ' (' . $paymentMethod . ')']);
    
    return ['success' => true, 'message' => 'Deposit request submitted. Waiting for admin approval.'];
}

function processWithdraw($db, $data) {
    $amount = floatval($data['amount']);
    $paymentMethod = Config::sanitize($data['payment_method']);
    $accountNumber = Config::sanitize($data['account_number']);
    
    // Check balance
    $stmt = $db->prepare("SELECT balance_bdt FROM wallets WHERE user_id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $wallet = $stmt->fetch();
    
    if ($wallet['balance_bdt'] < $amount) {
        return ['success' => false, 'message' => 'Insufficient balance'];
    }
    
    if ($amount < 100) {
        return ['success' => false, 'message' => 'Minimum withdrawal amount is ৳ 100'];
    }
    
    // Create transaction record
    $stmt = $db->prepare("
        INSERT INTO transactions (user_id, type, amount, txn_code, status) 
        VALUES (?, 'withdraw', ?, ?, 'pending')
    ");
    $stmt->execute([$_SESSION['user_id'], $amount, $accountNumber . ' (' . $paymentMethod . ')']);
    
    return ['success' => true, 'message' => 'Withdrawal request submitted. Waiting for admin approval.'];
}

function processBuy($db, $data) {
    $amount = floatval($data['amount']);
    
    // Get current price and user wallet
    $market = NovaFunctions::getCurrentPrice();
    $currentPrice = $market['current_price'];
    
    $stmt = $db->prepare("SELECT balance_bdt FROM wallets WHERE user_id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $wallet = $stmt->fetch();
    
    if ($wallet['balance_bdt'] < $amount) {
        return ['success' => false, 'message' => 'Insufficient BDT balance'];
    }
    
    if ($amount < 100) {
        return ['success' => false, 'message' => 'Minimum purchase amount is ৳ 100'];
    }
    
    // Calculate NOVA amount
    $novaAmount = $amount / $currentPrice;
    
    // Update market cap and price
    $newPrice = NovaFunctions::updateMarketCap($amount);
    
    // Update user wallet
    $stmt = $db->prepare("
        UPDATE wallets 
        SET balance_bdt = balance_bdt - ?, 
            balance_nova = balance_nova + ?,
            total_investment = total_investment + ?
        WHERE user_id = ?
    ");
    $stmt->execute([$amount, $novaAmount, $amount, $_SESSION['user_id']]);
    
    // Record transaction
    $stmt = $db->prepare("
        INSERT INTO transactions (user_id, type, amount, nova_amount, price_per_nova, status) 
        VALUES (?, 'buy', ?, ?, ?, 'completed')
    ");
    $stmt->execute([$_SESSION['user_id'], $amount, $novaAmount, $currentPrice]);
    
    // Update investments
    updateInvestmentRecord($db, $_SESSION['user_id']);
    
    return [
        'success' => true, 
        'message' => sprintf('Successfully bought %s NOVA for ৳ %s', number_format($novaAmount, 6), number_format($amount, 2)),
        'nova_amount' => $novaAmount,
        'new_balance' => $wallet['balance_bdt'] - $amount
    ];
}

function processSell($db, $data) {
    $novaAmount = floatval($data['nova_amount']);
    
    // Get current price and user wallet
    $market = NovaFunctions::getCurrentPrice();
    $currentPrice = $market['current_price'];
    
    $stmt = $db->prepare("SELECT balance_nova, balance_bdt FROM wallets WHERE user_id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $wallet = $stmt->fetch();
    
    if ($wallet['balance_nova'] < $novaAmount) {
        return ['success' => false, 'message' => 'Insufficient NOVA balance'];
    }
    
    if ($novaAmount <= 0) {
        return ['success' => false, 'message' => 'Invalid NOVA amount'];
    }
    
    // Calculate BDT amount (selling doesn't affect market cap)
    $bdtAmount = $novaAmount * $currentPrice;
    
    // Update user wallet
    $stmt = $db->prepare("
        UPDATE wallets 
        SET balance_bdt = balance_bdt + ?, 
            balance_nova = balance_nova - ?
        WHERE user_id = ?
    ");
    $stmt->execute([$bdtAmount, $novaAmount, $_SESSION['user_id']]);
    
    // Record transaction
    $stmt = $db->prepare("
        INSERT INTO transactions (user_id, type, amount, nova_amount, price_per_nova, status) 
        VALUES (?, 'sell', ?, ?, ?, 'completed')
    ");
    $stmt->execute([$_SESSION['user_id'], $bdtAmount, $novaAmount, $currentPrice]);
    
    // Update investments
    updateInvestmentRecord($db, $_SESSION['user_id']);
    
    return [
        'success' => true, 
        'message' => sprintf('Successfully sold %s NOVA for ৳ %s', number_format($novaAmount, 6), number_format($bdtAmount, 2)),
        'bdt_amount' => $bdtAmount,
        'new_balance' => $wallet['balance_bdt'] + $bdtAmount
    ];
}

function updateInvestmentRecord($db, $userId) {
    $stmt = $db->prepare("
        SELECT w.total_investment, w.balance_nova, s.current_price
        FROM wallets w
        CROSS JOIN (SELECT current_price FROM shares ORDER BY id DESC LIMIT 1) s
        WHERE w.user_id = ?
    ");
    $stmt->execute([$userId]);
    $data = $stmt->fetch();
    
    $currentValue = $data['balance_nova'] * $data['current_price'];
    $percentage = ($data['balance_nova'] / 100) * 100; // Total supply is 100 NOVA
    
    // Update or insert investment record
    $stmt = $db->prepare("
        INSERT INTO investments (user_id, amount_invested, current_value, percentage) 
        VALUES (?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE 
        amount_invested = VALUES(amount_invested),
        current_value = VALUES(current_value),
        percentage = VALUES(percentage)
    ");
    $stmt->execute([$userId, $data['total_investment'], $currentValue, $percentage]);
}
?>