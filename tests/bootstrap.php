<?php
/**
 * Unit tests run without a WordPress install. The few WordPress functions the
 * plugin calls are replaced by the small stubs below, which record hooks and
 * read state from $GLOBALS['wphk_test'] so each test can set it up.
 */

require dirname( __DIR__ ) . '/vendor/autoload.php';

define( 'ABSPATH', __DIR__ . '/' );

/**
 * Reset the fake WordPress state.
 */
function wphk_reset(): void {
	$GLOBALS['wphk_test'] = array(
		'options'   => array(),
		'hooks'     => array(),
		'removed'   => array(),
		'logged_in' => false,
		'users'     => array(),
		'version'   => '6.6.2',
	);
}
wphk_reset();

function add_filter( $hook, $callback, $priority = 10, $args = 1 ) {
	$GLOBALS['wphk_test']['hooks'][ $hook ][] = $callback;
	return true;
}

function add_action( $hook, $callback, $priority = 10, $args = 1 ) {
	return add_filter( $hook, $callback, $priority, $args );
}

function remove_action( $hook, $callback, $priority = 10 ) {
	$GLOBALS['wphk_test']['removed'][ $hook ][] = $callback;
	return true;
}

function apply_filters( $hook, $value, ...$args ) {
	foreach ( $GLOBALS['wphk_test']['hooks'][ $hook ] ?? array() as $callback ) {
		$value = $callback( $value, ...$args );
	}
	return $value;
}

function get_option( $name, $default = false ) {
	return array_key_exists( $name, $GLOBALS['wphk_test']['options'] ) ? $GLOBALS['wphk_test']['options'][ $name ] : $default;
}

function get_bloginfo( $show = '' ) {
	return 'version' === $show ? $GLOBALS['wphk_test']['version'] : '';
}

function is_user_logged_in() {
	return $GLOBALS['wphk_test']['logged_in'];
}

function username_exists( $username ) {
	return in_array( $username, $GLOBALS['wphk_test']['users'], true ) ? 1 : false;
}

function wp_parse_url( $url, $component = -1 ) {
	return parse_url( $url, $component );
}

function remove_query_arg( $key, $url ) {
	$parts = explode( '?', $url, 2 );
	if ( ! isset( $parts[1] ) ) {
		return $url;
	}
	parse_str( $parts[1], $args );
	unset( $args[ $key ] );
	return $parts[0] . ( $args ? '?' . http_build_query( $args ) : '' );
}

function __( $text, $domain = 'default' ) {
	return $text;
}

function esc_html__( $text, $domain = 'default' ) {
	return htmlspecialchars( $text, ENT_QUOTES );
}

if ( ! class_exists( 'WP_Error' ) ) {
	/**
	 * Minimal stand-in for WP_Error.
	 */
	class WP_Error {
		public $code;
		public $message;
		public $data;

		public function __construct( $code = '', $message = '', $data = '' ) {
			$this->code    = $code;
			$this->message = $message;
			$this->data    = $data;
		}
	}
}
