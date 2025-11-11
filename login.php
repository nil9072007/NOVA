<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/auth.php';

if (Auth::isLoggedIn()) {
    header('Location: index.php');
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = Config::sanitize($_POST['username']);
    $password = $_POST['password'];
    
    if (Auth::login($username, $password)) {
        header('Location: index.php');
        exit;
    } else {
        $error = 'Invalid username or password';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NOVA Share Market - Login</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@400;500;700;900&family=Exo+2:wght@300;400;500;600&display=swap" rel="stylesheet">
</head>
<body class="auth-body">
    <div class="auth-container">
        <div class="auth-card neon-card">
            <div class="auth-header">
                <h1 class="glow-text">🌌 NOVA SHARE</h1>
                <p class="auth-subtitle">Virtual Trading Platform</p>
            </div>

            <?php if ($error): ?>
            <div class="alert alert-error">
                <?php echo $error; ?>
            </div>
            <?php endif; ?>

            <form method="POST" class="auth-form">
                <input type="hidden" name="csrf_token" value="<?php echo Config::generateCSRFToken(); ?>">
                
                <div class="form-group">
                    <label for="username">Username</label>
                    <input type="text" id="username" name="username" required class="neon-input" placeholder="Enter your username" value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>">
                </div>

                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" required class="neon-input" placeholder="Enter your password">
                </div>

                <button type="submit" class="btn btn-primary glow-button btn-full">🔑 Login</button>
            </form>

            <div class="auth-footer">
                <p>Don't have an account? <a href="register.php" class="auth-link">Register here</a></p>
                <p><strong>Demo Admin:</strong> admin / Admin123!</p>
            </div>
        </div>
    </div>

    <script src="assets/js/main.js"></script>
</body>
</html>