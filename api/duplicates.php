<?php

require_once '../config.php';
require_once '../includes/storage.php';
require_once 'fileActionHelpers.php';

header('Content-Type: application/json');
requireAdmin();

$root = storageRootPath();
$bySize = [];
$scanned = 0;
$limit = 3000;

try {
    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::LEAVES_ONLY
    );
    foreach ($iterator as $item) {
        if (!$item->isFile()) continue;
        $fullPath = $item->getPathname();
        $relativePath = trim(str_replace('\\', '/', substr($fullPath, strlen($root))), '/');
        if ($relativePath === RECYCLE_BIN_NAME || strpos($relativePath, RECYCLE_BIN_NAME . '/') === 0) continue;
        $size = $item->getSize();
        if ($size <= 0) continue;
        $bySize[$size][] = ['path' => $relativePath, 'fullPath' => $fullPath];
        if (++$scanned >= $limit) break;
    }
} catch (UnexpectedValueException $exception) {
    // Unreadable directories are skipped; the scan remains useful for accessible files.
}

$byHash = [];
foreach ($bySize as $size => $items) {
    if (count($items) < 2) continue;
    foreach ($items as $item) {
        $hash = @hash_file('sha256', $item['fullPath']);
        if ($hash) $byHash[$size . ':' . $hash][] = $item['path'];
    }
}

$groups = [];
foreach ($byHash as $key => $paths) {
    if (count($paths) > 1) {
        [$size] = explode(':', $key, 2);
        $groups[] = ['size' => (int)$size, 'paths' => $paths];
    }
}

echo json_encode(['success' => true, 'groups' => array_slice($groups, 0, 50), 'scanned' => $scanned, 'truncated' => $scanned >= $limit]);
