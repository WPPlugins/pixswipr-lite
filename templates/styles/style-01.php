<?php
/**
 * Canonical slider renderer.
 *
 * Serves every template style: the three styles are CSS design classes on
 * shared markup. The shortcode falls back to this file for any style that
 * has no dedicated template of its own.
 *
 * PixSwipr_Lite_Supported resolves the stored method, style and orientation.
 *
 * @package PixSwipr_Lite
 */

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
	die;
}

// Comparison method and images, resolved to what this plugin renders.
$pixswipr_lite_resolved = PixSwipr_Lite_Supported::method( $post_id );
$method                 = $pixswipr_lite_resolved['method'];
$before_id              = $pixswipr_lite_resolved['before_id'];
$after_id               = $pixswipr_lite_resolved['after_id'];

if ( 'none' === $method ) {
	return;
}

$orientation = get_post_meta( $post_id, '_pixswipr_orientation', true );
if ( ! $orientation ) {
	// An unset slider follows the site default, which is what the editor
	// already shows for it.
	$pixswipr_lite_orientation_default = get_option( 'pixswipr_settings', array() );
	$orientation                       = isset( $pixswipr_lite_orientation_default['default_orientation'] ) ? $pixswipr_lite_orientation_default['default_orientation'] : 'horizontal';
}
$orientation = PixSwipr_Lite_Supported::orientation( $orientation );

$before_url = $before_id ? wp_get_attachment_url( $before_id ) : '';
$after_url  = $after_id ? wp_get_attachment_url( $after_id ) : '';

if ( ! $before_url || ( '2-images' === $method && ! $after_url ) ) {
	return;
}

// Get image alt texts.
$before_alt = get_post_meta( $post_id, '_pixswipr_before_image_alt', true );
$after_alt  = get_post_meta( $post_id, '_pixswipr_after_image_alt', true );
$before_alt = $before_alt ? $before_alt : __( 'Before', 'pixswipr-lite' );
$after_alt  = $after_alt ? $after_alt : __( 'After', 'pixswipr-lite' );

// Get labels.
$label_before = get_post_meta( $post_id, '_pixswipr_label_before', true );
$label_after  = get_post_meta( $post_id, '_pixswipr_label_after', true );
$label_before = $label_before ? $label_before : __( 'Before', 'pixswipr-lite' );
$label_after  = $label_after ? $label_after : __( 'After', 'pixswipr-lite' );

// Label placement: over the image (default) or in a strip outside it.
$label_position = get_post_meta( $post_id, '_pixswipr_label_position', true );
$label_position = 'outside' === $label_position ? 'outside' : 'inside';

// Template style — resolved and whitelisted by the shortcode (fall back to
// the slider's own setting when this template is included directly).
if ( empty( $template_style ) ) {
	$template_style = PixSwipr_Lite_Supported::style( get_post_meta( $post_id, '_pixswipr_template_style', true ) );
}

// Map style to design class.
$design_class  = 'design-1';
$style_mapping = array(
	'style-01' => 'design-1',
	'style-02' => 'design-2',
	'style-03' => 'design-3',
);
if ( isset( $style_mapping[ $template_style ] ) ) {
	$design_class = $style_mapping[ $template_style ];
}

// Global settings.
$pixswipr_lite_global_settings = get_option( 'pixswipr_settings', array() );
$preloader_enabled             = isset( $pixswipr_lite_global_settings['preloader'] ) && 'on' === $pixswipr_lite_global_settings['preloader'];

// Get advanced settings.
$default_offset = get_post_meta( $post_id, '_pixswipr_default_offset', true );
$default_offset = '' === (string) $default_offset ? '0.5' : $default_offset;
$hover_move     = get_post_meta( $post_id, '_pixswipr_hover_move', true );
$click_move     = get_post_meta( $post_id, '_pixswipr_click_move', true );
$disable_handle = get_post_meta( $post_id, '_pixswipr_disable_handle', true );
$show_overlay   = get_post_meta( $post_id, '_pixswipr_show_overlay', true );
$skip_lazy      = get_post_meta( $post_id, '_pixswipr_skip_lazy', true );
$fullscreen     = get_post_meta( $post_id, '_pixswipr_fullscreen', true );

