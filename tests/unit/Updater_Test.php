<?php

declare( strict_types = 1 );

namespace OPN\OldPostNotice\Tests\Unit;

use Brain\Monkey\Functions;
use OPN\OldPostNotice\Lifecycle\Updater;

/**
 * Updater unit tests.
 *
 * @since 2.3.0
 */
class Updater_Test extends Test_Case {

	/**
	 * Upgrading to 2.3.0 removes retired dashboard settings keys.
	 *
	 * @return void
	 */
	public function test_update_removes_dashboard_settings_for_2_3_0(): void {
		$saved_settings = array(
			'enable'                 => '1',
			'notice'                 => 'Old notice',
			'days'                   => '365',
			'dashboard_page'         => '1',
			'dashboard_widget'       => '1',
			'dashboard_widget_posts' => '5',
			'widget_dashboard'       => '1',
		);

		Functions\when( 'get_option' )->alias(
			static function ( $option ) use ( $saved_settings ) {
				if ( 'old_post_notice_version' === $option ) {
					return '2.2.2';
				}

				if ( 'old_post_notice_settings' === $option ) {
					return $saved_settings;
				}

				return false;
			}
		);

		Functions\expect( 'update_option' )
			->once()
			->with(
				'old_post_notice_settings',
				array(
					'enable'     => '1',
					'notice'     => 'Old notice',
					'days'       => '365',
					'post_types' => array( 'post' ),
				)
			)
			->andReturn( true );

		Functions\expect( 'update_option' )
			->once()
			->with(
				'old_post_notice_settings',
				array(
					'enable'     => true,
					'notice'     => 'Old notice',
					'days'       => 365,
					'post_types' => array( 'post' ),
				)
			)
			->andReturn( true );

		Functions\expect( 'update_option' )
			->once()
			->with( 'old_post_notice_version', OLD_POST_NOTICE_PLUGIN_VERSION )
			->andReturn( true );

		Updater::update();
	}

	/**
	 * Matching versions still refresh the stored version option.
	 *
	 * @return void
	 */
	public function test_update_always_writes_current_version(): void {
		Functions\when( 'get_option' )->alias(
			static function ( $option ) {
				if ( 'old_post_notice_version' === $option ) {
					return OLD_POST_NOTICE_PLUGIN_VERSION;
				}

				return array();
			}
		);

		Functions\expect( 'update_option' )
			->once()
			->with( 'old_post_notice_version', OLD_POST_NOTICE_PLUGIN_VERSION )
			->andReturn( true );

		Updater::update();
	}

	/**
	 * Upgrading to 2.4.0 stores enable as a boolean and days as an integer.
	 *
	 * @return void
	 */
	public function test_update_normalizes_setting_types_for_2_4_0(): void {
		$saved_settings = array(
			'enable'     => '0',
			'notice'     => 'Old notice',
			'days'       => '90',
			'post_types' => array( 'post' ),
		);

		Functions\when( 'get_option' )->alias(
			static function ( $option ) use ( $saved_settings ) {
				if ( 'old_post_notice_version' === $option ) {
					return '2.3.1';
				}

				if ( 'old_post_notice_settings' === $option ) {
					return $saved_settings;
				}

				return false;
			}
		);

		Functions\expect( 'update_option' )
			->once()
			->with(
				'old_post_notice_settings',
				array(
					'enable'     => false,
					'notice'     => 'Old notice',
					'days'       => 90,
					'post_types' => array( 'post' ),
				)
			)
			->andReturn( true );

		Functions\expect( 'update_option' )
			->once()
			->with( 'old_post_notice_version', OLD_POST_NOTICE_PLUGIN_VERSION )
			->andReturn( true );

		Updater::update();
	}
}
