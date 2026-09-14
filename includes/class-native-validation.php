<?php
/** Mandatory native Gutenberg validation for page/post persistence. */
declare( strict_types=1 );
if ( ! defined( 'ABSPATH' ) ) { exit; }

final class MCP_Abilities_Gutenberg_Native_Validation {
	private static array $checked = array();

	public static function register(): void {
		add_filter( 'mcp_content_write_preflight', array( __CLASS__, 'preflight' ), PHP_INT_MAX, 2 );
		foreach ( array( 'page', 'post' ) as $type ) {
			add_filter( 'rest_pre_insert_' . $type, static fn( $prepared, $request ) => self::rest( $prepared, $request, $type ), PHP_INT_MAX, 2 );
		}
		add_filter( 'wp_insert_post_data', array( __CLASS__, 'persist' ), PHP_INT_MAX, 4 );
	}

	public static function preflight( $result, array $context ) {
		if ( true !== $result || ! in_array( $context['post_type'] ?? '', array( 'page', 'post' ), true ) ) {
			return $result;
		}
		$post = $context['post'] ?? null;
		if ( ! $post instanceof WP_Post ) {
			$post = new WP_Post( (object) array( 'ID' => 0, 'post_type' => $context['post_type'] ) );
		}
		return self::validate( (string) ( $context['content'] ?? '' ), $post );
	}

	public static function rest( $prepared, $request, string $type ) {
		if ( is_wp_error( $prepared ) || ! is_object( $prepared ) ) return $prepared;
		$id = (int) ( $prepared->ID ?? $request->get_param( 'id' ) ?? 0 );
		$post = $id ? get_post( $id ) : null;
		if ( ! $post ) {
			$properties = clone $prepared;
			$properties->post_type = $type;
			$post = new WP_Post( $properties );
		}
		$content = (string) ( $prepared->post_content ?? $post->post_content ?? '' );
		$result = self::validate( $content, $post );
		return true === $result ? $prepared : $result;
	}

	/** Check final filtered bytes, including autosave revisions of pages/posts. */
	public static function persist( array $data, array $postarr, array $raw = array(), bool $update = false ): array {
		$type = (string) ( $data['post_type'] ?? '' );
		$id = (int) ( $postarr['ID'] ?? 0 );
		$post = $id ? get_post( $id ) : null;
		if ( 'revision' === $type ) {
			$post = get_post( (int) ( $data['post_parent'] ?? 0 ) );
			$type = $post ? $post->post_type : '';
		}
		if ( ! in_array( $type, array( 'page', 'post' ), true ) ) return $data;
		if ( ! $post ) $post = new WP_Post( (object) array( 'ID' => $id, 'post_type' => $type ) );
		$post = clone $post;
		$post->post_type = $type;
		$result = self::validate( wp_unslash( (string) ( $data['post_content'] ?? '' ) ), $post );
		if ( is_wp_error( $result ) ) wp_die( $result, '', array( 'response' => 422 ) );
		return $data;
	}

	/** No caller flags or policy filters may bypass this validation. */
	public static function validate( string $content, WP_Post $post ) {
		$key = hash( 'sha256', get_current_user_id() . ':' . $post->ID . ':' . $post->post_type . ':' . $content );
		if ( array_key_exists( $key, self::$checked ) ) return self::$checked[ $key ];
		$syntax = has_blocks( $content ) ? mcp_abilities_gutenberg_assert_valid_gutenberg_content( $content ) : true;
		if ( is_wp_error( $syntax ) ) return $syntax;
		$file = null;
		try {
			if ( ! function_exists( 'proc_open' ) ) throw new RuntimeException( 'The native validation runtime is unavailable.' );
			$input = array(
				'root' => ABSPATH, 'admin_url' => admin_url( 'post.php' ), 'user_id' => get_current_user_id(),
				'post_id' => (int) $post->ID, 'post_type' => $post->post_type, 'content' => $content,
			);
			$file = tempnam( sys_get_temp_dir(), 'mcp-block-validation-' );
			if ( false === $file ) throw new RuntimeException( 'Could not create native validation input.' );
			chmod( $file, 0600 );
			$json = wp_json_encode( $input );
			if ( false === $json || false === file_put_contents( $file, $json ) ) throw new RuntimeException( 'Could not prepare native validation input.' );
			$php = defined( 'MCP_GUTENBERG_PHP_BINARY' ) ? MCP_GUTENBERG_PHP_BINARY : PHP_BINDIR . '/php';
			$prepared = self::run_process( array( $php, dirname( __DIR__ ) . '/runtime/prepare.php', $file ) );
			if ( true !== ( $prepared['success'] ?? false ) ) throw new RuntimeException( 'Native editor preparation was incomplete.' );
			$result = self::run_process(
				array( defined( 'MCP_GUTENBERG_NODE_BINARY' ) ? MCP_GUTENBERG_NODE_BINARY : 'node', dirname( __DIR__ ) . '/runtime/validate.mjs', $file ),
				array( 'PATH' => (string) getenv( 'PATH' ), 'LANG' => 'C.UTF-8' )
			);
			if ( ! array_key_exists( 'valid', $result ) ) throw new RuntimeException( 'The native editor runtime did not complete validation.' );
			if ( true !== $result['valid'] || ! empty( $result['issues'] ) || ! empty( $result['unknown'] ) || ! empty( $result['errors'] ) || ! empty( $result['requests'] ) ) {
				return self::$checked[ $key ] = new WP_Error( 'mcp_gutenberg_native_invalid', 'Save blocked: content did not pass native Gutenberg validation.', array( 'status' => 422, 'validation' => $result ) );
			}
			return self::$checked[ $key ] = true;
		} catch ( Throwable $error ) {
			return new WP_Error( 'mcp_gutenberg_native_unavailable', 'Save blocked: ' . $error->getMessage(), array( 'status' => 503 ) );
		} finally {
			if ( is_string( $file ) && is_file( $file ) ) unlink( $file );
		}
	}