// Get slider info.
$slider_title    = get_post_meta( $post_id, '_pixswipr_title', true );
$description     = get_post_meta( $post_id, '_pixswipr_description', true );
$readmore_text   = get_post_meta( $post_id, '_pixswipr_readmore_text', true );
$readmore_link   = get_post_meta( $post_id, '_pixswipr_readmore_link', true );
$readmore_target = get_post_meta( $post_id, '_pixswipr_readmore_target', true );
$readmore_target = '_blank' === $readmore_target ? '_blank' : '_self';

// Get styling.
$slider_width     = get_post_meta( $post_id, '_pixswipr_slider_width', true );
$slider_height    = get_post_meta( $post_id, '_pixswipr_slider_height', true );
$slider_alignment = get_post_meta( $post_id, '_pixswipr_slider_alignment', true );
$handle_color     = get_post_meta( $post_id, '_pixswipr_handle_color', true );
$overlay_color    = get_post_meta( $post_id, '_pixswipr_overlay_color', true );
$before_label_bg  = get_post_meta( $post_id, '_pixswipr_before_label_bg', true );
$after_label_bg   = get_post_meta( $post_id, '_pixswipr_after_label_bg', true );

// Get image links. A link picked from site content stores the post ID too,
// so the URL is re-resolved at render time and survives slug changes.
$pixswipr_lite_resolve_link = function ( $side ) use ( $post_id ) {
	$linked_post = (int) get_post_meta( $post_id, '_pixswipr_' . $side . '_link_post', true );

	if ( $linked_post && 'publish' === get_post_status( $linked_post ) ) {
		$permalink = get_permalink( $linked_post );

		if ( $permalink ) {
			return $permalink;
		}
	}

	return (string) get_post_meta( $post_id, '_pixswipr_' . $side . '_image_link', true );
};

$before_link = $pixswipr_lite_resolve_link( 'before' );
$after_link  = $pixswipr_lite_resolve_link( 'after' );

/**
 * Short human label for a link badge: the linked post's title when it is one
 * of ours, otherwise the bare host.
 */
$pixswipr_lite_link_label = function ( $url ) {
	$linked = url_to_postid( $url );

	// Visitors get to see this, so only what is published is named.
	if ( $linked && 'publish' === get_post_status( $linked ) ) {
		$title = get_the_title( $linked );

		if ( $title ) {
			return wp_trim_words( $title, 6, '…' );
		}
	}

	$host = wp_parse_url( $url, PHP_URL_HOST );

	return $host ? preg_replace( '/^www\./', '', $host ) : __( 'Visit link', 'pixswipr-lite' );
};

$image_link_new_tab = get_post_meta( $post_id, '_pixswipr_image_link_new_tab', true );
$image_link_new_tab = $image_link_new_tab ? $image_link_new_tab : 'on';

// Per-link overrides of the slider-level new-tab setting ('' = inherit).
$before_link_target = get_post_meta( $post_id, '_pixswipr_before_link_target', true );
$after_link_target  = get_post_meta( $post_id, '_pixswipr_after_link_target', true );

// Get overlay opacity.
$overlay_opacity = get_post_meta( $post_id, '_pixswipr_overlay_opacity', true );

// Get slider info styling.
$heading_font_size  = get_post_meta( $post_id, '_pixswipr_heading_font_size', true );
$heading_alignment  = get_post_meta( $post_id, '_pixswipr_heading_alignment', true );
$heading_color      = get_post_meta( $post_id, '_pixswipr_heading_color', true );
$desc_font_size     = get_post_meta( $post_id, '_pixswipr_desc_font_size', true );
$desc_alignment     = get_post_meta( $post_id, '_pixswipr_desc_alignment', true );
$desc_color         = get_post_meta( $post_id, '_pixswipr_desc_color', true );
$btn_color          = get_post_meta( $post_id, '_pixswipr_btn_color', true );
$btn_hover_color    = get_post_meta( $post_id, '_pixswipr_btn_hover_color', true );
$btn_bg_color       = get_post_meta( $post_id, '_pixswipr_btn_bg_color', true );
$btn_hover_bg_color = get_post_meta( $post_id, '_pixswipr_btn_hover_bg_color', true );
$btn_font_size      = get_post_meta( $post_id, '_pixswipr_btn_font_size', true );
$btn_border_radius  = get_post_meta( $post_id, '_pixswipr_btn_border_radius', true );
$btn_padding_tb     = get_post_meta( $post_id, '_pixswipr_btn_padding_tb', true );
$btn_padding_lr     = get_post_meta( $post_id, '_pixswipr_btn_padding_lr', true );
$btn_width          = get_post_meta( $post_id, '_pixswipr_btn_width', true );
$btn_alignment      = get_post_meta( $post_id, '_pixswipr_btn_alignment', true );
$overlay_opacity    = '' === (string) $overlay_opacity ? 0.5 : floatval( $overlay_opacity );

