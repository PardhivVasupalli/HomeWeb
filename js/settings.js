(function () {
    const themeSelect = document.getElementById('themeSelect');
    const motionToggle = document.getElementById('motionToggle');
    const recycleBinList = document.getElementById('recycleBinList');
    const shareList = document.getElementById('shareList');
    const duplicateList = document.getElementById('duplicateList');
    const findDuplicatesBtn = document.getElementById('findDuplicatesBtn');
    const csrfToken = window.HOME_SERVER_CSRF || '';

    function escapeHtml(value) {
        return String(value).replace(/[&<>"']/g, char => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' })[char]);
    }

    function applyTheme(theme) {
        document.documentElement.dataset.theme = theme;
        localStorage.setItem('homeServerTheme', theme);
    }

    function applyMotion(reduced) {
        document.documentElement.classList.toggle('reduce-motion', reduced);
        localStorage.setItem('homeServerReducedMotion', reduced ? '1' : '0');
    }

    if (themeSelect) {
        const currentTheme = localStorage.getItem('homeServerTheme') || 'cyber';
        themeSelect.value = currentTheme;
        applyTheme(currentTheme);
        themeSelect.addEventListener('change', () => applyTheme(themeSelect.value));
    }

    if (motionToggle) {
        motionToggle.checked = localStorage.getItem('homeServerReducedMotion') === '1';
        applyMotion(motionToggle.checked);
        motionToggle.addEventListener('change', () => applyMotion(motionToggle.checked));
    }

    function postRecycle(action, id) {
        const formData = new FormData();
        formData.append('action', action);
        formData.append('id', id);
        formData.append('csrf_token', csrfToken);
        return fetch('/HomeWeb/api/recycle.php', { method: 'POST', body: formData }).then(response => response.json());
    }

    function renderRecycle(items) {
        if (!recycleBinList) return;
        if (!items.length) {
            recycleBinList.innerHTML = '<p class="text-secondary mb-0">The recycle bin is empty.</p>';
            return;
        }
        recycleBinList.innerHTML = items.map(item => `
            <div class="recycle-row">
                <div><strong>${escapeHtml(item.name)}</strong><span>${escapeHtml(item.originalPath)} · ${escapeHtml(item.deletedAt)}</span></div>
                <div class="recycle-actions"><button class="btn btn-sm btn-outline-info" data-action="restore" data-id="${escapeHtml(item.id)}">Restore</button><button class="btn btn-sm btn-outline-danger" data-action="purge" data-id="${escapeHtml(item.id)}">Delete permanently</button></div>
            </div>`).join('');
    }

    function loadRecycle() {
        if (!recycleBinList) return;
        fetch('/HomeWeb/api/recycle.php').then(response => response.json()).then(result => {
            renderRecycle(result.items || []);
        }).catch(() => { recycleBinList.textContent = 'Could not load the recycle bin.'; });
    }

    if (recycleBinList) {
        recycleBinList.addEventListener('click', event => {
            const button = event.target.closest('button[data-action]');
            if (!button) return;
            const action = button.dataset.action;
            if (action === 'purge' && !confirm('Permanently delete this item? This cannot be undone.')) return;
            postRecycle(action, button.dataset.id).then(result => {
                if (!result.success) alert(result.message || 'Action failed.');
                loadRecycle();
            });
        });
        loadRecycle();
    }

    function loadShares() {
        if (!shareList) return;
        fetch('/HomeWeb/api/shares.php').then(response => response.json()).then(result => {
            const shares = result.shares || [];
            if (!shares.length) {
                shareList.innerHTML = '<p class="text-secondary mb-0">No active share links.</p>';
                return;
            }
            shareList.innerHTML = shares.map(share => `
                <div class="recycle-row">
                    <div><strong>${escapeHtml(share.path)}</strong><span>Expires ${escapeHtml(share.expiresAt)}${share.passwordProtected ? ' · Password protected' : ''}</span></div>
                    <div class="recycle-actions"><button class="btn btn-sm btn-outline-info" data-share-url="${escapeHtml('/HomeWeb/share.php?token=' + share.token)}">Copy link</button><button class="btn btn-sm btn-outline-danger" data-revoke-token="${escapeHtml(share.token)}">Revoke</button></div>
                </div>`).join('');
        }).catch(() => { shareList.textContent = 'Could not load share links.'; });
    }

    function revokeShare(token) {
        const formData = new FormData();
        formData.append('action', 'revoke');
        formData.append('token', token);
        formData.append('csrf_token', csrfToken);
        return fetch('/HomeWeb/api/shares.php', { method: 'POST', body: formData }).then(response => response.json());
    }

    if (shareList) {
        shareList.addEventListener('click', event => {
            const copyButton = event.target.closest('button[data-share-url]');
            const revokeButton = event.target.closest('button[data-revoke-token]');
            if (copyButton) {
                const url = new URL(copyButton.dataset.shareUrl, window.location.origin).href;
                navigator.clipboard?.writeText(url).catch(() => {});
                copyButton.textContent = 'Copied';
            }
            if (revokeButton && confirm('Revoke this share link?')) {
                revokeShare(revokeButton.dataset.revokeToken).then(result => {
                    if (!result.success) alert(result.message || 'Could not revoke the share link.');
                    loadShares();
                });
            }
        });
        loadShares();
    }

    if (findDuplicatesBtn && duplicateList) {
        findDuplicatesBtn.addEventListener('click', function () {
            findDuplicatesBtn.disabled = true;
            duplicateList.innerHTML = '<p class="text-secondary mb-0">Scanning accessible files…</p>';
            fetch('/HomeWeb/api/duplicates.php').then(response => response.json()).then(result => {
                if (!result.success) throw new Error(result.message || 'Scan failed.');
                if (!(result.groups || []).length) {
                    duplicateList.innerHTML = `<p class="text-secondary mb-0">No duplicates found in ${result.scanned || 0} scanned files${result.truncated ? ' (scan limit reached)' : ''}.</p>`;
                    return;
                }
                duplicateList.innerHTML = result.groups.map(group => `<div class="recycle-row"><div><strong>${group.paths.length} matching files · ${formatBytes(group.size)} each</strong><span>${group.paths.map(escapeHtml).join('<br>')}</span></div></div>`).join('');
            }).catch(error => { duplicateList.textContent = error.message || 'Duplicate scan failed.'; }).finally(() => { findDuplicatesBtn.disabled = false; });
        });
    }

    function formatBytes(bytes) {
        if (bytes < 1024) return bytes + ' B';
        if (bytes < 1024 * 1024) return (bytes / 1024).toFixed(1) + ' KB';
        if (bytes < 1024 * 1024 * 1024) return (bytes / 1024 / 1024).toFixed(1) + ' MB';
        return (bytes / 1024 / 1024 / 1024).toFixed(2) + ' GB';
    }
})();