	/** Run only the bundled local workers; neither command nor input comes from HTTP parameters. */
	private static function run_process( array $command, ?array $environment = null ): array {
		$process = proc_open( $command,
			array( 0 => array( 'pipe', 'r' ), 1 => array( 'pipe', 'w' ), 2 => array( 'file', '/dev/null', 'w' ) ),
			$pipes, null, $environment
		);
		if ( ! is_resource( $process ) ) throw new RuntimeException( 'Could not start native editor validation.' );
		fclose( $pipes[0] );
		$output = stream_get_contents( $pipes[1], 1048576 );
		fclose( $pipes[1] );
		$exit = proc_close( $process );
		$result = json_decode( (string) $output, true );
		if ( 0 !== $exit || ! is_array( $result ) ) {
			throw new RuntimeException( 'Native editor ' . basename( $command[1] ) . ' failed (exit ' . $exit . '): ' . ( is_array( $result ) ? ( $result['error'] ?? 'incomplete response' ) : 'incomplete response' ) );
		}
		return $result;
	}

	/** Build input using the current writer and the installed native editor. */
	public static function build_input( string $content, WP_Post $post ): array {
		$post = clone $post;
		$post->post_content = $content;
		$names = array( 'post', 'current_screen', 'wp_scripts', 'wp_styles' );
		$before = array();
		foreach ( $names as $name ) {
			$before[ $name ] = array( array_key_exists( $name, $GLOBALS ), $GLOBALS[ $name ] ?? null );
		}
		try {
			require_once ABSPATH . 'wp-admin/includes/admin.php';
			set_current_screen( 'post' );
			get_current_screen()->post_type = $post->post_type;
			get_current_screen()->is_block_editor( true );
			$GLOBALS['post'] = $post;
			if ( isset( $GLOBALS['wp_styles'] ) ) {
				$GLOBALS['wp_styles'] = clone $GLOBALS['wp_styles'];
				foreach ( $GLOBALS['wp_styles']->registered as $name => $style ) {
					$GLOBALS['wp_styles']->registered[ $name ] = clone $style;
				}
			}
			$GLOBALS['wp_scripts'] = clone wp_scripts();
			foreach ( $GLOBALS['wp_scripts']->registered as $name => $script ) {
				$GLOBALS['wp_scripts']->registered[ $name ] = clone $script;
			}
			$GLOBALS['wp_scripts']->done = array();
			$GLOBALS['wp_scripts']->to_do = array();
			// WP-CLI can initialize the registry before the editor screen exists. Complete
			// it through core's own registration routine after establishing that screen.
			wp_default_scripts( wp_scripts() );

			// Use the same registration hooks and dependencies as the installed editor.
			ob_start();
			try {
				do_action( 'admin_enqueue_scripts', 'post.php' );
				do_action( 'enqueue_block_editor_assets' );
				wp_enqueue_script( 'wp-block-library' );
				block_editor_rest_api_preload(
					array( '/wp/v2/types?context=view', '/wp/v2/taxonomies?context=view', '/wp/v2/users/me', '/wp/v2/users/me?context=edit' ),
					new WP_Block_Editor_Context( array( 'post' => $post ) )
				);
				// Native asset data can be attached just before footer scripts print.
				do_action( 'admin_print_footer_scripts' );
			}
			finally { ob_end_clean(); }
			$scripts = wp_scripts();
			$scripts->done = array();
			$scripts->to_do = array();
			$handles = array( 'wp-block-library' );
			foreach ( WP_Block_Type_Registry::get_instance()->get_all_registered() as $type ) {
				// Block metadata can retain aliases that the native editor does not
				// enqueue. Load actual registrations; the runtime independently
				// requires every block used by this document to be registered in JS.
				foreach ( $type->editor_script_handles as $handle ) {
					if ( isset( $scripts->registered[ $handle ] ) ) $handles[] = $handle;
				}
			}
			$handles = array_values( array_unique( array_merge( $handles, $scripts->queue ) ) );

			$scripts->all_deps( $handles );
			$missing = array();
			$seen = array();
			$inspect = static function ( $handle ) use ( &$inspect, &$missing, &$seen, $scripts ) {
				if ( isset( $seen[ $handle ] ) ) return;
				$seen[ $handle ] = true;
				if ( ! isset( $scripts->registered[ $handle ] ) ) { $missing[] = $handle; return; }
				foreach ( $scripts->registered[ $handle ]->deps as $dependency ) $inspect( $dependency );
			};
			foreach ( $handles as $handle ) $inspect( $handle );
			if ( $missing ) {
				throw new RuntimeException( 'Missing native editor dependencies: ' . implode( ', ', $missing ) );
			}
			$assets = array();
			foreach ( $scripts->to_do as $handle ) {
				$registered = $scripts->registered[ $handle ];
				$local = null;
				$url = null;
				if ( $registered->src ) {
					$url = (string) $registered->src;
					if ( str_starts_with( $url, '//' ) ) $url = wp_parse_url( site_url(), PHP_URL_SCHEME ) . ':' . $url;
					elseif ( ! preg_match( '#^https?://#i', $url ) ) $url = rtrim( $scripts->base_url, '/' ) . '/' . ltrim( $url, '/' );
					$path = wp_parse_url( $url, PHP_URL_PATH );
					$content_path = (string) wp_parse_url( content_url(), PHP_URL_PATH );
					$site_path = (string) wp_parse_url( site_url(), PHP_URL_PATH );
					if ( '' !== $content_path && str_starts_with( (string) $path, rtrim( $content_path, '/' ) . '/' ) ) {
						$local = realpath( WP_CONTENT_DIR . substr( $path, strlen( rtrim( $content_path, '/' ) ) ) );
					} else {
						$relative = '' !== $site_path && str_starts_with( (string) $path, rtrim( $site_path, '/' ) . '/' ) ? substr( $path, strlen( rtrim( $site_path, '/' ) ) ) : $path;
						$local = realpath( ABSPATH . ltrim( (string) $relative, '/' ) );
					}
					if ( false === $local || ! ( str_starts_with( $local, realpath( ABSPATH ) . '/' ) || str_starts_with( $local, realpath( WP_CONTENT_DIR ) . '/' ) ) || ! is_file( $local ) ) {
						throw new RuntimeException( 'Editor script is not an installed local file: ' . $handle );
					}
				}
				$assets[] = array(
					'handle' => $handle,
					'path' => $local,
					'url' => $url,
					'translations' => $scripts->print_translations( $handle, false ) ?: '',
					'data' => $scripts->get_data( $handle, 'data' ) ?: '',
					'before' => $scripts->get_data( $handle, 'before' ) ?: array(),
					'after' => $scripts->get_data( $handle, 'after' ) ?: array(),
				);
			}

			return array(
				'content' => $content,
				'roots' => array( realpath( ABSPATH ), realpath( WP_CONTENT_DIR ) ),
				'chrome' => defined( 'MCP_GUTENBERG_CHROME_BINARY' ) ? MCP_GUTENBERG_CHROME_BINARY : 'google-chrome',
				'document_url' => admin_url( 'post.php' ),
				'locations' => array(
					array( 'url' => trailingslashit( content_url() ), 'path' => realpath( WP_CONTENT_DIR ) ),
					array( 'url' => trailingslashit( site_url() ), 'path' => realpath( ABSPATH ) ),
				),
				'blocks' => get_block_editor_server_block_settings(),
				'assets' => $assets,
			);
		} finally {
			foreach ( $before as $name => $state ) {
				if ( $state[0] ) { $GLOBALS[ $name ] = $state[1]; }
				else { unset( $GLOBALS[ $name ] ); }
			}
		}
	}
}
