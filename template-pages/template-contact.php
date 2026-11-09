<?php
/**
 * Template Name: Contact
 */

get_header();
nosferatu_layout_open( false );

while ( have_posts() ) :
	the_post();

	nosferatu_breadcrumbs();

	$nosferatu_email = nosferatu_get_contact_email();
	$nosferatu_rss   = nosferatu_get_rss_url();
	$nosferatu_map   = nosferatu_get_sitemap_url();

	get_template_part(
		'template-parts/hero',
		null,
		[
			'accent'      => 'orange',
			'gradient'    => 'from-drac-orange to-drac-pink',
			'eyebrow'     => __( '// static page', 'nosferatu' ),
			'title'       => get_the_title(),
			'description' => has_excerpt() ? get_the_excerpt() : __( 'Fastest way is to open an issue or say hi.', 'nosferatu' ),
			'icon'        => 'mail',
			'front'       => [
				[ __( 'email', 'nosferatu' ), '<a class="s" href="mailto:' . esc_attr( antispambot( $nosferatu_email ) ) . '">"' . esc_html( antispambot( $nosferatu_email ) ) . '"</a>' ],
				[ __( 'rss', 'nosferatu' ), '<a class="s" href="' . esc_url( $nosferatu_rss ) . '">"' . esc_html( $nosferatu_rss ) . '"</a>' ],
				[ __( 'sitemap', 'nosferatu' ), '<a class="s" href="' . esc_url( $nosferatu_map ) . '">"' . esc_html( $nosferatu_map ) . '"</a>' ],
			],
		]
	);
	?>
	<?php if ( '' !== trim( get_the_content() ) ) : ?>
		<section class="pane" aria-label="<?php esc_attr_e( 'About this page', 'nosferatu' ); ?>">
			<div class="doc">
				<div class="entry-content"><?php the_content(); ?></div>
			</div>
		</section>
	<?php endif; ?>

	<section class="pane" aria-label="<?php esc_attr_e( 'Contact form', 'nosferatu' ); ?>">
		<div class="pane-tab">contact.md</div>
		<form class="doc contact-form" id="contact-form" method="post" action="#">
			<div class="l"><span class="c"><span class="lbl"><?php esc_html_e( 'To:', 'nosferatu' ); ?></span><span class="s"><?php echo esc_html( antispambot( $nosferatu_email ) ); ?></span></span></div>
			<p class="l"><span class="c"><label for="contact-name"><?php esc_html_e( 'From:', 'nosferatu' ); ?></label><input id="contact-name" name="name" type="text" autocomplete="name" aria-required="true" required></span></p>
			<p class="l"><span class="c"><label for="contact-email"><?php esc_html_e( 'Reply-To:', 'nosferatu' ); ?></label><input id="contact-email" name="email" type="email" autocomplete="email" aria-required="true" required></span></p>
			<p class="l"><span class="c"><label for="contact-subject"><?php esc_html_e( 'Subject:', 'nosferatu' ); ?></label><input id="contact-subject" name="subject" type="text" autocomplete="off"></span></p>
			<div class="contact-honeypot" aria-hidden="true">
				<label for="contact-website"><?php esc_html_e( 'Leave this field empty', 'nosferatu' ); ?></label>
				<input id="contact-website" name="website" type="text" tabindex="-1" autocomplete="off">
			</div>
			<div class="l" aria-hidden="true"></div>
			<p class="l l-body"><span class="c"><label for="contact-message"><?php esc_html_e( 'Message:', 'nosferatu' ); ?></label><textarea id="contact-message" name="message" rows="9" maxlength="5000" aria-required="true" required></textarea></span></p>
			<div class="l" aria-hidden="true"></div>
			<div class="l"><span class="c"><button type="submit" class="send"><?php esc_html_e( 'Send message', 'nosferatu' ); ?></button><span class="contact-status" id="contact-status" role="status"></span></span></div>
			<noscript>
				<div class="l"><span class="c">
					<?php
					printf(
						esc_html__( 'This form needs JavaScript. Email %s instead.', 'nosferatu' ),
						'<a class="s" href="mailto:' . esc_attr( antispambot( $nosferatu_email ) ) . '">' . esc_html( antispambot( $nosferatu_email ) ) . '</a>'
					);
					?>
				</span></div>
			</noscript>
		</form>
	</section>
	<?php
endwhile;

nosferatu_layout_close( false );
get_footer();
