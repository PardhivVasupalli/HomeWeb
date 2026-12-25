<main class="main">
    <section class="settings-card">
        <h2>No storage drives selected</h2>
        <p class="text-secondary">An administrator needs to select a drive before files can be browsed or uploaded.</p>
        <?php if (isAdmin()): ?>
            <a class="btn btn-cyber" href="/HomeWeb/pages/settings.php">Choose storage drives</a>
        <?php else: ?>
            <button class="btn btn-cyber" type="button" data-bs-toggle="modal" data-bs-target="#loginModal">Admin Login</button>
        <?php endif; ?>
    </section>
</main>
