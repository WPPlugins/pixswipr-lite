<?php
/**
 * Basic Gallery Template
 *
 * @package PixSwipr_Lite
 */

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
	die;
}

$category  = isset( $atts['category'] ) ? $atts['category'] : 'all';
$columns   = isset( $atts['columns'] ) ? absint( $atts['columns'] ) : 3;
$max_items = isset( $atts['max_items'] ) && ! empty( $atts['max_items'] ) ? absint( $atts['max_items'] ) : -1;
$show_info = isset( $atts['show_info'] ) && 'true' === $atts['show_info'];

// Query args.
$args = array(
	'post_type'      => 'pixswipr_slider',
	'posts_per_page' => $max_items,
	'post_status'    => 'publish',
	'has_password'   => false, // It would be an empty cell.
);

if ( 'all' !== $category ) {
	$args['tax_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- Category filter over a gallery-sized result set.
		array(
			'taxonomy' => 'pixswipr_category',
			'field'    => 'slug',
			'terms'    => $category,
		),
	);
}

$query = new WP_Query( $args );

if ( ! $query->have_posts() ) {
	echo '<p>' . esc_html__( 'No sliders found.', 'pixswipr-lite' ) . '</p>';
	return;
}
?>

<div class="pixswipr-gallery columns-<?php echo esc_attr( $columns ); ?><?php echo $show_info ? '' : ' pixswipr-gallery--hide-info'; ?>">
	<?php while ( $query->have_posts() ) : ?>
		<?php $query->the_post(); ?>

		<div class="pixswipr-gallery-item">
			<?php echo do_shortcode( '[pixswipr id="' . absint( get_the_ID() ) . '"]' ); ?>
		</div>
	<?php endwhile; ?>
	<?php wp_reset_postdata(); ?>
</div>
