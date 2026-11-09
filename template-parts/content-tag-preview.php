<?php
/**
 * One code preview in the tag references panel.
 */

$nosferatu_index    = (int) ( $args['index'] ?? 0 );
$nosferatu_category = nosferatu_get_primary_category();
$nosferatu_excerpt  = nosferatu_get_excerpt();
$nosferatu_line     = 1;
?>
<article class="pv<?php echo 0 === $nosferatu_index ? ' on' : ''; ?>">
	<div class="l" data-n="<?php echo absint( $nosferatu_line++ ); ?>"><span class="c"><span class="f">post</span>({</span></div>
	<div class="l" data-n="<?php echo absint( $nosferatu_line++ ); ?>"><span class="c i1"><span class="p">title</span>: <h3><a class="s" href="<?php the_permalink(); ?>">"<?php the_title(); ?>"</a></h3>,</span></div>
	<div class="l" data-n="<?php echo absint( $nosferatu_line++ ); ?>"><span class="c i1"><span class="p">by</span>: <a class="v" href="<?php echo esc_url( get_author_posts_url( get_the_author_meta( 'ID' ) ) ); ?>"><?php echo esc_html( get_the_author() ); ?></a>, <span class="p">on</span>: <a class="s" href="<?php echo esc_url( get_month_link( get_the_date( 'Y' ), get_the_date( 'm' ) ) ); ?>">"<?php echo esc_html( get_the_date( 'Y-m-d' ) ); ?>"</a><?php if ( $nosferatu_category ) : ?>, <span class="p">in</span>: <a class="s" href="<?php echo esc_url( get_category_link( $nosferatu_category ) ); ?>">"<?php echo esc_html( $nosferatu_category->name ); ?>"</a><?php endif; ?>,</span></div>
	<div class="l" data-n="<?php echo absint( $nosferatu_line++ ); ?>"><span class="c i1"><span class="p">tags</span>: <?php nosferatu_code_tags( get_the_ID(), (int) ( $args['mark'] ?? 0 ) ); ?>,</span></div>
	<?php if ( '' !== $nosferatu_excerpt ) : ?>
		<div class="l" data-n="<?php echo absint( $nosferatu_line++ ); ?>"><span class="c i1 cm">// <?php echo esc_html( $nosferatu_excerpt ); ?></span></div>
	<?php endif; ?>
	<div class="l" data-n="<?php echo absint( $nosferatu_line ); ?>"><span class="c">}),</span></div>
</article>
