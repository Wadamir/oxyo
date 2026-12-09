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
			['mousedown', 'touchstart', 'pointerdown'].forEach(function (eventName) {
				slider.addEventListener(eventName, function (event) {
					event.stopPropagation();
				});
			});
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

			function updateSlickSlides() {
				slider.find('.slick-slide').each(function () {
					var slide = jQuery(this);
					var compare = slide.find('.ba-compare-slider');
					var range = slide.find('.ba-slider');

					if (slide.hasClass('slick-center')) {
						compare.css({
							transform: 'scale(1)',
							transformOrigin: 'center bottom'
						});
						range.css('pointer-events', '');
					} else {
						compare.css({
							transform: 'scale(0.78)',
							transformOrigin: 'center bottom'
						});
						range.css('pointer-events', 'none');
					}
				});
			}

			slider.on('init', function () {
				slider.find('.ba-slider').each(function () {
					updateSlider(this);
				});
				updateSlickSlides();
			});

			slider.on('afterChange reInit', function () {
				window.requestAnimationFrame(function () {
					slider.find('.ba-slider').each(function () {
						updateSlider(this);
					});
					updateSlickSlides();
				});
			});

			slider.slick({
				infinite: false,
				centerMode: true,
				centerPadding: '0',
				slidesToShow: 3,
				slidesToScroll: 1,
				arrows: true,
				dots: false,
				adaptiveHeight: false,
				swipe: false,
				draggable: false,
				touchMove: false,
				responsive: [
					{
						breakpoint: 768,
						settings: {
							centerMode: true,
							centerPadding: '18%',
							slidesToShow: 1
						}
					}
				]
			});
		});
	});
})();
