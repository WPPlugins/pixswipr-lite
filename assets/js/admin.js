/**
 * PixSwipr Lite Admin Scripts
 */

(function ($) {
	'use strict';

	$(document).ready(function () {

		// Color Picker
		if ($.fn.wpColorPicker) {
			$('.pixswipr-color-picker').wpColorPicker();
		}

		// Metabox Tab Switching
		$('.pixswipr-metabox-tab-link').on('click', function (e) {
			e.preventDefault();

			var tab = $(this).data('tab');

			// Update nav
			$('.pixswipr-metabox-tab-link').removeClass('active');
			$(this).addClass('active');

			// Update content
			$('.pixswipr-metabox-tab-pane').removeClass('active');
			$('#pixswipr-tab-' + tab).addClass('active');
		});

		// Image Upload
		$(document).on('click', '.pixswipr-upload-btn', function (e) {
			e.preventDefault();

			var button = $(this);
			var field = button.data('field');

			var mediaUploader = wp.media({
				title: pixswiprLiteAdmin.selectImage,
				button: {
					text: pixswiprLiteAdmin.useImage
				},
				multiple: false
			});

			mediaUploader.on('select', function () {
				var attachment = mediaUploader.state().get('selection').first().toJSON();
				$('#pixswipr_lite_' + field).val(attachment.id);
				$('#pixswipr_lite_' + field + '_preview').empty().append($('<img alt="">').attr('src', attachment.url));
				$('#pixswipr_lite_' + field + '_remove').show();

				// The media library hands over the dimensions, so the shape
				// mismatch can be flagged the moment it is created rather than
				// waiting for a save.
				if (attachment.width && attachment.height) {
					$('#pixswipr_lite_' + field).data('aspect', attachment.width / attachment.height);
				}

				pixswiprCheckAspect();
			});

			mediaUploader.open();
		});

		/**
		 * Show or hide the mismatched-shape warning.
		 *
		 * Aspects come from whatever we last learned: the media library on
		 * selection, or the rendered preview once it has loaded. Either way
		 * this is authoring time, which is the only moment the mismatch is
		 * cheap to fix.
		 */
		function pixswiprCheckAspect() {
			var $notice = $('[data-pixswipr-aspect-notice]');

			if (!$notice.length) {
				return;
			}

			var aspectOf = function (field) {
				var $input = $('#pixswipr_lite_' + field);
				var known = $input.data('aspect');

				if (known) {
					return known;
				}

				var img = $('#pixswipr_lite_' + field + '_preview').find('img')[0];

				return img && img.naturalWidth && img.naturalHeight ? img.naturalWidth / img.naturalHeight : 0;
			};

			var before = aspectOf('before_image_id');
			var after = aspectOf('after_image_id');

			if (!before || !after) {
				$notice.prop('hidden', true);
				return;
			}

			// Same 2% tolerance the server uses, so the two never disagree.
			if (Math.abs(before - after) / Math.max(before, after) > 0.02) {
				$notice.prop('hidden', false);
			} else {
				$notice.prop('hidden', true);
			}
		}

		// Previews may still be loading when the editor opens.
		$('#pixswipr_lite_before_image_id_preview img, #pixswipr_lite_after_image_id_preview img').on('load', pixswiprCheckAspect);

		// Remove Image
		$(document).on('click', '.pixswipr-remove-btn', function (e) {
			e.preventDefault();

			var button = $(this);
			var field = button.data('field');
			var label = field === 'before_image_id' ? pixswiprLiteAdmin.beforeImage : pixswiprLiteAdmin.afterImage;

			$('#pixswipr_lite_' + field).val('');
			$('#pixswipr_lite_' + field + '_preview').empty().append(
				$('<div class="pixswipr-image-placeholder">')
					.append('<span class="dashicons dashicons-format-image"></span>')
					.append($('<span>').text(label))
			);
			button.hide();
		});

		// Copy text to the clipboard: the async API where available (admin is
		// https), the select-and-execCommand fallback everywhere else.
		function pixswiprCopyText(input) {
			input.select();
			if (navigator.clipboard && navigator.clipboard.writeText) {
				navigator.clipboard.writeText(input.value).catch(function () {
					document.execCommand('copy');
				});
			} else {
				document.execCommand('copy');
			}
		}

		function pixswiprCopiedFeedback(button) {
			var originalText = button.text();
			button.text(pixswiprLiteAdmin.copied);

			setTimeout(function () {
				button.text(originalText);
			}, 2000);
		}

		$('.pixswipr-shortcode-input').on('click', function () {
			this.select();
		});

		$('.pixswipr-copy-shortcode').on('click', function (e) {
			e.preventDefault();

			var input = $('.pixswipr-shortcode-input');
			if (!input.length) {
				return;
			}
			pixswiprCopyText(input[0]);
			pixswiprCopiedFeedback($(this));
		});

		// Image link field: one input that searches site content or takes a
		// raw URL, the way WordPress' own link picker behaves.
		$('.pixswipr-link-field').each(function () {
			var $field = $(this);
			var $url = $field.find('.pixswipr-link-url');
			var $results = $field.find('.pixswipr-link-results');
			var $postId = $field.find('.pixswipr-link-post');
			var $linked = $field.find('.pixswipr-link-linked');
			var $clear = $field.find('.pixswipr-link-clear');
			var canSearch = '1' === $field.attr('data-search');
			var timer = null;
			var latest = 0;

			function close() {
				$results.prop('hidden', true).empty();
				$url.attr('aria-expanded', 'false');
			}

			// The tab pane scrolls and clips its overflow, so a dropdown that
			// would fall past its bottom edge flips above the field instead.
			function place() {
				var pane = $field.closest('.pixswipr-metabox-tabs-content')[0];
				var bounds = pane ? pane.getBoundingClientRect() : { top: 0, bottom: window.innerHeight };
				var box = $url[0].getBoundingClientRect();
				var below = Math.min(bounds.bottom, window.innerHeight) - box.bottom - 12;
				var above = box.top - Math.max(bounds.top, 0) - 12;
				var flip = below < 140 && above > below;

				$results
					.toggleClass('pixswipr-link-results--above', flip)
					.css('max-height', Math.max(80, Math.min(240, flip ? above : below)));
			}

			function open($nodes) {
				$results.empty().append($nodes).prop('hidden', false);
				$url.attr('aria-expanded', 'true');
				place();
			}

			// A dropdown that says something beats one that stays blank: the
			// field is otherwise indistinguishable from a broken one.
			function message(text) {
				open($('<li class="pixswipr-link-empty">').text(text));
			}

			function syncClear() {
				$clear.prop('hidden', !$url.val());
			}

			function unlink() {
				$postId.val('');
				$linked.prop('hidden', true);
			}

			function choose(item) {
				$url.val(item.url);
				$postId.val(item.id);
				$linked.find('.pixswipr-link-linked-title').text(item.label);
				$linked.prop('hidden', false);
				syncClear();
				close();
				$url.trigger('focus');
			}

			$clear.on('click', function () {
				$url.val('');
				unlink();
				syncClear();
				close();
				$url.trigger('focus');
			});

			if (!canSearch) {
				$url.on('input', syncClear);
				return;
			}

			$url.on('input', function () {
				var term = $url.val().trim();

				window.clearTimeout(timer);
				unlink();
				syncClear();

				// Anything already shaped like a link is taken at face value.
				if (term.length < 2 || /^([a-z][a-z0-9+.-]*:|\/|#)/i.test(term)) {
					close();
					return;
				}

				message(pixswiprLiteAdmin.searching);

				timer = window.setTimeout(function () {
					var token = ++latest;

					$.post(pixswiprLiteAdmin.ajax_url, {
						action: 'pixswipr_lite_search_content',
						nonce: pixswiprLiteAdmin.nonce,
						term: term
					}).done(function (response) {
						// Ignore answers to searches the user has moved past.
						if (token !== latest) {
							return;
						}

						if (!response || !response.success) {
							message(pixswiprLiteAdmin.requestFailed);
							return;
						}

						if (!response.data.length) {
							message(pixswiprLiteAdmin.noResults);
							return;
						}

						open($.map(response.data, function (item) {
							return $('<li role="option" tabindex="0">')
								.append($('<span class="pixswipr-link-result-title">').text(item.label))
								.append($('<span class="pixswipr-link-result-type">').text(item.type))
								.on('click keydown', function (e) {
									if ('keydown' === e.type && 'Enter' !== e.key && ' ' !== e.key) {
										return;
									}
									e.preventDefault();
									choose(item);
								})[0];
						}));
					}).fail(function () {
						if (token === latest) {
							message(pixswiprLiteAdmin.requestFailed);
						}
					});
				}, 250);
			});

			$url.on('keydown', function (e) {
				if ('Escape' === e.key) {
					close();
				} else if ('ArrowDown' === e.key && !$results.prop('hidden')) {
					e.preventDefault();
					$results.children('[role="option"]').first().trigger('focus');
				} else if ('Enter' === e.key && !$results.prop('hidden')) {
					// Stop the editor form submitting mid-search.
					e.preventDefault();
				}
			});

			// The focus is on a result after ArrowDown: Escape works from there too.
			$results.on('keydown', function (e) {
				if ('Escape' === e.key) {
					close();
					$url.trigger('focus');
				}
			});

			$(document).on('click', function (e) {
				if (!$.contains($field[0], e.target)) {
					close();
				}
			});

			// Scrolling the pane would leave the dropdown behind.
			$field.closest('.pixswipr-metabox-tabs-content').on('scroll', close);
		});

		// Range Slider Value Update
		$('.pixswipr-range-slider').on('input', function () {
			$(this).siblings('.pixswipr-range-value').text($(this).val());
		});
	});

})(jQuery);
