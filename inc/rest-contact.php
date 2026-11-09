<?php
/**
 * Contact form REST endpoint with rate limiting.
 */

/**
 * Register the contact route.
 */
function nosferatu_register_contact_route() {
	register_rest_route(
		'nosferatu/v1',
		'/contact',
		[
			'methods'             => WP_REST_Server::CREATABLE,
			'callback'            => 'nosferatu_handle_contact',
			'permission_callback' => '__return_true',
			'args'                => [
				'name'    => [
					'type'              => 'string',
					'required'          => true,
					'sanitize_callback' => 'sanitize_text_field',
				],
				'email'   => [
					'type'              => 'string',
					'required'          => true,
					'sanitize_callback' => 'sanitize_email',
				],
				'subject' => [
					'type'              => 'string',
					'default'           => '',
					'sanitize_callback' => 'sanitize_text_field',
				],
				'message' => [
					'type'              => 'string',
					'required'          => true,
					'sanitize_callback' => 'sanitize_textarea_field',
				],
				'website' => [
					'type'              => 'string',
					'default'           => '',
					'sanitize_callback' => 'sanitize_text_field',
				],
			],
		]
	);
}

/**
 * Get the rate limit transient key for the current visitor.
 */
function nosferatu_contact_rate_key() {
	$ip = (string) apply_filters( 'nosferatu_contact_client_ip', isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '' );

	return 'nosferatu_contact_' . md5( wp_hash( $ip ) );
}

/**
 * Get how many seconds a rate limit counter must wait, if it is full.
 */
function nosferatu_contact_counter_wait( $key, $limit ) {
	$data = get_transient( $key );

	if ( ! is_array( $data ) || (int) $data['count'] < $limit ) {
		return 0;
	}

	return max( 1, (int) $data['expires'] - time() );
}

/**
 * Get how many seconds the current visitor must wait, if rate limited.
 */
function nosferatu_contact_retry_after() {
	return max(
		nosferatu_contact_counter_wait( nosferatu_contact_rate_key(), (int) apply_filters( 'nosferatu_contact_rate_limit', 5 ) ),
		nosferatu_contact_counter_wait( 'nosferatu_contact_site', (int) apply_filters( 'nosferatu_contact_site_limit', 30 ) )
	);
}

/**
 * Count one send attempt against the current visitor and the site.
 */
function nosferatu_contact_record_attempt() {
	$window = (int) apply_filters( 'nosferatu_contact_rate_window', HOUR_IN_SECONDS );

	foreach ( [ nosferatu_contact_rate_key(), 'nosferatu_contact_site' ] as $key ) {
		$data = get_transient( $key );

		if ( ! is_array( $data ) ) {
			$data = [
				'count'   => 0,
				'expires' => time() + $window,
			];
		}

		++$data['count'];

		set_transient( $key, $data, max( 1, (int) $data['expires'] - time() ) );
	}
}

/**
 * Validate and send a contact message.
 */
function nosferatu_handle_contact( WP_REST_Request $request ) {
	$success = new WP_REST_Response( [ 'message' => __( 'Message sent.', 'nosferatu' ) ], 200 );

	if ( '' !== $request->get_param( 'website' ) ) {
		return $success;
	}

	$retry = nosferatu_contact_retry_after();

	if ( $retry > 0 ) {
		$response = new WP_REST_Response(
			[
				'code'    => 'nosferatu_rate_limited',
				'message' => __( 'Too many messages. Try again later.', 'nosferatu' ),
			],
			429
		);
		$response->header( 'Retry-After', (string) $retry );

		return $response;
	}

	$name    = trim( (string) $request->get_param( 'name' ) );
	$email   = (string) $request->get_param( 'email' );
	$subject = trim( (string) $request->get_param( 'subject' ) );
	$message = trim( (string) $request->get_param( 'message' ) );

	if ( '' === $name || '' === $message || ! is_email( $email ) ) {
		return new WP_Error( 'nosferatu_invalid', __( 'Enter your name, a valid email address and a message.', 'nosferatu' ), [ 'status' => 400 ] );
	}

	if ( mb_strlen( $message ) > 5000 ) {
		return new WP_Error( 'nosferatu_too_long', __( 'Keep your message under 5000 characters.', 'nosferatu' ), [ 'status' => 400 ] );
	}

	nosferatu_contact_record_attempt();

	$site    = wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );
	$heading = '' !== $subject ? $subject : __( 'New message', 'nosferatu' );
	$body    = sprintf(
		__( "From: %1\$s <%2\$s>\n\n%3\$s", 'nosferatu' ),
		$name,
		$email,
		$message
	);

	$sent = wp_mail( nosferatu_get_contact_email(), '[' . $site . '] ' . $heading, $body, [ 'Reply-To: ' . $email ] );

	if ( ! $sent ) {
		return new WP_Error( 'nosferatu_send_failed', __( 'Your message could not be sent. Try again, or use the email address above.', 'nosferatu' ), [ 'status' => 500 ] );
	}

	return $success;
}
