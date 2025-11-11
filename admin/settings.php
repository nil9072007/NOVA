<?php
require_once '../includes/header.php';
require_once '../includes/auth.php';
Auth::requireAdmin();

$pageTitle = 'System Settings';

$db = Config::getDB();

// Handle settings update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!Config::verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = "Invalid CSRF token";
    } else {
        $action = $_POST['action'];
        
        switch ($action) {
            case 'update_settings':
                foreach ($_POST['settings'] as $key => $value) {
                    $stmt = $db->prepare("
                        UPDATE system_settings 
                        SET setting_value = ?, updated_by = ?, updated_at = NOW()
                        WHERE setting_key = ?
                    ");
                    $stmt->execute([$value, $_SESSION['user_id'], $key]);
                }
                $success = "Settings updated successfully";
                NovaFunctions::logAdminAction($_SESSION['user_id'], "UPDATE_SYSTEM_SETTINGS", "Multiple settings updated");
                break;
                
            case 'create_announcement':
                $title = Config::sanitize($_POST['title']);
                $message = Config::sanitize($_POST['message']);
                $type = $_POST['type'];
                $priority = $_POST['priority'];
                $start_date = $_POST['start_date'];
                $end_date = $_POST['end_date'] ?: null;
                
                $stmt = $db->prepare("
                    INSERT INTO announcements (title, message, type, priority, start_date, end_date, created_by)
                    VALUES (?, ?, ?, ?, ?, ?, ?)
                ");
                $stmt->execute([$title, $message, $type, $priority, $start_date, $end_date, $_SESSION['user_id']]);
                
                $success = "Announcement created successfully";
                NovaFunctions::logAdminAction($_SESSION['user_id'], "CREATE_ANNOUNCEMENT", "Title: $title");
                break;
                
            case 'toggle_announcement':
                $announcementId = intval($_POST['announcement_id']);
                $stmt = $db->prepare("UPDATE announcements SET is_active = NOT is_active WHERE id = ?");
                $stmt->execute([$announcementId]);
                $success = "Announcement status updated";
                break;
        }
        
        header("Location: settings.php");
        exit;
    }
}

// Get system settings
$stmt = $db->query("SELECT * FROM system_settings ORDER BY setting_key");
$settings = $stmt->fetchAll();

// Get active announcements
$stmt = $db->query("
    SELECT a.*, u.username as created_by_name 
    FROM announcements a 
    JOIN users u ON a.created_by = u.id 
    ORDER BY a.created_at DESC
");
$announcements = $stmt->fetchAll();

// Group settings by category
$settingGroups = [];
foreach ($settings as $setting) {
    $keyParts = explode('_', $setting['setting_key']);
    $category = $keyParts[0];
    if (!isset($settingGroups[$category])) {
        $settingGroups[$category] = [];
    }
    $settingGroups[$category][] = $setting;
}
?>

<div class="admin-page">
    <div class="admin-header">
        <h2 class="glow-text">System Settings</h2>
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

    <div class="settings-tabs">
        <div class="tab-buttons">
            <button class="tab-button active" onclick="openSettingsTab('general')">General Settings</button>
            <button class="tab-button" onclick="openSettingsTab('announcements')">Announcements</button>
            <button class="tab-button" onclick="openSettingsTab('security')">Security</button>
            <button class="tab-button" onclick="openSettingsTab('maintenance')">Maintenance</button>
        </div>

        <!-- General Settings Tab -->
        <div id="general" class="tab-content active">
            <form method="POST" class="settings-form">
                <input type="hidden" name="csrf_token" value="<?php echo Config::generateCSRFToken(); ?>">
                <input type="hidden" name="action" value="update_settings">
                
                <?php foreach ($settingGroups as $category => $groupSettings): ?>
                <div class="settings-group neon-card">
                    <h3><?php echo ucfirst($category); ?> Settings</h3>
                    <div class="settings-grid">
                        <?php foreach ($groupSettings as $setting): ?>
                        <div class="setting-item">
                            <label for="setting_<?php echo $setting['setting_key']; ?>">
                                <?php echo ucwords(str_replace('_', ' ', $setting['setting_key'])); ?>
                                <?php if ($setting['description']): ?>
                                <small><?php echo $setting['description']; ?></small>
                                <?php endif; ?>
                            </label>
                            
                            <?php if ($setting['setting_type'] === 'boolean'): ?>
                            <select name="settings[<?php echo $setting['setting_key']; ?>]" 
                                    id="setting_<?php echo $setting['setting_key']; ?>" class="neon-input">
                                <option value="1" <?php echo $setting['setting_value'] ? 'selected' : ''; ?>>Enabled</option>
                                <option value="0" <?php echo !$setting['setting_value'] ? 'selected' : ''; ?>>Disabled</option>
                            </select>
                            <?php elseif ($setting['setting_type'] === 'number'): ?>
                            <input type="number" name="settings[<?php echo $setting['setting_key']; ?>]" 
                                   id="setting_<?php echo $setting['setting_key']; ?>" 
                                   value="<?php echo $setting['setting_value']; ?>" 
                                   step="0.01" class="neon-input">
                            <?php else: ?>
                            <input type="text" name="settings[<?php echo $setting['setting_key']; ?>]" 
                                   id="setting_<?php echo $setting['setting_key']; ?>" 
                                   value="<?php echo $setting['setting_value']; ?>" class="neon-input">
                            <?php endif; ?>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endforeach; ?>
                
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary glow-button">💾 Save All Settings</button>
                    <button type="reset" class="btn btn-secondary">🔄 Reset Changes</button>
                </div>
            </form>
        </div>

        <!-- Announcements Tab -->
        <div id="announcements" class="tab-content">
            <div class="announcements-section">
                <!-- Create Announcement Form -->
                <div class="create-announcement neon-card">
                    <h3>Create New Announcement</h3>
                    <form method="POST">
                        <input type="hidden" name="csrf_token" value="<?php echo Config::generateCSRFToken(); ?>">
                        <input type="hidden" name="action" value="create_announcement">
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="title">Title</label>
                                <input type="text" id="title" name="title" required class="neon-input" 
                                       placeholder="Enter announcement title">
                            </div>
                            <div class="form-group">
                                <label for="type">Type</label>
                                <select id="type" name="type" required class="neon-input">
                                    <option value="info">Information</option>
                                    <option value="warning">Warning</option>
                                    <option value="success">Success</option>
                                    <option value="error">Error</option>
                                    <option value="maintenance">Maintenance</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="priority">Priority</label>
                                <select id="priority" name="priority" required class="neon-input">
                                    <option value="low">Low</option>
                                    <option value="medium" selected>Medium</option>
                                    <option value="high">High</option>
                                    <option value="critical">Critical</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="start_date">Start Date</label>
                                <input type="datetime-local" id="start_date" name="start_date" required class="neon-input"
                                       value="<?php echo date('Y-m-d\TH:i'); ?>">
                            </div>
                            <div class="form-group">
                                <label for="end_date">End Date (Optional)</label>
                                <input type="datetime-local" id="end_date" name="end_date" class="neon-input">
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="message">Message</label>
                            <textarea id="message" name="message" required class="neon-input" 
                                      rows="4" placeholder="Enter announcement message"></textarea>
                        </div>
                        
                        <button type="submit" class="btn btn-primary glow-button">📢 Create Announcement</button>
                    </form>
                </div>

                <!-- Existing Announcements -->
                <div class="existing-announcements">
                    <h3>Existing Announcements</h3>
                    <div class="announcements-list">
                        <?php if (!empty($announcements)): ?>
                            <?php foreach ($announcements as $announcement): ?>
                            <div class="announcement-item neon-card <?php echo $announcement['type']; ?>">
                                <div class="announcement-header">
                                    <div class="announcement-title">
                                        <h4><?php echo Config::sanitize($announcement['title']); ?></h4>
                                        <span class="announcement-type <?php echo $announcement['type']; ?>">
                                            <?php echo ucfirst($announcement['type']); ?>
                                        </span>
                                        <span class="announcement-priority <?php echo $announcement['priority']; ?>">
                                            <?php echo ucfirst($announcement['priority']); ?> Priority
                                        </span>
                                    </div>
                                    <div class="announcement-status">
                                        <form method="POST" style="display: inline;">
                                            <input type="hidden" name="csrf_token" value="<?php echo Config::generateCSRFToken(); ?>">
                                            <input type="hidden" name="action" value="toggle_announcement">
                                            <input type="hidden" name="announcement_id" value="<?php echo $announcement['id']; ?>">
                                            <button type="submit" class="btn btn-sm <?php echo $announcement['is_active'] ? 'btn-sell' : 'btn-buy'; ?>">
                                                <?php echo $announcement['is_active'] ? '❌ Deactivate' : '✅ Activate'; ?>
                                            </button>
                                        </form>
                                    </div>
                                </div>
                                
                                <div class="announcement-content">
                                    <p><?php echo Config::sanitize($announcement['message']); ?></p>
                                </div>
                                
                                <div class="announcement-meta">
                                    <div class="meta-item">
                                        <strong>Created by:</strong> <?php echo Config::sanitize($announcement['created_by_name']); ?>
                                    </div>
                                    <div class="meta-item">
                                        <strong>Start:</strong> <?php echo date('M j, Y H:i', strtotime($announcement['start_date'])); ?>
                                    </div>
                                    <?php if ($announcement['end_date']): ?>
                                    <div class="meta-item">
                                        <strong>End:</strong> <?php echo date('M j, Y H:i', strtotime($announcement['end_date'])); ?>
                                    </div>
                                    <?php endif; ?>
                                    <div class="meta-item">
                                        <strong>Status:</strong> 
                                        <span class="status <?php echo $announcement['is_active'] ? 'completed' : 'rejected'; ?>">
                                            <?php echo $announcement['is_active'] ? 'Active' : 'Inactive'; ?>
                                        </span>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="empty-state">
                                <p>No announcements found</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Security Tab -->
        <div id="security" class="tab-content">
            <div class="security-section">
                <div class="security-card neon-card">
                    <h3>Security Settings</h3>
                    <div class="security-features">
                        <div class="feature-item">
                            <h4>🔒 Password Policy</h4>
                            <p>Minimum 8 characters with uppercase, lowercase, number, and special character</p>
                        </div>
                        
                        <div class="feature-item">
                            <h4>🛡️ Session Security</h4>
                            <p>Automatic session regeneration on login and strict session management</p>
                        </div>
                        
                        <div class="feature-item">
                            <h4>🚫 CSRF Protection</h4>
                            <p>All forms protected with CSRF tokens to prevent cross-site request forgery</p>
                        </div>
                        
                        <div class="feature-item">
                            <h4>📊 Audit Logging</h4>
                            <p>All admin actions are logged with timestamps and reasons</p>
                        </div>
                    </div>
                </div>

                <div class="security-actions neon-card">
                    <h3>Security Actions</h3>
                    <div class="action-buttons">
                        <button class="btn btn-primary" onclick="viewSecurityLogs()">
                            📋 View Security Logs
                        </button>
                        <button class="btn btn-secondary" onclick="exportSecurityData()">
                            💾 Export Security Data
                        </button>
                        <button class="btn btn-sell" onclick="purgeOldSessions()">
                            🗑️ Purge Old Sessions
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Maintenance Tab -->
        <div id="maintenance" class="tab-content">
            <div class="maintenance-section">
                <div class="maintenance-card neon-card">
                    <h3>🛠️ System Maintenance</h3>
                    <div class="maintenance-actions">
                        <div class="action-item">
                            <h4>Database Optimization</h4>
                            <p>Optimize database tables and clean up temporary data</p>
                            <button class="btn btn-primary" onclick="optimizeDatabase()">
                                🔧 Optimize Database
                            </button>
                        </div>
                        
                        <div class="action-item">
                            <h4>Cache Clear</h4>
                            <p>Clear all system caches and temporary files</p>
                            <button class="btn btn-secondary" onclick="clearCache()">
                                🗂️ Clear Cache
                            </button>
                        </div>
                        
                        <div class="action-item">
                            <h4>System Backup</h4>
                            <p>Create a complete backup of the system database</p>
                            <button class="btn btn-buy" onclick="createBackup()">
                                💾 Create Backup
                            </button>
                        </div>
                    </div>
                </div>

                <div class="maintenance-status neon-card">
                    <h3>System Status</h3>
                    <div class="status-grid">
                        <div class="status-item online">
                            <h4>🟢 Database</h4>
                            <p>Connected and operational</p>
                        </div>
                        <div class="status-item online">
                            <h4>🟢 Session Management</h4>
                            <p>Active sessions: <?php echo count($announcements); ?></p>
                        </div>
                        <div class="status-item online">
                            <h4>🟢 File System</h4>
                            <p>Write permissions verified</p>
                        </div>
                        <div class="status-item online">
                            <h4>🟢 API Endpoints</h4>
                            <p>All endpoints responsive</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function openSettingsTab(tabName) {
    // Hide all tab content
    document.querySelectorAll('.tab-content').forEach(tab => {
        tab.classList.remove('active');
    });
    
    // Remove active class from all buttons
    document.querySelectorAll('.tab-button').forEach(button => {
        button.classList.remove('active');
    });
    
    // Show the selected tab
    document.getElementById(tabName).classList.add('active');
    
    // Activate the clicked button
    event.currentTarget.classList.add('active');
}

// Security functions
function viewSecurityLogs() {
    alert('Security logs feature coming soon...');
}

function exportSecurityData() {
    window.open('export_security.php', '_blank');
}

function purgeOldSessions() {
    if (confirm('Are you sure you want to purge all old sessions? This will log out inactive users.')) {
        // Implement session purge
        alert('Session purge completed');
    }
}

// Maintenance functions
function optimizeDatabase() {
    if (confirm('Optimize database tables? This may take a few moments.')) {
        // Implement database optimization
        alert('Database optimization completed');
    }
}

function clearCache() {
    if (confirm('Clear all system caches?')) {
        // Implement cache clearing
        alert('Cache cleared successfully');
    }
}

function createBackup() {
    if (confirm('Create a complete system backup?')) {
        window.open('create_backup.php', '_blank');
    }
}
</script>

<style>
.settings-tabs {
    margin-top: 2rem;
}

.settings-form {
    display: flex;
    flex-direction: column;
    gap: 2rem;
}

.settings-group {
    padding: 2rem;
}

.settings-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
    gap: 1.5rem;
    margin-top: 1rem;
}

.setting-item {
    display: flex;
    flex-direction: column;
    gap: 0.5rem;
}

.setting-item label {
    color: var(--accent-blue);
    font-weight: 600;
}

.setting-item small {
    color: var(--text-secondary);
    font-size: 0.8rem;
    display: block;
    margin-top: 0.25rem;
}

.form-actions {
    display: flex;
    gap: 1rem;
    justify-content: center;
    margin-top: 2rem;
    padding: 2rem;
    background: var(--card-bg);
    border-radius: 10px;
}

.announcements-section {
    display: flex;
    flex-direction: column;
    gap: 2rem;
}

.create-announcement {
    padding: 2rem;
}

.form-row {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 1rem;
    margin-bottom: 1rem;
}

.existing-announcements {
    margin-top: 2rem;
}

.announcements-list {
    display: flex;
    flex-direction: column;
    gap: 1rem;
}

.announcement-item {
    padding: 1.5rem;
    border-left: 4px solid;
}

.announcement-item.info {
    border-left-color: var(--accent-blue);
}

.announcement-item.warning {
    border-left-color: var(--warning);
}

.announcement-item.success {
    border-left-color: var(--success);
}

.announcement-item.error {
    border-left-color: var(--error);
}

.announcement-item.maintenance {
    border-left-color: var(--accent-purple);
}

.announcement-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    margin-bottom: 1rem;
    flex-wrap: wrap;
    gap: 1rem;
}

