<?php
header('Content-Type: application/json');
require_once '../includes/config.php';
require_once '../includes/auth.php';

if (!Auth::isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit;
}

$recipientUid = Config::sanitize($_GET['uid'] ?? '');

if (empty($recipientUid)) {
    echo json_encode(['success' => false, 'message' => 'Recipient UID required']);
    exit;
}

try {
    $db = Config::getDB();
    
    // Check if recipient exists and is active
    $stmt = $db->prepare("
        SELECT id, uid, username, email, is_active 
        FROM users 
        WHERE uid = ? AND role = 'user' AND is_active = 1
    ");
    $stmt->execute([$recipientUid]);
    $user = $stmt->fetch();
    
    if ($user) {
        // Check if recipient is not the current user
        if ($user['uid'] === $_SESSION['user_uid']) {
            echo json_encode(['success' => false, 'message' => 'Cannot transfer to yourself']);
        } else {
            echo json_encode([
                'success' => true,
                'user' => [
                    'uid' => $user['uid'],
                    'username' => $user['username'],
                    'email' => $user['email']
                ]
            ]);
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'Recipient not found or inactive']);
    }
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Error validating recipient: ' . $e->getMessage()
    ]);
}
?>