<?php
/**
 * One post in the commit graph.
 */

$nosferatu_id       = get_the_ID();
$nosferatu_hash     = nosferatu_get_commit_hash( $nosferatu_id );
$nosferatu_category = nosferatu_get_primary_category();
$nosferatu_date     = get_the_date( 'Y-m-d' );
$nosferatu_author   = get_the_author();
$nosferatu_classes  = [ 'commit', nosferatu_get_month_color( (int) get_the_date( 'n' ) ) ];
$nosferatu_tags     = [];

if ( ! empty( $args['first'] ) ) {
	$nosferatu_classes[] = 'on';
}

foreach ( (array) get_the_tags() as $nosferatu_tag ) {
	if ( $nosferatu_tag instanceof WP_Term ) {
		$nosferatu_tags[] = [
			'name' => $nosferatu_tag->name,
			'url'  => get_tag_link( $nosferatu_tag ),
		];
	}
}
?>
<li
	class="<?php echo esc_attr( implode( ' ', $nosferatu_classes ) ); ?>"
	data-hash="<?php echo esc_attr( $nosferatu_hash ); ?>"
	data-by="<?php echo esc_attr( $nosferatu_author ); ?>"
	data-by-url="<?php echo esc_url( get_author_posts_url( get_the_author_meta( 'ID' ) ) ); ?>"
	data-on="<?php echo esc_attr( $nosferatu_date ); ?>"
	data-cat="<?php echo esc_attr( $nosferatu_category ? $nosferatu_category->name : '' ); ?>"
	data-cat-url="<?php echo esc_url( $nosferatu_category ? get_category_link( $nosferatu_category ) : '' ); ?>"
	data-tags="<?php echo esc_attr( wp_json_encode( $nosferatu_tags ) ); ?>"
	data-gist="<?php echo esc_attr( nosferatu_get_excerpt() ); ?>"
>
	<span class="g" aria-hidden="true"></span>
	<span class="hash" aria-hidden="true"><?php echo esc_html( $nosferatu_hash ); ?></span>
	<span class="who"><?php echo esc_html( $nosferatu_author ); ?></span>
	<span class="when"><?php echo esc_html( $nosferatu_date ); ?></span>
	<h3><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a><?php if ( ! empty( $args['new_month'] ) ) : ?><span class="deco">(<?php echo esc_html( get_the_date( 'Y/m' ) ); ?>)</span><?php endif; ?></h3>
</li>
