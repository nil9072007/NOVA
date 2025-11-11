<?php
require_once __DIR__ . '/includes/header.php';
$pageTitle = 'Wallet';
Auth::requireLogin();

$portfolio = NovaFunctions::getUserPortfolio($_SESSION['user_id']);
$walletTransactions = NovaFunctions::getWalletTransactions($_SESSION['user_id'], 20);

// Get wallet transactions
$db = Config::getDB();
$stmt = $db->prepare("
    SELECT * FROM transactions 
    WHERE user_id = ? AND type IN ('deposit', 'withdraw')
    ORDER BY created_at DESC 
    LIMIT 20
");
$stmt->execute([$_SESSION['user_id']]);
$walletTransactions = $stmt->fetchAll();
?>

<div class="wallet-page">
    <div class="wallet-header">
        <h2 class="glow-text">My Wallet</h2>
        <div class="wallet-stats">
            <div class="wallet-stat neon-card">
                <div class="stat-icon">💳</div>
                <div class="stat-info">
                    <h3>BDT Balance</h3>
                    <div class="stat-value" id="bdtBalance">
                        <?php echo NovaFunctions::formatCurrency($portfolio['wallet']['balance_bdt']); ?>
                    </div>
                </div>
            </div>
            <div class="wallet-stat neon-card">
                <div class="stat-icon">🌌</div>
                <div class="stat-info">
                    <h3>NOVA Balance</h3>
                    <div class="stat-value" id="novaBalance">
                        <?php echo NovaFunctions::formatNova($portfolio['wallet']['balance_nova']); ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="wallet-content">
        <div class="wallet-actions">
            <div class="action-section">
                <h3>Deposit Funds</h3>
                <div class="action-card neon-card">
                    <form id="depositForm" action="process_transaction.php" method="POST">
                        <input type="hidden" name="csrf_token" value="<?php echo Config::generateCSRFToken(); ?>">
                        <input type="hidden" name="action" value="deposit">
                        
                        <div class="form-group">
                            <label for="deposit_amount">Amount (৳)</label>
                            <input type="number" id="deposit_amount" name="amount" step="0.01" min="100" required class="neon-input" placeholder="Minimum ৳ 100">
                        </div>
                        
                        <div class="form-group">
                            <label for="payment_method">Payment Method</label>
                            <select id="payment_method" name="payment_method" required class="neon-input">
                                <option value="">Select Method</option>
                                <option value="bKash">bKash</option>
                                <option value="Nagad">Nagad</option>
                                <option value="Binance">Binance</option>
                                <option value="Bank">Bank Transfer</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="txn_code">Transaction Code</label>
                            <input type="text" id="txn_code" name="txn_code" required class="neon-input" placeholder="Enter transaction ID">
                        </div>
                        
                        <div class="payment-instructions">
                            <h4>Payment Instructions:</h4>
                            <div class="instructions">
                                <div class="method-instruction" id="bKash_instruction" style="display: none;">
                                    <p><strong>bKash Number:</strong> 01XXXXXXXXX</p>
                                    <p><strong>Type:</strong> Send Money</p>
                                </div>
                                <div class="method-instruction" id="Nagad_instruction" style="display: none;">
                                    <p><strong>Nagad Number:</strong> 01XXXXXXXXX</p>
                                    <p><strong>Type:</strong> Send Money</p>
                                </div>
                                <div class="method-instruction" id="Binance_instruction" style="display: none;">
                                    <p><strong>Wallet Address:</strong> 0x742d35Cc6634C0532925a3b8D</p>
                                    <p><strong>Network:</strong> BEP20</p>
                                </div>
                                <div class="method-instruction" id="Bank_instruction" style="display: none;">
                                    <p><strong>Bank:</strong> NOVA Bank Ltd.</p>
                                    <p><strong>Account:</strong> 1234567890123</p>
                                    <p><strong>Branch:</strong> Principal Branch</p>
                                </div>
                            </div>
                        </div>
                        
                        <button type="submit" class="btn btn-primary glow-button">Submit Deposit Request</button>
                    </form>
                </div>
            </div>

            <div class="action-section">
                <h3>Withdraw Funds</h3>
                <div class="action-card neon-card">
                    <form id="withdrawForm" action="process_transaction.php" method="POST">
                        <input type="hidden" name="csrf_token" value="<?php echo Config::generateCSRFToken(); ?>">
                        <input type="hidden" name="action" value="withdraw">
                        
                        <div class="form-group">
                            <label for="withdraw_amount">Amount (৳)</label>
                            <input type="number" id="withdraw_amount" name="amount" step="0.01" min="100" max="<?php echo $portfolio['wallet']['balance_bdt']; ?>" required class="neon-input" placeholder="Maximum ৳ <?php echo number_format($portfolio['wallet']['balance_bdt'], 2); ?>">
                        </div>
                        
                        <div class="form-group">
                            <label for="withdraw_method">Withdrawal Method</label>
                            <select id="withdraw_method" name="payment_method" required class="neon-input">
                                <option value="">Select Method</option>
                                <option value="bKash">bKash</option>
                                <option value="Nagad">Nagad</option>
                                <option value="Bank">Bank Transfer</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="account_number">Account Number</label>
                            <input type="text" id="account_number" name="account_number" required class="neon-input" placeholder="Enter your account number">
                        </div>
                        
                        <button type="submit" class="btn btn-secondary glow-button">Submit Withdrawal Request</button>
                    </form>
                </div>
            </div>
        </div>

        <div class="transaction-history">
            <div class="section-header">
                <h3>Wallet Transactions</h3>
            </div>
            <div class="transactions-table neon-card">
                <table>
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Type</th>
                            <th>Amount</th>
                            <th>Method</th>
                            <th>Transaction Code</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($walletTransactions as $transaction): ?>
                        <tr>
                            <td><?php echo date('M j, H:i', strtotime($transaction['created_at'])); ?></td>
                            <td>
                                <span class="txn-type <?php echo $transaction['type']; ?>">
                                    <?php echo strtoupper($transaction['type']); ?>
                                </span>
                            </td>
                            <td><?php echo NovaFunctions::formatCurrency($transaction['amount']); ?></td>
                            <td><?php echo $transaction['txn_code'] ?: '-'; ?></td>
                            <td class="txn-code"><?php echo $transaction['txn_code'] ? substr($transaction['txn_code'], 0, 8) . '...' : '-'; ?></td>
                            <td>
                                <span class="status <?php echo $transaction['status']; ?>">
                                    <?php echo ucfirst($transaction['status']); ?>
                                </span>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
// Show payment instructions based on selected method
document.getElementById('payment_method').addEventListener('change', function() {
    const method = this.value;
    // Hide all instructions
    document.querySelectorAll('.method-instruction').forEach(instruction => {
        instruction.style.display = 'none';
    });
    // Show selected method instruction
    if (method) {
        document.getElementById(method + '_instruction').style.display = 'block';
    }
});

// Update wallet balances in real-time
setInterval(updateWalletBalances, 3000);
updateWalletBalances();

function updateWalletBalances() {
    fetch('api/get_user.php')
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                document.getElementById('bdtBalance').textContent = '৳ ' + parseFloat(data.portfolio.wallet.balance_bdt).toLocaleString('en-US', {minimumFractionDigits: 2});
                document.getElementById('novaBalance').textContent = parseFloat(data.portfolio.wallet.balance_nova).toFixed(6) + ' NOVA';
                
                // Update withdraw max amount
                const withdrawInput = document.getElementById('withdraw_amount');
                withdrawInput.max = data.portfolio.wallet.balance_bdt;
                withdrawInput.placeholder = 'Maximum ৳ ' + parseFloat(data.portfolio.wallet.balance_bdt).toLocaleString('en-US', {minimumFractionDigits: 2});
            }
        })
        .catch(error => console.error('Error updating wallet:', error));
}

// Form submission handlers
document.getElementById('depositForm').addEventListener('submit', function(e) {
    e.preventDefault();
    submitTransaction(this);
});

document.getElementById('withdrawForm').addEventListener('submit', function(e) {
    e.preventDefault();
    submitTransaction(this);
});

function submitTransaction(form) {
    const formData = new FormData(form);
    
    fetch('process_transaction.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert(data.message);
            form.reset();
            updateWalletBalances();
        } else {
            alert('Error: ' + data.message);
        }
    })
    .catch(error => {
        alert('Network error: ' + error.message);
    });
}
</script>

<?php require_once 'includes/footer.php'; ?>