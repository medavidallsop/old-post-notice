<?php

declare( strict_types = 1 );

namespace OPN\OldPostNotice\Tests\Unit;

use Brain\Monkey\Filters;
use Brain\Monkey\Functions;
use DateTimeImmutable;
use DateTimeZone;
use OPN\OldPostNotice\Notice;
use stdClass;

/**
 * Notice unit tests.
 *
 * @since 2.3.0
 */
class Notice_Test extends Test_Case {

	/**
	 * Sample enabled settings merged with overrides.
	 *
	 * @param array $overrides Settings overrides.
	 * @return array
	 */
	private function settings( array $overrides = array() ): array {
		return array_merge(
			array(
				'enable'           => true,
				'notice'           => 'This [post_type] is old [date].',
				'days'             => 365,
				'date'             => 'published',
				'position'         => 'before',
				'styling'          => 'default',
				'color_background' => '#0000ff',
				'color_text'       => '#ffffff',
				'post_types'       => array( 'post' ),
			),
			$overrides
		);
	}

	/**
	 * Stub Settings::get_settings via get_option.
	 *
	 * @param array $settings Saved settings.
	 * @return void
	 */
	private function stub_settings( array $settings ): void {
		Functions\when( 'esc_html__' )->returnArg( 1 );
		Functions\when( 'get_option' )->justReturn( $settings );
	}

	/**
	 * Stub the site timezone and current time used by the age check.
	 *
	 * @param string $timezone Timezone identifier.
	 * @param string $now      Current site time.
	 * @return void
	 */
	private function stub_site_time( string $timezone = 'UTC', string $now = 'now' ): void {
		$zone = new DateTimeZone( $timezone );

		Functions\when( 'wp_timezone' )->justReturn( $zone );
		Functions\when( 'current_datetime' )->alias(
			static function () use ( $zone, $now ) {
				return new DateTimeImmutable( $now, $zone );
			}
		);
	}

	/**
	 * Stub front-end display context checks.
	 *
	 * @param bool   $is_singular Whether on a singular view.
	 * @param bool   $in_loop     Whether in the loop.
	 * @param bool   $main_query  Whether main query.
	 * @param string $post_type   Post type.
	 * @return void
	 */
	private function stub_display_context( bool $is_singular = true, bool $in_loop = true, bool $main_query = true, string $post_type = 'post' ): void {
		Functions\when( 'is_singular' )->justReturn( $is_singular );
		Functions\when( 'in_the_loop' )->justReturn( $in_loop );
		Functions\when( 'is_main_query' )->justReturn( $main_query );
		Functions\when( 'get_post_type' )->justReturn( $post_type );

		$post            = new stdClass();
		$post->ID        = 1;
		$post->post_type = $post_type;
		Functions\when( 'get_post' )->justReturn( $post );
	}

	/**
	 * Stub post type object label lookup.
	 *
	 * @param string $label Singular label.
	 * @return void
	 */
	private function stub_post_type_label( string $label ): void {
		$post_type_object                     = new stdClass();
		$post_type_object->labels             = new stdClass();
		$post_type_object->labels->singular_name = $label;

		Functions\when( 'get_post_type_object' )->justReturn( $post_type_object );
	}

	/**
	 * Content is unchanged when not on a singular view in the main loop.
	 *
	 * @return void
	 */
	public function test_render_notice_returns_content_when_not_singular_context(): void {
		$this->stub_display_context( false );
		$this->stub_settings( $this->settings() );

		$notice = new Notice();

		$this->assertSame( 'Post body', $notice->render_notice( 'Post body' ) );
	}

	/**
	 * Content is unchanged when the current post type is not selected.
	 *
	 * @return void
	 */
	public function test_render_notice_returns_content_for_unselected_post_type(): void {
		$this->stub_display_context( true, true, true, 'page' );
		$this->stub_settings( $this->settings() );

		$notice = new Notice();

		$this->assertSame( 'Page body', $notice->render_notice( 'Page body' ) );
	}

	/**
	 * Content is unchanged when the notice is disabled.
	 *
	 * @return void
	 */
	public function test_render_notice_returns_content_when_disabled(): void {
		$this->stub_display_context();
		$this->stub_settings( $this->settings( array( 'enable' => false ) ) );

		$notice = new Notice();

		$this->assertSame( 'Post body', $notice->render_notice( 'Post body' ) );
	}

