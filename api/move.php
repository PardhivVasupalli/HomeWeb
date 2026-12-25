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

$source = resolveExistingStoragePath($_POST["path"] ?? "");
$destinationFolder = resolveStorageParent($_POST["destination"] ?? "");
$destination = $destinationFolder . DIRECTORY_SEPARATOR . basename($source);

if (file_exists($destination)) {
    jsonResponse(false, "Destination already contains an item with this name.");
}

if (strpos($destinationFolder, $source . DIRECTORY_SEPARATOR) === 0) {
    jsonResponse(false, "Cannot move a folder inside itself.");
}

if (rename($source, $destination)) {
    auditEvent('moved', ['path' => basename($source), 'destination' => $_POST['destination'] ?? '']);
    jsonResponse(true, "Moved successfully.");
}

jsonResponse(false, "Move failed.");
