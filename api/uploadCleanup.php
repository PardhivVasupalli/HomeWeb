<?php

require_once '../config.php';
require_once '../includes/storage.php';

header('Content-Type: application/json');
require_once 'fileActionHelpers.php';
requireAdmin();
requireCsrfJson();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
    exit();
}

$fileId = preg_replace('/[^a-zA-Z0-9_\-]/', '', $_POST['fileId'] ?? '');
if ($fileId === '') {
    echo json_encode(['success' => false, 'message' => 'Invalid upload identifier.']);
    exit();
}

$tempDir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'hsw_chunks_' . $fileId;
if (is_dir($tempDir)) {
    foreach (glob($tempDir . DIRECTORY_SEPARATOR . '*') ?: [] as $item) {
        if (is_file($item)) {
            @unlink($item);
        }
    }
    @rmdir($tempDir);
}

echo json_encode(['success' => true]);
