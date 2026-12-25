<?php

require_once "../config.php";
require_once "../includes/storage.php";

header("Content-Type: application/json");

require_once 'fileActionHelpers.php';
requireAdmin();
requireCsrfJson();

function uploadResponse($success, $message, $extra = []) {
    echo json_encode(array_merge([
        "success" => $success,
        "message" => $message
    ], $extra));
    exit();
}

function uploadSizeToBytes($value) {
    $value = trim((string)$value);

    if($value === "") {
        return 0;
    }

    $unit = strtolower(substr($value, -1));
    $number = (float)$value;

    switch($unit) {
        case "g":
            $number *= 1024;
        case "m":
            $number *= 1024;
        case "k":
            $number *= 1024;
    }

    return (int)$number;
}

function uploadFormatBytes($bytes) {
    if($bytes < 1024) return $bytes . " B";
    if($bytes < 1024 * 1024) return round($bytes / 1024, 1) . " KB";
    if($bytes < 1024 * 1024 * 1024) return round($bytes / 1024 / 1024, 1) . " MB";
    return round($bytes / 1024 / 1024 / 1024, 1) . " GB";
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    uploadResponse(false, "Invalid request method.");
}

$contentLength = (int)($_SERVER["CONTENT_LENGTH"] ?? 0);
$postMaxBytes = uploadSizeToBytes(ini_get("post_max_size"));
$uploadMaxBytes = uploadSizeToBytes(ini_get("upload_max_filesize"));

if($postMaxBytes > 0 && $contentLength > $postMaxBytes) {
    uploadResponse(false, "Upload is too large for the current XAMPP PHP limit. Current post_max_size is " . uploadFormatBytes($postMaxBytes) . ". Restart Apache after increasing php.ini or local project upload settings.", [
        "limit" => uploadFormatBytes($postMaxBytes),
        "received" => uploadFormatBytes($contentLength)
    ]);
}

$folder = trim($_POST["folder"] ?? "");
$overwrite = ($_POST["overwrite"] ?? "0") === "1";
$storagePath = getStoragePath();
$storageRoot = getStorageRoot();
$targetFolder = realpath($storagePath . "/" . $folder);

if (!isAllowedStorageFolderPath($targetFolder)) {
    uploadResponse(false, "Invalid upload folder.");
}

if (!isset($_FILES["files"])) {
    uploadResponse(false, "No files were selected.");
}

$files = $_FILES["files"];
$uploaded = [];
$conflicts = [];
$errors = [];

for ($index = 0; $index < count($files["name"]); $index++) {
    $originalName = basename($files["name"][$index]);
    $error = $files["error"][$index];
    $tmpName = $files["tmp_name"][$index];

    if ($originalName === "") {
        continue;
    }

    if ($error !== UPLOAD_ERR_OK) {
        if($error === UPLOAD_ERR_INI_SIZE || $error === UPLOAD_ERR_FORM_SIZE) {
            $limit = $uploadMaxBytes > 0 ? uploadFormatBytes($uploadMaxBytes) : ini_get("upload_max_filesize");
            $errors[] = $originalName . " is larger than the current PHP upload limit (" . $limit . ").";
        }elseif($error === UPLOAD_ERR_PARTIAL) {
            $errors[] = $originalName . " uploaded only partially. Try again.";
        }elseif($error === UPLOAD_ERR_NO_TMP_DIR) {
            $errors[] = "XAMPP has no temporary upload folder configured.";
        }elseif($error === UPLOAD_ERR_CANT_WRITE) {
            $errors[] = $originalName . " could not be written to disk.";
        }else{
            $errors[] = $originalName . " failed to upload.";
        }
        continue;
    }

    $safeName = preg_replace('/[\\\\\/:*?"<>|]/', "_", $originalName);
    $destination = $targetFolder . DIRECTORY_SEPARATOR . $safeName;

    if (file_exists($destination) && !$overwrite) {
        $conflicts[] = $safeName;
        continue;
    }

    if (!is_uploaded_file($tmpName)) {
        $errors[] = $safeName . " is not a valid uploaded file.";
        continue;
    }

    if (move_uploaded_file($tmpName, $destination)) {
        $uploaded[] = $safeName;
        auditEvent('uploaded', ['name' => $safeName, 'size' => filesize($destination)]);
    } else {
        $errors[] = $safeName . " could not be saved.";
    }
}

if (!empty($conflicts)) {
    uploadResponse(false, "Some files already exist.", [
        "conflicts" => $conflicts,
        "uploaded" => $uploaded,
        "errors" => $errors
    ]);
}

if (empty($uploaded) && !empty($errors)) {
    uploadResponse(false, "Upload failed.", [
        "errors" => $errors
    ]);
}

uploadResponse(true, count($uploaded) . " file(s) uploaded successfully.", [
    "uploaded" => $uploaded,
    "errors" => $errors
]);
