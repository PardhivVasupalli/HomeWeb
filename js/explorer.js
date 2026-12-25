let currentFolder = "";
const isAdmin = window.HOME_SERVER_IS_ADMIN === true;
let currentStorage = window.HOME_SERVER_STORAGE || "java";
let selectedItem = null;
let selectedItems = [];
let clipboardItem = null;
let isSearchMode = false;
let searchTimer = null;
let currentFilter = "";
let currentItems = [];
let lastSelectedIndex = -1;
let currentSort = localStorage.getItem("homeServerExplorerSort") || "name-asc";

const params = new URLSearchParams(window.location.search);

currentFolder = params.get("folder") || "";
currentStorage = params.get("storage") || currentStorage;
currentFilter = params.get("filter") || "";

if(currentFilter){
    loadFilter(currentFilter);
}else{
    loadFolder(currentFolder);
}

function escapeHtml(value){
    return String(value).replace(/[&<>"']/g, function(char){
        return {
            "&":"&amp;",
            "<":"&lt;",
            ">":"&gt;",
            "\"":"&quot;",
            "'":"&#039;"
        }[char];
    });
}

function escapeJs(value){
    const escaped = {
        "\\": "\\x5C", "'": "\\x27", '"': "\\x22", "<": "\\x3C", ">": "\\x3E",
        "&": "\\x26", "\r": "\\r", "\n": "\\n"
    };
    return String(value).replace(/[\\'"<>&\r\n]/g, function(char) {
        return escaped[char];
    });
}

function storageQuery(){
    return "storage=" + encodeURIComponent(currentStorage);
}

function filterLabel(filter){
    return {
        folders:"Folders Directory",
        files:"All Files",
        photos:"Photos & Images",
        videos:"Videos & Movies",
        music:"Music & Audio Tracks",
        documents:"Documents & Manuscripts"
    }[filter] || "Filtered Items";
}

function loadFolder(folder){
    currentFolder = folder;
    currentFilter = "";
    isSearchMode = false;
    selectedItem = null;
    selectedItems = [];
    lastSelectedIndex = -1;
    updateCommandBar();

    fetch("/HomeWeb/api/getItems.php?" + storageQuery() + "&folder=" + encodeURIComponent(folder))
        .then(res => res.json())
        .then(items => {
            renderItems(items);
            const breadcrumbEl = document.getElementById("breadcrumb");
            if (breadcrumbEl) {
                breadcrumbEl.textContent = "Home" + (folder ? " / " + folder : "");
            }
        });
}

function openItem(name, type, fullPath) {
    let next = fullPath || (currentFolder ? currentFolder + "/" + name : name);
    saveRecentItem(name, type, next);

    if (type === "folder") {
        history.pushState({}, "", "?" + storageQuery() + "&folder=" + encodeURIComponent(next));
        loadFolder(next);
        return;
    }

    const ext = name.split(".").pop().toLowerCase();

    if (["mp4", "mkv", "avi", "webm", "mov"].includes(ext)) {
        window.location.href = "/HomeWeb/pages/player.php?file=" + encodeURIComponent(next) + "&" + storageQuery();
        return;
    }

    if (["jpg", "jpeg", "png", "gif", "webp", "bmp"].includes(ext)) {
        window.location.href = "/HomeWeb/pages/image.php?file=" + encodeURIComponent(next) + "&" + storageQuery();
        return;
    }

    if (ext === "pdf") {
        window.location.href = "/HomeWeb/pages/pdf.php?file=" + encodeURIComponent(next) + "&" + storageQuery();
        return;
    }

    if (["mp3", "wav", "flac", "m4a", "aac"].includes(ext)) {
        window.location.href = "/HomeWeb/pages/music.php?file=" + encodeURIComponent(next) + "&" + storageQuery();
        return;
    }

    if (["txt", "md", "json", "csv", "log", "xml", "yml", "yaml", "ini", "js", "css", "html", "php", "java", "py", "sql", "sh"].includes(ext)) {
        window.location.href = "/HomeWeb/pages/text.php?file=" + encodeURIComponent(next) + "&" + storageQuery();
        return;
    }

    window.open("/HomeWeb/api/openFile.php?file=" + encodeURIComponent(next) + "&" + storageQuery(), "_blank");
}

