<?php
require_once __DIR__ . '/includes/header.php';
$pageTitle = 'Portfolio Dashboard';
Auth::requireLogin();

$portfolio = NovaFunctions::getUserPortfolio($_SESSION['user_id']);
$topInvestors = NovaFunctions::getTopInvestors(5);
?>

<div class="dashboard">
    <div class="dashboard-header">
        <h2 class="glow-text">Portfolio Dashboard</h2>
        <div class="live-indicator">
            <span class="pulse"></span>
            LIVE
        </div>
    </div>

    <div class="stats-grid">
        <div class="stat-card neon-card">
            <div class="stat-icon">💰</div>
            <div class="stat-info">
                <h3>Total Investment</h3>
                <div class="stat-value"><?php echo NovaFunctions::formatCurrency($portfolio['wallet']['total_investment']); ?></div>
            </div>
        </div>

        <div class="stat-card neon-card">
            <div class="stat-icon">🌌</div>
            <div class="stat-info">
                <h3>NOVA Owned</h3>
                <div class="stat-value"><?php echo NovaFunctions::formatNova($portfolio['wallet']['balance_nova']); ?></div>
            </div>
        </div>

        <div class="stat-card neon-card">
            <div class="stat-icon">📊</div>
            <div class="stat-info">
                <h3>Current Value</h3>
                <div class="stat-value"><?php echo NovaFunctions::formatCurrency($portfolio['current_value']); ?></div>
            </div>
        </div>

        <div class="stat-card neon-card <?php echo $portfolio['profit_loss'] >= 0 ? 'profit' : 'loss'; ?>">
            <div class="stat-icon"><?php echo $portfolio['profit_loss'] >= 0 ? '📈' : '📉'; ?></div>
            <div class="stat-info">
                <h3>Profit/Loss</h3>
                <div class="stat-value">
                    <?php echo NovaFunctions::formatCurrency(abs($portfolio['profit_loss'])); ?>
                    <span class="percent">(<?php echo number_format($portfolio['profit_loss_percent'], 2); ?>%)</span>
                </div>
            </div>
        </div>
    </div>

    <div class="dashboard-content">
        <div class="chart-section">
            <div class="section-header">
                <h3>Price History</h3>
            </div>
            <div class="chart-container neon-card">
                <canvas id="priceChart"></canvas>
            </div>
        </div>

        <div class="quick-actions">
            <div class="section-header">
                <h3>Quick Actions</h3>
            </div>
            <div class="action-buttons">
                <button class="btn btn-buy glow-button" onclick="openTradeModal('buy')">
                    🛒 Buy NOVA
                </button>
                <button class="btn btn-sell glow-button" onclick="openTradeModal('sell')">
                    💰 Sell NOVA
                </button>
                <a href="wallet.php" class="btn btn-deposit glow-button">
                    💳 Deposit Funds
                </a>
                <a href="account.php" class="btn btn-report glow-button">
                    📄 Generate Report
                </a>
            </div>
        </div>
    </div>

    <div class="leaderboard-section">
        <div class="section-header">
            <h3>Top Investors</h3>
        </div>
        <div class="leaderboard neon-card">
            <?php if (!empty($topInvestors)): ?>
            <table class="leaderboard-table">
                <thead>
                    <tr>
                        <th>Rank</th>
                        <th>Username</th>
                        <th>NOVA</th>
                        <th>Investment</th>
                        <th>Value</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($topInvestors as $index => $investor): ?>
                    <tr class="<?php echo $index < 3 ? 'top-' . ($index + 1) : ''; ?>">
                        <td class="rank">#<?php echo $index + 1; ?></td>
                        <td class="username"><?php echo Config::sanitize($investor['username']); ?></td>
                        <td class="nova"><?php echo NovaFunctions::formatNova($investor['balance_nova']); ?></td>
                        <td class="investment"><?php echo NovaFunctions::formatCurrency($investor['total_investment']); ?></td>
                        <td class="value"><?php echo NovaFunctions::formatCurrency($investor['current_value']); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php else: ?>
            <div class="empty-state">
                <p>No investors found. Be the first to invest in NOVA!</p>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
// Initialize real-time updates
setInterval(updatePortfolioData, 3000);
updatePortfolioData();

function updatePortfolioData() {
    fetch('api/get_user.php')
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Update portfolio stats
                document.querySelectorAll('.stat-value')[0].textContent = '৳ ' + parseFloat(data.portfolio.wallet.total_investment).toLocaleString('en-US', {minimumFractionDigits: 2});
                document.querySelectorAll('.stat-value')[1].textContent = parseFloat(data.portfolio.wallet.balance_nova).toFixed(6) + ' NOVA';
                document.querySelectorAll('.stat-value')[2].textContent = '৳ ' + parseFloat(data.portfolio.current_value).toLocaleString('en-US', {minimumFractionDigits: 2});
                
                const profitLoss = data.portfolio.profit_loss;
                const profitLossElement = document.querySelectorAll('.stat-card')[3];
                const statValueElement = document.querySelectorAll('.stat-value')[3];
                
                profitLossElement.className = profitLoss >= 0 ? 'stat-card neon-card profit' : 'stat-card neon-card loss';
                profitLossElement.querySelector('.stat-icon').textContent = profitLoss >= 0 ? '📈' : '📉';
                
                statValueElement.innerHTML = '৳ ' + Math.abs(profitLoss).toLocaleString('en-US', {minimumFractionDigits: 2}) + 
                    '<span class="percent">(' + parseFloat(data.portfolio.profit_loss_percent).toFixed(2) + '%)</span>';
            }
        })
        .catch(error => console.error('Error updating portfolio:', error));
}

// Initialize chart
const ctx = document.getElementById('priceChart').getContext('2d');
const priceChart = new Chart(ctx, {
    type: 'line',
    data: {
        labels: ['9:00', '10:00', '11:00', '12:00', '13:00', '14:00', '15:00'],
        datasets: [{
            label: 'NOVA Price (৳)',
            data: [1500, 1520, 1480, 1550, 1530, 1570, 1600],
            borderColor: '#00ffff',
            backgroundColor: 'rgba(0, 255, 255, 0.1)',
            borderWidth: 2,
            tension: 0.4,
            fill: true
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: {
                labels: {
                    color: '#ffffff',
                    font: {
                        family: "'Exo 2', sans-serif"
                    }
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
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>