<?php
require_once '../includes/header.php';
require_once '../includes/auth.php';
Auth::requireAdmin();

$pageTitle = 'Reports & Analytics';

$db = Config::getDB();

// Get date range from request or default to last 30 days
$start_date = $_GET['start_date'] ?? date('Y-m-d', strtotime('-30 days'));
$end_date = $_GET['end_date'] ?? date('Y-m-d');

// Validate dates
if (!strtotime($start_date) || !strtotime($end_date)) {
    $start_date = date('Y-m-d', strtotime('-30 days'));
    $end_date = date('Y-m-d');
}

// Get system statistics
$stats = [];

// Total users
$stmt = $db->prepare("SELECT COUNT(*) as total FROM users WHERE role = 'user' AND is_active = 1");
$stmt->execute();
$stats['total_users'] = $stmt->fetch()['total'];

// New users in date range
$stmt = $db->prepare("SELECT COUNT(*) as total FROM users WHERE DATE(created_at) BETWEEN ? AND ?");
$stmt->execute([$start_date, $end_date]);
$stats['new_users'] = $stmt->fetch()['total'];

// Total deposits
$stmt = $db->prepare("SELECT SUM(amount) as total FROM transactions WHERE type = 'deposit' AND status = 'completed' AND DATE(created_at) BETWEEN ? AND ?");
$stmt->execute([$start_date, $end_date]);
$stats['total_deposits'] = $stmt->fetch()['total'] ?: 0;

// Total withdrawals
$stmt = $db->prepare("SELECT SUM(amount) as total FROM transactions WHERE type = 'withdraw' AND status = 'completed' AND DATE(created_at) BETWEEN ? AND ?");
$stmt->execute([$start_date, $end_date]);
$stats['total_withdrawals'] = $stmt->fetch()['total'] ?: 0;

// Total trades
$stmt = $db->prepare("SELECT COUNT(*) as total FROM transactions WHERE type IN ('buy', 'sell') AND status = 'completed' AND DATE(created_at) BETWEEN ? AND ?");
$stmt->execute([$start_date, $end_date]);
$stats['total_trades'] = $stmt->fetch()['total'];

// Trade volume
$stmt = $db->prepare("SELECT SUM(amount) as total FROM transactions WHERE type IN ('buy', 'sell') AND status = 'completed' AND DATE(created_at) BETWEEN ? AND ?");
$stmt->execute([$start_date, $end_date]);
$stats['trade_volume'] = $stmt->fetch()['total'] ?: 0;

