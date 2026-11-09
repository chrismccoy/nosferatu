<?php
/**
 * Not found page
 */

get_header();
nosferatu_layout_open();
nosferatu_breadcrumbs();

get_template_part(
	'template-parts/hero',
	null,
	[
		'accent'      => 'red',
		'gradient'    => 'from-drac-red to-drac-purple',
		'eyebrow'     => __( '// error / 404', 'nosferatu' ),
		'title'       => __( 'File not found.', 'nosferatu' ),
		'description' => __( 'The vampire moved this page. It is no longer in the castle.', 'nosferatu' ),
		'icon'        => 'alert',
	]
);

$nosferatu_path   = '/castle/pages';
$nosferatu_recent = nosferatu_get_recent_posts_html();
?>
<section class="pane" aria-label="<?php esc_attr_e( 'Terminal', 'nosferatu' ); ?>">
	<div class="pane-tab">bash</div>
	<div class="term">
		<?php nosferatu_shell_prompt( $nosferatu_path, 'ls ' . $nosferatu_path ); ?>
		<p class="err"><?php esc_html_e( 'ls: cannot access requested path: No such file', 'nosferatu' ); ?></p>

		<?php nosferatu_shell_prompt( $nosferatu_path, 'grep' ); ?>
		<?php get_search_form( [ 'nosferatu_variant' => 'terminal' ] ); ?>

		<?php nosferatu_shell_prompt( $nosferatu_path, 'ls ..' ); ?>
		<nav aria-label="<?php esc_attr_e( 'Site sections', 'nosferatu' ); ?>">
			<ul class="dirs">
				<li><a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'home', 'nosferatu' ); ?>/</a></li>
				<?php foreach ( array_slice( nosferatu_get_sidebar_categories(), 0, 4 ) as $nosferatu_item ) : ?>
					<li><a href="<?php echo esc_url( $nosferatu_item['url'] ); ?>"><?php echo esc_html( $nosferatu_item['name'] ); ?>/</a></li>
				<?php endforeach; ?>
			</ul>
		</nav>

		<?php if ( '' !== $nosferatu_recent ) : ?>
			<?php nosferatu_shell_prompt( $nosferatu_path, 'cat start-here.txt' ); ?>
			<h2 class="sr-only"><?php esc_html_e( 'Start here instead', 'nosferatu' ); ?></h2>
			<ol>
				<?php echo $nosferatu_recent; ?>
			</ol>
		<?php endif; ?>

		<?php nosferatu_shell_prompt( $nosferatu_path ); ?>
	</div>
</section>
<?php
nosferatu_layout_close();
get_footer();
