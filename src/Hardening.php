<?php
/**
 * The hardening rules themselves.
 *
 * @package WPHK
 */

namespace WPHK;

/**
 * Registers only the hooks for the features that are enabled.
 */
final class Hardening {

	/**
	 * Capabilities removed when the file editor is disabled.
	 */
	const FILE_EDIT_CAPS = array( 'edit_files', 'edit_plugins', 'edit_themes' );

	/**
	 * Plugin options.
	 *
	 * @var Options
	 */
	private $options;

	/**
	 * Constructor.
	 *
	 * @param Options $options Plugin options.
	 */
	public function __construct( Options $options ) {
		$this->options = $options;
	}

	/**
	 * Hook every enabled feature into WordPress.
	 */
	public function register(): void {
		if ( $this->options->enabled( 'hide_version' ) ) {
			remove_action( 'wp_head', 'wp_generator' );
			add_filter( 'the_generator', '__return_empty_string' );
			add_filter( 'style_loader_src', array( $this, 'strip_core_version' ), 20 );
			add_filter( 'script_loader_src', array( $this, 'strip_core_version' ), 20 );
		}

		if ( $this->options->enabled( 'disable_xmlrpc' ) ) {
			add_filter( 'xmlrpc_enabled', '__return_false' );
			add_filter( 'xmlrpc_methods', array( $this, 'remove_pingback_methods' ) );
			add_filter( 'wp_headers', array( $this, 'remove_pingback_header' ) );
			remove_action( 'wp_head', 'rsd_link' );
		}

		if ( $this->options->enabled( 'block_user_enum' ) ) {
			add_action( 'template_redirect', array( $this, 'block_author_scan' ), 1 );
			add_filter( 'rest_pre_dispatch', array( $this, 'restrict_users_endpoint' ), 10, 3 );
			add_filter( 'wp_sitemaps_add_provider', array( $this, 'remove_users_sitemap' ), 10, 2 );
		}

		if ( $this->options->enabled( 'security_headers' ) ) {
			add_action( 'send_headers', array( $this, 'send_security_headers' ) );
		}

		if ( $this->options->enabled( 'generic_login_errors' ) ) {
			add_filter( 'login_errors', array( $this, 'generic_login_error' ) );
		}

		if ( $this->options->enabled( 'disable_file_edit' ) ) {
			add_filter( 'map_meta_cap', array( $this, 'deny_file_edit_caps' ), 10, 2 );
		}
	}

	/**
	 * Remove ?ver= from an asset URL only when it equals the WordPress core
	 * version, so plugin and theme cache busting keeps working.
	 *
	 * @param string|false $src Asset URL.
	 * @return string|false
	 */
	public function strip_core_version( $src ) {
		if ( ! is_string( $src ) || false === strpos( $src, 'ver=' ) ) {
			return $src;
		}

		$query = wp_parse_url( $src, PHP_URL_QUERY );
		if ( ! is_string( $query ) ) {
			return $src;
		}

		parse_str( $query, $args );

		if ( isset( $args['ver'] ) && get_bloginfo( 'version' ) === $args['ver'] ) {
			return remove_query_arg( 'ver', $src );
		}

		return $src;
	}

	/**
	 * Drop the pingback methods from the XML-RPC server.
	 *
	 * @param array<string, mixed> $methods XML-RPC methods.
	 * @return array<string, mixed>
	 */
	public function remove_pingback_methods( array $methods ): array {
		unset( $methods['pingback.ping'], $methods['pingback.extensions.getPingbacks'] );

		return $methods;
	}

	/**
	 * Stop advertising xmlrpc.php in the X-Pingback header.
	 *
	 * @param array<string, string> $headers Response headers.
	 * @return array<string, string>
	 */
	public function remove_pingback_header( array $headers ): array {
		unset( $headers['X-Pingback'] );

		return $headers;
	}

	/**
	 * Whether a front-end request is an anonymous ?author=N scan.
	 *
	 * @param array<string, mixed> $query     Query-string parameters.
	 * @param bool                 $logged_in Whether the visitor is logged in.
	 */
	public static function is_author_scan( array $query, bool $logged_in ): bool {
		if ( $logged_in || ! isset( $query['author'] ) ) {
			return false;
		}

		return is_scalar( $query['author'] ) && '' !== (string) $query['author'];
	}

	/**
	 * Redirect anonymous ?author=N requests to the home page before WordPress
	 * redirects them to /author/username/ and leaks the login name.
	 */
	public function block_author_scan(): void {
		if ( is_admin() ) {
			return;
		}

		// Read-only check of the query string; nothing is saved.
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( self::is_author_scan( wp_unslash( $_GET ), is_user_logged_in() ) ) {
			wp_safe_redirect( home_url( '/' ), 301 );
			exit;
		}
	}

	/**
	 * Refuse /wp/v2/users for visitors who are not logged in. Logged-in users
	 * keep access, so the block editor's author list still works.
	 *
	 * @param mixed            $result  Response to short-circuit with, or null.
	 * @param \WP_REST_Server  $server  REST server.
	 * @param \WP_REST_Request $request Current request.
	 * @return mixed
	 */
	public function restrict_users_endpoint( $result, $server, $request ) {
		if ( null !== $result || is_user_logged_in() ) {
			return $result;
		}

		if ( preg_match( '#^/wp/v2/users(/|$)#', (string) $request->get_route() ) ) {
			return new \WP_Error(
				'rest_user_cannot_view',
				__( 'Sorry, you are not allowed to list users.', 'wp-hardening-kit' ),
				array( 'status' => 401 )
			);
		}

		return $result;
	}

	/**
	 * Remove the users provider from the core XML sitemap.
	 *
	 * @param mixed  $provider Sitemap provider.
	 * @param string $name     Provider name.
	 * @return mixed
	 */
	public function remove_users_sitemap( $provider, $name ) {
		return 'users' === $name ? false : $provider;
	}

	/**
	 * Headers sent on every front-end and admin response.
	 *
	 * @return array<string, string>
	 */
	public function security_headers(): array {
		$headers = array(
			'X-Content-Type-Options' => 'nosniff',
			'X-Frame-Options'        => 'SAMEORIGIN',
			'Referrer-Policy'        => 'strict-origin-when-cross-origin',
			'Permissions-Policy'     => 'camera=(), microphone=(), geolocation=()',
		);

		/**
		 * Filter the security headers before they are sent.
		 *
		 * @param array<string, string> $headers Header name => value.
		 */
		return (array) apply_filters( 'wphk_security_headers', $headers );
	}

	/**
	 * Send the security headers.
	 */
	public function send_security_headers(): void {
		if ( headers_sent() ) {
			return;
		}

		foreach ( $this->security_headers() as $name => $value ) {
			header( sprintf( '%s: %s', $name, $value ) );
		}
	}

	/**
	 * One message for every failed login, so attackers can't tell whether a
	 * username exists.
	 *
	 * @return string
	 */
	public function generic_login_error(): string {
		return __( '<strong>Error:</strong> The username or password is incorrect.', 'wp-hardening-kit' );
	}

	/**
	 * Deny the capabilities behind the theme and plugin file editors.
	 *
	 * @param string[] $caps Primitive capabilities required.
	 * @param string   $cap  Capability being checked.
	 * @return string[]
	 */
	public function deny_file_edit_caps( array $caps, string $cap ): array {
		if ( in_array( $cap, self::FILE_EDIT_CAPS, true ) ) {
			return array( 'do_not_allow' );
		}

		return $caps;
	}
}
