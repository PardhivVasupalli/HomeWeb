<?php
require_once '../config.php';
require_once '../includes/storage.php';

$file = $_GET['file'] ?? '';
$storageId = getCurrentStorageId();
$root = getStorageRoot($storageId);
$path = $root ? realpath($root . DIRECTORY_SEPARATOR . $file) : false;
$allowedExtensions = ['txt', 'md', 'json', 'csv', 'log', 'xml', 'yml', 'yaml', 'ini', 'js', 'css', 'html', 'php', 'java', 'py', 'sql', 'sh'];
$extension = strtolower(pathinfo($path ?: '', PATHINFO_EXTENSION));

if ($root === false || $path === false || !pathinfo($path, PATHINFO_BASENAME) || !is_file($path)
    || !isAllowedStorageItemPath($path, $storageId) || !in_array($extension, $allowedExtensions, true)) {
    http_response_code(404);
    exit('Text file not found.');
}

$maxPreviewSize = 2 * 1024 * 1024;
$size = filesize($path);
$content = $size <= $maxPreviewSize ? file_get_contents($path) : '';
?>

<?php include '../includes/header.php'; ?>
<?php include '../includes/sidebar.php'; ?>

<main class="main media-main">
    <div class="media-toolbar">
        <a class="watch-action-btn" href="javascript:history.back()"><i class="bi bi-arrow-left"></i>Back</a>
        <a class="watch-action-btn" href="/HomeWeb/api/openFile.php?download=1&file=<?php echo urlencode($file); ?>&storage=<?php echo urlencode($storageId); ?>"><i class="bi bi-download"></i>Download</a>
        <span class="text-secondary small ms-auto"><?php echo number_format($size); ?> bytes · <?php echo strtoupper(htmlspecialchars($extension)); ?></span>
    </div>
    <section class="text-viewer-card">
        <h1 class="media-title mb-3"><?php echo htmlspecialchars(basename($path)); ?></h1>
        <?php if ($size > $maxPreviewSize): ?>
            <p class="text-secondary">This file is larger than 2 MB, so it is available for download but not inline preview.</p>
        <?php else: ?>
            <pre class="text-viewer-content"><code><?php echo htmlspecialchars($content); ?></code></pre>
        <?php endif; ?>
    </section>
</main>

<link rel="stylesheet" href="/HomeWeb/css/player.css">
<?php include '../includes/footer.php'; ?>
