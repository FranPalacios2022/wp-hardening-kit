<?php

namespace WPHK\Tests;

use PHPUnit\Framework\TestCase;
use WPHK\Hardening;
use WPHK\Options;

final class HardeningTest extends TestCase {

	protected function setUp(): void {
		wphk_reset();
	}

	private function hardening(): Hardening {
		return new Hardening( new Options() );
	}

	public function test_register_hooks_every_feature_by_default(): void {
		$this->hardening()->register();
		$hooks = $GLOBALS['wphk_test']['hooks'];

		foreach ( array( 'the_generator', 'xmlrpc_enabled', 'rest_pre_dispatch', 'send_headers', 'login_errors', 'map_meta_cap', 'template_redirect' ) as $hook ) {
			$this->assertArrayHasKey( $hook, $hooks, "Missing hook: $hook" );
		}
		$this->assertContains( 'wp_generator', $GLOBALS['wphk_test']['removed']['wp_head'] );
	}

	public function test_disabled_feature_registers_no_hooks(): void {
		$GLOBALS['wphk_test']['options'][ Options::OPTION ] = array( 'disable_xmlrpc' => false );

		$this->hardening()->register();

		$this->assertArrayNotHasKey( 'xmlrpc_enabled', $GLOBALS['wphk_test']['hooks'] );
		$this->assertArrayHasKey( 'login_errors', $GLOBALS['wphk_test']['hooks'] );
	}

	public function test_strips_only_the_core_version(): void {
		$h = $this->hardening();

		$this->assertSame( 'https://example.com/wp-includes/js/jquery.js', $h->strip_core_version( 'https://example.com/wp-includes/js/jquery.js?ver=6.6.2' ) );
		$this->assertSame( 'https://example.com/plugin.css?ver=3.1.0', $h->strip_core_version( 'https://example.com/plugin.css?ver=3.1.0' ) );
		$this->assertSame( 'https://example.com/a.js?x=1', $h->strip_core_version( 'https://example.com/a.js?x=1&ver=6.6.2' ) );
		$this->assertSame( 'https://example.com/a.js', $h->strip_core_version( 'https://example.com/a.js' ) );
		$this->assertFalse( $h->strip_core_version( false ) );
	}

	public function test_removes_pingback_methods_and_header(): void {
		$h = $this->hardening();

		$methods = $h->remove_pingback_methods(
			array(
				'pingback.ping'                    => 'cb',
				'pingback.extensions.getPingbacks' => 'cb',
				'wp.getPosts'                      => 'cb',
			)
		);
		$this->assertSame( array( 'wp.getPosts' => 'cb' ), $methods );

		$headers = $h->remove_pingback_header( array( 'X-Pingback' => 'https://example.com/xmlrpc.php', 'Content-Type' => 'text/html' ) );
		$this->assertSame( array( 'Content-Type' => 'text/html' ), $headers );
	}

	/**
	 * @dataProvider author_scan_cases
	 */
	public function test_detects_anonymous_author_scans( array $query, bool $logged_in, bool $expected ): void {
		$this->assertSame( $expected, Hardening::is_author_scan( $query, $logged_in ) );
	}

	public static function author_scan_cases(): array {
		return array(
			'anonymous ?author=1'   => array( array( 'author' => '1' ), false, true ),
			'logged-in ?author=1'   => array( array( 'author' => '1' ), true, false ),
			'no author param'       => array( array( 'p' => '5' ), false, false ),
			'empty author param'    => array( array( 'author' => '' ), false, false ),
			'array author param'    => array( array( 'author' => array( '1' ) ), false, false ),
		);
	}

	public function test_users_endpoint_is_blocked_for_visitors_only(): void {
		$h       = $this->hardening();
		$request = new FakeRequest( '/wp/v2/users' );

		$this->assertInstanceOf( \WP_Error::class, $h->restrict_users_endpoint( null, null, $request ) );
		$this->assertInstanceOf( \WP_Error::class, $h->restrict_users_endpoint( null, null, new FakeRequest( '/wp/v2/users/1' ) ) );
		$this->assertNull( $h->restrict_users_endpoint( null, null, new FakeRequest( '/wp/v2/posts' ) ) );
		$this->assertNull( $h->restrict_users_endpoint( null, null, new FakeRequest( '/wp/v2/users-extra' ) ) );

		$GLOBALS['wphk_test']['logged_in'] = true;
		$this->assertNull( $h->restrict_users_endpoint( null, null, $request ) );
	}

	public function test_users_sitemap_is_removed(): void {
		$h = $this->hardening();

		$this->assertFalse( $h->remove_users_sitemap( 'provider', 'users' ) );
		$this->assertSame( 'provider', $h->remove_users_sitemap( 'provider', 'posts' ) );
	}

	public function test_security_headers_can_be_filtered(): void {
		add_filter(
			'wphk_security_headers',
			static function ( $headers ) {
				unset( $headers['X-Frame-Options'] );
				return $headers;
			}
		);

		$headers = $this->hardening()->security_headers();

		$this->assertSame( 'nosniff', $headers['X-Content-Type-Options'] );
		$this->assertArrayNotHasKey( 'X-Frame-Options', $headers );
	}

	public function test_login_error_does_not_reveal_which_field_failed(): void {
		$message = $this->hardening()->generic_login_error();

		$this->assertStringContainsString( 'username or password', $message );
	}

	public function test_file_edit_capabilities_are_denied(): void {
		$h = $this->hardening();

		$this->assertSame( array( 'do_not_allow' ), $h->deny_file_edit_caps( array( 'manage_options' ), 'edit_plugins' ) );
		$this->assertSame( array( 'do_not_allow' ), $h->deny_file_edit_caps( array( 'manage_options' ), 'edit_themes' ) );
		$this->assertSame( array( 'edit_posts' ), $h->deny_file_edit_caps( array( 'edit_posts' ), 'edit_posts' ) );
	}
}

/**
 * Just enough of WP_REST_Request for the endpoint test.
 */
final class FakeRequest {
	private $route;

	public function __construct( string $route ) {
		$this->route = $route;
	}

	public function get_route(): string {
		return $this->route;
	}
}