function selectedPathSet() {
    return new Set(selectedItems.map(item => item.path));
}

function applySelectionClasses() {
    const paths = selectedPathSet();
    document.querySelectorAll(".explorer-entry").forEach(entry => {
        entry.classList.toggle("selected", paths.has(entry.dataset.itemPath));
    });
}

function selectItem(name, type, event, fullPath, itemIndex) {
    if (event) event.stopPropagation();

    const item = {
        name: name,
        type: type,
        path: fullPath || itemPath(name)
    };

    if (event && event.shiftKey && lastSelectedIndex >= 0 && itemIndex >= 0) {
        const start = Math.min(lastSelectedIndex, itemIndex);
        const end = Math.max(lastSelectedIndex, itemIndex);
        selectedItems = currentItems.slice(start, end + 1).map(currentItem => ({
            name: currentItem.name,
            type: currentItem.type,
            path: currentItem.path
        }));
    } else if (event && (event.ctrlKey || event.metaKey)) {
        const existingIndex = selectedItems.findIndex(selected => selected.path === item.path);
        if (existingIndex >= 0) {
            selectedItems.splice(existingIndex, 1);
        } else {
            selectedItems.push(item);
        }
    } else {
        selectedItems = [item];
    }

    selectedItem = selectedItems[selectedItems.length - 1] || null;
    lastSelectedIndex = itemIndex;
    applySelectionClasses();
    updateCommandBar();
}

function loadFilter(filter){
    currentFolder = "";
    currentFilter = filter;
    isSearchMode = true;
    selectedItem = null;
    selectedItems = [];
    lastSelectedIndex = -1;
    updateCommandBar();

    fetch("/HomeWeb/api/getItems.php?" + storageQuery() + "&filter=" + encodeURIComponent(filter))
        .then(res => res.json())
        .then(items => {
            renderItems(items);
            const breadcrumbEl = document.getElementById("breadcrumb");
            if (breadcrumbEl) {
                breadcrumbEl.textContent = filterLabel(filter);
            }
        });
}

function getItemVisual(item){
    if (item.type === "folder") {
        return {
            icon: "bi-folder-fill",
            iconClass: "icon-amber",
            typeText: "Directory"
        };
    }

    switch(item.extension){
        case "jpg":
        case "jpeg":
        case "png":
        case "gif":
        case "webp":
            return { icon: "bi-image-fill", iconClass: "icon-emerald", typeText: "Image" };
        case "mp4":
        case "mkv":
        case "avi":
        case "webm":
        case "mov":
            return { icon: "bi-film", iconClass: "icon-rose", typeText: "Video" };
        case "pdf":
            return { icon: "bi-file-pdf-fill", iconClass: "icon-amber", typeText: "PDF Document" };
        case "doc":
        case "docx":
            return { icon: "bi-file-word-fill", iconClass: "icon-blue", typeText: "Word Document" };
        case "zip":
        case "rar":
            return { icon: "bi-file-zip-fill", iconClass: "icon-purple", typeText: "Archive" };
        case "mp3":
        case "wav":
        case "flac":
            return { icon: "bi-music-note-beamed", iconClass: "icon-purple", typeText: "Audio Track" };
        case "java":
            return { icon: "bi-cup-hot-fill", iconClass: "icon-amber", typeText: "Java Source" };
        default:
            return { icon: "bi-file-earmark-fill", iconClass: "icon-cyan", typeText: (item.extension ? item.extension.toUpperCase() : "File") };
    }
}

