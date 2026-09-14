<?php
/** Check dependency-free plugin loading and mandatory native save hook registration. */
declare( strict_types=1 );

define( 'ABSPATH', __DIR__ . '/' );
$hooks = array();
function add_action( string $name, ...$args ): void {
	$GLOBALS['hooks'][] = $name;
}
function add_filter( string $name, ...$args ): void {
	$GLOBALS['hooks'][] = $name;
}
function did_action( string $name ): int {
	return 0;
}

require_once dirname( __DIR__ ) . '/mcp-abilities-block-editor.php';

if ( array( 'mcp_content_write_preflight', 'rest_pre_insert_page', 'rest_pre_insert_post', 'wp_insert_post_data', 'wp_abilities_api_categories_init', 'wp_abilities_api_init' ) !== $hooks ) {
	throw new RuntimeException( 'The plugin must register the mandatory native persistence guard and abilities.' );
}
if ( ! function_exists( 'mcp_abilities_gutenberg_validate_content_write_policy' ) ) {
	throw new RuntimeException( 'The optional site write-policy Interface is missing.' );
}
echo "Plugin bootstrap passed; native persistence validation is registered.\n";