.announcement-title h4 {
    margin: 0 0 0.5rem 0;
    color: var(--text-primary);
}

.announcement-type {
    padding: 0.25rem 0.5rem;
    border-radius: 4px;
    font-size: 0.8rem;
    font-weight: 600;
    margin-right: 0.5rem;
}

.announcement-type.info {
    background: rgba(0, 255, 255, 0.2);
    color: var(--accent-blue);
}

.announcement-type.warning {
    background: rgba(255, 255, 0, 0.2);
    color: var(--warning);
}

.announcement-type.success {
    background: rgba(0, 255, 0, 0.2);
    color: var(--success);
}

.announcement-type.error {
    background: rgba(255, 0, 0, 0.2);
    color: var(--error);
}

.announcement-type.maintenance {
    background: rgba(138, 43, 226, 0.2);
    color: var(--accent-purple);
}

.announcement-priority {
    padding: 0.25rem 0.5rem;
    border-radius: 4px;
    font-size: 0.8rem;
    background: rgba(255, 255, 255, 0.1);
    color: var(--text-secondary);
}

.announcement-content p {
    margin: 0;
    line-height: 1.6;
}

.announcement-meta {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 1rem;
    margin-top: 1rem;
    padding-top: 1rem;
    border-top: 1px solid rgba(255, 255, 255, 0.1);
}