// Get daily activity for chart
$stmt = $db->prepare("
    SELECT 
        DATE(created_at) as date,
        COUNT(*) as user_count,
        SUM(CASE WHEN type = 'deposit' THEN amount ELSE 0 END) as deposits,
        SUM(CASE WHEN type = 'withdraw' THEN amount ELSE 0 END) as withdrawals,
        SUM(CASE WHEN type IN ('buy', 'sell') THEN amount ELSE 0 END) as trades
    FROM transactions 
    WHERE status = 'completed' AND DATE(created_at) BETWEEN ? AND ?
    GROUP BY DATE(created_at)
    ORDER BY date
");
$stmt->execute([$start_date, $end_date]);
$dailyActivity = $stmt->fetchAll();

// Get top traders
$stmt = $db->query("
    SELECT 
        u.username,
        u.uid,
        COUNT(t.id) as trade_count,
        SUM(t.amount) as trade_volume,
        SUM(CASE WHEN t.type = 'buy' THEN t.nova_amount ELSE -t.nova_amount END) as net_nova
    FROM transactions t
    JOIN users u ON t.user_id = u.id
    WHERE t.type IN ('buy', 'sell') AND t.status = 'completed'
    GROUP BY u.id, u.username, u.uid
    ORDER BY trade_volume DESC
    LIMIT 10
");
$topTraders = $stmt->fetchAll();
?>

<div class="admin-page">
    <div class="admin-header">
        <h2 class="glow-text">Reports & Analytics</h2>
        <div class="admin-actions">
            <button class="btn btn-primary glow-button" onclick="exportReport()">
                📊 Export Report
            </button>
            <button class="btn btn-secondary glow-button" onclick="printReport()">
                🖨️ Print Report
            </button>
        </div>
    </div>

    <div class="reports-content">
        <!-- Date Filter -->
        <div class="filter-section neon-card">
            <h3>Date Range Filter</h3>
            <form method="GET" class="filter-form">
                <div class="form-row">
                    <div class="form-group">
                        <label for="start_date">Start Date</label>
                        <input type="date" id="start_date" name="start_date" 
                               value="<?php echo $start_date; ?>" class="neon-input">
                    </div>
                    <div class="form-group">
                        <label for="end_date">End Date</label>
                        <input type="date" id="end_date" name="end_date" 
                               value="<?php echo $end_date; ?>" class="neon-input">
                    </div>
                    <div class="form-group">
                        <label>&nbsp;</label>
                        <button type="submit" class="btn btn-primary">Apply Filter</button>
                    </div>
                </div>
            </form>
        </div>

        <!-- Summary Stats -->
        <div class="summary-stats">
            <div class="admin-stats">
                <div class="admin-stat-card neon-card">
                    <div class="stat-icon">👥</div>
                    <div class="stat-info">
                        <h3>Total Users</h3>
                        <div class="stat-value"><?php echo $stats['total_users']; ?></div>
                        <div class="stat-change">+<?php echo $stats['new_users']; ?> new</div>
                    </div>
                </div>

                <div class="admin-stat-card neon-card">
                    <div class="stat-icon">💰</div>
                    <div class="stat-info">
                        <h3>Total Deposits</h3>
                        <div class="stat-value"><?php echo NovaFunctions::formatCurrency($stats['total_deposits']); ?></div>
                        <div class="stat-change">Period: <?php echo $start_date; ?> to <?php echo $end_date; ?></div>
                    </div>
                </div>

                <div class="admin-stat-card neon-card">
                    <div class="stat-icon">💸</div>
                    <div class="stat-info">
                        <h3>Total Withdrawals</h3>
                        <div class="stat-value"><?php echo NovaFunctions::formatCurrency($stats['total_withdrawals']); ?></div>
                        <div class="stat-change">Period: <?php echo $start_date; ?> to <?php echo $end_date; ?></div>
                    </div>
                </div>

                <div class="admin-stat-card neon-card">
                    <div class="stat-icon">📈</div>
                    <div class="stat-info">
                        <h3>Trade Volume</h3>
                        <div class="stat-value"><?php echo NovaFunctions::formatCurrency($stats['trade_volume']); ?></div>
                        <div class="stat-change"><?php echo $stats['total_trades']; ?> trades</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Charts Section -->
        <div class="charts-section">
            <div class="chart-row">
                <div class="chart-container neon-card">
                    <h3>Daily Activity</h3>
                    <canvas id="dailyActivityChart"></canvas>
                </div>
                
                <div class="chart-container neon-card">
                    <h3>Transaction Types</h3>
                    <canvas id="transactionTypesChart"></canvas>
                </div>
            </div>
        </div>

        <!-- Top Traders -->
        <div class="top-traders-section">
            <div class="section-header">
                <h3>Top Traders by Volume</h3>
            </div>
            <div class="traders-table-container">
                <table class="traders-table neon-card">
                    <thead>
                        <tr>
                            <th>Rank</th>
                            <th>Username</th>
                            <th>Trade Count</th>
                            <th>Trade Volume</th>
                            <th>Net NOVA</th>
                            <th>Avg. Trade Size</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($topTraders as $index => $trader): ?>
                        <tr class="<?php echo $index < 3 ? 'top-' . ($index + 1) : ''; ?>">
                            <td class="rank">#<?php echo $index + 1; ?></td>
                            <td class="username"><?php echo Config::sanitize($trader['username']); ?></td>
                            <td class="count"><?php echo $trader['trade_count']; ?></td>
                            <td class="volume"><?php echo NovaFunctions::formatCurrency($trader['trade_volume']); ?></td>
                            <td class="nova"><?php echo NovaFunctions::formatNova($trader['net_nova']); ?></td>
                            <td class="avg"><?php echo NovaFunctions::formatCurrency($trader['trade_volume'] / $trader['trade_count']); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Detailed Reports -->
        <div class="detailed-reports">
            <div class="report-tabs">
                <div class="tab-buttons">
                    <button class="tab-button active" onclick="openReportTab('user-growth')">User Growth</button>
                    <button class="tab-button" onclick="openReportTab('financial')">Financial Summary</button>
                    <button class="tab-button" onclick="openReportTab('trading')">Trading Analysis</button>
                </div>

                <div id="user-growth" class="report-tab-content active">
                    <div class="report-content">
                        <h4>User Registration Trends</h4>
                        <?php
                        $stmt = $db->prepare("
                            SELECT 
                                DATE(created_at) as date,
                                COUNT(*) as new_users,
                                SUM(COUNT(*)) OVER (ORDER BY DATE(created_at)) as cumulative_users
                            FROM users 
                            WHERE role = 'user' AND DATE(created_at) BETWEEN ? AND ?
                            GROUP BY DATE(created_at)
                            ORDER BY date
                        ");
                        $stmt->execute([$start_date, $end_date]);
                        $userGrowth = $stmt->fetchAll();
                        ?>
                        
                        <table class="report-table">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>New Users</th>
                                    <th>Cumulative Users</th>
                                    <th>Growth Rate</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                $prevCumulative = 0;
                                foreach ($userGrowth as $growth): 
                                    $growthRate = $prevCumulative > 0 ? (($growth['cumulative_users'] - $prevCumulative) / $prevCumulative * 100) : 0;
                                    $prevCumulative = $growth['cumulative_users'];
                                ?>
                                <tr>
                                    <td><?php echo $growth['date']; ?></td>
                                    <td><?php echo $growth['new_users']; ?></td>
                                    <td><?php echo $growth['cumulative_users']; ?></td>
                                    <td class="<?php echo $growthRate >= 0 ? 'positive' : 'negative'; ?>">
                                        <?php echo number_format($growthRate, 2); ?>%
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div id="financial" class="report-tab-content">
                    <div class="report-content">
                        <h4>Financial Summary</h4>
                        <?php
                        $stmt = $db->prepare("
                            SELECT 
                                type,
                                COUNT(*) as count,
                                SUM(amount) as total_amount,
                                AVG(amount) as avg_amount
                            FROM transactions 
                            WHERE status = 'completed' AND DATE(created_at) BETWEEN ? AND ?
                            GROUP BY type
                            ORDER BY total_amount DESC
                        ");
                        $stmt->execute([$start_date, $end_date]);
                        $financialSummary = $stmt->fetchAll();
                        ?>
                        
                        <table class="report-table">
                            <thead>
                                <tr>
                                    <th>Transaction Type</th>
                                    <th>Count</th>
                                    <th>Total Amount</th>
                                    <th>Average Amount</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($financialSummary as $summary): ?>
                                <tr>
                                    <td class="type-<?php echo $summary['type']; ?>">
                                        <?php echo strtoupper($summary['type']); ?>
                                    </td>
                                    <td><?php echo $summary['count']; ?></td>
                                    <td><?php echo NovaFunctions::formatCurrency($summary['total_amount']); ?></td>
                                    <td><?php echo NovaFunctions::formatCurrency($summary['avg_amount']); ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div id="trading" class="report-tab-content">
                    <div class="report-content">
                        <h4>Trading Activity Analysis</h4>
                        <?php
                        $stmt = $db->prepare("
                            SELECT 
                                DATE(created_at) as date,
                                SUM(CASE WHEN type = 'buy' THEN amount ELSE 0 END) as buy_volume,
                                SUM(CASE WHEN type = 'sell' THEN amount ELSE 0 END) as sell_volume,
                                COUNT(CASE WHEN type = 'buy' THEN 1 END) as buy_count,
                                COUNT(CASE WHEN type = 'sell' THEN 1 END) as sell_count
                            FROM transactions 
                            WHERE type IN ('buy', 'sell') AND status = 'completed' AND DATE(created_at) BETWEEN ? AND ?
                            GROUP BY DATE(created_at)
                            ORDER BY date DESC
                            LIMIT 15
                        ");
                        $stmt->execute([$start_date, $end_date]);
                        $tradingAnalysis = $stmt->fetchAll();
                        ?>
                        
                        <table class="report-table">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Buy Volume</th>
                                    <th>Sell Volume</th>
                                    <th>Net Volume</th>
                                    <th>Buy Count</th>
                                    <th>Sell Count</th>
                                    <th>Buy/Sell Ratio</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($tradingAnalysis as $analysis): 
                                    $netVolume = $analysis['buy_volume'] - $analysis['sell_volume'];
                                    $buySellRatio = $analysis['sell_count'] > 0 ? $analysis['buy_count'] / $analysis['sell_count'] : $analysis['buy_count'];
                                ?>
                                <tr>
                                    <td><?php echo $analysis['date']; ?></td>
                                    <td><?php echo NovaFunctions::formatCurrency($analysis['buy_volume']); ?></td>
                                    <td><?php echo NovaFunctions::formatCurrency($analysis['sell_volume']); ?></td>
                                    <td class="<?php echo $netVolume >= 0 ? 'positive' : 'negative'; ?>">
                                        <?php echo NovaFunctions::formatCurrency($netVolume); ?>
                                    </td>
                                    <td><?php echo $analysis['buy_count']; ?></td>
                                    <td><?php echo $analysis['sell_count']; ?></td>
                                    <td><?php echo number_format($buySellRatio, 2); ?>:1</td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function exportReport() {
    const params = new URLSearchParams(window.location.search);
    window.open('export_reports.php?' + params.toString(), '_blank');
}

function printReport() {
    window.print();
}

function openReportTab(tabName) {
    // Hide all tab content
    document.querySelectorAll('.report-tab-content').forEach(tab => {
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

// Initialize charts
const dailyCtx = document.getElementById('dailyActivityChart').getContext('2d');
const dailyActivityChart = new Chart(dailyCtx, {
    type: 'bar',
    data: {
        labels: [
            <?php foreach ($dailyActivity as $activity): ?>
            '<?php echo date('M j', strtotime($activity['date'])); ?>',
            <?php endforeach; ?>
        ],
        datasets: [
            {
                label: 'Deposits',
                data: [<?php foreach ($dailyActivity as $activity) { echo $activity['deposits'] . ','; } ?>],
                backgroundColor: 'rgba(0, 255, 0, 0.6)',
                borderColor: 'rgba(0, 255, 0, 1)',
                borderWidth: 1
            },
            {
                label: 'Withdrawals',
                data: [<?php foreach ($dailyActivity as $activity) { echo $activity['withdrawals'] . ','; } ?>],
                backgroundColor: 'rgba(255, 0, 0, 0.6)',
                borderColor: 'rgba(255, 0, 0, 1)',
                borderWidth: 1
            },
            {
                label: 'Trades',
                data: [<?php foreach ($dailyActivity as $activity) { echo $activity['trades'] . ','; } ?>],
                backgroundColor: 'rgba(0, 255, 255, 0.6)',
                borderColor: 'rgba(0, 255, 255, 1)',
                borderWidth: 1
            }
        ]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: {
                labels: {
                    color: '#ffffff'
                }
            }
        },
        scales: {
            x: {
                grid: {
                    color: 'rgba(255, 255, 255, 0.1)'
                },
                ticks: {
                    color: '#ffffff'
                }
            },
            y: {
                grid: {
                    color: 'rgba(255, 255, 255, 0.1)'
                },
                ticks: {
                    color: '#ffffff'
                }
            }
        }
    }
});

const typeCtx = document.getElementById('transactionTypesChart').getContext('2d');
const transactionTypesChart = new Chart(typeCtx, {
    type: 'doughnut',
    data: {
        labels: ['Deposits', 'Withdrawals', 'Buys', 'Sells'],
        datasets: [{
            data: [
                <?php echo $stats['total_deposits']; ?>,
                <?php echo $stats['total_withdrawals']; ?>,
                <?php echo $stats['trade_volume'] / 2; ?>,
                <?php echo $stats['trade_volume'] / 2; ?>
            ],
            backgroundColor: [
                'rgba(0, 255, 0, 0.8)',
                'rgba(255, 0, 0, 0.8)',
                'rgba(0, 255, 255, 0.8)',
                'rgba(255, 255, 0, 0.8)'
            ],
            borderColor: [
                'rgba(0, 255, 0, 1)',
                'rgba(255, 0, 0, 1)',
                'rgba(0, 255, 255, 1)',
                'rgba(255, 255, 0, 1)'
            ],
            borderWidth: 2
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: {
                position: 'bottom',
                labels: {
                    color: '#ffffff',
                    padding: 20
                }
            }
        }
    }
});
</script>

<style>
.reports-content {
    display: flex;
    flex-direction: column;
    gap: 2rem;
}

.filter-section {
    padding: 1.5rem;
}

.filter-form .form-row {
    display: grid;
    grid-template-columns: 1fr 1fr auto;
    gap: 1rem;
    align-items: end;
}

.summary-stats {
    margin-top: 1rem;
}

.admin-stats {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(min(250px, 100%), 1fr));
    gap: 1.5rem;
}

.stat-change {
    color: var(--text-secondary);
    font-size: 0.8rem;
    margin-top: 0.25rem;
}

.charts-section {
    margin-top: 2rem;
}

.chart-row {
    display: grid;
    grid-template-columns: 2fr 1fr;
    gap: 2rem;
}

.chart-container {
    padding: 1.5rem;
    height: 400px;
    position: relative;
}

.chart-container h3 {
    margin-bottom: 1rem;
    color: var(--accent-blue);
}

.top-traders-section {
    margin-top: 2rem;
}

.traders-table-container {
    overflow-x: auto;
}

.traders-table {
    width: 100%;
    border-collapse: collapse;
}

.traders-table th {
    background: rgba(0, 255, 255, 0.1);
    padding: 1rem;
    text-align: left;
    font-family: 'Orbitron', sans-serif;
    font-weight: 600;
    color: var(--accent-blue);
    white-space: nowrap;
}

.traders-table td {
    padding: 1rem;
    border-bottom: 1px solid rgba(255, 255, 255, 0.1);
}

.detailed-reports {
    margin-top: 2rem;
}

.report-tabs {
    margin-top: 1rem;
}

.report-tab-content {
    display: none;
}

.report-tab-content.active {
    display: block;
}

.report-content {
    background: var(--card-bg);
    border-radius: 10px;
    padding: 1.5rem;
    margin-top: 1rem;
}

.report-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 0.9rem;
}

.report-table th {
    background: rgba(0, 255, 255, 0.1);
    padding: 1rem;
    text-align: left;
    color: var(--accent-blue);
    font-weight: 600;
}

.report-table td {
    padding: 0.8rem 1rem;
    border-bottom: 1px solid rgba(255, 255, 255, 0.1);
}

.positive {
    color: var(--success);
    font-weight: 600;
}

.negative {
    color: var(--error);
    font-weight: 600;
}

.type-deposit {
    color: var(--success);
}

.type-withdraw {
    color: var(--error);
}

.type-buy {
    color: var(--accent-blue);
}

.type-sell {
    color: var(--warning);
}

@media (max-width: 1024px) {
    .chart-row {
        grid-template-columns: 1fr;
    }
    
    .filter-form .form-row {
        grid-template-columns: 1fr;
    }
}

@media (max-width: 768px) {
    .admin-stats {
        grid-template-columns: 1fr;
    }
    
    .chart-container {
        height: 300px;
    }
    
    .report-table {
        font-size: 0.8rem;
    }
}

@media print {
    .admin-header .admin-actions,
    .filter-section,
    .tab-buttons {
        display: none !important;
    }
    
    .report-tab-content {
        display: block !important;
        page-break-inside: avoid;
    }
}
</style>

<?php require_once '../includes/footer.php'; ?>