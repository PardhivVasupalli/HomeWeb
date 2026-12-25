<?php
require_once '../config.php';
require_once '../includes/storage.php';
require_once '../includes/shares.php';

$share = activeShare($_GET['token'] ?? '');
if (!$share || !shareAllowsAccess($share)) {
    http_response_code(404);
    exit('File not found.');
}

$root = getStorageRoot($share['storage']);
$path = $root ? realpath($root . DIRECTORY_SEPARATOR . $share['path']) : false;
if (!$root || !isAllowedStorageItemPath($path, $share['storage']) || !is_file($path)) {
    http_response_code(404);
    exit('File not found.');
}

if (session_status() === PHP_SESSION_ACTIVE) {
    session_write_close();
}

$mime = mime_content_type($path) ?: 'application/octet-stream';
$download = ($_GET['download'] ?? '') === '1';
$safeInlineTypes = ['application/pdf','text/plain','image/jpeg','image/png','image/gif','image/webp','image/bmp','audio/mpeg','audio/wav','audio/flac','audio/mp4','audio/aac','video/mp4','video/webm','video/quicktime','video/x-msvideo','video/x-matroska'];
if (!in_array($mime, $safeInlineTypes, true)) $download = true;

header('Content-Type: ' . $mime);
header('X-Content-Type-Options: nosniff');
header('Content-Length: ' . filesize($path));
if ($download) header('Content-Disposition: attachment; filename="' . str_replace(["\"", "\r", "\n"], '', basename($path)) . '"');
readfile($path);