/*
 * Every value below lands in the slider's inline CSS or a style attribute, where
 * esc_attr() stops nothing: `;` and `}` pass straight through, so one crafted
 * value restyles the whole page. Each CSS value is validated again at render:
 * lengths by shape, colors as hex, alignments from a fixed list.
 * Anything else is dropped and the style default applies.
 */
$pixswipr_lite_css_len   = static function ( $value ) {
	$value = trim( (string) $value );
	return preg_match( '/^(auto|\d+(\.\d+)?(px|%|em|rem|vh|vw)?)$/i', $value ) ? $value : '';
};
$pixswipr_lite_css_align = static function ( $value ) {
	return in_array( $value, array( 'left', 'center', 'right', 'justify' ), true ) ? $value : '';
};
$slider_width            = $pixswipr_lite_css_len( $slider_width );
$slider_height           = $pixswipr_lite_css_len( $slider_height );
$heading_font_size       = $pixswipr_lite_css_len( $heading_font_size );
$desc_font_size          = $pixswipr_lite_css_len( $desc_font_size );
$btn_font_size           = $pixswipr_lite_css_len( $btn_font_size );
$btn_border_radius       = $pixswipr_lite_css_len( $btn_border_radius );
$btn_padding_tb          = $pixswipr_lite_css_len( $btn_padding_tb );
$btn_padding_lr          = $pixswipr_lite_css_len( $btn_padding_lr );
$btn_width               = $pixswipr_lite_css_len( $btn_width );
$heading_alignment       = $pixswipr_lite_css_align( $heading_alignment );
$desc_alignment          = $pixswipr_lite_css_align( $desc_alignment );
$btn_alignment           = $pixswipr_lite_css_align( $btn_alignment );
$handle_color            = (string) sanitize_hex_color( $handle_color );
$overlay_color           = (string) sanitize_hex_color( $overlay_color );
$before_label_bg         = (string) sanitize_hex_color( $before_label_bg );
$after_label_bg          = (string) sanitize_hex_color( $after_label_bg );
$heading_color           = (string) sanitize_hex_color( $heading_color );
$desc_color              = (string) sanitize_hex_color( $desc_color );
$btn_color               = (string) sanitize_hex_color( $btn_color );
$btn_hover_color         = (string) sanitize_hex_color( $btn_hover_color );
$btn_bg_color            = (string) sanitize_hex_color( $btn_bg_color );
$btn_hover_bg_color      = (string) sanitize_hex_color( $btn_hover_bg_color );

// Build wrapper style for width and alignment.
$wrapper_style = '';
if ( $slider_width ) {
	$wrapper_style .= 'max-width: ' . esc_attr( $slider_width ) . '; width: 100%;';
}
if ( $slider_alignment && '' !== $slider_alignment ) {
	if ( 'center' === $slider_alignment ) {
		$wrapper_style .= 'margin-left: auto; margin-right: auto;';
	} elseif ( 'right' === $slider_alignment ) {
		$wrapper_style .= 'margin-left: auto; margin-right: 0;';
	} elseif ( 'left' === $slider_alignment ) {
		$wrapper_style .= 'margin-left: 0; margin-right: auto;';
	}
}

// Build inline CSS for color styling.
$inline_css      = '';
$slider_selector = '.slider-' . $post_id;

/*
 * Handle size and divider thickness. The styles cover taste; these cover
 * brand matching, which is what people actually ask for. Both are clamped:
 * the handle is centered with a negative margin of half its size, so an
 * unbounded value would drag it off the image.
 */
$handle_size   = (int) get_post_meta( $post_id, '_pixswipr_handle_size', true );
$divider_width = (int) get_post_meta( $post_id, '_pixswipr_divider_width', true );