	/**
	 * The display filter can hide the notice and receives the post and settings.
	 *
	 * @return void
	 */
	public function test_render_notice_returns_content_when_display_filter_returns_false(): void {
		$this->stub_display_context();
		$this->stub_settings( $this->settings() );
		$this->stub_site_time();
		Functions\when( 'get_the_date' )->justReturn( '2020-01-01' );

		$received = array();
		Filters\expectApplied( 'old_post_notice_should_display' )
			->once()
			->andReturnUsing(
				static function ( $should_display, $post, $settings ) use ( &$received ) {
					$received = array( $should_display, $post, $settings );
					return false;
				}
			);

		$notice = new Notice();

		$this->assertSame( 'Post body', $notice->render_notice( 'Post body' ) );
		$this->assertTrue( $received[0] );
		$this->assertSame( 1, $received[1]->ID );
		$this->assertSame( array( 'post' ), $received[2]['post_types'] );
	}

	/**
	 * The display filter does not run when the plugin's own checks fail.
	 *
	 * @return void
	 */
	public function test_display_filter_is_skipped_when_notice_disabled(): void {
		$this->stub_display_context();
		$this->stub_settings( $this->settings( array( 'enable' => false ) ) );

		Filters\expectApplied( 'old_post_notice_should_display' )->never();

		$notice = new Notice();

		$this->assertSame( 'Post body', $notice->render_notice( 'Post body' ) );
	}

	/**
	 * Content is unchanged when the post is not old enough.
	 *
	 * @return void
	 */
	public function test_render_notice_returns_content_when_post_not_old_enough(): void {
		$this->stub_display_context();
		$this->stub_settings( $this->settings() );
		$this->stub_site_time( 'UTC', '2026-12-29 12:00:00' );
		Functions\when( 'get_the_date' )->justReturn( '2026-12-29' );

		$notice = new Notice();

		$this->assertSame( 'Post body', $notice->render_notice( 'Post body' ) );
	}

	/**
	 * Age is decided in the site timezone, not UTC.
	 *
	 * @return void
	 */
	public function test_render_notice_uses_site_timezone_for_age(): void {
		$this->stub_display_context();
		$this->stub_settings( $this->settings( array( 'days' => 1 ) ) );
		$this->stub_site_time( 'Pacific/Auckland', '2026-01-01 00:30:00' );
		$this->stub_post_type_label( 'Post' );
		Functions\when( 'get_the_date' )->alias(
			static function ( $format = null ) {
				return null === $format ? 'December 31, 2025' : '2025-12-31';
			}
		);
		Functions\when( 'wp_kses_post' )->returnArg( 1 );
		Functions\when( 'wpautop' )->alias(
			static function ( $text ) {
				return '<p>' . $text . '</p>';
			}
		);

		$notice = new Notice();

		$this->assertStringContainsString( 'role="note"', $notice->render_notice( 'Post body' ) );
	}

	/**
	 * Notice is prepended when position is before.
	 *
	 * @return void
	 */
	public function test_render_notice_prepends_notice_when_position_before(): void {
		$this->stub_display_context();
		$this->stub_settings( $this->settings( array( 'position' => 'before' ) ) );
		$this->stub_site_time();
		$this->stub_post_type_label( 'Post' );
		Functions\when( 'get_the_date' )->alias(
			static function ( $format = null ) {
				return null === $format ? 'January 1, 2020' : '2020-01-01';
			}
		);
		Functions\when( 'wp_kses_post' )->returnArg( 1 );
		Functions\when( 'wpautop' )->alias(
			static function ( $text ) {
				return '<p>' . $text . '</p>';
			}
		);

		$notice  = new Notice();
		$content = $notice->render_notice( 'Post body' );

		$this->assertStringStartsWith( '<div class="old-post-notice"', $content );
		$this->assertStringEndsWith( 'Post body', $content );
		$this->assertStringContainsString( 'This post is old January 1, 2020.', $content );
	}

