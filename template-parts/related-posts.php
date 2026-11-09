<?php
/**
 * Related posts
 */

$nosferatu_related = $args['posts'] ?? [];

if ( ! $nosferatu_related ) {
	return;
}
?>
<div class="l"><span class="c"><span class="p"><?php esc_html_e( 'related', 'nosferatu' ); ?></span>: [</span></div>
<?php foreach ( $nosferatu_related as $nosferatu_post ) : ?>
	<div class="l"><span class="c">&nbsp;&nbsp;<a class="s" href="<?php echo esc_url( get_permalink( $nosferatu_post ) ); ?>">"<?php echo esc_html( get_the_title( $nosferatu_post ) ); ?>"</a>,</span></div>
<?php endforeach; ?>
<div class="l"><span class="c">]</span></div>
