let uploadCurrentFolder = "";
let selectedUploadFiles = [];
let uploadCurrentStorage = window.HOME_SERVER_STORAGE || "java";
let isUploading = false;
let uploadAborted = false;
let activeUploadXhr = null;
let activeUploadFileId = null;
const uploadFileIds = new WeakMap();

const CHUNK_SIZE = 10 * 1024 * 1024; // 10MB per chunk slice

const uploadBreadcrumb = document.getElementById("uploadBreadcrumb");
const uploadFolderList = document.getElementById("uploadFolderList");
const uploadBackBtn = document.getElementById("uploadBackBtn");
const dropZone = document.getElementById("dropZone");
const fileInput = document.getElementById("fileInput");
const selectedFiles = document.getElementById("selectedFiles");
const startUploadBtn = document.getElementById("startUploadBtn");
const clearUploadBtn = document.getElementById("clearUploadBtn");
const cancelUploadBtn = document.getElementById("cancelUploadBtn");
const uploadProgressBar = document.getElementById("uploadProgressBar");
const uploadMessage = document.getElementById("uploadMessage");
const uploadStorageSelect = document.getElementById("uploadStorageSelect");

function uploadStorageQuery() {
    return "storage=" + encodeURIComponent(uploadCurrentStorage);
}

function escapeUploadHtml(value) {
    return String(value).replace(/[&<>"']/g, function(char) {
        return {
            "&": "&amp;",
            "<": "&lt;",
            ">": "&gt;",
            "\"": "&quot;",
            "'": "&#039;"
        }[char];
    });
}

function formatUploadSize(bytes) {
    if (bytes < 1024) return bytes + " B";
    if (bytes < 1024 * 1024) return (bytes / 1024).toFixed(1) + " KB";
    if (bytes < 1024 * 1024 * 1024) return (bytes / 1024 / 1024).toFixed(1) + " MB";
    return (bytes / 1024 / 1024 / 1024).toFixed(2) + " GB";
}

function formatTime(seconds) {
    if (!isFinite(seconds) || seconds < 0) return "--:--";
    const mins = Math.floor(seconds / 60);
    const secs = Math.floor(seconds % 60);
    if (mins >= 60) {
        const hrs = Math.floor(mins / 60);
        return hrs + "h " + (mins % 60) + "m";
    }
    return (mins < 10 ? "0" : "") + mins + ":" + (secs < 10 ? "0" : "") + secs;
}

function resumeKey(file) {
    return "homeServerUpload:" + uploadCurrentStorage + ":" + uploadCurrentFolder + ":" + file.name + ":" + file.size;
}

function createUploadId() {
    if (window.crypto && crypto.randomUUID) return "up_" + crypto.randomUUID().replace(/-/g, "");
    return "up_" + Date.now() + "_" + Math.random().toString(36).slice(2, 12);
}

function getUploadId(file) {
    if (uploadFileIds.has(file)) return uploadFileIds.get(file);
    let id = "";
    try {
        const saved = JSON.parse(sessionStorage.getItem(resumeKey(file)) || "null");
        if (saved && saved.id && saved.name === file.name && saved.size === file.size) id = saved.id;
    } catch (error) { /* A bad resume record simply starts a fresh upload. */ }
    id = id || createUploadId();
    uploadFileIds.set(file, id);
    return id;
}

function saveResumeState(file, fileId, totalChunks) {
    sessionStorage.setItem(resumeKey(file), JSON.stringify({ id: fileId, name: file.name, size: file.size, totalChunks: totalChunks }));
}

function clearResumeState(file) {
    sessionStorage.removeItem(resumeKey(file));
}

function uploadControlRequest(endpoint, data) {
    const formData = new FormData();
    Object.keys(data).forEach(key => formData.append(key, data[key]));
    formData.append("csrf_token", window.HOME_SERVER_CSRF || "");
    return fetch("/HomeWeb/api/" + endpoint, { method: "POST", body: formData }).then(response => response.json());
}

function getReceivedChunks(fileId, totalChunks) {
    return uploadControlRequest("uploadStatus.php", { fileId: fileId, totalChunks: totalChunks })
        .then(result => new Set(result.success ? result.received : []));
}

function setUploadMessage(message, type) {
    if (!uploadMessage) return;
    uploadMessage.className = "upload-message " + (type || "");
    uploadMessage.innerHTML = message || "";
}

function renderUploadBreadcrumb() {
    if (uploadBreadcrumb) {
        uploadBreadcrumb.textContent = "Home" + (uploadCurrentFolder ? " / " + uploadCurrentFolder : "");
    }
}

