<?php
/**
 * One search result
 */

$nosferatu_title    = wp_strip_all_tags( get_the_title() );
$nosferatu_excerpt  = wp_strip_all_tags( nosferatu_get_excerpt() );
$nosferatu_category = nosferatu_get_primary_category();
$nosferatu_tags     = [];

foreach ( (array) get_the_tags() as $nosferatu_tag ) {
	if ( $nosferatu_tag instanceof WP_Term ) {
		$nosferatu_tags[] = $nosferatu_tag->name;
	}
}

$nosferatu_fields = [
	[ __( 'title', 'nosferatu' ), $nosferatu_title ],
	[ __( 'excerpt', 'nosferatu' ), $nosferatu_excerpt ],
	[ __( 'tags', 'nosferatu' ), implode( ' ', $nosferatu_tags ) ],
	[ __( 'in', 'nosferatu' ), $nosferatu_category ? $nosferatu_category->name : '' ],
];

$nosferatu_shown = array_filter(
	$nosferatu_fields,
	static function ( $field ) {
		return '' !== $field[1] && nosferatu_text_has_match( $field[1] );
	}
);

if ( ! $nosferatu_shown ) {
	$nosferatu_shown = [ $nosferatu_fields[0] ];
}
?>
<article <?php post_class( empty( $args['first'] ) ? 'file-group' : [ 'file-group', 'on' ] ); ?>>
	<div class="fg-head">
		<h2><a href="<?php the_permalink(); ?>"><?php echo esc_html( 'posts/' . get_post_field( 'post_name' ) . '.md' ); ?></a></h2>
		<span><?php echo esc_html( get_the_date( 'Y-m-d' ) ); ?>, <?php echo esc_html( get_the_author() ); ?></span>
	</div>
	<?php foreach ( $nosferatu_shown as $nosferatu_field ) : ?>
		<div class="hit">
			<b><?php echo esc_html( $nosferatu_field[0] ); ?></b>
			<span><?php nosferatu_highlighted( $nosferatu_field[1] ); ?></span>
		</div>
	<?php endforeach; ?>
</article>
