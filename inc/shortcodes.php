<?php
/**
 * The [code] shortcode: [code lang="ts"]...[/code].
 */

/**
 * Registers the theme's shortcodes.
 */
function nosferatu_register_shortcodes() {
	add_shortcode( 'code', 'nosferatu_code_shortcode' );
}

/**
 * Restores the source text of a code block as the author wrote it.
 */
function nosferatu_code_source( $content ) {
	$source = html_entity_decode( $content, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
	$source = str_replace( [ "\r\n", "\xC2\xA0" ], [ "\n", ' ' ], $source );

	return trim( $source, "\n" );
}

/**
 * Renders [code lang="..."]...[/code].
 */
function nosferatu_code_shortcode( $atts, $content = null ) {
	$atts   = shortcode_atts( [ 'lang' => '' ], $atts, 'code' );
	$lang   = sanitize_key( $atts['lang'] );
	$source = nosferatu_code_source( (string) $content );

	if ( '' === $source ) {
		return '';
	}

	$escaped = htmlspecialchars( $source, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', true );

	$escaped = str_replace( [ '[', ']' ], [ '&#91;', '&#93;' ], $escaped );

	$class = '' === $lang ? '' : ' class="' . esc_attr( 'language-' . $lang ) . '"';

	return '<pre><code' . $class . '>' . $escaped . '</code></pre>';
}

/**
 * Expands one [code] match, leaving the escaped [[code]] form for core to unwrap.
 */
function nosferatu_code_shortcode_match( $match ) {
	if ( '[' === $match[1] && ']' === $match[6] ) {
		return $match[0];
	}

	if ( doing_filter( 'get_the_excerpt' ) ) {
		return '';
	}

	return do_shortcode_tag( $match );
}

/**
 * Keeps [code] away from strip_shortcodes() while WordPress builds an excerpt.
 */
function nosferatu_keep_code_for_excerpt( $tagnames ) {
	return doing_filter( 'get_the_excerpt' ) ? array_diff( $tagnames, [ 'code' ] ) : $tagnames;
}

/**
 * Runs [code] on the_content before wpautop and wptexturize can alter the code.
 */
function nosferatu_run_code_shortcode( $content ) {
	if ( ! str_contains( $content, '[code' ) ) {
		return $content;
	}

	$result = preg_replace_callback( '/' . get_shortcode_regex( [ 'code' ] ) . '/', 'nosferatu_code_shortcode_match', $content );

	return null === $result ? $content : $result;
}