function renderItems(items){
    currentItems = sortItems(items);
    selectedItems = selectedItems.filter(selected => currentItems.some(item => item.path === selected.path));
    selectedItem = selectedItems[selectedItems.length - 1] || null;
    let html = "";
    let gridHTML = "";

    const gridEl = document.getElementById("explorerGrid");
    const containerEl = document.getElementById("gridContainer");

    if (!gridEl || !containerEl) return;

    if (currentItems.length === 0) {
        html = `<tr><td colspan="4" class="empty-results text-center text-muted py-5"><i class="bi bi-folder2-open display-4 d-block mb-3 text-secondary"></i>No files or directories found.</td></tr>`;
        gridEl.innerHTML = html;
        containerEl.innerHTML = `<div class="empty-results text-center text-muted py-5"><i class="bi bi-folder2-open display-4 d-block mb-3 text-secondary"></i>No items found in this location.</div>`;
        return;
    }

    currentItems.forEach((item, index) => {
        const visual = getItemVisual(item);
        const itemPathValue = item.path || itemPath(item.name);
        const parentText = isSearchMode && item.parent ? `<small class="text-cyan">${escapeHtml(item.parent)}</small>` : "";

        html += `
<tr class="explorer-entry" data-item-path="${escapeHtml(itemPathValue)}" onclick="selectItem('${escapeJs(item.name)}','${escapeJs(item.type)}', event, '${escapeJs(itemPathValue)}', ${index})" ondblclick="openItem('${escapeJs(item.name)}','${escapeJs(item.type)}','${escapeJs(itemPathValue)}')">
    <td>
        <div class="file-name">
            <div class="file-icon-box ${visual.iconClass}">
                <i class="bi ${visual.icon}"></i>
            </div>
            <div>
                <span>${escapeHtml(item.name)}</span>
                ${parentText}
            </div>
        </div>
    </td>
    <td><span class="badge bg-dark-soft text-cyan border border-cyan-soft px-2 py-1">${escapeHtml(visual.typeText)}</span></td>
    <td class="font-head fw-bold text-cyan">${item.type == "folder" ? "—" : formatSize(item.size)}</td>
    <td class="text-secondary small">${escapeHtml(item.modified)}</td>
</tr>
`;

        gridHTML += `
<div class="grid-card tilt-card explorer-entry" data-item-path="${escapeHtml(itemPathValue)}" onclick="selectItem('${escapeJs(item.name)}','${escapeJs(item.type)}', event, '${escapeJs(itemPathValue)}', ${index})" ondblclick="openItem('${escapeJs(item.name)}','${escapeJs(item.type)}','${escapeJs(itemPathValue)}')">
    <div class="card-icon-box ${visual.iconClass} mb-2">
        <i class="bi ${visual.icon}"></i>
    </div>
    <p>${escapeHtml(item.name)}</p>
</div>
`;
    });

    gridEl.innerHTML = html;
    containerEl.innerHTML = gridHTML;

    if (window.initTiltCards) {
        window.initTiltCards();
    }
    applySelectionClasses();
}

function sortItems(items) {
    const [field, direction] = currentSort.split("-");
    const modifier = direction === "desc" ? -1 : 1;
    return [...items].sort((a, b) => {
        if (field === "name") return a.name.localeCompare(b.name, undefined, { numeric: true }) * modifier;
        if (field === "size") return ((a.size || 0) - (b.size || 0)) * modifier;
        if (field === "modified") return ((a.modifiedTimestamp || 0) - (b.modifiedTimestamp || 0)) * modifier;
        if (field === "type") return ((a.type + a.extension).localeCompare(b.type + b.extension)) * modifier;
        return 0;
    });
}

