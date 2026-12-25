<?php
require_once '../config.php';
require_once '../includes/storage.php';

if (!isAdmin()) {
    flashMessage('error', 'Admin access is required to open Settings.');
    header('Location: ../index.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'change_password') {
    if (!hasValidCsrfToken()) {
        flashMessage('error', 'Your session expired. Please try again.');
    } elseif (($_POST['new_password'] ?? '') !== ($_POST['confirm_password'] ?? '')) {
        flashMessage('error', 'The new password and confirmation do not match.');
    } else {
        [$success, $message] = updateAdminPassword($_POST['current_password'] ?? '', $_POST['new_password'] ?? '');
        flashMessage($success ? 'success' : 'error', $message);
    }
    header('Location: settings.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'save_storage') {
    if (!hasValidCsrfToken()) {
        flashMessage('error', 'Your session expired. Please try again.');
    } else {
        $ids = $_POST['storage_ids'] ?? [];
        if (is_array($ids) && saveEnabledStorageIds($ids)) {
            flashMessage('success', 'Storage locations saved.');
        } else {
            flashMessage('error', 'Could not save storage locations. Check the HomeWeb data folder.');
        }
    }
    header('Location: settings.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'stop_homeweb'
    && defined('HOMEWEB_STANDALONE') && HOMEWEB_STANDALONE) {
    if (!hasValidCsrfToken()) {
        flashMessage('error', 'Your session expired. Please try again.');
    } elseif (file_put_contents(APP_DATA_PATH . '/stop-request', 'stop', LOCK_EX) !== false) {
        echo '<!doctype html><html lang="en"><meta charset="utf-8"><title>HomeWeb stopped</title>'
            . '<body style="font-family:system-ui;padding:3rem"><h1>HomeWeb is stopping</h1>'
            . '<p>You can close this tab. Open HomeWeb again from the desktop shortcut.</p></body></html>';
        exit();
    } else {
        flashMessage('error', 'HomeWeb could not be stopped. Close the HomeWeb window to exit.');
    }
    header('Location: settings.php');
    exit();
}

$storageId = getCurrentStorageId();
$storageLocations = getSelectableStorageLocations();
$enabledStorage = getStorageLocations();
$auditPath = appDataPath('audit.log');
$auditRows = is_file($auditPath) ? array_reverse(array_filter(file($auditPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES))) : [];
$auditRows = array_slice($auditRows, 0, 8);
?>

<?php include '../includes/header.php'; ?>
<?php include '../includes/sidebar.php'; ?>

<script>
window.HOME_SERVER_CSRF = "<?php echo htmlspecialchars(csrfToken()); ?>";
</script>

<main class="main settings-main">
    <div class="topbar">
        <div>
            <h2>Settings & Control Center</h2>
            <p class="text-secondary mb-0 small font-head">Storage health, security, appearance, and recovery tools</p>
        </div>
        <span class="badge bg-cyan-soft text-cyan px-3 py-2 border border-cyan-soft font-head">
            <i class="bi bi-shield-check me-1"></i> Administrator
        </span>
    </div>

    <div class="settings-grid">
        <?php if (defined('HOMEWEB_STANDALONE') && HOMEWEB_STANDALONE): ?>
        <section class="settings-card">
            <div class="settings-card-header">
                <i class="bi bi-power text-cyan fs-4"></i>
                <div><h3 class="settings-card-title">HomeWeb server</h3><p class="settings-card-sub">Stop the installed app on this computer</p></div>
            </div>
            <form method="POST" class="settings-form" onsubmit="return confirm('Stop HomeWeb now? Active uploads and playback will end.');">
                <input type="hidden" name="action" value="stop_homeweb">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrfToken()); ?>">
                <button class="btn btn-outline-warning" type="submit">Stop HomeWeb</button>
            </form>
        </section>
        <?php endif; ?>
        <section class="settings-card">
            <div class="settings-card-header">
                <i class="bi bi-hdd-stack-fill text-cyan fs-4"></i>
                <div><h3 class="settings-card-title">Storage locations</h3><p class="settings-card-sub">Choose which drives HomeWeb can use</p></div>
            </div>
            <form method="POST" class="settings-form">
            <input type="hidden" name="action" value="save_storage">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrfToken()); ?>">
            <?php if (!$storageLocations): ?>
                <p class="text-secondary">No Windows drives were detected. Connect a drive and refresh this page.</p>
            <?php endif; ?>
            <?php foreach ($storageLocations as $id => $storage): ?>
                <?php
                $path = $storage['path'];
                $available = is_dir($path) || (!empty($storage['createIfMissing']) && is_dir(dirname($path)));
                ?>
                <div class="settings-row">
                    <label class="settings-checkbox"><input type="checkbox" name="storage_ids[]" value="<?php echo htmlspecialchars($id); ?>" <?php echo isset($enabledStorage[$id]) ? 'checked' : ''; ?>>
                    <span><span class="settings-label"><?php echo htmlspecialchars($storage['label']); ?></span><small class="d-block text-secondary"><?php echo htmlspecialchars($path); ?></small></span></label>
                    <span class="badge <?php echo $available ? 'bg-success' : 'bg-danger'; ?>"><?php echo $available ? 'Online' : 'Unavailable'; ?></span>
                </div>
            <?php endforeach; ?>
            <p class="settings-note">Select the drives HomeWeb may use. Each selected drive uses its <code>HomeWebFiles</code> folder. You can uncheck every drive to disable storage.</p>
            <button class="btn btn-cyber" type="submit">Save storage locations</button>
            </form>
        </section>

        <section class="settings-card">
            <div class="settings-card-header">
                <i class="bi bi-key-fill text-amber fs-4"></i>
                <div><h3 class="settings-card-title">Administrator password</h3><p class="settings-card-sub">Use a unique password with 12 or more characters</p></div>
            </div>
            <form method="POST" class="settings-form">
                <input type="hidden" name="action" value="change_password">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrfToken()); ?>">
                <input class="form-control settings-input" type="password" name="current_password" placeholder="Current password" autocomplete="current-password" required>
                <input class="form-control settings-input" type="password" name="new_password" placeholder="New password (12+ characters)" autocomplete="new-password" minlength="12" required>
                <input class="form-control settings-input" type="password" name="confirm_password" placeholder="Confirm new password" autocomplete="new-password" minlength="12" required>
                <button class="btn btn-cyber" type="submit"><i class="bi bi-shield-lock-fill me-2"></i>Update password</button>
            </form>
        </section>

        <section class="settings-card">
            <div class="settings-card-header">
                <i class="bi bi-palette-fill text-purple fs-4"></i>
                <div><h3 class="settings-card-title">Appearance</h3><p class="settings-card-sub">Saved locally for this browser</p></div>
            </div>
            <label class="settings-label" for="themeSelect">Color theme</label>
            <select class="settings-theme-select" id="themeSelect">
                <option value="cyber">Cyber neon</option>
                <option value="minimal">Midnight minimal</option>
                <option value="aurora">Aurora</option>
            </select>
            <label class="settings-checkbox"><input type="checkbox" id="motionToggle"> Reduce animated effects</label>
        </section>

        <section class="settings-card settings-card-wide">
            <div class="settings-card-header">
                <i class="bi bi-trash3-fill text-danger fs-4"></i>
                <div><h3 class="settings-card-title">Recycle bin</h3><p class="settings-card-sub">Deleted items can be restored until they are permanently removed</p></div>
            </div>
            <div id="recycleBinList" class="recycle-list"><div class="text-secondary">Loading deleted items…</div></div>
        </section>

        <section class="settings-card settings-card-wide">
            <div class="settings-card-header">
                <i class="bi bi-share-fill text-cyan fs-4"></i>
                <div><h3 class="settings-card-title">Read-only share links</h3><p class="settings-card-sub">Active file shares created from the File Explorer</p></div>
            </div>
            <div id="shareList" class="recycle-list"><div class="text-secondary">Loading share links…</div></div>
        </section>

        <section class="settings-card settings-card-wide">
            <div class="settings-card-header">
                <i class="bi bi-files text-amber fs-4"></i>
                <div><h3 class="settings-card-title">Duplicate finder</h3><p class="settings-card-sub">Compares file size and SHA-256 content hash before reporting matches</p></div>
            </div>
            <button class="btn btn-outline-warning mb-3" id="findDuplicatesBtn" type="button"><i class="bi bi-search me-2"></i>Find duplicate files</button>
            <div id="duplicateList" class="recycle-list"><p class="text-secondary mb-0">Run a scan when you want to review duplicate files.</p></div>
        </section>

        <section class="settings-card settings-card-wide">
            <div class="settings-card-header">
                <i class="bi bi-clock-history text-cyan fs-4"></i>
                <div><h3 class="settings-card-title">Recent activity</h3><p class="settings-card-sub">Latest file-management and security events</p></div>
            </div>
            <div class="audit-list">
                <?php if (empty($auditRows)): ?><p class="text-secondary mb-0">No activity has been recorded yet.</p><?php endif; ?>
                <?php foreach ($auditRows as $row): ?>
                    <?php $event = json_decode($row, true); ?>
                    <?php if (is_array($event)): ?>
                    <div class="audit-row"><strong><?php echo htmlspecialchars(ucwords(str_replace('_', ' ', $event['action'] ?? 'activity'))); ?></strong><span><?php echo htmlspecialchars($event['user'] ?? 'system'); ?> · <?php echo htmlspecialchars($event['time'] ?? ''); ?></span></div>
                    <?php endif; ?>
                <?php endforeach; ?>
            </div>
        </section>
    </div>
</main>

<script src="/HomeWeb/js/settings.js"></script>
<?php include '../includes/footer.php'; ?>
