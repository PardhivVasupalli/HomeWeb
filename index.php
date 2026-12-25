<?php
require_once 'config.php';
require_once 'includes/storage.php';

function formatBytes($bytes) {
    if ($bytes < 1024) return $bytes . " B";
    if ($bytes < 1024 * 1024) return round($bytes / 1024, 1) . " KB";
    if ($bytes < 1024 * 1024 * 1024) return round($bytes / 1024 / 1024, 1) . " MB";
    return round($bytes / 1024 / 1024 / 1024, 2) . " GB";
}

function scanDashboardStorage($root) {
    $stats = [
        "files" => 0,
        "folders" => 0,
        "photos" => 0,
        "videos" => 0,
        "music" => 0,
        "documents" => 0,
        "recent" => [],
        "largest" => []
    ];

    if (!is_dir($root)) return $stats;

    $photoExt = ["jpg", "jpeg", "png", "gif", "webp", "bmp"];
    $videoExt = ["mp4", "mkv", "avi", "webm", "mov"];
    $musicExt = ["mp3", "wav", "flac", "m4a", "aac"];
    $documentExt = ["pdf", "doc", "docx", "txt", "ppt", "pptx", "xls", "xlsx"];

    try {
        $directory = new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS);
    } catch (UnexpectedValueException $exception) {
        return $stats;
    }

    $excludedDirectories = array_map('strtolower', [RECYCLE_BIN_NAME, '$RECYCLE.BIN', 'System Volume Information']);
    $filtered = new RecursiveCallbackFilterIterator($directory, function($item) use ($excludedDirectories) {
        return !$item->isDir() || !in_array(strtolower($item->getFilename()), $excludedDirectories, true);
    });
    $iterator = new RecursiveIteratorIterator(
        $filtered,
        RecursiveIteratorIterator::SELF_FIRST,
        RecursiveIteratorIterator::CATCH_GET_CHILD
    );

    foreach ($iterator as $item) {
        $relativePath = trim(str_replace('\\', '/', substr($item->getPathname(), strlen($root))), '/');
        if ($relativePath === RECYCLE_BIN_NAME || strpos($relativePath, RECYCLE_BIN_NAME . '/') === 0) {
            continue;
        }
        if ($item->isDir()) {
            $stats["folders"]++;
            continue;
        }

        if (!$item->isFile()) continue;

        $extension = strtolower(pathinfo($item->getFilename(), PATHINFO_EXTENSION));
        $fileData = [
            "name" => $item->getFilename(),
            "modified" => $item->getMTime(),
            "size" => $item->getSize(),
            "extension" => $extension
        ];

        $stats["files"]++;
        $stats["recent"][] = $fileData;
        $stats["largest"][] = $fileData;

        if (in_array($extension, $photoExt, true)) {
            $stats["photos"]++;
        } elseif (in_array($extension, $videoExt, true)) {
            $stats["videos"]++;
        } elseif (in_array($extension, $musicExt, true)) {
            $stats["music"]++;
        } elseif (in_array($extension, $documentExt, true)) {
            $stats["documents"]++;
        }
    }

    usort($stats["recent"], function($a, $b) {
        return $b["modified"] <=> $a["modified"];
    });

    usort($stats["largest"], function($a, $b) {
        return $b["size"] <=> $a["size"];
    });

    $stats["recent"] = array_slice($stats["recent"], 0, 6);
    $stats["largest"] = array_slice($stats["largest"], 0, 6);

    return $stats;
}

$storageId = getCurrentStorageId();
$storageLocations = getStorageLocations();
$storagePath = getStoragePath($storageId);
$storageRoot = getStorageRoot($storageId);
$dashboardStats = scanDashboardStorage($storageRoot ?: $storagePath);
$totalSpace = $storageRoot ? disk_total_space($storageRoot) : 0;
$freeSpace = $storageRoot ? disk_free_space($storageRoot) : 0;
$usedSpace = max(0, $totalSpace - $freeSpace);
$usedPercent = $totalSpace > 0 ? round(($usedSpace / $totalSpace) * 100) : 0;
$freePercent = $totalSpace > 0 ? round(($freeSpace / $totalSpace) * 100) : 0;

