<?php
/**
 * Site footer and status line.
 */

$nosferatu_footer_text = (string) get_theme_mod( 'nosferatu_footer_text', '' );
?>
<footer class="site-foot border-t border-drac-line p-6 text-center text-status text-drac-dim">
	<nav class="site-foot-nav" aria-label="<?php esc_attr_e( 'Footer', 'nosferatu' ); ?>">
		<?php nosferatu_menu( 'footer', 'nosferatu_footer_menu_fallback' ); ?>
	</nav>
	<?php if ( '' !== $nosferatu_footer_text ) : ?>
		<p class="mt-2"><?php echo wp_kses_post( $nosferatu_footer_text ); ?></p>
	<?php endif; ?>
</footer>
<?php nosferatu_status_line(); ?>
<?php wp_footer(); ?>
</body>
</html>