function updateCommandBar() {
    const downloadBtn = document.getElementById("downloadSelectedBtn");
    const renameBtn = document.getElementById("renameSelectedBtn");
    const copyBtn = document.getElementById("copySelectedBtn");
    const moveBtn = document.getElementById("moveSelectedBtn");
    const deleteBtn = document.getElementById("deleteSelectedBtn");
    const favoriteBtn = document.getElementById("favoriteSelectedBtn");
    const pasteBtn = document.getElementById("pasteHereBtn");
    const cancelClipboardBtn = document.getElementById("cancelClipboardBtn");
    const selectedLabel = document.getElementById("selectedItemLabel");
    const selectionCount = selectedItems.length;
    const hasSelection = selectionCount > 0;
    const hasSingleSelection = selectionCount === 1;
    const isFile = hasSingleSelection && selectedItem.type !== "folder";
    const hasClipboard = clipboardItem !== null;

    if (downloadBtn) downloadBtn.disabled = !isFile;

    if (renameBtn) renameBtn.disabled = !hasSingleSelection;
    if (copyBtn) copyBtn.disabled = !hasSingleSelection;
    if (moveBtn) moveBtn.disabled = !hasSingleSelection;
    if (deleteBtn) deleteBtn.disabled = !hasSelection;
    if (favoriteBtn) favoriteBtn.disabled = !hasSelection;

    if (pasteBtn) {
        pasteBtn.disabled = !hasClipboard;
        const textSpan = pasteBtn.querySelector("span");
        if (textSpan) {
            textSpan.textContent = hasClipboard && clipboardItem.action === "move" ? "Move Here" : "Paste Here";
        }
    }

    if (cancelClipboardBtn) cancelClipboardBtn.disabled = !hasClipboard;

    if (selectedLabel) {
        selectedLabel.textContent = hasClipboard
            ? (clipboardItem.action === "move" ? "Moving: " : "Copying: ") + clipboardItem.name
            : (!hasSelection ? "Select an item" : selectionCount === 1 ? selectedItem.name : selectionCount + " items selected");
    }
}

function itemPath(name) {
    if (selectedItem && selectedItem.name === name && selectedItem.path) return selectedItem.path;
    return currentFolder ? currentFolder + "/" + name : name;
}

function downloadItem(name, event) {
    if (event) event.stopPropagation();
    const file = itemPath(name);
    window.location.href = "/HomeWeb/api/openFile.php?download=1&file=" + encodeURIComponent(file) + "&" + storageQuery();
}

function downloadSelectedItem() {
    if (!selectedItem || selectedItem.type === "folder") return;
    downloadItem(selectedItem.name);
}

function renameSelectedItem() {
    if (!selectedItem) return;
    renameItem(selectedItem.name);
}

function copySelectedItem() {
    if (!selectedItem) return;
    copyItem(selectedItem.name, selectedItem.type);
}

function moveSelectedItem() {
    if (!selectedItem) return;
    moveItem(selectedItem.name, selectedItem.type);
}

function deleteSelectedItem() {
    if (!selectedItems.length) return;
    const items = [...selectedItems];
    const label = items.length === 1 ? items[0].name : items.length + " selected items";
    if (!confirm("Move " + label + " to the recycle bin?")) return;

    Promise.all(items.map(item => postFileAction("delete.php", { path: item.path })))
        .then(results => {
            const failed = results.find(result => !result.success);
            if (failed) alert(failed.message || "Some items could not be moved to the recycle bin.");
            loadFolder(currentFolder);
        })
        .catch(() => alert("The recycle-bin action could not be completed."));
}

function favoriteSelectedItem() {
    if (!selectedItems.length) return;
    const favorites = JSON.parse(localStorage.getItem("homeServerFavorites") || "[]");
    selectedItems.forEach(selected => {
        const favorite = {
            storage: currentStorage,
            name: selected.name,
            type: selected.type,
            path: selected.path
        };
        const key = favorite.storage + "::" + favorite.path;
        const exists = favorites.some(item => item.storage + "::" + item.path === key);
        if (!exists) favorites.unshift(favorite);
    });
    localStorage.setItem("homeServerFavorites", JSON.stringify(favorites.slice(0, 100)));
    alert(selectedItems.length === 1 ? "Added to favorites." : "Added selected items to favorites.");
}

