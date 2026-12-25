<?php
require_once 'config.php';
require_once 'includes/storage.php';
require_once 'includes/shares.php';

$token = $_GET['token'] ?? '';
$share = activeShare($token);
if (!$share) {
    http_response_code(404);
    exit('This share link has expired or is unavailable.');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($share['passwordHash'])) {
    if (password_verify($_POST['password'] ?? '', $share['passwordHash'])) {
        $_SESSION['share_access_' . $share['token']] = true;
        header('Location: share.php?token=' . urlencode($share['token']));
        exit();
    }
    $error = 'Incorrect password.';
}

$root = getStorageRoot($share['storage']);
$path = $root ? realpath($root . DIRECTORY_SEPARATOR . $share['path']) : false;
if (!$root || !isAllowedStorageItemPath($path, $share['storage']) || !is_file($path)) {
    http_response_code(404);
    exit('The shared file is no longer available.');
}

$fileName = basename($path);
?>
<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Shared file · <?php echo htmlspecialchars($fileName); ?></title><link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/css/bootstrap.min.css"><style>body{min-height:100vh;background:#0b0f19;color:#f8fafc;display:grid;place-items:center;padding:24px}.share-card{width:min(100%,560px);padding:32px;border:1px solid rgba(56,189,248,.28);background:rgba(17,25,40,.9);box-shadow:0 20px 55px rgba(0,0,0,.45)}.share-card code{color:#67e8f9}.btn-share{background:linear-gradient(135deg,#0ea5e9,#4f46e5);color:#fff;border:0;border-radius:0;padding:12px 18px;font-weight:700;text-decoration:none;display:inline-block}</style></head>
<body><main class="share-card"><p class="text-info text-uppercase small fw-bold mb-2">HomeWeb shared file</p><h1 class="h3 mb-3"><?php echo htmlspecialchars($fileName); ?></h1><p class="text-secondary">Read-only access expires <code><?php echo htmlspecialchars(date('d M Y H:i', strtotime($share['expiresAt']))); ?></code>.</p>
<?php if (!shareAllowsAccess($share)): ?><form method="post"><label class="form-label">Password</label><input class="form-control mb-3" type="password" name="password" autofocus required><?php if(!empty($error)): ?><p class="text-danger"><?php echo htmlspecialchars($error); ?></p><?php endif; ?><button class="btn-share" type="submit">Open shared file</button></form>
<?php else: ?><a class="btn-share" href="api/shareFile.php?token=<?php echo urlencode($share['token']); ?>">View file</a><a class="btn btn-outline-light ms-2" href="api/shareFile.php?download=1&token=<?php echo urlencode($share['token']); ?>">Download</a><?php endif; ?></main></body></html>
