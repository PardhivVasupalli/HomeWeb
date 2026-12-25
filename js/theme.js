(function () {
    const theme = localStorage.getItem('homeServerTheme') || 'cyber';
    const reducedMotion = localStorage.getItem('homeServerReducedMotion') === '1';
    document.documentElement.dataset.theme = theme;
    document.documentElement.classList.toggle('reduce-motion', reducedMotion);
})();
