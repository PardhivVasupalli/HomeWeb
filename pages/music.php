<?php
require_once '../config.php';
require_once '../includes/storage.php';

$file = $_GET["file"] ?? "";
$storageId = getCurrentStorageId();
$storagePath = getStoragePath($storageId);
$storageRoot = getStorageRoot($storageId);
$path = realpath($storagePath . "/" . $file);

if(!isAllowedStorageItemPath($path, $storageId) || !is_file($path)){
    die("Audio not found.");
}

$name = basename($file);
$folderName = str_replace("\\", "/", dirname($file));
$folder = $folderName === "." ? "" : trim($folderName, "/");
$folderPath = dirname($path);
$audioExtensions = ["mp3", "wav", "flac", "m4a", "aac"];
$tracks = [];

foreach(scandir($folderPath) as $item){
    if($item === "." || $item === "..") continue;
    $itemPath = $folderPath . DIRECTORY_SEPARATOR . $item;
    $extension = strtolower(pathinfo($item, PATHINFO_EXTENSION));

    if(is_file($itemPath) && in_array($extension, $audioExtensions, true)){
        $tracks[] = [
            "name" => $item,
            "file" => $folder ? $folder . "/" . $item : $item,
            "active" => realpath($itemPath) === $path
        ];
    }
}

usort($tracks, function($a, $b){
    return strcasecmp($a["name"], $b["name"]);
});

$activeIndex = 0;
foreach ($tracks as $index => $track) {
    if ($track['active']) {
        $activeIndex = $index;
        break;
    }
}
$previousTrack = $tracks[$activeIndex - 1] ?? null;
$nextTrack = $tracks[$activeIndex + 1] ?? null;
?>

<?php include "../includes/header.php"; ?>
<?php include "../includes/sidebar.php"; ?>

<div class="main media-main">
    <div class="music-layout">
        <section class="music-player-card">
            <i class="bi bi-music-note-beamed"></i>
            <h1><?php echo htmlspecialchars($name); ?></h1>
            <p><?php echo htmlspecialchars($folder ? $folder : "Home"); ?></p>
            <audio id="musicPlayer" controls autoplay src="/HomeWeb/api/openFile.php?file=<?php echo urlencode($file); ?>&storage=<?php echo urlencode($storageId); ?>"></audio>
            <div class="music-controls">
                <?php if($previousTrack): ?><a class="watch-action-btn" href="/HomeWeb/pages/music.php?file=<?php echo urlencode($previousTrack['file']); ?>&storage=<?php echo urlencode($storageId); ?>"><i class="bi bi-skip-backward-fill"></i>Previous</a><?php endif; ?>
                <button class="watch-action-btn" id="shuffleBtn" type="button"><i class="bi bi-shuffle"></i>Shuffle</button>
                <button class="watch-action-btn" id="repeatBtn" type="button"><i class="bi bi-repeat"></i>Repeat off</button>
                <?php if($nextTrack): ?><a class="watch-action-btn" href="/HomeWeb/pages/music.php?file=<?php echo urlencode($nextTrack['file']); ?>&storage=<?php echo urlencode($storageId); ?>">Next<i class="bi bi-skip-forward-fill"></i></a><?php endif; ?>
            </div>
        </section>

        <aside class="watch-sidebar">
            <h2>Playlist</h2>
            <?php foreach($tracks as $track): ?>
                <a class="watch-video-card <?php echo $track["active"] ? "active" : ""; ?>" href="/HomeWeb/pages/music.php?file=<?php echo urlencode($track["file"]); ?>&storage=<?php echo urlencode($storageId); ?>">
                    <div class="watch-thumb"><i class="bi bi-music-note"></i></div>
                    <div class="watch-card-body">
                        <strong><?php echo htmlspecialchars($track["name"]); ?></strong>
                    </div>
                </a>
            <?php endforeach; ?>
        </aside>
    </div>
</div>

<link rel="stylesheet" href="/HomeWeb/css/player.css">
<script>
window.HOME_SERVER_MUSIC_TRACKS = <?php echo json_encode(array_values(array_map(function($track) use ($storageId) {
    return '/HomeWeb/pages/music.php?file=' . urlencode($track['file']) . '&storage=' . urlencode($storageId);
}, $tracks))); ?>;
window.HOME_SERVER_MUSIC_NEXT = <?php echo json_encode($nextTrack ? '/HomeWeb/pages/music.php?file=' . urlencode($nextTrack['file']) . '&storage=' . urlencode($storageId) : ''); ?>;
</script>
<script src="/HomeWeb/js/music.js"></script>

<?php include "../includes/footer.php"; ?>
