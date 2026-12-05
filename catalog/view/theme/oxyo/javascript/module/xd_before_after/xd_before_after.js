/**
 * XD Before After Module JavaScript
 */

(function() {
    'use strict';

    document.addEventListener('DOMContentLoaded', function() {
        const sliders = document.querySelectorAll('.ba-slider');

        sliders.forEach(function(slider) {
            const container = slider.closest('.ba-compare-slider');
            if (!container) return;

            const before = container.querySelector('.ba-before');

            function updateSliderPosition() {
                const value = slider.value;
                if (before) {
                    before.style.width = value + '%';
                }
            }

            slider.addEventListener('input', updateSliderPosition);
            slider.addEventListener('touchmove', updateSliderPosition);

            // Initial position
            updateSliderPosition();
        });
    });
})();