if ( $handle_size > 0 ) {
	$handle_size = max( 16, min( 120, $handle_size ) );

	if ( 'design-1' === $design_class ) {
		// The visible handle is a 43px diamond inside an empty box.
		$inline_css .= $slider_selector . ' .handle-trnasf { scale: ' . round( $handle_size / 43, 3 ) . '; }';
	} else {
		// The handle is content-box with a 3px border, so its true radius is
		// half the size plus the border. Centring and the divider gaps both key
		// off that number.
		$handle_offset = round( $handle_size / 2 ) + 3;

		$inline_css .= $slider_selector . ' .twentytwenty-handle { width: ' . $handle_size . 'px !important; height: ' . $handle_size . 'px !important; margin-left: -' . $handle_offset . 'px !important; margin-top: -' . $handle_offset . 'px !important; }';
		$inline_css .= $slider_selector . '[data-orientation="horizontal"] .twentytwenty-handle::before { margin-bottom: ' . $handle_offset . 'px !important; }';
		$inline_css .= $slider_selector . '[data-orientation="horizontal"] .twentytwenty-handle::after { margin-top: ' . $handle_offset . 'px !important; }';
		$inline_css .= $slider_selector . '[data-orientation="vertical"] .twentytwenty-handle::before { margin-left: ' . $handle_offset . 'px !important; }';
		$inline_css .= $slider_selector . '[data-orientation="vertical"] .twentytwenty-handle::after { margin-right: ' . $handle_offset . 'px !important; }';
	}
}

if ( $divider_width > 0 ) {
	$divider_width = max( 1, min( 20, $divider_width ) );
	// ::before and ::after are the two halves of the divider line: one runs
	// up from the handle, the other down (or left/right when vertical).
	$inline_css .= $slider_selector . '[data-orientation="horizontal"] .twentytwenty-handle::before, ' . $slider_selector . '[data-orientation="horizontal"] .twentytwenty-handle::after { width: ' . $divider_width . 'px !important; margin-left: -' . round( $divider_width / 2 ) . 'px !important; }';
	$inline_css .= $slider_selector . '[data-orientation="vertical"] .twentytwenty-handle::before, ' . $slider_selector . '[data-orientation="vertical"] .twentytwenty-handle::after { height: ' . $divider_width . 'px !important; margin-top: -' . round( $divider_width / 2 ) . 'px !important; }';
}

if ( $handle_color ) {
	$inline_css .= $slider_selector . ' .twentytwenty-handle { border-color: ' . esc_attr( $handle_color ) . ' !important; }';
	$inline_css .= $slider_selector . ' .twentytwenty-handle::before, ' . $slider_selector . ' .twentytwenty-handle::after { background: ' . esc_attr( $handle_color ) . ' !important; }';
	$inline_css .= $slider_selector . ' .twentytwenty-left-arrow { border-right-color: ' . esc_attr( $handle_color ) . ' !important; }';
	$inline_css .= $slider_selector . ' .twentytwenty-right-arrow { border-left-color: ' . esc_attr( $handle_color ) . ' !important; }';
	$inline_css .= $slider_selector . ' .twentytwenty-up-arrow { border-bottom-color: ' . esc_attr( $handle_color ) . ' !important; }';
	$inline_css .= $slider_selector . ' .twentytwenty-down-arrow { border-top-color: ' . esc_attr( $handle_color ) . ' !important; }';
	// Handle-trnasf (design-1 rotated square with arrow icons).
	$inline_css .= $slider_selector . ' .handle-trnasf { border-color: ' . esc_attr( $handle_color ) . ' !important; }';
	$inline_css .= '.twentytwenty-horizontal ' . $slider_selector . ' .handle-trnasf::before { border-right-color: ' . esc_attr( $handle_color ) . ' !important; }';
	$inline_css .= '.twentytwenty-horizontal ' . $slider_selector . ' .handle-trnasf::after { border-left-color: ' . esc_attr( $handle_color ) . ' !important; }';
	$inline_css .= '.twentytwenty-vertical ' . $slider_selector . ' .handle-trnasf::before { border-bottom-color: ' . esc_attr( $handle_color ) . ' !important; }';
	$inline_css .= '.twentytwenty-vertical ' . $slider_selector . ' .handle-trnasf::after { border-top-color: ' . esc_attr( $handle_color ) . ' !important; }';
}

if ( $overlay_color ) {
	// Convert hex to rgba with opacity.
	$hex = ltrim( $overlay_color, '#' );
	if ( 3 === strlen( $hex ) ) {
		$hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
	}
	$r           = hexdec( substr( $hex, 0, 2 ) );
	$g           = hexdec( substr( $hex, 2, 2 ) );
	$b           = hexdec( substr( $hex, 4, 2 ) );
	$rgba        = 'rgba(' . $r . ', ' . $g . ', ' . $b . ', ' . $overlay_opacity . ')';
	$inline_css .= $slider_selector . ' .twentytwenty-overlay:hover { background: ' . $rgba . ' !important; }';
}

