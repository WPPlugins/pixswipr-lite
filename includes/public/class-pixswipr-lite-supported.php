<?php
/**
 * Resolves stored slider values to what this plugin can render.
 *
 * PixSwipr Lite and the PixSwipr plugin use the same post type, so a slider made
 * with PixSwipr can hold values that mean nothing here. Each one is resolved to
 * the nearest value this plugin renders. The stored value stays as it is, so the
 * slider is unchanged when PixSwipr is active again.
 *
 * @package    PixSwipr_Lite
 * @subpackage PixSwipr_Lite/includes/public
 */

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
	die;
}

/**
 * Render-time resolution of stored values to supported ones.
 */
class PixSwipr_Lite_Supported {

	/**
	 * Resolve a slider's stored method to a renderable one.
	 *
	 * A slider with a before and an after image compares the two. A timeline
	 * compares its first and last stage. A slider with one image shows it. A
	 * slider without images shows nothing.
	 *
	 * @param int $post_id Slider ID.
	 * @return array {
	 *     @type string $method    One of '2-images', 'plain-image', 'none'.
	 *     @type int    $before_id Resolved before attachment, 0 when unset.
	 *     @type int    $after_id  Resolved after attachment, 0 when unset.
	 * }
	 */
	public static function method( $post_id ) {
		$stored    = (string) get_post_meta( $post_id, '_pixswipr_method', true );
		$before_id = (int) get_post_meta( $post_id, '_pixswipr_before_image_id', true );
		$after_id  = (int) get_post_meta( $post_id, '_pixswipr_after_image_id', true );

		if ( '1-image' === $stored && ! $after_id ) {
			return array(
				'method'    => 'plain-image',
				'before_id' => $before_id,
				'after_id'  => $before_id,
			);
		}

		if ( 'timeline' === $stored && ! ( $before_id && $after_id ) ) {
			$first = 0;
			$last  = 0;

			for ( $i = 1; $i <= 10; $i++ ) {
				$stage = (int) get_post_meta( $post_id, '_pixswipr_state_' . $i . '_image_id', true );

				if ( ! $stage ) {
					continue;
				}

				if ( ! $first ) {
					$first = $stage;
				}

				$last = $stage;
			}

			if ( $first && $last && $first !== $last ) {
				return array(
					'method'    => '2-images',
					'before_id' => $first,
					'after_id'  => $last,
				);
			}

			return array(
				'method'    => 'none',
				'before_id' => 0,
				'after_id'  => 0,
			);
		}

		return array(
			'method'    => '2-images',
			'before_id' => $before_id,
			'after_id'  => $after_id,
		);
	}

	/**
	 * Resolve a template style to one of the three styles.
	 *
	 * @param string $stored Stored style value.
	 * @return string style-01, style-02 or style-03.
	 */
	public static function style( $stored ) {
		return preg_match( '/^style-0[1-3]$/', (string) $stored ) ? $stored : 'style-01';
	}

	/**
	 * Resolve an orientation.
	 *
	 * @param string $stored Stored orientation value.
	 * @return string horizontal or vertical.
	 */
	public static function orientation( $stored ) {
		return 'vertical' === $stored ? 'vertical' : 'horizontal';
	}

	/**
	 * What to save for a field whose stored value may not be among its choices.
	 *
	 * The form shows the resolved value for it. When the user leaves that as it
	 * is, the stored value is kept.
	 *
	 * @param string $stored   Stored value.
	 * @param string $chosen   Value from the form.
	 * @param string $resolved What the stored value resolves to.
	 * @return string
	 */
	public static function keep( $stored, $chosen, $resolved ) {
		return '' !== $stored && $chosen === $resolved ? $stored : $chosen;
	}
}
