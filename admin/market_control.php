<?php
require_once '../includes/header.php';
require_once '../includes/auth.php';
Auth::requireAdmin();

$pageTitle = 'Market Control';

$db = Config::getDB();

// Get current market data
$stmt = $db->query("SELECT * FROM shares ORDER BY id DESC LIMIT 1");
$marketData = $stmt->fetch();

// Handle market updates
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!Config::verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = "Invalid CSRF token";
    } else {
        $action = $_POST['action'];
        $reason = Config::sanitize($_POST['reason'] ?? '');
        
        switch ($action) {
            case 'update_price':
                $newPrice = floatval($_POST['new_price']);
                $newMarketCap = $newPrice * 100; // Since total supply is 100 NOVA
                
                $stmt = $db->prepare("
                    UPDATE shares 
                    SET current_price = ?, total_market_cap = ?, last_update = NOW(), updated_by = ?
                    WHERE id = ?
                ");
                $stmt->execute([$newPrice, $newMarketCap, $_SESSION['user_id'], $marketData['id']]);
                
                // Record price history
                $stmt = $db->prepare("INSERT INTO price_history (price, market_cap) VALUES (?, ?)");
                $stmt->execute([$newPrice, $newMarketCap]);
                
                NovaFunctions::logAdminAction($_SESSION['user_id'], "MANUAL_PRICE_UPDATE", "New price: ৳$newPrice, Reason: $reason");
                $success = "Price updated successfully to ৳" . number_format($newPrice, 2);
                break;
                
            case 'adjust_market_cap':
                $adjustment = floatval($_POST['adjustment']);
                $newMarketCap = $marketData['total_market_cap'] + $adjustment;
                $newPrice = $newMarketCap / 100;
                
                $stmt = $db->prepare("
                    UPDATE shares 
                    SET current_price = ?, total_market_cap = ?, last_update = NOW(), updated_by = ?
                    WHERE id = ?
                ");
                $stmt->execute([$newPrice, $newMarketCap, $_SESSION['user_id'], $marketData['id']]);
                
                // Record price history
                $stmt = $db->prepare("INSERT INTO price_history (price, market_cap) VALUES (?, ?)");
                $stmt->execute([$newPrice, $newMarketCap]);
                
                NovaFunctions::logAdminAction($_SESSION['user_id'], "MARKET_CAP_ADJUSTMENT", "Adjustment: ৳$adjustment, Reason: $reason");
                $success = "Market cap adjusted by ৳" . number_format($adjustment, 2);
                break;
        }
        
        // Refresh market data
        $stmt = $db->query("SELECT * FROM shares ORDER BY id DESC LIMIT 1");
        $marketData = $stmt->fetch();
    }
}

// Get price history for chart
$stmt = $db->query("SELECT * FROM price_history ORDER BY recorded_at DESC LIMIT 50");
$priceHistory = array_reverse($stmt->fetchAll());
?>

<div class="admin-page">
    <div class="admin-header">
        <h2 class="glow-text">Market Control</h2>
        <div class="admin-stats">
            <div class="admin-stat-card neon-card">
                <div class="stat-info">
                    <h3>Current Price</h3>
                    <div class="stat-value"><?php echo NovaFunctions::formatCurrency($marketData['current_price']); ?></div>
                </div>
            </div>
            <div class="admin-stat-card neon-card">
                <div class="stat-info">
                    <h3>Market Cap</h3>
                    <div class="stat-value"><?php echo NovaFunctions::formatCurrency($marketData['total_market_cap']); ?></div>
                </div>
            </div>
            <div class="admin-stat-card neon-card">
                <div class="stat-info">
                    <h3>Total Supply</h3>
                    <div class="stat-value">100 NOVA</div>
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

    <div class="market-control-content">
        <div class="control-forms">
            <div class="control-form neon-card">
                <h3>Manual Price Update</h3>
                <form method="POST">
                    <input type="hidden" name="csrf_token" value="<?php echo Config::generateCSRFToken(); ?>">
                    <input type="hidden" name="action" value="update_price">
                    
                    <div class="form-group">
                        <label for="new_price">New Price per NOVA (৳)</label>
                        <input type="number" id="new_price" name="new_price" step="0.01" min="0" 
                               value="<?php echo $marketData['current_price']; ?>" required class="neon-input">
                    </div>
                    
                    <div class="form-group">
                        <label for="reason_price">Reason for Update</label>
                        <input type="text" id="reason_price" name="reason" required class="neon-input" 
                               placeholder="Explain why you're changing the price">
                    </div>
                    
                    <button type="submit" class="btn btn-primary glow-button btn-full">
                        💰 Update Price
                    </button>
                </form>
            </div>

            <div class="control-form neon-card">
                <h3>Adjust Market Cap</h3>
                <form method="POST">
                    <input type="hidden" name="csrf_token" value="<?php echo Config::generateCSRFToken(); ?>">
                    <input type="hidden" name="action" value="adjust_market_cap">
                    
                    <div class="form-group">
                        <label for="adjustment">Adjustment Amount (৳)</label>
                        <input type="number" id="adjustment" name="adjustment" step="0.01" required class="neon-input" 
                               placeholder="Positive to increase, negative to decrease">
                    </div>
                    
                    <div class="form-group">
                        <label for="reason_adjust">Reason for Adjustment</label>
                        <input type="text" id="reason_adjust" name="reason" required class="neon-input" 
                               placeholder="Explain the market cap adjustment">
                    </div>
                    
                    <div class="adjustment-preview">
                        <strong>New Market Cap:</strong>
                        <span id="newMarketCap"><?php echo NovaFunctions::formatCurrency($marketData['total_market_cap']); ?></span>
                        <br>
                        <strong>New Price:</strong>
                        <span id="newPrice"><?php echo NovaFunctions::formatCurrency($marketData['current_price']); ?></span>
                    </div>
                    
                    <button type="submit" class="btn btn-secondary glow-button btn-full">
                        📈 Adjust Market Cap
                    </button>
                </form>
            </div>
        </div>

        <div class="market-chart-section">
            <div class="section-header">
                <h3>Price History</h3>
            </div>
            <div class="chart-container neon-card">
                <canvas id="priceHistoryChart"></canvas>
            </div>
        </div>

        <div class="recent-adjustments">
            <div class="section-header">
                <h3>Recent Market Adjustments</h3>
            </div>
            <div class="adjustments-list neon-card">
                <?php
                $stmt = $db->query("
                    SELECT al.*, u.username 
                    FROM admin_logs al 
                    JOIN users u ON al.admin_id = u.id 
                    WHERE al.action LIKE '%PRICE%' OR al.action LIKE '%MARKET%'
                    ORDER BY al.date_time DESC 
                    LIMIT 10
                ");
                $adjustments = $stmt->fetchAll();
                
                if (!empty($adjustments)):
                ?>
                <div class="activity-list">
                    <?php foreach ($adjustments as $adjustment): ?>
                    <div class="activity-item">
                        <div class="activity-info">
                            <div class="activity-user"><?php echo Config::sanitize($adjustment['username']); ?></div>
                            <div class="activity-action"><?php echo Config::sanitize($adjustment['action']); ?></div>
                            <?php if ($adjustment['reason']): ?>
                            <div class="activity-reason">Reason: <?php echo Config::sanitize($adjustment['reason']); ?></div>
                            <?php endif; ?>
                        </div>
                        <div class="activity-time">
                            <?php echo date('M j, H:i', strtotime($adjustment['date_time'])); ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php else: ?>
                <div class="empty-state">
                    <p>No recent market adjustments</p>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script>
// Update market cap preview
document.getElementById('adjustment').addEventListener('input', function() {
    const adjustment = parseFloat(this.value) || 0;
    const currentMarketCap = <?php echo $marketData['total_market_cap']; ?>;
    const newMarketCap = currentMarketCap + adjustment;
    const newPrice = newMarketCap / 100;
    
    document.getElementById('newMarketCap').textContent = '৳ ' + newMarketCap.toLocaleString('en-US', {minimumFractionDigits: 2});
    document.getElementById('newPrice').textContent = '৳ ' + newPrice.toLocaleString('en-US', {minimumFractionDigits: 2});
});

// Initialize price history chart
const ctx = document.getElementById('priceHistoryChart').getContext('2d');
const priceHistoryChart = new Chart(ctx, {
    type: 'line',
    data: {
        labels: [
            <?php 
            foreach ($priceHistory as $history) {
                echo "'" . date('H:i', strtotime($history['recorded_at'])) . "',";
            }
            ?>
        ],
        datasets: [{
            label: 'NOVA Price (৳)',
            data: [
                <?php 
                foreach ($priceHistory as $history) {
                    echo $history['price'] . ",";
                }
                ?>
            ],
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

<style>
.market-control-content {
    display: flex;
    flex-direction: column;
    gap: 2rem;
}

.control-forms {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 2rem;
}

.control-form {
    padding: 2rem;
}

.adjustment-preview {
    background: rgba(0, 0, 0, 0.3);
    padding: 1rem;
    border-radius: 8px;
    margin: 1rem 0;
    border-left: 3px solid var(--accent-blue);
}

.adjustment-preview strong {
    color: var(--accent-blue);
}

.market-chart-section {
    margin-top: 2rem;
}

.chart-container {
    height: 400px;
    position: relative;
}

.recent-adjustments {
    margin-top: 2rem;
}

@media (max-width: 1024px) {
    .control-forms {
        grid-template-columns: 1fr;
    }
}

@media (max-width: 768px) {
    .control-form {
        padding: 1.5rem;
    }
    
    .chart-container {
        height: 300px;
    }
}
</style>

<?php require_once '../includes/footer.php'; ?>