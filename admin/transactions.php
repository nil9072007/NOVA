<?php
require_once '../includes/header.php';
require_once '../includes/auth.php';
Auth::requireAdmin();

$pageTitle = 'Transaction Management';

$db = Config::getDB();

// Handle transaction actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if (!Config::verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = "Invalid CSRF token";
    } else {
        $transactionId = intval($_POST['transaction_id']);
        $action = $_POST['action'];
        $reason = Config::sanitize($_POST['reason'] ?? '');
        
        $stmt = $db->prepare("SELECT * FROM transactions WHERE id = ?");
        $stmt->execute([$transactionId]);
        $transaction = $stmt->fetch();
        
        if ($transaction) {
            switch ($action) {
                case 'approve':
                    if ($transaction['type'] === 'deposit') {
                        // Update user wallet
                        $stmt = $db->prepare("
                            UPDATE wallets 
                            SET balance_bdt = balance_bdt + ?, 
                                total_deposited = total_deposited + ? 
                            WHERE user_id = ?
                        ");
                        $stmt->execute([$transaction['amount'], $transaction['amount'], $transaction['user_id']]);
                    }
                    
                    // Update transaction status
                    $stmt = $db->prepare("
                        UPDATE transactions 
                        SET status = 'completed', 
                            processed_by = ?, 
                            processed_at = NOW(),
                            admin_notes = ?
                        WHERE id = ?
                    ");
                    $stmt->execute([$_SESSION['user_id'], $reason, $transactionId]);
                    
                    NovaFunctions::logAdminAction($_SESSION['user_id'], "APPROVE_TRANSACTION", "Transaction ID: $transactionId");
                    break;
                    
                case 'reject':
                    $stmt = $db->prepare("
                        UPDATE transactions 
                        SET status = 'rejected', 
                            processed_by = ?, 
                            processed_at = NOW(),
                            admin_notes = ?
                        WHERE id = ?
                    ");
                    $stmt->execute([$_SESSION['user_id'], $reason, $transactionId]);
                    
                    NovaFunctions::logAdminAction($_SESSION['user_id'], "REJECT_TRANSACTION", "Transaction ID: $transactionId");
                    break;
            }
        }
        
        header("Location: transactions.php");
        exit;
    }
}

// Get pending transactions
$stmt = $db->query("
    SELECT t.*, u.username, u.uid 
    FROM transactions t 
    JOIN users u ON t.user_id = u.id 
    WHERE t.status = 'pending'
    ORDER BY t.created_at DESC
");
$pendingTransactions = $stmt->fetchAll();

// Get recent completed transactions
$stmt = $db->query("
    SELECT t.*, u.username, u.uid 
    FROM transactions t 
    JOIN users u ON t.user_id = u.id 
    WHERE t.status IN ('completed', 'rejected')
    ORDER BY t.processed_at DESC 
    LIMIT 50
");
$recentTransactions = $stmt->fetchAll();
?>

<div class="admin-page">
    <div class="admin-header">
        <h2 class="glow-text">Transaction Management</h2>
        <div class="admin-stats">
            <div class="admin-stat-card neon-card">
                <div class="stat-info">
                    <h3>Pending Transactions</h3>
                    <div class="stat-value"><?php echo count($pendingTransactions); ?></div>
                </div>
            </div>
        </div>
    </div>

    <?php if (isset($error)): ?>
    <div class="alert alert-error">
        <?php echo $error; ?>
    </div>
    <?php endif; ?>

    <div class="transactions-tabs">
        <div class="tab-buttons">
            <button class="tab-button active" onclick="openTab('pending')">Pending Transactions</button>
            <button class="tab-button" onclick="openTab('recent')">Recent Activity</button>
        </div>

        <div id="pending" class="tab-content active">
            <?php if (!empty($pendingTransactions)): ?>
            <div class="transactions-list">
                <?php foreach ($pendingTransactions as $transaction): ?>
                <div class="transaction-item neon-card">
                    <div class="transaction-header">
                        <div class="transaction-user">
                            <strong><?php echo Config::sanitize($transaction['username']); ?></strong>
                            <small>UID: <?php echo $transaction['uid']; ?></small>
                        </div>
                        <div class="transaction-type <?php echo $transaction['type']; ?>">
                            <?php echo strtoupper($transaction['type']); ?>
                        </div>
                    </div>
                    
                    <div class="transaction-details">
                        <div class="detail">
                            <label>Amount:</label>
                            <span><?php echo NovaFunctions::formatCurrency($transaction['amount']); ?></span>
                        </div>
                        <?php if ($transaction['type'] === 'buy' || $transaction['type'] === 'sell'): ?>
                        <div class="detail">
                            <label>NOVA Amount:</label>
                            <span><?php echo NovaFunctions::formatNova($transaction['nova_amount']); ?></span>
                        </div>
                        <div class="detail">
                            <label>Price/NOVA:</label>
                            <span><?php echo NovaFunctions::formatCurrency($transaction['price_per_nova']); ?></span>
                        </div>
                        <?php endif; ?>
                        <div class="detail">
                            <label>Transaction Code:</label>
                            <span><?php echo $transaction['txn_code'] ?: 'N/A'; ?></span>
                        </div>
                        <div class="detail">
                            <label>Submitted:</label>
                            <span><?php echo date('M j, H:i', strtotime($transaction['created_at'])); ?></span>
                        </div>
                    </div>
                    
                    <div class="transaction-actions">
                        <form method="POST" class="approve-form">
                            <input type="hidden" name="csrf_token" value="<?php echo Config::generateCSRFToken(); ?>">
                            <input type="hidden" name="transaction_id" value="<?php echo $transaction['id']; ?>">
                            <input type="hidden" name="action" value="approve">
                            <input type="text" name="reason" placeholder="Approval notes (optional)" class="neon-input">
                            <button type="submit" class="btn btn-buy">✅ Approve</button>
                        </form>
                        <form method="POST" class="reject-form">
                            <input type="hidden" name="csrf_token" value="<?php echo Config::generateCSRFToken(); ?>">
                            <input type="hidden" name="transaction_id" value="<?php echo $transaction['id']; ?>">
                            <input type="hidden" name="action" value="reject">
                            <input type="text" name="reason" placeholder="Rejection reason" class="neon-input" required>
                            <button type="submit" class="btn btn-sell">❌ Reject</button>
                        </form>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php else: ?>
            <div class="empty-state">
                <p>No pending transactions</p>
            </div>
            <?php endif; ?>
        </div>

        <div id="recent" class="tab-content">
            <?php if (!empty($recentTransactions)): ?>
            <div class="transactions-table-container">
                <table class="transactions-table neon-card">
                    <thead>
                        <tr>
                            <th>User</th>
                            <th>Type</th>
                            <th>Amount</th>
                            <th>Status</th>
                            <th>Processed By</th>
                            <th>Date</th>
                            <th>Notes</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recentTransactions as $transaction): ?>
                        <tr>
                            <td><?php echo Config::sanitize($transaction['username']); ?></td>
                            <td>
                                <span class="txn-type <?php echo $transaction['type']; ?>">
                                    <?php echo strtoupper($transaction['type']); ?>
                                </span>
                            </td>
                            <td><?php echo NovaFunctions::formatCurrency($transaction['amount']); ?></td>
                            <td>
                                <span class="status <?php echo $transaction['status']; ?>">
                                    <?php echo ucfirst($transaction['status']); ?>
                                </span>
                            </td>
                            <td>
                                <?php
                                if ($transaction['processed_by']) {
                                    $stmt = $db->prepare("SELECT username FROM users WHERE id = ?");
                                    $stmt->execute([$transaction['processed_by']]);
                                    $admin = $stmt->fetch();
                                    echo $admin ? $admin['username'] : 'System';
                                } else {
                                    echo 'System';
                                }
                                ?>
                            </td>
                            <td><?php echo date('M j, H:i', strtotime($transaction['processed_at'])); ?></td>
                            <td><?php echo $transaction['admin_notes'] ?: 'N/A'; ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php else: ?>
            <div class="empty-state">
                <p>No recent transactions</p>
            </div>
            <?php endif; ?>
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
</script>

<style>
.transactions-tabs {
    margin-top: 2rem;
}

.tab-buttons {
    display: flex;
    gap: 1rem;
    margin-bottom: 1rem;
    flex-wrap: wrap;
}

.tab-button {
    padding: 1rem 2rem;
    background: transparent;
    border: 2px solid var(--accent-blue);
    color: var(--text-primary);
    border-radius: 8px;
    cursor: pointer;
    transition: all 0.3s ease;
    font-family: 'Orbitron', sans-serif;
}

.tab-button.active,
.tab-button:hover {
    background: var(--accent-blue);
    color: var(--primary-bg);
}

.tab-content {
    display: none;
}

.tab-content.active {
    display: block;
}

.transaction-item {
    margin-bottom: 1rem;
    padding: 1.5rem;
}

.transaction-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 1rem;
    flex-wrap: wrap;
    gap: 1rem;
}

.transaction-user strong {
    color: var(--accent-blue);
    font-size: 1.1rem;
}

.transaction-user small {
    color: var(--text-secondary);
    display: block;
}

.transaction-details {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 1rem;
    margin-bottom: 1rem;
}

.detail {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 0.5rem 0;
    border-bottom: 1px solid rgba(255, 255, 255, 0.1);
}

.detail label {
    color: var(--text-secondary);
    font-weight: 600;
}

.transaction-actions {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 1rem;
}

.approve-form, .reject-form {
    display: flex;
    gap: 0.5rem;
    align-items: center;
}

.approve-form input, .reject-form input {
    flex: 1;
    min-width: 0;
}

.transactions-table-container {
    overflow-x: auto;
}

.transactions-table {
    width: 100%;
    border-collapse: collapse;
}

.transactions-table th {
    background: rgba(0, 255, 255, 0.1);
    padding: 1rem;
    text-align: left;
    font-family: 'Orbitron', sans-serif;
    font-weight: 600;
    color: var(--accent-blue);
    white-space: nowrap;
}

.transactions-table td {
    padding: 1rem;
    border-bottom: 1px solid rgba(255, 255, 255, 0.1);
}

@media (max-width: 768px) {
    .transaction-actions {
        grid-template-columns: 1fr;
    }
    
    .approve-form, .reject-form {
        flex-direction: column;
    }
    
    .tab-buttons {
        flex-direction: column;
    }
    
    .tab-button {
        text-align: center;
    }
}
</style>

<?php require_once '../includes/footer.php'; ?>