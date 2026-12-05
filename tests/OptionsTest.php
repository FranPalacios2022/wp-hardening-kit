<?php

namespace WPHK\Tests;

use PHPUnit\Framework\TestCase;
use WPHK\Options;

final class OptionsTest extends TestCase {

	protected function setUp(): void {
		wphk_reset();
	}

	public function test_every_feature_is_on_by_default(): void {
		$all = ( new Options() )->all();

		$this->assertSame( array_keys( Options::defaults() ), array_keys( $all ) );
		$this->assertNotContains( false, $all );
	}

	public function test_saved_values_override_defaults_and_unknown_keys_are_ignored(): void {
		$GLOBALS['wphk_test']['options'][ Options::OPTION ] = array(
			'disable_xmlrpc' => false,
			'not_a_feature'  => true,
		);

		$options = new Options();

		$this->assertFalse( $options->enabled( 'disable_xmlrpc' ) );
		$this->assertTrue( $options->enabled( 'hide_version' ) );
		$this->assertArrayNotHasKey( 'not_a_feature', $options->all() );
	}

	public function test_corrupt_option_falls_back_to_defaults(): void {
		$GLOBALS['wphk_test']['options'][ Options::OPTION ] = 'garbage';

		$this->assertSame( Options::defaults(), ( new Options() )->all() );
	}

	public function test_sanitize_turns_missing_checkboxes_off(): void {
		$clean = Options::sanitize( array( 'hide_version' => '1', 'evil' => '<script>' ) );

		$this->assertTrue( $clean['hide_version'] );
		$this->assertFalse( $clean['disable_xmlrpc'] );
		$this->assertArrayNotHasKey( 'evil', $clean );
	}

	public function test_sanitize_rejects_non_array_input(): void {
		$this->assertNotContains( true, Options::sanitize( 'on' ) );
	}

	public function test_every_feature_has_a_label(): void {
		$this->assertSame( array_keys( Options::defaults() ), array_keys( Options::features() ) );
	}
}
