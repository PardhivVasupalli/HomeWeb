<?php

function jsonResponse($success, $message, $extra = []) {
    echo json_encode(array_merge([
        "success" => $success,
        "message" => $message
    ], $extra));
    exit();
}

function requireAdmin() {
    if (!isAdmin()) {
        http_response_code(403);
        jsonResponse(false, "Admin access required.");
    }
}

function pathIsWithin($path, $parent) {
    return $path === $parent || strpos($path, $parent . DIRECTORY_SEPARATOR) === 0;
}

function recycleBinPath() {
    $path = storageRootPath() . DIRECTORY_SEPARATOR . RECYCLE_BIN_NAME;
    if (!is_dir($path)) {
        mkdir($path, 0700, true);
    }
    return $path;
}

function isRecycleBinPath($path) {
    return pathIsWithin($path, storageRootPath() . DIRECTORY_SEPARATOR . RECYCLE_BIN_NAME);
}

function storageRootPath() {
    $root = getStorageRoot();

    if ($root === false) {
        jsonResponse(false, "Storage path is not available.");
    }

    return $root;
}

function resolveExistingStoragePath($relativePath) {
    $root = storageRootPath();
    $path = realpath(getStoragePath() . "/" . trim($relativePath, "/\\"));

    if ($path === false || $path === $root || !pathIsWithin($path, $root) || isRecycleBinPath($path)) {
        jsonResponse(false, "Invalid file or folder path.");
    }

    return $path;
}

function resolveStorageParent($relativeFolder) {
    $root = storageRootPath();
    $path = realpath(getStoragePath() . "/" . trim($relativeFolder, "/\\"));

    if ($path === false || !is_dir($path) || !pathIsWithin($path, $root) || isRecycleBinPath($path)) {
        jsonResponse(false, "Invalid destination folder.");
    }

    return $path;
}

function cleanStorageName($name) {
    $name = trim($name);
    $name = preg_replace('/[\\\\\/:*?"<>|]/', "_", $name);

    if ($name === "" || $name === "." || $name === "..") {
        jsonResponse(false, "Invalid name.");
    }

    return $name;
}

function deleteRecursive($path) {
    if (is_file($path) || is_link($path)) {
        return unlink($path);
    }

    if (!is_dir($path)) {
        return false;
    }

    foreach (scandir($path) as $item) {
        if ($item === "." || $item === "..") {
            continue;
        }

        if (!deleteRecursive($path . DIRECTORY_SEPARATOR . $item)) {
            return false;
        }
    }

    return rmdir($path);
}

function moveToRecycleBin($path) {
    $root = storageRootPath();
    $id = date('Ymd-His') . '-' . bin2hex(random_bytes(5));
    $entryPath = recycleBinPath() . DIRECTORY_SEPARATOR . $id;
    $itemPath = $entryPath . DIRECTORY_SEPARATOR . 'item';

    if (!mkdir($entryPath, 0700, true) || !rename($path, $itemPath)) {
        if (is_dir($entryPath)) {
            @rmdir($entryPath);
        }
        return false;
    }

    $relativePath = trim(str_replace('\\', '/', substr($path, strlen($root))), '/');
    $metadata = [
        'id' => $id,
        'name' => basename($path),
        'originalPath' => $relativePath,
        'type' => is_dir($itemPath) ? 'folder' : 'file',
        'deletedAt' => date(DATE_ATOM),
        'size' => is_file($itemPath) ? filesize($itemPath) : 0
    ];

    file_put_contents($entryPath . DIRECTORY_SEPARATOR . 'metadata.json', json_encode($metadata), LOCK_EX);
    return $metadata;
}

function listRecycleBin() {
    $entries = [];
    $bin = recycleBinPath();

    foreach (scandir($bin) as $id) {
        if ($id === '.' || $id === '..') {
            continue;
        }

        $metadataPath = $bin . DIRECTORY_SEPARATOR . $id . DIRECTORY_SEPARATOR . 'metadata.json';
        if (!is_file($metadataPath)) {
            continue;
        }

        $metadata = json_decode((string)file_get_contents($metadataPath), true);
        if (is_array($metadata)) {
            $entries[] = $metadata;
        }
    }

    usort($entries, function ($a, $b) {
        return strcmp($b['deletedAt'] ?? '', $a['deletedAt'] ?? '');
    });
    return $entries;
}

function recycleEntryPath($id) {
    if (!preg_match('/^\d{8}-\d{6}-[a-f0-9]{10}$/', $id)) {
        jsonResponse(false, 'Invalid recycle-bin entry.');
    }

    $path = recycleBinPath() . DIRECTORY_SEPARATOR . $id;
    if (!is_dir($path) || !is_file($path . DIRECTORY_SEPARATOR . 'metadata.json')) {
        jsonResponse(false, 'Recycle-bin entry not found.');
    }
    return $path;
}

function restoreRecycleEntry($id) {
    $entryPath = recycleEntryPath($id);
    $metadata = json_decode((string)file_get_contents($entryPath . DIRECTORY_SEPARATOR . 'metadata.json'), true);
    $destination = storageRootPath() . DIRECTORY_SEPARATOR . trim($metadata['originalPath'] ?? '', '/\\');
    $parent = dirname($destination);

    if (!is_array($metadata) || !is_dir($parent) || file_exists($destination)) {
        return [false, 'The original location no longer exists or already contains an item with this name.'];
    }

    if (!rename($entryPath . DIRECTORY_SEPARATOR . 'item', $destination)) {
        return [false, 'The item could not be restored.'];
    }

    @unlink($entryPath . DIRECTORY_SEPARATOR . 'metadata.json');
    @rmdir($entryPath);
    return [true, $metadata];
}

function purgeRecycleEntry($id) {
    $entryPath = recycleEntryPath($id);
    return deleteRecursive($entryPath);
}

function copyRecursive($source, $destination) {
    if (is_file($source)) {
        return copy($source, $destination);
    }

    if (!is_dir($source) || !mkdir($destination)) {
        return false;
    }

    foreach (scandir($source) as $item) {
        if ($item === "." || $item === "..") {
            continue;
        }

        if (!copyRecursive($source . DIRECTORY_SEPARATOR . $item, $destination . DIRECTORY_SEPARATOR . $item)) {
            return false;
        }
    }

    return true;
}
