<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/classes/NovaFunctions.php';

// This file now mainly serves as a bridge and can contain additional helper functions

function getMarketData() {
    return NovaFunctions::getCurrentPrice();
}

function getUserPortfolio($userId) {
    return NovaFunctions::getUserPortfolio($userId);
}

function getTopInvestors($limit = 10) {
    return NovaFunctions::getTopInvestors($limit);
}

function formatCurrency($amount) {
    return NovaFunctions::formatCurrency($amount);
}

function formatNova($amount) {
    return NovaFunctions::formatNova($amount);
}

// Additional helper functions can be added here
function sanitizeOutput($data) {
    return htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
}

function redirect($url) {
    header("Location: $url");
    exit;
}

function isAjaxRequest() {
    return !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest';
}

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
        $stmt = $db->prepare("
            SELECT u.username, u.uid, w.balance_nova, w.total_investment,
                   (w.balance_nova * s.current_price) as current_value
            FROM wallets w 
            JOIN users u ON w.user_id = u.id 
            CROSS JOIN (SELECT current_price FROM shares ORDER BY id DESC LIMIT 1) s
            WHERE u.role = 'user'
            ORDER BY w.balance_nova DESC 
            LIMIT ?
        ");
        $stmt->execute([$limit]);
        return $stmt->fetchAll();
    }
    
    public static function formatCurrency($amount) {
        return '৳ ' . number_format($amount, 2);
    }
    
    public static function formatNova($amount) {
        return number_format($amount, 6) . ' NOVA';
    }
}
?>