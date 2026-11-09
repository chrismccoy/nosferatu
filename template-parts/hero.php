<?php
/**
 * Page hero: fangs, coffin icon, heading and optional text
 *
 * Extracted because every template repeats this block with data-only changes.
 */

$nosferatu_hero = wp_parse_args(
	$args,
	[
		'accent'      => 'purple',
		'gradient'    => 'from-drac-purple to-drac-pink',
		'eyebrow'     => '',
		'eyebrow_url' => '',
		'title'       => '',
		'description' => '',
		'icon'        => 'list',
		'stat'        => null,
		'front'       => [],
		'finder'      => false,
	]
);

$nosferatu_accents = [
	'purple' => '[--c:theme(colors.drac.purple)]',
	'pink'   => '[--c:theme(colors.drac.pink)]',
	'yellow' => '[--c:theme(colors.drac.yellow)]',
	'green'  => '[--c:theme(colors.drac.green)]',
	'cyan'   => '[--c:theme(colors.drac.cyan)]',
	'orange' => '[--c:theme(colors.drac.orange)]',
	'red'    => '[--c:theme(colors.drac.red)]',
];
?>
<section class="hero mt-4 rounded-hero border border-drac-line <?php echo esc_attr( $nosferatu_accents[ $nosferatu_hero['accent'] ] ); ?>">
	<div class="jaw bg-gradient-to-r <?php echo esc_attr( $nosferatu_hero['gradient'] ); ?>"></div>
	<div class="flex flex-wrap items-start gap-6 px-6 pb-6 pt-9 sm:flex-nowrap sm:px-10 sm:pb-8 sm:pt-10">
		<div class="coffin"><?php nosferatu_icon( $nosferatu_hero['icon'] ); ?></div>
		<div class="min-w-0 flex-1 basis-full sm:basis-0">
			<?php if ( '' !== $nosferatu_hero['eyebrow_url'] ) : ?>
				<a class="k hover:underline" href="<?php echo esc_url( $nosferatu_hero['eyebrow_url'] ); ?>"><?php echo esc_html( $nosferatu_hero['eyebrow'] ); ?></a>
			<?php elseif ( '' !== $nosferatu_hero['eyebrow'] ) : ?>
				<p class="cm"><?php echo esc_html( $nosferatu_hero['eyebrow'] ); ?></p>
			<?php endif; ?>
			<h1 class="mt-1 text-hero font-extrabold leading-[1.12] [overflow-wrap:anywhere]"><?php echo esc_html( $nosferatu_hero['title'] ); ?></h1>
			<?php if ( '' !== $nosferatu_hero['description'] ) : ?>
				<div class="mt-2.5 max-w-[60ch] text-[.9375rem] text-drac-dim"><?php echo wp_kses_post( $nosferatu_hero['description'] ); ?></div>
			<?php endif; ?>
		</div>
		<?php if ( $nosferatu_hero['stat'] ) : ?>
			<div class="flex-none text-center">
				<strong class="stat-value block text-[2.25rem] font-extrabold leading-[1.1]"><?php echo esc_html( $nosferatu_hero['stat'][0] ); ?></strong>
				<span class="text-status text-drac-dim"><?php echo esc_html( $nosferatu_hero['stat'][1] ); ?></span>
			</div>
		<?php endif; ?>
	</div>

	<?php if ( $nosferatu_hero['finder'] ) : ?>
		<div class="px-6 pb-6 sm:px-10 sm:pb-8">
			<?php
			get_search_form(
				[
					'nosferatu_variant' => 'finder',
					'nosferatu_primary' => true,
				]
			);
			?>
		</div>
	<?php endif; ?>

	<?php if ( $nosferatu_hero['front'] ) : ?>
		<dl class="front grid gap-px px-6 pb-6 sm:px-10 sm:pb-8">
			<?php foreach ( $nosferatu_hero['front'] as $nosferatu_row ) : ?>
				<div class="flex gap-[.75ch]">
					<dt><?php echo esc_html( $nosferatu_row[0] ); ?></dt>
					<dd><?php echo wp_kses_post( $nosferatu_row[1] ); ?></dd>
				</div>
			<?php endforeach; ?>
		</dl>
	<?php endif; ?>
</section>
