(function (blocks, element, blockEditor, components, ServerSideRender, data, i18n) {
	'use strict';

	var el = element.createElement;
	var __ = i18n.__;

	function sliderOptions(sliders) {
		var options = [{ value: 0, label: __('Select a slider', 'pixswipr-lite') }];
		(sliders || []).forEach(function (slider) {
			var title = slider.title && slider.title.rendered ? slider.title.rendered : '#' + slider.id;
			options.push({ value: slider.id, label: title });
		});
		return options;
	}

	blocks.registerBlockType('pixswipr/slider', {
		title: __('PixSwipr Slider', 'pixswipr-lite'),
		description: __('Embed a before-after comparison slider.', 'pixswipr-lite'),
		icon: 'image-flip-horizontal',
		category: 'media',
		keywords: [__('before after', 'pixswipr-lite'), __('comparison', 'pixswipr-lite'), __('slider', 'pixswipr-lite')],
		attributes: {
			sliderId: { type: 'number', default: 0 }
		},

		edit: function (props) {
			var blockProps = blockEditor.useBlockProps();

			var sliders = data.useSelect(function (select) {
				return select('core').getEntityRecords('postType', 'pixswipr_slider', {
					context: 'view',
					per_page: -1,
					status: 'publish'
				});
			}, []);

			var onChangeSlider = function (value) {
				props.setAttributes({ sliderId: parseInt(value, 10) || 0 });
			};

			var controls = el(
				blockEditor.InspectorControls,
				{},
				el(
					components.PanelBody,
					{ title: __('Slider', 'pixswipr-lite') },
					el(components.SelectControl, {
						label: __('Slider', 'pixswipr-lite'),
						value: props.attributes.sliderId,
						options: sliderOptions(sliders),
						onChange: onChangeSlider
					})
				)
			);

			var preview;
			if (!props.attributes.sliderId) {
				preview = el(
					components.Placeholder,
					{
						icon: 'image-flip-horizontal',
						label: __('PixSwipr Slider', 'pixswipr-lite'),
						instructions: sliders === null
							? __('Loading sliders…', 'pixswipr-lite')
							: __('Choose which slider to display.', 'pixswipr-lite')
					},
					el(components.SelectControl, {
						value: props.attributes.sliderId,
						options: sliderOptions(sliders),
						onChange: onChangeSlider
					})
				);
			} else {
				preview = el(ServerSideRender, {
					block: 'pixswipr/slider',
					attributes: props.attributes
				});
			}

			return el(element.Fragment, {}, controls, el('div', blockProps, preview));
		},

		// Dynamic block — markup comes from PHP.
		save: function () {
			return null;
		}
	});

	/**
	 * Category options for the gallery block.
	 *
	 * @param {Array|null} terms Term records, or null while loading.
	 * @return {Array} SelectControl options.
	 */
	function categoryOptions(terms) {
		var options = [{ value: 'all', label: __('All categories', 'pixswipr-lite') }];
		(terms || []).forEach(function (term) {
			options.push({ value: term.slug, label: term.name });
		});
		return options;
	}

	blocks.registerBlockType('pixswipr/gallery', {
		title: __('PixSwipr Gallery', 'pixswipr-lite'),
		description: __('Show a grid of comparison sliders.', 'pixswipr-lite'),
		icon: 'format-gallery',
		category: 'media',
		keywords: [__('before after', 'pixswipr-lite'), __('gallery', 'pixswipr-lite'), __('grid', 'pixswipr-lite')],
		attributes: {
			category: { type: 'string', default: 'all' },
			columns: { type: 'string', default: '' },
			maxItems: { type: 'number', default: 0 },
			showInfo: { type: 'boolean', default: false }
		},

		edit: function (props) {
			var terms = data.useSelect(function (select) {
				return select('core').getEntityRecords('taxonomy', 'pixswipr_category', { context: 'view', per_page: -1 });
			}, []);

			var controls = el(
				blockEditor.InspectorControls,
				{},
				el(
					components.PanelBody,
					{ title: __('Gallery', 'pixswipr-lite') },
					el(components.SelectControl, {
						label: __('Category', 'pixswipr-lite'),
						value: props.attributes.category,
						options: categoryOptions(terms),
						onChange: function (value) {
							props.setAttributes({ category: value });
						}
					}),
					el(components.SelectControl, {
						label: __('Columns', 'pixswipr-lite'),
						help: __('Leave on "Site default" to follow Settings → General.', 'pixswipr-lite'),
						value: props.attributes.columns,
						options: [
							{ value: '', label: __('Site default', 'pixswipr-lite') },
							{ value: '2', label: '2' },
							{ value: '3', label: '3' },
							{ value: '4', label: '4' }
						],
						onChange: function (value) {
							props.setAttributes({ columns: value });
						}
					}),
					el(components.RangeControl, {
						label: __('Maximum sliders', 'pixswipr-lite'),
						help: __('0 shows every slider in the category.', 'pixswipr-lite'),
						value: props.attributes.maxItems,
						min: 0,
						max: 48,
						onChange: function (value) {
							props.setAttributes({ maxItems: value || 0 });
						}
					}),
					el(components.ToggleControl, {
						label: __('Show titles and descriptions', 'pixswipr-lite'),
						checked: props.attributes.showInfo,
						onChange: function (value) {
							props.setAttributes({ showInfo: value });
						}
					})
				)
			);

			return el(
				element.Fragment,
				{},
				controls,
				el(
					'div',
					blockEditor.useBlockProps(),
					el(ServerSideRender, {
						block: 'pixswipr/gallery',
						attributes: props.attributes
					})
				)
			);
		},

		save: function () {
			return null;
		}
	});
})(
	window.wp.blocks,
	window.wp.element,
	window.wp.blockEditor,
	window.wp.components,
	window.wp.serverSideRender,
	window.wp.data,
	window.wp.i18n
);