if ( $before_label_bg ) {
	$inline_css .= $slider_selector . ' .twentytwenty-before-label::before { background: ' . esc_attr( $before_label_bg ) . ' !important; }';
}

if ( $after_label_bg ) {
	$inline_css .= $slider_selector . ' .twentytwenty-after-label::before { background: ' . esc_attr( $after_label_bg ) . ' !important; }';
}

$before_label_color = (string) sanitize_hex_color( get_post_meta( $post_id, '_pixswipr_before_label_color', true ) );
$after_label_color  = (string) sanitize_hex_color( get_post_meta( $post_id, '_pixswipr_after_label_color', true ) );

if ( $before_label_color ) {
	$inline_css .= $slider_selector . ' .twentytwenty-before-label::before { color: ' . esc_attr( $before_label_color ) . ' !important; }';
}

if ( $after_label_color ) {
	$inline_css .= $slider_selector . ' .twentytwenty-after-label::before { color: ' . esc_attr( $after_label_color ) . ' !important; }';
}

// The same colors for the labels below the image.
$pixswipr_lite_strip = '.pixswipr-slider-outer' . $slider_selector . ' .pixswipr-label-strip__';
foreach ( array(
	'before' => array( $before_label_bg, $before_label_color ),
	'after'  => array( $after_label_bg, $after_label_color ),
) as $pixswipr_lite_side => $pixswipr_lite_colors ) {
	if ( $pixswipr_lite_colors[0] ) {
		$inline_css .= $pixswipr_lite_strip . $pixswipr_lite_side . ' { background: ' . esc_attr( $pixswipr_lite_colors[0] ) . '; padding: 2px 8px; }';
	}
	if ( $pixswipr_lite_colors[1] ) {
		$inline_css .= $pixswipr_lite_strip . $pixswipr_lite_side . ' { color: ' . esc_attr( $pixswipr_lite_colors[1] ) . '; }';
	}
}

// Fixed slider height: constrain the container and letterbox the images so
// both stay aligned.
if ( $slider_height ) {
	$inline_css .= $slider_selector . '.pixswipr-twentytwenty-container { height: ' . esc_attr( $slider_height ) . ' !important; }';
	$inline_css .= $slider_selector . '.pixswipr-twentytwenty-container img { height: ' . esc_attr( $slider_height ) . ' !important; width: 100% !important; object-fit: cover; }';
}

// Slider Info Styling - Title.
if ( $heading_font_size ) {
	$inline_css .= $slider_selector . ' .pixswipr-slider-title { font-size: ' . esc_attr( $heading_font_size ) . ' !important; }';
}
if ( $heading_alignment ) {
	$inline_css .= $slider_selector . ' .pixswipr-slider-title { text-align: ' . esc_attr( $heading_alignment ) . ' !important; }';
}
if ( $heading_color ) {
	$inline_css .= $slider_selector . ' .pixswipr-slider-title { color: ' . esc_attr( $heading_color ) . ' !important; }';
}

// Slider Info Styling - Description.
if ( $desc_font_size ) {
	$inline_css .= $slider_selector . ' .pixswipr-slider-description { font-size: ' . esc_attr( $desc_font_size ) . ' !important; }';
}
if ( $desc_alignment ) {
	$inline_css .= $slider_selector . ' .pixswipr-slider-description { text-align: ' . esc_attr( $desc_alignment ) . ' !important; }';
}
if ( $desc_color ) {
	$inline_css .= $slider_selector . ' .pixswipr-slider-description { color: ' . esc_attr( $desc_color ) . ' !important; }';
}

