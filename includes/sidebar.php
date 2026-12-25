<?php
$currentPath = $_SERVER["PHP_SELF"] ?? "";

function isActiveLink($target, $currentPath) {
    return strpos($currentPath, $target) !== false ? "active" : "";
}
?>

<aside class="sidebar" id="sidebar">
    <div class="sidebar-brand">
        <button class="menu-btn" id="menuToggle" type="button" aria-label="Toggle sidebar">
            <i class="bi bi-list"></i>
        </button>

        <div class="brand-icon-wrapper">
            <i class="bi bi-hdd-network-fill"></i>
        </div>
        <span class="logo-text">HomeWeb</span>
    </div>

    <div class="admin-status <?php echo isset($_SESSION["admin"]) ? "is-admin" : "is-guest"; ?>">
        <i class="bi <?php echo isset($_SESSION["admin"]) ? "bi-shield-check" : "bi-person"; ?>"></i>
        <span><?php echo isset($_SESSION["admin"]) ? "Admin mode" : "Guest mode"; ?></span>
    </div>

    <nav class="sidebar-nav">
        <a href="/HomeWeb/index.php" class="<?php echo isActiveLink('/index.php', $currentPath); ?>">
            <i class="bi bi-speedometer2"></i>
            <span>Dashboard</span>
        </a>

        <a href="/HomeWeb/pages/explorer.php" class="<?php echo isActiveLink('/pages/explorer.php', $currentPath); ?>">
            <i class="bi bi-folder-fill"></i>
            <span>Files</span>
        </a>

        <a href="/HomeWeb/pages/upload.php" class="<?php echo isActiveLink('/pages/upload.php', $currentPath); ?>">
            <i class="bi bi-cloud-arrow-up-fill"></i>
            <span>Upload</span>
        </a>

        <a href="/HomeWeb/pages/favorites.php" class="<?php echo isActiveLink('/pages/favorites.php', $currentPath); ?>">
            <i class="bi bi-star-fill"></i>
            <span>Favorites</span>
        </a>

        <?php if(isset($_SESSION["admin"])): ?>
            <a href="/HomeWeb/pages/settings.php" class="<?php echo isActiveLink('/pages/settings.php', $currentPath); ?>">
                <i class="bi bi-gear-fill"></i>
                <span>Settings</span>
            </a>

            <form action="/HomeWeb/logout.php" method="POST" class="sidebar-logout-form">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrfToken()); ?>">
                <button type="submit">
                    <i class="bi bi-box-arrow-right"></i>
                    <span>Logout</span>
                </button>
            </form>
        <?php else: ?>
            <a href="#" data-bs-toggle="modal" data-bs-target="#loginModal">
                <i class="bi bi-person-lock"></i>
                <span>Admin Login</span>
            </a>
        <?php endif; ?>
    </nav>
</aside>

<button class="mobile-menu-btn" id="mobileMenuToggle" type="button" aria-label="Open sidebar">
    <i class="bi bi-list"></i>
</button>

<div class="sidebar-overlay" id="overlay"></div>
