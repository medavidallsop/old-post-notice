<?php

declare( strict_types = 1 );

namespace OPN\OldPostNotice\Tests\Unit;

use Brain\Monkey\Functions;
use OPN\OldPostNotice\Settings;
use stdClass;

/**
 * Settings unit tests.
 *
 * @since 2.3.0
 */
class Settings_Test extends Test_Case {

	/**
	 * Default settings include expected keys and values.
	 *
	 * @return void
	 */
	public function test_get_default_settings_returns_expected_defaults(): void {
		Functions\when( 'esc_html__' )->returnArg( 1 );

		$defaults = Settings::get_default_settings();

		$this->assertTrue( $defaults['enable'] );
		$this->assertSame( 'This [post_type] is old, the information may be outdated.', $defaults['notice'] );
		$this->assertSame( 365, $defaults['days'] );
		$this->assertSame( 'published', $defaults['date'] );
		$this->assertSame( 'before', $defaults['position'] );
		$this->assertSame( 'default', $defaults['styling'] );
		$this->assertSame( '#0000ff', $defaults['color_background'] );
		$this->assertSame( '#ffffff', $defaults['color_text'] );
		$this->assertSame( array( 'post' ), $defaults['post_types'] );
	}

	/**
	 * get_settings merges saved values with defaults; missing enable stays off.
	 *
	 * @return void
	 */
	public function test_get_settings_applies_defaults_when_option_empty(): void {
		Functions\when( 'esc_html__' )->returnArg( 1 );
		Functions\expect( 'get_option' )
			->once()
			->with( Settings::OPTION_NAME, array() )
			->andReturn( array() );

		$settings = Settings::get_settings();

		$this->assertFalse( $settings['enable'] );
		$this->assertSame( 365, $settings['days'] );
		$this->assertSame( 'before', $settings['position'] );
		$this->assertSame( array( 'post' ), $settings['post_types'] );
	}

	/**
	 * get_settings prefers saved values over defaults and normalizes legacy types.
	 *
	 * @return void
	 */
	public function test_get_settings_uses_saved_values(): void {
		Functions\when( 'esc_html__' )->returnArg( 1 );
		Functions\expect( 'get_option' )
			->once()
			->with( Settings::OPTION_NAME, array() )
			->andReturn(
				array(
					'enable'     => '1',
					'notice'     => 'Custom notice [date]',
					'days'       => '30',
					'date'       => 'modified',
					'position'   => 'after',
					'styling'    => 'none',
					'post_types' => array( 'post', 'page' ),
				)
			);

		$settings = Settings::get_settings();

		$this->assertTrue( $settings['enable'] );
		$this->assertSame( 'Custom notice [date]', $settings['notice'] );
		$this->assertSame( 30, $settings['days'] );
		$this->assertSame( 'modified', $settings['date'] );
		$this->assertSame( 'after', $settings['position'] );
		$this->assertSame( 'none', $settings['styling'] );
		$this->assertSame( '#0000ff', $settings['color_background'] );
		$this->assertSame( array( 'post', 'page' ), $settings['post_types'] );
	}

	/**
	 * sanitize_settings sanitizes notice as post HTML and stores typed values.
	 *
	 * @return void
	 */
	public function test_sanitize_settings_sanitizes_notice_and_text_fields(): void {
		Functions\when( 'esc_html__' )->returnArg( 1 );
		Functions\expect( 'wp_kses_post' )
			->once()
			->with( '<p>Old post</p>' )
			->andReturn( '<p>Old post</p>' );
		Functions\when( 'sanitize_text_field' )->returnArg( 1 );
		Functions\when( 'sanitize_hex_color' )->returnArg( 1 );
		Functions\when( 'get_post_types' )->justReturn( array() );
		Functions\when( 'sanitize_key' )->returnArg( 1 );

		$settings  = new Settings();
		$sanitized = $settings->sanitize_settings(
			array(
				'notice' => '<p>Old post</p>',
				'days'   => '100',
				'enable' => '1',
			)
		);

		$this->assertSame( '<p>Old post</p>', $sanitized['notice'] );
		$this->assertSame( 100, $sanitized['days'] );
		$this->assertTrue( $sanitized['enable'] );
		$this->assertSame( array( 'post' ), $sanitized['post_types'] );
	}

