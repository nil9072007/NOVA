<?php
require_once __DIR__ . '/includes/header.php';
$pageTitle = 'My Account';
Auth::requireLogin();

$portfolio = NovaFunctions::getUserPortfolio($_SESSION['user_id']);
$transactions = NovaFunctions::getUserTransactions($_SESSION['user_id'], 20);

// Get user transactions
$db = Config::getDB();
$stmt = $db->prepare("
    SELECT * FROM transactions 
    WHERE user_id = ? 
    ORDER BY created_at DESC 
    LIMIT 20
");
$stmt->execute([$_SESSION['user_id']]);
$transactions = $stmt->fetchAll();
?>

<div class="account-page">
    <div class="account-header">
        <h2 class="glow-text">My Account</h2>
        <div class="account-actions">
            <button class="btn btn-primary glow-button" onclick="generatePortfolioPDF()">
                📄 Download Portfolio PDF
            </button>
            <!-- Change this button in account.php -->
            <button class="btn btn-secondary glow-button" onclick="openTransferModal()">
                💱 Sell/Transfer NOVA
            </button>
        </div>
    </div>

    <div class="account-content">
        <div class="account-info-section">
            <div class="info-card neon-card">
                <h3>Account Information</h3>
                <div class="info-grid">
                    <div class="info-item">
                        <label>User ID (UID):</label>
                        <span class="value"><?php echo $_SESSION['user_uid']; ?></span>
                    </div>
                    <div class="info-item">
                        <label>Username:</label>
                        <span class="value"><?php echo $_SESSION['username']; ?></span>
                    </div>
                    <div class="info-item">
                        <label>Member Since:</label>
                        <span class="value">
                            <?php 
                            $stmt = $db->prepare("SELECT created_at FROM users WHERE id = ?");
                            $stmt->execute([$_SESSION['user_id']]);
                            $user = $stmt->fetch();
                            echo date('F j, Y', strtotime($user['created_at']));
                            ?>
                        </span>
                    </div>
                    <div class="info-item">
                        <label>Account Type:</label>
                        <span class="value badge <?php echo $_SESSION['user_role']; ?>">
                            <?php echo ucfirst($_SESSION['user_role']); ?>
                        </span>
                    </div>
                </div>
            </div>

            <div class="portfolio-card neon-card">
                <h3>Portfolio Summary</h3>
                <div class="portfolio-grid">
                    <div class="portfolio-item">
                        <div class="label">Total Investment</div>
                        <div class="value"><?php echo NovaFunctions::formatCurrency($portfolio['wallet']['total_investment']); ?></div>
                    </div>
                    <div class="portfolio-item">
                        <div class="label">NOVA Holdings</div>
                        <div class="value"><?php echo NovaFunctions::formatNova($portfolio['wallet']['balance_nova']); ?></div>
                    </div>
                    <div class="portfolio-item">
                        <div class="label">Percentage Owned</div>
                        <div class="value"><?php echo number_format($portfolio['percentage_owned'], 4); ?>%</div>
                    </div>
                    <div class="portfolio-item">
                        <div class="label">Current Value</div>
                        <div class="value"><?php echo NovaFunctions::formatCurrency($portfolio['current_value']); ?></div>
                    </div>
                    <div class="portfolio-item <?php echo $portfolio['profit_loss'] >= 0 ? 'profit' : 'loss'; ?>">
                        <div class="label">Profit/Loss</div>
                        <div class="value">
                            <?php echo NovaFunctions::formatCurrency($portfolio['profit_loss']); ?>
                            <span class="percent">(<?php echo number_format($portfolio['profit_loss_percent'], 2); ?>%)</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="transaction-history">
            <div class="section-header">
                <h3>Transaction History</h3>
            </div>
            <div class="transactions-table neon-card">
                <table>
                    <thead>
                        <tr>
                            <th>Date & Time</th>
                            <th>Type</th>
                            <th>Amount (৳)</th>
                            <th>NOVA</th>
                            <th>Price/NOVA</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($transactions as $transaction): ?>
                        <tr>
                            <td><?php echo date('M j, H:i', strtotime($transaction['created_at'])); ?></td>
                            <td>
                                <span class="txn-type <?php echo $transaction['type']; ?>">
                                    <?php echo strtoupper($transaction['type']); ?>
                                </span>
                            </td>
                            <td><?php echo NovaFunctions::formatCurrency($transaction['amount']); ?></td>
                            <td><?php echo $transaction['nova_amount'] ? NovaFunctions::formatNova($transaction['nova_amount']) : '-'; ?></td>
                            <td><?php echo $transaction['price_per_nova'] ? NovaFunctions::formatCurrency($transaction['price_per_nova']) : '-'; ?></td>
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

<!-- Sell Request Modal -->
<div id="sellRequestModal" class="modal">
    <div class="modal-content neon-card">
        <span class="close">&times;</span>
        <h3>Submit Sell Request</h3>
        <form id="sellRequestForm" action="process_sell_request.php" method="POST">
            <input type="hidden" name="csrf_token" value="<?php echo Config::generateCSRFToken(); ?>">
            <div class="form-group">
                <label for="sell_nova_amount">NOVA Amount to Sell</label>
                <input type="number" id="sell_nova_amount" name="nova_amount" step="0.000001" min="0.000001" max="<?php echo $portfolio['wallet']['balance_nova']; ?>" required class="neon-input">
                <div class="input-info">Available: <?php echo NovaFunctions::formatNova($portfolio['wallet']['balance_nova']); ?></div>
            </div>
            <div class="form-group">
                <label for="expected_amount">Expected Amount (৳)</label>
                <input type="number" id="expected_amount" name="expected_amount" step="0.01" readonly class="neon-input">
            </div>
            <div class="current-price-info">
                Current Price: <span id="currentPriceSell">৳ <?php echo number_format($portfolio['current_price'], 2); ?></span> per NOVA
            </div>
            <div class="form-notice">
                <p>⚠️ After submitting, a signed PDF form will be generated for official processing.</p>
            </div>
            <button type="submit" class="btn btn-primary glow-button">Generate Sell Request PDF</button>
        </form>
    </div>
</div>

<script>
function generatePortfolioPDF() {
    window.open('generate_portfolio_pdf.php', '_blank');
}

function openSellRequestModal() {
    const modal = document.getElementById('sellRequestModal');
    modal.style.display = 'block';
    
    // Calculate expected amount when NOVA amount changes
    document.getElementById('sell_nova_amount').addEventListener('input', function() {
        const novaAmount = parseFloat(this.value) || 0;
        const currentPrice = <?php echo $portfolio['current_price']; ?>;
        document.getElementById('expected_amount').value = (novaAmount * currentPrice).toFixed(2);
    });
}

// Update current price in real-time
setInterval(() => {
    fetch('api/get_market.php')
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                document.getElementById('currentPriceSell').textContent = '৳ ' + parseFloat(data.market.current_price).toLocaleString('en-US', {minimumFractionDigits: 2});
                
                // Recalculate expected amount if user has entered a value
                const novaAmount = parseFloat(document.getElementById('sell_nova_amount').value) || 0;
                if (novaAmount > 0) {
                    document.getElementById('expected_amount').value = (novaAmount * data.market.current_price).toFixed(2);
                }
            }
        });
}, 3000);
</script>

<?php require_once 'includes/footer.php'; ?>