function loadUploadFolders(folder) {
    uploadCurrentFolder = folder || "";
    renderUploadBreadcrumb();

    fetch("/HomeWeb/api/getFolders.php?" + uploadStorageQuery() + "&folder=" + encodeURIComponent(uploadCurrentFolder))
        .then(response => response.json())
        .then(folders => {
            if (!uploadFolderList) return;
            uploadFolderList.innerHTML = "";

            if (folders.length === 0) {
                uploadFolderList.innerHTML = '<div class="empty-folder">No folders inside this location.</div>';
                return;
            }

            folders.forEach(folderItem => {
                const name = typeof folderItem === "string" ? folderItem : folderItem.name;
                if (!name) return;

                const button = document.createElement("button");
                button.type = "button";
                button.className = "folder-row tilt-card";
                button.innerHTML = '<i class="bi bi-folder-fill"></i><span>' + escapeUploadHtml(name) + '</span>';
                button.addEventListener("click", function() {
                    uploadCurrentFolder = uploadCurrentFolder ? uploadCurrentFolder + "/" + name : name;
                    loadUploadFolders(uploadCurrentFolder);
                });
                uploadFolderList.appendChild(button);
            });
        });
}

function renderSelectedFiles() {
    if (!selectedFiles) return;

    if (selectedUploadFiles.length === 0) {
        selectedFiles.innerHTML = '<div class="text-muted small text-center py-3">No files selected</div>';
        if (startUploadBtn) startUploadBtn.disabled = true;
        if (clearUploadBtn) clearUploadBtn.disabled = true;
        return;
    }

    let totalSize = selectedUploadFiles.reduce((sum, f) => sum + f.size, 0);

    selectedFiles.innerHTML = selectedUploadFiles.map((file, idx) => {
        return '<div class="selected-file d-flex justify-content-between align-items-center mb-2 p-2 rounded glass-panel">' +
            '<div class="text-truncate me-2"><i class="bi bi-file-earmark-arrow-up text-cyan me-2"></i>' +
            '<span class="fw-medium">' + escapeUploadHtml(file.name) + '</span></div>' +
            '<div class="d-flex align-items-center gap-2"><span class="badge bg-dark-soft text-cyan border border-cyan-soft">' + formatUploadSize(file.size) + '</span><button class="upload-file-remove" type="button" data-file-index="' + idx + '" aria-label="Remove ' + escapeUploadHtml(file.name) + '"><i class="bi bi-x-lg"></i></button></div>' +
            '</div>';
    }).join("") + '<div class="text-end text-muted small mt-2">Total Queue Size: <strong class="text-cyan">' + formatUploadSize(totalSize) + '</strong></div>';

    if (startUploadBtn) startUploadBtn.disabled = false;
    if (clearUploadBtn) clearUploadBtn.disabled = false;
}

function setSelectedFiles(files) {
    if (window.HOME_SERVER_CAN_UPLOAD === false) {
        setUploadMessage("Sign in as an administrator before adding files to the upload queue.", "warning");
        return;
    }
    selectedUploadFiles = Array.from(files);
    if (uploadProgressBar) {
        uploadProgressBar.style.width = "0%";
        uploadProgressBar.textContent = "0%";
    }
    setUploadMessage("", "");
    renderSelectedFiles();
}

function sendChunk(file, fileId, chunkIndex, totalChunks, overwrite) {
    return new Promise((resolve, reject) => {
        const start = chunkIndex * CHUNK_SIZE;
        const end = Math.min(start + CHUNK_SIZE, file.size);
        const chunkBlob = file.slice(start, end);

        const formData = new FormData();
        formData.append("fileId", fileId);
        formData.append("chunkIndex", chunkIndex);
        formData.append("totalChunks", totalChunks);
        formData.append("fileName", file.name);
        formData.append("fileSize", file.size);
        formData.append("folder", uploadCurrentFolder);
        formData.append("overwrite", overwrite ? "1" : "0");
        formData.append("storage", uploadCurrentStorage);
        formData.append("csrf_token", window.HOME_SERVER_CSRF || "");
        formData.append("chunk", chunkBlob, file.name + ".part" + chunkIndex);

        const xhr = new XMLHttpRequest();
        activeUploadXhr = xhr;
        xhr.open("POST", "/HomeWeb/api/uploadChunk.php", true);

        xhr.onload = function() {
            activeUploadXhr = null;
            if (xhr.status >= 200 && xhr.status < 300) {
                try {
                    const res = JSON.parse(xhr.responseText);
                    resolve(res);
                } catch (e) {
                    reject({ message: "Server returned non-JSON output.", raw: xhr.responseText });
                }
            } else {
                reject({ message: "HTTP Error " + xhr.status });
            }
        };

        xhr.onerror = function() {
            activeUploadXhr = null;
            reject({ message: "Network connection error during chunk upload." });
        };

        xhr.onabort = function() {
            activeUploadXhr = null;
            reject({ message: "Upload cancelled.", cancelled: true });
        };

        xhr.send(formData);
    });
}

