<?php

require_once "../config.php";
require_once "../includes/storage.php";
require_once "fileActionHelpers.php";

header("Content-Type: application/json");

requireAdmin();
requireCsrfJson();

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    jsonResponse(false, "Invalid request method.");
}

$path = resolveExistingStoragePath($_POST["path"] ?? "");
$newName = cleanStorageName($_POST["name"] ?? "");
$destination = dirname($path) . DIRECTORY_SEPARATOR . $newName;

if (file_exists($destination)) {
    jsonResponse(false, "A file or folder with that name already exists.");
}

if (rename($path, $destination)) {
    auditEvent('renamed', ['from' => basename($path), 'to' => $newName]);
    jsonResponse(true, "Renamed successfully.");
}

jsonResponse(false, "Rename failed.");
