(function () {
    const player = document.getElementById('musicPlayer');
    const shuffleBtn = document.getElementById('shuffleBtn');
    const repeatBtn = document.getElementById('repeatBtn');
    let repeatEnabled = false;

    if (repeatBtn && player) {
        repeatBtn.addEventListener('click', function () {
            repeatEnabled = !repeatEnabled;
            player.loop = repeatEnabled;
            repeatBtn.classList.toggle('active', repeatEnabled);
            repeatBtn.innerHTML = repeatEnabled ? '<i class="bi bi-repeat-1"></i>Repeat one' : '<i class="bi bi-repeat"></i>Repeat off';
        });
    }

    if (shuffleBtn) {
        shuffleBtn.addEventListener('click', function () {
            const tracks = window.HOME_SERVER_MUSIC_TRACKS || [];
            if (tracks.length < 2) return;
            const currentUrl = new URL(window.location.href);
            const alternatives = tracks.filter(track => {
                const trackUrl = new URL(track, window.location.origin);
                return trackUrl.searchParams.get('file') !== currentUrl.searchParams.get('file');
            });
            if (!alternatives.length) return;
            window.location.href = alternatives[Math.floor(Math.random() * alternatives.length)];
        });
    }

    if (player) {
        player.addEventListener('ended', function () {
            if (!repeatEnabled && window.HOME_SERVER_MUSIC_NEXT) window.location.href = window.HOME_SERVER_MUSIC_NEXT;
        });
    }
})();
