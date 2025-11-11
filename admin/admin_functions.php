<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';

class AdminFunctions {
    
    public static function exportUsersToCSV() {
        $db = Config::getDB();
        
        $stmt = $db->query("
            SELECT 
                u.uid, u.username, u.email, u.created_at, u.last_login, u.is_active,
                w.balance_bdt, w.balance_nova, w.total_investment,
                (w.balance_nova * s.current_price) as current_value
            FROM users u
            LEFT JOIN wallets w ON u.id = w.user_id
            CROSS JOIN (SELECT current_price FROM shares ORDER BY id DESC LIMIT 1) s
            WHERE u.role = 'user'
            ORDER BY u.created_at DESC
        ");
        $users = $stmt->fetchAll();
        
        // Set headers for CSV download
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename=users_export_' . date('Y-m-d') . '.csv');
        
        $output = fopen('php://output', 'w');
        
        // Add CSV headers
        fputcsv($output, [
            'UID', 'Username', 'Email', 'BDT Balance', 'NOVA Balance', 
            'Total Investment', 'Current Value', 'Status', 'Member Since', 'Last Login'
        ]);
        
        // Add data rows
        foreach ($users as $user) {
            fputcsv($output, [
                $user['uid'],
                $user['username'],
                $user['email'],
                $user['balance_bdt'],
                $user['balance_nova'],
                $user['total_investment'],
                $user['current_value'],
                $user['is_active'] ? 'Active' : 'Inactive',
                $user['created_at'],
                $user['last_login'] ?: 'Never'
            ]);
        }
        
        fclose($output);
        exit;
    }
    
    public static function exportTransactionsToCSV($startDate = null, $endDate = null) {
        $db = Config::getDB();
        
        $query = "
            SELECT 
                t.id, u.username, u.uid, t.type, t.amount, t.nova_amount, t.price_per_nova,
                t.status, t.txn_code, t.payment_method, t.created_at, t.processed_at,
                admin.username as processed_by
            FROM transactions t
            JOIN users u ON t.user_id = u.id
            LEFT JOIN users admin ON t.processed_by = admin.id
        ";
        
        $params = [];
        if ($startDate && $endDate) {
            $query .= " WHERE DATE(t.created_at) BETWEEN ? AND ?";
            $params[] = $startDate;
            $params[] = $endDate;
        }
        
        $query .= " ORDER BY t.created_at DESC";
        
        $stmt = $db->prepare($query);
        $stmt->execute($params);
        $transactions = $stmt->fetchAll();
        
        // Set headers for CSV download
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename=transactions_export_' . date('Y-m-d') . '.csv');
        
        $output = fopen('php://output', 'w');
        
        // Add CSV headers
        fputcsv($output, [
            'ID', 'Username', 'UID', 'Type', 'Amount', 'NOVA Amount', 'Price/NOVA',
            'Status', 'Transaction Code', 'Payment Method', 'Created At', 'Processed At', 'Processed By'
        ]);
        
        // Add data rows
        foreach ($transactions as $transaction) {
            fputcsv($output, [
                $transaction['id'],
                $transaction['username'],
                $transaction['uid'],
                strtoupper($transaction['type']),
                $transaction['amount'],
                $transaction['nova_amount'],
                $transaction['price_per_nova'],
                ucfirst($transaction['status']),
                $transaction['txn_code'],
                $transaction['payment_method'],
                $transaction['created_at'],
                $transaction['processed_at'],
                $transaction['processed_by'] ?: 'System'
            ]);
        }
        
        fclose($output);
        exit;
    }
    
    public static function getSystemHealth() {
        $db = Config::getDB();
        $health = [];
        
        try {
            // Check database connection
            $stmt = $db->query("SELECT 1");
            $health['database'] = $stmt->fetch() ? 'healthy' : 'unhealthy';
        } catch (Exception $e) {
            $health['database'] = 'unhealthy';
        }
        
        // Check disk space
        $freeSpace = disk_free_space(__DIR__);
        $totalSpace = disk_total_space(__DIR__);
        $health['disk_usage'] = round((1 - ($freeSpace / $totalSpace)) * 100, 2);
        
        // Check recent errors
        $logFile = __DIR__ . '/../logs/error.log';
        $health['recent_errors'] = file_exists($logFile) ? 
            count(file($logFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES)) : 0;
        
        return $health;
    }
    
    public static function cleanupOldData($days = 30) {
        $db = Config::getDB();
        
        try {
            $db->beginTransaction();
            
            // Delete old price history (keep only last 90 days)
            $stmt = $db->prepare("DELETE FROM price_history WHERE recorded_at < DATE_SUB(NOW(), INTERVAL 90 DAY)");
            $stmt->execute();
            
            // Delete old sessions
            $stmt = $db->prepare("DELETE FROM user_sessions WHERE expires_at < NOW()");
            $stmt->execute();
            
            // Delete old admin logs (keep only last 180 days)
            $stmt = $db->prepare("DELETE FROM admin_logs WHERE date_time < DATE_SUB(NOW(), INTERVAL 180 DAY)");
            $stmt->execute();
            
            // Delete old notifications (keep only last 60 days)
            $stmt = $db->prepare("DELETE FROM notifications WHERE created_at < DATE_SUB(NOW(), INTERVAL 60 DAY)");
            $stmt->execute();
            
            $db->commit();
            return ['success' => true, 'message' => 'Data cleanup completed successfully'];
            
        } catch (Exception $e) {
            $db->rollBack();
            return ['success' => false, 'message' => 'Data cleanup failed: ' . $e->getMessage()];
        }
    }
    
    public static function generateBackup() {
        $db = Config::getDB();
        $backupFile = __DIR__ . '/../backups/backup_' . date('Y-m-d_H-i-s') . '.sql';
        $backupDir = dirname($backupFile);
        
        // Create backups directory if it doesn't exist
        if (!is_dir($backupDir)) {
            mkdir($backupDir, 0755, true);
        }
        
        try {
            // Get all table names
            $stmt = $db->query("SHOW TABLES");
            $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
            
            $backupContent = "";
            
            foreach ($tables as $table) {
                // Add table structure
                $stmt = $db->query("SHOW CREATE TABLE `$table`");
                $createTable = $stmt->fetch(PDO::FETCH_ASSOC);
                $backupContent .= $createTable['Create Table'] . ";\n\n";
                
                // Add table data
                $stmt = $db->query("SELECT * FROM `$table`");
                $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
                
                if (!empty($rows)) {
                    $columns = array_keys($rows[0]);
                    $backupContent .= "INSERT INTO `$table` (`" . implode('`, `', $columns) . "`) VALUES \n";
                    
                    $rowValues = [];
                    foreach ($rows as $row) {
                        $escapedValues = array_map(function($value) use ($db) {
                            if ($value === null) return 'NULL';
                            return $db->quote($value);
                        }, $row);
                        $rowValues[] = "(" . implode(', ', $escapedValues) . ")";
                    }
                    
                    $backupContent .= implode(",\n", $rowValues) . ";\n\n";
                }
            }
            
            // Write backup to file
            file_put_contents($backupFile, $backupContent);
            
            return [
                'success' => true, 
                'message' => 'Backup created successfully', 
                'file' => $backupFile
            ];
            
        } catch (Exception $e) {
            return [
                'success' => false, 
                'message' => 'Backup failed: ' . $e->getMessage()
            ];
        }
    }
}
?>