<?php
/**
 * Customizer settings.
 */

/**
 * Register the theme's Customizer section, settings and controls.
 */
function nosferatu_customize_register( $wp_customize ) {
	$wp_customize->add_section(
		'nosferatu_options',
		[
			'title'    => __( 'Nosferatu', 'nosferatu' ),
			'priority' => 120,
		]
	);

	$settings = [
		'nosferatu_home_title'    => [
			'label'    => __( 'Home heading', 'nosferatu' ),
			'type'     => 'text',
			'sanitize' => 'sanitize_text_field',
			'default'  => __( 'Latest posts', 'nosferatu' ),
		],
		'nosferatu_home_tagline'  => [
			'label'    => __( 'Home tagline', 'nosferatu' ),
			'type'     => 'text',
			'sanitize' => 'sanitize_text_field',
			'default'  => __( 'Code after midnight hits different.', 'nosferatu' ),
		],
		'nosferatu_contact_email' => [
			'label'       => __( 'Contact email', 'nosferatu' ),
			'description' => __( 'Shown on the contact page and receives its messages. Leave empty to use the site admin email.', 'nosferatu' ),
			'type'        => 'email',
			'sanitize'    => 'sanitize_email',
			'default'     => '',
		],
		'nosferatu_rss_url'       => [
			'label'       => __( 'RSS URL', 'nosferatu' ),
			'description' => __( 'Leave empty to use the site feed.', 'nosferatu' ),
			'type'        => 'url',
			'sanitize'    => 'esc_url_raw',
			'default'     => '',
		],
		'nosferatu_sitemap_url'   => [
			'label'       => __( 'Sitemap URL', 'nosferatu' ),
			'description' => __( 'Leave empty to use the WordPress sitemap.', 'nosferatu' ),
			'type'        => 'url',
			'sanitize'    => 'esc_url_raw',
			'default'     => '',
		],
		'nosferatu_footer_text'   => [
			'label'    => __( 'Footer text', 'nosferatu' ),
			'type'     => 'textarea',
			'sanitize' => 'wp_kses_post',
			'default'  => '',
		],
	];

	foreach ( $settings as $id => $setting ) {
		$wp_customize->add_setting(
			$id,
			[
				'default'           => $setting['default'],
				'transport'         => 'refresh',
				'sanitize_callback' => $setting['sanitize'],
			]
		);

		$wp_customize->add_control(
			$id,
			[
				'label'       => $setting['label'],
				'description' => $setting['description'] ?? '',
				'section'     => 'nosferatu_options',
				'type'        => $setting['type'],
			]
		);
	}
}
