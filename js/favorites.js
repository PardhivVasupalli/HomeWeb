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

function openStoredItem(item){
    if(item.type === "folder"){
        return `/HomeWeb/pages/explorer.php?storage=${encodeURIComponent(item.storage)}&folder=${encodeURIComponent(item.path)}`;
    }

    const ext = item.name.split(".").pop().toLowerCase();

    if(["mp4","mkv","avi","webm","mov"].includes(ext)){
        return `/HomeWeb/pages/player.php?storage=${encodeURIComponent(item.storage)}&file=${encodeURIComponent(item.path)}`;
    }

    if(["jpg","jpeg","png","gif","webp","bmp"].includes(ext)){
        return `/HomeWeb/pages/image.php?storage=${encodeURIComponent(item.storage)}&file=${encodeURIComponent(item.path)}`;
    }

    if(ext === "pdf"){
        return `/HomeWeb/pages/pdf.php?storage=${encodeURIComponent(item.storage)}&file=${encodeURIComponent(item.path)}`;
    }

    if(["mp3","wav","flac","m4a","aac"].includes(ext)){
        return `/HomeWeb/pages/music.php?storage=${encodeURIComponent(item.storage)}&file=${encodeURIComponent(item.path)}`;
    }

    if(["txt","md","json","csv","log","xml","yml","yaml","ini","js","css","html","php","java","py","sql","sh"].includes(ext)){
        return `/HomeWeb/pages/text.php?storage=${encodeURIComponent(item.storage)}&file=${encodeURIComponent(item.path)}`;
    }

    return `/HomeWeb/api/openFile.php?storage=${encodeURIComponent(item.storage)}&file=${encodeURIComponent(item.path)}`;
}

function renderStoredList(id, storageKey, emptyTitle, emptySubtitle){
    const container = document.getElementById(id);
    const items = JSON.parse(localStorage.getItem(storageKey) || "[]");

    if(!container) return;

    if(items.length === 0){
        container.innerHTML = `
            <div class="empty-state-box text-center p-4 rounded-4 my-2">
                <i class="bi bi-star display-4 d-block mb-2 text-cyan"></i>
                <h5 class="font-head text-white mb-1">${emptyTitle}</h5>
                <p class="text-secondary small mb-0">${emptySubtitle}</p>
            </div>
        `;
        return;
    }

    container.innerHTML = items.map(item => {
        const isFolder = item.type === "folder";
        const iconClass = isFolder ? "icon-amber" : "icon-cyan";
        const iconName = isFolder ? "bi-folder-fill" : "bi-file-earmark-fill";

        return `<a class="file-item stored-file-item tilt-card" href="${openStoredItem(item)}">
            <div class="file-item-icon ${iconClass}">
                <i class="bi ${iconName}"></i>
            </div>
            <span>${escapeHtml(item.name)}</span>
            <small class="badge bg-cyan-soft text-cyan px-3 py-1">${escapeHtml(item.storage)}</small>
        </a>`;
    }).join("");

    if (window.initTiltCards) {
        window.initTiltCards();
    }
}

renderStoredList("favoritesList", "homeServerFavorites", "No Favorites Saved", "Star files or folders in the File Explorer to bookmark them here.");
renderStoredList("recentList", "homeServerRecent", "No Recent Activity", "Files you stream, preview, or view will appear in your recent timeline.");
