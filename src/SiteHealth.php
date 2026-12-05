<?php
/**
 * Extra checks in Tools → Site Health.
 *
 * @package WPHK
 */

namespace WPHK;

/**
 * Adds a Site Health test for the default "admin" username.
 */
final class SiteHealth {

	/**
	 * Register the test.
	 */
	public function register(): void {
		add_filter( 'site_status_tests', array( $this, 'add_tests' ) );
	}

	/**
	 * Add the plugin's tests to Site Health.
	 *
	 * @param array<string, mixed> $tests Site Health tests.
	 * @return array<string, mixed>
	 */
	public function add_tests( array $tests ): array {
		$tests['direct']['wphk_admin_username'] = array(
			'label' => __( 'Default admin username', 'wp-hardening-kit' ),
			'test'  => array( $this, 'test_admin_username' ),
		);

		return $tests;
	}

	/**
	 * Flag a user called "admin", the first name brute-force bots try.
	 *
	 * @return array<string, mixed>
	 */
	public function test_admin_username(): array {
		$exists = (bool) username_exists( 'admin' );

		return array(
			'label'       => $exists
				? __( 'A user named "admin" exists', 'wp-hardening-kit' )
				: __( 'No user is named "admin"', 'wp-hardening-kit' ),
			'status'      => $exists ? 'recommended' : 'good',
			'badge'       => array(
				'label' => __( 'Security', 'wp-hardening-kit' ),
				'color' => 'blue',
			),
			'description' => '<p>' . esc_html__( 'Brute-force bots try the username "admin" first. Create a new administrator with another name, move the content to it and delete "admin".', 'wp-hardening-kit' ) . '</p>',
			'actions'     => '',
			'test'        => 'wphk_admin_username',
		);
	}
}
