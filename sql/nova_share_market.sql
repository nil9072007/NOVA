SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET time_zone = "+06:00";

CREATE DATABASE IF NOT EXISTS `nova_share_market` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `nova_share_market`;

-- Users table with enhanced security and profile fields
CREATE TABLE `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `uid` varchar(20) NOT NULL UNIQUE,
  `username` varchar(50) NOT NULL UNIQUE,
  `password_hash` varchar(255) NOT NULL,
  `email` varchar(100) NOT NULL,
  `full_name` varchar(100) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `last_login` datetime DEFAULT NULL,
  `role` enum('user','admin','moderator') DEFAULT 'user',
  `is_active` tinyint(1) DEFAULT 1,
  `is_verified` tinyint(1) DEFAULT 0,
  `verification_token` varchar(100) DEFAULT NULL,
  `reset_token` varchar(100) DEFAULT NULL,
  `reset_expires` datetime DEFAULT NULL,
  `login_attempts` int(11) DEFAULT 0,
  `locked_until` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  INDEX `idx_users_uid` (`uid`),
  INDEX `idx_users_username` (`username`),
  INDEX `idx_users_email` (`email`),
  INDEX `idx_users_role` (`role`),
  INDEX `idx_users_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Wallets table with enhanced tracking
CREATE TABLE `wallets` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `balance_bdt` decimal(15,2) NOT NULL DEFAULT 0.00,
  `balance_nova` decimal(15,8) NOT NULL DEFAULT 0.00000000,
  `total_investment` decimal(15,2) NOT NULL DEFAULT 0.00,
  `total_withdrawn` decimal(15,2) NOT NULL DEFAULT 0.00,
  `total_deposited` decimal(15,2) NOT NULL DEFAULT 0.00,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_user_wallet` (`user_id`),
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  INDEX `idx_wallets_user` (`user_id`),
  INDEX `idx_wallets_balance` (`balance_bdt`),
  INDEX `idx_wallets_nova` (`balance_nova`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Enhanced transactions table with better tracking
CREATE TABLE `transactions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `type` enum('deposit','withdraw','buy','sell','dividend','fee') NOT NULL,
  `amount` decimal(15,2) NOT NULL,
  `nova_amount` decimal(15,8) DEFAULT 0.00000000,
  `price_per_nova` decimal(15,2) DEFAULT NULL,
  `status` enum('pending','completed','rejected','cancelled') DEFAULT 'pending',
  `txn_code` varchar(100) DEFAULT NULL,
  `payment_method` varchar(50) DEFAULT NULL,
  `account_number` varchar(100) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `admin_notes` text DEFAULT NULL,
  `processed_by` int(11) DEFAULT NULL,
  `processed_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`processed_by`) REFERENCES `users`(`id`) ON DELETE SET NULL,
  INDEX `idx_transactions_user` (`user_id`),
  INDEX `idx_transactions_type` (`type`),
  INDEX `idx_transactions_status` (`status`),
  INDEX `idx_transactions_created` (`created_at`),
  INDEX `idx_transactions_txn_code` (`txn_code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Market data with historical tracking
