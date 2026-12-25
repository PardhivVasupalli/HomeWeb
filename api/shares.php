<?php

require_once '../config.php';
require_once '../includes/storage.php';
require_once '../includes/shares.php';
require_once 'fileActionHelpers.php';

header('Content-Type: application/json');
requireAdmin();

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $shares = array_map(function ($share) {
        return [
            'token' => $share['token'] ?? '',
            'storage' => $share['storage'] ?? '',
            'path' => $share['path'] ?? '',
            'createdAt' => $share['createdAt'] ?? '',
            'expiresAt' => $share['expiresAt'] ?? '',
            'passwordProtected' => !empty($share['passwordHash'])
        ];
    }, loadShares());
    echo json_encode(['success' => true, 'shares' => $shares]);
    exit();
}

requireCsrfJson();
$action = $_POST['action'] ?? '';

if ($action === 'create') {
    $path = resolveExistingStoragePath($_POST['path'] ?? '');
    if (!is_file($path)) {
        jsonResponse(false, 'Only files can be shared at the moment.');
    }
    $root = storageRootPath();
    $relativePath = trim(str_replace('\\', '/', substr($path, strlen($root))), '/');
    [$success, $share] = createShare(getCurrentStorageId(), $relativePath, trim($_POST['password'] ?? ''), $_POST['days'] ?? 7);
    if (!$success) {
        jsonResponse(false, $share);
    }
    auditEvent('share_created', ['path' => $relativePath, 'expiresAt' => $share['expiresAt']]);
    jsonResponse(true, 'Share link created.', [
        'url' => APP_BASE_URL . '/share.php?token=' . urlencode($share['token']),
        'expiresAt' => $share['expiresAt'],
        'passwordProtected' => $share['passwordHash'] !== ''
    ]);
}

if ($action === 'revoke') {
    if (!revokeShare($_POST['token'] ?? '')) {
        jsonResponse(false, 'Share link was not found or could not be revoked.');
    }
    auditEvent('share_revoked');
    jsonResponse(true, 'Share link revoked.');
}

jsonResponse(false, 'Invalid share action.');
