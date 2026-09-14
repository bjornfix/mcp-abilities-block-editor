<?php
/** Prepare installed editor scripts in a native admin context for the current writer. */
declare( strict_types=1 );

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( 'cli' !== PHP_SAPI ) {
	http_response_code( 404 );
	exit;
}

$mcp_native_completed = false;
register_shutdown_function( static function () use ( &$mcp_native_completed ): void {
	if ( ! $mcp_native_completed ) {
		while ( ob_get_level() ) ob_end_clean();
		echo json_encode( array( 'success' => false, 'error' => 'Native editor preparation did not complete.' ) );
	}
} );

ob_start();
try {
	$mcp_native_envelope = json_decode( stream_get_contents( STDIN ), true, 512, JSON_THROW_ON_ERROR );
	$mcp_native_body = $mcp_native_envelope['body'];
	$mcp_native_signature = $mcp_native_envelope['signature'];
	$mcp_native_request = json_decode( $mcp_native_body, true, 512, JSON_THROW_ON_ERROR );
	$mcp_native_root = realpath( ABSPATH );
	if ( false === $mcp_native_root || $mcp_native_root !== realpath( $mcp_native_request['root'] ) ) throw new RuntimeException( 'WordPress could not be located.' );
	$mcp_native_authorized = false;
	$mcp_native_writer = (int) $mcp_native_request['user_id'];
	define( 'WP_ADMIN', true );
	define( 'WP_USE_THEMES', false );
	define( 'DISABLE_WP_CRON', true );
	define( 'WP_DISABLE_FATAL_ERROR_HANDLER', true );
	$mcp_native_site = $mcp_native_request['admin'];
	$mcp_native_https = 'https' === ( $mcp_native_site['scheme'] ?? '' );
	$_SERVER['HTTP_HOST'] = $mcp_native_site['host'] . ( isset( $mcp_native_site['port'] ) ? ':' . $mcp_native_site['port'] : '' );
	$_SERVER['SERVER_NAME'] = $mcp_native_site['host'];
	$_SERVER['HTTPS'] = $mcp_native_https ? 'on' : 'off';
	$_SERVER['SERVER_PORT'] = (string) ( $mcp_native_site['port'] ?? ( $mcp_native_https ? 443 : 80 ) );
	$_SERVER['REQUEST_METHOD'] = 'GET';
	$_SERVER['PHP_SELF'] = $mcp_native_site['path'];
	$_SERVER['REQUEST_URI'] = $mcp_native_site['path'];
	$_GET['post'] = (int) $mcp_native_request['post_id'];
	$_GET['action'] = 'edit';
	// This private CLI invocation retains the already authenticated writer. It
	// does not select an administrator or accept an HTTP authentication token.
	$GLOBALS['wp_filter']['determine_current_user'][PHP_INT_MAX][] = array(
		'function' => static function ( $id ) use ( $mcp_native_body, $mcp_native_signature, $mcp_native_writer, &$mcp_native_authorized ) {
			$mcp_native_authorized = hash_equals( hash_hmac( 'sha256', $mcp_native_body, wp_salt( 'auth' ) ), $mcp_native_signature );
			return $mcp_native_authorized ? $mcp_native_writer : 0;
		},
		'accepted_args' => 1,
	);
	foreach ( array( 'wp_insert_post_data', 'pre_wp_mail' ) as $mcp_native_hook ) {
		$GLOBALS['wp_filter'][ $mcp_native_hook ][PHP_INT_MIN][] = array(
			'function' => static function () { throw new RuntimeException( 'Native editor preparation must not save content or send mail.' ); },
			'accepted_args' => 0,
		);
	}
	require $mcp_native_root . '/wp-load.php';
	if ( get_current_user_id() !== $mcp_native_writer || ! $mcp_native_authorized ) throw new RuntimeException( 'Native editor writer context changed during preparation.' );
	if ( ! defined( 'MCP_Abilities_Gutenberg_Native_Validation::PROTOCOL_VERSION' ) || 1 !== MCP_Abilities_Gutenberg_Native_Validation::PROTOCOL_VERSION ) throw new RuntimeException( 'The installed native validation protocol is unavailable.' );
	$mcp_native_post = $mcp_native_request['post_id'] ? get_post( (int) $mcp_native_request['post_id'] ) : null;
	if ( ! $mcp_native_post ) $mcp_native_post = new WP_Post( (object) array( 'ID' => 0, 'post_type' => $mcp_native_request['post_type'], 'post_status' => 'draft' ) );
	$mcp_native_input = MCP_Abilities_Gutenberg_Native_Validation::build_input( $mcp_native_request['content'], $mcp_native_post );
	while ( ob_get_level() ) ob_end_clean();
	$mcp_native_completed = true;
	echo wp_json_encode( array( 'success' => true, 'input' => $mcp_native_input ) );
} catch ( Throwable $mcp_native_error ) {
	while ( ob_get_level() ) ob_end_clean();
	$mcp_native_completed = true;
	echo json_encode( array( 'success' => false, 'error' => $mcp_native_error->getMessage() ) );
	exit( 1 );
}