async function uploadFilesChunked(overwrite) {
    if (selectedUploadFiles.length === 0 || isUploading) return;

    if (window.HOME_SERVER_CAN_UPLOAD === false) {
        setUploadMessage("Sign in as an administrator before uploading files.", "error");
        return;
    }

    if (window.HOME_SERVER_STORAGE_AVAILABLE === false) {
        setUploadMessage("The selected storage location is unavailable. Reconnect it before uploading.", "error");
        return;
    }

    isUploading = true;
    uploadAborted = false;

    if (startUploadBtn) startUploadBtn.disabled = true;
    if (clearUploadBtn) clearUploadBtn.disabled = true;
    if (cancelUploadBtn) cancelUploadBtn.disabled = false;

    let queueTotalBytes = selectedUploadFiles.reduce((sum, f) => sum + f.size, 0);
    let queueUploadedBytes = 0;
    let startTime = Date.now();

    for (let fIdx = 0; fIdx < selectedUploadFiles.length; fIdx++) {
        if (uploadAborted) break;

        const file = selectedUploadFiles[fIdx];
        const totalChunks = Math.max(1, Math.ceil(file.size / CHUNK_SIZE));
        const fileId = getUploadId(file);
        activeUploadFileId = fileId;
        saveResumeState(file, fileId, totalChunks);

        let receivedChunks = new Set();
        try {
            receivedChunks = await getReceivedChunks(fileId, totalChunks);
        } catch (error) { /* Status failures are safe: uploads continue normally. */ }

        if (receivedChunks.size === totalChunks) {
            receivedChunks.delete(totalChunks - 1);
        }

        for (const completedIndex of receivedChunks) {
            queueUploadedBytes += Math.min(CHUNK_SIZE, file.size - (completedIndex * CHUNK_SIZE));
        }

        setUploadMessage('<i class="bi bi-cloud-upload text-cyan me-2 spinner-border spinner-border-sm"></i> Uploading <strong>' + escapeUploadHtml(file.name) + '</strong> (' + (fIdx + 1) + '/' + selectedUploadFiles.length + ')...', "");

        let fileOverwrite = overwrite;

        for (let cIdx = 0; cIdx < totalChunks; cIdx++) {
            if (uploadAborted) break;

            if (receivedChunks.has(cIdx)) {
                continue;
            }

            let attempt = 0;
            let success = false;
            let result = null;

            while (attempt < 3 && !success) {
                try {
                    result = await sendChunk(file, fileId, cIdx, totalChunks, fileOverwrite);

                    if (result.conflict && !fileOverwrite) {
                        const shouldOverwrite = confirm('File "' + file.name + '" already exists on the server. Overwrite it?');
                        if (shouldOverwrite) {
                            fileOverwrite = true;
                            attempt = 0;
                            continue; // Retry chunk 0 with overwrite=true
                        } else {
                            uploadAborted = true;
                            setUploadMessage("Upload skipped by user: " + escapeUploadHtml(file.name), "warning");
                            break;
                        }
                    }

                    if (result.success) {
                        success = true;
                    } else {
                        throw new Error(result.message || "Chunk upload failed");
                    }
                } catch (err) {
                    if (uploadAborted || err.cancelled) {
                        break;
                    }
                    attempt++;
                    if (attempt >= 3) {
                        setUploadMessage("Error uploading chunk " + (cIdx + 1) + " of " + file.name + ": " + (err.message || "Unknown error"), "error");
                        isUploading = false;
                        if (startUploadBtn) startUploadBtn.disabled = false;
                        if (clearUploadBtn) clearUploadBtn.disabled = false;
                        if (cancelUploadBtn) cancelUploadBtn.disabled = true;
                        return;
                    }
                    await new Promise(r => setTimeout(r, 1000)); // Wait 1s before retry
                }
            }

            if (uploadAborted) break;

            const currentChunkBytes = Math.min(CHUNK_SIZE, file.size - (cIdx * CHUNK_SIZE));
            queueUploadedBytes += currentChunkBytes;

            const elapsedSecs = (Date.now() - startTime) / 1000;
            const speedBytesPerSec = elapsedSecs > 0 ? (queueUploadedBytes / elapsedSecs) : 0;
            const remainingBytes = queueTotalBytes - queueUploadedBytes;
            const etaSecs = speedBytesPerSec > 0 ? (remainingBytes / speedBytesPerSec) : 0;

            const overallPercent = Math.min(100, Math.round((queueUploadedBytes / queueTotalBytes) * 100));

            if (uploadProgressBar) {
                uploadProgressBar.style.width = overallPercent + "%";
                uploadProgressBar.textContent = overallPercent + "%";
            }

            setUploadMessage(
                '<div class="d-flex justify-content-between align-items-center">' +
                '<span>Uploading <strong>' + escapeUploadHtml(file.name) + '</strong> (' + formatUploadSize(queueUploadedBytes) + ' / ' + formatUploadSize(queueTotalBytes) + ')</span>' +
                '<span class="badge bg-cyan-soft text-cyan">' + (speedBytesPerSec / (1024 * 1024)).toFixed(1) + ' MB/s | ETA: ' + formatTime(etaSecs) + '</span>' +
                '</div>',
                "info"
            );
        }

        if (!uploadAborted) clearResumeState(file);
    }

    isUploading = false;
    activeUploadFileId = null;
    if (cancelUploadBtn) cancelUploadBtn.disabled = true;

    if (!uploadAborted) {
        if (uploadProgressBar) {
            uploadProgressBar.style.width = "100%";
            uploadProgressBar.textContent = "100%";
        }
        setUploadMessage('<i class="bi bi-check-circle-fill text-success me-2"></i> All ' + selectedUploadFiles.length + ' file(s) uploaded successfully!', "success");
        selectedUploadFiles = [];
        renderSelectedFiles();
    } else {
        if (startUploadBtn) startUploadBtn.disabled = false;
        if (clearUploadBtn) clearUploadBtn.disabled = false;
        setUploadMessage('<i class="bi bi-x-circle-fill text-warning me-2"></i>Upload cancelled. The queue is still available to retry or clear.', "warning");
    }
}

