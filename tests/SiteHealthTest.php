<?php

namespace WPHK\Tests;

use PHPUnit\Framework\TestCase;
use WPHK\SiteHealth;

final class SiteHealthTest extends TestCase {

	protected function setUp(): void {
		wphk_reset();
	}

	public function test_registers_a_direct_test(): void {
		$tests = ( new SiteHealth() )->add_tests( array( 'direct' => array() ) );

		$this->assertArrayHasKey( 'wphk_admin_username', $tests['direct'] );
	}

	public function test_admin_username_is_flagged(): void {
		$GLOBALS['wphk_test']['users'] = array( 'admin' );

		$this->assertSame( 'recommended', ( new SiteHealth() )->test_admin_username()['status'] );
	}

	public function test_passes_without_admin_username(): void {
		$GLOBALS['wphk_test']['users'] = array( 'francisco' );

		$this->assertSame( 'good', ( new SiteHealth() )->test_admin_username()['status'] );
	}
}