	/**
	 * Notice renders for pages when page post type is enabled.
	 *
	 * @return void
	 */
	public function test_render_notice_supports_selected_page_post_type(): void {
		$this->stub_display_context( true, true, true, 'page' );
		$this->stub_settings(
			$this->settings(
				array(
					'post_types' => array( 'post', 'page' ),
					'position'   => 'before',
				)
			)
		);
		$this->stub_site_time();
		$this->stub_post_type_label( 'Page' );
		Functions\when( 'get_the_date' )->alias(
			static function ( $format = null ) {
				return null === $format ? 'January 1, 2020' : '2020-01-01';
			}
		);
		Functions\when( 'wp_kses_post' )->returnArg( 1 );
		Functions\when( 'wpautop' )->alias(
			static function ( $text ) {
				return '<p>' . $text . '</p>';
			}
		);

		$notice  = new Notice();
		$content = $notice->render_notice( 'Page body' );

		$this->assertStringContainsString( 'This page is old January 1, 2020.', $content );
		$this->assertStringEndsWith( 'Page body', $content );
	}

	/**
	 * Notice is appended when position is after.
	 *
	 * @return void
	 */
	public function test_render_notice_appends_notice_when_position_after(): void {
		$this->stub_display_context();
		$this->stub_settings( $this->settings( array( 'position' => 'after' ) ) );
		$this->stub_site_time();
		$this->stub_post_type_label( 'Post' );
		Functions\when( 'get_the_date' )->alias(
			static function ( $format = null ) {
				return null === $format ? 'January 1, 2020' : '2020-01-01';
			}
		);
		Functions\when( 'wp_kses_post' )->returnArg( 1 );
		Functions\when( 'wpautop' )->alias(
			static function ( $text ) {
				return '<p>' . $text . '</p>';
			}
		);

		$notice  = new Notice();
		$content = $notice->render_notice( 'Post body' );

		$this->assertStringStartsWith( 'Post body', $content );
		$this->assertStringContainsString( '<div class="old-post-notice"', $content );
	}

	/**
	 * get_notice returns empty string when date helpers fail.
	 *
	 * @return void
	 */
	public function test_get_notice_returns_empty_when_date_is_invalid(): void {
		$this->stub_settings( $this->settings() );
		Functions\when( 'get_the_date' )->justReturn( false );

		$notice = new Notice();

		$this->assertSame( '', $notice->get_notice() );
	}

	/**
	 * get_notice uses modified date when configured.
	 *
	 * @return void
	 */
	public function test_get_notice_uses_modified_date_when_configured(): void {
		$this->stub_settings( $this->settings( array( 'date' => 'modified' ) ) );
		$this->stub_site_time();
		$this->stub_post_type_label( 'Post' );
		Functions\when( 'get_post_type' )->justReturn( 'post' );
		Functions\expect( 'get_the_modified_date' )
			->twice()
			->andReturnUsing(
				static function ( $format = null ) {
					return null === $format ? 'February 2, 2019' : '2019-02-02';
				}
			);
		Functions\when( 'wp_kses_post' )->returnArg( 1 );
		Functions\when( 'wpautop' )->alias(
			static function ( $text ) {
				return '<p>' . $text . '</p>';
			}
		);

		$notice = new Notice();
		$html   = $notice->get_notice();

		$this->assertStringContainsString( 'This post is old February 2, 2019.', $html );
		$this->assertStringContainsString( 'background-color: #0000ff;', $html );
		$this->assertStringContainsString( 'color: #ffffff;', $html );
	}

	/**
	 * get_notice omits inline styles when styling is none.
	 *
	 * @return void
	 */
	public function test_get_notice_omits_inline_styles_when_styling_none(): void {
		$this->stub_settings( $this->settings( array( 'styling' => 'none' ) ) );
		$this->stub_site_time();
		$this->stub_post_type_label( 'Post' );
		Functions\when( 'get_post_type' )->justReturn( 'post' );
		Functions\when( 'get_the_date' )->alias(
			static function ( $format = null ) {
				return null === $format ? 'January 1, 2020' : '2020-01-01';
			}
		);
		Functions\when( 'wp_kses_post' )->returnArg( 1 );
		Functions\when( 'wpautop' )->alias(
			static function ( $text ) {
				return '<p>' . $text . '</p>';
			}
		);

		$notice = new Notice();
		$html   = $notice->get_notice();

		$this->assertSame( '<div class="old-post-notice" role="note"><p>This post is old January 1, 2020.</p></div>', $html );
	}
}