function dashboardExplorerUrl($storageId, $filter) {
    return "/HomeWeb/pages/explorer.php?storage=" . urlencode($storageId) . "&filter=" . urlencode($filter);
}
?>

<?php include "includes/header.php"; ?>
<?php include "includes/sidebar.php"; ?>

<?php if (!$storageLocations): ?>
    <?php include "includes/storage-empty.php"; ?>
    <?php include "includes/footer.php"; exit(); ?>
<?php endif; ?>

<div class="main">
    <div class="topbar">
        <div>
            <h2>Dashboard Overview</h2>
            <p class="text-secondary mb-0 small font-head">Storage overview</p>
        </div>
        <div class="d-flex align-items-center gap-3">
            <span class="badge bg-cyan-soft text-cyan px-3 py-2 border border-cyan-soft rounded-pill font-head">
                <span class="spinner-grow spinner-grow-sm me-2 text-cyan" role="status"></span>
                Server Online
            </span>
            <form method="GET">
                <select class="storage-select" name="storage" onchange="this.form.submit()">
                    <?php foreach($storageLocations as $id => $storage): ?>
                        <option value="<?php echo htmlspecialchars($id); ?>" <?php echo $id === $storageId ? "selected" : ""; ?>>
                            📁 <?php echo htmlspecialchars($storage["label"]); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </form>
        </div>
    </div>

    <?php if (!$storageRoot): ?>
    <div class="dashboard-storage-alert" role="alert">
        <i class="bi bi-exclamation-triangle-fill"></i>
        <div><strong>Storage location is unavailable.</strong><span><?php echo htmlspecialchars($storagePath); ?> cannot be reached. Reconnect the drive or update the configured path in Settings.</span></div>
    </div>
    <?php endif; ?>

    <section class="dashboard-quick-actions" aria-label="Quick actions">
        <a href="/HomeWeb/pages/upload.php?storage=<?php echo urlencode($storageId); ?>"><i class="bi bi-cloud-arrow-up-fill"></i><span>Upload files</span></a>
        <a href="/HomeWeb/pages/explorer.php?storage=<?php echo urlencode($storageId); ?>"><i class="bi bi-folder2-open"></i><span>Browse files</span></a>
        <a href="/HomeWeb/pages/favorites.php"><i class="bi bi-star-fill"></i><span>Favorites</span></a>
        <?php if(isAdmin()): ?><a href="/HomeWeb/pages/settings.php"><i class="bi bi-gear-fill"></i><span>Control center</span></a><?php endif; ?>
    </section>

    <div class="row g-4 mb-5">
        <div class="col-lg-3 col-md-6">
            <div class="dashboard-card tilt-card">
                <div class="d-flex justify-content-between align-items-start">
                    <div class="card-icon-box icon-cyan">
                        <i class="bi bi-hdd-network-fill"></i>
                    </div>
                    <span class="badge bg-cyan-soft text-cyan px-3 py-1 rounded-pill fw-bold"><?php echo $usedPercent; ?>% Used</span>
                </div>
                <div>
                    <h5>Storage Capacity</h5>
                    <div class="progress my-2">
                        <div class="progress-bar" style="width:<?php echo $usedPercent; ?>%"></div>
                    </div>
                    <div class="d-flex justify-content-between small">
                        <strong class="text-cyan"><?php echo formatBytes($usedSpace); ?></strong>
                        <span class="text-secondary">of <?php echo formatBytes($totalSpace); ?></span>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-3 col-md-6">
            <a class="dashboard-card dashboard-link-card tilt-card" href="<?php echo dashboardExplorerUrl($storageId, "folders"); ?>">
                <div class="card-icon-box icon-amber">
                    <i class="bi bi-folder-fill"></i>
                </div>
                <div>
                    <h5>Directories</h5>
                    <h1><?php echo $dashboardStats["folders"]; ?></h1>
                </div>
            </a>
        </div>

        <div class="col-lg-3 col-md-6">
            <a class="dashboard-card dashboard-link-card tilt-card" href="<?php echo dashboardExplorerUrl($storageId, "files"); ?>">
                <div class="card-icon-box icon-blue">
                    <i class="bi bi-files"></i>
                </div>
                <div>
                    <h5>Total Files</h5>
                    <h1><?php echo $dashboardStats["files"]; ?></h1>
                </div>
            </a>
        </div>

        <div class="col-lg-3 col-md-6">
            <a class="dashboard-card dashboard-link-card tilt-card" href="<?php echo dashboardExplorerUrl($storageId, "photos"); ?>">
                <div class="card-icon-box icon-emerald">
                    <i class="bi bi-image-fill"></i>
                </div>
                <div>
                    <h5>Photos & Gallery</h5>
                    <h1><?php echo $dashboardStats["photos"]; ?></h1>
                </div>
            </a>
        </div>

        <div class="col-lg-3 col-md-6">
            <a class="dashboard-card dashboard-link-card tilt-card" href="<?php echo dashboardExplorerUrl($storageId, "videos"); ?>">
                <div class="card-icon-box icon-rose">
                    <i class="bi bi-film"></i>
                </div>
                <div>
                    <h5>Videos & Movies</h5>
                    <h1><?php echo $dashboardStats["videos"]; ?></h1>
                </div>
            </a>
        </div>

        <div class="col-lg-3 col-md-6">
            <a class="dashboard-card dashboard-link-card tilt-card" href="<?php echo dashboardExplorerUrl($storageId, "music"); ?>">
                <div class="card-icon-box icon-purple">
                    <i class="bi bi-music-note-beamed"></i>
                </div>
                <div>
                    <h5>Music & Audio</h5>
                    <h1><?php echo $dashboardStats["music"]; ?></h1>
                </div>
            </a>
        </div>

        <div class="col-lg-3 col-md-6">
            <a class="dashboard-card dashboard-link-card tilt-card" href="<?php echo dashboardExplorerUrl($storageId, "documents"); ?>">
                <div class="card-icon-box icon-teal">
                    <i class="bi bi-file-earmark-text-fill"></i>
                </div>
                <div>
                    <h5>Documents</h5>
                    <h1><?php echo $dashboardStats["documents"]; ?></h1>
                </div>
            </a>
        </div>

        <div class="col-lg-3 col-md-6">
            <div class="dashboard-card tilt-card">
                <div class="card-icon-box icon-green">
                    <i class="bi bi-pie-chart-fill"></i>
                </div>
                <div>
                    <h5>Free Available</h5>
                    <h1><?php echo $freePercent; ?>%</h1>
                    <small class="text-cyan font-head"><?php echo formatBytes($freeSpace); ?> free space</small>
                </div>
            </div>
        </div>
    </div>

    <div class="dashboard-lists">
        <section class="recent-files">
            <h3 class="font-head mb-4 text-cyan"><i class="bi bi-lightning-charge-fill me-2"></i>Recent Activity</h3>
            <?php if(empty($dashboardStats["recent"])): ?>
                <div class="file-item text-secondary">No recent files found.</div>
            <?php endif; ?>

            <?php foreach($dashboardStats["recent"] as $file): ?>
                <div class="file-item tilt-card">
                    <div class="file-item-icon">
                        <i class="bi bi-file-earmark-arrow-up-fill"></i>
                    </div>
                    <span><?php echo htmlspecialchars($file["name"]); ?></span>
                    <small><span class="text-cyan fw-bold"><?php echo formatBytes($file["size"]); ?></span> • <?php echo date("d M H:i", $file["modified"]); ?></small>
                </div>
            <?php endforeach; ?>
        </section>

        <section class="recent-files">
            <h3 class="font-head mb-4 text-purple"><i class="bi bi-hdd-stack-fill me-2"></i>Largest Files</h3>
            <?php if(empty($dashboardStats["largest"])): ?>
                <div class="file-item text-secondary">No files found.</div>
            <?php endif; ?>

            <?php foreach($dashboardStats["largest"] as $file): ?>
                <div class="file-item tilt-card">
                    <div class="file-item-icon" style="background: rgba(139, 92, 246, 0.15); color: #8b5cf6;">
                        <i class="bi bi-file-earmark-bar-graph-fill"></i>
                    </div>
                    <span><?php echo htmlspecialchars($file["name"]); ?></span>
                    <small><span class="badge bg-purple-soft text-purple fw-bold px-3 py-1"><?php echo formatBytes($file["size"]); ?></span></small>
                </div>
            <?php endforeach; ?>
        </section>
    </div>
</div>

<?php include "includes/footer.php"; ?>