	/**
	 * sanitize_settings keeps valid selected post types.
	 *
	 * @return void
	 */
	public function test_sanitize_settings_sanitizes_post_types(): void {
		$post         = new stdClass();
		$post->name   = 'post';
		$post->labels = (object) array( 'singular_name' => 'Post' );

		$page         = new stdClass();
		$page->name   = 'page';
		$page->labels = (object) array( 'singular_name' => 'Page' );

		Functions\when( 'esc_html__' )->returnArg( 1 );
		Functions\when( 'wp_kses_post' )->returnArg( 1 );
		Functions\when( 'sanitize_text_field' )->returnArg( 1 );
		Functions\when( 'sanitize_hex_color' )->returnArg( 1 );
		Functions\when( 'get_post_types' )->justReturn(
			array(
				'post' => $post,
				'page' => $page,
			)
		);
		Functions\when( 'sanitize_key' )->alias(
			static function ( $value ) {
				return $value;
			}
		);

		$settings  = new Settings();
		$sanitized = $settings->sanitize_settings(
			array(
				'post_types' => array( 'page', 'post', 'fake' ),
			)
		);

		$this->assertSame( array( 'page', 'post' ), $sanitized['post_types'] );
	}

	/**
	 * Invalid colors fall back to defaults.
	 *
	 * @return void
	 */
	public function test_sanitize_settings_falls_back_for_invalid_colors(): void {
		Functions\when( 'esc_html__' )->returnArg( 1 );
		Functions\when( 'wp_kses_post' )->returnArg( 1 );
		Functions\when( 'sanitize_text_field' )->returnArg( 1 );
		Functions\when( 'sanitize_hex_color' )->justReturn( null );
		Functions\when( 'get_post_types' )->justReturn( array() );
		Functions\when( 'sanitize_key' )->returnArg( 1 );

		$settings  = new Settings();
		$sanitized = $settings->sanitize_settings(
			array(
				'color_background' => 'not-a-color',
				'color_text'       => 'also-bad',
			)
		);

		$this->assertSame( '#0000ff', $sanitized['color_background'] );
		$this->assertSame( '#ffffff', $sanitized['color_text'] );
	}

	/**
	 * Settings link is prepended to plugin action links.
	 *
	 * @return void
	 */
	public function test_settings_plugin_action_link_prepends_settings_link(): void {
		Functions\when( 'esc_html__' )->returnArg( 1 );
		Functions\when( 'esc_url' )->returnArg( 1 );
		Functions\when( 'get_admin_url' )->justReturn( 'http://example.com/wp-admin/' );

		$settings = new Settings();
		$links    = $settings->settings_plugin_action_link( array( '<a href="#">Deactivate</a>' ) );

		$this->assertCount( 2, $links );
		$this->assertStringContainsString( 'options-general.php?page=old-post-notice', $links[0] );
		$this->assertStringContainsString( 'Settings', $links[0] );
	}

	/**
	 * Admin footer review text is only replaced on the settings page.
	 *
	 * @return void
	 */
	public function test_filter_admin_footer_text_on_settings_page(): void {
		Functions\when( 'esc_url' )->returnArg( 1 );
		Functions\when( '__' )->alias(
			static function ( $text ) {
				return $text;
			}
		);
		Functions\when( 'get_current_screen' )->justReturn(
			(object) array(
				'id' => 'settings_page_old-post-notice',
			)
		);

		$settings = new Settings();
		$text     = $settings->filter_admin_footer_text( 'Thank you for creating with WordPress.' );

		$this->assertStringContainsString( 'Like Old Post Notice?', $text );
		$this->assertStringContainsString( 'wordpress.org/support/plugin/old-post-notice/reviews', $text );
	}

	/**
	 * Admin footer review text is left alone on other screens.
	 *
	 * @return void
	 */
	public function test_filter_admin_footer_text_leaves_other_screens_alone(): void {
		Functions\when( 'get_current_screen' )->justReturn(
			(object) array(
				'id' => 'dashboard',
			)
		);

		$settings = new Settings();
		$text     = $settings->filter_admin_footer_text( 'Thank you for creating with WordPress.' );

		$this->assertSame( 'Thank you for creating with WordPress.', $text );
	}

	/**
	 * Update footer shows the plugin version on the settings page.
	 *
	 * @return void
	 */
	public function test_filter_update_footer_on_settings_page(): void {
		Functions\when( 'esc_html__' )->returnArg( 1 );
		Functions\when( 'esc_html' )->returnArg( 1 );
		Functions\when( 'get_current_screen' )->justReturn(
			(object) array(
				'id' => 'settings_page_old-post-notice',
			)
		);

		$settings = new Settings();
		$text     = $settings->filter_update_footer( 'Version 6.9' );

		$this->assertSame( 'Old Post Notice v' . OLD_POST_NOTICE_PLUGIN_VERSION, $text );
	}
}
