<?php
require_once "../config.php";
require_once "../includes/storage.php";

header("Content-Type: application/json");

require_once 'fileActionHelpers.php';
requireAdmin();
requireCsrfJson();

function chunkResponse($success, $message, $extra = []) {
    echo json_encode(array_merge([
        "success" => $success,
        "message" => $message
    ], $extra));
    exit();
}

function chunkFormatBytes($bytes) {
    if ($bytes < 1024) return $bytes . " B";
    if ($bytes < 1024 * 1024) return round($bytes / 1024, 1) . " KB";
    if ($bytes < 1024 * 1024 * 1024) return round($bytes / 1024 / 1024, 1) . " MB";
    return round($bytes / 1024 / 1024 / 1024, 2) . " GB";
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    chunkResponse(false, "Invalid request method.");
}

$fileId = preg_replace('/[^a-zA-Z0-9_\-]/', '', $_POST["fileId"] ?? "");
$chunkIndex = isset($_POST["chunkIndex"]) ? (int)$_POST["chunkIndex"] : -1;
$totalChunks = isset($_POST["totalChunks"]) ? (int)$_POST["totalChunks"] : -1;
$fileName = trim($_POST["fileName"] ?? "");
$folder = trim($_POST["folder"] ?? "");
$overwrite = ($_POST["overwrite"] ?? "0") === "1";

if (empty($fileId) || $chunkIndex < 0 || $chunkIndex >= $totalChunks || $totalChunks <= 0 || $totalChunks > 4096 || empty($fileName)) {
    chunkResponse(false, "Invalid chunk metadata parameters.");
}

$storagePath = getStoragePath();
$storageRoot = getStorageRoot();
$targetFolder = realpath($storagePath . "/" . $folder);

if (!isAllowedStorageFolderPath($targetFolder)) {
    chunkResponse(false, "Invalid target folder.");
}

$safeName = preg_replace('/[\\\\\/:*?"<>|]/', "_", basename($fileName));
$finalDestination = $targetFolder . DIRECTORY_SEPARATOR . $safeName;

// Reject conflicts for every chunk, not only the first. Otherwise a crafted
// request could skip chunk zero and overwrite an existing file.
if (file_exists($finalDestination) && !$overwrite) {
    chunkResponse(false, "File already exists on server.", [
        "conflict" => true,
        "fileName" => $safeName
    ]);
}

// Temporary directory for chunks
$tempDir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . "hsw_chunks_" . $fileId;
if (!is_dir($tempDir)) {
    @mkdir($tempDir, 0777, true);
}

$chunkFile = $tempDir . DIRECTORY_SEPARATOR . "chunk_" . sprintf("%06d", $chunkIndex);

// Read uploaded chunk binary data
if (isset($_FILES["chunk"]) && $_FILES["chunk"]["error"] === UPLOAD_ERR_OK) {
    if (!move_uploaded_file($_FILES["chunk"]["tmp_name"], $chunkFile)) {
        chunkResponse(false, "Failed to store chunk " . $chunkIndex);
    }
} else {
    // Read raw POST body if sent via stream
    $input = fopen("php://input", "rb");
    $target = fopen($chunkFile, "wb");
    if ($input && $target) {
        stream_copy_to_stream($input, $target);
        fclose($input);
        fclose($target);
    } else {
        chunkResponse(false, "Failed to read binary stream for chunk " . $chunkIndex);
    }
}

// Check how many chunks have been received so far
$receivedChunks = glob($tempDir . DIRECTORY_SEPARATOR . "chunk_*");
$receivedCount = count($receivedChunks);

// If all chunks received, assemble the final file!
if ($receivedCount >= $totalChunks) {
    $tempFinalPath = $tempDir . DIRECTORY_SEPARATOR . "assembled_" . $safeName;
    $out = fopen($tempFinalPath, "wb");

    if (!$out) {
        chunkResponse(false, "Failed to create assembled file stream.");
    }

    for ($i = 0; $i < $totalChunks; $i++) {
        $partPath = $tempDir . DIRECTORY_SEPARATOR . "chunk_" . sprintf("%06d", $i);
        if (!file_exists($partPath)) {
            fclose($out);
            chunkResponse(false, "Missing chunk part " . $i . " during reassembly.");
        }
        $in = fopen($partPath, "rb");
        if ($in) {
            stream_copy_to_stream($in, $out);
            fclose($in);
        }
    }
    fclose($out);

    // Overwrite existing or move assembled file to final target destination
    if (file_exists($finalDestination)) {
        if (!$overwrite || !is_file($finalDestination) || !@unlink($finalDestination)) {
            @unlink($tempFinalPath);
            chunkResponse(false, 'A file with this name already exists and cannot be replaced.', ['conflict' => true]);
        }
    }

    if (rename($tempFinalPath, $finalDestination)) {
        // Clean up temp directory
        array_map('unlink', glob($tempDir . DIRECTORY_SEPARATOR . "*"));
        @rmdir($tempDir);

        $finalSize = filesize($finalDestination);
        auditEvent('uploaded', ['name' => $safeName, 'size' => $finalSize]);
        chunkResponse(true, "File " . $safeName . " (" . chunkFormatBytes($finalSize) . ") uploaded successfully!", [
            "completed" => true,
            "fileName" => $safeName,
            "size" => $finalSize,
            "formattedSize" => chunkFormatBytes($finalSize)
        ]);
    } else {
        chunkResponse(false, "Failed to move assembled file to target folder.");
    }
}

// Chunk saved successfully, request next chunk
chunkResponse(true, "Chunk " . ($chunkIndex + 1) . " of " . $totalChunks . " received.", [
    "completed" => false,
    "receivedCount" => $receivedCount,
    "totalChunks" => $totalChunks,
    "progress" => round(($receivedCount / $totalChunks) * 100, 1)
]);
