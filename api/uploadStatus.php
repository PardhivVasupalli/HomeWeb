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
$totalChunks = (int)($_POST['totalChunks'] ?? 0);

if ($fileId === '' || $totalChunks < 1 || $totalChunks > 4096) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid upload status request.']);
    exit();
}

$tempDir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'hsw_chunks_' . $fileId;
$received = [];

if (is_dir($tempDir)) {
    foreach (glob($tempDir . DIRECTORY_SEPARATOR . 'chunk_*') ?: [] as $chunkPath) {
        if (preg_match('/chunk_(\d{6})$/', $chunkPath, $match)) {
            $index = (int)$match[1];
            if ($index >= 0 && $index < $totalChunks) {
                $received[] = $index;
            }
        }
    }
}

sort($received);
echo json_encode(['success' => true, 'received' => $received]);
