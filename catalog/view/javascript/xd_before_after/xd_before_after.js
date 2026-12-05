(function () {
	'use strict';

	function syncContainer(container) {
		if (!container) return;

		var slider = container.querySelector('.ba-slider');
		var before = container.querySelector('.ba-before');
		var beforeImage = container.querySelector('.ba-before .ba-img');
		var width = container.clientWidth;

		if (slider && before) {
			var position = (slider.value || 50) + '%';
			before.style.width = position;
			container.style.setProperty('--ba-position', position);
		}

		container.style.setProperty('--ba-container-width', width + 'px');

		if (beforeImage) {
			beforeImage.style.width = width + 'px';
		}
	}

	function updateSlider(slider) {
		var container = slider.closest('.ba-compare-slider');
		syncContainer(container);
	}

	document.addEventListener('DOMContentLoaded', function () {
		document.querySelectorAll('.ba-slider').forEach(function (slider) {
			updateSlider(slider);
			slider.addEventListener('input', function () { updateSlider(slider); });
			slider.addEventListener('change', function () { updateSlider(slider); });
		});

		document.querySelectorAll('.ba-before .ba-img, .ba-after').forEach(function (image) {
			if (image.complete) {
				syncContainer(image.closest('.ba-compare-slider'));
			} else {
				image.addEventListener('load', function () {
					syncContainer(image.closest('.ba-compare-slider'));
				});
			}
		});

		window.addEventListener('resize', function () {
			document.querySelectorAll('.ba-slider').forEach(updateSlider);
		});

		if (!window.jQuery || !jQuery.fn.slick) return;

		jQuery('.xd-before-after-module .ba-items-wrapper').each(function () {
			var slider = jQuery(this);

			slider.on('init', function () {
				slider.find('.ba-slider').each(function () {
					updateSlider(this);
				});
			});

			slider.on('afterChange reInit', function () {
				window.requestAnimationFrame(function () {
					slider.find('.ba-slider').each(function () {
						updateSlider(this);
					});
				});
			});

			slider.slick({
				infinite: true,
				centerMode: true,
				centerPadding: '0',
				slidesToShow: 3,
				slidesToScroll: 1,
				arrows: true,
				dots: false,
				adaptiveHeight: false,
				responsive: [
					{
						breakpoint: 768,
						settings: {
							centerMode: true,
							centerPadding: '0',
							slidesToShow: 1
						}
					}
				]
			});
		});
	});
})();