function saveRecentItem(name, type, path) {
    const recent = JSON.parse(localStorage.getItem("homeServerRecent") || "[]");
    const entry = {
        storage: currentStorage,
        name: name,
        type: type,
        path: path,
        viewedAt: Date.now()
    };
    const key = entry.storage + "::" + entry.path;
    const filtered = recent.filter(item => item.storage + "::" + item.path !== key);
    filtered.unshift(entry);
    localStorage.setItem("homeServerRecent", JSON.stringify(filtered.slice(0, 100)));
}

function sessionResult(response) {
    return response.json().catch(function() {
        return { success: false, message: "The server returned an unexpected response. Please refresh and try again." };
    }).then(function(data) {
        return { status: response.status, data: data };
    });
}

function renewCsrfToken() {
    return fetch("/HomeWeb/api/session.php", { cache: "no-store" })
        .then(sessionResult)
        .then(function(result) {
            if (!result.data.authenticated || !result.data.csrfToken) {
                return null;
            }
            window.HOME_SERVER_CSRF = result.data.csrfToken;
            return result.data.csrfToken;
        });
}

function postFileAction(endpoint, data, retried) {
    const formData = new FormData();
    Object.keys(data).forEach(key => {
        formData.append(key, data[key]);
    });
    formData.append("storage", currentStorage);
    formData.append("csrf_token", window.HOME_SERVER_CSRF || "");

    return fetch("/HomeWeb/api/" + endpoint, {
        method: "POST",
        body: formData
    }).then(sessionResult).then(function(result) {
        const tokenProblem = result.status === 403 && /token|csrf/i.test(result.data.message || "");
        if (tokenProblem && !retried) {
            return renewCsrfToken().then(function(token) {
                if (token) {
                    return postFileAction(endpoint, data, true);
                }
                return { success: false, message: "Your admin session ended. Sign in again, then retry the action." };
            });
        }
        return result.data;
    });
}

function createShareLink() {
    if (!selectedItem || selectedItem.type === "folder") {
        alert("Select one file to create a share link.");
        return;
    }

    const daysValue = prompt("How many days should this read-only link work? (1–30)", "7");
    if (daysValue === null) return;
    const days = Math.min(30, Math.max(1, Number(daysValue) || 7));
    const password = prompt("Optional share password (leave blank for no password)", "");
    if (password === null) return;

    postFileAction("shares.php", {
        action: "create",
        path: selectedItem.path,
        days: days,
        password: password
    }).then(result => {
        if (!result.success) {
            alert(result.message || "Could not create share link.");
            return;
        }
        const url = new URL(result.url, window.location.origin).href;
        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(url).catch(() => {});
        }
        alert("Share link created and copied to the clipboard.\n\nExpires: " + result.expiresAt + "\n\n" + url);
    });
}

function renameItem(name, event) {
    if (event) event.stopPropagation();
    const newName = prompt("New name", name);
    if (!newName || newName === name) return;

    postFileAction("rename.php", {
        path: itemPath(name),
        name: newName
    }).then(result => {
        if (!result.success) alert(result.message || "Rename failed.");
        loadFolder(currentFolder);
    });
}

function deleteItem(name, type, event) {
    if (event) event.stopPropagation();
    if (!confirm("Delete this " + type + "?\n\n" + name)) return;

    postFileAction("delete.php", {
        path: itemPath(name)
    }).then(result => {
        if (!result.success) alert(result.message || "Delete failed.");
        loadFolder(currentFolder);
    });
}

function copyItem(name, type, event) {
    if (event) event.stopPropagation();
    clipboardItem = {
        action: "copy",
        name: name,
        type: type || "file",
        source: itemPath(name)
    };
    updateCommandBar();
}

function moveItem(name, type, event) {
    if (event) event.stopPropagation();
    clipboardItem = {
        action: "move",
        name: name,
        type: type || "file",
        source: itemPath(name)
    };
    updateCommandBar();
}

