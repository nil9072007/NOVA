<?php
require_once '../includes/header.php';
require_once '../includes/auth.php';
Auth::requireAdmin();

$pageTitle = 'User Management';

$db = Config::getDB();

// Handle user actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if (!Config::verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = "Invalid CSRF token";
    } else {
        $userId = intval($_POST['user_id']);
        $action = $_POST['action'];
        
        switch ($action) {
            case 'toggle_active':
                $stmt = $db->prepare("UPDATE users SET is_active = NOT is_active WHERE id = ?");
                $stmt->execute([$userId]);
                NovaFunctions::logAdminAction($_SESSION['user_id'], "TOGGLE_USER_ACTIVE", "User ID: $userId");
                break;
                
            case 'reset_password':
                $newPassword = password_hash('User123!', PASSWORD_DEFAULT);
                $stmt = $db->prepare("UPDATE users SET password_hash = ? WHERE id = ?");
                $stmt->execute([$newPassword, $userId]);
                NovaFunctions::logAdminAction($_SESSION['user_id'], "RESET_USER_PASSWORD", "User ID: $userId");
                break;
        }
        
        header("Location: users.php");
        exit;
    }
}

// Get all users with their portfolio data
$stmt = $db->query("
    SELECT 
        u.id, u.uid, u.username, u.email, u.created_at, u.last_login, u.is_active,
        w.balance_bdt, w.balance_nova, w.total_investment,
        (w.balance_nova * s.current_price) as current_value
    FROM users u
    LEFT JOIN wallets w ON u.id = w.user_id
    CROSS JOIN (SELECT current_price FROM shares ORDER BY id DESC LIMIT 1) s
    WHERE u.role = 'user'
    ORDER BY u.created_at DESC
");
$users = $stmt->fetchAll();
?>

<div class="admin-page">
    <div class="admin-header">
        <h2 class="glow-text">User Management</h2>
        <div class="admin-actions">
            <button class="btn btn-primary glow-button" onclick="exportUsers()">
                📊 Export Users
            </button>
        </div>
    </div>

    <?php if (isset($error)): ?>
    <div class="alert alert-error">
        <?php echo $error; ?>
    </div>
    <?php endif; ?>

    <div class="users-table-container">
        <div class="table-responsive">
            <table class="users-table neon-card">
                <thead>
                    <tr>
                        <th>UID</th>
                        <th>Username</th>
                        <th>Email</th>
                        <th>BDT Balance</th>
                        <th>NOVA Balance</th>
                        <th>Total Investment</th>
                        <th>Current Value</th>
                        <th>Status</th>
                        <th>Member Since</th>
                        <th>Last Login</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $user): ?>
                    <tr>
                        <td><?php echo $user['uid']; ?></td>
                        <td><?php echo Config::sanitize($user['username']); ?></td>
                        <td><?php echo Config::sanitize($user['email']); ?></td>
                        <td><?php echo NovaFunctions::formatCurrency($user['balance_bdt']); ?></td>
                        <td><?php echo NovaFunctions::formatNova($user['balance_nova']); ?></td>
                        <td><?php echo NovaFunctions::formatCurrency($user['total_investment']); ?></td>
                        <td><?php echo NovaFunctions::formatCurrency($user['current_value']); ?></td>
                        <td>
                            <span class="status <?php echo $user['is_active'] ? 'completed' : 'rejected'; ?>">
                                <?php echo $user['is_active'] ? 'Active' : 'Inactive'; ?>
                            </span>
                        </td>
                        <td><?php echo date('M j, Y', strtotime($user['created_at'])); ?></td>
                        <td><?php echo $user['last_login'] ? date('M j, H:i', strtotime($user['last_login'])) : 'Never'; ?></td>
                        <td>
                            <div class="action-buttons">
                                <form method="POST" style="display: inline;">
                                    <input type="hidden" name="csrf_token" value="<?php echo Config::generateCSRFToken(); ?>">
                                    <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                    <input type="hidden" name="action" value="toggle_active">
                                    <button type="submit" class="btn btn-sm <?php echo $user['is_active'] ? 'btn-sell' : 'btn-buy'; ?>">
                                        <?php echo $user['is_active'] ? '❌ Deactivate' : '✅ Activate'; ?>
                                    </button>
                                </form>
                                <form method="POST" style="display: inline;">
                                    <input type="hidden" name="csrf_token" value="<?php echo Config::generateCSRFToken(); ?>">
                                    <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                    <input type="hidden" name="action" value="reset_password">
                                    <button type="submit" class="btn btn-sm btn-secondary" onclick="return confirm('Reset password to default?')">
                                        🔑 Reset PW
                                    </button>
                                </form>
                                <a href="user_details.php?id=<?php echo $user['id']; ?>" class="btn btn-sm btn-primary">
                                    👁️ View
                                </a>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
function exportUsers() {
    window.open('export_users.php', '_blank');
}
</script>

<style>
.users-table-container {
    overflow-x: auto;
}

.table-responsive {
    min-width: 1000px;
}

.users-table {
    width: 100%;
    border-collapse: collapse;
}

.users-table th {
    background: rgba(0, 255, 255, 0.1);
    padding: 1rem;
    text-align: left;
    font-family: 'Orbitron', sans-serif;
    font-weight: 600;
    color: var(--accent-blue);
    white-space: nowrap;
}

.users-table td {
    padding: 1rem;
    border-bottom: 1px solid rgba(255, 255, 255, 0.1);
}

.users-table tr:hover {
    background: rgba(0, 255, 255, 0.05);
}

.action-buttons {
    display: flex;
    gap: 0.5rem;
    flex-wrap: wrap;
}

.btn-sm {
    padding: 0.4rem 0.8rem;
    font-size: 0.8rem;
}
</style>

<?php require_once '../includes/footer.php'; ?>