// Slider Info Styling - Button.
$btn_styles = '';
if ( $btn_color ) {
	$btn_styles .= 'color: ' . esc_attr( $btn_color ) . ' !important; ';
}
if ( $btn_bg_color ) {
	$btn_styles .= 'background-color: ' . esc_attr( $btn_bg_color ) . ' !important; ';
}
if ( $btn_font_size ) {
	$btn_styles .= 'font-size: ' . esc_attr( $btn_font_size ) . ' !important; ';
}
if ( $btn_border_radius ) {
	$btn_styles .= 'border-radius: ' . esc_attr( $btn_border_radius ) . ' !important; ';
}
if ( $btn_padding_tb && $btn_padding_lr ) {
	$btn_styles .= 'padding: ' . esc_attr( $btn_padding_tb ) . ' ' . esc_attr( $btn_padding_lr ) . ' !important; ';
} elseif ( $btn_padding_tb ) {
	$btn_styles .= 'padding-top: ' . esc_attr( $btn_padding_tb ) . ' !important; padding-bottom: ' . esc_attr( $btn_padding_tb ) . ' !important; ';
} elseif ( $btn_padding_lr ) {
	$btn_styles .= 'padding-left: ' . esc_attr( $btn_padding_lr ) . ' !important; padding-right: ' . esc_attr( $btn_padding_lr ) . ' !important; ';
}
if ( $btn_width ) {
	$btn_styles .= 'width: ' . esc_attr( $btn_width ) . ' !important; ';
}
if ( $btn_styles ) {
	$inline_css .= $slider_selector . ' .pixswipr-slider-readmore { ' . $btn_styles . '}';
}

// Button hover.
$btn_hover_styles = '';
if ( $btn_hover_color ) {
	$btn_hover_styles .= 'color: ' . esc_attr( $btn_hover_color ) . ' !important; ';
}
if ( $btn_hover_bg_color ) {
	$btn_hover_styles .= 'background-color: ' . esc_attr( $btn_hover_bg_color ) . ' !important; ';
}
if ( $btn_hover_styles ) {
	$inline_css .= $slider_selector . ' .pixswipr-slider-readmore:hover { ' . $btn_hover_styles . '}';
}

// Button alignment.
if ( $btn_alignment ) {
	$btn_wrapper_style = 'text-align: ' . esc_attr( $btn_alignment ) . ' !important; ';
	$inline_css       .= $slider_selector . ' .pixswipr-slider-btn-wrap { ' . $btn_wrapper_style . '}';
}

// Build CSS classes for container.
$container_classes = array(
	'pixswipr-twentytwenty-container',
	'slider-' . $post_id,
	$design_class,
);

if ( 'outside' === $label_position ) {
	$container_classes[] = 'pixswipr-labels-outside';
}

/*
 * Labels over the image need room beside the handle, so a slider that is too
 * narrow moves them into the strip below it (frontend.css, "Labels outside the
 * image"). Only the server knows how long the texts are: long ones, and any
 * text beside the big round handle of style 3, move earlier. Half the byte
 * count makes a CJK character count for one and a half.
 */
$wrapper_class = 'pixswipr-twentytwenty-wrapper twentytwenty-wrapper twentytwenty-' . $orientation;

if ( 'on' === $show_overlay && 'inside' === $label_position ) {
	$label_length = max( mb_strlen( $label_before ), mb_strlen( $label_after ), strlen( $label_before ) / 2, strlen( $label_after ) / 2 );

	$wrapper_class .= ' pixswipr-labels-auto';
	$wrapper_class .= 'design-3' === $design_class || $label_length > 8 ? ' pixswipr-labels-long' : '';
	$wrapper_class .= 'vertical' === $orientation ? ' pixswipr-labels-vertical' : '';
}

/*
 * Mismatched image shapes.
 *
 * A comparison is only meaningful if both pictures occupy the same area, so
 * the default crops the second image to the first rather than letterboxing
 * it. The before image is the reference and keeps driving the container's
 * size, which is what avoids a circular measurement.
 */
$aspect_mode = get_post_meta( $post_id, '_pixswipr_aspect_mode', true );
$aspect_mode = in_array( $aspect_mode, array( 'crop', 'fit', 'none' ), true ) ? $aspect_mode : 'crop';

if ( 'crop' === $aspect_mode ) {
	$container_classes[] = 'pixswipr-aspect-crop';
} elseif ( 'fit' === $aspect_mode ) {
	$container_classes[] = 'pixswipr-aspect-fit';
}

if ( $before_link || $after_link ) {
	$container_classes[] = 'pixswipr-image-link-enabled';
}

// How wide the image is shown, for the browser's choice among its sizes.
$sizes_attr = '100vw';
if ( $slider_width && preg_match( '/^\d+(\.\d+)?px$/', $slider_width ) ) {
	$sizes_attr = '(max-width: ' . $slider_width . ') 100vw, ' . $slider_width;
}

