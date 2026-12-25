<?php

require_once "../config.php";
require_once "../includes/storage.php";

header("Content-Type: application/json");

$query = trim($_GET["q"] ?? "");
$storageRoot = getStorageRoot();
$results = [];

if ($storageRoot === false || $query === "") {
    echo json_encode([]);
    exit();
}

$queryLower = strtolower($query);
$maxResults = 200;

$iterator = new RecursiveIteratorIterator(
    new RecursiveDirectoryIterator($storageRoot, FilesystemIterator::SKIP_DOTS),
    RecursiveIteratorIterator::SELF_FIRST
);

foreach ($iterator as $item) {
    if (count($results) >= $maxResults) {
        break;
    }

    $name = $item->getFilename();

    $relativePath = trim(str_replace("\\", "/", substr($item->getPathname(), strlen($storageRoot))), "/");
    if ($relativePath === RECYCLE_BIN_NAME || strpos($relativePath, RECYCLE_BIN_NAME . '/') === 0) {
        continue;
    }

    if (strpos(strtolower($name), $queryLower) === false) {
        continue;
    }

    $fullPath = $item->getPathname();
    $type = $item->isDir() ? "folder" : "file";

    $results[] = [
        "name" => $name,
        "path" => $relativePath,
        "parent" => trim(str_replace("\\", "/", dirname($relativePath)), "."),
        "type" => $type,
        "extension" => $type === "file" ? strtolower(pathinfo($name, PATHINFO_EXTENSION)) : "",
        "size" => $item->isFile() ? $item->getSize() : 0,
        "modified" => date("d M Y H:i", $item->getMTime()),
        "modifiedTimestamp" => $item->getMTime()
    ];
}

echo json_encode($results);
