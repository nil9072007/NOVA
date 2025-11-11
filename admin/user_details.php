<?php
require_once '../includes/header.php';
require_once '../includes/auth.php';
Auth::requireAdmin();

$pageTitle = 'User Details';

if (!isset($_GET['id'])) {
    header('Location: users.php');
    exit;
}

$userId = intval($_GET['id']);
$db = Config::getDB();

// Get user details
$stmt = $db->prepare("
    SELECT 
        u.*, w.*,
        (w.balance_nova * s.current_price) as current_value,
        (w.balance_nova * s.current_price - w.total_investment) as profit_loss
    FROM users u
    LEFT JOIN wallets w ON u.id = w.user_id
    CROSS JOIN (SELECT current_price FROM shares ORDER BY id DESC LIMIT 1) s
    WHERE u.id = ?
");
$stmt->execute([$userId]);
$user = $stmt->fetch();

if (!$user) {
    header('Location: users.php');
    exit;
}

// Get user transactions
$stmt = $db->prepare("
    SELECT * FROM transactions 
    WHERE user_id = ? 
    ORDER BY created_at DESC 
    LIMIT 20
");
$stmt->execute([$userId]);
$transactions = $stmt->fetchAll();

// Get user investments
$stmt = $db->prepare("
    SELECT * FROM investments 
    WHERE user_id = ? 
    ORDER BY last_updated DESC
");
$stmt->execute([$userId]);
$investments = $stmt->fetchAll();
?>

<div class="admin-page">
    <div class="admin-header">
        <h2 class="glow-text">User Details</h2>
        <div class="admin-actions">
            <a href="users.php" class="btn btn-secondary">← Back to Users</a>
            <button class="btn btn-primary" onclick="exportUserData()">📊 Export Data</button>
        </div>
    </div>

    <div class="user-details-content">
        <!-- User Information Card -->
        <div class="user-info-card neon-card">
            <div class="user-header">
                <div class="user-avatar">
                    <div class="avatar-placeholder">
                        <?php echo strtoupper(substr($user['username'], 0, 2)); ?>
                    </div>
                </div>
                <div class="user-main-info">
                    <h3><?php echo Config::sanitize($user['username']); ?></h3>
                    <p class="user-uid">UID: <?php echo $user['uid']; ?></p>
                    <p class="user-email">Email: <?php echo Config::sanitize($user['email']); ?></p>
                </div>
                <div class="user-status">
                    <span class="status <?php echo $user['is_active'] ? 'completed' : 'rejected'; ?>">
                        <?php echo $user['is_active'] ? 'Active' : 'Inactive'; ?>
                    </span>
                </div>
            </div>

            <div class="user-stats">
                <div class="stat-item">
                    <label>Member Since</label>
                    <span><?php echo date('F j, Y', strtotime($user['created_at'])); ?></span>
                </div>
                <div class="stat-item">
                    <label>Last Login</label>
                    <span><?php echo $user['last_login'] ? date('M j, Y H:i', strtotime($user['last_login'])) : 'Never'; ?></span>
                </div>
                <div class="stat-item">
                    <label>Total Investment</label>
                    <span><?php echo NovaFunctions::formatCurrency($user['total_investment']); ?></span>
                </div>
                <div class="stat-item">
                    <label>Current Value</label>
                    <span><?php echo NovaFunctions::formatCurrency($user['current_value']); ?></span>
                </div>
                <div class="stat-item <?php echo $user['profit_loss'] >= 0 ? 'profit' : 'loss'; ?>">
                    <label>Profit/Loss</label>
                    <span><?php echo NovaFunctions::formatCurrency($user['profit_loss']); ?></span>
                </div>
            </div>
        </div>

        <!-- Portfolio Summary -->
        <div class="portfolio-summary neon-card">
            <h3>Portfolio Summary</h3>
            <div class="portfolio-grid">
                <div class="portfolio-item">
                    <div class="portfolio-icon">💰</div>
                    <div class="portfolio-info">
                        <label>BDT Balance</label>
                        <span class="value"><?php echo NovaFunctions::formatCurrency($user['balance_bdt']); ?></span>
                    </div>
                </div>
                <div class="portfolio-item">
                    <div class="portfolio-icon">🌌</div>
                    <div class="portfolio-info">
                        <label>NOVA Balance</label>
                        <span class="value"><?php echo NovaFunctions::formatNova($user['balance_nova']); ?></span>
                    </div>
                </div>
                <div class="portfolio-item">
                    <div class="portfolio-icon">📊</div>
                    <div class="portfolio-info">
                        <label>Percentage Owned</label>
                        <span class="value"><?php echo number_format(($user['balance_nova'] / 100) * 100, 4); ?>%</span>
                    </div>
                </div>
                <div class="portfolio-item">
                    <div class="portfolio-icon">🏆</div>
                    <div class="portfolio-info">
                        <label>Rank</label>
                        <span class="value">
                            <?php
                            $stmt = $db->prepare("
                                SELECT COUNT(*) + 1 as rank
                                FROM wallets w1
                                WHERE w1.balance_nova > (
                                    SELECT balance_nova FROM wallets WHERE user_id = ?
                                )
                            ");
                            $stmt->execute([$userId]);
                            $rank = $stmt->fetch()['rank'];
                            echo '#' . $rank;
                            ?>
                        </span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Recent Transactions -->
        <div class="transactions-section">
            <h3>Recent Transactions</h3>
            <div class="transactions-table-container">
                <table class="transactions-table neon-card">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Type</th>
                            <th>Amount</th>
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

<script>
function exportUserData() {
    window.open('export_user_data.php?id=<?php echo $userId; ?>', '_blank');
}
</script>

<style>
.user-details-content {
    display: flex;
    flex-direction: column;
    gap: 2rem;
}

.user-info-card {
    padding: 2rem;
}

.user-header {
    display: flex;
    align-items: center;
    gap: 1.5rem;
    margin-bottom: 2rem;
    flex-wrap: wrap;
}

.user-avatar .avatar-placeholder {
    width: 80px;
    height: 80px;
    background: linear-gradient(45deg, var(--accent-blue), var(--accent-purple));
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.5rem;
    font-weight: bold;
    color: white;
}

.user-main-info h3 {
    margin: 0 0 0.5rem 0;
    color: var(--accent-blue);
    font-size: 1.5rem;
}

.user-uid, .user-email {
    margin: 0.25rem 0;
    color: var(--text-secondary);
}

.user-status {
    margin-left: auto;
}

.user-stats {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 1rem;
}

.stat-item {
    background: rgba(0, 0, 0, 0.3);
    padding: 1rem;
    border-radius: 8px;
    border-left: 3px solid var(--accent-blue);
}

.stat-item.profit {
    border-left-color: var(--success);
}

.stat-item.loss {
    border-left-color: var(--error);
}

.stat-item label {
    display: block;
    color: var(--text-secondary);
    font-size: 0.9rem;
    margin-bottom: 0.5rem;
}

.stat-item span {
    color: var(--accent-blue);
    font-family: 'Orbitron', sans-serif;
    font-weight: 600;
    font-size: 1.1rem;
}

.portfolio-summary {
    padding: 2rem;
}

.portfolio-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 1.5rem;
    margin-top: 1rem;
}

.portfolio-item {
    display: flex;
    align-items: center;
    gap: 1rem;
    padding: 1.5rem;
    background: rgba(0, 0, 0, 0.3);
    border-radius: 10px;
    border-left: 3px solid var(--accent-blue);
}

.portfolio-icon {
    font-size: 2rem;
    flex-shrink: 0;
}

.portfolio-info label {
    display: block;
    color: var(--text-secondary);
    font-size: 0.9rem;
    margin-bottom: 0.5rem;
}

.portfolio-info .value {
    color: var(--accent-blue);
    font-family: 'Orbitron', sans-serif;
    font-weight: 600;
    font-size: 1.2rem;
}

.transactions-section h3 {
    margin-bottom: 1rem;
    color: var(--accent-blue);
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
    .user-header {
        flex-direction: column;
        text-align: center;
    }
    
    .user-status {
        margin-left: 0;
    }
    
    .user-stats {
        grid-template-columns: 1fr;
    }
    
    .portfolio-grid {
        grid-template-columns: 1fr;
    }
    
    .portfolio-item {
        flex-direction: column;
        text-align: center;
    }
}
</style>

<?php require_once '../includes/footer.php'; ?>