// One image: intrinsic dimensions against layout shift, its other sizes, and
// native lazy loading unless the slider opts out.
$pixswipr_lite_image = static function ( $attachment_id, $url, $alt, $image_class ) use ( $sizes_attr, $skip_lazy ) {
	$size    = wp_get_attachment_metadata( $attachment_id );
	$srcset  = wp_get_attachment_image_srcset( $attachment_id, 'full' );
	$no_lazy = 'on' === $skip_lazy;
	?>
	<img class="<?php echo esc_attr( $image_class . ( $no_lazy ? ' skip-lazy' : '' ) ); ?>"
		<?php if ( $no_lazy ) : ?>
			data-skip-lazy="1"
		<?php else : ?>
			loading="lazy"
		<?php endif; ?>
		<?php if ( ! empty( $size['width'] ) && ! empty( $size['height'] ) ) : ?>
			width="<?php echo absint( $size['width'] ); ?>" height="<?php echo absint( $size['height'] ); ?>"
		<?php endif; ?>
		<?php if ( $srcset ) : ?>
			srcset="<?php echo esc_attr( $srcset ); ?>" sizes="<?php echo esc_attr( $sizes_attr ); ?>"
		<?php endif; ?>
		decoding="async" src="<?php echo esc_url( $url ); ?>" alt="<?php echo esc_attr( $alt ); ?>">
	<?php
};

/*
 * Per-slider CSS goes through the style API and is printed here, next to the
 * slider, so it also reaches block editor and Elementor previews (they render
 * over REST/AJAX and never print the footer). A fresh handle per render: a
 * handle printed once prints nothing the second time.
 */
if ( $inline_css ) {
	$css_handle = wp_unique_id( 'pixswipr-lite-slider-' );
	wp_register_style( $css_handle, false, array(), PIXSWIPR_LITE_VERSION );
	wp_add_inline_style( $css_handle, $inline_css );
	wp_print_styles( $css_handle );
}
?>

