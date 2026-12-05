<?php
/**
 * Stores which hardening features are enabled.
 *
 * @package WPHK
 */

namespace WPHK;

/**
 * Reads and sanitizes the plugin option. Every feature is a boolean flag.
 */
final class Options {

	const OPTION = 'wphk_options';

	/**
	 * Default state: every protection on.
	 *
	 * @return array<string, bool>
	 */
	public static function defaults(): array {
		return array(
			'hide_version'         => true,
			'disable_xmlrpc'       => true,
			'block_user_enum'      => true,
			'security_headers'     => true,
			'generic_login_errors' => true,
			'disable_file_edit'    => true,
		);
	}

	/**
	 * Labels and descriptions shown on the settings page.
	 *
	 * @return array<string, array{label: string, description: string}>
	 */
	public static function features(): array {
		return array(
			'hide_version'         => array(
				'label'       => __( 'Hide WordPress version', 'wp-hardening-kit' ),
				'description' => __( 'Removes the generator meta tag and the core version from asset URLs.', 'wp-hardening-kit' ),
			),
			'disable_xmlrpc'       => array(
				'label'       => __( 'Disable XML-RPC', 'wp-hardening-kit' ),
				'description' => __( 'Turns off xmlrpc.php methods and pingbacks, a common brute-force and DDoS vector.', 'wp-hardening-kit' ),
			),
			'block_user_enum'      => array(
				'label'       => __( 'Block user enumeration', 'wp-hardening-kit' ),
				'description' => __( 'Blocks ?author=N scans, the public REST users endpoint and the users sitemap for visitors.', 'wp-hardening-kit' ),
			),
			'security_headers'     => array(
				'label'       => __( 'Send security headers', 'wp-hardening-kit' ),
				'description' => __( 'Adds X-Content-Type-Options, X-Frame-Options, Referrer-Policy and Permissions-Policy.', 'wp-hardening-kit' ),
			),
			'generic_login_errors' => array(
				'label'       => __( 'Generic login errors', 'wp-hardening-kit' ),
				'description' => __( 'Shows the same message for a wrong username or a wrong password.', 'wp-hardening-kit' ),
			),
			'disable_file_edit'    => array(
				'label'       => __( 'Disable file editor', 'wp-hardening-kit' ),
				'description' => __( 'Removes the theme and plugin file editors from wp-admin for every user.', 'wp-hardening-kit' ),
			),
		);
	}

	/**
	 * Saved values merged over the defaults. Unknown keys are ignored.
	 *
	 * @return array<string, bool>
	 */
	public function all(): array {
		$saved = get_option( self::OPTION, array() );

		if ( ! is_array( $saved ) ) {
			$saved = array();
		}

		$saved = array_map( 'boolval', array_intersect_key( $saved, self::defaults() ) );

		return array_merge( self::defaults(), $saved );
	}

	/**
	 * Whether a feature is enabled.
	 *
	 * @param string $feature Feature key.
	 */
	public function enabled( string $feature ): bool {
		$all = $this->all();

		return ! empty( $all[ $feature ] );
	}

	/**
	 * Sanitize callback for register_setting(). A checkbox that was not sent is off.
	 *
	 * @param mixed $input Raw form input.
	 * @return array<string, bool>
	 */
	public static function sanitize( $input ): array {
		$clean = array();

		foreach ( array_keys( self::defaults() ) as $key ) {
			$clean[ $key ] = is_array( $input ) && ! empty( $input[ $key ] );
		}

		return $clean;
	}
}
