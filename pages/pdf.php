<?php
require_once '../config.php';
require_once '../includes/storage.php';

$file = $_GET["file"] ?? "";
$storageId = getCurrentStorageId();
$storagePath = getStoragePath($storageId);
$storageRoot = getStorageRoot($storageId);
$path = realpath($storagePath . "/" . $file);

if(!isAllowedStorageItemPath($path, $storageId) || !is_file($path)){
    die("PDF not found.");
}

$name = basename($file);
?>

<?php include "../includes/header.php"; ?>
<?php include "../includes/sidebar.php"; ?>

<div class="main media-main">
    <div class="media-toolbar">
        <a class="watch-action-btn" href="javascript:history.back()"><i class="bi bi-arrow-left"></i>Back</a>
        <a class="watch-action-btn" href="/HomeWeb/api/openFile.php?download=1&file=<?php echo urlencode($file); ?>&storage=<?php echo urlencode($storageId); ?>"><i class="bi bi-download"></i>Download</a>
        <a class="watch-action-btn" href="/HomeWeb/api/openFile.php?file=<?php echo urlencode($file); ?>&storage=<?php echo urlencode($storageId); ?>" target="_blank"><i class="bi bi-box-arrow-up-right"></i>Open</a>
    </div>

    <h1 class="media-title"><?php echo htmlspecialchars($name); ?></h1>
    <iframe class="pdf-frame" src="/HomeWeb/api/openFile.php?file=<?php echo urlencode($file); ?>&storage=<?php echo urlencode($storageId); ?>"></iframe>
</div>

<link rel="stylesheet" href="/HomeWeb/css/player.css">

<?php include "../includes/footer.php"; ?>
