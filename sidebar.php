<?php
/**
 * Sidebar
 */

?>
<aside class="flex min-w-0 flex-col gap-5" aria-label="<?php esc_attr_e( 'Browse', 'nosferatu' ); ?>">
	<?php
	if ( is_singular() ) {
		nosferatu_widget_outline();
	}

	nosferatu_widget_categories();
	nosferatu_widget_tags();
	nosferatu_widget_archive();
	?>
</aside>
