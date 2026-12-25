<?php

require_once '../config.php';
require_once '../includes/storage.php';
require_once 'fileActionHelpers.php';

header('Content-Type: application/json');
requireAdmin();
requireCsrfJson();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(false, 'Invalid request method.');
}

$parentPath = resolveStorageParent($_POST['parent'] ?? '');
$folderName = cleanStorageName($_POST['folder'] ?? '');
$path = $parentPath . DIRECTORY_SEPARATOR . $folderName;

if (file_exists($path)) {
    jsonResponse(false, 'A file or folder with that name already exists.');
}

if (!mkdir($path, 0750)) {
    jsonResponse(false, 'Failed to create the folder.');
}

auditEvent('folder_created', ['name' => $folderName]);
jsonResponse(true, 'Folder created successfully.');