CREATE TABLE `shares` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `current_price` decimal(15,2) NOT NULL,
  `previous_price` decimal(15,2) DEFAULT NULL,
  `price_change` decimal(10,2) DEFAULT 0.00,
  `price_change_percent` decimal(8,4) DEFAULT 0.0000,
  `total_market_cap` decimal(15,2) NOT NULL,
  `total_shares` int(11) NOT NULL DEFAULT 100,
  `shares_in_circulation` decimal(15,8) NOT NULL DEFAULT 100.00000000,
  `daily_volume` decimal(15,2) DEFAULT 0.00,
  `daily_high` decimal(15,2) DEFAULT NULL,
  `daily_low` decimal(15,2) DEFAULT NULL,
  `last_update` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `updated_by` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`),
  FOREIGN KEY (`updated_by`) REFERENCES `users`(`id`) ON DELETE SET NULL,
  INDEX `idx_shares_price` (`current_price`),
  INDEX `idx_shares_market_cap` (`total_market_cap`),
  INDEX `idx_shares_last_update` (`last_update`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Price history for charts and analytics
CREATE TABLE `price_history` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `price` decimal(15,2) NOT NULL,
  `market_cap` decimal(15,2) NOT NULL,
  `volume` decimal(15,2) DEFAULT 0.00,
  `recorded_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_price_history_date` (`recorded_at`),
  INDEX `idx_price_history_price` (`price`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Enhanced investments table with portfolio tracking
CREATE TABLE `investments` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `amount_invested` decimal(15,2) NOT NULL,
  `current_value` decimal(15,2) NOT NULL,
  `percentage` decimal(8,6) NOT NULL,
  `total_profit_loss` decimal(15,2) DEFAULT 0.00,
  `total_profit_loss_percent` decimal(8,4) DEFAULT 0.0000,
  `last_updated` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  UNIQUE KEY `unique_user_investment` (`user_id`),
  INDEX `idx_investments_user` (`user_id`),
  INDEX `idx_investments_value` (`current_value`),
  INDEX `idx_investments_profit` (`total_profit_loss`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Enhanced sell requests with better tracking
CREATE TABLE `sell_requests` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `nova_amount` decimal(15,8) NOT NULL,
  `expected_amount` decimal(15,2) NOT NULL,
  `current_price` decimal(15,2) NOT NULL,
  `approved_amount` decimal(15,2) DEFAULT NULL,
  `approved_by` int(11) DEFAULT NULL,
  `approved_at` datetime DEFAULT NULL,
  `pdf_path` varchar(255) DEFAULT NULL,
  `form_link` varchar(500) DEFAULT NULL,
  `qr_code` varchar(500) DEFAULT NULL,
  `status` enum('pending','approved','rejected','completed','cancelled') DEFAULT 'pending',
  `reason` text DEFAULT NULL,
  `admin_notes` text DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`approved_by`) REFERENCES `users`(`id`) ON DELETE SET NULL,
  INDEX `idx_sell_requests_user` (`user_id`),
  INDEX `idx_sell_requests_status` (`status`),
  INDEX `idx_sell_requests_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Enhanced admin logs with better categorization
