<?php
/**
 * Search form
 */

$nosferatu_variant = $args['nosferatu_variant'] ?? 'terminal';
$nosferatu_primary = ! empty( $args['nosferatu_primary'] );
$nosferatu_id      = 'search-' . wp_unique_id();
$nosferatu_classes = [
	'top'      => 'top-search flex w-full gap-2 sm:ml-auto sm:w-auto',
	'finder'   => '',
	'terminal' => 't-search',
];
$nosferatu_input   = [
	'top'      => 'flex-1 sm:w-60 sm:flex-none',
	'finder'   => '',
	'terminal' => '',
];
?>
<form class="<?php echo esc_attr( $nosferatu_classes[ $nosferatu_variant ] ); ?>" action="<?php echo esc_url( home_url( '/' ) ); ?>" method="get" role="search">
	<label class="sr-only" for="<?php echo esc_attr( $nosferatu_id ); ?>"><?php esc_html_e( 'Search posts', 'nosferatu' ); ?></label>
	<?php if ( 'finder' === $nosferatu_variant ) : ?>
		<div class="field">
	<?php endif; ?>
	<input
		id="<?php echo esc_attr( $nosferatu_id ); ?>"
		class="<?php echo esc_attr( $nosferatu_input[ $nosferatu_variant ] ); ?>"
		type="search"
		name="s"
		value="<?php echo esc_attr( get_search_query( false ) ); ?>"
		placeholder="<?php esc_attr_e( 'search posts', 'nosferatu' ); ?>"
		autocomplete="off"
		<?php echo $nosferatu_primary ? 'data-nosferatu-search' : ''; ?>
	>
	<button type="submit" class="<?php echo 'finder' === $nosferatu_variant ? '' : 'search-submit'; ?>"><?php esc_html_e( 'search', 'nosferatu' ); ?></button>
	<?php if ( 'finder' === $nosferatu_variant ) : ?>
		</div>
	<?php endif; ?>
</form>
