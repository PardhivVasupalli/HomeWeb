<?php

require_once "../config.php";
require_once "../includes/storage.php";

$file = $_GET["file"] ?? "";

$storagePath = getStoragePath();
$storageRoot = getStorageRoot();
$path = realpath($storagePath . "/" . $file);

if (session_status() === PHP_SESSION_ACTIVE) {
    session_write_close();
}

if(!isAllowedStorageItemPath($path) || !is_file($path)){
    http_response_code(404);
    exit("File not found");
}

$mime = mime_content_type($path);
$download = ($_GET["download"] ?? "") === "1";
$name = basename($path);
$safeInlineTypes = [
    'application/pdf',
    'text/plain',
    'image/jpeg', 'image/png', 'image/gif', 'image/webp', 'image/bmp',
    'audio/mpeg', 'audio/wav', 'audio/x-wav', 'audio/flac', 'audio/mp4', 'audio/aac',
    'video/mp4', 'video/webm', 'video/quicktime', 'video/x-msvideo', 'video/x-matroska'
];

if (!in_array($mime, $safeInlineTypes, true)) {
    $download = true;
}

header("Content-Type: ".$mime);
header("X-Content-Type-Options: nosniff");
header("Accept-Ranges: bytes");

if($download){
    header('Content-Disposition: attachment; filename="'.str_replace(["\"", "\r", "\n"], '', $name).'"');
}

$size = filesize($path);
$start = 0;
$end = $size - 1;

if(isset($_SERVER["HTTP_RANGE"]) && preg_match('/bytes=(\d*)-(\d*)/', $_SERVER["HTTP_RANGE"], $matches)){
    if($matches[1] !== ""){
        $start = (int)$matches[1];
    }

    if($matches[2] !== ""){
        $end = (int)$matches[2];
    }

    if($start > $end || $start >= $size){
        http_response_code(416);
        header("Content-Range: bytes */" . $size);
        exit();
    }

    $end = min($end, $size - 1);
    http_response_code(206);
    header("Content-Range: bytes " . $start . "-" . $end . "/" . $size);
}

$length = $end - $start + 1;
header("Content-Length: " . $length);

$handle = fopen($path, "rb");
fseek($handle, $start);

$remaining = $length;

while($remaining > 0 && !feof($handle)){
    if(connection_aborted()){
        break;
    }

    $chunkSize = min(8192, $remaining);
    echo fread($handle, $chunkSize);
    $remaining -= $chunkSize;
    flush();
}

fclose($handle);
