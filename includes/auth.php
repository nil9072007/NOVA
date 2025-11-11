<?php
require_once __DIR__ . '/config.php';

class Auth {
    
    public static function isLoggedIn() {
        return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
    }
    
    public static function isAdmin() {
        return isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin';
    }
    
    public static function requireLogin() {
        if (!self::isLoggedIn()) {
            header('Location: login.php');
            exit;
        }
    }
    
    public static function requireAdmin() {
        self::requireLogin();
        if (!self::isAdmin()) {
            header('Location: ../index.php');
            exit;
        }
    }
    
    public static function login($username, $password) {
        $db = Config::getDB();
        $stmt = $db->prepare("SELECT * FROM users WHERE username = ? AND is_active = 1");
        $stmt->execute([$username]);
        $user = $stmt->fetch();
        
        if ($user && password_verify($password, $user['password_hash'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_uid'] = $user['uid'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['user_role'] = $user['role'];
            
            // Update last login
            $stmt = $db->prepare("UPDATE users SET last_login = NOW() WHERE id = ?");
            $stmt->execute([$user['id']]);
            
            // Regenerate session ID for security
            session_regenerate_id(true);
            
            return true;
        }
        return false;
    }
    
    public static function logout() {
        $_SESSION = array();
        session_destroy();
        header('Location: login.php');
        exit;
    }
    
    public static function register($username, $password, $email) {
        $db = Config::getDB();
        
        // Check if username exists
        $stmt = $db->prepare("SELECT id FROM users WHERE username = ?");
        $stmt->execute([$username]);
        if ($stmt->fetch()) {
            return ['success' => false, 'message' => 'Username already exists'];
        }
        
        // Check if email exists
        $stmt = $db->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            return ['success' => false, 'message' => 'Email already registered'];
        }
        
        try {
            $db->beginTransaction();
            
            // Create user using NovaFunctions class
            require_once __DIR__ . '/classes/NovaFunctions.php';
            $uid = NovaFunctions::generateUID();
            $passwordHash = password_hash($password, PASSWORD_DEFAULT);
            
            $stmt = $db->prepare("INSERT INTO users (uid, username, password_hash, email) VALUES (?, ?, ?, ?)");
            $stmt->execute([$uid, $username, $passwordHash, $email]);
            $userId = $db->lastInsertId();
            
            // Create wallet
            $stmt = $db->prepare("INSERT INTO wallets (user_id) VALUES (?)");
            $stmt->execute([$userId]);
            
            // Create initial investment record
            $stmt = $db->prepare("INSERT INTO investments (user_id, amount_invested, current_value, percentage) VALUES (?, 0, 0, 0)");
            $stmt->execute([$userId]);
            
            $db->commit();
            
            return ['success' => true, 'message' => 'Registration successful! You can now login.'];
            
        } catch (Exception $e) {
            $db->rollBack();
            return ['success' => false, 'message' => 'Registration failed: ' . $e->getMessage()];
        }
    }
    
    public static function validatePassword($password) {
        $errors = [];
        if (strlen($password) < 8) {
            $errors[] = "Password must be at least 8 characters long";
        }
        if (!preg_match('/[A-Z]/', $password)) {
            $errors[] = "Password must contain at least one uppercase letter";
        }
        if (!preg_match('/[a-z]/', $password)) {
            $errors[] = "Password must contain at least one lowercase letter";
        }
        if (!preg_match('/[0-9]/', $password)) {
            $errors[] = "Password must contain at least one number";
        }
        if (!preg_match('/[!@#$%^&*(),.?":{}|<>]/', $password)) {
            $errors[] = "Password must contain at least one special character";
        }
        return $errors;
    }
}
?>