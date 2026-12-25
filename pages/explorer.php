<?php
require_once '../config.php';
require_once '../includes/storage.php';
$storageId = getCurrentStorageId();
$storageLocations = getStorageLocations();
$storageAvailable = getStorageRoot($storageId) !== false;
?>

<?php include "../includes/header.php"; ?>
<?php include "../includes/sidebar.php"; ?>

<?php if (!$storageLocations): ?>
    <?php include "../includes/storage-empty.php"; ?>
    <?php include "../includes/footer.php"; exit(); ?>
<?php endif; ?>

<script>
window.HOME_SERVER_IS_ADMIN = <?php echo isset($_SESSION["admin"]) ? "true" : "false"; ?>;
window.HOME_SERVER_STORAGE = "<?php echo htmlspecialchars($storageId); ?>";
window.HOME_SERVER_CSRF = "<?php echo htmlspecialchars(csrfToken()); ?>";
</script>

<div class="main">
    <div class="topbar">
        <div>
            <h2>File Explorer</h2>
            <div class="text-cyan font-head small mt-1" id="breadcrumb">Home</div>
        </div>

        <div class="topbar-right d-flex align-items-center gap-3">
            <input type="text" class="search" id="explorerSearch" placeholder="Search files & folders...">

            <select class="storage-select" id="storageSelect">
                <?php foreach($storageLocations as $id => $storage): ?>
                    <option value="<?php echo htmlspecialchars($id); ?>" <?php echo $id === $storageId ? "selected" : ""; ?>>
                        📁 <?php echo htmlspecialchars($storage["label"]); ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <select class="explorer-sort-select" id="sortSelect" aria-label="Sort files">
                <option value="name-asc">Name: A–Z</option>
                <option value="name-desc">Name: Z–A</option>
                <option value="modified-desc">Modified: newest</option>
                <option value="modified-asc">Modified: oldest</option>
                <option value="size-desc">Size: largest</option>
                <option value="size-asc">Size: smallest</option>
                <option value="type-asc">Type: A–Z</option>
            </select>

            <div class="view-buttons">
                <button class="btn active-view" id="listViewBtn" title="List View">
                    <i class="bi bi-list-ul"></i>
                </button>
                <button class="btn" id="gridViewBtn" title="3D Grid View">
                    <i class="bi bi-grid-3x3-gap-fill"></i>
                </button>
            </div>
        </div>
    </div>

    <?php if (!$storageAvailable): ?>
    <div class="storage-alert" role="alert">
        <i class="bi bi-exclamation-triangle-fill"></i>
        <div><strong>Storage location is unavailable.</strong><span><?php echo htmlspecialchars(getStoragePath($storageId)); ?> cannot be reached. Reconnect the drive or update the configured path in Settings.</span></div>
    </div>
    <?php endif; ?>
    <div class="toolbar mb-3">
        <button class="btn btn-cyber me-2" id="backBtn">
            <i class="bi bi-arrow-left me-1"></i> Back
        </button>
        <button class="btn btn-outline-light me-2" id="refreshBtn">
            <i class="bi bi-arrow-clockwise me-1"></i> Refresh
        </button>
        <?php if(isset($_SESSION["admin"])): ?>
        <button class="btn btn-cyber" id="newFolderBtn">
            <i class="bi bi-folder-plus me-1"></i> New Folder
        </button>
        <?php endif; ?>
    </div>

    <div class="file-command-bar">
        <button class="command-btn" id="downloadSelectedBtn" type="button" disabled title="Download File">
            <i class="bi bi-cloud-arrow-down-fill text-cyan"></i>
            <span>Download</span>
        </button>

        <?php if(isset($_SESSION["admin"])): ?>
        <button class="command-btn" id="renameSelectedBtn" type="button" disabled title="Rename">
            <i class="bi bi-pencil-square text-cyan"></i>
            <span>Rename</span>
        </button>

        <button class="command-btn" id="copySelectedBtn" type="button" disabled title="Copy">
            <i class="bi bi-files text-cyan"></i>
            <span>Copy</span>
        </button>

        <button class="command-btn" id="moveSelectedBtn" type="button" disabled title="Move">
            <i class="bi bi-folder-symlink-fill text-cyan"></i>
            <span>Move</span>
        </button>

        <button class="command-btn" id="favoriteSelectedBtn" type="button" disabled title="Favorite">
            <i class="bi bi-star-fill text-amber"></i>
            <span>Favorite</span>
        </button>

        <button class="command-btn accent" id="pasteHereBtn" type="button" disabled title="Paste here">
            <i class="bi bi-clipboard-check-fill"></i>
            <span>Paste Here</span>
        </button>

        <button class="command-btn" id="cancelClipboardBtn" type="button" disabled title="Cancel operation">
            <i class="bi bi-x-circle-fill"></i>
            <span>Cancel</span>
        </button>

        <button class="command-btn danger" id="deleteSelectedBtn" type="button" disabled title="Delete">
            <i class="bi bi-trash3-fill"></i>
            <span>Delete</span>
        </button>
        <?php endif; ?>

        <span class="selected-item-label" id="selectedItemLabel">Select an item</span>
    </div>

    <table class="table explorer-table">
        <thead>
            <tr>
                <th>Item Name</th>
                <th style="width:160px">Category</th>
                <th style="width:120px">Size</th>
                <th style="width:180px">Last Modified</th>
            </tr>
        </thead>
        <tbody id="explorerGrid"></tbody>
    </table>

<div id="gridContainer" style="display:none;"></div>
</div>

<div class="explorer-context-menu" id="explorerContextMenu" role="menu" aria-hidden="true">
    <button type="button" data-context-action="open"><i class="bi bi-box-arrow-up-right"></i>Open</button>
    <button type="button" data-context-action="download"><i class="bi bi-download"></i>Download</button>
    <?php if(isset($_SESSION['admin'])): ?>
    <button type="button" data-context-action="favorite"><i class="bi bi-star"></i>Add to favorites</button>
    <button type="button" data-context-action="share"><i class="bi bi-share-fill"></i>Create share link</button>
    <button type="button" data-context-action="rename"><i class="bi bi-pencil"></i>Rename</button>
    <button type="button" data-context-action="copy"><i class="bi bi-files"></i>Copy</button>
    <button type="button" data-context-action="move"><i class="bi bi-folder-symlink"></i>Move</button>
    <button type="button" data-context-action="delete" class="context-danger"><i class="bi bi-trash3"></i>Move to recycle bin</button>
    <?php endif; ?>
</div>

<link rel="stylesheet" href="/HomeWeb/css/explorer.css">
<script src="/HomeWeb/js/explorer.js"></script>

<div class="modal fade" id="videoModal" tabindex="-1">
    <div class="modal-dialog modal-xl modal-dialog-centered">
        <div class="modal-content glass-modal">
            <div class="modal-header border-bottom border-secondary border-opacity-25">
                <h5 class="modal-title font-head text-white" id="videoTitle">Video Player</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-0">
                <video id="videoPlayer" controls autoplay style="width:100%; max-height:80vh; background:black;"></video>
            </div>
        </div>
    </div>
</div>

<script>
document.getElementById("videoModal").addEventListener("hidden.bs.modal", function () {
    const player = document.getElementById("videoPlayer");
    if (player) {
        player.pause();
        player.src = "";
    }
});
</script>

<?php include "../includes/footer.php"; ?>
