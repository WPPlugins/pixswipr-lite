; (function ($) {
	'use strict';

	/**
	 * PixSwipr Lite Frontend JavaScript
	 * TwentyTwenty initialization, image links, and the fullscreen popup.
	 */

	// Initialize on window load
	$(window).on('load', function () {
		pixswiprInitSliders();
	});

	/**
	 * Sliders follow their container, not only the window: a sidebar that folds
	 * or a tab that opens changes one without the other. One observer for the
	 * page, so any number of sliders cost one pass per frame. It looks at the
	 * width alone, because that pass changes the height. Browsers without it
	 * keep following the window.
	 */
	var pixswiprWidths = window.ResizeObserver ? new ResizeObserver(function (entries) {
		var changed = false;

		entries.forEach(function (entry) {
			var el = entry.target;
			var width = entry.contentRect.width;
			var now = Date.now();

			if (width === el.pixswiprWidth) {
				return;
			}

			// A scrollbar that comes and goes with the slider's height would bounce
			// the width between two values for ever. Three quick bounces and it stays.
			el.pixswiprBounces = width === el.pixswiprBefore && now - el.pixswiprAt < 300 ? el.pixswiprBounces + 1 : 0;
			el.pixswiprBefore = el.pixswiprWidth;
			el.pixswiprWidth = width;
			el.pixswiprAt = now;

			// Zero is a hidden slider: nothing to measure until it shows.
			changed = changed || (width > 0 && el.pixswiprBounces < 3);
		});

		if (changed) {
			window.requestAnimationFrame(function () {
				$(window).trigger('resize.twentytwenty');
			});
		}
	}) : null;

	/**
	 * Initialize all TwentyTwenty sliders
	 */
	function pixswiprInitSliders() {
		$('.pixswipr-twentytwenty-container').each(function () {
			var $this = $(this);

			// Skip if already initialized
			if ($this.hasClass('twentytwenty-container')) {
				return;
			}

			// Get options from data attributes
			var moveSliderHover = $this.attr('data-move-slider-on-hover') === '1' || $this.attr('data-move-slider-on-hover') === 'on';
			var overlay = $this.attr('data-overlay') !== '1' && $this.attr('data-overlay') !== 'on';
			var clickToMove = $this.attr('data-click-to-move') === '1' || $this.attr('data-click-to-move') === 'on';
			var orientation = 'vertical' === $this.attr('data-orientation') ? 'vertical' : 'horizontal';
			var defaultOffset = parseFloat($this.attr('data-default-offset'));
			var beforeLabel = $this.attr('data-before-label') || '';
			var afterLabel = $this.attr('data-after-label') || '';
			var disableHandle = $this.attr('data-disable-handle') === '1';

			// Initialize TwentyTwenty
			$this.pixswiprTwentyTwenty({
				orientation: orientation,
				default_offset_pct: isNaN(defaultOffset) ? 0.5 : defaultOffset,
				before_label: beforeLabel,
				after_label: afterLabel,
				no_overlay: overlay,
				move_slider_on_hover: moveSliderHover,
				click_to_move: clickToMove
			});

			// Handle disable-handle option
			if (disableHandle) {
				$this.find('.twentytwenty-handle').hide();
			}

			// Slider is ready — drop the preloader, if enabled.
			$this.find('.pixswipr-preloader').fadeOut(200, function () {
				$(this).remove();
			});

			// Lazy-loaded images can finish after init; re-measure when they do.
			$this.find('img').one('load', function () {
				$(window).trigger('resize.twentytwenty');
			});

			// Trigger resize to ensure proper sizing
			$(window).trigger('resize.twentytwenty');

			if (pixswiprWidths) {
				pixswiprWidths.observe($this.parent()[0]);
			}
		});
	}

	/**
	 * Size the popup copy of a slider to its image once the markup exists.
	 */
	function pixswiprSizePopupSlider() {
		var $container = $('#pixswipr-popup-wrap .pixswipr-twentytwenty-container');

		if (!$container.length) {
			return;
		}

		var imageHeight = $container.find('img:first').height();

		if (imageHeight === 0) {
			imageHeight = $container.find('img:first').prop('naturalHeight');
		}

		$container.css('height', imageHeight);
	}

	/**
	 * Image link click handling — opens the clicked side's link, honouring
	 * the slider's "open in new tab" setting.
	 *
	 * Bound to the container itself, not to .twentytwenty-wrapper:
	 * twentytwenty *wraps* the container, so the wrapper is an ancestor and a
	 * descendant selector for it would match nothing.
	 */
	$(document).on('click', '.pixswipr-image-link-enabled', function (event) {
		// Controls inside the slider must never trigger the image link.
		if ($(event.target).closest('.popup-button, .twentytwenty-handle').length) {
			return;
		}

		var $container = $(this);

		if (!$container.find('.image-link').length) {
			return;
		}

		var orientation = 'vertical' === $container.attr('data-orientation') ? 'vertical' : 'horizontal';
		var $handle = $container.find('.twentytwenty-handle');
		var handlePosition, clickPosition;

		if (orientation === 'horizontal') {
			handlePosition = $handle.offset().left + $handle.outerWidth() / 2;
			clickPosition = event.pageX;
		} else {
			handlePosition = $handle.offset().top + $handle.outerHeight() / 2;
			clickPosition = event.pageY;
		}

		// Clicks near the handle are drag attempts, not link clicks.
		if (Math.abs(clickPosition - handlePosition) <= 30) {
			return;
		}

		// Links are keyed by side, so a slider with only one link cannot
		// open the wrong URL for the unlinked side.
		var side = clickPosition < handlePosition ? 'before' : 'after';
		var $link = $container.find('.image-link[data-side="' + side + '"]').first();

		if ($link.length && $link.attr('href')) {
			event.preventDefault();

			// Per-link override wins over the slider-level setting.
			var override = $link.attr('data-new-tab');
			var newTab = override === '1' || (override !== '0' && $container.attr('data-open-link') === '1');

			if (newTab) {
				window.open($link.attr('href'), '_blank', 'noopener');
			} else {
				window.location.href = $link.attr('href');
			}
		}
	});

	/**
	 * Fullscreen popup functionality
	 */
	$(document).ready(function () {
		/*
		 * One popup at a time. Checking for an open modal is not enough: two
		 * clicks landing before the first request returns both pass that test
		 * and append a modal each, leaving an empty one stacked over the
		 * loaded one — a black screen the visitor has to close twice — plus a
		 * duplicate #pixswipr-popup-wrap in the document. The flag has to be
		 * set at click time, not on success.
		 */
		var popupBusy = false;
		var expandIcon = '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24"><path fill="none" d="M0 0h24v24H0V0z"></path><path d="M5 16h3v3h2v-5H5v2zm3-8H5v2h5V5H8v3zm6 11h2v-3h3v-2h-5v5zm2-11V5h-2v5h5V8h-3z"></path></svg>';

		$(document).on('click', '.pixswipr-slider-outer .popup-button', function () {
			var id = $(this).attr('data-id');
			var $button = $(this);

			if (popupBusy) {
				return;
			}

			popupBusy = true;

			$button.html('<span class="pixswipr-btn-spinner" aria-hidden="true"></span>');

			$.ajax({
				url: pixswipr_lite_ajax.ajax_url,
				dataType: 'json',
				type: 'POST',
				data: {
					action: 'pixswipr_lite_fullscreen_load',
					id: id
				},
				success: function (response) {
					if (!response.success || !response.data || !response.data.shortcode) {
						console.error('PixSwipr: Invalid fullscreen response');
						popupBusy = false;
						$button.html(expandIcon);
						return;
					}

					var $modal = $('<section class="pixswipr-popup-preview">' +
						'<div class="pixswipr-popup-preview-content">' +
						'<div class="close">╳</div>' +
						'<div id="pixswipr-popup-wrap"></div>' +
						'</div></section>');

					$modal.find('.close').attr('title', pixswipr_lite_ajax.close);
					$('body').append($modal);
					$('#pixswipr-popup-wrap').html(response.data.shortcode);
					$('.pixswipr-popup-preview').fadeIn(0);

					// Restore button
					$button.html(expandIcon);

					// Remove fullscreen button from popup (avoid nesting)
					$('.pixswipr-popup-preview .popup-button').remove();

					// Clean up any existing TwentyTwenty elements before re-initializing
					// This prevents duplicate handles if slider was already initialized
					$('#pixswipr-popup-wrap').find('.twentytwenty-handle, .twentytwenty-overlay').remove();
					$('#pixswipr-popup-wrap').find('.twentytwenty-container').removeClass('twentytwenty-container');

					// Initialize the slider in the popup.
					pixswiprInitSliders();
					pixswiprSizePopupSlider();

					// The slider carries its own width setting, which is right
					// in the page and wrong here — fullscreen means the
					// viewport is the constraint. Fit to whichever of width or
					// height runs out first, so the picture gets as large as
					// it can without being cropped.
					pixswiprFitFullscreen();
				},
				complete: function () {
					// A failed or empty answer opened nothing, so the page keeps scrolling.
					if (!$('.pixswipr-popup-preview').length) {
						return;
					}

					// Add body class to prevent scroll
					$('body').addClass('pixswipr-popup-open');

					// Fix handle positioning after fullscreen - only wrap if not already wrapped
					$('#pixswipr-popup-wrap').find('.design-1 .twentytwenty-handle').each(function () {
						if (!$(this).find('> .handle-trnasf').length) {
							$(this).wrapInner("<div class='handle-trnasf' />");
						}
					});
					setTimeout(function () {
						$(window).trigger('resize.twentytwenty');
					}, 100);
				},

				/*
				 * Without this a dropped request left the spinner turning
				 * forever and, worse, wedged popupBusy true — fullscreen
				 * would then be dead for the rest of the page's life.
				 */
				error: function () {
					console.error('PixSwipr: fullscreen request failed');
					popupBusy = false;
					$button.html(expandIcon);
				}
			});
		});

		// Close fullscreen popup
		$(document).on('click', '.pixswipr-popup-preview .close', function () {
			$('.pixswipr-popup-preview').fadeOut(function () {
				$(this).remove();
			});
			$('#pixswipr-popup-wrap').html('');
			// Remove body scroll lock
			$('body').removeClass('pixswipr-popup-open');
			popupBusy = false;
		});

		// Escape closes it too, unless something else used the key first.
		$(document).on('keydown', function (e) {
			if ('Escape' === e.key && !e.isDefaultPrevented()) {
				$('.pixswipr-popup-preview .close').trigger('click');
			}
		});
	});

	/**
	 * Re-initialize sliders rendered inside the Elementor editor preview,
	 * where window load has long passed by the time the widget appears.
	 */
	$(window).on('elementor/frontend/init', function () {
		if (window.elementorFrontend && window.elementorFrontend.hooks) {
			window.elementorFrontend.hooks.addAction('frontend/element_ready/pixswipr.default', function () {
				pixswiprInitSliders();
			});
		}
	});

	/**
	 * Handle window resize and scroll events
	 */
	$(window).on('scroll', function () {
		$(window).trigger('resize.twentytwenty');
	});

	/**
	 * Size the fullscreen slider to the viewport.
	 *
	 * The slider's own width setting is right on the page and wrong here: the
	 * point of fullscreen is that the screen is the constraint. Fit to
	 * whichever of width or height runs out first so the picture gets as large
	 * as it can without being cropped, then let twentytwenty recompute its own
	 * geometry from the new width.
	 */
	function pixswiprFitFullscreen() {
		var wrap = document.getElementById('pixswipr-popup-wrap');

		if (!wrap) {
			return;
		}

		var outer = wrap.querySelector('.pixswipr-twentytwenty-wrapper');

		if (!outer) {
			return;
		}

		var img = wrap.querySelector('img');

		var applyFit = function () {
			/*
			 * Aspect comes from the image's own width/height attributes.
			 *
			 * PHP writes those from the attachment metadata, so they are in
			 * the markup immediately — no waiting on a `load` event a cached
			 * image never fires, and no trusting naturalWidth, which reports
			 * whichever srcset candidate the browser happened to pick.
			 */
			var intrinsicW = img && parseFloat(img.getAttribute('width'));
			var intrinsicH = img && parseFloat(img.getAttribute('height'));
			var current = outer.getBoundingClientRect();
			var aspect;

			if (intrinsicW && intrinsicH) {
				aspect = intrinsicW / intrinsicH;
			} else if (current.width && current.height) {
				aspect = current.width / current.height;
			} else {
				return;
			}
			// Gutters: #pixswipr-popup-wrap's padding, doubled, and room for
			// the close button.
			var availableWidth = window.innerWidth - 40;
			var availableHeight = window.innerHeight - 80;
			var width = Math.min(availableWidth, availableHeight * aspect);

			outer.style.maxWidth = Math.round(width) + 'px';
			outer.style.width = '100%';

			$(window).trigger('resize.twentytwenty');
		};

		applyFit();

		// Rotating a phone mid-comparison should not leave it letterboxed.
		$(window).off('resize.pixswiprFullscreen').on('resize.pixswiprFullscreen', applyFit);
	}

})(jQuery);