if (dropZone) {
    dropZone.addEventListener("dragover", function(event) {
        event.preventDefault();
        dropZone.classList.add("dragover");
    });

    dropZone.addEventListener("dragleave", function() {
        dropZone.classList.remove("dragover");
    });

    dropZone.addEventListener("drop", function(event) {
        event.preventDefault();
        dropZone.classList.remove("dragover");
        setSelectedFiles(event.dataTransfer.files);
    });
}

if (fileInput) {
    fileInput.addEventListener("change", function() {
        setSelectedFiles(fileInput.files);
    });
}

if (uploadBackBtn) {
    uploadBackBtn.addEventListener("click", function() {
        if (uploadCurrentFolder === "") return;
        const parts = uploadCurrentFolder.split("/");
        parts.pop();
        loadUploadFolders(parts.join("/"));
    });
}

if (startUploadBtn) {
    startUploadBtn.addEventListener("click", function() {
        uploadFilesChunked(false);
    });
}

if (clearUploadBtn) {
    clearUploadBtn.addEventListener("click", function() {
        selectedUploadFiles.forEach(file => {
            const fileId = uploadFileIds.get(file);
            if (fileId) uploadControlRequest("uploadCleanup.php", { fileId: fileId }).catch(() => {});
            clearResumeState(file);
        });
        fileInput.value = "";
        selectedUploadFiles = [];
        if (uploadProgressBar) {
            uploadProgressBar.style.width = "0%";
            uploadProgressBar.textContent = "0%";
        }
        setUploadMessage("", "");
        renderSelectedFiles();
    });
}

if (cancelUploadBtn) {
    cancelUploadBtn.addEventListener("click", function() {
        if (!isUploading) return;
        uploadAborted = true;
        if (activeUploadXhr) activeUploadXhr.abort();
        if (cancelUploadBtn) cancelUploadBtn.disabled = true;
    });
}

if (selectedFiles) {
    selectedFiles.addEventListener("click", function(event) {
        const button = event.target.closest("button[data-file-index]");
        if (!button || isUploading) return;
        const index = Number(button.dataset.fileIndex);
        selectedUploadFiles.splice(index, 1);
        renderSelectedFiles();
    });
}

loadUploadFolders("");

if (uploadStorageSelect) {
    uploadStorageSelect.addEventListener("change", function() {
        uploadCurrentStorage = uploadStorageSelect.value;
        uploadCurrentFolder = "";
        selectedUploadFiles = [];
        renderSelectedFiles();
        loadUploadFolders("");
        history.replaceState({}, "", "?storage=" + encodeURIComponent(uploadCurrentStorage));
    });
}
