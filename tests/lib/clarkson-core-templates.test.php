<?php

use Clarkson_Core\Templates;

class ClarksonCoreTemplatesTest extends \WP_Mock\Tools\TestCase {
	public function setUp():void {
		\WP_Mock::setUp();
	}

	public function tearDown():void {
		\WP_Mock::tearDown();
	}

	public function test_can_get_instance() {
		\WP_Mock::userFunction( 'get_template_directory', '/tmp/wp-content/themes/theme/' );
		\WP_Mock::userFunction( 'get_stylesheet_directory', '/tmp/wp-content/themes/child-theme/' );
		\WP_Mock::userFunction( 'get_bloginfo' )->with( 'version' )->andReturn( '4.7' );
		$cc_templates = Templates::get_instance();
		$this->assertInstanceOf( Templates::class, $cc_templates );
		return $cc_templates;
	}

	public function test_cache_directory_writability() {
		$directory = sys_get_temp_dir() . '/clarkson-twig-cache-' . uniqid();
		mkdir( $directory, 0700 );
		$file = $directory . '/file';
		touch( $file );

		$method = new \ReflectionMethod( Templates::class, 'is_cache_dir_writable' );
		$method->setAccessible( true );
		$templates = ( new \ReflectionClass( Templates::class ) )->newInstanceWithoutConstructor();

		try {
			$this->assertTrue( $method->invoke( $templates, $directory . '/' ) );
			$this->assertTrue( $method->invoke( $templates, $directory . '/missing/child/' ) );
			$this->assertFalse( $method->invoke( $templates, $file . '/child/' ) );

			chmod( $directory, 0500 );
			clearstatcache();
			$this->assertFalse( $method->invoke( $templates, $directory . '/' ) );
			$this->assertFalse( $method->invoke( $templates, $directory . '/missing/child/' ) );
		} finally {
			chmod( $directory, 0700 );
			unlink( $file );
			rmdir( $directory );
		}
	}
}