<div class="pixswipr-slider-outer slider-<?php echo esc_attr( $post_id ); ?>">
	<?php if ( $slider_title || $description ) : ?>
		<div class="pixswipr-slider-info pixswipr-slider-info-top">
			<?php if ( $slider_title ) : ?>
				<h3 class="pixswipr-slider-title"><?php echo esc_html( $slider_title ); ?></h3>
			<?php endif; ?>
			<?php if ( $description ) : ?>
				<div class="pixswipr-slider-description"><?php echo wp_kses_post( $description ); ?></div>
			<?php endif; ?>
		</div>
	<?php endif; ?>

	<?php if ( 'plain-image' === $method ) : ?>
		<div class="pixswipr-plain-image-wrapper"
			<?php if ( $wrapper_style ) : ?>
				style="<?php echo esc_attr( $wrapper_style ); ?>"
			<?php endif; ?>>
			<?php $pixswipr_lite_image( $before_id, $before_url, $before_alt, 'pixswipr-plain-image' ); ?>
		</div>
	<?php else : ?>
		<?php // The wrapper twentytwenty would otherwise add by wrapping — pre-built so init never detaches the container (detaching aborts a pending lazy image load, and Chromium does not restart it). ?>
	<div class="<?php echo esc_attr( $wrapper_class ); ?>" <?php if ( $wrapper_style ) : ?>
			style="<?php echo esc_attr( $wrapper_style ); ?>" <?php endif; ?>>
		<div class="<?php echo esc_attr( implode( ' ', $container_classes ) ); ?>"
			data-orientation="<?php echo esc_attr( $orientation ); ?>"
			data-default-offset="<?php echo esc_attr( $default_offset ); ?>"
			data-before-label="<?php echo esc_attr( $label_before ); ?>"
			data-after-label="<?php echo esc_attr( $label_after ); ?>"
			<?php // Outside labels are real elements below the slider, so the JS overlay pair is switched off to avoid showing both. ?>
			data-overlay="<?php echo esc_attr( 'on' === $show_overlay && 'outside' !== $label_position ? '1' : '' ); ?>"
			data-move-slider-on-hover="<?php echo esc_attr( 'on' === $hover_move ? '1' : '' ); ?>"
			data-click-to-move="<?php echo esc_attr( 'on' === $click_move ? '1' : '' ); ?>"
			data-disable-handle="<?php echo esc_attr( 'on' === $disable_handle ? '1' : '' ); ?>"
			data-open-link="<?php echo esc_attr( 'off' === $image_link_new_tab ? '' : '1' ); ?>">
			<?php if ( $preloader_enabled ) : ?>
				<div class="pixswipr-preloader"><div class="pixswipr-preloader-img"></div></div>
			<?php endif; ?>
			<?php
			// The anchors stay hidden — the click handler reads them — but each
			// linked side gets a visible badge so visitors can tell it is
			// clickable and where it goes.
			?>
			<?php if ( $before_link ) : ?>
				<a href="<?php echo esc_url( $before_link ); ?>" class="image-link" data-side="before"
					<?php if ( 'new' === $before_link_target || 'same' === $before_link_target ) : ?>
						data-new-tab="<?php echo esc_attr( 'new' === $before_link_target ? '1' : '0' ); ?>"
					<?php endif; ?>
					target="_blank" rel="noopener noreferrer" style="display:none;"></a>
				<span class="pixswipr-link-badge pixswipr-link-badge--before">
					<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M7 17 17 7M9 7h8v8"/></svg>
					<span class="pixswipr-link-badge__text"><?php echo esc_html( $pixswipr_lite_link_label( $before_link ) ); ?></span>
				</span>
			<?php endif; ?>
			<?php if ( $after_link ) : ?>
				<a href="<?php echo esc_url( $after_link ); ?>" class="image-link" data-side="after"
					<?php if ( 'new' === $after_link_target || 'same' === $after_link_target ) : ?>
						data-new-tab="<?php echo esc_attr( 'new' === $after_link_target ? '1' : '0' ); ?>"
					<?php endif; ?>
					target="_blank" rel="noopener noreferrer" style="display:none;"></a>
				<?php // The fullscreen button also sits bottom-right; step aside for it. ?>
				<span class="pixswipr-link-badge pixswipr-link-badge--after<?php echo esc_attr( 'on' === $fullscreen ? ' pixswipr-link-badge--offset' : '' ); ?>">
					<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M7 17 17 7M9 7h8v8"/></svg>
					<span class="pixswipr-link-badge__text"><?php echo esc_html( $pixswipr_lite_link_label( $after_link ) ); ?></span>
				</span>
			<?php endif; ?>

			<?php // Pre-built clip layers: wrapping in JS would detach the images and abort their lazy loads. ?>
			<div class="pixswipr-clip-layer pixswipr-clip-layer--before">
				<?php $pixswipr_lite_image( $before_id, $before_url, $before_alt, 'pixswipr-before-image' ); ?>
			</div>

			<div class="pixswipr-clip-layer pixswipr-clip-layer--after">
				<?php $pixswipr_lite_image( $after_id, $after_url, $after_alt, 'pixswipr-after-image' ); ?>
			</div>

			<?php if ( 'on' === $fullscreen ) : ?>
				<div class="popup-button" data-id="<?php echo absint( $post_id ); ?>" title="<?php esc_attr_e( 'View Full Screen', 'pixswipr-lite' ); ?>">
					<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24"><path fill="none" d="M0 0h24v24H0V0z"></path><path d="M5 16h3v3h2v-5H5v2zm3-8H5v2h5V5H8v3zm6 11h2v-3h3v-2h-5v5zm2-11V5h-2v5h5V8h-3z"></path></svg>
				</div>
			<?php endif; ?>
		</div>
		<?php if ( 'on' === $show_overlay ) : ?>
			<?php // The container clips its overflow, so labels below the image cannot be the overlay's pseudo-elements — they are their own strip. With labels over the image it stays hidden until the slider is too narrow for them. ?>
			<div class="pixswipr-label-strip">
				<span class="pixswipr-label-strip__before"><?php echo esc_html( $label_before ); ?></span>
				<span class="pixswipr-label-strip__after"><?php echo esc_html( $label_after ); ?></span>
			</div>
		<?php endif; ?>
	</div>
	<?php endif; ?>

	<?php if ( $readmore_text && $readmore_link ) : ?>
		<div class="pixswipr-slider-info pixswipr-slider-info-bottom">
			<div class="pixswipr-slider-btn-wrap">
				<a href="<?php echo esc_url( $readmore_link ); ?>" target="<?php echo esc_attr( $readmore_target ); ?>"
					class="pixswipr-slider-readmore">
					<?php echo esc_html( $readmore_text ); ?>
				</a>
			</div>
		</div>
	<?php endif; ?>
</div>
