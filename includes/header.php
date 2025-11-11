<?php
// Start session only if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/auth.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NOVA Share Market - <?php echo $pageTitle ?? 'Virtual Trading Platform'; ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@400;500;700;900&family=Exo+2:wght@300;400;500;600&display=swap" rel="stylesheet">
</head>
<body>
    <div class="container">
        <header class="main-header">
            <div class="header-content">
                <div class="logo">
                    <h1 class="glow-text">🌌 NOVA SHARE</h1>
                    <span class="tagline">Virtual Trading Platform</span>
                </div>
                
                <nav class="main-nav">
                    <ul>
                        <li><a href="index.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'index.php' ? 'active' : ''; ?>">🏠 Portfolio</a></li>
                        <li><a href="market.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'market.php' ? 'active' : ''; ?>">💹 Market</a></li>
                        <li><a href="account.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'account.php' ? 'active' : ''; ?>">👤 Account</a></li>
                        <li><a href="wallet.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'wallet.php' ? 'active' : ''; ?>">💳 Wallet</a></li>
                        <?php if (Auth::isAdmin()): ?>
                            <li><a href="admin/index.php" class="nav-link admin-link">⚙️ Admin</a></li>
                        <?php endif; ?>
                        <?php if (Auth::isLoggedIn()): ?>
                            <li><a href="logout.php" class="nav-link logout-link">🚪 Logout</a></li>
                        <?php else: ?>
                            <li><a href="login.php" class="nav-link">🔑 Login</a></li>
                        <?php endif; ?>
                    </ul>
                </nav>
                
                <?php if (Auth::isLoggedIn()): ?>
                <div class="user-info">
                    <span class="user-welcome">Welcome, <strong><?php echo $_SESSION['username']; ?></strong></span>
                    <span class="user-uid">UID: <?php echo $_SESSION['user_uid']; ?></span>
                </div>
                <?php endif; ?>
            </div>
        </header>

        <?php
        // Display announcements
        if (Auth::isLoggedIn() && basename($_SERVER['PHP_SELF']) == 'index.php') {
            $db = Config::getDB();
            $stmt = $db->query("SELECT a.title, a.message FROM announcements a WHERE a.is_active = 1 ORDER BY a.created_at DESC LIMIT 1");
            $announcement = $stmt->fetch();
            
            if ($announcement) {
                echo '<div class="announcement-banner glow-border">';
                echo '<div class="announcement-content">';
                echo '<h4>📢 ' . Config::sanitize($announcement['title']) . '</h4>';
                echo '<p>' . Config::sanitize($announcement['message']) . '</p>';
                echo '</div>';
                echo '</div>';
            }
        }
        ?>

        <main class="main-content">