<?php
require_once '../config.php';
require_once '../includes/storage.php';
$storageId = getCurrentStorageId();
$storageLocations = getStorageLocations();
$storageAvailable = getStorageRoot($storageId) !== false;
$canUpload = isAdmin();
?>

<?php include "../includes/header.php"; ?>
<?php include "../includes/sidebar.php"; ?>

<?php if (!$storageLocations): ?>
    <?php include "../includes/storage-empty.php"; ?>
    <?php include "../includes/footer.php"; exit(); ?>
<?php endif; ?>

<script>
window.HOME_SERVER_STORAGE = "<?php echo htmlspecialchars($storageId); ?>";
window.HOME_SERVER_CSRF = "<?php echo htmlspecialchars(csrfToken()); ?>";
window.HOME_SERVER_STORAGE_AVAILABLE = <?php echo $storageAvailable ? 'true' : 'false'; ?>;
window.HOME_SERVER_CAN_UPLOAD = <?php echo $canUpload ? 'true' : 'false'; ?>;
</script>

<div class="main">
    <div class="topbar">
        <div>
            <h2>Upload Center</h2>
            <div class="text-cyan font-outfit small mt-1" id="uploadBreadcrumb">Home</div>
        </div>

        <div class="d-flex align-items-center gap-3">
            <span class="badge bg-cyan-soft text-cyan border border-cyan-soft px-3 py-2">
                <i class="bi bi-lightning-charge-fill me-1"></i> Large file uploads
            </span>
            <select class="storage-select upload-storage-select" id="uploadStorageSelect">
                <?php foreach($storageLocations as $id => $storage): ?>
                    <option value="<?php echo htmlspecialchars($id); ?>" <?php echo $id === $storageId ? "selected" : ""; ?>>
                        📁 <?php echo htmlspecialchars($storage["label"]); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>

    <div class="upload-layout">
        <?php if (!$canUpload): ?>
        <div class="storage-alert" role="alert">
            <i class="bi bi-shield-lock-fill"></i>
            <div><strong>Admin sign-in is required to upload files.</strong><span>Browse files as a guest, then use Admin Login in the sidebar to add or change storage content.</span></div>
        </div>
        <?php endif; ?>
        <?php if (!$storageAvailable): ?>
        <div class="storage-alert" role="alert">
            <i class="bi bi-exclamation-triangle-fill"></i>
            <div><strong>Storage location is unavailable.</strong><span><?php echo htmlspecialchars(getStoragePath($storageId)); ?> cannot be reached. Reconnect the drive or update the configured path in Settings before uploading.</span></div>
        </div>
        <?php endif; ?>
        <section class="upload-panel upload-destination">
            <div class="upload-panel-header">
                <div>
                    <h4>Destination Folder</h4>
                    <p>Select target folder for uploaded items.</p>
                </div>

                <button class="btn btn-outline-light btn-sm rounded-3" id="uploadBackBtn" type="button">
                    <i class="bi bi-arrow-left me-1"></i> Back
                </button>
            </div>

            <div class="folder-list" id="uploadFolderList"></div>
        </section>

        <section class="upload-panel">
            <div class="upload-panel-header">
                <div>
                    <h4>Select Files</h4>
                    <p>Upload files to the selected folder.</p>
                </div>
            </div>

            <div class="drop-zone" id="dropZone">
                <i class="bi bi-cloud-arrow-up-fill"></i>
                <strong class="font-outfit fs-4">Drag & Drop Large Files Here</strong>
                <span class="text-muted small">or click to browse local files</span>
                <?php if ($canUpload): ?>
                    <label class="btn btn-cyber browse-files-button mt-2">
                        <i class="bi bi-folder2-open me-2"></i> Browse Computer
                        <input type="file" id="fileInput" multiple hidden>
                    </label>
                <?php else: ?>
                    <span class="btn btn-cyber browse-files-button mt-2 is-disabled" aria-disabled="true">
                        <i class="bi bi-shield-lock me-2"></i> Admin Login Required
                    </span>
                <?php endif; ?>
            </div>

            <div class="selected-files" id="selectedFiles"></div>

            <div class="upload-progress mt-4">
                <div class="progress" style="height: 14px;">
                    <div class="progress-bar" id="uploadProgressBar" style="width:0%">0%</div>
                </div>
            </div>

            <div class="upload-actions">
                <button class="btn btn-cyber" id="startUploadBtn" type="button" disabled>
                    <i class="bi bi-cloud-upload-fill me-2"></i> Start Upload
                </button>

                <button class="btn btn-outline-light" id="clearUploadBtn" type="button" disabled>
                    Clear Queue
                </button>

                <button class="btn btn-outline-warning" id="cancelUploadBtn" type="button" disabled>
                    Cancel Upload
                </button>
            </div>

            <div class="upload-message p-3 rounded mt-3" id="uploadMessage"></div>
        </section>
    </div>
</div>

<link rel="stylesheet" href="/HomeWeb/css/upload.css">
<script src="/HomeWeb/js/upload.js"></script>

<?php include "../includes/footer.php"; ?>
