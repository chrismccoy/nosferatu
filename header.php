<?php
/**
 * Site header.
 */

$nosferatu_name = get_bloginfo( 'name' );
$nosferatu_dot  = strrpos( $nosferatu_name, '.' );
?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="skip-link" href="#primary"><?php esc_html_e( 'Skip to content', 'nosferatu' ); ?></a>
<header class="site-header">
	<div class="mx-auto flex max-w-frame flex-wrap items-center gap-x-6 gap-y-3 px-6 py-3.5">
		<a class="text-[1.125rem] font-bold" href="<?php echo esc_url( home_url( '/' ) ); ?>" rel="home">
			<span class="v">~/</span><?php if ( false === $nosferatu_dot ) : ?><?php echo esc_html( $nosferatu_name ); ?><?php else : ?><?php echo esc_html( substr( $nosferatu_name, 0, $nosferatu_dot ) ); ?><span class="k"><?php echo esc_html( substr( $nosferatu_name, $nosferatu_dot ) ); ?></span><?php endif; ?>
		</a>
		<nav class="site-nav flex min-w-0 flex-wrap gap-x-5 gap-y-1 text-drac-dim" aria-label="<?php esc_attr_e( 'Primary', 'nosferatu' ); ?>">
			<?php nosferatu_menu( 'primary', 'nosferatu_primary_menu_fallback' ); ?>
		</nav>
		<?php
		get_search_form(
			[
				'nosferatu_variant' => 'top',
				'nosferatu_primary' => ! is_search(),
			]
		);
		?>
	</div>
</header>
