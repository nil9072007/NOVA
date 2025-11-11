<?php
require_once '../includes/header.php';
require_once '../includes/auth.php';
Auth::requireAdmin();

$pageTitle = 'Admin Dashboard';

// Get system statistics
$db = Config::getDB();
$stats = [];

// Total users
$stmt = $db->query("SELECT COUNT(*) as total FROM users WHERE role = 'user' AND is_active = 1");
$stats['total_users'] = $stmt->fetch()['total'];

// Total market cap
$stmt = $db->query("SELECT total_market_cap, current_price FROM shares ORDER BY id DESC LIMIT 1");
$marketData = $stmt->fetch();
$stats['market_cap'] = $marketData['total_market_cap'];
$stats['current_price'] = $marketData['current_price'];

// Pending transactions
$stmt = $db->query("SELECT COUNT(*) as total FROM transactions WHERE status = 'pending'");
$stats['pending_transactions'] = $stmt->fetch()['total'];

// Pending sell requests
$stmt = $db->query("SELECT COUNT(*) as total FROM sell_requests WHERE status = 'pending'");
$stats['pending_sell_requests'] = $stmt->fetch()['total'];

// Total deposits today
$stmt = $db->query("SELECT SUM(amount) as total FROM transactions WHERE type = 'deposit' AND status = 'completed' AND DATE(created_at) = CURDATE()");
$stats['deposits_today'] = $stmt->fetch()['total'] ?: 0;

// Total withdrawals today
$stmt = $db->query("SELECT SUM(amount) as total FROM transactions WHERE type = 'withdraw' AND status = 'completed' AND DATE(created_at) = CURDATE()");
$stats['withdrawals_today'] = $stmt->fetch()['total'] ?: 0;

// Recent admin activity
$stmt = $db->prepare("
    SELECT al.*, u.username 
    FROM admin_logs al 
    JOIN users u ON al.admin_id = u.id 
    ORDER BY al.date_time DESC 
    LIMIT 10
");
$stmt->execute();
$recentActivity = $stmt->fetchAll();
?>

<div class="admin-dashboard">
    <div class="admin-header">
        <h2 class="glow-text">Admin Dashboard</h2>
        <div class="admin-welcome">
            Welcome, Administrator <strong><?php echo $_SESSION['username']; ?></strong>
        </div>
    </div>

    <div class="admin-stats">
        <div class="admin-stat-card neon-card">
            <div class="stat-icon">👥</div>
            <div class="stat-info">
                <h3>Total Users</h3>
                <div class="stat-value"><?php echo $stats['total_users']; ?></div>
            </div>
        </div>

        <div class="admin-stat-card neon-card">
            <div class="stat-icon">💰</div>
            <div class="stat-info">
                <h3>Market Cap</h3>
                <div class="stat-value"><?php echo NovaFunctions::formatCurrency($stats['market_cap']); ?></div>
            </div>
        </div>

        <div class="admin-stat-card neon-card">
            <div class="stat-icon">🌌</div>
            <div class="stat-info">
                <h3>Current Price</h3>
                <div class="stat-value"><?php echo NovaFunctions::formatCurrency($stats['current_price']); ?></div>
            </div>
        </div>

        <div class="admin-stat-card neon-card">
            <div class="stat-icon">📊</div>
            <div class="stat-info">
                <h3>Pending Actions</h3>
                <div class="stat-value"><?php echo $stats['pending_transactions'] + $stats['pending_sell_requests']; ?></div>
            </div>
        </div>
    </div>

    <div class="admin-actions">
        <div class="action-grid">
            <a href="users.php" class="admin-action-card neon-card">
                <div class="action-icon">👥</div>
                <h3>User Management</h3>
                <p>Manage users, view portfolios, and adjust balances</p>
            </a>

            <a href="transactions.php" class="admin-action-card neon-card">
                <div class="action-icon">💸</div>
                <h3>Transaction Approval</h3>
                <p>Approve or reject deposits and withdrawals</p>
            </a>

            <a href="market_control.php" class="admin-action-card neon-card">
                <div class="action-icon">📈</div>
                <h3>Market Control</h3>
                <p>Adjust market cap and NOVA price manually</p>
            </a>

            <a href="sell_requests.php" class="admin-action-card neon-card">
                <div class="action-icon">📋</div>
                <h3>Sell Requests</h3>
                <p>Process user sell requests and generate PDFs</p>
            </a>

            <a href="reports.php" class="admin-action-card neon-card">
                <div class="action-icon">📊</div>
                <h3>Reports</h3>
                <p>Generate system reports and analytics</p>
            </a>

            <a href="settings.php" class="admin-action-card neon-card">
                <div class="action-icon">⚙️</div>
                <h3>System Settings</h3>
                <p>Configure platform settings and announcements</p>
            </a>
        </div>
    </div>

    <div class="recent-activity">
        <div class="section-header">
            <h3>Recent Admin Activity</h3>
        </div>
        <div class="activity-list neon-card">
            <?php if (!empty($recentActivity)): ?>
                <?php foreach ($recentActivity as $activity): ?>
                <div class="activity-item">
                    <div class="activity-info">
                        <div class="activity-user"><?php echo Config::sanitize($activity['username']); ?></div>
                        <div class="activity-action"><?php echo Config::sanitize($activity['action']); ?></div>
                        <?php if ($activity['reason']): ?>
                        <div class="activity-reason">Reason: <?php echo Config::sanitize($activity['reason']); ?></div>
                        <?php endif; ?>
                    </div>
                    <div class="activity-time">
                        <?php echo date('M j, H:i', strtotime($activity['date_time'])); ?>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="empty-state">
                    <p>No recent activity</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>