CREATE TABLE `admin_logs` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `admin_id` int(11) NOT NULL,
  `action_type` enum('user_management','transaction','market','system','security','report') NOT NULL,
  `action` varchar(255) NOT NULL,
  `details` text DEFAULT NULL,
  `reason` text DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `date_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  FOREIGN KEY (`admin_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  INDEX `idx_admin_logs_admin` (`admin_id`),
  INDEX `idx_admin_logs_type` (`action_type`),
  INDEX `idx_admin_logs_date` (`date_time`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Enhanced announcements with scheduling
CREATE TABLE `announcements` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL,
  `message` text NOT NULL,
  `type` enum('info','warning','success','error','maintenance') DEFAULT 'info',
  `priority` enum('low','medium','high','critical') DEFAULT 'medium',
  `is_active` tinyint(1) DEFAULT 1,
  `start_date` datetime DEFAULT CURRENT_TIMESTAMP,
  `end_date` datetime DEFAULT NULL,
  `created_by` int(11) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  FOREIGN KEY (`created_by`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  INDEX `idx_announcements_active` (`is_active`),
  INDEX `idx_announcements_dates` (`start_date`, `end_date`),
  INDEX `idx_announcements_priority` (`priority`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- System settings table
CREATE TABLE `system_settings` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `setting_key` varchar(100) NOT NULL UNIQUE,
  `setting_value` text NOT NULL,
  `setting_type` enum('string','number','boolean','json') DEFAULT 'string',
  `description` text DEFAULT NULL,
  `is_public` tinyint(1) DEFAULT 0,
  `updated_by` int(11) DEFAULT NULL,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  FOREIGN KEY (`updated_by`) REFERENCES `users`(`id`) ON DELETE SET NULL,
  INDEX `idx_settings_key` (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- User sessions for better security tracking
CREATE TABLE `user_sessions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `session_token` varchar(255) NOT NULL,
  `ip_address` varchar(45) NOT NULL,
  `user_agent` text DEFAULT NULL,
  `last_activity` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `expires_at` datetime NOT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  PRIMARY KEY (`id`),
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  INDEX `idx_sessions_user` (`user_id`),
  INDEX `idx_sessions_token` (`session_token`),
  INDEX `idx_sessions_expires` (`expires_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Audit logs for critical operations
CREATE TABLE `audit_logs` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) DEFAULT NULL,
  `action` varchar(255) NOT NULL,
  `table_name` varchar(100) DEFAULT NULL,
  `record_id` int(11) DEFAULT NULL,
  `old_values` json DEFAULT NULL,
  `new_values` json DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL,
  INDEX `idx_audit_user` (`user_id`),
  INDEX `idx_audit_action` (`action`),
  INDEX `idx_audit_table` (`table_name`),
  INDEX `idx_audit_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Payment methods configuration
CREATE TABLE `payment_methods` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(50) NOT NULL,
  `type` enum('bank','mobile','crypto','card') NOT NULL,
  `account_name` varchar(100) DEFAULT NULL,
  `account_number` varchar(100) DEFAULT NULL,
  `instructions` text DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `min_amount` decimal(10,2) DEFAULT 0.00,
  `max_amount` decimal(15,2) DEFAULT 1000000.00,
  `processing_fee` decimal(5,2) DEFAULT 0.00,
  `processing_time` varchar(50) DEFAULT 'Instant',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_payment_methods_active` (`is_active`),
  INDEX `idx_payment_methods_type` (`type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- User notifications
CREATE TABLE `notifications` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `message` text NOT NULL,
  `type` enum('transaction','market','system','security','promo') DEFAULT 'system',
  `is_read` tinyint(1) DEFAULT 0,
  `action_url` varchar(500) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `read_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  INDEX `idx_notifications_user` (`user_id`),
  INDEX `idx_notifications_read` (`is_read`),
  INDEX `idx_notifications_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =============================================================================
-- INSERT INITIAL DATA
-- =============================================================================

-- Insert admin user (password: Admin123!)
INSERT INTO `users` (`uid`, `username`, `password_hash`, `email`, `full_name`, `role`, `is_verified`) VALUES 
('ADMIN001', 'admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin@novashare.com', 'System Administrator', 'admin', 1);

-- Insert initial market data
INSERT INTO `shares` (`current_price`, `previous_price`, `price_change`, `price_change_percent`, `total_market_cap`, `total_shares`, `shares_in_circulation`, `daily_high`, `daily_low`, `updated_by`) VALUES 
(1500.00, 1500.00, 0.00, 0.0000, 150000.00, 100, 100.00000000, 1500.00, 1500.00, 1);

-- Insert initial price history
INSERT INTO `price_history` (`price`, `market_cap`, `volume`) VALUES 
(1500.00, 150000.00, 0.00);

-- Insert system settings
INSERT INTO `system_settings` (`setting_key`, `setting_value`, `setting_type`, `description`, `is_public`) VALUES 
('platform_name', 'NOVA Share Market', 'string', 'Name of the trading platform', 1),
('platform_currency', 'BDT', 'string', 'Default currency for the platform', 1),
('min_deposit_amount', '100.00', 'number', 'Minimum deposit amount', 1),
('min_withdraw_amount', '100.00', 'number', 'Minimum withdrawal amount', 1),
('min_trade_amount', '100.00', 'number', 'Minimum trade amount', 1),
('trade_fee_percent', '0.50', 'number', 'Transaction fee percentage', 1),
('auto_approve_deposits', '0', 'boolean', 'Automatically approve deposits', 0),
('maintenance_mode', '0', 'boolean', 'Platform maintenance status', 1),
('contact_email', 'support@novashare.com', 'string', 'Support email address', 1),
('version', '1.0.0', 'string', 'Platform version', 1);

-- Insert payment methods
INSERT INTO `payment_methods` (`name`, `type`, `account_name`, `account_number`, `instructions`, `min_amount`, `max_amount`, `processing_fee`, `processing_time`) VALUES 
('bKash', 'mobile', 'NOVA Share Market', '01XXXXXXXXX', 'Send money to this number and include transaction ID in notes', 100.00, 50000.00, 0.00, 'Instant'),
('Nagad', 'mobile', 'NOVA Share Market', '01XXXXXXXXX', 'Send money to this number and include transaction ID in notes', 100.00, 50000.00, 0.00, 'Instant'),
('Rocket', 'mobile', 'NOVA Share Market', '01XXXXXXXXX', 'Send money to this number and include transaction ID in notes', 100.00, 50000.00, 0.00, 'Instant'),
('Bank Transfer', 'bank', 'NOVA Share Market', '1234567890123', 'Transfer to this account and include your UID in reference', 500.00, 1000000.00, 10.00, '1-2 Business Days'),
('Binance Pay', 'crypto', 'NOVA Wallet', '0x742d35Cc6634C0532925a3b8D', 'Send USDT (BEP20) to this address', 500.00, 50000.00, 1.50, '15-30 Minutes');

-- Insert welcome announcement
INSERT INTO `announcements` (`title`, `message`, `type`, `priority`, `created_by`) VALUES 
('Welcome to NOVA Share Market', 'Welcome to our virtual trading platform! Start your investment journey today with NOVA coins. The platform is now live and ready for trading.', 'info', 'medium', 1),
('System Maintenance Notice', 'The platform will undergo scheduled maintenance on Saturday from 2:00 AM to 4:00 AM. Trading will be temporarily unavailable during this period.', 'warning', 'medium', 1),
('New Feature: Portfolio Reports', 'You can now generate detailed portfolio reports in PDF format from your account page. This includes your investment summary and transaction history.', 'success', 'low', 1);

-- Create admin wallet
INSERT INTO `wallets` (`user_id`, `balance_bdt`, `balance_nova`, `total_investment`) VALUES 
(1, 100000.00, 0.00000000, 0.00);

-- Insert initial admin log
INSERT INTO `admin_logs` (`admin_id`, `action_type`, `action`, `details`, `reason`, `ip_address`) VALUES 
(1, 'system', 'SYSTEM_INITIALIZED', 'Platform database and initial data created', 'Initial system setup', '127.0.0.1');

-- =============================================================================
-- CREATE TRIGGERS FOR AUTOMATED OPERATIONS
-- =============================================================================

-- Trigger to update price change when share price changes
DELIMITER $$
CREATE TRIGGER `trg_share_price_update` 
BEFORE UPDATE ON `shares`
FOR EACH ROW
BEGIN
    IF NEW.current_price != OLD.current_price THEN
        SET NEW.previous_price = OLD.current_price;
        SET NEW.price_change = NEW.current_price - OLD.current_price;
        SET NEW.price_change_percent = ((NEW.current_price - OLD.current_price) / OLD.current_price) * 100;
        
        -- Update daily high/low
        IF NEW.daily_high IS NULL OR NEW.current_price > NEW.daily_high THEN
            SET NEW.daily_high = NEW.current_price;
        END IF;
        IF NEW.daily_low IS NULL OR NEW.current_price < NEW.daily_low THEN
            SET NEW.daily_low = NEW.current_price;
        END IF;
        
        -- Insert into price history every significant change (more than 0.1%)
        IF ABS(NEW.price_change_percent) > 0.1 THEN
            INSERT INTO `price_history` (`price`, `market_cap`, `volume`) 
            VALUES (NEW.current_price, NEW.total_market_cap, NEW.daily_volume);
        END IF;
    END IF;
END$$
DELIMITER ;

-- Trigger to update user's last login
DELIMITER $$
CREATE TRIGGER `trg_user_last_login` 
BEFORE UPDATE ON `users`
FOR EACH ROW
BEGIN
    IF NEW.last_login IS NOT NULL AND (OLD.last_login IS NULL OR NEW.last_login > OLD.last_login) THEN
        SET NEW.login_attempts = 0; -- Reset login attempts on successful login
        SET NEW.locked_until = NULL;
    END IF;
END$$
DELIMITER ;

-- Trigger to audit user changes
DELIMITER $$
CREATE TRIGGER `trg_audit_user_changes` 
AFTER UPDATE ON `users`
FOR EACH ROW
BEGIN
    IF OLD.role != NEW.role OR OLD.is_active != NEW.is_active THEN
        INSERT INTO `audit_logs` (`user_id`, `action`, `table_name`, `record_id`, `old_values`, `new_values`)
        VALUES (
            NEW.id, 
            'USER_UPDATED', 
            'users', 
            NEW.id,
            JSON_OBJECT('role', OLD.role, 'is_active', OLD.is_active),
            JSON_OBJECT('role', NEW.role, 'is_active', NEW.is_active)
        );
    END IF;
END$$
DELIMITER ;

-- Trigger to update investment record after wallet changes
DELIMITER $$
CREATE TRIGGER `trg_update_investment` 
AFTER UPDATE ON `wallets`
FOR EACH ROW
BEGIN
    DECLARE current_nova_price DECIMAL(15,2);
    DECLARE current_value DECIMAL(15,2);
    DECLARE profit_loss DECIMAL(15,2);
    DECLARE profit_loss_percent DECIMAL(8,4);
    DECLARE ownership_percent DECIMAL(8,6);
    
    -- Get current NOVA price
    SELECT current_price INTO current_nova_price FROM shares ORDER BY id DESC LIMIT 1;
    
    -- Calculate current portfolio value
    SET current_value = NEW.balance_nova * current_nova_price;
    
    -- Calculate profit/loss
    SET profit_loss = current_value - NEW.total_investment;
    SET profit_loss_percent = CASE 
        WHEN NEW.total_investment > 0 THEN (profit_loss / NEW.total_investment) * 100 
        ELSE 0 
    END;
    
    -- Calculate ownership percentage (total supply is 100 NOVA)
    SET ownership_percent = (NEW.balance_nova / 100) * 100;
    
    -- Update or insert investment record
    INSERT INTO `investments` (`user_id`, `amount_invested`, `current_value`, `percentage`, `total_profit_loss`, `total_profit_loss_percent`)
    VALUES (NEW.user_id, NEW.total_investment, current_value, ownership_percent, profit_loss, profit_loss_percent)
    ON DUPLICATE KEY UPDATE 
        amount_invested = NEW.total_investment,
        current_value = current_value,
        percentage = ownership_percent,
        total_profit_loss = profit_loss,
        total_profit_loss_percent = profit_loss_percent,
        last_updated = CURRENT_TIMESTAMP;
END$$
DELIMITER ;

-- =============================================================================
-- CREATE STORED PROCEDURES FOR COMMON OPERATIONS
-- =============================================================================

-- Procedure to process buy transactions
DELIMITER $$
CREATE PROCEDURE `ProcessBuyTransaction`(
    IN p_user_id INT,
    IN p_amount DECIMAL(15,2),
    OUT p_nova_amount DECIMAL(15,8),
    OUT p_new_price DECIMAL(15,2),
    OUT p_success TINYINT,
    OUT p_message VARCHAR(255)
)
BEGIN
    DECLARE v_current_price DECIMAL(15,2);
    DECLARE v_current_market_cap DECIMAL(15,2);
    DECLARE v_user_balance DECIMAL(15,2);
    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        SET p_success = 0;
        SET p_message = 'Transaction failed due to system error';
    END;
    
    START TRANSACTION;
    
    -- Check user balance
    SELECT balance_bdt INTO v_user_balance FROM wallets WHERE user_id = p_user_id FOR UPDATE;
    IF v_user_balance < p_amount THEN
        SET p_success = 0;
        SET p_message = 'Insufficient BDT balance';
        ROLLBACK;
    ELSEIF p_amount < 100 THEN
        SET p_success = 0;
        SET p_message = 'Minimum purchase amount is ৳ 100';
        ROLLBACK;
    ELSE
        -- Get current market data
        SELECT current_price, total_market_cap 
        INTO v_current_price, v_current_market_cap 
        FROM shares ORDER BY id DESC LIMIT 1 FOR UPDATE;
        
        -- Calculate NOVA amount
        SET p_nova_amount = p_amount / v_current_price;
        
        -- Update market cap and calculate new price
        SET v_current_market_cap = v_current_market_cap + p_amount;
        SET p_new_price = v_current_market_cap / 100;
        
        -- Update shares table
        UPDATE shares SET current_price = p_new_price, total_market_cap = v_current_market_cap WHERE id = (SELECT id FROM shares ORDER BY id DESC LIMIT 1);
        
        -- Update user wallet
        UPDATE wallets 
        SET balance_bdt = balance_bdt - p_amount,
            balance_nova = balance_nova + p_nova_amount,
            total_investment = total_investment + p_amount
        WHERE user_id = p_user_id;
        
        -- Record transaction
        INSERT INTO `transactions` (`user_id`, `type`, `amount`, `nova_amount`, `price_per_nova`, `status`)
        VALUES (p_user_id, 'buy', p_amount, p_nova_amount, v_current_price, 'completed');
        
        SET p_success = 1;
        SET p_message = CONCAT('Successfully bought ', FORMAT(p_nova_amount, 6), ' NOVA');
        COMMIT;
    END IF;
END$$
DELIMITER ;

-- Procedure to get user portfolio summary
DELIMITER $$
CREATE PROCEDURE `GetUserPortfolio`(IN p_user_id INT)
BEGIN
    SELECT 
        u.uid,
        u.username,
        u.full_name,
        w.balance_bdt,
        w.balance_nova,
        w.total_investment,
        w.total_withdrawn,
        w.total_deposited,
        s.current_price,
        (w.balance_nova * s.current_price) as current_value,
        (w.balance_nova * s.current_price - w.total_investment) as profit_loss,
        CASE 
            WHEN w.total_investment > 0 THEN ((w.balance_nova * s.current_price - w.total_investment) / w.total_investment) * 100 
            ELSE 0 
        END as profit_loss_percent,
        (w.balance_nova / 100) * 100 as percentage_owned,
        s.total_market_cap
    FROM users u
    JOIN wallets w ON u.id = w.user_id
    CROSS JOIN (SELECT current_price, total_market_cap FROM shares ORDER BY id DESC LIMIT 1) s
    WHERE u.id = p_user_id;
END$$
DELIMITER ;

-- Procedure to get system statistics
DELIMITER $$
CREATE PROCEDURE `GetSystemStatistics`()
BEGIN
    SELECT 
        (SELECT COUNT(*) FROM users WHERE role = 'user' AND is_active = 1) as total_users,
        (SELECT COUNT(*) FROM users WHERE role = 'user' AND is_active = 1 AND DATE(created_at) = CURDATE()) as new_users_today,
        (SELECT total_market_cap FROM shares ORDER BY id DESC LIMIT 1) as market_cap,
        (SELECT current_price FROM shares ORDER BY id DESC LIMIT 1) as current_price,
        (SELECT SUM(balance_bdt) FROM wallets) as total_bdt_in_system,
        (SELECT SUM(balance_nova) FROM wallets) as total_nova_owned,
        (SELECT COUNT(*) FROM transactions WHERE status = 'pending') as pending_transactions,
        (SELECT COUNT(*) FROM sell_requests WHERE status = 'pending') as pending_sell_requests,
        (SELECT SUM(amount) FROM transactions WHERE type = 'deposit' AND status = 'completed' AND DATE(created_at) = CURDATE()) as deposits_today,
        (SELECT SUM(amount) FROM transactions WHERE type = 'withdraw' AND status = 'completed' AND DATE(created_at) = CURDATE()) as withdrawals_today;
END$$
DELIMITER ;

-- =============================================================================
-- CREATE VIEWS FOR REPORTING
-- =============================================================================

-- View for user portfolio summary
CREATE VIEW `user_portfolio_summary` AS
SELECT 
    u.id as user_id,
    u.uid,
    u.username,
    u.full_name,
    u.email,
    w.balance_bdt,
    w.balance_nova,
    w.total_investment,
    w.total_withdrawn,
    w.total_deposited,
    s.current_price,
    (w.balance_nova * s.current_price) as current_value,
    (w.balance_nova * s.current_price - w.total_investment) as profit_loss,
    CASE 
        WHEN w.total_investment > 0 THEN ((w.balance_nova * s.current_price - w.total_investment) / w.total_investment) * 100 
        ELSE 0 
    END as profit_loss_percent,
    (w.balance_nova / 100) * 100 as percentage_owned,
    u.created_at as member_since,
    u.last_login
FROM users u
JOIN wallets w ON u.id = w.user_id
CROSS JOIN (SELECT current_price FROM shares ORDER BY id DESC LIMIT 1) s
WHERE u.role = 'user' AND u.is_active = 1;

-- View for top investors
CREATE VIEW `top_investors` AS
SELECT 
    ups.user_id,
    ups.uid,
    ups.username,
    ups.balance_nova,
    ups.total_investment,
    ups.current_value,
    ups.profit_loss,
    ups.profit_loss_percent,
    ups.percentage_owned,
    RANK() OVER (ORDER BY ups.current_value DESC) as rank
FROM user_portfolio_summary ups
ORDER BY ups.current_value DESC;

-- View for transaction summary
CREATE VIEW `transaction_summary` AS
SELECT 
    t.*,
    u.username,
    u.uid,
    CASE 
        WHEN t.type = 'buy' THEN 'primary'
        WHEN t.type = 'sell' THEN 'warning'
        WHEN t.type = 'deposit' THEN 'success'
        WHEN t.type = 'withdraw' THEN 'danger'
        ELSE 'info'
    END as type_class,
    DATE(t.created_at) as transaction_date
FROM transactions t
JOIN users u ON t.user_id = u.id
ORDER BY t.created_at DESC;

-- View for daily market summary
CREATE VIEW `daily_market_summary` AS
SELECT 
    DATE(recorded_at) as summary_date,
    COUNT(*) as price_updates,
    MIN(price) as low_price,
    MAX(price) as high_price,
    AVG(price) as avg_price,
    SUM(volume) as total_volume,
    FIRST_VALUE(price) OVER (PARTITION BY DATE(recorded_at) ORDER BY recorded_at) as open_price,
    LAST_VALUE(price) OVER (PARTITION BY DATE(recorded_at) ORDER BY recorded_at) as close_price
FROM price_history
GROUP BY DATE(recorded_at)
ORDER BY summary_date DESC;

-- =============================================================================
-- CREATE INDEXES FOR PERFORMANCE
-- =============================================================================

-- Additional indexes for better performance
CREATE INDEX idx_transactions_composite ON transactions(user_id, type, status, created_at);
CREATE INDEX idx_wallets_composite ON wallets(user_id, balance_bdt, balance_nova);
CREATE INDEX idx_users_composite ON users(role, is_active, created_at);
CREATE INDEX idx_price_history_composite ON price_history(recorded_at, price);
CREATE INDEX idx_sell_requests_composite ON sell_requests(user_id, status, created_at);

-- Full-text search indexes
CREATE FULLTEXT INDEX ft_announcements_search ON announcements(title, message);
CREATE FULLTEXT INDEX ft_users_search ON users(username, email, full_name);

-- =============================================================================
-- SET FOREIGN KEY CHECKS AND COMMIT
-- =============================================================================

SET FOREIGN_KEY_CHECKS = 1;
COMMIT;

-- Display completion message
SELECT 'NOVA Share Market Database Successfully Created and Initialized' as completion_message;