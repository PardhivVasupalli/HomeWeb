<?php

function startSecureSession() {
    if (!headers_sent()) {
        header('X-Frame-Options: SAMEORIGIN');
        header('X-Content-Type-Options: nosniff');
        header('Referrer-Policy: strict-origin-when-cross-origin');
        header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
    }

    if (session_status() === PHP_SESSION_NONE) {
        $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (($_SERVER['SERVER_PORT'] ?? '') === '443');
        $sessionPath = rtrim(APP_BASE_URL, '/') ?: '/';

        // Do not share PHPSESSID with phpMyAdmin or another localhost site.
        // A shared cookie could silently replace this application's session and
        // make an otherwise valid CSRF token look expired.
        session_name('homeweb_session');
        ini_set('session.use_strict_mode', '1');
        ini_set('session.gc_maxlifetime', (string)SESSION_IDLE_TIMEOUT);
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => $sessionPath,
            'secure' => $isHttps,
            'httponly' => true,
            'samesite' => 'Lax'
        ]);
        session_start();
    }

    $now = time();
    if (isset($_SESSION['last_activity']) && $now - $_SESSION['last_activity'] > SESSION_IDLE_TIMEOUT) {
        $_SESSION = [];
        session_regenerate_id(true);
        $_SESSION['flash'] = ['type' => 'error', 'message' => 'Your session expired. Please sign in again.'];
    }

    $_SESSION['last_activity'] = $now;
}

function appDataPath($file = '') {
    if (!is_dir(APP_DATA_PATH)) {
        mkdir(APP_DATA_PATH, 0700, true);
    }

    return APP_DATA_PATH . ($file === '' ? '' : DIRECTORY_SEPARATOR . $file);
}

function csrfToken() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function requestCsrfToken() {
    return $_SERVER['HTTP_X_CSRF_TOKEN'] ?? $_POST['csrf_token'] ?? '';
}

function hasValidCsrfToken() {
    return hash_equals(csrfToken(), (string)requestCsrfToken());
}

function requireCsrfJson() {
    if (hasValidCsrfToken()) {
        return;
    }

    http_response_code(403);
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Your session token is missing or expired. Refresh the page and try again.']);
    exit();
}

function isAdmin() {
    return !empty($_SESSION['admin']);
}

function flashMessage($type, $message) {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function consumeFlashMessage() {
    $message = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $message;
}

function auditEvent($action, $details = []) {
    $entry = [
        'time' => date(DATE_ATOM),
        'user' => $_SESSION['username'] ?? 'guest',
        'action' => $action,
        'details' => $details
    ];

    file_put_contents(appDataPath('audit.log'), json_encode($entry, JSON_UNESCAPED_SLASHES) . PHP_EOL, FILE_APPEND | LOCK_EX);
}

function storedAdminPasswordHash() {
    $path = appDataPath('admin-password.json');
    if (!is_file($path)) {
        return '';
    }

    $data = json_decode((string)file_get_contents($path), true);
    return is_array($data) ? ($data['hash'] ?? '') : '';
}

function authenticateAdmin($username, $password) {
    if (!hash_equals(ADMIN_USERNAME, (string)$username)) {
        return false;
    }

    $hash = storedAdminPasswordHash();
    if ($hash !== '') {
        return password_verify((string)$password, $hash);
    }

    // Backward-compatible first sign-in. Changing the password in Settings removes
    // the need to keep a plaintext password in configuration.
    return hash_equals(ADMIN_PASSWORD, (string)$password);
}

function updateAdminPassword($currentPassword, $newPassword) {
    if (!authenticateAdmin(ADMIN_USERNAME, $currentPassword)) {
        return [false, 'Current password is incorrect.'];
    }

    if (strlen($newPassword) < 12) {
        return [false, 'Use at least 12 characters for the new password.'];
    }

    $payload = json_encode(['hash' => password_hash($newPassword, PASSWORD_DEFAULT)]);
    if (file_put_contents(appDataPath('admin-password.json'), $payload, LOCK_EX) === false) {
        return [false, 'The password could not be saved. Check write permissions for the data folder.'];
    }

    auditEvent('password_changed');
    return [true, 'Password updated. Future sign-ins now use the secured password hash.'];
}
