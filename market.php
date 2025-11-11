<?php
require_once __DIR__ . '/includes/header.php';
$pageTitle = 'Share Market';
Auth::requireLogin();

$marketData = NovaFunctions::getCurrentPrice();
$topInvestors = NovaFunctions::getTopInvestors(10);
$latestTrades = NovaFunctions::getLatestTransactions(10);
$totalInvestors = NovaFunctions::getTotalInvestors();
?>

<div class="market-page">
    <div class="market-header">
        <h2 class="glow-text">NOVA Share Market</h2>
        <div class="market-stats">
            <div class="market-stat">
                <span class="label">Current Price:</span>
                <span class="value price-display"><?php echo NovaFunctions::formatCurrency($marketData['current_price']); ?></span>
            </div>
            <div class="market-stat">
                <span class="label">Market Cap:</span>
                <span class="value"><?php echo NovaFunctions::formatCurrency($marketData['total_market_cap']); ?></span>
            </div>
            <div class="market-stat">
                <span class="label">Total Investors:</span>
                <span class="value"><?php echo $totalInvestors; ?></span>
            </div>
        </div>
    </div>

    <div class="market-content">
        <div class="trading-section">
            <div class="trading-card neon-card">
                <h3>Trade NOVA</h3>
                <div class="price-indicator">
                    <div class="current-price">
                        <span class="price"><?php echo NovaFunctions::formatCurrency($marketData['current_price']); ?></span>
                        <span class="label">per NOVA</span>
                    </div>
                </div>
                
                <div class="trade-buttons">
                    <button class="btn btn-buy-large glow-button" onclick="openTradeModal('buy')">
                        🛒 BUY NOVA
                    </button>
                    <button class="btn btn-sell-large glow-button" onclick="openTradeModal('sell')">
                        💰 SELL NOVA
                    </button>
                </div>
                
                <div class="market-info">
                    <div class="info-item">
                        <span class="label">Total Supply:</span>
                        <span class="value">100 NOVA</span>
                    </div>
                    <div class="info-item">
                        <span class="label">Circulating:</span>
                        <span class="value">100 NOVA</span>
                    </div>
                    <div class="info-item">
                        <span class="label">Your Holdings:</span>
                        <span class="value" id="userHoldings">Loading...</span>
                    </div>
                </div>
            </div>
        </div>

        <div class="market-data">
            <div class="trades-section">
                <div class="section-header">
                    <h3>Latest Trades</h3>
                </div>
                <div class="trades-list neon-card">
                    <?php if (!empty($latestTrades)): ?>
                        <?php foreach ($latestTrades as $trade): ?>
                        <div class="trade-item <?php echo $trade['type']; ?>">
                            <div class="trade-user"><?php echo Config::sanitize($trade['username']); ?></div>
                            <div class="trade-type <?php echo $trade['type']; ?>">
                                <?php echo strtoupper($trade['type']); ?>
                            </div>
                            <div class="trade-amount">
                                <?php echo NovaFunctions::formatNova($trade['nova_amount']); ?>
                            </div>
                            <div class="trade-price">
                                ৳ <?php echo number_format($trade['price_per_nova'], 2); ?>
                            </div>
                            <div class="trade-time">
                                <?php echo date('H:i', strtotime($trade['created_at'])); ?>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="empty-state">
                            <p>No trades yet. Be the first to trade NOVA!</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="investors-section">
                <div class="section-header">
                    <h3>Top Investors</h3>
                </div>
                <div class="investors-list neon-card">
                    <?php if (!empty($topInvestors)): ?>
                        <?php foreach ($topInvestors as $index => $investor): ?>
                        <div class="investor-item <?php echo $index < 3 ? 'top-' . ($index + 1) : ''; ?>">
                            <div class="investor-rank">#<?php echo $index + 1; ?></div>
                            <div class="investor-name"><?php echo Config::sanitize($investor['username']); ?></div>
                            <div class="investor-nova"><?php echo NovaFunctions::formatNova($investor['balance_nova']); ?></div>
                            <div class="investor-value"><?php echo NovaFunctions::formatCurrency($investor['current_value']); ?></div>
                        </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="empty-state">
                            <p>No investors yet.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Update market data in real-time
setInterval(updateMarketData, 3000);
updateMarketData();

function updateMarketData() {
    fetch('api/get_market.php')
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Update price display
                document.querySelector('.price-display').textContent = '৳ ' + parseFloat(data.market.current_price).toLocaleString('en-US', {minimumFractionDigits: 2});
                document.querySelector('.current-price .price').textContent = '৳ ' + parseFloat(data.market.current_price).toLocaleString('en-US', {minimumFractionDigits: 2});
                
                // Update user holdings
                if (data.user) {
                    document.getElementById('userHoldings').textContent = parseFloat(data.user.balance_nova).toFixed(6) + ' NOVA';
                }
            }
        })
        .catch(error => console.error('Error updating market data:', error));
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>