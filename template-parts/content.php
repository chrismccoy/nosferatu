<?php
/**
 * One post in the folding list.
 */

$nosferatu_line     = (int) ( $args['line'] ?? 5 );
$nosferatu_classes  = empty( $args['first'] ) ? [ 'fold-post' ] : [ 'fold-post', 'on', 'open' ];
$nosferatu_category = nosferatu_get_primary_category();
$nosferatu_excerpt  = nosferatu_get_excerpt();
$nosferatu_date     = get_the_date( 'Y-m-d' );
$nosferatu_author   = get_the_author();
?>
<article <?php post_class( $nosferatu_classes ); ?>>
	<div class="l h" data-n="<?php echo absint( $nosferatu_line ); ?>">
		<button class="fold" type="button" aria-expanded="true" aria-label="<?php esc_attr_e( 'Fold post', 'nosferatu' ); ?>"></button>
		<span class="c i1">
			<span class="head"><span class="f">post</span>({ <span class="p">title</span>: <h2><a class="s" href="<?php the_permalink(); ?>">"<?php the_title(); ?>"</a></h2>,</span>
			<span class="tail">
				<span class="by">by: <?php echo esc_html( $nosferatu_author ); ?>,</span>
				<span class="on">on: "<?php echo esc_html( $nosferatu_date ); ?>",</span>
				<?php if ( $nosferatu_category ) : ?>
					<span class="in">in: "<?php echo esc_html( $nosferatu_category->name ); ?>"</span>
				<?php endif; ?>
				<span>}),</span>
			</span>
		</span>
	</div>
	<div class="body">
		<div class="l" data-n="<?php echo absint( ++$nosferatu_line ); ?>">
			<span class="c i2"><span class="p">by</span>: <a class="v" href="<?php echo esc_url( get_author_posts_url( get_the_author_meta( 'ID' ) ) ); ?>"><?php echo esc_html( $nosferatu_author ); ?></a>, <span class="p">on</span>: <a class="s" href="<?php echo esc_url( get_month_link( get_the_date( 'Y' ), get_the_date( 'm' ) ) ); ?>">"<?php echo esc_html( $nosferatu_date ); ?>"</a><?php if ( $nosferatu_category ) : ?>, <span class="p">in</span>: <a class="s" href="<?php echo esc_url( get_category_link( $nosferatu_category ) ); ?>">"<?php echo esc_html( $nosferatu_category->name ); ?>"</a><?php endif; ?>,</span>
		</div>
		<div class="l" data-n="<?php echo absint( ++$nosferatu_line ); ?>">
			<span class="c i2"><span class="p">tags</span>: <?php nosferatu_code_tags( get_the_ID() ); ?>,</span>
		</div>
		<?php if ( '' !== $nosferatu_excerpt ) : ?>
			<div class="l" data-n="<?php echo absint( ++$nosferatu_line ); ?>">
				<span class="c i2 cm">// <?php echo esc_html( $nosferatu_excerpt ); ?></span>
			</div>
		<?php endif; ?>
		<div class="l" data-n="<?php echo absint( ++$nosferatu_line ); ?>"><span class="c i1">}),</span></div>
	</div>
</article>
