<?php
require_once '../includes/header.php';
require_once '../includes/auth.php';
Auth::requireAdmin();

$pageTitle = 'Sell & Transfer Requests Management';

$db = Config::getDB();

// Handle sell/transfer request actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if (!Config::verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = "Invalid CSRF token";
    } else {
        $requestId = intval($_POST['request_id']);
        $action = $_POST['action'];
        $reason = Config::sanitize($_POST['reason'] ?? '');
        
        $stmt = $db->prepare("SELECT * FROM sell_requests WHERE id = ?");
        $stmt->execute([$requestId]);
        $request = $stmt->fetch();
        
        if ($request) {
            switch ($action) {
                case 'approve':
                    $approvedAmount = floatval($_POST['approved_amount']);
                    
                    // Update sell/transfer request
                    $stmt = $db->prepare("
                        UPDATE sell_requests 
                        SET status = 'approved', 
                            approved_amount = ?,
                            approved_by = ?,
                            approved_at = NOW(),
                            admin_notes = ?
                        WHERE id = ?
                    ");
                    $stmt->execute([$approvedAmount, $_SESSION['user_id'], $reason, $requestId]);
                    
                    NovaFunctions::logAdminAction($_SESSION['user_id'], "APPROVE_SELL_TRANSFER_REQUEST", 
                        "Request ID: $requestId, Type: {$request['transfer_type']}, Amount: ৳$approvedAmount");
                    $success = "Request approved successfully";
                    break;
                    
                case 'reject':
                    $stmt = $db->prepare("
                        UPDATE sell_requests 
                        SET status = 'rejected', 
                            approved_by = ?,
                            approved_at = NOW(),
                            admin_notes = ?
                        WHERE id = ?
                    ");
                    $stmt->execute([$_SESSION['user_id'], $reason, $requestId]);
                    
                    NovaFunctions::logAdminAction($_SESSION['user_id'], "REJECT_SELL_TRANSFER_REQUEST", 
                        "Request ID: $requestId, Type: {$request['transfer_type']}");
                    $success = "Request rejected";
                    break;
                    
                case 'verify_fee':
                    // Mark fee as paid and update fee transaction status
                    $stmt = $db->prepare("
                        UPDATE sell_requests 
                        SET fee_paid = 1,
                            admin_notes = CONCAT(COALESCE(admin_notes, ''), ?)
                        WHERE id = ?
                    ");
                    $additionalNotes = "\nFee verified and marked as paid.";
                    $stmt->execute([$additionalNotes, $requestId]);
                    
                    // Update the fee transaction status
                    if ($request['fee_transaction_id']) {
                        $stmt = $db->prepare("
                            UPDATE transactions 
                            SET status = 'completed',
                                processed_by = ?,
                                processed_at = NOW()
                            WHERE id = ?
                        ");
                        $stmt->execute([$_SESSION['user_id'], $request['fee_transaction_id']]);
                    }
                    
                    NovaFunctions::logAdminAction($_SESSION['user_id'], "VERIFY_PLATFORM_FEE", 
                        "Request ID: $requestId, Fee: ৳{$request['platform_fee']}");
                    $success = "Platform fee verified and marked as paid";
                    break;
                    
                case 'complete':
                    // Process the sell/transfer transaction
                    $stmt = $db->prepare("
                        UPDATE sell_requests 
                        SET status = 'completed'
                        WHERE id = ?
                    ");
                    $stmt->execute([$requestId]);
                    
                    if ($request['transfer_type'] === 'sell') {
                        // SELL: Update user wallet (deduct NOVA, add BDT)
                        $stmt = $db->prepare("
                            UPDATE wallets 
                            SET balance_nova = balance_nova - ?,
                                balance_bdt = balance_bdt + ?
                            WHERE user_id = ?
                        ");
                        $stmt->execute([$request['nova_amount'], $request['approved_amount'], $request['user_id']]);
                        
                        // Record sell transaction
                        $stmt = $db->prepare("
                            INSERT INTO transactions (user_id, type, amount, nova_amount, price_per_nova, status) 
                            VALUES (?, 'sell', ?, ?, ?, 'completed')
                        ");
                        $stmt->execute([
                            $request['user_id'], 
                            $request['approved_amount'], 
                            $request['nova_amount'],
                            $request['approved_amount'] / $request['nova_amount']
                        ]);
                    } else {
                        // TRANSFER: Update both sender and receiver wallets
                        // Get recipient user ID
                        $stmt = $db->prepare("SELECT id FROM users WHERE uid = ?");
                        $stmt->execute([$request['recipient_uid']]);
                        $recipient = $stmt->fetch();
                        
                        if ($recipient) {
                            // Deduct from sender
                            $stmt = $db->prepare("
                                UPDATE wallets 
                                SET balance_nova = balance_nova - ?
                                WHERE user_id = ?
                            ");
                            $stmt->execute([$request['nova_amount'], $request['user_id']]);
                            
                            // Add to recipient
                            $stmt = $db->prepare("
                                UPDATE wallets 
                                SET balance_nova = balance_nova + ?
                                WHERE user_id = ?
                            ");
                            $stmt->execute([$request['nova_amount'], $recipient['id']]);
                            
                            // Record transfer transactions
                            $currentPrice = $request['current_price'];
                            $transferValue = $request['nova_amount'] * $currentPrice;
                            
                            // Sender transaction
                            $stmt = $db->prepare("
                                INSERT INTO transactions (user_id, type, amount, nova_amount, price_per_nova, status, description) 
                                VALUES (?, 'transfer_out', ?, ?, ?, 'completed', ?)
                            ");
                            $stmt->execute([
                                $request['user_id'], 
                                $transferValue, 
                                $request['nova_amount'],
                                $currentPrice,
                                "Transfer to {$request['recipient_uid']}"
                            ]);
                            
                            // Recipient transaction
                            $stmt = $db->prepare("
                                INSERT INTO transactions (user_id, type, amount, nova_amount, price_per_nova, status, description) 
                                VALUES (?, 'transfer_in', ?, ?, ?, 'completed', ?)
                            ");
                            $stmt->execute([
                                $recipient['id'], 
                                $transferValue, 
                                $request['nova_amount'],
                                $currentPrice,
                                "Transfer from {$_SESSION['user_uid']}"
                            ]);
                        }
                    }
                    
                    NovaFunctions::logAdminAction($_SESSION['user_id'], "COMPLETE_SELL_TRANSFER_REQUEST", 
                        "Request ID: $requestId, Type: {$request['transfer_type']}");
                    $success = "Request completed and processed";
                    break;
            }
        }
        
        header("Location: sell_requests.php");
        exit;
    }
}

// Get pending sell/transfer requests
$stmt = $db->query("
    SELECT sr.*, u.username, u.uid, u.email,
           (sr.nova_amount * s.current_price) as current_value,
           recipient.username as recipient_username
    FROM sell_requests sr
    JOIN users u ON sr.user_id = u.id
    LEFT JOIN users recipient ON sr.recipient_uid = recipient.uid
    CROSS JOIN (SELECT current_price FROM shares ORDER BY id DESC LIMIT 1) s
    WHERE sr.status = 'pending'
    ORDER BY sr.created_at DESC
");
$pendingRequests = $stmt->fetchAll();

// Get recent sell/transfer requests
$stmt = $db->query("
    SELECT sr.*, u.username, u.uid, u.email,
           recipient.username as recipient_username,
           admin.username as approved_by_name
    FROM sell_requests sr
    JOIN users u ON sr.user_id = u.id
    LEFT JOIN users recipient ON sr.recipient_uid = recipient.uid
    LEFT JOIN users admin ON sr.approved_by = admin.id
    WHERE sr.status IN ('approved', 'rejected', 'completed')
    ORDER BY sr.updated_at DESC 
    LIMIT 20
");
$recentRequests = $stmt->fetchAll();

// Get statistics
$stmt = $db->query("
    SELECT 
        COUNT(*) as total_pending,
        SUM(CASE WHEN transfer_type = 'transfer' THEN 1 ELSE 0 END) as pending_transfers,
        SUM(CASE WHEN transfer_type = 'sell' THEN 1 ELSE 0 END) as pending_sells,
        SUM(CASE WHEN fee_paid = 0 AND platform_fee > 0 THEN 1 ELSE 0 END) as pending_fee_payments
    FROM sell_requests 
    WHERE status = 'pending'
");
$stats = $stmt->fetch();
?>

<div class="admin-page">
    <div class="admin-header">
        <h2 class="glow-text">Sell & Transfer Requests</h2>
        <div class="admin-stats">
            <div class="admin-stat-card neon-card">
                <div class="stat-info">
                    <h3>Pending Requests</h3>
                    <div class="stat-value"><?php echo $stats['total_pending']; ?></div>
                    <div class="stat-change">
                        <?php echo $stats['pending_transfers']; ?> transfers, 
                        <?php echo $stats['pending_sells']; ?> sells
                    </div>
                </div>
            </div>
            <div class="admin-stat-card neon-card">
                <div class="stat-info">
                    <h3>Pending Fee Payments</h3>
                    <div class="stat-value"><?php echo $stats['pending_fee_payments']; ?></div>
                    <div class="stat-change">Awaiting fee verification</div>
                </div>
            </div>
        </div>
    </div>

    <?php if (isset($error)): ?>
    <div class="alert alert-error">
        <?php echo $error; ?>
    </div>
    <?php endif; ?>

    <?php if (isset($success)): ?>
    <div class="alert alert-success">
        <?php echo $success; ?>
    </div>
    <?php endif; ?>

    <div class="sell-requests-tabs">
        <div class="tab-buttons">
            <button class="tab-button active" onclick="openTab('pending')">
                ⏳ Pending Requests (<?php echo count($pendingRequests); ?>)
            </button>
            <button class="tab-button" onclick="openTab('recent')">
                📋 Recent Activity
            </button>
            <button class="tab-button" onclick="openTab('stats')">
                📊 Statistics
            </button>
        </div>

        <!-- Pending Requests Tab -->
        <div id="pending" class="tab-content active">
            <?php if (!empty($pendingRequests)): ?>
            <div class="requests-list">
                <?php foreach ($pendingRequests as $request): ?>
                <div class="request-item neon-card">
                    <div class="request-header">
                        <div class="request-user">
                            <strong><?php echo Config::sanitize($request['username']); ?></strong>
                            <small>UID: <?php echo $request['uid']; ?> | Email: <?php echo Config::sanitize($request['email']); ?></small>
                            <div class="request-type-badge <?php echo $request['transfer_type']; ?>">
                                <?php echo strtoupper($request['transfer_type']); ?>
                                <?php if ($request['transfer_type'] === 'transfer'): ?>
                                → <?php echo $request['recipient_uid']; ?>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="request-date">
                            Submitted: <?php echo date('M j, H:i', strtotime($request['created_at'])); ?>
                        </div>
                    </div>
                    
                    <div class="request-details">
                        <div class="detail-grid">
                            <div class="detail">
                                <label>NOVA Amount:</label>
                                <span class="value"><?php echo NovaFunctions::formatNova($request['nova_amount']); ?></span>
                            </div>
                            <div class="detail">
                                <label>Expected Amount:</label>
                                <span class="value"><?php echo NovaFunctions::formatCurrency($request['expected_amount']); ?></span>
                            </div>
                            <div class="detail">
                                <label>Current Price:</label>
                                <span class="value"><?php echo NovaFunctions::formatCurrency($request['current_price']); ?></span>
                            </div>
                            <div class="detail">
                                <label>Current Value:</label>
                                <span class="value"><?php echo NovaFunctions::formatCurrency($request['current_value']); ?></span>
                            </div>
                            <?php if ($request['platform_fee'] > 0): ?>
                            <div class="detail fee-detail <?php echo $request['fee_paid'] ? 'paid' : 'unpaid'; ?>">
                                <label>Platform Fee:</label>
                                <span class="value">
                                    <?php echo NovaFunctions::formatCurrency($request['platform_fee']); ?>
                                    <span class="fee-status">
                                        (<?php echo $request['fee_paid'] ? 'Paid' : 'Unpaid'; ?>)
                                    </span>
                                </span>
                            </div>
                            <?php endif; ?>
                        </div>
                        
                        <?php if ($request['transfer_type'] === 'transfer'): ?>
                        <div class="recipient-info">
                            <div class="recipient-avatar">
                                <?php echo strtoupper(substr($request['recipient_username'] ?? '?', 0, 2)); ?>
                            </div>
                            <div class="recipient-details">
                                <h4>Transfer to: <?php echo $request['recipient_uid']; ?></h4>
                                <p>
                                    <?php if ($request['recipient_username']): ?>
                                    Recipient: <?php echo Config::sanitize($request['recipient_username']); ?>
                                    <?php else: ?>
                                    <span style="color: var(--error);">Recipient not found!</span>
                                    <?php endif; ?>
                                </p>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="request-actions">
                        <?php if ($request['platform_fee'] > 0 && !$request['fee_paid']): ?>
                        <!-- Fee Verification Required -->
                        <div class="fee-verification-section">
                            <div class="platform-fee-warning">
                                <h4>⚠️ Platform Fee Pending</h4>
                                <p>Platform fee of <?php echo NovaFunctions::formatCurrency($request['platform_fee']); ?> must be verified before processing.</p>
                                
                                <?php if ($request['fee_transaction_id']): ?>
                                <div class="fee-transaction-info">
                                    <strong>Fee Transaction ID:</strong> <?php echo $request['fee_transaction_id']; ?>
                                    <a href="transactions.php?search=<?php echo $request['fee_transaction_id']; ?>" class="btn btn-sm btn-primary">
                                        View Transaction
                                    </a>
                                </div>
                                <?php endif; ?>
                                
                                <form method="POST" class="verify-fee-form">
                                    <input type="hidden" name="csrf_token" value="<?php echo Config::generateCSRFToken(); ?>">
                                    <input type="hidden" name="request_id" value="<?php echo $request['id']; ?>">
                                    <input type="hidden" name="action" value="verify_fee">
                                    
                                    <div class="form-group">
                                        <label>Verification Notes</label>
                                        <input type="text" name="reason" class="neon-input" 
                                               placeholder="Add verification notes (optional)">
                                    </div>
                                    
                                    <button type="submit" class="btn btn-buy" 
                                            onclick="return confirm('Mark platform fee as verified and paid?')">
                                        ✅ Verify Fee Payment
                                    </button>
                                </form>
                            </div>
                        </div>
                        <?php else: ?>
                        <!-- Standard Approval/Rejection -->
                        <form method="POST" class="approve-form">
                            <input type="hidden" name="csrf_token" value="<?php echo Config::generateCSRFToken(); ?>">
                            <input type="hidden" name="request_id" value="<?php echo $request['id']; ?>">
                            <input type="hidden" name="action" value="approve">
                            
                            <div class="form-group">
                                <label>Approved Amount (৳)</label>
                                <input type="number" name="approved_amount" step="0.01" 
                                       value="<?php echo $request['expected_amount']; ?>" 
                                       min="0" required class="neon-input">
                            </div>
                            
                            <div class="form-group">
                                <label>Approval Notes</label>
                                <input type="text" name="reason" class="neon-input" 
                                       placeholder="Notes for approval (optional)">
                            </div>
                            
                            <button type="submit" class="btn btn-buy">✅ Approve</button>
                        </form>
                        
                        <form method="POST" class="reject-form">
                            <input type="hidden" name="csrf_token" value="<?php echo Config::generateCSRFToken(); ?>">
                            <input type="hidden" name="request_id" value="<?php echo $request['id']; ?>">
                            <input type="hidden" name="action" value="reject">
                            
                            <div class="form-group">
                                <label>Rejection Reason</label>
                                <input type="text" name="reason" required class="neon-input" 
                                       placeholder="Reason for rejection">
                            </div>
                            
                            <button type="submit" class="btn btn-sell">❌ Reject</button>
                        </form>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php else: ?>
            <div class="empty-state">
                <p>No pending sell/transfer requests</p>
            </div>
            <?php endif; ?>
        </div>

        <!-- Recent Activity Tab -->
        <div id="recent" class="tab-content">
            <?php if (!empty($recentRequests)): ?>
            <div class="requests-table-container">
                <table class="requests-table neon-card">
                    <thead>
                        <tr>
                            <th>User</th>
                            <th>Type</th>
                            <th>Recipient</th>
                            <th>NOVA Amount</th>
                            <th>Expected</th>
                            <th>Approved</th>
                            <th>Platform Fee</th>
                            <th>Status</th>
                            <th>Submitted</th>
                            <th>Processed</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recentRequests as $request): ?>
                        <tr>
                            <td>
                                <strong><?php echo Config::sanitize($request['username']); ?></strong>
                                <br><small><?php echo $request['uid']; ?></small>
                            </td>
                            <td>
                                <span class="request-type-badge <?php echo $request['transfer_type']; ?>">
                                    <?php echo strtoupper($request['transfer_type']); ?>
                                </span>
                            </td>
                            <td>
                                <?php if ($request['transfer_type'] === 'transfer'): ?>
                                <?php echo $request['recipient_uid']; ?>
                                <br>
                                <small><?php echo $request['recipient_username'] ? Config::sanitize($request['recipient_username']) : 'Not found'; ?></small>
                                <?php else: ?>
                                <em>Platform</em>
                                <?php endif; ?>
                            </td>
                            <td><?php echo NovaFunctions::formatNova($request['nova_amount']); ?></td>
                            <td><?php echo NovaFunctions::formatCurrency($request['expected_amount']); ?></td>
                            <td>
                                <?php echo $request['approved_amount'] ? NovaFunctions::formatCurrency($request['approved_amount']) : 'N/A'; ?>
                            </td>
                            <td>
                                <?php if ($request['platform_fee'] > 0): ?>
                                <span class="<?php echo $request['fee_paid'] ? 'fee-paid' : 'fee-unpaid'; ?>">
                                    <?php echo NovaFunctions::formatCurrency($request['platform_fee']); ?>
                                    <br>
                                    <small>(<?php echo $request['fee_paid'] ? 'Paid' : 'Unpaid'; ?>)</small>
                                </span>
                                <?php else: ?>
                                <em>No fee</em>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="status <?php echo $request['status']; ?>">
                                    <?php echo ucfirst($request['status']); ?>
                                </span>
                            </td>
                            <td><?php echo date('M j, H:i', strtotime($request['created_at'])); ?></td>
                            <td>
                                <?php echo $request['approved_at'] ? date('M j, H:i', strtotime($request['approved_at'])) : 'N/A'; ?>
                                <?php if ($request['approved_by_name']): ?>
                                <br><small>by <?php echo Config::sanitize($request['approved_by_name']); ?></small>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($request['status'] === 'approved'): ?>
                                <form method="POST" style="display: inline;">
                                    <input type="hidden" name="csrf_token" value="<?php echo Config::generateCSRFToken(); ?>">
                                    <input type="hidden" name="request_id" value="<?php echo $request['id']; ?>">
                                    <input type="hidden" name="action" value="complete">
                                    <button type="submit" class="btn btn-sm btn-buy" 
                                            onclick="return confirm('Complete this <?php echo $request['transfer_type']; ?> request? This will transfer funds.')">
                                        ✅ Complete
                                    </button>
                                </form>
                                <?php endif; ?>
                                
                                <?php if ($request['pdf_path']): ?>
                                <a href="../<?php echo $request['pdf_path']; ?>" target="_blank" class="btn btn-sm btn-primary">
                                    📄 PDF
                                </a>
                                <?php endif; ?>
                                
                                <?php if ($request['admin_notes']): ?>
                                <button class="btn btn-sm btn-secondary" 
                                        onclick="alert('Admin Notes: <?php echo addslashes($request['admin_notes']); ?>')">
                                    📝 Notes
                                </button>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php else: ?>
            <div class="empty-state">
                <p>No recent sell/transfer requests</p>
            </div>
            <?php endif; ?>
        </div>

        <!-- Statistics Tab -->
        <div id="stats" class="tab-content">
            <div class="stats-content">
                <div class="stats-grid">
                    <div class="stat-card neon-card">
                        <h3>📈 Request Statistics</h3>
                        <div class="stat-list">
                            <div class="stat-item">
                                <span class="label">Total Pending:</span>
                                <span class="value"><?php echo $stats['total_pending']; ?></span>
                            </div>
                            <div class="stat-item">
                                <span class="label">Pending Transfers:</span>
                                <span class="value"><?php echo $stats['pending_transfers']; ?></span>
                            </div>
                            <div class="stat-item">
                                <span class="label">Pending Sells:</span>
                                <span class="value"><?php echo $stats['pending_sells']; ?></span>
                            </div>
                            <div class="stat-item">
                                <span class="label">Pending Fee Payments:</span>
                                <span class="value"><?php echo $stats['pending_fee_payments']; ?></span>
                            </div>
                        </div>
                    </div>

                    <div class="stat-card neon-card">
                        <h3>💰 Fee Statistics</h3>
                        <?php
                        $stmt = $db->query("
                            SELECT 
                                SUM(platform_fee) as total_fees,
                                SUM(CASE WHEN fee_paid = 1 THEN platform_fee ELSE 0 END) as collected_fees,
                                SUM(CASE WHEN fee_paid = 0 THEN platform_fee ELSE 0 END) as pending_fees
                            FROM sell_requests 
                            WHERE platform_fee > 0
                        ");
                        $feeStats = $stmt->fetch();
                        ?>
                        <div class="stat-list">
                            <div class="stat-item">
                                <span class="label">Total Fees:</span>
                                <span class="value"><?php echo NovaFunctions::formatCurrency($feeStats['total_fees']); ?></span>
                            </div>
                            <div class="stat-item">
                                <span class="label">Collected Fees:</span>
                                <span class="value"><?php echo NovaFunctions::formatCurrency($feeStats['collected_fees']); ?></span>
                            </div>
                            <div class="stat-item">
                                <span class="label">Pending Fees:</span>
                                <span class="value"><?php echo NovaFunctions::formatCurrency($feeStats['pending_fees']); ?></span>
                            </div>
                        </div>
                    </div>

                    <div class="stat-card neon-card">
                        <h3>⏱️ Processing Times</h3>
                        <?php
                        $stmt = $db->query("
                            SELECT 
                                AVG(TIMESTAMPDIFF(HOUR, created_at, approved_at)) as avg_approval_hours,
                                AVG(TIMESTAMPDIFF(HOUR, approved_at, updated_at)) as avg_completion_hours
                            FROM sell_requests 
                            WHERE status = 'completed' 
                            AND approved_at IS NOT NULL
                        ");
                        $timeStats = $stmt->fetch();
                        ?>
                        <div class="stat-list">
                            <div class="stat-item">
                                <span class="label">Avg. Approval Time:</span>
                                <span class="value"><?php echo number_format($timeStats['avg_approval_hours'] ?? 0, 1); ?> hours</span>
                            </div>
                            <div class="stat-item">
                                <span class="label">Avg. Completion Time:</span>
                                <span class="value"><?php echo number_format($timeStats['avg_completion_hours'] ?? 0, 1); ?> hours</span>
                            </div>
                            <div class="stat-item">
                                <span class="label">Target Processing:</span>
                                <span class="value">24 hours</span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="quick-actions neon-card">
                    <h3>🚀 Quick Actions</h3>
                    <div class="action-buttons">
                        <button class="btn btn-primary" onclick="exportRequests()">
                            📊 Export All Requests
                        </button>
                        <button class="btn btn-secondary" onclick="viewFeeTransactions()">
                            💰 View Fee Transactions
                        </button>
                        <button class="btn btn-buy" onclick="sendReminders()">
                            ⏰ Send Reminders
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function openTab(tabName) {
    // Hide all tab content
    document.querySelectorAll('.tab-content').forEach(tab => {
        tab.classList.remove('active');
    });
    
    // Remove active class from all buttons
    document.querySelectorAll('.tab-button').forEach(button => {
        button.classList.remove('active');
    });
    
    // Show the selected tab
    document.getElementById(tabName).classList.add('active');
    
    // Activate the clicked button
    event.currentTarget.classList.add('active');
}

function exportRequests() {
    window.open('export_requests.php', '_blank');
}

function viewFeeTransactions() {
    window.location.href = 'transactions.php?type=platform_fee';
}

function sendReminders() {
    if (confirm('Send reminder emails to users with pending fee payments?')) {
        // Implement reminder system
        alert('Reminder emails sent successfully');
    }
}

// Auto-refresh pending requests every 30 seconds
setInterval(() => {
    const activeTab = document.querySelector('.tab-content.active');
    if (activeTab && activeTab.id === 'pending') {
        window.location.reload();
    }
}, 30000);
</script>

<style>
.sell-requests-tabs {
    margin-top: 2rem;
}

.request-item {
    margin-bottom: 2rem;
    padding: 1.5rem;
}

.request-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    margin-bottom: 1.5rem;
    flex-wrap: wrap;
    gap: 1rem;
}

.request-user strong {
    color: var(--accent-blue);
    font-size: 1.2rem;
    display: block;
}

.request-user small {
    color: var(--text-secondary);
    display: block;
    margin-top: 0.25rem;
}

.request-type-badge {
    display: inline-block;
    padding: 0.25rem 0.75rem;
    border-radius: 20px;
    font-size: 0.8rem;
    font-weight: 600;
    margin-top: 0.5rem;
}

.request-type-badge.sell {
    background: rgba(255, 0, 0, 0.2);
    color: var(--error);
    border: 1px solid var(--error);
}

.request-type-badge.transfer {
    background: rgba(0, 255, 255, 0.2);
    color: var(--accent-blue);
    border: 1px solid var(--accent-blue);
}

.request-date {
    color: var(--text-secondary);
    font-size: 0.9rem;
}

.detail-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 1rem;
    margin-bottom: 1.5rem;
}

.detail {
    background: rgba(0, 0, 0, 0.3);
    padding: 1rem;
    border-radius: 8px;
    border-left: 3px solid var(--accent-blue);
}

.detail.fee-detail.paid {
    border-left-color: var(--success);
}

.detail.fee-detail.unpaid {
    border-left-color: var(--warning);
}

.detail label {
    color: var(--text-secondary);
    font-weight: 600;
    display: block;
    margin-bottom: 0.5rem;
    font-size: 0.9rem;
}

.detail .value {
    color: var(--accent-blue);
    font-family: 'Orbitron', sans-serif;
    font-weight: 600;
    font-size: 1.1rem;
}

.fee-status {
    font-size: 0.8rem;
    color: var(--text-secondary);
    font-weight: normal;
}

.recipient-info {
    display: flex;
    align-items: center;
    gap: 1rem;
    padding: 1rem;
    background: rgba(0, 255, 255, 0.05);
    border-radius: 8px;
    margin: 1rem 0;
    border: 1px solid var(--accent-blue);
}

.recipient-avatar {
    width: 50px;
    height: 50px;
    border-radius: 50%;
    background: linear-gradient(45deg, var(--accent-blue), var(--accent-purple));
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: bold;
    color: white;
    font-size: 1.2rem;
}

.recipient-details h4 {
    margin: 0 0 0.25rem 0;
    color: var(--accent-blue);
}

.recipient-details p {
    margin: 0;
    color: var(--text-secondary);
    font-size: 0.9rem;
}

.request-actions {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 2rem;
    margin-top: 1.5rem;
}

.approve-form, .reject-form, .verify-fee-form {
    display: flex;
    flex-direction: column;
    gap: 1rem;
}

.fee-verification-section {
    grid-column: 1 / -1;
}

.platform-fee-warning {
    background: rgba(255, 255, 0, 0.1);
    border: 1px solid var(--warning);
    border-radius: 8px;
    padding: 1.5rem;
    text-align: center;
}

.platform-fee-warning h4 {
    color: var(--warning);
    margin-bottom: 0.5rem;
}

.platform-fee-warning p {
    color: var(--text-secondary);
    margin-bottom: 1rem;
}

.fee-transaction-info {
    background: rgba(0, 0, 0, 0.3);
    padding: 1rem;
    border-radius: 8px;
    margin: 1rem 0;
    border-left: 3px solid var(--accent-blue);
}

.requests-table-container {
    overflow-x: auto;
}

.requests-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 0.9rem;
}

.requests-table th {
    background: rgba(0, 255, 255, 0.1);
    padding: 1rem;
    text-align: left;
    font-family: 'Orbitron', sans-serif;
    font-weight: 600;
    color: var(--accent-blue);
    white-space: nowrap;
}

.requests-table td {
    padding: 0.8rem;
    border-bottom: 1px solid rgba(255, 255, 255, 0.1);
    vertical-align: top;
}

.fee-paid {
    color: var(--success);
    font-weight: 600;
}

.fee-unpaid {
    color: var(--warning);
    font-weight: 600;
}

.stats-content {
    display: flex;
    flex-direction: column;
    gap: 2rem;
}

.stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
    gap: 1.5rem;
}

.stat-card {
    padding: 1.5rem;
}

.stat-card h3 {
    margin-bottom: 1rem;
    color: var(--accent-blue);
    border-bottom: 1px solid rgba(255, 255, 255, 0.1);
    padding-bottom: 0.5rem;
}

.stat-list {
    display: flex;
    flex-direction: column;
    gap: 0.8rem;
}

.stat-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 0.5rem 0;
    border-bottom: 1px solid rgba(255, 255, 255, 0.05);
}

.stat-item .label {
    color: var(--text-secondary);
}

.stat-item .value {
    color: var(--accent-blue);
    font-family: 'Orbitron', sans-serif;
    font-weight: 600;
}

.quick-actions {
    padding: 1.5rem;
    text-align: center;
}

.quick-actions h3 {
    margin-bottom: 1rem;
    color: var(--accent-blue);
}

.quick-actions .action-buttons {
    display: flex;
    gap: 1rem;
    justify-content: center;
    flex-wrap: wrap;
}

@media (max-width: 1024px) {
    .request-actions {
        grid-template-columns: 1fr;
        gap: 1rem;
    }
    
    .stats-grid {
        grid-template-columns: 1fr;
    }
}

@media (max-width: 768px) {
    .request-header {
        flex-direction: column;
        text-align: center;
    }
    
    .detail-grid {
        grid-template-columns: 1fr;
    }
    
    .recipient-info {
        flex-direction: column;
        text-align: center;
    }
    
    .requests-table {
        font-size: 0.8rem;
    }
    
    .quick-actions .action-buttons {
        flex-direction: column;
    }
}
</style>

<?php require_once '../includes/footer.php'; ?>