function runSearch(query){
    const trimmed = query.trim();
    if (trimmed === "") {
        if (currentFilter) {
            loadFilter(currentFilter);
        } else {
            loadFolder(currentFolder);
        }
        return;
    }

    isSearchMode = true;
    selectedItem = null;
    updateCommandBar();

    fetch("/HomeWeb/api/search.php?" + storageQuery() + "&q=" + encodeURIComponent(trimmed))
        .then(res => res.json())
        .then(items => {
            renderItems(items);
            const breadcrumbEl = document.getElementById("breadcrumb");
            if (breadcrumbEl) {
                breadcrumbEl.textContent = `Search: ${trimmed}`;
            }
        });
}

function pasteClipboardItem() {
    if (!clipboardItem) return;
    const endpoint = clipboardItem.action === "move" ? "move.php" : "copy.php";

    postFileAction(endpoint, {
        path: clipboardItem.source,
        destination: currentFolder
    }).then(result => {
        if (!result.success) {
            alert(result.message || "Operation failed.");
            return;
        }
        clipboardItem = null;
        loadFolder(currentFolder);
    });
}

function cancelClipboardItem() {
    clipboardItem = null;
    updateCommandBar();
}

const backBtn = document.getElementById("backBtn");
if (backBtn) {
    backBtn.onclick = function() {
        if (currentFilter) {
            window.location.href = "/HomeWeb/pages/explorer.php?" + storageQuery();
            return;
        }
        if (currentFolder === "") return;
        let parts = currentFolder.split("/");
        parts.pop();
        currentFolder = parts.join("/");
        history.pushState({}, "", "?" + storageQuery() + "&folder=" + encodeURIComponent(currentFolder));
        loadFolder(currentFolder);
    };
}

const refreshBtn = document.getElementById("refreshBtn");
if (refreshBtn) {
    refreshBtn.onclick = function() {
        loadFolder(currentFolder);
    };
}

const newFolderBtn = document.getElementById("newFolderBtn");
const downloadSelectedBtn = document.getElementById("downloadSelectedBtn");
const renameSelectedBtn = document.getElementById("renameSelectedBtn");
const copySelectedBtn = document.getElementById("copySelectedBtn");
const moveSelectedBtn = document.getElementById("moveSelectedBtn");
const deleteSelectedBtn = document.getElementById("deleteSelectedBtn");
const favoriteSelectedBtn = document.getElementById("favoriteSelectedBtn");
const pasteHereBtn = document.getElementById("pasteHereBtn");
const cancelClipboardBtn = document.getElementById("cancelClipboardBtn");

if (downloadSelectedBtn) downloadSelectedBtn.onclick = downloadSelectedItem;
if (renameSelectedBtn) renameSelectedBtn.onclick = renameSelectedItem;
if (copySelectedBtn) copySelectedBtn.onclick = copySelectedItem;
if (moveSelectedBtn) moveSelectedBtn.onclick = moveSelectedItem;
if (deleteSelectedBtn) deleteSelectedBtn.onclick = deleteSelectedItem;
if (favoriteSelectedBtn) favoriteSelectedBtn.onclick = favoriteSelectedItem;
if (pasteHereBtn) pasteHereBtn.onclick = pasteClipboardItem;
if (cancelClipboardBtn) cancelClipboardBtn.onclick = cancelClipboardItem;

if (newFolderBtn) {
    newFolderBtn.onclick = function() {
        const folder = prompt("New folder name");
        if (!folder) return;

        postFileAction("createFolder.php", {
            parent: currentFolder,
            folder: folder
        })
        .then(result => {
            if (!result.success) alert(result.message || "Failed to create folder.");
            loadFolder(currentFolder);
        });
    };
}

function formatSize(bytes){
    if (bytes < 1024) return bytes + " B";
    if (bytes < 1024 * 1024) return (bytes / 1024).toFixed(1) + " KB";
    if (bytes < 1024 * 1024 * 1024) return (bytes / 1024 / 1024).toFixed(1) + " MB";
    return (bytes / 1024 / 1024 / 1024).toFixed(1) + " GB";
}

