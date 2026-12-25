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

$metadata = moveToRecycleBin($path);
if ($metadata !== false) {
    auditEvent('recycled', ['path' => $metadata['originalPath']]);
    jsonResponse(true, "Moved to the recycle bin.");
}

jsonResponse(false, "Could not move the item to the recycle bin.");
