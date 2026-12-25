<?php

require_once '../config.php';
require_once '../includes/storage.php';
require_once 'fileActionHelpers.php';

header('Content-Type: application/json');
requireAdmin();

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    echo json_encode(['success' => true, 'items' => listRecycleBin()]);
    exit();
}

requireCsrfJson();
$id = $_POST['id'] ?? '';
$action = $_POST['action'] ?? '';

if ($action === 'restore') {
    [$success, $result] = restoreRecycleEntry($id);
    if ($success) {
        auditEvent('restored', ['path' => $result['originalPath']]);
        jsonResponse(true, 'Item restored successfully.');
    }
    jsonResponse(false, $result);
}

if ($action === 'purge') {
    if (purgeRecycleEntry($id)) {
        auditEvent('permanently_deleted', ['recycleId' => $id]);
        jsonResponse(true, 'Item permanently deleted.');
    }
    jsonResponse(false, 'Item could not be permanently deleted.');
}

jsonResponse(false, 'Invalid recycle-bin action.');
