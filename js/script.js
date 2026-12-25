const dashboardStorage = new URLSearchParams(window.location.search).get("storage") || "";
const dashboardStorageQuery = dashboardStorage ? "?storage=" + encodeURIComponent(dashboardStorage) : "";

fetch("/HomeWeb/api/getFolders.php" + dashboardStorageQuery)
.then(response => response.json())
.then(folders => {

    const container = document.getElementById("folderContainer");

    if(!container) return;

    folders.forEach(folder => {
        const name = typeof folder === "string" ? folder : folder.name;

        if(!name)
            return;

        const column = document.createElement("div");
        column.className = "col-lg-3 col-md-4 col-sm-6 mb-4";

        const card = document.createElement("div");
        card.className = "dashboard-card folder-card";

        const icon = document.createElement("i");
        icon.className = "bi bi-folder-fill";

        const title = document.createElement("h4");
        title.textContent = name;

        card.append(icon, title);
        card.addEventListener("click", () => openFolder(name));
        column.appendChild(card);
        container.appendChild(column);


    });

});

function openFolder(folder){

    window.location.href =
    "/HomeWeb/pages/explorer.php?folder=" +
    encodeURIComponent(folder) +
    (dashboardStorage ? "&storage=" + encodeURIComponent(dashboardStorage) : "");

}
