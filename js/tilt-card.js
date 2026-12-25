(function() {
    'use strict';

    function initTiltCards() {
        const cards = document.querySelectorAll('.tilt-card');

        cards.forEach(card => {
            if (card.dataset.tiltInitialized) return;
            card.dataset.tiltInitialized = "true";

            card.style.transition = 'transform 0.15s ease-out, box-shadow 0.25s ease, border-color 0.25s ease';
            card.style.transformStyle = 'preserve-3d';

            card.addEventListener('mousemove', function(e) {
                const rect = card.getBoundingClientRect();
                const x = e.clientX - rect.left;
                const y = e.clientY - rect.top;

                const centerX = rect.width / 2;
                const centerY = rect.height / 2;

                const rotateX = ((y - centerY) / centerY) * -8; // degrees
                const rotateY = ((x - centerX) / centerX) * 8;  // degrees

                card.style.transform = `perspective(1000px) rotateX(${rotateX}deg) rotateY(${rotateY}deg) scale3d(1.02, 1.02, 1.02)`;
            });

            card.addEventListener('mouseleave', function() {
                card.style.transform = 'perspective(1000px) rotateX(0deg) rotateY(0deg) scale3d(1, 1, 1)';
            });
        });
    }

    document.addEventListener('DOMContentLoaded', initTiltCards);
    window.initTiltCards = initTiltCards;
})();
