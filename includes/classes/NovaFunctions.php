<?php
class NovaFunctions {
    
    public static function generateUID() {
        $db = Config::getDB();
        do {
            $uid = 'USER' . str_pad(mt_rand(1, 99999), 5, '0', STR_PAD_LEFT);
            $stmt = $db->prepare("SELECT id FROM users WHERE uid = ?");
            $stmt->execute([$uid]);
        } while ($stmt->fetch());
        return $uid;
    }
    
    public static function getCurrentPrice() {
        $db = Config::getDB();
        $stmt = $db->query("SELECT current_price, total_market_cap FROM shares ORDER BY id DESC LIMIT 1");
        return $stmt->fetch();
    }
    
    public static function calculateNovaAmount($bdtAmount, $currentPrice) {
        return $bdtAmount / $currentPrice;
    }
    
    public static function updateMarketCap($additionalAmount) {
        $db = Config::getDB();
        $stmt = $db->query("SELECT total_market_cap FROM shares ORDER BY id DESC LIMIT 1");
        $current = $stmt->fetch();
        $newMarketCap = $current['total_market_cap'] + $additionalAmount;
        $newPrice = $newMarketCap / 100;
        
        $stmt = $db->prepare("UPDATE shares SET current_price = ?, total_market_cap = ?, last_update = NOW()");
        $stmt->execute([$newPrice, $newMarketCap]);
        
        return $newPrice;
    }
    
    public static function getUserPortfolio($userId) {
        $db = Config::getDB();
        
        // Get wallet
        $stmt = $db->prepare("SELECT * FROM wallets WHERE user_id = ?");
        $stmt->execute([$userId]);
        $wallet = $stmt->fetch();
        
        if (!$wallet) {
            // Create wallet if it doesn't exist
            $stmt = $db->prepare("INSERT INTO wallets (user_id) VALUES (?)");
            $stmt->execute([$userId]);
            $wallet = ['balance_bdt' => 0, 'balance_nova' => 0, 'total_investment' => 0];
        }
        
        // Get current market data
        $market = self::getCurrentPrice();
        
        // Calculate portfolio value
        $currentValue = $wallet['balance_nova'] * $market['current_price'];
        $profitLoss = $currentValue - $wallet['total_investment'];
        $profitLossPercent = $wallet['total_investment'] > 0 ? ($profitLoss / $wallet['total_investment']) * 100 : 0;
        
        // Calculate percentage of total NOVA
        $totalNova = 100; // Fixed supply
        $percentageOwned = ($wallet['balance_nova'] / $totalNova) * 100;
        
        return [
            'wallet' => $wallet,
            'current_value' => $currentValue,
            'profit_loss' => $profitLoss,
            'profit_loss_percent' => $profitLossPercent,
            'percentage_owned' => $percentageOwned,
            'current_price' => $market['current_price'],
            'market_cap' => $market['total_market_cap']
        ];
    }
    
    public static function logAdminAction($adminId, $action, $reason = '') {
        $db = Config::getDB();
        $stmt = $db->prepare("INSERT INTO admin_logs (admin_id, action, reason) VALUES (?, ?, ?)");
        $stmt->execute([$adminId, $action, $reason]);
    }
    
    public static function getTopInvestors($limit = 10) {
        $db = Config::getDB();
        
        // Fix for MariaDB: Use integer directly in query instead of parameter binding for LIMIT
        $limit = (int)$limit;
        $stmt = $db->prepare("
            SELECT u.username, u.uid, w.balance_nova, w.total_investment,
                   (w.balance_nova * s.current_price) as current_value
            FROM wallets w 
            JOIN users u ON w.user_id = u.id 
            CROSS JOIN (SELECT current_price FROM shares ORDER BY id DESC LIMIT 1) s
            WHERE u.role = 'user' AND u.is_active = 1
            ORDER BY w.balance_nova DESC 
            LIMIT " . $limit
        );
        $stmt->execute();
        return $stmt->fetchAll();
    }
    
    public static function formatCurrency($amount) {
        return '৳ ' . number_format($amount, 2);
    }
    
    public static function formatNova($amount) {
        return number_format($amount, 6) . ' NOVA';
    }
    
    public static function getTotalInvestors() {
        $db = Config::getDB();
        $stmt = $db->query("SELECT COUNT(DISTINCT user_id) as total_investors FROM investments");
        $result = $stmt->fetch();
        return $result ? $result['total_investors'] : 0;
    }
    
    public static function getLatestTransactions($limit = 10) {
        $db = Config::getDB();
        $limit = (int)$limit;
        $stmt = $db->prepare("
            SELECT t.*, u.username 
            FROM transactions t 
            JOIN users u ON t.user_id = u.id 
            WHERE t.type IN ('buy', 'sell') AND t.status = 'completed'
            ORDER BY t.created_at DESC 
            LIMIT " . $limit
        );
        $stmt->execute();
        return $stmt->fetchAll();
    }
    
    public static function getWalletTransactions($userId, $limit = 20) {
        $db = Config::getDB();
        $limit = (int)$limit;
        $stmt = $db->prepare("
            SELECT * FROM transactions 
            WHERE user_id = ? AND type IN ('deposit', 'withdraw')
            ORDER BY created_at DESC 
            LIMIT " . $limit
        );
        $stmt->execute([$userId]);
        return $stmt->fetchAll();
    }
    
    public static function getUserTransactions($userId, $limit = 20) {
        $db = Config::getDB();
        $limit = (int)$limit;
        $stmt = $db->prepare("
            SELECT * FROM transactions 
            WHERE user_id = ? 
            ORDER BY created_at DESC 
            LIMIT " . $limit
        );
        $stmt->execute([$userId]);
        return $stmt->fetchAll();
    }
}
?>