<?php
/**
 * One post in the category terminal, like a line of ls -l.
 */

$nosferatu_excerpt = nosferatu_get_excerpt();
?>
<li class="term-row">
	<span class="perm" aria-hidden="true">-rw-r--r--</span>
	<a class="who" href="<?php echo esc_url( get_author_posts_url( get_the_author_meta( 'ID' ) ) ); ?>"><?php echo esc_html( get_the_author() ); ?></a>
	<a class="date" href="<?php echo esc_url( get_month_link( get_the_date( 'Y' ), get_the_date( 'm' ) ) ); ?>"><?php echo esc_html( get_the_date( 'Y-m-d' ) ); ?></a>
	<h2 class="row-title"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
	<span class="tags">
		<?php foreach ( (array) get_the_tags() as $nosferatu_tag ) : ?>
			<?php if ( $nosferatu_tag instanceof WP_Term ) : ?>
				<a href="<?php echo esc_url( get_tag_link( $nosferatu_tag ) ); ?>">#<?php echo esc_html( $nosferatu_tag->name ); ?></a>
			<?php endif; ?>
		<?php endforeach; ?>
	</span>
	<?php if ( '' !== $nosferatu_excerpt ) : ?>
		<p class="gist"><?php echo esc_html( $nosferatu_excerpt ); ?></p>
	<?php endif; ?>
</li>
