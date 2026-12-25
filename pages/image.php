<?php
require_once '../config.php';
require_once '../includes/storage.php';

$file = $_GET["file"] ?? "";
$storageId = getCurrentStorageId();
$storagePath = getStoragePath($storageId);
$storageRoot = getStorageRoot($storageId);
$path = realpath($storagePath . "/" . $file);

if(!isAllowedStorageItemPath($path, $storageId) || !is_file($path)){
    die("Image not found.");
}

$name = basename($file);
$folderName = str_replace("\\", "/", dirname($file));
$folder = $folderName === "." ? "" : trim($folderName, "/");
$folderPath = dirname($path);
$imageExtensions = ["jpg", "jpeg", "png", "gif", "webp", "bmp"];
$images = [];

foreach(scandir($folderPath) as $item){
    if($item === "." || $item === "..") continue;
    $itemPath = $folderPath . DIRECTORY_SEPARATOR . $item;
    $extension = strtolower(pathinfo($item, PATHINFO_EXTENSION));

    if(is_file($itemPath) && in_array($extension, $imageExtensions, true)){
        $relativePath = $folder ? $folder . "/" . $item : $item;
        $images[] = [
            "name" => $item,
            "file" => $relativePath,
            "active" => realpath($itemPath) === $path
        ];
    }
}

usort($images, function($a, $b){
    return strcasecmp($a["name"], $b["name"]);
});

$activeIndex = 0;
foreach($images as $index => $image){
    if($image["active"]){
        $activeIndex = $index;
        break;
    }
}

$previous = $images[$activeIndex - 1] ?? null;
$next = $images[$activeIndex + 1] ?? null;
$imageInfo = @getimagesize($path);
$nextImageUrl = $next ? '/HomeWeb/pages/image.php?file=' . urlencode($next['file']) . '&storage=' . urlencode($storageId) : '';
?>

<?php include "../includes/header.php"; ?>
<?php include "../includes/sidebar.php"; ?>

<script>
window.HOME_SERVER_FORCE_COLLAPSED_SIDEBAR = true;
window.HOME_SERVER_NEXT_IMAGE = <?php echo json_encode($nextImageUrl); ?>;
</script>

<div class="main media-main">
    <div class="media-viewer-layout">
        <section class="image-stage">
            <div class="media-toolbar">
                <a class="watch-action-btn" href="javascript:history.back()"><i class="bi bi-arrow-left"></i>Back</a>

                <?php if($previous): ?>
                    <a class="watch-action-btn" href="/HomeWeb/pages/image.php?file=<?php echo urlencode($previous["file"]); ?>&storage=<?php echo urlencode($storageId); ?>"><i class="bi bi-chevron-left"></i>Previous</a>
                <?php endif; ?>

                <?php if($next): ?>
                    <a class="watch-action-btn" href="/HomeWeb/pages/image.php?file=<?php echo urlencode($next["file"]); ?>&storage=<?php echo urlencode($storageId); ?>">Next<i class="bi bi-chevron-right"></i></a>
                <?php endif; ?>

                <button class="watch-action-btn" id="zoomInBtn" type="button"><i class="bi bi-zoom-in"></i>Zoom</button>
                <button class="watch-action-btn" id="rotateBtn" type="button"><i class="bi bi-arrow-clockwise"></i>Rotate</button>
                <button class="watch-action-btn" id="slideshowBtn" type="button"><i class="bi bi-play-fill"></i>Slideshow</button>
                <button class="watch-action-btn" id="fullscreenImageBtn" type="button"><i class="bi bi-fullscreen"></i>Fullscreen</button>
            </div>

            <div class="image-frame" id="imageFrame">
                <img id="mainImage" src="/HomeWeb/api/openFile.php?file=<?php echo urlencode($file); ?>&storage=<?php echo urlencode($storageId); ?>" alt="<?php echo htmlspecialchars($name); ?>">
            </div>

            <div class="watch-details">
                <h1><?php echo htmlspecialchars($name); ?></h1>
                <div class="watch-meta">
                    <span><?php echo htmlspecialchars($folder ? $folder : "Home"); ?></span>
                    <span><?php echo date("d M Y H:i", filemtime($path)); ?></span>
                </div>
            </div>
        </section>

        <aside class="watch-sidebar">
            <h2>Images</h2>
            <div class="media-info-card">
                <strong>Photo details</strong>
                <span><?php echo $imageInfo ? (int)$imageInfo[0] . ' × ' . (int)$imageInfo[1] . ' px' : 'Dimensions unavailable'; ?></span>
                <span><?php echo number_format(filesize($path) / 1024 / 1024, 2); ?> MB</span>
                <span><?php echo htmlspecialchars(strtoupper(pathinfo($name, PATHINFO_EXTENSION))); ?></span>
            </div>
            <?php foreach($images as $image): ?>
                <a class="watch-video-card <?php echo $image["active"] ? "active" : ""; ?>" href="/HomeWeb/pages/image.php?file=<?php echo urlencode($image["file"]); ?>&storage=<?php echo urlencode($storageId); ?>">
                    <div class="watch-thumb image-thumb">
                        <img src="/HomeWeb/api/openFile.php?file=<?php echo urlencode($image["file"]); ?>&storage=<?php echo urlencode($storageId); ?>" alt="">
                    </div>
                    <div class="watch-card-body">
                        <strong><?php echo htmlspecialchars($image["name"]); ?></strong>
                    </div>
                </a>
            <?php endforeach; ?>
        </aside>
    </div>
</div>

<link rel="stylesheet" href="/HomeWeb/css/player.css">
<script src="/HomeWeb/js/image.js"></script>

<?php include "../includes/footer.php"; ?>
