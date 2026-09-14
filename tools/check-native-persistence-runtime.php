<?php
/** Run with WP-CLI as the web-server account and an authorised WordPress editor. */
if ( ! defined( 'ABSPATH' ) || ! current_user_can( 'edit_pages' ) || ! current_user_can( 'edit_posts' ) ) {
	throw new RuntimeException( 'An authorised editor is required.' );
}
if ( ! class_exists( 'MCP_Abilities_Gutenberg_Native_Validation' ) ) {
	throw new RuntimeException( 'Native validation is not installed.' );
}
if ( ! WP_Block_Type_Registry::get_instance()->is_registered( 'generateblocks/text' ) ) {
	throw new RuntimeException( 'GenerateBlocks is required for the native mismatch fixture.' );
}
$native_ids = array();
$native_valid = '<!-- wp:paragraph --><p>Native validation fixture.</p><!-- /wp:paragraph -->';
$native_invalid = '<!-- wp:generateblocks/text {"uniqueId":"testnative","tagName":"h2"} --><p class="gb-text">Wrong saved tag</p><!-- /wp:generateblocks/text -->';
$native_die_filter = static function () {
	return static function ( $message, $title ) {
		throw new RuntimeException( is_wp_error( $message ) ? $message->get_error_code() : (string) $title );
	};
};
add_filter( 'wp_die_handler', $native_die_filter );
try {
	foreach ( array( 'post', 'page' ) as $native_type ) {
		$native_id = wp_insert_post( wp_slash( array( 'post_type' => $native_type, 'post_status' => 'draft', 'post_title' => 'Native persistence fixture', 'post_content' => $native_valid ) ), true );
		if ( is_wp_error( $native_id ) || ! $native_id ) throw new RuntimeException( 'Valid native save failed.' );
		$native_ids[] = $native_id;
		$native_rejected = false;
		try {
			wp_update_post( wp_slash( array( 'ID' => $native_id, 'post_content' => $native_invalid ) ), true );
		} catch ( RuntimeException $native_error ) {
			$native_rejected = 'mcp_gutenberg_native_invalid' === $native_error->getMessage();
		}
		if ( ! $native_rejected || get_post( $native_id )->post_content !== $native_valid ) throw new RuntimeException( 'Invalid native save was not rejected before persistence.' );
		$native_request = new WP_REST_Request( 'POST', '/wp/v2/' . ( 'post' === $native_type ? 'posts' : 'pages' ) . '/' . $native_id );
		$native_request->set_param( 'content', $native_invalid );
		$native_response = rest_do_request( $native_request );
		if ( 422 !== $native_response->get_status() || get_post( $native_id )->post_content !== $native_valid ) throw new RuntimeException( 'REST rejection failed: status=' . $native_response->get_status() . ', code=' . ( $native_response->get_data()['code'] ?? 'none' ) );
	}
	echo "PASS: native and REST saves reject mismatched saved block HTML and preserve stored content.\n";
} finally {
	remove_filter( 'wp_die_handler', $native_die_filter );
	foreach ( $native_ids as $native_id ) wp_delete_post( $native_id, true );
}
