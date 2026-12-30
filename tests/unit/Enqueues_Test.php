<?php

declare( strict_types = 1 );

namespace OPN\OldPostNotice\Tests\Unit;

use Brain\Monkey\Functions;
use DateTimeImmutable;
use DateTimeZone;
use OPN\OldPostNotice\Enqueues;

/**
 * Enqueues unit tests.
 *
 * @since 2.3.0
 */
class Enqueues_Test extends Test_Case {

	/**
	 * Admin assets are not loaded outside the settings page.
	 *
	 * @return void
	 */
	public function test_enqueue_admin_assets_skips_other_hooks(): void {
		Functions\expect( 'wp_enqueue_style' )->never();
		Functions\expect( 'wp_enqueue_script' )->never();

		$enqueues = new Enqueues();
		$enqueues->enqueue_admin_assets( 'index.php' );
	}

	/**
	 * Admin assets load on the Old Post Notice settings page.
	 *
	 * @return void
	 */
	public function test_enqueue_admin_assets_loads_on_settings_page(): void {
		$asset_file = OLD_POST_NOTICE_PLUGIN_DIR_PATH . 'assets/admin.asset.php';
		$asset      = file_exists( $asset_file )
			? require $asset_file
			: array(
				'dependencies' => array(),
				'version'      => OLD_POST_NOTICE_PLUGIN_VERSION,
			);
		Functions\expect( 'wp_enqueue_style' )
			->once()
			->with( 'wp-components' );
		Functions\expect( 'wp_enqueue_script' )
			->once()
			->with(
				'old-post-notice-admin',
				OLD_POST_NOTICE_PLUGIN_DIR_URL . 'assets/admin.js',
				$asset['dependencies'],
				$asset['version'],
				true
			);
		Functions\expect( 'wp_set_script_translations' )
			->once()
			->with(
				'old-post-notice-admin',
				'old-post-notice',
				OLD_POST_NOTICE_PLUGIN_DIR_PATH . 'i18n/languages'
			);
		Functions\expect( 'wp_enqueue_style' )
			->once()
			->with(
				'old-post-notice-admin',
				OLD_POST_NOTICE_PLUGIN_DIR_URL . 'assets/admin.css',
				array( 'wp-components' ),
				$asset['version']
			);

		$enqueues = new Enqueues();
		$enqueues->enqueue_admin_assets( 'settings_page_old-post-notice' );
	}

	/**
	 * Public CSS is skipped when not viewing a singular item.
	 *
	 * @return void
	 */
	public function test_enqueue_public_assets_skips_when_not_singular(): void {
		Functions\when( 'is_singular' )->justReturn( false );
		Functions\expect( 'wp_enqueue_style' )->never();

		$enqueues = new Enqueues();
		$enqueues->enqueue_public_assets();
	}

	/**
	 * Public CSS is skipped when the notice is disabled.
	 *
	 * @return void
	 */
	public function test_enqueue_public_assets_skips_when_disabled(): void {
		Functions\when( 'is_singular' )->justReturn( true );
		Functions\when( 'esc_html__' )->returnArg( 1 );
		Functions\when( 'get_option' )->justReturn(
			array(
				'enable'     => false,
				'styling'    => 'default',
				'post_types' => array( 'post' ),
			)
		);
		Functions\when( 'get_post_type' )->justReturn( 'post' );
		Functions\expect( 'wp_enqueue_style' )->never();

		$enqueues = new Enqueues();
		$enqueues->enqueue_public_assets();
	}

	/**
	 * Public CSS is skipped when styling is none.
	 *
	 * @return void
	 */
	public function test_enqueue_public_assets_skips_when_styling_none(): void {
		Functions\when( 'is_singular' )->justReturn( true );
		Functions\when( 'esc_html__' )->returnArg( 1 );
		Functions\when( 'get_option' )->justReturn(
			array(
				'enable'     => true,
				'styling'    => 'none',
				'post_types' => array( 'post' ),
			)
		);
		Functions\when( 'get_post_type' )->justReturn( 'post' );
		Functions\expect( 'wp_enqueue_style' )->never();

		$enqueues = new Enqueues();
		$enqueues->enqueue_public_assets();
	}

	/**
	 * Public CSS is skipped when the current post type is not selected.
	 *
	 * @return void
	 */
	public function test_enqueue_public_assets_skips_when_post_type_not_selected(): void {
		Functions\when( 'is_singular' )->justReturn( true );
		Functions\when( 'esc_html__' )->returnArg( 1 );
		Functions\when( 'get_option' )->justReturn(
			array(
				'enable'     => true,
				'styling'    => 'default',
				'post_types' => array( 'post' ),
			)
		);
		Functions\when( 'get_post_type' )->justReturn( 'page' );
		Functions\expect( 'wp_enqueue_style' )->never();

		$enqueues = new Enqueues();
		$enqueues->enqueue_public_assets();
	}

	/**
	 * Public CSS loads when enabled with default styling on a selected singular type.
	 *
	 * @return void
	 */
	public function test_enqueue_public_assets_loads_when_enabled_with_default_styling(): void {
		$asset_file = OLD_POST_NOTICE_PLUGIN_DIR_PATH . 'assets/public.asset.php';
		$asset      = file_exists( $asset_file )
			? require $asset_file
			: array(
				'dependencies' => array(),
				'version'      => OLD_POST_NOTICE_PLUGIN_VERSION,
			);

		Functions\when( 'is_singular' )->justReturn( true );
		Functions\when( 'esc_html__' )->returnArg( 1 );
		Functions\when( 'get_option' )->justReturn(
			array(
				'enable'     => true,
				'styling'    => 'default',
				'post_types' => array( 'post' ),
			)
		);
		Functions\when( 'get_post_type' )->justReturn( 'post' );
		Functions\when( 'get_post' )->justReturn( new \stdClass() );
		Functions\when( 'get_the_date' )->justReturn( '2020-01-01' );
		Functions\when( 'wp_timezone' )->justReturn( new DateTimeZone( 'UTC' ) );
		Functions\when( 'current_datetime' )->justReturn( new DateTimeImmutable( '2026-12-29 12:00:00', new DateTimeZone( 'UTC' ) ) );
		Functions\expect( 'wp_enqueue_style' )
			->once()
			->with(
				'old-post-notice-public',
				OLD_POST_NOTICE_PLUGIN_DIR_URL . 'assets/public.css',
				array(),
				$asset['version']
			);

		$enqueues = new Enqueues();
		$enqueues->enqueue_public_assets();
	}

	/**
	 * Public CSS is skipped when the current post is not old enough.
	 *
	 * @return void
	 */
	public function test_enqueue_public_assets_skips_when_post_not_old_enough(): void {
		Functions\when( 'is_singular' )->justReturn( true );
		Functions\when( 'esc_html__' )->returnArg( 1 );
		Functions\when( 'get_option' )->justReturn(
			array(
				'enable'     => true,
				'styling'    => 'default',
				'post_types' => array( 'post' ),
			)
		);
		Functions\when( 'get_post_type' )->justReturn( 'post' );
		Functions\when( 'get_the_date' )->justReturn( '2026-12-29' );
		Functions\when( 'wp_timezone' )->justReturn( new DateTimeZone( 'UTC' ) );
		Functions\when( 'current_datetime' )->justReturn( new DateTimeImmutable( '2026-12-29 12:00:00', new DateTimeZone( 'UTC' ) ) );
		Functions\expect( 'wp_enqueue_style' )->never();

		$enqueues = new Enqueues();
		$enqueues->enqueue_public_assets();
	}
}
