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
    
    if ($action === 'pay_platform_fee') {
        $result = processTransferRequest($db, $_POST);
    } else {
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

function processTransferRequest($db, $data) {
    $novaAmount = floatval($data['nova_amount']);
    $recipientUid = Config::sanitize($data['recipient_uid'] ?? '');
    $transferType = $data['transfer_type']; // 'sell' or 'transfer'
    $platformFee = floatval($data['platform_fee']);
    $paymentMethod = Config::sanitize($data['payment_method']);
    $txnCode = Config::sanitize($data['txn_code']);
    
    // Validate inputs
    if ($novaAmount < 0.1) {
        return ['success' => false, 'message' => 'Minimum transfer amount is 0.1 NOVA'];
    }
    
    if ($transferType === 'transfer' && empty($recipientUid)) {
        return ['success' => false, 'message' => 'Recipient UID required for transfers'];
    }
    
    // Check user balance
    $userId = $_SESSION['user_id'];
    $stmt = $db->prepare("SELECT balance_nova FROM wallets WHERE user_id = ?");
    $stmt->execute([$userId]);
    $wallet = $stmt->fetch();
    
    if ($wallet['balance_nova'] < $novaAmount) {
        return ['success' => false, 'message' => 'Insufficient NOVA balance'];
    }
    
    // For transfers, validate recipient
    if ($transferType === 'transfer') {
        $stmt = $db->prepare("SELECT id FROM users WHERE uid = ? AND is_active = 1");
        $stmt->execute([$recipientUid]);
        $recipient = $stmt->fetch();
        
        if (!$recipient) {
            return ['success' => false, 'message' => 'Recipient not found or inactive'];
        }
        
        if ($recipient['id'] === $userId) {
            return ['success' => false, 'message' => 'Cannot transfer to yourself'];
        }
        
        $recipientId = $recipient['id'];
    } else {
        $recipientId = null;
    }
    
    // Get current price
    $market = NovaFunctions::getCurrentPrice();
    $currentPrice = $market['current_price'];
    
    // Create fee deposit transaction
    $feeTransactionId = null;
    if ($platformFee > 0) {
        $stmt = $db->prepare("
            INSERT INTO transactions (user_id, type, amount, txn_code, payment_method, status, description) 
            VALUES (?, 'platform_fee', ?, ?, ?, 'pending', ?)
        ");
        $description = "Platform fee for " . $transferType . " of " . $novaAmount . " NOVA";
        $stmt->execute([$userId, $platformFee, $txnCode, $paymentMethod, $description]);
        $feeTransactionId = $db->lastInsertId();
    }
    
    // Create sell/transfer request
    $expectedAmount = $novaAmount * $currentPrice;
    
    $stmt = $db->prepare("
        INSERT INTO sell_requests (user_id, recipient_uid, transfer_type, nova_amount, expected_amount, 
                                 current_price, platform_fee, fee_paid, fee_transaction_id, status) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending')
    ");
    
    $feePaid = $platformFee > 0 ? 0 : 1; // If no fee, mark as paid
    
    $stmt->execute([
        $userId,
        $recipientUid ?: null,
        $transferType,
        $novaAmount,
        $expectedAmount,
        $currentPrice,
        $platformFee,
        $feePaid,
        $feeTransactionId
    ]);
    
    $requestId = $db->lastInsertId();
    
    // Log the request
    NovaFunctions::logAdminAction($userId, "CREATE_TRANSFER_REQUEST", 
        "Request ID: $requestId, Type: $transferType, NOVA: $novaAmount, Fee: ৳$platformFee");
    
    return [
        'success' => true, 
        'message' => 'Transfer request submitted successfully. Your request will be processed within 24 hours after fee verification.',
        'request_id' => $requestId,
        'nova_amount' => $novaAmount,
        'platform_fee' => $platformFee,
        'transfer_type' => $transferType
    ];
}
?>