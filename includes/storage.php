<?php

require_once __DIR__ . '/security.php';
startSecureSession();

function getDriveStorageConfig($letter) {
    return [
        'label' => 'Drive ' . $letter . ':',
        'path' => $letter . ':/HomeWebFiles',
        'createIfMissing' => true
    ];
}

function getEnabledStorageIds() {
    $settingsPath = APP_DATA_PATH . '/storage-locations.json';
    $saved = is_file($settingsPath) ? json_decode(file_get_contents($settingsPath), true) : null;
    if (!is_array($saved) || !isset($saved['enabled']) || !is_array($saved['enabled'])) {
        return [];
    }
    return $saved['enabled'];
}

function getStorageLocations() {
    $enabled = getEnabledStorageIds();
    $selected = [];
    foreach ($enabled as $id) {
        if (!is_string($id)) continue;
        if (preg_match('/^drive_([a-z])$/', $id, $match)) {
            $selected[$id] = getDriveStorageConfig(strtoupper($match[1]));
        }
    }
    return $selected;
}

function getSelectableStorageLocations() {
    $locations = [];
    if (PHP_OS_FAMILY === 'Windows') {
        foreach (range('A', 'Z') as $letter) {
            if (is_dir($letter . ':/')) {
                $locations['drive_' . strtolower($letter)] = getDriveStorageConfig($letter);
            }
        }
    }
    foreach (getStorageLocations() as $id => $location) {
        if (!isset($locations[$id])) $locations[$id] = $location;
    }
    return $locations;
}

function saveEnabledStorageIds($ids) {
    $available = getSelectableStorageLocations();
    $selected = array_values(array_unique(array_filter($ids, function($id) use ($available) {
        return is_string($id) && isset($available[$id]);
    })));
    return file_put_contents(APP_DATA_PATH . '/storage-locations.json', json_encode(['enabled' => $selected], JSON_PRETTY_PRINT), LOCK_EX) !== false;
}

function getCurrentStorageId() {
    $locations = getStorageLocations();
    if (!$locations) {
        unset($_SESSION['storage']);
        return null;
    }
    $requested = $_GET["storage"] ?? $_POST["storage"] ?? $_SESSION["storage"] ?? null;

    if (!is_string($requested) || !isset($locations[$requested])) {
        $requested = array_key_first($locations);
    }

    $_SESSION["storage"] = $requested;
    return $requested;
}

function getStorageConfig($storageId = null) {
    $locations = getStorageLocations();
    $storageId = $storageId ?? getCurrentStorageId();
    return $storageId !== null ? ($locations[$storageId] ?? null) : null;
}

function getStoragePath($storageId = null) {
    $config = getStorageConfig($storageId);
    return $config['path'] ?? '';
}

function getStorageRoot($storageId = null) {
    $config = getStorageConfig($storageId);
    if ($config === null) return false;
    $path = $config['path'];

    if (!is_dir($path) && !empty($config['createIfMissing'])) {
        @mkdir($path, 0750, true);
    }

    $root = realpath($path);
    return $root === false ? false : $root;
}

function isAllowedStorageItemPath($path, $storageId = null) {
    $root = getStorageRoot($storageId);
    if ($root === false || $path === false || $path === $root || strpos($path, $root . DIRECTORY_SEPARATOR) !== 0) {
        return false;
    }

    $recycleBin = $root . DIRECTORY_SEPARATOR . RECYCLE_BIN_NAME;
    return $path !== $recycleBin && strpos($path, $recycleBin . DIRECTORY_SEPARATOR) !== 0;
}

function isAllowedStorageFolderPath($path, $storageId = null) {
    $root = getStorageRoot($storageId);
    if ($root === false || $path === false || !is_dir($path)) {
        return false;
    }

    return $path === $root || isAllowedStorageItemPath($path, $storageId);
}

function buildStorageQuery($storageId = null) {
    return "storage=" . urlencode($storageId ?: getCurrentStorageId());
}
