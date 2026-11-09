<?php
/**
 * Comment submission REST endpoint.
 */

/**
 * Register the comment route.
 */
function nosferatu_register_comment_route() {
	register_rest_route(
		'nosferatu/v1',
		'/comment',
		[
			'methods'             => WP_REST_Server::CREATABLE,
			'callback'            => 'nosferatu_handle_comment',
			'permission_callback' => '__return_true',
		]
	);
}

/**
 * Save a comment and return its rendered markup.
 */
function nosferatu_handle_comment( WP_REST_Request $request ) {
	$params  = $request->get_body_params();
	$comment = wp_handle_comment_submission( $params );

	if ( is_wp_error( $comment ) ) {
		$status = (int) $comment->get_error_data();

		return new WP_Error( $comment->get_error_code(), $comment->get_error_message(), [ 'status' => $status ? $status : 400 ] );
	}

	do_action( 'set_comment_cookies', $comment, wp_get_current_user(), isset( $params['wp-comment-cookies-consent'] ) );

	$html = wp_list_comments(
		[
			'style'       => 'ol',
			'format'      => 'html5',
			'avatar_size' => 48,
			'echo'        => false,
			'per_page'    => 0,
		],
		[ $comment ]
	);

	return new WP_REST_Response(
		[
			'id'      => (int) $comment->comment_ID,
			'parent'  => (int) $comment->comment_parent,
			'html'    => $html,
			'title'   => nosferatu_get_comments_title( (int) $comment->comment_post_ID ),
			'message' => '0' === (string) $comment->comment_approved
				? __( 'Your comment is awaiting moderation.', 'nosferatu' )
				: __( 'Comment posted.', 'nosferatu' ),
		],
		200
	);
}
