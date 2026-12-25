const sidebar = document.getElementById("sidebar");
const menuToggle = document.getElementById("menuToggle");
const mobileMenuToggle = document.getElementById("mobileMenuToggle");
const overlay = document.getElementById("overlay");
const main = document.querySelector(".main");
const desktopQuery = window.matchMedia("(min-width: 993px)");
const storageKey = "homeServerSidebarCollapsed";
const forceCollapsed = window.HOME_SERVER_FORCE_COLLAPSED_SIDEBAR === true;

function setDesktopCollapsed(collapsed) {
    if(!sidebar || !main)
        return;

    sidebar.classList.toggle("collapsed", collapsed);
    main.classList.toggle("sidebar-collapsed", collapsed);
    localStorage.setItem(storageKey, collapsed ? "1" : "0");
}

function closeMobileDrawer() {
    if(!sidebar)
        return;

    sidebar.classList.remove("show");

    if(overlay)
        overlay.classList.remove("show");
}

function toggleSidebar() {
    if(!sidebar || !main)
        return;

    if(desktopQuery.matches) {
        if(forceCollapsed)
            return;

        setDesktopCollapsed(!sidebar.classList.contains("collapsed"));
        return;
    }

    sidebar.classList.toggle("show");

    if(overlay)
        overlay.classList.toggle("show", sidebar.classList.contains("show"));
}

function syncSidebarMode() {
    if(!sidebar || !main)
        return;

    if(desktopQuery.matches) {
        closeMobileDrawer();

        if(forceCollapsed){
            sidebar.classList.add("collapsed");
            main.classList.add("sidebar-collapsed");
            return;
        }

        setDesktopCollapsed(localStorage.getItem(storageKey) === "1");
        return;
    }

    sidebar.classList.remove("collapsed");
    main.classList.remove("sidebar-collapsed");
}

if(sidebar && main) {
    syncSidebarMode();

    if(menuToggle)
        menuToggle.addEventListener("click", toggleSidebar);

    if(mobileMenuToggle)
        mobileMenuToggle.addEventListener("click", toggleSidebar);

    window.addEventListener("resize", syncSidebarMode);
}

if(overlay) {
    overlay.addEventListener("click", closeMobileDrawer);
}