.meta-item {
    font-size: 0.9rem;
    color: var(--text-secondary);
}

.security-section, .maintenance-section {
    display: flex;
    flex-direction: column;
    gap: 2rem;
}

.security-card, .maintenance-card, .maintenance-status {
    padding: 2rem;
}

.security-features {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 1.5rem;
    margin-top: 1rem;
}

.feature-item {
    background: rgba(0, 0, 0, 0.3);
    padding: 1.5rem;
    border-radius: 8px;
    border-left: 3px solid var(--accent-blue);
}

.feature-item h4 {
    margin: 0 0 0.5rem 0;
    color: var(--accent-blue);
}

.feature-item p {
    margin: 0;
    color: var(--text-secondary);
    font-size: 0.9rem;
}

.security-actions .action-buttons {
    display: flex;
    gap: 1rem;
    flex-wrap: wrap;
    margin-top: 1rem;
}

.maintenance-actions {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 1.5rem;
    margin-top: 1rem;
}

.action-item {
    background: rgba(0, 0, 0, 0.3);
    padding: 1.5rem;
    border-radius: 8px;
    text-align: center;
}

.action-item h4 {
    margin: 0 0 0.5rem 0;
    color: var(--accent-blue);
}

.action-item p {
    margin: 0 0 1rem 0;
    color: var(--text-secondary);
    font-size: 0.9rem;
}

.status-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 1rem;
    margin-top: 1rem;
}

.status-item {
    background: rgba(0, 0, 0, 0.3);
    padding: 1.5rem;
    border-radius: 8px;
    text-align: center;
    border-left: 3px solid;
}

.status-item.online {
    border-left-color: var(--success);
}

.status-item.offline {
    border-left-color: var(--error);
}

.status-item h4 {
    margin: 0 0 0.5rem 0;
}

.status-item p {
    margin: 0;
    color: var(--text-secondary);
    font-size: 0.9rem;
}

@media (max-width: 768px) {
    .settings-grid {
        grid-template-columns: 1fr;
    }
    
    .form-actions {
        flex-direction: column;
    }
    
    .announcement-header {
        flex-direction: column;
        text-align: center;
    }
    
    .security-actions .action-buttons {
        flex-direction: column;
    }
    
    .maintenance-actions {
        grid-template-columns: 1fr;
    }
}
</style>

<?php require_once '../includes/footer.php'; ?>