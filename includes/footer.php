<?php $flash = consumeFlashMessage(); ?>

<?php if($flash): ?>
<div class="toast-container position-fixed top-0 end-0 p-3">
    <div class="toast align-items-center text-bg-<?php echo $flash['type'] === 'error' ? 'danger' : 'success'; ?> border-0 show" role="status">
        <div class="d-flex">
            <div class="toast-body">
                <?php echo htmlspecialchars($flash['message']); ?>
            </div>
            <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
        </div>
    </div>
</div>
<?php endif; ?>

<div class="modal fade" id="loginModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content admin-login-modal glass-modal">
            <form action="/HomeWeb/login.php" method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrfToken()); ?>">
                <input type="hidden" name="redirect" value="<?php echo htmlspecialchars($_SERVER["REQUEST_URI"] ?? "/HomeWeb/index.php"); ?>">

                <div class="modal-header border-bottom border-secondary border-opacity-25">
                    <h5 class="modal-title font-outfit">
                        <i class="bi bi-shield-lock-fill text-cyan me-2"></i>
                        Admin Authentication
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>

                <div class="modal-body">
                    <div class="admin-login-intro">
                        <i class="bi bi-hdd-network-fill text-cyan"></i>
                        <div>
                            <strong>HomeWeb Admin Access</strong>
                            <span>Sign in to unlock full file management, write, rename, move, and configuration privileges.</span>
                        </div>
                    </div>

                    <label class="mb-2 text-muted small">Username</label>
                    <div class="login-input-field mb-3">
                        <input class="form-control" name="username" autocomplete="username" required placeholder="admin">
                        <span class="login-input-icon">
                            <i class="bi bi-person-fill"></i>
                        </span>
                    </div>

                    <label class="mb-2 text-muted small">Password</label>
                    <div class="login-input-field password-field">
                        <input type="password" class="form-control" id="adminPassword" name="password" autocomplete="current-password" required placeholder="••••••••">
                        <button type="button" class="password-toggle" id="toggleAdminPassword" aria-label="Show password">
                            <i class="bi bi-eye"></i>
                        </button>
                    </div>
                </div>

                <div class="modal-footer border-top border-secondary border-opacity-25">
                    <button class="btn btn-cyber w-100" type="submit">
                        <i class="bi bi-unlock-fill me-2"></i> Sign In
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/js/bootstrap.bundle.min.js"></script>

<script>
const toggleAdminPassword = document.getElementById("toggleAdminPassword");
const adminPassword = document.getElementById("adminPassword");

if(toggleAdminPassword && adminPassword){
    toggleAdminPassword.addEventListener("click", function(){
        const showing = adminPassword.type === "text";
        adminPassword.type = showing ? "password" : "text";
        toggleAdminPassword.setAttribute("aria-label", showing ? "Show password" : "Hide password");
        toggleAdminPassword.innerHTML = showing ? '<i class="bi bi-eye"></i>' : '<i class="bi bi-eye-slash"></i>';
    });
}
</script>

<script src="/HomeWeb/js/theme.js"></script>
<script src="/HomeWeb/js/tilt-card.js"></script>
<script src="/HomeWeb/js/script.js"></script>
<script src="/HomeWeb/js/sidebar.js"></script>
</body>
</html>
