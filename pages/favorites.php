<?php
require_once '../config.php';
require_once '../includes/storage.php';
?>

<?php include "../includes/header.php"; ?>
<?php include "../includes/sidebar.php"; ?>

<div class="main">
    <div class="topbar">
        <div>
            <h2>Favorites & Timeline</h2>
            <p class="text-secondary mb-0 small font-head">Bookmarked cloud locations and recently viewed media</p>
        </div>
        <span class="badge bg-cyan-soft text-cyan px-3 py-2 border border-cyan-soft rounded-pill font-head">
            <i class="bi bi-star-fill me-1 text-amber"></i> Fast Bookmarks
        </span>
    </div>

    <div class="dashboard-lists mt-4">
        <section class="recent-files">
            <h3 class="font-head mb-4 text-cyan"><i class="bi bi-star-fill text-amber me-2"></i>Starred Bookmarks</h3>
            <div id="favoritesList"></div>
        </section>

        <section class="recent-files">
            <h3 class="font-head mb-4 text-purple"><i class="bi bi-clock-history text-purple me-2"></i>Recent Access Timeline</h3>
            <div id="recentList"></div>
        </section>
    </div>
</div>

<script src="/HomeWeb/js/favorites.js"></script>

<?php include "../includes/footer.php"; ?>