const table = document.querySelector(".explorer-table");
const grid = document.getElementById("gridContainer");
const listBtn = document.getElementById("listViewBtn");
const gridBtn = document.getElementById("gridViewBtn");
const explorerSearch = document.getElementById("explorerSearch");
const storageSelect = document.getElementById("storageSelect");
const sortSelect = document.getElementById("sortSelect");
const explorerContextMenu = document.getElementById("explorerContextMenu");

function setExplorerView(view) {
    if (!listBtn || !gridBtn || !table || !grid) return;
    const gridView = view === "grid";
    table.style.display = gridView ? "none" : "table";
    grid.style.display = gridView ? "grid" : "none";
    gridBtn.classList.toggle("active-view", gridView);
    listBtn.classList.toggle("active-view", !gridView);
    localStorage.setItem("homeServerExplorerView", gridView ? "grid" : "list");
}

if (listBtn && gridBtn && table && grid) {
    setExplorerView(localStorage.getItem("homeServerExplorerView") || "list");
    listBtn.onclick = function() { setExplorerView("list"); };
    gridBtn.onclick = function() { setExplorerView("grid"); };
}

if (sortSelect) {
    sortSelect.value = currentSort;
    sortSelect.addEventListener("change", function() {
        currentSort = sortSelect.value;
        localStorage.setItem("homeServerExplorerSort", currentSort);
        renderItems(currentItems);
    });
}

if (explorerSearch) {
    explorerSearch.addEventListener("input", function() {
        clearTimeout(searchTimer);
        searchTimer = setTimeout(function() {
            runSearch(explorerSearch.value);
        }, 250);
    });
}

if (storageSelect) {
    storageSelect.addEventListener("change", function() {
        currentStorage = storageSelect.value;
        currentFolder = "";
        window.location.href = "/HomeWeb/pages/explorer.php?" + storageQuery() + (currentFilter ? "&filter=" + encodeURIComponent(currentFilter) : "");
    });
}

function closeContextMenu() {
    if (!explorerContextMenu) return;
    explorerContextMenu.classList.remove("show");
    explorerContextMenu.setAttribute("aria-hidden", "true");
}

document.addEventListener("contextmenu", function(event) {
    const entry = event.target.closest(".explorer-entry");
    if (!entry || !explorerContextMenu) return;
    event.preventDefault();
    const path = entry.dataset.itemPath;
    const itemIndex = currentItems.findIndex(item => item.path === path);
    const item = currentItems[itemIndex];
    if (!item) return;
    selectItem(item.name, item.type, event, item.path, itemIndex);
    explorerContextMenu.style.left = Math.min(event.clientX, window.innerWidth - 225) + "px";
    explorerContextMenu.style.top = Math.min(event.clientY, window.innerHeight - 280) + "px";
    explorerContextMenu.classList.add("show");
    explorerContextMenu.setAttribute("aria-hidden", "false");
});

document.addEventListener("click", closeContextMenu);
document.addEventListener("keydown", function(event) {
    if (event.key === "Escape") closeContextMenu();
});

if (explorerContextMenu) {
    explorerContextMenu.addEventListener("click", function(event) {
        const button = event.target.closest("button[data-context-action]");
        if (!button || !selectedItem) return;
        const action = button.dataset.contextAction;
        closeContextMenu();
        if (action === "open") openItem(selectedItem.name, selectedItem.type, selectedItem.path);
        if (action === "download" && selectedItem.type !== "folder") downloadSelectedItem();
        if (action === "favorite") favoriteSelectedItem();
        if (action === "share") createShareLink();
        if (action === "rename") renameSelectedItem();
        if (action === "copy") copySelectedItem();
        if (action === "move") moveSelectedItem();
        if (action === "delete") deleteSelectedItem();
    });
}
