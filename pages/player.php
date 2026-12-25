<?php
require_once '../config.php';
require_once '../includes/storage.php';

$file = $_GET["file"] ?? "";
$storageId = getCurrentStorageId();
$storagePath = getStoragePath($storageId);
$storageRoot = getStorageRoot($storageId);
$path = realpath($storagePath . "/" . $file);

if(!isAllowedStorageItemPath($path, $storageId) || !is_file($path)){
    die("Video not found.");
}

$name = basename($file);
$folderName = str_replace("\\", "/", dirname($file));
$folder = $folderName === "." ? "" : trim($folderName, "/");
$folderPath = dirname($path);
$videoExtensions = ["mp4", "mkv", "avi", "webm", "mov"];
$videos = [];

foreach(scandir($folderPath) as $item){
    if($item === "." || $item === ".."){
        continue;
    }

    $itemPath = $folderPath . DIRECTORY_SEPARATOR . $item;

    if(!is_file($itemPath)){
        continue;
    }

    $extension = strtolower(pathinfo($item, PATHINFO_EXTENSION));

    if(!in_array($extension, $videoExtensions, true)){
        continue;
    }

    $relativePath = $folder ? $folder . "/" . $item : $item;

    $videos[] = [
        "name" => $item,
        "file" => $relativePath,
        "size" => filesize($itemPath),
        "modified" => filemtime($itemPath),
        "active" => realpath($itemPath) === $path
    ];
}

usort($videos, function($a, $b){
    return strcasecmp($a["name"], $b["name"]);
});

function playerFormatBytes($bytes) {
    if($bytes < 1024) return $bytes . " B";
    if($bytes < 1024 * 1024) return round($bytes / 1024, 1) . " KB";
    if($bytes < 1024 * 1024 * 1024) return round($bytes / 1024 / 1024, 1) . " MB";
    return round($bytes / 1024 / 1024 / 1024, 1) . " GB";
}
?>

<?php include "../includes/header.php"; ?>
<?php include "../includes/sidebar.php"; ?>

<script>
window.HOME_SERVER_FORCE_COLLAPSED_SIDEBAR = true;
</script>

<div class="main player-main">
    <div class="watch-layout">
        <section class="watch-primary">
            <div class="watch-video-shell">
                <video controls autoplay id="videoPlayer">
                    <source src="/HomeWeb/api/openFile.php?file=<?php echo urlencode($file); ?>&storage=<?php echo urlencode($storageId); ?>">
                </video>
            </div>

            <div class="watch-details">
                <h1><?php echo htmlspecialchars($name); ?></h1>

                <div class="watch-meta">
                    <span><?php echo htmlspecialchars($folder ? $folder : "Home"); ?></span>
                    <span><?php echo playerFormatBytes(filesize($path)); ?></span>
                    <span><?php echo date("d M Y H:i", filemtime($path)); ?></span>
                </div>

                <div class="watch-actions">
                    <a class="watch-action-btn" href="javascript:history.back()">
                        <i class="bi bi-arrow-left"></i>
                        Back to Explorer
                    </a>

                    <a class="watch-action-btn" href="/HomeWeb/api/openFile.php?download=1&file=<?php echo urlencode($file); ?>&storage=<?php echo urlencode($storageId); ?>">
                        <i class="bi bi-download"></i>
                        Download
                    </a>

                    <button class="watch-action-btn" id="theaterModeBtn" type="button">
                        <i class="bi bi-aspect-ratio"></i>
                        Theater
                    </button>

                    <label class="watch-speed-control" for="playbackSpeed">Speed
                        <select id="playbackSpeed">
                            <option value="0.5">0.5×</option>
                            <option value="0.75">0.75×</option>
                            <option value="1" selected>1×</option>
                            <option value="1.25">1.25×</option>
                            <option value="1.5">1.5×</option>
                            <option value="2">2×</option>
                        </select>
                    </label>
                </div>
            </div>
        </section>

        <aside class="watch-sidebar">
            <h2>Up next</h2>

            <?php if(count($videos) <= 1): ?>
                <div class="watch-empty">No other videos in this folder.</div>
            <?php endif; ?>

            <?php foreach($videos as $video): ?>
                <a class="watch-video-card <?php echo $video["active"] ? "active" : ""; ?>" href="/HomeWeb/pages/player.php?file=<?php echo urlencode($video["file"]); ?>&storage=<?php echo urlencode($storageId); ?>">
                    <div class="watch-thumb">
                        <i class="bi bi-play-fill"></i>
                    </div>

                    <div class="watch-card-body">
                        <strong><?php echo htmlspecialchars($video["name"]); ?></strong>
                        <span><?php echo playerFormatBytes($video["size"]); ?> &middot; <?php echo date("d M Y", $video["modified"]); ?></span>
                    </div>
                </a>
            <?php endforeach; ?>
        </aside>
    </div>
</div>

<link rel="stylesheet" href="/HomeWeb/css/player.css">
<script src="/HomeWeb/js/player.js"></script>

<?php include "../includes/footer.php"; ?>
